<?php
$is_admin_page = true;
$page_title = "Manage Products";
include '../../config.php';
include '../../auth-config.php';
include '../../database.php';

requireAdminLogin('products/');
validateAdminRole();

$database = new Database();
$conn = $database->getConnection();

// Create assets directory if it doesn't exist
function createAssetsDirectory()
{
    $assets_dirs = [
        '../../assets',
        '../../assets/images',
        '../../assets/images/products',
        '../../assets/uploads'
    ];

    foreach ($assets_dirs as $dir) {
        if (!file_exists($dir)) {
            mkdir($dir, 0755, true);
        }
    }

    // Create a default placeholder image if it doesn't exist
    $placeholder_path = '../../assets/images/placeholder-product.jpg';
    if (!file_exists($placeholder_path)) {
        // Create a simple SVG placeholder
        $svg_placeholder = '<?xml version="1.0" encoding="UTF-8"?>
<svg width="400" height="300" xmlns="http://www.w3.org/2000/svg">
    <rect width="100%" height="100%" fill="#f3f4f6"/>
    <rect x="50" y="50" width="300" height="200" fill="#e5e7eb" stroke="#d1d5db" stroke-width="2"/>
    <circle cx="200" cy="130" r="40" fill="#9ca3af"/>
    <rect x="160" y="180" width="80" height="40" fill="#9ca3af" rx="5"/>
    <text x="200" y="250" text-anchor="middle" font-family="Arial, sans-serif" font-size="14" fill="#6b7280">No Image Available</text>
</svg>';
        file_put_contents($placeholder_path, $svg_placeholder);
    }
}

// Call the function to ensure directories exist
createAssetsDirectory();

// Function to get primary product image
function getPrimaryProductImage($conn, $product_id)
{
    $query = "SELECT image_url FROM product_images WHERE product_id = :product_id AND is_primary = 1 ORDER BY sort_order LIMIT 1";
    $stmt = $conn->prepare($query);
    $stmt->bindParam(':product_id', $product_id);
    $stmt->execute();
    $result = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($result && file_exists('../../' . $result['image_url'])) {
        return '../../' . $result['image_url'];
    }

    // Get any product image if no primary
    $query = "SELECT image_url FROM product_images WHERE product_id = :product_id ORDER BY sort_order LIMIT 1";
    $stmt = $conn->prepare($query);
    $stmt->bindParam(':product_id', $product_id);
    $stmt->execute();
    $result = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($result && file_exists('../../' . $result['image_url'])) {
        return '../../' . $result['image_url'];
    }

    // Default placeholder image
    return '../../assets/images/placeholder-product.jpg';
}

// Function to get product image count
function getProductImageCount($conn, $product_id)
{
    $query = "SELECT COUNT(*) as count FROM product_images WHERE product_id = :product_id";
    $stmt = $conn->prepare($query);
    $stmt->bindParam(':product_id', $product_id);
    $stmt->execute();
    return $stmt->fetch(PDO::FETCH_ASSOC)['count'];
}

