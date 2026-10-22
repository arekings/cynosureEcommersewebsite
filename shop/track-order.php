<?php
/**
 * Cynosure Ventures - Order tracking
 *
 * Orders are located by their public order number. Because the order number
 * appears in emails and receipts, ownership must also be proven: either the
 * visitor is signed in as the customer who placed the order, or they supply
 * the email address used on the order.
 */

require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../security.php';
require_once __DIR__ . '/../database.php';
require_once __DIR__ . '/../auth-config.php';

bootstrap_session();

// Connect before any output so a database outage renders a clean page.
$conn = db_connect_or_exit();

$page_title = 'Track Your Order';
include __DIR__ . '/header.php';

$tracking_id  = isset($_GET['tracking_id']) ? trim((string) $_GET['tracking_id']) : '';
$verify_email = isset($_GET['email']) ? trim((string) $_GET['email']) : '';

$order = null;
$lookup_failed = false;

if ($tracking_id !== '') {
    $order = getOrderByNumber($conn, $tracking_id);

    if ($order) {
        $owner = isLoggedIn() && (int) $order['user_id'] === (int) ($_SESSION['user']['id'] ?? 0);

        if (!$owner) {
            // Ownership has not been proven, so the order stays hidden until
            // the email address on the order is supplied and matches.
            if ($verify_email === '') {
                $lookup_failed = true;
                $order = null;
            } else {
                $orderEmail = strtolower(trim((string) ($order['email'] ?? '')));
                if ($orderEmail === '' || !hash_equals($orderEmail, strtolower($verify_email))) {
                    $lookup_failed = true;
                    $order = null;
                }
            }
        }
    }
}

/**
 * Build the tracking timeline for an order.
 */
function generateTrackingSteps(array $order)
{
    $status_flow = ['ordered', 'confirmed', 'processing', 'shipped', 'delivered'];
    $steps = [];
    foreach ($status_flow as $status) {
        $steps[$status] = ['status' => $status, 'date' => null, 'completed' => false];
    }

    $current_status = (string) ($order['status'] ?? '');
    $current_index = array_search($current_status, $status_flow, true);

    if ($current_index !== false) {
        for ($i = 0; $i <= $current_index; $i++) {
            $steps[$status_flow[$i]]['completed'] = true;
            if ($i === $current_index) {
                $steps[$status_flow[$i]]['date'] = $order['updated_at'] ?? $order['created_at'];
            }
        }
    }

    if (($order['payment_status'] ?? '') === 'failed') {
        $steps['ordered']['completed'] = true;
        foreach (array_slice($status_flow, 1) as $status) {
            $steps[$status]['completed'] = false;
        }
    }

    return array_values($steps);
}

if ($order) {
    $stmt = $conn->prepare(
        "SELECT oi.*, p.name as product_name
         FROM order_items oi
         LEFT JOIN products p ON oi.product_id = p.id
         WHERE oi.order_id = :order_id"
    );
    $stmt->bindValue(':order_id', (int) $order['id'], PDO::PARAM_INT);
    $stmt->execute();
    $order['items'] = $stmt->fetchAll(PDO::FETCH_ASSOC);
    $order['tracking_steps'] = generateTrackingSteps($order);
}
?>

