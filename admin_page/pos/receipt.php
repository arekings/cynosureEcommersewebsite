<?php
$is_admin_page = true;
$page_title = "POS Receipt";
include '../../config.php';
include '../../auth-config.php';
include '../../database.php';

requireAdminLogin('pos/');
validateAdminRole('manage_orders');

$database = new Database();
$conn = $database->getConnection();

if (!isset($_GET['id'])) {
    $_SESSION['error'] = 'Order ID not specified.';
    header('Location: index.php');
    exit;
}

$order_id = intval($_GET['id']);

// Get order details
$query = "SELECT o.*, mt.mpesa_receipt_number, mt.phone_number as mpesa_phone, mt.transaction_date as mpesa_transaction_date
          FROM orders o
          LEFT JOIN mpesa_transactions mt ON o.id = mt.order_id
          WHERE o.id = :id";
$stmt = $conn->prepare($query);
$stmt->bindParam(':id', $order_id);
$stmt->execute();
$order = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$order) {
    $_SESSION['error'] = 'Order not found.';
    header('Location: index.php');
    exit;
}

// Parse shipping address JSON
$shipping_address = json_decode($order['shipping_address'], true);

// Get order items
$query = "SELECT oi.*, p.name as product_name 
          FROM order_items oi 
          LEFT JOIN products p ON oi.product_id = p.id 
          WHERE oi.order_id = :order_id";
$stmt = $conn->prepare($query);
$stmt->bindParam(':order_id', $order_id);
$stmt->execute();
$items = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Calculate subtotal if not already stored
if (!isset($order['subtotal']) || $order['subtotal'] === null) {
    $subtotal = 0;
    foreach ($items as $item) {
        $subtotal += $item['total_price'];
    }
    $order['subtotal'] = $subtotal;
}

// Calculate tax if not already stored
if (!isset($order['tax_amount']) || $order['tax_amount'] === null) {
    $tax_rate = getSetting($conn, 'tax_rate', 0.16);
    $order['tax_amount'] = $order['subtotal'] * $tax_rate;
}

// Store information
$store_name = getSetting($conn, 'site_name', SITE_NAME);
$store_address = getSetting($conn, 'store_address', '');
$store_phone = getSetting($conn, 'store_phone', '');
$store_email = getSetting($conn, 'site_email', '');
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $page_title; ?> - <?php echo SITE_NAME; ?></title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>

