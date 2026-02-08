<?php
$page_title = "Shopping Cart";
include 'header.php';

// Start session if not already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Get cart items
$cart_items = isset($_SESSION['cart']) ? $_SESSION['cart'] : [];
$cart_count = count($cart_items);
$cart_total = 0;

foreach ($cart_items as $item) {
    $cart_total += $item['product']['price'] * $item['quantity'];
}
?>

<div class="container mx-auto px-4 py-8">
    <h1 class="text-3xl font-bold text-gray-800 mb-8">Shopping Cart</h1>

    <?php if (empty($cart_items)): ?>
        <div class="bg-white rounded-lg shadow-sm p-12 text-center">
            <div class="w-24 h-24 bg-gray-100 rounded-full flex items-center justify-center mx-auto mb-6">
                <i class="fas fa-shopping-cart text-4xl text-gray-400"></i>
            </div>
            <h2 class="text-2xl font-semibold text-gray-800 mb-2">Your cart is empty</h2>
            <p class="text-gray-600 mb-6">Looks like you haven't added any items to your cart yet.</p>
            <a href="products.php" class="inline-block px-6 py-3 bg-blue-600 text-white rounded-lg hover:bg-blue-700 transition-colors">
                Continue Shopping
            </a>
        </div>
    <?php else: ?>
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
            <!-- Cart Items -->
            <div class="lg:col-span-2">
                <div class="bg-white rounded-lg shadow-sm">
                    <div class="p-6 border-b border-gray-200">
                        <h2 class="text-xl font-semibold">Cart Items (<?php echo $cart_count; ?>)</h2>
                    </div>

                    <div class="divide-y divide-gray-200">
                        <?php foreach ($cart_items as $index => $item): ?>
                            <div class="p-6 flex items-center space-x-4">
                                <div class="w-24 h-24 bg-gray-100 rounded-lg flex items-center justify-center flex-shrink-0">
                                    <?php if (!empty($item['product']['image'])): ?>
                                        <img src="<?php echo htmlspecialchars($item['product']['image']); ?>" 
                                             alt="<?php echo htmlspecialchars($item['product']['name']); ?>"
                                             class="w-full h-full object-cover rounded-lg">
                                    <?php else: ?>
                                        <i class="fas fa-image text-3xl text-gray-400"></i>
                                    <?php endif; ?>
                                </div>

                                <div class="flex-1">
                                    <h3 class="font-semibold text-gray-800">
                                        <?php echo htmlspecialchars($item['product']['name']); ?>
                                    </h3>
                                    <p class="text-sm text-gray-600">
                                        <?php echo htmlspecialchars($item['product']['category']); ?>
                                    </p>
                                    <p class="text-lg font-bold text-blue-600 mt-1">
                                        KES <?php echo number_format($item['product']['price'], 2); ?>
                                    </p>
                                </div>

                                <div class="flex items-center space-x-2">
                                    <button data-action="update" data-change="-1" data-index="<?php echo $index; ?>"
                                            data-product-id="<?php echo htmlspecialchars($item['product']['id']); ?>"
                                            data-quantity="<?php echo $item['quantity']; ?>"
                                            class="w-8 h-8 rounded-full bg-gray-200 hover:bg-gray-300 flex items-center justify-center">
                                        <i class="fas fa-minus text-sm"></i>
                                    </button>
                                    <span class="w-12 text-center font-semibold"><?php echo $item['quantity']; ?></span>
                                    <button data-action="update" data-change="1" data-index="<?php echo $index; ?>"
                                            data-product-id="<?php echo htmlspecialchars($item['product']['id']); ?>"
                                            data-quantity="<?php echo $item['quantity']; ?>"
                                            class="w-8 h-8 rounded-full bg-gray-200 hover:bg-gray-300 flex items-center justify-center">
                                        <i class="fas fa-plus text-sm"></i>
                                    </button>
                                </div>
                                
                                <button data-action="remove" data-index="<?php echo $index; ?>"
                                        data-product-id="<?php echo htmlspecialchars($item['product']['id']); ?>"
                                        class="text-red-600 hover:text-red-700 p-2">
                                    <i class="fas fa-trash"></i>
                                </button>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>

            <!-- Order Summary -->
            <div class="lg:col-span-1">
                <div class="bg-white rounded-lg shadow-sm p-6 sticky top-24">
                    <h2 class="text-xl font-semibold mb-4">Order Summary</h2>

                    <div class="space-y-3 mb-6">
                        <div class="flex justify-between text-gray-600">
                            <span>Subtotal</span>
                            <span>KES <?php echo number_format($cart_total, 2); ?></span>
                        </div>
                        <div class="flex justify-between text-gray-600">
                            <span>Shipping</span>
                            <span>Calculated at checkout</span>
                        </div>
                        <div class="border-t pt-3">
                            <div class="flex justify-between font-bold text-lg">
                                <span>Total</span>
                                <span>KES <?php echo number_format($cart_total, 2); ?></span>
                            </div>
                        </div>
                    </div>

                    <a href="checkout.php" 
                       class="block w-full text-center py-3 bg-blue-600 text-white rounded-lg hover:bg-blue-700 transition-colors font-semibold">
                        Proceed to Checkout
                    </a>

                    <a href="products.php" 
                       class="block w-full text-center py-3 mt-3 border border-gray-300 text-gray-700 rounded-lg hover:bg-gray-50 transition-colors">
                        Continue Shopping
                    </a>
                </div>
            </div>
        </div>
    <?php endif; ?>
