<?php
/**
 * Cynosure Ventures - Contact
 */

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/security.php';
require_once __DIR__ . '/database.php';
require_once __DIR__ . '/auth-config.php';

$page_title = 'Contact Us';
include __DIR__ . '/header.php';

$submitted = false;
$errors = [];

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST' && isset($_POST['send_enquiry'])) {
    if (!verify_csrf()) {
        $errors[] = 'Your session expired. Please refresh the page and try again.';
    } else {
        $name    = trim((string) ($_POST['name'] ?? ''));
        $email   = trim((string) ($_POST['email'] ?? ''));
        $phone   = trim((string) ($_POST['phone'] ?? ''));
        $subject = trim((string) ($_POST['subject'] ?? ''));
        $message = trim((string) ($_POST['message'] ?? ''));

        if ($name === '' || $email === '' || $message === '') {
            $errors[] = 'Please complete your name, email address and message.';
        }
        if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors[] = 'Please enter a valid email address.';
        }
        if (mb_strlen($message) > 5000) {
            $errors[] = 'Please keep your message under 5000 characters.';
        }

        if (empty($errors)) {
            $stored = false;
            try {
                $database = new Database();
                $conn = $database->getConnection();

                $name_parts = preg_split('/\s+/', $name, 2);
                $first_name = $name_parts[0] ?? '';
                $last_name = $name_parts[1] ?? '';

                $stmt = $conn->prepare(
                    "INSERT INTO contacts (first_name, last_name, email, phone, subject, message)
                     VALUES (:first_name, :last_name, :email, :phone, :subject, :message)"
                );
                $stmt->execute([
                    ':first_name' => $first_name,
                    ':last_name'  => $last_name,
                    ':email'      => $email,
                    ':phone'      => $phone,
                    ':subject'    => $subject !== '' ? $subject : 'General enquiry',
                    ':message'    => $message,
                ]);
                $stored = true;
            } catch (PDOException $e) {
                error_log('Contact form could not store the enquiry: ' . $e->getMessage());
            }

            if (!$stored) {
                // Fall back to sending the enquiry by email.
                try {
                    if (!class_exists('EmailService')) {
                        require_once __DIR__ . '/email-config.php';
                    }
                    $emailService = new EmailService();
                    $body = '<p><strong>Name:</strong> ' . e($name) . '</p>'
                        . '<p><strong>Email:</strong> ' . e($email) . '</p>'
                        . '<p><strong>Phone:</strong> ' . e($phone) . '</p>'
                        . '<p><strong>Subject:</strong> ' . e($subject) . '</p>'
                        . '<p>' . nl2br(e($message)) . '</p>';
                    $emailService->sendEmail(SITE_EMAIL, 'Enquiry: ' . ($subject !== '' ? $subject : 'General'), $body, SITE_EMAIL, SITE_NAME);
                } catch (Exception $mailError) {
                    error_log('Contact form fallback email failed: ' . $mailError->getMessage());
                    $errors[] = 'We could not send your message right now. Please email us directly at ' . SITE_EMAIL . '.';
                }
            }

            if (empty($errors)) {
                $submitted = true;
            }
        }
    }
}

