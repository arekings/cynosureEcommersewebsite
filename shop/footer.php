<?php
/**
 * Cynosure Ventures - Storefront footer
 */
?>
<footer class="bg-brand-950 text-brand-100 mt-20">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-16">
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-12">

            <div>
                <div class="flex items-center gap-3 mb-6">
                    <span class="h-11 w-auto shrink-0 rounded-xl bg-white/95 px-2 flex items-center justify-center">
                        <img src="<?php echo e(asset('images/logos/cynosure-logo-wide.jpg')); ?>" alt="Cynosure Ventures" class="h-9 w-auto object-contain">
                    </span>
                    <div>
                        <p class="text-lg font-bold text-white">Cynosure Market</p>
                        <p class="text-[11px] uppercase tracking-widest text-brand-400">The Cynosure marketplace</p>
                    </div>
                </div>
                <p class="text-brand-200/80 text-sm leading-relaxed">
                    Quality everyday goods, wholesale staples and Cynosure products, delivered across
                    Kenya with secure M-Pesa payment and order tracking.
                </p>
            </div>

            <div>
                <h2 class="text-sm font-bold uppercase tracking-widest text-white mb-5">Shop</h2>
                <ul class="space-y-3 text-sm">
                    <li><a href="index.php" class="inline-flex items-center gap-2 text-brand-200/80 hover:text-white transition-colors"><i class="fas fa-chevron-right text-brand-400 text-xs"></i>Home</a></li>
                    <li><a href="products.php" class="inline-flex items-center gap-2 text-brand-200/80 hover:text-white transition-colors"><i class="fas fa-chevron-right text-brand-400 text-xs"></i>All products</a></li>
                    <li><a href="cart.php" class="inline-flex items-center gap-2 text-brand-200/80 hover:text-white transition-colors"><i class="fas fa-chevron-right text-brand-400 text-xs"></i>Shopping cart</a></li>
                    <li><a href="orders.php" class="inline-flex items-center gap-2 text-brand-200/80 hover:text-white transition-colors"><i class="fas fa-chevron-right text-brand-400 text-xs"></i>My orders</a></li>
                </ul>
            </div>

            <div>
                <h2 class="text-sm font-bold uppercase tracking-widest text-white mb-5">Account</h2>
                <ul class="space-y-3 text-sm">
                    <li><a href="login.php" class="inline-flex items-center gap-2 text-brand-200/80 hover:text-white transition-colors"><i class="fas fa-chevron-right text-brand-400 text-xs"></i>Sign in</a></li>
                    <li><a href="register.php" class="inline-flex items-center gap-2 text-brand-200/80 hover:text-white transition-colors"><i class="fas fa-chevron-right text-brand-400 text-xs"></i>Create account</a></li>
                    <li><a href="track-order.php" class="inline-flex items-center gap-2 text-brand-200/80 hover:text-white transition-colors"><i class="fas fa-chevron-right text-brand-400 text-xs"></i>Track an order</a></li>
                    <li><a href="wallet.php" class="inline-flex items-center gap-2 text-brand-200/80 hover:text-white transition-colors"><i class="fas fa-chevron-right text-brand-400 text-xs"></i>My wallet</a></li>
                </ul>
            </div>

            <div>
                <h2 class="text-sm font-bold uppercase tracking-widest text-white mb-5">Support</h2>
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
                <a href="<?php echo e(url('index.php')); ?>" class="text-brand-200/60 hover:text-white transition-colors">Corporate site</a>
                <a href="<?php echo e(url('contact.php')); ?>" class="text-brand-200/60 hover:text-white transition-colors">Privacy policy</a>
                <a href="<?php echo e(url('contact.php')); ?>" class="text-brand-200/60 hover:text-white transition-colors">Terms of service</a>
            </div>
        </div>
    </div>
</footer>

</body>
</html>