<div class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8 py-12">
    <nav class="mb-6 text-sm text-slate-500" aria-label="Breadcrumb">
        <ol class="flex items-center gap-2">
            <li><a href="index.php" class="hover:text-brand-700 transition-colors">Home</a></li>
            <li><i class="fas fa-chevron-right text-[10px]"></i></li>
            <li class="text-slate-900 font-medium">Track Order</li>
        </ol>
    </nav>

    <h1 class="text-3xl font-bold text-slate-900 tracking-tight">Track your order</h1>
    <p class="mt-2 text-slate-600">
        Enter the order number from your confirmation email. For orders placed without an
        account, also confirm the email address on the order.
    </p>

    <div class="mt-8 bg-white rounded-xl border border-slate-200 p-6">
        <form method="GET" class="grid grid-cols-1 md:grid-cols-3 gap-4">
            <div class="md:col-span-2">
                <label for="tracking_id" class="block text-sm font-semibold text-slate-700 mb-2">Order number</label>
                <div class="relative">
                    <i class="fas fa-box absolute left-4 top-1/2 -translate-y-1/2 text-slate-400"></i>
                    <input type="text" id="tracking_id" name="tracking_id" value="<?php echo e($tracking_id); ?>"
                           placeholder="ORD-20251020-XXXXXX" required
                           class="w-full pl-11 pr-4 py-3 border border-slate-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-brand-500 focus:border-brand-500 transition-all">
                </div>
            </div>
            <div>
                <label for="email" class="block text-sm font-semibold text-slate-700 mb-2">Email on order</label>
                <input type="email" id="email" name="email" value="<?php echo e($verify_email); ?>"
                       placeholder="you@example.com"
                       class="w-full px-4 py-3 border border-slate-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-brand-500 focus:border-brand-500 transition-all">
            </div>
            <div class="md:col-span-3">
                <button type="submit" class="inline-flex items-center gap-2 bg-brand-700 text-white px-6 py-3 rounded-lg font-semibold hover:bg-brand-800 transition-colors">
                    <i class="fas fa-search"></i>
                    Track order
                </button>
                <p class="mt-3 text-sm text-slate-500">
                    Your order number appears in the confirmation email we sent when the order was placed.
                </p>
            </div>
        </form>
    </div>

    <?php if ($lookup_failed): ?>
        <div class="mt-8 rounded-xl border border-amber-200 bg-amber-50 p-6">
            <div class="flex items-start gap-3">
                <i class="fas fa-lock text-amber-600 mt-0.5"></i>
                <div>
                    <h2 class="font-semibold text-amber-900">Confirm it is your order</h2>
                    <p class="mt-1 text-sm text-amber-800">
                        We found that order, but it is not linked to your signed-in account. Enter the
                        email address used when placing it to view the details.
                    </p>
                </div>
            </div>
        </div>
    <?php elseif ($tracking_id !== '' && !$order): ?>
        <div class="mt-8 bg-white rounded-xl border border-slate-200 p-10 text-center">
            <i class="fas fa-magnifying-glass text-4xl text-slate-300"></i>
            <h2 class="mt-4 text-xl font-semibold text-slate-800">Order not found</h2>
            <p class="mt-2 text-slate-600">
                No order matches <strong><?php echo e($tracking_id); ?></strong>. Check the number and try again.
            </p>
        </div>
    <?php elseif ($order): ?>
        <div class="mt-8 bg-white rounded-xl border border-slate-200 overflow-hidden">
            <div class="p-6 border-b border-slate-200 flex flex-col md:flex-row md:items-center md:justify-between gap-4">
                <div>
                    <h2 class="text-xl font-semibold text-slate-900">Order <?php echo e($order['order_number']); ?></h2>
                    <p class="mt-1 text-sm text-slate-600">
                        Placed on <?php echo e(date('F j, Y \a\t g:i A', strtotime((string) $order['created_at']))); ?>
                    </p>
                </div>
                <div class="flex flex-wrap items-center gap-2">
                    <?php
                    $status_colors = [
                        'pending'    => 'bg-amber-100 text-amber-800',
                        'confirmed'  => 'bg-blue-100 text-blue-800',
                        'processing' => 'bg-blue-100 text-blue-800',
                        'shipped'    => 'bg-indigo-100 text-indigo-800',
                        'delivered'  => 'bg-emerald-100 text-emerald-800',
                        'cancelled'  => 'bg-red-100 text-red-800',
                    ];
                    $payment_colors = [
                        'pending'  => 'bg-amber-100 text-amber-800',
                        'paid'     => 'bg-emerald-100 text-emerald-800',
                        'failed'   => 'bg-red-100 text-red-800',
                        'refunded' => 'bg-blue-100 text-blue-800',
                    ];
                    $status_class = $status_colors[$order['status']] ?? 'bg-slate-100 text-slate-700';
                    $payment_class = $payment_colors[$order['payment_status']] ?? 'bg-slate-100 text-slate-700';
                    ?>
                    <span class="px-3 py-1 rounded-full text-sm font-medium <?php echo e($status_class); ?>">
                        <?php echo e(ucfirst((string) $order['status'])); ?>
                    </span>
                    <span class="px-3 py-1 rounded-full text-sm font-medium <?php echo e($payment_class); ?>">
                        Payment: <?php echo e(ucfirst((string) $order['payment_status'])); ?>
                    </span>
                </div>
            </div>

            <div class="p-6">
                <h3 class="text-lg font-semibold text-slate-900 mb-6">Order status</h3>
                <ol class="space-y-0">
                    <?php foreach ($order['tracking_steps'] as $index => $step): ?>
                        <li class="flex items-start">
                            <div class="flex flex-col items-center">
                                <span class="w-8 h-8 rounded-full flex items-center justify-center <?php echo $step['completed'] ? 'bg-emerald-500 text-white' : 'bg-slate-200 text-slate-500'; ?>">
                                    <i class="fas <?php echo $step['completed'] ? 'fa-check' : 'fa-clock'; ?> text-xs"></i>
                                </span>
                                <?php if ($index < count($order['tracking_steps']) - 1): ?>
                                    <span class="w-0.5 h-10 <?php echo $step['completed'] ? 'bg-emerald-300' : 'bg-slate-200'; ?>"></span>
                                <?php endif; ?>
                            </div>
                            <div class="ml-4 flex-1 pb-2">
                                <div class="flex justify-between items-baseline gap-4">
                                    <p class="font-medium text-slate-800"><?php echo e(ucfirst($step['status'])); ?></p>
                                    <?php if (!empty($step['date'])): ?>
                                        <p class="text-sm text-slate-500"><?php echo e(date('M j, g:i A', strtotime((string) $step['date']))); ?></p>
                                    <?php endif; ?>
                                </div>
                                <?php if ($step['completed'] && $step['status'] === 'delivered'): ?>
                                    <p class="text-sm text-slate-600 mt-1">Your order was delivered successfully.</p>
                                <?php elseif ($step['completed'] && $step['status'] === 'shipped'): ?>
                                    <p class="text-sm text-slate-600 mt-1">Your order is on its way to you.</p>
                                <?php elseif ($step['completed'] && $step['status'] === 'processing'): ?>
                                    <p class="text-sm text-slate-600 mt-1">We are preparing your items for dispatch.</p>
                                <?php elseif ($step['completed'] && $step['status'] === 'confirmed'): ?>
                                    <p class="text-sm text-slate-600 mt-1">Your order has been confirmed.</p>
                                <?php endif; ?>
                            </div>
                        </li>
                    <?php endforeach; ?>
                </ol>
            </div>

            <div class="p-6 border-t border-slate-200 grid grid-cols-1 md:grid-cols-2 gap-8">
                <div>
                    <h3 class="font-semibold text-slate-800 mb-3">Shipping address</h3>
                    <?php
                    $shipping_address = $order['shipping_address'] ? json_decode((string) $order['shipping_address'], true) : null;
                    if (is_array($shipping_address)):
                    ?>
                        <div class="text-slate-600 space-y-1">
                            <p class="font-medium text-slate-800"><?php echo e(trim(($shipping_address['first_name'] ?? '') . ' ' . ($shipping_address['last_name'] ?? ''))); ?></p>
                            <p><?php echo e($shipping_address['address'] ?? ''); ?></p>
                            <p><?php echo e(trim(($shipping_address['city'] ?? '') . ', ' . ($shipping_address['state'] ?? '') . ' ' . ($shipping_address['zip_code'] ?? ''), ', ')); ?></p>
                            <p><?php echo e($shipping_address['country'] ?? ''); ?></p>
                            <p class="pt-2 flex items-center gap-2">
                                <i class="fas fa-phone text-slate-400"></i>
                                <?php echo e($shipping_address['phone'] ?? ''); ?>
                            </p>
                            <p class="flex items-center gap-2">
                                <i class="fas fa-envelope text-slate-400"></i>
                                <?php echo e($shipping_address['email'] ?? ''); ?>
                            </p>
                        </div>
                    <?php else: ?>
                        <p class="text-slate-500 text-sm">No shipping address recorded for this order.</p>
                    <?php endif; ?>
                </div>

                <div>
                    <h3 class="font-semibold text-slate-800 mb-3">Order summary</h3>
                    <div class="space-y-2">
                        <?php foreach ($order['items'] as $item): ?>
                            <?php $line_total = $item['subtotal'] ?? ($item['price'] * $item['quantity']); ?>
                            <div class="flex justify-between gap-4 text-sm">
                                <span class="text-slate-600">
                                    <?php echo e($item['product_name'] ?? 'Product'); ?>
                                    <span class="text-slate-400">&times; <?php echo e((int) $item['quantity']); ?></span>
                                </span>
                                <span class="text-slate-800 font-medium"><?php echo e(CURRENCY_SYMBOL); ?> <?php echo e(number_format((float) $line_total, 2)); ?></span>
                            </div>
                        <?php endforeach; ?>
                        <div class="border-t pt-3 mt-3 flex justify-between font-semibold text-slate-900">
                            <span>Total</span>
                            <span><?php echo e(CURRENCY_SYMBOL); ?> <?php echo e(number_format((float) $order['total_amount'], 2)); ?></span>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="mt-6 rounded-xl bg-brand-50 border border-brand-100 p-6 flex items-start gap-4">
            <i class="fas fa-headset text-brand-700 text-xl mt-0.5"></i>
            <div>
                <h3 class="font-semibold text-brand-900">Need help with this order?</h3>
                <p class="mt-1 text-sm text-brand-800">Our support team can help with delivery, refunds and any other question about your order.</p>
                <a href="<?php echo e(url('contact.php')); ?>" class="mt-3 inline-flex items-center gap-2 text-brand-700 font-semibold hover:text-brand-900 transition-colors">
                    Contact support
                    <i class="fas fa-arrow-right text-xs"></i>
                </a>
            </div>
        </div>
    <?php endif; ?>
</div>

<?php include __DIR__ . '/footer.php'; ?>
