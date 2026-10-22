<?php
/**
 * Cynosure Ventures - M-Pesa payment status for the storefront
 *
 * Reports the state of the payment the signed in customer started. Only the
 * checkout request held in the visitor's own session may be inspected.
 */

require_once __DIR__ . '/../auth-config.php';

header('Content-Type: application/json');

// The checkout id belongs to the session, so the session has to be started.
bootstrap_session();

$checkout_id = isset($_GET['checkout_id']) ? trim((string) $_GET['checkout_id']) : '';

if ($checkout_id === '') {
    echo json_encode(['status' => 'error', 'message' => 'No checkout ID provided']);
    exit;
}

$session_checkout_id = isset($_SESSION['mpesa_checkout_id']) ? (string) $_SESSION['mpesa_checkout_id'] : '';

if ($session_checkout_id === '' || !hash_equals($session_checkout_id, $checkout_id)) {
    echo json_encode(['status' => 'error', 'message' => 'Transaction not found']);
    exit;
}

try {
    $database = new Database();
    $conn = $database->getConnection();
} catch (Exception $e) {
    error_log('Payment status check could not reach the database: ' . $e->getMessage());
    http_response_code(503);
    echo json_encode(['status' => 'error', 'message' => 'The service is temporarily unavailable']);
    exit;
}

$stmt = $conn->prepare("SELECT status, result_desc FROM mpesa_transactions WHERE checkout_request_id = :checkout_id");
$stmt->bindValue(':checkout_id', $checkout_id, PDO::PARAM_STR);
$stmt->execute();

$transaction = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$transaction) {
    echo json_encode(['status' => 'error', 'message' => 'Transaction not found']);
    exit;
}

if ($transaction['status'] === 'success') {
    echo json_encode(['status' => 'success', 'message' => 'Payment completed successfully']);
} elseif ($transaction['status'] === 'failed') {
    echo json_encode(['status' => 'failed', 'message' => $transaction['result_desc']]);
} else {
    echo json_encode(['status' => 'pending', 'message' => 'Payment is still pending']);
}
