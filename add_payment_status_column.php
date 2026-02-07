<?php
/**
 * Add payment_status Column to Orders Table
 * This script adds the missing payment_status column to the orders table
 */

include 'config.php';
include 'database.php';

$database = new Database();
$conn = $database->getConnection();

echo "Adding payment_status column to orders table...\n\n";

try {
    // Check if column already exists
    $check_query = "SHOW COLUMNS FROM orders LIKE 'payment_status'";
    $stmt = $conn->prepare($check_query);
    $stmt->execute();

    if ($stmt->rowCount() > 0) {
        echo "✓ payment_status column already exists in orders table.\n";
    } else {
        // Add the payment_status column
        $alter_query = "ALTER TABLE orders
                         ADD COLUMN payment_status ENUM('pending', 'paid', 'failed', 'refunded') DEFAULT 'pending'
                         AFTER payment_method";
        $stmt = $conn->prepare($alter_query);
        $stmt->execute();

        echo "✓ payment_status column added successfully to orders table.\n";
    }

    // Verify the column was added
    $verify_query = "DESCRIBE orders";
    $stmt = $conn->prepare($verify_query);
    $stmt->execute();
    $columns = $stmt->fetchAll(PDO::FETCH_ASSOC);

    echo "\nUpdated orders table structure:\n";
    echo "================================\n";
    foreach ($columns as $column) {
        echo "- {$column['Field']} ({$column['Type']})\n";
    }

    echo "\n✓ Orders table is now ready for admin dashboard.\n";

} catch (PDOException $e) {
    echo "✗ Error: " . $e->getMessage() . "\n";
    echo "\nFailed to add payment_status column.\n";
}
