<?php
// Start session at the very beginning
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$page_title = "My Addresses";
include 'header.php';
include '../auth-config.php';
include '../database.php';

// Require login
requireLogin('addresses.php');

$database = new Database();
$conn = $database->getConnection();
$user = getCurrentUser();

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    if (isset($_POST['save_address'])) {
        $address_data = [
            'first_name' => trim($_POST['first_name']),
            'last_name' => trim($_POST['last_name']),
            'phone' => trim($_POST['phone']),
            'address' => trim($_POST['address']),
            'city' => trim($_POST['city']),
            'state' => trim($_POST['state']),
            'zip_code' => trim($_POST['zip_code']),
            'country' => trim($_POST['country']),
            'is_default' => isset($_POST['is_default']) ? 1 : 0
        ];

        // Validate required fields
        $required_fields = ['first_name', 'last_name', 'phone', 'address', 'city', 'state', 'zip_code', 'country'];
        $valid = true;

        foreach ($required_fields as $field) {
            if (empty($address_data[$field])) {
                $valid = false;
                $_SESSION['error'] = 'Please fill in all required fields.';
                break;
            }
        }

        if ($valid) {
            try {
                // If setting as default, remove default from other addresses
                if ($address_data['is_default']) {
                    $query = "UPDATE users SET is_default_address = 0 WHERE id = :user_id";
                    $stmt = $conn->prepare($query);
                    $stmt->bindParam(':user_id', $user['id']);
                    $stmt->execute();
                }

                // Update user's main address (for backward compatibility)
                $query = "UPDATE users SET 
                         first_name = :first_name,
                         last_name = :last_name,
                         phone = :phone,
                         address = :address,
                         city = :city,
                         state = :state,
                         zip_code = :zip_code,
                         country = :country,
                         is_default_address = :is_default
                         WHERE id = :user_id";

                $stmt = $conn->prepare($query);
                $stmt->bindParam(':first_name', $address_data['first_name']);
                $stmt->bindParam(':last_name', $address_data['last_name']);
                $stmt->bindParam(':phone', $address_data['phone']);
                $stmt->bindParam(':address', $address_data['address']);
                $stmt->bindParam(':city', $address_data['city']);
                $stmt->bindParam(':state', $address_data['state']);
                $stmt->bindParam(':zip_code', $address_data['zip_code']);
                $stmt->bindParam(':country', $address_data['country']);
                $stmt->bindParam(':is_default', $address_data['is_default']);
                $stmt->bindParam(':user_id', $user['id']);

                if ($stmt->execute()) {
                    $_SESSION['success'] = 'Address updated successfully!';
                    // Refresh user data
                    $query = "SELECT * FROM users WHERE id = :user_id";
                    $stmt = $conn->prepare($query);
                    $stmt->bindParam(':user_id', $user['id']);
                    $stmt->execute();
                    $_SESSION['user'] = $stmt->fetch(PDO::FETCH_ASSOC);
                } else {
                    $_SESSION['error'] = 'Failed to update address. Please try again.';
                }
            } catch (Exception $e) {
                $_SESSION['error'] = 'Error updating address: ' . $e->getMessage();
            }
        }
    }
}

// Get user's current address data
$current_address = [
    'first_name' => $user['first_name'],
    'last_name' => $user['last_name'],
    'phone' => $user['phone'],
    'address' => $user['address'],
    'city' => $user['city'],
    'state' => $user['state'],
    'zip_code' => $user['zip_code'],
    'country' => $user['country'],
    'is_default' => $user['is_default_address'] ?? 1
];
?>

