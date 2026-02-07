<?php
/**
 * Fix Admin Database
 * This script checks and fixes all missing columns/tables needed for the admin dashboard
 */

include 'config.php';
include 'database.php';

$database = new Database();
$conn = $database->getConnection();

echo "========================================\n";
echo "ADMIN DATABASE FIX SCRIPT\n";
echo "========================================\n\n";

$fixes_applied = 0;

// Fix 1: Add payment_status column to orders table
echo "1. Checking payment_status column in orders table...\n";
try {
    $check_query = "SHOW COLUMNS FROM orders LIKE 'payment_status'";
    $stmt = $conn->prepare($check_query);
    $stmt->execute();

    if ($stmt->rowCount() == 0) {
        $alter_query = "ALTER TABLE orders
                         ADD COLUMN payment_status ENUM('pending', 'paid', 'failed', 'refunded') DEFAULT 'pending'
                         AFTER payment_method";
        $stmt = $conn->prepare($alter_query);
        $stmt->execute();
        echo "   ✓ payment_status column added\n";
        $fixes_applied++;
    } else {
        echo "   ✓ payment_status column already exists\n";
    }
} catch (PDOException $e) {
    echo "   ✗ Error: " . $e->getMessage() . "\n";
}

// Fix 2: Add source column to orders table
echo "\n2. Checking source column in orders table...\n";
try {
    $check_query = "SHOW COLUMNS FROM orders LIKE 'source'";
    $stmt = $conn->prepare($check_query);
    $stmt->execute();

    if ($stmt->rowCount() == 0) {
        $alter_query = "ALTER TABLE orders
                         ADD COLUMN source ENUM('online', 'pos') DEFAULT 'online'
                         AFTER payment_status";
        $stmt = $conn->prepare($alter_query);
        $stmt->execute();
        echo "   ✓ source column added\n";
        $fixes_applied++;
    } else {
        echo "   ✓ source column already exists\n";
    }
} catch (PDOException $e) {
    echo "   ✗ Error: " . $e->getMessage() . "\n";
}

// Fix 3: Check if admins table exists
echo "\n3. Checking admins table...\n";
try {
    $check_query = "SHOW TABLES LIKE 'admins'";
    $stmt = $conn->prepare($check_query);
    $stmt->execute();

    if ($stmt->rowCount() == 0) {
        echo "   ✗ admins table does not exist\n";
        echo "   Please run: admin_page/create_admin_tables.sql\n";
    } else {
        echo "   ✓ admins table exists\n";
    }
} catch (PDOException $e) {
    echo "   ✗ Error: " . $e->getMessage() . "\n";
}

// Fix 4: Check if admin_logs table exists
echo "\n4. Checking admin_logs table...\n";
try {
    $check_query = "SHOW TABLES LIKE 'admin_logs'";
    $stmt = $conn->prepare($check_query);
    $stmt->execute();

    if ($stmt->rowCount() == 0) {
        echo "   ✗ admin_logs table does not exist\n";
        echo "   Please run: admin_page/create_admin_tables.sql\n";
    } else {
        echo "   ✓ admin_logs table exists\n";
    }
} catch (PDOException $e) {
    echo "   ✗ Error: " . $e->getMessage() . "\n";
}

// Fix 5: Check if admin_permissions table exists
echo "\n5. Checking admin_permissions table...\n";
try {
    $check_query = "SHOW TABLES LIKE 'admin_permissions'";
    $stmt = $conn->prepare($check_query);
    $stmt->execute();

    if ($stmt->rowCount() == 0) {
        echo "   ✗ admin_permissions table does not exist\n";
        echo "   Please run: admin_page/create_admin_tables.sql\n";
    } else {
        echo "   ✓ admin_permissions table exists\n";
    }
} catch (PDOException $e) {
    echo "   ✗ Error: " . $e->getMessage() . "\n";
}

