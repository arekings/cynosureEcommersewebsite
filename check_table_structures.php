<?php
require 'database.php';

// Create database connection
$database = new Database();
$conn = $database->getConnection();

// Check categories table structure
echo "=== CATEGORIES TABLE STRUCTURE ===\n";
try {
    $stmt = $conn->query('DESCRIBE categories');
    $columns = $stmt->fetchAll(PDO::FETCH_ASSOC);
    foreach ($columns as $col) {
        echo "- {$col['Field']} ({$col['Type']})\n";
    }
} catch (PDOException $e) {
    echo "Error: " . $e->getMessage() . "\n";
}

// Check products table structure
echo "\n=== PRODUCTS TABLE STRUCTURE ===\n";
try {
    $stmt = $conn->query('DESCRIBE products');
    $columns = $stmt->fetchAll(PDO::FETCH_ASSOC);
    foreach ($columns as $col) {
        echo "- {$col['Field']} ({$col['Type']})\n";
    }
} catch (PDOException $e) {
    echo "Error: " . $e->getMessage() . "\n";
}

// Check orders table structure
echo "\n=== ORDERS TABLE STRUCTURE ===\n";
try {
    $stmt = $conn->query('DESCRIBE orders');
    $columns = $stmt->fetchAll(PDO::FETCH_ASSOC);
    foreach ($columns as $col) {
        echo "- {$col['Field']} ({$col['Type']})\n";
    }
} catch (PDOException $e) {
    echo "Error: " . $e->getMessage() . "\n";
}

// Check if email_templates table exists
echo "\n=== EMAIL_TEMPLATES TABLE ===\n";
try {
    $stmt = $conn->query('SHOW TABLES LIKE "email_templates"');
    $exists = $stmt->fetch();
    if ($exists) {
        echo "Table exists\n";
        $stmt = $conn->query('DESCRIBE email_templates');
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
