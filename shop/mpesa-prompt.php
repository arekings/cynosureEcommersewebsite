<?php
$page_title = "M-Pesa Payment";
require_once __DIR__ . '/../auth-config.php';

// The session holds the payment details, so it is started before the guard.
bootstrap_session();

// Redirect before any output so the Location header is still valid.
if (!isset($_SESSION['mpesa_checkout_id']) || !isset($_SESSION['order_number'])) {
    header('Location: checkout.php');
    exit;
}

include 'header.php';

// Get order details
include '../database.php';
$database = new Database();
$conn = $database->getConnection();

$query = "SELECT o.*, mt.phone_number, mt.amount 
          FROM orders o 
          LEFT JOIN mpesa_transactions mt ON o.id = mt.order_id 
          WHERE o.order_number = :order_number";
$stmt = $conn->prepare($query);
$stmt->bindParam(':order_number', $_SESSION['order_number']);
$stmt->execute();
$order = $stmt->fetch(PDO::FETCH_ASSOC);

// Get shipping amount from shipping_address JSON if available
$shipping_amount = 0;
if ($order && $order['shipping_address']) {
    $shipping_data = json_decode($order['shipping_address'], true);
    // Note: shipping_amount is stored in total_amount, not separately
    // We'll just use total_amount for display
}
?>

<div class="container mx-auto px-4 py-8">
    <div class="max-w-md mx-auto">
        <div class="bg-white rounded-lg shadow-sm p-8 text-center">
            <div class="w-20 h-20 bg-green-100 rounded-full flex items-center justify-center mx-auto mb-4 animate-pulse">
                <i class="fas fa-mobile-alt text-green-600 text-3xl"></i>
            </div>

            <h1 class="text-2xl font-bold text-gray-800 mb-2">M-Pesa Payment Prompt Sent</h1>
            <p class="text-gray-600 mb-6">
                Check your phone for an M-Pesa prompt to complete your payment.
            </p>

            <div class="bg-blue-50 border border-blue-200 rounded-lg p-4 mb-6">
                <div class="flex items-center justify-between mb-2">
                    <span class="text-sm text-blue-800 font-medium">Payment Details</span>
                    <span class="text-xs bg-blue-200 text-blue-800 px-2 py-1 rounded-full">Pending</span>
                </div>
                <div class="text-left space-y-2">
                    <div class="flex justify-between">
                        <span class="text-sm text-blue-700">Order Number:</span>
                        <span class="text-sm font-semibold text-blue-900"><?php echo htmlspecialchars($_SESSION['order_number']); ?></span>
                    </div>
                    <div class="flex justify-between">
                        <span class="text-sm text-blue-700">Amount:</span>
                        <span class="text-sm font-semibold text-blue-900">KES <?php echo number_format($order['amount'] ?? $order['total_amount'] ?? 0, 2); ?></span>
                    </div>
                    <?php if ($order['phone_number']): ?>
                    <div class="flex justify-between">
                        <span class="text-sm text-blue-700">Phone Number:</span>
                        <span class="text-sm font-semibold text-blue-900"><?php echo htmlspecialchars($order['phone_number']); ?></span>
                    </div>
                    <?php endif; ?>
                </div>
            </div>

            <div class="bg-yellow-50 border border-yellow-200 rounded-lg p-4 mb-6">
                <div class="flex items-start">
                    <i class="fas fa-info-circle text-yellow-600 mr-3 mt-1"></i>
                    <div class="text-left">
                        <p class="text-yellow-800 text-sm font-medium mb-2">Payment Instructions</p>
                        <ol class="text-yellow-700 text-xs space-y-1 list-decimal list-inside">
                            <li>Check your phone for M-Pesa prompt</li>
                            <li>Enter your M-Pesa PIN when prompted</li>
                            <li>Wait for confirmation message</li>
                            <li>Do not close this page</li>
                        </ol>
                    </div>
                </div>
            </div>

            <div class="bg-gray-50 rounded-lg p-4 mb-6">
                <div class="flex items-center justify-between mb-2">
                    <span class="text-sm text-gray-600">Payment Status:</span>
                    <span id="payment-status" class="text-sm font-semibold text-yellow-600">Waiting for response...</span>
                </div>
                <div class="w-full bg-gray-200 rounded-full h-2">
                    <div id="progress-bar" class="bg-yellow-500 h-2 rounded-full transition-all duration-500" style="width: 0%"></div>
                </div>
                <p class="text-xs text-gray-500 mt-2">Auto-checking payment status...</p>
            </div>

            <div class="space-y-4">
                <button onclick="checkPaymentStatus()" id="check-btn" class="w-full bg-blue-600 text-white py-3 rounded-lg font-semibold hover:bg-blue-700 transition-colors">
                    <i class="fas fa-sync-alt mr-2"></i> Check Payment Status
                </button>
                <a href="orders.php" class="w-full bg-gray-200 text-gray-800 py-3 rounded-lg font-semibold hover:bg-gray-300 transition-colors block text-center">
                    <i class="fas fa-list mr-2"></i> View My Orders
                </a>
            </div>
        </div>
    </div>
