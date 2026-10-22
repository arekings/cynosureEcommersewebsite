<?php
/**
 * Cynosure Ventures - Checkout processing
 *
 * Creates the order and takes payment. Prices are always read back from the
 * catalogue rather than trusted from the session, the payment method is
 * restricted to a fixed set, and stock is only released once payment has
 * actually succeeded.
 */

require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../security.php';
require_once __DIR__ . '/../auth-config.php';
require_once __DIR__ . '/../database.php';
require_once __DIR__ . '/../shipping-config.php';
require_once __DIR__ . '/../mpesa-config.php';

bootstrap_session();

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
    redirect_to('shop/checkout.php');
}

if (!isLoggedIn()) {
    $_SESSION['redirect_url'] = 'shop/checkout.php';
    redirect_to('shop/login.php');
}

if (empty($_SESSION['cart'])) {
    redirect_to('shop/cart.php');
}

// The payment method is restricted to the methods the platform actually supports.
$allowed_payment_methods = ['mpesa', 'wallet'];
$payment_method = (string) ($_POST['payment_method'] ?? '');
if (!in_array($payment_method, $allowed_payment_methods, true)) {
    $_SESSION['error'] = 'Please select a valid payment method.';
    redirect_to('shop/checkout.php');
}

if (!verify_csrf()) {
    $_SESSION['error'] = 'Your session expired. Please review your order and try again.';
    redirect_to('shop/checkout.php');
}

$database = new Database();
$conn = $database->getConnection();
$user = getCurrentUser();

$first_name = trim((string) ($_POST['first_name'] ?? ''));
$last_name  = trim((string) ($_POST['last_name'] ?? ''));
$email      = trim((string) ($_POST['email'] ?? ''));
$phone      = trim((string) ($_POST['phone'] ?? ''));
$address    = trim((string) ($_POST['address'] ?? ''));
$city       = trim((string) ($_POST['city'] ?? ''));
$state      = trim((string) ($_POST['state'] ?? ''));
$zip_code   = trim((string) ($_POST['zip_code'] ?? ''));
$country    = trim((string) ($_POST['country'] ?? 'Kenya'));

$required = [
    'First name' => $first_name,
    'Last name'  => $last_name,
    'Email'      => $email,
    'Phone'      => $phone,
    'Address'    => $address,
    'City'       => $city,
];
foreach ($required as $label => $value) {
    if ($value === '') {
        $_SESSION['error'] = 'Please complete the ' . strtolower($label) . ' field.';
        redirect_to('shop/checkout.php');
    }
}
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    $_SESSION['error'] = 'Please enter a valid email address for the order confirmation.';
    redirect_to('shop/checkout.php');
}

/**
 * Release stock that was reserved for an order.
 */
function releaseReservedStock($conn, $order_id)
{
    try {
        $stmt = $conn->prepare("SELECT product_id, quantity FROM order_items WHERE order_id = :order_id");
        $stmt->bindValue(':order_id', (int) $order_id, PDO::PARAM_INT);
        $stmt->execute();

        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $item) {
            $update = $conn->prepare(
                "UPDATE products
                 SET stock_quantity = stock_quantity + :quantity,
                     sales_count = CASE WHEN sales_count >= :sold_quantity
                                        THEN sales_count - :restored_quantity
                                        ELSE 0 END
                 WHERE id = :product_id"
            );
            $update->bindValue(':quantity', (int) $item['quantity'], PDO::PARAM_INT);
            $update->bindValue(':sold_quantity', (int) $item['quantity'], PDO::PARAM_INT);
            $update->bindValue(':restored_quantity', (int) $item['quantity'], PDO::PARAM_INT);
            $update->bindValue(':product_id', (int) $item['product_id'], PDO::PARAM_INT);
            $update->execute();
        }
    } catch (PDOException $e) {
        error_log('releaseReservedStock error: ' . $e->getMessage());
    }
}

$order_id = null;
$stock_reserved = false;
$order_number = '';

