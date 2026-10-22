<?php
$page_title = "Product Details";

require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../database.php';

// Get product ID from URL
$product_id = isset($_GET['id']) ? intval($_GET['id']) : 0;

// Get database connection before any output so failures render a clean page.
$conn = db_connect_or_exit();

include 'header.php';

// Get product from database
$product = getProduct($conn, $product_id);

// Redirect if product not found
if (!$product) {
    header('Location: products.php');
    exit;
}

// Get product images from database
$query = "SELECT * FROM product_images WHERE product_id = :product_id ORDER BY is_primary DESC, sort_order ASC";
$stmt = $conn->prepare($query);
$stmt->bindParam(':product_id', $product_id);
$stmt->execute();
$product_images = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Resolve stored image paths against the site base URL.
foreach ($product_images as &$img) {
    $img['image_url'] = product_image_url($img['image_url']);
}
unset($img);

// Update page title
$page_title = $product['name'] . " - Product Details";

// Decode JSON fields
$features = json_decode($product['features'] ?? '[]', true);
$specifications = json_decode($product['specifications'] ?? '[]', true);

// Generate Schema.org structured data for product
$product_schema = [
    '@context' => 'https://schema.org',
    '@type' => 'Product',
    'name' => htmlspecialchars($product['name']),
    'description' => htmlspecialchars($product['full_description'] ?? $product['description'] ?? ''),
    'image' => !empty($product_images) ? array_map(function ($img) {
        return $img['image_url'];
    }, $product_images) : [],
    'sku' => $product['sku'] ?? '',
    'mpn' => $product['id'] ?? '',
    'brand' => [
        '@type' => 'Brand',
        'name' => 'Cynosure Market'
    ],
    'offers' => [
        '@type' => 'Offer',
        'url' => 'https://cynosureventures.co.ke/product-detail.php?id=' . $product['id'],
        'priceCurrency' => 'KES',
        'price' => $product['price'] ?? 0,
        'priceValidUntil' => date('Y-m-d', strtotime('+1 year')),
        'availability' => $product['in_stock'] ? 'https://schema.org/InStock' : 'https://schema.org/OutOfStock',
        'seller' => [
            '@type' => 'Organization',
            'name' => 'Cynosure Market'
        ]
    ],
    'aggregateRating' => [
        '@type' => 'AggregateRating',
        'ratingValue' => '4.8',
        'reviewCount' => '24'
    ]
];

// Add category if available
if (!empty($product['category_name'])) {
    $product_schema['category'] = htmlspecialchars($product['category_name']);
}
?>