// Handle product actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    if (isset($_POST['delete_product'])) {
        $product_id = intval($_POST['product_id']);

        try {
            // Start transaction
            $conn->beginTransaction();

            // Get product images before deletion to remove files
            $query = "SELECT image_url FROM product_images WHERE product_id = :product_id";
            $stmt = $conn->prepare($query);
            $stmt->bindParam(':product_id', $product_id);
            $stmt->execute();
            $product_images = $stmt->fetchAll(PDO::FETCH_COLUMN);

            // Delete product (cascade will delete images from database)
            $query = "DELETE FROM products WHERE id = :id";
            $stmt = $conn->prepare($query);
            $stmt->bindParam(':id', $product_id);

            if (!$stmt->execute()) {
                throw new Exception('Failed to delete product');
            }

            // Delete image files
            foreach ($product_images as $image_url) {
                $file_path = '../../' . $image_url;
                if (file_exists($file_path) && !str_contains($image_url, 'placeholder')) {
                    unlink($file_path);
                }
            }

            $conn->commit();

            $_SESSION['success'] = 'Product deleted successfully!';
            logAdminAction($conn, 'product_delete', "Deleted product ID: $product_id");
        } catch (Exception $e) {
            $conn->rollBack();
            $_SESSION['error'] = 'Failed to delete product: ' . $e->getMessage();
        }

        header('Location: index.php');
        exit;
    }

    if (isset($_POST['toggle_featured'])) {
        $product_id = intval($_POST['product_id']);
        $featured = intval($_POST['featured']);

        $query = "UPDATE products SET featured = :featured WHERE id = :id";
        $stmt = $conn->prepare($query);
        $stmt->bindParam(':featured', $featured);
        $stmt->bindParam(':id', $product_id);

        if ($stmt->execute()) {
            $_SESSION['success'] = 'Product featured status updated!';
            logAdminAction($conn, 'product_featured_toggle', "Updated featured status for product ID: $product_id");
        } else {
            $_SESSION['error'] = 'Failed to update product.';
        }

        header('Location: index.php');
        exit;
    }
}

// Get all products with pagination
$page = isset($_GET['page']) ? max(1, intval($_GET['page'])) : 1;
$limit = ITEMS_PER_PAGE;
$offset = ($page - 1) * $limit;

$category_filter = $_GET['category'] ?? null;
$search_query = $_GET['search'] ?? null;

// Build query
$query = "SELECT p.*, c.name as category_name 
          FROM products p 
          JOIN categories c ON p.category_id = c.id 
          WHERE 1=1";
$count_query = "SELECT COUNT(*) as total FROM products p WHERE 1=1";
$params = [];
$count_params = [];

if ($category_filter && $category_filter !== 'all') {
    $query .= " AND c.id = :category";
    $count_query .= " AND p.category_id = :category";
    $params[':category'] = $category_filter;
    $count_params[':category'] = $category_filter;
}

if ($search_query) {
    $query .= " AND (p.name LIKE :search OR p.description LIKE :search)";
    $count_query .= " AND (p.name LIKE :search OR p.description LIKE :search)";
    $params[':search'] = "%$search_query%";
    $count_params[':search'] = "%$search_query%";
}

$query .= " ORDER BY p.created_at DESC LIMIT :limit OFFSET :offset";
$params[':limit'] = $limit;
$params[':offset'] = $offset;

$stmt = $conn->prepare($query);
foreach ($params as $key => $value) {
    if ($key === ':limit' || $key === ':offset') {
        $stmt->bindValue($key, $value, PDO::PARAM_INT);
    } else {
        $stmt->bindValue($key, $value);
    }
}
$stmt->execute();
$products = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get total count
$stmt = $conn->prepare($count_query);
foreach ($count_params as $key => $value) {
    $stmt->bindValue($key, $value);
}
$stmt->execute();
$total_products = $stmt->fetch(PDO::FETCH_ASSOC)['total'];
$total_pages = ceil($total_products / $limit);

