<?php
include 'database.php';

header('Content-Type: application/json');

if (!isset($_GET['checkout_id'])) {
    echo json_encode(['status' => 'error', 'message' => 'No checkout ID provided']);
    exit;
}

$checkout_id = $_GET['checkout_id'];

$database = new Database();
$conn = $database->getConnection();

$query = "SELECT status, result_desc FROM mpesa_transactions WHERE checkout_request_id = :checkout_id";
$stmt = $conn->prepare($query);
$stmt->bindParam(':checkout_id', $checkout_id);
$stmt->execute();

$transaction = $stmt->fetch(PDO::FETCH_ASSOC);

if ($transaction) {
    if ($transaction['status'] === 'success') {
        echo json_encode(['status' => 'success', 'message' => 'Payment completed successfully']);
    } else if ($transaction['status'] === 'failed') {
        echo json_encode(['status' => 'failed', 'message' => $transaction['result_desc']]);
    } else {
        echo json_encode(['status' => 'pending', 'message' => 'Payment is still pending']);
    }
} else {
    echo json_encode(['status' => 'error', 'message' => 'Transaction not found']);
}
