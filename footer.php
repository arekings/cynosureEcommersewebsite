<?php
/**
 * Cynosure Ventures - Corporate site footer
 */

if (!defined('CYNOSURE_FOOTER_LOADED')) {
    define('CYNOSURE_FOOTER_LOADED', true);
}
?>
<footer class="bg-brand-950 text-brand-100">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-16">
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-12">

            <div>
                <div class="flex items-center gap-3 mb-6">
                    <span class="h-11 w-auto shrink-0 rounded-xl bg-white/95 px-2 flex items-center justify-center">
                        <img src="<?php echo e(asset('images/logos/cynosure-logo-wide.jpg')); ?>" alt="Cynosure Ventures" class="h-9 w-auto object-contain">
                    </span>
                    <div>
                        <p class="text-lg font-bold text-white">Cynosure Ventures</p>
                        <p class="text-[11px] uppercase tracking-widest text-brand-400"><?php echo e(SITE_TAGLINE); ?></p>
                    </div>
                </div>
                <p class="text-brand-200/80 text-sm leading-relaxed">
                    A Kenyan enterprise operating across logistics, agriculture and technology, connecting
                    producers and businesses to the markets that sustain them.
                </p>
            </div>

            <div>
                <h2 class="text-sm font-bold uppercase tracking-widest text-white mb-5">Divisions</h2>
                <ul class="space-y-3 text-sm">
                    <li><a href="logistics.php" class="inline-flex items-center gap-2 text-brand-200/80 hover:text-white transition-colors"><i class="fas fa-truck text-brand-400 text-xs"></i>Logistics</a></li>
                    <li><a href="agriculture.php" class="inline-flex items-center gap-2 text-brand-200/80 hover:text-white transition-colors"><i class="fas fa-seedling text-brand-400 text-xs"></i>Agriculture</a></li>
                    <li><a href="technology.php" class="inline-flex items-center gap-2 text-brand-200/80 hover:text-white transition-colors"><i class="fas fa-microchip text-brand-400 text-xs"></i>Technology</a></li>
                    <li><a href="services.php" class="inline-flex items-center gap-2 text-brand-200/80 hover:text-white transition-colors"><i class="fas fa-gear text-brand-400 text-xs"></i>Services</a></li>
                </ul>
            </div>

            <div>
                <h2 class="text-sm font-bold uppercase tracking-widest text-white mb-5">Marketplace</h2>
                <ul class="space-y-3 text-sm">
                    <li><a href="<?php echo e(shop_url('index.php')); ?>" class="inline-flex items-center gap-2 text-brand-200/80 hover:text-white transition-colors"><i class="fas fa-chevron-right text-brand-400 text-xs"></i>Shop Home</a></li>
                    <li><a href="<?php echo e(shop_url('products.php')); ?>" class="inline-flex items-center gap-2 text-brand-200/80 hover:text-white transition-colors"><i class="fas fa-chevron-right text-brand-400 text-xs"></i>All Products</a></li>
                    <li><a href="<?php echo e(shop_url('track-order.php')); ?>" class="inline-flex items-center gap-2 text-brand-200/80 hover:text-white transition-colors"><i class="fas fa-chevron-right text-brand-400 text-xs"></i>Track an Order</a></li>
                    <li><a href="<?php echo e(shop_url('login.php')); ?>" class="inline-flex items-center gap-2 text-brand-200/80 hover:text-white transition-colors"><i class="fas fa-chevron-right text-brand-400 text-xs"></i>Customer Sign In</a></li>
                </ul>
            </div>

            <div>
                <h2 class="text-sm font-bold uppercase tracking-widest text-white mb-5">Contact</h2>
                <ul class="space-y-4 text-sm">
                    <li class="flex items-start gap-3">
                        <i class="fas fa-phone text-brand-400 mt-0.5"></i>
                        <a href="tel:<?php echo e(preg_replace('/[^0-9+]/', '', SITE_PHONE)); ?>" class="text-brand-200/80 hover:text-white transition-colors"><?php echo e(SITE_PHONE); ?></a>
                    </li>
                    <li class="flex items-start gap-3">
                        <i class="fas fa-envelope text-brand-400 mt-0.5"></i>
                        <a href="mailto:<?php echo e(SITE_EMAIL); ?>" class="text-brand-200/80 hover:text-white transition-colors"><?php echo e(SITE_EMAIL); ?></a>
                    </li>
                    <li class="flex items-start gap-3">
                        <i class="fas fa-location-dot text-brand-400 mt-0.5"></i>
                        <span class="text-brand-200/80"><?php echo e(SITE_ADDRESS); ?></span>
                    </li>
                </ul>
            </div>
        </div>

        <div class="mt-14 pt-8 border-t border-white/10 flex flex-col md:flex-row justify-between items-center gap-4">
            <p class="text-brand-200/60 text-xs">
                &copy; <?php echo date('Y'); ?> Cynosure Ventures. All rights reserved.
            </p>
            <div class="flex items-center gap-6 text-xs">
                <a href="contact.php" class="text-brand-200/60 hover:text-white transition-colors">Privacy Policy</a>
                <a href="contact.php" class="text-brand-200/60 hover:text-white transition-colors">Terms of Service</a>
                <a href="<?php echo e(admin_url('login.php')); ?>" class="text-brand-200/60 hover:text-white transition-colors">Staff Login</a>
            </div>
        </div>
    </div>
</footer>

</body>
</html>
