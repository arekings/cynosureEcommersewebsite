<?php
// create_admin.php
session_start();
$page_title = "Create Admin Account";
include '../config.php';
include '../auth-config.php';

// Only allow super_admin to create admin accounts
if (!isAdminLoggedIn()) {
    header('Location: login.php');
    exit;
}

if ($_SESSION['admin_role'] !== 'super_admin') {
    $_SESSION['error'] = "Only super administrators can create new admin accounts.";
    header('Location: index.php');
    exit;
}

$success = '';
$error = '';

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['create_admin'])) {
    $username = trim($_POST['username']);
    $email = trim($_POST['email']);
    $password = $_POST['password'];
    $confirm_password = $_POST['confirm_password'];
    $role = $_POST['role'];

    // Validate inputs
    if (empty($username) || empty($email) || empty($password)) {
        $error = "All fields are required.";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = "Invalid email format.";
    } elseif (strlen($username) < 3 || strlen($username) > 100) {
        $error = "Username must be between 3 and 100 characters.";
    } elseif (strlen($password) < 8) {
        $error = "Password must be at least 8 characters long.";
    } elseif ($password !== $confirm_password) {
        $error = "Passwords do not match.";
    } elseif (!in_array($role, ['super_admin', 'admin', 'moderator'])) {
        $error = "Invalid role selected.";
    } else {
        try {
            // Check if username or email already exists
            $stmt = $conn->prepare("SELECT id FROM admins WHERE username = ? OR email = ?");
            $stmt->bind_param("ss", $username, $email);
            $stmt->execute();
            $result = $stmt->get_result();

            if ($result->num_rows > 0) {
                $error = "Username or email already exists.";
            } else {
                // Hash the password
                $hashed_password = password_hash($password, PASSWORD_DEFAULT);

                // Insert new admin
                $stmt = $conn->prepare("INSERT INTO admins (username, email, password, role, is_active) VALUES (?, ?, ?, ?, 1)");
                $stmt->bind_param("ssss", $username, $email, $hashed_password, $role);

                if ($stmt->execute()) {
                    $success = "Admin account created successfully!";
                    // Clear form fields
                    $_POST = array();
                } else {
                    $error = "Failed to create admin account. Please try again.";
                }
            }
            $stmt->close();
        } catch (Exception $e) {
            $error = "Database error: " . $e->getMessage();
        }
    }
}

