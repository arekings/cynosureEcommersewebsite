<?php
/**
 * Cynosure Ventures - Authentication
 *
 * Authentication helpers only. Request handling lives in the pages that own
 * it (shop/login.php, shop/register.php, admin_page/login.php) so that a
 * form can never be processed by an unrelated page that happens to include
 * this file.
 */

if (!defined('CYNOSURE_AUTH_LOADED')) {
    define('CYNOSURE_AUTH_LOADED', true);

    require_once __DIR__ . '/config.php';
    require_once __DIR__ . '/security.php';
    require_once __DIR__ . '/database.php';

    /* ---------------------------------------------------------------------
     |  Session state
     | ------------------------------------------------------------------ */

    if (!function_exists('isLoggedIn')) {
        function isLoggedIn()
        {
            return isset($_SESSION['user']) && is_array($_SESSION['user']);
        }
    }

    if (!function_exists('getCurrentUser')) {
        function getCurrentUser()
        {
            return isset($_SESSION['user']) && is_array($_SESSION['user']) ? $_SESSION['user'] : null;
        }
    }

    if (!function_exists('isAdminLoggedIn')) {
        function isAdminLoggedIn()
        {
            return isset($_SESSION['admin']) && is_array($_SESSION['admin']);
        }
    }

    if (!function_exists('getCurrentAdmin')) {
        function getCurrentAdmin()
        {
            return isset($_SESSION['admin']) && is_array($_SESSION['admin']) ? $_SESSION['admin'] : null;
        }
    }

    /* ---------------------------------------------------------------------
     |  Guards
     | ------------------------------------------------------------------ */

    if (!function_exists('requireLogin')) {
        /**
         * Require a signed-in customer. Stores the intended destination so
         * the customer returns to it after signing in.
         */
        function requireLogin($redirect_url = null)
        {
            bootstrap_session();

            if (!isLoggedIn()) {
                if ($redirect_url) {
                    $_SESSION['redirect_url'] = safe_redirect_target($redirect_url);
                }
                redirect_to('shop/login.php');
            }
        }
    }

    if (!function_exists('requireAdminLogin')) {
        /**
         * Require a signed-in administrator.
         */
        function requireAdminLogin($redirect_url = null)
        {
            // The console pages rely on the session for the signed in
            // administrator, so it is started here for every caller.
            bootstrap_session();

            if (!isAdminLoggedIn()) {
                if ($redirect_url) {
                    $_SESSION['admin_redirect_url'] = safe_redirect_target($redirect_url, admin_url('index.php'));
                }
                redirect_to(admin_url('login.php'));
            }
        }
    }

    if (!function_exists('validateAdminRole')) {
        /**
         * Check the signed-in administrator holds the required permission.
         * Super administrators implicitly hold every permission.
         */
        function validateAdminRole($required_permission = null)
        {
            bootstrap_session();

            if (!isAdminLoggedIn()) {
                redirect_to(admin_url('login.php'));
            }

            $admin = getCurrentAdmin();
            if (($admin['role'] ?? '') === ROLE_SUPER_ADMIN) {
                return true;
            }

            if ($required_permission !== null && !hasAdminPermission($required_permission)) {
                $_SESSION['error'] = 'You do not have permission to access that area.';
                redirect_to(admin_url('index.php'));
            }

            return true;
        }
    }

    if (!function_exists('getAdminPermissions')) {
        function getAdminPermissions($admin_id)
        {
            global $conn;
            try {
                $stmt = $conn->prepare(
                    "SELECT permission FROM admin_permissions WHERE admin_id = :admin_id"
                );
                $stmt->bindValue(':admin_id', (int) $admin_id, PDO::PARAM_INT);
                $stmt->execute();
                return $stmt->fetchAll(PDO::FETCH_COLUMN, 0);
            } catch (PDOException $e) {
                error_log('getAdminPermissions error: ' . $e->getMessage());
                return [];
            }
        }
    }

    if (!function_exists('hasAdminPermission')) {
        function hasAdminPermission($permission)
        {
            $admin = getCurrentAdmin();
            if (!$admin) {
                return false;
            }
            if (($admin['role'] ?? '') === ROLE_SUPER_ADMIN) {
                return true;
            }
            if (!isset($_SESSION['admin_permissions']) || !is_array($_SESSION['admin_permissions'])) {
                $_SESSION['admin_permissions'] = getAdminPermissions($admin['id']);
            }
            return in_array($permission, $_SESSION['admin_permissions'], true);
        }
    }

    /* ---------------------------------------------------------------------
     |  Sign in / sign out
     | ------------------------------------------------------------------ */

    if (!function_exists('attemptCustomerLogin')) {
        /**
         * Verify customer credentials.
         *
         * @return array|null The user row on success, or null on failure.
         */
        function attemptCustomerLogin($conn, $email, $password)
        {
            $stmt = $conn->prepare("SELECT * FROM users WHERE email = :email LIMIT 1");
            $stmt->bindValue(':email', trim((string) $email), PDO::PARAM_STR);
            $stmt->execute();

            $user = $stmt->fetch(PDO::FETCH_ASSOC);
            if (!$user) {
                return null;
            }
            if (!password_verify($password, (string) $user['password'])) {
                return null;
            }
            if (isset($user['status']) && $user['status'] === 'inactive') {
                return null;
            }
            return $user;
        }
    }

    if (!function_exists('attemptAdminLogin')) {
        /**
         * Verify administrator credentials.
         *
         * @return array|null The admin row on success, or null on failure.
         */
        function attemptAdminLogin($conn, $username, $password)
        {
            $stmt = $conn->prepare(
                "SELECT * FROM admins WHERE username = :username AND is_active = 1 LIMIT 1"
            );
            $stmt->bindValue(':username', trim((string) $username), PDO::PARAM_STR);
            $stmt->execute();

            $admin = $stmt->fetch(PDO::FETCH_ASSOC);
            if (!$admin) {
                return null;
            }
            if (!password_verify($password, (string) $admin['password'])) {
                return null;
            }
            return $admin;
        }
    }

    if (!function_exists('establishCustomerSession')) {
        /**
         * Store the customer in the session without persisting the password
         * hash, and rotate the session id to prevent fixation.
         */
        function establishCustomerSession($user)
        {
            unset($user['password'], $user['password_reset_token'], $user['reset_token']);

            regenerate_session();
            rotate_csrf_token();

            $_SESSION['user'] = $user;
            $_SESSION['user_id'] = (int) $user['id'];
            $_SESSION['last_activity'] = time();
        }
    }

    if (!function_exists('establishAdminSession')) {
        function establishAdminSession($admin, $conn)
        {
            unset($admin['password']);

            regenerate_session();
            rotate_csrf_token();

            $_SESSION['admin'] = $admin;
            $_SESSION['admin_id'] = (int) $admin['id'];
            $_SESSION['admin_permissions'] = getAdminPermissions($admin['id']);
            $_SESSION['last_activity'] = time();

            try {
                $stmt = $conn->prepare("UPDATE admins SET last_login = NOW() WHERE id = :id");
                $stmt->bindValue(':id', (int) $admin['id'], PDO::PARAM_INT);
                $stmt->execute();
            } catch (PDOException $e) {
                error_log('establishAdminSession error: ' . $e->getMessage());
            }
        }
    }

    if (!function_exists('logoutCurrentUser')) {
        /**
         * Sign out whichever identity is active.
         */
        function logoutCurrentUser()
        {
            $wasAdmin = isAdminLoggedIn();
            destroy_session();
            session_start();
            $_SESSION['success'] = $wasAdmin
                ? 'You have been signed out successfully.'
                : 'You have been signed out successfully.';
            redirect_to($wasAdmin ? admin_url('login.php') : shop_url('index.php'));
        }
    }

    /* ---------------------------------------------------------------------
     |  Profile
     | ------------------------------------------------------------------ */

    if (!function_exists('updateUserProfile')) {
        function updateUserProfile($conn, $user_id, $data)
        {
            try {
                $stmt = $conn->prepare(
                    "UPDATE users SET
                        first_name = :first_name,
                        last_name  = :last_name,
                        phone      = :phone,
                        address    = :address,
                        city       = :city,
                        state      = :state,
                        zip_code   = :zip_code,
                        country    = :country
                     WHERE id = :id"
                );
                $stmt->bindValue(':first_name', $data['first_name'] ?? '', PDO::PARAM_STR);
                $stmt->bindValue(':last_name', $data['last_name'] ?? '', PDO::PARAM_STR);
                $stmt->bindValue(':phone', $data['phone'] ?? '', PDO::PARAM_STR);
                $stmt->bindValue(':address', $data['address'] ?? '', PDO::PARAM_STR);
                $stmt->bindValue(':city', $data['city'] ?? '', PDO::PARAM_STR);
                $stmt->bindValue(':state', $data['state'] ?? '', PDO::PARAM_STR);
                $stmt->bindValue(':zip_code', $data['zip_code'] ?? '', PDO::PARAM_STR);
                $stmt->bindValue(':country', $data['country'] ?? '', PDO::PARAM_STR);
                $stmt->bindValue(':id', (int) $user_id, PDO::PARAM_INT);
                return $stmt->execute();
            } catch (PDOException $e) {
                error_log('updateUserProfile error: ' . $e->getMessage());
                return false;
            }
        }
    }
}
