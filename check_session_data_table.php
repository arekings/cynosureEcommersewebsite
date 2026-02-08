<?php
include 'config.php';
include 'database.php';

$db = new Database();
$conn = $db->getConnection();

// Check if session_data table exists
echo "=== Checking session_data table ===\n\n";

try {
    $stmt = $conn->query("SHOW TABLES LIKE 'session_data'");
    $result = $stmt->fetchAll(PDO::FETCH_ASSOC);

    if (empty($result)) {
        echo "Table 'session_data' does NOT exist.\n";
        echo "Creating table now...\n\n";

        // Create the session_data table
        $create_table = "CREATE TABLE session_data (
            id INT AUTO_INCREMENT PRIMARY KEY,
            user_id INT NOT NULL,
            session_key VARCHAR(255) NOT NULL,
            session_value TEXT NOT NULL,
            expires_at DATETIME NOT NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            INDEX idx_user_id (user_id),
            INDEX idx_session_key (session_key),
            INDEX idx_expires_at (expires_at)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";

        $conn->exec($create_table);
        echo "✓ Table 'session_data' created successfully!\n\n";

        // Show table structure
        echo "Table structure:\n";
        $stmt = $conn->query("DESCRIBE session_data");
        $columns = $stmt->fetchAll(PDO::FETCH_ASSOC);
        foreach ($columns as $column) {
            echo "  - {$column['Field']}: {$column['Type']}\n";
        }
    } else {
        echo "✓ Table 'session_data' exists.\n\n";

        // Show table structure
        echo "Table structure:\n";
        $stmt = $conn->query("DESCRIBE session_data");
        $columns = $stmt->fetchAll(PDO::FETCH_ASSOC);
        foreach ($columns as $column) {
            echo "  - {$column['Field']}: {$column['Type']}\n";
        }

        // Show sample data
        echo "\nSample data:\n";
        $stmt = $conn->query("SELECT * FROM session_data LIMIT 5");
        $data = $stmt->fetchAll(PDO::FETCH_ASSOC);
        if (empty($data)) {
            echo "  No data in session_data table\n";
        } else {
            foreach ($data as $row) {
                echo "  ID: {$row['id']} | User ID: {$row['user_id']} | Key: {$row['session_key']} | Expires: {$row['expires_at']}\n";
            }
        }
    }
} catch (PDOException $e) {
    echo "Error: " . $e->getMessage() . "\n";
}
