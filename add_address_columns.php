<?php
/**
 * Add Missing Address Columns to Users Table
 * This script adds address-related columns to the users table
 */

include 'config.php';
include 'database.php';

$database = new Database();
$conn = $database->getConnection();

echo "Adding missing address columns to users table...\n\n";

try {
    // Get table structure
    $query = "DESCRIBE users";
    $stmt = $conn->prepare($query);
    $stmt->execute();
    $columns = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Extract existing column names
    $existing_columns = array_map(function($col) {
        return $col['Field'];
    }, $columns);

    // Columns to add
    $columns_to_add = [
        'address' => "VARCHAR(255)",
        'city' => "VARCHAR(100)",
        'state' => "VARCHAR(100)",
        'zip_code' => "VARCHAR(20)",
        'country' => "VARCHAR(100) DEFAULT 'Kenya'"
    ];

    $added_count = 0;

    foreach ($columns_to_add as $column_name => $column_type) {
        if (!in_array($column_name, $existing_columns)) {
            $alter_query = "ALTER TABLE users ADD COLUMN $column_name $column_type";
            $stmt = $conn->prepare($alter_query);
            $stmt->execute();
            echo "✓ Added $column_name column\n";
            $added_count++;
        } else {
            echo "✓ $column_name column already exists\n";
        }
    }

    if ($added_count > 0) {
        echo "\n✓ Successfully added $added_count column(s) to users table.\n";
    } else {
        echo "\n✓ All address columns already exist in users table.\n";
    }

} catch (PDOException $e) {
    echo "Error: " . $e->getMessage() . "\n";
}
