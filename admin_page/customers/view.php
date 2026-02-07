<?php
$is_admin_page = true;
$page_title = "Customer Details";
include '../../config.php';
include '../../auth-config.php';
include '../../database.php';

requireAdminLogin('customers/');
validateAdminRole('manage_customers');

$database = new Database();
$conn = $database->getConnection();

// Get customer ID
if (!isset($_GET['id'])) {
    $_SESSION['error'] = 'Customer ID not specified.';
    header('Location: index.php');
    exit;
}

$customer_id = intval($_GET['id']);

// Get customer details
$query = "SELECT * FROM users WHERE id = :id";
$stmt = $conn->prepare($query);
$stmt->bindParam(':id', $customer_id);
$stmt->execute();
$customer = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$customer) {
    $_SESSION['error'] = 'Customer not found.';
    header('Location: index.php');
    exit;
}

// Get customer's order history
$query = "SELECT o.*, 
                 COUNT(oi.id) as item_count,
                 SUM(oi.quantity) as total_items
          FROM orders o 
          LEFT JOIN order_items oi ON o.id = oi.order_id 
          WHERE o.user_id = :user_id 
          GROUP BY o.id 
          ORDER BY o.created_at DESC";
$stmt = $conn->prepare($query);
$stmt->bindParam(':user_id', $customer_id);
$stmt->execute();
$orders = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get customer statistics
$stats_query = "SELECT 
                COUNT(*) as total_orders,
                COALESCE(SUM(total_amount), 0) as total_spent,
                COALESCE(AVG(total_amount), 0) as avg_order_value,
                MIN(created_at) as first_order_date,
                MAX(created_at) as last_order_date
                FROM orders 
                WHERE user_id = :user_id AND payment_status = 'paid'";
$stmt = $conn->prepare($stats_query);
$stmt->bindParam(':user_id', $customer_id);
$stmt->execute();
$customer_stats = $stmt->fetch(PDO::FETCH_ASSOC);

// Get favorite products
$favorites_query = "SELECT p.name, p.id, SUM(oi.quantity) as total_quantity, 
                           SUM(oi.total_price) as total_spent
                    FROM order_items oi
                    JOIN products p ON oi.product_id = p.id
                    JOIN orders o ON oi.order_id = o.id
                    WHERE o.user_id = :user_id AND o.payment_status = 'paid'
                    GROUP BY p.id
                    ORDER BY total_quantity DESC
                    LIMIT 5";
