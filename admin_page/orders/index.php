<?php
$is_admin_page = true;
$page_title = "Manage Orders";
include '../../config.php';
include '../../auth-config.php';
include '../../database.php';

requireAdminLogin('orders/');
validateAdminRole();

$database = new Database();
$conn = $database->getConnection();

// Handle status updates
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_status'])) {
    require_csrf();
    $order_id = intval($_POST['order_id']);
    $new_status = $_POST['status'];

    if (updateOrderStatus($conn, $order_id, $new_status)) {
        $_SESSION['success'] = 'Order status updated successfully!';
        logAdminAction($conn, 'order_status_update', "Updated order #$order_id to $new_status");
    } else {
        $_SESSION['error'] = 'Failed to update order status.';
    }

    header('Location: index.php');
    exit;
}

// Get all orders with pagination
$page = isset($_GET['page']) ? max(1, intval($_GET['page'])) : 1;
$limit = ITEMS_PER_PAGE;
$offset = ($page - 1) * $limit;

$status_filter = $_GET['status'] ?? null;
$source_filter = $_GET['source'] ?? null;

$orders = getAllOrders($conn, $limit, $offset, $status_filter, $source_filter);

// Get total count for pagination
$count_query = "SELECT COUNT(*) as total FROM orders WHERE 1=1";
$params = [];

if ($status_filter) {
    $count_query .= " AND status = :status";
    $params[':status'] = $status_filter;
}

if ($source_filter) {
    $count_query .= " AND source = :source";
    $params[':source'] = $source_filter;
}

$stmt = $conn->prepare($count_query);
foreach ($params as $key => $value) {
    $stmt->bindValue($key, $value);
}
$stmt->execute();
$total_orders = $stmt->fetch(PDO::FETCH_ASSOC)['total'];
$total_pages = ceil($total_orders / $limit);
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $page_title; ?> - <?php echo SITE_NAME; ?></title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        .source-badge-online {
            background-color: #dbeafe;
            color: #1e40af;
        }

        .source-badge-pos {
            background-color: #f3e8ff;
            color: #6b21a8;
        }

        .status-badge-pending {
            background-color: #fef3c7;
            color: #92400e;
        }

        .status-badge-confirmed {
            background-color: #dbeafe;
            color: #1e40af;
        }

        .status-badge-processing {
            background-color: #fef3c7;
            color: #92400e;
        }

        .status-badge-shipped {
            background-color: #dbeafe;
            color: #1e40af;
        }

        .status-badge-delivered {
            background-color: #d1fae5;
            color: #065f46;
        }

        .status-badge-cancelled {
            background-color: #fee2e2;
            color: #991b1b;
        }

        .payment-badge-paid {
            background-color: #d1fae5;
            color: #065f46;
        }

        .payment-badge-pending {
            background-color: #fef3c7;
            color: #92400e;
        }

        .payment-badge-failed {
            background-color: #fee2e2;
            color: #991b1b;
        }
    </style>
</head>

