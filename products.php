<?php
$page_title = "Products";
include 'header.php';

// Get database connection
$database = new Database();
$conn = $database->getConnection();

// Get filter parameters
$category_filter = $_GET['category'] ?? 'all';
$search_query = $_GET['search'] ?? '';
$sort_by = $_GET['sort'] ?? 'newest';
$page = isset($_GET['page']) ? max(1, intval($_GET['page'])) : 1;
$limit = ITEMS_PER_PAGE;
$offset = ($page - 1) * $limit;

// Get categories
$categories = getCategories($conn);

// Build query
$query = "SELECT p.*, c.name as category_name
          FROM products p
          JOIN categories c ON p.category_id = c.id
          WHERE 1=1";

$params = [];

// Apply category filter
if ($category_filter && $category_filter !== 'all') {
    $query .= " AND c.id = :category_id";
    $params[':category_id'] = $category_filter;
}

// Apply search filter
if ($search_query) {
    $query .= " AND (p.name LIKE :search OR p.description LIKE :search OR p.full_description LIKE :search)";
    $params[':search'] = "%$search_query%";
}

// Apply sorting
switch ($sort_by) {
    case 'price_low':
        $query .= " ORDER BY p.price ASC";
        break;
    case 'price_high':
        $query .= " ORDER BY p.price DESC";
        break;
    case 'name_asc':
        $query .= " ORDER BY p.name ASC";
        break;
    case 'name_desc':
        $query .= " ORDER BY p.name DESC";
        break;
    case 'popular':
        $query .= " ORDER BY COALESCE(p.sales_count, 0) DESC";
        break;
    case 'newest':
    default:
        $query .= " ORDER BY p.created_at DESC";
        break;
}

// Add pagination
$query .= " LIMIT :limit OFFSET :offset";
$params[':limit'] = $limit;
$params[':offset'] = $offset;

// Execute query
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

// Get total count for pagination
$count_query = "SELECT COUNT(*) as total
                FROM products p
                JOIN categories c ON p.category_id = c.id
                WHERE 1=1";

$count_params = [];
if ($category_filter && $category_filter !== 'all') {
    $count_query .= " AND c.id = :category_id";
    $count_params[':category_id'] = $category_filter;
}
if ($search_query) {
    $count_query .= " AND (p.name LIKE :search OR p.description LIKE :search OR p.full_description LIKE :search)";
    $count_params[':search'] = "%$search_query%";
}

$stmt = $conn->prepare($count_query);
foreach ($count_params as $key => $value) {
    $stmt->bindValue($key, $value);
}
$stmt->execute();
$total_products = $stmt->fetch(PDO::FETCH_ASSOC)['total'];
$total_pages = ceil($total_products / $limit);

// Get product images for each product
foreach ($products as &$product) {
    $image_query = "SELECT image_url FROM product_images WHERE product_id = :product_id AND is_primary = 1 LIMIT 1";
    $stmt = $conn->prepare($image_query);
    $stmt->bindParam(':product_id', $product['id']);
    $stmt->execute();
    $image = $stmt->fetch(PDO::FETCH_ASSOC);
    $product['image'] = $image ? $image['image_url'] : 'assets/images/placeholder-product.jpg';

    // Get image count
    $count_query = "SELECT COUNT(*) as count FROM product_images WHERE product_id = :product_id";
    $stmt = $conn->prepare($count_query);
    $stmt->bindParam(':product_id', $product['id']);
    $stmt->execute();
    $product['image_count'] = $stmt->fetch(PDO::FETCH_ASSOC)['count'];
}
?>

