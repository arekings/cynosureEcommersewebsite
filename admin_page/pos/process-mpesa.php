<?php
// process-mpesa.php
$is_admin_page = true;
$page_title = "Processing M-Pesa Payment";
include '../../config.php';
include '../../auth-config.php';
include '../../database.php';
include '../../mpesa-config.php';

requireAdminLogin('pos/');
validateAdminRole('manage_orders');

$database = new Database();
$conn = $database->getConnection();
$mpesa = new Mpesa();

$order_id = intval($_GET['order_id'] ?? 0);

if (!$order_id || !isset($_SESSION['mpesa_pending_order'])) {
    $_SESSION['error'] = 'Invalid order or session expired';
    header('Location: index.php');
    exit;
}

// Get order details
$query = "SELECT o.*, 
                 mt.checkout_request_id, mt.merchant_request_id 
          FROM orders o
          LEFT JOIN mpesa_transactions mt ON o.id = mt.order_id
          WHERE o.id = :order_id";
$stmt = $conn->prepare($query);
$stmt->bindParam(':order_id', $order_id);
$stmt->execute();
$order = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$order) {
    $_SESSION['error'] = 'Order not found';
    header('Location: index.php');
    exit;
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
    <style>
        @keyframes pulse {

            0%,
            100% {
                opacity: 1;
            }

            50% {
                opacity: 0.5;
            }
        }

        @keyframes spin {
            0% {
                transform: rotate(0deg);
            }

            100% {
                transform: rotate(360deg);
            }
        }

        @keyframes fadeIn {
            from {
                opacity: 0;
                transform: translateY(20px);
            }

            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .animate-pulse-slow {
            animation: pulse 2s cubic-bezier(0.4, 0, 0.6, 1) infinite;
        }

        .animate-spin-slow {
            animation: spin 3s linear infinite;
        }

        .fade-in {
            animation: fadeIn 0.5s ease-out;
        }

        .progress-bar {
            transition: width 1s ease-in-out;
        }
    </style>
</head>

<body class="bg-gradient-to-br from-blue-50 to-indigo-100 min-h-screen">
    <?php include '../header.php'; ?>

    <div class="container mx-auto px-4 py-8">
        <div class="max-w-md mx-auto">
            <div class="bg-white rounded-2xl shadow-xl p-6 text-center fade-in">
                <!-- Header -->
                <div class="mb-8">
                    <div class="relative w-24 h-24 mx-auto mb-6">
                        <div class="absolute inset-0 bg-gradient-to-r from-blue-400 to-purple-500 rounded-full animate-pulse-slow"></div>
                        <div class="absolute inset-4 bg-white rounded-full flex items-center justify-center">
                            <i class="fas fa-mobile-alt text-4xl bg-gradient-to-r from-blue-400 to-purple-500 bg-clip-text text-transparent"></i>
                        </div>
                    </div>
                    <h1 class="text-2xl font-bold text-gray-800 mb-2">Processing M-Pesa Payment</h1>
                    <p class="text-gray-600">We're confirming your payment. This may take a few moments.</p>
                </div>

                <!-- Progress Indicator -->
                <div class="mb-8">
                    <div class="flex items-center justify-center mb-4">
                        <div class="flex space-x-2">
                            <div class="w-3 h-3 bg-blue-400 rounded-full animate-pulse"></div>
                            <div class="w-3 h-3 bg-blue-400 rounded-full animate-pulse" style="animation-delay: 0.2s"></div>
                            <div class="w-3 h-3 bg-blue-400 rounded-full animate-pulse" style="animation-delay: 0.4s"></div>
                        </div>
                    </div>

                    <!-- Progress Bar -->
                    <div class="w-full bg-gray-200 rounded-full h-2 mb-2">
                        <div id="progressBar" class="bg-gradient-to-r from-blue-400 to-purple-500 h-2 rounded-full progress-bar" style="width: 10%"></div>
                    </div>
                    <p id="progressText" class="text-sm text-gray-500">Initializing...</p>
                </div>

                <!-- Order Details -->
                <div class="space-y-4 mb-8">
                    <div class="p-4 bg-gradient-to-r from-blue-50 to-indigo-50 rounded-xl border border-blue-100">
                        <div class="text-sm text-gray-600 mb-1">Order Amount</div>
                        <div class="text-3xl font-bold bg-gradient-to-r from-blue-600 to-purple-600 bg-clip-text text-transparent">
                            KES <?php echo number_format($order['total_amount'], 2); ?>
                        </div>
                    </div>

                    <div class="p-4 bg-gradient-to-r from-yellow-50 to-orange-50 rounded-xl border border-yellow-100">
                        <div class="text-sm text-gray-600 mb-1">Payment Status</div>
                        <div id="paymentStatus" class="text-lg font-semibold text-yellow-700 flex items-center justify-center">
                            <i class="fas fa-spinner fa-spin mr-2"></i>
                            <span>Waiting for payment...</span>
                        </div>
                    </div>

                    <div class="p-4 bg-gradient-to-r from-green-50 to-emerald-50 rounded-xl border border-green-100">
                        <p class="text-sm text-gray-600">
                            <i class="fas fa-info-circle mr-1"></i>
                            A payment request has been sent to the customer's phone.
                            Please ask them to enter their M-Pesa PIN to complete the payment.
                        </p>
                    </div>

                    <!-- Time Counter -->
                    <div class="p-4 bg-gray-50 rounded-xl">
                        <div class="flex items-center justify-center space-x-2">
                            <i class="fas fa-clock text-gray-500"></i>
                            <span id="timeCounter" class="text-sm font-medium text-gray-700">00:00</span>
                            <span class="text-sm text-gray-500">elapsed</span>
                        </div>
                        <p class="text-xs text-gray-400 mt-1">Checking for up to 10 minutes...</p>
                    </div>
                </div>

                <!-- Success Message (Hidden by default) -->
                <div id="successMessage" class="hidden fade-in">
                    <div class="p-6 bg-gradient-to-r from-green-50 to-emerald-50 border border-green-200 rounded-xl mb-6">
                        <div class="w-16 h-16 bg-gradient-to-r from-green-400 to-emerald-500 rounded-full flex items-center justify-center mx-auto mb-4">
                            <i class="fas fa-check text-2xl text-white"></i>
                        </div>
                        <h3 class="text-xl font-bold text-green-800 mb-2">Payment Successful!</h3>
                        <p class="text-green-700 mb-3">Your payment has been confirmed and processed.</p>
                        <div id="successDetails" class="text-sm text-green-600 space-y-1"></div>
                    </div>
                    <a href="receipt.php?id=<?php echo $order_id; ?>"
                        class="block w-full bg-gradient-to-r from-green-500 to-emerald-600 text-white py-3 rounded-xl font-semibold hover:from-green-600 hover:to-emerald-700 transition-all duration-300 shadow-lg hover:shadow-xl">
                        <i class="fas fa-receipt mr-2"></i>View & Print Receipt
                    </a>
                </div>

                <!-- Error Message (Hidden by default) -->
                <div id="errorMessage" class="hidden fade-in">
                    <div class="p-6 bg-gradient-to-r from-red-50 to-pink-50 border border-red-200 rounded-xl mb-6">
                        <div class="w-16 h-16 bg-gradient-to-r from-red-400 to-pink-500 rounded-full flex items-center justify-center mx-auto mb-4">
                            <i class="fas fa-times text-2xl text-white"></i>
                        </div>
                        <h3 class="text-xl font-bold text-red-800 mb-2">Payment Failed</h3>
                        <p id="errorText" class="text-red-700 mb-3"></p>
                        <div class="text-sm text-red-600">
                            <i class="fas fa-lightbulb mr-1"></i>
                            Please ask the customer to check their phone and try again.
                        </div>
                    </div>
                    <div class="space-y-3">
                        <a href="index.php"
                            class="block w-full bg-gradient-to-r from-blue-500 to-indigo-600 text-white py-3 rounded-xl font-semibold hover:from-blue-600 hover:to-indigo-700 transition-all duration-300 shadow-lg hover:shadow-xl">
                            <i class="fas fa-shopping-cart mr-2"></i>Return to POS
                        </a>
                        <button onclick="retryPayment()"
                            class="w-full bg-gradient-to-r from-yellow-500 to-orange-600 text-white py-3 rounded-xl font-semibold hover:from-yellow-600 hover:to-orange-700 transition-all duration-300 shadow-lg hover:shadow-xl">
                            <i class="fas fa-redo mr-2"></i>Retry Payment
                        </button>
                    </div>
                </div>

                <!-- Loading Spinner -->
                <div id="loadingSpinner" class="mt-6">
                    <div class="flex flex-col items-center">
                        <div class="relative w-16 h-16 mb-4">
                            <div class="absolute inset-0 border-4 border-blue-200 rounded-full"></div>
                            <div class="absolute inset-0 border-4 border-blue-500 rounded-full border-t-transparent animate-spin-slow"></div>
                        </div>
                        <p class="text-gray-600 mb-2">Checking payment status...</p>
                        <p id="checkCount" class="text-sm text-gray-400">Check 0/120</p>
                    </div>
                </div>

                <!-- Cancel Button -->
                <div class="mt-6 pt-6 border-t border-gray-200">
                    <button onclick="cancelPayment()"
                        class="text-gray-500 hover:text-gray-700 text-sm font-medium">
                        <i class="fas fa-times mr-1"></i>Cancel & Return to POS
                    </button>
                </div>
            </div>
        </div>
    </div>

    <script>
        // Configuration
        const CONFIG = {
            MAX_CHECKS: 120, // 10 minutes (120 * 5 seconds = 600 seconds = 10 minutes)
            INITIAL_DELAY: 10000, // 10 seconds before first check
            SHORT_INTERVAL: 5000, // 5 seconds for first 10 checks
            LONG_INTERVAL: 10000, // 10 seconds for remaining checks
            MAX_LONG_INTERVAL: 30000, // Maximum 30 seconds interval
            PROGRESS_INCREMENT: 0.833, // 100% / 120 checks
            TIMEOUT_MINUTES: 10 // 10 minute timeout
        };

        // State variables
        let checkCount = 0;
        let timeElapsed = 0;
        let timerInterval;
        let isProcessing = true;
        let retryCount = 0;

        // DOM Elements
        const progressBar = document.getElementById('progressBar');
        const progressText = document.getElementById('progressText');
        const paymentStatus = document.getElementById('paymentStatus');
        const loadingSpinner = document.getElementById('loadingSpinner');
        const successMessage = document.getElementById('successMessage');
        const errorMessage = document.getElementById('errorMessage');
        const errorText = document.getElementById('errorText');
        const successDetails = document.getElementById('successDetails');
        const checkCountElement = document.getElementById('checkCount');
        const timeCounter = document.getElementById('timeCounter');

        // Update progress bar
        function updateProgress(percentage, text) {
            progressBar.style.width = `${percentage}%`;
            progressText.textContent = text;
        }

        // Format time in MM:SS
        function formatTime(seconds) {
            const mins = Math.floor(seconds / 60);
            const secs = seconds % 60;
            return `${mins.toString().padStart(2, '0')}:${secs.toString().padStart(2, '0')}`;
        }

        // Start timer
        function startTimer() {
            timerInterval = setInterval(() => {
                timeElapsed++;
                timeCounter.textContent = formatTime(timeElapsed);

                // Update progress based on time
                const timePercentage = (timeElapsed / (CONFIG.TIMEOUT_MINUTES * 60)) * 100;
                updateProgress(
                    Math.min(timePercentage, 100),
                    `${formatTime(timeElapsed)} elapsed`
                );

                // Update check count display
                checkCountElement.textContent = `Check ${checkCount}/${CONFIG.MAX_CHECKS}`;
            }, 1000);
        }

        // Stop timer
        function stopTimer() {
            clearInterval(timerInterval);
            isProcessing = false;
        }

        // Calculate delay based on retry count
        function calculateDelay(currentRetryCount) {
            if (currentRetryCount < 10) {
                return CONFIG.SHORT_INTERVAL;
            } else {
                // Exponential backoff with cap
                const exponentialDelay = CONFIG.SHORT_INTERVAL * Math.pow(1.5, Math.floor((currentRetryCount - 10) / 5));
                return Math.min(exponentialDelay, CONFIG.MAX_LONG_INTERVAL);
            }
        }

        // Check payment status
        async function checkPaymentStatus(currentRetryCount = 0) {
            if (!isProcessing || checkCount >= CONFIG.MAX_CHECKS) {
                return;
            }

            checkCount++;

            try {
                // Show checking status
                paymentStatus.innerHTML = `
                    <i class="fas fa-sync fa-spin mr-2"></i>
                    <span>Checking payment (${checkCount}/${CONFIG.MAX_CHECKS})...</span>
                `;

                // Update progress
                const progressPercentage = Math.min(10 + (checkCount * CONFIG.PROGRESS_INCREMENT), 100);
                updateProgress(progressPercentage, `Checking payment... (${checkCount}/${CONFIG.MAX_CHECKS})`);

                // Make AJAX request
                const response = await $.ajax({
                    url: 'check-payment.php',
                    type: 'POST',
                    dataType: 'json',
                    data: {
                        order_id: <?php echo $order_id; ?>,
                        checkout_request_id: '<?php echo $order['checkout_request_id']; ?>',
                        merchant_request_id: '<?php echo $order['merchant_request_id']; ?>',
                        retry_count: currentRetryCount
                    },
                    timeout: 30000 // 30 second timeout for AJAX request
                });

                console.log('Payment check response:', response);

                if (response.status === 'success') {
                    // Payment successful
                    handleSuccess(response);
                } else if (response.status === 'failed') {
                    // Payment failed
                    handleFailure(response.message || 'Payment failed');
                } else if (checkCount >= CONFIG.MAX_CHECKS) {
                    // Timeout reached
                    handleTimeout();
                } else {
                    // Still pending, schedule next check with dynamic delay
                    const delay = calculateDelay(currentRetryCount);
                    const nextRetryCount = (response.retry_count || currentRetryCount) + 1;

                    console.log(`Next check in ${delay/1000} seconds (retry ${nextRetryCount})`);

                    setTimeout(() => {
                        if (isProcessing) {
                            checkPaymentStatus(nextRetryCount);
                        }
                    }, delay);
                }

            } catch (error) {
                console.error('Payment check error:', error);

                if (checkCount >= CONFIG.MAX_CHECKS) {
                    handleTimeout();
                } else {
                    // Retry with exponential backoff on network errors
                    const delay = Math.min(30000, Math.pow(2, currentRetryCount) * 1000);

                    setTimeout(() => {
                        if (isProcessing) {
                            checkPaymentStatus(currentRetryCount + 1);
                        }
                    }, delay);
                }
            }
        }

        // Handle successful payment
        function handleSuccess(response) {
            stopTimer();

            // Update UI for success
            paymentStatus.innerHTML = `
                <i class="fas fa-check-circle text-green-500 mr-2"></i>
                <span class="text-green-600">Payment Confirmed!</span>
            `;

            updateProgress(100, 'Payment confirmed!');
            loadingSpinner.style.display = 'none';

            // Show success details with M-Pesa information
            let detailsHtml = '';
            if (response.mpesa_receipt) {
                detailsHtml += `
                    <div class="bg-green-50 border border-green-200 rounded-lg p-3 mb-2">
                        <div class="flex items-center mb-2">
                            <i class="fas fa-mobile-alt text-green-600 mr-2"></i>
                            <span class="font-semibold text-green-800">M-Pesa Payment Details</span>
                        </div>
                        <div class="space-y-1">
                            <p><strong>Receipt Number:</strong> <span class="text-green-700 font-mono">${response.mpesa_receipt}</span></p>
                            <p><strong>Amount:</strong> <span class="text-green-700">KES ${response.total_amount ? response.total_amount.toLocaleString('en-KE', {minimumFractionDigits: 2}) : 'N/A'}</span></p>
                        </div>
                    </div>
                `;
            }
            if (response.order_number) {
                detailsHtml += `<p><strong>Order Number:</strong> ${response.order_number}</p>`;
            }
            successDetails.innerHTML = detailsHtml;

            // Show success message with animation
            successMessage.classList.remove('hidden');
            successMessage.classList.add('fade-in');

            // Auto-redirect after 8 seconds
            setTimeout(() => {
                if (isProcessing) {
                    window.location.href = 'receipt.php?id=<?php echo $order_id; ?>';
                }
            }, 8000);
        }

        // Handle failed payment
        function handleFailure(message) {
            stopTimer();

            // Update UI for failure
            paymentStatus.innerHTML = `
                <i class="fas fa-times-circle text-red-500 mr-2"></i>
                <span class="text-red-600">Payment Failed</span>
            `;

            updateProgress(100, 'Payment failed');
            loadingSpinner.style.display = 'none';
            errorText.textContent = message || 'Payment was not completed';

            // Show error message with animation
            errorMessage.classList.remove('hidden');
            errorMessage.classList.add('fade-in');
        }

        // Handle timeout
        function handleTimeout() {
            stopTimer();

            // Update UI for timeout
            paymentStatus.innerHTML = `
                <i class="fas fa-clock text-yellow-500 mr-2"></i>
                <span class="text-yellow-600">Payment Timeout</span>
            `;

            updateProgress(100, 'Payment timeout');
            loadingSpinner.style.display = 'none';
            errorText.textContent = 'Payment confirmation timed out after 10 minutes. Please check with the customer and try again if needed.';

            // Show error message with animation
            errorMessage.classList.remove('hidden');
            errorMessage.classList.add('fade-in');
        }

        // Retry payment function
        function retryPayment() {
            // Reset state
            checkCount = 0;
            timeElapsed = 0;
            retryCount++;

            // Reset UI
            paymentStatus.innerHTML = `
                <i class="fas fa-spinner fa-spin mr-2"></i>
                <span>Retrying payment...</span>
            `;

            updateProgress(10, 'Retrying payment...');
            loadingSpinner.style.display = 'block';
            successMessage.classList.add('hidden');
            errorMessage.classList.add('hidden');

            // Restart timer
            startTimer();

            // Start checking again after 10 seconds
            setTimeout(() => {
                if (isProcessing) {
                    checkPaymentStatus(0);
                }
            }, CONFIG.INITIAL_DELAY);
        }

        // Cancel payment and return to POS
        function cancelPayment() {
            if (confirm('Are you sure you want to cancel this payment process? Any pending transactions will need to be retried.')) {
                stopTimer();
                isProcessing = false;
                window.location.href = 'index.php';
            }
        }

        // Initialize on page load
        $(document).ready(function() {
            // Start timer
            startTimer();

            // Initial progress
            updateProgress(10, 'Waiting for customer to enter PIN...');

            // Start checking after initial delay
            setTimeout(() => {
                if (isProcessing) {
                    checkPaymentStatus(0);
                }
            }, CONFIG.INITIAL_DELAY);

            // Add keyboard shortcuts
            $(document).keydown(function(e) {
                // Escape key to cancel
                if (e.keyCode === 27) {
                    cancelPayment();
                }
                // R key to retry (when error is shown)
                if (e.keyCode === 82 && errorMessage.style.display !== 'none') {
                    retryPayment();
                }
            });
        });

        // Clean up on page unload
        window.addEventListener('beforeunload', function() {
            stopTimer();
        });
    </script>
</body>

</html>