<body class="bg-gray-100">
    <?php include '../header.php'; ?>

    <div class="container mx-auto px-4 py-8">
        <div class="max-w-4xl mx-auto">
            <div class="flex justify-between items-center mb-6">
                <h1 class="text-3xl font-bold text-gray-800">Sale Receipt</h1>
                <div class="flex space-x-3">
                    <?php if ($order['payment_method'] === 'mpesa'): ?>
                        <button onclick="printMpesaReceipt()" class="bg-green-600 text-white px-4 py-2 rounded hover:bg-green-700">
                            <i class="fas fa-mobile-alt mr-2"></i>Print M-Pesa Receipt
                        </button>
                    <?php endif; ?>
                    <button onclick="window.print()" class="bg-blue-600 text-white px-4 py-2 rounded hover:bg-blue-700">
                        <i class="fas fa-print mr-2"></i>Print Full Receipt
                    </button>
                    <a href="index.php" class="bg-gray-600 text-white px-4 py-2 rounded hover:bg-gray-700">
                        <i class="fas fa-cash-register mr-2"></i>New Sale
                    </a>
                </div>
            </div>

            <!-- Receipt -->
            <div class="bg-white rounded-lg shadow-sm border border-gray-200 p-8 print:shadow-none">
                <!-- Receipt Header -->
                <div class="text-center mb-8">
                    <h2 class="text-2xl font-bold text-gray-800"><?php echo htmlspecialchars($store_name); ?></h2>
                    <?php if ($store_address): ?>
                        <p class="text-gray-600"><?php echo htmlspecialchars($store_address); ?></p>
                    <?php endif; ?>
                    <?php if ($store_phone): ?>
                        <p class="text-gray-600">Tel: <?php echo htmlspecialchars($store_phone); ?></p>
                    <?php endif; ?>
                    <?php if ($store_email): ?>
                        <p class="text-gray-600">Email: <?php echo htmlspecialchars($store_email); ?></p>
                    <?php endif; ?>
                    <div class="mt-4 pt-4 border-t border-gray-300">
                        <p class="text-gray-700">Receipt #: <strong><?php echo $order['order_number']; ?></strong></p>
                        <p class="text-gray-600">Date: <?php echo date('d/m/Y H:i', strtotime($order['created_at'])); ?></p>
                    </div>
                </div>

                <!-- M-Pesa Payment Details (if applicable) -->
                <?php if ($order['payment_method'] === 'mpesa' && isset($order['mpesa_receipt_number'])): ?>
                    <div class="mb-6 p-4 bg-gradient-to-r from-green-50 to-emerald-50 border-2 border-green-500 rounded-xl">
                        <div class="flex items-center mb-3">
                            <div class="w-12 h-12 bg-gradient-to-r from-green-500 to-emerald-600 rounded-lg flex items-center justify-center mr-3">
                                <i class="fas fa-mobile-alt text-white text-xl"></i>
                            </div>
                            <div>
                                <h3 class="font-bold text-green-800 text-lg">M-Pesa Payment Confirmed</h3>
                                <p class="text-sm text-green-600">Payment received successfully</p>
                            </div>
                        </div>
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <div class="bg-white p-3 rounded-lg border border-green-200">
                                <p class="text-xs text-gray-500 uppercase tracking-wide mb-1">M-Pesa Receipt Number</p>
                                <p class="text-xl font-bold text-green-700 tracking-wider"><?php echo htmlspecialchars($order['mpesa_receipt_number']); ?></p>
                            </div>
                            <div class="bg-white p-3 rounded-lg border border-green-200">
                                <p class="text-xs text-gray-500 uppercase tracking-wide mb-1">Amount Paid</p>
                                <p class="text-xl font-bold text-green-700">KES <?php echo number_format($order['total_amount'], 2); ?></p>
                            </div>
                            <div class="bg-white p-3 rounded-lg border border-green-200">
                                <p class="text-xs text-gray-500 uppercase tracking-wide mb-1">Customer Phone</p>
                                <p class="text-lg font-semibold text-green-700"><?php echo isset($order['mpesa_phone']) ? htmlspecialchars($order['mpesa_phone']) : 'N/A'; ?></p>
                            </div>
                            <div class="bg-white p-3 rounded-lg border border-green-200">
                                <p class="text-xs text-gray-500 uppercase tracking-wide mb-1">Transaction Date</p>
                                <p class="text-lg font-semibold text-green-700"><?php echo isset($order['mpesa_transaction_date']) ? date('d/m/Y H:i', strtotime($order['mpesa_transaction_date'])) : 'N/A'; ?></p>
                            </div>
                        </div>
                    </div>
                <?php endif; ?>

                <!-- Customer Info -->
                <div class="mb-6">
                    <h3 class="font-semibold text-gray-800 mb-2">Customer Information</h3>
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div>
                            <p class="text-sm text-gray-600">Name</p>
                            <p class="font-medium">
                                <?php
                                if (isset($shipping_address['first_name']) && isset($shipping_address['last_name'])) {
                                    echo htmlspecialchars($shipping_address['first_name'] . ' ' . $shipping_address['last_name']);
                                } elseif (isset($shipping_address['first_name'])) {
                                    echo htmlspecialchars($shipping_address['first_name']);
                                } else {
                                    echo 'Walk-in Customer';
                                }
                                ?>
                            </p>
                        </div>
                        <div>
                            <p class="text-sm text-gray-600">Phone</p>
                            <p class="font-medium">
                                <?php echo isset($shipping_address['phone']) ? htmlspecialchars($shipping_address['phone']) : 'N/A'; ?>
                            </p>
                        </div>
                        <?php if (isset($shipping_address['email']) && $shipping_address['email']): ?>
                            <div>
                                <p class="text-sm text-gray-600">Email</p>
                                <p class="font-medium"><?php echo htmlspecialchars($shipping_address['email']); ?></p>
                            </div>
                        <?php endif; ?>
                        <div>
                            <p class="text-sm text-gray-600">Payment Method</p>
                            <p class="font-medium">
                                <?php if ($order['payment_method'] === 'mpesa'): ?>
                                    <span class="inline-flex items-center text-green-600 font-semibold">
                                        <i class="fas fa-mobile-alt mr-2"></i>M-Pesa
                                    </span>
                                <?php else: ?>
                                    <?php echo ucfirst($order['payment_method']); ?>
                                <?php endif; ?>
                            </p>
                        </div>
                    </div>
                </div>

                <!-- Items Table -->
                <div class="mb-6">
                    <h3 class="font-semibold text-gray-800 mb-4">Items Purchased</h3>
                    <table class="w-full border-collapse">
                        <thead>
                            <tr class="bg-gray-50">
                                <th class="border border-gray-300 px-4 py-2 text-left">Item</th>
                                <th class="border border-gray-300 px-4 py-2 text-right">Qty</th>
                                <th class="border border-gray-300 px-4 py-2 text-right">Price</th>
                                <th class="border border-gray-300 px-4 py-2 text-right">Total</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($items as $item): ?>
                                <tr>
                                    <td class="border border-gray-300 px-4 py-2">
                                        <?php echo htmlspecialchars($item['product_name'] ?? 'Product #' . $item['product_id']); ?>
                                    </td>
                                    <td class="border border-gray-300 px-4 py-2 text-right"><?php echo $item['quantity']; ?></td>
                                    <td class="border border-gray-300 px-4 py-2 text-right">KES <?php echo number_format($item['unit_price'], 2); ?></td>
                                    <td class="border border-gray-300 px-4 py-2 text-right">KES <?php echo number_format($item['total_price'], 2); ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>

                <!-- Totals -->
                <div class="mt-8">
                    <div class="space-y-2 max-w-md ml-auto">
                        <div class="flex justify-between">
                            <span class="text-gray-600">Subtotal:</span>
                            <span class="font-semibold">KES <?php echo number_format($order['subtotal'], 2); ?></span>
                        </div>
                        <div class="flex justify-between">
                            <span class="text-gray-600">Tax (16%):</span>
                            <span class="font-semibold">KES <?php echo number_format($order['tax_amount'], 2); ?></span>
                        </div>
                        <div class="flex justify-between text-xl font-bold border-t border-gray-300 pt-2">
                            <span>Total Amount:</span>
                            <span class="text-blue-700">KES <?php echo number_format($order['total_amount'], 2); ?></span>
                        </div>
                    </div>
                </div>

                <!-- Notes -->
                <?php if (isset($shipping_address['notes']) && $shipping_address['notes']): ?>
                    <div class="mt-8 pt-6 border-t border-gray-300">
                        <h4 class="font-semibold text-gray-800 mb-2">Notes</h4>
                        <p class="text-gray-600"><?php echo nl2br(htmlspecialchars($shipping_address['notes'])); ?></p>
                    </div>
                <?php endif; ?>

                <!-- Footer -->
                <div class="mt-12 pt-6 border-t border-gray-300 text-center text-gray-500 text-sm">
                    <p>Thank you for your business!</p>
                    <p>Items sold are not returnable unless defective</p>
                    <p class="mt-4">Receipt ID: <?php echo $order['order_number']; ?></p>
                </div>
            </div>

            <!-- Action Buttons -->
            <div class="mt-8 flex justify-center space-x-4 print:hidden">
                <a href="index.php" class="bg-green-600 text-white px-6 py-3 rounded-lg hover:bg-green-700">
                    <i class="fas fa-cash-register mr-2"></i>Start New Sale
                </a>
                <a href="../orders/view.php?id=<?php echo $order_id; ?>" class="bg-blue-600 text-white px-6 py-3 rounded-lg hover:bg-blue-700">
                    <i class="fas fa-eye mr-2"></i>View Order Details
                </a>
                <a href="history.php" class="bg-gray-600 text-white px-6 py-3 rounded-lg hover:bg-gray-700">
                    <i class="fas fa-history mr-2"></i>Sales History
                </a>
            </div>
        </div>
    </div>

    <style>
        @media print {
            body * {
                visibility: hidden;
            }

            .print\:shadow-none,
            .print\:shadow-none * {
                visibility: visible;
            }

            .print\:shadow-none {
                position: absolute;
                left: 0;
                top: 0;
                width: 100%;
                box-shadow: none !important;
                border: none !important;
            }

            .print\:shadow-none .print-hidden {
                display: none !important;
            }

            /* Print styles for M-Pesa section */
            .print\:shadow-none .bg-gradient-to-r {
                -webkit-print-color-adjust: exact;
                print-color-adjust: exact;
            }

            .print\:shadow-none .border-2 {
                border: 2px solid #22c55e !important;
            }
        }
    </style>

    <script>
        function printMpesaReceipt() {
            // Create a print-friendly version of M-Pesa receipt
            const mpesaSection = document.querySelector('.bg-gradient-to-r.from-green-50');
            if (!mpesaSection) {
                alert('No M-Pesa payment details found');
                return;
            }

            // Create print window
            const printWindow = window.open('', '_blank', 'width=400,height=600');
            printWindow.document.write(`
                <!DOCTYPE html>
                <html>
                <head>
                    <title>M-Pesa Receipt - <?php echo htmlspecialchars($store_name); ?></title>
                    <style>
                        body {
                            font-family: Arial, sans-serif;
                            padding: 20px;
                            margin: 0;
                        }
                        .header {
                            text-align: center;
                            margin-bottom: 20px;
                            border-bottom: 2px solid #22c55e;
                            padding-bottom: 10px;
                        }
                        .store-name {
                            font-size: 24px;
                            font-weight: bold;
                            color: #1f2937;
                        }
                        .receipt-title {
                            font-size: 18px;
                            color: #22c55e;
                            margin-top: 10px;
                        }
                        .mpesa-details {
                            margin: 20px 0;
                        }
                        .detail-row {
                            display: flex;
                            justify-content: space-between;
                            margin: 10px 0;
                            padding: 8px;
                            background: #f0fdf4;
                            border: 1px solid #22c55e;
                            border-radius: 4px;
                        }
                        .detail-label {
                            font-size: 12px;
                            color: #6b7280;
                            text-transform: uppercase;
                        }
                        .detail-value {
                            font-size: 16px;
                            font-weight: bold;
                            color: #1f2937;
                        }
                        .receipt-number {
                            font-size: 28px;
                            font-weight: bold;
                            color: #22c55e;
                            text-align: center;
                            margin: 20px 0;
                            padding: 15px;
                            background: #dcfce7;
                            border: 2px dashed #22c55e;
                            border-radius: 8px;
                        }
                        .footer {
                            text-align: center;
                            margin-top: 30px;
                            padding-top: 20px;
                            border-top: 1px solid #e5e7eb;
                            color: #6b7280;
                            font-size: 12px;
                        }
                        .divider {
                            border-top: 1px dashed #e5e7eb;
                            margin: 15px 0;
                        }
                    </style>
                </head>
                <body>
                    <div class="header">
                        <div class="store-name"><?php echo htmlspecialchars($store_name); ?></div>
                        <div class="receipt-title">M-Pesa Payment Receipt</div>
                    </div>

                    <div class="receipt-number">
                        <?php echo htmlspecialchars($order['mpesa_receipt_number']); ?>
                    </div>

                    <div class="mpesa-details">
                        <div class="detail-row">
                            <span class="detail-label">Amount Paid</span>
                            <span class="detail-value">KES <?php echo number_format($order['total_amount'], 2); ?></span>
                        </div>
                        <div class="detail-row">
                            <span class="detail-label">Customer Name</span>
                            <span class="detail-value"><?php 
                                if (isset($shipping_address['first_name']) && isset($shipping_address['last_name'])) {
                                    echo htmlspecialchars($shipping_address['first_name'] . ' ' . $shipping_address['last_name']);
                                } elseif (isset($shipping_address['first_name'])) {
                                    echo htmlspecialchars($shipping_address['first_name']);
                                } else {
                                    echo 'Walk-in Customer';
                                }
                            ?></span>
                        </div>
                        <div class="detail-row">
                            <span class="detail-label">Phone Number</span>
                            <span class="detail-value"><?php echo isset($order['mpesa_phone']) ? htmlspecialchars($order['mpesa_phone']) : 'N/A'; ?></span>
                        </div>
                        <div class="detail-row">
                            <span class="detail-label">Transaction Date</span>
                            <span class="detail-value"><?php echo isset($order['mpesa_transaction_date']) ? date('d/m/Y H:i', strtotime($order['mpesa_transaction_date'])) : 'N/A'; ?></span>
                        </div>
                        <div class="detail-row">
                            <span class="detail-label">Order Number</span>
                            <span class="detail-value"><?php echo htmlspecialchars($order['order_number']); ?></span>
                        </div>
                    </div>

                    <div class="divider"></div>

                    <div class="footer">
                        <p>Thank you for your purchase!</p>
                        <p>Items sold are not returnable unless defective</p>
                        <p>Receipt ID: <?php echo htmlspecialchars($order['mpesa_receipt_number']); ?></p>
                        <p><?php echo date('d/m/Y H:i'); ?></p>
                    </div>
                </body>
                </html>
            `);
            printWindow.document.close();
            printWindow.print();
        }
    </script>
</body>

</html>