try {
    // ---------------------------------------------------------------
    // 1. Read the cart back from the catalogue
    // ---------------------------------------------------------------
    $cart_lines = [];
    $subtotal = 0.0;

    foreach ($_SESSION['cart'] as $item) {
        $product_id = (int) ($item['product']['id'] ?? 0);
        $quantity   = (int) ($item['quantity'] ?? 0);

        if ($product_id <= 0 || $quantity < 1) {
            throw new Exception('Your cart contains an invalid item. Please review it and try again.');
        }

        $stmt = $conn->prepare(
            "SELECT p.id, p.name, p.price, p.stock_quantity, c.name as category_name
             FROM products p
             JOIN categories c ON p.category_id = c.id
             WHERE p.id = :id"
        );
        $stmt->bindValue(':id', $product_id, PDO::PARAM_INT);
        $stmt->execute();
        $product = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$product) {
            throw new Exception('One of the products in your cart is no longer available.');
        }

        $price = (float) $product['price'];
        $line_total = $price * $quantity;
        $subtotal += $line_total;

        $cart_lines[] = [
            'product_id'   => $product_id,
            'name'         => $product['name'],
            'price'        => $price,
            'quantity'     => $quantity,
            'line_total'   => $line_total,
            'stock'        => (int) $product['stock_quantity'],
        ];
    }

    if (empty($cart_lines)) {
        throw new Exception('Your cart is empty.');
    }

    $shipping = ShippingConfig::getShippingFee($subtotal, $country);
    $total = $subtotal + $shipping;

    // A total of zero or less is never a valid payable order.
    if ($total <= 0) {
        throw new Exception('The order total is not valid. Please review your cart.');
    }

    // Money is written to DECIMAL columns, so it is sent as a fixed string
    // with two decimals rather than as a binary float.
    $total_amount = number_format($total, 2, '.', '');

    $order_number = 'ORD-' . date('Ymd') . '-' . strtoupper(bin2hex(random_bytes(4)));
    $tracking_number = 'TRK-' . date('Ymd') . '-' . strtoupper(bin2hex(random_bytes(4)));

    $shipping_address = json_encode([
        'first_name' => $first_name,
        'last_name'  => $last_name,
        'email'      => $email,
        'phone'      => $phone,
        'address'    => $address,
        'city'       => $city,
        'state'      => $state,
        'zip_code'   => $zip_code,
        'country'    => $country,
    ]);

    // ---------------------------------------------------------------
    // 2. Create the order and reserve the stock
    // ---------------------------------------------------------------
    $conn->beginTransaction();

    $stmt = $conn->prepare(
        "INSERT INTO orders (order_number, tracking_number, user_id, total_amount, payment_method, shipping_address, status, payment_status, source)
         VALUES (:order_number, :tracking_number, :user_id, :total_amount, :payment_method, :shipping_address, 'pending', 'pending', 'online')"
    );
    $stmt->bindValue(':order_number', $order_number, PDO::PARAM_STR);
    $stmt->bindValue(':tracking_number', $tracking_number, PDO::PARAM_STR);
    $stmt->bindValue(':user_id', (int) $user['id'], PDO::PARAM_INT);
    $stmt->bindValue(':total_amount', $total_amount, PDO::PARAM_STR);
    $stmt->bindValue(':payment_method', $payment_method, PDO::PARAM_STR);
    $stmt->bindValue(':shipping_address', $shipping_address, PDO::PARAM_STR);
    $stmt->execute();

    $order_id = (int) $conn->lastInsertId();

    foreach ($cart_lines as $line) {
        // Lock the product row for the rest of the transaction.
        $stock_stmt = $conn->prepare("SELECT stock_quantity FROM products WHERE id = :id FOR UPDATE");
        $stock_stmt->bindValue(':id', $line['product_id'], PDO::PARAM_INT);
        $stock_stmt->execute();
        $stock_data = $stock_stmt->fetch(PDO::FETCH_ASSOC);

        if (!$stock_data || (int) $stock_data['stock_quantity'] < $line['quantity']) {
            throw new Exception('Insufficient stock for ' . $line['name'] . '. Please adjust your cart.');
        }

        $item_stmt = $conn->prepare(
            "INSERT INTO order_items (order_id, product_id, product_name, product_price, quantity, subtotal)
             VALUES (:order_id, :product_id, :product_name, :product_price, :quantity, :subtotal)"
        );
        $item_stmt->bindValue(':order_id', $order_id, PDO::PARAM_INT);
        $item_stmt->bindValue(':product_id', $line['product_id'], PDO::PARAM_INT);
        $item_stmt->bindValue(':product_name', $line['name'], PDO::PARAM_STR);
        $item_stmt->bindValue(':product_price', number_format($line['price'], 2, '.', ''), PDO::PARAM_STR);
        $item_stmt->bindValue(':quantity', $line['quantity'], PDO::PARAM_INT);
        $item_stmt->bindValue(':subtotal', number_format($line['line_total'], 2, '.', ''), PDO::PARAM_STR);
        $item_stmt->execute();

        $update = $conn->prepare(
            "UPDATE products SET stock_quantity = stock_quantity - :quantity
             WHERE id = :product_id AND stock_quantity >= :stock_quantity"
        );
        $update->bindValue(':quantity', $line['quantity'], PDO::PARAM_INT);
        $update->bindValue(':stock_quantity', $line['quantity'], PDO::PARAM_INT);
        $update->bindValue(':product_id', $line['product_id'], PDO::PARAM_INT);
        $update->execute();

        if ($update->rowCount() !== 1) {
            throw new Exception('Stock for ' . $line['name'] . ' changed while you were checking out. Please try again.');
        }
    }

    // Keep a copy of the order context for the asynchronous payment callback.
    $session_data = json_encode([
        'user_id'     => (int) $user['id'],
        'order_id'    => $order_id,
        'order_number' => $order_number,
        'total'       => $total,
    ]);
    $session_stmt = $conn->prepare(
        "INSERT INTO session_data (user_id, session_key, session_value, expires_at)
         VALUES (:user_id, :session_key, :session_value, DATE_ADD(NOW(), INTERVAL 1 HOUR))"
    );
    $session_stmt->bindValue(':user_id', (int) $user['id'], PDO::PARAM_INT);
    $session_stmt->bindValue(':session_key', $order_number, PDO::PARAM_STR);
    $session_stmt->bindValue(':session_value', $session_data, PDO::PARAM_STR);
    $session_stmt->execute();

    $conn->commit();
    $stock_reserved = true;

} catch (Exception $e) {
    if (isset($conn) && $conn->inTransaction()) {
        $conn->rollBack();
    }
    error_log('Checkout order creation failed: ' . $e->getMessage());
    $_SESSION['error'] = 'We could not place your order: ' . $e->getMessage();
    redirect_to('shop/checkout.php');
}