$stmt = $conn->prepare($favorites_query);
$stmt->bindParam(':user_id', $customer_id);
$stmt->execute();
$favorite_products = $stmt->fetchAll(PDO::FETCH_ASSOC);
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
            <h1 class="text-3xl font-bold text-gray-800">Customer Details</h1>
        </div>

        <!-- Messages -->
        <?php if (isset($_SESSION['error'])): ?>
            <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded mb-6">
                <?php echo $_SESSION['error'];
                unset($_SESSION['error']); ?>
            </div>
        <?php endif; ?>

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
            <!-- Customer Information -->
            <div class="lg:col-span-2 space-y-6">
                <!-- Customer Profile -->
                <div class="bg-white rounded-lg shadow-sm p-6">
                    <div class="flex items-center justify-between mb-6">
                        <div class="flex items-center space-x-4">
                            <div class="w-16 h-16 bg-gradient-to-br from-blue-400 to-blue-600 rounded-full flex items-center justify-center">
                                <span class="text-white text-xl font-bold">
                                    <?php echo strtoupper(substr($customer['first_name'], 0, 1) . substr($customer['last_name'], 0, 1)); ?>
                                </span>
                            </div>
                            <div>
                                <h2 class="text-2xl font-bold text-gray-800">
                                    <?php echo htmlspecialchars($customer['first_name'] . ' ' . $customer['last_name']); ?>
                                </h2>
                                <p class="text-gray-600">Customer ID: <?php echo $customer['id']; ?></p>
                            </div>
                        </div>
                        <div class="text-right">
                            <span class="inline-flex items-center px-3 py-1 rounded-full text-sm font-medium bg-green-100 text-green-800">
                                <i class="fas fa-user-check mr-1"></i> Active Customer
                            </span>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <div>
                            <h3 class="font-semibold text-gray-800 mb-4">Contact Information</h3>
                            <div class="space-y-3">
                                <div class="flex items-center">
                                    <i class="fas fa-envelope text-gray-400 w-6"></i>
                                    <span class="text-gray-700"><?php echo htmlspecialchars($customer['email']); ?></span>
                                </div>
                                <div class="flex items-center">
                                    <i class="fas fa-phone text-gray-400 w-6"></i>
                                    <span class="text-gray-700"><?php echo htmlspecialchars($customer['phone']); ?></span>
                                </div>
                                <div class="flex items-center">
                                    <i class="fas fa-calendar text-gray-400 w-6"></i>
                                    <span class="text-gray-700">Joined: <?php echo date('M j, Y', strtotime($customer['created_at'])); ?></span>
                                </div>
                            </div>
                        </div>

                        <div>
                            <h3 class="font-semibold text-gray-800 mb-4">Address Information</h3>
                            <div class="space-y-3">
                                <?php if ($customer['address']): ?>
                                    <div class="flex items-start">
                                        <i class="fas fa-map-marker-alt text-gray-400 w-6 mt-1"></i>
                                        <div>
                                            <p class="text-gray-700"><?php echo htmlspecialchars($customer['address']); ?></p>
                                            <p class="text-gray-600 text-sm">
                                                <?php
                                                $address_parts = [];
                                                if ($customer['city']) $address_parts[] = $customer['city'];
                                                if ($customer['state']) $address_parts[] = $customer['state'];
                                                if ($customer['zip_code']) $address_parts[] = $customer['zip_code'];
                                                if ($customer['country']) $address_parts[] = $customer['country'];
                                                echo htmlspecialchars(implode(', ', $address_parts));
                                                ?>
                                            </p>
                                        </div>
                                    </div>
                                <?php else: ?>
                                    <p class="text-gray-500 italic">No address information provided</p>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Customer Statistics -->
                <div class="bg-white rounded-lg shadow-sm p-6">
                    <h3 class="text-xl font-semibold text-gray-800 mb-4">Customer Statistics</h3>
                    <div class="grid grid-cols-2 md:grid-cols-4 gap-4">
                        <div class="text-center p-4 border border-gray-200 rounded-lg">
                            <p class="text-2xl font-bold text-blue-600"><?php echo $customer_stats['total_orders']; ?></p>
                            <p class="text-sm text-gray-600">Total Orders</p>
                        </div>
                        <div class="text-center p-4 border border-gray-200 rounded-lg">
                            <p class="text-2xl font-bold text-green-600"><?php echo getSetting($conn, 'currency', 'KES'); ?> <?php echo number_format($customer_stats['total_spent'], 2); ?></p>
                            <p class="text-sm text-gray-600">Total Spent</p>
                        </div>
                        <div class="text-center p-4 border border-gray-200 rounded-lg">
                            <p class="text-2xl font-bold text-purple-600"><?php echo getSetting($conn, 'currency', 'KES'); ?> <?php echo number_format($customer_stats['avg_order_value'], 2); ?></p>
                            <p class="text-sm text-gray-600">Avg. Order Value</p>
                        </div>
                        <div class="text-center p-4 border border-gray-200 rounded-lg">
                            <p class="text-2xl font-bold text-orange-600">
                                <?php
                                $days_since_last_order = $customer_stats['last_order_date'] ?
                                    floor((time() - strtotime($customer_stats['last_order_date'])) / (60 * 60 * 24)) :
                                    'N/A';
                                echo is_numeric($days_since_last_order) ? $days_since_last_order . ' days' : $days_since_last_order;
                                ?>
                            </p>
                            <p class="text-sm text-gray-600">Last Order</p>
                        </div>
                    </div>
                </div>

                <!-- Recent Orders -->
                <div class="bg-white rounded-lg shadow-sm p-6">
                    <div class="flex justify-between items-center mb-4">
                        <h3 class="text-xl font-semibold text-gray-800">Recent Orders</h3>
                        <span class="text-sm text-gray-600"><?php echo count($orders); ?> orders total</span>
                    </div>

                    <?php if (empty($orders)): ?>
                        <p class="text-gray-500 text-center py-4">No orders found for this customer.</p>
                    <?php else: ?>
                        <div class="overflow-x-auto">
                            <table class="w-full">
                                <thead class="bg-gray-50">
                                    <tr>
                                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Order</th>
                                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Date</th>
                                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Amount</th>
                                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Status</th>
                                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Payment</th>
                                    </tr>
                                </thead>
                                <tbody class="bg-white divide-y divide-gray-200">
                                    <?php foreach ($orders as $order): ?>
                                        <tr class="hover:bg-gray-50">
                                            <td class="px-4 py-3 whitespace-nowrap">
                                                <a href="../orders/view.php?id=<?php echo $order['id']; ?>" class="text-blue-600 hover:text-blue-900 font-semibold">
                                                    #<?php echo $order['order_number']; ?>
                                                </a>
                                                <p class="text-xs text-gray-500"><?php echo $order['item_count']; ?> items</p>
                                            </td>
                                            <td class="px-4 py-3 whitespace-nowrap text-sm text-gray-900">
                                                <?php echo date('M j, Y', strtotime($order['created_at'])); ?>
                                            </td>
                                            <td class="px-4 py-3 whitespace-nowrap text-sm font-semibold text-gray-900">
                                                <?php echo getSetting($conn, 'currency', 'KES'); ?> <?php echo number_format($order['total_amount'], 2); ?>
                                            </td>
                                            <td class="px-4 py-3 whitespace-nowrap">
                                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium 
                                                    <?php echo $order['status'] === 'delivered' ? 'bg-green-100 text-green-800' : ($order['status'] === 'shipped' ? 'bg-blue-100 text-blue-800' : ($order['status'] === 'processing' ? 'bg-yellow-100 text-yellow-800' :
                                                        'bg-gray-100 text-gray-800')); ?>">
                                                    <?php echo ucfirst($order['status']); ?>
                                                </span>
                                            </td>
                                            <td class="px-4 py-3 whitespace-nowrap">
                                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium 
                                                    <?php echo $order['payment_status'] === 'paid' ? 'bg-green-100 text-green-800' : ($order['payment_status'] === 'failed' ? 'bg-red-100 text-red-800' :
                                                        'bg-yellow-100 text-yellow-800'); ?>">
                                                    <?php echo ucfirst($order['payment_status']); ?>
                                                </span>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>

                        <?php if (count($orders) > 5): ?>
                            <div class="mt-4 text-center">
                                <a href="../orders/?search=<?php echo urlencode($customer['email']); ?>" class="text-blue-600 hover:text-blue-800 font-medium">
                                    View All Orders <i class="fas fa-arrow-right ml-1"></i>
                                </a>
                            </div>
                        <?php endif; ?>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Sidebar -->
            <div class="lg:col-span-1 space-y-6">
                <!-- Quick Actions -->
                <div class="bg-white rounded-lg shadow-sm p-6">
                    <h3 class="font-semibold text-gray-800 mb-4">Quick Actions</h3>
                    <div class="space-y-3">
                        <a href="mailto:<?php echo htmlspecialchars($customer['email']); ?>"
                            class="w-full bg-blue-600 text-white py-2 px-4 rounded-lg hover:bg-blue-700 transition-colors text-center block">
                            <i class="fas fa-envelope mr-2"></i>Send Email
                        </a>
                        <a href="../orders/?search=<?php echo urlencode($customer['email']); ?>"
                            class="w-full bg-green-600 text-white py-2 px-4 rounded-lg hover:bg-green-700 transition-colors text-center block">
                            <i class="fas fa-shopping-cart mr-2"></i>View All Orders
                        </a>
                        <button onclick="alert('Feature coming soon: Customer notes')"
                            class="w-full bg-gray-600 text-white py-2 px-4 rounded-lg hover:bg-gray-700 transition-colors text-center block">
                            <i class="fas fa-sticky-note mr-2"></i>Add Note
                        </button>
                    </div>
                </div>

                <!-- Favorite Products -->
                <div class="bg-white rounded-lg shadow-sm p-6">
                    <h3 class="font-semibold text-gray-800 mb-4">Favorite Products</h3>
                    <?php if (empty($favorite_products)): ?>
                        <p class="text-gray-500 text-sm">No purchase history available</p>
                    <?php else: ?>
                        <div class="space-y-3">
                            <?php foreach ($favorite_products as $product): ?>
                                <div class="flex items-center justify-between p-3 border border-gray-100 rounded-lg">
                                    <div>
                                        <p class="font-medium text-gray-800 text-sm"><?php echo htmlspecialchars($product['name']); ?></p>
                                        <p class="text-xs text-gray-600"><?php echo $product['total_quantity']; ?> purchased</p>
                                    </div>
                                    <div class="text-right">
                                        <p class="text-sm font-semibold text-gray-800">
                                            <?php echo getSetting($conn, 'currency', 'KES'); ?> <?php echo number_format($product['total_spent'], 2); ?>
                                        </p>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>

                <!-- Customer Timeline -->
                <div class="bg-white rounded-lg shadow-sm p-6">
                    <h3 class="font-semibold text-gray-800 mb-4">Customer Timeline</h3>
                    <div class="space-y-4">
                        <div class="flex items-start space-x-3">
                            <div class="w-2 h-2 bg-green-500 rounded-full mt-2"></div>
                            <div>
                                <p class="text-sm font-medium text-gray-800">Account Created</p>
                                <p class="text-xs text-gray-500"><?php echo date('M j, Y g:i A', strtotime($customer['created_at'])); ?></p>
                            </div>
                        </div>

                        <?php if ($customer_stats['first_order_date']): ?>
                            <div class="flex items-start space-x-3">
                                <div class="w-2 h-2 bg-blue-500 rounded-full mt-2"></div>
                                <div>
                                    <p class="text-sm font-medium text-gray-800">First Order</p>
                                    <p class="text-xs text-gray-500"><?php echo date('M j, Y', strtotime($customer_stats['first_order_date'])); ?></p>
                                </div>
                            </div>
                        <?php endif; ?>

                        <?php if ($customer_stats['last_order_date']): ?>
                            <div class="flex items-start space-x-3">
                                <div class="w-2 h-2 bg-purple-500 rounded-full mt-2"></div>
                                <div>
                                    <p class="text-sm font-medium text-gray-800">Last Order</p>
                                    <p class="text-xs text-gray-500"><?php echo date('M j, Y', strtotime($customer_stats['last_order_date'])); ?></p>
                                </div>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Customer Notes -->
                <div class="bg-white rounded-lg shadow-sm p-6">
                    <h3 class="font-semibold text-gray-800 mb-4">Customer Notes</h3>
                    <p class="text-gray-500 text-sm italic">No notes added yet.</p>
                    <button onclick="alert('Feature coming soon: Add customer notes')"
                        class="w-full mt-3 bg-gray-100 text-gray-700 py-2 px-4 rounded-lg hover:bg-gray-200 transition-colors text-center text-sm">
                        <i class="fas fa-plus mr-1"></i> Add Note
                    </button>
                </div>
            </div>
        </div>
    </div>

    <script>
        // Add any JavaScript functionality here if needed
        document.addEventListener('DOMContentLoaded', function() {
            // Example: Add confirmation for sensitive actions
            const sensitiveButtons = document.querySelectorAll('button[onclick*="coming soon"]');
            sensitiveButtons.forEach(button => {
                button.addEventListener('click', function(e) {
                    if (!confirm('This feature is coming soon. Continue?')) {
                        e.preventDefault();
                    }
                });
            });
        });
    </script>
</body>

</html>