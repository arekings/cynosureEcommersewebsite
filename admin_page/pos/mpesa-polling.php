<?php
$is_admin_page = true;
$page_title = "M-Pesa Payment Status";
require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../../auth-config.php';
require_once __DIR__ . '/../../database.php';

requireAdminLogin('pos/');
validateAdminRole('manage_orders');

$database = new Database();
$conn = $database->getConnection();

if (!isset($_GET['order_id'])) {
    header('Location: index.php');
    exit;
}

$order_id = intval($_GET['order_id']);

// Get order details
$query = "SELECT o.*, mt.checkout_request_id, mt.status as mpesa_status 
          FROM orders o 
          LEFT JOIN mpesa_transactions mt ON o.id = mt.order_id 
          WHERE o.id = :order_id";
$stmt = $conn->prepare($query);
$stmt->bindParam(':order_id', $order_id);
$stmt->execute();
$order = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$order) {
    header('Location: index.php');
    exit;
}

// Store checkout ID in session for auto-checking
if (isset($order['checkout_request_id'])) {
    $_SESSION['pos_mpesa_checkout_id'] = $order['checkout_request_id'];
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $page_title; ?> - <?php echo SITE_NAME; ?></title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
</head>

<body class="bg-gray-100">
    <?php include __DIR__ . '/../header.php'; ?>

    <div class="container mx-auto px-4 py-8">
        <div class="max-w-md mx-auto">
            <div class="bg-white rounded-lg shadow-sm p-8">
                <div class="text-center mb-8">
                    <div class="w-20 h-20 <?php echo $order['payment_status'] === 'paid' ? 'bg-green-100' : 'bg-yellow-100'; ?> rounded-full flex items-center justify-center mx-auto mb-4">
                        <i class="fas <?php echo $order['payment_status'] === 'paid' ? 'fa-check-circle text-green-600' : 'fa-clock text-yellow-600'; ?> text-3xl"></i>
                    </div>

                    <h1 class="text-2xl font-bold text-gray-800 mb-2">M-Pesa Payment Status</h1>
                    <p class="text-gray-600 mb-4">Order #<?php echo $order['order_number']; ?></p>

                    <div class="inline-block <?php echo $order['payment_status'] === 'paid' ? 'bg-green-100 text-green-800' : 'bg-yellow-100 text-yellow-800'; ?> px-4 py-1 rounded-full text-sm font-medium">
                        <?php echo $order['payment_status'] === 'paid' ? 'Payment Completed' : 'Awaiting Payment'; ?>
                    </div>
                </div>

                <div class="space-y-4">
                    <div class="bg-gray-50 rounded-lg p-4">
                        <h3 class="font-semibold text-gray-800 mb-2">Payment Details</h3>
                        <div class="space-y-1 text-sm">
                            <div class="flex justify-between">
                                <span class="text-gray-600">Amount:</span>
                                <span class="font-semibold">KES <?php echo number_format($order['total_amount'], 2); ?></span>
                            </div>
                            <div class="flex justify-between">
                                <span class="text-gray-600">Status:</span>
                                <span class="font-semibold <?php echo $order['payment_status'] === 'paid' ? 'text-green-600' : 'text-yellow-600'; ?>">
                                    <?php echo ucfirst($order['payment_status']); ?>
                                </span>
                            </div>
                            <?php if ($order['mpesa_status']): ?>
                                <div class="flex justify-between">
                                    <span class="text-gray-600">M-Pesa Status:</span>
                                    <span class="font-semibold"><?php echo ucfirst($order['mpesa_status']); ?></span>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>

                    <?php if ($order['payment_status'] === 'pending'): ?>
                        <div class="bg-yellow-50 border border-yellow-200 rounded-lg p-4">
                            <div class="flex items-center">
                                <i class="fas fa-info-circle text-yellow-600 mr-3"></i>
                                <div>
                                    <p class="text-yellow-800 font-medium">Waiting for Payment</p>
                                    <p class="text-yellow-700 text-sm mt-1">
                                        Ask the customer to check their phone and enter their M-Pesa PIN.
                                    </p>
                                </div>
                            </div>
                        </div>

                        <div class="space-y-3">
                            <button onclick="checkPaymentStatus()" id="checkStatusBtn"
                                class="w-full bg-blue-600 text-white py-3 rounded-lg font-semibold hover:bg-blue-700">
                                <i class="fas fa-sync-alt mr-2"></i> Check Payment Status
                            </button>

                            <div class="text-center text-sm text-gray-500">
                                <p>Auto-checking every 10 seconds...</p>
                            </div>
                        </div>
                    <?php else: ?>
                        <div class="space-y-3">
                            <a href="receipt.php?id=<?php echo $order_id; ?>"
                                class="w-full bg-green-600 text-white py-3 rounded-lg font-semibold hover:bg-green-700 block text-center">
                                <i class="fas fa-receipt mr-2"></i> View Receipt
                            </a>
                            <a href="index.php"
                                class="w-full bg-gray-200 text-gray-800 py-3 rounded-lg font-semibold hover:bg-gray-300 block text-center">
                                <i class="fas fa-cash-register mr-2"></i> New Sale
                            </a>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <script>
        function checkPaymentStatus() {
            const button = document.getElementById('checkStatusBtn');
            const originalText = button.innerHTML;

            button.innerHTML = '<i class="fas fa-spinner fa-spin mr-2"></i> Checking...';
            button.disabled = true;

            $.ajax({
                url: 'check-mpesa-status.php',
                method: 'GET',
                data: {
                    checkout_id: '<?php echo $order['checkout_request_id'] ?? ''; ?>'
                },
                dataType: 'json',
                success: function(response) {
                    if (response.status === 'success') {
                        // Payment completed
                        alert('Payment completed successfully!');
                        location.reload();
                    } else if (response.status === 'failed') {
                        // Payment failed
                        alert('Payment failed: ' + response.message);
                        location.href = 'index.php';
                    } else {
                        // Still pending
                        alert('Payment is still pending. Please wait for the customer to complete the payment.');
                        button.innerHTML = originalText;
                        button.disabled = false;
                    }
                },
                error: function() {
                    alert('Error checking payment status. Please try again.');
                    button.innerHTML = originalText;
                    button.disabled = false;
                }
            });
        }

        // Auto-check every 10 seconds if payment is pending
        <?php if ($order['payment_status'] === 'pending'): ?>
            setInterval(checkPaymentStatus, 10000);
        <?php endif; ?>
    </script>
</body>

</html>