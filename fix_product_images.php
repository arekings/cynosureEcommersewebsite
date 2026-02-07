<?php
// Fix product images in database
error_reporting(E_ALL);
ini_set('display_errors', 1);

include 'config.php';
include 'database.php';

$database = new Database();
$conn = $database->getConnection();

echo "<h2>Fixing Product Images</h2>";

// Get all products
$query = "SELECT id, name, image_url FROM products";
$stmt = $conn->prepare($query);
$stmt->execute();
$products = $stmt->fetchAll(PDO::FETCH_ASSOC);

echo "<h3>Found " . count($products) . " products</h3>";

// Get all files in assets/images/products/
$images_dir = __DIR__ . '/assets/images/products/';
$files = scandir($images_dir);
$image_files = array_filter($files, function($file) use ($images_dir) {
    $file_path = $images_dir . $file;
    return !in_array($file, ['.', '..']) && !is_dir($file_path) && $file !== '.htaccess';
});

echo "<h3>Found " . count($image_files) . " image files</h3>";

// Map product names to image files
$product_image_map = [
    'Assorted Sweets' => 'assorted-sweets-68fc742d3346f.png',
    'Premium Maize' => 'premium-maize-68fc7465c8428.png',
    'Basmati Rice' => 'basmati-rice-68fc747bed389.png',
    'Cadbury Dairy Milk Chocolate' => 'cadbury-dairy-milk-chocolate-6986b523f0968.jfif',
    'Gummy Bears' => 'gummy-bears-6986bc0f71391.jfif',
    'Oreo Cookies' => 'oreo-cookies-6976abe89fcbe.jfif',
];

// Update products table with local images
echo "<h3>Updating products table...</h3>";
$updated = 0;
foreach ($products as $product) {
    $product_name = $product['name'];
    if (isset($product_image_map[$product_name])) {
        $local_image = 'assets/images/products/' . $product_image_map[$product_name];
        $update_query = "UPDATE products SET image_url = :image_url WHERE id = :id";
        $update_stmt = $conn->prepare($update_query);
        $update_stmt->bindParam(':image_url', $local_image);
        $update_stmt->bindParam(':id', $product['id']);
        
        if ($update_stmt->execute()) {
            echo "<p>Updated product ID {$product['id']} ({$product_name}) with image: {$local_image}</p>";
            $updated++;
        }
    }
}

echo "<h3>Updated {$updated} products</h3>";

// Clear and repopulate product_images table
echo "<h3>Rebuilding product_images table...</h3>";
$conn->exec("DELETE FROM product_images");

$inserted = 0;
foreach ($products as $product) {
    $product_name = $product['name'];
    if (isset($product_image_map[$product_name])) {
        $local_image = 'assets/images/products/' . $product_image_map[$product_name];
        
        $insert_query = "INSERT INTO product_images (product_id, image_url, is_primary, sort_order) VALUES (:product_id, :image_url, 1, 0)";
        $insert_stmt = $conn->prepare($insert_query);
        $insert_stmt->bindParam(':product_id', $product['id']);
        $insert_stmt->bindParam(':image_url', $local_image);
        
        if ($insert_stmt->execute()) {
            echo "<p>Added image for product ID {$product['id']} ({$product_name}): {$local_image}</p>";
            $inserted++;
        }
    }
}

echo "<h3>Inserted {$inserted} product images</h3>";

// Verify the changes
echo "<h3>Verification:</h3>";
$query = "SELECT p.id, p.name, p.image_url as product_image, pi.image_url as primary_image 
          FROM products p 
          LEFT JOIN product_images pi ON p.id = pi.product_id AND pi.is_primary = 1 
          ORDER BY p.id";
$stmt = $conn->prepare($query);
$stmt->execute();
$results = $stmt->fetchAll(PDO::FETCH_ASSOC);

echo "<table border='1' cellpadding='5'>";
echo "<tr><th>ID</th><th>Name</th><th>Product Image</th><th>Primary Image</th><th>File Exists?</th></tr>";

foreach ($results as $result) {
    $image_url = $result['primary_image'] ?? $result['product_image'];
    $file_path = __DIR__ . '/' . $image_url;
    $file_exists = file_exists($file_path);
    
    echo "<tr>";
    echo "<td>" . $result['id'] . "</td>";
    echo "<td>" . htmlspecialchars($result['name']) . "</td>";
    echo "<td>" . htmlspecialchars($result['product_image'] ?? 'NULL') . "</td>";
    echo "<td>" . htmlspecialchars($result['primary_image'] ?? 'NULL') . "</td>";
    echo "<td style='color: " . ($file_exists ? 'green' : 'red') . ";'>" . ($file_exists ? 'Yes' : 'No') . "</td>";
    echo "</tr>";
}

echo "</table>";
echo "<h3>Done! Product images have been fixed.</h3>";
?>
