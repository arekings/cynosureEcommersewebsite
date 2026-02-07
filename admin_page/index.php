<?php
$is_admin_page = true;
$page_title = "Admin Dashboard";
include '../config.php';
include '../auth-config.php';
include '../database.php';

// Require admin login
requireAdminLogin();

$database = new Database();
$conn = $database->getConnection();

// Get admin stats
$stats = getAdminStats($conn);

// FIXED: Get low stock threshold using the auth-config.php getSetting() function
$low_stock_threshold = getSetting($conn, 'low_stock_threshold', 10);

// Get low stock products
$low_stock_query = "SELECT * FROM products WHERE stock_quantity <= :threshold AND in_stock = 1 ORDER BY stock_quantity ASC LIMIT 5";
$stmt = $conn->prepare($low_stock_query);
$stmt->bindParam(':threshold', $low_stock_threshold);
$stmt->execute();
$stats['low_stock'] = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get top selling products
$top_products_query = "
    SELECT p.id, p.name, p.price,
           (SELECT pi.image_url FROM product_images pi WHERE pi.product_id = p.id AND pi.is_primary = 1 LIMIT 1) as image_url,
           SUM(oi.quantity) as total_sold,
           SUM(oi.total_price) as total_revenue
    FROM products p
    LEFT JOIN order_items oi ON p.id = oi.product_id
    LEFT JOIN orders o ON oi.order_id = o.id 
    WHERE o.payment_status = 'paid'
    GROUP BY p.id
    ORDER BY total_sold DESC
    LIMIT 5
";
$stmt = $conn->prepare($top_products_query);
$stmt->execute();
$stats['top_products'] = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get revenue by month (last 6 months)
$revenue_by_month_query = "
    SELECT 
        DATE_FORMAT(o.created_at, '%Y-%m') as month,
        SUM(o.total_amount) as revenue,
        COUNT(o.id) as order_count
    FROM orders o
    WHERE o.payment_status = 'paid'
        AND o.created_at >= DATE_SUB(NOW(), INTERVAL 6 MONTH)
    GROUP BY DATE_FORMAT(o.created_at, '%Y-%m')
    ORDER BY month DESC
    LIMIT 6
";
$stmt = $conn->prepare($revenue_by_month_query);
$stmt->execute();
$revenue_by_month = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Prepare data for charts
$months = [];
$revenues = [];
$order_counts = [];

foreach (array_reverse($revenue_by_month) as $row) {
    $months[] = date('M Y', strtotime($row['month'] . '-01'));
    $revenues[] = (float)$row['revenue'];
    $order_counts[] = (int)$row['order_count'];
}

// Get order status distribution
$order_status_query = "
    SELECT 
        status,
        COUNT(*) as count,
        SUM(total_amount) as total_amount
    FROM orders 
    WHERE payment_status = 'paid'
    GROUP BY status
    ORDER BY count DESC
";
$stmt = $conn->prepare($order_status_query);
$stmt->execute();
$order_status_stats = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get today's stats
$today = date('Y-m-d');
$today_stats_query = "
    SELECT 
        COUNT(*) as orders_today,
        SUM(CASE WHEN payment_status = 'paid' THEN total_amount ELSE 0 END) as revenue_today
    FROM orders 
    WHERE DATE(created_at) = :today
";
$stmt = $conn->prepare($today_stats_query);
$stmt->bindParam(':today', $today);
$stmt->execute();
$today_stats = $stmt->fetch(PDO::FETCH_ASSOC);

// Get recent activities
$recent_activities_query = "
    SELECT 
        al.action,
        al.description,
        al.created_at,
        a.username as admin_name
    FROM admin_logs al
    LEFT JOIN admins a ON al.admin_id = a.id
    ORDER BY al.created_at DESC
    LIMIT 10
";
$stmt = $conn->prepare($recent_activities_query);
$stmt->execute();
$recent_activities = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get pending orders count
$pending_orders_query = "SELECT COUNT(*) as pending_count FROM orders WHERE status = 'pending' AND payment_status = 'paid'";
$stmt = $conn->prepare($pending_orders_query);
$stmt->execute();
$pending_stats = $stmt->fetch(PDO::FETCH_ASSOC);
$stats['pending_orders'] = $pending_stats['pending_count'] ?? 0;

