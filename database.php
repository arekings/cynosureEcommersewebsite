<?php
/**
 * Cynosure Ventures - Database Access Layer
 *
 * Holds the PDO connection factory and every data helper used by the
 * storefront and the admin panel. Each helper is defined exactly once so
 * the behaviour never depends on include order.
 */

if (!class_exists('Database')) {
    /**
     * Thin PDO wrapper. Credentials come from config.php, which reads them
     * from the environment, so no secret is stored in this file.
     */
    class Database
    {
        /** @var PDO|null */
        private $conn = null;

        public function getConnection()
        {
            if ($this->conn instanceof PDO) {
                return $this->conn;
            }

            $dsn = sprintf(
                'mysql:host=%s;dbname=%s;charset=%s',
                DB_HOST,
                DB_NAME,
                DB_CHARSET
            );

            try {
                $this->conn = new PDO($dsn, DB_USER, DB_PASS, [
                    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                    PDO::ATTR_EMULATE_PREPARES   => false,
                    PDO::ATTR_STRINGIFY_FETCHES  => false,
                ]);
            } catch (PDOException $exception) {
                error_log('Database connection failed: ' . $exception->getMessage());
                throw new RuntimeException('Database connection failed. Please try again later.');
            }

            ensure_schema($this->conn);

            return $this->conn;
        }
    }
}

if (!function_exists('db_table_exists')) {
    /**
     * Report whether a table is present in the current schema.
     */
    function db_table_exists($conn, $table)
    {
        try {
            $stmt = $conn->prepare(
                "SELECT COUNT(*) FROM information_schema.TABLES
                 WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = :table"
            );
            $stmt->bindValue(':table', $table, PDO::PARAM_STR);
            $stmt->execute();
            return (int) $stmt->fetchColumn() > 0;
        } catch (PDOException $e) {
            error_log('db_table_exists error: ' . $e->getMessage());
            return false;
        }
    }
}

if (!function_exists('db_column_names')) {
    /**
     * Return the column names of a table, lowercased.
     */
    function db_column_names($conn, $table)
    {
        try {
            $stmt = $conn->prepare(
                "SELECT COLUMN_NAME FROM information_schema.COLUMNS
                 WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = :table"
            );
            $stmt->bindValue(':table', $table, PDO::PARAM_STR);
            $stmt->execute();
            $names = array_map('strtolower', $stmt->fetchAll(PDO::FETCH_COLUMN));
            return array_flip($names);
        } catch (PDOException $e) {
            error_log('db_column_names error: ' . $e->getMessage());
            return [];
        }
    }
}

