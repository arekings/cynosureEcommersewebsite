<?php
// Test user password and create a test user if needed
error_reporting(E_ALL);
ini_set('display_errors', 1);

echo "<h1>User Password Test & Reset</h1>";

require 'database.php';
$db = new Database();
$conn = $db->getConnection();

// Get existing user
$stmt = $conn->prepare("SELECT * FROM users WHERE email = :email");
$email = 'brianarek2030@gmail.com';
$stmt->bindParam(':email', $email);
$stmt->execute();
$user = $stmt->fetch(PDO::FETCH_ASSOC);

if ($user) {
    echo "<h2>Existing User Found</h2>";
    echo "<p><strong>Email:</strong> " . htmlspecialchars($user['email']) . "</p>";
    echo "<p><strong>Name:</strong> " . htmlspecialchars($user['first_name'] . ' ' . $user['last_name']) . "</p>";
    echo "<p><strong>ID:</strong> " . htmlspecialchars($user['id']) . "</p>";
    echo "<p><strong>Status:</strong> " . htmlspecialchars($user['status']) . "</p>";
    
    // Test common passwords
    echo "<h2>Testing Common Passwords</h2>";
    $test_passwords = ['password', '123456', 'admin', 'user', 'test123', 'Password123!', 'Admin123!'];
    
    $found = false;
    foreach ($test_passwords as $pwd) {
        if (password_verify($pwd, $user['password'])) {
            echo "<p style='color: green; font-weight: bold;'>✓ CORRECT PASSWORD: '" . htmlspecialchars($pwd) . "'</p>";
            $found = true;
        }
    }
    
    if (!$found) {
        echo "<p style='color: orange;'>⚠ None of the common passwords match. You need to reset the password.</p>";
    }
    
    // Option to reset password
    echo "<h2>Reset Password</h2>";
    echo "<p>If you don't know the password, you can reset it to a known value:</p>";
    
    $new_password = 'Password123!';
    $new_hash = password_hash($new_password, PASSWORD_DEFAULT);
    
    echo "<form method='POST'>";
    echo "<input type='hidden' name='reset_password' value='1'>";
    echo "<input type='hidden' name='user_id' value='" . $user['id'] . "'>";
    echo "<p><strong>New Password:</strong> " . htmlspecialchars($new_password) . "</p>";
    echo "<button type='submit' style='padding: 10px 20px; background: #9333ea; color: white; border: none; border-radius: 5px; cursor: pointer;'>Reset Password</button>";
    echo "</form>";
    
    // Handle password reset
    if (isset($_POST['reset_password']) && isset($_POST['user_id'])) {
        $user_id = $_POST['user_id'];
        $update_stmt = $conn->prepare("UPDATE users SET password = :password WHERE id = :id");
        $update_stmt->bindParam(':password', $new_hash);
        $update_stmt->bindParam(':id', $user_id);
        
        if ($update_stmt->execute()) {
            echo "<p style='color: green; font-weight: bold; margin-top: 20px;'>✓ Password reset successfully!</p>";
            echo "<p>You can now login with:</p>";
            echo "<p><strong>Email:</strong> " . htmlspecialchars($email) . "</p>";
            echo "<p><strong>Password:</strong> " . htmlspecialchars($new_password) . "</p>";
            echo "<p><a href='login-fixed.php' style='color: #9333ea; font-weight: bold;'>Go to Login Page</a></p>";
        } else {
            echo "<p style='color: red;'>✗ Failed to reset password</p>";
        }
    }
} else {
    echo "<h2>No User Found</h2>";
    echo "<p>No user with email '" . htmlspecialchars($email) . "' found in the database.</p>";
    
    // Option to create a test user
    echo "<h2>Create Test User</h2>";
    echo "<form method='POST'>";
    echo "<input type='hidden' name='create_user' value='1'>";
    echo "<p><strong>Email:</strong> " . htmlspecialchars($email) . "</p>";
    echo "<p><strong>Password:</strong> Password123!</p>";
    echo "<p><strong>Name:</strong> Test User</p>";
    echo "<button type='submit' style='padding: 10px 20px; background: #9333ea; color: white; border: none; border-radius: 5px; cursor: pointer;'>Create Test User</button>";
    echo "</form>";
    
    // Handle user creation
    if (isset($_POST['create_user'])) {
        $password_hash = password_hash('Password123!', PASSWORD_DEFAULT);
        $insert_stmt = $conn->prepare("INSERT INTO users (email, password, first_name, last_name, status) VALUES (:email, :password, :first_name, :last_name, :status)");
        $insert_stmt->bindParam(':email', $email);
        $insert_stmt->bindParam(':password', $password_hash);
        $insert_stmt->bindValue(':first_name', 'Test');
        $insert_stmt->bindValue(':last_name', 'User');
        $insert_stmt->bindValue(':status', 'active');
        
        if ($insert_stmt->execute()) {
            echo "<p style='color: green; font-weight: bold; margin-top: 20px;'>✓ Test user created successfully!</p>";
            echo "<p>You can now login with:</p>";
            echo "<p><strong>Email:</strong> " . htmlspecialchars($email) . "</p>";
            echo "<p><strong>Password:</strong> Password123!</p>";
            echo "<p><a href='login-fixed.php' style='color: #9333ea; font-weight: bold;'>Go to Login Page</a></p>";
        } else {
            echo "<p style='color: red;'>✗ Failed to create test user</p>";
        }
    }
}

echo "<h2>Instructions</h2>";
echo "<ol>";
echo "<li>Test the existing password by trying common passwords</li>";
echo "<li>If none work, reset the password to 'Password123!'</li>";
echo "<li>Then go to <a href='login-fixed.php' style='color: #9333ea;'>login-fixed.php</a> to test the login</li>";
echo "<li>The new login page should work without blank page issues</li>";
echo "</ol>";
?>