// Fix 6: Check if settings table exists
echo "\n6. Checking settings table...\n";
try {
    $check_query = "SHOW TABLES LIKE 'settings'";
    $stmt = $conn->prepare($check_query);
    $stmt->execute();

    if ($stmt->rowCount() == 0) {
        echo "   ✗ settings table does not exist\n";
        echo "   Creating settings table...\n";

        $create_query = "CREATE TABLE IF NOT EXISTS `settings` (
            `id` INT AUTO_INCREMENT PRIMARY KEY,
            `key` VARCHAR(100) NOT NULL UNIQUE,
            `value` TEXT,
            `type` ENUM('string', 'number', 'boolean', 'json') DEFAULT 'string',
            `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            INDEX `idx_key` (`key`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";

        $stmt = $conn->prepare($create_query);
        $stmt->execute();
        echo "   ✓ settings table created\n";
        $fixes_applied++;
    } else {
        echo "   ✓ settings table exists\n";
    }
} catch (PDOException $e) {
    echo "   ✗ Error: " . $e->getMessage() . "\n";
}

// Fix 7: Check users table for first_name and last_name columns
echo "\n7. Checking users table for required columns...\n";
try {
    $check_query = "DESCRIBE users";
    $stmt = $conn->prepare($check_query);
    $stmt->execute();
    $columns = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $required_columns = ['first_name', 'last_name'];
    $missing_columns = [];

    foreach ($required_columns as $col) {
        $exists = false;
        foreach ($columns as $column) {
            if ($column['Field'] === $col) {
                $exists = true;
                break;
            }
        }
        if (!$exists) {
            $missing_columns[] = $col;
        }
    }

    if (empty($missing_columns)) {
        echo "   ✓ All required columns exist in users table\n";
    } else {
        echo "   Adding missing columns to users table...\n";
        foreach ($missing_columns as $col) {
            $column_type = match($col) {
                'first_name' => "VARCHAR(100)",
                'last_name' => "VARCHAR(100)",
                default => "VARCHAR(255)"
            };

            $alter_query = "ALTER TABLE users ADD COLUMN $col $column_type";
            $stmt = $conn->prepare($alter_query);
            $stmt->execute();
            echo "   ✓ Added $col column\n";
            $fixes_applied++;
        }
    }
} catch (PDOException $e) {
    echo "   ✗ Error: " . $e->getMessage() . "\n";
}

// Fix 8: Check orders table for shipping_address column
echo "\n8. Checking orders table for shipping_address column...\n";
try {
    $check_query = "SHOW COLUMNS FROM orders LIKE 'shipping_address'";
    $stmt = $conn->prepare($check_query);
    $stmt->execute();

    if ($stmt->rowCount() == 0) {
        $alter_query = "ALTER TABLE orders
                         ADD COLUMN shipping_address TEXT
                         AFTER delivery_address";
        $stmt = $conn->prepare($alter_query);
        $stmt->execute();
        echo "   ✓ shipping_address column added\n";
        $fixes_applied++;
    } else {
        echo "   ✓ shipping_address column already exists\n";
    }
} catch (PDOException $e) {
    echo "   ✗ Error: " . $e->getMessage() . "\n";
}

// Fix 9: Check products table for stock_quantity and in_stock columns
echo "\n9. Checking products table for required columns...\n";
try {
    $check_query = "DESCRIBE products";
    $stmt = $conn->prepare($check_query);
    $stmt->execute();
    $columns = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $required_columns = ['stock_quantity', 'in_stock'];
    $missing_columns = [];

    foreach ($required_columns as $col) {
        $exists = false;
        foreach ($columns as $column) {
            if ($column['Field'] === $col) {
                $exists = true;
                break;
            }
        }
        if (!$exists) {
            $missing_columns[] = $col;
        }
    }

    if (empty($missing_columns)) {
        echo "   ✓ All required columns exist in products table\n";
    } else {
        echo "   Adding missing columns to products table...\n";
        foreach ($missing_columns as $col) {
            $column_type = match($col) {
                'stock_quantity' => "INT DEFAULT 0",
                'in_stock' => "TINYINT(1) DEFAULT 1",
                default => "VARCHAR(255)"
            };

            $alter_query = "ALTER TABLE products ADD COLUMN $col $column_type";
            $stmt = $conn->prepare($alter_query);
            $stmt->execute();
            echo "   ✓ Added $col column\n";
            $fixes_applied++;
        }
    }
} catch (PDOException $e) {
    echo "   ✗ Error: " . $e->getMessage() . "\n";
}

// Fix 10: Check if product_images table exists
echo "\n10. Checking product_images table...\n";
try {
    $check_query = "SHOW TABLES LIKE 'product_images'";
    $stmt = $conn->prepare($check_query);
    $stmt->execute();

    if ($stmt->rowCount() == 0) {
        echo "   Creating product_images table...\n";

        $create_query = "CREATE TABLE `product_images` (
            `id` INT AUTO_INCREMENT PRIMARY KEY,
            `product_id` INT NOT NULL,
            `image_url` VARCHAR(500) NOT NULL,
            `is_primary` TINYINT(1) DEFAULT 0,
            `sort_order` INT DEFAULT 0,
            `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            FOREIGN KEY (`product_id`) REFERENCES `products`(`id`) ON DELETE CASCADE,
            INDEX `idx_product_id` (`product_id`),
            INDEX `idx_is_primary` (`is_primary`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";

        $stmt = $conn->prepare($create_query);
        $stmt->execute();
        echo "   ✓ product_images table created\n";
        $fixes_applied++;
    } else {
        echo "   ✓ product_images table exists\n";
    }
} catch (PDOException $e) {
    echo "   ✗ Error: " . $e->getMessage() . "\n";
}

// Fix 11: Check order_items table for total_price column
echo "\n11. Checking order_items table for total_price column...\n";
try {
    $check_query = "SHOW COLUMNS FROM order_items LIKE 'total_price'";
    $stmt = $conn->prepare($check_query);
    $stmt->execute();

    if ($stmt->rowCount() == 0) {
        $alter_query = "ALTER TABLE order_items
                         ADD COLUMN total_price DECIMAL(10,2) DEFAULT 0.00";
        $stmt = $conn->prepare($alter_query);
        $stmt->execute();
        echo "   ✓ total_price column added\n";
        $fixes_applied++;
    } else {
        echo "   ✓ total_price column already exists\n";
    }
} catch (PDOException $e) {
    echo "   ✗ Error: " . $e->getMessage() . "\n";
}

// Summary
echo "\n========================================\n";
echo "SUMMARY\n";
echo "========================================\n";
echo "Fixes applied: $fixes_applied\n";
echo "\n";

if ($fixes_applied > 0) {
    echo "✓ Database has been fixed successfully!\n";
} else {
    echo "✓ Database is already up to date!\n";
}

echo "\nYou can now login to the admin dashboard.\n";
echo "Username: admin\n";
echo "Password: admin123\n";
echo "========================================\n";
