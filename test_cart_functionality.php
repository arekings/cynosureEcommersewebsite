<?php
/**
 * Test script to verify cart functionality
 * This script tests the add-to-cart.php file with different actions
 */

// Start session
session_start();

// Include required files
require_once 'config.php';
require_once 'database.php';

echo "<h1>Cart Functionality Test</h1>";
echo "<hr>";

// Test 1: Clear cart
echo "<h2>Test 1: Clear Cart</h2>";
$_SESSION['cart'] = [];
echo "Cart cleared.<br>";
echo "Cart items: " . count($_SESSION['cart']) . "<br>";
echo "<hr>";

// Test 2: Add item to cart
echo "<h2>Test 2: Add Item to Cart</h2>";
$database = new Database();
$conn = $database->getConnection();

// Get a product from database
$query = "SELECT id, name, price FROM products LIMIT 1";
$stmt = $conn->prepare($query);
$stmt->execute();
$product = $stmt->fetch(PDO::FETCH_ASSOC);

if ($product) {
    echo "Using product: " . htmlspecialchars($product['name']) . " (ID: " . $product['id'] . ")<br>";
    
    // Simulate add-to-cart request
    $_POST['product_id'] = $product['id'];
    $_POST['quantity'] = 2;
    $_POST['action'] = 'add';
    
    // Include add-to-cart.php
    ob_start();
    include 'add-to-cart.php';
    $response = ob_get_clean();
    
    echo "Response: " . htmlspecialchars($response) . "<br>";
    echo "Cart items: " . count($_SESSION['cart']) . "<br>";
    if (!empty($_SESSION['cart'])) {
        echo "First item quantity: " . $_SESSION['cart'][0]['quantity'] . "<br>";
    }
} else {
    echo "No products found in database.<br>";
}
echo "<hr>";

// Test 3: Update quantity (increase)
echo "<h2>Test 3: Update Quantity (Increase)</h2>";
if (!empty($_SESSION['cart'])) {
    $_POST['product_id'] = $_SESSION['cart'][0]['product']['id'];
    $_POST['quantity'] = $_SESSION['cart'][0]['quantity'] + 1;
    $_POST['action'] = 'update';
    
    ob_start();
    include 'add-to-cart.php';
    $response = ob_get_clean();
    
    echo "Response: " . htmlspecialchars($response) . "<br>";
    echo "First item quantity: " . $_SESSION['cart'][0]['quantity'] . "<br>";
} else {
    echo "Cart is empty.<br>";
}
echo "<hr>";

// Test 4: Update quantity (decrease)
echo "<h2>Test 4: Update Quantity (Decrease)</h2>";
if (!empty($_SESSION['cart'])) {
    $_POST['product_id'] = $_SESSION['cart'][0]['product']['id'];
    $_POST['quantity'] = $_SESSION['cart'][0]['quantity'] - 1;
    $_POST['action'] = 'update';
    
    ob_start();
    include 'add-to-cart.php';
    $response = ob_get_clean();
    
    echo "Response: " . htmlspecialchars($response) . "<br>";
    echo "First item quantity: " . $_SESSION['cart'][0]['quantity'] . "<br>";
} else {
    echo "Cart is empty.<br>";
}
echo "<hr>";

// Test 5: Remove item
echo "<h2>Test 5: Remove Item</h2>";
if (!empty($_SESSION['cart'])) {
    $_POST['product_id'] = $_SESSION['cart'][0]['product']['id'];
    $_POST['action'] = 'remove';
    
    ob_start();
    include 'add-to-cart.php';
    $response = ob_get_clean();
    
    echo "Response: " . htmlspecialchars($response) . "<br>";
    echo "Cart items: " . count($_SESSION['cart']) . "<br>";
} else {
    echo "Cart is empty.<br>";
}
echo "<hr>";

echo "<h2>All Tests Complete</h2>";
echo "<p>You can now test the cart functionality in the browser by visiting <a href='cart.php'>cart.php</a></p>";
?>
