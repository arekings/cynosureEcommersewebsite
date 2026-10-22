<?php
$is_admin_page = true;
$page_title = "Edit Product";
include '../../config.php';
include '../../auth-config.php';
include '../../database.php';

requireAdminLogin('products/');
validateAdminRole();

$database = new Database();
$conn = $database->getConnection();

// Get product ID
if (!isset($_GET['id'])) {
    $_SESSION['error'] = 'Product ID not specified.';
    header('Location: index.php');
    exit;
}

$product_id = intval($_GET['id']);

// Get product data
$product = getProduct($conn, $product_id);
if (!$product) {
    $_SESSION['error'] = 'Product not found.';
    header('Location: index.php');
    exit;
}

// Get product images
$query = "SELECT * FROM product_images WHERE product_id = :product_id ORDER BY sort_order ASC, created_at ASC";
$stmt = $conn->prepare($query);
$stmt->bindParam(':product_id', $product_id);
$stmt->execute();
$product_images = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get categories for dropdown
$categories = getCategories($conn);

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $name = trim($_POST['name']);
    $description = trim($_POST['description']);
    $full_description = trim($_POST['full_description']);
    $price = floatval($_POST['price']);
    $original_price = !empty($_POST['original_price']) ? floatval($_POST['original_price']) : null;
    $category_id = intval($_POST['category_id']);
    $stock_quantity = intval($_POST['stock_quantity']);
    $in_stock = isset($_POST['in_stock']) ? 1 : 0;
    $featured = isset($_POST['featured']) ? 1 : 0;

    // Generate slug
    $slug = strtolower(trim(preg_replace('/[^A-Za-z0-9-]+/', '-', $name)));

    // Handle features (convert from textarea to JSON)
    $features = [];
    if (!empty($_POST['features'])) {
        $features = array_map('trim', explode("\n", $_POST['features']));
        $features = array_filter($features); // Remove empty lines
    }

    // Handle specifications (convert from textarea to JSON)
    $specifications = [];
    if (!empty($_POST['specifications'])) {
        $spec_lines = array_map('trim', explode("\n", $_POST['specifications']));
        $spec_lines = array_filter($spec_lines); // Remove empty lines

        foreach ($spec_lines as $line) {
            if (strpos($line, ':') !== false) {
                list($key, $value) = explode(':', $line, 2);
                $specifications[trim($key)] = trim($value);
            }
        }
    }

    try {
        // Start transaction
        $conn->beginTransaction();

        // Update product
        $query = "UPDATE products SET 
                  name = :name, slug = :slug, description = :description, full_description = :full_description, 
                  price = :price, original_price = :original_price, category_id = :category_id, 
                  stock_quantity = :stock_quantity, in_stock = :in_stock, featured = :featured, 
                  features = :features, specifications = :specifications, updated_at = NOW() 
                  WHERE id = :id";

        $stmt = $conn->prepare($query);
        $stmt->bindParam(':name', $name);
        $stmt->bindParam(':slug', $slug);
        $stmt->bindParam(':description', $description);
        $stmt->bindParam(':full_description', $full_description);
        $stmt->bindParam(':price', $price);
        $stmt->bindParam(':original_price', $original_price);
        $stmt->bindParam(':category_id', $category_id);
        $stmt->bindParam(':stock_quantity', $stock_quantity);
        $stmt->bindParam(':in_stock', $in_stock);
        $stmt->bindParam(':featured', $featured);
        $stmt->bindParam(':features', json_encode($features));
        $stmt->bindParam(':specifications', json_encode($specifications));
        $stmt->bindParam(':id', $product_id);

        if (!$stmt->execute()) {
            throw new Exception('Failed to update product');
        }

        // Handle image removal
        if (!empty($_POST['remove_images'])) {
            $remove_ids = json_decode($_POST['remove_images'], true);
            if (is_array($remove_ids) && !empty($remove_ids)) {
                // Get image URLs to delete files
                $placeholders = str_repeat('?,', count($remove_ids) - 1) . '?';
                $query = "SELECT image_url FROM product_images WHERE id IN ($placeholders)";
                $stmt = $conn->prepare($query);
                $stmt->execute($remove_ids);
                $images_to_delete = $stmt->fetchAll(PDO::FETCH_COLUMN);

                // Delete image files
                foreach ($images_to_delete as $image_url) {
                    $file_path = '../../' . $image_url;
                    if (file_exists($file_path) && !str_contains($image_url, 'placeholder')) {
                        unlink($file_path);
                    }
                }

                // Delete from database
                $query = "DELETE FROM product_images WHERE id IN ($placeholders)";
                $stmt = $conn->prepare($query);
                $stmt->execute($remove_ids);
            }
        }

        // Handle image reordering
        if (!empty($_POST['image_order'])) {
            $image_order = json_decode($_POST['image_order'], true);
            if (is_array($image_order) && !empty($image_order)) {
                // Reset all to not primary first
                $query = "UPDATE product_images SET is_primary = 0 WHERE product_id = :product_id";
                $stmt = $conn->prepare($query);
                $stmt->bindParam(':product_id', $product_id);
                $stmt->execute();

                // Update order and primary status
                foreach ($image_order as $index => $image_id) {
                    $is_primary = ($index === 0) ? 1 : 0;
                    $query = "UPDATE product_images SET sort_order = :sort_order, is_primary = :is_primary WHERE id = :id";
                    $stmt = $conn->prepare($query);
                    $stmt->bindParam(':sort_order', $index);
                    $stmt->bindParam(':is_primary', $is_primary);
                    $stmt->bindParam(':id', $image_id);
                    $stmt->execute();
                }
            }
        }

        // Handle new image uploads
        if (!empty($_FILES['product_images']['name'][0])) {
            createAssetsDirectory();

            $upload_dir = '../../assets/images/products/';
            $allowed_types = ['image/jpeg', 'image/jpg', 'image/png', 'image/gif', 'image/webp'];
            $max_size = 5 * 1024 * 1024; // 5MB

            $images = $_FILES['product_images'];

            // Get current image count for sort order
            $query = "SELECT COUNT(*) as count FROM product_images WHERE product_id = :product_id";
            $stmt = $conn->prepare($query);
            $stmt->bindParam(':product_id', $product_id);
            $stmt->execute();
            $result = $stmt->fetch(PDO::FETCH_ASSOC);
            $current_count = $result['count'];

            $query = "INSERT INTO product_images (product_id, image_url, sort_order) VALUES (:product_id, :image_url, :sort_order)";
            $stmt = $conn->prepare($query);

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
                    $filename = $slug . '-' . uniqid() . '.' . $file_extension;
                    $file_path = $upload_dir . $filename;

                    // Move uploaded file
                    if (move_uploaded_file($images['tmp_name'][$i], $file_path)) {
                        $image_url = 'assets/images/products/' . $filename;
                        $sort_order = $current_count + $i;

                        $stmt->bindParam(':product_id', $product_id);
                        $stmt->bindParam(':image_url', $image_url);
                        $stmt->bindParam(':sort_order', $sort_order);
                        $stmt->execute();
                    }
                }
            }
        }

        // Commit transaction
        $conn->commit();

        $_SESSION['success'] = 'Product updated successfully!';
        logAdminAction($conn, 'product_edit', "Updated product: $name (ID: $product_id)");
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

