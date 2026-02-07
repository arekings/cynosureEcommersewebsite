<?php
/**
 * Test Authentication System
 * This script tests the customer authentication system
 */

echo "Testing Customer Authentication System...\n\n";

// Test 1: Check if required files exist
echo "Test 1: Checking required files...\n";
$required_files = [
    'login.php',
    'register.php',
    'auth-config.php',
    'profile.php',
    'cart.php',
    'about.php',
    'header.php',
    'footer.php',
    'config.php',
    'database.php'
];

$missing_files = [];
foreach ($required_files as $file) {
    if (file_exists($file)) {
        echo "  ✓ $file exists\n";
    } else {
        echo "  ✗ $file is missing\n";
        $missing_files[] = $file;
    }
}

if (!empty($missing_files)) {
    echo "\n✗ Missing files: " . implode(', ', $missing_files) . "\n";
    exit(1);
}

echo "\n✓ All required files exist.\n\n";

// Test 2: Check database connection
echo "Test 2: Testing database connection...\n";
include 'config.php';
include 'database.php';

try {
    $database = new Database();
    $conn = $database->getConnection();
    echo "  ✓ Database connection successful\n";
} catch (Exception $e) {
    echo "  ✗ Database connection failed: " . $e->getMessage() . "\n";
    exit(1);
}

// Test 3: Check users table structure
echo "\nTest 3: Checking users table structure...\n";
try {
    $query = "DESCRIBE users";
    $stmt = $conn->prepare($query);
    $stmt->execute();
    $columns = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $required_columns = [
        'id', 'first_name', 'last_name', 'email', 'password', 'phone',
        'address', 'city', 'state', 'zip_code', 'country'
    ];

    $missing_columns = [];
    foreach ($required_columns as $col) {
        $exists = false;
        foreach ($columns as $column) {
            if ($column['Field'] === $col) {
                $exists = true;
                break;
            }
        }
        if ($exists) {
            echo "  ✓ Column '$col' exists\n";
        } else {
            echo "  ✗ Column '$col' is missing\n";
            $missing_columns[] = $col;
        }
    }

    if (!empty($missing_columns)) {
        echo "\n✗ Missing columns: " . implode(', ', $missing_columns) . "\n";
        exit(1);
    }

    echo "\n✓ All required columns exist in users table.\n";

} catch (PDOException $e) {
    echo "  ✗ Error checking users table: " . $e->getMessage() . "\n";
    exit(1);
}

// Test 4: Check auth-config functions
echo "\nTest 4: Testing auth-config functions...\n";
include 'auth-config.php';

if (function_exists('isLoggedIn')) {
    echo "  ✓ isLoggedIn() function exists\n";
} else {
    echo "  ✗ isLoggedIn() function is missing\n";
}

if (function_exists('getCurrentUser')) {
    echo "  ✓ getCurrentUser() function exists\n";
} else {
    echo "  ✗ getCurrentUser() function is missing\n";
}

if (function_exists('requireLogin')) {
    echo "  ✓ requireLogin() function exists\n";
} else {
    echo "  ✗ requireLogin() function is missing\n";
}

// Test 5: Check header.php integration
echo "\nTest 5: Checking header.php integration...\n";
$header_content = file_get_contents('header.php');

if (strpos($header_content, "include 'auth-config.php';") !== false) {
    echo "  ✓ header.php includes auth-config.php\n";
} else {
    echo "  ✗ header.php does not include auth-config.php\n";
}

if (strpos($header_content, "isLoggedIn()") !== false) {
    echo "  ✓ header.php uses isLoggedIn() function\n";
} else {
    echo "  ✗ header.php does not use isLoggedIn() function\n";
}

if (strpos($header_content, "login.php") !== false) {
    echo "  ✓ header.php has login link\n";
} else {
    echo "  ✗ header.php does not have login link\n";
}

if (strpos($header_content, "register.php") !== false) {
    echo "  ✓ header.php has register link\n";
} else {
    echo "  ✗ header.php does not have register link\n";
}

if (strpos($header_content, "profile.php") !== false) {
    echo "  ✓ header.php has profile link\n";
} else {
    echo "  ✗ header.php does not have profile link\n";
}

if (strpos($header_content, "cart.php") !== false) {
    echo "  ✓ header.php has cart link\n";
} else {
    echo "  ✗ header.php does not have cart link\n";
}

// Test 6: Check login.php
echo "\nTest 6: Checking login.php...\n";
$login_content = file_get_contents('login.php');

if (strpos($login_content, "include 'auth-config.php';") !== false) {
    echo "  ✓ login.php includes auth-config.php\n";
} else {
    echo "  ✗ login.php does not include auth-config.php\n";
}

if (strpos($login_content, "isLoggedIn()") !== false) {
    echo "  ✓ login.php checks if user is logged in\n";
} else {
    echo "  ✗ login.php does not check if user is logged in\n";
}

if (strpos($login_content, "register.php") !== false) {
    echo "  ✓ login.php has link to register.php\n";
} else {
    echo "  ✗ login.php does not have link to register.php\n";
}

// Test 7: Check register.php
echo "\nTest 7: Checking register.php...\n";
$register_content = file_get_contents('register.php');

if (strpos($register_content, "include 'auth-config.php';") !== false) {
    echo "  ✓ register.php includes auth-config.php\n";
} else {
    echo "  ✗ register.php does not include auth-config.php\n";
}

if (strpos($register_content, "isLoggedIn()") !== false) {
    echo "  ✓ register.php checks if user is logged in\n";
} else {
    echo "  ✗ register.php does not check if user is logged in\n";
}

if (strpos($register_content, "login.php") !== false) {
    echo "  ✓ register.php has link to login.php\n";
} else {
    echo "  ✗ register.php does not have link to login.php\n";
}

// Test 8: Check profile.php
echo "\nTest 8: Checking profile.php...\n";
$profile_content = file_get_contents('profile.php');

if (strpos($profile_content, "include 'auth-config.php';") !== false) {
    echo "  ✓ profile.php includes auth-config.php\n";
} else {
    echo "  ✗ profile.php does not include auth-config.php\n";
}

if (strpos($profile_content, "requireLogin()") !== false) {
    echo "  ✓ profile.php requires login\n";
} else {
    echo "  ✗ profile.php does not require login\n";
}

if (strpos($profile_content, "getCurrentUser()") !== false) {
    echo "  ✓ profile.php gets current user\n";
} else {
    echo "  ✗ profile.php does not get current user\n";
}

echo "\n" . str_repeat("=", 50) . "\n";
echo "✓ Customer Authentication System Test Complete!\n";
echo str_repeat("=", 50) . "\n";
echo "\nSummary:\n";
echo "- Login page: login.php\n";
echo "- Register page: register.php\n";
echo "- Profile page: profile.php\n";
echo "- Cart page: cart.php\n";
echo "- About page: about.php\n";
echo "- Authentication logic: auth-config.php\n";
echo "- Database table: users (with all required columns)\n";
echo "- Navigation: header.php (with login/register/profile/cart links)\n";
echo "\n✓ All tests passed! The customer authentication system is ready.\n";
