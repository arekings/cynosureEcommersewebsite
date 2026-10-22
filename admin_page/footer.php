<?php
/**
 * Cynosure Ventures - Admin panel footer
 */
?>
<footer class="mt-12 border-t border-slate-200 bg-white">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-6">
        <div class="flex flex-col sm:flex-row items-center justify-between gap-4">
            <p class="text-xs text-slate-500">
                &copy; <?php echo date('Y'); ?> Cynosure Ventures. Administrative interface.
            </p>
            <div class="flex items-center gap-5 text-xs text-slate-500">
                <a href="<?php echo e(url('index.php')); ?>" class="hover:text-brand-700 transition-colors">Corporate site</a>
                <a href="<?php echo e(shop_url('index.php')); ?>" class="hover:text-brand-700 transition-colors">Marketplace</a>
                <span class="flex items-center gap-1.5">
                    <i class="fas fa-shield-halved text-brand-600"></i>
                    Secured session
                </span>
            </div>
        </div>
    </div>
</footer>

</body>
</html>
