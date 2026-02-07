<?php
$is_admin_page = true;
$page_title = "Order Details";
include '../../config.php';
include '../../auth-config.php';
include '../../database.php';

requireAdminLogin('orders/');
validateAdminRole();

$database = new Database();
$conn = $database->getConnection();

// Get order ID
if (!isset($_GET['id'])) {
    $_SESSION['error'] = 'Order ID not specified.';
    header('Location: index.php');
    exit;
}

$order_id = intval($_GET['id']);

// Get order details
$order = getOrderDetails($conn, $order_id);
if (!$order) {
    $_SESSION['error'] = 'Order not found.';
    header('Location: index.php');
    exit;
}

// Handle status update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_status'])) {
    $new_status = $_POST['status'];
    $tracking_number = $_POST['tracking_number'] ?? null;
    $estimated_delivery = $_POST['estimated_delivery'] ?? null;

    if (updateOrderStatus($conn, $order_id, $new_status, $tracking_number, $estimated_delivery)) {

        // Update stock when order is delivered
        if ($new_status === 'delivered' && getSetting($conn, 'auto_update_stock', 1)) {
            updateProductStock($conn, $order_id);
        }

        // Send email notifications based on status
        $customer_email = $order['email'];
        $customer_name = $order['first_name'] . ' ' . $order['last_name'];
        $currency = getSetting($conn, 'currency', 'KES');

        switch ($new_status) {
            case 'confirmed':
                if (getSetting($conn, 'email_order_confirmation', 1)) {
                    sendEmailNotification($conn, 'order_confirmation', $customer_email, [
                        'order_number' => $order['order_number'],
                        'customer_name' => $customer_name,
                        'order_total' => number_format($order['total_amount'], 2),
                        'currency' => $currency
                    ]);
                }
                break;

            case 'shipped':
                if (getSetting($conn, 'email_order_shipped', 1)) {
                    sendEmailNotification($conn, 'order_shipped', $customer_email, [
                        'order_number' => $order['order_number'],
                        'customer_name' => $customer_name,
                        'tracking_number' => $tracking_number,
                        'estimated_delivery' => $estimated_delivery
                    ]);
                }
                break;

            case 'delivered':
                if (getSetting($conn, 'email_order_delivered', 1)) {
                    sendEmailNotification($conn, 'order_delivered', $customer_email, [
                        'order_number' => $order['order_number'],
                        'customer_name' => $customer_name
                    ]);
                }
                break;
        }

        $_SESSION['success'] = 'Order status updated successfully!';
        logAdminAction($conn, 'order_status_update', "Updated order #{$order['id']} to $new_status");

        // Refresh order data
        $order = getOrderDetails($conn, $order_id);
    } else {
        $_SESSION['error'] = 'Failed to update order status.';
    }
}

$shipping_address = json_decode($order['shipping_address'], true);
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $page_title; ?> - <?php echo SITE_NAME; ?></title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>

