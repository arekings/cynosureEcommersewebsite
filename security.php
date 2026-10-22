<?php
/**
 * Cynosure Ventures - Security Layer
 *
 * Provides the shared primitives used across the storefront and the admin
 * panel: hardened sessions, CSRF protection, login throttling, response
 * security headers and redirect sanitisation.
 */

if (!defined('CYNOSURE_SECURITY_LOADED')) {
    define('CYNOSURE_SECURITY_LOADED', true);

    require_once __DIR__ . '/config.php';

    /* ---------------------------------------------------------------------
     |  Response headers
     | ------------------------------------------------------------------ */

    if (!function_exists('send_security_headers')) {
        /**
         * Send conservative security headers. Everything is best effort so a
         * restrictive host environment cannot break the application.
         */
        function send_security_headers()
        {
            if (headers_sent()) {
                return;
            }
            header('X-Content-Type-Options: nosniff');
            header('X-Frame-Options: SAMEORIGIN');
            header('Referrer-Policy: strict-origin-when-cross-origin');
            header('X-XSS-Protection: 0');
            header('Permissions-Policy: geolocation=(), microphone=(), camera=()');
            if (is_https_request()) {
                header('Strict-Transport-Security: max-age=31536000; includeSubDomains');
            }
        }
    }

    if (!function_exists('is_https_request')) {
        function is_https_request()
        {
            if (!empty($_SERVER['HTTPS']) && strtolower($_SERVER['HTTPS']) !== 'off') {
                return true;
            }
            if (isset($_SERVER['SERVER_PORT']) && (int) $_SERVER['SERVER_PORT'] === 443) {
                return true;
            }
            return false;
        }
    }

    /* ---------------------------------------------------------------------
     |  Session handling
     | ------------------------------------------------------------------ */

    if (!function_exists('bootstrap_session')) {
        /**
         * Start a hardened session and enforce an idle timeout.
         *
         * Call this before any output is produced.
         */
        function bootstrap_session()
        {
            if (session_status() === PHP_SESSION_NONE) {
                $https = is_https_request();
                $params = [
                    'lifetime' => 0,
                    'path'     => '/',
                    'domain'   => '',
                    'secure'   => $https,
                    'httponly' => true,
                    'samesite' => 'Lax',
                ];
                if (PHP_VERSION_ID >= 70300) {
                    session_set_cookie_params($params);
                } else {
                    session_set_cookie_params(
                        $params['lifetime'],
                        $params['path'],
                        $params['domain'],
                        $params['secure'],
                        $params['httponly']
                    );
                }
                ini_set('session.use_strict_mode', '1');
                ini_set('session.use_only_cookies', '1');
                ini_set('session.cookie_httponly', '1');
                session_start();
            }

            enforce_session_timeout();
        }
    }

    if (!function_exists('enforce_session_timeout')) {
        /**
         * Log out sessions that have been idle for longer than SESSION_TIMEOUT.
         */
        function enforce_session_timeout()
        {
            if (empty($_SESSION['last_activity'])) {
                $_SESSION['last_activity'] = time();
                return;
            }
            if ((time() - (int) $_SESSION['last_activity']) > SESSION_TIMEOUT) {
                $wasAdmin = isset($_SESSION['admin']);
                $_SESSION = [];
                if (ini_get('session.use_cookies')) {
                    $params = session_get_cookie_params();
                    setcookie(
                        session_name(),
                        '',
                        time() - 42000,
                        $params['path'],
                        $params['domain'],
                        (bool) $params['secure'],
                        (bool) $params['httponly']
                    );
                }
                session_destroy();
                session_start();
                $_SESSION['timeout'] = true;
                if ($wasAdmin) {
                    $_SESSION['error'] = 'Your session expired. Please sign in again.';
                }
            }
            $_SESSION['last_activity'] = time();
        }
    }

    if (!function_exists('regenerate_session')) {
        /**
         * Issue a new session id, keeping the session data. Called on every
         * successful authentication to prevent session fixation.
         */
        function regenerate_session()
        {
            if (session_status() === PHP_SESSION_NONE) {
                session_start();
            }
            if (session_id()) {
                session_regenerate_id(true);
            }
            $_SESSION['last_activity'] = time();
        }
    }

    if (!function_exists('destroy_session')) {
        /**
         * Clear the session completely.
         */
        function destroy_session()
        {
            $_SESSION = [];
            if (ini_get('session.use_cookies')) {
                $params = session_get_cookie_params();
                setcookie(
                    session_name(),
                    '',
                    time() - 42000,
                    $params['path'],
                    $params['domain'],
                    (bool) $params['secure'],
                    (bool) $params['httponly']
                );
            }
            if (session_status() === PHP_SESSION_ACTIVE) {
                session_destroy();
            }
        }
    }

    /* ---------------------------------------------------------------------
     |  CSRF protection
     | ------------------------------------------------------------------ */

    if (!function_exists('csrf_token')) {
        /**
         * Return the session CSRF token, creating it on first use.
         */
        function csrf_token()
        {
            if (session_status() === PHP_SESSION_NONE) {
                session_start();
            }
            if (empty($_SESSION['csrf_token']) || !is_string($_SESSION['csrf_token'])) {
                $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
                $_SESSION['csrf_token_time'] = time();
            }
            return $_SESSION['csrf_token'];
        }
    }

    if (!function_exists('csrf_field')) {
        /**
         * Render the hidden input that must be added to every form.
         */
        function csrf_field()
        {
            return '<input type="hidden" name="csrf_token" value="' . e(csrf_token()) . '">';
        }
    }

    if (!function_exists('verify_csrf')) {
        /**
         * Validate a submitted CSRF token in constant time.
         */
        function verify_csrf($token = null)
        {
            if ($token === null) {
                $token = $_POST['csrf_token'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
            }
            if (!is_string($token) || $token === '') {
                return false;
            }
            if (empty($_SESSION['csrf_token'])) {
                return false;
            }
            // Tokens older than two hours are rejected.
            if (!empty($_SESSION['csrf_token_time']) && (time() - (int) $_SESSION['csrf_token_time']) > 7200) {
                return false;
            }
            return hash_equals((string) $_SESSION['csrf_token'], $token);
        }
    }

    if (!function_exists('require_csrf')) {
        /**
         * Reject the request with 403 when the CSRF token is missing or wrong.
         */
        function require_csrf()
        {
            if (verify_csrf()) {
                return;
            }
            if (is_ajax_request()) {
                http_response_code(403);
                header('Content-Type: application/json');
                echo json_encode([
                    'success' => false,
                    'message' => 'Your session expired. Please refresh the page and try again.',
                ]);
                exit;
            }
            http_response_code(403);
            $message = 'Your session expired or the request could not be verified. Please go back, refresh the page and try again.';
            if (!headers_sent()) {
                $script = str_replace('\\', '/', (string) ($_SERVER['SCRIPT_NAME'] ?? ''));
                $is_admin_request = strpos($script, '/admin/') !== false
                    || strpos($script, '/admin_page/') !== false
                    || strpos($script, '/admin') === 0;
                $target = $is_admin_request
                    ? admin_url('index.php')
                    : shop_url('index.php');
                header('Location: ' . $target . '?error=' . rawurlencode('invalid_csrf'));
            } else {
                echo '<div class="alert alert-error">' . e($message) . '</div>';
            }
            exit;
        }
    }

    if (!function_exists('is_ajax_request')) {
        function is_ajax_request()
        {
            if (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) &&
                strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest') {
                return true;
            }
            if (!empty($_SERVER['HTTP_ACCEPT']) && strpos($_SERVER['HTTP_ACCEPT'], 'application/json') !== false) {
                return true;
            }
            return false;
        }
    }

    if (!function_exists('rotate_csrf_token')) {
        /**
         * Issue a fresh CSRF token. Used after a successful login.
         */
        function rotate_csrf_token()
        {
            if (session_status() === PHP_SESSION_NONE) {
                session_start();
            }
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
            $_SESSION['csrf_token_time'] = time();
        }
    }

    /* ---------------------------------------------------------------------
     |  Login throttling
     | ------------------------------------------------------------------ */

    if (!function_exists('client_ip')) {
        /**
         * Best effort client IP. Proxy headers are only trusted when the
         * remote address is a loopback address.
         */
        function client_ip()
        {
            $remote = $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
            if (in_array($remote, ['127.0.0.1', '::1'], true)) {
                $forwarded = $_SERVER['HTTP_X_FORWARDED_FOR'] ?? '';
                if ($forwarded !== '') {
                    $parts = explode(',', $forwarded);
                    $candidate = trim($parts[0]);
                    if (filter_var($candidate, FILTER_VALIDATE_IP)) {
                        return $candidate;
                    }
                }
            }
            return filter_var($remote, FILTER_VALIDATE_IP) ? $remote : '0.0.0.0';
        }
    }

    if (!function_exists('login_throttle_key')) {
        function login_throttle_key($identifier)
        {
            return sha1(strtolower(trim((string) $identifier)) . '|' . client_ip());
        }
    }

    if (!function_exists('ensure_login_attempts_table')) {
        /**
         * Create the throttle table on demand so the feature works on a
         * fresh deployment without a manual migration step.
         */
        function ensure_login_attempts_table($conn)
        {
            static $ready = false;
            if ($ready) {
                return true;
            }
            try {
                $conn->exec(
                    "CREATE TABLE IF NOT EXISTS login_attempts (
                        attempt_key VARCHAR(64) NOT NULL PRIMARY KEY,
                        attempts INT NOT NULL DEFAULT 0,
                        first_attempt_at DATETIME NULL,
                        locked_until DATETIME NULL,
                        updated_at DATETIME NOT NULL
                    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4"
                );
                $ready = true;
                return true;
            } catch (PDOException $e) {
                error_log("login_attempts table unavailable: " . $e->getMessage());
                return false;
            }
        }
    }

    if (!function_exists('login_is_locked')) {
        /**
         * Return the number of seconds remaining on a lockout, or 0 when the
         * account is not locked.
         */
        function login_is_locked($conn, $identifier)
        {
            $key = login_throttle_key($identifier);
            $fallback = 0;

            if (ensure_login_attempts_table($conn)) {
                try {
                    $stmt = $conn->prepare(
                        "SELECT locked_until FROM login_attempts WHERE attempt_key = :key"
                    );
                    $stmt->execute([':key' => $key]);
                    $row = $stmt->fetch(PDO::FETCH_ASSOC);
                    if ($row && !empty($row['locked_until'])) {
                        $remaining = strtotime($row['locked_until']) - time();
                        return $remaining > 0 ? $remaining : 0;
                    }
                    return 0;
                } catch (PDOException $e) {
                    error_log("login_is_locked error: " . $e->getMessage());
                }
            }

            // Fallback: session based counter.
            if (!empty($_SESSION['login_lockout_until']) && (int) $_SESSION['login_lockout_until'] > time()) {
                return (int) $_SESSION['login_lockout_until'] - time();
            }
            return $fallback;
        }
    }

    if (!function_exists('login_record_attempt')) {
        /**
         * Record a login attempt and lock the identifier once the threshold
         * is exceeded. A successful login clears the counter.
         */
        function login_record_attempt($conn, $identifier, $success = false)
        {
            $key = login_throttle_key($identifier);

            if ($success) {
                unset($_SESSION['login_attempts'], $_SESSION['login_lockout_until']);
                if (ensure_login_attempts_table($conn)) {
                    try {
                        $stmt = $conn->prepare("DELETE FROM login_attempts WHERE attempt_key = :key");
                        $stmt->execute([':key' => $key]);
                    } catch (PDOException $e) {
                        error_log("login_record_attempt error: " . $e->getMessage());
                    }
                }
                return;
            }

            if (ensure_login_attempts_table($conn)) {
                try {
                    $stmt = $conn->prepare(
                        "SELECT attempts, first_attempt_at FROM login_attempts WHERE attempt_key = :key"
                    );
                    $stmt->execute([':key' => $key]);
                    $row = $stmt->fetch(PDO::FETCH_ASSOC);

                    $attempts = $row ? (int) $row['attempts'] + 1 : 1;
                    $first = ($row && !empty($row['first_attempt_at']))
                        ? $row['first_attempt_at']
                        : date('Y-m-d H:i:s');

                    $windowStart = strtotime($first);
                    $expired = (time() - $windowStart) > LOGIN_LOCKOUT_SECONDS;
                    if ($expired) {
                        $attempts = 1;
                        $first = date('Y-m-d H:i:s');
                    }

                    $lockedUntil = null;
                    if ($attempts >= MAX_LOGIN_ATTEMPTS) {
                        $lockedUntil = date('Y-m-d H:i:s', time() + LOGIN_LOCKOUT_SECONDS);
                    }

                    $stmt = $conn->prepare(
                        "INSERT INTO login_attempts (attempt_key, attempts, first_attempt_at, locked_until, updated_at)
                         VALUES (:key, :attempts, :first, :locked, NOW())
                         ON DUPLICATE KEY UPDATE
                            attempts = VALUES(attempts),
                            first_attempt_at = VALUES(first_attempt_at),
                            locked_until = VALUES(locked_until),
                            updated_at = NOW()"
                    );
                    $stmt->execute([
                        ':key'      => $key,
                        ':attempts' => $attempts,
                        ':first'    => $first,
                        ':locked'   => $lockedUntil,
                    ]);
                } catch (PDOException $e) {
                    error_log("login_record_attempt error: " . $e->getMessage());
                }
                return;
            }

            // Fallback: session based counter.
            $attempts = (int) ($_SESSION['login_attempts'] ?? 0) + 1;
            $_SESSION['login_attempts'] = $attempts;
            if ($attempts >= MAX_LOGIN_ATTEMPTS) {
                $_SESSION['login_lockout_until'] = time() + LOGIN_LOCKOUT_SECONDS;
            }
        }
    }

    /* ---------------------------------------------------------------------
     |  Redirects
     | ------------------------------------------------------------------ */

    if (!function_exists('safe_redirect_target')) {
        /**
         * Only allow redirects that stay on this host.
         */
        function safe_redirect_target($candidate, $fallback = null)
        {
            $fallback = $fallback ?: url('shop/index.php');
            if (!is_string($candidate) || $candidate === '') {
                return $fallback;
            }
            if (preg_match('#^https?://#i', $candidate)) {
                $host = parse_url($candidate, PHP_URL_HOST);
                $allowed = parse_url(SITE_URL, PHP_URL_HOST);
                return ($host === $allowed) ? $candidate : $fallback;
            }
            // Reject protocol-relative and backslash tricks.
            if (strpos($candidate, '//') === 0 || strpos($candidate, '\\\\') !== false) {
                return $fallback;
            }
            if (strpos($candidate, "\n") !== false || strpos($candidate, "\r") !== false) {
                return $fallback;
            }
            return $candidate;
        }
    }
}
