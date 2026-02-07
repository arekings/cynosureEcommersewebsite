<?php
// Admin header component
if (!isset($is_admin_page)) {
    $is_admin_page = true;
}

// Get current admin role and permissions
$current_admin_role = $_SESSION['admin']['role'] ?? 'moderator';
$current_admin_permissions = $_SESSION['admin']['permissions'] ?? [];

// Function to check if admin has write access
function hasWriteAccess($section)
{
    global $current_admin_role;

    // Use the existing hasAdminPermission function from auth-config.php
    // Super admin has full write access
    if ($current_admin_role === 'super_admin') {
        return true;
    }

    // Admin has write access except for admin management
    if ($current_admin_role === 'admin') {
        return $section !== 'admins';
    }

    // Moderator has limited write access based on permissions
    $write_permissions = [
        'manage_products' => ['products', 'categories'],
        'manage_orders' => ['orders'],
        'manage_customers' => ['customers'],
        'manage_categories' => ['categories'],
        'manage_settings' => ['settings']
    ];

    foreach ($write_permissions as $permission => $sections) {
        if (in_array($section, $sections) && hasAdminPermission($permission)) {
            return true;
        }
    }

    return false;
}

// Function to get read-only badge
function getReadOnlyBadge($section)
{
    if (!hasWriteAccess($section)) {
        return '<span class="bg-yellow-500 text-yellow-900 text-xs px-2 py-1 rounded ml-2">Read Only</span>';
    }
    return '';
}
?>
<!-- Admin Header -->
<nav class="bg-gray-800 text-white">
    <div class="container mx-auto px-4">
        <div class="flex justify-between items-center py-3">
            <div class="flex items-center space-x-6">
                <a href="<?php echo ADMIN_BASE_URL; ?>index.php" class="font-bold text-lg flex items-center">
                    <i class="fas fa-tachometer-alt mr-2"></i>Admin Dashboard
                    <span class="bg-blue-500 text-white text-xs px-2 py-1 rounded ml-2">
                        <?php echo ucfirst($current_admin_role); ?>
                    </span>
                </a>
                <div class="hidden md:flex space-x-4">
                    <!-- POS -->
                    <?php if (hasAdminPermission('manage_orders')): ?>
                        <a href="<?php echo ADMIN_BASE_URL; ?>pos/" class="hover:text-blue-300 flex items-center">
                            <i class="fas fa-cash-register mr-1"></i>POS
                        </a>
                        <a href="<?php echo ADMIN_BASE_URL; ?>pos/mpesa-payments.php" class="hover:text-blue-300 flex items-center">
                            <i class="fas fa-mobile-alt mr-1"></i>M-Pesa
                        </a>
                    <?php endif; ?>

                    <!-- Orders -->
                    <?php if (hasAdminPermission('manage_orders') || hasAdminPermission('view_reports')): ?>
                        <a href="<?php echo ADMIN_BASE_URL; ?>orders/" class="hover:text-blue-300 flex items-center">
                            <i class="fas fa-shopping-cart mr-1"></i>Orders
                            <?php echo getReadOnlyBadge('orders'); ?>
                        </a>
                    <?php endif; ?>

                    <!-- Products -->
                    <?php if (hasAdminPermission('manage_products')): ?>
                        <a href="<?php echo ADMIN_BASE_URL; ?>products/" class="hover:text-blue-300 flex items-center">
                            <i class="fas fa-box mr-1"></i>Products
                            <?php echo getReadOnlyBadge('products'); ?>
                        </a>
                    <?php endif; ?>

                    <!-- Categories -->
                    <?php if (hasAdminPermission('manage_categories')): ?>
                        <a href="<?php echo ADMIN_BASE_URL; ?>categories/" class="hover:text-blue-300 flex items-center">
                            <i class="fas fa-tags mr-1"></i>Categories
                            <?php echo getReadOnlyBadge('categories'); ?>
                        </a>
                    <?php endif; ?>

                    <!-- Customers -->
                    <?php if (hasAdminPermission('manage_customers')): ?>
                        <a href="<?php echo ADMIN_BASE_URL; ?>customers/" class="hover:text-blue-300 flex items-center">
                            <i class="fas fa-users mr-1"></i>Customers
                            <?php echo getReadOnlyBadge('customers'); ?>
                        </a>
                    <?php endif; ?>

                    <!-- Reports -->
                    <?php if (hasAdminPermission('view_reports')): ?>
                        <a href="<?php echo ADMIN_BASE_URL; ?>reports/" class="hover:text-blue-300 flex items-center">
                            <i class="fas fa-chart-bar mr-1"></i>Reports
                        </a>
                    <?php endif; ?>

                    <!-- Settings -->
                    <?php if (hasAdminPermission('manage_settings')): ?>
                        <a href="<?php echo ADMIN_BASE_URL; ?>settings/" class="hover:text-blue-300 flex items-center">
                            <i class="fas fa-cog mr-1"></i>Settings
                            <?php echo getReadOnlyBadge('settings'); ?>
                        </a>
                    <?php endif; ?>

                    <!-- Admins -->
                    <?php if (hasAdminPermission('manage_admins')): ?>
                        <a href="<?php echo ADMIN_BASE_URL; ?>admins/" class="hover:text-blue-300 flex items-center">
                            <i class="fas fa-users-cog mr-1"></i>Admins
                        </a>
                    <?php endif; ?>
                </div>
            </div>
            <div class="flex items-center space-x-4">
                <span class="hidden md:inline">Welcome, <?php echo $_SESSION['admin']['username']; ?></span>
                <a href="<?php echo SITE_URL; ?>/auth-config.php?logout=true" class="bg-red-600 hover:bg-red-700 px-3 py-1 rounded text-sm">
                    <i class="fas fa-sign-out-alt mr-1"></i>Logout
                </a>
            </div>
        </div>
    </div>
