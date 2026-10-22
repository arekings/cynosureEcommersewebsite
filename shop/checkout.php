<?php
// Start session at the very beginning
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$page_title = "Checkout";

// Include all necessary files
include '../config.php';
include '../auth-config.php';
include '../shipping-config.php';

// Redirect to login if not authenticated
if (!isLoggedIn()) {
    $_SESSION['redirect_url'] = 'checkout.php';
    header('Location: login.php');
    exit;
}

// Redirect if cart is empty
if (empty($_SESSION['cart'])) {
    header('Location: cart.php');
    exit;
}

// Get current user
$user = getCurrentUser();

// Calculate totals
$subtotal = 0;
foreach ($_SESSION['cart'] as $item) {
    $subtotal += $item['product']['price'] * $item['quantity'];
}

// Get shipping fee based on subtotal and country
$selected_country = $_POST['country'] ?? $user['country'] ?? 'Kenya';
$shipping = ShippingConfig::getShippingFee($subtotal, $selected_country);
$total = $subtotal + $shipping;

// Get user's wallet balance
if (!class_exists('Database')) {
    include '../database.php';
}
$database = new Database();
$conn = $database->getConnection();

$wallet_balance = 0;
try {
    $query = "SELECT wallet_balance FROM users WHERE id = :user_id";
    $stmt = $conn->prepare($query);
    $stmt->bindParam(':user_id', $user['id']);
    $stmt->execute();
    $user_data = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($user_data && isset($user_data['wallet_balance'])) {
        $wallet_balance = floatval($user_data['wallet_balance']);
    }
} catch (Exception $e) {
    $wallet_balance = 0;
}

$has_sufficient_balance = $wallet_balance >= $total;

// Now include header after all processing
include 'header.php';
?>

