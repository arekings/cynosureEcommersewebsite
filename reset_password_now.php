<?php
// Quick password reset script
require 'database.php';
$db = new Database();
$conn = $db->getConnection();

$email = 'brianarek2030@gmail.com';
$new_password = 'Password123!';
$password_hash = password_hash($new_password, PASSWORD_DEFAULT);

$stmt = $conn->prepare("UPDATE users SET password = ? WHERE email = ?");
$stmt->execute([$password_hash, $email]);

echo "Password reset successfully!\n";
echo "Email: " . $email . "\n";
echo "New Password: " . $new_password . "\n";
echo "\nYou can now login at: login-fixed.php\n";
?>
