<?php
$is_admin_page = true;
$page_title = "Add Product";
include '../../config.php';
include '../../auth-config.php';
include '../../database.php';

requireAdminLogin('products/');
validateAdminRole();

$database = new Database();
$conn = $database->getConnection();

// Get categories for dropdown
$categories = getCategories($conn);

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $name = trim($_POST['name']);
    $description = trim($_POST['description']);
    $price = floatval($_POST['price']);
    $category_id = intval($_POST['category_id']);
    $stock_quantity = intval($_POST['stock_quantity']);
    $in_stock = isset($_POST['in_stock']) ? 1 : 0;

    try {
        // Start transaction
        $conn->beginTransaction();

        // Insert product
        $query = "INSERT INTO products (name, description, price,
                  category_id, stock_quantity, in_stock)
                  VALUES (:name, :description, :price,
                  :category_id, :stock_quantity, :in_stock)";

        $stmt = $conn->prepare($query);
        $stmt->bindParam(':name', $name);
        $stmt->bindParam(':description', $description);
        $stmt->bindParam(':price', $price);
        $stmt->bindParam(':category_id', $category_id);
        $stmt->bindParam(':stock_quantity', $stock_quantity);
        $stmt->bindParam(':in_stock', $in_stock);

        if (!$stmt->execute()) {
            throw new Exception('Failed to insert product');
        }

        $product_id = $conn->lastInsertId();

        // Handle multiple image uploads
        $image_urls = [];
        if (!empty($_FILES['product_images']['name'][0])) {
            createAssetsDirectory();

            $upload_dir = '../../assets/images/products/';
            $allowed_types = ['image/jpeg', 'image/jpg', 'image/png', 'image/gif', 'image/webp'];
            $max_size = 5 * 1024 * 1024; // 5MB

            $images = $_FILES['product_images'];

            for ($i = 0; $i < count($images['name']); $i++) {
                if ($images['error'][$i] === UPLOAD_ERR_OK) {
                    // Check file type
                    $file_type = mime_content_type($images['tmp_name'][$i]);
                    if (!in_array($file_type, $allowed_types)) {
                        continue; // Skip invalid files
                    }

                    // Check file size
                    if ($images['size'][$i] > $max_size) {
                        continue; // Skip oversized files
                    }

                    // Generate unique filename
                    $file_extension = pathinfo($images['name'][$i], PATHINFO_EXTENSION);
                    $filename = 'product-' . uniqid() . '.' . $file_extension;
                    $file_path = $upload_dir . $filename;

                    // Move uploaded file
                    if (move_uploaded_file($images['tmp_name'][$i], $file_path)) {
                        $image_url = 'assets/images/products/' . $filename;
                        $image_urls[] = $image_url;
                    }
                }
            }

            // Insert images into database
            if (!empty($image_urls)) {
                $query = "INSERT INTO product_images (product_id, image_url, is_primary, sort_order) VALUES (:product_id, :image_url, :is_primary, :sort_order)";
                $stmt = $conn->prepare($query);

                foreach ($image_urls as $index => $image_url) {
                    $is_primary = ($index === 0) ? 1 : 0; // First image is primary
                    $sort_order = $index;

                    $stmt->bindParam(':product_id', $product_id);
                    $stmt->bindParam(':image_url', $image_url);
                    $stmt->bindParam(':is_primary', $is_primary);
                    $stmt->bindParam(':sort_order', $sort_order);
                    $stmt->execute();
                }
            }
        }

        // Commit transaction
        $conn->commit();

        $_SESSION['success'] = 'Product added successfully!';
        logAdminAction($conn, 'product_add', "Added new product: $name (ID: $product_id) with " . count($image_urls) . " images");
        header('Location: index.php');
        exit;
    } catch (Exception $e) {
        $conn->rollBack();
        $_SESSION['error'] = 'Error: ' . $e->getMessage();
    }
}

