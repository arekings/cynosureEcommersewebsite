<?php
session_start();
echo "<pre>";
echo "SESSION DATA:\n";
print_r($_SESSION);
echo "</pre>";

if (isset($_SESSION['cart'])) {
    echo "<h3>Cart Contents:</h3>";
    foreach ($_SESSION['cart'] as $item) {
        $product_id = $item['product']['id'];
        echo "Product ID: $product_id<br>";
        echo "Name: " . $item['product']['name'] . "<br>";
        echo "Quantity: " . $item['quantity'] . "<br>";
        echo "Price: " . $item['product']['price'] . "<br><br>";
    }
} else {
    echo "Cart is empty";
}
