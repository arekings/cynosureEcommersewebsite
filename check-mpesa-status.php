<?php
include '../../config.php';
include '../../database.php';

header('Content-Type: application/json');

if (!isset($_GET['checkout_id'])) {
    echo json_encode(['status' => 'error', 'message' => 'No checkout ID provided']);
    exit;
}

$checkout_id = $_GET['checkout_id'];

$database = new Database();
$conn = $database->getConnection();

// Check if payment is already successful in our database
$query = "SELECT mt.*, o.payment_status, o.order_number 
          FROM mpesa_transactions mt 
          JOIN orders o ON mt.order_id = o.id 
          WHERE mt.checkout_request_id = :checkout_id";
$stmt = $conn->prepare($query);
$stmt->bindParam(':checkout_id', $checkout_id);
$stmt->execute();

$transaction = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$transaction) {
    echo json_encode(['status' => 'error', 'message' => 'Transaction not found']);
    exit;
}

// If payment is already marked as paid in database
if ($transaction['payment_status'] === 'paid') {
    echo json_encode(['status' => 'success', 'message' => 'Payment completed successfully']);
    exit;
}

// Check M-Pesa API for status if still pending
if ($transaction['status'] === 'pending') {
    include '../../mpesa-config.php';
    $mpesa = new Mpesa();
    $response = $mpesa->checkTransactionStatus($checkout_id);

    if (isset($response['ResultCode'])) {
        $result_code = $response['ResultCode'];

        if ($result_code == '0') {
            // Payment successful
            $query = "UPDATE mpesa_transactions 
                      SET status = 'success', 
                          result_code = :result_code,
                          result_desc = :result_desc,
                          mpesa_receipt_number = :receipt_number,
                          transaction_date = :transaction_date
                      WHERE checkout_request_id = :checkout_id";

            $stmt = $conn->prepare($query);
            $stmt->bindParam(':result_code', $result_code);
            $stmt->bindParam(':result_desc', $response['ResultDesc']);
            $stmt->bindParam(':receipt_number', $response['MpesaReceiptNumber']);
            $stmt->bindParam(':transaction_date', $response['TransactionDate']);
            $stmt->bindParam(':checkout_id', $checkout_id);
            $stmt->execute();

            // Update order status
            $query = "UPDATE orders 
                      SET payment_status = 'paid', 
                          status = 'confirmed',
                          mpesa_receipt = :receipt_number
                      WHERE id = (SELECT order_id FROM mpesa_transactions WHERE checkout_request_id = :checkout_id)";

            $stmt = $conn->prepare($query);
            $stmt->bindParam(':receipt_number', $response['MpesaReceiptNumber']);
            $stmt->bindParam(':checkout_id', $checkout_id);
            $stmt->execute();

            echo json_encode(['status' => 'success', 'message' => 'Payment completed successfully']);
        } elseif (in_array($result_code, ['1032', '1037', '2001'])) {
            // Payment cancelled or failed
            $query = "UPDATE mpesa_transactions 
                      SET status = 'failed', 
                          result_code = :result_code,
                          result_desc = :result_desc
                      WHERE checkout_request_id = :checkout_id";

            $stmt = $conn->prepare($query);
            $stmt->bindParam(':result_code', $result_code);
            $stmt->bindParam(':result_desc', $response['ResultDesc']);
            $stmt->bindParam(':checkout_id', $checkout_id);
            $stmt->execute();

            echo json_encode(['status' => 'failed', 'message' => $response['ResultDesc']]);
        } else {
            // Still pending
            echo json_encode(['status' => 'pending', 'message' => 'Payment is still pending']);
        }
    } else {
        echo json_encode(['status' => 'pending', 'message' => 'Payment is still pending']);
    }
} else {
    echo json_encode(['status' => $transaction['status'], 'message' => $transaction['result_desc'] ?? 'Transaction processed']);
}
