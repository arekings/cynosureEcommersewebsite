<?php
// check-payment.php
require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../../auth-config.php';
require_once __DIR__ . '/../../database.php';
require_once __DIR__ . '/../../mpesa-config.php';

// Only a signed in administrator may confirm or fail a payment.
bootstrap_session();

if (!isAdminLoggedIn()) {
    http_response_code(403);
    header('Content-Type: application/json');
    echo json_encode(['status' => 'error', 'message' => 'Your session has expired. Please sign in again.']);
    exit;
}

$conn = db_connect_or_exit();
$mpesa = new Mpesa();

$order_id = intval($_POST['order_id'] ?? 0);
$checkout_request_id = $_POST['checkout_request_id'] ?? '';

if ($order_id <= 0 || $checkout_request_id === '') {
    http_response_code(400);
    header('Content-Type: application/json');
    echo json_encode(['status' => 'error', 'message' => 'The order and the checkout request are required']);
    exit;
}

// Debug logging
error_log("MPESA CHECK: Starting payment check for order $order_id, checkout $checkout_request_id");

// OPTIMIZATION: Use a single query with locking to prevent race conditions
$conn->beginTransaction();

try {
    // Lock the order and transaction records to prevent concurrent updates
    $query = "SELECT mt.*, o.status as order_status, o.payment_status 
              FROM mpesa_transactions mt
              JOIN orders o ON mt.order_id = o.id
              WHERE mt.order_id = :order_id 
              AND mt.checkout_request_id = :checkout_request_id
              FOR UPDATE";

    $stmt = $conn->prepare($query);
    $stmt->bindParam(':order_id', $order_id);
    $stmt->bindParam(':checkout_request_id', $checkout_request_id);
    $stmt->execute();
    $transaction = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($transaction) {
        error_log("MPESA CHECK: Found transaction with status: " . $transaction['status']);

        // Check if payment is already confirmed
        if ($transaction['status'] === 'success') {
            // Check if stock has already been deducted
            $check_stock_query = "SELECT COUNT(*) as items_count FROM order_items WHERE order_id = :order_id";
            $check_stmt = $conn->prepare($check_stock_query);
            $check_stmt->bindParam(':order_id', $order_id);
            $check_stmt->execute();
            $has_items = $check_stmt->fetch(PDO::FETCH_ASSOC);

            if ($has_items && $has_items['items_count'] > 0) {
                // Stock should already be deducted, just return success
                $conn->commit();
                echo json_encode([
                    'status' => 'success',
                    'message' => 'Payment already confirmed',
                    'mpesa_receipt' => $transaction['mpesa_receipt_number']
                ]);
                exit;
            }
        } elseif ($transaction['status'] === 'failed') {
            // Payment already failed
            $conn->commit();
            echo json_encode([
                'status' => 'failed',
                'message' => 'Payment failed: ' . $transaction['result_desc']
            ]);
            exit;
        }
    } else {
        error_log("MPESA CHECK: No transaction found for order $order_id");
        $conn->rollBack();
        echo json_encode([
            'status' => 'error',
            'message' => 'Transaction not found'
        ]);
        exit;
    }

    // Check M-Pesa API for status
    $api_response = $mpesa->checkTransactionStatus($checkout_request_id);
    error_log("MPESA CHECK: API Response: " . print_r($api_response, true));

    if (isset($api_response['error'])) {
        // API error
        error_log("MPESA CHECK: API Error: " . $api_response['error']);
        $conn->rollBack();
        echo json_encode([
            'status' => 'pending',
            'message' => 'Checking...',
            'retry_count' => $_POST['retry_count'] ?? 0
        ]);
        exit;
    }

    if (isset($api_response['ResultCode']) && $api_response['ResultCode'] == 0) {
        // Payment successful - PROCESS WITH STOCK DEDUCTION
        $mpesa_receipt = $api_response['MpesaReceiptNumber'] ?? '';
        $amount = $api_response['Amount'] ?? 0;
        $phone = $api_response['PhoneNumber'] ?? '';
        $transaction_date = $api_response['TransactionDate'] ?? date('YmdHis');

        error_log("MPESA CHECK: Payment successful! Receipt: $mpesa_receipt, Amount: $amount");

        // Update transaction
        $update_query = "UPDATE mpesa_transactions SET 
                         mpesa_receipt_number = :receipt,
                         amount = :amount,
                         phone_number = :phone,
                         result_code = :result_code,
                         result_desc = :result_desc,
                         transaction_date = :transaction_date,
                         status = 'success'
                         WHERE order_id = :order_id 
                         AND checkout_request_id = :checkout_request_id";

        $stmt = $conn->prepare($update_query);
        $stmt->bindParam(':receipt', $mpesa_receipt);
        $stmt->bindParam(':amount', $amount);
        $stmt->bindParam(':phone', $phone);
        $stmt->bindParam(':result_code', $api_response['ResultCode']);
        $stmt->bindParam(':result_desc', $api_response['ResultDesc']);
        $stmt->bindParam(':transaction_date', $transaction_date);
        $stmt->bindParam(':order_id', $order_id);
        $stmt->bindParam(':checkout_request_id', $checkout_request_id);
        $stmt->execute();

        error_log("MPESA CHECK: Transaction updated");

        // Update order
        $final_order_number = 'POS-' . date('Ymd') . '-' . strtoupper(substr(uniqid(), -6));
        $update_order_query = "UPDATE orders SET 
                              order_number = :order_number,
                              status = 'confirmed',
                              payment_status = 'paid',
                              mpesa_receipt = :mpesa_receipt,
                              updated_at = NOW()
                              WHERE id = :order_id";

        $stmt = $conn->prepare($update_order_query);
        $stmt->bindParam(':order_number', $final_order_number);
        $stmt->bindParam(':mpesa_receipt', $mpesa_receipt);
        $stmt->bindParam(':order_id', $order_id);
        $stmt->execute();

        error_log("MPESA CHECK: Order updated to $final_order_number");

        // ========== STOCK DEDUCTION LOGIC ==========

        // 1. Get all order items with their quantities
        $get_order_items_query = "SELECT 
            oi.product_id, 
            oi.quantity,
            p.name as product_name,
            p.stock_quantity as current_stock
            FROM order_items oi
            JOIN products p ON oi.product_id = p.id
            WHERE oi.order_id = :order_id";

        $stmt = $conn->prepare($get_order_items_query);
        $stmt->bindParam(':order_id', $order_id);
        $stmt->execute();
        $order_items = $stmt->fetchAll(PDO::FETCH_ASSOC);

        error_log("MPESA CHECK: Order items found: " . count($order_items));

        if (empty($order_items)) {
            error_log("MPESA CHECK: No order items found for order $order_id");
            throw new Exception("No items found in order");
        }

        // 2. Validate stock availability before deduction
        $insufficient_stock_items = [];
        $items_to_deduct = [];

        foreach ($order_items as $item) {
            $product_id = $item['product_id'];
            $quantity = $item['quantity'];
            $current_stock = $item['current_stock'];
            $product_name = $item['product_name'];

            if ($current_stock < $quantity) {
                $insufficient_stock_items[] = [
                    'product_id' => $product_id,
                    'product_name' => $product_name,
                    'needed' => $quantity,
                    'available' => $current_stock
                ];
            } else {
                $items_to_deduct[$product_id] = [
                    'quantity' => $quantity,
                    'product_name' => $product_name,
                    'current_stock' => $current_stock
                ];
            }
        }

        // 3. If insufficient stock for any item, rollback and throw error
        if (!empty($insufficient_stock_items)) {
            $error_message = "Insufficient stock for the following items:\n";
            foreach ($insufficient_stock_items as $item) {
                $error_message .= "- {$item['product_name']}: Needed {$item['needed']}, Available {$item['available']}\n";
            }
            error_log("MPESA CHECK: Insufficient stock: " . $error_message);
            throw new Exception($error_message);
        }

        // 4. Deduct stock for each item
        $updated_products = 0;
        $deduction_errors = [];

        foreach ($items_to_deduct as $product_id => $item_data) {
            $quantity = $item_data['quantity'];
            $product_name = $item_data['product_name'];
            $current_stock = $item_data['current_stock'];

            error_log("MPESA CHECK: Deducting stock for product $product_id ($product_name): $quantity units");

            // Update stock with proper in_stock calculation
            $update_stock_query = "UPDATE products SET 
                stock_quantity = stock_quantity - :quantity,
                in_stock = CASE 
                    WHEN (stock_quantity - :quantity2) > 0 THEN 1 
                    ELSE 0 
                END,
                updated_at = NOW()
                WHERE id = :product_id 
                AND stock_quantity >= :quantity3";

            $update_stmt = $conn->prepare($update_stock_query);
            $update_stmt->bindParam(':quantity', $quantity);
            $update_stmt->bindParam(':quantity2', $quantity);
            $update_stmt->bindParam(':quantity3', $quantity);
            $update_stmt->bindParam(':product_id', $product_id);

            if ($update_stmt->execute()) {
                $rows_affected = $update_stmt->rowCount();

                if ($rows_affected > 0) {
                    $updated_products++;

                    // Get new stock for logging
                    $check_new_stock_query = "SELECT stock_quantity, in_stock FROM products WHERE id = :product_id";
                    $check_stmt = $conn->prepare($check_new_stock_query);
                    $check_stmt->bindParam(':product_id', $product_id);
                    $check_stmt->execute();
                    $new_stock_info = $check_stmt->fetch(PDO::FETCH_ASSOC);

                    $new_stock = $new_stock_info['stock_quantity'];
                    $in_stock = $new_stock_info['in_stock'];

                    error_log("MPESA CHECK: Stock updated for product $product_id ($product_name). New stock: $new_stock, In stock: $in_stock");

                    // Log low stock warning
                    if ($new_stock <= 5 && $new_stock > 0) {
                        error_log("MPESA CHECK: WARNING - Low stock for $product_name: $new_stock units remaining");
                    } elseif ($new_stock == 0) {
                        error_log("MPESA CHECK: ALERT - $product_name is now out of stock");
                    }
                } else {
                    // This shouldn't happen since we validated stock earlier, but just in case
                    $deduction_errors[] = "Failed to update stock for $product_name. Concurrent modification?";
                    error_log("MPESA CHECK: No rows affected when updating stock for product $product_id");
                }
            } else {
                $error_info = $update_stmt->errorInfo();
                $deduction_errors[] = "Database error for $product_name: " . $error_info[2];
                error_log("MPESA CHECK: Database error updating stock for product $product_id: " . print_r($error_info, true));
            }
        }

        // 5. Check for deduction errors
        if (!empty($deduction_errors)) {
            error_log("MPESA CHECK: Stock deduction errors: " . implode(", ", $deduction_errors));
            throw new Exception("Stock deduction failed: " . implode(", ", $deduction_errors));
        }

        error_log("MPESA CHECK: Successfully updated stock for $updated_products products");

        // 6. Log the stock deduction for auditing
        if ($updated_products > 0) {
            $stock_log_query = "INSERT INTO stock_logs 
                (product_id, order_id, change_type, quantity_before, quantity_after, notes, created_at) 
                VALUES ";

            $values = [];
            $params = [];
            $param_index = 0;

            foreach ($items_to_deduct as $product_id => $item_data) {
                $new_stock = $item_data['current_stock'] - $item_data['quantity'];
                $values[] = "(:product_id_$param_index, :order_id_$param_index, 'sale', :before_$param_index, :after_$param_index, 'POS M-Pesa Sale', NOW())";

                $params[":product_id_$param_index"] = $product_id;
                $params[":order_id_$param_index"] = $order_id;
                $params[":before_$param_index"] = $item_data['current_stock'];
                $params[":after_$param_index"] = $new_stock;

                $param_index++;
            }

            if (!empty($values)) {
                $stock_log_query .= implode(", ", $values);
                $stmt = $conn->prepare($stock_log_query);
                foreach ($params as $key => $value) {
                    $stmt->bindValue($key, $value);
                }
                $stmt->execute();
                error_log("MPESA CHECK: Stock logs created for $updated_products products");
            }
        }

        // 7. Log admin action
        logAdminAction($conn, 'pos_sale', "POS M-Pesa sale completed: $final_order_number - KES " . number_format($amount, 2) . ". Stock updated for $updated_products products.");

        $conn->commit();

        // 8. Clear session data
        if (isset($_SESSION['mpesa_pending_order'])) {
            unset($_SESSION['mpesa_pending_order']);
        }
        if (isset($_SESSION['pos_cart'])) {
            unset($_SESSION['pos_cart']);
        }

        error_log("MPESA CHECK: Transaction committed successfully");

        echo json_encode([
            'status' => 'success',
            'message' => 'Payment confirmed and stock updated',
            'mpesa_receipt' => $mpesa_receipt,
            'order_number' => $final_order_number,
            'updated_products' => $updated_products,
            'total_amount' => $amount
        ]);
    } elseif (isset($api_response['ResultCode']) && $api_response['ResultCode'] != 0) {
        // Payment failed - rollback transaction without stock deduction
        error_log("MPESA CHECK: Payment failed with code: " . $api_response['ResultCode']);

        $update_query = "UPDATE mpesa_transactions SET 
                         result_code = :result_code,
                         result_desc = :result_desc,
                         status = 'failed'
                         WHERE order_id = :order_id AND checkout_request_id = :checkout_request_id";

        $stmt = $conn->prepare($update_query);
        $stmt->bindParam(':result_code', $api_response['ResultCode']);
        $stmt->bindParam(':result_desc', $api_response['ResultDesc']);
        $stmt->bindParam(':order_id', $order_id);
        $stmt->bindParam(':checkout_request_id', $checkout_request_id);
        $stmt->execute();

        // Also update order status to cancelled
        $update_order_query = "UPDATE orders SET 
                              status = 'cancelled',
                              payment_status = 'failed',
                              updated_at = NOW()
                              WHERE id = :order_id";

        $stmt = $conn->prepare($update_order_query);
        $stmt->bindParam(':order_id', $order_id);
        $stmt->execute();

        $conn->commit();

        echo json_encode([
            'status' => 'failed',
            'message' => 'Payment failed: ' . ($api_response['ResultDesc'] ?? 'Unknown error')
        ]);
    } else {
        // Still pending
        error_log("MPESA CHECK: Payment still pending");
        $conn->rollBack();
        echo json_encode([
            'status' => 'pending',
            'message' => 'Waiting for payment...',
            'retry_count' => ($_POST['retry_count'] ?? 0) + 1
        ]);
    }
} catch (Exception $e) {
    $conn->rollBack();
    $error_msg = "M-Pesa confirmation error: " . $e->getMessage();
    error_log($error_msg);
    echo json_encode([
        'status' => 'error',
        'message' => 'Transaction error: ' . $e->getMessage()
    ]);
}