// Get in-stock products count
$in_stock_query = "SELECT COUNT(*) as in_stock_count FROM products WHERE in_stock = 1";
$stmt = $conn->prepare($in_stock_query);
$stmt->execute();
$in_stock_stats = $stmt->fetch(PDO::FETCH_ASSOC);
$stats['in_stock'] = $in_stock_stats['in_stock_count'] ?? 0;

// Log admin access
logAdminAction($conn, 'dashboard_access', 'Accessed admin dashboard');
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $page_title; ?> - <?php echo SITE_NAME; ?></title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <!-- Chart.js -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
</head>

<body class="bg-gray-50">

    <!-- Include the admin header component -->
    <?php include 'header.php'; ?>

    <div class="container mx-auto px-4 py-6">
        <!-- Messages -->
        <?php if (isset($_SESSION['success'])): ?>
            <div class="bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded-lg mb-6 flex items-center">
                <i class="fas fa-check-circle mr-2"></i>
                <?php echo $_SESSION['success'];
                unset($_SESSION['success']); ?>
            </div>
        <?php endif; ?>

        <?php if (isset($_SESSION['error'])): ?>
            <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded-lg mb-6 flex items-center">
                <i class="fas fa-exclamation-circle mr-2"></i>
                <?php echo $_SESSION['error'];
                unset($_SESSION['error']); ?>
            </div>
        <?php endif; ?>

        <!-- Page Header -->
        <div class="mb-8">
            <div class="flex flex-col md:flex-row md:items-center justify-between">
                <div>
                    <h1 class="text-2xl md:text-3xl font-bold text-gray-800">Dashboard Overview</h1>
                    <p class="text-gray-600 mt-1">Welcome back, <?php echo $_SESSION['admin']['username']; ?>!</p>
                </div>
                <div class="mt-4 md:mt-0 flex flex-wrap gap-2">
                    <span class="inline-flex items-center px-3 py-1.5 rounded-full text-sm font-medium bg-blue-100 text-blue-800">
                        <i class="fas fa-calendar-day mr-1.5"></i>
                        <?php echo date('M j, Y'); ?>
                    </span>
                    <?php if ($today_stats['orders_today'] ?? 0 > 0): ?>
                        <span class="inline-flex items-center px-3 py-1.5 rounded-full text-sm font-medium bg-green-100 text-green-800">
                            <i class="fas fa-shopping-cart mr-1.5"></i>
                            <?php echo $today_stats['orders_today']; ?> Orders Today
                        </span>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <!-- Stats Grid -->
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 mb-8">
            <!-- Total Revenue -->
            <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-5 hover:shadow-md transition-shadow">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-sm text-gray-500 font-medium mb-1">Total Revenue</p>
                        <p class="text-2xl font-bold text-gray-800">KES <?php echo number_format($stats['total_revenue'], 2); ?></p>
                        <div class="flex items-center mt-2">
                            <span class="text-xs px-2 py-1 bg-green-100 text-green-800 rounded-full">
                                All Time
                            </span>
                        </div>
                    </div>
                    <div class="p-3 bg-gradient-to-br from-green-500 to-green-600 rounded-xl">
                        <i class="fas fa-money-bill-wave text-white text-lg"></i>
                    </div>
                </div>
            </div>

            <!-- Total Orders -->
            <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-5 hover:shadow-md transition-shadow">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-sm text-gray-500 font-medium mb-1">Total Orders</p>
                        <p class="text-2xl font-bold text-gray-800"><?php echo $stats['total_orders']; ?></p>
                        <div class="flex items-center mt-2">
                            <span class="text-xs px-2 py-1 bg-blue-100 text-blue-800 rounded-full">
                                <?php echo $stats['pending_orders']; ?> Pending
                            </span>
                        </div>
                    </div>
                    <div class="p-3 bg-gradient-to-br from-blue-500 to-blue-600 rounded-xl">
                        <i class="fas fa-shopping-bag text-white text-lg"></i>
                    </div>
                </div>
            </div>

            <!-- Total Customers -->
            <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-5 hover:shadow-md transition-shadow">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-sm text-gray-500 font-medium mb-1">Total Customers</p>
                        <p class="text-2xl font-bold text-gray-800"><?php echo $stats['total_customers']; ?></p>
                        <div class="flex items-center mt-2">
                            <span class="text-xs px-2 py-1 bg-purple-100 text-purple-800 rounded-full">
                                Registered Users
                            </span>
                        </div>
                    </div>
                    <div class="p-3 bg-gradient-to-br from-purple-500 to-purple-600 rounded-xl">
                        <i class="fas fa-users text-white text-lg"></i>
                    </div>
                </div>
            </div>

            <!-- Total Products -->
            <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-5 hover:shadow-md transition-shadow">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-sm text-gray-500 font-medium mb-1">Total Products</p>
                        <p class="text-2xl font-bold text-gray-800"><?php echo $stats['total_products']; ?></p>
                        <div class="flex items-center mt-2">
                            <span class="text-xs px-2 py-1 bg-orange-100 text-orange-800 rounded-full">
                                <?php echo $stats['in_stock']; ?> In Stock
                            </span>
                        </div>
                    </div>
                    <div class="p-3 bg-gradient-to-br from-orange-500 to-orange-600 rounded-xl">
                        <i class="fas fa-box text-white text-lg"></i>
                    </div>
                </div>
            </div>
        </div>

        <!-- Charts Section -->
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-6 mb-8">
            <!-- Revenue Chart -->
            <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-5">
                <div class="flex justify-between items-center mb-6">
                    <div>
                        <h2 class="text-lg font-semibold text-gray-800 flex items-center">
                            <i class="fas fa-chart-line mr-2 text-blue-500"></i>Revenue Trend
                        </h2>
                        <p class="text-sm text-gray-500 mt-1">Last 6 months performance</p>
                    </div>
                    <span class="text-xs font-medium text-gray-500 bg-gray-100 px-2.5 py-1 rounded-full">
                        KES
                    </span>
                </div>
                <div class="h-64">
                    <canvas id="revenueChart"></canvas>
                </div>
            </div>

            <!-- Order Status Distribution -->
            <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-5">
                <div class="mb-6">
                    <h2 class="text-lg font-semibold text-gray-800 flex items-center">
                        <i class="fas fa-chart-pie mr-2 text-purple-500"></i>Order Status
                    </h2>
                    <p class="text-sm text-gray-500 mt-1">Distribution by status</p>
                </div>
                <div class="h-64">
                    <canvas id="orderStatusChart"></canvas>
                </div>
            </div>
        </div>

        <!-- Three Column Section -->
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6 mb-8">
            <!-- Top Products -->
            <div class="bg-white rounded-xl shadow-sm border border-gray-200">
                <div class="p-5 border-b border-gray-200">
                    <div class="flex items-center justify-between">
                        <h2 class="font-semibold text-gray-800 flex items-center">
                            <i class="fas fa-star mr-2 text-yellow-500"></i>Top Products
                        </h2>
                        <span class="text-xs font-medium text-gray-500 bg-gray-100 px-2.5 py-1 rounded-full">
                            Top 5
                        </span>
                    </div>
                </div>
                <div class="p-5">
                    <?php if (!empty($stats['top_products'])): ?>
                        <div class="space-y-4">
                            <?php foreach ($stats['top_products'] as $index => $product): ?>
                                <div class="flex items-center p-3 hover:bg-gray-50 rounded-lg transition-colors">
                                    <div class="flex-shrink-0 mr-3">
                                        <div class="w-10 h-10 rounded-lg bg-gradient-to-br <?php echo $index === 0 ? 'from-yellow-500 to-yellow-600' : 'from-blue-500 to-blue-600'; ?> flex items-center justify-center text-white font-bold">
                                            <?php echo $index + 1; ?>
                                        </div>
                                    </div>
                                    <div class="flex-grow min-w-0">
                                        <p class="font-medium text-gray-800 truncate"><?php echo htmlspecialchars($product['name']); ?></p>
                                        <div class="flex items-center mt-1">
                                            <span class="text-xs text-gray-500">KES <?php echo number_format($product['price'], 2); ?></span>
                                            <span class="mx-2 text-gray-300">•</span>
                                            <span class="text-xs font-medium text-blue-600"><?php echo $product['total_sold'] ?? 0; ?> sold</span>
                                        </div>
                                    </div>
                                    <div class="flex-shrink-0 ml-3">
                                        <span class="text-sm font-semibold text-green-600">
                                            KES <?php echo number_format($product['total_revenue'] ?? 0, 2); ?>
                                        </span>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                        <div class="mt-5 pt-4 border-t border-gray-100 text-center">
                            <a href="products/" class="text-sm font-medium text-blue-600 hover:text-blue-800 inline-flex items-center">
                                View All Products
                                <i class="fas fa-arrow-right ml-2 text-xs"></i>
                            </a>
                        </div>
                    <?php else: ?>
                        <div class="text-center py-8">
                            <div class="w-12 h-12 mx-auto bg-gray-100 rounded-full flex items-center justify-center mb-3">
                                <i class="fas fa-chart-bar text-gray-400"></i>
                            </div>
                            <p class="text-gray-500">No sales data available</p>
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Recent Activities -->
            <div class="bg-white rounded-xl shadow-sm border border-gray-200">
                <div class="p-5 border-b border-gray-200">
                    <div class="flex items-center justify-between">
                        <h2 class="font-semibold text-gray-800 flex items-center">
                            <i class="fas fa-history mr-2 text-gray-500"></i>Recent Activities
                        </h2>
                        <span class="text-xs font-medium text-gray-500 bg-gray-100 px-2.5 py-1 rounded-full">
                            Latest
                        </span>
                    </div>
                </div>
                <div class="p-5">
                    <?php if (!empty($recent_activities)): ?>
                        <div class="space-y-4 max-h-72 overflow-y-auto pr-2">
                            <?php foreach ($recent_activities as $activity): ?>
                                <div class="flex items-start space-x-3">
                                    <div class="flex-shrink-0 mt-1">
                                        <div class="w-8 h-8 rounded-full bg-blue-100 flex items-center justify-center">
                                            <i class="fas fa-user text-blue-600 text-xs"></i>
                                        </div>
                                    </div>
                                    <div class="flex-grow min-w-0">
                                        <p class="text-sm font-medium text-gray-800">
                                            <?php echo htmlspecialchars($activity['admin_name'] ?? 'System'); ?>
                                            <span class="text-gray-400 mx-1">•</span>
                                            <span class="text-xs text-gray-500"><?php echo date('g:i A', strtotime($activity['created_at'])); ?></span>
                                        </p>
                                        <p class="text-xs text-gray-600 mt-1"><?php echo htmlspecialchars($activity['description']); ?></p>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                        <div class="mt-5 pt-4 border-t border-gray-100 text-center">
                            <a href="logs/" class="text-sm font-medium text-blue-600 hover:text-blue-800 inline-flex items-center">
                                View Activity Logs
                                <i class="fas fa-arrow-right ml-2 text-xs"></i>
                            </a>
                        </div>
                    <?php else: ?>
                        <div class="text-center py-8">
                            <div class="w-12 h-12 mx-auto bg-gray-100 rounded-full flex items-center justify-center mb-3">
                                <i class="fas fa-history text-gray-400"></i>
                            </div>
                            <p class="text-gray-500">No recent activities</p>
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Low Stock Alert -->
            <div class="bg-white rounded-xl shadow-sm border border-gray-200">
                <div class="p-5 border-b border-gray-200">
                    <div class="flex items-center justify-between">
                        <h2 class="font-semibold text-gray-800 flex items-center">
                            <i class="fas fa-exclamation-triangle mr-2 <?php echo !empty($stats['low_stock']) ? 'text-red-500' : 'text-green-500'; ?>"></i>
                            Stock Alerts
                        </h2>
                        <?php if (!empty($stats['low_stock'])): ?>
                            <span class="text-xs font-medium text-red-600 bg-red-100 px-2.5 py-1 rounded-full">
                                <?php echo count($stats['low_stock']); ?> Alert<?php echo count($stats['low_stock']) > 1 ? 's' : ''; ?>
                            </span>
                        <?php endif; ?>
                    </div>
                </div>
                <div class="p-5">
                    <?php if (!empty($stats['low_stock'])): ?>
                        <div class="space-y-4">
                            <?php foreach ($stats['low_stock'] as $product): ?>
                                <?php
                                $percentage = ($product['stock_quantity'] / $low_stock_threshold) * 100;
                                $barColor = $percentage <= 20 ? 'bg-red-500' : ($percentage <= 50 ? 'bg-yellow-500' : 'bg-orange-500');
                                ?>
                                <div class="p-3 border border-gray-100 rounded-lg hover:bg-red-50 transition-colors">
                                    <div class="flex justify-between items-center mb-2">
                                        <p class="font-medium text-gray-800 truncate"><?php echo htmlspecialchars($product['name']); ?></p>
                                        <span class="text-xs font-medium text-red-600"><?php echo $product['stock_quantity']; ?> left</span>
                                    </div>
                                    <div class="w-full bg-gray-200 rounded-full h-1.5 mb-1">
                                        <div class="h-1.5 rounded-full <?php echo $barColor; ?>" style="width: <?php echo min($percentage, 100); ?>%"></div>
                                    </div>
                                    <div class="flex justify-between text-xs text-gray-500">
                                        <span>Stock Level</span>
                                        <span>Threshold: <?php echo $low_stock_threshold; ?></span>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                        <div class="mt-5 pt-4 border-t border-gray-100 text-center">
                            <a href="products/" class="text-sm font-medium text-blue-600 hover:text-blue-800 inline-flex items-center">
                                Manage Inventory
                                <i class="fas fa-arrow-right ml-2 text-xs"></i>
                            </a>
                        </div>
                    <?php else: ?>
                        <div class="text-center py-8">
                            <div class="w-12 h-12 mx-auto bg-green-100 rounded-full flex items-center justify-center mb-3">
                                <i class="fas fa-check text-green-500"></i>
                            </div>
                            <p class="text-gray-800 font-medium">All Good!</p>
                            <p class="text-sm text-gray-500 mt-1">All products have sufficient stock</p>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <!-- Quick Actions -->
        <div class="bg-white rounded-xl shadow-sm border border-gray-200 overflow-hidden">
            <div class="bg-gradient-to-r from-gray-900 to-gray-800 p-5">
                <h2 class="text-lg font-semibold text-white flex items-center">
                    <i class="fas fa-bolt mr-2 text-yellow-400"></i>Quick Actions
                </h2>
                <p class="text-gray-300 text-sm mt-1">Perform common tasks instantly</p>
            </div>
            <div class="p-5">
                <div class="grid grid-cols-2 sm:grid-cols-4 gap-4">
                    <a href="products/add.php" class="group bg-gradient-to-br from-blue-50 to-blue-100 border border-blue-200 rounded-lg p-4 text-center hover:shadow-md transition-all">
                        <div class="w-10 h-10 mx-auto mb-3 bg-gradient-to-br from-blue-500 to-blue-600 rounded-lg flex items-center justify-center group-hover:scale-105 transition-transform">
                            <i class="fas fa-plus text-white"></i>
                        </div>
                        <p class="font-medium text-gray-800">Add Product</p>
                        <p class="text-xs text-gray-600 mt-1">Create new listing</p>
                    </a>

                    <a href="pos/" class="group bg-gradient-to-br from-green-50 to-green-100 border border-green-200 rounded-lg p-4 text-center hover:shadow-md transition-all">
                        <div class="w-10 h-10 mx-auto mb-3 bg-gradient-to-br from-green-500 to-green-600 rounded-lg flex items-center justify-center group-hover:scale-105 transition-transform">
                            <i class="fas fa-cash-register text-white"></i>
                        </div>
                        <p class="font-medium text-gray-800">POS System</p>
                        <p class="text-xs text-gray-600 mt-1">In-store sales</p>
                    </a>

                    <a href="orders/" class="group bg-gradient-to-br from-purple-50 to-purple-100 border border-purple-200 rounded-lg p-4 text-center hover:shadow-md transition-all">
                        <div class="w-10 h-10 mx-auto mb-3 bg-gradient-to-br from-purple-500 to-purple-600 rounded-lg flex items-center justify-center group-hover:scale-105 transition-transform">
                            <i class="fas fa-shopping-cart text-white"></i>
                        </div>
                        <p class="font-medium text-gray-800">Manage Orders</p>
                        <p class="text-xs text-gray-600 mt-1">View & process</p>
                    </a>

                    <a href="reports/" class="group bg-gradient-to-br from-orange-50 to-orange-100 border border-orange-200 rounded-lg p-4 text-center hover:shadow-md transition-all">
                        <div class="w-10 h-10 mx-auto mb-3 bg-gradient-to-br from-orange-500 to-orange-600 rounded-lg flex items-center justify-center group-hover:scale-105 transition-transform">
                            <i class="fas fa-chart-bar text-white"></i>
                        </div>
                        <p class="font-medium text-gray-800">View Reports</p>
                        <p class="text-xs text-gray-600 mt-1">Analytics & insights</p>
                    </a>
                </div>
            </div>
        </div>
    </div>

    <script>
        // Revenue Chart
        const revenueCtx = document.getElementById('revenueChart').getContext('2d');
        const revenueChart = new Chart(revenueCtx, {
            type: 'line',
            data: {
                labels: <?php echo json_encode($months); ?>,
                datasets: [{
                    label: 'Revenue (KES)',
                    data: <?php echo json_encode($revenues); ?>,
                    borderColor: '#3b82f6',
                    backgroundColor: 'rgba(59, 130, 246, 0.1)',
                    borderWidth: 2,
                    fill: true,
                    tension: 0.4,
                    pointBackgroundColor: '#3b82f6',
                    pointBorderColor: '#ffffff',
                    pointBorderWidth: 2,
                    pointRadius: 4,
                    pointHoverRadius: 6
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        display: false
                    },
                    tooltip: {
                        mode: 'index',
                        intersect: false,
                        backgroundColor: 'rgba(255, 255, 255, 0.95)',
                        titleColor: '#1f2937',
                        bodyColor: '#4b5563',
                        borderColor: '#e5e7eb',
                        borderWidth: 1,
                        padding: 12,
                        boxPadding: 6,
                        callbacks: {
                            label: function(context) {
                                return 'KES ' + context.parsed.y.toLocaleString();
                            }
                        }
                    }
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        grid: {
                            drawBorder: false,
                            color: 'rgba(0, 0, 0, 0.05)'
                        },
                        ticks: {
                            padding: 10,
                            callback: function(value) {
                                return 'KES ' + value.toLocaleString();
                            }
                        }
                    },
                    x: {
                        grid: {
                            display: false
                        },
                        ticks: {
                            padding: 10
                        }
                    }
                },
                interaction: {
                    intersect: false,
                    mode: 'index'
                }
            }
        });

        // Order Status Chart
        const orderStatusCtx = document.getElementById('orderStatusChart').getContext('2d');

        const statusLabels = <?php echo json_encode(array_column($order_status_stats, 'status')); ?>;
        const statusData = <?php echo json_encode(array_column($order_status_stats, 'count')); ?>;
        const statusColors = {
            'pending': '#f59e0b',
            'confirmed': '#3b82f6',
            'processing': '#8b5cf6',
            'shipped': '#10b981',
            'delivered': '#059669',
            'cancelled': '#ef4444'
        };

        const statusBackgroundColors = statusLabels.map(label => statusColors[label] || '#6b7280');

        const orderStatusChart = new Chart(orderStatusCtx, {
            type: 'doughnut',
            data: {
                labels: statusLabels.map(label => label.charAt(0).toUpperCase() + label.slice(1)),
                datasets: [{
                    data: statusData,
                    backgroundColor: statusBackgroundColors,
                    borderWidth: 2,
                    borderColor: '#ffffff',
                    hoverOffset: 8
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                cutout: '65%',
                plugins: {
                    legend: {
                        position: 'right',
                        labels: {
                            padding: 20,
                            usePointStyle: true,
                            pointStyle: 'circle',
                            font: {
                                size: 11
                            }
                        }
                    },
                    tooltip: {
                        backgroundColor: 'rgba(255, 255, 255, 0.95)',
                        titleColor: '#1f2937',
                        bodyColor: '#4b5563',
                        borderColor: '#e5e7eb',
                        borderWidth: 1,
                        padding: 12,
                        callbacks: {
                            label: function(context) {
                                const label = context.label || '';
                                const value = context.raw || 0;
                                const total = context.dataset.data.reduce((a, b) => a + b, 0);
                                const percentage = Math.round((value / total) * 100);
                                return `${label}: ${value} (${percentage}%)`;
                            }
                        }
                    }
                }
            }
        });

        // Update charts on window resize
        window.addEventListener('resize', function() {
            revenueChart.resize();
            orderStatusChart.resize();
        });
    </script>

    <style>
        /* Custom scrollbar */
        .max-h-72::-webkit-scrollbar {
            width: 4px;
        }

        .max-h-72::-webkit-scrollbar-track {
            background: #f1f1f1;
            border-radius: 4px;
        }

        .max-h-72::-webkit-scrollbar-thumb {
            background: #cbd5e1;
            border-radius: 4px;
        }

        .max-h-72::-webkit-scrollbar-thumb:hover {
            background: #94a3b8;
        }

        /* Smooth transitions */
        .transition-shadow {
            transition: box-shadow 0.2s ease-in-out;
        }

        .transition-transform {
            transition: transform 0.2s ease-in-out;
        }
    </style>
</body>

</html>