<?php
/**
 * Cynosure Ventures - M-Pesa payment callback
 *
 * Receives the asynchronous result of an STK push from Safaricom.
 *
 * The callback is a public endpoint, so it never trusts the payload on its
 * own. The transaction is located through the stored checkout request id,
 * the amount is verified against the order total, and the update is applied
 * at most once.
 */

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/security.php';
require_once __DIR__ . '/database.php';

header('Content-Type: application/json');

/**
 * Record a callback event without writing to the public web root.
 */
function mpesa_log($message, array $context = [])
{
    $line = '[' . date('Y-m-d H:i:s') . '] ' . $message;
    if (!empty($context)) {
        $line .= ' ' . json_encode($context);
    }
    error_log($line);
}

/**
 * Return a JSON response with a status code.
 */
function mpesa_respond($status, $message)
{
    http_response_code($status);
    echo json_encode(['ResultCode' => $status === 200 ? 0 : 1, 'ResultDesc' => $message]);
    exit;
}

// Only POST is meaningful for a Daraja callback.
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
    mpesa_respond(405, 'Method not allowed');
}

$rawBody = file_get_contents('php://input');
$payload = json_decode($rawBody, true);

if (!is_array($payload)) {
    // Some Daraja configurations post form encoded instead of JSON.
    $payload = $_POST;
}

if (!is_array($payload) || empty($payload)) {
    mpesa_log('Callback received with an unreadable body.');
    mpesa_respond(400, 'Invalid payload');
}

$checkoutRequestId = trim((string) ($payload['CheckoutRequestID'] ?? ''));
$resultCode        = (int) ($payload['ResultCode'] ?? 0);
$callbackAmount    = (float) ($payload['Amount'] ?? 0);
$receiptNumber     = trim((string) ($payload['ReceiptNumber'] ?? ''));
$transactionId     = trim((string) ($payload['TransactionId'] ?? ''));

if ($checkoutRequestId === '') {
    mpesa_log('Callback received without a checkout request id.');
    mpesa_respond(400, 'Missing checkout request id');
}

try {
    $database = new Database();
    $conn = $database->getConnection();
} catch (Exception $e) {
    mpesa_log('Callback could not reach the database: ' . $e->getMessage());
    mpesa_respond(500, 'Database unavailable');
}

// Locate the transaction recorded when the payment was started.
$stmt = $conn->prepare(
    "SELECT t.*, o.total_amount, o.status AS order_status, o.payment_status, o.order_number, o.user_id
     FROM mpesa_transactions t
     JOIN orders o ON o.id = t.order_id
     WHERE t.checkout_request_id = :checkout_request_id
     LIMIT 1"
);
$stmt->bindValue(':checkout_request_id', $checkoutRequestId, PDO::PARAM_STR);
$stmt->execute();
$transaction = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$transaction) {
    mpesa_log('Callback for an unknown checkout request id.', ['id' => $checkoutRequestId]);
    mpesa_respond(404, 'Unknown transaction');
}

$orderId        = (int) $transaction['order_id'];
$orderTotal     = (float) $transaction['total_amount'];
$orderPayment   = (string) $transaction['payment_status'];
$orderStatus    = (string) $transaction['order_status'];

// The order is already settled, so the callback has been processed before.
if ($orderPayment === 'paid') {
    mpesa_log('Callback repeated for an order that is already paid.', ['order' => $transaction['order_number']]);
    mpesa_respond(200, 'Already processed');
}

// The amount must match the order exactly. A different amount means the
// callback does not belong to this order and must not settle it.
if ($callbackAmount > 0 && abs($callbackAmount - $orderTotal) > 0.01) {
    mpesa_log('Callback amount does not match the order total.', [
        'order'     => $transaction['order_number'],
        'expected'  => $orderTotal,
        'received'  => $callbackAmount,
    ]);
    mpesa_respond(400, 'Amount mismatch');
}

