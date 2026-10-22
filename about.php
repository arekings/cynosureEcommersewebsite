<?php
/**
 * Cynosure Ventures - About
 */

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/security.php';
require_once __DIR__ . '/database.php';

$page_title = 'About Cynosure Ventures';
include __DIR__ . '/header.php';

$principles = [
    ['fa-scale-balanced',  'Fair dealing', 'Terms are agreed in writing before work starts and priced transparently line by line.'],
    ['fa-clipboard-check', 'Measured delivery', 'Engagements are reviewed against defined indicators on a fixed reporting cycle.'],
    ['fa-people-group',   'Partnership', 'We work alongside growers, suppliers, distributors and institutions rather than around them.'],
    ['fa-shield-halved',  'Accountability', 'Every transaction is recorded and traceable, with a clear owner for corrective action.'],
];
?>

<section class="relative overflow-hidden bg-brand-950">
    <div class="absolute inset-0" aria-hidden="true">
        <div class="absolute -top-32 right-0 w-[30rem] h-[30rem] rounded-full bg-brand-700/25 blur-3xl"></div>
        <div class="absolute -bottom-32 left-0 w-[26rem] h-[26rem] rounded-full bg-sky-500/15 blur-3xl"></div>
    </div>
    <div class="relative max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-20 lg:py-24">
        <nav class="mb-10 text-sm" aria-label="Breadcrumb">
            <ol class="flex items-center gap-2 text-brand-200/60">
                <li><a href="index.php" class="hover:text-white transition-colors">Home</a></li>
                <li><i class="fas fa-chevron-right text-[10px]"></i></li>
                <li class="text-white font-medium">About</li>
            </ol>
        </nav>
        <p class="text-xs font-bold uppercase tracking-widest text-brand-300">About us</p>
        <h1 class="mt-4 text-4xl sm:text-5xl font-extrabold text-white tracking-tight max-w-3xl">
            Three divisions built around one supply chain
        </h1>
        <p class="mt-6 text-lg text-brand-100/80 max-w-2xl leading-relaxed">
            Cynosure Ventures is a Kenyan enterprise operating in logistics, agriculture and
            technology. We started because the three problems were never really separate: goods
            could not reach markets without reliable transport, farms could not grow without
            dependable buyers, and neither could be managed without proper systems.
        </p>
    </div>
</section>