// Get categories for filter
$categories = getCategories($conn);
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
            <h1 class="text-3xl font-bold text-gray-800 mb-4 lg:mb-0">Manage Products</h1>
            <div class="flex flex-col sm:flex-row space-y-2 sm:space-y-0 sm:space-x-4">
                <!-- Search Form -->
                <form method="GET" class="flex">
                    <input type="text" name="search" value="<?php echo htmlspecialchars($search_query ?? ''); ?>"
                        placeholder="Search products..."
                        class="border border-gray-300 rounded-l px-3 py-2 focus:outline-none focus:ring-2 focus:ring-blue-500">
                    <button type="submit" class="bg-blue-600 text-white px-4 py-2 rounded-r hover:bg-blue-700">
                        <i class="fas fa-search"></i>
                    </button>
                </form>

                <!-- Category Filter -->
                <select onchange="window.location.href='index.php?category='+this.value" class="border border-gray-300 rounded px-3 py-2">
                    <option value="all">All Categories</option>
                    <?php foreach ($categories as $category): ?>
                        <option value="<?php echo $category['id']; ?>"
                            <?php echo $category_filter === $category['id'] ? 'selected' : ''; ?>>
                            <?php echo $category['name']; ?>
                        </option>
                    <?php endforeach; ?>
                </select>

                <!-- Add Product Button -->
                <a href="add.php" class="bg-green-600 text-white px-4 py-2 rounded hover:bg-green-700 flex items-center">
                    <i class="fas fa-plus mr-2"></i> Add Product
                </a>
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

        <!-- Products Grid -->
        <?php if (empty($products)): ?>
            <div class="bg-white rounded-lg shadow-sm p-8 text-center">
                <i class="fas fa-box text-4xl text-gray-400 mb-4"></i>
                <h3 class="text-xl font-semibold text-gray-700 mb-2">No Products Found</h3>
                <p class="text-gray-600 mb-4"><?php echo $search_query ? 'Try adjusting your search terms.' : 'Get started by adding your first product.'; ?></p>
                <a href="add.php" class="bg-blue-600 text-white px-6 py-2 rounded-lg hover:bg-blue-700 transition-colors">
                    Add Your First Product
                </a>
            </div>
        <?php else: ?>
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-6">
                <?php foreach ($products as $product):
                    $image_count = getProductImageCount($conn, $product['id']);
                ?>
                    <div class="bg-white rounded-lg shadow-sm border border-gray-200 overflow-hidden hover:shadow-md transition-shadow">
                        <!-- Product Image -->
                        <div class="h-48 bg-gray-100 overflow-hidden relative">
                            <img src="<?php echo getPrimaryProductImage($conn, $product['id']); ?>"
                                alt="<?php echo htmlspecialchars($product['name']); ?>"
                                class="w-full h-full object-cover transition-transform duration-300 hover:scale-105"
                                onerror="this.src='../../assets/images/placeholder-product.jpg'; this.onerror=null;">

                            <?php if ($product['featured']): ?>
                                <span class="absolute top-3 left-3 bg-yellow-500 text-white text-xs font-semibold px-2 py-1 rounded shadow-sm">
                                    <i class="fas fa-star mr-1"></i> Featured
                                </span>
                            <?php endif; ?>

                            <span class="absolute top-3 right-3 bg-blue-100 text-blue-800 text-xs font-semibold px-2 py-1 rounded shadow-sm">
                                <?php echo htmlspecialchars($product['category_name']); ?>
                            </span>

                            <!-- Image Count Badge -->
                            <?php if ($image_count > 0): ?>
                                <span class="absolute bottom-3 right-3 bg-black bg-opacity-50 text-white text-xs font-semibold px-2 py-1 rounded shadow-sm">
                                    <i class="fas fa-images mr-1"></i> <?php echo $image_count; ?>
                                </span>
                            <?php endif; ?>
                        </div>

                        <!-- Product Info -->
                        <div class="p-4">
                            <h3 class="font-bold text-lg text-gray-800 mb-1 truncate"><?php echo htmlspecialchars($product['name']); ?></h3>
                            <p class="text-gray-600 text-sm mb-2 line-clamp-2"><?php echo htmlspecialchars($product['description']); ?></p>

                            <div class="flex justify-between items-center mb-3">
                                <span class="font-bold text-blue-700">KES <?php echo number_format($product['price'], 2); ?></span>
                            </div>

                            <!-- Stock Info -->
                            <div class="flex items-center justify-between mb-3">
                                <?php if ($product['in_stock']): ?>
                                    <span class="text-xs bg-green-100 text-green-800 px-2 py-1 rounded">
                                        Stock: <?php echo $product['stock_quantity']; ?>
                                    </span>
                                <?php else: ?>
                                    <span class="text-xs bg-red-100 text-red-800 px-2 py-1 rounded">Out of Stock</span>
                                <?php endif; ?>

                                <span class="text-xs text-gray-500">
                                    <i class="fas fa-image mr-1"></i> <?php echo $image_count; ?>
                                </span>
                            </div>

                            <!-- Actions -->
                            <div class="flex space-x-2">
                                <a href="edit.php?id=<?php echo $product['id']; ?>"
                                    class="flex-1 bg-blue-600 text-white py-2 rounded text-sm hover:bg-blue-700 transition-colors text-center">
                                    <i class="fas fa-edit mr-1"></i> Edit
                                </a>

                                <form method="POST" class="inline" onsubmit="return confirm('Are you sure you want to delete this product? This action cannot be undone.');">
                <?php echo csrf_field(); ?>
                                    <input type="hidden" name="product_id" value="<?php echo $product['id']; ?>">
                                    <button type="submit" name="delete_product"
                                        class="bg-red-600 text-white px-3 py-2 rounded text-sm hover:bg-red-700 transition-colors">
                                        <i class="fas fa-trash"></i>
                                    </button>
                                </form>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

        <!-- Pagination -->
        <?php if ($total_pages > 1): ?>
            <div class="mt-6 flex justify-center">
                <nav class="flex items-center space-x-2">
                    <?php if ($page > 1): ?>
                        <a href="?page=<?php echo $page - 1; ?><?php echo $category_filter ? '&category=' . $category_filter : ''; ?><?php echo $search_query ? '&search=' . urlencode($search_query) : ''; ?>"
                            class="px-3 py-2 border border-gray-300 rounded-md text-sm font-medium text-gray-500 bg-white hover:bg-gray-50">
                            Previous
                        </a>
                    <?php endif; ?>

                    <?php for ($i = 1; $i <= $total_pages; $i++): ?>
                        <a href="?page=<?php echo $i; ?><?php echo $category_filter ? '&category=' . $category_filter : ''; ?><?php echo $search_query ? '&search=' . urlencode($search_query) : ''; ?>"
                            class="px-3 py-2 border border-gray-300 rounded-md text-sm font-medium <?php echo $i == $page ? 'bg-blue-600 text-white' : 'text-gray-500 bg-white hover:bg-gray-50'; ?>">
                            <?php echo $i; ?>
                        </a>
                    <?php endfor; ?>

                    <?php if ($page < $total_pages): ?>
                        <a href="?page=<?php echo $page + 1; ?><?php echo $category_filter ? '&category=' . $category_filter : ''; ?><?php echo $search_query ? '&search=' . urlencode($search_query) : ''; ?>"
                            class="px-3 py-2 border border-gray-300 rounded-md text-sm font-medium text-gray-500 bg-white hover:bg-gray-50">
                            Next
                        </a>
                    <?php endif; ?>
                </nav>
            </div>
        <?php endif; ?>

        <!-- Summary -->
        <div class="mt-6 bg-white rounded-lg shadow-sm p-4">
            <div class="grid grid-cols-2 md:grid-cols-4 gap-4 text-center">
                <div>
                    <p class="text-sm text-gray-600">Total Products</p>
                    <p class="text-2xl font-bold text-gray-800"><?php echo $total_products; ?></p>
                </div>
                <div>
                    <p class="text-sm text-gray-600">In Stock</p>
                    <p class="text-2xl font-bold text-green-600">
                        <?php
                        $in_stock = array_filter($products, fn($p) => $p['in_stock'] && $p['stock_quantity'] > 0);
                        echo count($in_stock);
                        ?>
                    </p>
                </div>
                <div>
                    <p class="text-sm text-gray-600">Out of Stock</p>
                    <p class="text-2xl font-bold text-red-600">
                        <?php
                        $out_of_stock = array_filter($products, fn($p) => !$p['in_stock'] || $p['stock_quantity'] <= 0);
                        echo count($out_of_stock);
                        ?>
                    </p>
                </div>
                <div>
                    <p class="text-sm text-gray-600">Featured</p>
                    <p class="text-2xl font-bold text-yellow-600">
                        0
                    </p>
                </div>
            </div>
        </div>
    </div>
</body>

</html>