<?php
/**
 * Cynosure Ventures - Admin panel header
 */

if (!isset($is_admin_page)) {
    $is_admin_page = true;
}

$current_admin_role = $_SESSION['admin']['role'] ?? ROLE_MODERATOR;
$current_admin_name = $_SESSION['admin']['username'] ?? 'Administrator';

// Function to check if admin has write access
function hasWriteAccess($section)
{
    global $current_admin_role;

    if ($current_admin_role === ROLE_SUPER_ADMIN) {
        return true;
    }
    if ($current_admin_role === ROLE_ADMIN) {
        return $section !== 'admins';
    }

    $write_permissions = [
        'manage_products'   => ['products', 'categories'],
        'manage_orders'     => ['orders'],
        'manage_customers'  => ['customers'],
        'manage_categories' => ['categories'],
        'manage_settings'   => ['settings'],
    ];

    foreach ($write_permissions as $permission => $sections) {
        if (in_array($section, $sections, true) && hasAdminPermission($permission)) {
            return true;
        }
    }

    return false;
}

// Function to get read-only badge
function getReadOnlyBadge($section)
{
    if (!hasWriteAccess($section)) {
        return '<span class="bg-amber-500 text-amber-950 text-xs font-medium px-2 py-0.5 rounded ml-2">Read Only</span>';
    }
    return '';
}
?>
<nav class="bg-brand-950 text-white">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="flex justify-between items-center h-16">
            <div class="flex items-center gap-6">
                <a href="<?php echo e(admin_url('index.php')); ?>" class="font-bold text-base flex items-center gap-2">
                    <i class="fas fa-gauge-high text-brand-400"></i>
                    <span class="hidden sm:inline">Admin Console</span>
                    <span class="bg-brand-600 text-white text-[10px] font-semibold uppercase tracking-wider px-2 py-0.5 rounded">
                        <?php echo e(str_replace('_', ' ', $current_admin_role)); ?>
                    </span>
                </a>

                <div class="hidden lg:flex items-center gap-1">
                    <?php if (hasAdminPermission('manage_orders')): ?>
                        <a href="<?php echo e(admin_url('pos/')); ?>" class="px-3 py-2 rounded-lg text-sm font-medium text-brand-100 hover:text-white hover:bg-white/10 transition-colors">
                            <i class="fas fa-cash-register mr-1"></i>POS
                        </a>
                        <a href="<?php echo e(admin_url('pos/mpesa-payments.php')); ?>" class="px-3 py-2 rounded-lg text-sm font-medium text-brand-100 hover:text-white hover:bg-white/10 transition-colors">
                            <i class="fas fa-mobile-alt mr-1"></i>M-Pesa
                        </a>
                    <?php endif; ?>

                    <?php if (hasAdminPermission('manage_orders') || hasAdminPermission('view_reports')): ?>
                        <a href="<?php echo e(admin_url('orders/')); ?>" class="px-3 py-2 rounded-lg text-sm font-medium text-brand-100 hover:text-white hover:bg-white/10 transition-colors">
                            <i class="fas fa-cart-shopping mr-1"></i>Orders
                            <?php echo getReadOnlyBadge('orders'); ?>
                        </a>
                    <?php endif; ?>

                    <?php if (hasAdminPermission('manage_products')): ?>
                        <a href="<?php echo e(admin_url('products/')); ?>" class="px-3 py-2 rounded-lg text-sm font-medium text-brand-100 hover:text-white hover:bg-white/10 transition-colors">
                            <i class="fas fa-box mr-1"></i>Products
                            <?php echo getReadOnlyBadge('products'); ?>
                        </a>
                    <?php endif; ?>

                    <?php if (hasAdminPermission('manage_categories')): ?>
                        <a href="<?php echo e(admin_url('categories/')); ?>" class="px-3 py-2 rounded-lg text-sm font-medium text-brand-100 hover:text-white hover:bg-white/10 transition-colors">
                            <i class="fas fa-tags mr-1"></i>Categories
                            <?php echo getReadOnlyBadge('categories'); ?>
                        </a>
                    <?php endif; ?>

                    <?php if (hasAdminPermission('manage_customers')): ?>
                        <a href="<?php echo e(admin_url('customers/')); ?>" class="px-3 py-2 rounded-lg text-sm font-medium text-brand-100 hover:text-white hover:bg-white/10 transition-colors">
                            <i class="fas fa-users mr-1"></i>Customers
                            <?php echo getReadOnlyBadge('customers'); ?>
                        </a>
                    <?php endif; ?>

                    <?php if (hasAdminPermission('view_reports')): ?>
                        <a href="<?php echo e(admin_url('reports/')); ?>" class="px-3 py-2 rounded-lg text-sm font-medium text-brand-100 hover:text-white hover:bg-white/10 transition-colors">
                            <i class="fas fa-chart-column mr-1"></i>Reports
                        </a>
                    <?php endif; ?>

                    <?php if (hasAdminPermission('manage_settings')): ?>
                        <a href="<?php echo e(admin_url('settings/')); ?>" class="px-3 py-2 rounded-lg text-sm font-medium text-brand-100 hover:text-white hover:bg-white/10 transition-colors">
                            <i class="fas fa-gear mr-1"></i>Settings
                            <?php echo getReadOnlyBadge('settings'); ?>
                        </a>
                    <?php endif; ?>

                    <?php if (hasAdminPermission('manage_admins')): ?>
                        <a href="<?php echo e(admin_url('admins/')); ?>" class="px-3 py-2 rounded-lg text-sm font-medium text-brand-100 hover:text-white hover:bg-white/10 transition-colors">
                            <i class="fas fa-user-shield mr-1"></i>Admins
                        </a>
                    <?php endif; ?>
                </div>
            </div>

            <div class="flex items-center gap-4">
                <a href="<?php echo e(url('index.php')); ?>" class="hidden sm:inline text-sm text-brand-200 hover:text-white transition-colors">
                    <i class="fas fa-arrow-up-right-from-square mr-1"></i>Corporate site
                </a>
                <span class="hidden md:inline text-sm text-brand-200">Signed in as <?php echo e($current_admin_name); ?></span>
                <a href="<?php echo e(url('logout.php?token=' . urlencode(csrf_token()))); ?>"
                   class="inline-flex items-center gap-2 bg-red-600 hover:bg-red-700 px-3 py-1.5 rounded-lg text-sm font-medium transition-colors">
                    <i class="fas fa-right-from-bracket"></i>
                    <span class="hidden sm:inline">Sign out</span>
                </a>
            </div>
        </div>
    </div>
