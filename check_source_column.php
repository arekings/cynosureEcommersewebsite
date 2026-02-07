<?php
/**
 * Check source Column in Orders Table
 * This script checks if the source column exists in the orders table
 */

include 'config.php';
include 'database.php';

$database = new Database();
$conn = $database->getConnection();

echo "Checking for source column in orders table...\n\n";

try {
    // Get table structure
    $query = "DESCRIBE orders";
    $stmt = $conn->prepare($query);
    $stmt->execute();
    $columns = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Check if source column exists
    $has_source = false;
    foreach ($columns as $column) {
        if ($column['Field'] === 'source') {
            $has_source = true;
            break;
        }
    }

    if ($has_source) {
        echo "✓ source column exists in orders table.\n";
    } else {
        echo "✗ source column DOES NOT exist in orders table.\n";
        echo "\nAdding source column...\n";

        // Add the source column
        $alter_query = "ALTER TABLE orders
                         ADD COLUMN source ENUM('online', 'pos') DEFAULT 'online'
                         AFTER payment_status";
        $stmt = $conn->prepare($alter_query);
        $stmt->execute();

        echo "✓ source column added successfully to orders table.\n";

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
