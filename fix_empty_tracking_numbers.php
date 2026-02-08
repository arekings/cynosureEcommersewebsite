<?php
include 'config.php';
include 'database.php';

$db = new Database();
$conn = $db->getConnection();

echo "=== Fixing Empty Tracking Numbers ===\n\n";

// Find orders with empty tracking numbers
$stmt = $conn->query("SELECT id, order_number FROM orders WHERE tracking_number = '' OR tracking_number IS NULL");
$orders = $stmt->fetchAll(PDO::FETCH_ASSOC);

if (empty($orders)) {
    echo "✓ No orders with empty tracking numbers found.\n";
} else {
    echo "Found " . count($orders) . " order(s) with empty tracking numbers.\n\n";

    foreach ($orders as $order) {
        // Generate a unique tracking number
        $tracking_number = 'TRK-' . date('Ymd') . '-' . strtoupper(uniqid());

        // Update the order
        $update_stmt = $conn->prepare("UPDATE orders SET tracking_number = :tracking_number WHERE id = :id");
        $update_stmt->bindParam(':tracking_number', $tracking_number);
        $update_stmt->bindParam(':id', $order['id']);

        if ($update_stmt->execute()) {
            echo "✓ Order ID {$order['id']} ({$order['order_number']}) - Updated tracking number to: {$tracking_number}\n";
        } else {
            echo "✗ Order ID {$order['id']} ({$order['order_number']}) - Failed to update tracking number\n";
        }
    }
}

echo "\n=== Verification ===\n";
$stmt = $conn->query("SELECT COUNT(*) as count FROM orders WHERE tracking_number = '' OR tracking_number IS NULL");
$result = $stmt->fetch(PDO::FETCH_ASSOC);
echo "Orders with empty tracking numbers: {$result['count']}\n";
