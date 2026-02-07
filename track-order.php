<?php
// Start session at the very beginning
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$page_title = "Track Your Order";
include 'header.php';
include 'auth-config.php';
include 'database.php';

$database = new Database();
$conn = $database->getConnection();

$tracking_id = isset($_GET['tracking_id']) ? trim($_GET['tracking_id']) : '';

// Function to get order tracking details
function getOrderTrackingDetails($conn, $tracking_id) {
    if (empty($tracking_id)) {
        return null;
    }

    $query = "SELECT o.*, u.first_name, u.last_name, u.email, u.phone,
                     COUNT(oi.id) as item_count,
                     SUM(oi.quantity) as total_quantity
              FROM orders o
              JOIN users u ON o.user_id = u.id
              LEFT JOIN order_items oi ON o.id = oi.order_id
              WHERE o.id = :tracking_id
              GROUP BY o.id";
    
    $stmt = $conn->prepare($query);
    $stmt->bindParam(':tracking_id', $tracking_id);
    $stmt->execute();
    
    $order = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$order) {
        return null;
    }

    // Get order items
    $query = "SELECT oi.*, p.name as product_name 
              FROM order_items oi 
              LEFT JOIN products p ON oi.product_id = p.id 
              WHERE oi.order_id = :order_id";
    $stmt = $conn->prepare($query);
    $stmt->bindParam(':order_id', $order['id']);
    $stmt->execute();
    $order['items'] = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Generate tracking steps based on order status
    $order['tracking_steps'] = generateTrackingSteps($order);

    return $order;
}

// Function to generate tracking steps based on order status
function generateTrackingSteps($order) {
    $steps = [
        'ordered' => ['status' => 'ordered', 'date' => $order['created_at'], 'completed' => true],
        'confirmed' => ['status' => 'confirmed', 'date' => null, 'completed' => false],
        'processing' => ['status' => 'processing', 'date' => null, 'completed' => false],
        'shipped' => ['status' => 'shipped', 'date' => null, 'completed' => false],
        'delivered' => ['status' => 'delivered', 'date' => null, 'completed' => false]
    ];

    // Update steps based on actual order status
    $status_flow = ['ordered', 'confirmed', 'processing', 'shipped', 'delivered'];
    $current_status_index = array_search($order['status'], $status_flow);
    
    if ($current_status_index !== false) {
        for ($i = 0; $i <= $current_status_index; $i++) {
            $steps[$status_flow[$i]]['completed'] = true;
            // Use appropriate timestamps - in a real system, you'd store these dates
            if ($i === $current_status_index) {
                $steps[$status_flow[$i]]['date'] = $order['updated_at'];
            }
        }
    }

    // If payment failed, mark ordered as completed but others as not
    if ($order['payment_status'] === 'failed') {
        $steps['ordered']['completed'] = true;
        $steps['confirmed']['completed'] = false;
        $steps['processing']['completed'] = false;
        $steps['shipped']['completed'] = false;
        $steps['delivered']['completed'] = false;
    }

    return array_values($steps);
}

// Get order details if tracking ID is provided
$order = null;
if (!empty($tracking_id)) {
    $order = getOrderTrackingDetails($conn, $tracking_id);
}

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['tracking_id'])) {
    $tracking_id = trim($_POST['tracking_id']);
    header('Location: track-order.php?tracking_id=' . urlencode($tracking_id));
    exit;
}
?>

