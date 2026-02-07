<?php
// Simple admin account creation script
include 'config.php';
include 'database.php';

echo "<!DOCTYPE html>
<html lang='en'>
<head>
    <meta charset='UTF-8'>
    <meta name='viewport' content='width=device-width, initial-scale=1.0'>
    <title>Create Admin Account</title>
    <style>
        body { font-family: Arial, sans-serif; max-width: 800px; margin: 50px auto; padding: 20px; }
        .success { background: #d4edda; border: 1px solid #c3e6cb; color: #155724; padding: 15px; border-radius: 5px; margin: 10px 0; }
        .error { background: #f8d7da; border: 1px solid #f5c6cb; color: #721c24; padding: 15px; border-radius: 5px; margin: 10px 0; }
        .info { background: #d1ecf1; border: 1px solid #bee5eb; color: #0c5460; padding: 15px; border-radius: 5px; margin: 10px 0; }
        code { background: #f4f4f4; padding: 2px 6px; border-radius: 3px; font-family: monospace; }
        .btn { display: inline-block; padding: 10px 20px; background: #007bff; color: white; text-decoration: none; border-radius:5px; margin: 10px 5px 10px 0; }
        .btn:hover { background: #0056b3; }
    </style>
</head>
<body>
    <h1>Create Admin Account</h1>";

try {
    $database = new Database();
    $conn = $database->getConnection();
    
    echo "<div class='info'><strong>Database connection successful!</strong></div>";
    
    // Create admins table
    $sql = "CREATE TABLE IF NOT EXISTS `admins` (
      `id` INT AUTO_INCREMENT PRIMARY KEY,
      `username` VARCHAR(100) NOT NULL UNIQUE,
      `email` VARCHAR(255) NOT NULL UNIQUE,
      `password` VARCHAR(255) NOT NULL,
      `role` ENUM('super_admin', 'admin', 'moderator') NOT NULL DEFAULT 'admin',
      `is_active` TINYINT(1) NOT NULL DEFAULT 1,
      `last_login` DATETIME NULL,
      `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
      `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
      INDEX `idx_username` (`username`),
      INDEX `idx_email` (`email`),
      INDEX `idx_is_active` (`is_active`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";
    
    $conn->exec($sql);
    echo "<div class='success'>✅ Created <code>admins</code> table</div>";
    
    // Create admin_permissions table
    $sql = "CREATE TABLE IF NOT EXISTS `admin_permissions` (
      `id` INT AUTO_INCREMENT PRIMARY KEY,
      `admin_id` INT NOT NULL,
      `permission` VARCHAR(100) NOT NULL,
      `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
      FOREIGN KEY (`admin_id`) REFERENCES `admins`(`id`) ON DELETE CASCADE,
      UNIQUE KEY `unique_admin_permission` (`admin_id`, `permission`),
      INDEX `idx_admin_id` (`admin_id`),
      INDEX `idx_permission` (`permission`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";
    
    $conn->exec($sql);
    echo "<div class='success'>✅ Created <code>admin_permissions</code> table</div>";
    
    // Create admin_logs table
    $sql = "CREATE TABLE IF NOT EXISTS `admin_logs` (
      `id` INT AUTO_INCREMENT PRIMARY KEY,
      `admin_id` INT NULL,
      `action` VARCHAR(100) NOT NULL,
      `description` TEXT NULL,
      `ip_address` VARCHAR(45) NULL,
      `user_agent` VARCHAR(500) NULL,
      `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
      FOREIGN KEY (`admin_id`) REFERENCES `admins`(`id`) ON DELETE SET NULL,
      INDEX `idx_admin_id` (`admin_id`),
      INDEX `idx_action` (`action`),
      INDEX `idx_created_at` (`created_at`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";
    
    $conn->exec($sql);
    echo "<div class='success'>✅ Created <code>admin_logs</code> table</div>";
    
    // Check if admin account already exists
    $stmt = $conn->prepare("SELECT id FROM admins WHERE username = 'admin'");
    $stmt->execute();
    $existing = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($existing) {
        // Update existing admin password
        $new_password = password_hash('admin123', PASSWORD_DEFAULT);
        $stmt = $conn->prepare("UPDATE admins SET password = ? WHERE username = 'admin'");
        $stmt->execute([$new_password]);
        echo "<div class='info'>ℹ️ Updated existing admin password</div>";
    } else {
        // Create new admin account
        $password = password_hash('admin123', PASSWORD_DEFAULT);
        $sql = "INSERT INTO admins (username, email, password, role, is_active) 
                  VALUES ('admin', 'admin@cynosuremarket.com', ?, 'super_admin', 1)";
        $stmt = $conn->prepare($sql);
        $stmt->execute([$password]);
        echo "<div class='success'>✅ Created new admin account</div>";
    }
    
    echo "<div class='info'>
        <h3>Admin Login Credentials:</h3>
        <p><strong>Username:</strong> <code>admin</code></p>
        <p><strong>Password:</strong> <code>admin123</code></p>
        <p><strong>Role:</strong> Super Admin</p>
        <p style='color: #856404;'><strong>⚠️ IMPORTANT:</strong> Change this password after your first login!</p>
    </div>";
    
    echo "<div class='success'>
        <h3>✅ Setup Complete!</h3>
        <p>All admin tables have been created successfully.</p>
        <p>You can now login to the admin panel.</p>
    </div>";
    
    echo "<a href='login.php' class='btn'>Go to Admin Login</a>";
    echo "<a href='../index.php' class='btn' style='background: #6c757d;'>Back to Store</a>";
    
} catch (Exception $e) {
    echo "<div class='error'>
        <h3>❌ Error:</h3>
        <p>" . htmlspecialchars($e->getMessage()) . "</p>
    </div>";
    echo "<a href='create_admin_simple.php' class='btn'>Retry</a>";
}

echo "</body>
</html>";
?>