if (!function_exists('ensure_schema')) {
    /**
     * Bring the database schema in line with the application.
     *
     * The application was written against a schema that predates several
     * features, so the columns and tables below are added on demand. Every
     * statement is idempotent and the current version is recorded in the
     * settings table, so a healthy database costs a single lookup.
     */
    function ensure_schema($conn)
    {
        static $done = false;
        if ($done) {
            return true;
        }
        $done = true;

        if (!defined('SCHEMA_VERSION')) {
            return true;
        }

        try {
            $stmt = $conn->prepare("SELECT value FROM settings WHERE `key` = 'schema_version'");
            $stmt->execute();
            $current = $stmt->fetchColumn();
            if ($current === SCHEMA_VERSION) {
                return true;
            }
        } catch (PDOException $e) {
            error_log('Schema version lookup failed, running migration: ' . $e->getMessage());
        }

        // Columns the application expects but older databases do not have.
        $columns = [
            'orders' => [
                'subtotal'     => 'DECIMAL(10,2) NOT NULL DEFAULT 0.00',
                'tax_amount'   => 'DECIMAL(10,2) NOT NULL DEFAULT 0.00',
                'notes'        => 'TEXT NULL',
                'confirmed_at' => 'DATETIME NULL',
                'cancelled_at' => 'DATETIME NULL',
                'processing_at' => 'DATETIME NULL',
                'shipped_at'   => 'DATETIME NULL',
                'delivered_at' => 'DATETIME NULL',
                'estimated_delivery' => 'DATE NULL',
            ],
            'users' => [
                'wallet_balance'      => 'DECIMAL(10,2) NOT NULL DEFAULT 0.00',
                'is_default_address'  => 'TINYINT(1) NOT NULL DEFAULT 0',
                'reset_token'         => 'VARCHAR(255) NULL',
                'reset_token_expires' => 'DATETIME NULL',
            ],
            'mpesa_transactions' => [
                'receipt_number' => 'VARCHAR(100) NULL',
                'transaction_id' => 'VARCHAR(100) NULL',
            ],
            'pending_orders' => [
                'session_id'     => 'VARCHAR(128) NOT NULL DEFAULT ""',
                'customer_name'  => 'VARCHAR(255) NULL',
                'customer_phone' => 'VARCHAR(20) NULL',
                'customer_email' => 'VARCHAR(255) NULL',
                'cart_data'      => 'TEXT NULL',
                'subtotal'       => 'DECIMAL(10,2) NOT NULL DEFAULT 0.00',
                'tax_amount'     => 'DECIMAL(10,2) NOT NULL DEFAULT 0.00',
                'total_amount'   => 'DECIMAL(10,2) NOT NULL DEFAULT 0.00',
                'notes'          => 'TEXT NULL',
                'payment_method' => 'VARCHAR(50) NULL',
                'status'         => 'VARCHAR(50) NOT NULL DEFAULT "pending"',
            ],
            'email_templates' => [
                'name'      => 'VARCHAR(100) NOT NULL DEFAULT ""',
                'subject'   => 'VARCHAR(255) NULL',
                'content'   => 'TEXT NULL',
                'is_active' => 'TINYINT(1) NOT NULL DEFAULT 1',
            ],
            'team_members' => [
                'name'        => 'VARCHAR(255) NOT NULL DEFAULT ""',
                'position'    => 'VARCHAR(255) NULL',
                'title'       => 'VARCHAR(255) NULL',
                'description' => 'TEXT NULL',
                'image_url'   => 'VARCHAR(500) NULL',
                'sort_order'  => 'INT NOT NULL DEFAULT 0',
                'is_active'   => 'TINYINT(1) NOT NULL DEFAULT 1',
            ],
        ];

        // Tables the application needs that older databases do not have.
        $tables = [
            'pending_orders' =>
                "CREATE TABLE IF NOT EXISTS pending_orders (
                    id INT AUTO_INCREMENT PRIMARY KEY,
                    session_id VARCHAR(128) NOT NULL DEFAULT '',
                    customer_name VARCHAR(255) NULL,
                    customer_phone VARCHAR(20) NULL,
                    customer_email VARCHAR(255) NULL,
                    cart_data TEXT NULL,
                    subtotal DECIMAL(10,2) NOT NULL DEFAULT 0.00,
                    tax_amount DECIMAL(10,2) NOT NULL DEFAULT 0.00,
                    total_amount DECIMAL(10,2) NOT NULL DEFAULT 0.00,
                    notes TEXT NULL,
                    payment_method VARCHAR(50) NULL,
                    status VARCHAR(50) NOT NULL DEFAULT 'pending',
                    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
                    INDEX idx_pending_session (session_id, status)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",

            'email_templates' =>
                "CREATE TABLE IF NOT EXISTS email_templates (
                    id INT AUTO_INCREMENT PRIMARY KEY,
                    name VARCHAR(100) NOT NULL,
                    subject VARCHAR(255) NULL,
                    content TEXT NULL,
                    is_active TINYINT(1) NOT NULL DEFAULT 1,
                    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                    UNIQUE KEY idx_template_name (name)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",

            'team_members' =>
                "CREATE TABLE IF NOT EXISTS team_members (
                    id INT AUTO_INCREMENT PRIMARY KEY,
                    name VARCHAR(255) NOT NULL,
                    position VARCHAR(255) NULL,
                    title VARCHAR(255) NULL,
                    description TEXT NULL,
                    image_url VARCHAR(500) NULL,
                    sort_order INT NOT NULL DEFAULT 0,
                    is_active TINYINT(1) NOT NULL DEFAULT 1,
                    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
                    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                    INDEX idx_team_order (sort_order)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
        ];

        try {
            foreach ($tables as $table => $create) {
                $conn->exec($create);
            }

            foreach ($columns as $table => $definitions) {
                if (!db_table_exists($conn, $table)) {
                    continue;
                }
                $existing = db_column_names($conn, $table);
                foreach ($definitions as $column => $definition) {
                    if (isset($existing[strtolower($column)])) {
                        continue;
                    }
                    $conn->exec("ALTER TABLE `$table` ADD COLUMN `$column` $definition");
                }
            }

            // The order status enum needs a value for a confirmed order.
            if (db_table_exists($conn, 'orders')) {
                $conn->exec(
                    "ALTER TABLE `orders` MODIFY `status`
                     ENUM('pending','processing','confirmed','shipped','delivered','cancelled','pending_cancellation')
                     NOT NULL DEFAULT 'pending'"
                );
            }

            $stmt = $conn->prepare(
                "INSERT INTO settings (`key`, value, type, updated_at)
                 VALUES ('schema_version', :value, 'string', NOW())
                 ON DUPLICATE KEY UPDATE value = :new_value, updated_at = NOW()"
            );
            $stmt->bindValue(':value', SCHEMA_VERSION, PDO::PARAM_STR);
            $stmt->bindValue(':new_value', SCHEMA_VERSION, PDO::PARAM_STR);
            $stmt->execute();

            return true;
        } catch (PDOException $e) {
            error_log('Schema migration failed: ' . $e->getMessage());
            return false;
        }
    }
}

