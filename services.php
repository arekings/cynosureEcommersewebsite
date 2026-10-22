<?php
/**
 * Cynosure Ventures - Services
 */

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/security.php';
require_once __DIR__ . '/database.php';

$page_title = 'Our Services';
include __DIR__ . '/header.php';

$serviceGroups = [
    [
        'href'    => 'logistics.php',
        'icon'    => 'fa-truck-fast',
        'name'    => 'Logistics',
        'intro'   => 'Movement of goods planned, executed and reported on end to end.',
        'tone'    => 'from-brand-700 to-brand-500',
        'soft'    => 'bg-brand-50 text-brand-700',
        'items'   => [
            'Road freight and cross-border haulage',
            'Air and sea freight consolidation',
            'Warehousing, kitting and distribution',
            'Last-mile delivery with proof of delivery',
            'Managed fleet operations',
            'Customs documentation and clearance',
        ],
    ],
    [
        'href'    => 'agriculture.php',
        'icon'    => 'fa-seedling',
        'name'    => 'Agriculture',
        'intro'   => 'Farm inputs in, graded produce out, with a buyer secured at the other end.',
        'tone'    => 'from-emerald-700 to-emerald-500',
        'soft'    => 'bg-emerald-50 text-emerald-700',
        'items'   => [
            'Farm inputs, seed and crop nutrition',
            'Produce aggregation, weighing and grading',
            'Cold chain and dry storage',
            'Retail, institutional and export market linkage',
            'Agronomic advisory and extension support',
            'Equipment access and working capital',
        ],
    ],
    [
        'href'    => 'technology.php',
        'icon'    => 'fa-microchip',
        'name'    => 'Technology',
        'intro'   => 'Software, infrastructure and data systems shaped around how work is done.',
        'tone'    => 'from-sky-700 to-sky-500',
        'soft'    => 'bg-sky-50 text-sky-700',
        'items'   => [
            'Custom web applications and portals',
            'Offline-capable mobile and field applications',
            'ERP, payments and logistics integrations',
            'Cloud provisioning, deployment and monitoring',
            'Identity, role-based access and audit trails',
            'Reporting layers, dashboards and analytics',
        ],
    ],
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
                <li class="text-white font-medium">Services</li>
            </ol>
        </nav>
        <p class="text-xs font-bold uppercase tracking-widest text-brand-300">Our services</p>
        <h1 class="mt-4 text-4xl sm:text-5xl font-extrabold text-white tracking-tight max-w-3xl">
            What we deliver, and where to start
        </h1>
        <p class="mt-6 text-lg text-brand-100/80 max-w-2xl leading-relaxed">
            Every engagement is scoped with you, priced transparently and delivered against
            defined service levels. Choose a division below, or describe the problem and we will
            point you to the right one.
        </p>
    </div>
</section>

<section class="py-20 bg-slate-50">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-8">

        <?php foreach ($serviceGroups as $group): ?>
            <article class="rounded-2xl bg-white border border-slate-200 overflow-hidden">
                <div class="h-1.5 bg-gradient-to-r <?php echo e($group['tone']); ?>"></div>
                <div class="p-8 lg:p-10">
                    <div class="flex flex-col lg:flex-row lg:items-start gap-8">
                        <div class="lg:w-1/3">
                            <span class="w-14 h-14 rounded-xl <?php echo e($group['soft']); ?> flex items-center justify-center">
                                <i class="fas <?php echo e($group['icon']); ?> text-xl"></i>
                            </span>
                            <h2 class="mt-5 text-2xl font-bold text-slate-900"><?php echo e($group['name']); ?></h2>
                            <p class="mt-3 text-slate-600 leading-relaxed"><?php echo e($group['intro']); ?></p>
                            <a href="<?php echo e($group['href']); ?>"
                               class="mt-6 inline-flex items-center gap-2 px-5 py-2.5 rounded-lg bg-slate-900 text-white text-sm font-semibold hover:bg-brand-700 transition-colors">
                                View division
                                <i class="fas fa-arrow-right text-xs"></i>
                            </a>
                        </div>

                        <div class="lg:w-2/3 grid grid-cols-1 sm:grid-cols-2 gap-x-8 gap-y-4">
                            <?php foreach ($group['items'] as $item): ?>
                                <div class="flex items-start gap-3 border-b border-slate-100 pb-4">
                                    <i class="fas fa-check text-brand-600 mt-1 text-xs"></i>
                                    <span class="text-slate-700 text-sm leading-relaxed"><?php echo e($item); ?></span>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>
            </article>
        <?php endforeach; ?>
    </div>
</section>

<section class="py-20 bg-white">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="rounded-2xl bg-brand-50 border border-brand-100 p-10 lg:p-14 flex flex-col lg:flex-row lg:items-center gap-8 justify-between">
            <div class="max-w-2xl">
                <h2 class="text-2xl sm:text-3xl font-bold text-slate-900 tracking-tight">Not sure which service you need?</h2>
                <p class="mt-3 text-slate-600 leading-relaxed">
                    Describe the problem rather than the solution. We will tell you what is
                    realistically achievable, what it costs and how long it takes.
                </p>
            </div>
            <div class="flex flex-col sm:flex-row gap-4 shrink-0">
                <a href="contact.php" class="inline-flex items-center justify-center gap-2 px-7 py-3.5 rounded-xl bg-brand-700 text-white font-semibold hover:bg-brand-800 transition-colors">
                    <i class="fas fa-paper-plane"></i>
                    Request a proposal
                </a>
                <a href="<?php echo e(shop_url('index.php')); ?>" class="inline-flex items-center justify-center gap-2 px-7 py-3.5 rounded-xl border border-slate-300 bg-white text-slate-700 font-semibold hover:bg-slate-50 transition-colors">
                    <i class="fas fa-store"></i>
                    Shop the marketplace
                </a>
            </div>
        </div>
    </div>
</section>

<?php include __DIR__ . '/footer.php'; ?>
