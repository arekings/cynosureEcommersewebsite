<?php
// Start session at the very beginning
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Include config first to define SITE_URL (no output)
include 'config.php';

// Handle all redirects and processing BEFORE including any output files
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: checkout.php');
    exit;
}

// Check if user is logged in and cart has items
include 'auth-config.php';
include 'database.php';
include 'shipping-config.php';

// Require login check without output
if (!isLoggedIn()) {
    header('Location: login.php?redirect=checkout.php');
    exit;
}

// Redirect if cart is empty
if (empty($_SESSION['cart'])) {
    header('Location: cart.php');
    exit;
}

$database = new Database();
$conn = $database->getConnection();
$user = getCurrentUser();

// Initialize transaction flag
$transaction_active = false;

// Helper function to prepare order data for email
// In checkout-process.php, update the prepareOrderData function:

function prepareOrderData($order_id, $order_number, $total, $shipping, $country, $post_data)
{
    global $conn;

    // Get order items for email
    $query = "SELECT oi.*, p.name as product_name 
              FROM order_items oi 
              JOIN products p ON oi.product_id = p.id 
              WHERE oi.order_id = :order_id";
    $stmt = $conn->prepare($query);
    $stmt->bindParam(':order_id', $order_id);
    $stmt->execute();
    $order_items = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Build items HTML for email
    $items_html = '';
    foreach ($order_items as $item) {
        $item_total = $item['product_price'] * $item['quantity'];
        $items_html .= '
            <div style="border-bottom: 1px solid #eee; padding: 10px 0;">
                <strong>' . $item['product_name'] . '</strong><br>
                Quantity: ' . $item['quantity'] . ' × KES ' . number_format($item['product_price'], 2) . ' = KES ' . number_format($item_total, 2) . '
            </div>
        ';
    }

    $order_data = [
        'order_number' => $order_number,
        'customer_name' => $post_data['first_name'] . ' ' . $post_data['last_name'],
        'order_date' => date('F j, Y g:i A'),
        'total_amount' => $total,
        'shipping_amount' => $shipping,
        'shipping_country' => $country,
        'items_html' => $items_html
    ];

    return $order_data;
}