if (!function_exists('db_connect_or_exit')) {
    /**
     * Open a connection or render a friendly "temporarily unavailable" page.
     *
     * Pages that cannot work without the database call this instead of
     * letting a RuntimeException surface as a blank 500 error page.
     */
    function db_connect_or_exit()
    {
        try {
            $database = new Database();
            return $database->getConnection();
        } catch (RuntimeException $exception) {
            error_log('Page aborted, database unavailable: ' . $exception->getMessage());

            if (!headers_sent()) {
                http_response_code(503);
                header('Content-Type: text/html; charset=utf-8');
                header('Retry-After: 300');
            }

            echo '<!DOCTYPE html><html lang="en"><head><meta charset="utf-8">'
                . '<meta name="viewport" content="width=device-width, initial-scale=1">'
                . '<title>Temporarily unavailable</title>'
                . '<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">'
                . '<style>body{font-family:system-ui,-apple-system,"Segoe UI",Roboto,sans-serif;background:#f8fafc;color:#1e293b;margin:0;display:flex;min-height:100vh;align-items:center;justify-content:center;padding:2rem}'
                . '.card{background:#fff;border:1px solid #e2e8f0;border-radius:16px;padding:2.5rem;max-width:32rem;box-shadow:0 10px 30px rgba(15,23,42,.06);text-align:center}'
                . 'h1{font-size:1.35rem;margin:1rem 0 .5rem}p{color:#475569;line-height:1.6;margin:0 0 1.5rem}'
                . 'a{display:inline-block;background:#1d4ed8;color:#fff;text-decoration:none;padding:.7rem 1.4rem;border-radius:10px;font-weight:600}</style>'
                . '</head><body><div class="card">'
                . '<i class="fas fa-server" style="font-size:2.5rem;color:#1d4ed8"></i>'
                . '<h1>We are temporarily unavailable</h1>'
                . '<p>Our systems are being updated and we could not reach the server. Please try again in a few minutes.</p>'
                . '<a href="/">Back to homepage</a>'
                . '</div></body></html>';
            exit;
        }
    }
}

/* -------------------------------------------------------------------------
 |  Catalogue
 | ---------------------------------------------------------------------- */

if (!function_exists('getCategories')) {
    function getCategories($conn)
    {
        try {
            $stmt = $conn->prepare("SELECT * FROM categories ORDER BY name");
            $stmt->execute();
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log('getCategories error: ' . $e->getMessage());
            return [];
        }
    }
}

