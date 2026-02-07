<?php
/**
 * Test Login and Register Pages
 * This script tests if the login and register pages are accessible
 */

echo "Testing Login and Register Pages...\n\n";

// Test 1: Check if files exist
echo "Test 1: Checking if files exist...\n";
$files = ['login.php', 'register.php', 'auth-config.php', 'config.php'];

foreach ($files as $file) {
    if (file_exists($file)) {
        echo "  ✓ $file exists\n";
    } else {
        echo "  ✗ $file does not exist\n";
    }
}

// Test 2: Check SITE_URL
echo "\nTest 2: Checking SITE_URL...\n";
include 'config.php';
echo "  SITE_URL: " . SITE_URL . "\n";
echo "  Expected URL for login: " . SITE_URL . "/login.php\n";
echo "  Expected URL for register: " . SITE_URL . "/register.php\n";

// Test 3: Check if auth-config functions are defined
echo "\nTest 3: Checking auth-config functions...\n";
include 'auth-config.php';

if (function_exists('isLoggedIn')) {
    echo "  ✓ isLoggedIn() function is defined\n";
} else {
    echo "  ✗ isLoggedIn() function is NOT defined\n";
}

if (function_exists('getCurrentUser')) {
    echo "  ✓ getCurrentUser() function is defined\n";
} else {
    echo "  ✗ getCurrentUser() function is NOT defined\n";
}

if (function_exists('requireLogin')) {
    echo "  ✓ requireLogin() function is defined\n";
} else {
    echo "  ✗ requireLogin() function is NOT defined\n";
}

// Test 4: Check database connection
echo "\nTest 4: Checking database connection...\n";
try {
    $database = new Database();
    $conn = $database->getConnection();
    echo "  ✓ Database connection successful\n";
} catch (Exception $e) {
    echo "  ✗ Database connection failed: " . $e->getMessage() . "\n";
}

// Test 5: Check users table
echo "\nTest 5: Checking users table...\n";
try {
    $query = "SELECT COUNT(*) FROM users";
    $stmt = $conn->prepare($query);
    $stmt->execute();
    $count = $stmt->fetchColumn();
    echo "  ✓ Users table exists with $count user(s)\n";
} catch (PDOException $e) {
    echo "  ✗ Error checking users table: " . $e->getMessage() . "\n";
}

echo "\n" . str_repeat("=", 60) . "\n";
echo "Test Complete!\n";
echo str_repeat("=", 60) . "\n";
echo "\nTo test the login and register pages, open these URLs in your browser:\n";
echo "  Login: " . SITE_URL . "/login.php\n";
echo "  Register: " . SITE_URL . "/register.php\n";
echo "\nIf you see 'Not Found' errors, make sure you're accessing the correct URL.\n";
echo "The files are located in: " . __DIR__ . "\n";
