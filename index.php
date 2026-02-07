<?php
// Enable error reporting for debugging
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Start output buffering to ensure redirects work correctly
if (!ob_get_level()) {
    ob_start();
}

$page_title = "Your Trusted Online Shopping Destination";

try {
    include 'header.php';
} catch (Exception $e) {
    die("Error loading header: " . $e->getMessage());
}

// Generate Schema.org structured data for home page
$website_schema = [
    '@context' => 'https://schema.org',
    '@type' => 'WebSite',
    'name' => 'Cynosure Ventures Marketplace',
    'url' => 'https://cynosureventures.co.ke',
    'description' => 'Cynosure Ventures Marketplace - Your trusted Kenya marketplace for quality sweets, wholesale sweets, and cynosure products. Order sweets online with fast delivery and secure M-Pesa payments.',
    'potentialAction' => [
        '@type' => 'SearchAction',
        'target' => 'https://cynosureventures.co.ke/products.php?search={search_term_string}',
        'query-input' => 'required name=search_term_string'
    ]
];

$organization_schema = [
    '@context' => 'https://schema.org',
    '@type' => 'Organization',
    'name' => 'Cynosure Ventures',
    'url' => 'https://cynosureventures.co.ke',
    'logo' => 'https://cynosureventures.co.ke/assets/images/logo.png',
    'description' => 'Cynosure Ventures Marketplace - Your trusted Kenya marketplace for quality sweets, wholesale sweets, and cynosure products. Order sweets online with fast delivery and secure M-Pesa payments.',
    'sameAs' => [
        'https://facebook.com/cynosureventures',
        'https://twitter.com/cynosureventures',
        'https://instagram.com/cynosureventures'
    ],
    'contactPoint' => [
        '@type' => 'ContactPoint',
        'telephone' => '+254-700-000-000',
        'contactType' => 'customer service',
        'areaServed' => 'KE',
        'availableLanguage' => 'English'
    ]
];
?>

<!-- Schema.org Structured Data for Home Page -->
<script type="application/ld+json">
<?php echo json_encode($website_schema, JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT); ?>
</script>

<script type="application/ld+json">
<?php echo json_encode($organization_schema, JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT); ?>
</script>