if (!function_exists('getProducts')) {
    function getProducts($conn, $category_id = null, $limit = null, $offset = 0, $search = null, $sort = 'newest')
    {
        try {
            $sql = "SELECT p.*, c.name as category_name, c.id as category_id
                    FROM products p
                    JOIN categories c ON p.category_id = c.id
                    WHERE 1=1";
            $params = [];

            if ($category_id && $category_id !== 'all') {
                $sql .= " AND c.id = :category_id";
                $params[':category_id'] = $category_id;
            }

            if ($search !== null && $search !== '') {
                $sql .= " AND (p.name LIKE :search OR p.description LIKE :search)";
                $params[':search'] = '%' . $search . '%';
            }

            switch ($sort) {
                case 'price_asc':
                    $sql .= " ORDER BY p.price ASC";
                    break;
                case 'price_desc':
                    $sql .= " ORDER BY p.price DESC";
                    break;
                case 'name':
                    $sql .= " ORDER BY p.name ASC";
                    break;
                case 'popular':
                    $sql .= " ORDER BY p.sales_count DESC, p.created_at DESC";
                    break;
                default:
                    $sql .= " ORDER BY p.created_at DESC";
            }

            if ($limit) {
                $sql .= " LIMIT :limit OFFSET :offset";
                $params[':limit'] = (int) $limit;
                $params[':offset'] = (int) $offset;
            }

            $stmt = $conn->prepare($sql);
            foreach ($params as $key => $value) {
                $stmt->bindValue($key, $value, is_int($value) ? PDO::PARAM_INT : PDO::PARAM_STR);
            }
            $stmt->execute();
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log('getProducts error: ' . $e->getMessage());
            return [];
        }
    }
}

if (!function_exists('getProduct')) {
    function getProduct($conn, $id)
    {
        try {
            $stmt = $conn->prepare(
                "SELECT p.*, c.name as category_name
                 FROM products p
                 JOIN categories c ON p.category_id = c.id
                 WHERE p.id = :id"
            );
            $stmt->bindValue(':id', (int) $id, PDO::PARAM_INT);
            $stmt->execute();
            return $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
        } catch (PDOException $e) {
            error_log('getProduct error: ' . $e->getMessage());
            return null;
        }
    }
}

if (!function_exists('getFeaturedProducts')) {
    function getFeaturedProducts($conn, $limit = 6)
    {
        return getProducts($conn, null, $limit);
    }
}

if (!function_exists('countProducts')) {
    function countProducts($conn, $category_id = null, $search = null)
    {
        try {
            $sql = "SELECT COUNT(*) AS total
                    FROM products p
                    JOIN categories c ON p.category_id = c.id
                    WHERE 1=1";
            $params = [];
            if ($category_id && $category_id !== 'all') {
                $sql .= " AND c.id = :category_id";
                $params[':category_id'] = $category_id;
            }
            if ($search !== null && $search !== '') {
                $sql .= " AND (p.name LIKE :search OR p.description LIKE :search)";
                $params[':search'] = '%' . $search . '%';
            }
            $stmt = $conn->prepare($sql);
            $stmt->execute($params);
            return (int) $stmt->fetch(PDO::FETCH_ASSOC)['total'];
        } catch (PDOException $e) {
            error_log('countProducts error: ' . $e->getMessage());
            return 0;
        }
    }
}

/* -------------------------------------------------------------------------
 |  Orders
 | ---------------------------------------------------------------------- */

if (!function_exists('getUserOrders')) {
    function getUserOrders($conn, $user_id)
    {
        try {
            $stmt = $conn->prepare(
                "SELECT o.*,
                        COUNT(oi.id) as item_count,
                        COALESCE(SUM(oi.quantity), 0) as total_quantity
                 FROM orders o
                 LEFT JOIN order_items oi ON o.id = oi.order_id
                 WHERE o.user_id = :user_id
                 GROUP BY o.id
                 ORDER BY o.created_at DESC"
            );
            $stmt->bindValue(':user_id', (int) $user_id, PDO::PARAM_INT);
            $stmt->execute();
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log('getUserOrders error: ' . $e->getMessage());
            return [];
        }
    }
}

