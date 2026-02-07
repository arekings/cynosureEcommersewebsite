<?php
// Start session at the very beginning
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$page_title = "My Orders";

// Include files with proper error handling
try {
    include 'header.php';
    include 'auth-config.php';

    // Require login
    requireLogin('orders.php');

    // Include database only if not already included
    if (!class_exists('Database')) {
        include 'database.php';
    }

    $database = new Database();
    $conn = $database->getConnection();
    $user = getCurrentUser();

    // Get orders for the current user using the function from database.php
    $orders = getUserOrders($conn, $user['id']);
} catch (Exception $e) {
    // Log error and show user-friendly message
    error_log("Orders page error: " . $e->getMessage());
    $_SESSION['error'] = 'Unable to load orders. Please try again later.';
    $orders = [];
}

// Function to get order status badge
function getStatusBadge($status)
{
    $statuses = [
        'pending' => ['bg-yellow-100 text-yellow-800', 'Pending'],
        'confirmed' => ['bg-blue-100 text-blue-800', 'Confirmed'],
        'processing' => ['bg-purple-100 text-purple-800', 'Processing'],
        'shipped' => ['bg-indigo-100 text-indigo-800', 'Shipped'],
        'delivered' => ['bg-green-100 text-green-800', 'Delivered'],
        'cancelled' => ['bg-red-100 text-red-800', 'Cancelled']
    ];

    return $statuses[$status] ?? ['bg-gray-100 text-gray-800', 'Unknown'];
}

// Function to get payment status badge
function getPaymentStatusBadge($status)
{
    $statuses = [
        'pending' => ['bg-yellow-100 text-yellow-800', 'Pending'],
        'paid' => ['bg-green-100 text-green-800', 'Paid'],
        'failed' => ['bg-red-100 text-red-800', 'Failed'],
        'refunded' => ['bg-blue-100 text-blue-800', 'Refunded']
    ];

    return $statuses[$status] ?? ['bg-gray-100 text-gray-800', 'Unknown'];
}
?>

