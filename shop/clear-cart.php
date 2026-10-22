<?php
// Start session at the very beginning
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

include '../database.php';
include '../auth-config.php';

if (isLoggedIn()) {
    $user = getCurrentUser();
    $database = new Database();
    $conn = $database->getConnection();

    // Check if there are any orders with cleared carts for this user
    $query = "SELECT sd.session_key, o.order_number 
              FROM session_data sd 
              JOIN orders o ON sd.session_key = o.order_number 
              WHERE sd.user_id = :user_id AND sd.session_value = 'cleared'";
    $stmt = $conn->prepare($query);
    $stmt->bindParam(':user_id', $user['id']);
    $stmt->execute();
    $cleared_orders = $stmt->fetchAll(PDO::FETCH_ASSOC);

    if ($cleared_orders) {
        // Clear the cart in session
        $_SESSION['cart'] = [];

        // Remove the session data entries
        foreach ($cleared_orders as $order) {
            $query = "DELETE FROM session_data WHERE session_key = :session_key";
            $stmt = $conn->prepare($query);
            $stmt->bindParam(':session_key', $order['session_key']);
            $stmt->execute();
        }

        error_log("Cart cleared for user " . $user['id'] . " for orders: " . implode(', ', array_column($cleared_orders, 'order_number')));
    }
}
