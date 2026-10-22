<?php
/**
 * Cynosure Ventures - Corporate landing page
 *
 * Presents the three operating divisions and routes visitors to the
 * marketplace storefront.
 */

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/security.php';
require_once __DIR__ . '/database.php';

$page_title = 'Cynosure Ventures';

include __DIR__ . '/header.php';

$divisions = [
    [
        'slug'     => 'logistics',
        'href'     => 'logistics.php',
        'icon'     => 'fa-truck-fast',
        'name'     => 'Logistics',
        'summary'  => 'Freight forwarding, warehousing and last-mile delivery across Kenya and the wider East African corridor.',
        'points'   => ['Freight and cargo forwarding', 'Warehousing and distribution', 'Last-mile and fleet management'],
        'tone'     => 'from-brand-700 to-brand-500',
        'soft'     => 'bg-brand-50 text-brand-700',
    ],
    [
        'slug'     => 'agriculture',
        'href'     => 'agriculture.php',
        'icon'     => 'fa-seedling',
        'name'     => 'Agriculture',
        'summary'  => 'Farm inputs, produce aggregation and market access for growers, cooperatives and processors.',
        'points'   => ['Farm inputs and crop nutrition', 'Produce aggregation and grading', 'Supply chain and market linkage'],
        'tone'     => 'from-emerald-700 to-emerald-500',
        'soft'     => 'bg-emerald-50 text-emerald-700',
    ],
    [
        'slug'     => 'technology',
        'href'     => 'technology.php',
        'icon'     => 'fa-microchip',
        'name'     => 'Technology',
        'summary'  => 'Digital platforms, systems integration and infrastructure services that make the other divisions run.',
        'points'   => ['Custom software and platforms', 'Systems integration and IT support', 'Data, analytics and automation'],
        'tone'     => 'from-sky-700 to-sky-500',
        'soft'     => 'bg-sky-50 text-sky-700',
    ],
];

$capabilities = [
    ['fa-diagram-project', 'Integrated operations', 'Logistics, sourcing and technology are one operation, so information and accountability flow end to end.'],
    ['fa-shield-halved',    'Governed and audited', 'Every transaction is recorded, traceable and reviewed against a defined control framework.'],
    ['fa-scale-balanced',   'Built to scale', 'Processes designed for volume, from a single consignment to full container movements.'],
    ['fa-handshake',        'Partnership first', 'We work with growers, manufacturers, distributors and institutions as operating partners.'],
];

$featured = [];
try {
    $database = new Database();
    $conn = $database->getConnection();
    $featured = getFeaturedProducts($conn, 3);
} catch (Exception $e) {
    error_log('Landing page product fetch: ' . $e->getMessage());
    $featured = [];
}

$stats = [
    ['10+', 'Years of operation'],
    ['3', 'Operating divisions'],
    ['24/7', 'Order visibility'],
    ['1', 'Connected supply chain'],
];

// Company imagery. The band in the hero moves these from left to right.
$brand_marks = [
    ['src' => 'images/logos/cynosure-1.jpg', 'alt' => 'Cynosure Ventures operation'],
    ['src' => 'images/logos/cynosure-2.png', 'alt' => 'Cynosure Ventures brand mark'],
    ['src' => 'images/logos/cynosure-3.png', 'alt' => 'Cynosure Ventures identity'],
];
?>