<body class="bg-gray-100">
    <?php include '../header.php'; ?>

    <div class="container mx-auto px-4 py-8">
        <div class="flex items-center mb-6">
            <a href="index.php" class="text-blue-600 hover:text-blue-800 mr-4">
                <i class="fas fa-arrow-left"></i>
            </a>
            <h1 class="text-3xl font-bold text-gray-800">Order Details</h1>
        </div>

        <!-- Messages -->
        <?php if (isset($_SESSION['success'])): ?>
            <div class="bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded mb-6">
                <?php echo $_SESSION['success'];
                unset($_SESSION['success']); ?>
            </div>
        <?php endif; ?>

        <?php if (isset($_SESSION['error'])): ?>
            <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded mb-6">
                <?php echo $_SESSION['error'];
                unset($_SESSION['error']); ?>
            </div>
        <?php endif; ?>

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
            <!-- Order Information -->
            <div class="lg:col-span-2 space-y-6">
                <!-- Order Header -->
                <div class="bg-white rounded-lg shadow-sm p-6">
                    <div class="flex flex-col md:flex-row md:items-center md:justify-between mb-4">
                        <div>
                            <h2 class="text-2xl font-bold text-gray-800">Order #<?php echo $order['order_number']; ?></h2>
                            <p class="text-gray-600">Placed on <?php echo date('F j, Y \a\t g:i A', strtotime($order['created_at'])); ?></p>
                        </div>
                        <div class="mt-4 md:mt-0 flex space-x-3">
                            <span class="inline-flex items-center px-3 py-1 rounded-full text-sm font-medium 
                                <?php echo $order['status'] === 'delivered' ? 'bg-green-100 text-green-800' : ($order['status'] === 'shipped' ? 'bg-blue-100 text-blue-800' : ($order['status'] === 'processing' ? 'bg-yellow-100 text-yellow-800' : 'bg-gray-100 text-gray-800')); ?>">
                                <?php echo ucfirst($order['status']); ?>
                            </span>
                            <span class="inline-flex items-center px-3 py-1 rounded-full text-sm font-medium 
                                <?php echo $order['payment_status'] === 'paid' ? 'bg-green-100 text-green-800' : ($order['payment_status'] === 'failed' ? 'bg-red-100 text-red-800' : 'bg-yellow-100 text-yellow-800'); ?>">
                                <?php echo ucfirst($order['payment_status']); ?>
                            </span>
                        </div>
                    </div>

                    <!-- Status Update Form -->
                    <form method="POST" class="border-t pt-4">
                        <div class="flex items-center space-x-4">
                            <label class="text-sm font-medium text-gray-700">Update Status:</label>
                            <select name="status" class="border border-gray-300 rounded px-3 py-1">
                                <option value="pending" <?php echo $order['status'] === 'pending' ? 'selected' : ''; ?>>Pending</option>
                                <option value="confirmed" <?php echo $order['status'] === 'confirmed' ? 'selected' : ''; ?>>Confirmed</option>
                                <option value="processing" <?php echo $order['status'] === 'processing' ? 'selected' : ''; ?>>Processing</option>
                                <option value="shipped" <?php echo $order['status'] === 'shipped' ? 'selected' : ''; ?>>Shipped</option>
                                <option value="delivered" <?php echo $order['status'] === 'delivered' ? 'selected' : ''; ?>>Delivered</option>
                            </select>
                            <button type="submit" name="update_status"
                                class="bg-blue-600 text-white px-4 py-1 rounded hover:bg-blue-700">
                                Update
                            </button>
                        </div>
                    </form>
                </div>

                <!-- Order Items -->
                <div class="bg-white rounded-lg shadow-sm p-6">
                    <h3 class="text-xl font-semibold text-gray-800 mb-4">Order Items</h3>
                    <div class="space-y-4">
                        <?php foreach ($order['items'] as $item): ?>
                            <div class="flex items-center justify-between p-4 border border-gray-200 rounded-lg">
                                <div class="flex items-center space-x-4">
                                    <div class="w-16 h-16 bg-gradient-to-br from-blue-100 to-blue-200 rounded-lg flex items-center justify-center">
                                        <span class="text-gray-700 text-xs text-center"><?php echo substr($item['product_name'], 0, 10); ?></span>
                                    </div>
                                    <div>
                                        <h4 class="font-semibold text-gray-800"><?php echo htmlspecialchars($item['product_name']); ?></h4>
                                        <p class="text-gray-600 text-sm">Quantity: <?php echo $item['quantity']; ?></p>
                                        <p class="text-gray-600 text-sm">KES <?php echo number_format($item['unit_price'], 2); ?> each</p>
                                    </div>
                                </div>
                                <div class="text-right">
                                    <p class="font-semibold text-gray-800">KES <?php echo number_format($item['total_price'], 2); ?></p>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>

                <!-- Customer Information -->
                <div class="bg-white rounded-lg shadow-sm p-6">
                    <h3 class="text-xl font-semibold text-gray-800 mb-4">Customer Information</h3>
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div>
                            <p class="text-sm text-gray-600">Customer Name</p>
                            <p class="font-semibold"><?php echo htmlspecialchars($order['first_name'] . ' ' . $order['last_name']); ?></p>
                        </div>
                        <div>
                            <p class="text-sm text-gray-600">Email</p>
                            <p class="font-semibold"><?php echo htmlspecialchars($order['email']); ?></p>
                        </div>
                        <div>
                            <p class="text-sm text-gray-600">Phone</p>
                            <p class="font-semibold"><?php echo htmlspecialchars($order['phone']); ?></p>
                        </div>
                        <div>
                            <p class="text-sm text-gray-600">Customer Since</p>
                            <p class="font-semibold"><?php echo date('M j, Y', strtotime($order['created_at'])); ?></p>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Order Summary -->
            <div class="lg:col-span-1">
                <div class="bg-white rounded-lg shadow-sm sticky top-24">
                    <div class="p-6 border-b border-gray-200">
                        <h2 class="text-xl font-semibold">Order Summary</h2>
                    </div>

                    <div class="p-6">
                        <!-- Shipping Address -->
                        <div class="mb-6">
                            <h3 class="font-semibold text-gray-800 mb-2">Shipping Address</h3>
                            <div class="text-sm text-gray-600">
                                <p class="font-medium"><?php echo htmlspecialchars($shipping_address['first_name'] . ' ' . $shipping_address['last_name']); ?></p>
                                <p><?php echo htmlspecialchars($shipping_address['address']); ?></p>
                                <p><?php echo htmlspecialchars($shipping_address['city'] . ', ' . $shipping_address['state'] . ' ' . $shipping_address['zip_code']); ?></p>
                                <p><?php echo htmlspecialchars($shipping_address['country']); ?></p>
                                <p class="mt-2">📞 <?php echo htmlspecialchars($shipping_address['phone']); ?></p>
                                <p>✉️ <?php echo htmlspecialchars($shipping_address['email']); ?></p>
                            </div>
                        </div>

                        <!-- Order Totals -->
                        <div class="border-t pt-4">
                            <h3 class="font-semibold text-gray-800 mb-4">Order Total</h3>
                            <div class="space-y-2">
                                <div class="flex justify-between">
                                    <span class="text-gray-600">Subtotal</span>
                                    <span class="font-semibold">KES <?php echo number_format($order['total_amount'] - $order['shipping_amount'], 2); ?></span>
                                </div>
                                <div class="flex justify-between">
                                    <span class="text-gray-600">Shipping</span>
                                    <span class="font-semibold">
                                        <?php if ($order['shipping_amount'] == 0): ?>
                                            <span class="text-green-600">FREE</span>
                                        <?php else: ?>
                                            KES <?php echo number_format($order['shipping_amount'], 2); ?>
                                        <?php endif; ?>
                                    </span>
                                </div>
                                <div class="flex justify-between text-lg font-bold border-t border-gray-200 pt-2">
                                    <span>Total</span>
                                    <span>KES <?php echo number_format($order['total_amount'], 2); ?></span>
                                </div>
                            </div>
                        </div>

                        <!-- Actions -->
                        <div class="mt-6 space-y-3">
                            <a href="../../track-order.php?tracking_id=<?php echo $order['order_number']; ?>" target="_blank"
                                class="w-full bg-blue-600 text-white py-3 rounded-lg font-semibold hover:bg-blue-700 transition-colors text-center block">
                                <i class="fas fa-external-link-alt mr-2"></i>View Tracking
                            </a>
                            <a href="index.php"
                                class="w-full bg-gray-200 text-gray-800 py-3 rounded-lg font-semibold hover:bg-gray-300 transition-colors text-center block">
                                Back to Orders
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</body>

</html>