<?php
/**
 * Cynosure Ventures - Customer sign in
 */

require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../security.php';
require_once __DIR__ . '/../database.php';
require_once __DIR__ . '/../auth-config.php';

bootstrap_session();

if (isLoggedIn()) {
    redirect_to('shop/index.php');
}

$conn = db_connect_or_exit();

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST' && isset($_POST['login'])) {
    if (!verify_csrf()) {
        $_SESSION['error'] = 'Your session expired. Please refresh the page and try again.';
        redirect_to('shop/login.php');
    }

    $email    = trim((string) ($_POST['email'] ?? ''));
    $password = (string) ($_POST['password'] ?? '');

    if ($email === '' || $password === '') {
        $_SESSION['error'] = 'Please enter your email address and password.';
        redirect_to('shop/login.php');
    }

    // Block the attempt if this identifier is currently locked out.
    $lockedFor = login_is_locked($conn, $email);
    if ($lockedFor > 0) {
        $_SESSION['error'] = 'Too many failed sign-in attempts. Please try again in '
            . ceil($lockedFor / 60) . ' minute(s).';
        redirect_to('shop/login.php');
    }

    $user = attemptCustomerLogin($conn, $email, $password);

    if ($user) {
        login_record_attempt($conn, $email, true);
        establishCustomerSession($user);

        $redirect = safe_redirect_target($_SESSION['redirect_url'] ?? '', shop_url('index.php'));
        unset($_SESSION['redirect_url']);

        $_SESSION['success'] = 'Welcome back, ' . trim(($user['first_name'] ?? '') . ' ' . ($user['last_name'] ?? '')) . '.';
        redirect_to($redirect);
    }

    login_record_attempt($conn, $email, false);
    $_SESSION['error'] = 'The email address or password you entered is incorrect.';
    redirect_to('shop/login.php');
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
    <title>Sign in | Cynosure Market</title>
    <meta name="description" content="Sign in to your Cynosure Market account to track orders, manage your wallet and check out faster.">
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
<body class="bg-slate-100 text-slate-800 antialiased">

<div class="min-h-screen flex items-center justify-center px-4 py-12">
    <div class="w-full max-w-md">

        <div class="text-center mb-8">
            <a href="index.php" class="inline-flex items-center gap-3">
                <span class="h-10 w-auto shrink-0 flex items-center justify-center">
                    <img src="<?php echo e(asset('images/logos/cynosure-logo-wide.jpg')); ?>" alt="Cynosure Ventures" class="h-10 w-auto object-contain">
                </span>
                <span class="flex flex-col leading-tight text-left">
                    <span class="text-lg font-bold text-slate-900">Cynosure Market</span>
                    <span class="text-[11px] font-medium uppercase tracking-widest text-brand-700">Quality goods, delivered</span>
                </span>
            </a>
        </div>

        <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-8">
            <h1 class="text-2xl font-bold text-slate-900">Welcome back</h1>
            <p class="mt-2 text-sm text-slate-600">Sign in to track orders, manage your wallet and check out faster.</p>

            <?php if ($error): ?>
                <div class="mt-6 rounded-lg bg-red-50 border border-red-200 px-4 py-3 text-sm text-red-700 flex items-start gap-3">
                    <i class="fas fa-circle-exclamation mt-0.5"></i>
                    <span><?php echo e($error); ?></span>
                </div>
            <?php endif; ?>

            <?php if ($success): ?>
                <div class="mt-6 rounded-lg bg-emerald-50 border border-emerald-200 px-4 py-3 text-sm text-emerald-700 flex items-start gap-3">
                    <i class="fas fa-circle-check mt-0.5"></i>
                    <span><?php echo e($success); ?></span>
                </div>
            <?php endif; ?>

            <form method="POST" action="login.php" class="mt-7 space-y-5">
                <?php echo csrf_field(); ?>

                <div>
                    <label for="email" class="block text-sm font-semibold text-slate-700 mb-2">Email address</label>
                    <div class="relative">
                        <i class="fas fa-envelope absolute left-4 top-1/2 -translate-y-1/2 text-slate-400"></i>
                        <input type="email" id="email" name="email" required autocomplete="email" autofocus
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

                <div class="flex items-center justify-between text-sm">
                    <label class="flex items-center gap-2 text-slate-600 cursor-pointer">
                        <input type="checkbox" name="remember" class="w-4 h-4 rounded border-slate-300 text-brand-600 focus:ring-brand-500">
                        <span>Keep me signed in</span>
                    </label>
                    <a href="forgot-password.php" class="font-semibold text-brand-700 hover:text-brand-800 transition-colors">Forgot password?</a>
                </div>

                <button type="submit" name="login" class="w-full inline-flex items-center justify-center gap-2 px-6 py-3.5 rounded-lg bg-brand-700 text-white font-semibold hover:bg-brand-800 focus:outline-none focus:ring-2 focus:ring-brand-500 focus:ring-offset-2 transition-colors">
                    <i class="fas fa-right-to-bracket"></i>
                    Sign in
                </button>
            </form>

            <div class="mt-7 pt-7 border-t border-slate-200 text-center">
                <p class="text-sm text-slate-600">New to Cynosure Market?</p>
                <a href="register.php" class="mt-3 inline-flex items-center gap-2 px-5 py-2.5 rounded-lg border border-brand-200 text-brand-700 font-semibold hover:bg-brand-50 transition-colors">
                    <i class="fas fa-user-plus"></i>
                    Create an account
                </a>
            </div>
        </div>

        <p class="mt-6 text-center text-sm">
            <a href="index.php" class="text-slate-500 hover:text-brand-700 transition-colors">
                <i class="fas fa-arrow-left mr-1"></i>Back to the store
            </a>
        </p>
    </div>
</div>

</body>
</html>
