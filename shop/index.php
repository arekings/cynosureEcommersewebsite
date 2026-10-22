<?php
/**
 * Cynosure Market - Storefront home page
 *
 * Presents the marketplace in the corporate blue identity: one hero, one
 * clear path to the catalogue, one path to track an order.
 */

$page_title = "Your Trusted Online Shopping Destination";

include __DIR__ . '/header.php';

// Schema.org structured data for the storefront home page.
$website_schema = [
    '@context' => 'https://schema.org',
    '@type' => 'WebSite',
    'name' => 'Cynosure Market',
    'url' => SITE_URL,
    'description' => 'Cynosure Market is the Cynosure Ventures marketplace for quality goods, delivered across Kenya with secure M-Pesa payments and live order tracking.',
    'potentialAction' => [
        '@type' => 'SearchAction',
        'target' => shop_url('products.php') . '?search={search_term_string}',
        'query-input' => 'required name=search_term_string'
    ]
];

$organization_schema = [
    '@context' => 'https://schema.org',
    '@type' => 'Organization',
    'name' => 'Cynosure Market',
    'url' => SITE_URL,
    'logo' => asset('images/logos/cynosure-logo-wide.jpg'),
    'description' => 'Cynosure Market is the Cynosure Ventures marketplace for quality goods, delivered across Kenya with secure M-Pesa payments and live order tracking.',
    'sameAs' => [
        'https://facebook.com/cynosureventures',
        'https://twitter.com/cynosureventures',
        'https://instagram.com/cynosureventures'
    ],
    'contactPoint' => [
        '@type' => 'ContactPoint',
        'telephone' => SITE_PHONE,
        'contactType' => 'customer service',
        'areaServed' => 'KE',
        'availableLanguage' => 'English'
    ]
];
?>

<script type="application/ld+json">
<?php echo json_encode($website_schema, JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT); ?>
</script>

<script type="application/ld+json">
<?php echo json_encode($organization_schema, JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT); ?>
</script>

<!-- Hero -->
<section class="relative overflow-hidden bg-brand-950">
    <div class="absolute inset-0" aria-hidden="true">
        <div class="absolute -top-32 -right-24 w-[34rem] h-[34rem] rounded-full bg-brand-700/25 blur-3xl"></div>
        <div class="absolute -bottom-40 -left-24 w-[30rem] h-[30rem] rounded-full bg-sky-500/15 blur-3xl"></div>
    </div>

    <div class="relative max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-20 lg:py-28">
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-14 items-center">

            <div>
                <span class="inline-flex items-center gap-2 px-4 py-2 rounded-full bg-white/10 ring-1 ring-white/20 text-brand-100 text-xs font-semibold uppercase tracking-widest">
                    <i class="fas fa-circle text-[6px] text-brand-300"></i>
                    Cynosure Ventures marketplace
                </span>

                <h1 class="mt-6 text-4xl sm:text-5xl lg:text-6xl font-extrabold text-white leading-[1.08] tracking-tight">
                    Quality goods,
                    <span class="block text-brand-300">delivered and tracked.</span>
                </h1>

                <p class="mt-6 text-lg text-brand-100/80 max-w-xl leading-relaxed">
                    Order from the Cynosure catalogue and pay with M-Pesa or your Cynosure wallet.
                    Every order is confirmed, tracked and delivered by the same logistics operation
                    that moves goods for our corporate clients.
                </p>

                <div class="mt-9 flex flex-col sm:flex-row gap-4">
                    <a href="products.php"
                       class="inline-flex items-center justify-center gap-2 px-7 py-3.5 rounded-xl bg-white text-brand-900 font-semibold hover:bg-brand-50 transition-colors shadow-lg">
                        <i class="fas fa-shopping-bag"></i>
                        Browse the catalogue
                    </a>
                    <a href="<?php echo e(url('contact.php')); ?>"
                       class="inline-flex items-center justify-center gap-2 px-7 py-3.5 rounded-xl bg-brand-600/20 ring-1 ring-brand-400/40 text-white font-semibold hover:bg-brand-600/30 transition-colors">
                        <i class="fas fa-headset"></i>
                        Talk to our team
                    </a>
                </div>
            </div>

            <div class="rounded-2xl bg-white/[0.04] ring-1 ring-white/10 backdrop-blur-sm p-8">
                <h2 class="text-xs font-bold uppercase tracking-widest text-brand-300 mb-2">Track your order</h2>
                <p class="text-sm text-brand-100/70 mb-6">
                    Enter the order number from your confirmation to see the current status.
                </p>

                <form action="track-order.php" method="GET">
                    <div class="relative mb-4">
                        <i class="fas fa-box absolute left-4 top-1/2 -translate-y-1/2 text-brand-300/60"></i>
                        <input type="text" name="tracking_id" required
                               placeholder="Order number, for example ORD-2025-000000"
                               class="w-full pl-12 pr-4 py-3.5 bg-white/[0.06] border border-white/15 rounded-xl text-white placeholder-brand-100/40 focus:outline-none focus:ring-2 focus:ring-brand-400 focus:border-transparent transition-all">
                    </div>

                    <button type="submit"
                            class="w-full inline-flex items-center justify-center gap-2 py-3.5 bg-brand-700 text-white rounded-xl font-semibold hover:bg-brand-800 transition-colors shadow-lg">
                        <i class="fas fa-search"></i>
                        Track order
                    </button>
                </form>

                <div class="flex flex-wrap items-center gap-x-8 gap-y-3 mt-8 pt-6 border-t border-white/10">
                    <span class="flex items-center gap-2 text-sm text-brand-100/70">
                        <i class="fas fa-truck text-brand-300"></i>
                        Nationwide delivery
                    </span>
                    <span class="flex items-center gap-2 text-sm text-brand-100/70">
                        <i class="fas fa-shield-halved text-brand-300"></i>
                        Secure M-Pesa payment
                    </span>
                    <span class="flex items-center gap-2 text-sm text-brand-100/70">
                        <i class="fas fa-receipt text-brand-300"></i>
                        Invoice on every order
                    </span>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- How the marketplace works -->
