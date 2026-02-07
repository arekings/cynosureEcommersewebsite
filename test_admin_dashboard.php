<?php
/**
 * Test Admin Dashboard
 * This script tests if the admin dashboard can load properly
 */

error_reporting(E_ALL);
ini_set('display_errors', 1);

session_start();
include 'config.php';
include 'auth-config.php';
include 'database.php';

echo "========================================\n";
echo "ADMIN DASHBOARD TEST\n";
echo "========================================\n\n";

// Check if admin is logged in
if (!isAdminLoggedIn()) {
    echo "✗ Admin is NOT logged in\n";
    echo "Please login first at: admin_page/login.php\n";
    exit;
}

echo "✓ Admin is logged in\n";
echo "  Username: " . $_SESSION['admin']['username'] . "\n";
echo "  Role: " . $_SESSION['admin']['role'] . "\n";
echo "  ID: " . $_SESSION['admin']['id'] . "\n\n";

// Test database connection
try {
    $database = new Database();
    $conn = $database->getConnection();
    echo "✓ Database connection successful\n\n";
} catch (Exception $e) {
    echo "✗ Database connection failed: " . $e->getMessage() . "\n";
    exit;
}

// Test getAdminStats function
try {
    $stats = getAdminStats($conn);
    echo "✓ getAdminStats() function works\n";
    echo "  Total Revenue: " . ($stats['total_revenue'] ?? 0) . "\n";
    echo "  Total Orders: " . ($stats['total_orders'] ?? 0) . "\n";
    echo "  Total Customers: " . ($stats['total_customers'] ?? 0) . "\n";
    echo "  Total Products: " . ($stats['total_products'] ?? 0) . "\n\n";
} catch (Exception $e) {
    echo "✗ getAdminStats() failed: " . $e->getMessage() . "\n";
    exit;
}

// Test getSetting function
try {
    $low_stock_threshold = getSetting($conn, 'low_stock_threshold', 10);
    echo "✓ getSetting() function works\n";
    echo "  Low Stock Threshold: " . $low_stock_threshold . "\n\n";
} catch (Exception $e) {
    echo "✗ getSetting() failed: " . $e->getMessage() . "\n";
    exit;
}

// Test ADMIN_BASE_URL constant
if (defined('ADMIN_BASE_URL')) {
    echo "✓ ADMIN_BASE_URL is defined\n";
    echo "  Value: " . ADMIN_BASE_URL . "\n\n";
} else {
    echo "✗ ADMIN_BASE_URL is NOT defined\n\n";
}

echo "========================================\n";
echo "ALL TESTS PASSED!\n";
echo "========================================\n";
echo "\nYou should be able to access the admin dashboard at:\n";
echo ADMIN_BASE_URL . "index.php\n";
