<?php
require 'database.php';

// Create database connection
$database = new Database();
$conn = $database->getConnection();

// Check all tables
echo "=== ALL TABLES IN DATABASE ===\n";
try {
    $stmt = $conn->query('SHOW TABLES');
    $tables = $stmt->fetchAll(PDO::FETCH_COLUMN);
    foreach ($tables as $table) {
        echo "- $table\n";
    }
} catch (PDOException $e) {
    echo "Error: " . $e->getMessage() . "\n";
}

// Check if team_members table exists
echo "\n=== TEAM_MEMBERS TABLE ===\n";
try {
    $stmt = $conn->query('SHOW TABLES LIKE "team_members"');
    $exists = $stmt->fetch();
    if ($exists) {
        echo "Table exists\n";
        $stmt = $conn->query('DESCRIBE team_members');
        $columns = $stmt->fetchAll(PDO::FETCH_ASSOC);
        foreach ($columns as $col) {
            echo "- {$col['Field']} ({$col['Type']})\n";
        }
    } else {
        echo "Table does NOT exist\n";
    }
} catch (PDOException $e) {
    echo "Error: " . $e->getMessage() . "\n";
}

// Check if admins table exists
echo "\n=== ADMINS TABLE ===\n";
try {
    $stmt = $conn->query('SHOW TABLES LIKE "admins"');
    $exists = $stmt->fetch();
    if ($exists) {
        echo "Table exists\n";
        $stmt = $conn->query('DESCRIBE admins');
        $columns = $stmt->fetchAll(PDO::FETCH_ASSOC);
        foreach ($columns as $col) {
            echo "- {$col['Field']} ({$col['Type']})\n";
        }
    } else {
        echo "Table does NOT exist\n";
    }
} catch (PDOException $e) {
    echo "Error: " . $e->getMessage() . "\n";
}
?>