<!-- Hero -->
<section class="relative overflow-hidden bg-brand-950">
    <div class="absolute inset-0" aria-hidden="true">
        <div class="absolute -top-32 -right-24 w-[34rem] h-[34rem] rounded-full bg-brand-700/25 blur-3xl"></div>
        <div class="absolute -bottom-40 -left-24 w-[30rem] h-[30rem] rounded-full bg-sky-500/15 blur-3xl"></div>
        <div class="absolute inset-0 opacity-[0.07]" style="background-image:url(&quot;data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='48' height='48' viewBox='0 0 48 48'%3E%3Cg fill='none' stroke='%23ffffff' stroke-width='1'%3E%3Cpath d='M24 6v36M6 24h36'/%3E%3C/g%3E%3C/svg%3E&quot;)"></div>
    </div>

    <!-- Company imagery, flowing behind the hero content -->
    <div class="absolute inset-0 overflow-hidden" aria-hidden="true">
        <div class="cynosure-marquee h-full w-full">
            <div class="cynosure-marquee-track h-full items-center">
                <?php for ($pass = 0; $pass < 2; $pass++): ?>
                    <div class="cynosure-marquee-group" <?php echo $pass === 1 ? 'aria-hidden="true"' : ''; ?>>
                        <?php foreach ($brand_marks as $mark): ?>
                            <figure class="cynosure-marquee-item">
                                <img src="<?php echo e(asset($mark['src'])); ?>"
                                     alt=""
                                     loading="lazy"
                                     class="h-full w-full object-cover">
                            </figure>
                        <?php endforeach; ?>
                    </div>
                <?php endfor; ?>
            </div>
        </div>
        <div class="absolute inset-0 bg-gradient-to-r from-brand-950 via-brand-950/80 to-brand-950/25"></div>
        <span class="absolute inset-y-0 left-0 w-16 sm:w-32 bg-gradient-to-r from-brand-950 to-transparent"></span>
        <span class="absolute inset-y-0 right-0 w-16 sm:w-32 bg-gradient-to-l from-brand-950 to-transparent"></span>
    </div>

    <div class="relative max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-24 lg:py-32">
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-14 items-center">
            <div>
                <span class="inline-flex items-center gap-2 px-4 py-2 rounded-full bg-white/10 ring-1 ring-white/20 text-brand-100 text-xs font-semibold uppercase tracking-widest">
                    <i class="fas fa-circle text-[6px] text-brand-300"></i>
                    Kenya based, East Africa focused
                </span>

                <h1 class="hero-copy mt-6 text-4xl sm:text-5xl lg:text-6xl font-extrabold text-white leading-[1.08] tracking-tight">
                    Logistics, agriculture
                    <span class="block text-brand-300">and technology,</span>
                    working as one.
                </h1>

                <p class="hero-copy mt-6 text-lg text-brand-100/90 max-w-xl leading-relaxed">
                    Cynosure Ventures connects the movement of goods, the production of food and the
                    systems that run both. Three divisions, one accountable operation, built for
                    businesses that need to move reliably.
                </p>

                <div class="mt-9 flex flex-col sm:flex-row gap-4">
                    <a href="#divisions"
                       class="inline-flex items-center justify-center gap-2 px-7 py-3.5 rounded-xl bg-white text-brand-900 font-semibold hover:bg-brand-50 transition-colors shadow-lg">
                        Explore our divisions
                        <i class="fas fa-arrow-down"></i>
                    </a>
                    <a href="<?php echo e(shop_url('index.php')); ?>"
                       class="inline-flex items-center justify-center gap-2 px-7 py-3.5 rounded-xl bg-brand-600/20 ring-1 ring-brand-400/40 text-white font-semibold hover:bg-brand-600/30 transition-colors">
                        <i class="fas fa-store"></i>
                        Shop the marketplace
                    </a>
                </div>

                <dl class="mt-14 grid grid-cols-2 sm:grid-cols-4 gap-8 border-t border-white/10 pt-8">
                    <?php foreach ($stats as $stat): ?>
                        <div>
                            <dt class="sr-only"><?php echo e($stat[1]); ?></dt>
                            <dd class="text-3xl font-bold text-white"><?php echo e($stat[0]); ?></dd>
                            <dd class="mt-1 text-xs uppercase tracking-wider text-brand-200/60"><?php echo e($stat[1]); ?></dd>
                        </div>
                    <?php endforeach; ?>
                </dl>
            </div>

            <div class="relative">
                <div class="rounded-2xl bg-brand-950/75 ring-1 ring-white/15 backdrop-blur-md p-8 shadow-2xl">
                    <h2 class="text-xs font-bold uppercase tracking-widest text-brand-300 mb-6">What we deliver</h2>
                    <ul class="space-y-4">
                        <?php foreach ($divisions as $division): ?>
                            <li>
                                <a href="<?php echo e($division['href']); ?>"
                                   class="group flex items-start gap-4 rounded-xl bg-white/[0.03] hover:bg-white/[0.07] ring-1 ring-white/5 hover:ring-white/15 p-4 transition-all">
                                    <span class="w-11 h-11 shrink-0 rounded-lg bg-gradient-to-br <?php echo e($division['tone']); ?> flex items-center justify-center">
                                        <i class="fas <?php echo e($division['icon']); ?> text-white"></i>
                                    </span>
                                    <span class="min-w-0">
                                        <span class="block font-semibold text-white group-hover:text-brand-200 transition-colors">
                                            <?php echo e($division['name']); ?>
                                        </span>
                                        <span class="block mt-1 text-sm text-brand-100/60 leading-relaxed">
                                            <?php echo e($division['summary']); ?>
                                        </span>
                                    </span>
                                    <i class="fas fa-arrow-right text-brand-400/60 group-hover:text-brand-300 group-hover:translate-x-1 transition-all self-center"></i>
                                </a>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            </div>
        </div>
    </div>
