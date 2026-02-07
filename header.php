<?php
// Enable error reporting for debugging
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Start output buffering to ensure redirects work correctly
if (!ob_get_level()) {
    ob_start();
}

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!class_exists('Database')) {
    include 'database.php';
}

include 'config.php';
include 'auth-config.php';
include 'seo-config.php';

// Determine current page for SEO
$current_page = basename($_SERVER['PHP_SELF'], '.php');
$seo_data = isset($product) ? ['product' => $product] : [];
$seo_meta = get_seo_meta($current_page, $seo_data);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    
    <!-- Basic SEO Meta Tags -->
    <title><?php echo htmlspecialchars($seo_meta['title']); ?></title>
    <meta name="description" content="<?php echo htmlspecialchars($seo_meta['description']); ?>">
    <meta name="keywords" content="<?php echo htmlspecialchars($seo_meta['keywords']); ?>">
    <meta name="author" content="<?php echo htmlspecialchars(SITE_AUTHOR); ?>">
    
    <!-- Robots Meta Tag -->
    <?php echo generate_robots_meta($seo_meta['noindex'], $seo_meta['nofollow']); ?>
    
    <!-- Canonical URL -->
    <?php echo generate_canonical($seo_meta['canonical']); ?>
    
    <!-- Open Graph Meta Tags -->
    <?php echo generate_og_tags($seo_meta); ?>
    
    <!-- Twitter Card Meta Tags -->
    <?php echo generate_twitter_tags($seo_meta); ?>
    
    <!-- Favicon -->
    <link rel="icon" type="image/x-icon" href="/favicon.ico">
    
    <!-- CSS and JavaScript -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    colors: {
                        purple: {
                            50: '#faf5ff',
                            100: '#f3e8ff',
                            200: '#e9d5ff',
                            300: '#d8b4fe',
                            400: '#c084fc',
                            500: '#a855f7',
                            600: '#9333ea',
                            700: '#7c3aed',
                            800: '#6b21a8',
                            900: '#581c87',
                        },
                        pink: {
                            50: '#fdf2f8',
                            100: '#fce7f3',
                            200: '#fbcfe8',
                            300: '#f9a8d4',
                            400: '#f472b6',
                            500: '#ec4899',
                            600: '#db2777',
                            700: '#be185d',
                            800: '#9d174d',
                            900: '#831843',
                        }
                    }
                }
            }
        }
    </script>
</head>
<body class="bg-gray-50">
    <nav class="bg-white shadow-lg sticky top-0 z-50 border-b border-gray-100">
        <div class="container mx-auto px-4">
            <div class="flex justify-between items-center py-4">
                <a href="index.php" class="flex items-center space-x-3 group">
                    <div class="w-12 h-12 bg-gradient-to-br from-purple-600 to-pink-600 rounded-xl flex items-center justify-center transform group-hover:scale-110 transition-transform">
                        <i class="fas fa-store text-white text-xl"></i>
                    </div>
                    <div class="flex flex-col">
                        <span class="font-bold text-xl text-gray-900 group-hover:text-purple-700 transition-colors">Cynosure Ventures</span>
                        <span class="text-xs text-gray-500">Your Trusted Marketplace</span>
                    </div>
                </a>

                <div class="hidden lg:flex items-center space-x-8">
                    <a href="index.php" class="flex items-center space-x-2 text-gray-700 hover:text-purple-700 transition-colors font-medium">
                        <i class="fas fa-home text-lg"></i>
                        <span>Home</span>
                    </a>
                    <a href="products.php" class="flex items-center space-x-2 text-gray-700 hover:text-purple-700 transition-colors font-medium">
                        <i class="fas fa-shopping-bag text-lg"></i>
                        <span>Products</span>
                    </a>
                    <a href="about.php" class="flex items-center space-x-2 text-gray-700 hover:text-purple-700 transition-colors font-medium">
                        <i class="fas fa-info-circle text-lg"></i>
                        <span>About</span>
                    </a>
                    <a href="services.php" class="flex items-center space-x-2 text-gray-700 hover:text-purple-700 transition-colors font-medium">
                        <i class="fas fa-cog text-lg"></i>
                        <span>Services</span>
                    </a>
                    <a href="contact.php" class="flex items-center space-x-2 text-gray-700 hover:text-purple-700 transition-colors font-medium">
                        <i class="fas fa-envelope text-lg"></i>
                        <span>Contact</span>
                    </a>
                </div>

                <div class="flex items-center space-x-4">
                    <a href="cart.php" class="relative flex items-center space-x-2 text-gray-700 hover:text-purple-700 transition-colors">
                        <i class="fas fa-shopping-cart text-xl"></i>
                        <?php if (function_exists('getCartCount') && getCartCount() > 0): ?>
                            <span class="absolute -top-2 -right-2 bg-gradient-to-r from-purple-600 to-pink-600 text-white text-xs rounded-full w-6 h-6 flex items-center justify-center font-bold">
                                <?php echo getCartCount(); ?>
                            </span>
                        <?php endif; ?>
                    </a>
                    <?php if (function_exists('isLoggedIn') && isLoggedIn()): ?>
                        <div class="flex items-center space-x-4">
                            <a href="profile.php" class="flex items-center space-x-2 text-gray-700 hover:text-purple-700 transition-colors" title="My Profile">
                                <i class="fas fa-user text-xl"></i>
                                <span class="hidden md:inline font-medium">
                                    <?php 
                                    $user = getCurrentUser();
                                    $fullName = trim(($user['first_name'] ?? '') . ' ' . ($user['last_name'] ?? ''));
                                    echo htmlspecialchars($fullName ?: 'User');
                                    ?>
                                </span>
                            </a>
                            <a href="auth-config.php?logout=true" class="flex items-center space-x-2 text-gray-700 hover:text-red-600 transition-colors" title="Logout">
                                <i class="fas fa-sign-out-alt text-xl"></i>
                            </a>
                        </div>
                    <?php else: ?>
                        <a href="login.php" class="flex items-center space-x-2 text-gray-700 hover:text-purple-700 transition-colors" title="Login">
                            <i class="fas fa-sign-in-alt text-xl"></i>
                        </a>
                        <a href="register.php" class="flex items-center space-x-2 text-gray-700 hover:text-purple-700 transition-colors" title="Register">
                            <i class="fas fa-user-plus text-xl"></i>
                        </a>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </nav>
</body>
</html>