<!-- Hero Section with Animated Background -->
<section class="relative min-h-screen flex items-center overflow-hidden bg-gradient-to-br from-indigo-900 via-purple-900 to-pink-800">
    <div class="absolute inset-0 opacity-20">
        <div class="absolute top-20 left-20 w-72 h-72 bg-purple-500 rounded-full mix-blend-multiply filter blur-3xl animate-blob"></div>
        <div class="absolute top-20 right-20 w-72 h-72 bg-yellow-500 rounded-full mix-blend-multiply filter blur-3xl animate-blob animation-delay-2000"></div>
        <div class="absolute bottom-20 left-1/2 w-72 h-72 bg-pink-500 rounded-full mix-blend-multiply filter blur-3xl animate-blob animation-delay-4000"></div>
    </div>
    
    <div class="container mx-auto px-4 relative z-10">
        <div class="flex flex-col lg:flex-row items-center gap-12">
            <div class="lg:w-1/2 text-center lg:text-left">
                <span class="inline-block px-4 py-2 bg-white/10 backdrop-blur-sm rounded-full text-white/90 text-sm font-medium mb-6">
                    <i class="fas fa-star text-yellow-400 mr-2"></i>Kenya's #1 Online Marketplace
                </span>
                <h1 class="text-4xl md:text-6xl lg:text-7xl font-bold text-white mb-6 leading-tight">
                    Shop Smart.<br>
                    <span class="text-transparent bg-clip-text bg-gradient-to-r from-yellow-400 to-orange-500">Save Big.</span>
                </h1>
                <p class="text-xl text-white/80 mb-8 max-w-xl">
                    Experience seamless shopping with our innovative wallet system, real-time order tracking, and 24/7 customer support.
                </p>
                <div class="flex flex-col sm:flex-row gap-4 justify-center lg:justify-start">
                    <a href="products.php" class="px-8 py-4 bg-white text-gray-900 rounded-full font-semibold hover:bg-gray-100 transition-all transform hover:scale-105 shadow-2xl">
                        <i class="fas fa-shopping-bag mr-2"></i>Start Shopping
                    </a>
                    <a href="track-order.php" class="px-8 py-4 bg-transparent border-2 border-white text-white rounded-full font-semibold hover:bg-white/10 transition-all">
                        <i class="fas fa-search mr-2"></i>Track Order
                    </a>
                </div>
                
                <div class="flex items-center gap-8 mt-12 justify-center lg:justify-start">
                    <div class="text-center">
                        <div class="text-3xl font-bold text-white">10K+</div>
                        <div class="text-white/60 text-sm">Happy Customers</div>
                    </div>
                    <div class="text-center">
                        <div class="text-3xl font-bold text-white">50K+</div>
                        <div class="text-white/60 text-sm">Products</div>
                    </div>
                    <div class="text-center">
                        <div class="text-3xl font-bold text-white">4.9</div>
                        <div class="text-white/60 text-sm">Rating</div>
                    </div>
                </div>
            </div>
            
            <div class="lg:w-1/2">
                <div class="bg-white/10 backdrop-blur-lg rounded-3xl p-8 shadow-2xl border border-white/20">
                    <h3 class="text-2xl font-bold text-white mb-2">Track Your Order</h3>
                    <p class="text-white/70 mb-6">Enter your tracking number to get real-time order information</p>
                    
                    <form action="track-order.php" method="GET">
                        <div class="relative mb-6">
                            <i class="fas fa-box absolute left-4 top-1/2 -translate-y-1/2 text-white/50"></i>
                            <input type="text" name="tracking_id" placeholder="Enter your order number (e.g., ORD-2025-XXXXXX)"
                                class="w-full pl-12 pr-4 py-4 bg-white/10 border border-white/20 rounded-xl text-white placeholder-white/50 focus:outline-none focus:ring-2 focus:ring-yellow-400 focus:border-transparent transition-all">
                        </div>
                        
                        <button type="submit" class="w-full py-4 bg-gradient-to-r from-yellow-400 to-orange-500 text-white rounded-xl font-semibold hover:from-yellow-500 hover:to-orange-600 transition-all transform hover:scale-[1.02] shadow-lg">
                            <i class="fas fa-search mr-2"></i>Track Order
                        </button>
                    </form>
                    
                    <div class="flex items-center justify-center gap-6 mt-8 pt-6 border-t border-white/20">
                        <div class="flex items-center gap-2 text-white/70">
                            <i class="fas fa-truck text-yellow-400"></i>
                            <span class="text-sm">Fast Delivery</span>
                        </div>
                        <div class="flex items-center gap-2 text-white/70">
                            <i class="fas fa-shield-alt text-yellow-400"></i>
                            <span class="text-sm">Secure Payment</span>
                        </div>
                        <div class="flex items-center gap-2 text-white/70">
                            <i class="fas fa-undo text-yellow-400"></i>
                            <span class="text-sm">Easy Returns</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Features Section -->
<section class="py-20 bg-white">
    <div class="container mx-auto px-4">
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-8">
            <div class="group p-8 bg-gradient-to-br from-purple-50 to-pink-50 rounded-2xl hover:shadow-xl transition-all duration-300 transform hover:-translate-y-1">
                <div class="w-16 h-16 bg-gradient-to-br from-purple-500 to-pink-500 rounded-2xl flex items-center justify-center mb-6 group-hover:scale-110 transition-transform">
                    <i class="fas fa-wallet text-2xl text-white"></i>
                </div>
                <h3 class="text-xl font-bold text-gray-800 mb-3">Smart Wallet</h3>
                <p class="text-gray-600">Digital wallet for seamless transactions and exclusive rewards.</p>
            </div>
            
            <div class="group p-8 bg-gradient-to-br from-blue-50 to-cyan-50 rounded-2xl hover:shadow-xl transition-all duration-300 transform hover:-translate-y-1">
                <div class="w-16 h-16 bg-gradient-to-br from-blue-500 to-cyan-500 rounded-2xl flex items-center justify-center mb-6 group-hover:scale-110 transition-transform">
                    <i class="fas fa-map-marker-alt text-2xl text-white"></i>
                </div>
                <h3 class="text-xl font-bold text-gray-800 mb-3">Real-Time Tracking</h3>
                <p class="text-gray-600">Track your orders in real-time with live updates.</p>
            </div>
            
            <div class="group p-8 bg-gradient-to-br from-green-50 to-emerald-50 rounded-2xl hover:shadow-xl transition-all duration-300 transform hover:-translate-y-1">
                <div class="w-16 h-16 bg-gradient-to-br from-green-500 to-emerald-500 rounded-2xl flex items-center justify-center mb-6 group-hover:scale-110 transition-transform">
                    <i class="fas fa-shipping-fast text-2xl text-white"></i>
                </div>
                <h3 class="text-xl font-bold text-gray-800 mb-3">Fast Delivery</h3>
                <p class="text-gray-600">Quick and reliable delivery across Kenya.</p>
            </div>
            
            <div class="group p-8 bg-gradient-to-br from-orange-50 to-red-50 rounded-2xl hover:shadow-xl transition-all duration-300 transform hover:-translate-y-1">
                <div class="w-16 h-16 bg-gradient-to-br from-orange-500 to-red-500 rounded-2xl flex items-center justify-center mb-6 group-hover:scale-110 transition-transform">
                    <i class="fas fa-headset text-2xl text-white"></i>
                </div>
                <h3 class="text-xl font-bold text-gray-800 mb-3">24/7 Support</h3>
                <p class="text-gray-600">Round-the-clock customer support for all your needs.</p>
            </div>
        </div>
    </div>