<div class="container mx-auto px-4 py-8">
    <h1 class="text-3xl font-bold text-gray-800 mb-2">Track Your Order</h1>
    <p class="text-gray-600 mb-8">Enter your order number to get real-time order information</p>

    <!-- Tracking Form -->
    <div class="bg-white rounded-lg shadow-sm p-6 mb-8">
        <form method="GET" class="max-w-2xl">
            <div class="mb-4">
                <label class="block text-gray-700 text-sm font-medium mb-2">Order Number</label>
                <input type="text" name="tracking_id" value="<?php echo htmlspecialchars($tracking_id); ?>"
                    placeholder="Enter your order number (e.g., ORD-20251020-XXXXXX)"
                    class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500"
                    required>
                <p class="text-sm text-gray-500 mt-1">You can find your order number in your order confirmation email.</p>
            </div>

            <button type="submit" class="bg-blue-600 text-white px-6 py-3 rounded-lg font-semibold hover:bg-blue-700 transition-colors">
                <i class="fas fa-search mr-2"></i>Track Order
            </button>
        </form>
    </div>

    <?php if ($tracking_id && !$order): ?>
        <!-- Order Not Found -->
        <div class="bg-white rounded-lg shadow-sm p-8 text-center">
            <i class="fas fa-search text-4xl text-gray-400 mb-4"></i>
            <h3 class="text-xl font-semibold text-gray-700 mb-2">Order Not Found</h3>
            <p class="text-gray-600 mb-4">We couldn't find an order with number: <strong><?php echo htmlspecialchars($tracking_id); ?></strong></p>
            <p class="text-gray-600">Please check your order number and try again.</p>
        </div>
    <?php elseif ($order): ?>
        <!-- Order Found -->
        <div class="bg-white rounded-lg shadow-sm">
            <!-- Order Header -->
            <div class="p-6 border-b border-gray-200">
                <div class="flex flex-col md:flex-row md:items-center md:justify-between">
                    <div>
                        <h2 class="text-xl font-semibold text-gray-800">Order #<?php echo htmlspecialchars($order['order_number']); ?></h2>
                        <p class="text-gray-600">Placed on <?php echo date('F j, Y \a\t g:i A', strtotime($order['created_at'])); ?></p>
                        <p class="text-gray-600">Customer: <?php echo htmlspecialchars($order['first_name'] . ' ' . $order['last_name']); ?></p>
                    </div>
                    <div class="mt-2 md:mt-0 flex flex-col items-end">
                        <?php
                        $status_colors = [
                            'pending' => 'bg-yellow-100 text-yellow-800',
                            'confirmed' => 'bg-blue-100 text-blue-800',
                            'processing' => 'bg-purple-100 text-purple-800',
                            'shipped' => 'bg-indigo-100 text-indigo-800',
                            'delivered' => 'bg-green-100 text-green-800',
                            'cancelled' => 'bg-red-100 text-red-800'
                        ];

                        $payment_status_colors = [
                            'pending' => 'bg-yellow-100 text-yellow-800',
                            'paid' => 'bg-green-100 text-green-800',
                            'failed' => 'bg-red-100 text-red-800',
                            'refunded' => 'bg-blue-100 text-blue-800'
                        ];
                        ?>
                        <span class="px-3 py-1 rounded-full text-sm font-medium mb-2 <?php echo $status_colors[$order['status']]; ?>">
                            <?php echo ucfirst($order['status']); ?>
                        </span>
                        <span class="px-3 py-1 rounded-full text-sm font-medium <?php echo $payment_status_colors[$order['payment_status']]; ?>">
                            Payment: <?php echo ucfirst($order['payment_status']); ?>
                        </span>
                    </div>
                </div>
            </div>

            <!-- Tracking Timeline -->
            <div class="p-6">
                <h3 class="text-lg font-semibold mb-6">Order Status</h3>

                <div class="space-y-4">
                    <?php foreach ($order['tracking_steps'] as $index => $step): ?>
                        <div class="flex items-start">
                            <div class="flex-shrink-0">
                                <?php if ($step['completed']): ?>
                                    <div class="w-8 h-8 bg-green-500 rounded-full flex items-center justify-center">
                                        <i class="fas fa-check text-white text-sm"></i>
                                    </div>
                                <?php else: ?>
                                    <div class="w-8 h-8 bg-gray-300 rounded-full flex items-center justify-center">
                                        <i class="fas fa-clock text-gray-600 text-sm"></i>
                                    </div>
                                <?php endif; ?>
                            </div>
                            <div class="ml-4 flex-1">
                                <div class="flex justify-between">
                                    <p class="font-medium text-gray-800">
                                        <?php echo ucfirst($step['status']); ?>
                                    </p>
                                    <?php if ($step['date']): ?>
                                        <p class="text-sm text-gray-500">
                                            <?php echo date('M j, g:i A', strtotime($step['date'])); ?>
                                        </p>
                                    <?php endif; ?>
                                </div>
                                <?php if ($step['status'] == 'delivered' && $step['completed']): ?>
                                    <p class="text-sm text-gray-600 mt-1">
                                        Your order was delivered successfully.
                                    </p>
                                <?php elseif ($step['status'] == 'shipped' && $step['completed']): ?>
                                    <p class="text-sm text-gray-600 mt-1">
                                        Your order is on its way to you.
                                    </p>
                                <?php elseif ($step['status'] == 'confirmed' && $step['completed']): ?>
                                    <p class="text-sm text-gray-600 mt-1">
                                        Your order has been confirmed and is being processed.
                                    </p>
                                <?php endif; ?>
                            </div>
                        </div>

                        <!-- Connector line (except for last item) -->
                        <?php if ($index < count($order['tracking_steps']) - 1): ?>
                            <div class="flex">
                                <div class="flex-shrink-0 w-8 flex justify-center">
                                    <div class="w-0.5 h-6 bg-gray-300 ml-4"></div>
                                </div>
                                <div class="ml-4"></div>
                            </div>
                        <?php endif; ?>
                    <?php endforeach; ?>
                </div>
            </div>

            <!-- Order Details -->
            <div class="p-6 border-t border-gray-200">
                <h3 class="text-lg font-semibold mb-4">Order Details</h3>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    <div>
                        <h4 class="font-medium text-gray-700 mb-2">Shipping Address</h4>
                        <?php if ($order['shipping_address']): 
                            $shipping_address = json_decode($order['shipping_address'], true); ?>
                            <div class="text-gray-600">
                                <p class="font-medium"><?php echo htmlspecialchars($shipping_address['first_name'] . ' ' . $shipping_address['last_name']); ?></p>
                                <p><?php echo htmlspecialchars($shipping_address['address']); ?></p>
                                <p><?php echo htmlspecialchars($shipping_address['city'] . ', ' . $shipping_address['state'] . ' ' . $shipping_address['zip_code']); ?></p>
                                <p><?php echo htmlspecialchars($shipping_address['country']); ?></p>
                                <p class="mt-2">📞 <?php echo htmlspecialchars($shipping_address['phone']); ?></p>
                                <p>✉️ <?php echo htmlspecialchars($shipping_address['email']); ?></p>
                            </div>
                        <?php else: ?>
                            <p class="text-gray-500">No shipping address provided</p>
                        <?php endif; ?>
                    </div>
                    <div>
                        <h4 class="font-medium text-gray-700 mb-2">Order Summary</h4>
                        <div class="space-y-2">
                            <?php foreach ($order['items'] as $item): ?>
                                <div class="flex justify-between">
                                    <span class="text-gray-600"><?php echo htmlspecialchars($item['product_name']); ?> × <?php echo $item['quantity']; ?></span>
                                    <span class="text-gray-800">KES <?php echo number_format($item['total_price'], 2); ?></span>
                                </div>
                            <?php endforeach; ?>
                            <div class="border-t pt-2 mt-2">
                                <div class="flex justify-between text-sm">
                                    <span class="text-gray-600">Subtotal:</span>
                                    <span class="text-gray-800">KES <?php echo number_format($order['total_amount'] - $order['shipping_amount'], 2); ?></span>
                                </div>
                                <div class="flex justify-between text-sm">
                                    <span class="text-gray-600">Shipping:</span>
                                    <span class="text-gray-800">KES <?php echo number_format($order['shipping_amount'], 2); ?></span>
                                </div>
                                <div class="flex justify-between font-semibold text-gray-800 border-t pt-2 mt-2">
                                    <span>Total:</span>
                                    <span>KES <?php echo number_format($order['total_amount'], 2); ?></span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Support Section -->
        <div class="mt-6 bg-blue-50 rounded-lg p-6">
            <div class="flex items-center">
                <i class="fas fa-headset text-blue-600 text-2xl mr-4"></i>
                <div>
                    <h4 class="font-semibold text-blue-800">Need Help?</h4>
                    <p class="text-blue-700">Our customer support team is here to help with any questions about your order.</p>
                    <a href="contact.php" class="text-blue-600 hover:text-blue-800 font-medium mt-2 inline-block">
                        Contact Support <i class="fas fa-arrow-right ml-1"></i>
                    </a>
                </div>
            </div>
        </div>
    <?php endif; ?>
</div>

<?php include 'footer.php'; ?>