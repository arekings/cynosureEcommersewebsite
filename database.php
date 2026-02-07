<?php
// Enable error reporting for debugging
error_reporting(E_ALL);
ini_set('display_errors', 1);

if (!class_exists('Database')) {
    class Database
    {
        private $host = 'localhost';
        private $db_name = 'cynosure_market';
        private $username = 'root';
        private $password = '';
        public $conn;

        public function getConnection()
        {
            $this->conn = null;
            try {
                $this->conn = new PDO("mysql:host=" . $this->host . ";dbname=" . $this->db_name, $this->username, $this->password);
                $this->conn->exec("set names utf8");
                $this->conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
            } catch (PDOException $exception) {
                error_log("Connection error: " . $exception->getMessage());
                throw new Exception("Database connection failed. Please try again later.");
            }
            return $this->conn;
        }
    }
}

if (!function_exists('getCategories')) {
    function getCategories($conn)
    {
        try {
            $query = "SELECT * FROM categories ORDER BY name";
            $stmt = $conn->prepare($query);
            $stmt->execute();
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log("getCategories error: " . $e->getMessage());
            return [];
        }
    }
}

if (!function_exists('getProducts')) {
    function getProducts($conn, $category_id = null, $limit = null)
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

            $sql .= " ORDER BY p.created_at DESC";

            if ($limit) {
                $sql .= " LIMIT :limit";
                $params[':limit'] = $limit;
            }

            $stmt = $conn->prepare($sql);

            foreach ($params as $key => $value) {
                if ($key === ':limit') {
                    $stmt->bindValue($key, $value, PDO::PARAM_INT);
                } else {
                    $stmt->bindValue($key, $value);
                }
            }

            $stmt->execute();
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log("getProducts error: " . $e->getMessage());
            return [];
        }
    }
}

