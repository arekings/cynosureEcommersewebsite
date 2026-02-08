<?php
include 'config.php';
include 'database.php';

$db = new Database();
$conn = $db->getConnection();

// Check order_items table structure
echo "=== Order Items Table Structure ===\n\n";
$stmt = $conn->query("DESCRIBE order_items");
$columns = $stmt->fetchAll(PDO::FETCH_ASSOC);

foreach ($columns as $column) {
    echo "Column: {$column['Field']} | Type: {$column['Type']} | Null: {$column['Null']} | Key: {$column['Key']}\n";
}

// Check if there's sample data
echo "\n=== Sample Data (if any) ===\n";
$stmt = $conn->query("SELECT * FROM order_items LIMIT 5");
$data = $stmt->fetchAll(PDO::FETCH_ASSOC);
if (empty($data)) {
    echo "No data in order_items table\n";
} else {
    foreach ($data as $row) {
        print_r($row);
        echo "\n";
    }
}