<body class="bg-gray-100">
    <?php include '../header.php'; ?>

    <div class="container mx-auto px-4 py-8">
        <div class="flex justify-between items-center mb-6">
            <h1 class="text-3xl font-bold text-gray-800">Manage Orders</h1>
            <div class="flex space-x-4">
                <!-- Source Filter -->
                <select id="sourceFilter" class="border border-gray-300 rounded px-3 py-2 focus:outline-none focus:ring-2 focus:ring-blue-500">
                    <option value="">All Sources</option>
                    <option value="online" <?php echo $source_filter === 'online' ? 'selected' : ''; ?>>Online Orders</option>
                    <option value="pos" <?php echo $source_filter === 'pos' ? 'selected' : ''; ?>>POS Orders</option>
                </select>

                <!-- Status Filter -->
                <select id="statusFilter" class="border border-gray-300 rounded px-3 py-2 focus:outline-none focus:ring-2 focus:ring-blue-500">
                    <option value="">All Statuses</option>
                    <option value="pending" <?php echo $status_filter === 'pending' ? 'selected' : ''; ?>>Pending</option>
                    <option value="confirmed" <?php echo $status_filter === 'confirmed' ? 'selected' : ''; ?>>Confirmed</option>
                    <option value="processing" <?php echo $status_filter === 'processing' ? 'selected' : ''; ?>>Processing</option>
                    <option value="shipped" <?php echo $status_filter === 'shipped' ? 'selected' : ''; ?>>Shipped</option>
                    <option value="delivered" <?php echo $status_filter === 'delivered' ? 'selected' : ''; ?>>Delivered</option>
                    <option value="cancelled" <?php echo $status_filter === 'cancelled' ? 'selected' : ''; ?>>Cancelled</option>
                </select>
            </div>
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

        <!-- Orders Table -->
        <div class="bg-white rounded-lg shadow-sm overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Order</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Source</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Customer</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Date</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Amount</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Status</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Payment</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="bg-white divide-y divide-gray-200">
                        <?php if (empty($orders)): ?>
                            <tr>
                                <td colspan="8" class="px-6 py-4 text-center text-gray-500">No orders found.</td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($orders as $order): ?>
                                <tr class="hover:bg-gray-50 transition-colors duration-150">
                                    <td class="px-6 py-4 whitespace-nowrap">
                                        <div class="font-semibold <?php echo $order['source'] === 'pos' ? 'text-blue-600' : 'text-blue-600'; ?>">
                                            #<?php echo htmlspecialchars($order['id']); ?>
                                        </div>
                                        <div class="text-sm text-gray-500"><?php echo $order['item_count']; ?> items</div>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap">
                                        <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-medium source-badge-<?php echo $order['source']; ?>">
                                            <?php echo strtoupper($order['source']); ?>
                                            <?php if ($order['source'] === 'pos'): ?>
                                                <i class="fas fa-cash-register ml-1"></i>
                                            <?php else: ?>
                                                <i class="fas fa-shopping-cart ml-1"></i>
                                            <?php endif; ?>
                                        </span>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap">
                                        <?php if ($order['user_id']): ?>
                                            <div class="font-medium text-gray-900"><?php echo htmlspecialchars($order['first_name'] . ' ' . $order['last_name']); ?></div>
                                            <div class="text-sm text-gray-500"><?php echo htmlspecialchars($order['email']); ?></div>
                                        <?php else: ?>
                                            <?php
                                            $shipping_address = json_decode($order['shipping_address'], true);
                                            $customer_name = isset($shipping_address['first_name']) ?
                                                htmlspecialchars($shipping_address['first_name'] . ' ' . $shipping_address['last_name']) : 'Walk-in Customer';
                                            $customer_email = isset($shipping_address['email']) ?
                                                htmlspecialchars($shipping_address['email']) : 'No email';
                                            ?>
                                            <div class="font-medium text-gray-900"><?php echo $customer_name; ?></div>
                                            <div class="text-sm text-gray-500"><?php echo $customer_email; ?></div>
                                        <?php endif; ?>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                                        <?php echo date('M j, Y', strtotime($order['created_at'])); ?>
                                        <div class="text-xs text-gray-400">
                                            <?php echo date('g:i A', strtotime($order['created_at'])); ?>
                                        </div>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap">
                                        <div class="text-sm font-semibold text-gray-900">
                                            KES <?php echo number_format($order['total_amount'], 2); ?>
                                        </div>
                                        <?php if ($order['source'] === 'pos'): ?>
                                            <div class="text-xs text-gray-500">In-store</div>
                                        <?php endif; ?>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap">
                                        <?php if ($order['source'] === 'pos' && in_array($order['status'], ['delivered'])): ?>
                                            <!-- POS orders delivered are completed -->
                                            <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-medium status-badge-delivered">
                                                Completed
                                            </span>
                                        <?php else: ?>
                                            <form method="POST" class="inline">
                <?php echo csrf_field(); ?>
                                                <input type="hidden" name="order_id" value="<?php echo $order['id']; ?>">
                                                <select name="status" onchange="this.form.submit()"
                                                    class="text-sm border rounded px-3 py-1 focus:outline-none focus:ring-2 focus:ring-blue-500 
                                                    <?php echo 'status-badge-' . $order['status']; ?>
                                                    <?php echo $order['source'] === 'pos' && $order['status'] === 'delivered' ? 'cursor-not-allowed' : ''; ?>"
                                                    <?php echo ($order['source'] === 'pos' && $order['status'] === 'delivered') ? 'disabled' : ''; ?>>
                                                    <?php if ($order['source'] === 'pos'): ?>
                                                        <!-- POS orders have simplified status options -->
                                                        <option value="pending" <?php echo $order['status'] === 'pending' ? 'selected' : ''; ?>>Pending</option>
                                                        <option value="confirmed" <?php echo $order['status'] === 'confirmed' ? 'selected' : ''; ?>>Confirmed</option>
                                                        <option value="delivered" <?php echo $order['status'] === 'delivered' ? 'selected' : ''; ?>>Completed</option>
                                                        <option value="cancelled" <?php echo $order['status'] === 'cancelled' ? 'selected' : ''; ?>>Cancelled</option>
                                                    <?php else: ?>
                                                        <!-- Online orders have full status options -->
                                                        <option value="pending" <?php echo $order['status'] === 'pending' ? 'selected' : ''; ?>>Pending</option>
                                                        <option value="confirmed" <?php echo $order['status'] === 'confirmed' ? 'selected' : ''; ?>>Confirmed</option>
                                                        <option value="processing" <?php echo $order['status'] === 'processing' ? 'selected' : ''; ?>>Processing</option>
                                                        <option value="shipped" <?php echo $order['status'] === 'shipped' ? 'selected' : ''; ?>>Shipped</option>
                                                        <option value="delivered" <?php echo $order['status'] === 'delivered' ? 'selected' : ''; ?>>Delivered</option>
                                                        <option value="cancelled" <?php echo $order['status'] === 'cancelled' ? 'selected' : ''; ?>>Cancelled</option>
                                                    <?php endif; ?>
                                                </select>
                                                <input type="hidden" name="update_status" value="1">
                                            </form>
                                        <?php endif; ?>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap">
                                        <?php if ($order['source'] === 'pos' && ($order['payment_method'] == 'cash' || $order['payment_method'] == 'card')): ?>
                                            <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-medium payment-badge-paid">
                                                <?php echo ucfirst($order['payment_method'] ?? 'cash'); ?>
                                                <?php if ($order['payment_method'] == 'cash'): ?>
                                                    <i class="fas fa-money-bill-wave ml-1"></i>
                                                <?php else: ?>
                                                    <i class="fas fa-credit-card ml-1"></i>
                                                <?php endif; ?>
                                            </span>
                                        <?php else: ?>
                                            <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-medium payment-badge-<?php echo $order['payment_status']; ?>">
                                                <?php echo ucfirst($order['payment_status']); ?>
                                                <?php if ($order['payment_status'] === 'paid'): ?>
                                                    <i class="fas fa-check-circle ml-1"></i>
                                                <?php elseif ($order['payment_status'] === 'failed'): ?>
                                                    <i class="fas fa-times-circle ml-1"></i>
                                                <?php else: ?>
                                                    <i class="fas fa-clock ml-1"></i>
                                                <?php endif; ?>
                                            </span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm font-medium">
                                        <div class="flex space-x-3">
                                            <a href="view.php?id=<?php echo $order['id']; ?>"
                                                class="text-blue-600 hover:text-blue-900 transition-colors duration-150"
                                                title="View Order Details">
                                                <i class="fas fa-eye"></i>
                                            </a>
                                            <?php if ($order['source'] === 'online'): ?>
                                                <a href="../../track-order.php?tracking_id=<?php echo $order['id']; ?>"
                                                    target="_blank"
                                                    class="text-green-600 hover:text-green-900 transition-colors duration-150"
                                                    title="Track Order">
                                                    <i class="fas fa-shipping-fast"></i>
                                                </a>
                                            <?php endif; ?>
                                            <?php if ($order['source'] === 'pos'): ?>
                                                <span class="text-gray-300 cursor-not-allowed" title="Not applicable for POS orders">
                                                    <i class="fas fa-receipt"></i>
                                                </span>
                                            <?php endif; ?>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Pagination -->
        <?php if ($total_pages > 1): ?>
            <div class="mt-6 flex justify-center">
                <nav class="flex items-center space-x-2">
                    <?php if ($page > 1): ?>
                        <a href="?page=<?php echo $page - 1; ?><?php echo $status_filter ? '&status=' . $status_filter : ''; ?><?php echo $source_filter ? '&source=' . $source_filter : ''; ?>"
                            class="px-4 py-2 border border-gray-300 rounded-md text-sm font-medium text-gray-500 bg-white hover:bg-gray-50 hover:text-gray-700 transition-colors duration-150">
                            <i class="fas fa-chevron-left mr-1"></i> Previous
                        </a>
                    <?php endif; ?>

                    <?php
                    // Calculate page range for pagination
                    $start_page = max(1, $page - 2);
                    $end_page = min($total_pages, $page + 2);

                    if ($start_page > 1): ?>
                        <a href="?page=1<?php echo $status_filter ? '&status=' . $status_filter : ''; ?><?php echo $source_filter ? '&source=' . $source_filter : ''; ?>"
                            class="px-4 py-2 border border-gray-300 rounded-md text-sm font-medium text-gray-500 bg-white hover:bg-gray-50">
                            1
                        </a>
                        <?php if ($start_page > 2): ?>
                            <span class="px-4 py-2 text-gray-500">...</span>
                        <?php endif; ?>
                    <?php endif; ?>

                    <?php for ($i = $start_page; $i <= $end_page; $i++): ?>
                        <a href="?page=<?php echo $i; ?><?php echo $status_filter ? '&status=' . $status_filter : ''; ?><?php echo $source_filter ? '&source=' . $source_filter : ''; ?>"
                            class="px-4 py-2 border border-gray-300 rounded-md text-sm font-medium <?php echo $i == $page ? 'bg-blue-600 text-white border-blue-600' : 'text-gray-500 bg-white hover:bg-gray-50'; ?>">
                            <?php echo $i; ?>
                        </a>
                    <?php endfor; ?>

                    <?php if ($end_page < $total_pages): ?>
                        <?php if ($end_page < $total_pages - 1): ?>
                            <span class="px-4 py-2 text-gray-500">...</span>
                        <?php endif; ?>
                        <a href="?page=<?php echo $total_pages; ?><?php echo $status_filter ? '&status=' . $status_filter : ''; ?><?php echo $source_filter ? '&source=' . $source_filter : ''; ?>"
                            class="px-4 py-2 border border-gray-300 rounded-md text-sm font-medium text-gray-500 bg-white hover:bg-gray-50">
                            <?php echo $total_pages; ?>
                        </a>
                    <?php endif; ?>

                    <?php if ($page < $total_pages): ?>
                        <a href="?page=<?php echo $page + 1; ?><?php echo $status_filter ? '&status=' . $status_filter : ''; ?><?php echo $source_filter ? '&source=' . $source_filter : ''; ?>"
                            class="px-4 py-2 border border-gray-300 rounded-md text-sm font-medium text-gray-500 bg-white hover:bg-gray-50 hover:text-gray-700 transition-colors duration-150">
                            Next <i class="fas fa-chevron-right ml-1"></i>
                        </a>
                    <?php endif; ?>
                </nav>
            </div>
        <?php endif; ?>
    </div>

    <script>
        // JavaScript for filter handling
        document.getElementById('sourceFilter').addEventListener('change', function() {
            const source = this.value;
            const status = document.getElementById('statusFilter').value;
            let url = 'index.php?';

            if (source) url += 'source=' + source;
            if (status) {
                if (source) url += '&';
                url += 'status=' + status;
            }

            window.location.href = url;
        });

        document.getElementById('statusFilter').addEventListener('change', function() {
            const status = this.value;
            const source = document.getElementById('sourceFilter').value;
            let url = 'index.php?';

            if (status) url += 'status=' + status;
            if (source) {
                if (status) url += '&';
                url += 'source=' + source;
            }

            window.location.href = url;
        });

        // Function to clear all filters
        function clearFilters() {
            window.location.href = 'index.php';
        }
    </script>
</body>

</html>