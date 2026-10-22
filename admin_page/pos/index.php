<?php
// Force clean output buffer
while (ob_get_level()) {
    ob_end_clean();
}
ob_start();

// Start session
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$is_admin_page = true;
$page_title = "Point of Sale (POS)";

// Include configuration files
include '../../config.php';
include '../../auth-config.php';
include '../../database.php';
include '../../mpesa-config.php';

requireAdminLogin('pos/');
validateAdminRole('manage_orders');

$database = new Database();
$conn = $database->getConnection();
$mpesa = new Mpesa();

// Generate unique session ID for this POS session
if (!isset($_SESSION['pos_session_id'])) {
    $_SESSION['pos_session_id'] = uniqid('pos_', true);
}

$pos_session_id = $_SESSION['pos_session_id'];

// Function to get primary product image
function getPrimaryProductImage($conn, $product_id)
{
    $query = "SELECT image_url FROM product_images 
              WHERE product_id = :product_id AND is_primary = 1 
              LIMIT 1";
    $stmt = $conn->prepare($query);
    $stmt->bindParam(':product_id', $product_id);
    $stmt->execute();

    $image = $stmt->fetch(PDO::FETCH_ASSOC);
    return $image ? $image['image_url'] : null;
}

// Function to get all product images
function getProductImages($conn, $product_id)
{
    $query = "SELECT image_url, is_primary, sort_order 
              FROM product_images 
              WHERE product_id = :product_id 
              ORDER BY is_primary DESC, sort_order ASC";
    $stmt = $conn->prepare($query);
    $stmt->bindParam(':product_id', $product_id);
    $stmt->execute();

    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

// Handle AJAX requests
if (isset($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) == 'xmlhttprequest') {
    // Clear any previous output
    ob_clean();
    header('Content-Type: application/json');

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
        $action = $_POST['action'] ?? '';
        $response = ['success' => false, 'message' => '', 'data' => null];

        try {
            switch ($action) {
                case 'add_to_cart':
                    $product_id = intval($_POST['product_id']);
                    $quantity = intval($_POST['quantity']);

                    // Get product details with primary image
                    $query = "SELECT p.*, c.name as category_name, c.id as category_id,
                             (SELECT image_url FROM product_images WHERE product_id = p.id AND is_primary = 1 LIMIT 1) as primary_image
                             FROM products p
                             JOIN categories c ON p.category_id = c.id
                             WHERE p.id = :id AND p.in_stock = 1";
                    $stmt = $conn->prepare($query);
                    $stmt->bindParam(':id', $product_id);
                    $stmt->execute();
                    $product = $stmt->fetch(PDO::FETCH_ASSOC);

                    if (!$product) {
                        $response['message'] = 'Product not found or out of stock';
                        echo json_encode($response);
                        exit;
                    }

                    // Check stock
                    if ($product['stock_quantity'] < $quantity) {
                        $response['message'] = "Insufficient stock. Only {$product['stock_quantity']} available";
                        echo json_encode($response);
                        exit;
                    }

                    // Add to cart session
                    if (!isset($_SESSION['pos_cart'])) {
                        $_SESSION['pos_cart'] = [];
                    }

                    if (isset($_SESSION['pos_cart'][$product_id])) {
                        $_SESSION['pos_cart'][$product_id] += $quantity;
                    } else {
                        $_SESSION['pos_cart'][$product_id] = $quantity;
                    }

                    $response['success'] = true;
                    $response['message'] = 'Product added to cart';
                    $response['data'] = [
                        'cart_count' => array_sum($_SESSION['pos_cart']),
                        'product_name' => $product['name'],
                        'product_image' => $product['primary_image']
                    ];
                    break;

                case 'update_cart':
                    $quantities = $_POST['quantities'] ?? [];
                    $cart_updated = false;

                    foreach ($quantities as $product_id => $quantity) {
                        $product_id = intval($product_id);
                        $quantity = intval($quantity);

                        if ($quantity > 0) {
                            $_SESSION['pos_cart'][$product_id] = $quantity;
                            $cart_updated = true;
                        } else {
                            unset($_SESSION['pos_cart'][$product_id]);
                            $cart_updated = true;
                        }
                    }

                    if ($cart_updated) {
                        $response['success'] = true;
                        $response['message'] = 'Cart updated successfully';
                        $response['data'] = ['cart_count' => array_sum($_SESSION['pos_cart'])];
                    } else {
                        $response['message'] = 'No changes made';
                    }
                    break;

                case 'remove_from_cart':
                    $product_id = intval($_POST['product_id']);

                    if (isset($_SESSION['pos_cart'][$product_id])) {
                        unset($_SESSION['pos_cart'][$product_id]);
                        $response['success'] = true;
                        $response['message'] = 'Product removed from cart';
                        $response['data'] = ['cart_count' => array_sum($_SESSION['pos_cart'])];
                    } else {
                        $response['message'] = 'Product not in cart';
                    }
                    break;

                case 'clear_cart':
                    $_SESSION['pos_cart'] = [];
                    $response['success'] = true;
                    $response['message'] = 'Cart cleared';
                    $response['data'] = ['cart_count' => 0];
                    break;

                case 'save_pending_order':
                    $customer_name = trim($_POST['customer_name'] ?? '');
                    $customer_phone = trim($_POST['customer_phone'] ?? '');
                    $customer_email = trim($_POST['customer_email'] ?? '');
                    $notes = trim($_POST['notes'] ?? '');
                    $payment_method = trim($_POST['payment_method'] ?? 'cash');

                    if (empty($_SESSION['pos_cart'])) {
                        $response['message'] = 'Cart is empty';
                        echo json_encode($response);
                        exit;
                    }

                    if (empty($customer_name) || empty($customer_phone)) {
                        $response['message'] = 'Customer name and phone are required';
                        echo json_encode($response);
                        exit;
                    }

                    // Calculate totals
                    $subtotal = 0;
                    $cart_items = [];
                    $product_ids = array_keys($_SESSION['pos_cart']);

                    if (!empty($product_ids)) {
                        $placeholders = implode(',', array_fill(0, count($product_ids), '?'));
                        $query = "SELECT p.*, 
                                 (SELECT image_url FROM product_images WHERE product_id = p.id AND is_primary = 1 LIMIT 1) as primary_image
                                 FROM products p WHERE p.id IN ($placeholders)";
                        $stmt = $conn->prepare($query);
                        $stmt->execute($product_ids);
                        $products = $stmt->fetchAll(PDO::FETCH_ASSOC);

                        foreach ($products as $product) {
                            $quantity = $_SESSION['pos_cart'][$product['id']];
                            $item_total = $product['price'] * $quantity;
                            $subtotal += $item_total;

                            $cart_items[] = [
                                'product_id' => $product['id'],
                                'name' => $product['name'],
                                'price' => $product['price'],
                                'quantity' => $quantity,
                                'total' => $item_total,
                                'image' => $product['primary_image']
                            ];
                        }
                    }

                    $tax_rate = getSetting($conn, 'tax_rate', 0.16);
                    $tax_amount = $subtotal * $tax_rate;
                    $total_amount = $subtotal + $tax_amount;

                    // Save to pending_orders table
                    $query = "INSERT INTO pending_orders (session_id, customer_name, customer_phone, customer_email, 
                              cart_data, subtotal, tax_amount, total_amount, notes, payment_method, status, created_at) 
                              VALUES (:session_id, :customer_name, :customer_phone, :customer_email, 
                              :cart_data, :subtotal, :tax_amount, :total_amount, :notes, :payment_method, 'pending', NOW())";

                    $stmt = $conn->prepare($query);
                    $stmt->bindParam(':session_id', $pos_session_id);
                    $stmt->bindParam(':customer_name', $customer_name);
                    $stmt->bindParam(':customer_phone', $customer_phone);
                    $stmt->bindParam(':customer_email', $customer_email);
                    $stmt->bindParam(':cart_data', json_encode($cart_items));
                    $stmt->bindParam(':subtotal', $subtotal);
                    $stmt->bindParam(':tax_amount', $tax_amount);
                    $stmt->bindParam(':total_amount', $total_amount);
                    $stmt->bindParam(':notes', $notes);
                    $stmt->bindParam(':payment_method', $payment_method);

                    if ($stmt->execute()) {
                        // Clear cart after saving
                        $_SESSION['pos_cart'] = [];
                        $response['success'] = true;
                        $response['message'] = 'Order saved as pending';
                        $response['data'] = [
                            'pending_id' => $conn->lastInsertId(),
                            'cart_count' => 0
                        ];
                    } else {
                        $response['message'] = 'Failed to save pending order';
                    }
                    break;

                case 'load_pending_orders':
                    // Get pending orders for this session
                    $query = "SELECT * FROM pending_orders WHERE session_id = :session_id AND status = 'pending' 
                              ORDER BY created_at DESC";
                    $stmt = $conn->prepare($query);
                    $stmt->bindParam(':session_id', $pos_session_id);
                    $stmt->execute();
                    $pending_orders = $stmt->fetchAll(PDO::FETCH_ASSOC);

                    // Format the orders
                    $formatted_orders = [];
                    foreach ($pending_orders as $order) {
                        $cart_data = json_decode($order['cart_data'], true) ?: [];
                        $formatted_orders[] = [
                            'id' => $order['id'],
                            'customer_name' => $order['customer_name'] ?: 'Unknown',
                            'customer_phone' => $order['customer_phone'] ?: 'N/A',
                            'total_amount' => floatval($order['total_amount']),
                            'created_at' => date('H:i', strtotime($order['created_at'])),
                            'item_count' => count($cart_data)
                        ];
                    }

                    $response['success'] = true;
                    $response['data'] = ['orders' => $formatted_orders];
                    break;

                case 'load_pending_order':
                    $pending_id = intval($_POST['pending_id']);

                    $query = "SELECT * FROM pending_orders WHERE id = :id AND session_id = :session_id AND status = 'pending'";
                    $stmt = $conn->prepare($query);
                    $stmt->bindParam(':id', $pending_id);
                    $stmt->bindParam(':session_id', $pos_session_id);
                    $stmt->execute();
                    $order = $stmt->fetch(PDO::FETCH_ASSOC);

                    if ($order) {
                        // Load cart from pending order
                        $cart_items = json_decode($order['cart_data'], true) ?: [];
                        $_SESSION['pos_cart'] = [];

                        foreach ($cart_items as $item) {
                            $_SESSION['pos_cart'][$item['product_id']] = $item['quantity'];
                        }

                        $response['success'] = true;
                        $response['message'] = 'Order loaded successfully';
                        $response['data'] = [
                            'order_data' => [
                                'customer_name' => $order['customer_name'],
                                'customer_phone' => $order['customer_phone'],
                                'customer_email' => $order['customer_email'],
                                'notes' => $order['notes'],
                                'payment_method' => $order['payment_method']
                            ],
                            'cart_count' => array_sum($_SESSION['pos_cart'])
                        ];
                    } else {
                        $response['message'] = 'Order not found';
                    }
                    break;

                case 'delete_pending_order':
                    $pending_id = intval($_POST['pending_id']);

                    $query = "DELETE FROM pending_orders WHERE id = :id AND session_id = :session_id";
                    $stmt = $conn->prepare($query);
                    $stmt->bindParam(':id', $pending_id);
                    $stmt->bindParam(':session_id', $pos_session_id);

                    if ($stmt->execute()) {
                        $response['success'] = true;
                        $response['message'] = 'Pending order deleted';
                    } else {
                        $response['message'] = 'Failed to delete order';
                    }
                    break;

                case 'get_cart_summary':
                    $cart_total = 0;
                    $cart_items = [];
                    $item_count = 0;

                    if (!empty($_SESSION['pos_cart'])) {
                        $product_ids = array_keys($_SESSION['pos_cart']);
                        $placeholders = implode(',', array_fill(0, count($product_ids), '?'));
                        $query = "SELECT p.*, 
                                 (SELECT image_url FROM product_images WHERE product_id = p.id AND is_primary = 1 LIMIT 1) as primary_image
                                 FROM products p WHERE p.id IN ($placeholders)";
                        $stmt = $conn->prepare($query);
                        $stmt->execute($product_ids);
                        $products = $stmt->fetchAll(PDO::FETCH_ASSOC);

                        foreach ($products as $product) {
                            $quantity = $_SESSION['pos_cart'][$product['id']];
                            $item_total = $product['price'] * $quantity;
                            $cart_total += $item_total;
                            $item_count += $quantity;

                            $cart_items[] = [
                                'id' => $product['id'],
                                'name' => $product['name'],
                                'price' => floatval($product['price']),
                                'quantity' => $quantity,
                                'total' => $item_total,
                                'stock' => $product['stock_quantity'],
                                'image' => $product['primary_image']
                            ];
                        }
                    }

                    $tax_rate = getSetting($conn, 'tax_rate', 0.16);
                    $tax_amount = $cart_total * $tax_rate;
                    $grand_total = $cart_total + $tax_amount;

                    $response['success'] = true;
                    $response['data'] = [
                        'summary' => [
                            'subtotal' => floatval($cart_total),
                            'tax_amount' => floatval($tax_amount),
                            'grand_total' => floatval($grand_total),
                            'item_count' => $item_count,
                            'cart_items' => $cart_items,
                            'tax_rate' => ($tax_rate * 100) . '%'
                        ]
                    ];
                    break;

                default:
                    $response['message'] = 'Unknown action';
            }
        } catch (Exception $e) {
            error_log("POS AJAX Error: " . $e->getMessage());
            $response['message'] = 'An error occurred. Please try again.';
        }

        // Ensure we're only outputting JSON
        ob_end_clean();
        echo json_encode($response);
        exit;
    }
}

