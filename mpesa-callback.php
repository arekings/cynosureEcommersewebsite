<?php
include 'database.php';
include 'mpesa-config.php';

// Get the callback data
$callbackJSONData = file_get_contents('php://input');
$callbackData = json_decode($callbackJSONData, true);

// Log the callback for debugging
file_put_contents('mpesa_callback.log', date('Y-m-d H:i:s') . " - " . $callbackJSONData . "\n", FILE_APPEND);

if (isset($callbackData['Body']['stkCallback'])) {
    $stkCallback = $callbackData['Body']['stkCallback'];
    $merchantRequestID = $stkCallback['MerchantRequestID'];
    $checkoutRequestID = $stkCallback['CheckoutRequestID'];
    $resultCode = $stkCallback['ResultCode'];
    $resultDesc = $stkCallback['ResultDesc'];

    $database = new Database();
    $conn = $database->getConnection();

    if ($resultCode == 0) {
        // Successful payment
        $callbackMetadata = $stkCallback['CallbackMetadata']['Item'];

        $amount = null;
        $mpesaReceiptNumber = null;
        $transactionDate = null;
        $phoneNumber = null;

        foreach ($callbackMetadata as $item) {
            if ($item['Name'] == 'Amount') $amount = $item['Value'];
            if ($item['Name'] == 'MpesaReceiptNumber') $mpesaReceiptNumber = $item['Value'];
            if ($item['Name'] == 'TransactionDate') $transactionDate = $item['Value'];
            if ($item['Name'] == 'PhoneNumber') $phoneNumber = $item['Value'];
        }

        // Update M-Pesa transaction
        $query = "UPDATE mpesa_transactions 
                  SET result_code = :result_code, 
                      result_desc = :result_desc,
                      amount = :amount,
                      mpesa_receipt_number = :mpesa_receipt_number,
                      transaction_date = :transaction_date,
                      phone_number = :phone_number,
                      status = 'success'
                  WHERE checkout_request_id = :checkout_request_id";

        $stmt = $conn->prepare($query);
        $stmt->bindParam(':result_code', $resultCode);
        $stmt->bindParam(':result_desc', $resultDesc);
        $stmt->bindParam(':amount', $amount);
        $stmt->bindParam(':mpesa_receipt_number', $mpesaReceiptNumber);
        $stmt->bindParam(':transaction_date', $transactionDate);
        $stmt->bindParam(':phone_number', $phoneNumber);
        $stmt->bindParam(':checkout_request_id', $checkoutRequestID);
        $stmt->execute();

        // Get order ID from transaction
        $query = "SELECT order_id FROM mpesa_transactions WHERE checkout_request_id = :checkout_request_id";
        $stmt = $conn->prepare($query);
        $stmt->bindParam(':checkout_request_id', $checkoutRequestID);
        $stmt->execute();
        $transaction = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($transaction) {
            $order_id = $transaction['order_id'];

            // Update order status
            $query = "UPDATE orders 
                      SET payment_status = 'paid', 
                          mpesa_receipt = :mpesa_receipt,
                          status = 'confirmed'
                      WHERE id = :order_id";

            $stmt = $conn->prepare($query);
            $stmt->bindParam(':mpesa_receipt', $mpesaReceiptNumber);
            $stmt->bindParam(':order_id', $order_id);
            $stmt->execute();

            // Get order details for email
            $query = "SELECT o.*, u.email, u.first_name, u.last_name 
                      FROM orders o 
                      JOIN users u ON o.user_id = u.id 
                      WHERE o.id = :order_id";
            $stmt = $conn->prepare($query);
            $stmt->bindParam(':order_id', $order_id);
            $stmt->execute();
            $order = $stmt->fetch(PDO::FETCH_ASSOC);

            if ($order) {
                // Get order items for email
                $query = "SELECT oi.*, p.name 
                          FROM order_items oi 
                          JOIN products p ON oi.product_id = p.id 
                          WHERE oi.order_id = :order_id";
                $stmt = $conn->prepare($query);
                $stmt->bindParam(':order_id', $order_id);
                $stmt->execute();
                $order_items = $stmt->fetchAll(PDO::FETCH_ASSOC);

                // Prepare order data for email
                $order_data = [
                    'order_number' => $order['order_number'],
                    'customer_name' => $order['first_name'] . ' ' . $order['last_name'],
                    'order_date' => date('F j, Y g:i A', strtotime($order['created_at'])),
                    'total_amount' => $order['total_amount'],
                    'shipping_amount' => 0, // Shipping is included in total_amount
                    'shipping_country' => json_decode($order['shipping_address'], true)['country'] ?? 'Kenya',
                    'items_html' => ''
                ];

                // Build items HTML for email
                foreach ($order_items as $item) {
                    $item_total = $item['product_price'] * $item['quantity'];
                    $order_data['items_html'] .= '
                        <div style="border-bottom: 1px solid #eee; padding: 10px 0;">
                            <strong>' . $item['name'] . '</strong><br>
                            Quantity: ' . $item['quantity'] . ' × KES ' . number_format($item['product_price'], 2) . ' = KES ' . number_format($item_total, 2) . '
                        </div>
                    ';
                }

                // Send confirmation email for successful M-Pesa payment
                if (file_exists('email-config.php')) {
                    include 'email-config.php';
                    $emailService = new EmailService();
                    $emailService->sendOrderConfirmation($order_data, $order['email'], $order_data['customer_name']);
                }

                // Mark cart as cleared in database for this order
                $query = "UPDATE session_data SET session_value = 'cleared' WHERE session_key = :order_number";
                $stmt = $conn->prepare($query);
                $stmt->bindParam(':order_number', $order['order_number']);
                $stmt->execute();

                file_put_contents('mpesa_callback.log', date('Y-m-d H:i:s') . " - Cart marked as cleared for order " . $order['order_number'] . "\n", FILE_APPEND);
            }
        }
    } else {
        // Failed payment
        $query = "UPDATE mpesa_transactions 
                  SET result_code = :result_code, 
                      result_desc = :result_desc,
                      status = 'failed'
                  WHERE checkout_request_id = :checkout_request_id";

        $stmt = $conn->prepare($query);
        $stmt->bindParam(':result_code', $resultCode);
        $stmt->bindParam(':result_desc', $resultDesc);
        $stmt->bindParam(':checkout_request_id', $checkoutRequestID);
        $stmt->execute();

        // Update order status to payment failed
        $query = "SELECT order_id FROM mpesa_transactions WHERE checkout_request_id = :checkout_request_id";
        $stmt = $conn->prepare($query);
        $stmt->bindParam(':checkout_request_id', $checkoutRequestID);
        $stmt->execute();
        $transaction = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($transaction) {
            $query = "UPDATE orders SET payment_status = 'failed' WHERE id = :order_id";
            $stmt = $conn->prepare($query);
            $stmt->bindParam(':order_id', $transaction['order_id']);
            $stmt->execute();
        }
    }
}

// Send response to Safaricom
header('Content-Type: application/json');
echo json_encode(['ResultCode' => 0, 'ResultDesc' => 'Success']);
