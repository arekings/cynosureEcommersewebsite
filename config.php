<?php
// Enable error reporting for debugging
error_reporting(E_ALL);
ini_set('display_errors', 1);

if (!defined('DB_HOST')) {
    define('DB_HOST', 'localhost');
    define('DB_NAME', 'cynosure_market');
    define('DB_USER', 'cynosure_Admin');
    define('DB_PASS', 'Cynosure@2030');

    define('SITE_NAME', 'Cynosure Market');
    define('SITE_URL', 'https://cynosureventures.co.ke/admin');
    define('ADMIN_PATH', 'admin_page/');
    define('ADMIN_BASE_URL', SITE_URL . '/admin_page/');

    define('ROLE_SUPER_ADMIN', 'super_admin');
    define('ROLE_ADMIN', 'admin');
    define('ROLE_MODERATOR', 'moderator');

    define('ITEMS_PER_PAGE', 20);
    define('MAX_LOGIN_ATTEMPTS', 5);
    define('SESSION_TIMEOUT', 3600);

    define('MAX_FILE_SIZE', 5 * 1024 * 1024);
    define('ALLOWED_IMAGE_TYPES', ['jpg', 'jpeg', 'png', 'gif', 'webp']);
}

if (!function_exists('getCartCount')) {
    function getCartCount() {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        if (!isset($_SESSION['cart']) || empty($_SESSION['cart'])) {
            return 0;
        }

        $total_count = 0;
        foreach ($_SESSION['cart'] as $item) {
            $total_count += $item['quantity'];
        }
        return $total_count;
    }
}

if (!function_exists('getCartTotal')) {
    function getCartTotal() {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        if (!isset($_SESSION['cart']) || empty($_SESSION['cart'])) {
            return 0;
        }

        $total = 0;
        foreach ($_SESSION['cart'] as $item) {
            $total += $item['product']['price'] * $item['quantity'];
        }
        return $total;
    }
}

if (!isset($categories)) {
    $categories = ['all' => 'All Categories'];
}

if (!isset($products)) {
    $products = [];
}

if (!function_exists('getPrimaryProductImage')) {
    function getPrimaryProductImage($conn, $product_id) {
        $query = "SELECT image_url FROM product_images WHERE product_id = ? AND is_primary = 1 LIMIT 1";
        $stmt = $conn->prepare($query);
        $stmt->execute([$product_id]);
        $result = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($result) {
            return $result['image_url'];
        }

        $query = "SELECT image_url FROM product_images WHERE product_id = ? ORDER BY sort_order ASC LIMIT 1";
        $stmt = $conn->prepare($query);
        $stmt->execute([$product_id]);
        $result = $stmt->fetch(PDO::FETCH_ASSOC);

        return $result ? $result['image_url'] : null;
    }
}

if (!isset($database_initialized) && class_exists('Database')) {
    $database_initialized = true;

    try {
        $database = new Database();
        $conn = $database->getConnection();

        $categories_result = getCategories($conn);
        foreach ($categories_result as $category) {
            $slug = $category['slug'] ?? $category['id'];
            $categories[$slug] = $category['name'];
        }

        $products_result = getProducts($conn);

        foreach ($products_result as $product) {
            $product_image = getPrimaryProductImage($conn, $product['id']);

            $products[$product['id']] = [
                'id' => $product['id'],
                'name' => $product['name'],
                'category' => $product['category_name'],
                'description' => $product['description'],
                'price' => floatval($product['price']),
                'image' => $product_image,
                'in_stock' => (bool)$product['in_stock'],
                'stock_quantity' => $product['stock_quantity']
            ];
        }
    } catch (Exception $e) {
        error_log("Config initialization error: " . $e->getMessage());
    }
}
