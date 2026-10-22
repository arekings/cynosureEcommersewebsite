<?php
$is_admin_page = true;
$page_title = "Edit Admin";
include '../../config.php';
include '../../auth-config.php';
include '../../database.php';

requireAdminLogin('admins/');
validateAdminRole();

$database = new Database();
$conn = $database->getConnection();

// Get admin ID
if (!isset($_GET['id'])) {
    $_SESSION['error'] = 'Admin ID not specified.';
    header('Location: index.php');
    exit;
}

$admin_id = intval($_GET['id']);

// Prevent editing own account
if ($admin_id == $_SESSION['admin']['id']) {
    $_SESSION['error'] = 'You cannot edit your own account. Use the profile page instead.';
    header('Location: index.php');
    exit;
}

// Get admin data
$query = "SELECT * FROM admins WHERE id = :id";
$stmt = $conn->prepare($query);
$stmt->bindParam(':id', $admin_id);
$stmt->execute();
$admin = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$admin) {
    $_SESSION['error'] = 'Admin not found.';
    header('Location: index.php');
    exit;
}

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $username = trim($_POST['username']);
    $email = trim($_POST['email']);
    $password = $_POST['password'];
    $confirm_password = $_POST['confirm_password'];
    $role = $_POST['role'];
    $is_active = isset($_POST['is_active']) ? 1 : 0;

    // Validation
    $errors = [];

    if (empty($username)) {
        $errors[] = 'Username is required.';
    } elseif (strlen($username) < 3) {
        $errors[] = 'Username must be at least 3 characters long.';
    }

    if (empty($email)) {
        $errors[] = 'Email is required.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Invalid email format.';
    }

    // Check if username already exists (excluding current admin)
    $stmt = $conn->prepare("SELECT id FROM admins WHERE username = :username AND id != :id");
    $stmt->bindParam(':username', $username);
    $stmt->bindParam(':id', $admin_id);
    $stmt->execute();
    if ($stmt->fetch()) {
        $errors[] = 'Username already exists.';
    }

    // Check if email already exists (excluding current admin)
    $stmt = $conn->prepare("SELECT id FROM admins WHERE email = :email AND id != :id");
    $stmt->bindParam(':email', $email);
    $stmt->bindParam(':id', $admin_id);
    $stmt->execute();
    if ($stmt->fetch()) {
        $errors[] = 'Email already exists.';
    }

    // Password validation (only if provided)
    if (!empty($password)) {
        if (strlen($password) < 6) {
            $errors[] = 'Password must be at least 6 characters long.';
        }

        if ($password !== $confirm_password) {
            $errors[] = 'Passwords do not match.';
        }
    }

    if (!in_array($role, ['super_admin', 'admin', 'moderator'])) {
        $errors[] = 'Invalid role selected.';
    }

    if (empty($errors)) {
        try {
            // Start transaction
            $conn->beginTransaction();

            // Build update query
            if (!empty($password)) {
                // Update with new password
                $hashed_password = password_hash($password, PASSWORD_DEFAULT);
                $query = "UPDATE admins SET 
                          username = :username, email = :email, password = :password, 
                          role = :role, is_active = :is_active, updated_at = NOW() 
                          WHERE id = :id";
                $stmt = $conn->prepare($query);
                $stmt->bindParam(':password', $hashed_password);
            } else {
                // Update without changing password
                $query = "UPDATE admins SET 
                          username = :username, email = :email, 
                          role = :role, is_active = :is_active, updated_at = NOW() 
                          WHERE id = :id";
                $stmt = $conn->prepare($query);
            }

            $stmt->bindParam(':username', $username);
            $stmt->bindParam(':email', $email);
            $stmt->bindParam(':role', $role);
            $stmt->bindParam(':is_active', $is_active);
            $stmt->bindParam(':id', $admin_id);

            if ($stmt->execute()) {
                $conn->commit();
                $_SESSION['success'] = 'Admin updated successfully!';
                logAdminAction($conn, 'admin_edit', "Updated admin: $username (ID: $admin_id)");
                header('Location: index.php');
                exit;
            } else {
                $conn->rollBack();
                $_SESSION['error'] = 'Failed to update admin. Please try again.';
            }
        } catch (Exception $e) {
            $conn->rollBack();
            $_SESSION['error'] = 'Error: ' . $e->getMessage();
        }
    } else {
        $_SESSION['error'] = implode('<br>', $errors);
    }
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
</head>

