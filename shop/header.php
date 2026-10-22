<?php
/**
 * Cynosure Ventures - Storefront header
 */

if (!defined('CYNOSURE_SHOP_HEADER_LOADED')) {
    define('CYNOSURE_SHOP_HEADER_LOADED', true);

    require_once __DIR__ . '/../config.php';
    require_once __DIR__ . '/../security.php';
    require_once __DIR__ . '/../database.php';
    require_once __DIR__ . '/../auth-config.php';
    require_once __DIR__ . '/../seo-config.php';

    send_security_headers();
    bootstrap_session();

    $current_page = basename($_SERVER['PHP_SELF'], '.php');
    $seo_data = isset($product) ? ['product' => $product] : [];
    $seo_meta = get_seo_meta($current_page, $seo_data);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title><?php echo e($seo_meta['title']); ?></title>
    <meta name="description" content="<?php echo e($seo_meta['description']); ?>">
    <meta name="keywords" content="<?php echo e($seo_meta['keywords']); ?>">
    <meta name="author" content="<?php echo e(SITE_AUTHOR); ?>">

    <?php echo generate_robots_meta($seo_meta['noindex'], $seo_meta['nofollow']); ?>
    <?php echo generate_canonical($seo_meta['canonical']); ?>
    <?php echo generate_og_tags($seo_meta); ?>
    <?php echo generate_twitter_tags($seo_meta); ?>

    <link rel="icon" type="image/x-icon" href="<?php echo e(asset('images/favicon.ico')); ?>">

    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    colors: {
                        brand: {
                            50: '#eff6ff', 100: '#dbeafe', 200: '#bfdbfe', 300: '#93c5fd',
                            400: '#60a5fa', 500: '#3b82f6', 600: '#2563eb', 700: '#1d4ed8',
                            800: '#1e40af', 900: '#1e3a8a', 950: '#172554'
                        }
                    },
                    fontFamily: {
                        sans: ['Inter', 'system-ui', '-apple-system', 'Segoe UI', 'Roboto', 'sans-serif']
                    }
                }
            }
        };
    </script>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
</head>
<body class="bg-slate-50 text-slate-800 antialiased">

<!-- Utility bar -->
<div class="hidden bg-brand-950 text-brand-100 text-sm lg:block">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="flex justify-between items-center h-10">
            <div class="flex items-center gap-6">
                <span class="flex items-center gap-2">
                    <i class="fas fa-truck text-brand-400"></i>
                    <span>Free delivery on orders over <?php echo e(CURRENCY_SYMBOL); ?> 5,000</span>
                </span>
                <span class="flex items-center gap-2">
                    <i class="fas fa-shield-halved text-brand-400"></i>
                    <span>Secure M-Pesa payments</span>
                </span>
            </div>
            <div class="flex items-center gap-6">
                <a href="<?php echo e(url('index.php')); ?>" class="flex items-center gap-2 hover:text-white transition-colors">
                    <i class="fas fa-layer-group text-brand-400"></i>
                    <span>Cynosure Ventures</span>
                </a>
                <a href="<?php echo e(url('contact.php')); ?>" class="flex items-center gap-2 hover:text-white transition-colors">
                    <i class="fas fa-headset text-brand-400"></i>
                    <span>Support</span>
                </a>
            </div>
        </div>
    </div>
</div>