</section>

<style>
    .hero-copy {
        text-shadow: 0 2px 22px rgba(6, 16, 38, 0.55);
    }

    .cynosure-marquee {
        overflow: hidden;
    }

    .cynosure-marquee-track {
        display: flex;
        align-items: center;
        width: max-content;
        animation: cynosure-marquee-scroll 28s linear infinite;
    }

    .cynosure-marquee-group {
        display: flex;
        align-items: center;
        gap: 1.25rem;
        padding-right: 1.25rem;
    }

    .cynosure-marquee-item {
        flex: 0 0 auto;
        width: 48rem;
        height: 40rem;
        overflow: hidden;
        border-radius: 1rem;
        background-color: rgba(255, 255, 255, 0.06);
        box-shadow: 0 0 0 1px rgba(255, 255, 255, 0.14);
    }

    .cynosure-marquee:hover .cynosure-marquee-track,
    .cynosure-marquee:focus-within .cynosure-marquee-track {
        animation-play-state: paused;
    }

    @keyframes cynosure-marquee-scroll {
        from { transform: translateX(0); }
        to   { transform: translateX(-50%); }
    }

    @media (max-width: 640px) {
        .cynosure-marquee-item {
            width: 30rem;
            height: 26rem;
        }
    }

    @media (prefers-reduced-motion: reduce) {
        .cynosure-marquee-track {
            animation: none;
        }
        .cynosure-marquee {
            overflow-x: auto;
        }
    }
</style>

<!-- Brand marks -->
<section class="py-20 bg-white border-b border-slate-100">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-12 lg:gap-16 items-center">
            <div>
                <p class="text-xs font-bold uppercase tracking-widest text-brand-700">Our identity</p>
                <h2 class="mt-3 text-3xl sm:text-4xl font-bold text-slate-900 tracking-tight">
                    One name, one standard, every division
                </h2>
                <p class="mt-4 text-lg text-slate-600 leading-relaxed">
                    Logistics, agriculture and technology run under the same Cynosure mark. The
                    signature is shared, the accountability is shared, and so is the way we serve
                    the people who depend on us.
                </p>
                <div class="mt-8 flex flex-wrap gap-4">
                    <a href="about.php"
                       class="inline-flex items-center gap-2 px-6 py-3 rounded-lg bg-slate-900 text-white font-semibold hover:bg-brand-700 transition-colors">
                        About the company
                        <i class="fas fa-arrow-right text-xs"></i>
                    </a>
                    <a href="<?php echo e(shop_url('index.php')); ?>"
                       class="inline-flex items-center gap-2 px-6 py-3 rounded-lg border border-slate-300 text-slate-700 font-semibold hover:border-brand-300 hover:text-brand-700 transition-colors">
                        <i class="fas fa-store"></i>
                        Visit the shop
                    </a>
                </div>
            </div>

            <div class="relative">
                <div class="rounded-2xl border border-slate-200 bg-white shadow-sm p-10 sm:p-12">
                    <img src="<?php echo e(asset('images/logos/cynosure-logo.jpg')); ?>"
                         alt="Cynosure Ventures"
                         class="w-full h-auto object-contain">
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Divisions -->
<section id="divisions" class="py-24 bg-slate-50">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="max-w-2xl">
            <p class="text-xs font-bold uppercase tracking-widest text-brand-700">Our divisions</p>
            <h2 class="mt-3 text-3xl sm:text-4xl font-bold text-slate-900 tracking-tight">
                Three businesses, one standard of operation
            </h2>
            <p class="mt-4 text-lg text-slate-600">
                Each division leads in its own field and is supported by the capabilities of the
                other two. Choose the entry point that matches your need.
            </p>
        </div>

        <div class="mt-14 grid grid-cols-1 md:grid-cols-3 gap-8">
            <?php foreach ($divisions as $division): ?>
                <article class="group flex flex-col rounded-2xl bg-white border border-slate-200 overflow-hidden hover:shadow-xl hover:-translate-y-1 transition-all duration-300">
                    <div class="h-1.5 bg-gradient-to-r <?php echo e($division['tone']); ?>"></div>
                    <div class="p-8 flex flex-col flex-1">
                        <span class="w-14 h-14 rounded-xl <?php echo e($division['soft']); ?> flex items-center justify-center">
                            <i class="fas <?php echo e($division['icon']); ?> text-xl"></i>
                        </span>

                        <h3 class="mt-6 text-xl font-bold text-slate-900"><?php echo e($division['name']); ?></h3>
                        <p class="mt-3 text-slate-600 leading-relaxed"><?php echo e($division['summary']); ?></p>

                        <ul class="mt-6 space-y-3 flex-1">
                            <?php foreach ($division['points'] as $point): ?>
                                <li class="flex items-start gap-3 text-sm text-slate-600">
                                    <i class="fas fa-check text-brand-600 mt-0.5 text-xs"></i>
                                    <span><?php echo e($point); ?></span>
                                </li>
                            <?php endforeach; ?>
                        </ul>

                        <a href="<?php echo e($division['href']); ?>"
                           class="mt-8 inline-flex items-center justify-center gap-2 px-5 py-3 rounded-lg bg-slate-900 text-white text-sm font-semibold hover:bg-brand-700 transition-colors">
                            Explore <?php echo e($division['name']); ?>
                            <i class="fas fa-arrow-right text-xs"></i>
                        </a>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<!-- Capabilities -->