// Clear output buffer for non-AJAX requests
ob_end_clean();

// Handle form submissions (non-AJAX)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && !isset($_SERVER['HTTP_X_REQUESTED_WITH'])) {
    require_csrf();
    if (isset($_POST['process_sale'])) {
        $customer_name = trim($_POST['customer_name']);
        $customer_phone = trim($_POST['customer_phone']);
        $customer_email = trim($_POST['customer_email'] ?? '');
        $payment_method = $_POST['payment_method'];
        $notes = trim($_POST['notes'] ?? '');

        // Validate required fields
        if (empty($customer_name) || empty($customer_phone)) {
            $_SESSION['error'] = 'Customer name and phone number are required!';
            header('Location: index.php');
            exit;
        }

        // Calculate totals
        $subtotal = 0;
        $cart_items = [];

        if (empty($_SESSION['pos_cart'])) {
            $_SESSION['error'] = 'Cart is empty!';
            header('Location: index.php');
            exit;
        }

        $product_ids = array_keys($_SESSION['pos_cart']);
        $placeholders = implode(',', array_fill(0, count($product_ids), '?'));

        $query = "SELECT * FROM products WHERE id IN ($placeholders)";
        $stmt = $conn->prepare($query);
        $stmt->execute($product_ids);
        $products = $stmt->fetchAll(PDO::FETCH_ASSOC);

        foreach ($products as $product) {
            $quantity = $_SESSION['pos_cart'][$product['id']];

            // Check stock availability
            if ($product['stock_quantity'] < $quantity) {
                $_SESSION['error'] = "Insufficient stock for {$product['name']}. Available: {$product['stock_quantity']}";
                header('Location: index.php');
                exit;
            }

            $price = $product['price'];
            $total = $price * $quantity;
            $subtotal += $total;

            $cart_items[] = [
                'product_id' => $product['id'],
                'product_name' => $product['name'],
                'quantity' => $quantity,
                'product_price' => $price,
                'subtotal' => $total
            ];
        }

        $tax_rate = getSetting($conn, 'tax_rate', 0.16);
        $tax_amount = $subtotal * $tax_rate;
        $total_amount = $subtotal + $tax_amount;
        $shipping_amount = 0;

        try {
            // Start transaction
            $conn->beginTransaction();

            // Parse customer name for shipping address
            $customer_name_parts = explode(' ', $customer_name, 2);
            $first_name = $customer_name_parts[0];
            $last_name = isset($customer_name_parts[1]) ? $customer_name_parts[1] : '';

            // Create shipping address JSON
            $shipping_address = json_encode([
                'first_name' => $first_name,
                'last_name' => $last_name,
                'email' => $customer_email,
                'phone' => $customer_phone,
                'address' => 'POS Sale - In-store purchase',
                'city' => 'Nairobi',
                'state' => 'Nairobi County',
                'zip_code' => '00100',
                'country' => 'Kenya',
                'notes' => $notes
            ]);

            // Generate order number based on payment method
            if ($payment_method === 'mpesa') {
                $order_number = 'POS-PENDING-' . date('YmdHis') . '-' . rand(100, 999);
            } else {
                $order_number = 'POS-' . date('Ymd') . '-' . strtoupper(substr(uniqid(), -6));
            }

            // Create order
            $query = "INSERT INTO orders (order_number, total_amount, 
                  status, payment_status, payment_method, shipping_address, notes, source, created_at) 
                  VALUES (:order_number, :total_amount, 
                  :status, :payment_status, :payment_method, :shipping_address, :notes, 'pos', NOW())";

            $stmt = $conn->prepare($query);

            // Set initial status based on payment method
            if ($payment_method === 'mpesa') {
                $status = 'pending';
                $payment_status = 'pending';
            } else {
                $status = 'confirmed';
                $payment_status = 'paid';
            }

            $stmt->bindParam(':order_number', $order_number);
            $stmt->bindParam(':total_amount', $total_amount);
            $stmt->bindParam(':status', $status);
            $stmt->bindParam(':payment_status', $payment_status);
            $stmt->bindParam(':payment_method', $payment_method);
            $stmt->bindParam(':shipping_address', $shipping_address);
            $stmt->bindParam(':notes', $notes);

            $stmt->execute();
            $order_id = $conn->lastInsertId();

            // Add order items
            foreach ($cart_items as $item) {
                $query = "INSERT INTO order_items (order_id, product_id, product_name, product_price, quantity, subtotal)
                      VALUES (:order_id, :product_id, :product_name, :product_price, :quantity, :subtotal)";

                $stmt = $conn->prepare($query);
                $stmt->bindParam(':order_id', $order_id);
                $stmt->bindParam(':product_id', $item['product_id']);
                $stmt->bindParam(':product_name', $item['product_name']);
                $stmt->bindParam(':product_price', $item['product_price']);
                $stmt->bindParam(':quantity', $item['quantity']);
                $stmt->bindParam(':subtotal', $item['subtotal']);
                $stmt->execute();
            }

            // Handle different payment methods
            if ($payment_method === 'cash' || $payment_method === 'card' || $payment_method === 'bank_transfer') {
                // For non-M-Pesa payments, update stock immediately
                foreach ($cart_items as $item) {
                    $update_stock_query = "UPDATE products SET stock_quantity = stock_quantity - :quantity WHERE id = :product_id";
                    $update_stock_stmt = $conn->prepare($update_stock_query);
                    $update_stock_stmt->bindParam(':quantity', $item['quantity']);
                    $update_stock_stmt->bindParam(':product_id', $item['product_id']);
                    $update_stock_stmt->execute();
                }

                // Commit transaction
                $conn->commit();

                // Clear cart
                $_SESSION['pos_cart'] = [];

                // Log the action
                logAdminAction($conn, 'pos_sale', "POS sale completed: $order_number - KES " . number_format($total_amount, 2));

                $_SESSION['success'] = "Sale completed successfully! Order #$order_number";

                // Redirect to receipt
                header('Location: receipt.php?id=' . $order_id);
                exit;
            } elseif ($payment_method === 'mpesa') {
                // Commit the order first (stock not updated yet)
                $conn->commit();

                // Format phone number for M-Pesa
                $formatted_phone = $mpesa->formatPhoneNumber($customer_phone);

                // Generate reference
                $account_reference = 'POS-' . $order_id;
                $transaction_desc = 'POS Sale - ' . SITE_NAME;

                // Initiate M-Pesa STK Push
                $mpesa_response = $mpesa->stkPush($formatted_phone, $total_amount, $account_reference, $transaction_desc);

                if (isset($mpesa_response['error'])) {
                    // M-Pesa failed, update order status
                    $update_query = "UPDATE orders SET 
                                 status = 'cancelled',
                                 payment_status = 'failed'
                                 WHERE id = :order_id";
                    $update_stmt = $conn->prepare($update_query);
                    $update_stmt->bindParam(':order_id', $order_id);
                    $update_stmt->execute();

                    $_SESSION['error'] = 'M-Pesa payment failed: ' . $mpesa_response['error'];
                    header('Location: index.php');
                    exit;
                }

                // Save M-Pesa transaction details
                if (isset($mpesa_response['MerchantRequestID']) && isset($mpesa_response['CheckoutRequestID'])) {
                    $insert_mpesa_query = "INSERT INTO mpesa_transactions 
                                       (order_id, merchant_request_id, checkout_request_id, 
                                        amount, phone_number, status, created_at) 
                                       VALUES (:order_id, :merchant_request_id, :checkout_request_id, 
                                               :amount, :phone_number, 'pending', NOW())";

                    $insert_mpesa_stmt = $conn->prepare($insert_mpesa_query);
                    $insert_mpesa_stmt->bindParam(':order_id', $order_id);
                    $insert_mpesa_stmt->bindParam(':merchant_request_id', $mpesa_response['MerchantRequestID']);
                    $insert_mpesa_stmt->bindParam(':checkout_request_id', $mpesa_response['CheckoutRequestID']);
                    $insert_mpesa_stmt->bindParam(':amount', $total_amount);
                    $insert_mpesa_stmt->bindParam(':phone_number', $formatted_phone);
                    $insert_mpesa_stmt->execute();

                    // Store M-Pesa details in session for polling
                    $_SESSION['mpesa_pending_order'] = [
                        'order_id' => $order_id,
                        'checkout_request_id' => $mpesa_response['CheckoutRequestID'],
                        'merchant_request_id' => $mpesa_response['MerchantRequestID'],
                        'customer_name' => $customer_name,
                        'total_amount' => $total_amount,
                        'customer_phone' => $customer_phone
                    ];

                    // Clear cart but keep items for receipt
                    $_SESSION['last_cart'] = $_SESSION['pos_cart'];
                    $_SESSION['pos_cart'] = [];

                    // Redirect to payment processing page
                    header('Location: process-mpesa.php?order_id=' . $order_id);
                    exit;
                } else {
                    $_SESSION['error'] = 'Failed to initiate M-Pesa payment. Please try again.';
                    header('Location: index.php');
                    exit;
                }
            }
        } catch (Exception $e) {
            $conn->rollBack();
            $_SESSION['error'] = 'Failed to process sale: ' . $e->getMessage();
            error_log('POS Sale Error: ' . $e->getMessage());
            header('Location: index.php');
            exit;
        }
    }
}

// Get products for POS with primary images
$search_query = $_GET['search'] ?? '';
$category_filter = $_GET['category'] ?? '';

$query = "SELECT p.*, c.name as category_name,
         (SELECT image_url FROM product_images WHERE product_id = p.id AND is_primary = 1 LIMIT 1) as primary_image
         FROM products p 
         JOIN categories c ON p.category_id = c.id 
         WHERE p.in_stock = 1 AND p.stock_quantity > 0";

if ($search_query) {
    $query .= " AND (p.name LIKE :search OR p.description LIKE :search)";
}

if ($category_filter && $category_filter !== 'all') {
    $query .= " AND c.name = :category";
}

$query .= " ORDER BY p.name ASC";
$stmt = $conn->prepare($query);

if ($search_query) {
    $stmt->bindValue(':search', "%$search_query%");
}

if ($category_filter && $category_filter !== 'all') {
    $stmt->bindValue(':category', $category_filter);
}

$stmt->execute();
$products = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get categories for filter
$categories = getCategories($conn);

// Get cart summary for initial display
$cart_total = 0;
$item_count = 0;
$cart_products = [];
if (!empty($_SESSION['pos_cart'])) {
    $product_ids = array_keys($_SESSION['pos_cart']);
    if (!empty($product_ids)) {
        $placeholders = implode(',', array_fill(0, count($product_ids), '?'));
        $query = "SELECT p.*, 
                 (SELECT image_url FROM product_images WHERE product_id = p.id AND is_primary = 1 LIMIT 1) as primary_image
                 FROM products p WHERE p.id IN ($placeholders)";
        $stmt = $conn->prepare($query);
        $stmt->execute($product_ids);
        $cart_products = $stmt->fetchAll(PDO::FETCH_ASSOC);

        foreach ($cart_products as $product) {
            $quantity = $_SESSION['pos_cart'][$product['id']];
            $cart_total += $product['price'] * $quantity;
            $item_count += $quantity;
        }
    }
}

