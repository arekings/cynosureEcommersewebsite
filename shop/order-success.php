<?php
$page_title = "Order Success";
require_once __DIR__ . '/../auth-config.php';

// The session carries the order number of the order that was just placed.
bootstrap_session();

// Resolve the order before rendering so the redirect header is still valid.
if (isset($_SESSION['order_number'])) {
    $order_number = $_SESSION['order_number'];
    // Clear session data after displaying
    unset($_SESSION['order_number']);
} elseif (isset($_GET['order_number'])) {
    $order_number = $_GET['order_number'];
} else {
    header('Location: index.php');
    exit;
}

include 'header.php';
?>

<div class="container mx-auto px-4 py-8">
    <div class="max-w-2xl mx-auto">
        <!-- Success Message -->
        <!-- In order-success.php, enhance the success message section -->
        <div class="bg-white rounded-lg shadow-sm p-8 text-center">
            <div class="w-16 h-16 bg-green-100 rounded-full flex items-center justify-center mx-auto mb-4">
                <i class="fas fa-check text-green-600 text-2xl"></i>
            </div>

            <h1 class="text-3xl font-bold text-gray-800 mb-4">Order Confirmed!</h1>
            <p class="text-gray-600 mb-6">
                Thank you for your order. Your order has been successfully placed and is being processed.
            </p>

            <div class="bg-gray-50 rounded-lg p-6 mb-6">
                <p class="text-sm text-gray-600 mb-2">Your order number is:</p>
                <p class="text-xl font-bold text-blue-600"><?php echo e($order_number); ?></p>
                <p class="text-sm text-gray-600 mt-4">
                    We've sent a confirmation email with order details and tracking information.
                </p>

                <!-- Enhanced tracking section -->
                <div class="mt-4 p-4 bg-blue-50 rounded-lg">
                    <p class="text-sm text-blue-700 mb-2">
                        <i class="fas fa-shipping-fast mr-2"></i>
                        Want to track your order?
                    </p>
                    <a href="track-order.php?tracking_id=<?php echo rawurlencode((string) $order_number); ?>"
                        class="inline-flex items-center text-blue-600 hover:text-blue-800 font-medium">
                        Track Your Order Here <i class="fas fa-arrow-right ml-1"></i>
                    </a>
                </div>
            </div>

            <div class="space-y-4">
                <a href="track-order.php?tracking_id=<?php echo rawurlencode((string) $order_number); ?>"
                    class="w-full bg-blue-600 text-white py-3 rounded-lg font-semibold hover:bg-blue-700 transition-colors block text-center">
                    <i class="fas fa-map-marker-alt mr-2"></i>Track Your Order
                </a>
                <a href="products.php"
                    class="w-full bg-gray-200 text-gray-800 py-3 rounded-lg font-semibold hover:bg-gray-300 transition-colors block text-center">
                    Continue Shopping
                </a>
            </div>
        </div>
    </div>
</div>

<?php include 'footer.php'; ?>