</nav>

<!-- Mobile navigation -->
<div class="bg-brand-900 text-white lg:hidden">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-2">
        <div class="flex gap-1 overflow-x-auto">
            <?php if (hasAdminPermission('manage_orders')): ?>
                <a href="<?php echo e(admin_url('pos/')); ?>" class="whitespace-nowrap hover:bg-white/10 px-3 py-1.5 rounded text-sm">POS</a>
                <a href="<?php echo e(admin_url('orders/')); ?>" class="whitespace-nowrap hover:bg-white/10 px-3 py-1.5 rounded text-sm">Orders</a>
            <?php endif; ?>
            <?php if (hasAdminPermission('manage_products')): ?>
                <a href="<?php echo e(admin_url('products/')); ?>" class="whitespace-nowrap hover:bg-white/10 px-3 py-1.5 rounded text-sm">Products</a>
            <?php endif; ?>
            <?php if (hasAdminPermission('manage_categories')): ?>
                <a href="<?php echo e(admin_url('categories/')); ?>" class="whitespace-nowrap hover:bg-white/10 px-3 py-1.5 rounded text-sm">Categories</a>
            <?php endif; ?>
            <?php if (hasAdminPermission('manage_customers')): ?>
                <a href="<?php echo e(admin_url('customers/')); ?>" class="whitespace-nowrap hover:bg-white/10 px-3 py-1.5 rounded text-sm">Customers</a>
            <?php endif; ?>
            <?php if (hasAdminPermission('view_reports')): ?>
                <a href="<?php echo e(admin_url('reports/')); ?>" class="whitespace-nowrap hover:bg-white/10 px-3 py-1.5 rounded text-sm">Reports</a>
            <?php endif; ?>
            <?php if (hasAdminPermission('manage_settings')): ?>
                <a href="<?php echo e(admin_url('settings/')); ?>" class="whitespace-nowrap hover:bg-white/10 px-3 py-1.5 rounded text-sm">Settings</a>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- Role-based access notice -->
<script>
    document.addEventListener('DOMContentLoaded', function () {
        var canWrite = <?php echo hasWriteAccess('orders') ? 'true' : 'false'; ?>;
        var currentPath = window.location.pathname;
        var guarded = ['/orders/', '/products/', '/categories/', '/customers/', '/settings/', '/admins/', '/pos/'];
        var isGuarded = guarded.some(function (path) { return currentPath.indexOf(path) !== -1; });
        if (isGuarded && !canWrite) {
            var banner = document.createElement('div');
            banner.className = 'bg-amber-50 border-l-4 border-amber-500 text-amber-800 px-4 py-3 mb-4 mx-auto max-w-7xl mt-4 rounded-r';
            banner.innerHTML = '<div class="flex items-center gap-3">' +
                '<i class="fas fa-eye"></i>' +
                '<div><p class="font-semibold text-sm">Read-only access</p>' +
                '<p class="text-sm">You can view this section but changes cannot be saved.</p></div></div>';
            var main = document.querySelector('main') || document.body;
            main.insertBefore(banner, main.firstChild);
        }
    });
</script>