<section class="py-24 bg-white">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-14 items-start">
            <div class="lg:col-span-5">
                <p class="text-xs font-bold uppercase tracking-widest text-brand-700">How we work</p>
                <h2 class="mt-3 text-3xl sm:text-4xl font-bold text-slate-900 tracking-tight">
                    Operating standards that hold across every division
                </h2>
                <p class="mt-4 text-lg text-slate-600">
                    The same controls, reporting lines and service commitments apply whether we are
                    moving a consignment, aggregating produce or deploying a system.
                </p>
                <a href="about.php"
                   class="mt-8 inline-flex items-center gap-2 text-brand-700 font-semibold hover:text-brand-800 transition-colors">
                    Read more about the company
                    <i class="fas fa-arrow-right text-xs"></i>
                </a>
            </div>

            <div class="lg:col-span-7 grid grid-cols-1 sm:grid-cols-2 gap-6">
                <?php foreach ($capabilities as $capability): ?>
                    <div class="rounded-xl border border-slate-200 p-7 hover:border-brand-200 hover:shadow-md transition-all">
                        <span class="w-11 h-11 rounded-lg bg-brand-50 text-brand-700 flex items-center justify-center">
                            <i class="fas <?php echo e($capability[0]); ?>"></i>
                        </span>
                        <h3 class="mt-5 font-bold text-slate-900"><?php echo e($capability[1]); ?></h3>
                        <p class="mt-2 text-sm text-slate-600 leading-relaxed"><?php echo e($capability[2]); ?></p>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
</section>