if (!function_exists('getProduct')) {
    function getProduct($conn, $id)
    {
        try {
            $query = "SELECT p.*, c.name as category_name 
                      FROM products p 
                      JOIN categories c ON p.category_id = c.id 
                      WHERE p.id = :id";
            $stmt = $conn->prepare($query);
            $stmt->bindParam(':id', $id);
            $stmt->execute();
            return $stmt->fetch(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log("getProduct error: " . $e->getMessage());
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

if (!function_exists('getUserOrders')) {
    function getUserOrders($conn, $user_id)
    {
        try {
            $query = "SELECT o.*, 
                             COUNT(oi.id) as item_count,
                             SUM(oi.quantity) as total_quantity
                      FROM orders o 
                      LEFT JOIN order_items oi ON o.id = oi.order_id 
                      WHERE o.user_id = :user_id 
                      GROUP BY o.id 
                      ORDER BY o.created_at DESC";

            $stmt = $conn->prepare($query);
            $stmt->bindParam(':user_id', $user_id);
            $stmt->execute();
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log("getUserOrders error: " . $e->getMessage());
            return [];
        }
    }
}

if (!function_exists('getAdminStats')) {
    function getAdminStats($conn)
    {
        $stats = [];

        $query = "SELECT COALESCE(SUM(total_amount), 0) as total_revenue FROM orders WHERE payment_status = 'paid'";
        $stmt = $conn->prepare($query);
        $stmt->execute();
        $stats['total_revenue'] = $stmt->fetch(PDO::FETCH_ASSOC)['total_revenue'];

        $query = "SELECT COUNT(*) as total_orders FROM orders";
        $stmt = $conn->prepare($query);
        $stmt->execute();
        $stats['total_orders'] = $stmt->fetch(PDO::FETCH_ASSOC)['total_orders'];

        $query = "SELECT COUNT(*) as online_orders FROM orders WHERE source = 'online'";
        $stmt = $conn->prepare($query);
        $stmt->execute();
        $stats['online_orders'] = $stmt->fetch(PDO::FETCH_ASSOC)['online_orders'];

        $query = "SELECT COUNT(*) as pos_orders FROM orders WHERE source = 'pos'";
        $stmt = $conn->prepare($query);
        $stmt->execute();
        $stats['pos_orders'] = $stmt->fetch(PDO::FETCH_ASSOC)['pos_orders'];

        $query = "SELECT COUNT(*) as total_customers FROM users";
        $stmt = $conn->prepare($query);
        $stmt->execute();
        $stats['total_customers'] = $stmt->fetch(PDO::FETCH_ASSOC)['total_customers'];

        $query = "SELECT COUNT(*) as total_products FROM products";
        $stmt = $conn->prepare($query);
        $stmt->execute();
        $stats['total_products'] = $stmt->fetch(PDO::FETCH_ASSOC)['total_products'];

        $query = "SELECT o.*, 
                         u.first_name, u.last_name,
                         CASE 
                             WHEN u.first_name IS NULL THEN 
                                 JSON_UNQUOTE(JSON_EXTRACT(o.shipping_address, '$.first_name'))
                             ELSE u.first_name 
                         END as display_first_name,
                         CASE 
                             WHEN u.last_name IS NULL THEN 
                                 JSON_UNQUOTE(JSON_EXTRACT(o.shipping_address, '$.last_name'))
                             ELSE u.last_name 
                         END as display_last_name
                   FROM orders o 
                   LEFT JOIN users u ON o.user_id = u.id 
                   ORDER BY o.created_at DESC 
                   LIMIT 5";
        $stmt = $conn->prepare($query);
        $stmt->execute();
        $stats['recent_orders'] = $stmt->fetchAll(PDO::FETCH_ASSOC);

        return $stats;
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
                $params[':limit'] = $limit;
                $params[':offset'] = $offset;
            }

            $stmt = $conn->prepare($query);

            foreach ($params as $key => $value) {
                if ($key === ':limit' || $key === ':offset') {
                    $stmt->bindValue($key, $value, PDO::PARAM_INT);
                } else {
                    $stmt->bindValue($key, $value);
                }
            }

            $stmt->execute();
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log("getAllOrders error: " . $e->getMessage());
            return [];
        }
    }
}

if (!function_exists('updateOrderStatus')) {
    function updateOrderStatus($conn, $order_id, $status, $tracking_number = null, $estimated_delivery = null)
    {
        try {
            $updates = ['status' => $status];
            $timestamp_fields = [
                'confirmed' => 'confirmed_at',
                'processing' => 'processing_at',
                'shipped' => 'shipped_at',
                'delivered' => 'delivered_at'
            ];

            if (isset($timestamp_fields[$status])) {
                $updates[$timestamp_fields[$status]] = date('Y-m-d H:i:s');
            }

            if ($tracking_number) {
                $updates['tracking_number'] = $tracking_number;
            }

            if ($estimated_delivery) {
                $updates['estimated_delivery'] = $estimated_delivery;
            }

            $set_parts = [];
            $params = [':id' => $order_id];

            foreach ($updates as $key => $value) {
                $set_parts[] = "$key = :$key";
                $params[":$key"] = $value;
            }

            $query = "UPDATE orders SET " . implode(', ', $set_parts) . " WHERE id = :id";
            $stmt = $conn->prepare($query);

            foreach ($params as $key => $value) {
                $stmt->bindValue($key, $value);
            }

            return $stmt->execute();
        } catch (PDOException $e) {
            error_log("updateOrderStatus error: " . $e->getMessage());
            return false;
        }
    }
}

if (!function_exists('getAllUsers')) {
    function getAllUsers($conn, $limit = null, $offset = 0)
    {
        try {
            $query = "SELECT * FROM users ORDER BY created_at DESC";

            if ($limit) {
                $query .= " LIMIT :limit OFFSET :offset";
            }

            $stmt = $conn->prepare($query);

            if ($limit) {
                $stmt->bindParam(':limit', $limit, PDO::PARAM_INT);
                $stmt->bindParam(':offset', $offset, PDO::PARAM_INT);
            }

            $stmt->execute();
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log("getAllUsers error: " . $e->getMessage());
            return [];
        }
    }
}

if (!function_exists('getOrderDetails')) {
    function getOrderDetails($conn, $order_id)
    {
        try {
            $query = "SELECT o.*, 
                             u.first_name, u.last_name, u.email, u.phone
                      FROM orders o 
                      LEFT JOIN users u ON o.user_id = u.id 
                      WHERE o.id = :order_id";

            $stmt = $conn->prepare($query);
            $stmt->bindParam(':order_id', $order_id);
            $stmt->execute();

            $order = $stmt->fetch(PDO::FETCH_ASSOC);

            if ($order) {
                $query = "SELECT oi.*, p.name as product_name, p.image_url 
                          FROM order_items oi 
                          LEFT JOIN products p ON oi.product_id = p.id 
                          WHERE oi.order_id = :order_id";
                $stmt = $conn->prepare($query);
                $stmt->bindParam(':order_id', $order_id);
                $stmt->execute();
                $order['items'] = $stmt->fetchAll(PDO::FETCH_ASSOC);
            }

            return $order;
        } catch (PDOException $e) {
            error_log("getOrderDetails error: " . $e->getMessage());
            return false;
        }
    }
}

if (!function_exists('getOrderStatsBySource')) {
    function getOrderStatsBySource($conn)
    {
        try {
            $query = "SELECT 
                        source,
                        COUNT(*) as total_orders,
                        SUM(CASE WHEN payment_status = 'paid' THEN total_amount ELSE 0 END) as total_revenue,
                        SUM(CASE WHEN status = 'delivered' THEN 1 ELSE 0 END) as completed_orders,
                        SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END) as pending_orders
                      FROM orders 
                      GROUP BY source";

            $stmt = $conn->prepare($query);
            $stmt->execute();

            $result = $stmt->fetchAll(PDO::FETCH_ASSOC);

            // Format the result as an associative array by source
            $stats = [];
            foreach ($result as $row) {
                $stats[$row['source']] = $row;
            }

            return $stats;
        } catch (PDOException $e) {
            error_log("getOrderStatsBySource error: " . $e->getMessage());
            return [];
        }
    }
}

if (!function_exists('getDailySales')) {
    function getDailySales($conn, $days = 7)
    {
        try {
            $query = "SELECT 
                        DATE(created_at) as date,
                        source,
                        COUNT(*) as order_count,
                        SUM(CASE WHEN payment_status = 'paid' THEN total_amount ELSE 0 END) as total_sales
                      FROM orders 
                      WHERE created_at >= DATE_SUB(CURDATE(), INTERVAL :days DAY)
                      GROUP BY DATE(created_at), source
                      ORDER BY date DESC";

            $stmt = $conn->prepare($query);
            $stmt->bindParam(':days', $days, PDO::PARAM_INT);
            $stmt->execute();

            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log("getDailySales error: " . $e->getMessage());
            return [];
        }
    }
}

if (!function_exists('updateProductStock')) {
    function updateProductStock($conn, $order_id)
    {
        try {
            $query = "SELECT product_id, quantity FROM order_items WHERE order_id = :order_id";
            $stmt = $conn->prepare($query);
            $stmt->bindParam(':order_id', $order_id);
            $stmt->execute();
            $items = $stmt->fetchAll(PDO::FETCH_ASSOC);

            foreach ($items as $item) {
                $update_query = "UPDATE products SET stock_quantity = stock_quantity - :quantity WHERE id = :product_id";
                $update_stmt = $conn->prepare($update_query);
                $update_stmt->bindParam(':quantity', $item['quantity']);
                $update_stmt->bindParam(':product_id', $item['product_id']);
                $update_stmt->execute();
            }

            return true;
        } catch (PDOException $e) {
            error_log("updateProductStock error: " . $e->getMessage());
            return false;
        }
    }
}

if (!function_exists('getSetting')) {
    function getSetting($conn, $key, $default = null)
    {
        try {
            $query = "SELECT value FROM settings WHERE `key` = :key";
            $stmt = $conn->prepare($query);
            $stmt->bindParam(':key', $key);
            $stmt->execute();

            $result = $stmt->fetch(PDO::FETCH_ASSOC);
            return $result ? $result['value'] : $default;
        } catch (PDOException $e) {
            error_log("getSetting error: " . $e->getMessage());
            return $default;
        }
    }
}

if (!function_exists('sendEmailNotification')) {
    function sendEmailNotification($conn, $template_name, $to_email, $variables = [])
    {
        try {
            $query = "SELECT * FROM email_templates WHERE name = :name AND is_active = 1";
            $stmt = $conn->prepare($query);
            $stmt->bindParam(':name', $template_name);
            $stmt->execute();
            $template = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$template) {
                return false;
            }

            $subject = $template['subject'];
            $content = $template['content'];

            foreach ($variables as $key => $value) {
                $subject = str_replace('{' . $key . '}', $value, $subject);
                $content = str_replace('{' . $key . '}', $value, $content);
            }

            error_log("Email notification prepared: To: $to_email, Subject: $subject");

            return true;
        } catch (PDOException $e) {
            error_log("sendEmailNotification error: " . $e->getMessage());
            return false;
        }
    }
}

// Function to log admin actions
if (!function_exists('logAdminAction')) {
    function logAdminAction($conn, $action, $description = null, $admin_id = null)
    {
        try {
            if ($admin_id === null && isset($_SESSION['admin_id'])) {
                $admin_id = $_SESSION['admin_id'];
            }

            $query = "INSERT INTO admin_logs (admin_id, action, description, ip_address, user_agent) 
                      VALUES (:admin_id, :action, :description, :ip_address, :user_agent)";

            $stmt = $conn->prepare($query);
            $stmt->bindParam(':admin_id', $admin_id);
            $stmt->bindParam(':action', $action);
            $stmt->bindParam(':description', $description);
            $stmt->bindParam(':ip_address', $_SERVER['REMOTE_ADDR']);
            $stmt->bindParam(':user_agent', $_SERVER['HTTP_USER_AGENT']);

            return $stmt->execute();
        } catch (PDOException $e) {
            error_log("logAdminAction error: " . $e->getMessage());
            return false;
        }
    }
}