<!-- Schema.org Structured Data for Product -->
<script type="application/ld+json">
<?php echo json_encode($product_schema, JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT); ?>
</script>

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
            <li>
                <div class="flex items-center">
                    <i class="fas fa-chevron-right text-gray-400"></i>
                    <a href="products.php" class="ml-1 text-sm font-medium text-gray-700 hover:text-blue-600 md:ml-2">Products</a>
                </div>
            </li>
            <li aria-current="page">
                <div class="flex items-center">
                    <i class="fas fa-chevron-right text-gray-400"></i>
                    <span class="ml-1 text-sm font-medium text-gray-500 md:ml-2"><?php echo htmlspecialchars($product['name']); ?></span>
                </div>
            </li>
        </ol>
    </nav>

    <div class="flex flex-col lg:flex-row gap-8">
        <!-- Product Images -->
        <div class="lg:w-1/2">
            <div class="bg-white p-6 rounded-lg shadow-sm">
                <!-- Main Image -->
                <div class="h-96 rounded-lg mb-4 overflow-hidden relative">
                    <?php if (!empty($product_images)):
                        $primary_image = $product_images[0];
                    ?>
                        <img src="<?php echo htmlspecialchars($primary_image['image_url']); ?>"
                            alt="<?php echo htmlspecialchars($product['name']); ?>"
                            class="w-full h-full object-cover main-product-image hover:scale-105 transition-transform duration-300 cursor-zoom-in"
                            id="main-product-image"
                            onclick="openImageModal('<?php echo htmlspecialchars($primary_image['image_url']); ?>')">

                        <!-- Image Navigation for Mobile -->
                        <div class="lg:hidden absolute bottom-4 left-1/2 transform -translate-x-1/2 flex space-x-2">
                            <button onclick="prevImage()" class="bg-white bg-opacity-80 p-2 rounded-full shadow-md">
                                <i class="fas fa-chevron-left text-gray-700"></i>
                            </button>
                            <button onclick="nextImage()" class="bg-white bg-opacity-80 p-2 rounded-full shadow-md">
                                <i class="fas fa-chevron-right text-gray-700"></i>
                            </button>
                        </div>

                        <!-- Zoom Indicator -->
                        <div class="absolute top-4 right-4 bg-black bg-opacity-50 text-white p-2 rounded-full">
                            <i class="fas fa-search-plus"></i>
                        </div>
                    <?php else: ?>
                        <div class="w-full h-full bg-gradient-to-br from-blue-100 to-blue-200 flex items-center justify-center">
                            <div class="text-center">
                                <i class="fas fa-image text-6xl text-gray-400 mb-4"></i>
                                <span class="text-gray-600 font-medium text-lg">No Image Available</span>
                            </div>
                        </div>
                    <?php endif; ?>
                </div>

                <!-- Thumbnails -->
                <?php if (!empty($product_images)): ?>
                    <div class="grid grid-cols-4 md:grid-cols-6 gap-2" id="thumbnail-container">
                        <?php foreach ($product_images as $index => $image): ?>
                            <div class="h-20 bg-gray-100 rounded flex items-center justify-center overflow-hidden cursor-pointer group relative <?php echo $index === 0 ? 'border-2 border-blue-500' : 'border border-gray-200'; ?>"
                                onclick="changeMainImage('<?php echo htmlspecialchars($image['image_url']); ?>', <?php echo $index; ?>)"
                                data-index="<?php echo $index; ?>">
                                <img src="<?php echo htmlspecialchars($image['image_url']); ?>"
                                    alt="<?php echo htmlspecialchars($product['name']); ?> - Image <?php echo $index + 1; ?>"
                                    class="w-full h-full object-cover group-hover:scale-110 transition-transform duration-200">

                                <!-- Hover Overlay -->
                                <div class="absolute inset-0 bg-black bg-opacity-0 group-hover:bg-opacity-20 transition-all duration-200"></div>

                                <!-- Primary Badge -->
                                <?php if ($image['is_primary']): ?>
                                    <div class="absolute top-1 right-1 bg-blue-600 text-white text-[10px] font-semibold px-1.5 py-0.5 rounded">
                                        Main
                                    </div>
                                <?php endif; ?>
                            </div>
                        <?php endforeach; ?>
                    </div>

                    <!-- Image Counter -->
                    <div class="text-center mt-3 text-sm text-gray-600">
                        <span id="current-image">1</span> of <?php echo count($product_images); ?> images
                    </div>
                <?php endif; ?>
            </div>

            <!-- Share Buttons -->
            <div class="mt-4 bg-white p-4 rounded-lg shadow-sm">
                <h3 class="font-semibold text-gray-800 mb-3">Share this product</h3>
                <div class="flex space-x-3">
                    <button onclick="shareOnFacebook()" class="flex-1 bg-blue-600 text-white py-2 rounded hover:bg-blue-700 transition-colors flex items-center justify-center">
                        <i class="fab fa-facebook-f mr-2"></i> Facebook
                    </button>
                    <button onclick="shareOnTwitter()" class="flex-1 bg-blue-400 text-white py-2 rounded hover:bg-blue-500 transition-colors flex items-center justify-center">
                        <i class="fab fa-twitter mr-2"></i> Twitter
                    </button>
                    <button onclick="shareOnWhatsApp()" class="flex-1 bg-green-500 text-white py-2 rounded hover:bg-green-600 transition-colors flex items-center justify-center">
                        <i class="fab fa-whatsapp mr-2"></i> WhatsApp
                    </button>
                </div>
            </div>
        </div>

        <!-- Product Info -->
        <div class="lg:w-1/2">
            <div class="bg-white p-6 rounded-lg shadow-sm">
                <span class="bg-blue-100 text-blue-800 px-3 py-1 rounded-full text-sm">
                    <?php echo htmlspecialchars($product['category_name']); ?>
                </span>
                <h1 class="text-3xl font-bold mt-4 mb-2"><?php echo htmlspecialchars($product['name']); ?></h1>

                <div class="flex flex-wrap items-center gap-x-6 gap-y-2 mb-4 text-sm text-gray-500">
                    <span>
                        <i class="fas fa-eye mr-1"></i> <?php echo (int) $product['views_count']; ?> views
                    </span>
                    <span>
                        <i class="fas fa-shopping-cart mr-1"></i> <?php echo (int) $product['sales_count']; ?> sold
                    </span>
                    <span>
                        <i class="fas fa-box mr-1"></i> <?php echo (int) $product['stock_quantity']; ?> in stock
                    </span>
                </div>

                <div class="mb-4">
                    <?php if ($product['original_price'] && $product['original_price'] > $product['price']): ?>
                        <div class="flex items-center">
                            <span class="text-2xl font-bold text-blue-700">KES <?php echo number_format($product['price'], 2); ?></span>
                            <span class="text-lg text-gray-500 line-through ml-2">KES <?php echo number_format($product['original_price'], 2); ?></span>
                            <span class="bg-brand-50 text-brand-800 text-sm font-medium ml-2 px-2 py-1 rounded">
                                Save KES <?php echo number_format($product['original_price'] - $product['price'], 2); ?>
                                (<?php echo round((($product['original_price'] - $product['price']) / $product['original_price']) * 100); ?>%)
                            </span>
                        </div>
                    <?php else: ?>
                        <span class="text-2xl font-bold text-blue-700">KES <?php echo number_format($product['price'], 2); ?></span>
                    <?php endif; ?>
                </div>

                <div class="mb-6">
                    <p class="text-gray-700 leading-relaxed"><?php echo htmlspecialchars($product['full_description']); ?></p>
                </div>

                <!-- Product Features -->
                <?php if (!empty($features)): ?>
                    <div class="mb-6">
                        <h3 class="font-semibold mb-2">Key Features:</h3>
                        <ul class="list-disc list-inside text-gray-600 space-y-1">
                            <?php foreach ($features as $feature): ?>
                                <li class="flex items-start">
                                    <i class="fas fa-check text-green-500 mr-2 mt-1"></i>
                                    <span><?php echo htmlspecialchars($feature); ?></span>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                <?php endif; ?>

                <!-- Quantity & Add to Cart -->
                <div class="mb-6">
                    <label class="block text-sm font-medium mb-2">Quantity:</label>
                    <div class="flex items-center space-x-4">
                        <div class="flex border border-gray-300 rounded-lg overflow-hidden">
                            <button type="button" class="px-4 py-2 decrement-quantity hover:bg-gray-100 bg-gray-50">
                                <i class="fas fa-minus"></i>
                            </button>
                            <input type="number" id="quantity" value="1" min="1" max="<?php echo $product['stock_quantity']; ?>"
                                class="w-20 text-center border-x border-gray-300 focus:outline-none focus:ring-2 focus:ring-blue-500 py-2">
                            <button type="button" class="px-4 py-2 increment-quantity hover:bg-gray-100 bg-gray-50">
                                <i class="fas fa-plus"></i>
                            </button>
                        </div>
                        <span class="<?php echo $product['in_stock'] ? 'text-green-600' : 'text-red-600'; ?> font-medium flex items-center">
                            <i class="fas fa-<?php echo $product['in_stock'] ? 'check-circle' : 'times-circle'; ?> mr-2"></i>
                            <?php echo $product['in_stock'] ? 'In Stock (' . $product['stock_quantity'] . ' available)' : 'Out of Stock'; ?>
                        </span>
                    </div>
                </div>

                <!-- Add to Cart & Wishlist -->
                <div class="flex space-x-4 mb-6">
                    <button onclick="addToCart(<?php echo $product['id']; ?>, parseInt(document.getElementById('quantity').value), this)"
                        class="flex-1 bg-blue-600 text-white py-3 rounded-lg font-semibold hover:bg-blue-700 transition-colors flex items-center justify-center <?php echo !$product['in_stock'] ? 'opacity-50 cursor-not-allowed' : ''; ?>"
                        <?php echo !$product['in_stock'] ? 'disabled' : ''; ?>>
                        <i class="fas fa-cart-plus mr-2"></i>
                        <?php echo $product['in_stock'] ? 'Add to Cart' : 'Out of Stock'; ?>
                    </button>
                </div>

                <!-- Additional Info -->
                <div class="grid grid-cols-2 gap-4 text-sm text-gray-600">
                    <div class="flex items-center">
                        <i class="fas fa-shipping-fast text-blue-600 mr-2"></i>
                        <span>Free shipping on orders over KES 5,000</span>
                    </div>
                    <div class="flex items-center">
                        <i class="fas fa-undo text-blue-600 mr-2"></i>
                        <span>30-day return policy</span>
                    </div>
                    <div class="flex items-center">
                        <i class="fas fa-shield-alt text-blue-600 mr-2"></i>
                        <span>Secure payment</span>
                    </div>
                    <div class="flex items-center">
                        <i class="fas fa-headset text-blue-600 mr-2"></i>
                        <span>Support Mon-Fri 8am-6pm</span>
                    </div>
                </div>
            </div>

            <!-- Additional Info Tabs -->
            <div class="mt-6 bg-white rounded-lg shadow-sm">
                <div class="border-b">
                    <nav class="flex flex-wrap" id="tabs-nav">
                        <button class="tab-button px-4 py-3 font-medium border-b-2 border-blue-600 text-blue-600" data-tab="description">
                            Description
                        </button>
                        <?php if (!empty($specifications)): ?>
                            <button class="tab-button px-4 py-3 font-medium text-gray-600 hover:text-blue-600" data-tab="specifications">
                                Specifications
                            </button>
                        <?php endif; ?>
                        <button class="tab-button px-4 py-3 font-medium text-gray-600 hover:text-blue-600" data-tab="shipping">
                            Shipping & Returns
                        </button>
                    </nav>
                </div>

                <div class="p-6">
                    <div id="description" class="tab-content">
                        <h3 class="font-semibold text-lg text-gray-800 mb-3">Product Description</h3>
                        <p class="text-gray-700 leading-relaxed"><?php echo htmlspecialchars($product['full_description']); ?></p>

                        <?php if (!empty($features)): ?>
                            <div class="mt-4">
                                <h4 class="font-medium text-gray-800 mb-2">Key Features</h4>
                                <ul class="list-disc list-inside text-gray-600 space-y-1">
                                    <?php foreach ($features as $feature): ?>
                                        <li><?php echo htmlspecialchars($feature); ?></li>
                                    <?php endforeach; ?>
                                </ul>
                            </div>
                        <?php endif; ?>
                    </div>

                    <?php if (!empty($specifications)): ?>
                        <div id="specifications" class="tab-content hidden">
                            <h3 class="font-semibold text-lg text-gray-800 mb-4">Product Specifications</h3>
                            <div class="space-y-3">
                                <?php foreach ($specifications as $key => $value): ?>
                                    <div class="flex border-b border-gray-100 pb-3">
                                        <span class="font-medium text-gray-700 w-1/3 capitalize"><?php echo htmlspecialchars(str_replace('_', ' ', $key)); ?></span>
                                        <span class="text-gray-600 w-2/3"><?php echo htmlspecialchars($value); ?></span>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    <?php endif; ?>

                    <div id="shipping" class="tab-content hidden">
                        <h3 class="font-semibold text-lg text-gray-800 mb-4">Shipping & Returns</h3>
                        <div class="space-y-6">
                            <div class="p-4 bg-blue-50 rounded-lg">
                                <div class="flex items-center mb-2">
                                    <i class="fas fa-shipping-fast text-blue-600 text-xl mr-4"></i>
                                    <div>
                                        <h5 class="font-semibold text-gray-800">Standard Delivery</h5>
                                        <p class="text-gray-600 text-sm">3-5 business days - KES 200</p>
                                    </div>
                                </div>
                            </div>
                            <div class="p-4 bg-green-50 rounded-lg">
                                <div class="flex items-center mb-2">
                                    <i class="fas fa-bolt text-green-600 text-xl mr-4"></i>
                                    <div>
                                        <h5 class="font-semibold text-gray-800">Express Delivery</h5>
                                        <p class="text-gray-600 text-sm">1-2 business days - KES 500</p>
                                    </div>
                                </div>
                            </div>
                            <div class="p-4 bg-blue-50 rounded-lg">
                                <div class="flex items-center mb-2">
                                    <i class="fas fa-truck text-blue-600 text-xl mr-4"></i>
                                    <div>
                                        <h5 class="font-semibold text-gray-800">Free Delivery</h5>
                                        <p class="text-gray-600 text-sm">Orders over KES 5,000</p>
                                    </div>
                                </div>
                            </div>

                            <div class="border-t border-gray-200 pt-4">
                                <h4 class="font-semibold text-gray-800 mb-2">Return Policy</h4>
                                <ul class="list-disc list-inside text-gray-600 space-y-2">
                                    <li>30-day return policy from date of delivery</li>
                                    <li>Items must be unused and in original packaging</li>
                                    <li>Refunds will be processed within 5-7 business days</li>
                                    <li>Return shipping is the customer's responsibility</li>
                                    <li>Some items may not be eligible for return (e.g., perishable goods)</li>
                                </ul>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Related Products (Placeholder) -->
            <div class="mt-6">
                <h3 class="text-xl font-semibold text-gray-800 mb-4">You May Also Like</h3>
                <div class="grid grid-cols-2 md:grid-cols-3 gap-4">
                    <?php for ($i = 1; $i <= 3; $i++): ?>
                        <div class="bg-white rounded-lg shadow-sm border border-gray-200 overflow-hidden hover:shadow-md transition-shadow">
                            <div class="h-32 bg-gradient-to-br from-blue-100 to-blue-200"></div>
                            <div class="p-3">
                                <h4 class="font-medium text-sm text-gray-800 mb-1">Related Product <?php echo $i; ?></h4>
                                <p class="text-blue-700 font-semibold text-sm">KES <?php echo number_format(rand(100, 1000), 2); ?></p>
                                <button class="w-full mt-2 bg-gray-800 text-white text-xs py-1 rounded hover:bg-gray-900">
                                    View Details
                                </button>
                            </div>
                        </div>
                    <?php endfor; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Image Modal -->