$tax_rate = getSetting($conn, 'tax_rate', 0.16);
$tax_amount = $cart_total * $tax_rate;
$grand_total = $cart_total + $tax_amount;
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $page_title; ?> - <?php echo SITE_NAME; ?></title>
    <!-- Production Tailwind CSS -->
    <link href="https://cdn.jsdelivr.net/npm/tailwindcss@2.2.19/dist/tailwind.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <style>
        /* Modern gradient backgrounds */
        .gradient-bg {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        }

        .gradient-bg-success {
            background: linear-gradient(135deg, #34d399 0%, #059669 100%);
        }

        .gradient-bg-warning {
            background: linear-gradient(135deg, #fbbf24 0%, #d97706 100%);
        }

        .gradient-bg-danger {
            background: linear-gradient(135deg, #f87171 0%, #dc2626 100%);
        }

        .gradient-bg-info {
            background: linear-gradient(135deg, #60a5fa 0%, #3b82f6 100%);
        }

        /* Glass morphism effects */
        .glass-effect {
            background: rgba(255, 255, 255, 0.1);
            backdrop-filter: blur(10px);
            border: 1px solid rgba(255, 255, 255, 0.2);
        }

        /* Smooth animations */
        .fade-in {
            animation: fadeIn 0.3s ease-in;
        }

        .slide-in {
            animation: slideIn 0.3s ease-out;
        }

        @keyframes fadeIn {
            from {
                opacity: 0;
            }

            to {
                opacity: 1;
            }
        }

        @keyframes slideIn {
            from {
                transform: translateY(-10px);
                opacity: 0;
            }

            to {
                transform: translateY(0);
                opacity: 1;
            }
        }

        .cart-item-enter {
            animation: cartItemEnter 0.3s ease-out;
        }

        @keyframes cartItemEnter {
            from {
                transform: translateX(-20px);
                opacity: 0;
            }

            to {
                transform: translateX(0);
                opacity: 1;
            }
        }

        /* Custom scrollbar */
        .custom-scrollbar {
            scrollbar-width: thin;
            scrollbar-color: #cbd5e0 #f7fafc;
        }

        .custom-scrollbar::-webkit-scrollbar {
            width: 6px;
        }

        .custom-scrollbar::-webkit-scrollbar-track {
            background: #f7fafc;
            border-radius: 3px;
        }

        .custom-scrollbar::-webkit-scrollbar-thumb {
            background-color: #cbd5e0;
            border-radius: 3px;
        }

        .custom-scrollbar::-webkit-scrollbar-thumb:hover {
            background-color: #a0aec0;
        }

        /* Product card hover effects */
        .product-card {
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
            border: 1px solid #e5e7eb;
            border-radius: 12px;
            overflow: hidden;
            position: relative;
        }

        .product-card:hover {
            transform: translateY(-4px);
            box-shadow: 0 20px 40px -15px rgba(0, 0, 0, 0.1);
            border-color: #3b82f6;
        }

        .product-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 4px;
            background: linear-gradient(90deg, #3b82f6, #8b5cf6);
            transform: scaleX(0);
            transform-origin: left;
            transition: transform 0.3s ease;
        }

        .product-card:hover::before {
            transform: scaleX(1);
        }

        /* Cart item styling */
        .cart-item {
            transition: all 0.2s ease;
            border-radius: 10px;
            border: 1px solid #e5e7eb;
        }

        .cart-item:hover {
            border-color: #3b82f6;
            box-shadow: 0 4px 12px rgba(59, 130, 246, 0.1);
        }

        /* Button animations */
        .btn-hover-effect {
            position: relative;
            overflow: hidden;
        }

        .btn-hover-effect::after {
            content: '';
            position: absolute;
            top: 50%;
            left: 50%;
            width: 5px;
            height: 5px;
            background: rgba(255, 255, 255, 0.5);
            opacity: 0;
            border-radius: 100%;
            transform: scale(1, 1) translate(-50%);
            transform-origin: 50% 50%;
        }

        .btn-hover-effect:hover::after {
            animation: ripple 1s ease-out;
        }

        @keyframes ripple {
            0% {
                transform: scale(0, 0);
                opacity: 0.5;
            }

            100% {
                transform: scale(20, 20);
                opacity: 0;
            }
        }

        /* Loading animation */
        .loading-spinner {
            width: 40px;
            height: 40px;
            border: 4px solid #f3f3f3;
            border-top: 4px solid #3b82f6;
            border-radius: 50%;
            animation: spin 1s linear infinite;
        }

        @keyframes spin {
            0% {
                transform: rotate(0deg);
            }

            100% {
                transform: rotate(360deg);
            }
        }

        /* Badge animations */
        .badge-pulse {
            animation: pulse 2s infinite;
        }

        @keyframes pulse {
            0% {
                box-shadow: 0 0 0 0 rgba(59, 130, 246, 0.7);
            }

            70% {
                box-shadow: 0 0 0 10px rgba(59, 130, 246, 0);
            }

            100% {
                box-shadow: 0 0 0 0 rgba(59, 130, 246, 0);
            }
        }

        /* Input focus effects */
        .input-focus-effect:focus {
            box-shadow: 0 0 0 3px rgba(59, 130, 246, 0.1);
            border-color: #3b82f6;
        }

        /* Custom select styling */
        .custom-select {
            appearance: none;
            background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' fill='none' viewBox='0 0 20 20'%3E%3Cpath stroke='%236b7280' stroke-linecap='round' stroke-linejoin='round' stroke-width='1.5' d='M6 8l4 4 4-4'/%3E%3C/svg%3E");
            background-position: right 0.75rem center;
            background-repeat: no-repeat;
            background-size: 1.5em 1.5em;
            padding-right: 2.5rem;
        }

        /* Print styles */
        @media print {
            .no-print {
                display: none !important;
            }
        }

        /* Responsive adjustments */
        @media (max-width: 768px) {
            .product-grid {
                grid-template-columns: repeat(2, 1fr) !important;
            }

            .cart-summary {
                position: fixed !important;
                bottom: 0;
                left: 0;
                right: 0;
                z-index: 50;
                max-height: 60vh !important;
            }
        }

        /* Toast Notification Styles */
        .toast-container {
            position: fixed;
            top: 20px;
            right: 20px;
            z-index: 9999;
            width: 350px;
            max-width: 90vw;
        }

        .toast {
            position: relative;
            background: white;
            border-radius: 12px;
            box-shadow: 0 10px 25px rgba(0, 0, 0, 0.1);
            margin-bottom: 15px;
            overflow: hidden;
            opacity: 0;
            transform: translateX(100%);
            transition: transform 0.3s cubic-bezier(0.68, -0.55, 0.265, 1.55), opacity 0.3s ease;
            animation: slideIn 0.5s cubic-bezier(0.68, -0.55, 0.265, 1.55) forwards;
        }

        .toast.hiding {
            animation: slideOut 0.5s cubic-bezier(0.68, -0.55, 0.265, 1.55) forwards;
        }

        @keyframes slideIn {
            from {
                opacity: 0;
                transform: translateX(100%);
            }

            to {
                opacity: 1;
                transform: translateX(0);
            }
        }

        @keyframes slideOut {
            from {
                opacity: 1;
                transform: translateX(0);
            }

            to {
                opacity: 0;
                transform: translateX(100%);
            }
        }

        .toast-success {
            border-left: 5px solid #10b981;
        }

        .toast-error {
            border-left: 5px solid #ef4444;
        }

        .toast-info {
            border-left: 5px solid #3b82f6;
        }

        .toast-warning {
            border-left: 5px solid #f59e0b;
        }

        .toast-progress {
            position: absolute;
            bottom: 0;
            left: 0;
            width: 100%;
            height: 3px;
            background: rgba(0, 0, 0, 0.1);
            overflow: hidden;
        }

        .toast-progress-bar {
            height: 100%;
            width: 100%;
            transform-origin: left;
            animation: progressBar linear forwards;
        }

        .toast-success .toast-progress-bar {
            background: linear-gradient(90deg, #10b981, #34d399);
        }

        .toast-error .toast-progress-bar {
            background: linear-gradient(90deg, #ef4444, #f87171);
        }

        .toast-info .toast-progress-bar {
            background: linear-gradient(90deg, #3b82f6, #60a5fa);
        }

        .toast-warning .toast-progress-bar {
            background: linear-gradient(90deg, #f59e0b, #fbbf24);
        }

        @keyframes progressBar {
            from {
                transform: scaleX(1);
            }

            to {
                transform: scaleX(0);
            }
        }

        .toast-content {
            display: flex;
            align-items: flex-start;
            padding: 16px;
            gap: 12px;
        }

        .toast-icon {
            flex-shrink: 0;
            width: 24px;
            height: 24px;
            display: flex;
            align-items: center;
            justify-content: center;
            border-radius: 50%;
        }

        .toast-success .toast-icon {
            background: rgba(16, 185, 129, 0.1);
            color: #10b981;
        }

        .toast-error .toast-icon {
            background: rgba(239, 68, 68, 0.1);
            color: #ef4444;
        }

        .toast-info .toast-icon {
            background: rgba(59, 130, 246, 0.1);
            color: #3b82f6;
        }

        .toast-warning .toast-icon {
            background: rgba(245, 158, 11, 0.1);
            color: #f59e0b;
        }

        .toast-message {
            flex: 1;
            font-size: 14px;
            line-height: 1.5;
            color: #374151;
        }

        .toast-close {
            flex-shrink: 0;
            background: none;
            border: none;
            color: #9ca3af;
            cursor: pointer;
            padding: 4px;
            margin: -4px;
            border-radius: 6px;
            transition: all 0.2s;
        }

        .toast-close:hover {
            color: #6b7280;
            background: rgba(0, 0, 0, 0.05);
        }

        /* Toast Stack Effect */
        .toast:nth-child(1) {
            z-index: 5;
        }

        .toast:nth-child(2) {
            z-index: 4;
            transform: translateX(30px) scale(0.95);
            opacity: 0.9;
        }

        .toast:nth-child(3) {
            z-index: 3;
            transform: translateX(60px) scale(0.9);
            opacity: 0.8;
        }

        .toast:nth-child(n+4) {
            display: none;
        }

        /* Hover pause for progress bar */
        .toast:hover .toast-progress-bar {
            animation-play-state: paused;
        }

        /* Mobile responsive adjustments */
        @media (max-width: 640px) {
            .toast-container {
                top: 10px;
                right: 10px;
                left: 10px;
                width: auto;
            }

            .toast {
                width: 100%;
                margin-bottom: 10px;
            }

            .toast:nth-child(2) {
                transform: translateX(0) scale(1);
                opacity: 1;
            }

            .toast:nth-child(3) {
                transform: translateX(0) scale(1);
                opacity: 1;
            }
        }

        /* Optimized product card sizing */
        .product-card {
            width: 100%;
            min-width: 260px;
            max-width: 300px;
            margin: 0 auto;
            display: flex;
            flex-direction: column;
            height: 100%;
        }

        /* Grid layout for optimized cards */
        #productsGrid {
            grid-template-columns: repeat(auto-fill, minmax(280px, 1fr)) !important;
        }

        /* Ensure consistent card height */
        .product-card .p-4 {
            flex: 1;
            display: flex;
            flex-direction: column;
        }

        /* Product name with 2 lines max */
        .product-card h4 {
            display: -webkit-box;
            -webkit-line-clamp: 2;
            -webkit-box-orient: vertical;
            overflow: hidden;
            word-break: break-word;
            font-size: 0.875rem;
            line-height: 1.4;
            min-height: 2.8rem;
        }

        /* SKU truncation */
        .product-card .truncate {
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
        }

        /* Responsive adjustments */
        @media (max-width: 640px) {
            .product-card {
                min-width: 240px;
                max-width: 100%;
            }

            #productsGrid {
                grid-template-columns: repeat(auto-fill, minmax(240px, 1fr)) !important;
            }
        }

        @media (min-width: 768px) {
            .product-card {
                min-width: 280px;
                max-width: 320px;
            }

            #productsGrid {
                grid-template-columns: repeat(auto-fill, minmax(280px, 1fr)) !important;
            }
        }

        @media (min-width: 1024px) {
            #productsGrid {
                grid-template-columns: repeat(auto-fill, minmax(280px, 1fr)) !important;
            }
        }

        /* Fix text overflow */
        .product-card .max-w-full {
            max-width: 100%;
        }

        .product-card .line-clamp-2 {
            display: -webkit-box;
            -webkit-line-clamp: 2;
            -webkit-box-orient: vertical;
            overflow: hidden;
        }
    </style>
</head>

<body class="bg-gradient-to-br from-gray-50 to-blue-50 min-h-screen">
    <?php include '../header.php'; ?>
    <div id="toastContainer" class="toast-container"></div>
    <div class="container mx-auto px-4 py-6">
        <!-- Header -->
        <div class="flex flex-col md:flex-row justify-between items-start md:items-center mb-8">
            <div class="mb-4 md:mb-0">
                <h1 class="text-3xl font-bold bg-gradient-to-r from-sky-600 to-blue-800 bg-clip-text text-transparent">
                    <i class="fas fa-cash-register mr-3"></i>Point of Sale
                </h1>
                <p class="text-gray-600 mt-2 flex items-center">
                    <i class="fas fa-bolt text-yellow-500 mr-2"></i>
                    Quick and intuitive in-store sales management
                </p>
                <div class="flex items-center gap-2 mt-2">
                    <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-medium bg-blue-100 text-blue-800">
                        <i class="fas fa-user-shield mr-1"></i> Admin Mode
                    </span>
                    <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-medium bg-green-100 text-green-800">
                        <i class="fas fa-sync-alt mr-1"></i> Live Sync
                    </span>
                </div>
            </div>
            <div class="flex flex-wrap gap-3">
                <a href="history.php"
                    class="btn-hover-effect bg-gradient-to-r from-blue-500 to-indigo-600 text-white px-5 py-3 rounded-xl hover:from-blue-600 hover:to-indigo-700 transition-all duration-300 flex items-center gap-2 shadow-lg hover:shadow-xl">
                    <i class="fas fa-history"></i>
                    <span class="hidden md:inline">Sales History</span>
                </a>
                <button id="viewPendingBtn"
                    class="btn-hover-effect bg-gradient-to-r from-yellow-500 to-orange-600 text-white px-5 py-3 rounded-xl hover:from-yellow-600 hover:to-orange-700 transition-all duration-300 flex items-center gap-2 shadow-lg hover:shadow-xl">
                    <i class="fas fa-clock"></i>
                    <span>Pending</span>
                    <span id="pendingCount" class="badge-pulse bg-white text-orange-600 text-xs font-bold px-2 py-1 rounded-full ml-1">
                        0
                    </span>
                </button>
                <?php if (!empty($_SESSION['pos_cart'])): ?>
                    <button id="clearCartBtn"
                        class="btn-hover-effect bg-gradient-to-r from-red-500 to-rose-600 text-white px-5 py-3 rounded-xl hover:from-red-600 hover:to-rose-700 transition-all duration-300 flex items-center gap-2 shadow-lg hover:shadow-xl">
                        <i class="fas fa-trash"></i>
                        <span class="hidden md:inline">Clear Cart</span>
                    </button>
                <?php endif; ?>
                <button onclick="window.print()"
                    class="btn-hover-effect bg-gradient-to-r from-gray-500 to-gray-700 text-white px-5 py-3 rounded-xl hover:from-gray-600 hover:to-gray-800 transition-all duration-300 flex items-center gap-2 shadow-lg hover:shadow-xl">
                    <i class="fas fa-print"></i>
                    <span class="hidden md:inline">Print</span>
                </button>
            </div>
        </div>

        <!-- Messages -->
        <div id="messageContainer" class="mb-6"></div>

        <!-- Stats Overview -->
        <div class="grid grid-cols-1 md:grid-cols-4 gap-4 mb-6">
            <div class="bg-white rounded-xl p-4 shadow-lg border-l-4 border-blue-500">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-sm text-gray-500">Total Items</p>
                        <p id="statsItems" class="text-2xl font-bold text-gray-800">0</p>
                    </div>
                    <i class="fas fa-shopping-basket text-3xl text-blue-500"></i>
                </div>
            </div>
            <div class="bg-white rounded-xl p-4 shadow-lg border-l-4 border-green-500">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-sm text-gray-500">Cart Total</p>
                        <p id="statsTotal" class="text-2xl font-bold text-gray-800">KES 0.00</p>
                    </div>
                    <i class="fas fa-money-bill-wave text-3xl text-green-500"></i>
                </div>
            </div>
            <div class="bg-white rounded-xl p-4 shadow-lg border-l-4 border-blue-500">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-sm text-gray-500">Tax Amount</p>
                        <p id="statsTax" class="text-2xl font-bold text-gray-800">KES 0.00</p>
                    </div>
                    <i class="fas fa-percentage text-3xl text-blue-500"></i>
                </div>
            </div>
            <div class="bg-white rounded-xl p-4 shadow-lg border-l-4 border-yellow-500">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-sm text-gray-500">Grand Total</p>
                        <p id="statsGrandTotal" class="text-2xl font-bold text-gray-800">KES 0.00</p>
                    </div>
                    <i class="fas fa-receipt text-3xl text-yellow-500"></i>
                </div>
            </div>
        </div>

        <!-- Main Content Grid -->
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
            <!-- Products Panel -->
            <div class="lg:col-span-2">
                <div class="bg-white rounded-2xl shadow-xl border border-gray-100 overflow-hidden">
                    <!-- Products Header -->
                    <div class="gradient-bg px-6 py-4">
                        <div class="flex flex-col md:flex-row gap-4 items-center">
                            <!-- Search -->
                            <div class="flex-1 w-full">
                                <div class="relative">
                                    <i class="fas fa-search absolute left-4 top-1/2 transform -translate-y-1/2 text-white"></i>
                                    <input type="text" id="searchInput" placeholder="Search products by name, category, or description..."
                                        class="w-full pl-12 pr-4 py-3.5 bg-white/90 backdrop-blur-sm border-0 rounded-xl focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent text-gray-800 placeholder-gray-500 input-focus-effect"
                                        value="<?php echo htmlspecialchars($search_query); ?>">
                                </div>
                            </div>

                            <!-- Category Filter -->
                            <div class="w-full md:w-64">
                                <select id="categoryFilter" class="custom-select w-full px-4 py-3.5 bg-white/90 backdrop-blur-sm border-0 rounded-xl focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent text-gray-800 input-focus-effect">
                                    <option value="all">All Categories</option>
                                    <?php foreach ($categories as $category): ?>
                                        <option value="<?php echo $category['slug']; ?>"
                                            <?php echo $category_filter === $category['slug'] ? 'selected' : ''; ?>>
                                            <?php echo $category['name']; ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>
                        <div class="mt-3 flex items-center justify-between">
                            <p class="text-blue-100 text-sm flex items-center">
                                <i class="fas fa-info-circle mr-2"></i>
                                Found <span id="productCount" class="font-bold"><?php echo count($products); ?></span> products
                            </p>
                            <button id="refreshProducts" class="text-white hover:text-blue-200 transition-colors duration-200">
                                <i class="fas fa-redo-alt"></i> Refresh
                            </button>
                        </div>
                    </div>

                    <!-- Products Grid -->
                    <div class="p-4">
                        <?php if (empty($products)): ?>
                            <div class="text-center py-16">
                                <div class="w-32 h-32 mx-auto mb-6 rounded-full bg-gradient-to-br from-blue-50 to-indigo-100 flex items-center justify-center shadow-inner">
                                    <i class="fas fa-search text-5xl text-blue-400"></i>
                                </div>
                                <h3 class="text-2xl font-bold text-gray-800 mb-3">No Products Found</h3>
                                <p class="text-gray-600 max-w-md mx-auto mb-8 text-lg">
                                    We couldn't find any products matching your search criteria.
                                </p>
                                <div class="space-y-4">
                                    <button onclick="location.reload()"
                                        class="bg-gradient-to-r from-blue-500 to-indigo-600 text-white px-8 py-3.5 rounded-xl hover:from-blue-600 hover:to-indigo-700 transition-all duration-300 flex items-center gap-3 mx-auto shadow-lg hover:shadow-xl transform hover:-translate-y-1">
                                        <i class="fas fa-redo"></i>
                                        Refresh Products
                                    </button>
                                    <button onclick="$('#searchInput').val('').focus(); $('#categoryFilter').val('all'); filterProducts('', 'all');"
                                        class="bg-gradient-to-r from-gray-500 to-gray-600 text-white px-8 py-3.5 rounded-xl hover:from-gray-600 hover:to-gray-700 transition-all duration-300 flex items-center gap-3 mx-auto shadow-lg hover:shadow-xl">
                                        <i class="fas fa-times"></i>
                                        Clear Filters
                                    </button>
                                </div>
                            </div>
                        <?php else: ?>
                            <div id="productsGrid" class="product-grid grid grid-cols-1 xs:grid-cols-2 sm:grid-cols-3 lg:grid-cols-4 xl:grid-cols-5 gap-4 md:gap-5 max-h-[calc(100vh-350px)] overflow-y-auto custom-scrollbar p-2">
                                <?php foreach ($products as $product):
                                    $primary_image = !empty($product['primary_image']) ? '../../' . $product['primary_image'] : '';
                                    $is_on_sale = false;
                                    $discount_percentage = 0;
                                    $stock_status = $product['stock_quantity'] > 10 ? 'good' : ($product['stock_quantity'] > 0 ? 'low' : 'out');
                                ?>
                                    <!-- Product Card - Wider Version -->
                                    <!-- Product Card - Optimized Width -->
                                    <div class="product-card fade-in bg-white hover:shadow-2xl transition-all duration-300 hover:-translate-y-1 w-full min-w-[260px] max-w-[300px] mx-auto"
                                        data-category="<?php echo $product['category_id']; ?>"
                                        data-name="<?php echo htmlspecialchars(strtolower($product['name'])); ?>"
                                        data-price="<?php echo $product['price']; ?>"
                                        data-stock="<?php echo $product['stock_quantity']; ?>">

                                        <!-- Product Image Container -->
                                        <div class="relative overflow-hidden rounded-t-xl bg-gradient-to-br from-gray-50 to-gray-100 group">
                                            <!-- Image -->
                                            <div class="aspect-square relative overflow-hidden">
                                                <?php if (!empty($primary_image)): ?>
                                                    <img src="<?php echo htmlspecialchars($primary_image); ?>"
                                                        alt="<?php echo htmlspecialchars($product['name']); ?>"
                                                        class="w-full h-full object-cover transition-all duration-500 group-hover:scale-110"
                                                        onerror="this.onerror=null;this.src='https://images.unsplash.com/photo-1555982105-d25af4182e4e?ixlib=rb-1.2.1&auto=format&fit=crop&w=300&q=80'">
                                                <?php else: ?>
                                                    <div class="w-full h-full flex flex-col items-center justify-center p-4 bg-gradient-to-br from-gray-100 to-gray-200">
                                                        <i class="fas fa-box text-4xl text-gray-400 mb-2"></i>
                                                        <span class="text-xs text-gray-500 text-center">No image</span>
                                                    </div>
                                                <?php endif; ?>

                                                <!-- Sale Badge -->
                                                <?php if ($is_on_sale): ?>
                                                    <div class="absolute top-3 left-3">
                                                        <span class="inline-flex items-center px-3 py-1.5 rounded-full text-xs font-bold bg-gradient-to-r from-red-500 to-rose-600 text-white shadow-lg animate-pulse">
                                                            <i class="fas fa-fire mr-1"></i>
                                                            -<?php echo $discount_percentage; ?>%
                                                        </span>
                                                    </div>
                                                <?php endif; ?>

                                                <!-- Stock Badge -->
                                                <div class="absolute top-3 right-3">
                                                    <span class="inline-flex items-center px-3 py-1.5 rounded-full text-xs font-bold shadow-lg <?php echo $stock_status === 'good' ? 'bg-gradient-to-r from-green-500 to-emerald-600 text-white' : ($stock_status === 'low' ? 'bg-gradient-to-r from-yellow-500 to-orange-600 text-white' : 'bg-gradient-to-r from-red-500 to-rose-600 text-white'); ?>">
                                                        <i class="fas fa-boxes mr-1"></i>
                                                        <?php echo $product['stock_quantity']; ?>
                                                    </span>
                                                </div>

                                                <!-- Quick Add Button (Overlay) -->
                                                <div class="absolute inset-0 bg-gradient-to-t from-black/60 via-transparent to-transparent opacity-0 group-hover:opacity-100 transition-all duration-300 flex items-center justify-center">
                                                    <button onclick="addToCart(<?php echo $product['id']; ?>, true)"
                                                        class="bg-gradient-to-r from-blue-500 to-indigo-600 text-white px-6 py-3 rounded-xl hover:from-blue-600 hover:to-indigo-700 transition-all duration-300 transform -translate-y-4 group-hover:translate-y-0 opacity-0 group-hover:opacity-100 shadow-2xl flex items-center gap-2">
                                                        <i class="fas fa-cart-plus"></i>
                                                        <span>Quick Add</span>
                                                    </button>
                                                </div>
                                            </div>

                                            <!-- Category Badge -->
                                            <div class="absolute bottom-3 left-3 right-3">
                                                <span class="inline-block px-3 py-1.5 text-xs font-medium bg-white/90 backdrop-blur-sm text-blue-700 rounded-full shadow-sm">
                                                    <i class="fas fa-tag mr-1"></i>
                                                    <?php echo htmlspecialchars($product['category_name']); ?>
                                                </span>
                                            </div>
                                        </div>

                                        <!-- Product Info -->
                                        <div class="p-4 flex-1 flex flex-col">
                                            <!-- Product Name -->
                                            <h4 class="font-bold text-gray-900 text-sm mb-2 leading-tight group-hover:text-blue-700 transition-colors duration-200 min-h-[2.8rem] line-clamp-2"
                                                title="<?php echo htmlspecialchars($product['name']); ?>">
                                                <?php echo htmlspecialchars($product['name']); ?>
                                            </h4>

                                            <!-- Product SKU -->
                                            <?php if (!empty($product['sku'])): ?>
                                                <div class="mb-2">
                                                    <span class="inline-block px-2 py-1 bg-gray-100 text-gray-600 text-xs rounded font-mono truncate max-w-full">
                                                        SKU: <?php echo htmlspecialchars($product['sku']); ?>
                                                    </span>
                                                </div>
                                            <?php endif; ?>

                                            <!-- Price Section -->
                                            <div class="mb-3">
                                                <div class="flex items-center justify-between">
                                                    <div class="space-y-1">
                                                        <!-- Current Price -->
                                                        <div class="flex items-baseline gap-2">
                                                            <span class="text-blue-600 font-bold text-lg">
                                                                KES <?php echo number_format($product['price'], 2); ?>
                                                            </span>
                                                        </div>
                                                    </div>

                                                    <!-- Rating -->
                                                    <?php if (isset($product['rating']) && $product['rating'] > 0): ?>
                                                        <div class="flex items-center gap-1 bg-yellow-50 px-2 py-1 rounded">
                                                            <i class="fas fa-star text-yellow-400 text-xs"></i>
                                                            <span class="text-xs font-medium text-gray-700"><?php echo number_format($product['rating'], 1); ?></span>
                                                        </div>
                                                    <?php endif; ?>
                                                </div>
                                            </div>

                                            <!-- Stock Information -->
                                            <div class="mb-4">
                                                <div class="flex items-center justify-between mb-1">
                                                    <span class="text-xs text-gray-600">Stock:</span>
                                                    <span class="text-xs font-semibold <?php echo $product['stock_quantity'] > 10 ? 'text-green-600' : ($product['stock_quantity'] > 0 ? 'text-yellow-600' : 'text-red-600'); ?>">
                                                        <?php echo $product['stock_quantity']; ?> units
                                                    </span>
                                                </div>

                                                <!-- Stock Progress Bar -->
                                                <?php
                                                $stock_percentage = $product['stock_quantity'] > 20 ? 100 : ($product['stock_quantity'] * 5);
                                                $stock_color = $product['stock_quantity'] > 10 ? 'bg-green-500' : ($product['stock_quantity'] > 5 ? 'bg-yellow-500' : 'bg-red-500');
                                                ?>
                                                <div class="w-full bg-gray-200 rounded-full h-1.5">
                                                    <div class="h-1.5 rounded-full <?php echo $stock_color; ?>"
                                                        style="width: <?php echo min($stock_percentage, 100); ?>%"></div>
                                                </div>

                                                <!-- Low Stock Warning -->
                                                <?php if ($product['stock_quantity'] <= 5 && $product['stock_quantity'] > 0): ?>
                                                    <div class="mt-1 text-xs font-medium text-red-600">
                                                        <i class="fas fa-exclamation-triangle mr-1"></i> Low stock
                                                    </div>
                                                <?php endif; ?>
                                            </div>

                                            <!-- Add to Cart Form -->
                                            <div class="mt-auto space-y-3">
                                                <!-- Quantity Selector -->
                                                <div class="flex items-center gap-2">
                                                    <div class="flex-1 flex items-center border border-gray-300 rounded-xl overflow-hidden hover:border-blue-400 transition-colors duration-200">
                                                        <button type="button"
                                                            onclick="adjustQuantity(<?php echo $product['id']; ?>, -1)"
                                                            class="w-9 h-9 flex items-center justify-center text-gray-600 hover:text-blue-600 hover:bg-blue-50 transition-colors duration-200">
                                                            <i class="fas fa-minus"></i>
                                                        </button>
                                                        <input type="number"
                                                            id="qty_<?php echo $product['id']; ?>"
                                                            value="1"
                                                            min="1"
                                                            max="<?php echo $product['stock_quantity']; ?>"
                                                            class="flex-1 w-0 px-3 py-2 text-center border-0 focus:outline-none focus:ring-0 text-sm font-medium quantity-input"
                                                            onchange="validateQuantity(<?php echo $product['id']; ?>)">
                                                        <button type="button"
                                                            onclick="adjustQuantity(<?php echo $product['id']; ?>, 1)"
                                                            class="w-9 h-9 flex items-center justify-center text-gray-600 hover:text-blue-600 hover:bg-blue-50 transition-colors duration-200">
                                                            <i class="fas fa-plus"></i>
                                                        </button>
                                                    </div>

                                                    <!-- Add to Cart Button -->
                                                    <button onclick="addToCart(<?php echo $product['id']; ?>)"
                                                        data-product-id="<?php echo $product['id']; ?>"
                                                        class="add-to-cart-btn btn-hover-effect bg-gradient-to-r from-blue-500 to-indigo-600 text-white px-4 py-2.5 rounded-xl hover:from-blue-600 hover:to-indigo-700 transition-all duration-300 flex items-center justify-center gap-2 shadow-lg hover:shadow-xl flex-shrink-0 min-w-[80px] group">
                                                        <i class="fas fa-cart-plus group-hover:scale-110 transition-transform duration-200"></i>
                                                        <span class="font-medium text-sm">Add</span>
                                                    </button>
                                                </div>

                                                <!-- Quick Actions -->
                                                <div class="flex items-center justify-between text-xs text-gray-500">
                                                    <button onclick="quickView(<?php echo $product['id']; ?>)"
                                                        class="flex items-center gap-1 hover:text-blue-600 transition-colors duration-200 px-2 py-1 rounded hover:bg-blue-50">
                                                        <i class="fas fa-eye"></i>
                                                        <span>Details</span>
                                                    </button>
                                                    <button onclick="copyProductInfo(<?php echo $product['id']; ?>)"
                                                        class="flex items-center gap-1 hover:text-blue-600 transition-colors duration-200 px-2 py-1 rounded hover:bg-blue-50">
                                                        <i class="fas fa-copy"></i>
                                                        <span>Copy</span>
                                                    </button>
                                                    <?php if (!empty($product['barcode'])): ?>
                                                        <div class="text-xs text-gray-400 truncate max-w-[80px]" title="<?php echo htmlspecialchars($product['barcode']); ?>">
                                                            <i class="fas fa-barcode mr-1"></i>
                                                            <?php echo substr($product['barcode'], 0, 8); ?>...
                                                        </div>
                                                    <?php endif; ?>
                                                </div>
                                            </div>
                                        </div>

                                        <!-- Featured Badge -->
                                        <?php if ($product['featured'] ?? false): ?>
                                            <div class="absolute -top-2 -right-2">
                                                <div class="bg-gradient-to-r from-blue-600 to-blue-700 text-white text-xs font-bold px-3 py-1 rounded-full shadow-lg rotate-12">
                                                    <i class="fas fa-star mr-1"></i> Featured
                                                </div>
                                            </div>
                                        <?php endif; ?>
                                    </div>
                                <?php endforeach; ?>
                            </div>

                            <!-- Products Count & Actions -->
                            <div class="mt-6 pt-6 border-t border-gray-200 flex flex-col sm:flex-row justify-between items-center gap-4">
                                <div class="flex items-center gap-3">
                                    <span class="text-sm text-gray-600">
                                        <span id="productCount" class="font-bold text-blue-600"><?php echo count($products); ?></span> products found
                                    </span>
                                    <span class="text-gray-400 hidden sm:inline">•</span>
                                    <span class="text-xs text-gray-500">
                                        <?php
                                        $totalStock = array_sum(array_column($products, 'stock_quantity'));
                                        echo number_format($totalStock); ?> items in stock
                                    </span>
                                </div>
                                <div class="flex items-center gap-3">
                                    <button onclick="sortProducts('price', 'asc')"
                                        class="text-xs px-3 py-1.5 border border-gray-300 rounded-lg hover:bg-gray-50 hover:border-gray-400 transition-colors duration-200 flex items-center gap-1">
                                        <i class="fas fa-sort-amount-up-alt"></i>
                                        Sort by Price
                                    </button>
                                    <button onclick="exportProducts()"
                                        class="text-xs px-3 py-1.5 border border-gray-300 rounded-lg hover:bg-gray-50 hover:border-gray-400 transition-colors duration-200 flex items-center gap-1">
                                        <i class="fas fa-download"></i>
                                        Export
                                    </button>
                                </div>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <!-- Cart Panel -->
            <div class="lg:col-span-1">
                <div class="cart-summary bg-white rounded-2xl shadow-xl border border-gray-100 overflow-hidden sticky top-6">
                    <!-- Cart Header -->
                    <div class="gradient-bg-info px-6 py-4">
                        <div class="flex justify-between items-center">
                            <div class="flex items-center gap-3">
                                <div class="bg-white/20 p-2 rounded-lg">
                                    <i class="fas fa-shopping-cart text-white text-xl"></i>
                                </div>
                                <div>
                                    <h2 class="text-xl font-bold text-white">Shopping Cart</h2>
                                    <p class="text-blue-100 text-sm">Items added for checkout</p>
                                </div>
                            </div>
                            <span id="cartCount" class="bg-white text-blue-600 text-sm font-bold px-3 py-1.5 rounded-full shadow-lg">
                                <?php echo $item_count; ?>
                            </span>
                        </div>
                    </div>

                    <!-- Cart Content -->
                    <div class="p-4">
                        <!-- Empty Cart Message -->
                        <div id="emptyCartMessage" class="<?php echo empty($_SESSION['pos_cart']) ? '' : 'hidden'; ?> text-center py-8">
                            <div class="w-20 h-20 mx-auto mb-6 rounded-full bg-gradient-to-br from-gray-100 to-gray-200 flex items-center justify-center">
                                <i class="fas fa-shopping-cart text-3xl text-gray-400"></i>
                            </div>
                            <h3 class="text-lg font-semibold text-gray-700 mb-3">Your Cart is Empty</h3>
                            <p class="text-gray-500 text-sm mb-6">Start adding products from the catalog</p>
                            <div class="animate-bounce">
                                <i class="fas fa-arrow-left text-2xl text-blue-500"></i>
                            </div>
                        </div>

                        <!-- Cart Items -->
                        <div id="cartContent" class="<?php echo empty($_SESSION['pos_cart']) ? 'hidden' : ''; ?>">
                            <!-- Cart Items List -->
                            <div id="cartItems" class="space-y-3 max-h-[300px] overflow-y-auto custom-scrollbar mb-6 pr-2">
                                <!-- Items will be loaded dynamically -->
                            </div>

                            <!-- Cart Totals -->
                            <div class="border-t border-gray-200 pt-6">
                                <div id="cartTotals" class="space-y-3">
                                    <!-- Totals will be loaded dynamically -->
                                </div>

                                <!-- Update Cart Button -->
                                <button onclick="updateCart()" id="updateCartBtn"
                                    class="w-full mt-6 btn-hover-effect bg-gradient-to-r from-blue-500 to-indigo-600 text-white py-3.5 rounded-xl font-semibold hover:from-blue-600 hover:to-indigo-700 transition-all duration-300 flex items-center justify-center gap-2 shadow-lg hover:shadow-xl">
                                    <i class="fas fa-sync-alt"></i>
                                    Update Cart
                                </button>
                            </div>
                        </div>

                        <!-- Customer Form -->
                        <div id="customerForm" class="<?php echo empty($_SESSION['pos_cart']) ? 'hidden' : ''; ?> mt-8">
                            <form method="POST" id="saleForm" class="space-y-4">
                <?php echo csrf_field(); ?>
                                <input type="hidden" name="process_sale" value="1">

                                <div class="flex items-center gap-3 mb-6 pb-4 border-b border-gray-200">
                                    <div class="bg-gradient-to-r from-blue-500 to-indigo-500 p-2 rounded-lg">
                                        <i class="fas fa-user text-white"></i>
                                    </div>
                                    <div>
                                        <h3 class="font-bold text-gray-800">Customer Information</h3>
                                        <p class="text-gray-500 text-sm">Enter customer details for this sale</p>
                                    </div>
                                </div>

                                <div class="space-y-4">
                                    <!-- Customer Name -->
                                    <div>
                                        <label class="block text-sm font-medium text-gray-700 mb-2">
                                            <i class="fas fa-user text-blue-500 mr-2"></i>
                                            Customer Name *
                                        </label>
                                        <input type="text"
                                            name="customer_name"
                                            id="customer_name"
                                            required
                                            class="w-full px-4 py-3 border border-gray-300 rounded-xl focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent input-focus-effect"
                                            placeholder="Enter full name">
                                    </div>

                                    <!-- Phone Number -->
                                    <div>
                                        <label class="block text-sm font-medium text-gray-700 mb-2">
                                            <i class="fas fa-phone text-green-500 mr-2"></i>
                                            Phone Number *
                                        </label>
                                        <input type="tel"
                                            name="customer_phone"
                                            id="customer_phone"
                                            required
                                            class="w-full px-4 py-3 border border-gray-300 rounded-xl focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent input-focus-effect"
                                            placeholder="0712 345 678"
                                            pattern="[0-9]{10,12}">
                                    </div>

                                    <!-- Email -->
                                    <div>
                                        <label class="block text-sm font-medium text-gray-700 mb-2">
                                            <i class="fas fa-envelope text-blue-500 mr-2"></i>
                                            Email (Optional)
                                        </label>
                                        <input type="email"
                                            name="customer_email"
                                            id="customer_email"
                                            class="w-full px-4 py-3 border border-gray-300 rounded-xl focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent input-focus-effect"
                                            placeholder="customer@example.com">
                                    </div>

                                    <!-- Payment Method -->
                                    <div>
                                        <label class="block text-sm font-medium text-gray-700 mb-2">
                                            <i class="fas fa-credit-card text-yellow-500 mr-2"></i>
                                            Payment Method *
                                        </label>
                                        <select name="payment_method"
                                            id="paymentMethod"
                                            required
                                            class="custom-select w-full px-4 py-3 border border-gray-300 rounded-xl focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent input-focus-effect">
                                            <option value="cash">Cash</option>
                                            <option value="mpesa">M-Pesa</option>
                                            <option value="card">Credit/Debit Card</option>
                                            <option value="bank_transfer">Bank Transfer</option>
                                        </select>
                                    </div>

                                    <!-- M-Pesa Note -->
                                    <div id="mpesaNote" class="hidden p-4 bg-gradient-to-r from-yellow-50 to-orange-50 border border-yellow-200 rounded-xl">
                                        <div class="flex items-start">
                                            <div class="bg-gradient-to-r from-yellow-500 to-orange-500 p-2 rounded-lg mr-3">
                                                <i class="fas fa-mobile-alt text-white"></i>
                                            </div>
                                            <div>
                                                <p class="text-sm font-semibold text-yellow-800 mb-1">M-Pesa Payment Instructions</p>
                                                <p class="text-xs text-yellow-700">
                                                    A payment request will be sent to the customer's phone.
                                                    Ask them to enter their M-Pesa PIN when prompted.
                                                </p>
                                            </div>
                                        </div>
                                    </div>

                                    <!-- Notes -->
                                    <div>
                                        <label class="block text-sm font-medium text-gray-700 mb-2">
                                            <i class="fas fa-sticky-note text-red-500 mr-2"></i>
                                            Notes (Optional)
                                        </label>
                                        <textarea name="notes"
                                            id="notes"
                                            rows="3"
                                            class="w-full px-4 py-3 border border-gray-300 rounded-xl focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent input-focus-effect resize-none"
                                            placeholder="Any special instructions or notes..."></textarea>
                                    </div>
                                </div>

                                <!-- Action Buttons -->
                                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 mt-8">
                                    <button type="button"
                                        onclick="saveAsPending()"
                                        class="btn-hover-effect bg-gradient-to-r from-yellow-500 to-orange-600 text-white py-3.5 rounded-xl font-semibold hover:from-yellow-600 hover:to-orange-700 transition-all duration-300 flex items-center justify-center gap-2 shadow-lg hover:shadow-xl">
                                        <i class="fas fa-clock"></i>
                                        Save as Pending
                                    </button>
                                    <button type="submit"
                                        id="completeSaleBtn"
                                        class="btn-hover-effect bg-gradient-to-r from-green-500 to-emerald-600 text-white py-3.5 rounded-xl font-semibold hover:from-green-600 hover:to-emerald-700 transition-all duration-300 flex items-center justify-center gap-2 shadow-lg hover:shadow-xl">
                                        <i class="fas fa-check-circle"></i>
                                        Complete Sale
                                    </button>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Pending Orders Modal -->
    <div id="pendingOrdersModal" class="hidden fixed inset-0 bg-black/70 backdrop-blur-sm z-50 overflow-y-auto transition-all duration-300">
        <div class="min-h-screen px-4 text-center">
            <!-- Modal Container -->
            <div class="inline-block align-bottom bg-white rounded-2xl text-left overflow-hidden shadow-2xl transform transition-all sm:my-8 sm:align-middle sm:max-w-2xl sm:w-full">
                <!-- Modal Header -->
                <div class="gradient-bg-warning px-6 py-5">
                    <div class="flex justify-between items-center">
                        <div class="flex items-center gap-3">
                            <div class="bg-white/20 p-2 rounded-lg">
                                <i class="fas fa-clock text-white text-xl"></i>
                            </div>
                            <div>
                                <h3 class="text-xl font-bold text-white">Pending Orders</h3>
                                <p class="text-orange-100 text-sm">Saved orders waiting for confirmation</p>
                            </div>
                        </div>
                        <button onclick="closePendingModal()"
                            class="text-white hover:text-orange-200 transition-colors duration-200 p-2 hover:bg-white/10 rounded-lg">
                            <i class="fas fa-times text-xl"></i>
                        </button>
                    </div>
                </div>

                <!-- Pending Orders List -->
                <div class="p-6 bg-gradient-to-b from-white to-gray-50">
                    <div id="pendingOrdersList" class="space-y-4 max-h-[50vh] overflow-y-auto custom-scrollbar pr-2">
                        <!-- Pending orders will be loaded here -->
                    </div>

                    <!-- Loading State -->
                    <div id="pendingOrdersLoading" class="text-center py-12">
                        <div class="loading-spinner mx-auto mb-4"></div>
                        <p class="text-gray-500">Loading pending orders...</p>
                    </div>

                    <!-- No Orders Message -->
                    <div id="noPendingOrders" class="text-center py-12 hidden">
                        <div class="w-20 h-20 mx-auto mb-6 rounded-full bg-gradient-to-br from-gray-100 to-gray-200 flex items-center justify-center">
                            <i class="fas fa-inbox text-3xl text-gray-400"></i>
                        </div>
                        <h4 class="text-lg font-semibold text-gray-700 mb-3">No Pending Orders</h4>
                        <p class="text-gray-500 text-sm mb-6">Save incomplete orders using "Save as Pending" button</p>
                        <button onclick="closePendingModal()"
                            class="bg-gradient-to-r from-gray-500 to-gray-700 text-white px-6 py-2.5 rounded-xl hover:from-gray-600 hover:to-gray-800 transition-all duration-300">
                            Close
                        </button>
                    </div>
                </div>

                <!-- Modal Footer -->
                <div class="bg-gray-50 px-6 py-4 border-t border-gray-200">
                    <div class="flex justify-between items-center">
                        <button onclick="closePendingModal()"
                            class="px-5 py-2.5 border-2 border-gray-300 text-gray-700 rounded-xl hover:bg-gray-50 transition-all duration-300 hover:border-gray-400">
                            Close Modal
                        </button>
                        <div class="text-sm">
                            <span class="text-gray-500" id="pendingOrdersCount">0 orders found</span>
                            <span class="mx-2 text-gray-300">•</span>
                            <span class="text-gray-500">Session: <?php echo substr($pos_session_id, 0, 8); ?>...</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Receipt Template (Hidden for printing) -->
    <div id="receiptTemplate" class="hidden no-print">
        <!-- Receipt template for printing -->
    </div>

    <script>
        // Every POST made from the POS carries the CSRF token.
        const csrfToken = '<?php echo e(csrf_token()); ?>';

        $.ajaxSetup({
            beforeSend: function (xhr, settings) {
                if (!settings.type || settings.type.toUpperCase() !== 'POST') {
                    return;
                }
                if (settings.data instanceof FormData) {
                    if (!settings.data.has('csrf_token')) {
                        settings.data.append('csrf_token', csrfToken);
                    }
                } else if (typeof settings.data === 'string') {
                    if (settings.data.indexOf('csrf_token=') === -1) {
                        settings.data += '&csrf_token=' + encodeURIComponent(csrfToken);
                    }
                } else if (settings.data) {
                    if (!settings.data.csrf_token) {
                        settings.data.csrf_token = csrfToken;
                    }
                } else {
                    settings.data = { csrf_token: csrfToken };
                }
            }
        });

        // Toast Notification System
        class Toast {
            constructor() {
                this.container = $('#toastContainer');
                this.toasts = [];
                this.maxToasts = 3;
            }

            show(type, message, duration = 4000) {
                const toastId = 'toast_' + Date.now() + Math.random().toString(36).substr(2, 9);
                const icons = {
                    success: 'fa-check-circle',
                    error: 'fa-exclamation-circle',
                    info: 'fa-info-circle',
                    warning: 'fa-exclamation-triangle'
                };

                const toastHtml = `
                <div id="${toastId}" class="toast toast-${type}">
                    <div class="toast-content">
                        <div class="toast-icon">
                            <i class="fas ${icons[type] || icons.info}"></i>
                        </div>
                        <div class="toast-message">${message}</div>
                        <button onclick="toast.hide('${toastId}')" class="toast-close">
                            <i class="fas fa-times"></i>
                        </button>
                    </div>
                    <div class="toast-progress">
                        <div class="toast-progress-bar" style="animation-duration: ${duration}ms"></div>
                    </div>
                </div>
            `;

                this.container.prepend(toastHtml);
                this.toasts.unshift(toastId);

                // Limit number of visible toasts
                if (this.toasts.length > this.maxToasts) {
                    this.hide(this.toasts[this.maxToasts]);
                }

                // Auto-remove after duration
                if (duration > 0) {
                    setTimeout(() => {
                        this.hide(toastId);
                    }, duration);
                }

                // Update toast positions
                this.updatePositions();

                return toastId;
            }

            hide(toastId) {
                const toast = $('#' + toastId);
                if (toast.length) {
                    toast.addClass('hiding');

                    setTimeout(() => {
                        toast.remove();
                        const index = this.toasts.indexOf(toastId);
                        if (index > -1) {
                            this.toasts.splice(index, 1);
                        }
                        this.updatePositions();
                    }, 500);
                }
            }

            updatePositions() {
                $('.toast').each((index, element) => {
                    if (index >= this.maxToasts) {
                        $(element).hide();
                    } else {
                        $(element).show();
                    }
                });
            }

            success(message, duration = 4000) {
                return this.show('success', message, duration);
            }

            error(message, duration = 5000) {
                return this.show('error', message, duration);
            }

            info(message, duration = 4000) {
                return this.show('info', message, duration);
            }

            warning(message, duration = 4500) {
                return this.show('warning', message, duration);
            }

            clearAll() {
                this.toasts.forEach(toastId => {
                    this.hide(toastId);
                });
            }
        }

        // Initialize toast system
        const toast = new Toast();

        // Global variables
        let cartUpdateTimer;
        let pendingOrdersInterval;
        let isProcessing = false;
        let autoSaveInterval;

        // Toast notification function
        function showMessage(type, message, autoRemove = true, duration = 4000) {
            switch (type) {
                case 'success':
                    return toast.success(message, duration);
                case 'error':
                    return toast.error(message, duration);
                case 'info':
                    return toast.info(message, duration);
                case 'warning':
                    return toast.warning(message, duration);
                default:
                    return toast.info(message, duration);
            }
        }

        // Quantity adjustment functions
        function adjustQuantity(productId, change) {
            const input = $('#qty_' + productId);
            let currentValue = parseInt(input.val()) || 1;
            const maxStock = parseInt(input.attr('max')) || 999;
            const newValue = Math.max(1, Math.min(maxStock, currentValue + change));
            input.val(newValue);

            // Visual feedback
            if (change > 0) {
                input.css({
                    'transform': 'scale(1.05)',
                    'transition': 'transform 0.1s ease'
                });
                setTimeout(() => {
                    input.css('transform', 'scale(1)');
                }, 100);
            }
        }

        function validateQuantity(productId) {
            const input = $('#qty_' + productId);
            let value = parseInt(input.val()) || 1;
            const maxStock = parseInt(input.attr('max')) || 999;

            if (value < 1) {
                input.val(1);
                showMessage('error', 'Quantity must be at least 1');
            } else if (value > maxStock) {
                input.val(maxStock);
                showMessage('error', `Maximum quantity is ${maxStock}`);
            }
        }

        // Product quick view
        function quickView(productId) {
            showMessage('info', 'Quick view feature coming soon...');
            // You can implement a modal with detailed product info
        }

        // Copy product info
        function copyProductInfo(productId) {
            const productCard = $(`.product-card[data-product-id="${productId}"]`);
            const productName = productCard.find('h4').text();
            const productPrice = productCard.data('price');

            const textToCopy = `${productName} - KES ${parseFloat(productPrice).toFixed(2)}`;

            navigator.clipboard.writeText(textToCopy).then(() => {
                showMessage('success', 'Product info copied to clipboard!');
            }).catch(err => {
                showMessage('error', 'Failed to copy product info');
            });
        }

        // Sort products
        function sortProducts(sortBy, order = 'asc') {
            const container = $('#productsGrid');
            const products = container.find('.product-card').toArray();

            products.sort((a, b) => {
                const aVal = $(a).data(sortBy);
                const bVal = $(b).data(sortBy);

                if (order === 'asc') {
                    return aVal - bVal;
                } else {
                    return bVal - aVal;
                }
            });

            container.empty().append(products);
            showMessage('success', `Products sorted by ${sortBy} (${order === 'asc' ? 'low to high' : 'high to low'})`);
        }

        // Export products
        function exportProducts() {
            const products = [];
            $('.product-card').each(function() {
                products.push({
                    name: $(this).find('h4').text(),
                    price: $(this).data('price'),
                    category: $(this).data('category'),
                    stock: $(this).data('stock')
                });
            });

            const csvContent = "data:text/csv;charset=utf-8," +
                "Name,Price,Category,Stock\n" +
                products.map(p => `"${p.name}",${p.price},${p.category},${p.stock}`).join("\n");

            const encodedUri = encodeURI(csvContent);
            const link = document.createElement("a");
            link.setAttribute("href", encodedUri);
            link.setAttribute("download", "products_export.csv");
            document.body.appendChild(link);
            link.click();
            document.body.removeChild(link);

            showMessage('success', 'Products exported to CSV');
        }

        // Add to cart function
        function addToCart(productId, quickAdd = false) {
            if (isProcessing) {
                showMessage('warning', 'Please wait, processing previous action...');
                return;
            }

            // Get quantity
            let quantityInput = $('#qty_' + productId);
            if (!quantityInput.length) {
                quantityInput = $(`[data-product-id="${productId}"]`).siblings('input[type="number"]').first();
            }

            let quantity = parseInt(quantityInput.val()) || 1;
            const maxStock = parseInt(quantityInput.attr('max')) || 999;

            // Validate quantity
            if (quantity < 1) {
                showMessage('error', 'Quantity must be at least 1');
                quantityInput.val(1);
                return;
            }

            if (quantity > maxStock) {
                showMessage('error', `Only ${maxStock} items available in stock`);
                quantityInput.val(Math.max(1, maxStock));
                quantity = Math.max(1, maxStock);
            }

            // Show loading state
            const addButton = $(`.add-to-cart-btn[data-product-id="${productId}"]`);
            if (!addButton.length) {
                addButton = $(`[onclick*="addToCart(${productId})"]`);
            }

            const originalText = addButton.html();
            addButton.html('<i class="fas fa-spinner fa-spin"></i>').prop('disabled', true);
            addButton.addClass('opacity-75 cursor-not-allowed');
            isProcessing = true;

            $.ajax({
                url: 'index.php',
                type: 'POST',
                data: {
                    action: 'add_to_cart',
                    product_id: productId,
                    quantity: quantity
                },
                dataType: 'json',
                success: function(response) {
                    // Restore button
                    setTimeout(() => {
                        addButton.html(originalText).prop('disabled', false);
                        addButton.removeClass('opacity-75 cursor-not-allowed');
                        isProcessing = false;
                    }, 300);

                    if (response.success) {
                        // Show success animation
                        addButton.addClass('gradient-bg-success');
                        setTimeout(() => {
                            addButton.removeClass('gradient-bg-success');
                        }, 800);

                        // Show success notification
                        const productName = response.data?.product_name || 'Product';
                        if (quickAdd) {
                            showMessage('success', ` ${productName} added to cart (${quantity}x) - Quick Add!`);
                        } else {
                            showMessage('success', ` ${productName} added to cart (${quantity}x)`);
                        }

                        // Update cart display
                        updateCartDisplay();

                        // Update stock display
                        const stockElement = $(`.product-card[data-product-id="${productId}"] .stock-badge span`);
                        if (stockElement.length) {
                            const currentStock = parseInt(stockElement.text()) || 0;
                            const newStock = Math.max(0, currentStock - quantity);
                            stockElement.text(newStock);

                            // Update stock badge color
                            stockElement.removeClass('bg-gradient-to-r from-green-500 to-emerald-600 bg-gradient-to-r from-yellow-500 to-orange-600 bg-gradient-to-r from-red-500 to-rose-600 text-white');
                            if (newStock > 10) {
                                stockElement.addClass('bg-gradient-to-r from-green-500 to-emerald-600 text-white');
                            } else if (newStock > 0) {
                                stockElement.addClass('bg-gradient-to-r from-yellow-500 to-orange-600 text-white');
                                if (newStock <= 5) {
                                    showMessage('warning', `Low stock: ${productName} has only ${newStock} left`);
                                }
                            } else {
                                stockElement.addClass('bg-gradient-to-r from-red-500 to-rose-600 text-white');
                                showMessage('error', `${productName} is now out of stock`);
                            }

                            // Update max attribute
                            quantityInput.attr('max', newStock);
                            if (quantity > newStock) {
                                quantityInput.val(Math.max(1, newStock));
                            }
                        }

                        // Play success sound (optional)
                        playSound('success');
                    } else {
                        showMessage('error', response.message || 'Failed to add to cart');
                        playSound('error');
                    }
                },
                error: function(xhr, status, error) {
                    // Restore button
                    addButton.html(originalText).prop('disabled', false);
                    addButton.removeClass('opacity-75 cursor-not-allowed');
                    isProcessing = false;

                    console.error('Add to cart error:', error);

                    let errorMsg = 'Network error. Please check your connection and try again.';
                    try {
                        const response = JSON.parse(xhr.responseText);
                        if (response.message) {
                            errorMsg = response.message;
                        }
                    } catch (e) {
                        // If not JSON, use generic error
                    }

                    showMessage('error', errorMsg);
                    playSound('error');
                }
            });
        }

        // Sound effects
        function playSound(type) {
            // You can add actual sound files here
            console.log(`Playing ${type} sound`);
        }

        // Update cart display
        function updateCartDisplay() {
            $.ajax({
                url: 'index.php',
                type: 'POST',
                data: {
                    action: 'get_cart_summary'
                },
                dataType: 'json',
                success: function(response) {
                    if (response.success && response.data) {
                        renderCart(response.data.summary || {});
                        updatePendingCount();
                        updateStats(response.data.summary || {});
                    } else {
                        console.error('Failed to get cart summary:', response);
                        renderCart({});
                        updateStats({});
                    }
                },
                error: function(xhr, status, error) {
                    console.error('Cart summary error:', error);
                    renderCart({});
                    updateStats({});
                }
            });
        }

        // Update stats display
        function updateStats(summary) {
            $('#statsItems').text(summary.item_count || 0);
            $('#statsTotal').text('KES ' + parseFloat(summary.subtotal || 0).toFixed(2));
            $('#statsTax').text('KES ' + parseFloat(summary.tax_amount || 0).toFixed(2));
            $('#statsGrandTotal').text('KES ' + parseFloat(summary.grand_total || 0).toFixed(2));
        }

        // Render cart items with improved animations
        function renderCart(summary) {
            const cartItems = $('#cartItems');
            const cartTotals = $('#cartTotals');
            const cartCount = $('#cartCount');

            const itemCount = summary.item_count || 0;
            const cartItemsList = summary.cart_items || [];

            // Update cart count with animation
            const currentCount = parseInt(cartCount.text()) || 0;
            if (currentCount !== itemCount) {
                cartCount.css({
                    'transform': 'scale(1.2)',
                    'transition': 'transform 0.2s ease'
                });
                setTimeout(() => {
                    cartCount.css('transform', 'scale(1)');
                    cartCount.text(itemCount);
                }, 200);
            } else {
                cartCount.text(itemCount);
            }

            // Show/hide cart sections
            if (itemCount > 0) {
                $('#emptyCartMessage').hide();
                $('#cartContent').show();
                $('#customerForm').show();
            } else {
                $('#emptyCartMessage').show();
                $('#cartContent').hide();
                $('#customerForm').hide();
                return;
            }

            // Render cart items
            if (cartItemsList.length > 0) {
                let itemsHtml = '';
                cartItemsList.forEach((item, index) => {
                    const imageUrl = item.image ? '../../' + item.image : 'https://via.placeholder.com/60x60?text=No+Image';
                    itemsHtml += `
                    <div class="cart-item fade-in p-3" style="animation-delay: ${index * 50}ms">
                        <div class="flex items-center gap-3">
                            <!-- Product Image -->
                            <div class="flex-shrink-0 w-16 h-16 bg-gray-100 rounded-lg overflow-hidden border border-gray-200 shadow-sm">
                                <img src="${imageUrl}" 
                                     alt="${item.name}" 
                                     class="w-full h-full object-cover hover:scale-110 transition-transform duration-300"
                                     onerror="this.src='https://via.placeholder.com/60x60?text=No+Image'">
                            </div>
                            
                            <!-- Product Info -->
                            <div class="flex-1 min-w-0">
                                <div class="flex justify-between items-start">
                                    <div class="flex-1">
                                        <h4 class="font-medium text-gray-800 text-sm truncate" title="${item.name}">${item.name}</h4>
                                        <div class="flex items-center gap-2 mt-1">
                                            <span class="text-sm font-semibold text-blue-600">KES ${parseFloat(item.price || 0).toFixed(2)}</span>
                                            <span class="text-gray-400">×</span>
                                            <input type="number" 
                                                   value="${item.quantity}" 
                                                   min="1" 
                                                   max="${item.stock}"
                                                   class="w-16 px-2 py-1 text-sm border border-gray-300 rounded-lg focus:outline-none focus:ring-1 focus:ring-blue-500 focus:border-transparent quantity-input input-focus-effect"
                                                   data-product-id="${item.id}">
                                        </div>
                                        <div class="mt-1 text-xs text-gray-500">
                                            Stock: <span class="font-medium ${item.stock <= 5 ? 'text-red-600' : (item.stock <= 10 ? 'text-yellow-600' : 'text-green-600')}">${item.stock}</span>
                                        </div>
                                    </div>
                                    
                                    <!-- Actions -->
                                    <div class="ml-2 flex flex-col items-end">
                                        <span class="font-bold text-blue-700 text-lg">KES ${parseFloat(item.total || 0).toFixed(2)}</span>
                                        <button onclick="removeFromCart(${item.id})" 
                                                class="text-red-500 hover:text-red-700 mt-2 text-sm flex items-center gap-1 transition-colors duration-200 hover:bg-red-50 px-2 py-1 rounded">
                                            <i class="fas fa-trash text-xs"></i>
                                            <span class="hidden sm:inline">Remove</span>
                                        </button>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                `;
                });
                cartItems.html(itemsHtml);

                // Render totals
                cartTotals.html(`
                <div class="space-y-2">
                    <div class="flex justify-between items-center py-2">
                        <span class="text-gray-600">Subtotal</span>
                        <span class="font-semibold text-lg">KES ${parseFloat(summary.subtotal || 0).toFixed(2)}</span>
                    </div>
                    <div class="flex justify-between items-center py-2 border-t border-gray-100">
                        <span class="text-gray-600">Tax (${summary.tax_rate || '16%'})</span>
                        <span class="font-semibold">KES ${parseFloat(summary.tax_amount || 0).toFixed(2)}</span>
                    </div>
                    <div class="border-t border-gray-200 pt-3 mt-3">
                        <div class="flex justify-between items-center py-3 bg-gradient-to-r from-blue-50 to-indigo-50 px-3 rounded-xl">
                            <span class="font-bold text-gray-800 text-lg">Total Amount</span>
                            <span class="font-bold text-blue-700 text-xl">KES ${parseFloat(summary.grand_total || 0).toFixed(2)}</span>
                        </div>
                    </div>
                </div>
            `);
            }
        }

        // Remove from cart
        function removeFromCart(productId) {
            if (!confirm('Are you sure you want to remove this item from cart?')) return;

            $.ajax({
                url: 'index.php',
                type: 'POST',
                data: {
                    action: 'remove_from_cart',
                    product_id: productId
                },
                dataType: 'json',
                success: function(response) {
                    if (response.success) {
                        showMessage('success', ' Item removed from cart');
                        updateCartDisplay();
                        playSound('success');
                    } else {
                        showMessage('error', response.message || 'Failed to remove item');
                        playSound('error');
                    }
                },
                error: function(xhr, status, error) {
                    console.error('Remove from cart error:', error);
                    showMessage('error', 'Network error. Please try again.');
                    playSound('error');
                }
            });
        }

        // Update cart quantities
        function updateCart() {
            const quantities = {};
            let hasError = false;

            // Validate all quantities first
            $('.quantity-input').each(function() {
                const productId = $(this).data('product-id');
                const quantity = parseInt($(this).val()) || 1;
                const maxStock = parseInt($(this).attr('max')) || 999;

                if (quantity < 1) {
                    showMessage('error', 'Quantity must be at least 1');
                    $(this).val(1);
                    hasError = true;
                    return false;
                }

                if (quantity > maxStock) {
                    showMessage('error', `Cannot exceed available stock of ${maxStock}`);
                    $(this).val(maxStock);
                    hasError = true;
                    return false;
                }

                if (productId && quantity > 0) {
                    quantities[productId] = quantity;
                }
            });

            if (hasError) return;

            if (Object.keys(quantities).length === 0) {
                showMessage('warning', 'No items to update');
                return;
            }

            // Show loading on update button
            const updateButton = $('#updateCartBtn');
            const originalText = updateButton.html();
            updateButton.html('<i class="fas fa-spinner fa-spin"></i> Updating...').prop('disabled', true);
            updateButton.addClass('opacity-75 cursor-not-allowed');

            $.ajax({
                url: 'index.php',
                type: 'POST',
                data: {
                    action: 'update_cart',
                    quantities: quantities
                },
                dataType: 'json',
                success: function(response) {
                    // Restore button
                    updateButton.html(originalText).prop('disabled', false);
                    updateButton.removeClass('opacity-75 cursor-not-allowed');

                    if (response.success) {
                        // Add success animation
                        updateButton.addClass('gradient-bg-success');
                        setTimeout(() => {
                            updateButton.removeClass('gradient-bg-success');
                        }, 500);

                        showMessage('success', ' Cart updated successfully');
                        updateCartDisplay();
                        playSound('success');
                    } else {
                        showMessage('error', response.message || 'Failed to update cart');
                        playSound('error');
                    }
                },
                error: function(xhr, status, error) {
                    // Restore button
                    updateButton.html(originalText).prop('disabled', false);
                    updateButton.removeClass('opacity-75 cursor-not-allowed');
                    console.error('Update cart error:', error);
                    showMessage('error', 'Network error. Please try again.');
                    playSound('error');
                }
            });
        }

        // Clear cart
        $('#clearCartBtn').click(function() {
            if (!confirm('Clear the entire cart? All items will be removed.')) return;

            $.ajax({
                url: 'index.php',
                type: 'POST',
                data: {
                    action: 'clear_cart'
                },
                dataType: 'json',
                success: function(response) {
                    if (response.success) {
                        showMessage('success', ' Cart cleared successfully');
                        updateCartDisplay();
                        playSound('success');
                    } else {
                        showMessage('error', response.message || 'Failed to clear cart');
                        playSound('error');
                    }
                },
                error: function(xhr, status, error) {
                    console.error('Clear cart error:', error);
                    showMessage('error', 'Network error. Please try again.');
                    playSound('error');
                }
            });
        });

        // Save as pending order
        function saveAsPending() {
            // Validate required fields
            const customerName = $('#customer_name').val().trim();
            const customerPhone = $('#customer_phone').val().trim();

            if (!customerName || !customerPhone) {
                showMessage('error', 'Customer name and phone are required to save as pending order');
                return;
            }

            const formData = {
                customer_name: customerName,
                customer_phone: customerPhone,
                customer_email: $('#customer_email').val().trim(),
                notes: $('#notes').val().trim(),
                payment_method: $('#paymentMethod').val(),
                action: 'save_pending_order'
            };

            // Show loading
            const saveButton = $('button[onclick="saveAsPending()"]');
            const originalText = saveButton.html();
            saveButton.html('<i class="fas fa-spinner fa-spin"></i> Saving...').prop('disabled', true);
            saveButton.addClass('opacity-75 cursor-not-allowed');

            $.ajax({
                url: 'index.php',
                type: 'POST',
                data: formData,
                dataType: 'json',
                success: function(response) {
                    // Restore button
                    saveButton.html(originalText).prop('disabled', false);
                    saveButton.removeClass('opacity-75 cursor-not-allowed');

                    if (response.success) {
                        // Add success animation
                        saveButton.addClass('gradient-bg-success');
                        setTimeout(() => {
                            saveButton.removeClass('gradient-bg-success');
                        }, 500);

                        showMessage('success', ' Order saved as pending. You can retrieve it from the Pending tab.', true, 5000);
                        playSound('success');

                        // Clear form
                        $('#customer_name, #customer_phone, #customer_email, #notes').val('');
                        $('#paymentMethod').val('cash');
                        $('#mpesaNote').addClass('hidden');

                        // Update UI
                        updateCartDisplay();
                        loadPendingOrders();
                    } else {
                        showMessage('error', response.message || 'Failed to save pending order');
                        playSound('error');
                    }
                },
                error: function(xhr, status, error) {
                    // Restore button
                    saveButton.html(originalText).prop('disabled', false);
                    saveButton.removeClass('opacity-75 cursor-not-allowed');

                    console.error('Save pending error:', xhr.responseText);

                    let errorMsg = 'Network error. Please try again.';
                    try {
                        const response = JSON.parse(xhr.responseText);
                        if (response.message) {
                            errorMsg = response.message;
                        }
                    } catch (e) {
                        if (xhr.responseText.includes('error') || xhr.responseText.includes('exception')) {
                            errorMsg = 'Server error occurred. Please check server logs.';
                        }
                    }

                    showMessage('error', errorMsg);
                    playSound('error');
                }
            });
        }

        // Update pending orders count
        function updatePendingCount() {
            $.ajax({
                url: 'index.php',
                type: 'POST',
                data: {
                    action: 'load_pending_orders'
                },
                dataType: 'json',
                success: function(response) {
                    if (response.success && response.data) {
                        const count = response.data.orders ? response.data.orders.length : 0;
                        const pendingCount = $('#pendingCount');

                        // Animate count change
                        const currentCount = parseInt(pendingCount.text()) || 0;
                        if (currentCount !== count) {
                            pendingCount.css({
                                'transform': 'scale(1.3)',
                                'transition': 'transform 0.2s ease'
                            });
                            setTimeout(() => {
                                pendingCount.css('transform', 'scale(1)');
                                pendingCount.text(count);
                            }, 200);
                        } else {
                            pendingCount.text(count);
                        }

                        $('#pendingOrdersCount').text(`${count} order${count !== 1 ? 's' : ''} found`);
                    }
                },
                error: function(xhr, status, error) {
                    console.error('Pending count error:', error);
                }
            });
        }

        // Show pending orders modal
        $('#viewPendingBtn').click(function() {
            $('#pendingOrdersModal').removeClass('hidden').addClass('flex');
            loadPendingOrders();
        });

        // Close pending orders modal
        function closePendingModal() {
            $('#pendingOrdersModal').removeClass('flex').addClass('hidden');
        }

        // Load pending orders
        function loadPendingOrders() {
            // Show loading
            $('#pendingOrdersList').hide();
            $('#noPendingOrders').hide();
            $('#pendingOrdersLoading').show();

            $.ajax({
                url: 'index.php',
                type: 'POST',
                data: {
                    action: 'load_pending_orders'
                },
                dataType: 'json',
                success: function(response) {
                    $('#pendingOrdersLoading').hide();
                    const container = $('#pendingOrdersList');
                    const noOrdersMsg = $('#noPendingOrders');

                    if (response.success && response.data && response.data.orders && response.data.orders.length > 0) {
                        let html = '';
                        response.data.orders.forEach((order, index) => {
                            const orderTime = order.created_at || 'N/A';
                            html += `
                            <div class="bg-white border border-gray-200 rounded-xl p-4 hover:shadow-lg transition-all duration-300 hover:border-blue-300 fade-in" style="animation-delay: ${index * 100}ms">
                                <div class="flex justify-between items-start">
                                    <div class="flex-1 min-w-0">
                                        <div class="flex items-center gap-2 mb-2">
                                            <h4 class="font-bold text-gray-800 truncate">${order.customer_name}</h4>
                                            <span class="inline-flex items-center px-2 py-1 rounded-full text-xs font-medium bg-blue-100 text-blue-800">
                                                ${order.item_count} item${order.item_count !== 1 ? 's' : ''}
                                            </span>
                                        </div>
                                        <div class="space-y-1 text-sm text-gray-600">
                                            <div class="flex items-center gap-2">
                                                <i class="fas fa-phone-alt text-xs text-green-500"></i>
                                                <span>${order.customer_phone}</span>
                                            </div>
                                            <div class="flex items-center gap-2">
                                                <i class="fas fa-clock text-xs text-yellow-500"></i>
                                                <span>${orderTime}</span>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="ml-4 text-right flex flex-col items-end">
                                        <div class="font-bold text-blue-700 text-xl mb-2">
                                            KES ${parseFloat(order.total_amount || 0).toFixed(2)}
                                        </div>
                                        <div class="flex gap-2">
                                            <button onclick="loadPendingOrder(${order.id})" 
                                                    class="btn-hover-effect px-4 py-2 bg-gradient-to-r from-green-500 to-emerald-600 text-white rounded-xl hover:from-green-600 hover:to-emerald-700 transition-all duration-300 flex items-center gap-2 text-sm">
                                                <i class="fas fa-check"></i>
                                                Process
                                            </button>
                                            <button onclick="deletePendingOrder(${order.id})" 
                                                    class="btn-hover-effect px-4 py-2 bg-gradient-to-r from-red-500 to-rose-600 text-white rounded-xl hover:from-red-600 hover:to-rose-700 transition-all duration-300 flex items-center gap-2 text-sm">
                                                <i class="fas fa-trash"></i>
                                                Delete
                                            </button>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        `;
                        });
                        container.html(html);
                        noOrdersMsg.addClass('hidden');
                        container.show();
                    } else {
                        container.hide();
                        noOrdersMsg.show();
                    }

                    // Update count
                    const count = response.success && response.data && response.data.orders ? response.data.orders.length : 0;
                    $('#pendingOrdersCount').text(`${count} order${count !== 1 ? 's' : ''} found`);
                },
                error: function(xhr, status, error) {
                    $('#pendingOrdersLoading').hide();
                    console.error('Load pending orders error:', error);
                    container.html(`
                    <div class="text-center py-8">
                        <div class="w-16 h-16 mx-auto mb-4 rounded-full bg-gradient-to-br from-red-50 to-rose-50 flex items-center justify-center">
                            <i class="fas fa-exclamation-triangle text-2xl text-red-500"></i>
                        </div>
                        <h4 class="text-lg font-semibold text-gray-700 mb-2">Error Loading Orders</h4>
                        <p class="text-gray-500 text-sm">Failed to load pending orders. Please try again.</p>
                        <button onclick="loadPendingOrders()" class="mt-4 px-4 py-2 bg-gradient-to-r from-blue-500 to-indigo-600 text-white rounded-xl hover:from-blue-600 hover:to-indigo-700 transition-all duration-300">
                            <i class="fas fa-redo mr-1"></i> Retry
                        </button>
                    </div>
                `).show();
                }
            });
        }

        // Load a pending order into cart
        function loadPendingOrder(orderId) {
            if (!confirm('Load this order into cart? Current cart items will be replaced.')) return;

            $.ajax({
                url: 'index.php',
                type: 'POST',
                data: {
                    action: 'load_pending_order',
                    pending_id: orderId
                },
                dataType: 'json',
                success: function(response) {
                    if (response.success) {
                        showMessage('success', ' Order loaded successfully');
                        updateCartDisplay();
                        closePendingModal();
                        playSound('success');

                        // Populate form fields
                        if (response.data && response.data.order_data) {
                            $('#customer_name').val(response.data.order_data.customer_name || '');
                            $('#customer_phone').val(response.data.order_data.customer_phone || '');
                            $('#customer_email').val(response.data.order_data.customer_email || '');
                            $('#notes').val(response.data.order_data.notes || '');
                            $('#paymentMethod').val(response.data.order_data.payment_method || 'cash');

                            // Show M-Pesa note if payment method is mpesa
                            if (response.data.order_data.payment_method === 'mpesa') {
                                $('#mpesaNote').removeClass('hidden');
                                $('#completeSaleBtn').html('<i class="fas fa-mobile-alt mr-2"></i>Initiate M-Pesa Payment');
                            } else {
                                $('#mpesaNote').addClass('hidden');
                                $('#completeSaleBtn').html('<i class="fas fa-check-circle mr-2"></i>Complete Sale');
                            }
                        }
                    } else {
                        showMessage('error', response.message || 'Failed to load order');
                        playSound('error');
                    }
                },
                error: function(xhr, status, error) {
                    console.error('Load pending order error:', error);
                    showMessage('error', 'Network error. Please try again.');
                    playSound('error');
                }
            });
        }

        // Delete pending order
        function deletePendingOrder(orderId) {
            if (!confirm('Are you sure you want to delete this pending order? This action cannot be undone.')) return;

            $.ajax({
                url: 'index.php',
                type: 'POST',
                data: {
                    action: 'delete_pending_order',
                    pending_id: orderId
                },
                dataType: 'json',
                success: function(response) {
                    if (response.success) {
                        showMessage('success', ' Order deleted successfully');
                        loadPendingOrders();
                        updatePendingCount();
                        playSound('success');
                    } else {
                        showMessage('error', response.message || 'Failed to delete order');
                        playSound('error');
                    }
                },
                error: function(xhr, status, error) {
                    console.error('Delete pending order error:', error);
                    showMessage('error', 'Network error. Please try again.');
                    playSound('error');
                }
            });
        }

        // Filter products (client-side)
        function filterProducts(searchTerm, category) {
            let visibleCount = 0;
            $('.product-card').each(function() {
                const productName = $(this).find('h4').text().toLowerCase();
                const productDescription = $(this).find('.product-description')?.text().toLowerCase() || '';
                const productCategory = $(this).data('category') || '';
                const showProduct =
                    (searchTerm === '' || productName.includes(searchTerm) || productDescription.includes(searchTerm)) &&
                    (category === '' || category === 'all' || productCategory === category);

                if (showProduct) {
                    $(this).show().addClass('fade-in');
                    visibleCount++;
                } else {
                    $(this).hide().removeClass('fade-in');
                }
            });

            $('#productCount').text(visibleCount);
        }

        // Initialize
        $(document).ready(function() {
            console.log(' POS System Initializing...');
            showMessage('info', 'POS System Ready', true, 3000);

            // Initial cart display
            updateCartDisplay();

            // Load pending orders count
            updatePendingCount();

            // Update pending orders every 30 seconds
            pendingOrdersInterval = setInterval(updatePendingCount, 30000);

            // Search functionality with debounce
            let searchTimeout;
            $('#searchInput').on('keyup', function() {
                clearTimeout(searchTimeout);
                searchTimeout = setTimeout(() => {
                    const searchTerm = $(this).val().toLowerCase();
                    const category = $('#categoryFilter').val();
                    filterProducts(searchTerm, category);
                }, 300);
            });

            // Category filter
            $('#categoryFilter').on('change', function() {
                const searchTerm = $('#searchInput').val().toLowerCase();
                const category = $(this).val();
                filterProducts(searchTerm, category);
            });

            // Refresh products button
            $('#refreshProducts').click(function() {
                $(this).html('<i class="fas fa-spinner fa-spin"></i> Refreshing...').prop('disabled', true);
                setTimeout(() => {
                    location.reload();
                }, 500);
            });

            // Payment method change
            $('#paymentMethod').change(function() {
                if ($(this).val() === 'mpesa') {
                    $('#mpesaNote').removeClass('hidden').addClass('fade-in');
                    $('#completeSaleBtn').html('<i class="fas fa-mobile-alt mr-2"></i>Initiate M-Pesa Payment');
                } else {
                    $('#mpesaNote').removeClass('fade-in').addClass('hidden');
                    $('#completeSaleBtn').html('<i class="fas fa-check-circle mr-2"></i>Complete Sale');
                }
            });

            // Form validation
            $('#saleForm').submit(function(e) {
                const paymentMethod = $('#paymentMethod').val();
                const phoneInput = $('#customer_phone');

                if (paymentMethod === 'mpesa') {
                    const phone = phoneInput.val().trim();
                    const phoneRegex = /^(?:254|\+254|0)?(7[0-9]{8})$/;

                    if (!phoneRegex.test(phone)) {
                        e.preventDefault();
                        showMessage('error', 'Please enter a valid Kenyan phone number for M-Pesa payment (e.g., 0712345678)');
                        phoneInput.focus();
                        phoneInput.addClass('border-red-500');
                        setTimeout(() => {
                            phoneInput.removeClass('border-red-500');
                        }, 3000);
                        return false;
                    }
                }

                return true;
            });

            // Keyboard shortcuts
            $(document).keydown(function(e) {
                // Ctrl/Cmd + F - Focus search
                if ((e.ctrlKey || e.metaKey) && e.key === 'f') {
                    e.preventDefault();
                    $('#searchInput').focus().select();
                    showMessage('info', 'Search focused. Start typing to filter products.', true, 2000);
                }
                // Ctrl/Cmd + K - Clear cart
                if ((e.ctrlKey || e.metaKey) && e.key === 'k' && $('#clearCartBtn').is(':visible')) {
                    e.preventDefault();
                    $('#clearCartBtn').click();
                }
                // Ctrl/Cmd + P - Print
                if ((e.ctrlKey || e.metaKey) && e.key === 'p') {
                    e.preventDefault();
                    window.print();
                }
                // Escape - Close modal
                if (e.key === 'Escape' && $('#pendingOrdersModal').is(':visible')) {
                    closePendingModal();
                }
                // Enter on search input triggers search
                if (e.key === 'Enter' && $('#searchInput').is(':focus')) {
                    $('#searchInput').blur();
                }
                // Space on product card - Quick add
                if (e.key === ' ' && $('.product-card:hover').length) {
                    e.preventDefault();
                    const productId = $('.product-card:hover').data('product-id');
                    if (productId) {
                        addToCart(productId, true);
                    }
                }
            });

            // Close modal on background click
            $('#pendingOrdersModal').click(function(e) {
                if ($(e.target).attr('id') === 'pendingOrdersModal') {
                    closePendingModal();
                }
            });

            // Initialize product count
            $('#productCount').text($('.product-card:visible').length);

            // Add click animation to product cards
            $('.product-card').click(function(e) {
                if (!$(e.target).closest('.add-to-cart-btn, input, button').length) {
                    $(this).css('transform', 'scale(0.98)');
                    setTimeout(() => {
                        $(this).css('transform', 'scale(1)');
                    }, 150);
                }
            });

            // Quantity input validation
            $(document).on('input', '.quantity-input, input[type="number"]', function() {
                const value = parseInt($(this).val()) || 0;
                const max = parseInt($(this).attr('max')) || 999;
                const min = parseInt($(this).attr('min')) || 1;

                if (value > max) {
                    $(this).val(max);
                    showMessage('warning', `Maximum quantity is ${max}`);
                } else if (value < min) {
                    $(this).val(min);
                }
            });

            // Quantity button events
            $(document).on('click', '.quantity-input + button, button[onclick*="adjustQuantity"]', function(e) {
                e.stopPropagation();
            });

            // Auto-save cart every 60 seconds (optional)
            autoSaveInterval = setInterval(function() {
                const cartSize = Object.keys(<?php echo json_encode($_SESSION['pos_cart'] ?? []); ?>).length;
                if (cartSize > 0 && $('#customer_name').val()) {
                    console.log(' Auto-saving cart...');
                    // Could implement auto-save functionality here
                }
            }, 60000);

            console.log(' POS System Initialized');
        });

        // Clean up on page unload
        $(window).on('beforeunload', function() {
            if (cartUpdateTimer) clearTimeout(cartUpdateTimer);
            if (pendingOrdersInterval) clearInterval(pendingOrdersInterval);
            if (autoSaveInterval) clearInterval(autoSaveInterval);
            toast.clearAll();
        });

        // Auto-save cart reminder
        setInterval(function() {
            const cartSize = Object.keys(<?php echo json_encode($_SESSION['pos_cart'] ?? []); ?>).length;
            if (cartSize > 5 && !$('#customer_name').val()) {
                showMessage('info', 'Remember to save your cart before leaving!', true, 5000);
            }
        }, 120000);
    </script>
</body>

</html>