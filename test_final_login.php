<?php
// Final login test with full URL redirects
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

echo "<h1>Final Login Test - Full URL Redirects</h1>";

// Simulate login POST
$_POST['login'] = true;
$_POST['email'] = 'brianarek2030@gmail.com';
$_POST['password'] = 'Password123!';

echo "<h2>Test Configuration</h2>";
echo "<p>SITE_URL: " . htmlspecialchars(SITE_URL) . "</p>";
echo "<p>Full redirect URL: " . htmlspecialchars(SITE_URL . '/index.php') . "</p>";

echo "<h2>Processing Login</h2>";

$email = trim($_POST['email']);
$password = $_POST['password'];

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
            echo "<p style='color: green;'>✓ Password verified successfully</p>";
            
            // Set session
            $_SESSION['user'] = $user;
            $_SESSION['success'] = 'Login successful! Welcome back.';
            
            echo "<p>Session set for user ID: " . $user['id'] . "</p>";
            
            // Clear output buffer
            if (ob_get_level()) {
                echo "<p>Clearing output buffer...</p>";
                ob_end_clean();
            }
            
            // Redirect using FULL URL
            $redirect_url = SITE_URL . '/index.php';
            echo "<p>Redirecting to: " . htmlspecialchars($redirect_url) . "</p>";
            echo "<p>Calling header redirect...</p>";
            header('Location: ' . $redirect_url);
            exit;
        } else {
            echo "<p style='color: red;'>✗ Password verification failed</p>";
        }
    } else {
        echo "<p style='color: red;'>✗ User not found</p>";
    }
} catch (Exception $e) {
    echo "<p style='color: red;'>✗ Error: " . htmlspecialchars($e->getMessage()) . "</p>";
}

echo "<p style='color: red;'>✗ This line should not appear if redirect worked</p>";
?>