<section class="py-20 bg-white">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-14 items-start">
            <div>
                <h2 class="text-3xl font-bold text-slate-900 tracking-tight">What we do</h2>
                <p class="mt-4 text-lg text-slate-600 leading-relaxed">
                    We operate three businesses that share infrastructure, standards and accountability.
                    A grower supplying through our agriculture division benefits from the same
                    logistics network that moves other goods, and every division runs on technology
                    we build and maintain ourselves.
                </p>
                <p class="mt-4 text-slate-600 leading-relaxed">
                    Alongside these operations we run Cynosure Market, an online marketplace for
                    quality everyday goods and wholesale staples with delivery across Kenya and
                    secure M-Pesa payment. It is both a business in its own right and a practical
                    test of the systems we build.
                </p>
                <a href="index.php#divisions"
                   class="mt-8 inline-flex items-center gap-2 px-6 py-3 rounded-lg bg-brand-700 text-white font-semibold hover:bg-brand-800 transition-colors">
                    Explore our divisions
                    <i class="fas fa-arrow-right text-xs"></i>
                </a>
            </div>

            <div class="space-y-4">
                <a href="logistics.php" class="group flex items-start gap-4 rounded-xl border border-slate-200 p-6 hover:border-brand-300 hover:shadow-md transition-all">
                    <span class="w-12 h-12 shrink-0 rounded-xl bg-brand-50 text-brand-700 flex items-center justify-center">
                        <i class="fas fa-truck-fast"></i>
                    </span>
                    <div class="min-w-0 flex-1">
                        <h3 class="font-bold text-slate-900 group-hover:text-brand-800 transition-colors">Logistics</h3>
                        <p class="mt-1 text-sm text-slate-600">Freight forwarding, warehousing and last-mile delivery across Kenya and the wider East African corridor.</p>
                    </div>
                    <i class="fas fa-arrow-right text-slate-300 group-hover:text-brand-500 group-hover:translate-x-1 transition-all self-center"></i>
                </a>

                <a href="agriculture.php" class="group flex items-start gap-4 rounded-xl border border-slate-200 p-6 hover:border-emerald-300 hover:shadow-md transition-all">
                    <span class="w-12 h-12 shrink-0 rounded-xl bg-emerald-50 text-emerald-700 flex items-center justify-center">
                        <i class="fas fa-seedling"></i>
                    </span>
                    <div class="min-w-0 flex-1">
                        <h3 class="font-bold text-slate-900 group-hover:text-emerald-800 transition-colors">Agriculture</h3>
                        <p class="mt-1 text-sm text-slate-600">Farm inputs, produce aggregation, grading and market access for growers and processors.</p>
                    </div>
                    <i class="fas fa-arrow-right text-slate-300 group-hover:text-emerald-500 group-hover:translate-x-1 transition-all self-center"></i>
                </a>

                <a href="technology.php" class="group flex items-start gap-4 rounded-xl border border-slate-200 p-6 hover:border-sky-300 hover:shadow-md transition-all">
                    <span class="w-12 h-12 shrink-0 rounded-xl bg-sky-50 text-sky-700 flex items-center justify-center">
                        <i class="fas fa-microchip"></i>
                    </span>
                    <div class="min-w-0 flex-1">
                        <h3 class="font-bold text-slate-900 group-hover:text-sky-800 transition-colors">Technology</h3>
                        <p class="mt-1 text-sm text-slate-600">Custom software, systems integration, cloud infrastructure and analytics.</p>
                    </div>
                    <i class="fas fa-arrow-right text-slate-300 group-hover:text-sky-500 group-hover:translate-x-1 transition-all self-center"></i>
                </a>
            </div>
        </div>
    </div>
</section>

<section class="py-20 bg-slate-50">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="max-w-2xl">
            <p class="text-xs font-bold uppercase tracking-widest text-brand-700">How we operate</p>
            <h2 class="mt-3 text-3xl font-bold text-slate-900 tracking-tight">Standards that apply everywhere</h2>
        </div>
        <div class="mt-12 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-6">
            <?php foreach ($principles as $principle): ?>
                <div class="rounded-xl bg-white border border-slate-200 p-7">
                    <span class="w-11 h-11 rounded-lg bg-brand-50 text-brand-700 flex items-center justify-center">
                        <i class="fas <?php echo e($principle[0]); ?>"></i>
                    </span>
                    <h3 class="mt-5 font-bold text-slate-900"><?php echo e($principle[1]); ?></h3>
                    <p class="mt-2 text-sm text-slate-600 leading-relaxed"><?php echo e($principle[2]); ?></p>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<section class="py-20 bg-white">
    <div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 text-center">
        <h2 class="text-3xl font-bold text-slate-900 tracking-tight">Work with us</h2>
        <p class="mt-4 text-lg text-slate-600">
            Whether you need a route, a supply partner or a system, tell us what you are trying to
            achieve and we will map the approach.
        </p>
        <div class="mt-9 flex flex-col sm:flex-row justify-center gap-4">
            <a href="contact.php" class="inline-flex items-center justify-center gap-2 px-7 py-3.5 rounded-xl bg-brand-700 text-white font-semibold hover:bg-brand-800 transition-colors">
                <i class="fas fa-paper-plane"></i>
                Contact our team
            </a>
            <a href="<?php echo e(shop_url('index.php')); ?>" class="inline-flex items-center justify-center gap-2 px-7 py-3.5 rounded-xl border border-slate-300 text-slate-700 font-semibold hover:bg-slate-50 transition-colors">
                <i class="fas fa-store"></i>
                Visit the marketplace
            </a>
        </div>
    </div>
</section>

<?php include __DIR__ . '/footer.php'; ?>
