<?php
$is_admin_page = true;
$page_title = "Activity Logs";
include '../../config.php';
include '../../auth-config.php';
include '../../database.php';

requireAdminLogin('logs/');
validateAdminRole();

$database = new Database();
$conn = $database->getConnection();

// Filters
$action_filter = trim((string) ($_GET['action'] ?? ''));
$search = trim((string) ($_GET['q'] ?? ''));
$page = max(1, intval($_GET['page'] ?? 1));
$limit = ITEMS_PER_PAGE;
$offset = ($page - 1) * $limit;

$where = [];
$params = [];

if ($action_filter !== '') {
    $where[] = 'al.action = :action';
    $params[':action'] = $action_filter;
}
if ($search !== '') {
    $where[] = '(al.description LIKE :search OR al.action LIKE :search OR a.username LIKE :search)';
    $params[':search'] = '%' . $search . '%';
}
$where_sql = $where ? (' WHERE ' . implode(' AND ', $where)) : '';

try {
    $count_query = "SELECT COUNT(*) AS total
                    FROM admin_logs al
                    LEFT JOIN admins a ON al.admin_id = a.id" . $where_sql;
    $stmt = $conn->prepare($count_query);
    $stmt->execute($params);
    $total_logs = (int) $stmt->fetchColumn();
    $total_pages = max(1, (int) ceil($total_logs / $limit));

    if ($page > $total_pages) {
        $page = $total_pages;
        $offset = ($page - 1) * $limit;
    }

    $logs_query = "SELECT al.*, a.username AS admin_name, a.email AS admin_email
                   FROM admin_logs al
                   LEFT JOIN admins a ON al.admin_id = a.id"
        . $where_sql . "
                   ORDER BY al.created_at DESC
                   LIMIT :limit OFFSET :offset";

    $stmt = $conn->prepare($logs_query);
    foreach ($params as $key => $value) {
        $stmt->bindValue($key, $value);
    }
    $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
    $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
    $stmt->execute();
    $logs = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Distinct actions for the filter dropdown
    $action_query = "SELECT DISTINCT action FROM admin_logs ORDER BY action";
    $stmt = $conn->query($action_query);
    $available_actions = $stmt->fetchAll(PDO::FETCH_COLUMN);
} catch (PDOException $e) {
    error_log('Activity logs page failed: ' . $e->getMessage());
    $logs = [];
    $available_actions = [];
    $total_logs = 0;
    $total_pages = 1;
}

$query_string = function ($page_number) use ($action_filter, $search) {
    $parts = ['page=' . (int) $page_number];
    if ($action_filter !== '') {
        $parts[] = 'action=' . urlencode($action_filter);
    }
    if ($search !== '') {
        $parts[] = 'q=' . urlencode($search);
    }
    return '?' . implode('&', $parts);
};