// Process the order
try {
    $conn->beginTransaction();
    $transaction_active = true;

    // Calculate totals using ShippingConfig
    $subtotal = 0;
    foreach ($_SESSION['cart'] as $item) {
        $subtotal += $item['product']['price'] * $item['quantity'];
    }

    // Get shipping fee based on country from form data
    $country = $_POST['country'] ?? 'Kenya';
    $shipping = ShippingConfig::getShippingFee($subtotal, $country);
    $total = $subtotal + $shipping;

    // Generate order number
    $order_number = 'ORD-' . date('Ymd') . '-' . strtoupper(uniqid());

    // Generate unique tracking number
    $tracking_number = 'TRK-' . date('Ymd') . '-' . strtoupper(uniqid());

    // Prepare shipping address
    $shipping_address = json_encode([
        'first_name' => $_POST['first_name'],
        'last_name' => $_POST['last_name'],
        'email' => $_POST['email'],
        'phone' => $_POST['phone'],
        'address' => $_POST['address'],
        'city' => $_POST['city'],
        'state' => $_POST['state'],
        'zip_code' => $_POST['zip_code'],
        'country' => $country
    ]);

    // Create order
    $query = "INSERT INTO orders (order_number, tracking_number, user_id, total_amount, payment_method, shipping_address, status, payment_status)
              VALUES (:order_number, :tracking_number, :user_id, :total_amount, :payment_method, :shipping_address, 'pending', 'pending')";

    $stmt = $conn->prepare($query);
    $stmt->bindParam(':order_number', $order_number);
    $stmt->bindParam(':tracking_number', $tracking_number);
    $stmt->bindParam(':user_id', $user['id']);
    $stmt->bindParam(':total_amount', $total);
    $stmt->bindParam(':payment_method', $_POST['payment_method']);
    $stmt->bindParam(':shipping_address', $shipping_address);

    if (!$stmt->execute()) {
        throw new Exception('Failed to create order. Please try again.');
    }

    $order_id = $conn->lastInsertId();

    // Add order items and update stock
    foreach ($_SESSION['cart'] as $item) {
        $product = $item['product'];
        $product_id = $product['id'];
        $item_total = $product['price'] * $item['quantity'];

        // Check stock availability
        $stock_query = "SELECT stock_quantity FROM products WHERE id = :product_id FOR UPDATE";
        $stock_stmt = $conn->prepare($stock_query);
        $stock_stmt->bindParam(':product_id', $product_id);
        $stock_stmt->execute();
        $stock_data = $stock_stmt->fetch(PDO::FETCH_ASSOC);

        if (!$stock_data || $stock_data['stock_quantity'] < $item['quantity']) {
            throw new Exception('Insufficient stock for ' . $product['name']);
        }

        // Insert order item
        $query = "INSERT INTO order_items (order_id, product_id, product_name, product_price, quantity, subtotal) 
                  VALUES (:order_id, :product_id, :product_name, :product_price, :quantity, :subtotal)";

        $stmt = $conn->prepare($query);
        $stmt->bindParam(':order_id', $order_id);
        $stmt->bindParam(':product_id', $product_id);
        $stmt->bindParam(':product_name', $product['name']);
        $stmt->bindParam(':product_price', $product['price']);
        $stmt->bindParam(':quantity', $item['quantity']);
        $stmt->bindParam(':subtotal', $item_total);

        if (!$stmt->execute()) {
            throw new Exception('Failed to add order items.');
        }

        // Update product stock
        $query = "UPDATE products SET stock_quantity = stock_quantity - :quantity WHERE id = :product_id";
        $stmt = $conn->prepare($query);
        $stmt->bindParam(':quantity', $item['quantity']);
        $stmt->bindParam(':product_id', $product_id);

        if (!$stmt->execute()) {
            throw new Exception('Failed to update product stock.');
        }
    }

    // Store cart data in session_data table for callback use
    $session_data = json_encode([
        'user_id' => $user['id'],
        'cart_items' => $_SESSION['cart'],
        'order_number' => $order_number
    ]);

    $query = "INSERT INTO session_data (user_id, session_key, session_value, expires_at) 
              VALUES (:user_id, :session_key, :session_value, DATE_ADD(NOW(), INTERVAL 1 HOUR))";
    $stmt = $conn->prepare($query);
    $stmt->bindParam(':user_id', $user['id']);
    $stmt->bindParam(':session_key', $order_number);
    $stmt->bindParam(':session_value', $session_data);
    $stmt->execute();

    // Process payment based on selected method
    if ($_POST['payment_method'] === 'mpesa') {
        include 'mpesa-config.php';
        $mpesa = new Mpesa();
        $formatted_phone = $mpesa->formatPhoneNumber($_POST['phone']);

        // Validate phone number format
        if (strlen($formatted_phone) !== 12 || substr($formatted_phone, 0, 3) !== '254') {
            throw new Exception('Invalid phone number format. Please use format: 2547XXXXXXXX or 07XXXXXXXX');
        }

        $response = $mpesa->stkPush(
            $formatted_phone,
            $total,
            $order_number,
            'Payment for order ' . $order_number
        );

        if (isset($response['error'])) {
            // Provide more detailed error messages
            $error = $response['error'];
            if (strpos($error, 'Invalid phone number') !== false) {
                throw new Exception('Invalid phone number. Please ensure the phone number is registered with M-Pesa and in the correct format (2547XXXXXXXX).');
            } elseif (strpos($error, 'access token') !== false) {
                throw new Exception('Payment system error. Please try again later or contact support.');
            } else {
                throw new Exception('M-Pesa payment initiation failed: ' . $error);
            }
        }

        if (isset($response['ResponseCode']) && $response['ResponseCode'] == '0') {
            // Store M-Pesa transaction
            $query = "INSERT INTO mpesa_transactions (order_id, merchant_request_id, checkout_request_id, phone_number, amount) 
                      VALUES (:order_id, :merchant_request_id, :checkout_request_id, :phone_number, :amount)";

            $stmt = $conn->prepare($query);
            $stmt->bindParam(':order_id', $order_id);
            $stmt->bindParam(':merchant_request_id', $response['MerchantRequestID']);
            $stmt->bindParam(':checkout_request_id', $response['CheckoutRequestID']);
            $stmt->bindParam(':phone_number', $formatted_phone);
            $stmt->bindParam(':amount', $total);

            if (!$stmt->execute()) {
                throw new Exception('Failed to save M-Pesa transaction.');
            }

            // Commit transaction for M-Pesa
            $conn->commit();
            $transaction_active = false;

            // DON'T send email here - wait for payment confirmation in callback

            $_SESSION['mpesa_checkout_id'] = $response['CheckoutRequestID'];
            $_SESSION['order_number'] = $order_number;
            $_SESSION['mpesa_phone'] = $formatted_phone;
            $_SESSION['mpesa_amount'] = $total;

            // Show M-Pesa prompt page
            header('Location: mpesa-prompt.php');
            exit;
        } else {
            // Handle specific M-Pesa error codes
            $errorCode = $response['ResponseCode'] ?? '';
            $errorMessage = $response['ResponseDescription'] ?? $response['errorMessage'] ?? 'Unknown error';
            
            $userFriendlyMessage = 'M-Pesa payment failed: ';
            
            switch ($errorCode) {
                case '1':
                    $userFriendlyMessage .= 'Insufficient funds in your M-Pesa account.';
                    break;
                case '1032':
                    $userFriendlyMessage .= 'Payment request was cancelled. Please try again.';
                    break;
                case '1037':
                    $userFriendlyMessage .= 'Payment request timed out. Please check your phone and try again.';
                    break;
                case '2001':
                    $userFriendlyMessage .= 'Invalid phone number. Please ensure the phone number is registered with M-Pesa.';
                    break;
                case '2006':
                    $userFriendlyMessage .= 'Phone number not registered for M-Pesa. Please use a different number.';
                    break;
                default:
                    $userFriendlyMessage .= $errorMessage;
            }
            
            throw new Exception($userFriendlyMessage);
        }
    } elseif ($_POST['payment_method'] === 'wallet') {
        // Process wallet payment
        $query = "SELECT wallet_balance FROM users WHERE id = :user_id";
        $stmt = $conn->prepare($query);
        $stmt->bindParam(':user_id', $user['id']);
        $stmt->execute();
        $user_data = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$user_data || $user_data['wallet_balance'] < $total) {
            throw new Exception('Insufficient wallet balance.');
        }

        // Deduct from wallet
        $query = "UPDATE users SET wallet_balance = wallet_balance - :amount WHERE id = :user_id";
        $stmt = $conn->prepare($query);
        $stmt->bindParam(':amount', $total);
        $stmt->bindParam(':user_id', $user['id']);

        if (!$stmt->execute()) {
            throw new Exception('Failed to process wallet payment.');
        }

        // Update order status
        $query = "UPDATE orders SET payment_status = 'paid', status = 'confirmed' WHERE id = :order_id";
        $stmt = $conn->prepare($query);
        $stmt->bindParam(':order_id', $order_id);

        if (!$stmt->execute()) {
            throw new Exception('Failed to update order status.');
        }

        // Commit transaction for wallet payment
        $conn->commit();
        $transaction_active = false;

        // Prepare order data for email
        $order_data = prepareOrderData($order_id, $order_number, $total, $shipping, $country, $_POST);

        // Send email for wallet payment (payment is confirmed)
        if (file_exists('email-config.php')) {
            include 'email-config.php';
            $emailService = new EmailService();
            $emailService->sendOrderConfirmation($order_data, $_POST['email'], $_POST['first_name'] . ' ' . $_POST['last_name']);
        }

        // Clear cart for wallet payment
        $_SESSION['cart'] = [];

        // Remove session data from database
        $query = "DELETE FROM session_data WHERE session_key = :session_key";
        $stmt = $conn->prepare($query);
        $stmt->bindParam(':session_key', $order_number);
        $stmt->execute();

        $_SESSION['order_number'] = $order_number;
        header('Location: order-success.php');
        exit;
    } else {
        // For card payments, mark as pending (would integrate with payment gateway in production)
        $query = "UPDATE orders SET payment_status = 'pending', status = 'confirmed' WHERE id = :order_id";
        $stmt = $conn->prepare($query);
        $stmt->bindParam(':order_id', $order_id);

        if (!$stmt->execute()) {
            throw new Exception('Failed to update order status.');
        }

        // Commit transaction for card payment
        $conn->commit();
        $transaction_active = false;

        // DON'T send email for card payment until payment is confirmed
        // In a real implementation, you'd send email after payment gateway confirmation

        // Clear cart for card payment (or keep it pending based on your business logic)
        $_SESSION['cart'] = [];

        // Remove session data from database
        $query = "DELETE FROM session_data WHERE session_key = :session_key";
        $stmt = $conn->prepare($query);
        $stmt->bindParam(':session_key', $order_number);
        $stmt->execute();

        $_SESSION['order_number'] = $order_number;
        header('Location: order-success.php');
        exit;
    }

    // This should not be reached for M-Pesa payments as they redirect to mpesa-prompt.php
    $_SESSION['order_number'] = $order_number;
    header('Location: order-success.php');
    exit;
} catch (Exception $e) {
    // Only rollback if transaction is still active
    if ($transaction_active && isset($conn)) {
        $conn->rollBack();
    }
    $_SESSION['error'] = 'Order failed: ' . $e->getMessage();
    header('Location: checkout.php');
    exit;
}

// If we reach here, something went wrong with redirects
header('Location: checkout.php');
exit;