<section class="py-20 bg-white border-b border-slate-100">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="max-w-2xl">
            <p class="text-xs font-bold uppercase tracking-widest text-brand-700">How it works</p>
            <h2 class="mt-3 text-3xl sm:text-4xl font-bold text-slate-900 tracking-tight">
                One checkout, one chain of accountability
            </h2>
            <p class="mt-4 text-lg text-slate-600 leading-relaxed">
                The storefront is run by the same company as the corporate site, so ordering,
                payment and delivery are handled by one accountable operation.
            </p>
        </div>

        <div class="mt-12 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-6">
            <?php
            $market_steps = [
                ['fa-clipboard-list', 'Browse and add to cart', 'Every item shows its price, availability and category, so you order from fact.'],
                ['fa-credit-card', 'Pay by M-Pesa or wallet', 'Complete payment with M-Pesa or draw down your Cynosure wallet balance at checkout.'],
                ['fa-warehouse', 'Packed and dispatched', 'Your order is confirmed against stock and handed to the logistics team for dispatch.'],
                ['fa-box-open', 'Delivered and confirmed', 'Follow the status at every handover, with proof of delivery captured on arrival.'],
            ];
            foreach ($market_steps as $step):
            ?>
                <article class="rounded-2xl border border-slate-200 p-7 hover:border-brand-200 hover:shadow-md transition-all">
                    <span class="w-11 h-11 rounded-lg bg-brand-50 text-brand-700 flex items-center justify-center">
                        <i class="fas <?php echo e($step[0]); ?>"></i>
                    </span>
                    <h3 class="mt-5 font-bold text-slate-900"><?php echo e($step[1]); ?></h3>
                    <p class="mt-2 text-sm text-slate-600 leading-relaxed"><?php echo e($step[2]); ?></p>
                </article>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<!-- Featured products -->
