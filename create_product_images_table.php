<?php
/**
 * Create product_images Table
 * This script creates the product_images table if it doesn't exist
 */

include 'config.php';
include 'database.php';

$database = new Database();
$conn = $database->getConnection();

echo "Creating product_images table...\n\n";

try {
    // Check if table exists
    $check_query = "SHOW TABLES LIKE 'product_images'";
    $stmt = $conn->prepare($check_query);
    $stmt->execute();

    if ($stmt->rowCount() > 0) {
        echo "✓ product_images table already exists.\n";
    } else {
        // Create the table
        $create_query = "CREATE TABLE `product_images` (
            `id` INT AUTO_INCREMENT PRIMARY KEY,
            `product_id` INT NOT NULL,
            `image_url` VARCHAR(500) NOT NULL,
            `is_primary` TINYINT(1) DEFAULT 0,
            `sort_order` INT DEFAULT 0,
            `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            FOREIGN KEY (`product_id`) REFERENCES `products`(`id`) ON DELETE CASCADE,
            INDEX `idx_product_id` (`product_id`),
            INDEX `idx_is_primary` (`is_primary`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";

        $stmt = $conn->prepare($create_query);
        $stmt->execute();

        echo "✓ product_images table created successfully.\n";
    }

    // Verify table structure
    $verify_query = "DESCRIBE product_images";
    $stmt = $conn->prepare($verify_query);
    $stmt->execute();
    $columns = $stmt->fetchAll(PDO::FETCH_ASSOC);

    echo "\nproduct_images table structure:\n";
    echo "================================\n";
    foreach ($columns as $column) {
        echo "- {$column['Field']} ({$column['Type']})\n";
    }

    echo "\n✓ product_images table is ready.\n";

} catch (PDOException $e) {
    echo "✗ Error: " . $e->getMessage() . "\n";
}
