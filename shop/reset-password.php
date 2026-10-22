<?php
$page_title = "Reset Password";
include 'header.php';
include '../config.php';

$token = $_GET['token'] ?? '';
$valid_token = false;
$user_id = null;

if ($token) {
    $query = "SELECT id FROM users WHERE reset_token = :token AND reset_token_expires > NOW()";
    $stmt = $conn->prepare($query);
    $stmt->bindParam(':token', $token);
    $stmt->execute();

    if ($stmt->rowCount() == 1) {
        $user = $stmt->fetch(PDO::FETCH_ASSOC);
        $user_id = $user['id'];
        $valid_token = true;
    }
}

if (isset($_POST['new_password']) && $valid_token) {
        require_csrf();
    $new_password = $_POST['new_password'];
    $confirm_password = $_POST['confirm_password'];

    if ($new_password === $confirm_password) {
        $password_hash = password_hash($new_password, PASSWORD_DEFAULT);

        $query = "UPDATE users SET password = :password, reset_token = NULL, reset_token_expires = NULL WHERE id = :id";
        $stmt = $conn->prepare($query);
        $stmt->bindParam(':password', $password_hash);
        $stmt->bindParam(':id', $user_id);

        if ($stmt->execute()) {
            $_SESSION['success'] = 'Password reset successfully. You can now login with your new password.';
            header('Location: login.php');
            exit;
        } else {
            $_SESSION['error'] = 'Error resetting password. Please try again.';
        }
    } else {
        $_SESSION['error'] = 'Passwords do not match.';
    }
}
?>

<div class="min-h-screen bg-gray-50 flex flex-col justify-center py-12 sm:px-6 lg:px-8">
    <div class="sm:mx-auto sm:w-full sm:max-w-md">
        <div class="flex justify-center">
            <div class="bg-blue-600 text-white p-3 rounded-lg">
                <i class="fas fa-key text-2xl"></i>
            </div>
        </div>
        <h2 class="mt-6 text-center text-3xl font-bold text-gray-900">
            Set new password
        </h2>
        <p class="mt-2 text-center text-sm text-gray-600">
            Enter your new password below.
        </p>
    </div>

    <div class="mt-8 sm:mx-auto sm:w-full sm:max-w-md">
        <div class="bg-white py-8 px-4 shadow sm:rounded-lg sm:px-10">
            <?php if (!$valid_token): ?>
                <div class="bg-red-50 border border-red-200 text-red-600 px-4 py-3 rounded mb-4">
                    Invalid or expired reset token. Please request a new password reset.
                </div>
                <div class="text-center">
                    <a href="forgot-password.php" class="text-blue-600 hover:text-blue-500">
                        Request new reset link
                    </a>
                </div>
            <?php else: ?>
                <?php if (isset($_SESSION['error'])): ?>
                    <div class="mb-4 bg-red-50 border border-red-200 text-red-600 px-4 py-3 rounded">
                        <?php
                        echo $_SESSION['error'];
                        unset($_SESSION['error']);
                        ?>
                    </div>
                <?php endif; ?>

                <form class="space-y-6" method="POST">
                <?php echo csrf_field(); ?>
                    <div>
                        <label for="new_password" class="block text-sm font-medium text-gray-700">
                            New Password
                        </label>
                        <div class="mt-1">
                            <input id="new_password" name="new_password" type="password" required
                                class="appearance-none block w-full px-3 py-2 border border-gray-300 rounded-md placeholder-gray-400 focus:outline-none focus:ring-blue-500 focus:border-blue-500">
                        </div>
                    </div>

                    <div>
                        <label for="confirm_password" class="block text-sm font-medium text-gray-700">
                            Confirm New Password
                        </label>
                        <div class="mt-1">
                            <input id="confirm_password" name="confirm_password" type="password" required
                                class="appearance-none block w-full px-3 py-2 border border-gray-300 rounded-md placeholder-gray-400 focus:outline-none focus:ring-blue-500 focus:border-blue-500">
                        </div>
                    </div>

                    <div>
                        <button type="submit" name="new_password"
                            class="w-full flex justify-center py-2 px-4 border border-transparent rounded-md shadow-sm text-sm font-medium text-white bg-blue-600 hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-blue-500">
                            Reset Password
                        </button>
                    </div>
                </form>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php include 'footer.php'; ?>