if (!function_exists('getAllOrders')) {
    function getAllOrders($conn, $limit = null, $offset = 0, $status = null, $source = null)
    {
        try {
            $query = "SELECT o.*,
                             u.first_name, u.last_name, u.email, u.phone,
                             (SELECT COUNT(*) FROM order_items WHERE order_id = o.id) as item_count
                      FROM orders o
                      LEFT JOIN users u ON o.user_id = u.id
                      WHERE 1=1";
            $params = [];

            if ($status) {
                $query .= " AND o.status = :status";
                $params[':status'] = $status;
            }
            if ($source) {
                $query .= " AND o.source = :source";
                $params[':source'] = $source;
            }

            $query .= " ORDER BY o.created_at DESC";

            if ($limit) {
                $query .= " LIMIT :limit OFFSET :offset";
                $params[':limit'] = (int) $limit;
                $params[':offset'] = (int) $offset;
            }

            $stmt = $conn->prepare($query);
            foreach ($params as $key => $value) {
                $stmt->bindValue($key, $value, is_int($value) ? PDO::PARAM_INT : PDO::PARAM_STR);
            }
            $stmt->execute();
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log('getAllOrders error: ' . $e->getMessage());
            return [];
        }
    }
}

if (!function_exists('getOrderDetails')) {
    function getOrderDetails($conn, $order_id)
    {
        try {
            $stmt = $conn->prepare(
                "SELECT o.*,
                        u.first_name, u.last_name, u.email, u.phone
                 FROM orders o
                 LEFT JOIN users u ON o.user_id = u.id
                 WHERE o.id = :order_id"
            );
            $stmt->bindValue(':order_id', (int) $order_id, PDO::PARAM_INT);
            $stmt->execute();
            $order = $stmt->fetch(PDO::FETCH_ASSOC);

            if ($order) {
                $stmt = $conn->prepare(
                    "SELECT oi.*, p.name as product_name, p.image_url
                     FROM order_items oi
                     LEFT JOIN products p ON oi.product_id = p.id
                     WHERE oi.order_id = :order_id"
                 );
                $stmt->bindValue(':order_id', (int) $order_id, PDO::PARAM_INT);
                $stmt->execute();
                $order['items'] = $stmt->fetchAll(PDO::FETCH_ASSOC);
            }

            return $order ?: null;
        } catch (PDOException $e) {
            error_log('getOrderDetails error: ' . $e->getMessage());
            return null;
        }
    }
}

if (!function_exists('getOrderByNumber')) {
    /**
     * Look up a single order by its public order number.
     */
    function getOrderByNumber($conn, $order_number)
    {
        try {
            $stmt = $conn->prepare(
                "SELECT o.*,
                        u.first_name, u.last_name, u.email, u.phone
                 FROM orders o
                 LEFT JOIN users u ON o.user_id = u.id
                 WHERE o.order_number = :order_number
                 LIMIT 1"
            );
            $stmt->bindValue(':order_number', $order_number, PDO::PARAM_STR);
            $stmt->execute();
            return $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
        } catch (PDOException $e) {
            error_log('getOrderByNumber error: ' . $e->getMessage());
            return null;
        }
    }
}

if (!function_exists('updateOrderStatus')) {
    function updateOrderStatus($conn, $order_id, $status, $tracking_number = null, $estimated_delivery = null)
    {
        try {
            $allowed = ['pending', 'confirmed', 'processing', 'shipped', 'delivered', 'cancelled'];
            if (!in_array($status, $allowed, true)) {
                return false;
            }

            $updates = ['status' => $status];
            $timestampFields = [
                'confirmed'  => 'confirmed_at',
                'processing' => 'processing_at',
                'shipped'    => 'shipped_at',
                'delivered'  => 'delivered_at',
                'cancelled'  => 'cancelled_at',
            ];

            if (isset($timestampFields[$status])) {
                $updates[$timestampFields[$status]] = date('Y-m-d H:i:s');
            }
            if ($tracking_number !== null && $tracking_number !== '') {
                $updates['tracking_number'] = $tracking_number;
            }
            if ($estimated_delivery !== null && $estimated_delivery !== '') {
                $updates['estimated_delivery'] = $estimated_delivery;
            }

            $setParts = [];
            $params = [':id' => (int) $order_id];
            foreach ($updates as $key => $value) {
                $setParts[] = "`$key` = :$key";
                $params[":$key"] = $value;
            }

            $stmt = $conn->prepare(
                'UPDATE orders SET ' . implode(', ', $setParts) . ' WHERE id = :id'
            );
            $stmt->bindValue(':id', (int) $order_id, PDO::PARAM_INT);
            foreach ($params as $key => $value) {
                if ($key === ':id') {
                    continue;
                }
                $stmt->bindValue($key, $value);
            }
            return $stmt->execute();
        } catch (PDOException $e) {
            error_log('updateOrderStatus error: ' . $e->getMessage());
            return false;
        }
    }
}

