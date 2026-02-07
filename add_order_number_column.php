<?php
require 'database.php';

$database = new Database();
$conn = $database->getConnection();

try {
    // Check if order_number column already exists
    $check_query = "SHOW COLUMNS FROM orders LIKE 'order_number'";
    $stmt = $conn->query($check_query);
    $column_exists = $stmt->fetch();

    if (!$column_exists) {
        // Add order_number column to orders table
        $alter_query = "ALTER TABLE orders ADD COLUMN order_number VARCHAR(50) AFTER id";
        $conn->exec($alter_query);
        echo "SUCCESS: order_number column added to orders table\n";
    } else {
        echo "INFO: order_number column already exists in orders table\n";
    }

    // Check if mpesa_receipt column already exists
    $check_query = "SHOW COLUMNS FROM orders LIKE 'mpesa_receipt'";
    $stmt = $conn->query($check_query);
    $column_exists = $stmt->fetch();

    if (!$column_exists) {
        // Add mpesa_receipt column to orders table
        $alter_query = "ALTER TABLE orders ADD COLUMN mpesa_receipt VARCHAR(100) AFTER payment_status";
        $conn->exec($alter_query);
        echo "SUCCESS: mpesa_receipt column added to orders table\n";
    } else {
        echo "INFO: mpesa_receipt column already exists in orders table\n";
    }

    // Check if stock_logs table exists
    $check_table = "SHOW TABLES LIKE 'stock_logs'";
    $stmt = $conn->query($check_table);
    $table_exists = $stmt->fetch();

    if (!$table_exists) {
        // Create stock_logs table for auditing
        $create_query = "CREATE TABLE stock_logs (
            id INT AUTO_INCREMENT PRIMARY KEY,
            product_id INT NOT NULL,
            order_id INT NOT NULL,
            change_type ENUM('sale', 'restock', 'adjustment') NOT NULL,
            quantity_before INT NOT NULL,
            quantity_after INT NOT NULL,
            notes TEXT,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            INDEX idx_product (product_id),
            INDEX idx_order (order_id),
            INDEX idx_created (created_at)
        )";
        $conn->exec($create_query);
        echo "SUCCESS: stock_logs table created\n";
    } else {
        echo "INFO: stock_logs table already exists\n";
    }

    echo "\nAll database updates completed successfully!\n";

} catch (PDOException $e) {
    echo "ERROR: " . $e->getMessage() . "\n";
    exit(1);
}
?>
