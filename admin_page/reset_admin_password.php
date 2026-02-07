<?php
/**
 * Admin Password Reset Script
 * This script allows you to reset the admin password to a known value
 */

session_start();
include '../config.php';
include '../database.php';

$database = new Database();
$conn = $database->getConnection();

$message = '';
$message_type = '';

// Handle password reset
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['reset_password'])) {
    $username = trim($_POST['username']);
    $new_password = trim($_POST['new_password']);
    
    // Validation
    if (empty($username) || empty($new_password)) {
        $message = 'Username and new password are required.';
        $message_type = 'error';
    } elseif (strlen($new_password) < 6) {
        $message = 'Password must be at least 6 characters long.';
        $message_type = 'error';
    } else {
        // Check if admin exists
        $query = "SELECT id FROM admins WHERE username = :username";
        $stmt = $conn->prepare($query);
        $stmt->bindParam(':username', $username);
        $stmt->execute();
        
        if ($stmt->rowCount() > 0) {
            $admin = $stmt->fetch(PDO::FETCH_ASSOC);
            
            // Hash the new password
            $password_hash = password_hash($new_password, PASSWORD_DEFAULT);
            
            // Update password
            $update_query = "UPDATE admins SET password = :password WHERE id = :id";
            $update_stmt = $conn->prepare($update_query);
            $update_stmt->bindParam(':password', $password_hash);
            $update_stmt->bindParam(':id', $admin['id']);
            
            if ($update_stmt->execute()) {
                $message = "Password for admin '$username' has been successfully reset to: <strong>$new_password</strong>";
                $message_type = 'success';
            } else {
                $message = 'Failed to update password.';
                $message_type = 'error';
            }
        } else {
            $message = "Admin with username '$username' not found.";
            $message_type = 'error';
        }
    }
}

// Get current admins
$query = "SELECT id, username, email, role, is_active FROM admins ORDER BY id";
$stmt = $conn->prepare($query);
$stmt->execute();
$current_admins = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reset Admin Password</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body class="bg-gray-100 min-h-screen py-8">
    <div class="max-w-4xl mx-auto px-4">
        <div class="bg-white rounded-lg shadow-lg p-6 mb-6">
            <h1 class="text-2xl font-bold text-gray-800 mb-6">
                <i class="fas fa-key text-blue-600 mr-2"></i>
                Reset Admin Password
            </h1>

            <?php if ($message): ?>
                <div class="mb-4 p-4 rounded <?php echo $message_type === 'success' ? 'bg-green-100 border border-green-400 text-green-700' : 'bg-red-100 border border-red-400 text-red-700'; ?>">
                    <?php echo $message; ?>
                </div>
            <?php endif; ?>

            <form method="POST" class="space-y-4">
                <div>
                    <label for="username" class="block text-sm font-medium text-gray-700 mb-1">
                        Admin Username
                    </label>
                    <input type="text" id="username" name="username" required
                        class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500"
                        placeholder="Enter admin username (e.g., admin)">
                </div>

                <div>
                    <label for="new_password" class="block text-sm font-medium text-gray-700 mb-1">
                        New Password
                    </label>
                    <input type="text" id="new_password" name="new_password" required
                        class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500"
                        placeholder="Enter new password (min 6 characters)">
                </div>

                <button type="submit" name="reset_password"
                    class="w-full bg-blue-600 text-white py-2 px-4 rounded-md hover:bg-blue-700 transition duration-200">
                    <i class="fas fa-sync-alt mr-2"></i>
                    Reset Password
                </button>
            </form>
        </div>

        <div class="bg-white rounded-lg shadow-lg p-6">
            <h2 class="text-xl font-bold text-gray-800 mb-4">
                <i class="fas fa-users text-blue-600 mr-2"></i>
                Current Admin Accounts
            </h2>

            <?php if (empty($current_admins)): ?>
                <div class="text-center py-8 text-gray-500">
                    <i class="fas fa-user-slash text-4xl mb-2"></i>
                    <p>No admin accounts found in the database.</p>
                </div>
            <?php else: ?>
                <div class="overflow-x-auto">
                    <table class="w-full">
                        <thead>
                            <tr class="bg-gray-50">
                                <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">ID</th>
                                <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Username</th>
                                <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Email</th>
                                <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Role</th>
                                <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Status</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-200">
                            <?php foreach ($current_admins as $admin): ?>
                                <tr>
                                    <td class="px-4 py-3 text-sm text-gray-900"><?php echo htmlspecialchars($admin['id']); ?></td>
                                    <td class="px-4 py-3 text-sm font-medium text-gray-900"><?php echo htmlspecialchars($admin['username']); ?></td>
                                    <td class="px-4 py-3 text-sm text-gray-600"><?php echo htmlspecialchars($admin['email']); ?></td>
                                    <td class="px-4 py-3 text-sm">
                                        <span class="px-2 py-1 text-xs rounded-full 
                                            <?php 
                                            echo match($admin['role']) {
                                                'super_admin' => 'bg-purple-100 text-purple-800',
                                                'admin' => 'bg-blue-100 text-blue-800',
                                                'moderator' => 'bg-green-100 text-green-800',
                                                default => 'bg-gray-100 text-gray-800'
                                            };
                                            ?>">
                                            <?php echo htmlspecialchars($admin['role']); ?>
                                        </span>
                                    </td>
                                    <td class="px-4 py-3 text-sm">
                                        <?php if ($admin['is_active']): ?>
                                            <span class="px-2 py-1 text-xs rounded-full bg-green-100 text-green-800">
                                                <i class="fas fa-check-circle mr-1"></i>Active
                                            </span>
                                        <?php else: ?>
                                            <span class="px-2 py-1 text-xs rounded-full bg-red-100 text-red-800">
                                                <i class="fas fa-times-circle mr-1"></i>Inactive
                                            </span>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>

            <div class="mt-6 p-4 bg-blue-50 border border-blue-200 rounded-md">
                <h3 class="font-semibold text-blue-800 mb-2">
                    <i class="fas fa-info-circle mr-1"></i>
                    Instructions
                </h3>
                <ol class="list-decimal list-inside text-sm text-blue-700 space-y-1">
                    <li>Enter the admin username you want to reset (e.g., "admin")</li>
                    <li>Enter a new password (minimum 6 characters)</li>
                    <li>Click "Reset Password" to update the password</li>
                    <li>Use the new password to login at <a href="login.php" class="underline hover:text-blue-900">login.php</a></li>
                </ol>
            </div>

            <div class="mt-4 text-center">
                <a href="login.php" class="text-blue-600 hover:text-blue-800">
                    <i class="fas fa-arrow-left mr-1"></i>
                    Back to Admin Login
                </a>
            </div>
        </div>
    </div>
</body>
</html>