</div>

<script>
function updateQuantity(index, change) {
    const form = document.createElement('form');
    form.method = 'POST';
    form.action = 'add-to-cart.php';
    
    const productId = document.createElement('input');
    productId.type = 'hidden';
    productId.name = 'product_id';
    productId.value = <?php echo json_encode($cart_items[$index]['product']['id']); ?>;
    form.appendChild(productId);
    
    const quantity = document.createElement('input');
    quantity.type = 'hidden';
    quantity.name = 'quantity';
    quantity.value = <?php echo $cart_items[$index]['quantity']; ?> + change;
    form.appendChild(quantity);
    
    const action = document.createElement('input');
    action.type = 'hidden';
    action.name = 'action';
    action.value = 'update';
    form.appendChild(action);
    
    document.body.appendChild(form);
    form.submit();
}

function removeItem(index) {
    if (confirm('Are you sure you want to remove this item from your cart?')) {
        const form = document.createElement('form');
        form.method = 'POST';
        form.action = 'add-to-cart.php';
        
        const productId = document.createElement('input');
        productId.type = 'hidden';
        productId.name = 'product_id';
        productId.value = <?php echo json_encode($cart_items[$index]['product']['id']); ?>;
        form.appendChild(productId);
        
        const action = document.createElement('input');
        action.type = 'hidden';
        action.name = 'action';
        action.value = 'remove';
        form.appendChild(action);
        
        document.body.appendChild(form);
        form.submit();
    }
}

// Handle AJAX requests for better user experience
document.addEventListener('DOMContentLoaded', function() {
    // Add event listeners to buttons for AJAX requests
    const updateButtons = document.querySelectorAll('button[data-action="update"]');
    const removeButtons = document.querySelectorAll('button[data-action="remove"]');
    
    updateButtons.forEach(button => {
        button.addEventListener('click', function(e) {
            e.preventDefault();
            const index = parseInt(this.getAttribute('data-index'));
            const change = parseInt(this.getAttribute('data-change'));
            const productId = this.getAttribute('data-product-id');
            const currentQuantity = parseInt(this.getAttribute('data-quantity'));
            
            // Send AJAX request
            const formData = new FormData();
            formData.append('product_id', productId);
            formData.append('quantity', currentQuantity + change);
            formData.append('action', 'update');
            
            fetch('add-to-cart.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    // Reload page to show updated cart
                    location.reload();
                } else {
                    alert(data.message);
                }
            })
            .catch(error => {
                console.error('Error:', error);
                alert('An error occurred. Please try again.');
            });
        });
    });
    
    removeButtons.forEach(button => {
        button.addEventListener('click', function(e) {
            e.preventDefault();
            const index = parseInt(this.getAttribute('data-index'));
            const productId = this.getAttribute('data-product-id');
            
            if (confirm('Are you sure you want to remove this item from your cart?')) {
                // Send AJAX request
                const formData = new FormData();
                formData.append('product_id', productId);
                formData.append('action', 'remove');
                
                fetch('add-to-cart.php', {
                    method: 'POST',
                    body: formData
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        // Reload page to show updated cart
                        location.reload();
                    } else {
                        alert(data.message);
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    alert('An error occurred. Please try again.');
                });
            }
        });
    });
});
</script>

<?php include 'footer.php'; ?>