</section>

<!-- Featured Products Section -->
<section class="py-20 bg-gradient-to-b from-gray-50 to-white">
    <div class="container mx-auto px-4">
        <div class="text-center mb-16">
            <span class="inline-block px-4 py-2 bg-purple-100 text-purple-700 rounded-full text-sm font-semibold mb-4">
                TRENDING NOW
            </span>
            <h2 class="text-4xl md:text-5xl font-bold text-gray-900 mb-4">Featured Products</h2>
            <p class="text-xl text-gray-600 max-w-2xl mx-auto">Discover our handpicked selection of premium products</p>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-8">
            <?php
            try {
                $database = new Database();
                $conn = $database->getConnection();
                $featured_products = getFeaturedProducts($conn, 6);
            } catch (Exception $e) {
                echo '<div class="col-span-full bg-red-50 border border-red-200 text-red-600 px-4 py-3 rounded">';
                echo 'Error loading products: ' . htmlspecialchars($e->getMessage());
                echo '</div>';
                $featured_products = [];
            }

            if (!function_exists('getPrimaryProductImage')) {
                function getPrimaryProductImage($conn, $product_id) {
                    try {
                        $query = "SELECT image_url FROM product_images WHERE product_id = ? AND is_primary = 1 LIMIT 1";
                        $stmt = $conn->prepare($query);
                        $stmt->execute([$product_id]);
                        $result = $stmt->fetch(PDO::FETCH_ASSOC);

                        if ($result) {
                            return $result['image_url'];
                        }

                        $query = "SELECT image_url FROM product_images WHERE product_id = ? ORDER BY sort_order ASC LIMIT 1";
                        $stmt = $conn->prepare($query);
                        $stmt->execute([$product_id]);
                        $result = $stmt->fetch(PDO::FETCH_ASSOC);

                        return $result ? $result['image_url'] : null;
                    } catch (Exception $e) {
                        error_log("getPrimaryProductImage error: " . $e->getMessage());
                        return null;
                    }
                }
            }

            foreach ($featured_products as $product) {
                $product_image = getPrimaryProductImage($conn, $product['id']);
                $in_stock = $product['in_stock'] ?? false;
                $has_discount = isset($product['original_price']) && $product['original_price'] && $product['original_price'] > $product['price'];
                $discount_percentage = $has_discount ? round((($product['original_price'] - $product['price']) / $product['original_price']) * 100) : 0;
            ?>
                <div class="group bg-white rounded-2xl shadow-lg overflow-hidden hover:shadow-xl transition-shadow duration-300">
                    <div class="relative">
                        <?php if ($product_image): ?>
                            <img src="<?php echo htmlspecialchars($product_image); ?>" alt="<?php echo htmlspecialchars($product['name']); ?>" class="w-full h-48 object-cover">
                        <?php else: ?>
                            <div class="w-full h-48 bg-gradient-to-br from-purple-100 to-pink-100 flex items-center justify-center">
                                <i class="fas fa-image text-4xl text-purple-300"></i>
                            </div>
                        <?php endif; ?>
                        
                        <?php if ($has_discount): ?>
                            <div class="absolute top-2 right-2 bg-red-500 text-white px-3 py-1 rounded-full text-sm font-bold">
                                <?php echo $discount_percentage; ?>% OFF
                            </div>
                        <?php endif; ?>
                    </div>
                    
                    <div class="p-6">
                        <h3 class="text-xl font-bold text-gray-900 mb-2"><?php echo htmlspecialchars($product['name']); ?></h3>
                        <p class="text-gray-600 text-sm mb-4 line-clamp-2"><?php echo htmlspecialchars($product['description']); ?></p>
                        
                        <div class="flex items-center justify-between mb-4">
                            <div>
                                <span class="text-2xl font-bold text-purple-600">KES <?php echo number_format($product['price'], 2); ?></span>
                                <?php if ($has_discount): ?>
                                    <span class="text-sm text-gray-400 line-through ml-2">KES <?php echo number_format($product['original_price'], 2); ?></span>
                                <?php endif; ?>
                            </div>
                            <div class="flex text-yellow-400">
                                <?php for ($i = 1; $i <= 5; $i++): ?>
                                    <i class="fas fa-star text-sm"></i>
                                <?php endfor; ?>
                            </div>
                        </div>
                        
                        <div class="flex items-center justify-between">
                            <?php if ($in_stock): ?>
                                <span class="text-sm bg-green-100 text-green-700 px-3 py-1 rounded-full font-medium">
                                    <i class="fas fa-check-circle mr-1"></i> In Stock
                                </span>
                            <?php else: ?>
                                <span class="text-sm bg-red-100 text-red-700 px-3 py-1 rounded-full font-medium">
                                    <i class="fas fa-times-circle mr-1"></i> Out of Stock
                                </span>
                            <?php endif; ?>
                            
                            <a href="product-detail.php?id=<?php echo $product['id']; ?>" class="px-4 py-2 bg-gradient-to-r from-purple-600 to-pink-600 text-white rounded-lg font-semibold hover:from-purple-700 hover:to-pink-700 transition-all text-sm">
                                <i class="fas fa-eye mr-1"></i>View Details
                            </a>
                        </div>
                    </div>
                </div>
            <?php } ?>
        </div>

        <div class="text-center mt-16">
            <a href="products.php" class="inline-flex items-center px-8 py-4 bg-gradient-to-r from-purple-600 to-pink-600 text-white rounded-full font-semibold hover:from-purple-700 hover:to-pink-700 transition-all transform hover:scale-105 shadow-xl">
                Browse All Products
                <i class="fas fa-arrow-right ml-2"></i>
            </a>
        </div>
    </div>
