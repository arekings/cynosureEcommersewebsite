<?php
$page_title = "M-Pesa Payment";
include 'header.php';
include 'auth-config.php';

if (!isset($_SESSION['mpesa_checkout_id']) || !isset($_SESSION['order_number'])) {
    header('Location: checkout.php');
    exit;
}
?>

<div class="container mx-auto px-4 py-8">
    <div class="max-w-md mx-auto">
        <div class="bg-white rounded-lg shadow-sm p-8 text-center">
            <div class="w-16 h-16 bg-green-100 rounded-full flex items-center justify-center mx-auto mb-4">
                <i class="fas fa-mobile-alt text-green-600 text-2xl"></i>
            </div>

            <h1 class="text-2xl font-bold text-gray-800 mb-4">Complete M-Pesa Payment</h1>
            <p class="text-gray-600 mb-6">
                Check your phone for an M-Pesa prompt to complete your payment.
            </p>

            <div class="bg-yellow-50 border border-yellow-200 rounded-lg p-4 mb-6">
                <div class="flex items-center">
                    <i class="fas fa-info-circle text-yellow-600 mr-3"></i>
                    <div class="text-left">
                        <p class="text-yellow-800 text-sm font-medium">Payment Instructions</p>
                        <ul class="text-yellow-700 text-xs mt-1 list-disc list-inside">
                            <li>Check your phone for M-Pesa prompt</li>
                            <li>Enter your M-Pesa PIN when prompted</li>
                            <li>Wait for confirmation message</li>
                            <li>Do not close this page</li>
                        </ul>
                    </div>
                </div>
            </div>

            <div class="bg-gray-50 rounded-lg p-4 mb-6">
                <p class="text-sm text-gray-600 mb-2">Order Number:</p>
                <p class="text-lg font-bold text-blue-600"><?php echo $_SESSION['order_number']; ?></p>
            </div>

            <div class="space-y-4">
                <button onclick="checkPaymentStatus()" class="w-full bg-blue-600 text-white py-3 rounded-lg font-semibold hover:bg-blue-700 transition-colors">
                    <i class="fas fa-sync-alt mr-2"></i> Check Payment Status
                </button>
                <a href="order-status.php?order=<?php echo $_SESSION['order_number']; ?>"
                    class="w-full bg-gray-200 text-gray-800 py-3 rounded-lg font-semibold hover:bg-gray-300 transition-colors block text-center">
                    View Order Status
                </a>
            </div>
        </div>
    </div>
</div>

<script>
    function checkPaymentStatus() {
        const button = document.querySelector('button');
        const originalText = button.innerHTML;

        button.innerHTML = '<i class="fas fa-spinner fa-spin mr-2"></i> Checking...';
        button.disabled = true;

        fetch('check-payment-status.php?checkout_id=<?php echo $_SESSION['mpesa_checkout_id']; ?>')
            .then(response => response.json())
            .then(data => {
                if (data.status === 'success') {
                    window.location.href = 'order-success.php';
                } else if (data.status === 'pending') {
                    alert('Payment is still pending. Please check your phone and enter your M-Pesa PIN.');
                    button.innerHTML = originalText;
                    button.disabled = false;
                } else {
                    alert('Payment failed: ' + data.message);
                    button.innerHTML = originalText;
                    button.disabled = false;
                }
            })
            .catch(error => {
                alert('Error checking payment status. Please try again.');
                button.innerHTML = originalText;
                button.disabled = false;
            });
    }

    // Auto-check every 10 seconds
    setInterval(checkPaymentStatus, 10000);
</script>

<?php include 'footer.php'; ?>