<section class="py-20 bg-slate-50">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="flex flex-col md:flex-row md:items-end md:justify-between gap-6">
            <div class="max-w-2xl">
                <p class="text-xs font-bold uppercase tracking-widest text-brand-700">Catalogue</p>
                <h2 class="mt-3 text-3xl sm:text-4xl font-bold text-slate-900 tracking-tight">
                    Featured products
                </h2>
                <p class="mt-4 text-lg text-slate-600">
                    A selection from the Cynosure range, ready for delivery.
                </p>
            </div>
            <a href="products.php"
               class="inline-flex items-center justify-center gap-2 px-6 py-3 rounded-lg bg-brand-700 text-white font-semibold hover:bg-brand-800 transition-colors shrink-0">
                Browse all products
                <i class="fas fa-arrow-right text-xs"></i>
            </a>
        </div>

        <?php
        $featured_products = [];
        try {
            $database = new Database();
            $conn = $database->getConnection();
            $featured_products = getFeaturedProducts($conn, 6);
        } catch (Exception $e) {
            error_log('Storefront product fetch: ' . $e->getMessage());
            $featured_products = [];
        }
        ?>

        <?php if (!empty($featured_products)): ?>
            <div class="mt-12 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-8">
                <?php foreach ($featured_products as $product): ?>
                    <?php
                    $product_image = getPrimaryProductImage($conn, $product['id']);
                    $in_stock = $product['in_stock'] ?? false;
                    $has_discount = isset($product['original_price']) && $product['original_price'] && $product['original_price'] > $product['price'];
                    $discount_percentage = $has_discount ? round((($product['original_price'] - $product['price']) / $product['original_price']) * 100) : 0;
                    ?>
                    <article class="group flex flex-col rounded-2xl bg-white border border-slate-200 overflow-hidden hover:shadow-xl hover:-translate-y-1 transition-all duration-300">
                        <div class="relative h-52 bg-slate-100 overflow-hidden">
                            <?php if ($product_image): ?>
                                <img src="<?php echo e(product_image_url($product_image)); ?>"
                                     alt="<?php echo e($product['name']); ?>"
                                     class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-500">
                            <?php else: ?>
                                <div class="w-full h-full flex items-center justify-center text-slate-300">
                                    <i class="fas fa-image text-4xl"></i>
                                </div>
                            <?php endif; ?>

                            <?php if ($has_discount): ?>
                                <span class="absolute top-3 right-3 bg-brand-700 text-white text-xs font-semibold px-2.5 py-1 rounded-full">
                                    <?php echo (int) $discount_percentage; ?>% off
                                </span>
                            <?php endif; ?>
                        </div>

                        <div class="p-6 flex flex-col flex-1">
                            <h3 class="font-bold text-slate-900"><?php echo e($product['name']); ?></h3>
                            <p class="mt-2 text-sm text-slate-600 leading-relaxed line-clamp-2 flex-1">
                                <?php echo e($product['description']); ?>
                            </p>

                            <div class="mt-5 flex items-baseline gap-3">
                                <span class="text-xl font-bold text-brand-800">
                                    KES <?php echo number_format((float) $product['price'], 2); ?>
                                </span>
                                <?php if ($has_discount): ?>
                                    <span class="text-sm text-slate-400 line-through">
                                        KES <?php echo number_format((float) $product['original_price'], 2); ?>
                                    </span>
                                <?php endif; ?>
                            </div>

                            <div class="mt-5 flex items-center justify-between gap-3">
                                <?php if ($in_stock): ?>
                                    <span class="text-xs font-semibold bg-emerald-50 text-emerald-700 px-2.5 py-1 rounded-full">
                                        In stock
                                    </span>
                                <?php else: ?>
                                    <span class="text-xs font-semibold bg-slate-100 text-slate-500 px-2.5 py-1 rounded-full">
                                        Out of stock
                                    </span>
                                <?php endif; ?>

                                <a href="product-detail.php?id=<?php echo (int) $product['id']; ?>"
                                   class="inline-flex items-center gap-2 px-4 py-2 rounded-lg bg-slate-900 text-white text-sm font-semibold hover:bg-brand-700 transition-colors">
                                    View
                                    <i class="fas fa-arrow-right text-xs"></i>
                                </a>
                            </div>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <div class="mt-12 rounded-2xl border border-dashed border-slate-300 bg-white p-12 text-center">
                <i class="fas fa-store text-slate-300 text-4xl"></i>
                <p class="mt-4 text-slate-600">The catalogue is being updated. Please check back shortly.</p>
                <a href="<?php echo e(url('contact.php')); ?>"
                   class="mt-6 inline-flex items-center gap-2 px-6 py-3 rounded-lg bg-brand-700 text-white font-semibold hover:bg-brand-800 transition-colors">
                    Contact us
                    <i class="fas fa-arrow-right text-xs"></i>
                </a>
            </div>
        <?php endif; ?>
    </div>
</section>

<!-- Corporate link -->
<section class="py-16 bg-white border-t border-slate-100">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-8 rounded-2xl bg-brand-50 ring-1 ring-brand-100 p-10">
            <div class="max-w-2xl">
                <p class="text-xs font-bold uppercase tracking-widest text-brand-700">Cynosure Ventures</p>
                <h2 class="mt-3 text-2xl sm:text-3xl font-bold text-slate-900 tracking-tight">
                    Need freight, supply or a system that connects your operation?
                </h2>
                <p class="mt-3 text-slate-600 leading-relaxed">
                    The marketplace is one part of the business. Our logistics, agriculture and
                    technology divisions work with business clients directly.
                </p>
            </div>
            <div class="flex flex-col sm:flex-row gap-4 shrink-0">
                <a href="<?php echo e(url('logistics.php')); ?>"
                   class="inline-flex items-center justify-center gap-2 px-6 py-3 rounded-lg bg-brand-700 text-white font-semibold hover:bg-brand-800 transition-colors">
                    <i class="fas fa-truck-fast"></i>
                    Our divisions
                </a>
                <a href="<?php echo e(url('contact.php')); ?>"
                   class="inline-flex items-center justify-center gap-2 px-6 py-3 rounded-lg border border-slate-300 bg-white text-slate-700 font-semibold hover:border-brand-300 hover:text-brand-700 transition-colors">
                    <i class="fas fa-paper-plane"></i>
                    Contact us
                </a>
            </div>
        </div>
    </div>
</section>

<style>
    .line-clamp-2 {
        display: -webkit-box;
        -webkit-line-clamp: 2;
        -webkit-box-orient: vertical;
        overflow: hidden;
    }
</style>

<?php include __DIR__ . '/footer.php'; ?>