</div>

<script>
    let checkCount = 0;
    const maxChecks = 30; // Check for 5 minutes (30 * 10 seconds)

    function checkPaymentStatus() {
        const button = document.getElementById('check-btn');
        const statusText = document.getElementById('payment-status');
        const progressBar = document.getElementById('progress-bar');
        const originalText = button.innerHTML;

        button.innerHTML = '<i class="fas fa-spinner fa-spin mr-2"></i> Checking...';
        button.disabled = true;

        fetch('check-payment-status.php?checkout_id=<?php echo $_SESSION['mpesa_checkout_id']; ?>')
            .then(response => response.json())
            .then(data => {
                checkCount++;
                const progress = Math.min((checkCount / maxChecks) * 100, 100);
                progressBar.style.width = progress + '%';

                if (data.status === 'success') {
                    statusText.textContent = 'Payment Successful!';
                    statusText.className = 'text-sm font-semibold text-green-600';
                    progressBar.className = 'bg-green-500 h-2 rounded-full transition-all duration-500';
                    progressBar.style.width = '100%';
                    
                    // Show success message
                    const successDiv = document.createElement('div');
                    successDiv.className = 'bg-green-50 border border-green-200 rounded-lg p-4 mb-4';
                    successDiv.innerHTML = `
                        <div class="flex items-center">
                            <i class="fas fa-check-circle text-green-600 mr-3"></i>
                            <div class="text-left">
                                <p class="text-green-800 text-sm font-medium">Payment Completed Successfully!</p>
                                <p class="text-green-700 text-xs">Redirecting to order confirmation...</p>
                            </div>
                        </div>
                    `;
                    document.querySelector('.bg-white').insertBefore(successDiv, document.querySelector('.space-y-4'));
                    
                    setTimeout(() => {
                        window.location.href = 'order-success.php';
                    }, 2000);
                } else if (data.status === 'pending') {
                    statusText.textContent = 'Waiting for payment...';
                    statusText.className = 'text-sm font-semibold text-yellow-600';
                    button.innerHTML = originalText;
                    button.disabled = false;
                    
                    if (checkCount >= maxChecks) {
                        statusText.textContent = 'Payment timeout. Please check your orders.';
                        statusText.className = 'text-sm font-semibold text-red-600';
                        progressBar.className = 'bg-red-500 h-2 rounded-full transition-all duration-500';
                        button.innerHTML = '<i class="fas fa-times mr-2"></i> Payment Timeout';
                        button.disabled = true;
                    }
                } else if (data.status === 'failed') {
                    statusText.textContent = 'Payment Failed: ' + data.message;
                    statusText.className = 'text-sm font-semibold text-red-600';
                    progressBar.className = 'bg-red-500 h-2 rounded-full transition-all duration-500';
                    progressBar.style.width = '100%';
                    button.innerHTML = '<i class="fas fa-times mr-2"></i> Payment Failed';
                    button.disabled = true;
                    
                    // Show error message
                    const errorDiv = document.createElement('div');
                    errorDiv.className = 'bg-red-50 border border-red-200 rounded-lg p-4 mb-4';
                    errorDiv.innerHTML = `
                        <div class="flex items-center">
                            <i class="fas fa-exclamation-circle text-red-600 mr-3"></i>
                            <div class="text-left">
                                <p class="text-red-800 text-sm font-medium">Payment Failed</p>
                                <p class="text-red-700 text-xs">${data.message}</p>
                                <p class="text-red-700 text-xs mt-1">Please try again or contact support.</p>
                            </div>
                        </div>
                    `;
                    document.querySelector('.bg-white').insertBefore(errorDiv, document.querySelector('.space-y-4'));
                } else {
                    statusText.textContent = 'Error: ' + data.message;
                    statusText.className = 'text-sm font-semibold text-red-600';
                    button.innerHTML = originalText;
                    button.disabled = false;
                }
            })
            .catch(error => {
                console.error('Error checking payment status:', error);
                statusText.textContent = 'Connection error. Retrying...';
                statusText.className = 'text-sm font-semibold text-orange-600';
                button.innerHTML = originalText;
                button.disabled = false;
            });
    }

    // Auto-check every 10 seconds
    const checkInterval = setInterval(() => {
        if (checkCount < maxChecks) {
            checkPaymentStatus();
        } else {
            clearInterval(checkInterval);
        }
    }, 10000);

    // Initial check
    checkPaymentStatus();
</script>

<?php include 'footer.php'; ?>