<div id="imageModal" class="fixed inset-0 bg-black bg-opacity-90 z-50 hidden flex items-center justify-center p-4">
    <div class="relative max-w-4xl max-h-full">
        <button onclick="closeImageModal()" class="absolute top-4 right-4 text-white text-2xl z-10">
            <i class="fas fa-times"></i>
        </button>
        <button onclick="prevImageModal()" class="absolute left-4 top-1/2 transform -translate-y-1/2 text-white text-2xl z-10">
            <i class="fas fa-chevron-left"></i>
        </button>
        <button onclick="nextImageModal()" class="absolute right-4 top-1/2 transform -translate-y-1/2 text-white text-2xl z-10">
            <i class="fas fa-chevron-right"></i>
        </button>
        <img id="modalImage" class="max-w-full max-h-screen object-contain">
    </div>
</div>

<script>
    // Quantity controls
    document.querySelector('.increment-quantity').addEventListener('click', function() {
        const quantityInput = document.getElementById('quantity');
        const max = parseInt(quantityInput.max);
        if (quantityInput.value < max) {
            quantityInput.value = parseInt(quantityInput.value) + 1;
        }
    });

    document.querySelector('.decrement-quantity').addEventListener('click', function() {
        const quantityInput = document.getElementById('quantity');
        if (quantityInput.value > 1) {
            quantityInput.value = parseInt(quantityInput.value) - 1;
        }
    });

    // Tab functionality
    document.querySelectorAll('.tab-button').forEach(button => {
        button.addEventListener('click', function() {
            // Remove active class from all tabs
            document.querySelectorAll('.tab-button').forEach(btn => {
                btn.classList.remove('border-b-2', 'border-blue-600', 'text-blue-600');
                btn.classList.add('text-gray-600');
            });

            // Add active class to clicked tab
            this.classList.add('border-b-2', 'border-blue-600', 'text-blue-600');
            this.classList.remove('text-gray-600');

            // Hide all tab content
            document.querySelectorAll('.tab-content').forEach(content => {
                content.classList.add('hidden');
            });

            // Show selected tab content
            const tabId = this.getAttribute('data-tab');
            document.getElementById(tabId).classList.remove('hidden');
        });
    });

    // Share functions
    function shareOnFacebook() {
        const url = encodeURIComponent(window.location.href);
        const text = encodeURIComponent("Check out this product: <?php echo htmlspecialchars($product['name']); ?>");
        window.open(`https://www.facebook.com/sharer/sharer.php?u=${url}&quote=${text}`, '_blank');
    }

    function shareOnTwitter() {
        const url = encodeURIComponent(window.location.href);
        const text = encodeURIComponent("Check out this product: <?php echo htmlspecialchars($product['name']); ?>");
        window.open(`https://twitter.com/intent/tweet?url=${url}&text=${text}`, '_blank');
    }

    function shareOnWhatsApp() {
        const url = encodeURIComponent(window.location.href);
        const text = encodeURIComponent("Check out this product: <?php echo htmlspecialchars($product['name']); ?>");
        window.open(`https://wa.me/?text=${text}%20${url}`, '_blank');
    }

    // Add to Cart function
    const csrfToken = '<?php echo e(csrf_token()); ?>';


    function addToCart(productId, quantity, button) {
        const originalText = button.innerHTML;
        button.innerHTML = '<i class="fas fa-spinner fa-spin mr-1"></i> Adding...';
        button.disabled = true;

        fetch('add-to-cart.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded',
            },
            body: `product_id=${productId}&quantity=${quantity}&csrf_token=` + encodeURIComponent(csrfToken)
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
                alert(data.message || 'Failed to add product to cart');
                setTimeout(() => {
                    button.innerHTML = originalText;
                    button.disabled = false;
                }, 2000);
            }
        })
        .catch(error => {
            console.error('Error:', error);
            button.innerHTML = '<i class="fas fa-times mr-1"></i> Error';
            alert('An error occurred while adding the product to cart');
            setTimeout(() => {
                button.innerHTML = originalText;
                button.disabled = false;
            }, 2000);
        });
    }

    // Image navigation functionality (from original code)
    let currentImageIndex = 0;
    const productImages = <?php echo json_encode($product_images); ?>;
    const imageCount = productImages.length;

    // Initialize with first image active
    updateCurrentImage();

    function changeMainImage(imageUrl, index) {
        currentImageIndex = index;
        document.getElementById('main-product-image').src = imageUrl;
        updateCurrentImage();

        // Update active thumbnail
        document.querySelectorAll('#thumbnail-container > div').forEach((thumb, i) => {
            if (i === index) {
                thumb.classList.add('border-2', 'border-blue-500');
                thumb.classList.remove('border', 'border-gray-200');
            } else {
                thumb.classList.remove('border-2', 'border-blue-500');
                thumb.classList.add('border', 'border-gray-200');
            }
        });
    }

    function prevImage() {
        if (currentImageIndex > 0) {
            currentImageIndex--;
            changeMainImage(productImages[currentImageIndex].image_url, currentImageIndex);
        }
    }

    function nextImage() {
        if (currentImageIndex < imageCount - 1) {
            currentImageIndex++;
            changeMainImage(productImages[currentImageIndex].image_url, currentImageIndex);
        }
    }

    function updateCurrentImage() {
        document.getElementById('current-image').textContent = currentImageIndex + 1;
    }

    // Image Modal Functions
    function openImageModal(imageUrl) {
        if (imageCount > 0) {
            document.getElementById('modalImage').src = productImages[currentImageIndex].image_url;
            document.getElementById('imageModal').classList.remove('hidden');
            document.body.style.overflow = 'hidden';
        }
    }

    function closeImageModal() {
        document.getElementById('imageModal').classList.add('hidden');
        document.body.style.overflow = 'auto';
    }

    function prevImageModal() {
        if (currentImageIndex > 0) {
            currentImageIndex--;
        } else {
            currentImageIndex = imageCount - 1;
        }
        document.getElementById('modalImage').src = productImages[currentImageIndex].image_url;
        updateCurrentImage();
    }

    function nextImageModal() {
        if (currentImageIndex < imageCount - 1) {
            currentImageIndex++;
        } else {
            currentImageIndex = 0;
        }
        document.getElementById('modalImage').src = productImages[currentImageIndex].image_url;
        updateCurrentImage();
    }

    // Keyboard navigation for image modal
    document.addEventListener('keydown', (e) => {
        if (document.getElementById('imageModal').classList.contains('hidden')) return;

        if (e.key === 'Escape') closeImageModal();
        if (e.key === 'ArrowLeft') prevImageModal();
        if (e.key === 'ArrowRight') nextImageModal();
    });