<!-- Main navigation -->
<header class="sticky top-0 z-50 bg-white border-b border-slate-200 shadow-sm">
    <nav class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8" aria-label="Storefront">
        <div class="flex items-center justify-between h-20">

            <a href="index.php" class="flex items-center gap-3 group">
                <span class="h-12 w-auto shrink-0 flex items-center justify-center">
                    <img src="<?php echo e(asset('images/logos/cynosure-logo-wide.jpg')); ?>" alt="Cynosure Ventures" class="h-12 w-auto object-contain">
                </span>
                <span class="flex flex-col leading-tight">
                    <span class="text-lg font-bold text-slate-900 tracking-tight">Cynosure Market</span>
                    <span class="text-[11px] font-medium uppercase tracking-widest text-brand-700">Quality goods, delivered</span>
                </span>
            </a>

            <div class="hidden lg:flex items-center gap-1">
                <?php
                $shop_nav = [
                    'index'      => ['label' => 'Home',       'href' => 'index.php'],
                    'products'   => ['label' => 'Products',   'href' => 'products.php'],
                    'track-order' => ['label' => 'Track Order', 'href' => 'track-order.php'],
                ];
                foreach ($shop_nav as $key => $item):
                    $active = ($current_page === $key);
                ?>
                    <a href="<?php echo e($item['href']); ?>"
                       class="px-4 py-2 rounded-lg text-sm font-semibold transition-colors <?php echo $active ? 'bg-brand-50 text-brand-800' : 'text-slate-600 hover:text-brand-700 hover:bg-slate-50'; ?>">
                        <?php echo e($item['label']); ?>
                    </a>
                <?php endforeach; ?>
            </div>

            <div class="flex items-center gap-2">
                <a href="cart.php" class="relative w-10 h-10 inline-flex items-center justify-center rounded-lg text-slate-600 hover:text-brand-700 hover:bg-slate-50 transition-colors" aria-label="Shopping cart">
                    <i class="fas fa-cart-shopping text-lg"></i>
                    <?php if (getCartCount() > 0): ?>
                        <span class="absolute -top-0.5 -right-0.5 min-w-[20px] h-5 px-1 bg-brand-700 text-white text-[11px] font-bold rounded-full flex items-center justify-center">
                            <?php echo e(getCartCount()); ?>
                        </span>
                    <?php endif; ?>
                </a>

                <?php if (isLoggedIn()): ?>
                    <?php $shop_user = getCurrentUser(); ?>
                    <div class="hidden sm:flex items-center gap-3 pl-2 border-l border-slate-200">
                        <a href="profile.php" class="flex items-center gap-2 text-sm font-semibold text-slate-700 hover:text-brand-700 transition-colors">
                            <i class="fas fa-user-circle text-lg text-slate-500"></i>
                            <span><?php echo e(trim(($shop_user['first_name'] ?? '') . ' ' . ($shop_user['last_name'] ?? '')) ?: 'Account'); ?></span>
                        </a>
                        <a href="orders.php" class="text-sm font-semibold text-slate-600 hover:text-brand-700 transition-colors">Orders</a>
                        <a href="<?php echo e(url('logout.php?token=' . urlencode(csrf_token()))); ?>"
                           class="w-10 h-10 inline-flex items-center justify-center rounded-lg text-slate-500 hover:text-red-600 hover:bg-red-50 transition-colors"
                           title="Sign out" aria-label="Sign out">
                            <i class="fas fa-right-from-bracket"></i>
                        </a>
                    </div>
                <?php else: ?>
                    <a href="login.php" class="hidden sm:inline-flex items-center gap-2 px-4 py-2.5 rounded-lg border border-slate-200 text-sm font-semibold text-slate-700 hover:border-brand-300 hover:text-brand-700 transition-colors">
                        <i class="fas fa-right-to-bracket"></i>
                        <span>Sign in</span>
                    </a>
                    <a href="register.php" class="hidden sm:inline-flex items-center gap-2 px-4 py-2.5 rounded-lg bg-brand-700 text-sm font-semibold text-white hover:bg-brand-800 transition-colors">
                        <i class="fas fa-user-plus"></i>
                        <span>Create account</span>
                    </a>
                <?php endif; ?>

                <button id="shop-menu-button" type="button"
                        class="lg:hidden w-10 h-10 inline-flex items-center justify-center rounded-lg border border-slate-200 text-slate-600 hover:bg-slate-50 transition-colors"
                        aria-controls="shop-mobile-menu" aria-expanded="false" aria-label="Toggle navigation menu">
                    <i class="fas fa-bars text-lg"></i>
                </button>
            </div>
        </div>
    </nav>
</header>

<!-- Mobile navigation. The panel is pinned below the sticky header so the
     header itself is never covered or pushed out of view. -->