/* -------------------------------------------------------------------------
 |  Stock
 | ---------------------------------------------------------------------- */

if (!function_exists('updateProductStock')) {
    /**
     * Reserve stock for an order. Rows are locked while the update runs so
     * two concurrent checkouts cannot oversell the same product.
     */
    function updateProductStock($conn, $order_id)
    {
        try {
            $stmt = $conn->prepare(
                "SELECT product_id, quantity FROM order_items WHERE order_id = :order_id"
            );
            $stmt->bindValue(':order_id', (int) $order_id, PDO::PARAM_INT);
            $stmt->execute();
            $items = $stmt->fetchAll(PDO::FETCH_ASSOC);

            foreach ($items as $item) {
                $update = $conn->prepare(
                    "UPDATE products
                     SET stock_quantity = stock_quantity - :quantity,
                         sales_count = sales_count + :sold_quantity
                     WHERE id = :product_id AND stock_quantity >= :stock_quantity"
                );
                $update->bindValue(':quantity', (int) $item['quantity'], PDO::PARAM_INT);
                $update->bindValue(':sold_quantity', (int) $item['quantity'], PDO::PARAM_INT);
                $update->bindValue(':stock_quantity', (int) $item['quantity'], PDO::PARAM_INT);
                $update->bindValue(':product_id', (int) $item['product_id'], PDO::PARAM_INT);
                $update->execute();
            }

            return true;
        } catch (PDOException $e) {
            error_log('updateProductStock error: ' . $e->getMessage());
            return false;
        }
    }
}

if (!function_exists('restoreProductStock')) {
    /**
     * Return reserved stock to the catalogue. Used when a payment fails.
     */
    function restoreProductStock($conn, $order_id)
    {
        try {
            $stmt = $conn->prepare(
                "SELECT product_id, quantity FROM order_items WHERE order_id = :order_id"
            );
            $stmt->bindValue(':order_id', (int) $order_id, PDO::PARAM_INT);
            $stmt->execute();
            $items = $stmt->fetchAll(PDO::FETCH_ASSOC);

            foreach ($items as $item) {
                $update = $conn->prepare(
                    "UPDATE products
                     SET stock_quantity = stock_quantity + :quantity,
                         sales_count = CASE WHEN sales_count >= :sold_quantity
                                            THEN sales_count - :restored_quantity
                                            ELSE 0 END
                     WHERE id = :product_id"
                );
                $update->bindValue(':quantity', (int) $item['quantity'], PDO::PARAM_INT);
                $update->bindValue(':sold_quantity', (int) $item['quantity'], PDO::PARAM_INT);
                $update->bindValue(':restored_quantity', (int) $item['quantity'], PDO::PARAM_INT);
                $update->bindValue(':product_id', (int) $item['product_id'], PDO::PARAM_INT);
                $update->execute();
            }

            return true;
        } catch (PDOException $e) {
            error_log('restoreProductStock error: ' . $e->getMessage());
            return false;
        }
    }
}

/* -------------------------------------------------------------------------
 |  Users
 | ---------------------------------------------------------------------- */

if (!function_exists('getAllUsers')) {
    function getAllUsers($conn, $limit = null, $offset = 0)
    {
        try {
            $query = "SELECT id, name, first_name, last_name, email, phone, status, created_at
                      FROM users ORDER BY created_at DESC";
            $params = [];
            if ($limit) {
                $query .= " LIMIT :limit OFFSET :offset";
                $params[':limit'] = (int) $limit;
                $params[':offset'] = (int) $offset;
            }

            $stmt = $conn->prepare($query);
            $stmt->execute($params);
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log('getAllUsers error: ' . $e->getMessage());
            return [];
        }
    }
}

/* -------------------------------------------------------------------------
 |  Statistics
 | ---------------------------------------------------------------------- */

