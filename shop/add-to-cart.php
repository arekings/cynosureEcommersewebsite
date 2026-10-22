<?php
/**
 * Cynosure Ventures - Cart mutation endpoint
 *
 * Handles add, update and remove for the shopping cart. Every request must
 * carry a valid CSRF token and the action is restricted to a fixed set so
 * no unrecognised action can reach the cart logic.
 */

require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../security.php';
require_once __DIR__ . '/../database.php';

header('Content-Type: application/json');

bootstrap_session();

try {
    // Only accept requests that explicitly ask to change the cart.
    if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
        throw new Exception('Invalid request method');
    }

    if (!verify_csrf()) {
        http_response_code(403);
        echo json_encode([
            'success' => false,
            'message' => 'Your session expired. Please refresh the page and try again.',
        ]);
        exit;
    }

    $product_id = isset($_POST['product_id']) ? (int) $_POST['product_id'] : 0;
    $quantity   = isset($_POST['quantity']) ? (int) $_POST['quantity'] : 1;
    $action     = isset($_POST['action']) ? (string) $_POST['action'] : 'add';

    // Restrict the action to the three supported operations.
    $allowed_actions = ['add', 'update', 'remove'];
    if (!in_array($action, $allowed_actions, true)) {
        throw new Exception('Invalid action');
    }

    if ($product_id <= 0) {
        throw new Exception('Invalid product');
    }

    // A cart line always holds at least one unit. Quantities are never
    // negative and are never taken from the client as anything but an integer.
    if ($action !== 'remove' && $quantity < 1) {
        throw new Exception('Quantity must be at least 1');
    }
    if ($action === 'remove') {
        $quantity = 0;
    }

    $database = new Database();
    $conn = $database->getConnection();

    $query = "SELECT p.*, c.name as category_name
              FROM products p
              JOIN categories c ON p.category_id = c.id
              WHERE p.id = :product_id";
    $stmt = $conn->prepare($query);
    $stmt->bindValue(':product_id', $product_id, PDO::PARAM_INT);
    $stmt->execute();
    $product = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$product) {
        throw new Exception('Product not found');
    }

    if (!isset($_SESSION['cart']) || !is_array($_SESSION['cart'])) {
        $_SESSION['cart'] = [];
    }

    $found = false;

    if ($action === 'remove') {
        foreach ($_SESSION['cart'] as $key => $item) {
            if ((int) $item['product']['id'] === $product_id) {
                unset($_SESSION['cart'][$key]);
                $_SESSION['cart'] = array_values($_SESSION['cart']);
                $found = true;
                break;
            }
        }
        if (!$found) {
            throw new Exception('Product is not in your cart');
        }
    } elseif ($action === 'update') {
        foreach ($_SESSION['cart'] as &$item) {
            if ((int) $item['product']['id'] === $product_id) {
                if ($quantity > (int) $item['quantity'] && $quantity > (int) $product['stock_quantity']) {
                    throw new Exception('Only ' . (int) $product['stock_quantity'] . ' items available in stock');
                }
                $item['quantity'] = $quantity;
                $found = true;
                break;
            }
        }
        unset($item);
        if (!$found) {
            throw new Exception('Product is not in your cart');
        }
    } else { // add
        foreach ($_SESSION['cart'] as &$item) {
            if ((int) $item['product']['id'] === $product_id) {
                $new_quantity = (int) $item['quantity'] + $quantity;
                if ($new_quantity > (int) $product['stock_quantity']) {
                    throw new Exception('Only ' . (int) $product['stock_quantity'] . ' items available in stock');
                }
                $item['quantity'] = $new_quantity;
                $found = true;
                break;
            }
        }
        unset($item);

        if (!$found) {
            if ($quantity > (int) $product['stock_quantity']) {
                throw new Exception('Only ' . (int) $product['stock_quantity'] . ' items available in stock');
            }
            $_SESSION['cart'][] = [
                'product' => [
                    'id'       => (int) $product['id'],
                    'name'     => $product['name'],
                    'price'    => (float) $product['price'],
                    'image'    => $product['image_url'] ?? null,
                    'category' => $product['category_name'] ?? '',
                ],
                'quantity' => $quantity,
            ];
        }
    }

    $cart_count = 0;
    foreach ($_SESSION['cart'] as $item) {
        $cart_count += (int) $item['quantity'];
    }

    $messages = [
        'add'    => 'Product added to cart successfully',
        'update' => 'Cart updated successfully',
        'remove' => 'Product removed from cart successfully',
    ];

    echo json_encode([
        'success'    => true,
        'message'    => $messages[$action],
        'cart_count' => $cart_count,
    ]);
} catch (Exception $e) {
    http_response_code(400);
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage(),
    ]);
}
