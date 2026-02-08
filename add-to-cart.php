<?php
// Start session if not already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Set JSON response header
header('Content-Type: application/json');

// Include database connection
require_once 'config.php';
require_once 'database.php';

try {
    // Get POST data
    $product_id = isset($_POST['product_id']) ? intval($_POST['product_id']) : 0;
    $quantity = isset($_POST['quantity']) ? intval($_POST['quantity']) : 1;
    $action = isset($_POST['action']) ? $_POST['action'] : 'add';
    
    // Validate input
    if ($product_id <= 0) {
        throw new Exception('Invalid product ID');
    }
    
    // For update action, allow negative quantities (for reducing quantity)
    // For add action, quantity must be positive
    if ($action === 'add' && $quantity <= 0) {
        throw new Exception('Invalid quantity');
    }
    
    // For update action, quantity can be negative (for reducing)
    if ($action === 'update' && $quantity == 0) {
        throw new Exception('Invalid quantity');
    }
    
    // For remove action, quantity is not needed
    if ($action === 'remove') {
        // Remove action doesn't need quantity validation
    }

    // Get database connection
    $database = new Database();
    $conn = $database->getConnection();

    // Fetch product from database
    $query = "SELECT p.*, pi.image_url 
              FROM products p
              LEFT JOIN product_images pi ON p.id = pi.product_id AND pi.is_primary = 1
              WHERE p.id = :product_id";
    $stmt = $conn->prepare($query);
    $stmt->bindParam(':product_id', $product_id);
    $stmt->execute();
    $product = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$product) {
        throw new Exception('Product not found');
    }
    
    // Initialize cart if not exists
    if (!isset($_SESSION['cart'])) {
        $_SESSION['cart'] = [];
    }

    // Handle different actions
    if ($action === 'remove') {
        // Remove item from cart
        foreach ($_SESSION['cart'] as $key => $item) {
            if ($item['product']['id'] == $product_id) {
                unset($_SESSION['cart'][$key]);
                // Re-index array
                $_SESSION['cart'] = array_values($_SESSION['cart']);
                $found = true;
                break;
            }
        }
        if (!$found) {
            throw new Exception('Product not found in cart');
        }
    } elseif ($action === 'update') {
        // Update quantity
        $found = false;
        foreach ($_SESSION['cart'] as &$item) {
            if ($item['product']['id'] == $product_id) {
                // Set the new quantity directly (not add to existing)
                $new_quantity = $quantity;
                
                // Only check stock when increasing quantity (new quantity > current quantity)
                if ($new_quantity > $item['quantity'] && $new_quantity > $product['stock_quantity']) {
                    $available = $product['stock_quantity'];
                    throw new Exception("Stock not available. Only $available items available in stock.");
                }
                
                // Ensure quantity doesn't go below 1
                if ($new_quantity < 1) {
                    throw new Exception('Quantity cannot be less than 1');
                }
                
                $item['quantity'] = $new_quantity;
                $found = true;
                break;
            }
        }
        
        if (!$found) {
            throw new Exception('Product not found in cart');
        }
    } else {
        // Add action - check if product already exists in cart
        $found = false;
        foreach ($_SESSION['cart'] as &$item) {
            if ($item['product']['id'] == $product_id) {
                // Update quantity
                $new_quantity = $item['quantity'] + $quantity;
                
                // Only check stock when adding items (positive quantity)
                if ($quantity > 0 && $new_quantity > $product['stock_quantity']) {
                    $available = $product['stock_quantity'];
                    throw new Exception("Stock not available. Only $available items available in stock.");
                }
                
                // Ensure quantity doesn't go below 1
                if ($new_quantity < 1) {
                    throw new Exception('Quantity cannot be less than 1');
                }
                
                $item['quantity'] = $new_quantity;
                $found = true;
                break;
            }
        }

        // If product not in cart, add it
        if (!$found) {
            $_SESSION['cart'][] = [
                'product' => [
                    'id' => $product['id'],
                    'name' => $product['name'],
                    'price' => floatval($product['price']),
                    'image' => $product['image_url'] ?? null,
                    'category' => $product['category_name'] ?? ''
                ],
                'quantity' => $quantity
            ];
        }
    }

    // Calculate cart count
    $cart_count = 0;
    foreach ($_SESSION['cart'] as $item) {
        $cart_count += $item['quantity'];
    }

    // Set appropriate message based on action
    $message = 'Product added to cart successfully';
    if ($action === 'update') {
        $message = 'Cart updated successfully';
    } elseif ($action === 'remove') {
        $message = 'Product removed from cart successfully';
    }

    // Return success response
    echo json_encode([
        'success' => true,
        'message' => $message,
        'cart_count' => $cart_count
    ]);

} catch (Exception $e) {
    // Return error response
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage()
    ]);
}
