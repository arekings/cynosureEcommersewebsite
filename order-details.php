<?php
// Start session at the very beginning
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$page_title = "Order Details";
include 'header.php';
include 'auth-config.php';
include 'database.php';

// Require login
requireLogin('orders.php');

if (!isset($_GET['id'])) {
    header('Location: orders.php');
    exit;
}

$order_id = intval($_GET['id']);
$database = new Database();
$conn = $database->getConnection();
$user = getCurrentUser();

// Get order details
$query = "SELECT o.*, 
                 u.first_name, 
                 u.last_name, 
                 u.email,
                 u.phone
          FROM orders o 
          JOIN users u ON o.user_id = u.id 
          WHERE o.id = :order_id AND o.user_id = :user_id";

$stmt = $conn->prepare($query);
$stmt->bindParam(':order_id', $order_id);
$stmt->bindParam(':user_id', $user['id']);
$stmt->execute();
$order = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$order) {
    header('Location: orders.php');
    exit;
}

// Get order items
$query = "SELECT oi.*, p.name as product_name, p.image_url 
          FROM order_items oi 
          LEFT JOIN products p ON oi.product_id = p.id 
          WHERE oi.order_id = :order_id";
$stmt = $conn->prepare($query);
$stmt->bindParam(':order_id', $order_id);
$stmt->execute();
$order_items = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get M-Pesa transaction if exists
$query = "SELECT * FROM mpesa_transactions WHERE order_id = :order_id";
$stmt = $conn->prepare($query);
$stmt->bindParam(':order_id', $order_id);
$stmt->execute();
$mpesa_transaction = $stmt->fetch(PDO::FETCH_ASSOC);

$shipping_address = json_decode($order['shipping_address'], true);

// Status functions
function getStatusBadge($status)
{
    $statuses = [
        'pending' => ['bg-yellow-100 text-yellow-800', 'Pending', 'fas fa-clock'],
        'confirmed' => ['bg-blue-100 text-blue-800', 'Confirmed', 'fas fa-check'],
        'processing' => ['bg-purple-100 text-purple-800', 'Processing', 'fas fa-cog'],
        'shipped' => ['bg-indigo-100 text-indigo-800', 'Shipped', 'fas fa-shipping-fast'],
        'delivered' => ['bg-green-100 text-green-800', 'Delivered', 'fas fa-check-circle'],
        'cancelled' => ['bg-red-100 text-red-800', 'Cancelled', 'fas fa-times-circle']
    ];

    return $statuses[$status] ?? ['bg-gray-100 text-gray-800', 'Unknown', 'fas fa-question'];
}

function getPaymentStatusBadge($status)
{
    $statuses = [
        'pending' => ['bg-yellow-100 text-yellow-800', 'Pending', 'fas fa-clock'],
        'paid' => ['bg-green-100 text-green-800', 'Paid', 'fas fa-check-circle'],
        'failed' => ['bg-red-100 text-red-800', 'Failed', 'fas fa-times-circle'],
        'refunded' => ['bg-blue-100 text-blue-800', 'Refunded', 'fas fa-undo']
    ];

    return $statuses[$status] ?? ['bg-gray-100 text-gray-800', 'Unknown', 'fas fa-question'];
}
?>

