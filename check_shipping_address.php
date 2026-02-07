<?php
/**
 * Check and Add shipping_address Column to Orders Table
 * This script checks if the shipping_address column exists and adds it if missing
 */

include 'config.php';
include 'database.php';

$database = new Database();
$conn = $database->getConnection();

echo "Checking for shipping_address column in orders table...\n\n";

try {
    // Get table structure
    $query = "DESCRIBE orders";
    $stmt = $conn->prepare($query);
    $stmt->execute();
    $columns = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Check if shipping_address column exists
    $has_shipping_address = false;
    foreach ($columns as $column) {
        if ($column['Field'] === 'shipping_address') {
            $has_shipping_address = true;
            break;
        }
    }

    if ($has_shipping_address) {
        echo "✓ shipping_address column exists in orders table.\n";
    } else {
        echo "✗ shipping_address column DOES NOT exist in orders table.\n";
        echo "\nAdding shipping_address column...\n";

        // Add the shipping_address column
        $alter_query = "ALTER TABLE orders
                         ADD COLUMN shipping_address TEXT
                         AFTER delivery_address";
        $stmt = $conn->prepare($alter_query);
        $stmt->execute();

        echo "✓ shipping_address column added successfully to orders table.\n";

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
    }

    echo "\n✓ Orders table is now complete.\n";

} catch (PDOException $e) {
    echo "✗ Error: " . $e->getMessage() . "\n";
}