<div class="container mx-auto px-4 py-8">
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
                    <a href="addresses.php" class="block bg-blue-50 text-blue-700 px-4 py-2 rounded-lg font-medium">
                        <i class="fas fa-map-marker-alt mr-2"></i>Addresses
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
                    <h2 class="text-xl font-semibold">Shipping Addresses</h2>
                    <p class="text-gray-600 text-sm mt-1">Manage your shipping addresses for faster checkout.</p>
                </div>

                <div class="p-6">
                    <!-- Default Address -->
                    <div class="mb-8">
                        <h3 class="text-lg font-semibold text-gray-800 mb-4">Default Shipping Address</h3>

                        <div class="bg-gray-50 rounded-lg p-6 border-2 border-blue-200">
                            <div class="flex justify-between items-start mb-4">
                                <div>
                                    <span class="inline-flex items-center px-3 py-1 rounded-full text-sm font-medium bg-blue-100 text-blue-800">
                                        <i class="fas fa-star mr-1"></i> Default Address
                                    </span>
                                </div>
                                <button type="button" onclick="toggleEditForm()" class="text-blue-600 hover:text-blue-800 font-medium text-sm">
                                    <i class="fas fa-edit mr-1"></i> Edit
                                </button>
                            </div>

                            <div id="address-display">
                                <div class="grid grid-cols-1 md:grid-cols-2 gap-4 text-sm">
                                    <div>
                                        <p class="font-semibold text-gray-800"><?php echo htmlspecialchars($current_address['first_name'] . ' ' . $current_address['last_name']); ?></p>
                                        <p class="text-gray-600"><i class="fas fa-phone text-slate-400"></i> <?php echo htmlspecialchars($current_address['phone']); ?></p>
                                    </div>
                                    <div>
                                        <p class="text-gray-600"><?php echo htmlspecialchars($current_address['address']); ?></p>
                                        <p class="text-gray-600">
                                            <?php echo htmlspecialchars($current_address['city'] . ', ' . $current_address['state'] . ' ' . $current_address['zip_code']); ?>
                                        </p>
                                        <p class="text-gray-600"><?php echo htmlspecialchars($current_address['country']); ?></p>
                                    </div>
                                </div>
                            </div>

                            <!-- Edit Form (Initially Hidden) -->
                            <div id="edit-form" class="hidden">
                                <form method="POST" class="space-y-4">
                                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                        <div>
                                            <label class="block text-sm font-medium text-gray-700 mb-2">First Name *</label>
                                            <input type="text" name="first_name" value="<?php echo htmlspecialchars($current_address['first_name']); ?>" required
                                                class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500">
                                        </div>
                                        <div>
                                            <label class="block text-sm font-medium text-gray-700 mb-2">Last Name *</label>
                                            <input type="text" name="last_name" value="<?php echo htmlspecialchars($current_address['last_name']); ?>" required
                                                class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500">
                                        </div>
                                    </div>

                                    <div>
                                        <label class="block text-sm font-medium text-gray-700 mb-2">Phone Number *</label>
                                        <input type="tel" name="phone" value="<?php echo htmlspecialchars($current_address['phone']); ?>" required
                                            class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500">
                                    </div>

                                    <div>
                                        <label class="block text-sm font-medium text-gray-700 mb-2">Street Address *</label>
                                        <input type="text" name="address" value="<?php echo htmlspecialchars($current_address['address']); ?>" required
                                            placeholder="Enter your street address"
                                            class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500">
                                    </div>

                                    <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                                        <div>
                                            <label class="block text-sm font-medium text-gray-700 mb-2">City *</label>
                                            <input type="text" name="city" value="<?php echo htmlspecialchars($current_address['city']); ?>" required
                                                class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500">
                                        </div>
                                        <div>
                                            <label class="block text-sm font-medium text-gray-700 mb-2">State/Region *</label>
                                            <input type="text" name="state" value="<?php echo htmlspecialchars($current_address['state']); ?>" required
                                                class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500">
                                        </div>
                                        <div>
                                            <label class="block text-sm font-medium text-gray-700 mb-2">ZIP Code *</label>
                                            <input type="text" name="zip_code" value="<?php echo htmlspecialchars($current_address['zip_code']); ?>" required
                                                class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500">
                                        </div>
                                    </div>

                                    <div>
                                        <label class="block text-sm font-medium text-gray-700 mb-2">Country *</label>
                                        <select name="country" required
                                            class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500">
                                            <option value="Kenya" <?php echo ($current_address['country'] == 'Kenya') ? 'selected' : ''; ?>>Kenya</option>
                                            <option value="Uganda" <?php echo ($current_address['country'] == 'Uganda') ? 'selected' : ''; ?>>Uganda</option>
                                            <option value="Tanzania" <?php echo ($current_address['country'] == 'Tanzania') ? 'selected' : ''; ?>>Tanzania</option>
                                            <option value="Rwanda" <?php echo ($current_address['country'] == 'Rwanda') ? 'selected' : ''; ?>>Rwanda</option>
                                            <option value="Burundi" <?php echo ($current_address['country'] == 'Burundi') ? 'selected' : ''; ?>>Burundi</option>
                                            <option value="South Sudan" <?php echo ($current_address['country'] == 'South Sudan') ? 'selected' : ''; ?>>South Sudan</option>
                                        </select>
                                    </div>

                                    <div class="flex items-center">
                                        <input type="checkbox" name="is_default" id="is_default" value="1" checked
                                            class="h-4 w-4 text-blue-600 focus:ring-blue-500 border-gray-300 rounded">
                                        <label for="is_default" class="ml-2 block text-sm text-gray-900">
                                            Set as default shipping address
                                        </label>
                                    </div>

                                    <div class="flex justify-end space-x-4 pt-4">
                                        <button type="button" onclick="toggleEditForm()" class="px-6 py-2 border border-gray-300 rounded-lg text-gray-700 hover:bg-gray-50">
                                            Cancel
                                        </button>
                                        <button type="submit" name="save_address" class="px-6 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700">
                                            Save Changes
                                        </button>
                                    </div>
                                </form>
                            </div>
                        </div>
                    </div>

                    <!-- Address Usage Tips -->
                    <div class="bg-blue-50 border border-blue-200 rounded-lg p-6">
                        <h3 class="text-lg font-semibold text-blue-800 mb-3">Address Tips</h3>
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4 text-sm text-blue-700">
                            <div class="flex items-start">
                                <i class="fas fa-check-circle mt-1 mr-3 text-blue-600"></i>
                                <span>Ensure your address is accurate for successful deliveries</span>
                            </div>
                            <div class="flex items-start">
                                <i class="fas fa-check-circle mt-1 mr-3 text-blue-600"></i>
                                <span>Include landmarks or directions if needed</span>
                            </div>
                            <div class="flex items-start">
                                <i class="fas fa-check-circle mt-1 mr-3 text-blue-600"></i>
                                <span>Keep your phone number updated for delivery updates</span>
                            </div>
                            <div class="flex items-start">
                                <i class="fas fa-check-circle mt-1 mr-3 text-blue-600"></i>
                                <span>Your default address will be used for checkout</span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Order History with Address Usage -->
            <div class="bg-white rounded-lg shadow-sm mt-6">
                <div class="p-6 border-b border-gray-200">
                    <h3 class="text-lg font-semibold">Recent Orders with This Address</h3>
                </div>
                <div class="p-6">
                    <?php
                    // Get recent orders using this address
                    $query = "SELECT order_number, created_at, total_amount, status 
                              FROM orders 
                              WHERE user_id = :user_id 
                              ORDER BY created_at DESC 
                              LIMIT 5";
                    $stmt = $conn->prepare($query);
                    $stmt->bindParam(':user_id', $user['id']);
                    $stmt->execute();
                    $recent_orders = $stmt->fetchAll(PDO::FETCH_ASSOC);
                    ?>

                    <?php if (empty($recent_orders)): ?>
                        <div class="text-center py-4">
                            <i class="fas fa-shopping-bag text-gray-400 text-3xl mb-3"></i>
                            <p class="text-gray-600">No orders found using this address</p>
                            <p class="text-gray-500 text-sm mt-1">Your orders will appear here once you start shopping</p>
                        </div>
                    <?php else: ?>
                        <div class="space-y-3">
                            <?php foreach ($recent_orders as $order): ?>
                                <div class="flex justify-between items-center p-3 border border-gray-200 rounded-lg">
                                    <div>
                                        <p class="font-semibold text-gray-800"><?php echo $order['order_number']; ?></p>
                                        <p class="text-sm text-gray-600"><?php echo date('M j, Y', strtotime($order['created_at'])); ?></p>
                                    </div>
                                    <div class="text-right">
                                        <p class="font-semibold text-gray-800">KES <?php echo number_format($order['total_amount'], 2); ?></p>
                                        <span class="inline-flex items-center px-2 py-1 rounded-full text-xs font-medium 
                                            <?php echo $order['status'] === 'delivered' ? 'bg-green-100 text-green-800' : 'bg-blue-100 text-blue-800'; ?>">
                                            <?php echo ucfirst($order['status']); ?>
                                        </span>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                        <div class="text-center mt-4">
                            <a href="orders.php" class="text-blue-600 hover:text-blue-800 text-sm font-medium">
                                View All Orders <i class="fas fa-arrow-right ml-1"></i>
                            </a>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
    function toggleEditForm() {
        const display = document.getElementById('address-display');
        const form = document.getElementById('edit-form');

        if (display.classList.contains('hidden')) {
            display.classList.remove('hidden');
            form.classList.add('hidden');
        } else {
            display.classList.add('hidden');
            form.classList.remove('hidden');
        }
    }

    // Initialize form state
    document.addEventListener('DOMContentLoaded', function() {
        // Check if there are form errors to show the form
        <?php if (isset($_SESSION['error'])): ?>
            document.getElementById('address-display').classList.add('hidden');
            document.getElementById('edit-form').classList.remove('hidden');
        <?php endif; ?>
    });
</script>

<?php include 'footer.php'; ?>