<?php
/**
 * Cynosure Ventures - Division page template
 *
 * Renders a division landing page from a configuration array so the three
 * divisions stay visually and structurally consistent.
 */

if (!function_exists('render_division_page')) {
    /**
     * @param array $division Keys: slug, name, tagline, summary, icon, eyebrow,
     *                        services[], process[], stats[], highlights[], tone, toneSoft
     */
    function render_division_page(array $division)
    {
        $tone = $division['tone'] ?? 'from-brand-700 to-brand-500';
        $toneSoft = $division['toneSoft'] ?? 'bg-brand-50 text-brand-700';

        // Page metadata and the shared site chrome. Including the corporate
        // header keeps the navigation and the mobile menu in place on every
        // division page.
        $page_title = $division['name'] . ' | ' . SITE_NAME;
        $division_page = $division;

        include __DIR__ . '/header.php';
        ?>
<!-- Division hero -->
<section class="relative overflow-hidden bg-brand-950">
    <div class="absolute inset-0" aria-hidden="true">
        <div class="absolute -top-32 -right-24 w-[32rem] h-[32rem] rounded-full bg-brand-700/25 blur-3xl"></div>
        <div class="absolute -bottom-32 -left-20 w-[28rem] h-[28rem] rounded-full bg-sky-500/15 blur-3xl"></div>
    </div>

    <div class="relative max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-20 lg:py-28">
        <nav class="mb-10 text-sm" aria-label="Breadcrumb">
            <ol class="flex items-center gap-2 text-brand-200/60">
                <li><a href="index.php" class="hover:text-white transition-colors">Home</a></li>
                <li><i class="fas fa-chevron-right text-[10px]"></i></li>
                <li><a href="index.php#divisions" class="hover:text-white transition-colors">Divisions</a></li>
                <li><i class="fas fa-chevron-right text-[10px]"></i></li>
                <li class="text-white font-medium"><?php echo e($division['name']); ?></li>
            </ol>
        </nav>

        <div class="grid grid-cols-1 lg:grid-cols-12 gap-12 items-center">
            <div class="lg:col-span-7">
                <span class="inline-flex items-center gap-3 px-4 py-2 rounded-full bg-white/10 ring-1 ring-white/20 text-brand-100 text-xs font-semibold uppercase tracking-widest">
                    <i class="fas <?php echo e($division['icon']); ?> text-brand-300"></i>
                    <?php echo e($division['eyebrow']); ?>
                </span>
                <h1 class="mt-6 text-4xl sm:text-5xl font-extrabold text-white tracking-tight">
                    <?php echo e($division['tagline']); ?>
                </h1>
                <p class="mt-6 text-lg text-brand-100/80 max-w-2xl leading-relaxed">
                    <?php echo e($division['summary']); ?>
                </p>
                <div class="mt-9 flex flex-col sm:flex-row gap-4">
                    <a href="contact.php"
                       class="inline-flex items-center justify-center gap-2 px-7 py-3.5 rounded-xl bg-white text-brand-900 font-semibold hover:bg-brand-50 transition-colors shadow-lg">
                        Request a proposal
                        <i class="fas fa-arrow-right text-xs"></i>
                    </a>
                    <a href="<?php echo e(shop_url('index.php')); ?>"
                       class="inline-flex items-center justify-center gap-2 px-7 py-3.5 rounded-xl bg-brand-600/20 ring-1 ring-brand-400/40 text-white font-semibold hover:bg-brand-600/30 transition-colors">
                        <i class="fas fa-store"></i>
                        Shop the marketplace
                    </a>
                </div>
            </div>

            <div class="lg:col-span-5">
                <dl class="grid grid-cols-2 gap-4">
                    <?php foreach ($division['stats'] as $stat): ?>
                        <div class="rounded-xl bg-white/[0.04] ring-1 ring-white/10 p-6">
                            <dt class="text-xs uppercase tracking-wider text-brand-300"><?php echo e($stat[1]); ?></dt>
                            <dd class="mt-2 text-2xl font-bold text-white"><?php echo e($stat[0]); ?></dd>
                        </div>
                    <?php endforeach; ?>
                </dl>
            </div>
        </div>
    </div>
</section>

<!-- Services -->
<section class="py-24 bg-white">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="max-w-2xl">
            <p class="text-xs font-bold uppercase tracking-widest text-brand-700">Services</p>
            <h2 class="mt-3 text-3xl sm:text-4xl font-bold text-slate-900 tracking-tight">
                What we deliver in <?php echo e(strtolower($division['name'])); ?>
            </h2>
            <p class="mt-4 text-lg text-slate-600">
                Each service is scoped with you, priced transparently and delivered against defined
                service levels.
            </p>
        </div>

        <div class="mt-14 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-6">
            <?php foreach ($division['services'] as $service): ?>
                <article class="group rounded-2xl border border-slate-200 p-7 hover:border-brand-200 hover:shadow-lg transition-all duration-300">
                    <span class="w-12 h-12 rounded-xl <?php echo e($toneSoft); ?> flex items-center justify-center group-hover:scale-105 transition-transform">
                        <i class="fas <?php echo e($service[1]); ?> text-lg"></i>
                    </span>
                    <h3 class="mt-5 font-bold text-slate-900"><?php echo e($service[0]); ?></h3>
                    <p class="mt-2 text-sm text-slate-600 leading-relaxed"><?php echo e($service[2]); ?></p>
                </article>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<!-- Process -->
<section class="py-24 bg-slate-50">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="max-w-2xl">
            <p class="text-xs font-bold uppercase tracking-widest text-brand-700">Process</p>
            <h2 class="mt-3 text-3xl sm:text-4xl font-bold text-slate-900 tracking-tight">
                How a <?php echo e(strtolower($division['name'])); ?> engagement runs
            </h2>
        </div>

        <ol class="mt-14 grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6">
            <?php foreach ($division['process'] as $index => $step): ?>
                <li class="relative rounded-2xl bg-white border border-slate-200 p-7">
                    <span class="flex items-center justify-center w-10 h-10 rounded-lg bg-gradient-to-br <?php echo e($tone); ?> text-white font-bold text-sm">
                        <?php echo e($index + 1); ?>
                    </span>
                    <h3 class="mt-5 font-bold text-slate-900"><?php echo e($step[0]); ?></h3>
                    <p class="mt-2 text-sm text-slate-600 leading-relaxed"><?php echo e($step[1]); ?></p>
                </li>
            <?php endforeach; ?>
        </ol>
    </div>
</section>

<!-- Highlights -->
<section class="py-24 bg-white">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-14 items-center">
            <div>
                <p class="text-xs font-bold uppercase tracking-widest text-brand-700">Why Cynosure</p>
                <h2 class="mt-3 text-3xl sm:text-4xl font-bold text-slate-900 tracking-tight">
                    Built for accountability, not just activity
                </h2>
                <p class="mt-4 text-lg text-slate-600">
                    Every engagement is measured against agreed indicators and reviewed on a fixed
                    reporting cycle, so performance is visible rather than claimed.
                </p>
            </div>
            <ul class="space-y-5">
                <?php foreach ($division['highlights'] as $highlight): ?>
                    <li class="flex items-start gap-4 rounded-xl border border-slate-200 p-6">
                        <span class="w-10 h-10 shrink-0 rounded-lg <?php echo e($toneSoft); ?> flex items-center justify-center">
                            <i class="fas fa-check"></i>
                        </span>
                        <div>
                            <h3 class="font-bold text-slate-900"><?php echo e($highlight[0]); ?></h3>
                            <p class="mt-1 text-sm text-slate-600 leading-relaxed"><?php echo e($highlight[1]); ?></p>
                        </div>
                    </li>
                <?php endforeach; ?>
            </ul>
        </div>
    </div>
</section>

<!-- CTA -->
<section class="relative overflow-hidden bg-brand-800">
    <div class="absolute inset-0 opacity-20" aria-hidden="true">
        <div class="absolute -left-20 top-0 w-96 h-96 rounded-full bg-brand-400/30 blur-3xl"></div>
    </div>
    <div class="relative max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-20">
        <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-10">
            <div class="max-w-2xl">
                <h2 class="text-3xl sm:text-4xl font-bold text-white tracking-tight">
                    Start a <?php echo e(strtolower($division['name'])); ?> conversation
                </h2>
                <p class="mt-4 text-lg text-brand-100/80 leading-relaxed">
                    Share your requirement and we will respond with an approach, a timeline and a
                    commercial proposal.
                </p>
            </div>
            <div class="flex flex-col sm:flex-row gap-4 shrink-0">
                <a href="contact.php"
                   class="inline-flex items-center justify-center gap-2 px-7 py-3.5 rounded-xl bg-white text-brand-900 font-semibold hover:bg-brand-50 transition-colors">
                    <i class="fas fa-paper-plane"></i>
                    Contact us
                </a>
                <a href="index.php#divisions"
                   class="inline-flex items-center justify-center gap-2 px-7 py-3.5 rounded-xl bg-brand-600/25 ring-1 ring-brand-300/40 text-white font-semibold hover:bg-brand-600/40 transition-colors">
                    <i class="fas fa-layer-group"></i>
                    Other divisions
                </a>
            </div>
        </div>
    </div>
</section>

        <?php
        include __DIR__ . '/footer.php';
    }
}