// Get all admins for display
$admins = array();
try {
    $result = $conn->query("SELECT id, username, email, role, is_active, last_login, created_at FROM admins ORDER BY created_at DESC");
    if ($result) {
        $admins = $result->fetch_all(MYSQLI_ASSOC);
    }
} catch (Exception $e) {
    $error = "Error fetching admin list: " . $e->getMessage();
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $page_title; ?> - <?php echo SITE_NAME; ?></title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        .password-strength {
            height: 5px;
            transition: all 0.3s ease;
        }

        .strength-0 {
            width: 0%;
            background-color: #ef4444;
        }

        .strength-1 {
            width: 25%;
            background-color: #ef4444;
        }

        .strength-2 {
            width: 50%;
            background-color: #f59e0b;
        }

        .strength-3 {
            width: 75%;
            background-color: #10b981;
        }

        .strength-4 {
            width: 100%;
            background-color: #10b981;
        }
    </style>
</head>

<body class="bg-gray-100">
    <div class="min-h-screen flex items-start justify-center py-8 px-4 sm:px-6 lg:px-8">
        <div class="max-w-6xl w-full space-y-8">
            <!-- Header -->
            <div class="text-center">
                <div class="mx-auto h-12 w-12 bg-blue-600 rounded-full flex items-center justify-center">
                    <i class="fas fa-user-plus text-white text-xl"></i>
                </div>
                <h2 class="mt-6 text-center text-3xl font-extrabold text-gray-900">
                    Create Admin Account
                </h2>
                <p class="mt-2 text-center text-sm text-gray-600">
                    Cynosure Market Administration
                </p>
            </div>

            <!-- Messages -->
            <?php if (!empty($error)): ?>
                <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded">
                    <i class="fas fa-exclamation-circle mr-2"></i><?php echo $error; ?>
                </div>
            <?php endif; ?>

            <?php if (!empty($success)): ?>
                <div class="bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded">
                    <i class="fas fa-check-circle mr-2"></i><?php echo $success; ?>
                </div>
            <?php endif; ?>

            <!-- Two column layout -->
            <div class="grid grid-cols-1 lg:grid-cols-2 gap-8">
                <!-- Left Column: Create Admin Form -->
                <div class="bg-white p-6 rounded-lg shadow-md">
                    <h3 class="text-lg font-medium text-gray-900 mb-4">Create New Admin</h3>
                    <form method="POST" action="" class="space-y-4">
                        <div>
                            <label for="username" class="block text-sm font-medium text-gray-700">Username *</label>
                            <input type="text" id="username" name="username" required
                                class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-blue-500 focus:border-blue-500"
                                value="<?php echo isset($_POST['username']) ? htmlspecialchars($_POST['username']) : ''; ?>"
                                placeholder="Enter username (3-100 chars)">
                        </div>

                        <div>
                            <label for="email" class="block text-sm font-medium text-gray-700">Email *</label>
                            <input type="email" id="email" name="email" required
                                class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-blue-500 focus:border-blue-500"
                                value="<?php echo isset($_POST['email']) ? htmlspecialchars($_POST['email']) : ''; ?>"
                                placeholder="admin@example.com">
                        </div>

                        <div>
                            <label for="role" class="block text-sm font-medium text-gray-700">Role *</label>
                            <select id="role" name="role" required
                                class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-blue-500 focus:border-blue-500">
                                <option value="">Select Role</option>
                                <option value="moderator" <?php echo (isset($_POST['role']) && $_POST['role'] == 'moderator') ? 'selected' : ''; ?>>Moderator</option>
                                <option value="admin" <?php echo (isset($_POST['role']) && $_POST['role'] == 'admin') ? 'selected' : ''; ?>>Admin</option>
                                <option value="super_admin" <?php echo (isset($_POST['role']) && $_POST['role'] == 'super_admin') ? 'selected' : ''; ?>>Super Admin</option>
                            </select>
                            <p class="mt-1 text-sm text-gray-500">
                                <strong>Super Admin:</strong> Full access<br>
                                <strong>Admin:</strong> Full access except user management<br>
                                <strong>Moderator:</strong> Content management only
                            </p>
                        </div>

                        <div>
                            <label for="password" class="block text-sm font-medium text-gray-700">Password *</label>
                            <input type="password" id="password" name="password" required
                                class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-blue-500 focus:border-blue-500"
                                placeholder="At least 8 characters"
                                onkeyup="checkPasswordStrength(this.value)">
                            <div id="password-strength" class="password-strength strength-0 mt-1 rounded"></div>
                            <p id="password-feedback" class="mt-1 text-sm text-gray-500"></p>
                        </div>

                        <div>
                            <label for="confirm_password" class="block text-sm font-medium text-gray-700">Confirm Password *</label>
                            <input type="password" id="confirm_password" name="confirm_password" required
                                class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-blue-500 focus:border-blue-500"
                                placeholder="Re-enter password">
                            <div id="password-match" class="mt-1 text-sm"></div>
                        </div>

                        <div class="flex items-center space-x-4">
                            <button type="submit" name="create_admin"
                                class="inline-flex items-center px-4 py-2 border border-transparent text-sm font-medium rounded-md shadow-sm text-white bg-blue-600 hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-blue-500">
                                <i class="fas fa-user-plus mr-2"></i> Create Admin
                            </button>
                            <a href="index.php" class="text-blue-600 hover:text-blue-500 text-sm">
                                <i class="fas fa-arrow-left mr-1"></i> Back to Dashboard
                            </a>
                        </div>
                    </form>
                </div>

                <!-- Right Column: Existing Admins List -->
                <div class="bg-white p-6 rounded-lg shadow-md">
                    <h3 class="text-lg font-medium text-gray-900 mb-4">Existing Admins</h3>
                    <?php if (empty($admins)): ?>
                        <p class="text-gray-500 text-center py-4">No admin accounts found.</p>
                    <?php else: ?>
                        <div class="overflow-x-auto">
                            <table class="min-w-full divide-y divide-gray-200">
                                <thead class="bg-gray-50">
                                    <tr>
                                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Username</th>
                                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Email</th>
                                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Role</th>
                                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Status</th>
                                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Created</th>
                                    </tr>
                                </thead>
                                <tbody class="bg-white divide-y divide-gray-200">
                                    <?php foreach ($admins as $admin): ?>
                                        <tr>
                                            <td class="px-4 py-3 whitespace-nowrap">
                                                <div class="flex items-center">
                                                    <div class="flex-shrink-0 h-8 w-8 bg-blue-100 rounded-full flex items-center justify-center">
                                                        <i class="fas fa-user text-blue-600 text-sm"></i>
                                                    </div>
                                                    <div class="ml-3">
                                                        <div class="text-sm font-medium text-gray-900"><?php echo htmlspecialchars($admin['username']); ?></div>
                                                    </div>
                                                </div>
                                            </td>
                                            <td class="px-4 py-3 whitespace-nowrap text-sm text-gray-500">
                                                <?php echo htmlspecialchars($admin['email']); ?>
                                            </td>
                                            <td class="px-4 py-3 whitespace-nowrap">
                                                <?php
                                                $role_colors = [
                                                    'super_admin' => 'bg-purple-100 text-purple-800',
                                                    'admin' => 'bg-blue-100 text-blue-800',
                                                    'moderator' => 'bg-green-100 text-green-800'
                                                ];
                                                $color = $role_colors[$admin['role']] ?? 'bg-gray-100 text-gray-800';
                                                ?>
                                                <span class="px-2 py-1 text-xs font-medium rounded-full <?php echo $color; ?>">
                                                    <?php echo ucfirst(str_replace('_', ' ', $admin['role'])); ?>
                                                </span>
                                            </td>
                                            <td class="px-4 py-3 whitespace-nowrap">
                                                <?php if ($admin['is_active']): ?>
                                                    <span class="px-2 py-1 text-xs font-medium rounded-full bg-green-100 text-green-800">
                                                        Active
                                                    </span>
                                                <?php else: ?>
                                                    <span class="px-2 py-1 text-xs font-medium rounded-full bg-red-100 text-red-800">
                                                        Inactive
                                                    </span>
                                                <?php endif; ?>
                                            </td>
                                            <td class="px-4 py-3 whitespace-nowrap text-sm text-gray-500">
                                                <?php echo date('M d, Y', strtotime($admin['created_at'])); ?>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                        <p class="mt-4 text-sm text-gray-500">
                            <i class="fas fa-info-circle mr-1"></i> Total: <?php echo count($admins); ?> admin accounts
                        </p>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <script>
        function checkPasswordStrength(password) {
            let strength = 0;
            let feedback = '';

            // Length check
            if (password.length >= 8) strength++;
            if (password.length >= 12) strength++;

            // Complexity checks
            if (/[a-z]/.test(password)) strength++;
            if (/[A-Z]/.test(password)) strength++;
            if (/[0-9]/.test(password)) strength++;
            if (/[^a-zA-Z0-9]/.test(password)) strength++;

            // Limit strength to 4 levels
            strength = Math.min(strength, 4);

            // Update strength bar
            const strengthBar = document.getElementById('password-strength');
            strengthBar.className = `password-strength strength-${strength} mt-1 rounded`;

            // Update feedback
            const feedbackElement = document.getElementById('password-feedback');
            if (password.length === 0) {
                feedback = '';
            } else if (password.length < 8) {
                feedback = 'Password must be at least 8 characters long.';
            } else if (strength < 3) {
                feedback = 'Weak password. Add uppercase letters, numbers, or symbols.';
            } else if (strength === 3) {
                feedback = 'Medium password. Could be stronger.';
            } else {
                feedback = 'Strong password!';
            }
            feedbackElement.textContent = feedback;

            // Check password match
            checkPasswordMatch();
        }

        function checkPasswordMatch() {
            const password = document.getElementById('password').value;
            const confirmPassword = document.getElementById('confirm_password').value;
            const matchElement = document.getElementById('password-match');

            if (confirmPassword.length === 0) {
                matchElement.textContent = '';
                matchElement.className = 'mt-1 text-sm';
            } else if (password !== confirmPassword) {
                matchElement.textContent = 'Passwords do not match!';
                matchElement.className = 'mt-1 text-sm text-red-600';
            } else {
                matchElement.textContent = 'Passwords match!';
                matchElement.className = 'mt-1 text-sm text-green-600';
            }
        }

        // Add event listener to confirm password field
        document.getElementById('confirm_password').addEventListener('keyup', checkPasswordMatch);

        // Check on page load if there are values
        document.addEventListener('DOMContentLoaded', function() {
            const password = document.getElementById('password').value;
            if (password) {
                checkPasswordStrength(password);
            }
            checkPasswordMatch();
        });
    </script>
</body>

</html>