<div class="container mx-auto px-4 py-8">
    <!-- Breadcrumb -->
    <nav class="flex mb-6" aria-label="Breadcrumb">
        <ol class="inline-flex items-center space-x-1 md:space-x-3">
            <li class="inline-flex items-center">
                <a href="index.php" class="inline-flex items-center text-sm font-medium text-gray-700 hover:text-blue-600">
                    <i class="fas fa-home mr-2"></i>
                    Home
                </a>
            </li>
            <li aria-current="page">
                <div class="flex items-center">
                    <i class="fas fa-chevron-right text-gray-400"></i>
                    <span class="ml-1 text-sm font-medium text-gray-500 md:ml-2">Products</span>
                </div>
            </li>
        </ol>
    </nav>

    <!-- Page Header -->
    <div class="mb-8">
        <h1 class="text-3xl font-bold text-gray-800 mb-2">Our Products</h1>
        <p class="text-gray-600">Discover our wide range of quality products</p>
    </div>

    <div class="flex flex-col lg:flex-row gap-8">
        <!-- Sidebar Filters -->
        <div class="lg:w-1/4">
            <div class="bg-white p-6 rounded-lg shadow-sm sticky top-4">
                <!-- Search -->
                <div class="mb-6">
                    <h3 class="font-semibold text-gray-800 mb-3">Search</h3>
                    <form method="GET" class="flex">
                        <input type="text" name="search" value="<?php echo htmlspecialchars($search_query); ?>"
                            placeholder="Search products..."
                            class="flex-1 border border-gray-300 rounded-l px-3 py-2 focus:outline-none focus:ring-2 focus:ring-blue-500">
                        <button type="submit" class="bg-blue-600 text-white px-4 py-2 rounded-r hover:bg-blue-700">
                            <i class="fas fa-search"></i>
                        </button>
                    </form>
                </div>

                <!-- Categories -->
                <div class="mb-6">
                    <h3 class="font-semibold text-gray-800 mb-3">Categories</h3>
                    <ul class="space-y-2">
                        <li>
                            <a href="?category=all<?php echo $search_query ? '&search=' . urlencode($search_query) : ''; ?><?php echo $sort_by ? '&sort=' . $sort_by : ''; ?>"
                                class="flex items-center <?php echo $category_filter === 'all' ? 'text-blue-600 font-medium' : 'text-gray-600 hover:text-blue-600'; ?>">
                                <i class="fas fa-th-large mr-2"></i>
                                All Categories
                                <?php if ($category_filter === 'all'): ?>
                                    <i class="fas fa-check ml-auto"></i>
                                <?php endif; ?>
                            </a>
                        </li>
                        <?php foreach ($categories as $category): ?>
                            <li>
                                <a href="?category=<?php echo $category['id']; ?><?php echo $search_query ? '&search=' . urlencode($search_query) : ''; ?><?php echo $sort_by ? '&sort=' . $sort_by : ''; ?>"
                                    class="flex items-center <?php echo $category_filter == $category['id'] ? 'text-blue-600 font-medium' : 'text-gray-600 hover:text-blue-600'; ?>">
                                    <i class="fas fa-tag mr-2"></i>
                                    <?php echo htmlspecialchars($category['name']); ?>
                                    <?php if ($category_filter == $category['id']): ?>
                                        <i class="fas fa-check ml-auto"></i>
                                    <?php endif; ?>
                                </a>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                </div>

                <!-- Sort By -->
                <div class="mb-6">
                    <h3 class="font-semibold text-gray-800 mb-3">Sort By</h3>
                    <select onchange="window.location.href='?category=<?php echo $category_filter; ?><?php echo $search_query ? '&search=' . urlencode($search_query) : ''; ?>&sort='+this.value"
                        class="w-full border border-gray-300 rounded px-3 py-2 focus:outline-none focus:ring-2 focus:ring-blue-500">
                        <option value="newest" <?php echo $sort_by === 'newest' ? 'selected' : ''; ?>>Newest First</option>
                        <option value="price_low" <?php echo $sort_by === 'price_low' ? 'selected' : ''; ?>>Price: Low to High</option>
                        <option value="price_high" <?php echo $sort_by === 'price_high' ? 'selected' : ''; ?>>Price: High to Low</option>
                        <option value="name_asc" <?php echo $sort_by === 'name_asc' ? 'selected' : ''; ?>>Name: A to Z</option>
                        <option value="name_desc" <?php echo $sort_by === 'name_desc' ? 'selected' : ''; ?>>Name: Z to A</option>
                        <option value="popular" <?php echo $sort_by === 'popular' ? 'selected' : ''; ?>>Most Popular</option>
                    </select>
                </div>

                <!-- Price Range (Visual Only) -->
                <div>
                    <h3 class="font-semibold text-gray-800 mb-3">Price Range</h3>
                    <div class="space-y-2">
                        <div class="flex items-center justify-between text-sm text-gray-600">
                            <span>Min: KES 0</span>
                            <span>Max: KES 100,000+</span>
                        </div>
                        <div class="h-2 bg-gray-200 rounded-full">
                            <div class="h-full bg-blue-600 rounded-full" style="width: 100%"></div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Products Grid -->
        <div class="lg:w-3/4">
            <!-- Results Info -->
            <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center mb-6 bg-white p-4 rounded-lg shadow-sm">
                <div>
                    <p class="text-gray-600">
                        Showing <span class="font-semibold text-gray-800"><?php echo count($products); ?></span>
                        of <span class="font-semibold text-gray-800"><?php echo $total_products; ?></span> products
                        <?php if ($category_filter !== 'all'): ?>
                            in <span class="font-semibold text-blue-600"><?php echo htmlspecialchars($categories[array_search($category_filter, array_column($categories, 'id'))]['name'] ?? 'Selected Category'); ?></span>
                        <?php endif; ?>
                        <?php if ($search_query): ?>
                            matching "<span class="font-semibold text-blue-600"><?php echo htmlspecialchars($search_query); ?></span>"
                        <?php endif; ?>
                    </p>
                </div>
                <div class="mt-2 sm:mt-0">
                    <button onclick="toggleView()" class="text-gray-600 hover:text-blue-600">
                        <i class="fas fa-th-large mr-1"></i> Grid View
                    </button>
                </div>
            </div>

            <!-- Products -->
            <?php if (empty($products)): ?>
                <div class="bg-white rounded-lg shadow-sm p-12 text-center">
                    <i class="fas fa-search text-6xl text-gray-300 mb-4"></i>
                    <h3 class="text-xl font-semibold text-gray-700 mb-2">No Products Found</h3>
                    <p class="text-gray-600 mb-4">
                        <?php echo $search_query ? 'Try adjusting your search terms or filters.' : 'No products available in this category.'; ?>
                    </p>
                    <a href="?category=all" class="bg-blue-600 text-white px-6 py-2 rounded-lg hover:bg-blue-700 transition-colors">
                        View All Products
                    </a>
                </div>
            <?php else: ?>
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-6" id="products-grid">
                    <?php foreach ($products as $product): ?>
                        <div class="bg-white rounded-lg shadow-sm border border-gray-200 overflow-hidden hover:shadow-lg transition-shadow duration-300 product-card">
                            <!-- Product Image -->
                            <div class="h-56 bg-gray-100 overflow-hidden relative group">
                                <a href="product-detail.php?id=<?php echo $product['id']; ?>">
                                    <img src="<?php echo htmlspecialchars($product['image']); ?>"
                                        alt="<?php echo htmlspecialchars($product['name']); ?>"
                                        class="w-full h-full object-cover transition-transform duration-300 group-hover:scale-105"
                                        onerror="this.src='assets/images/placeholder-product.jpg'">
                                </a>

                                <?php if ($product['featured']): ?>
                                    <span class="absolute top-3 left-3 bg-yellow-500 text-white text-xs font-semibold px-2 py-1 rounded shadow-sm">
                                        <i class="fas fa-star mr-1"></i> Featured
                                    </span>
                                <?php endif; ?>

                                <?php if (isset($product['original_price']) && $product['original_price'] && $product['original_price'] > $product['price']): ?>
                                    <span class="absolute top-3 right-3 bg-red-500 text-white text-xs font-semibold px-2 py-1 rounded shadow-sm">
                                        <?php echo round((($product['original_price'] - $product['price']) / $product['original_price']) * 100); ?>% OFF
                                    </span>
                                <?php endif; ?>

                                <!-- Quick Actions -->
                                <div class="absolute bottom-3 left-3 right-3 flex space-x-2 opacity-0 group-hover:opacity-100 transition-opacity duration-300">
                                    <button onclick="addToCart(<?php echo $product['id']; ?>, 1, this)"
                                        class="flex-1 bg-blue-600 text-white py-2 rounded text-sm hover:bg-blue-700 transition-colors <?php echo !$product['in_stock'] ? 'opacity-50 cursor-not-allowed' : ''; ?>"
                                        <?php echo !$product['in_stock'] ? 'disabled' : ''; ?>>
                                        <i class="fas fa-cart-plus mr-1"></i> Add
                                    </button>
                                    <a href="product-detail.php?id=<?php echo $product['id']; ?>"
                                        class="flex-1 bg-gray-800 text-white py-2 rounded text-sm hover:bg-gray-900 transition-colors text-center">
                                        <i class="fas fa-eye mr-1"></i> View
                                    </a>
                                </div>

                                <!-- Image Count -->
                                <?php if ($product['image_count'] > 1): ?>
                                    <span class="absolute top-3 left-3 bg-black bg-opacity-50 text-white text-xs font-semibold px-2 py-1 rounded shadow-sm">
                                        <i class="fas fa-images mr-1"></i> <?php echo $product['image_count']; ?>
                                    </span>
                                <?php endif; ?>
                            </div>

                            <!-- Product Info -->
                            <div class="p-4">
                                <div class="mb-2">
                                    <span class="text-xs text-blue-600 font-medium">
                                        <?php echo htmlspecialchars($product['category_name']); ?>
                                    </span>
                                </div>
                                <h3 class="font-bold text-lg text-gray-800 mb-2 line-clamp-2">
                                    <a href="product-detail.php?id=<?php echo $product['id']; ?>" class="hover:text-blue-600 transition-colors">
                                        <?php echo htmlspecialchars($product['name']); ?>
                                    </a>
                                </h3>
                                <p class="text-gray-600 text-sm mb-3 line-clamp-2">
                                    <?php echo htmlspecialchars($product['description']); ?>
                                </p>

                                <!-- Price -->
                                <div class="mb-3">
                                    <?php if (isset($product['original_price']) && $product['original_price'] && $product['original_price'] > $product['price']): ?>
                                        <div class="flex items-center">
                                            <span class="text-xl font-bold text-blue-700">KES <?php echo number_format($product['price'], 2); ?></span>
                                            <span class="text-sm text-gray-500 line-through ml-2">KES <?php echo number_format($product['original_price'], 2); ?></span>
                                        </div>
                                    <?php else: ?>
                                        <span class="text-xl font-bold text-blue-700">KES <?php echo number_format($product['price'], 2); ?></span>
                                    <?php endif; ?>
                                </div>

                                <!-- Stock Status -->
                                <div class="flex items-center justify-between">
                                    <?php if ($product['in_stock'] && $product['stock_quantity'] > 0): ?>
                                        <span class="text-xs bg-green-100 text-green-800 px-2 py-1 rounded">
                                            <i class="fas fa-check-circle mr-1"></i> In Stock (<?php echo $product['stock_quantity']; ?>)
                                        </span>
                                    <?php else: ?>
                                        <span class="text-xs bg-red-100 text-red-800 px-2 py-1 rounded">
                                            <i class="fas fa-times-circle mr-1"></i> Out of Stock
                                        </span>
                                    <?php endif; ?>

                                    <span class="text-xs text-gray-500">
                                        <i class="fas fa-shopping-cart mr-1"></i> <?php echo isset($product['sales_count']) ? $product['sales_count'] : 0; ?> sold
                                    </span>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>

                <!-- Pagination -->
                <?php if ($total_pages > 1): ?>
                    <div class="mt-8 flex justify-center">
                        <nav class="flex items-center space-x-2">
                            <?php if ($page > 1): ?>
                                <a href="?page=<?php echo $page - 1; ?>&category=<?php echo $category_filter; ?><?php echo $search_query ? '&search=' . urlencode($search_query) : ''; ?><?php echo $sort_by ? '&sort=' . $sort_by : ''; ?>"
                                    class="px-4 py-2 border border-gray-300 rounded-md text-sm font-medium text-gray-500 bg-white hover:bg-gray-50">
                                    <i class="fas fa-chevron-left mr-1"></i> Previous
                                </a>
                            <?php endif; ?>

                            <?php
                            $start_page = max(1, $page - 2);
                            $end_page = min($total_pages, $page + 2);
                            if ($start_page > 1) {
                                echo '<a href="?page=1&category=' . $category_filter . ($search_query ? '&search=' . urlencode($search_query) : '') . ($sort_by ? '&sort=' . $sort_by : '') . '" class="px-3 py-2 border border-gray-300 rounded-md text-sm font-medium text-gray-500 bg-white hover:bg-gray-50">1</a>';
                                if ($start_page > 2) {
                                    echo '<span class="px-2 text-gray-500">...</span>';
                                }
                            }
                            ?>

                            <?php for ($i = $start_page; $i <= $end_page; $i++): ?>
                                <a href="?page=<?php echo $i; ?>&category=<?php echo $category_filter; ?><?php echo $search_query ? '&search=' . urlencode($search_query) : ''; ?><?php echo $sort_by ? '&sort=' . $sort_by : ''; ?>"
                                    class="px-4 py-2 border rounded-md text-sm font-medium <?php echo $i == $page ? 'bg-blue-600 text-white border-blue-600' : 'text-gray-500 bg-white border-gray-300 hover:bg-gray-50'; ?>">
                                    <?php echo $i; ?>
                                </a>
                            <?php endfor; ?>

                            <?php
                            if ($end_page < $total_pages) {
                                if ($end_page < $total_pages - 1) {
                                    echo '<span class="px-2 text-gray-500">...</span>';
                                }
                                echo '<a href="?page=' . $total_pages . '&category=' . $category_filter . ($search_query ? '&search=' . urlencode($search_query) : '') . ($sort_by ? '&sort=' . $sort_by : '') . '" class="px-3 py-2 border border-gray-300 rounded-md text-sm font-medium text-gray-500 bg-white hover:bg-gray-50">' . $total_pages . '</a>';
                            }
                            ?>

                            <?php if ($page < $total_pages): ?>
                                <a href="?page=<?php echo $page + 1; ?>&category=<?php echo $category_filter; ?><?php echo $search_query ? '&search=' . urlencode($search_query) : ''; ?><?php echo $sort_by ? '&sort=' . $sort_by : ''; ?>"
                                    class="px-4 py-2 border border-gray-300 rounded-md text-sm font-medium text-gray-500 bg-white hover:bg-gray-50">
                                    Next <i class="fas fa-chevron-right ml-1"></i>
                                </a>
                            <?php endif; ?>
                        </nav>
                    </div>
                <?php endif; ?>
            <?php endif; ?>
        </div>
    </div>
