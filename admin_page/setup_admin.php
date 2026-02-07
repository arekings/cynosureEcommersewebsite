<?php
/**
 * Quick Admin Setup Script
 * This script ensures the admin user exists with a known password
 */

$base_dir = dirname(__DIR__);
include $base_dir . '/config.php';
include $base_dir . '/database.php';

$database = new Database();
$conn = $database->getConnection();

// Default admin credentials
$default_username = 'admin';
$default_password = 'admin123';
$default_email = 'admin@cynosuremarket.com';

// Check if admin exists
$query = "SELECT id, username FROM admins WHERE username = :username";
$stmt = $conn->prepare($query);
$stmt->bindParam(':username', $default_username);
$stmt->execute();

if ($stmt->rowCount() > 0) {
    // Admin exists, update password
    $admin = $stmt->fetch(PDO::FETCH_ASSOC);
    $password_hash = password_hash($default_password, PASSWORD_DEFAULT);
    
    $update_query = "UPDATE admins SET password = :password, email = :email WHERE id = :id";
    $update_stmt = $conn->prepare($update_query);
    $update_stmt->bindParam(':password', $password_hash);
    $update_stmt->bindParam(':email', $default_email);
    $update_stmt->bindParam(':id', $admin['id']);
    $update_stmt->execute();
    
    echo "✓ Admin user '$default_username' already exists. Password has been reset to '$default_password'.\n";
} else {
    // Admin doesn't exist, create it
    $password_hash = password_hash($default_password, PASSWORD_DEFAULT);
    
    $insert_query = "INSERT INTO admins (username, email, password, role, is_active) 
                     VALUES (:username, :email, :password, 'super_admin', 1)";
    $insert_stmt = $conn->prepare($insert_query);
    $insert_stmt->bindParam(':username', $default_username);
    $insert_stmt->bindParam(':email', $default_email);
    $insert_stmt->bindParam(':password', $password_hash);
    $insert_stmt->execute();
    
    echo "✓ Admin user '$default_username' has been created successfully.\n";
}

echo "\n";
echo "========================================\n";
echo "ADMIN LOGIN CREDENTIALS\n";
echo "========================================\n";
echo "Username: $default_username\n";
echo "Password: $default_password\n";
echo "========================================\n";
echo "\n";
echo "You can now login at: admin_page/login.php\n";
echo "\n";
echo "IMPORTANT: Change this password after your first login!\n";
