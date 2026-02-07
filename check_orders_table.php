<?php
/**
 * Check Orders Table Structure
 * This script checks the structure of the orders table
 */

include 'config.php';
include 'database.php';

$database = new Database();
$conn = $database->getConnection();

echo "Checking orders table structure...\n\n";

try {
    // Get table structure
    $query = "DESCRIBE orders";
    $stmt = $conn->prepare($query);
    $stmt->execute();
    $columns = $stmt->fetchAll(PDO::FETCH_ASSOC);

    echo "Orders table columns:\n";
    echo "========================\n";
    foreach ($columns as $column) {
        echo "- {$column['Field']} ({$column['Type']})\n";
    }

    echo "\n";

    // Check if payment_status column exists
    $has_payment_status = false;
    foreach ($columns as $column) {
        if ($column['Field'] === 'payment_status') {
            $has_payment_status = true;
            break;
        }
    }

    if ($has_payment_status) {
        echo "✓ payment_status column exists\n";
    } else {
        echo "✗ payment_status column DOES NOT exist\n";
        echo "\nYou need to add the payment_status column to the orders table.\n";
    }

} catch (PDOException $e) {
    echo "Error: " . $e->getMessage() . "\n";
    echo "\nThe orders table might not exist.\n";
}
