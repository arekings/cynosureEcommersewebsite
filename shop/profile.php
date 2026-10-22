<?php
$page_title = "My Profile";
include 'header.php';
include '../auth-config.php';

// Require login
requireLogin('profile.php');

$user = getCurrentUser();
?>

<div class="container mx-auto px-4 py-8">
    <h1 class="text-3xl font-bold text-gray-800 mb-8">My Profile</h1>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
        <!-- Sidebar -->
        <div class="lg:col-span-1">
            <div class="bg-white rounded-lg shadow-sm p-6">
                <div class="text-center mb-6">
                    <div class="w-20 h-20 bg-gradient-to-br from-blue-400 to-blue-600 rounded-full flex items-center justify-center mx-auto mb-4">
                        <span class="text-white text-2xl font-bold">
                            <?php echo strtoupper(substr($user['first_name'], 0, 1) . substr($user['last_name'], 0, 1)); ?>
                        </span>
                    </div>
                    <h3 class="text-lg font-semibold text-gray-800">
                        <?php echo htmlspecialchars($user['first_name'] . ' ' . $user['last_name']); ?>
                    </h3>
                    <p class="text-gray-600 text-sm"><?php echo htmlspecialchars($user['email']); ?></p>
                </div>

                <nav class="space-y-2">
                    <a href="profile.php" class="block text-gray-700 hover:bg-gray-50 px-4 py-2 rounded-lg">
                        <i class="fas fa-user-circle mr-2"></i>Profile Information
                    </a>
                    <a href="orders.php" class="block text-gray-700 hover:bg-gray-50 px-4 py-2 rounded-lg">
                        <i class="fas fa-shopping-bag mr-2"></i>My Orders
                    </a>
                    <a href="addresses.php" class="block text-gray-700 hover:bg-gray-50 px-4 py-2 rounded-lg">
                        <i class="fas fa-map-marker-alt mr-2"></i>Addresses
                    </a>
                    <a href="wallet.php" class="block text-gray-700 hover:bg-gray-50 px-4 py-2 rounded-lg">
                        <i class="fas fa-wallet mr-2"></i>My Wallet
                    </a>
                    <a href="<?php echo e(url('logout.php?token=' . urlencode(csrf_token()))); ?>" class="block text-red-600 hover:bg-red-50 px-4 py-2 rounded-lg">
                        <i class="fas fa-sign-out-alt mr-2"></i>Sign Out
                    </a>
                </nav>
            </div>
        </div>

        <!-- Main Content -->
        <div class="lg:col-span-2">
            <div class="bg-white rounded-lg shadow-sm">
                <div class="p-6 border-b border-gray-200">
                    <h2 class="text-xl font-semibold">Profile Information</h2>
                    <p class="text-gray-600 text-sm mt-1">Update your personal information and preferences.</p>
                </div>

                <div class="p-6">
                    <form class="space-y-6">
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-2">First Name</label>
                                <input type="text" value="<?php echo htmlspecialchars($user['first_name']); ?>"
                                    class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500">
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-2">Last Name</label>
                                <input type="text" value="<?php echo htmlspecialchars($user['last_name']); ?>"
                                    class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500">
                            </div>
                        </div>

                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">Email Address</label>
                            <input type="email" value="<?php echo htmlspecialchars($user['email']); ?>"
                                class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500">
                        </div>

                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">Phone Number</label>
                            <input type="tel" value="<?php echo htmlspecialchars($user['phone']); ?>"
                                class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500">
                        </div>

                        <div class="border-t pt-6">
                            <h3 class="text-lg font-semibold text-gray-800 mb-4">Shipping Address</h3>
                            <div class="space-y-4">
                                <div>
                                    <label class="block text-sm font-medium text-gray-700 mb-2">Address</label>
                                    <input type="text" value="<?php echo htmlspecialchars($user['address']); ?>"
                                        class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500">
                                </div>

                                <div class="grid grid-cols-2 gap-4">
                                    <div>
                                        <label class="block text-sm font-medium text-gray-700 mb-2">City</label>
                                        <input type="text" value="<?php echo htmlspecialchars($user['city']); ?>"
                                            class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500">
                                    </div>
                                    <div>
                                        <label class="block text-sm font-medium text-gray-700 mb-2">State/Region</label>
                                        <input type="text" value="<?php echo htmlspecialchars($user['state']); ?>"
                                            class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500">
                                    </div>
                                </div>

                                <div class="grid grid-cols-2 gap-4">
                                    <div>
                                        <label class="block text-sm font-medium text-gray-700 mb-2">ZIP Code</label>
                                        <input type="text" value="<?php echo htmlspecialchars($user['zip_code']); ?>"
                                            class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500">
                                    </div>
                                    <div>
                                        <label class="block text-sm font-medium text-gray-700 mb-2">Country</label>
                                        <select class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500">
                                            <option value="Kenya" <?php echo ($user['country'] == 'Kenya') ? 'selected' : ''; ?>>Kenya</option>
                                            <option value="Uganda" <?php echo ($user['country'] == 'Uganda') ? 'selected' : ''; ?>>Uganda</option>
                                            <option value="Tanzania" <?php echo ($user['country'] == 'Tanzania') ? 'selected' : ''; ?>>Tanzania</option>
                                            <option value="Rwanda" <?php echo ($user['country'] == 'Rwanda') ? 'selected' : ''; ?>>Rwanda</option>
                                        </select>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="flex justify-end space-x-4 pt-6">
                            <button type="button" class="px-6 py-2 border border-gray-300 rounded-lg text-gray-700 hover:bg-gray-50">
                                Cancel
                            </button>
                            <button type="submit" class="px-6 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700">
                                Save Changes
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include 'footer.php'; ?>