<div class="container mx-auto px-4 py-8">
    <div class="flex items-center mb-6">
        <a href="cart.php" class="text-blue-600 hover:text-blue-800 mr-4">
            <i class="fas fa-arrow-left"></i>
        </a>
        <h1 class="text-3xl font-bold text-gray-800">Checkout</h1>
    </div>

    <?php if (isset($_SESSION['error'])): ?>
        <div class="bg-red-50 border border-red-200 rounded-lg p-4 mb-6">
            <div class="flex items-center">
                <i class="fas fa-exclamation-circle text-red-600 mr-3"></i>
                <div class="flex-1">
                    <p class="text-red-800 font-medium">Error</p>
                    <p class="text-red-700 text-sm"><?php echo htmlspecialchars($_SESSION['error']); ?></p>
                </div>
                <button onclick="this.parentElement.parentElement.remove()" class="text-red-600 hover:text-red-800">
                    <i class="fas fa-times"></i>
                </button>
            </div>
        </div>
        <?php unset($_SESSION['error']); ?>
    <?php endif; ?>

    <div class="flex flex-col lg:flex-row gap-8">
        <!-- Checkout Form -->
        <div class="lg:w-2/3">
            <form action="checkout-process.php" method="POST" class="space-y-6" id="checkout-form">
                <?php echo csrf_field(); ?>
                <!-- Customer Information -->
                <div class="bg-white rounded-lg shadow-sm p-6">
                    <div class="flex items-center justify-between mb-4">
                        <h2 class="text-xl font-semibold">Customer Information</h2>
                        <span class="text-sm text-green-600 bg-green-50 px-3 py-1 rounded-full">
                            <i class="fas fa-check-circle mr-1"></i> Signed in as <?php echo htmlspecialchars($user['first_name']); ?>
                        </span>
                    </div>
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">First Name *</label>
                            <input type="text" name="first_name" value="<?php echo htmlspecialchars($user['first_name']); ?>" required
                                class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500">
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">Last Name *</label>
                            <input type="text" name="last_name" value="<?php echo htmlspecialchars($user['last_name']); ?>" required
                                class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500">
                        </div>
                        <div class="md:col-span-2">
                            <label class="block text-sm font-medium text-gray-700 mb-2">Email Address *</label>
                            <input type="email" name="email" value="<?php echo htmlspecialchars($user['email']); ?>" required
                                class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500">
                        </div>
                        <div class="md:col-span-2">
                            <label class="block text-sm font-medium text-gray-700 mb-2">
                                Phone Number *
                                <span class="text-xs text-blue-600 font-normal ml-2">(Used for M-Pesa payment)</span>
                            </label>
                            <input type="tel" name="phone" id="phone-input" value="<?php echo htmlspecialchars($user['phone']); ?>" required
                                placeholder="e.g., 0712345678 or 254712345678"
                                class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500">
                            <p class="text-xs text-gray-500 mt-1">
                                <i class="fas fa-info-circle mr-1"></i>
                                Enter the phone number registered with M-Pesa. You'll receive a payment prompt on this number.
                            </p>
                        </div>
                    </div>
                </div>

                <!-- Shipping Address -->
                <div class="bg-white rounded-lg shadow-sm p-6">
                    <h2 class="text-xl font-semibold mb-4">Shipping Address</h2>
                    <div class="space-y-4">
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">Address *</label>
                            <input type="text" name="address" value="<?php echo htmlspecialchars($user['address'] ?? ''); ?>" required
                                placeholder="Enter your street address"
                                class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500">
                        </div>
                        <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-2">City *</label>
                                <input type="text" name="city" value="<?php echo htmlspecialchars($user['city'] ?? ''); ?>" required
                                    class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500">
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-2">State/Region *</label>
                                <input type="text" name="state" value="<?php echo htmlspecialchars($user['state'] ?? ''); ?>" required
                                    class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500">
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-2">ZIP Code *</label>
                                <input type="text" name="zip_code" value="<?php echo htmlspecialchars($user['zip_code'] ?? ''); ?>" required
                                    class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500">
                            </div>
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">Country *</label>
                            <select name="country" required onchange="updateShippingFee()"
                                class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500">
                                <?php foreach (ShippingConfig::getAvailableCountries() as $country): ?>
                                    <option value="<?php echo $country; ?>"
                                        <?php echo ($selected_country == $country) ? 'selected' : ''; ?>>
                                        <?php echo $country; ?> - KES <?php echo ShippingConfig::INTERNATIONAL_SHIPPING_FEES[$country]; ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>
                </div>

                <!-- Payment Method -->
                <div class="bg-white rounded-lg shadow-sm p-6">
                    <h2 class="text-xl font-semibold mb-4">Payment Method</h2>
                    <div class="space-y-3">
                        <label class="flex items-center p-4 border border-gray-300 rounded-lg cursor-pointer hover:border-blue-500 payment-method">
                            <input type="radio" name="payment_method" value="mpesa" checked class="text-blue-600 focus:ring-blue-500" onchange="toggleMpesaInfo()">
                            <span class="ml-3 flex-1">
                                <span class="font-medium">M-Pesa</span>
                                <p class="text-sm text-gray-500">Pay securely with M-Pesa</p>
                            </span>
                            <img src="https://upload.wikimedia.org/wikipedia/commons/1/15/M-PESA_LOGO-01.svg" alt="M-Pesa" class="h-8 ml-4">
                        </label>

                        <!-- M-Pesa Payment Info -->
                        <div id="mpesa-info" class="bg-green-50 border border-green-200 rounded-lg p-4">
                            <div class="flex items-start">
                                <i class="fas fa-mobile-alt text-green-600 text-xl mr-3 mt-1"></i>
                                <div class="flex-1">
                                    <h4 class="font-semibold text-green-800 mb-2">M-Pesa Payment Process</h4>
                                    <ol class="text-sm text-green-700 space-y-1 list-decimal list-inside">
                                        <li>Click "Complete Order" below</li>
                                        <li>You'll receive an M-Pesa prompt on your phone</li>
                                        <li>Enter your M-Pesa PIN to confirm payment</li>
                                        <li>Wait for payment confirmation</li>
                                    </ol>
                                    <div class="mt-3 p-2 bg-white rounded border border-green-200">
                                        <p class="text-xs text-green-800">
                                            <strong>Payment will be sent to:</strong> 
                                            <span id="mpesa-phone-display"><?php echo htmlspecialchars($user['phone']); ?></span>
                                        </p>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <label class="flex items-center p-4 border border-gray-300 rounded-lg cursor-pointer hover:border-blue-500 payment-method">
                            <input type="radio" name="payment_method" value="card" class="text-blue-600 focus:ring-blue-500" onchange="toggleMpesaInfo()">
                            <span class="ml-3 flex-1">
                                <span class="font-medium">Credit/Debit Card</span>
                                <p class="text-sm text-gray-500">Pay with Visa, MasterCard</p>
                            </span>
                            <div class="flex ml-4">
                                <img src="https://upload.wikimedia.org/wikipedia/commons/5/5e/Visa_Inc._logo.svg" alt="Visa" class="h-6 mr-2">
                                <img src="https://upload.wikimedia.org/wikipedia/commons/2/2a/Mastercard-logo.svg" alt="Mastercard" class="h-6">
                            </div>
                        </label>

                        <!-- Wallet Payment Option -->
                        <label class="flex items-center p-4 border border-gray-300 rounded-lg cursor-pointer hover:border-blue-500 payment-method <?php echo !$has_sufficient_balance ? 'opacity-50' : ''; ?>">
                            <input type="radio" name="payment_method" value="wallet" class="text-blue-600 focus:ring-blue-500" <?php echo !$has_sufficient_balance ? 'disabled' : ''; ?> onchange="toggleMpesaInfo()">
                            <span class="ml-3 flex-1">
                                <span class="font-medium">Cynosure Wallet</span>
                                <p class="text-sm <?php echo $has_sufficient_balance ? 'text-gray-500' : 'text-red-600'; ?>">
                                    Balance: KES <?php echo number_format($wallet_balance, 2); ?>
                                    <?php if (!$has_sufficient_balance): ?>
                                        <span class="font-medium"> - Insufficient balance</span>
                                        <span class="block text-xs text-red-600">Add KES <?php echo number_format($total - $wallet_balance, 2); ?> to use wallet</span>
                                    <?php endif; ?>
                                </p>
                            </span>
                            <i class="fas fa-wallet text-blue-600 text-xl ml-4"></i>
                        </label>
                    </div>

                    <!-- Wallet Information -->
                    <div class="mt-4 p-4 bg-blue-50 rounded-lg">
                        <div class="flex items-center justify-between">
                            <div>
                                <h4 class="font-semibold text-blue-800">Wallet Balance</h4>
                                <p class="text-blue-700 text-lg font-bold">KES <?php echo number_format($wallet_balance, 2); ?></p>
                                <p class="text-blue-600 text-sm">Order Total: KES <?php echo number_format($total, 2); ?></p>
                            </div>
                            <?php if (!$has_sufficient_balance && $wallet_balance > 0): ?>
                                <div class="text-right">
                                    <p class="text-red-600 text-sm font-medium">Insufficient Balance</p>
                                    <p class="text-red-600 text-xs">Need: KES <?php echo number_format($total - $wallet_balance, 2); ?> more</p>
                                </div>
                            <?php elseif ($has_sufficient_balance): ?>
                                <div class="text-right">
                                    <p class="text-green-600 text-sm font-medium">Sufficient Balance</p>
                                    <p class="text-green-600 text-xs">Remaining: KES <?php echo number_format($wallet_balance - $total, 2); ?></p>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>

                <button type="submit" class="w-full bg-blue-600 text-white py-4 rounded-lg font-semibold text-lg hover:bg-blue-700 transition-colors" id="submit-button">
                    Complete Order - KES <?php echo number_format($total, 2); ?>
                </button>
            </form>
        </div>

        <!-- Order Summary -->
        <div class="lg:w-1/3">
            <div class="bg-white rounded-lg shadow-sm sticky top-24">
                <div class="p-6 border-b border-gray-200">
                    <h2 class="text-xl font-semibold">Order Summary</h2>
                </div>

                <div class="p-6">
                    <!-- Cart Items -->
                    <div class="space-y-4 mb-6">
                        <?php foreach ($_SESSION['cart'] as $item):
                            $product = $item['product'];
                            $item_total = $product['price'] * $item['quantity'];
                        ?>
                            <div class="flex items-center justify-between">
                                <div class="flex items-center space-x-3">
                                    <div class="w-12 h-12 bg-gradient-to-br from-blue-100 to-blue-200 rounded flex items-center justify-center flex-shrink-0">
                                        <span class="text-gray-700 text-xs"><?php echo substr($product['name'], 0, 5); ?></span>
                                    </div>
                                    <div>
                                        <p class="font-medium text-sm"><?php echo htmlspecialchars($product['name']); ?></p>
                                        <p class="text-gray-500 text-sm">Qty: <?php echo $item['quantity']; ?></p>
                                    </div>
                                </div>
                                <span class="font-semibold">KES <?php echo number_format($item_total, 2); ?></span>
                            </div>
                        <?php endforeach; ?>
                    </div>

                    <!-- Order Totals -->
                    <div class="space-y-2 border-t border-gray-200 pt-4">
                        <div class="flex justify-between">
                            <span class="text-gray-600">Subtotal</span>
                            <span class="font-semibold" id="subtotal-display">KES <?php echo number_format($subtotal, 2); ?></span>
                        </div>

                        <div class="flex justify-between">
                            <span class="text-gray-600">Shipping</span>
                            <span class="font-semibold" id="shipping-display">
                                <?php if ($shipping == 0): ?>
                                    <span class="text-green-600">FREE</span>
                                <?php else: ?>
                                    KES <?php echo number_format($shipping, 2); ?>
                                <?php endif; ?>
                            </span>
                        </div>

                        <?php if ($shipping > 0 && $subtotal < ShippingConfig::getFreeShippingThreshold()): ?>
                            <div class="text-sm text-green-600 bg-green-50 p-2 rounded">
                                <i class="fas fa-truck mr-1"></i>
                                Add KES <?php echo number_format(ShippingConfig::getAmountNeededForFreeShipping($subtotal), 2); ?> more for free shipping!
                            </div>
                        <?php endif; ?>

                        <div class="flex justify-between text-lg font-bold border-t border-gray-200 pt-2">
                            <span>Total</span>
                            <span id="total-display">KES <?php echo number_format($total, 2); ?></span>
                        </div>
                    </div>

                    <!-- Wallet Info in Summary -->
                    <div class="mt-4 p-3 bg-gray-50 rounded-lg">
                        <div class="flex justify-between items-center">
                            <span class="text-sm text-gray-600">Wallet Balance:</span>
                            <span class="font-semibold <?php echo $has_sufficient_balance ? 'text-green-600' : 'text-red-600'; ?>">
                                KES <?php echo number_format($wallet_balance, 2); ?>
                            </span>
                        </div>
                        <?php if ($has_sufficient_balance): ?>
                            <div class="mt-1 text-xs text-green-600">
                                <i class="fas fa-circle-check text-emerald-600"></i> Sufficient balance for this order
                            </div>
                        <?php else: ?>
                            <div class="mt-1 text-xs text-red-600">
                                <i class="fas fa-circle-exclamation text-amber-600"></i> Need KES <?php echo number_format($total - $wallet_balance, 2); ?> more
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
    // Toggle M-Pesa info section based on payment method
    function toggleMpesaInfo() {
        const mpesaRadio = document.querySelector('input[name="payment_method"][value="mpesa"]');
        const mpesaInfo = document.getElementById('mpesa-info');
        
        if (mpesaRadio && mpesaInfo) {
            if (mpesaRadio.checked) {
                mpesaInfo.style.display = 'block';
            } else {
                mpesaInfo.style.display = 'none';
            }
        }
    }

    // Update M-Pesa phone display when phone input changes
    document.addEventListener('DOMContentLoaded', function() {
        const phoneInput = document.getElementById('phone-input');
        const mpesaPhoneDisplay = document.getElementById('mpesa-phone-display');
        
        if (phoneInput && mpesaPhoneDisplay) {
            phoneInput.addEventListener('input', function() {
                mpesaPhoneDisplay.textContent = this.value || 'Not set';
            });
        }
        
        // Initialize M-Pesa info visibility
        toggleMpesaInfo();
    });

    // Update shipping fee when country changes
    function updateShippingFee() {
        const countrySelect = document.querySelector('select[name="country"]');
        const selectedCountry = countrySelect.value;
        const subtotal = <?php echo $subtotal; ?>;

        // Calculate new shipping fee
        const freeShippingThreshold = <?php echo ShippingConfig::getFreeShippingThreshold(); ?>;
        const internationalFees = <?php echo json_encode(ShippingConfig::INTERNATIONAL_SHIPPING_FEES); ?>;

        let shippingFee = internationalFees[selectedCountry] || <?php echo ShippingConfig::getBaseShippingFee(); ?>;
        if (subtotal >= freeShippingThreshold) {
            shippingFee = 0;
        }

        const newTotal = subtotal + shippingFee;

        // Update displays
        const shippingDisplay = document.getElementById('shipping-display');
        const totalDisplay = document.getElementById('total-display');
        const submitButton = document.getElementById('submit-button');

        if (shippingDisplay) {
            if (shippingFee === 0) {
                shippingDisplay.innerHTML = '<span class="text-green-600">FREE</span>';
            } else {
                shippingDisplay.textContent = 'KES ' + shippingFee.toLocaleString();
            }
        }

        if (totalDisplay) {
            totalDisplay.textContent = 'KES ' + newTotal.toLocaleString();
        }

        if (submitButton) {
            submitButton.textContent = 'Complete Order - KES ' + newTotal.toLocaleString();
        }

        // Update free shipping message
        const freeShippingMessage = document.querySelector('.text-green-600.bg-green-50');
        if (freeShippingMessage) {
            const amountNeeded = freeShippingThreshold - subtotal;
            if (amountNeeded > 0) {
                freeShippingMessage.innerHTML = `<i class="fas fa-truck mr-1"></i> Add KES ${amountNeeded.toLocaleString()} more for free shipping!`;
            } else {
                freeShippingMessage.remove();
            }
        }
    }

    // Payment method selection styling
    document.querySelectorAll('.payment-method').forEach(method => {
        method.addEventListener('click', function() {
            const radio = this.querySelector('input[type="radio"]');
            if (!radio.disabled) {
                document.querySelectorAll('.payment-method').forEach(m => {
                    m.classList.remove('border-blue-500', 'bg-blue-50');
                });
                this.classList.add('border-blue-500', 'bg-blue-50');
                radio.checked = true;
            }
        });
    });

    // Initialize selected payment method
    document.addEventListener('DOMContentLoaded', function() {
        document.querySelectorAll('.payment-method').forEach(method => {
            const radio = method.querySelector('input[type="radio"]');
            if (radio.checked && !radio.disabled) {
                method.classList.add('border-blue-500', 'bg-blue-50');
            }
        });
    });
</script>

<?php include 'footer.php'; ?>