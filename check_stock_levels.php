<?php
include 'config.php';
include 'database.php';

$db = new Database();
$conn = $db->getConnection();

// Check all products and their stock
$stmt = $conn->query("SELECT id, name, stock_quantity FROM products ORDER BY name");
$results = $stmt->fetchAll(PDO::FETCH_ASSOC);

echo "=== Current Stock Levels ===\n\n";
foreach ($results as $row) {
    echo "ID: {$row['id']} | Name: {$row['name']} | Stock: {$row['stock_quantity']}\n";
}

// Specifically check Cadbury products
echo "\n=== Cadbury Products ===\n";
$stmt = $conn->query("SELECT id, name, stock_quantity FROM products WHERE name LIKE '%Cadbury%'");
$cadbury = $stmt->fetchAll(PDO::FETCH_ASSOC);
foreach ($cadbury as $row) {
    echo "ID: {$row['id']} | Name: {$row['name']} | Stock: {$row['stock_quantity']}\n";
}
