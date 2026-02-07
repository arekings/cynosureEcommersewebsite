<?php
// Simulate actual login POST request
error_reporting(E_ALL);
ini_set('display_errors', 1);

echo "<h1>Simulate Login POST Request</h1>";

// Simulate POST data
$_POST['login'] = true;
$_POST['email'] = 'brianarek2030@gmail.com';
$_POST['password'] = 'test123'; // This is likely wrong

echo "<h2>Step 1: Load auth-config.php</h2>";
try {
    include 'auth-config.php';
    echo "<p style='color: green;'>✓ auth-config.php loaded successfully</p>";
} catch (Exception $e) {
    echo "<p style='color: red;'>✗ Error loading auth-config: " . $e->getMessage() . "</p>";
    exit;
}

echo "<h2>Step 2: Check Session State</h2>";
if (isset($_SESSION['user'])) {
    echo "<p style='color: green;'>✓ User is logged in</p>";
    echo "<p>User ID: " . htmlspecialchars($_SESSION['user']['id']) . "</p>";
    echo "<p>User Email: " . htmlspecialchars($_SESSION['user']['email']) . "</p>";
} else {
    echo "<p style='color: orange;'>⚠ User is NOT logged in</p>";
}

if (isset($_SESSION['error'])) {
    echo "<p style='color: red;'>✗ Error message: " . htmlspecialchars($_SESSION['error']) . "</p>";
}

if (isset($_SESSION['success'])) {
    echo "<p style='color: green;'>✓ Success message: " . htmlspecialchars($_SESSION['success']) . "</p>";
}

echo "<h2>Step 3: Test with correct password</h2>";
// First, let's get the user's actual password hash
require 'database.php';
$db = new Database();
$conn = $db->getConnection();

$stmt = $conn->prepare("SELECT * FROM users WHERE email = :email");
$stmt->bindParam(':email', $_POST['email']);
$stmt->execute();
$user = $stmt->fetch(PDO::FETCH_ASSOC);

if ($user) {
    echo "<p>User found: " . htmlspecialchars($user['email']) . "</p>";
    echo "<p>Password hash: " . htmlspecialchars(substr($user['password'], 0, 50)) . "...</p>";
    
    // Test with various passwords
    $test_passwords = ['test123', 'password', '123456', 'admin', 'user'];
    
    echo "<h3>Testing common passwords:</h3>";
    foreach ($test_passwords as $pwd) {
        if (password_verify($pwd, $user['password'])) {
            echo "<p style='color: green;'>✓ Password '" . htmlspecialchars($pwd) . "' is CORRECT!</p>";
        } else {
            echo "<p style='color: red;'>✗ Password '" . htmlspecialchars($pwd) . "' is incorrect</p>";
        }
    }
} else {
    echo "<p style='color: red;'>✗ User not found</p>";
}

echo "<h2>Step 4: Check if redirect would happen</h2>";
echo "<p>If login was successful, the code would redirect to: " . htmlspecialchars(SITE_URL . '/index.php') . "</p>";
echo "<p>If login failed, the code would redirect to: " . htmlspecialchars(SITE_URL . '/login.php') . "</p>";

echo "<h2>Recommendations</h2>";
echo "<ul>";
echo "<li>The blank page issue is likely caused by:</li>";
echo "<li>1. The redirect is happening but the target page (index.php) has an error</li>";
echo "<li>2. The session is not being set correctly</li>";
echo "<li>3. There's a PHP fatal error that's not being displayed</li>";
echo "<li>4. The output buffer is causing issues with the redirect</li>";
echo "</ul>";

echo "<h2>Next Steps</h2>";
echo "<ol>";
echo "<li>Check the PHP error log for any errors</li>";
echo "<li>Try accessing index.php directly to see if it loads</li>";
echo "<li>Check if the session is being saved correctly</li>";
echo "<li>Verify the password is correct for the user</li>";
echo "</ol>";
?>