</section>

<!-- Trusted Partners Section -->
<section class="py-20 bg-white">
    <div class="container mx-auto px-4">
        <div class="text-center mb-16">
            <span class="inline-block px-4 py-2 bg-blue-100 text-blue-700 rounded-full text-sm font-semibold mb-4">
                TRUSTED BY
            </span>
            <h2 class="text-4xl font-bold text-gray-900 mb-4">Our Trusted Partners</h2>
            <p class="text-xl text-gray-600 max-w-2xl mx-auto">Working with leading brands to bring you the best products</p>
        </div>

        <div class="grid grid-cols-2 md:grid-cols-3 lg:grid-cols-6 gap-8">
            <?php
            $partners = ['TechCorp', 'Global Industries', 'Retail Plus', 'Eco Solutions', 'AutoMax', 'HealthFirst'];
            foreach ($partners as $partner) {
                echo '<div class="group bg-gradient-to-br from-gray-50 to-gray-100 p-8 rounded-2xl flex items-center justify-center h-32 transition-all duration-300 hover:shadow-lg hover:bg-white">
                    <span class="text-gray-700 font-semibold text-center text-lg group-hover:text-purple-700 transition-colors">' . $partner . '</span>
                </div>';
            }
            ?>
        </div>
    </div>
</section>