if (!function_exists('getAdminStats')) {
    function getAdminStats($conn)
    {
        $stats = [];

        $stmt = $conn->prepare("SELECT COALESCE(SUM(total_amount), 0) AS total_revenue FROM orders WHERE payment_status = 'paid'");
        $stmt->execute();
        $stats['total_revenue'] = $stmt->fetch(PDO::FETCH_ASSOC)['total_revenue'];

        $stmt = $conn->prepare("SELECT COUNT(*) AS total_orders FROM orders");
        $stmt->execute();
        $stats['total_orders'] = $stmt->fetch(PDO::FETCH_ASSOC)['total_orders'];

        $stmt = $conn->prepare("SELECT COUNT(*) AS online_orders FROM orders WHERE source = 'online'");
        $stmt->execute();
        $stats['online_orders'] = $stmt->fetch(PDO::FETCH_ASSOC)['online_orders'];

        $stmt = $conn->prepare("SELECT COUNT(*) AS pos_orders FROM orders WHERE source = 'pos'");
        $stmt->execute();
        $stats['pos_orders'] = $stmt->fetch(PDO::FETCH_ASSOC)['pos_orders'];

        $stmt = $conn->prepare("SELECT COUNT(*) AS total_customers FROM users");
        $stmt->execute();
        $stats['total_customers'] = $stmt->fetch(PDO::FETCH_ASSOC)['total_customers'];

        $stmt = $conn->prepare("SELECT COUNT(*) AS total_products FROM products");
        $stmt->execute();
        $stats['total_products'] = $stmt->fetch(PDO::FETCH_ASSOC)['total_products'];

        $stmt = $conn->prepare(
            "SELECT o.*,
                    u.first_name, u.last_name,
                    CASE
                        WHEN u.first_name IS NULL THEN JSON_UNQUOTE(JSON_EXTRACT(o.shipping_address, '$.first_name'))
                        ELSE u.first_name
                    END AS display_first_name,
                    CASE
                        WHEN u.last_name IS NULL THEN JSON_UNQUOTE(JSON_EXTRACT(o.shipping_address, '$.last_name'))
                        ELSE u.last_name
                    END AS display_last_name
             FROM orders o
             LEFT JOIN users u ON o.user_id = u.id
             ORDER BY o.created_at DESC
             LIMIT 5"
        );
        $stmt->execute();
        $stats['recent_orders'] = $stmt->fetchAll(PDO::FETCH_ASSOC);

        return $stats;
    }
}

if (!function_exists('getOrderStatsBySource')) {
    function getOrderStatsBySource($conn)
    {
        try {
            $stmt = $conn->prepare(
                "SELECT source,
                        COUNT(*) AS total_orders,
                        SUM(CASE WHEN payment_status = 'paid' THEN total_amount ELSE 0 END) AS total_revenue,
                        SUM(CASE WHEN status = 'delivered' THEN 1 ELSE 0 END) AS completed_orders,
                        SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END) AS pending_orders
                 FROM orders
                 GROUP BY source"
            );
            $stmt->execute();

            $stats = [];
            foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
                $stats[$row['source']] = $row;
            }
            return $stats;
        } catch (PDOException $e) {
            error_log('getOrderStatsBySource error: ' . $e->getMessage());
            return [];
        }
    }
}

if (!function_exists('getDailySales')) {
    function getDailySales($conn, $days = 7)
    {
        try {
            $stmt = $conn->prepare(
                "SELECT DATE(created_at) AS date,
                        source,
                        COUNT(*) AS order_count,
                        SUM(CASE WHEN payment_status = 'paid' THEN total_amount ELSE 0 END) AS total_sales
                 FROM orders
                 WHERE created_at >= DATE_SUB(CURDATE(), INTERVAL :days DAY)
                 GROUP BY DATE(created_at), source
                 ORDER BY date DESC"
            );
            $stmt->bindValue(':days', (int) $days, PDO::PARAM_INT);
            $stmt->execute();
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log('getDailySales error: ' . $e->getMessage());
            return [];
        }
    }
}

/* -------------------------------------------------------------------------
 |  Settings
 | ---------------------------------------------------------------------- */

