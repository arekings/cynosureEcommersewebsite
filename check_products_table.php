<?php
/**
 * Check Products Table Structure
 * This script checks the structure of the products table
 */

include 'config.php';
include 'database.php';

$database = new Database();
$conn = $database->getConnection();

echo "Checking products table structure...\n\n";

try {
    // Get table structure
    $query = "DESCRIBE products";
    $stmt = $conn->prepare($query);
    $stmt->execute();
    $columns = $stmt->fetchAll(PDO::FETCH_ASSOC);

    echo "Products table columns:\n";
    echo "========================\n";
    foreach ($columns as $column) {
        echo "- {$column['Field']} ({$column['Type']})\n";
    }

    echo "\n";

    // Check for required columns
    $required_columns = ['stock_quantity', 'in_stock'];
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
        echo "✓ All required columns exist in products table.\n";
    } else {
        echo "✗ Missing columns in products table:\n";
        foreach ($missing_columns as $col) {
            echo "  - $col\n";
        }
        echo "\nAdding missing columns...\n";

        foreach ($missing_columns as $col) {
            $column_type = match($col) {
                'stock_quantity' => "INT DEFAULT 0",
                'in_stock' => "TINYINT(1) DEFAULT 1",
                default => "VARCHAR(255)"
            };

            $alter_query = "ALTER TABLE products ADD COLUMN $col $column_type";
            $stmt = $conn->prepare($alter_query);
            $stmt->execute();
            echo "  ✓ Added $col column\n";
        }

        echo "\n✓ All missing columns have been added.\n";
    }

} catch (PDOException $e) {
    echo "Error: " . $e->getMessage() . "\n";
    echo "\nThe products table might not exist.\n";
}
