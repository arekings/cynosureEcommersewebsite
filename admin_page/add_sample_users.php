<?php
// Add sample users to database
include 'config.php';
include 'database.php';

echo "<!DOCTYPE html>
<html lang='en'>
<head>
    <meta charset='UTF-8'>
    <meta name='viewport' content='width=device-width, initial-scale=1.0'>
    <title>Add Sample Users</title>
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
    <h1>Add Sample Users</h1>";

try {
    $database = new Database();
    $conn = $database->getConnection();
    
    echo "<div class='info'><strong>Database connection successful!</strong></div>";
    
    // Sample users data
    $sample_users = [
        [
            'first_name' => 'John',
            'last_name' => 'Doe',
            'email' => 'john.doe@example.com',
            'password' => password_hash('password123', PASSWORD_DEFAULT),
            'phone' => '0712345678',
            'address' => '123 Main Street',
            'city' => 'Nairobi',
            'state' => 'Nairobi',
            'zip_code' => '00100',
            'country' => 'Kenya'
        ],
        [
            'first_name' => 'Jane',
            'last_name' => 'Smith',
            'email' => 'jane.smith@example.com',
            'password' => password_hash('password123', PASSWORD_DEFAULT),
            'phone' => '0723456789',
            'address' => '456 Oak Avenue',
            'city' => 'Nairobi',
            'state' => 'Nairobi',
            'zip_code' => '00100',
            'country' => 'Kenya'
        ],
        [
            'first_name' => 'Michael',
            'last_name' => 'Johnson',
            'email' => 'michael.johnson@example.com',
            'password' => password_hash('password123', PASSWORD_DEFAULT),
            'phone' => '0734567890',
            'address' => '789 Pine Road',
            'city' => 'Nairobi',
            'state' => 'Nairobi',
            'zip_code' => '00100',
            'country' => 'Kenya'
        ]
    ];
    
    // Insert sample users
    $sql = "INSERT INTO users (first_name, last_name, email, password, phone, address, city, state, zip_code, country) 
              VALUES (:first_name, :last_name, :email, :password, :phone, :address, :city, :state, :zip_code, :country)";
    
    $stmt = $conn->prepare($sql);
    
    $added_count = 0;
    foreach ($sample_users as $user) {
        try {
            $stmt->execute([
                ':first_name' => $user['first_name'],
                ':last_name' => $user['last_name'],
                ':email' => $user['email'],
                ':password' => $user['password'],
                ':phone' => $user['phone'],
                ':address' => $user['address'],
                ':city' => $user['city'],
                ':state' => $user['state'],
                ':zip_code' => $user['zip_code'],
                ':country' => $user['country']
            ]);
            $added_count++;
        } catch (PDOException $e) {
            echo "<div class='error'>❌ Error adding user: " . htmlspecialchars($user['email']) . " - " . htmlspecialchars($e->getMessage()) . "</div>";
        }
    }
    
    echo "<div class='success'>
        <h3>✅ Added $added_count Sample Users</h3>
        <p>Sample users have been added to the database.</p>
    </div>";
    
    echo "<div class='info'>
        <h3>Sample User Credentials:</h3>
        <p>All sample users use password: <code>password123</code></p>
    </div>";
    
    echo "<div class='success'>
        <h3>✅ Setup Complete!</h3>
        <p>You can now login to the main site with sample user accounts.</p>
    </div>";
    
    echo "<a href='login.php' class='btn'>Go to Admin Login</a>";
    echo "<a href='../index.php' class='btn' style='background: #6c757d;'>Back to Store</a>";
    
} catch (Exception $e) {
    echo "<div class='error'>
        <h3>❌ Error:</h3>
        <p>" . htmlspecialchars($e->getMessage()) . "</p>
    </div>";
    echo "<a href='add_sample_users.php' class='btn'>Retry</a>";
}

echo "</body>
</html>";
?>
