<?php
include 'config.php';
include 'database.php';

$db = new Database();
$conn = $db->getConnection();

echo "=== CHECKING PRODUCTS TABLE ===\n";

// Count products
$stmt = $conn->query("SELECT COUNT(*) as count FROM products");
$count = $stmt->fetch(PDO::FETCH_ASSOC);
echo "Total products in database: " . $count['count'] . "\n\n";

// Show recent products
$stmt = $conn->query("SELECT * FROM products ORDER BY created_at DESC LIMIT 5");
$products = $stmt->fetchAll(PDO::FETCH_ASSOC);

if (empty($products)) {
    echo "No products found in database.\n";
} else {
    echo "Recent products:\n";
    foreach ($products as $product) {
        echo "ID: " . $product['id'] . "\n";
        echo "Name: " . $product['name'] . "\n";
        echo "Price: " . $product['price'] . "\n";
        echo "Category ID: " . $product['category_id'] . "\n";
        echo "Stock: " . $product['stock_quantity'] . "\n";
        echo "In Stock: " . ($product['in_stock'] ? 'Yes' : 'No') . "\n";
        echo "Created: " . $product['created_at'] . "\n";
        echo "-------------------\n";
    }
}

echo "\n=== CHECKING CATEGORIES TABLE ===\n";
$stmt = $conn->query("SELECT * FROM categories");
$categories = $stmt->fetchAll(PDO::FETCH_ASSOC);

if (empty($categories)) {
    echo "No categories found in database.\n";
} else {
    echo "Categories:\n";
    foreach ($categories as $category) {
        echo "ID: " . $category['id'] . ", Name: " . $category['name'] . "\n";
    }
}
?>
