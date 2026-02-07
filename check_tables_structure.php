<?php
include 'config.php';
include 'database.php';

$db = new Database();
$conn = $db->getConnection();

echo "=== PRODUCTS TABLE STRUCTURE ===\n";
$stmt = $conn->query('DESCRIBE products');
while($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
    echo $row['Field'] . ' - ' . $row['Type'] . "\n";
}

echo "\n=== CATEGORIES TABLE STRUCTURE ===\n";
$stmt = $conn->query('DESCRIBE categories');
while($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
    echo $row['Field'] . ' - ' . $row['Type'] . "\n";
}

echo "\n=== SAMPLE CATEGORIES DATA ===\n";
$stmt = $conn->query('SELECT * FROM categories LIMIT 5');
while($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
    echo "ID: " . $row['id'] . ", Name: " . $row['name'];
    if (isset($row['slug'])) {
        echo ", Slug: " . $row['slug'];
    }
    echo "\n";
}
?>
