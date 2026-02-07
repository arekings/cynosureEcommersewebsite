<?php
/**
 * Check All Tables and Columns
 * This script checks all tables and identifies missing columns
 */

include 'config.php';
include 'database.php';

$database = new Database();
$conn = $database->getConnection();

echo "========================================\n";
echo "COMPREHENSIVE TABLE CHECK\n";
echo "========================================\n\n";

// Define required columns for each table
$required_columns = [
    'orders' => [
        'payment_status' => "ENUM('pending', 'paid', 'failed', 'refunded') DEFAULT 'pending'",
        'source' => "ENUM('online', 'pos') DEFAULT 'online'",
        'shipping_address' => "TEXT"
    ],
    'users' => [
        'first_name' => "VARCHAR(100)",
        'last_name' => "VARCHAR(100)"
    ],
    'products' => [
        'stock_quantity' => "INT DEFAULT 0",
        'in_stock' => "TINYINT(1) DEFAULT 1"
    ],
    'order_items' => [
        'total_price' => "DECIMAL(10,2) DEFAULT 0.00"
    ]
];

// Define required tables
$required_tables = [
    'settings' => "CREATE TABLE IF NOT EXISTS `settings` (
        `id` INT AUTO_INCREMENT PRIMARY KEY,
        `key` VARCHAR(100) NOT NULL UNIQUE,
        `value` TEXT,
        `type` ENUM('string', 'number', 'boolean', 'json') DEFAULT 'string',
        `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        INDEX `idx_key` (`key`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
    'product_images' => "CREATE TABLE IF NOT EXISTS `product_images` (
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
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
];

$fixes_applied = 0;

// Check and create missing tables
echo "CHECKING TABLES\n";
echo "========================================\n";
foreach ($required_tables as $table => $create_sql) {
    echo "\nChecking $table table...\n";
    try {
        $check_query = "SHOW TABLES LIKE '$table'";
        $stmt = $conn->prepare($check_query);
        $stmt->execute();

        if ($stmt->rowCount() == 0) {
            echo "  Creating $table table...\n";
            $stmt = $conn->prepare($create_sql);
            $stmt->execute();
            echo "  ✓ $table table created\n";
            $fixes_applied++;
        } else {
            echo "  ✓ $table table exists\n";
        }
    } catch (PDOException $e) {
        echo "  ✗ Error: " . $e->getMessage() . "\n";
    }
}

// Check and add missing columns
echo "\n\nCHECKING COLUMNS\n";
echo "========================================\n";
foreach ($required_columns as $table => $columns) {
    echo "\nChecking $table table columns...\n";
    try {
        // Get existing columns
        $check_query = "DESCRIBE $table";
        $stmt = $conn->prepare($check_query);
        $stmt->execute();
        $existing_columns = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $existing_column_names = array_column($existing_columns, 'Field');

        foreach ($columns as $column_name => $column_type) {
            if (!in_array($column_name, $existing_column_names)) {
                echo "  Adding $column_name column to $table...\n";
                $alter_query = "ALTER TABLE $table ADD COLUMN $column_name $column_type";
                $stmt = $conn->prepare($alter_query);
                $stmt->execute();
                echo "  ✓ Added $column_name\n";
                $fixes_applied++;
            } else {
                echo "  ✓ $column_name exists\n";
            }
        }
    } catch (PDOException $e) {
        echo "  ✗ Error: " . $e->getMessage() . "\n";
    }
}

// Summary
echo "\n\n========================================\n";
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