$channels = [
    ['fa-phone',        'Phone', SITE_PHONE, 'tel:' . preg_replace('/[^0-9+]/', '', SITE_PHONE)],
    ['fa-envelope',     'Email', SITE_EMAIL, 'mailto:' . SITE_EMAIL],
    ['fa-location-dot', 'Office', SITE_ADDRESS, null],
    ['fa-clock',        'Hours', 'Monday to Friday, 08:00 to 18:00', null],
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
                <li class="text-white font-medium">Contact</li>
            </ol>
        </nav>
        <p class="text-xs font-bold uppercase tracking-widest text-brand-300">Contact</p>
        <h1 class="mt-4 text-4xl sm:text-5xl font-extrabold text-white tracking-tight max-w-3xl">
            Tell us what you need to move
        </h1>
        <p class="mt-6 text-lg text-brand-100/80 max-w-2xl leading-relaxed">
            Route, supply partner, system or a general question about the marketplace. Send the
            details and the right team will come back to you.
        </p>
    </div>
</section>

<section class="py-20 bg-slate-50">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">

            <div class="lg:col-span-1 space-y-4">
                <?php foreach ($channels as $channel): ?>
                    <div class="rounded-xl bg-white border border-slate-200 p-6">
                        <span class="w-11 h-11 rounded-lg bg-brand-50 text-brand-700 flex items-center justify-center">
                            <i class="fas <?php echo e($channel[0]); ?>"></i>
                        </span>
                        <h2 class="mt-4 text-sm font-bold uppercase tracking-wider text-slate-500"><?php echo e($channel[1]); ?></h2>
                        <?php if ($channel[3]): ?>
                            <a href="<?php echo e($channel[3]); ?>" class="mt-1 block text-slate-900 font-semibold hover:text-brand-700 transition-colors">
                                <?php echo e($channel[2]); ?>
                            </a>
                        <?php else: ?>
                            <p class="mt-1 text-slate-900 font-semibold"><?php echo e($channel[2]); ?></p>
                        <?php endif; ?>
                    </div>
                <?php endforeach; ?>

                <div class="rounded-xl bg-brand-950 p-6 text-brand-100">
                    <h2 class="text-sm font-bold uppercase tracking-wider text-brand-300">Looking for an order?</h2>
                    <p class="mt-2 text-sm text-brand-200/80 leading-relaxed">
                        Order status is available in the customer portal with your order number.
                    </p>
                    <a href="<?php echo e(shop_url('track-order.php')); ?>" class="mt-4 inline-flex items-center gap-2 text-white font-semibold hover:text-brand-200 transition-colors">
                        Track an order
                        <i class="fas fa-arrow-right text-xs"></i>
                    </a>
                </div>
            </div>

            <div class="lg:col-span-2">
                <div class="rounded-2xl bg-white border border-slate-200 p-8 lg:p-10">
                    <h2 class="text-2xl font-bold text-slate-900">Send an enquiry</h2>
                    <p class="mt-2 text-slate-600">Fields marked with an asterisk are required.</p>

                    <?php if ($submitted): ?>
                        <div class="mt-6 rounded-lg bg-emerald-50 border border-emerald-200 px-4 py-3 text-sm text-emerald-700 flex items-start gap-3">
                            <i class="fas fa-circle-check mt-0.5"></i>
                            <span>Thank you. Your enquiry has been received and the relevant team will be in touch.</span>
                        </div>
                    <?php endif; ?>

                    <?php if (!empty($errors)): ?>
                        <div class="mt-6 rounded-lg bg-red-50 border border-red-200 px-4 py-3 text-sm text-red-700 flex items-start gap-3">
                            <i class="fas fa-circle-exclamation mt-0.5"></i>
                            <span><?php echo e(implode(' ', $errors)); ?></span>
                        </div>
                    <?php endif; ?>

                    <form method="POST" action="contact.php" class="mt-7 grid grid-cols-1 sm:grid-cols-2 gap-5">
                        <?php echo csrf_field(); ?>

                        <div>
                            <label for="name" class="block text-sm font-semibold text-slate-700 mb-2">Full name *</label>
                            <input type="text" id="name" name="name" required
                                   value="<?php echo e($_POST['name'] ?? ''); ?>"
                                   class="w-full px-4 py-3 border border-slate-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-brand-500 focus:border-brand-500 transition-all">
                        </div>

                        <div>
                            <label for="email" class="block text-sm font-semibold text-slate-700 mb-2">Email address *</label>
                            <input type="email" id="email" name="email" required
                                   value="<?php echo e($_POST['email'] ?? ''); ?>"
                                   class="w-full px-4 py-3 border border-slate-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-brand-500 focus:border-brand-500 transition-all">
                        </div>

                        <div>
                            <label for="phone" class="block text-sm font-semibold text-slate-700 mb-2">Phone number</label>
                            <input type="tel" id="phone" name="phone" placeholder="07XX XXX XXX"
                                   value="<?php echo e($_POST['phone'] ?? ''); ?>"
                                   class="w-full px-4 py-3 border border-slate-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-brand-500 focus:border-brand-500 transition-all">
                        </div>

                        <div>
                            <label for="subject" class="block text-sm font-semibold text-slate-700 mb-2">Subject</label>
                            <select id="subject" name="subject"
                                    class="w-full px-4 py-3 border border-slate-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-brand-500 focus:border-brand-500 transition-all">
                                <option value="">General enquiry</option>
                                <option value="Logistics">Logistics</option>
                                <option value="Agriculture">Agriculture</option>
                                <option value="Technology">Technology</option>
                                <option value="Marketplace order">Marketplace order</option>
                            </select>
                        </div>

                        <div class="sm:col-span-2">
                            <label for="message" class="block text-sm font-semibold text-slate-700 mb-2">Message *</label>
                            <textarea id="message" name="message" rows="6" required
                                      placeholder="Tell us what you need, the volumes involved and any deadlines."
                                      class="w-full px-4 py-3 border border-slate-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-brand-500 focus:border-brand-500 transition-all"><?php echo e($_POST['message'] ?? ''); ?></textarea>
                        </div>

                        <div class="sm:col-span-2">
                            <button type="submit" name="send_enquiry" class="inline-flex items-center gap-2 px-7 py-3.5 rounded-lg bg-brand-700 text-white font-semibold hover:bg-brand-800 focus:outline-none focus:ring-2 focus:ring-brand-500 focus:ring-offset-2 transition-colors">
                                <i class="fas fa-paper-plane"></i>
                                Send enquiry
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</section>

<?php include __DIR__ . '/footer.php'; ?>
