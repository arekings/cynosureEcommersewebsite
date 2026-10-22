<?php
$page_title = "Forgot Password";
include 'header.php';
include '../config.php';

if (isset($_POST['reset_password'])) {
    require_csrf();
    $email = trim($_POST['email']);

    $query = "SELECT * FROM users WHERE email = :email";
    $stmt = $conn->prepare($query);
    $stmt->bindParam(':email', $email);
    $stmt->execute();

    if ($stmt->rowCount() == 1) {
        $user = $stmt->fetch(PDO::FETCH_ASSOC);

        // Generate reset token
        $reset_token = bin2hex(random_bytes(32));
        $expires_at = date('Y-m-d H:i:s', strtotime('+1 hour'));

        // Store token in database
        $query = "UPDATE users SET reset_token = :reset_token, reset_token_expires = :expires_at WHERE id = :id";
        $stmt = $conn->prepare($query);
        $stmt->bindParam(':reset_token', $reset_token);
        $stmt->bindParam(':expires_at', $expires_at);
        $stmt->bindParam(':id', $user['id']);

        if ($stmt->execute()) {
            // Send reset email
            include '../email-config.php';
            $emailService = new EmailService();
            $emailService->sendPasswordResetEmail($email, $user['first_name'], $reset_token);

            $_SESSION['success'] = 'Password reset instructions have been sent to your email.';
        } else {
            $_SESSION['error'] = 'Error generating reset token. Please try again.';
        }
    } else {
        $_SESSION['error'] = 'No account found with that email address.';
    }
}
?>

<div class="min-h-screen bg-gray-50 flex flex-col justify-center py-12 sm:px-6 lg:px-8">
    <div class="sm:mx-auto sm:w-full sm:max-w-md">
        <div class="flex justify-center">
            <div class="bg-blue-600 text-white p-3 rounded-lg">
                <i class="fas fa-lock text-2xl"></i>
            </div>
        </div>
        <h2 class="mt-6 text-center text-3xl font-bold text-gray-900">
            Reset your password
        </h2>
        <p class="mt-2 text-center text-sm text-gray-600">
            Enter your email address and we'll send you instructions to reset your password.
        </p>
    </div>

    <div class="mt-8 sm:mx-auto sm:w-full sm:max-w-md">
        <div class="bg-white py-8 px-4 shadow sm:rounded-lg sm:px-10">
            <?php if (isset($_SESSION['error'])): ?>
                <div class="mb-4 bg-red-50 border border-red-200 text-red-600 px-4 py-3 rounded">
                    <?php
                    echo $_SESSION['error'];
                    unset($_SESSION['error']);
                    ?>
                </div>
            <?php endif; ?>

            <?php if (isset($_SESSION['success'])): ?>
                <div class="mb-4 bg-green-50 border border-green-200 text-green-600 px-4 py-3 rounded">
                    <?php
                    echo $_SESSION['success'];
                    unset($_SESSION['success']);
                    ?>
                </div>
            <?php endif; ?>

            <form class="space-y-6" method="POST">
                <?php echo csrf_field(); ?>
                <div>
                    <label for="email" class="block text-sm font-medium text-gray-700">
                        Email address
                    </label>
                    <div class="mt-1">
                        <input id="email" name="email" type="email" autocomplete="email" required
                            class="appearance-none block w-full px-3 py-2 border border-gray-300 rounded-md placeholder-gray-400 focus:outline-none focus:ring-blue-500 focus:border-blue-500">
                    </div>
                </div>

                <div>
                    <button type="submit" name="reset_password"
                        class="w-full flex justify-center py-2 px-4 border border-transparent rounded-md shadow-sm text-sm font-medium text-white bg-blue-600 hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-blue-500">
                        Send Reset Instructions
                    </button>
                </div>
            </form>

            <div class="mt-6 text-center">
                <a href="login.php" class="text-blue-600 hover:text-blue-500">
                    Back to login
                </a>
            </div>
        </div>
    </div>
</div>

<?php include 'footer.php'; ?>