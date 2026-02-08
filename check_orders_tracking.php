<?php
include 'config.php';
include 'database.php';

$db = new Database();
$conn = $db->getConnection();

// Check orders table structure
echo "=== Orders Table Structure ===\n\n";
$stmt = $conn->query("DESCRIBE orders");
$columns = $stmt->fetchAll(PDO::FETCH_ASSOC);

foreach ($columns as $column) {
    $key = $column['Key'] ? " [{$column['Key']}]" : "";
    echo "Column: {$column['Field']} | Type: {$column['Type']} | Null: {$column['Null']} | Key: {$column['Key']}{$key}\n";
}

// Check for existing orders with empty tracking_number
echo "\n=== Orders with Empty Tracking Number ===\n";
$stmt = $conn->query("SELECT id, order_number, tracking_number FROM orders WHERE tracking_number = '' OR tracking_number IS NULL");
$orders = $stmt->fetchAll(PDO::FETCH_ASSOC);

if (empty($orders)) {
    echo "No orders with empty tracking_number found.\n";
} else {
    echo "Found " . count($orders) . " order(s) with empty tracking_number:\n";
    foreach ($orders as $order) {
        echo "  ID: {$order['id']} | Order Number: {$order['order_number']} | Tracking: '{$order['tracking_number']}'\n";
    }
}

// Check if there are any duplicate tracking numbers
echo "\n=== Duplicate Tracking Numbers ===\n";
$stmt = $conn->query("SELECT tracking_number, COUNT(*) as count FROM orders WHERE tracking_number != '' AND tracking_number IS NOT NULL GROUP BY tracking_number HAVING count > 1");
$duplicates = $stmt->fetchAll(PDO::FETCH_ASSOC);

if (empty($duplicates)) {
    echo "No duplicate tracking numbers found.\n";
} else {
    echo "Found duplicate tracking numbers:\n";
    foreach ($duplicates as $dup) {
        echo "  Tracking Number: '{$dup['tracking_number']}' | Count: {$dup['count']}\n";
    }
}