<!-- Investment Section -->
<section class="py-20 bg-gradient-to-br from-purple-900 via-pink-800 to-orange-700 relative overflow-hidden">
    <div class="absolute inset-0 opacity-10">
        <div class="absolute top-0 left-0 w-full h-full" style="background-image: url('data:image/svg+xml,%3Csvg width=\'60\' height=\'60\' viewBox=\'0 0 60 60\' xmlns=\'http://www.w3.org/2000/svg\'%3E%3Cg fill=\'none\' fill-rule=\'evenodd\'%3E%3Cg fill=\'%23ffffff\' fill-opacity=\'1\'%3E%3Cpath d=\'M36 34v-4h-2v4h-4v2h4v4h2v-4h4v-2h-4zm0-30V0h-2v4h-4v2h4v4h2V6h4V4h-4zM6 34v-4H4v4H0v2h4v4h2v-4h4v-2H6zM6 4V0H4v4H0v2h4v4h2V6h4V4H6z\'/%3E%3C/g%3E%3C/g%3E%3C/svg%3E');"></div>
    </div>
    
    <div class="container mx-auto px-4 relative z-10">
        <div class="flex flex-col lg:flex-row items-center gap-16">
            <div class="lg:w-2/3">
                <span class="inline-block px-4 py-2 bg-white/10 backdrop-blur-sm text-white rounded-full text-sm font-semibold mb-6">
                    BECOME AN INVESTOR
                </span>
                <h2 class="text-4xl md:text-5xl font-bold text-white mb-6">Invest With Us</h2>
                <p class="text-xl text-white/80 mb-8 max-w-2xl">
                    Join our growing community of investors and be part of the future of e-commerce. We offer attractive investment opportunities with competitive returns.
                </p>

                <div class="grid grid-cols-1 md:grid-cols-3 gap-6 mb-8">
                    <div class="bg-white/10 backdrop-blur-sm p-6 rounded-2xl border border-white/20">
                        <div class="w-12 h-12 bg-yellow-400 rounded-xl flex items-center justify-center mb-4">
                            <i class="fas fa-chart-line text-xl text-purple-900"></i>
                        </div>
                        <h3 class="font-bold text-lg text-white mb-2">High Returns</h3>
                        <p class="text-white/70 text-sm">Competitive returns with transparent reporting</p>
                    </div>
                    <div class="bg-white/10 backdrop-blur-sm p-6 rounded-2xl border border-white/20">
                        <div class="w-12 h-12 bg-yellow-400 rounded-xl flex items-center justify-center mb-4">
                            <i class="fas fa-shield-alt text-xl text-purple-900"></i>
                        </div>
                        <h3 class="font-bold text-lg text-white mb-2">Secure Investment</h3>
                        <p class="text-white/70 text-sm">Your investment is protected and insured</p>
                    </div>
                    <div class="bg-white/10 backdrop-blur-sm p-6 rounded-2xl border border-white/20">
                        <div class="w-12 h-12 bg-yellow-400 rounded-xl flex items-center justify-center mb-4">
                            <i class="fas fa-clock text-xl text-purple-900"></i>
                        </div>
                        <h3 class="font-bold text-lg text-white mb-2">Quick Process</h3>
                        <p class="text-white/70 text-sm">Simple process to become an investor in days</p>
                    </div>
                </div>
            </div>
            
            <div class="lg:w-1/3">
                <div class="bg-white rounded-3xl p-8 shadow-2xl">
                    <h3 class="text-2xl font-bold text-gray-900 mb-6 text-center">Start Investing Today</h3>
                    <form>
                        <div class="mb-4">
                            <label class="block text-gray-700 text-sm font-semibold mb-2">Full Name</label>
                            <input type="text" class="w-full px-4 py-3 border border-gray-300 rounded-xl focus:outline-none focus:ring-2 focus:ring-purple-500 transition-all">
                        </div>
                        <div class="mb-4">
                            <label class="block text-gray-700 text-sm font-semibold mb-2">Email Address</label>
                            <input type="email" class="w-full px-4 py-3 border border-gray-300 rounded-xl focus:outline-none focus:ring-2 focus:ring-purple-500 transition-all">
                        </div>
                        <div class="mb-6">
                            <label class="block text-gray-700 text-sm font-semibold mb-2">Phone Number</label>
                            <input type="tel" class="w-full px-4 py-3 border border-gray-300 rounded-xl focus:outline-none focus:ring-2 focus:ring-purple-500 transition-all">
                        </div>
                        <button type="submit" class="w-full py-4 bg-gradient-to-r from-purple-600 to-pink-600 text-white rounded-xl font-semibold hover:from-purple-700 hover:to-pink-700 transition-all transform hover:scale-[1.02] shadow-lg">
                            Join as Investor
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>
</section>

<style>
    .line-clamp-2 {
        display: -webkit-box;
        -webkit-line-clamp: 2;
        -webkit-box-orient: vertical;
        overflow: hidden;
    }

    @keyframes blob {
        0%, 100% {
            transform: translate(0, 0) scale(1);
        }
        33% {
            transform: translate(30px, -50px) scale(1.1);
        }
        66% {
            transform: translate(-20px, 20px) scale(0.9);
        }
    }

    .animate-blob {
        animation: blob 7s infinite;
    }

    .animation-delay-2000 {
        animation-delay: 2s;
    }

    .animation-delay-4000 {
        animation-delay: 4s;
    }

    .perspective-1000 {
        perspective: 1000px;
    }

    .transform-style-3d {
        transform-style: preserve-3d;
    }

    .group-hover\:rotate-y-180:hover {
        transform: rotateY(180deg);
    }
</style>

<?php include 'footer.php'; ?>