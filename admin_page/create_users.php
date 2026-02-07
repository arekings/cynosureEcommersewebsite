<?php
// Create users table script
include 'config.php';
include 'database.php';

echo "<!DOCTYPE html>
<html lang='en'>
<head>
    <meta charset='UTF-8'>
    <meta name='viewport' content='width=device-width, initial-scale=1.0'>
    <title>Create Users Table</title>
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
    <h1>Create Users Table</h1>";

try {
    $database = new Database();
    $conn = $database->getConnection();
    
    echo "<div class='info'><strong>Database connection successful!</strong></div>";
    
    // Read and execute SQL file
    $sql_file = __DIR__ . '/create_users_table.sql';
    
    if (!file_exists($sql_file)) {
        throw new Exception("SQL file not found: $sql_file");
    }
    
    $sql = file_get_contents($sql_file);
    
    if ($sql === false) {
        throw new Exception("Failed to read SQL file");
    }
    
    // Execute SQL
    $conn->exec($sql);
    
    echo "<div class='success'>✅ Created <code>users</code> table</div>";
    
    echo "<div class='info'>
        <h3>✅ Setup Complete!</h3>
        <p>The users table has been created successfully.</p>
        <p>You can now register customer accounts on the main site.</p>
    </div>";
    
    echo "<a href='login.php' class='btn'>Go to Admin Login</a>";
    echo "<a href='../index.php' class='btn' style='background: #6c757d;'>Back to Store</a>";
    
} catch (Exception $e) {
    echo "<div class='error'>
        <h3>❌ Error:</h3>
        <p>" . htmlspecialchars($e->getMessage()) . "</p>
    </div>";
    echo "<a href='create_users.php' class='btn'>Retry</a>";
}

echo "</body>
</html>";
?>
