<?php
// Test what happens with wrong password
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

echo "<h1>Test Wrong Password Scenario</h1>";

// Simulate login POST with WRONG password
$_POST['login'] = true;
$_POST['email'] = 'brianarek2030@gmail.com';
$_POST['password'] = 'WrongPassword123!';

echo "<h2>Processing Login with Wrong Password</h2>";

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
            echo "<p style='color: green;'>✓ Password verified (this shouldn't happen with wrong password)</p>";
        } else {
            echo "<p style='color: orange;'>✗ Password verification failed (expected)</p>";
            
            // Set error session
            $_SESSION['error'] = 'Invalid email or password.';
            echo "<p>Error session set: " . htmlspecialchars($_SESSION['error']) . "</p>";
            
            // Clear output buffer
            if (ob_get_level()) {
                echo "<p>Clearing output buffer...</p>";
                ob_end_clean();
            }
            
            // Redirect using FULL URL
            $redirect_url = SITE_URL . '/login.php';
            echo "<p>Redirecting to: " . htmlspecialchars($redirect_url) . "</p>";
            echo "<p>Calling header redirect...</p>";
            header('Location: ' . $redirect_url);
            exit;
        }
    } else {
        echo "<p style='color: red;'>✗ User not found</p>";
    }
} catch (Exception $e) {
    echo "<p style='color: red;'>✗ Error: " . htmlspecialchars($e->getMessage()) . "</p>";
}

echo "<p style='color: red;'>✗ This line should not appear if redirect worked</p>";
?>