</script>

<style>
    /* Custom scrollbar for thumbnails */
    #thumbnail-container {
        scrollbar-width: thin;
        scrollbar-color: #d1d5db #f3f4f6;
    }

    #thumbnail-container::-webkit-scrollbar {
        height: 4px;
    }

    #thumbnail-container::-webkit-scrollbar-track {
        background: #f3f4f6;
    }

    #thumbnail-container::-webkit-scrollbar-thumb {
        background-color: #d1d5db;
        border-radius: 20px;
    }

    /* Image modal animation */
    #imageModal {
        animation: fadeIn 0.3s ease-out;
    }

    #modalImage {
        animation: zoomIn 0.3s ease-out;
    }

    @keyframes fadeIn {
        from {
            opacity: 0;
        }

        to {
            opacity: 1;
        }
    }

    @keyframes zoomIn {
        from {
            transform: scale(0.9);
            opacity: 0;
        }

        to {
            transform: scale(1);
            opacity: 1;
        }
    }

    /* Tab content animation */
    .tab-content {
        animation: fadeInUp 0.3s ease-out;
    }

    @keyframes fadeInUp {
        from {
            transform: translateY(10px);
            opacity: 0;
        }

        to {
            transform: translateY(0);
            opacity: 1;
        }
    }
</style>

<?php include 'footer.php'; ?>
