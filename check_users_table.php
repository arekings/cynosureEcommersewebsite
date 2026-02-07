<?php
/**
 * Check Users Table Structure
 * This script checks the structure of the users table
 */

include 'config.php';
include 'database.php';

$database = new Database();
$conn = $database->getConnection();

echo "Checking users table structure...\n\n";

try {
    // Get table structure
    $query = "DESCRIBE users";
    $stmt = $conn->prepare($query);
    $stmt->execute();
    $columns = $stmt->fetchAll(PDO::FETCH_ASSOC);

    echo "Users table columns:\n";
    echo "========================\n";
    foreach ($columns as $column) {
        echo "- {$column['Field']} ({$column['Type']})\n";
    }

    echo "\n";

    // Check for required columns
    $required_columns = ['first_name', 'last_name', 'email', 'phone'];
    $missing_columns = [];

    foreach ($required_columns as $col) {
        $exists = false;
        foreach ($columns as $column) {
            if ($column['Field'] === $col) {
                $exists = true;
                break;
            }
        }
        if (!$exists) {
            $missing_columns[] = $col;
        }
    }

    if (empty($missing_columns)) {
        echo "✓ All required columns exist in users table.\n";
    } else {
        echo "✗ Missing columns in users table:\n";
        foreach ($missing_columns as $col) {
            echo "  - $col\n";
        }
        echo "\nAdding missing columns...\n";

        foreach ($missing_columns as $col) {
            $column_type = match($col) {
                'first_name' => "VARCHAR(100)",
                'last_name' => "VARCHAR(100)",
                'email' => "VARCHAR(255)",
                'phone' => "VARCHAR(20)",
                default => "VARCHAR(255)"
            };

            $alter_query = "ALTER TABLE users ADD COLUMN $col $column_type";
            $stmt = $conn->prepare($alter_query);
            $stmt->execute();
            echo "  ✓ Added $col column\n";
        }

        echo "\n✓ All missing columns have been added.\n";
    }

} catch (PDOException $e) {
    echo "Error: " . $e->getMessage() . "\n";
    echo "\nThe users table might not exist.\n";
}