<!-- Marketplace preview -->
<section class="py-24 bg-slate-50">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="flex flex-col md:flex-row md:items-end md:justify-between gap-6">
            <div class="max-w-2xl">
                <p class="text-xs font-bold uppercase tracking-widest text-brand-700">Marketplace</p>
                <h2 class="mt-3 text-3xl sm:text-4xl font-bold text-slate-900 tracking-tight">
                    Order directly from the marketplace
                </h2>
                <p class="mt-4 text-lg text-slate-600">
                    Registered customers can buy, track deliveries and manage their account directly
                    from the storefront.
                </p>
            </div>
            <a href="<?php echo e(shop_url('products.php')); ?>"
               class="inline-flex items-center justify-center gap-2 px-6 py-3 rounded-lg bg-brand-700 text-white font-semibold hover:bg-brand-800 transition-colors shrink-0">
                Browse all products
                <i class="fas fa-arrow-right text-xs"></i>
            </a>
        </div>

        <?php if (!empty($featured)): ?>
            <div class="mt-12 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-8">
                <?php foreach ($featured as $product): ?>
                    <?php
                    $image = getPrimaryProductImage($conn, $product['id']);
                    $price = (float) $product['price'];
                    ?>
                    <article class="group flex flex-col rounded-2xl bg-white border border-slate-200 overflow-hidden hover:shadow-xl transition-all duration-300">
                        <div class="relative h-52 bg-slate-100 overflow-hidden">
                            <?php if ($image): ?>
                                <img src="<?php echo e($image); ?>" alt="<?php echo e($product['name']); ?>"
                                     class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-500">
                            <?php else: ?>
                                <div class="w-full h-full flex items-center justify-center text-slate-300">
                                    <i class="fas fa-image text-4xl"></i>
                                </div>
                            <?php endif; ?>
                        </div>
                        <div class="p-6 flex flex-col flex-1">
                            <p class="text-[11px] font-semibold uppercase tracking-wider text-brand-700">
                                <?php echo e($product['category_name'] ?? ''); ?>
                            </p>
                            <h3 class="mt-2 font-bold text-slate-900 line-clamp-1"><?php echo e($product['name']); ?></h3>
                            <p class="mt-2 text-sm text-slate-600 line-clamp-2 flex-1">
                                <?php echo e($product['description'] ?? ''); ?>
                            </p>
                            <div class="mt-5 flex items-center justify-between">
                                <span class="text-xl font-bold text-brand-800">
                                    <?php echo e(CURRENCY_SYMBOL); ?> <?php echo e(number_format($price, 2)); ?>
                                </span>
                                <a href="<?php echo e(shop_url('product-detail.php?id=' . (int) $product['id'])); ?>"
                                   class="px-4 py-2 rounded-lg bg-slate-900 text-white text-sm font-semibold hover:bg-brand-700 transition-colors">
                                    View
                                </a>
                            </div>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <div class="mt-12 rounded-2xl border border-dashed border-slate-300 bg-white p-12 text-center">
                <i class="fas fa-store text-slate-300 text-4xl"></i>
                <p class="mt-4 text-slate-600">The product catalogue is being updated. Please check back shortly.</p>
                <a href="<?php echo e(shop_url('index.php')); ?>"
                   class="mt-6 inline-flex items-center gap-2 px-6 py-3 rounded-lg bg-brand-700 text-white font-semibold hover:bg-brand-800 transition-colors">
                    Open the marketplace
                    <i class="fas fa-arrow-right text-xs"></i>
                </a>
            </div>
        <?php endif; ?>
    </div>
</section>

<!-- Call to action -->
<section class="relative overflow-hidden bg-brand-800">
    <div class="absolute inset-0 opacity-20" aria-hidden="true">
        <div class="absolute -left-20 top-0 w-96 h-96 rounded-full bg-brand-400/30 blur-3xl"></div>
        <div class="absolute -right-20 bottom-0 w-96 h-96 rounded-full bg-sky-400/20 blur-3xl"></div>
    </div>
    <div class="relative max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-20">
        <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-10">
            <div class="max-w-2xl">
                <h2 class="text-3xl sm:text-4xl font-bold text-white tracking-tight">
                    Tell us what you need to move
                </h2>
                <p class="mt-4 text-lg text-brand-100/80 leading-relaxed">
                    Whether you need a route, a supply partner or a system that connects your
                    operation, our team will map the requirement and respond with a proposal.
                </p>
            </div>
            <div class="flex flex-col sm:flex-row gap-4 shrink-0">
                <a href="contact.php"
                   class="inline-flex items-center justify-center gap-2 px-7 py-3.5 rounded-xl bg-white text-brand-900 font-semibold hover:bg-brand-50 transition-colors">
                    <i class="fas fa-paper-plane"></i>
                    Talk to our team
                </a>
                <a href="<?php echo e(shop_url('index.php')); ?>"
                   class="inline-flex items-center justify-center gap-2 px-7 py-3.5 rounded-xl bg-brand-600/25 ring-1 ring-brand-300/40 text-white font-semibold hover:bg-brand-600/40 transition-colors">
                    <i class="fas fa-store"></i>
                    Open the shop
                </a>
            </div>
        </div>
    </div>
</section>

<style>
    .line-clamp-1 { display: -webkit-box; -webkit-line-clamp: 1; -webkit-box-orient: vertical; overflow: hidden; }
    .line-clamp-2 { display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical; overflow: hidden; }
</style>

<?php include __DIR__ . '/footer.php'; ?>