if (!function_exists('getSetting')) {
    /**
     * Read a stored setting and cast it to the recorded type.
     */
    function getSetting($conn, $key, $default = null)
    {
        try {
            $stmt = $conn->prepare("SELECT value, type FROM settings WHERE `key` = :key");
            $stmt->bindValue(':key', $key, PDO::PARAM_STR);
            $stmt->execute();

            $setting = $stmt->fetch(PDO::FETCH_ASSOC);
            if (!$setting) {
                return $default;
            }

            switch ((string) $setting['type']) {
                case 'number':
                    return (float) $setting['value'];
                case 'boolean':
                    return in_array(strtolower((string) $setting['value']), ['1', 'true', 'yes', 'on'], true);
                case 'json':
                    return json_decode($setting['value'], true);
                default:
                    return $setting['value'];
            }
        } catch (PDOException $e) {
            error_log('getSetting error: ' . $e->getMessage());
            return $default;
        }
    }
}

if (!function_exists('updateSetting')) {
    function updateSetting($conn, $key, $value)
    {
        try {
            $stmt = $conn->prepare(
                "INSERT INTO settings (`key`, value, updated_at)
                 VALUES (:key, :value, NOW())
                 ON DUPLICATE KEY UPDATE value = :new_value, updated_at = NOW()"
            );
            $stmt->bindValue(':key', $key, PDO::PARAM_STR);
            $stmt->bindValue(':value', (string) $value, PDO::PARAM_STR);
            $stmt->bindValue(':new_value', (string) $value, PDO::PARAM_STR);
            return $stmt->execute();
        } catch (PDOException $e) {
            error_log('updateSetting error: ' . $e->getMessage());
            return false;
        }
    }
}

/* -------------------------------------------------------------------------
 |  Notifications
 | ---------------------------------------------------------------------- */

if (!function_exists('sendEmailNotification')) {
    /**
     * Render a stored template and send it through the mail service.
     */
    function sendEmailNotification($conn, $template_name, $recipient_email, $variables = [])
    {
        try {
            $stmt = $conn->prepare(
                "SELECT * FROM email_templates WHERE name = :name AND is_active = 1"
            );
            $stmt->bindValue(':name', $template_name, PDO::PARAM_STR);
            $stmt->execute();

            $template = $stmt->fetch(PDO::FETCH_ASSOC);
            if (!$template) {
                return false;
            }

            $subject = $template['subject'];
            $content = $template['content'];
            foreach ($variables as $key => $value) {
                $subject = str_replace('{' . $key . '}', (string) $value, $subject);
                $content = str_replace('{' . $key . '}', (string) $value, $content);
            }

            if (!class_exists('EmailService')) {
                require_once __DIR__ . '/email-config.php';
            }

            $emailService = new EmailService();
            return $emailService->sendEmail(
                $recipient_email,
                $subject,
                $content,
                SITE_EMAIL,
                SITE_NAME
            );
        } catch (PDOException $e) {
            error_log('sendEmailNotification error: ' . $e->getMessage());
            return false;
        } catch (Exception $e) {
            error_log('sendEmailNotification error: ' . $e->getMessage());
            return false;
        }
    }
}

if (!function_exists('logAdminAction')) {
    /**
     * Record an administrative action in the audit log.
     */
    function logAdminAction($conn, $action, $description = null, $admin_id = null)
    {
        try {
            if ($admin_id === null && isset($_SESSION['admin']['id'])) {
                $admin_id = $_SESSION['admin']['id'];
            }
            if ($admin_id === null) {
                return false;
            }

            $stmt = $conn->prepare(
                "INSERT INTO admin_logs (admin_id, action, description, ip_address, user_agent)
                 VALUES (:admin_id, :action, :description, :ip_address, :user_agent)"
            );
            $stmt->bindValue(':admin_id', (int) $admin_id, PDO::PARAM_INT);
            $stmt->bindValue(':action', $action, PDO::PARAM_STR);
            $stmt->bindValue(':description', $description, PDO::PARAM_STR);
            $stmt->bindValue(':ip_address', client_ip(), PDO::PARAM_STR);
            $stmt->bindValue(':user_agent', substr((string) ($_SERVER['HTTP_USER_AGENT'] ?? ''), 0, 255), PDO::PARAM_STR);

            return $stmt->execute();
        } catch (PDOException $e) {
            error_log('logAdminAction error: ' . $e->getMessage());
            return false;
        }
    }
}