<div class="container mx-auto px-4 py-8">
    <div class="flex justify-between items-center mb-8">
        <h1 class="text-3xl font-bold text-gray-800">My Orders</h1>
        <a href="products.php" class="bg-blue-600 text-white px-6 py-2 rounded-lg hover:bg-blue-700 transition-colors">
            Continue Shopping
        </a>
    </div>

    <?php if (empty($orders)): ?>
        <div class="bg-white rounded-lg shadow-sm p-8 text-center">
            <div class="w-16 h-16 bg-gray-100 rounded-full flex items-center justify-center mx-auto mb-4">
                <i class="fas fa-shopping-bag text-gray-400 text-2xl"></i>
            </div>
            <h3 class="text-xl font-semibold text-gray-700 mb-2">No orders yet</h3>
            <p class="text-gray-600 mb-6">You haven't placed any orders yet.</p>
            <a href="products.php" class="bg-blue-600 text-white px-6 py-3 rounded-lg hover:bg-blue-700 transition-colors">
                Start Shopping
            </a>
        </div>
    <?php else: ?>
        <div class="bg-white rounded-lg shadow-sm">
            <!-- Orders Table -->
            <div class="overflow-x-auto">
                <table class="w-full">
                    <thead>
                        <tr class="border-b border-gray-200">
                            <th class="text-left py-4 px-6 font-semibold text-gray-700">Order #</th>
                            <th class="text-left py-4 px-6 font-semibold text-gray-700">Date</th>
                            <th class="text-left py-4 px-6 font-semibold text-gray-700">Items</th>
                            <th class="text-left py-4 px-6 font-semibold text-gray-700">Total</th>
                            <th class="text-left py-4 px-6 font-semibold text-gray-700">Status</th>
                            <th class="text-left py-4 px-6 font-semibold text-gray-700">Payment</th>
                            <th class="text-left py-4 px-6 font-semibold text-gray-700">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($orders as $order):
                            $status_badge = getStatusBadge($order['status']);
                            $payment_badge = getPaymentStatusBadge($order['payment_status']);
                        ?>
                            <tr class="border-b border-gray-100 hover:bg-gray-50 transition-colors">
                                <td class="py-4 px-6">
                                    <div class="font-semibold text-blue-600"><?php echo htmlspecialchars($order['order_number']); ?></div>
                                </td>
                                <td class="py-4 px-6">
                                    <div class="text-sm text-gray-600">
                                        <?php echo date('M j, Y', strtotime($order['created_at'])); ?>
                                    </div>
                                    <div class="text-xs text-gray-500">
                                        <?php echo date('g:i A', strtotime($order['created_at'])); ?>
                                    </div>
                                </td>
                                <td class="py-4 px-6">
                                    <div class="text-sm text-gray-600">
                                        <?php echo $order['item_count']; ?> item<?php echo $order['item_count'] != 1 ? 's' : ''; ?>
                                    </div>
                                    <div class="text-xs text-gray-500">
                                        <?php echo $order['total_quantity']; ?> total qty
                                    </div>
                                </td>
                                <td class="py-4 px-6">
                                    <div class="font-semibold text-gray-800">
                                        KES <?php echo number_format($order['total_amount'], 2); ?>
                                    </div>
                                </td>
                                <td class="py-4 px-6">
                                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium <?php echo $status_badge[0]; ?>">
                                        <?php echo $status_badge[1]; ?>
                                    </span>
                                </td>
                                <td class="py-4 px-6">
                                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium <?php echo $payment_badge[0]; ?>">
                                        <?php echo $payment_badge[1]; ?>
                                    </span>
                                </td>
                                <td class="py-4 px-6">
                                    <div class="flex space-x-2">
                                        <a href="order-details.php?id=<?php echo $order['id']; ?>"
                                            class="text-blue-600 hover:text-blue-800 text-sm font-medium">
                                            View Details
                                        </a>
                                        <a href="track-order.php?tracking_id=<?php echo $order['order_number']; ?>"
                                            class="text-green-600 hover:text-green-800 text-sm font-medium">
                                            Track
                                        </a>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Order Statistics -->
        <div class="grid grid-cols-1 md:grid-cols-4 gap-6 mt-8">
            <?php
            $total_orders = count($orders);
            $pending_orders = array_filter($orders, fn($order) => $order['status'] === 'pending');
            $delivered_orders = array_filter($orders, fn($order) => $order['status'] === 'delivered');
            $total_spent = array_sum(array_column($orders, 'total_amount'));
            ?>

            <div class="bg-white p-6 rounded-lg shadow-sm border border-gray-200">
                <div class="flex items-center">
                    <div class="bg-blue-100 p-3 rounded-lg mr-4">
                        <i class="fas fa-shopping-bag text-blue-600 text-xl"></i>
                    </div>
                    <div>
                        <p class="text-sm text-gray-600">Total Orders</p>
                        <p class="text-2xl font-bold text-gray-800"><?php echo $total_orders; ?></p>
                    </div>
                </div>
            </div>

            <div class="bg-white p-6 rounded-lg shadow-sm border border-gray-200">
                <div class="flex items-center">
                    <div class="bg-yellow-100 p-3 rounded-lg mr-4">
                        <i class="fas fa-clock text-yellow-600 text-xl"></i>
                    </div>
                    <div>
                        <p class="text-sm text-gray-600">Pending</p>
                        <p class="text-2xl font-bold text-gray-800"><?php echo count($pending_orders); ?></p>
                    </div>
                </div>
            </div>

            <div class="bg-white p-6 rounded-lg shadow-sm border border-gray-200">
                <div class="flex items-center">
                    <div class="bg-green-100 p-3 rounded-lg mr-4">
                        <i class="fas fa-check-circle text-green-600 text-xl"></i>
                    </div>
                    <div>
                        <p class="text-sm text-gray-600">Delivered</p>
                        <p class="text-2xl font-bold text-gray-800"><?php echo count($delivered_orders); ?></p>
                    </div>
                </div>
            </div>

            <div class="bg-white p-6 rounded-lg shadow-sm border border-gray-200">
                <div class="flex items-center">
                    <div class="bg-purple-100 p-3 rounded-lg mr-4">
                        <i class="fas fa-money-bill-wave text-purple-600 text-xl"></i>
                    </div>
                    <div>
                        <p class="text-sm text-gray-600">Total Spent</p>
                        <p class="text-2xl font-bold text-gray-800">KES <?php echo number_format($total_spent, 2); ?></p>
                    </div>
                </div>
            </div>
        </div>
    <?php endif; ?>
</div>

<?php include 'footer.php'; ?>