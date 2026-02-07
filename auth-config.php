<?php
// Enable error reporting for debugging
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Start output buffering to ensure redirects work correctly
if (!ob_get_level()) {
    ob_start();
}

if (!defined('AUTH_CONFIG_LOADED')) {
    define('AUTH_CONFIG_LOADED', true);

    // Start session only if not already started
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }

    // Only include database if not already included via other files
    if (!class_exists('Database')) {
        include 'database.php';
    }

    $database = new Database();
    $conn = $database->getConnection();

    // Include config to get SITE_URL
    if (!defined('SITE_URL')) {
        include 'config.php';
    }

    // ========== FUNCTION DEFINITIONS FIRST ==========

    // Get admin permissions from database
    if (!function_exists('getAdminPermissions')) {
        function getAdminPermissions($admin_id)
        {
            global $conn;
            $query = "SELECT permission FROM admin_permissions WHERE admin_id = :admin_id";
            $stmt = $conn->prepare($query);
            $stmt->bindParam(':admin_id', $admin_id);
            $stmt->execute();
            return $stmt->fetchAll(PDO::FETCH_COLUMN, 0);
        }
    }

    // Check if admin has specific permission
    if (!function_exists('hasAdminPermission')) {
        function hasAdminPermission($permission)
        {
            if (!isset($_SESSION['admin'])) {
                return false;
            }

            // Super admin has all permissions
            if ($_SESSION['admin']['role'] === ROLE_SUPER_ADMIN) {
                return true;
            }

            // Check cached permissions
            if (!isset($_SESSION['admin_permissions'])) {
                $_SESSION['admin_permissions'] = getAdminPermissions($_SESSION['admin']['id']);
            }

            return in_array($permission, $_SESSION['admin_permissions']);
        }
    }

    // Enhanced admin role validation with permissions
    if (!function_exists('validateAdminRole')) {
        function validateAdminRole($required_permission = null)
        {
            if (!isAdminLoggedIn()) {
                // Clear output buffer before redirect
                if (ob_get_level()) {
                    ob_end_clean();
                }
                header('Location: ' . ADMIN_BASE_URL . 'login.php');
                exit;
            }

            // Super admin has all permissions
            if ($_SESSION['admin']['role'] === ROLE_SUPER_ADMIN) {
                return true;
            }

            // Check specific permission if required
            if ($required_permission) {
                if (!hasAdminPermission($required_permission)) {
                    $_SESSION['error'] = 'Insufficient permissions to access this feature.';
                    // Clear output buffer before redirect
                    if (ob_get_level()) {
                        ob_end_clean();
                    }
                    header('Location: ' . ADMIN_BASE_URL . 'index.php');
                    exit;
                }
            }

            return true;
        }
    }

    // Get setting value
    if (!function_exists('getSetting')) {
        function getSetting($key, $default = null)
        {
            global $conn;
            $query = "SELECT value, type FROM settings WHERE `key` = :key";
            $stmt = $conn->prepare($query);
            $stmt->bindParam(':key', $key);
            $stmt->execute();
            $setting = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$setting) {
                return $default;
            }

            // Convert value based on type
            switch ($setting['type']) {
                case 'number':
                    return floatval($setting['value']);
                case 'boolean':
                    return (bool)$setting['value'];
                case 'json':
                    return json_decode($setting['value'], true);
                default:
                    return $setting['value'];
            }
        }
    }

    // Update setting value
    if (!function_exists('updateSetting')) {
        function updateSetting($key, $value)
        {
            global $conn;
            $query = "INSERT INTO settings (`key`, value, updated_at) 
                      VALUES (:key, :value, NOW()) 
                      ON DUPLICATE KEY UPDATE value = :value, updated_at = NOW()";
            $stmt = $conn->prepare($query);
            $stmt->bindParam(':key', $key);
            $stmt->bindParam(':value', $value);
            return $stmt->execute();
        }
    }

    // Update stock when order is delivered
    if (!function_exists('updateProductStock')) {
        function updateProductStock($conn, $order_id)
        {
            // Get order items
            $query = "SELECT product_id, quantity FROM order_items WHERE order_id = :order_id";
            $stmt = $conn->prepare($query);
            $stmt->bindParam(':order_id', $order_id);
            $stmt->execute();
            $order_items = $stmt->fetchAll(PDO::FETCH_ASSOC);

            // Update stock for each product
            foreach ($order_items as $item) {
                $update_query = "UPDATE products SET stock_quantity = stock_quantity - :quantity, 
                               sales_count = sales_count + :quantity 
                               WHERE id = :product_id AND stock_quantity >= :quantity";
                $update_stmt = $conn->prepare($update_query);
                $update_stmt->bindParam(':quantity', $item['quantity']);
                $update_stmt->bindParam(':product_id', $item['product_id']);
                $update_stmt->execute();
            }

            return true;
        }
    }

    // Send email notification
    if (!function_exists('sendEmailNotification')) {
        function sendEmailNotification($conn, $template_name, $recipient_email, $variables)
        {
            try {
                // Get email template
                $query = "SELECT * FROM email_templates WHERE name = :name AND is_active = 1";
                $stmt = $conn->prepare($query);
                $stmt->bindParam(':name', $template_name);
                $stmt->execute();
                $template = $stmt->fetch(PDO::FETCH_ASSOC);

                if (!$template) {
                    return false;
                }

                // Replace variables in subject and content
                $subject = $template['subject'];
                $content = $template['content'];

                foreach ($variables as $key => $value) {
                    $subject = str_replace('{' . $key . '}', $value, $subject);
                    $content = str_replace('{' . $key . '}', $value, $content);
                }

                // Get site settings
                $site_name = getSetting('site_name', 'Cynosure Market');
                $site_email = getSetting('site_email', 'noreply@cynosuremarket.com');

                // Send email (implement your email sending logic here)
                // For now, we'll just log it
                error_log("Email would be sent to: $recipient_email");
                error_log("Subject: $subject");
                error_log("Content: $content");

                // Uncomment when you have email service ready
                /*
                include 'email-config.php';
                $emailService = new EmailService();
            
            return $emailService->sendEmail(
                $recipient_email,
                $subject,
                $content,
                $site_email,
                $site_name
            );
            */

            return true; // Temporary return true for testing
            } catch (PDOException $e) {
                error_log("sendEmailNotification error: " . $e->getMessage());
                return false;
            }
        }
    }

    // ========== EXISTING AUTHENTICATION CODE ==========

    // Handle user registration
    if (isset($_POST['register'])) {
        $email = trim($_POST['email']);
        $password = $_POST['password'];
        $first_name = trim($_POST['first_name']);
        $last_name = trim($_POST['last_name']);
        $phone = trim($_POST['phone']);

        // Check if user already exists
        $query = "SELECT id FROM users WHERE email = :email";
        $stmt = $conn->prepare($query);
        $stmt->bindParam(':email', $email);
        $stmt->execute();

        if ($stmt->rowCount() > 0) {
            $_SESSION['error'] = 'User with this email already exists.';
            header('Location: ' . SITE_URL . '/register.php');
            exit;
        }

        // Create new user
        $query = "INSERT INTO users (name, first_name, last_name, email, password, phone) 
                  VALUES (:name, :first_name, :last_name, :email, :password, :phone)";
        $stmt = $conn->prepare($query);

        $password_hash = password_hash($password, PASSWORD_DEFAULT);
        $full_name = $first_name . ' ' . $last_name;

        $stmt->bindParam(':name', $full_name);
        $stmt->bindParam(':first_name', $first_name);
        $stmt->bindParam(':last_name', $last_name);
        $stmt->bindParam(':email', $email);
        $stmt->bindParam(':password', $password_hash);
        $stmt->bindParam(':phone', $phone);

        if ($stmt->execute()) {
            $user_id = $conn->lastInsertId();

            // Debug: Log the registration
            error_log("Registration successful - User ID: " . $user_id);
            error_log("First Name: " . $first_name);
            error_log("Last Name: " . $last_name);
            error_log("Email: " . $email);

            // Set success message for toast
            $_SESSION['success'] = 'You have registered successfully! Please login to continue.';

            // Debug: Log the redirect URL
            error_log("Registration successful, redirecting to: " . SITE_URL . '/login.php');
            
            // Clear output buffer before redirect
            if (ob_get_level()) {
                ob_end_clean();
            }
            
            // Redirect to login page instead of index
            header('Location: ' . SITE_URL . '/login.php');
            exit;
        }
    }

    // Handle user login
    if (isset($_POST['login'])) {
        $email = trim($_POST['email']);
        $password = $_POST['password'];

        $query = "SELECT * FROM users WHERE email = :email";
        $stmt = $conn->prepare($query);
        $stmt->bindParam(':email', $email);
        $stmt->execute();

        if ($stmt->rowCount() == 1) {
            $user = $stmt->fetch(PDO::FETCH_ASSOC);

            if (password_verify($password, $user['password'])) {
                $_SESSION['user'] = $user;
                $_SESSION['success'] = 'Login successful! Welcome back.';

                // Redirect to intended page or home
                $redirect = isset($_SESSION['redirect_url']) ? $_SESSION['redirect_url'] : SITE_URL . '/index.php';
                unset($_SESSION['redirect_url']);
                
                // Debug: Log the redirect URL
                error_log("Login successful, redirecting to: " . $redirect);
                
                // Clear output buffer before redirect
                if (ob_get_level()) {
                    ob_end_clean();
                }
                
                header('Location: ' . $redirect);
                exit;
            }
        }

        $_SESSION['error'] = 'Invalid email or password.';
        header('Location: ' . SITE_URL . '/login.php');
        exit;
    }

    // Handle admin login
    if (isset($_POST['admin_login'])) {
        $username = trim($_POST['username']);
        $password = $_POST['password'];

        $query = "SELECT * FROM admins WHERE username = :username AND is_active = 1";
        $stmt = $conn->prepare($query);
        $stmt->bindParam(':username', $username);
        $stmt->execute();

        if ($stmt->rowCount() == 1) {
            $admin = $stmt->fetch(PDO::FETCH_ASSOC);

            if (password_verify($password, $admin['password'])) {
                $_SESSION['admin'] = $admin;

                // Load permissions into session
                $_SESSION['admin_permissions'] = getAdminPermissions($admin['id']);

                // Update last login
                $query = "UPDATE admins SET last_login = NOW() WHERE id = :id";
                $stmt = $conn->prepare($query);
                $stmt->bindParam(':id', $admin['id']);
                $stmt->execute();

                $_SESSION['success'] = 'Admin login successful!';

                // Clear output buffer before redirect
                if (ob_get_level()) {
                    ob_end_clean();
                }

                // Redirect to admin dashboard - use ADMIN_BASE_URL for consistency
                $redirect = isset($_SESSION['admin_redirect_url']) ? $_SESSION['admin_redirect_url'] : ADMIN_BASE_URL . 'index.php';
                unset($_SESSION['admin_redirect_url']);
                
                // Debug: Log the redirect URL
                error_log("Admin login successful, redirecting to: " . $redirect);
                
                header('Location: ' . $redirect);
                exit;
            }
        }

        $_SESSION['error'] = 'Invalid admin credentials.';
        
        // Clear output buffer before redirect
        if (ob_get_level()) {
            ob_end_clean();
        }
        
        // Redirect back to admin login page
        header('Location: ' . ADMIN_BASE_URL . 'login.php');
        exit;
    }

    // Handle logout
    if (isset($_GET['logout'])) {
        if (isset($_SESSION['admin'])) {
            $was_admin = true;
            unset($_SESSION['admin']);
            unset($_SESSION['admin_permissions']);
            $_SESSION['success'] = 'Admin logged out successfully.';

            // Destroy session completely
            session_destroy();

            // Clear output buffer before redirect
            if (ob_get_level()) {
                ob_end_clean();
            }

            // Redirect to admin login page
            header('Location: ' . ADMIN_BASE_URL . 'login.php');
            exit;
        } elseif (isset($_SESSION['user'])) {
            unset($_SESSION['user']);
            $_SESSION['success'] = 'You have been logged out successfully.';
            
            // Destroy session completely
            session_destroy();
            
            // Clear output buffer before redirect
            if (ob_get_level()) {
                ob_end_clean();
            }
            
            // Redirect to customer login page
            header('Location: ' . SITE_URL . '/login.php');
            exit;
        } else {
            // No one was logged in, just redirect to home
            header('Location: ' . SITE_URL . '/index.php');
            exit;
        }
    }

    // ========== EXISTING HELPER FUNCTIONS ==========

    // Check if user is logged in
    if (!function_exists('isLoggedIn')) {
        function isLoggedIn()
        {
            return isset($_SESSION['user']);
        }
    }

    // Get current user
    if (!function_exists('getCurrentUser')) {
        function getCurrentUser()
        {
            return isset($_SESSION['user']) ? $_SESSION['user'] : null;
        }
    }

    // Require login function
    if (!function_exists('requireLogin')) {
        function requireLogin($redirect_url = null)
        {
            if (!isLoggedIn()) {
                if ($redirect_url) {
                    $_SESSION['redirect_url'] = $redirect_url;
                }
                header('Location: ' . SITE_URL . '/login.php');
                exit;
            }
        }
    }

    // Admin authentication functions
    if (!function_exists('isAdminLoggedIn')) {
        function isAdminLoggedIn()
        {
            return isset($_SESSION['admin']);
        }
    }

    if (!function_exists('getCurrentAdmin')) {
        function getCurrentAdmin()
        {
            return isset($_SESSION['admin']) ? $_SESSION['admin'] : null;
        }
    }

    if (!function_exists('requireAdminLogin')) {
        function requireAdminLogin($redirect_url = null)
        {
            if (!isAdminLoggedIn()) {
                if ($redirect_url) {
                    $_SESSION['admin_redirect_url'] = $redirect_url;
                }
                // Clear output buffer before redirect
                if (ob_get_level()) {
                    ob_end_clean();
                }
                header('Location: ' . ADMIN_BASE_URL . 'login.php');
                exit;
            }
        }
    }

    // Update user profile
    if (!function_exists('updateUserProfile')) {
        function updateUserProfile($conn, $user_id, $data)
        {
            $query = "UPDATE users SET 
                      first_name = :first_name,
                      last_name = :last_name,
                      phone = :phone,
                      address = :address,
                      city = :city,
                      state = :state,
                      zip_code = :zip_code,
                      country = :country
                      WHERE id = :id";

            $stmt = $conn->prepare($query);
            $stmt->bindParam(':first_name', $data['first_name']);
            $stmt->bindParam(':last_name', $data['last_name']);
            $stmt->bindParam(':phone', $data['phone']);
            $stmt->bindParam(':address', $data['address']);
            $stmt->bindParam(':city', $data['city']);
            $stmt->bindParam(':state', $data['state']);
            $stmt->bindParam(':zip_code', $data['zip_code']);
            $stmt->bindParam(':country', $data['country']);
            $stmt->bindParam(':id', $user_id);

            return $stmt->execute();
        }
    }

    // Log admin action
    if (!function_exists('logAdminAction')) {
        function logAdminAction($conn, $action, $description = null)
        {
            if (!isset($_SESSION['admin'])) {
                return false;
            }

            $query = "INSERT INTO admin_logs (admin_id, action, description, ip_address, user_agent) 
                      VALUES (:admin_id, :action, :description, :ip_address, :user_agent)";

            $stmt = $conn->prepare($query);
            $stmt->bindParam(':admin_id', $_SESSION['admin']['id']);
            $stmt->bindParam(':action', $action);
            $stmt->bindParam(':description', $description);
            $stmt->bindParam(':ip_address', $_SERVER['REMOTE_ADDR']);
            $stmt->bindParam(':user_agent', $_SERVER['HTTP_USER_AGENT']);

            return $stmt->execute();
        }
    }
}
