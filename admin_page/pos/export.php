<?php
include '../../config.php';
include '../../auth-config.php';
include '../../database.php';

requireAdminLogin('pos/');
validateAdminRole('manage_orders');

$database = new Database();
$conn = $database->getConnection();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['export_sales'])) {
    require_csrf();
    $start_date = $_POST['start_date'];
    $end_date = $_POST['end_date'];

    // Get sales data - updated to extract from JSON
    $query = "SELECT o.order_number, o.total_amount, o.subtotal, o.tax_amount, o.created_at,
                     o.payment_method, o.shipping_address,
                     (SELECT COUNT(*) FROM order_items WHERE order_id = o.id) as item_count
              FROM orders o 
              WHERE o.source = 'pos' 
              AND DATE(o.created_at) BETWEEN :start_date AND :end_date
              ORDER BY o.created_at DESC";

    $stmt = $conn->prepare($query);
    $stmt->bindParam(':start_date', $start_date);
    $stmt->bindParam(':end_date', $end_date);
    $stmt->execute();
    $sales = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Set headers for CSV download
    header('Content-Type: text/csv');
    header('Content-Disposition: attachment; filename="pos_sales_' . date('Y-m-d') . '.csv"');

    // Open output stream
    $output = fopen('php://output', 'w');

    // Add BOM for UTF-8
    fprintf($output, chr(0xEF) . chr(0xBB) . chr(0xBF));

    // Add headers
    fputcsv($output, [
        'Receipt Number',
        'Customer Name',
        'Phone',
        'Email',
        'Payment Method',
        'Items Count',
        'Subtotal',
        'Tax',
        'Total Amount',
        'Date'
    ]);

    // Add data
    foreach ($sales as $sale) {
        // Extract customer info from shipping_address JSON
        $shipping_address = json_decode($sale['shipping_address'], true);
        $customer_name = isset($shipping_address['first_name'], $shipping_address['last_name'])
            ? $shipping_address['first_name'] . ' ' . $shipping_address['last_name']
            : 'Walk-in Customer';
        $phone = isset($shipping_address['phone']) ? $shipping_address['phone'] : '';
        $email = isset($shipping_address['email']) ? $shipping_address['email'] : '';

        fputcsv($output, [
            $sale['order_number'],
            $customer_name,
            $phone,
            $email,
            $sale['payment_method'],
            $sale['item_count'],
            number_format($sale['subtotal'] ?? $sale['total_amount'], 2),
            number_format($sale['tax_amount'] ?? 0, 2),
            number_format($sale['total_amount'], 2),
            $sale['created_at']
        ]);
    }

    fclose($output);
    exit;
}

header('Location: history.php');
exit;