// Decode JSON fields for form
$features = json_decode($product['features'] ?? '[]', true);
$specifications = json_decode($product['specifications'] ?? '[]', true);
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $page_title; ?> - <?php echo SITE_NAME; ?></title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/Sortable/1.14.0/Sortable.min.css">
    <script src="https://cdnjs.cloudflare.com/ajax/libs/Sortable/1.14.0/Sortable.min.js"></script>
</head>

<body class="bg-gray-100">
    <?php include '../header.php'; ?>

    <div class="container mx-auto px-4 py-8">
        <div class="max-w-4xl mx-auto">
            <div class="flex items-center mb-6">
                <a href="index.php" class="text-blue-600 hover:text-blue-800 mr-4">
                    <i class="fas fa-arrow-left"></i>
                </a>
                <h1 class="text-3xl font-bold text-gray-800">Edit Product</h1>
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
                    <input type="hidden" name="remove_images" id="remove_images" value="[]">
                    <input type="hidden" name="image_order" id="image_order" value="[]">

                    <!-- Basic Information -->
                    <div>
                        <h2 class="text-xl font-semibold text-gray-800 mb-4">Basic Information</h2>
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-2">Product Name *</label>
                                <input type="text" name="name" required
                                    class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500"
                                    value="<?php echo htmlspecialchars($product['name']); ?>">
                            </div>

                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-2">Category *</label>
                                <select name="category_id" required
                                    class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500">
                                    <option value="">Select Category</option>
                                    <?php foreach ($categories as $category): ?>
                                        <option value="<?php echo $category['id']; ?>"
                                            <?php echo $product['category_id'] == $category['id'] ? 'selected' : ''; ?>>
                                            <?php echo $category['name']; ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>

                        <div class="mt-4">
                            <label class="block text-sm font-medium text-gray-700 mb-2">Short Description *</label>
                            <textarea name="description" required rows="3"
                                class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500"
                                placeholder="Brief description for product listings"><?php echo htmlspecialchars($product['description']); ?></textarea>
                        </div>

                        <div class="mt-4">
                            <label class="block text-sm font-medium text-gray-700 mb-2">Full Description</label>
                            <textarea name="full_description" rows="5"
                                class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500"
                                placeholder="Detailed product description"><?php echo htmlspecialchars($product['full_description']); ?></textarea>
                        </div>
                    </div>

                    <!-- Product Images -->
                    <div>
                        <h2 class="text-xl font-semibold text-gray-800 mb-4">Product Images</h2>
                        <div class="border-2 border-dashed border-gray-300 rounded-lg p-6">
                            <!-- Current Images -->
                            <?php if (!empty($product_images)): ?>
                                <div class="mb-6">
                                    <p class="text-sm font-medium text-gray-700 mb-3">Current Images (Drag to reorder, first image is primary)</p>
                                    <div id="current-images" class="grid grid-cols-2 md:grid-cols-4 gap-4">
                                        <?php foreach ($product_images as $image): ?>
                                            <div class="image-item relative group" data-id="<?php echo $image['id']; ?>">
                                                <img src="../../<?php echo $image['image_url']; ?>"
                                                    alt="Product Image"
                                                    class="w-full h-32 object-cover rounded-lg shadow-sm">
                                                <div class="absolute inset-0 bg-black bg-opacity-50 flex items-center justify-center rounded-lg opacity-0 group-hover:opacity-100 transition-opacity">
                                                    <?php if ($image['is_primary']): ?>
                                                        <span class="text-yellow-400 text-xs font-medium mr-2">
                                                            <i class="fas fa-star"></i> Primary
                                                        </span>
                                                    <?php endif; ?>
                                                    <button type="button" onclick="removeCurrentImage(<?php echo $image['id']; ?>, this)"
                                                        class="bg-red-600 text-white p-1 rounded text-xs hover:bg-red-700">
                                                        <i class="fas fa-trash"></i>
                                                    </button>
                                                </div>
                                            </div>
                                        <?php endforeach; ?>
                                    </div>
                                </div>
                            <?php endif; ?>

                            <!-- Upload New Images -->
                            <div>
                                <p class="text-sm font-medium text-gray-700 mb-3">Upload New Images</p>
                                <div class="text-center border-2 border-dashed border-gray-300 rounded-lg p-4">
                                    <i class="fas fa-cloud-upload-alt text-2xl text-gray-400 mb-2"></i>
                                    <p class="text-sm text-gray-600">Choose new product images</p>
                                    <p class="text-xs text-gray-500 mt-1">JPG, PNG, GIF, or WebP. Max 5MB per image.</p>
                                    <input type="file" name="product_images[]" accept="image/*" multiple
                                        class="w-full mt-2 px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500"
                                        onchange="previewNewImages(this)">
                                    <div id="new-images-preview" class="mt-4 grid grid-cols-2 md:grid-cols-4 gap-4">
                                        <!-- New image previews will be added here -->
                                    </div>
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
                                    value="<?php echo $product['price']; ?>">
                            </div>

                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-2">Original Price (KES)</label>
                                <input type="number" name="original_price" step="0.01" min="0"
                                    class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500"
                                    value="<?php echo $product['original_price']; ?>"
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
                                    value="<?php echo $product['stock_quantity']; ?>">
                            </div>

                            <div class="flex items-center space-x-4 mt-6">
                                <label class="flex items-center">
                                    <input type="checkbox" name="in_stock" value="1"
                                        <?php echo $product['in_stock'] ? 'checked' : ''; ?>
                                        class="rounded border-gray-300 text-blue-600 focus:ring-blue-500">
                                    <span class="ml-2 text-sm text-gray-700">In Stock</span>
                                </label>

                                <label class="flex items-center">
                                    <input type="checkbox" name="featured" value="1"
                                        <?php echo $product['featured'] ? 'checked' : ''; ?>
                                        class="rounded border-gray-300 text-blue-600 focus:ring-blue-500">
                                    <span class="ml-2 text-sm text-gray-700">Featured Product</span>
                                </label>
                            </div>
                        </div>
                    </div>

                    <!-- Features & Specifications -->
                    <div>
                        <h2 class="text-xl font-semibold text-gray-800 mb-4">Features & Specifications</h2>
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-2">Key Features</label>
                                <textarea name="features" rows="4"
                                    class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500"
                                    placeholder="Enter each feature on a new line"><?php echo implode("\n", $features); ?></textarea>
                                <p class="text-xs text-gray-500 mt-1">One feature per line</p>
                            </div>

                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-2">Specifications</label>
                                <textarea name="specifications" rows="4"
                                    class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500"
                                    placeholder="Format: Key: Value (one per line)"><?php
                                                                                    foreach ($specifications as $key => $value) {
                                                                                        echo htmlspecialchars("$key: $value\n");
                                                                                    }
                                                                                    ?></textarea>
                                <p class="text-xs text-gray-500 mt-1">Format: Key: Value (one per line)</p>
                            </div>
                        </div>
                    </div>

                    <!-- Form Actions -->
                    <div class="flex justify-end space-x-4 pt-6 border-t border-gray-200">
                        <a href="index.php" class="px-6 py-2 border border-gray-300 rounded-lg text-gray-700 hover:bg-gray-50">
                            Cancel
                        </a>
                        <button type="submit" class="px-6 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700">
                            Update Product
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script>
        // Initialize Sortable for image reordering
        const currentImages = document.getElementById('current-images');
        if (currentImages) {
            new Sortable(currentImages, {
                animation: 150,
                ghostClass: 'bg-blue-50',
                onEnd: function() {
                    updateImageOrder();
                }
            });
        }

        function updateImageOrder() {
            const imageItems = document.querySelectorAll('#current-images .image-item');
            const order = Array.from(imageItems).map(item => item.getAttribute('data-id'));
            document.getElementById('image_order').value = JSON.stringify(order);
        }

        // Initialize with current order
        updateImageOrder();

        const removedImages = [];

        function removeCurrentImage(imageId, button) {
            if (confirm('Are you sure you want to remove this image?')) {
                removedImages.push(imageId);
                document.getElementById('remove_images').value = JSON.stringify(removedImages);

                // Remove from DOM
                button.closest('.image-item').remove();
                updateImageOrder();
            }
        }

        function previewNewImages(input) {
            const previewContainer = document.getElementById('new-images-preview');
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
                                <span class="text-white text-xs font-medium">New Image ${i + 1}</span>
                            </div>
                        `;

                        previewContainer.appendChild(div);
                    }

                    reader.readAsDataURL(input.files[i]);
                }
            }
        }
    </script>
</body>

</html>