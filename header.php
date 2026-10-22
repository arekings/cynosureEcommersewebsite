<?php
/**
 * Cynosure Ventures - Corporate site header
 *
 * Used by the landing page, the division pages and the corporate pages.
 * The storefront uses shop/header.php instead.
 */

if (!defined('CYNOSURE_HEADER_LOADED')) {
    define('CYNOSURE_HEADER_LOADED', true);

    require_once __DIR__ . '/config.php';
    require_once __DIR__ . '/security.php';
    require_once __DIR__ . '/database.php';
    require_once __DIR__ . '/auth-config.php';
    require_once __DIR__ . '/seo-config.php';

    send_security_headers();
    bootstrap_session();

    $current_page = basename($_SERVER['PHP_SELF'], '.php');
    $seo_data = [];
    if (isset($product)) {
        $seo_data['product'] = $product;
    }
    if (isset($division_page) && is_array($division_page)) {
        $seo_data['division'] = $division_page;
    }
    $seo_meta = get_seo_meta($current_page, $seo_data);

    $nav_items = [
        'index'         => ['label' => 'Home',       'href' => 'index.php'],
        'logistics'     => ['label' => 'Logistics',  'href' => 'logistics.php'],
        'agriculture'   => ['label' => 'Agriculture', 'href' => 'agriculture.php'],
        'technology'    => ['label' => 'Technology', 'href' => 'technology.php'],
        'about'         => ['label' => 'About',      'href' => 'about.php'],
        'services'      => ['label' => 'Services',   'href' => 'services.php'],
        'contact'       => ['label' => 'Contact',    'href' => 'contact.php'],
    ];
    $page_title = $page_title ?? '';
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
                            50:  '#eff6ff',
                            100: '#dbeafe',
                            200: '#bfdbfe',
                            300: '#93c5fd',
                            400: '#60a5fa',
                            500: '#3b82f6',
                            600: '#2563eb',
                            700: '#1d4ed8',
                            800: '#1e40af',
                            900: '#1e3a8a',
                            950: '#172554'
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
<body class="bg-white text-slate-800 antialiased">

<!-- Utility bar -->
<div class="hidden bg-brand-950 text-brand-100 text-sm lg:block">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="flex justify-between items-center h-10">
            <div class="flex items-center gap-6">
                <a href="tel:<?php echo e(preg_replace('/[^0-9+]/', '', SITE_PHONE)); ?>" class="flex items-center gap-2 hover:text-white transition-colors">
                    <i class="fas fa-phone-alt text-brand-400"></i>
                    <span><?php echo e(SITE_PHONE); ?></span>
                </a>
                <a href="mailto:<?php echo e(SITE_EMAIL); ?>" class="flex items-center gap-2 hover:text-white transition-colors">
                    <i class="fas fa-envelope text-brand-400"></i>
                    <span><?php echo e(SITE_EMAIL); ?></span>
                </a>
            </div>
            <div class="flex items-center gap-6">
                <span class="flex items-center gap-2">
                    <i class="fas fa-location-dot text-brand-400"></i>
                    <span><?php echo e(SITE_ADDRESS); ?></span>
                </span>
                <a href="<?php echo e(shop_url('login.php')); ?>" class="flex items-center gap-2 hover:text-white transition-colors">
                    <i class="fas fa-user-circle text-brand-400"></i>
                    <span>Customer Portal</span>
                </a>
            </div>
        </div>
    </div>
</div>

<!-- Main navigation -->
<header class="sticky top-0 z-50 bg-white/95 backdrop-blur border-b border-slate-200">
    <nav class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8" aria-label="Primary">
        <div class="flex items-center justify-between h-20">

            <a href="index.php" class="flex items-center gap-3 group">
                <span class="h-12 w-auto shrink-0 flex items-center justify-center">
                    <img src="<?php echo e(asset('images/logos/cynosure-logo-wide.jpg')); ?>" alt="Cynosure Ventures" class="h-12 w-auto object-contain">
                </span>
                <span class="flex flex-col leading-tight">
                    <span class="text-lg font-bold text-slate-900 tracking-tight">Cynosure Ventures</span>
                    <span class="text-[11px] font-medium uppercase tracking-widest text-brand-700"><?php echo e(SITE_TAGLINE); ?></span>
                </span>
            </a>

            <div class="hidden lg:flex items-center gap-1">
                <?php foreach ($nav_items as $key => $item): ?>
                    <?php $active = ($current_page === $key || ($key === 'index' && $current_page === '')); ?>
                    <a href="<?php echo e($item['href']); ?>"
                       class="px-4 py-2 rounded-lg text-sm font-semibold transition-colors <?php echo $active ? 'bg-brand-50 text-brand-800' : 'text-slate-600 hover:text-brand-700 hover:bg-slate-50'; ?>">
                        <?php echo e($item['label']); ?>
                    </a>
                <?php endforeach; ?>
            </div>

            <div class="flex items-center gap-3">
                <a href="<?php echo e(shop_url('index.php')); ?>"
                   class="hidden sm:inline-flex items-center gap-2 px-5 py-2.5 rounded-lg bg-brand-700 text-white text-sm font-semibold hover:bg-brand-800 transition-colors shadow-sm">
                    <i class="fas fa-store"></i>
                    <span>Visit Shop</span>
                </a>

                <button id="mobile-menu-button" type="button"
                        class="lg:hidden w-10 h-10 inline-flex items-center justify-center rounded-lg border border-slate-200 text-slate-600 hover:bg-slate-50 transition-colors"
                        aria-controls="mobile-menu" aria-expanded="false" aria-label="Toggle navigation menu">
                    <i class="fas fa-bars text-lg"></i>
                </button>
            </div>
        </div>
    </nav>
</header>

<!-- Mobile navigation. The panel is pinned below the sticky header so the
     header itself is never covered or pushed out of view. -->
<div id="mobile-menu" class="lg:hidden hidden fixed inset-x-0 top-20 bottom-0 z-40 overflow-y-auto bg-white border-t border-slate-200 shadow-xl">
    <nav class="px-4 sm:px-6 py-4" aria-label="Mobile">
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-1">
            <?php foreach ($nav_items as $key => $item): ?>
                <a href="<?php echo e($item['href']); ?>"
                   class="px-4 py-3 rounded-lg text-sm font-semibold text-slate-700 hover:bg-brand-50 hover:text-brand-800 transition-colors">
                    <?php echo e($item['label']); ?>
                </a>
            <?php endforeach; ?>
            <a href="<?php echo e(shop_url('login.php')); ?>"
               class="px-4 py-3 rounded-lg text-sm font-semibold text-brand-700 bg-brand-50 hover:bg-brand-100 transition-colors">
                <i class="fas fa-user-circle mr-2"></i>Customer Portal
            </a>
            <a href="<?php echo e(shop_url('index.php')); ?>"
               class="px-4 py-3 rounded-lg text-sm font-semibold text-brand-700 bg-brand-50 hover:bg-brand-100 transition-colors sm:col-span-2 mt-1">
                <i class="fas fa-store mr-2"></i>Visit Shop
            </a>
        </div>
    </nav>
</div>

<script>
    (function () {
        var button = document.getElementById('mobile-menu-button');
        var menu = document.getElementById('mobile-menu');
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
        // the header and the menu stay in view while moving around the site.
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
