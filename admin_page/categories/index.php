<?php
$is_admin_page = true;
$page_title = "Manage Categories";
include '../../config.php';
include '../../auth-config.php';
include '../../database.php';

requireAdminLogin('categories/');
validateAdminRole();

$database = new Database();
$conn = $database->getConnection();

// Handle category actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    if (isset($_POST['add_category'])) {
        $name = trim($_POST['name']);
        $description = trim($_POST['description']);

        $query = "INSERT INTO categories (name, description) VALUES (:name, :description)";
        $stmt = $conn->prepare($query);
        $stmt->bindParam(':name', $name);
        $stmt->bindParam(':description', $description);

        if ($stmt->execute()) {
            $_SESSION['success'] = 'Category added successfully!';
            logAdminAction($conn, 'category_add', "Added new category: $name");
        } else {
            $_SESSION['error'] = 'Failed to add category.';
        }

        header('Location: index.php');
        exit;
    }

    if (isset($_POST['delete_category'])) {
        $category_id = intval($_POST['category_id']);

        // Check if category has products
        $check_query = "SELECT COUNT(*) as product_count FROM products WHERE category_id = :category_id";
        $stmt = $conn->prepare($check_query);
        $stmt->bindParam(':category_id', $category_id);
        $stmt->execute();
        $result = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($result['product_count'] > 0) {
            $_SESSION['error'] = 'Cannot delete category that has products. Please reassign products first.';
        } else {
            $query = "DELETE FROM categories WHERE id = :id";
            $stmt = $conn->prepare($query);
            $stmt->bindParam(':id', $category_id);

            if ($stmt->execute()) {
                $_SESSION['success'] = 'Category deleted successfully!';
                logAdminAction($conn, 'category_delete', "Deleted category ID: $category_id");
            } else {
                $_SESSION['error'] = 'Failed to delete category.';
            }
        }

        header('Location: index.php');
        exit;
    }
}

// Get all categories
$categories = getCategories($conn);

// Get product counts per category
$product_counts = [];
if (!empty($categories)) {
    $category_ids = array_column($categories, 'id');
    $placeholders = implode(',', array_fill(0, count($category_ids), '?'));

    $query = "SELECT category_id, COUNT(*) as count FROM products WHERE category_id IN ($placeholders) GROUP BY category_id";
    $stmt = $conn->prepare($query);
    $stmt->execute($category_ids);
    $counts = $stmt->fetchAll(PDO::FETCH_ASSOC);

    foreach ($counts as $count) {
        $product_counts[$count['category_id']] = $count['count'];
    }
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
</head>

<body class="bg-gray-100">
    <?php include '../header.php'; ?>

    <div class="container mx-auto px-4 py-8">
        <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between mb-6">
            <h1 class="text-3xl font-bold text-gray-800 mb-4 lg:mb-0">Manage Categories</h1>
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
            <!-- Add Category Form -->
            <div class="lg:col-span-1">
                <div class="bg-white rounded-lg shadow-sm border border-gray-200 p-6">
                    <h2 class="text-xl font-semibold text-gray-800 mb-4">Add New Category</h2>
                    <form method="POST" class="space-y-4">
                <?php echo csrf_field(); ?>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">Category Name *</label>
                            <input type="text" name="name" required
                                class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500">
                        </div>

                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">Description</label>
                            <textarea name="description" rows="3"
                                class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500"></textarea>
                        </div>

                        <button type="submit" name="add_category"
                            class="w-full bg-blue-600 text-white py-2 rounded-lg hover:bg-blue-700 transition-colors">
                            Add Category
                        </button>
                    </form>
                </div>
            </div>

            <!-- Categories List -->
            <div class="lg:col-span-2">
                <div class="bg-white rounded-lg shadow-sm border border-gray-200">
                    <div class="p-6 border-b border-gray-200">
                        <h2 class="text-xl font-semibold text-gray-800">All Categories</h2>
                    </div>

                    <div class="p-6">
                        <?php if (empty($categories)): ?>
                            <p class="text-gray-500 text-center py-4">No categories found. Add your first category to get started.</p>
                        <?php else: ?>
                            <div class="space-y-4">
                                <?php foreach ($categories as $category): ?>
                                    <div class="flex items-center justify-between p-4 border border-gray-100 rounded-lg hover:bg-gray-50">
                                        <div class="flex-1">
                                            <h3 class="font-semibold text-gray-800"><?php echo htmlspecialchars($category['name']); ?></h3>
                                            <p class="text-sm text-gray-600 mt-1"><?php echo htmlspecialchars($category['description']); ?></p>
                                            <div class="flex items-center space-x-4 mt-2">
                                                <span class="text-xs text-gray-500">
                                                    <i class="fas fa-box mr-1"></i>
                                                    <?php echo $product_counts[$category['id']] ?? 0; ?> products
                                                </span>
                                            </div>
                                        </div>

                                        <div class="flex space-x-2">
                                            <a href="manage.php?id=<?php echo $category['id']; ?>"
                                                class="text-blue-600 hover:text-blue-800 px-3 py-1 border border-blue-600 rounded text-sm">
                                                <i class="fas fa-edit mr-1"></i> Edit
                                            </a>

                                            <form method="POST" class="inline" onsubmit="return confirm('Are you sure you want to delete this category? This action cannot be undone.');">
                <?php echo csrf_field(); ?>
                                                <input type="hidden" name="category_id" value="<?php echo $category['id']; ?>">
                                                <button type="submit" name="delete_category"
                                                    class="text-red-600 hover:text-red-800 px-3 py-1 border border-red-600 rounded text-sm">
                                                    <i class="fas fa-trash mr-1"></i> Delete
                                                </button>
                                            </form>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Summary -->
                <div class="mt-6 bg-white rounded-lg shadow-sm p-4">
                    <div class="grid grid-cols-2 md:grid-cols-3 gap-4 text-center">
                        <div>
                            <p class="text-sm text-gray-600">Total Categories</p>
                            <p class="text-2xl font-bold text-gray-800"><?php echo count($categories); ?></p>
                        </div>
                        <div>
                            <p class="text-sm text-gray-600">Total Products</p>
                            <p class="text-2xl font-bold text-blue-600"><?php echo array_sum($product_counts); ?></p>
                        </div>
                        <div>
                            <p class="text-sm text-gray-600">Avg Products/Category</p>
                            <p class="text-2xl font-bold text-green-600">
                                <?php echo count($categories) > 0 ? round(array_sum($product_counts) / count($categories), 1) : 0; ?>
                            </p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</body>

</html>