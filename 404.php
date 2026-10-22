<?php
/**
 * Cynosure Ventures - Not found page
 */

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/security.php';

http_response_code(404);

$page_title = 'Page not found';
include __DIR__ . '/header.php';
?>

<section class="bg-slate-50 min-h-[70vh] flex items-center">
    <div class="max-w-3xl mx-auto px-4 sm:px-6 lg:px-8 py-20 text-center">
        <p class="text-brand-700 font-bold tracking-widest text-xs uppercase">Error 404</p>
        <h1 class="mt-4 text-4xl sm:text-5xl font-extrabold text-slate-900 tracking-tight">
            We could not find that page
        </h1>
        <p class="mt-5 text-lg text-slate-600 leading-relaxed">
            The address may be mistyped, or the page may have been moved. Use the links below to
            continue.
        </p>

        <div class="mt-10 flex flex-col sm:flex-row justify-center gap-4">
            <a href="index.php"
               class="inline-flex items-center justify-center gap-2 px-7 py-3.5 rounded-xl bg-brand-700 text-white font-semibold hover:bg-brand-800 transition-colors">
                <i class="fas fa-house"></i>
                Back to home
            </a>
            <a href="<?php echo e(shop_url('index.php')); ?>"
               class="inline-flex items-center justify-center gap-2 px-7 py-3.5 rounded-xl border border-slate-300 text-slate-700 font-semibold hover:bg-white transition-colors">
                <i class="fas fa-store"></i>
                Visit the marketplace
            </a>
        </div>

        <div class="mt-14 grid grid-cols-1 sm:grid-cols-3 gap-4 text-left">
            <a href="logistics.php" class="rounded-xl border border-slate-200 bg-white p-6 hover:border-brand-300 hover:shadow-md transition-all">
                <i class="fas fa-truck-fast text-brand-700"></i>
                <p class="mt-3 font-semibold text-slate-900">Logistics</p>
                <p class="mt-1 text-sm text-slate-600">Freight, warehousing and delivery</p>
            </a>
            <a href="agriculture.php" class="rounded-xl border border-slate-200 bg-white p-6 hover:border-brand-300 hover:shadow-md transition-all">
                <i class="fas fa-seedling text-emerald-700"></i>
                <p class="mt-3 font-semibold text-slate-900">Agriculture</p>
                <p class="mt-1 text-sm text-slate-600">Inputs, aggregation and markets</p>
            </a>
            <a href="technology.php" class="rounded-xl border border-slate-200 bg-white p-6 hover:border-brand-300 hover:shadow-md transition-all">
                <i class="fas fa-microchip text-sky-700"></i>
                <p class="mt-3 font-semibold text-slate-900">Technology</p>
                <p class="mt-1 text-sm text-slate-600">Software, systems and infrastructure</p>
            </a>
        </div>
    </div>
</section>

<?php include __DIR__ . '/footer.php'; ?>
