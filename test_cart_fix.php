<?php
// Test script to verify cart structure fix
session_start();

// Simulate cart structure as created by add-to-cart.php
$_SESSION['cart'] = [
    [
        'product' => [
            'id' => 4,
            'name' => 'Cadbury Dairy Milk Chocolate',
            'price' => 150.00,
            'image' => 'assets/images/products/cadbury-dairy-milk-chocolate-6986b523f0968.jfif',
            'category' => 'Sweets'
        ],
        'quantity' => 2
    ],
    [
        'product' => [
            'id' => 1,
            'name' => 'Assorted Sweets',
            'price' => 200.00,
            'image' => 'assets/images/products/assorted-sweets-68fc742d3346f.png',
            'category' => 'Sweets'
        ],
        'quantity' => 3
    ]
];

echo "=== Testing Cart Structure Fix ===\n\n";

echo "Cart Structure:\n";
echo "The cart is an indexed array (not associative with product IDs as keys)\n\n";

echo "Testing iteration (CORRECT way):\n";
foreach ($_SESSION['cart'] as $item) {
    $product = $item['product'];
    $product_id = $product['id'];
    echo "Product ID: $product_id | Name: {$product['name']} | Quantity: {$item['quantity']}\n";
}

echo "\nTesting iteration (OLD INCORRECT way - would show array index as product ID):\n";
foreach ($_SESSION['cart'] as $product_id => $item) {
    echo "Key (WRONGLY used as product ID): $product_id | Actual Product ID: {$item['product']['id']} | Name: {$item['product']['name']}\n";
}

echo "\n=== Summary ===\n";
echo "The fix ensures that \$product_id is correctly extracted from \$item['product']['id']\n";
echo "instead of using the array index (0, 1, 2, etc.) as the product ID.\n";
echo "This prevents the 'Insufficient stock' error caused by querying with wrong product IDs.\n";
