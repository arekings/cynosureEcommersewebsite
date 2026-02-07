<?php
/**
 * Test Script for Admin Login Redirect Fix
 * 
 * This script tests the admin login redirect functionality to ensure
 * admins are redirected to the admin dashboard (not customer side).
 */

// Enable error reporting
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Include configuration
include 'config.php';
include 'auth-config.php';

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Login Redirect Test</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body class="bg-gray-100 min-h-screen">
    <div class="container mx-auto px-4 py-8">
        <h1 class="text-3xl font-bold text-gray-800 mb-6">
            <i class="fas fa-vial text-blue-600 mr-2"></i>Admin Login Redirect Test
        </h1>

        <!-- Configuration Check -->
        <div class="bg-white rounded-lg shadow-md p-6 mb-6">
            <h2 class="text-xl font-semibold text-gray-800 mb-4">
                <i class="fas fa-cog text-gray-600 mr-2"></i>Configuration Check
            </h2>
            <div class="space-y-2">
                <div class="flex items-center">
                    <span class="font-medium text-gray-700 w-48">SITE_URL:</span>
                    <span class="text-blue-600 font-mono"><?php echo SITE_URL; ?></span>
                </div>
                <div class="flex items-center">
                    <span class="font-medium text-gray-700 w-48">ADMIN_PATH:</span>
                    <span class="text-blue-600 font-mono"><?php echo ADMIN_PATH; ?></span>
                </div>
                <div class="flex items-center">
                    <span class="font-medium text-gray-700 w-48">ADMIN_BASE_URL:</span>
                    <span class="text-blue-600 font-mono"><?php echo ADMIN_BASE_URL; ?></span>
                </div>
            </div>
        </div>

        <!-- Expected URLs -->
        <div class="bg-white rounded-lg shadow-md p-6 mb-6">
            <h2 class="text-xl font-semibold text-gray-800 mb-4">
                <i class="fas fa-link text-green-600 mr-2"></i>Expected URLs
            </h2>
            <div class="space-y-3">
                <div class="bg-blue-50 border-l-4 border-blue-500 p-4">
                    <h3 class="font-semibold text-blue-800 mb-2">Admin Panel</h3>
                    <div class="space-y-1 text-sm">
                        <div><strong>Login:</strong> <code class="bg-blue-100 px-2 py-1 rounded"><?php echo ADMIN_BASE_URL; ?>login.php</code></div>
                        <div><strong>Dashboard:</strong> <code class="bg-blue-100 px-2 py-1 rounded"><?php echo ADMIN_BASE_URL; ?>index.php</code></div>
                        <div><strong>Logout:</strong> <code class="bg-blue-100 px-2 py-1 rounded"><?php echo SITE_URL; ?>/auth-config.php?logout=true</code></div>
                    </div>
                </div>
                <div class="bg-green-50 border-l-4 border-green-500 p-4">
                    <h3 class="font-semibold text-green-800 mb-2">Customer Side</h3>
                    <div class="space-y-1 text-sm">
                        <div><strong>Home:</strong> <code class="bg-green-100 px-2 py-1 rounded"><?php echo SITE_URL; ?>/index.php</code></div>
                        <div><strong>Login:</strong> <code class="bg-green-100 px-2 py-1 rounded"><?php echo SITE_URL; ?>/login.php</code></div>
                        <div><strong>Logout:</strong> <code class="bg-green-100 px-2 py-1 rounded"><?php echo SITE_URL; ?>/auth-config.php?logout=true</code></div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Session Status -->
        <div class="bg-white rounded-lg shadow-md p-6 mb-6">
            <h2 class="text-xl font-semibold text-gray-800 mb-4">
                <i class="fas fa-user-shield text-purple-600 mr-2"></i>Session Status
            </h2>
            <div class="space-y-3">
                <div class="flex items-center justify-between p-3 bg-gray-50 rounded">
                    <span class="font-medium text-gray-700">Admin Logged In:</span>
                    <span class="<?php echo isAdminLoggedIn() ? 'text-green-600' : 'text-red-600'; ?> font-semibold">
                        <i class="fas <?php echo isAdminLoggedIn() ? 'fa-check-circle' : 'fa-times-circle'; ?> mr-1"></i>
                        <?php echo isAdminLoggedIn() ? 'Yes' : 'No'; ?>
                    </span>
                </div>
                <?php if (isAdminLoggedIn()): ?>
                    <div class="flex items-center justify-between p-3 bg-gray-50 rounded">
                        <span class="font-medium text-gray-700">Admin Username:</span>
                        <span class="text-blue-600 font-semibold"><?php echo htmlspecialchars($_SESSION['admin']['username']); ?></span>
                    </div>
                    <div class="flex items-center justify-between p-3 bg-gray-50 rounded">
                        <span class="font-medium text-gray-700">Admin Role:</span>
                        <span class="text-purple-600 font-semibold"><?php echo htmlspecialchars($_SESSION['admin']['role']); ?></span>
                    </div>
                <?php endif; ?>
                <div class="flex items-center justify-between p-3 bg-gray-50 rounded">
                    <span class="font-medium text-gray-700">Customer Logged In:</span>
                    <span class="<?php echo isLoggedIn() ? 'text-green-600' : 'text-red-600'; ?> font-semibold">
                        <i class="fas <?php echo isLoggedIn() ? 'fa-check-circle' : 'fa-times-circle'; ?> mr-1"></i>
                        <?php echo isLoggedIn() ? 'Yes' : 'No'; ?>
                    </span>
                </div>
            </div>
        </div>

        <!-- Test Actions -->
        <div class="bg-white rounded-lg shadow-md p-6 mb-6">
            <h2 class="text-xl font-semibold text-gray-800 mb-4">
                <i class="fas fa-play-circle text-orange-600 mr-2"></i>Test Actions
            </h2>
            <div class="space-y-4">
                <?php if (!isAdminLoggedIn()): ?>
                    <div class="bg-blue-50 border border-blue-200 p-4 rounded">
                        <h3 class="font-semibold text-blue-800 mb-2">Test Admin Login</h3>
                        <p class="text-sm text-gray-600 mb-3">Click below to test admin login redirect:</p>
                        <a href="<?php echo ADMIN_BASE_URL; ?>login.php" class="inline-block bg-blue-600 text-white px-4 py-2 rounded hover:bg-blue-700 transition">
                            <i class="fas fa-sign-in-alt mr-2"></i>Go to Admin Login
                        </a>
                    </div>
                <?php else: ?>
                    <div class="bg-green-50 border border-green-200 p-4 rounded">
                        <h3 class="font-semibold text-green-800 mb-2">Admin Already Logged In</h3>
                        <p class="text-sm text-gray-600 mb-3">You are currently logged in as admin. Test the redirect:</p>
                        <div class="space-x-2">
                            <a href="<?php echo ADMIN_BASE_URL; ?>index.php" class="inline-block bg-green-600 text-white px-4 py-2 rounded hover:bg-green-700 transition">
                                <i class="fas fa-tachometer-alt mr-2"></i>Go to Admin Dashboard
                            </a>
                            <a href="<?php echo SITE_URL; ?>/auth-config.php?logout=true" class="inline-block bg-red-600 text-white px-4 py-2 rounded hover:bg-red-700 transition">
                                <i class="fas fa-sign-out-alt mr-2"></i>Logout
                            </a>
                        </div>
                    </div>
                <?php endif; ?>

                <div class="bg-yellow-50 border border-yellow-200 p-4 rounded">
                    <h3 class="font-semibold text-yellow-800 mb-2">Test Customer Login (for comparison)</h3>
                    <p class="text-sm text-gray-600 mb-3">Click below to test customer login redirect:</p>
                    <a href="<?php echo SITE_URL; ?>/login.php" class="inline-block bg-yellow-600 text-white px-4 py-2 rounded hover:bg-yellow-700 transition">
                        <i class="fas fa-sign-in-alt mr-2"></i>Go to Customer Login
                    </a>
                </div>
            </div>
        </div>

        <!-- Expected Behavior -->
        <div class="bg-white rounded-lg shadow-md p-6">
            <h2 class="text-xl font-semibold text-gray-800 mb-4">
                <i class="fas fa-check-double text-teal-600 mr-2"></i>Expected Behavior
            </h2>
            <div class="space-y-4">
                <div class="flex items-start">
                    <div class="flex-shrink-0 w-8 h-8 bg-green-100 rounded-full flex items-center justify-center mr-3">
                        <span class="text-green-600 font-bold">1</span>
                    </div>
                    <div>
                        <h3 class="font-semibold text-gray-800">Admin Login</h3>
                        <p class="text-sm text-gray-600">When you login at <code><?php echo ADMIN_BASE_URL; ?>login.php</code>, you should be redirected to <code><?php echo ADMIN_BASE_URL; ?>index.php</code> (Admin Dashboard)</p>
                    </div>
                </div>
                <div class="flex items-start">
                    <div class="flex-shrink-0 w-8 h-8 bg-green-100 rounded-full flex items-center justify-center mr-3">
                        <span class="text-green-600 font-bold">2</span>
                    </div>
                    <div>
                        <h3 class="font-semibold text-gray-800">Admin Logout</h3>
                        <p class="text-sm text-gray-600">When you logout as admin, you should be redirected to <code><?php echo ADMIN_BASE_URL; ?>login.php</code></p>
                    </div>
                </div>
                <div class="flex items-start">
                    <div class="flex-shrink-0 w-8 h-8 bg-green-100 rounded-full flex items-center justify-center mr-3">
                        <span class="text-green-600 font-bold">3</span>
                    </div>
                    <div>
                        <h3 class="font-semibold text-gray-800">Customer Login</h3>
                        <p class="text-sm text-gray-600">When you login at <code><?php echo SITE_URL; ?>/login.php</code>, you should be redirected to <code><?php echo SITE_URL; ?>/index.php</code> (Customer Home)</p>
                    </div>
                </div>
                <div class="flex items-start">
                    <div class="flex-shrink-0 w-8 h-8 bg-red-100 rounded-full flex items-center justify-center mr-3">
                        <span class="text-red-600 font-bold">!</span>
                    </div>
                    <div>
                        <h3 class="font-semibold text-red-800">NOT Expected</h3>
                        <p class="text-sm text-gray-600">Admin login should <strong>NOT</strong> redirect to customer side (<code><?php echo SITE_URL; ?>/index.php</code>)</p>
                    </div>
                </div>
            </div>
        </div>

        <!-- Footer -->
        <div class="mt-8 text-center text-gray-500 text-sm">
            <p>Admin Login Redirect Fix Test Script</p>
            <p>For detailed documentation, see <a href="ADMIN_LOGIN_REDIRECT_FIX.md" class="text-blue-600 hover:underline">ADMIN_LOGIN_REDIRECT_FIX.md</a></p>
        </div>
    </div>
</body>
</html>
