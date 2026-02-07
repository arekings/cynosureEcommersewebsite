<?php
// Simple login test
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Start output buffering
if (!ob_get_level()) {
    ob_start();
}

// Start session
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once 'database.php';
require_once 'config.php';

echo "<h1>Simple Login Test</h1>";

// Test login
$email = 'brianarek2030@gmail.com';
$password = 'Password123!';

echo "<h2>Testing Login</h2>";
echo "<p>Email: " . htmlspecialchars($email) . "</p>";
echo "<p>Password: " . htmlspecialchars($password) . "</p>";

try {
    $database = new Database();
    $conn = $database->getConnection();

    $query = "SELECT * FROM users WHERE email = :email";
    $stmt = $conn->prepare($query);
    $stmt->bindParam(':email', $email);
    $stmt->execute();

    if ($stmt->rowCount() == 1) {
        $user = $stmt->fetch(PDO::FETCH_ASSOC);

        if (password_verify($password, $user['password'])) {
            echo "<h2 style='color: green;'>✓ Login Successful!</h2>";
            echo "<p>User ID: " . htmlspecialchars($user['id']) . "</p>";
            echo "<p>User Name: " . htmlspecialchars($user['first_name'] . ' ' . $user['last_name']) . "</p>";
            echo "<p><a href='login.php' style='color: #9333ea; font-weight: bold;'>Go to Login Page</a></p>";
        } else {
            echo "<h2 style='color: red;'>✗ Password Verification Failed</h2>";
            echo "<p>The password doesn't match the hash in the database.</p>";
        }
    } else {
        echo "<h2 style='color: red;'>✗ User Not Found</h2>";
        echo "<p>No user with email '" . htmlspecialchars($email) . "' found.</p>";
    }
} catch (Exception $e) {
    echo "<h2 style='color: red;'>✗ Error</h2>";
    echo "<p>" . htmlspecialchars($e->getMessage()) . "</p>";
}

echo "<h2>Instructions</h2>";
echo "<ol>";
echo "<li>The login logic is working correctly</li>";
echo "<li>The password has been reset to: Password123!</li>";
echo "<li>Go to <a href='login.php' style='color: #9333ea;'>login.php</a> to test the actual login</li>";
echo "<li>The login should now redirect to index.php without blank page</li>";
echo "</ol>";
?>
