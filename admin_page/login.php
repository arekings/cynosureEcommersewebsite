<?php
/**
 * Cynosure Ventures - Administrator sign in
 */

require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../security.php';
require_once __DIR__ . '/../database.php';
require_once __DIR__ . '/../auth-config.php';

bootstrap_session();

if (isAdminLoggedIn()) {
    redirect_to('admin_page/index.php');
}

$conn = db_connect_or_exit();

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST' && isset($_POST['admin_login'])) {
    if (!verify_csrf()) {
        $_SESSION['error'] = 'Your session expired. Please refresh the page and try again.';
        redirect_to('admin_page/login.php');
    }

    $username = trim((string) ($_POST['username'] ?? ''));
    $password = (string) ($_POST['password'] ?? '');

    if ($username === '' || $password === '') {
        $_SESSION['error'] = 'Please enter your username and password.';
        redirect_to('admin_page/login.php');
    }

    $lockedFor = login_is_locked($conn, $username);
    if ($lockedFor > 0) {
        $_SESSION['error'] = 'Too many failed sign-in attempts. Please try again in '
            . ceil($lockedFor / 60) . ' minute(s).';
        redirect_to('admin_page/login.php');
    }

    $admin = attemptAdminLogin($conn, $username, $password);

    if ($admin) {
        login_record_attempt($conn, $username, true);
        establishAdminSession($admin, $conn);

        $redirect = safe_redirect_target($_SESSION['admin_redirect_url'] ?? '', admin_url('index.php'));
        unset($_SESSION['admin_redirect_url']);

        $_SESSION['success'] = 'Signed in successfully.';
        redirect_to($redirect);
    }

    login_record_attempt($conn, $username, false);
    $_SESSION['error'] = 'The username or password you entered is incorrect.';
    redirect_to('admin_page/login.php');
}

$error   = $_SESSION['error'] ?? null;
$success = $_SESSION['success'] ?? null;
unset($_SESSION['error'], $_SESSION['success']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Administrator sign in | <?php echo e(SITE_NAME); ?></title>
    <meta name="robots" content="noindex, nofollow">
    <link rel="icon" type="image/x-icon" href="<?php echo e(asset('images/favicon.ico')); ?>">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = { theme: { extend: { colors: { brand: {
            50:'#eff6ff',100:'#dbeafe',200:'#bfdbfe',300:'#93c5fd',400:'#60a5fa',
            500:'#3b82f6',600:'#2563eb',700:'#1d4ed8',800:'#1e40af',900:'#1e3a8a',950:'#172554'
        } } } } };
    </script>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
</head>
<body class="bg-brand-950 text-slate-800 antialiased">

<div class="min-h-screen flex items-center justify-center px-4 py-12">
    <div class="w-full max-w-md">

        <div class="text-center mb-8">
            <span class="inline-flex w-14 h-14 rounded-2xl bg-gradient-to-br from-brand-600 to-brand-400 items-center justify-center shadow-lg">
                <i class="fas fa-shield-halved text-white text-xl"></i>
            </span>
            <h1 class="mt-5 text-2xl font-bold text-white">Administrator console</h1>
            <p class="mt-2 text-sm text-brand-200/70">Cynosure Ventures management interface</p>
        </div>

        <div class="bg-white rounded-2xl border border-slate-200 shadow-xl p-8">
            <?php if ($error): ?>
                <div class="mb-6 rounded-lg bg-red-50 border border-red-200 px-4 py-3 text-sm text-red-700 flex items-start gap-3">
                    <i class="fas fa-circle-exclamation mt-0.5"></i>
                    <span><?php echo e($error); ?></span>
                </div>
            <?php endif; ?>

            <?php if ($success): ?>
                <div class="mb-6 rounded-lg bg-emerald-50 border border-emerald-200 px-4 py-3 text-sm text-emerald-700 flex items-start gap-3">
                    <i class="fas fa-circle-check mt-0.5"></i>
                    <span><?php echo e($success); ?></span>
                </div>
            <?php endif; ?>

            <form method="POST" action="login.php" class="space-y-5">
                <?php echo csrf_field(); ?>

                <div>
                    <label for="username" class="block text-sm font-semibold text-slate-700 mb-2">Username</label>
                    <div class="relative">
                        <i class="fas fa-user absolute left-4 top-1/2 -translate-y-1/2 text-slate-400"></i>
                        <input type="text" id="username" name="username" required autocomplete="username" autofocus
                               value="<?php echo e(isset($_POST['username']) ? $_POST['username'] : ''); ?>"
                               class="w-full pl-11 pr-4 py-3 border border-slate-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-brand-500 focus:border-brand-500 transition-all">
                    </div>
                </div>

                <div>
                    <label for="password" class="block text-sm font-semibold text-slate-700 mb-2">Password</label>
                    <div class="relative">
                        <i class="fas fa-lock absolute left-4 top-1/2 -translate-y-1/2 text-slate-400"></i>
                        <input type="password" id="password" name="password" required autocomplete="current-password"
                               class="w-full pl-11 pr-4 py-3 border border-slate-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-brand-500 focus:border-brand-500 transition-all">
                    </div>
                </div>

                <button type="submit" name="admin_login" class="w-full inline-flex items-center justify-center gap-2 px-6 py-3.5 rounded-lg bg-brand-700 text-white font-semibold hover:bg-brand-800 focus:outline-none focus:ring-2 focus:ring-brand-500 focus:ring-offset-2 transition-colors">
                    <i class="fas fa-right-to-bracket"></i>
                    Sign in
                </button>
            </form>
        </div>

        <p class="mt-6 text-center text-sm">
            <a href="<?php echo e(url('index.php')); ?>" class="text-brand-200/70 hover:text-white transition-colors">
                <i class="fas fa-arrow-left mr-1"></i>Back to the corporate site
            </a>
        </p>
    </div>
</div>

</body>
</html>