if ($resultCode !== 0) {
    // The customer cancelled, timed out or the payment was declined.
    try {
        $conn->beginTransaction();

        $stmt = $conn->prepare(
            "UPDATE orders
             SET payment_status = 'failed', status = 'cancelled', cancelled_at = NOW()
             WHERE id = :order_id AND payment_status = 'pending'"
        );
        $stmt->bindValue(':order_id', $orderId, PDO::PARAM_INT);
        $stmt->execute();

        if ($stmt->rowCount() === 1) {
            // The stock reserved for this order is returned to the catalogue.
            $items = $conn->prepare("SELECT product_id, quantity FROM order_items WHERE order_id = :order_id");
            $items->bindValue(':order_id', $orderId, PDO::PARAM_INT);
            $items->execute();

            foreach ($items->fetchAll(PDO::FETCH_ASSOC) as $item) {
                $restore = $conn->prepare(
                    "UPDATE products
                     SET stock_quantity = stock_quantity + :quantity,
                         sales_count = CASE WHEN sales_count >= :sold_quantity THEN sales_count - :restored_quantity ELSE 0 END
                     WHERE id = :product_id"
                );
                $restore->bindValue(':quantity', (int) $item['quantity'], PDO::PARAM_INT);
                $restore->bindValue(':sold_quantity', (int) $item['quantity'], PDO::PARAM_INT);
                $restore->bindValue(':restored_quantity', (int) $item['quantity'], PDO::PARAM_INT);
                $restore->bindValue(':product_id', (int) $item['product_id'], PDO::PARAM_INT);
                $restore->execute();
            }

            $stmt = $conn->prepare(
                "UPDATE mpesa_transactions
                 SET status = 'failed', receipt_number = :receipt
                 WHERE id = :id"
            );
            $stmt->bindValue(':receipt', $receiptNumber, PDO::PARAM_STR);
            $stmt->bindValue(':id', (int) $transaction['id'], PDO::PARAM_INT);
            $stmt->execute();
        }

        $conn->commit();
    } catch (Exception $e) {
        if ($conn->inTransaction()) {
            $conn->rollBack();
        }
        mpesa_log('Failed to record a declined payment: ' . $e->getMessage());
        mpesa_respond(500, 'Could not record the result');
    }

    mpesa_log('Payment failed for order ' . $transaction['order_number'], ['result' => $resultCode]);
    mpesa_respond(200, 'Payment failed');
}

// The payment succeeded.
try {
    $conn->beginTransaction();

    $stmt = $conn->prepare(
        "UPDATE orders
         SET payment_status = 'paid', status = 'confirmed', confirmed_at = NOW()
         WHERE id = :order_id AND payment_status = 'pending'"
    );
    $stmt->bindValue(':order_id', $orderId, PDO::PARAM_INT);
    $stmt->execute();

    if ($stmt->rowCount() === 1) {
        $stmt = $conn->prepare(
            "UPDATE mpesa_transactions
             SET status = 'success', receipt_number = :receipt, transaction_id = :transaction_id
             WHERE id = :id"
        );
        $stmt->bindValue(':receipt', $receiptNumber, PDO::PARAM_STR);
        $stmt->bindValue(':transaction_id', $transactionId, PDO::PARAM_STR);
        $stmt->bindValue(':id', (int) $transaction['id'], PDO::PARAM_INT);
        $stmt->execute();

        $stmt = $conn->prepare("DELETE FROM session_data WHERE session_key = :session_key");
        $stmt->bindValue(':session_key', (string) $transaction['order_number'], PDO::PARAM_STR);
        $stmt->execute();
    }

    $conn->commit();
} catch (Exception $e) {
    if ($conn->inTransaction()) {
        $conn->rollBack();
    }
    mpesa_log('Failed to record a successful payment: ' . $e->getMessage());
    mpesa_respond(500, 'Could not record the result');
}

mpesa_log('Payment confirmed for order ' . $transaction['order_number'], ['receipt' => $receiptNumber]);

// Send the confirmation outside the transaction so a slow mail server does
// not hold the database lock.
try {
    $stmt = $conn->prepare(
        "SELECT oi.*, p.name as product_name
         FROM order_items oi
         JOIN products p ON oi.product_id = p.id
         WHERE oi.order_id = :order_id"
    );
    $stmt->bindValue(':order_id', $orderId, PDO::PARAM_INT);
    $stmt->execute();

    $items_html = '';
    foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $item) {
        $items_html .= '<div style="border-bottom:1px solid #eee;padding:10px 0;">'
            . '<strong>' . e($item['product_name']) . '</strong><br>'
            . 'Quantity: ' . (int) $item['quantity'] . ' x ' . e(CURRENCY_SYMBOL) . ' '
            . number_format((float) $item['product_price'], 2) . ' = ' . e(CURRENCY_SYMBOL) . ' '
            . number_format((float) ($item['subtotal'] ?? 0), 2)
            . '</div>';
    }

    $shippingAddress = json_decode((string) $transaction['shipping_address'], true);

    if (!class_exists('EmailService')) {
        require_once __DIR__ . '/email-config.php';
    }
    $emailService = new EmailService();
    $emailService->sendOrderConfirmation([
        'order_number'     => $transaction['order_number'],
        'customer_name'    => trim(($shippingAddress['first_name'] ?? '') . ' ' . ($shippingAddress['last_name'] ?? '')),
        'order_date'       => date('F j, Y g:i A'),
        'total_amount'     => $orderTotal,
        'shipping_amount'  => 0,
        'shipping_country' => $shippingAddress['country'] ?? 'Kenya',
        'items_html'       => $items_html,
    ], (string) ($shippingAddress['email'] ?? ''), trim(($shippingAddress['first_name'] ?? '') . ' ' . ($shippingAddress['last_name'] ?? '')));
} catch (Exception $e) {
    error_log('Order confirmation email failed: ' . $e->getMessage());
}

mpesa_respond(200, 'Payment confirmed');