<div class="container mx-auto px-4 py-8">
    <!-- Breadcrumb -->
    <nav class="flex mb-6" aria-label="Breadcrumb">
        <ol class="inline-flex items-center space-x-1 md:space-x-3">
            <li class="inline-flex items-center">
                <a href="orders.php" class="inline-flex items-center text-sm font-medium text-gray-700 hover:text-blue-600">
                    <i class="fas fa-arrow-left mr-2"></i>
                    Back to Orders
                </a>
            </li>
        </ol>
    </nav>

    <div class="flex flex-col lg:flex-row gap-8">
        <!-- Order Details -->
        <div class="lg:w-2/3">
            <!-- Order Header -->
            <div class="bg-white rounded-lg shadow-sm p-6 mb-6">
                <div class="flex flex-col md:flex-row md:items-center md:justify-between mb-4">
                    <div>
                        <h1 class="text-2xl font-bold text-gray-800">Order #<?php echo $order['order_number']; ?></h1>
                        <p class="text-gray-600">Placed on <?php echo date('F j, Y \a\t g:i A', strtotime($order['created_at'])); ?></p>
                    </div>
                    <div class="mt-4 md:mt-0 flex space-x-3">
                        <?php
                        $status_badge = getStatusBadge($order['status']);
                        $payment_badge = getPaymentStatusBadge($order['payment_status']);
                        ?>
                        <span class="inline-flex items-center px-3 py-1 rounded-full text-sm font-medium <?php echo $status_badge[0]; ?>">
                            <i class="<?php echo $status_badge[2]; ?> mr-1"></i>
                            <?php echo $status_badge[1]; ?>
                        </span>
                        <span class="inline-flex items-center px-3 py-1 rounded-full text-sm font-medium <?php echo $payment_badge[0]; ?>">
                            <i class="<?php echo $payment_badge[2]; ?> mr-1"></i>
                            <?php echo $payment_badge[1]; ?>
                        </span>
                    </div>
                </div>

                <!-- Order Progress -->
                <div class="border-t pt-4">
                    <h3 class="font-semibold text-gray-800 mb-4">Order Progress</h3>
                    <div class="flex items-center justify-between">
                        <?php
                        $steps = ['pending', 'confirmed', 'processing', 'shipped', 'delivered'];
                        $current_step = array_search($order['status'], $steps);
                        ?>
                        <?php foreach ($steps as $index => $step):
                            $step_info = getStatusBadge($step);
                            $is_completed = $index <= $current_step;
                            $is_current = $index === $current_step;
                        ?>
                            <div class="flex flex-col items-center flex-1">
                                <div class="w-10 h-10 rounded-full flex items-center justify-center 
                                    <?php echo $is_completed ? 'bg-green-500 text-white' : 'bg-gray-200 text-gray-500'; ?> 
                                    <?php echo $is_current ? 'ring-2 ring-green-500 ring-offset-2' : ''; ?>">
                                    <i class="<?php echo $step_info[2]; ?> text-sm"></i>
                                </div>
                                <span class="text-xs mt-2 text-center <?php echo $is_completed ? 'text-green-600 font-medium' : 'text-gray-500'; ?>">
                                    <?php echo $step_info[1]; ?>
                                </span>
                            </div>
                            <?php if ($index < count($steps) - 1): ?>
                                <div class="flex-1 h-1 bg-gray-200 <?php echo $index < $current_step ? 'bg-green-500' : ''; ?>"></div>
                            <?php endif; ?>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>

            <!-- Order Items -->
            <div class="bg-white rounded-lg shadow-sm p-6 mb-6">
                <h2 class="text-xl font-semibold text-gray-800 mb-4">Order Items</h2>
                <div class="space-y-4">
                    <?php foreach ($order_items as $item): ?>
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

            <!-- Payment Information -->
            <?php if ($mpesa_transaction): ?>
                <div class="bg-white rounded-lg shadow-sm p-6">
                    <h2 class="text-xl font-semibold text-gray-800 mb-4">Payment Information</h2>
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div>
                            <p class="text-sm text-gray-600">Payment Method</p>
                            <p class="font-semibold">M-Pesa</p>
                        </div>
                        <div>
                            <p class="text-sm text-gray-600">M-Pesa Receipt</p>
                            <p class="font-semibold"><?php echo $mpesa_transaction['mpesa_receipt_number'] ?? 'Pending'; ?></p>
                        </div>
                        <div>
                            <p class="text-sm text-gray-600">Phone Number</p>
                            <p class="font-semibold"><?php echo $mpesa_transaction['phone_number'] ?? 'N/A'; ?></p>
                        </div>
                        <div>
                            <p class="text-sm text-gray-600">Transaction Date</p>
                            <p class="font-semibold"><?php echo $mpesa_transaction['transaction_date'] ?? 'N/A'; ?></p>
                        </div>
                    </div>
                </div>
            <?php endif; ?>
        </div>

        <!-- Order Summary -->
        <div class="lg:w-1/3">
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
                        <a href="track-order.php?tracking_id=<?php echo $order['order_number']; ?>"
                            class="w-full bg-blue-600 text-white py-3 rounded-lg font-semibold hover:bg-blue-700 transition-colors text-center block">
                            Track Order
                        </a>
                        <a href="products.php"
                            class="w-full bg-gray-200 text-gray-800 py-3 rounded-lg font-semibold hover:bg-gray-300 transition-colors text-center block">
                            Continue Shopping
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include 'footer.php'; ?>