</nav>

<!-- Mobile Menu -->
<div class="bg-gray-700 text-white md:hidden">
    <div class="container mx-auto px-4 py-2">
        <div class="flex space-x-4 overflow-x-auto">
            <!-- POS -->
            <?php if (hasAdminPermission('manage_orders')): ?>
                <a href="<?php echo ADMIN_BASE_URL; ?>pos/" class="whitespace-nowrap hover:text-blue-300 text-sm flex items-center">
                    <i class="fas fa-cash-register mr-1"></i>POS
                </a>
            <?php endif; ?>

            <!-- Orders -->
            <?php if (hasAdminPermission('manage_orders') || hasAdminPermission('view_reports')): ?>
                <a href="<?php echo ADMIN_BASE_URL; ?>orders/" class="whitespace-nowrap hover:text-blue-300 text-sm flex items-center">
                    <i class="fas fa-shopping-cart mr-1"></i>Orders
                    <?php echo getReadOnlyBadge('orders'); ?>
                </a>
            <?php endif; ?>

            <!-- Products -->
            <?php if (hasAdminPermission('manage_products')): ?>
                <a href="<?php echo ADMIN_BASE_URL; ?>products/" class="whitespace-nowrap hover:text-blue-300 text-sm flex items-center">
                    <i class="fas fa-box mr-1"></i>Products
                    <?php echo getReadOnlyBadge('products'); ?>
                </a>
            <?php endif; ?>

            <!-- Categories -->
            <?php if (hasAdminPermission('manage_categories')): ?>
                <a href="<?php echo ADMIN_BASE_URL; ?>categories/" class="whitespace-nowrap hover:text-blue-300 text-sm flex items-center">
                    <i class="fas fa-tags mr-1"></i>Categories
                    <?php echo getReadOnlyBadge('categories'); ?>
                </a>
            <?php endif; ?>

            <!-- Customers -->
            <?php if (hasAdminPermission('manage_customers')): ?>
                <a href="<?php echo ADMIN_BASE_URL; ?>customers/" class="whitespace-nowrap hover:text-blue-300 text-sm flex items-center">
                    <i class="fas fa-users mr-1"></i>Customers
                    <?php echo getReadOnlyBadge('customers'); ?>
                </a>
            <?php endif; ?>

            <!-- Reports -->
            <?php if (hasAdminPermission('view_reports')): ?>
                <a href="<?php echo ADMIN_BASE_URL; ?>reports/" class="whitespace-nowrap hover:text-blue-300 text-sm">
                    <i class="fas fa-chart-bar mr-1"></i>Reports
                </a>
            <?php endif; ?>

            <!-- Settings -->
            <?php if (hasAdminPermission('manage_settings')): ?>
                <a href="<?php echo ADMIN_BASE_URL; ?>settings/" class="whitespace-nowrap hover:text-blue-300 text-sm">
                    <i class="fas fa-cog mr-1"></i>Settings
                </a>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- Role-based access JavaScript -->
<script>
    document.addEventListener('DOMContentLoaded', function() {
        // Check if current page is read-only for this user
        const currentPath = window.location.pathname;
        const pathSections = {
            'orders': ['/orders/'],
            'products': ['/products/'],
            'categories': ['/categories/'],
            'customers': ['/customers/'],
            'settings': ['/settings/'],
            'admins': ['/admins/'],
            'pos': ['/pos/']
        };

        // Function to check if user has write access on current page
        function checkWriteAccess() {
            for (const [section, paths] of Object.entries(pathSections)) {
                for (const path of paths) {
                    if (currentPath.includes(path)) {
                        // PHP variable needs to be passed differently
                        const sectionName = '<?php echo json_encode($section); ?>';
                        return <?php echo hasWriteAccess($section) ? 'true' : 'false'; ?>;
                    }
                }
            }
            return true; // Default to write access if section not found
        }

        const hasWriteAccess = checkWriteAccess();

        if (!hasWriteAccess) {
            // Disable form submissions
            document.addEventListener('submit', function(e) {
                if (!confirm('You have read-only access to this section. Changes will not be saved.')) {
                    e.preventDefault();
                }
            });

            // Disable form inputs
            const formElements = document.querySelectorAll('input, select, textarea, button[type="submit"]');
            formElements.forEach(element => {
                if (element.type !== 'hidden') {
                    element.disabled = true;
                    element.style.opacity = '0.6';
                    element.style.cursor = 'not-allowed';
                }
            });

            // Show read-only notification
            const readOnlyNotification = document.createElement('div');
            readOnlyNotification.className = 'bg-yellow-100 border-l-4 border-yellow-500 text-yellow-700 p-4 mb-4';
            readOnlyNotification.innerHTML = `
            <div class="flex items-center">
                <i class="fas fa-eye mr-2"></i>
                <div>
                    <p class="font-bold">Read-Only Mode</p>
                    <p class="text-sm">You have view-only access to this section. Changes cannot be saved.</p>
                </div>
            </div>
        `;

            // Insert notification at the top of the content
            const mainContent = document.querySelector('.container.mx-auto') || document.body;
            mainContent.insertBefore(readOnlyNotification, mainContent.firstChild);
        }
    });
</script>