<div id="shop-mobile-menu" class="lg:hidden hidden fixed inset-x-0 top-20 bottom-0 z-40 overflow-y-auto bg-white border-t border-slate-200 shadow-xl">
    <nav class="px-4 sm:px-6 py-4" aria-label="Storefront mobile">
        <div class="grid grid-cols-2 gap-1">
            <a href="index.php" class="px-4 py-3 rounded-lg text-sm font-semibold text-slate-700 hover:bg-brand-50 hover:text-brand-800 transition-colors">Home</a>
            <a href="products.php" class="px-4 py-3 rounded-lg text-sm font-semibold text-slate-700 hover:bg-brand-50 hover:text-brand-800 transition-colors">Products</a>
            <a href="track-order.php" class="px-4 py-3 rounded-lg text-sm font-semibold text-slate-700 hover:bg-brand-50 hover:text-brand-800 transition-colors">Track Order</a>
            <a href="orders.php" class="px-4 py-3 rounded-lg text-sm font-semibold text-slate-700 hover:bg-brand-50 hover:text-brand-800 transition-colors">My Orders</a>
            <?php if (!isLoggedIn()): ?>
                <a href="login.php" class="px-4 py-3 rounded-lg text-sm font-semibold text-brand-700 bg-brand-50 hover:bg-brand-100 transition-colors">Sign in</a>
                <a href="register.php" class="px-4 py-3 rounded-lg text-sm font-semibold text-brand-700 bg-brand-50 hover:bg-brand-100 transition-colors">Create account</a>
            <?php else: ?>
                <a href="profile.php" class="px-4 py-3 rounded-lg text-sm font-semibold text-brand-700 bg-brand-50 hover:bg-brand-100 transition-colors">My Profile</a>
                <a href="<?php echo e(url('logout.php?token=' . urlencode(csrf_token()))); ?>" class="px-4 py-3 rounded-lg text-sm font-semibold text-red-600 hover:bg-red-50 transition-colors">Sign out</a>
            <?php endif; ?>
            <a href="<?php echo e(url('index.php')); ?>" class="px-4 py-3 rounded-lg text-sm font-semibold text-slate-700 hover:bg-brand-50 hover:text-brand-800 transition-colors col-span-2 mt-1 border-t border-slate-200 pt-4">
                <i class="fas fa-layer-group mr-2"></i>Cynosure Ventures
            </a>
        </div>
    </nav>
</div>

<script>
    (function () {
        var button = document.getElementById('shop-menu-button');
        var menu = document.getElementById('shop-mobile-menu');
        if (!button || !menu) return;

        var STORAGE_KEY = 'cynosure.mobileMenu.open';

        function setOpen(open) {
            menu.classList.toggle('hidden', !open);
            button.setAttribute('aria-expanded', String(open));
            var icon = button.querySelector('i');
            if (icon) {
                icon.className = open ? 'fas fa-times text-lg' : 'fas fa-bars text-lg';
            }
            document.body.classList.toggle('overflow-hidden', open);
        }

        button.addEventListener('click', function () {
            setOpen(menu.classList.contains('hidden'));
        });

        document.addEventListener('keydown', function (event) {
            if (event.key === 'Escape' && !menu.classList.contains('hidden')) {
                setOpen(false);
            }
        });

        // A link inside the menu keeps the menu open on the page it opens, so
        // the header and the menu stay in view while moving around the shop.
        menu.addEventListener('click', function (event) {
            var link = event.target.closest('a');
            if (!link) return;
            try {
                sessionStorage.setItem(STORAGE_KEY, '1');
            } catch (e) { /* storage is optional */ }
        });

        // Restore the menu after a navigation and start every page at the top
        // so the header is the first thing that is seen.
        try {
            if (sessionStorage.getItem(STORAGE_KEY) === '1') {
                setOpen(true);
            }
            sessionStorage.removeItem(STORAGE_KEY);
            if ('scrollRestoration' in history) {
                history.scrollRestoration = 'manual';
            }
            window.scrollTo(0, 0);
        } catch (e) { /* storage is optional */ }
    })();
</script>
