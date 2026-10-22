<?php
/**
 * Cynosure Ventures - Customer registration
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

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST' && isset($_POST['register'])) {
    if (!verify_csrf()) {
        $_SESSION['error'] = 'Your session expired. Please refresh the page and try again.';
        redirect_to('shop/register.php');
    }

    $email      = trim((string) ($_POST['email'] ?? ''));
    $password   = (string) ($_POST['password'] ?? '');
    $confirm    = (string) ($_POST['confirm_password'] ?? '');
    $first_name = trim((string) ($_POST['first_name'] ?? ''));
    $last_name  = trim((string) ($_POST['last_name'] ?? ''));
    $phone      = trim((string) ($_POST['phone'] ?? ''));

    $errors = [];

    if ($email === '' || $password === '' || $first_name === '' || $last_name === '' || $phone === '') {
        $errors[] = 'Please fill in all fields.';
    }
    if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Please enter a valid email address.';
    }
    if ($password !== '' && strlen($password) < 8) {
        $errors[] = 'Your password must be at least 8 characters long.';
    }
    if ($password !== '' && $password !== $confirm) {
        $errors[] = 'The two passwords do not match.';
    }
    if ($phone !== '' && !preg_match('/^[0-9+\-\s()]{9,20}$/', $phone)) {
        $errors[] = 'Please enter a valid phone number.';
    }
    if (!empty($_POST['terms'])) {
        $errors[] = 'Please accept the terms and conditions to continue.';
    }

    if (empty($errors)) {
        $stmt = $conn->prepare("SELECT id FROM users WHERE email = :email LIMIT 1");
        $stmt->execute([':email' => $email]);

        if ($stmt->fetch(PDO::FETCH_ASSOC)) {
            $errors[] = 'An account with this email address already exists.';
        } else {
            try {
                $insert = $conn->prepare(
                    "INSERT INTO users (name, first_name, last_name, email, password, phone, status)
                     VALUES (:name, :first_name, :last_name, :email, :password, :phone, 'active')"
                );
                $insert->execute([
                    ':name'       => $first_name . ' ' . $last_name,
                    ':first_name' => $first_name,
                    ':last_name'  => $last_name,
                    ':email'      => $email,
                    ':password'   => password_hash($password, PASSWORD_DEFAULT),
                    ':phone'      => $phone,
                ]);

                $_SESSION['success'] = 'Your account has been created. Please sign in to continue.';
                redirect_to('shop/login.php');
            } catch (PDOException $e) {
                error_log('Registration error: ' . $e->getMessage());
                $errors[] = 'We could not create your account right now. Please try again.';
            }
        }
    }

    $_SESSION['error'] = implode(' ', $errors);
    redirect_to('shop/register.php');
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
    <title>Create an account | Cynosure Market</title>
    <meta name="description" content="Create a Cynosure Market account to order products, track deliveries and manage your wallet.">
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
    <div class="w-full max-w-lg">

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
            <h1 class="text-2xl font-bold text-slate-900">Create your account</h1>
            <p class="mt-2 text-sm text-slate-600">It takes less than a minute to set up your account.</p>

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

            <form method="POST" action="register.php" class="mt-7 space-y-5">
                <?php echo csrf_field(); ?>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label for="first_name" class="block text-sm font-semibold text-slate-700 mb-2">First name</label>
                        <div class="relative">
                            <i class="fas fa-user absolute left-4 top-1/2 -translate-y-1/2 text-slate-400"></i>
                            <input type="text" id="first_name" name="first_name" required autocomplete="given-name"
                                   class="w-full pl-11 pr-4 py-3 border border-slate-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-brand-500 focus:border-brand-500 transition-all">
                        </div>
                    </div>
                    <div>
                        <label for="last_name" class="block text-sm font-semibold text-slate-700 mb-2">Last name</label>
                        <div class="relative">
                            <i class="fas fa-user absolute left-4 top-1/2 -translate-y-1/2 text-slate-400"></i>
                            <input type="text" id="last_name" name="last_name" required autocomplete="family-name"
                                   class="w-full pl-11 pr-4 py-3 border border-slate-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-brand-500 focus:border-brand-500 transition-all">
                        </div>
                    </div>
                </div>

                <div>
                    <label for="email" class="block text-sm font-semibold text-slate-700 mb-2">Email address</label>
                    <div class="relative">
                        <i class="fas fa-envelope absolute left-4 top-1/2 -translate-y-1/2 text-slate-400"></i>
                        <input type="email" id="email" name="email" required autocomplete="email"
                               class="w-full pl-11 pr-4 py-3 border border-slate-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-brand-500 focus:border-brand-500 transition-all">
                    </div>
                </div>

                <div>
                    <label for="phone" class="block text-sm font-semibold text-slate-700 mb-2">Phone number</label>
                    <div class="relative">
                        <i class="fas fa-phone absolute left-4 top-1/2 -translate-y-1/2 text-slate-400"></i>
                        <input type="tel" id="phone" name="phone" required autocomplete="tel" placeholder="07XX XXX XXX"
                               class="w-full pl-11 pr-4 py-3 border border-slate-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-brand-500 focus:border-brand-500 transition-all">
                    </div>
                    <p class="mt-2 text-xs text-slate-500">Used for order updates and M-Pesa payment confirmation.</p>
                </div>

                <div>
                    <label for="password" class="block text-sm font-semibold text-slate-700 mb-2">Password</label>
                    <div class="relative">
                        <i class="fas fa-lock absolute left-4 top-1/2 -translate-y-1/2 text-slate-400"></i>
                        <input type="password" id="password" name="password" required autocomplete="new-password" minlength="8"
                               class="w-full pl-11 pr-4 py-3 border border-slate-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-brand-500 focus:border-brand-500 transition-all">
                    </div>
                    <p class="mt-2 text-xs text-slate-500">Use at least 8 characters. A mix of letters, numbers and symbols is strongest.</p>
                </div>

                <div>
                    <label for="confirm_password" class="block text-sm font-semibold text-slate-700 mb-2">Confirm password</label>
                    <div class="relative">
                        <i class="fas fa-lock absolute left-4 top-1/2 -translate-y-1/2 text-slate-400"></i>
                        <input type="password" id="confirm_password" name="confirm_password" required autocomplete="new-password" minlength="8"
                               class="w-full pl-11 pr-4 py-3 border border-slate-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-brand-500 focus:border-brand-500 transition-all">
                    </div>
                </div>

                <label class="flex items-start gap-3 text-sm text-slate-600 cursor-pointer">
                    <input type="checkbox" name="terms" required class="mt-0.5 w-4 h-4 rounded border-slate-300 text-brand-600 focus:ring-brand-500">
                    <span>I agree to the terms and conditions and the privacy policy.</span>
                </label>

                <button type="submit" name="register" class="w-full inline-flex items-center justify-center gap-2 px-6 py-3.5 rounded-lg bg-brand-700 text-white font-semibold hover:bg-brand-800 focus:outline-none focus:ring-2 focus:ring-brand-500 focus:ring-offset-2 transition-colors">
                    <i class="fas fa-user-plus"></i>
                    Create account
                </button>
            </form>

            <div class="mt-7 pt-7 border-t border-slate-200 text-center">
                <p class="text-sm text-slate-600">Already have an account?</p>
                <a href="login.php" class="mt-3 inline-flex items-center gap-2 px-5 py-2.5 rounded-lg border border-brand-200 text-brand-700 font-semibold hover:bg-brand-50 transition-colors">
                    <i class="fas fa-right-to-bracket"></i>
                    Sign in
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