</div>

<script>
function toggleView() {
    const grid = document.getElementById('products-grid');
    grid.classList.toggle('grid-cols-1');
    grid.classList.toggle('sm:grid-cols-2');
    grid.classList.toggle('lg:grid-cols-3');
}

function addToCart(productId, quantity, button) {
    const originalText = button.innerHTML;
    button.innerHTML = '<i class="fas fa-spinner fa-spin mr-1"></i> Adding...';
    button.disabled = true;

    fetch('add-to-cart.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/x-www-form-urlencoded',
        },
        body: `product_id=${productId}&quantity=${quantity}`
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            button.innerHTML = '<i class="fas fa-check mr-1"></i> Added!';
            button.classList.remove('bg-blue-600', 'hover:bg-blue-700');
            button.classList.add('bg-green-600');

            // Update cart count in header
            const cartCountElement = document.getElementById('cart-count');
            if (cartCountElement) {
                cartCountElement.textContent = data.cart_count;
            }

            setTimeout(() => {
                button.innerHTML = originalText;
                button.disabled = false;
                button.classList.remove('bg-green-600');
                button.classList.add('bg-blue-600', 'hover:bg-blue-700');
            }, 2000);
        } else {
            button.innerHTML = '<i class="fas fa-times mr-1"></i> Error';
            setTimeout(() => {
                button.innerHTML = originalText;
                button.disabled = false;
            }, 2000);
        }
    })
    .catch(error => {
        console.error('Error:', error);
        button.innerHTML = '<i class="fas fa-times mr-1"></i> Error';
        setTimeout(() => {
            button.innerHTML = originalText;
            button.disabled = false;
        }, 2000);
    });
}
</script>

<?php include 'footer.php'; ?>
