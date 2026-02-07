<?php
// Test login redirect with detailed logging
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

echo "<h1>Test Login Redirect with Logging</h1>";

// Simulate login POST
$_POST['login'] = true;
$_POST['email'] = 'brianarek2030@gmail.com';
$_POST['password'] = 'Password123!';

echo "<h2>Step 1: Before Login Processing</h2>";
echo "<p>Session status: " . (isset($_SESSION['user']) ? 'Logged in' : 'Not logged in') . "</p>";
echo "<p>Output buffer level: " . ob_get_level() . "</p>";

echo "<h2>Step 2: Processing Login</h2>";

$email = trim($_POST['email']);
$password = $_POST['password'];

try {
    $database = new Database();
    $conn = $database->getConnection();

    $query = "SELECT * FROM users WHERE email = :email";
    $stmt = $conn->prepare($query);
    $stmt->bindParam(':email', $email);
    $stmt->execute();

    echo "<p>Query executed, row count: " . $stmt->rowCount() . "</p>";

    if ($stmt->rowCount() == 1) {
        $user = $stmt->fetch(PDO::FETCH_ASSOC);
        echo "<p>User found: " . htmlspecialchars($user['email']) . "</p>";

        if (password_verify($password, $user['password'])) {
            echo "<p style='color: green;'>✓ Password verified successfully</p>";
            
            // Set session
            $_SESSION['user'] = $user;
            $_SESSION['success'] = 'Login successful! Welcome back.';
            
            echo "<p>Session set for user ID: " . $user['id'] . "</p>";
            echo "<p>Session data: " . print_r($_SESSION['user'], true) . "</p>";
            
            // Check redirect URL
            $redirect = SITE_URL . '/index.php';
            echo "<p>Redirect URL: " . htmlspecialchars($redirect) . "</p>";
            echo "<p>SITE_URL: " . htmlspecialchars(SITE_URL) . "</p>";
            
            // Clear output buffer
            if (ob_get_level()) {
                echo "<p>Clearing output buffer...</p>";
                ob_end_clean();
            }
            
            echo "<p>Calling header redirect...</p>";
            header('Location: ' . $redirect);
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