// Icon per action type
function logActionIcon($action)
{
    $action = strtolower((string) $action);
    if (strpos($action, 'delete') !== false || strpos($action, 'remove') !== false) {
        return ['fa-trash', 'bg-red-50 text-red-600'];
    }
    if (strpos($action, 'create') !== false || strpos($action, 'add') !== false) {
        return ['fa-plus', 'bg-green-50 text-green-600'];
    }
    if (strpos($action, 'update') !== false || strpos($action, 'edit') !== false) {
        return ['fa-pen', 'bg-amber-50 text-amber-600'];
    }
    if (strpos($action, 'login') !== false || strpos($action, 'logout') !== false) {
        return ['fa-right-to-bracket', 'bg-blue-50 text-blue-600'];
    }
    if (strpos($action, 'password') !== false) {
        return ['fa-key', 'bg-purple-50 text-purple-600'];
    }
    if (strpos($action, 'order') !== false || strpos($action, 'payment') !== false) {
        return ['fa-receipt', 'bg-indigo-50 text-indigo-600'];
    }
    if (strpos($action, 'product') !== false || strpos($action, 'stock') !== false) {
        return ['fa-box', 'bg-sky-50 text-sky-600'];
    }
    return ['fa-circle-info', 'bg-gray-100 text-gray-600'];
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($page_title); ?> - <?php echo SITE_NAME; ?></title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>

<body class="bg-gray-50">

    <?php include '../header.php'; ?>

    <div class="container mx-auto px-4 py-6">

        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 mb-6">
            <div>
                <h1 class="text-2xl font-bold text-gray-800">Activity Logs</h1>
                <p class="text-gray-500 text-sm mt-1">
                    <?php echo number_format($total_logs); ?> recorded action<?php echo $total_logs === 1 ? '' : 's'; ?>
                </p>
            </div>
            <a href="../" class="inline-flex items-center px-4 py-2 border border-gray-300 rounded-lg text-sm font-medium text-gray-700 bg-white hover:bg-gray-50 transition-colors">
                <i class="fas fa-arrow-left mr-2"></i> Back to Dashboard
            </a>
        </div>

        <!-- Filters -->
        <div class="bg-white rounded-lg shadow-sm border border-gray-200 p-4 mb-6">
            <form method="GET" action="index.php" class="flex flex-col sm:flex-row gap-3 sm:items-end">
                <div class="flex-1">
                    <label for="q" class="block text-xs font-medium text-gray-600 mb-1">Search</label>
                    <input type="text" id="q" name="q" value="<?php echo htmlspecialchars($search); ?>"
                        placeholder="Action, description or admin name"
                        class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition-all">
                </div>
                <div class="sm:w-56">
                    <label for="action" class="block text-xs font-medium text-gray-600 mb-1">Action</label>
                    <select id="action" name="action"
                        class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition-all">
                        <option value="">All actions</option>
                        <?php foreach ($available_actions as $available_action): ?>
                            <option value="<?php echo htmlspecialchars($available_action); ?>" <?php echo $action_filter === $available_action ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($available_action); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="flex gap-2">
                    <button type="submit" class="inline-flex items-center px-4 py-2 bg-blue-600 text-white text-sm font-medium rounded-lg hover:bg-blue-700 transition-colors">
                        <i class="fas fa-filter mr-2"></i> Apply
                    </button>
                    <?php if ($action_filter !== '' || $search !== ''): ?>
                        <a href="index.php" class="inline-flex items-center px-4 py-2 border border-gray-300 rounded-lg text-sm font-medium text-gray-700 bg-white hover:bg-gray-50 transition-colors">
                            Reset
                        </a>
                    <?php endif; ?>
                </div>
            </form>
        </div>

        <!-- Table -->
        <div class="bg-white rounded-lg shadow-sm border border-gray-200 overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Action</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Description</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Admin</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">IP Address</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Date</th>
                        </tr>
                    </thead>
                    <tbody class="bg-white divide-y divide-gray-200">
                        <?php if (empty($logs)): ?>
                            <tr>
                                <td colspan="5" class="px-6 py-10 text-center text-gray-500">
                                    <i class="fas fa-inbox text-3xl text-gray-300 mb-3 block"></i>
                                    No activity recorded yet.
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($logs as $log): ?>
                                <?php list($icon, $icon_class) = logActionIcon($log['action']); ?>
                                <tr class="hover:bg-gray-50 transition-colors">
                                    <td class="px-6 py-4 whitespace-nowrap">
                                        <div class="flex items-center gap-3">
                                            <span class="w-9 h-9 rounded-lg <?php echo $icon_class; ?> flex items-center justify-center shrink-0">
                                                <i class="fas <?php echo $icon; ?> text-sm"></i>
                                            </span>
                                            <span class="text-sm font-medium text-gray-800"><?php echo htmlspecialchars($log['action']); ?></span>
                                        </div>
                                    </td>
                                    <td class="px-6 py-4 text-sm text-gray-600 max-w-md">
                                        <?php echo htmlspecialchars($log['description'] ?? '-'); ?>
                                    </td>
                                    <td class="px-6 py-4 text-sm text-gray-600 whitespace-nowrap">
                                        <?php echo htmlspecialchars($log['admin_name'] ?? 'System'); ?>
                                    </td>
                                    <td class="px-6 py-4 text-sm text-gray-500 font-mono whitespace-nowrap">
                                        <?php echo htmlspecialchars($log['ip_address'] ?? '-'); ?>
                                    </td>
                                    <td class="px-6 py-4 text-sm text-gray-500 whitespace-nowrap">
                                        <?php echo date('d M Y, H:i', strtotime($log['created_at'])); ?>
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
                        <a href="<?php echo $query_string($page - 1); ?>"
                            class="px-4 py-2 border border-gray-300 rounded-md text-sm font-medium text-gray-500 bg-white hover:bg-gray-50 transition-colors">
                            <i class="fas fa-chevron-left mr-1"></i> Previous
                        </a>
                    <?php endif; ?>

                    <?php
                    $start_page = max(1, $page - 2);
                    $end_page = min($total_pages, $page + 2);
                    ?>
                    <?php if ($start_page > 1): ?>
                        <a href="<?php echo $query_string(1); ?>" class="px-4 py-2 border border-gray-300 rounded-md text-sm font-medium text-gray-500 bg-white hover:bg-gray-50">1</a>
                        <?php if ($start_page > 2): ?>
                            <span class="px-2 text-gray-400">...</span>
                        <?php endif; ?>
                    <?php endif; ?>

                    <?php for ($i = $start_page; $i <= $end_page; $i++): ?>
                        <a href="<?php echo $query_string($i); ?>"
                            class="px-4 py-2 border rounded-md text-sm font-medium <?php echo $i === $page ? 'bg-blue-600 text-white border-blue-600' : 'text-gray-500 bg-white hover:bg-gray-50 border-gray-300'; ?>">
                            <?php echo $i; ?>
                        </a>
                    <?php endfor; ?>

                    <?php if ($end_page < $total_pages): ?>
                        <?php if ($end_page < $total_pages - 1): ?>
                            <span class="px-2 text-gray-400">...</span>
                        <?php endif; ?>
                        <a href="<?php echo $query_string($total_pages); ?>" class="px-4 py-2 border border-gray-300 rounded-md text-sm font-medium text-gray-500 bg-white hover:bg-gray-50">
                            <?php echo $total_pages; ?>
                        </a>
                    <?php endif; ?>

                    <?php if ($page < $total_pages): ?>
                        <a href="<?php echo $query_string($page + 1); ?>"
                            class="px-4 py-2 border border-gray-300 rounded-md text-sm font-medium text-gray-500 bg-white hover:bg-gray-50 transition-colors">
                            Next <i class="fas fa-chevron-right ml-1"></i>
                        </a>
                    <?php endif; ?>
                </nav>
            </div>
        <?php endif; ?>
    </div>

</body>

</html>