// ---------------------------------------------------------------
// 3. Take payment
// ---------------------------------------------------------------
try {
    if ($payment_method === 'mpesa') {
        $mpesa = new Mpesa();
        $formatted_phone = $mpesa->formatPhoneNumber($phone);

        if (strlen($formatted_phone) !== 12 || substr($formatted_phone, 0, 3) !== '254') {
            throw new Exception('Invalid phone number. Use the format 07XXXXXXXX or 2547XXXXXXXX.');
        }

        $response = $mpesa->stkPush(
            $formatted_phone,
            $total,
            $order_number,
            'Payment for order ' . $order_number
        );

        if (isset($response['error'])) {
            $message = $response['error'];
            if (stripos($message, 'access token') !== false) {
                $message = 'The payment service is temporarily unavailable. Please try again shortly.';
            }
            throw new Exception('M-Pesa payment could not be started: ' . $message);
        }

        $stmt = $conn->prepare(
            "INSERT INTO mpesa_transactions (order_id, merchant_request_id, checkout_request_id, phone_number, amount, status)
             VALUES (:order_id, :merchant_request_id, :checkout_request_id, :phone_number, :amount, 'pending')"
        );
        $stmt->bindValue(':order_id', $order_id, PDO::PARAM_INT);
        $stmt->bindValue(':merchant_request_id', (string) $response['MerchantRequestID'], PDO::PARAM_STR);
        $stmt->bindValue(':checkout_request_id', (string) $response['CheckoutRequestID'], PDO::PARAM_STR);
        $stmt->bindValue(':phone_number', $formatted_phone, PDO::PARAM_STR);
        $stmt->bindValue(':amount', $total_amount, PDO::PARAM_STR);
        $stmt->execute();

        $_SESSION['mpesa_checkout_id'] = $response['CheckoutRequestID'];
        $_SESSION['order_number'] = $order_number;
        $_SESSION['mpesa_phone'] = $formatted_phone;
        $_SESSION['mpesa_amount'] = $total;

        redirect_to('shop/mpesa-prompt.php');
    }

    // Wallet payment
    $stmt = $conn->prepare(
        "UPDATE users
         SET wallet_balance = wallet_balance - :amount
         WHERE id = :user_id AND wallet_balance >= :required_amount"
    );
    $stmt->bindValue(':amount', $total_amount, PDO::PARAM_STR);
    $stmt->bindValue(':required_amount', $total_amount, PDO::PARAM_STR);
    $stmt->bindValue(':user_id', (int) $user['id'], PDO::PARAM_INT);
    $stmt->execute();

    // A zero row count means the balance was not sufficient, which also
    // prevents two concurrent checkouts from spending the same funds.
    if ($stmt->rowCount() !== 1) {
        throw new Exception('Your wallet balance is not sufficient to cover this order.');
    }

    $stmt = $conn->prepare(
        "UPDATE orders
         SET payment_status = 'paid', status = 'confirmed', confirmed_at = NOW()
         WHERE id = :order_id"
    );
    $stmt->bindValue(':order_id', $order_id, PDO::PARAM_INT);
    $stmt->execute();

    $stmt = $conn->prepare("DELETE FROM session_data WHERE session_key = :session_key");
    $stmt->bindValue(':session_key', $order_number, PDO::PARAM_STR);
    $stmt->execute();

    // Wallet payments settle immediately, so the confirmation can be sent.
    try {
        if (!class_exists('EmailService')) {
            require_once __DIR__ . '/../email-config.php';
        }
        $order_stmt = $conn->prepare(
            "SELECT oi.*, p.name as product_name
             FROM order_items oi
             JOIN products p ON oi.product_id = p.id
             WHERE oi.order_id = :order_id"
        );
        $order_stmt->bindValue(':order_id', $order_id, PDO::PARAM_INT);
        $order_stmt->execute();

        $items_html = '';
        foreach ($order_stmt->fetchAll(PDO::FETCH_ASSOC) as $item) {
            $items_html .= '<div style="border-bottom:1px solid #eee;padding:10px 0;">'
                . '<strong>' . e($item['product_name']) . '</strong><br>'
                . 'Quantity: ' . (int) $item['quantity'] . ' x ' . e(CURRENCY_SYMBOL) . ' '
                . number_format((float) $item['product_price'], 2) . ' = ' . e(CURRENCY_SYMBOL) . ' '
                . number_format((float) ($item['subtotal'] ?? 0), 2)
                . '</div>';
        }

        $emailService = new EmailService();
        $emailService->sendOrderConfirmation([
            'order_number'      => $order_number,
            'customer_name'     => $first_name . ' ' . $last_name,
            'order_date'        => date('F j, Y g:i A'),
            'total_amount'      => $total,
            'shipping_amount'   => $shipping,
            'shipping_country'  => $country,
            'items_html'        => $items_html,
        ], $email, $first_name . ' ' . $last_name);
    } catch (Exception $mailError) {
        error_log('Order confirmation email failed: ' . $mailError->getMessage());
    }

    $_SESSION['cart'] = [];
    $_SESSION['order_number'] = $order_number;
    redirect_to('shop/order-success.php');

} catch (Exception $e) {
    error_log('Checkout payment failed: ' . $e->getMessage());

    // The order was created but the payment did not complete, so the
    // reserved stock is returned and the order is closed out.
    if ($order_id && $stock_reserved) {
        try {
            $stmt = $conn->prepare(
                "UPDATE orders SET payment_status = 'failed', status = 'cancelled', cancelled_at = NOW()
                 WHERE id = :order_id AND payment_status = 'pending'"
            );
            $stmt->bindValue(':order_id', $order_id, PDO::PARAM_INT);
            $stmt->execute();

            if ($stmt->rowCount() === 1) {
                releaseReservedStock($conn, $order_id);
            }

            $stmt = $conn->prepare("DELETE FROM session_data WHERE session_key = :session_key");
            $stmt->bindValue(':session_key', $order_number, PDO::PARAM_STR);
            $stmt->execute();
        } catch (PDOException $dbError) {
            error_log('Failed to reverse a failed order: ' . $dbError->getMessage());
        }
    }

    $_SESSION['error'] = $e->getMessage();
    redirect_to('shop/checkout.php');
}
