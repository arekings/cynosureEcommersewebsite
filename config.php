<?php
/**
 * Cynosure Ventures - Core Configuration
 *
 * Single source of truth for environment, paths, roles and shared helpers.
 * Secrets are never stored in this file: they are read from the environment
 * or from a .env file that lives outside the public web root.
 */

if (!defined('CYNOSURE_CONFIG_LOADED')) {
    define('CYNOSURE_CONFIG_LOADED', true);

    /* ---------------------------------------------------------------------
     |  Environment loading
     | ------------------------------------------------------------------ */

    if (!function_exists('cynosure_load_env_file')) {
        /**
         * Minimal .env parser. Existing real environment variables always win,
         * so a server-level configuration overrides the file.
         */
        function cynosure_load_env_file($file)
        {
            if (!is_readable($file) || !is_file($file)) {
                return;
            }
            $lines = file($file, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
            foreach ($lines as $line) {
                $line = trim($line);
                if ($line === '' || $line[0] === '#') {
                    continue;
                }
                if (strpos($line, 'export ') === 0) {
                    $line = trim(substr($line, 7));
                }
                $pos = strpos($line, '=');
                if ($pos === false) {
                    continue;
                }
                $key = trim(substr($line, 0, $pos));
                $value = trim(substr($line, $pos + 1));
                if ($key === '') {
                    continue;
                }
                if (strlen($value) >= 2) {
                    $first = $value[0];
                    if (($first === '"' || $first === "'") && substr($value, -1) === $first) {
                        $value = substr($value, 1, -1);
                    }
                }
                if (getenv($key) === false) {
                    putenv($key . '=' . $value);
                    $_ENV[$key] = $value;
                    $_SERVER[$key] = $value;
                }
            }
        }
    }

    // Prefer a .env kept one level above the web root; fall back to the project root.
    $envCandidates = array_filter([
        dirname(__DIR__) . DIRECTORY_SEPARATOR . '.env',
        __DIR__ . DIRECTORY_SEPARATOR . '.env',
    ]);
    foreach ($envCandidates as $envFile) {
        cynosure_load_env_file($envFile);
    }
    unset($envCandidates, $envFile);

    if (!function_exists('env')) {
        /**
         * Read an environment value with a fallback.
         */
        function env($key, $default = null)
        {
            $value = getenv($key);
            if ($value === false) {
                if (isset($_ENV[$key]) && $_ENV[$key] !== '') {
                    $value = $_ENV[$key];
                } elseif (isset($_SERVER[$key]) && $_SERVER[$key] !== '') {
                    $value = $_SERVER[$key];
                }
            }
            if ($value === false || $value === null || $value === '') {
                return $default;
            }
            return $value;
        }
    }

    if (!function_exists('env_bool')) {
        function env_bool($key, $default = false)
        {
            $value = env($key, null);
            if ($value === null) {
                return $default;
            }
            return in_array(strtolower((string) $value), ['1', 'true', 'yes', 'on'], true);
        }
    }

    if (!function_exists('env_int')) {
        function env_int($key, $default = 0)
        {
            $value = env($key, null);
            return $value === null ? $default : (int) $value;
        }
    }

    /* ---------------------------------------------------------------------
     |  Request host helpers
     |
     |  A production host always publishes the configured SITE_URL. A local
     |  development server has to publish the address it is actually served
     |  from, otherwise every generated link leaves the machine and lands on
     |  the live site.
     | ------------------------------------------------------------------ */

    if (!function_exists('cynosure_request_host')) {
        /**
         * The host name of the current request without the port.
         */
        function cynosure_request_host()
        {
            $host = isset($_SERVER['HTTP_HOST']) ? strtolower(trim((string) $_SERVER['HTTP_HOST'])) : '';
            $host = preg_replace('/:\d+$/', '', $host);
            return $host === null ? '' : $host;
        }
    }

    if (!function_exists('cynosure_is_local_request')) {
        /**
         * Whether the request was served by a local development server.
         */
        function cynosure_is_local_request()
        {
            $host = cynosure_request_host();
            if ($host === '') {
                return false;
            }
            if (in_array($host, ['localhost', '127.0.0.1', '::1', '0.0.0.0'], true)) {
                return true;
            }
            return substr($host, -6) === '.local' || substr($host, -5) === '.test';
        }
    }

    if (!function_exists('cynosure_site_base_url')) {
        /**
         * The public base URL of the site.
         *
         * On a production host the configured SITE_URL wins so that every
         * generated link, redirect and canonical tag stays absolute and
         * correct. On a local development server the address of the current
         * request is used so the links keep working locally.
         */
        function cynosure_site_base_url()
        {
            $configured = rtrim((string) env('SITE_URL', 'https://cynosureventures.co.ke'), '/');

            if (!cynosure_is_local_request()) {
                return $configured;
            }

            $https = isset($_SERVER['HTTPS']) && strtolower((string) $_SERVER['HTTPS']) !== 'off';
            $host  = isset($_SERVER['HTTP_HOST']) ? trim((string) $_SERVER['HTTP_HOST']) : '127.0.0.1';

            return ($https ? 'https' : 'http') . '://' . $host;
        }
    }

    /* ---------------------------------------------------------------------
     |  Error handling
     |
     |  Errors are always logged, but only ever displayed in development.
     |  This stops stack traces and SQL messages leaking to visitors.
     | ------------------------------------------------------------------ */

    define('APP_ENV', env('APP_ENV', 'production'));
    define('IS_PRODUCTION', APP_ENV === 'production');

    if (IS_PRODUCTION) {
        ini_set('display_errors', '0');
        ini_set('display_startup_errors', '0');
    } else {
        ini_set('display_errors', '1');
        ini_set('display_startup_errors', '1');
    }
    ini_set('log_errors', '1');
    error_reporting(E_ALL);

    if (!function_exists('cynosure_error_handler')) {
        /**
         * Route every PHP error to the server error log. In production the
         * message never reaches the browser.
         */
        function cynosure_error_handler($severity, $message, $file = '', $line = 0)
        {
            if (!(error_reporting() & $severity)) {
                return false;
            }
            error_log(sprintf(
                '[%s] %s in %s on line %d',
                APP_ENV,
                $message,
                $file,
                $line
            ));
            if (!IS_PRODUCTION) {
                return false; // let PHP's default handler print it
            }
            return true; // suppress output
        }
    }
    set_error_handler('cynosure_error_handler');

    /* ---------------------------------------------------------------------
     |  Database
     | ------------------------------------------------------------------ */

    define('DB_HOST', env('DB_HOST', 'localhost'));
    define('DB_NAME', env('DB_NAME', 'cynosure_market'));
    define('DB_USER', env('DB_USER', 'cynosure_Admin'));
    define('DB_PASS', env('DB_PASS', ''));
    define('DB_CHARSET', env('DB_CHARSET', 'utf8mb4'));

    /* ---------------------------------------------------------------------
     |  Site identity and paths
     | ------------------------------------------------------------------ */

    define('SITE_NAME', env('SITE_NAME', 'Cynosure Ventures'));
    define('SITE_TAGLINE', env('SITE_TAGLINE', 'Logistics, Agriculture and Technology'));

    // True while the site is served by a local development server.
    define('IS_LOCAL_DEVELOPMENT', cynosure_is_local_request());

    define('SITE_URL', cynosure_site_base_url());
    define('SITE_AUTHOR', env('SITE_AUTHOR', 'Cynosure Ventures'));
    define('SITE_EMAIL', env('SITE_EMAIL', 'info@cynosureventures.co.ke'));
    define('SITE_PHONE', env('SITE_PHONE', '+254 712 789 477'));
    define('SITE_ADDRESS', env('SITE_ADDRESS', 'Lonak Business Center, Kasarani, Nairobi'));
    define('SITE_CURRENCY', env('SITE_CURRENCY', 'KES'));

    // Relative to SITE_URL
    define('SHOP_URL', SITE_URL . '/shop');

    // Directory on disk that holds the admin panel.
    define('ADMIN_PATH', 'admin_page/');

    // Public URL of the admin panel. The server maps /admin onto ADMIN_PATH.
    // A local development server has no rewrite rules, so the panel is
    // reached through its directory name there.
    define('ADMIN_BASE_URL', IS_LOCAL_DEVELOPMENT
        ? SITE_URL . '/' . rtrim(ADMIN_PATH, '/')
        : SITE_URL . '/admin');

    /* ---------------------------------------------------------------------
     |  Roles
     | ------------------------------------------------------------------ */

    define('ROLE_SUPER_ADMIN', 'super_admin');
    define('ROLE_ADMIN', 'admin');
    define('ROLE_MODERATOR', 'moderator');

    /* ---------------------------------------------------------------------
     |  Application limits
     | ------------------------------------------------------------------ */

    define('ITEMS_PER_PAGE', env_int('ITEMS_PER_PAGE', 20));
    define('MAX_LOGIN_ATTEMPTS', env_int('MAX_LOGIN_ATTEMPTS', 5));
    define('LOGIN_LOCKOUT_SECONDS', env_int('LOGIN_LOCKOUT_SECONDS', 900));
    define('SESSION_TIMEOUT', env_int('SESSION_TIMEOUT', 3600));

    // Bump this whenever ensure_schema() in database.php needs to add a
    // column, a table or an enum value. The current version is recorded in
    // the settings table so the check costs a single query.
    define('SCHEMA_VERSION', env('SCHEMA_VERSION', '2026.10.22.2'));
    define('MAX_FILE_SIZE', env_int('MAX_FILE_SIZE', 5 * 1024 * 1024));
    define('ALLOWED_IMAGE_TYPES', ['jpg', 'jpeg', 'png', 'gif', 'webp', 'jfif', 'webm']);
    define('CURRENCY_SYMBOL', 'KES');

    /* ---------------------------------------------------------------------
     |  Helpers
     | ------------------------------------------------------------------ */

    if (!function_exists('e')) {
        /**
         * Escape a value for safe output in HTML.
         */
        function e($value)
        {
            return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
        }
    }

    if (!function_exists('url')) {
        /**
         * Build an absolute URL for a site-relative path.
         */
        function url($path = '')
        {
            if ($path === '') {
                return SITE_URL;
            }
            if (preg_match('#^https?://#i', $path)) {
                return $path;
            }
            return SITE_URL . '/' . ltrim($path, '/');
        }
    }

    if (!function_exists('asset')) {
        /**
         * Build an absolute URL for a file under /assets.
         */
        function asset($path)
        {
            return url('assets/' . ltrim($path, '/'));
        }
    }

    if (!function_exists('shop_url')) {
        /**
         * Build an absolute URL for a path inside the shop.
         */
        function shop_url($path = '')
        {
            return SHOP_URL . ($path === '' ? '/' : '/' . ltrim($path, '/'));
        }
    }

    if (!function_exists('admin_url')) {
        /**
         * Build an absolute URL for a path inside the admin panel.
         */
        function admin_url($path = '')
        {
            return ADMIN_BASE_URL . ($path === '' ? '/' : '/' . ltrim($path, '/'));
        }
    }

    if (!function_exists('redirect_to')) {
        /**
         * Perform a safe redirect. Only same-site paths are allowed so the
         * helper cannot be abused for open redirects.
         */
        function redirect_to($path, $status = 302)
        {
            $target = $path;
            if (!preg_match('#^https?://#i', $target)) {
                $target = url($target);
            } else {
                $host = parse_url($target, PHP_URL_HOST);
                $allowed = parse_url(SITE_URL, PHP_URL_HOST);
                if ($host !== $allowed) {
                    $target = url('/');
                }
            }
            if (!headers_sent()) {
                header('Location: ' . $target, true, $status);
            }
            exit;
        }
    }

    if (!function_exists('getCartCount')) {
        function getCartCount()
        {
            if (session_status() === PHP_SESSION_NONE) {
                session_start();
            }
            if (!isset($_SESSION['cart']) || empty($_SESSION['cart'])) {
                return 0;
            }
            $total_count = 0;
            foreach ($_SESSION['cart'] as $item) {
                $total_count += (int) ($item['quantity'] ?? 0);
            }
            return $total_count;
        }
    }

    if (!function_exists('getCartTotal')) {
        function getCartTotal()
        {
            if (session_status() === PHP_SESSION_NONE) {
                session_start();
            }
            if (!isset($_SESSION['cart']) || empty($_SESSION['cart'])) {
                return 0;
            }
            $total = 0;
            foreach ($_SESSION['cart'] as $item) {
                $total += (float) ($item['product']['price'] ?? 0) * (int) ($item['quantity'] ?? 0);
            }
            return $total;
        }
    }

    if (!function_exists('product_image_url')) {
        /**
         * Turn a stored image path into a usable absolute URL.
         *
         * Product images are recorded relative to the site root, so they must
         * be resolved against the base URL rather than the current directory.
         */
        function product_image_url($path, $fallback = 'images/placeholder-product.jpg')
        {
            if (empty($path)) {
                return asset($fallback);
            }
            if (preg_match('#^(https?:)?//#i', $path) || strpos($path, 'data:') === 0) {
                return $path;
            }
            return url(ltrim($path, '/'));
        }
    }

    if (!function_exists('getPrimaryProductImage')) {
        function getPrimaryProductImage($conn, $product_id)
        {
            try {
                $query = "SELECT image_url FROM product_images WHERE product_id = ? AND is_primary = 1 LIMIT 1";
                $stmt = $conn->prepare($query);
                $stmt->execute([$product_id]);
                $result = $stmt->fetch(PDO::FETCH_ASSOC);

                if ($result && !empty($result['image_url'])) {
                    return $result['image_url'];
                }

                $query = "SELECT image_url FROM product_images WHERE product_id = ? ORDER BY sort_order ASC LIMIT 1";
                $stmt = $conn->prepare($query);
                $stmt->execute([$product_id]);
                $result = $stmt->fetch(PDO::FETCH_ASSOC);

                return ($result && !empty($result['image_url'])) ? $result['image_url'] : null;
            } catch (PDOException $e) {
                error_log("getPrimaryProductImage error: " . $e->getMessage());
                return null;
            }
        }
    }
}