// Function to create assets directory structure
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

    // Create .htaccess for security
    $htaccess_content = "Order deny,allow\nDeny from all\n<Files ~ \"\\.(jpe?g|png|gif|webp)$\">\nAllow from all\n</Files>";
    $htaccess_path = '../../assets/images/products/.htaccess';
    if (!file_exists($htaccess_path)) {
        file_put_contents($htaccess_path, $htaccess_content);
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
        <div class="max-w-4xl mx-auto">
            <div class="flex items-center mb-6">
                <a href="index.php" class="text-blue-600 hover:text-blue-800 mr-4">
                    <i class="fas fa-arrow-left"></i>
                </a>
                <h1 class="text-3xl font-bold text-gray-800">Add New Product</h1>
            </div>

            <!-- Messages -->
            <?php if (isset($_SESSION['error'])): ?>
                <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded mb-6">
                    <?php echo $_SESSION['error'];
                    unset($_SESSION['error']); ?>
                </div>
            <?php endif; ?>

            <div class="bg-white rounded-lg shadow-sm border border-gray-200">
                <form method="POST" enctype="multipart/form-data" class="p-6 space-y-6">
                <?php echo csrf_field(); ?>
                    <!-- Basic Information -->
                    <div>
                        <h2 class="text-xl font-semibold text-gray-800 mb-4">Basic Information</h2>
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-2">Product Name *</label>
                                <input type="text" name="name" required
                                    class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500"
                                    value="<?php echo isset($_POST['name']) ? htmlspecialchars($_POST['name']) : ''; ?>">
                            </div>

                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-2">Category *</label>
                                <select name="category_id" required
                                    class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500">
                                    <option value="">Select Category</option>
                                    <?php foreach ($categories as $category): ?>
                                        <option value="<?php echo $category['id']; ?>"
                                            <?php echo (isset($_POST['category_id']) && $_POST['category_id'] == $category['id']) ? 'selected' : ''; ?>>
                                            <?php echo $category['name']; ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>

                        <div class="mt-4">
                            <label class="block text-sm font-medium text-gray-700 mb-2">Description *</label>
                            <textarea name="description" required rows="5"
                                class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500"
                                placeholder="Product description"><?php echo isset($_POST['description']) ? htmlspecialchars($_POST['description']) : ''; ?></textarea>
                        </div>
                    </div>

                    <!-- Product Images -->
                    <div>
                        <h2 class="text-xl font-semibold text-gray-800 mb-4">Product Images</h2>
                        <div class="border-2 border-dashed border-gray-300 rounded-lg p-6">
                            <div class="mb-4">
                                <div class="text-center mb-4">
                                    <i class="fas fa-images text-3xl text-gray-400 mb-2"></i>
                                    <p class="text-sm text-gray-600">Upload multiple product images</p>
                                    <p class="text-xs text-gray-500 mt-1">JPG, PNG, GIF, or WebP. Max 5MB per image.</p>
                                    <p class="text-xs text-gray-500">First image will be set as primary</p>
                                </div>

                                <!-- Image Upload Input -->
                                <div class="mb-4">
                                    <input type="file" name="product_images[]" accept="image/*" multiple
                                        class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500"
                                        onchange="previewImages(this)">
                                </div>

                                <!-- Image Previews -->
                                <div id="image-previews" class="grid grid-cols-2 md:grid-cols-4 gap-4 mt-6">
                                    <!-- Preview will be added here by JavaScript -->
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Pricing -->
                    <div>
                        <h2 class="text-xl font-semibold text-gray-800 mb-4">Pricing</h2>
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-2">Price (KES) *</label>
                                <input type="number" name="price" step="0.01" min="0" required
                                    class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500"
                                    value="<?php echo isset($_POST['price']) ? $_POST['price'] : ''; ?>">
                            </div>

                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-2">Original Price (KES)</label>
                                <input type="number" name="original_price" step="0.01" min="0"
                                    class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500"
                                    value="<?php echo isset($_POST['original_price']) ? $_POST['original_price'] : ''; ?>"
                                    placeholder="Leave empty if no discount">
                                <p class="text-xs text-gray-500 mt-1">For showing discounted prices</p>
                            </div>
                        </div>
                    </div>

                    <!-- Inventory -->
                    <div>
                        <h2 class="text-xl font-semibold text-gray-800 mb-4">Inventory</h2>
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-2">Stock Quantity *</label>
                                <input type="number" name="stock_quantity" min="0" required
                                    class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500"
                                    value="<?php echo isset($_POST['stock_quantity']) ? $_POST['stock_quantity'] : '0'; ?>">
                            </div>

                            <div class="flex items-center space-x-4 mt-6">
                                <label class="flex items-center">
                                    <input type="checkbox" name="in_stock" value="1"
                                        <?php echo (!isset($_POST['in_stock']) || $_POST['in_stock']) ? 'checked' : ''; ?>
                                        class="rounded border-gray-300 text-blue-600 focus:ring-blue-500">
                                    <span class="ml-2 text-sm text-gray-700">In Stock</span>
                                </label>

                                <label class="flex items-center">
                                    <input type="checkbox" name="featured" value="1"
                                        <?php echo (isset($_POST['featured']) && $_POST['featured']) ? 'checked' : ''; ?>
                                        class="rounded border-gray-300 text-blue-600 focus:ring-blue-500">
                                    <span class="ml-2 text-sm text-gray-700">Featured Product</span>
                                </label>
                            </div>
                        </div>
                    </div>

                    <!-- Form Actions -->
                    <div class="flex justify-end space-x-4 pt-6 border-t border-gray-200">
                        <a href="index.php" class="px-6 py-2 border border-gray-300 rounded-lg text-gray-700 hover:bg-gray-50">
                            Cancel
                        </a>
                        <button type="submit" class="px-6 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700">
                            Add Product
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script>
        function previewImages(input) {
            const previewContainer = document.getElementById('image-previews');
            previewContainer.innerHTML = '';

            if (input.files && input.files.length > 0) {
                for (let i = 0; i < input.files.length; i++) {
                    const reader = new FileReader();

                    reader.onload = function(e) {
                        const div = document.createElement('div');
                        div.className = 'relative group';

                        div.innerHTML = `
                            <img src="${e.target.result}" 
                                 class="w-full h-32 object-cover rounded-lg shadow-sm">
                            <div class="absolute inset-0 bg-black bg-opacity-50 flex items-center justify-center rounded-lg opacity-0 group-hover:opacity-100 transition-opacity">
                                <span class="text-white text-xs font-medium">Image ${i + 1}</span>
                            </div>
                        `;

                        previewContainer.appendChild(div);
                    }

                    reader.readAsDataURL(input.files[i]);
                }
            } else {
                previewContainer.innerHTML = '<p class="text-gray-500 text-center col-span-4">No images selected</p>';
            }
        }
    </script>
</body>

</html>