<body class="bg-gray-100">
    <?php include '../header.php'; ?>

    <div class="container mx-auto px-4 py-8">
        <div class="max-w-2xl mx-auto">
            <div class="flex items-center mb-6">
                <a href="index.php" class="text-blue-600 hover:text-blue-800 mr-4">
                    <i class="fas fa-arrow-left"></i>
                </a>
                <h1 class="text-3xl font-bold text-gray-800">Edit Admin</h1>
            </div>

            <!-- Messages -->
            <?php if (isset($_SESSION['error'])): ?>
                <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded-lg mb-6">
                    <?php echo $_SESSION['error'];
                    unset($_SESSION['error']); ?>
                </div>
            <?php endif; ?>

            <div class="bg-white rounded-xl shadow-sm border border-gray-200 overflow-hidden">
                <div class="bg-gradient-to-r from-blue-600 to-indigo-600 p-5">
                    <h2 class="text-lg font-semibold text-white flex items-center">
                        <i class="fas fa-user-edit mr-2"></i>Edit Admin Account
                    </h2>
                    <p class="text-blue-100 text-sm mt-1">Update admin user information</p>
                </div>

                <form method="POST" class="p-6 space-y-6">
                <?php echo csrf_field(); ?>
                    <!-- Basic Information -->
                    <div>
                        <h3 class="text-lg font-semibold text-gray-800 mb-4">Account Information</h3>

                        <div class="mb-4">
                            <label class="block text-sm font-medium text-gray-700 mb-2">Username *</label>
                            <input type="text" name="username" required
                                class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent"
                                placeholder="Enter username (min 3 characters)"
                                value="<?php echo htmlspecialchars($admin['username']); ?>">
                            <p class="text-xs text-gray-500 mt-1">This will be used to login to the admin panel</p>
                        </div>

                        <div class="mb-4">
                            <label class="block text-sm font-medium text-gray-700 mb-2">Email *</label>
                            <input type="email" name="email" required
                                class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent"
                                placeholder="admin@example.com"
                                value="<?php echo htmlspecialchars($admin['email']); ?>">
                        </div>
                    </div>

                    <!-- Password -->
                    <div>
                        <h3 class="text-lg font-semibold text-gray-800 mb-4">Password</h3>
                        <p class="text-sm text-gray-600 mb-4">
                            <i class="fas fa-info-circle mr-1"></i>
                            Leave password fields empty to keep the current password unchanged.
                        </p>

                        <div class="mb-4">
                            <label class="block text-sm font-medium text-gray-700 mb-2">New Password</label>
                            <input type="password" name="password"
                                class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent"
                                placeholder="Enter new password (min 6 characters)">
                            <p class="text-xs text-gray-500 mt-1">Only fill if you want to change the password</p>
                        </div>

                        <div class="mb-4">
                            <label class="block text-sm font-medium text-gray-700 mb-2">Confirm New Password</label>
                            <input type="password" name="confirm_password"
                                class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent"
                                placeholder="Re-enter new password">
                        </div>
                    </div>

                    <!-- Role & Status -->
                    <div>
                        <h3 class="text-lg font-semibold text-gray-800 mb-4">Role & Status</h3>

                        <div class="mb-4">
                            <label class="block text-sm font-medium text-gray-700 mb-2">Role *</label>
                            <select name="role" required
                                class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent">
                                <option value="">Select a role</option>
                                <option value="super_admin" <?php echo $admin['role'] == 'super_admin' ? 'selected' : ''; ?>>
                                    Super Admin (Full access)
                                </option>
                                <option value="admin" <?php echo $admin['role'] == 'admin' ? 'selected' : ''; ?>>
                                    Admin (Standard access)
                                </option>
                                <option value="moderator" <?php echo $admin['role'] == 'moderator' ? 'selected' : ''; ?>>
                                    Moderator (Limited access)
                                </option>
                            </select>
                            <p class="text-xs text-gray-500 mt-1">
                                <i class="fas fa-info-circle mr-1"></i>
                                Super Admin has full control over all features
                            </p>
                        </div>

                        <div class="flex items-center">
                            <input type="checkbox" name="is_active" value="1" id="is_active"
                                <?php echo $admin['is_active'] ? 'checked' : ''; ?>
                                class="w-5 h-5 text-blue-600 border-gray-300 rounded focus:ring-blue-500">
                            <label for="is_active" class="ml-3 text-sm text-gray-700">Active (can login)</label>
                        </div>
                    </div>

                    <!-- Account Info -->
                    <div class="bg-gray-50 rounded-lg p-4">
                        <h3 class="text-sm font-semibold text-gray-700 mb-2">Account Information</h3>
                        <div class="grid grid-cols-2 gap-4 text-sm">
                            <div>
                                <span class="text-gray-500">Created:</span>
                                <span class="text-gray-900 ml-2"><?php echo date('M j, Y g:i A', strtotime($admin['created_at'])); ?></span>
                            </div>
                            <div>
                                <span class="text-gray-500">Last Login:</span>
                                <span class="text-gray-900 ml-2"><?php echo $admin['last_login'] ? date('M j, Y g:i A', strtotime($admin['last_login'])) : 'Never'; ?></span>
                            </div>
                        </div>
                    </div>

                    <!-- Form Actions -->
                    <div class="flex justify-end space-x-4 pt-6 border-t border-gray-200">
                        <a href="index.php" class="px-6 py-3 border border-gray-300 rounded-lg text-gray-700 hover:bg-gray-50 transition-colors">
                            Cancel
                        </a>
                        <button type="submit" class="px-6 py-3 bg-gradient-to-r from-blue-600 to-indigo-600 text-white rounded-lg hover:from-blue-700 hover:to-indigo-700 transition-all shadow-lg">
                            <i class="fas fa-save mr-2"></i>Update Admin
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</body>

</html>
