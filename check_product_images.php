<?php
// Check product images in database
error_reporting(E_ALL);
ini_set('display_errors', 1);

include 'config.php';
include 'database.php';

$database = new Database();
$conn = $database->getConnection();

echo "<h2>Product Images in Database</h2>";

// Check product_images table
$query = "SELECT pi.*, p.name as product_name 
          FROM product_images pi 
          LEFT JOIN products p ON pi.product_id = p.id 
          ORDER BY pi.product_id, pi.sort_order";
$stmt = $conn->prepare($query);
$stmt->execute();
$images = $stmt->fetchAll(PDO::FETCH_ASSOC);

echo "<h3>Total images: " . count($images) . "</h3>";

if (empty($images)) {
    echo "<p>No images found in product_images table.</p>";
} else {
    echo "<table border='1' cellpadding='5'>";
    echo "<tr><th>ID</th><th>Product ID</th><th>Product Name</th><th>Image URL</th><th>Is Primary</th><th>Sort Order</th><th>File Exists?</th></tr>";
    
    foreach ($images as $image) {
        $image_url = $image['image_url'];
        $file_path = __DIR__ . '/' . $image_url;
        $file_exists = file_exists($file_path);
        
        echo "<tr>";
        echo "<td>" . $image['id'] . "</td>";
        echo "<td>" . $image['product_id'] . "</td>";
        echo "<td>" . htmlspecialchars($image['product_name'] ?? 'N/A') . "</td>";
        echo "<td>" . htmlspecialchars($image_url) . "</td>";
        echo "<td>" . ($image['is_primary'] ? 'Yes' : 'No') . "</td>";
        echo "<td>" . $image['sort_order'] . "</td>";
        echo "<td style='color: " . ($file_exists ? 'green' : 'red') . ";'>" . ($file_exists ? 'Yes' : 'No') . "</td>";
        echo "</tr>";
    }
    
    echo "</table>";
}

// Check products table
echo "<h2>Products in Database</h2>";
$query = "SELECT id, name, image_url FROM products LIMIT 10";
$stmt = $conn->prepare($query);
$stmt->execute();
$products = $stmt->fetchAll(PDO::FETCH_ASSOC);

echo "<h3>Total products: " . count($products) . " (showing first 10)</h3>";

if (empty($products)) {
    echo "<p>No products found.</p>";
} else {
    echo "<table border='1' cellpadding='5'>";
    echo "<tr><th>ID</th><th>Name</th><th>Image URL</th><th>File Exists?</th></tr>";
    
    foreach ($products as $product) {
        $image_url = $product['image_url'];
        $file_path = __DIR__ . '/' . $image_url;
        $file_exists = file_exists($file_path);
        
        echo "<tr>";
        echo "<td>" . $product['id'] . "</td>";
        echo "<td>" . htmlspecialchars($product['name']) . "</td>";
        echo "<td>" . htmlspecialchars($image_url ?? 'NULL') . "</td>";
        echo "<td style='color: " . ($file_exists ? 'green' : 'red') . ";'>" . ($file_exists ? 'Yes' : 'No') . "</td>";
        echo "</tr>";
    }
    
    echo "</table>";
}

// Check actual files in assets/images/products/
echo "<h2>Files in assets/images/products/</h2>";
$images_dir = __DIR__ . '/assets/images/products/';
if (is_dir($images_dir)) {
    $files = scandir($images_dir);
    $image_files = array_filter($files, function($file) {
        return !in_array($file, ['.', '..']) && !is_dir($images_dir . $file);
    });
    
    echo "<h3>Total files: " . count($image_files) . "</h3>";
    echo "<ul>";
    foreach ($image_files as $file) {
        echo "<li>" . htmlspecialchars($file) . "</li>";
    }
    echo "</ul>";
} else {
    echo "<p>Directory does not exist.</p>";
}
?>
