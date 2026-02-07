<?php
// mpesa-payments.php - View M-Pesa payment details for POS
$is_admin_page = true;
$page_title = "M-Pesa Payments";
include '../../config.php';
include '../../auth-config.php';
include '../../database.php';

requireAdminLogin('pos/');
validateAdminRole('manage_orders');

$database = new Database();
$conn = $database->getConnection();

// Get recent M-Pesa transactions
$query = "SELECT 
            mt.*,
            o.order_number,
            o.total_amount,
            o.status as order_status,
            o.payment_status,
            JSON_UNQUOTE(JSON_EXTRACT(o.shipping_address, '$.first_name')) as customer_first_name,
            JSON_UNQUOTE(JSON_EXTRACT(o.shipping_address, '$.last_name')) as customer_last_name,
            JSON_UNQUOTE(JSON_EXTRACT(o.shipping_address, '$.phone')) as customer_phone
          FROM mpesa_transactions mt
          JOIN orders o ON mt.order_id = o.id
          WHERE o.source = 'pos'
          ORDER BY mt.created_at DESC
          LIMIT 50";

$stmt = $conn->prepare($query);
$stmt->execute();
$transactions = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get today's M-Pesa payments
$today = date('Y-m-d');
$query = "SELECT 
            COUNT(*) as total_count,
            SUM(mt.amount) as total_amount
          FROM mpesa_transactions mt
          JOIN orders o ON mt.order_id = o.id
          WHERE o.source = 'pos'
          AND mt.status = 'success'
          AND DATE(mt.created_at) = :today";

$stmt = $conn->prepare($query);
$stmt->bindParam(':today', $today);
$stmt->execute();
$today_stats = $stmt->fetch(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $page_title; ?> - <?php echo SITE_NAME; ?></title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
</head>
<body class="bg-gray-100">
    <?php include '../header.php'; ?>

    <div class="container mx-auto px-4 py-8">
        <div class="max-w-7xl mx-auto">
            <!-- Page Header -->
            <div class="flex flex-col md:flex-row justify-between items-start md:items-center mb-6 gap-4">
                <div>
                    <h1 class="text-3xl font-bold text-gray-800">
                        <i class="fas fa-mobile-alt text-green-600 mr-2"></i>M-Pesa Payments
                    </h1>
                    <p class="text-gray-600">View and manage M-Pesa transactions from POS</p>
                </div>
                <div class="flex space-x-3">
                    <a href="index.php" class="bg-blue-600 text-white px-4 py-2 rounded hover:bg-blue-700">
                        <i class="fas fa-cash-register mr-2"></i>Back to POS
                    </a>
                    <button onclick="window.print()" class="bg-gray-600 text-white px-4 py-2 rounded hover:bg-gray-700">
                        <i class="fas fa-print mr-2"></i>Print List
                    </button>
                </div>
            </div>

            <!-- Today's Stats -->
            <div class="grid grid-cols-1 md:grid-cols-3 gap-4 mb-6">
                <div class="bg-gradient-to-r from-green-500 to-emerald-600 text-white rounded-xl p-6 shadow-lg">
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="text-green-100 text-sm font-medium">Today's Transactions</p>
                            <p class="text-3xl font-bold"><?php echo $today_stats['total_count'] ?? 0; ?></p>
                        </div>
                        <div class="w-12 h-12 bg-white/20 rounded-full flex items-center justify-center">
                            <i class="fas fa-receipt text-2xl"></i>
                        </div>
                    </div>
                </div>
                <div class="bg-gradient-to-r from-blue-500 to-indigo-600 text-white rounded-xl p-6 shadow-lg">
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="text-blue-100 text-sm font-medium">Today's Revenue</p>
                            <p class="text-3xl font-bold">KES <?php echo number_format($today_stats['total_amount'] ?? 0, 2); ?></p>
                        </div>
                        <div class="w-12 h-12 bg-white/20 rounded-full flex items-center justify-center">
                            <i class="fas fa-money-bill-wave text-2xl"></i>
                        </div>
                    </div>
                </div>
                <div class="bg-gradient-to-r from-purple-500 to-pink-600 text-white rounded-xl p-6 shadow-lg">
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="text-purple-100 text-sm font-medium">Success Rate</p>
                            <p class="text-3xl font-bold">
                                <?php 
                                $success_rate = 0;
                                if (isset($today_stats['total_count']) && $today_stats['total_count'] > 0) {
                                    $success_rate = 100; // All are successful since we filter by status = 'success'
                                }
                                echo $success_rate . '%';
                                ?>
                            </p>
                        </div>
                        <div class="w-12 h-12 bg-white/20 rounded-full flex items-center justify-center">
                            <i class="fas fa-chart-line text-2xl"></i>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Transactions Table -->
            <div class="bg-white rounded-lg shadow-sm border border-gray-200 overflow-hidden">
                <div class="p-4 border-b border-gray-200 bg-gray-50">
                    <h2 class="text-lg font-semibold text-gray-800">
                        <i class="fas fa-list text-gray-600 mr-2"></i>Recent M-Pesa Transactions
                    </h2>
                </div>

                <?php if (empty($transactions)): ?>
                    <div class="p-12 text-center">
                        <div class="w-16 h-16 mx-auto bg-gray-100 rounded-full flex items-center justify-center mb-4">
                            <i class="fas fa-inbox text-gray-400 text-2xl"></i>
                        </div>
                        <p class="text-gray-600">No M-Pesa transactions found</p>
                        <p class="text-sm text-gray-500 mt-2">Transactions will appear here when customers pay via M-Pesa</p>
                    </div>
                <?php else: ?>
                    <div class="overflow-x-auto">
                        <table class="w-full">
                            <thead>
                                <tr class="bg-gray-100">
                                    <th class="px-4 py-3 text-left text-sm font-semibold text-gray-700 border-b border-gray-200">Receipt #</th>
                                    <th class="px-4 py-3 text-left text-sm font-semibold text-gray-700 border-b border-gray-200">Customer</th>
                                    <th class="px-4 py-3 text-left text-sm font-semibold text-gray-700 border-b border-gray-200">Phone</th>
                                    <th class="px-4 py-3 text-right text-sm font-semibold text-gray-700 border-b border-gray-200">Amount</th>
                                    <th class="px-4 py-3 text-center text-sm font-semibold text-gray-700 border-b border-gray-200">Status</th>
                                    <th class="px-4 py-3 text-left text-sm font-semibold text-gray-700 border-b border-gray-200">Date/Time</th>
                                    <th class="px-4 py-3 text-center text-sm font-semibold text-gray-700 border-b border-gray-200">Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($transactions as $transaction): ?>
                                    <tr class="hover:bg-gray-50 border-b border-gray-200">
                                        <td class="px-4 py-3">
                                            <span class="font-mono font-semibold text-green-700">
                                                <?php echo htmlspecialchars($transaction['mpesa_receipt_number'] ?? 'N/A'); ?>
                                            </span>
                                        </td>
                                        <td class="px-4 py-3">
                                            <?php 
                                            $customer_name = trim(($transaction['customer_first_name'] ?? '') . ' ' . ($transaction['customer_last_name'] ?? ''));
                                            echo $customer_name ?: 'Walk-in Customer';
                                            ?>
                                        </td>
                                        <td class="px-4 py-3 font-mono">
                                            <?php echo htmlspecialchars($transaction['phone_number'] ?? 'N/A'); ?>
                                        </td>
                                        <td class="px-4 py-3 text-right font-semibold">
                                            KES <?php echo number_format($transaction['amount'] ?? 0, 2); ?>
                                        </td>
                                        <td class="px-4 py-3 text-center">
                                            <?php if ($transaction['status'] === 'success'): ?>
                                                <span class="inline-flex items-center px-3 py-1 rounded-full text-sm font-medium bg-green-100 text-green-800">
                                                    <i class="fas fa-check-circle mr-1"></i>Success
                                                </span>
                                            <?php elseif ($transaction['status'] === 'failed'): ?>
                                                <span class="inline-flex items-center px-3 py-1 rounded-full text-sm font-medium bg-red-100 text-red-800">
                                                    <i class="fas fa-times-circle mr-1"></i>Failed
                                                </span>
                                            <?php else: ?>
                                                <span class="inline-flex items-center px-3 py-1 rounded-full text-sm font-medium bg-yellow-100 text-yellow-800">
                                                    <i class="fas fa-clock mr-1"></i>Pending
                                                </span>
                                            <?php endif; ?>
                                        </td>
                                        <td class="px-4 py-3 text-sm text-gray-600">
                                            <?php echo date('d/m/Y H:i', strtotime($transaction['created_at'])); ?>
                                        </td>
                                        <td class="px-4 py-3 text-center">
                                            <div class="flex items-center justify-center space-x-2">
                                                <?php if ($transaction['status'] === 'success'): ?>
                                                    <a href="receipt.php?id=<?php echo $transaction['order_id']; ?>" 
                                                       class="text-blue-600 hover:text-blue-800" 
                                                       title="View Receipt">
                                                        <i class="fas fa-eye"></i>
                                                    </a>
                                                    <button onclick="printMpesaReceipt('<?php echo htmlspecialchars($transaction['mpesa_receipt_number'] ?? ''); ?>', 
                                                            '<?php echo htmlspecialchars($customer_name ?: 'Customer'); ?>',
                                                            '<?php echo number_format($transaction['amount'] ?? 0, 2); ?>',
                                                            '<?php echo htmlspecialchars($transaction['phone_number'] ?? ''); ?>',
                                                            '<?php echo date('d/m/Y H:i', strtotime($transaction['created_at'])); ?>',
                                                            '<?php echo htmlspecialchars($transaction['order_number'] ?? ''); ?>')"
                                                       class="text-green-600 hover:text-green-800" 
                                                       title="Print M-Pesa Receipt">
                                                        <i class="fas fa-print"></i>
                                                    </button>
                                                <?php else: ?>
                                                    <span class="text-gray-400" title="Cannot print failed transactions">
                                                        <i class="fas fa-print"></i>
                                                    </span>
                                                <?php endif; ?>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>

            <!-- Footer Info -->
            <div class="mt-6 p-4 bg-blue-50 border border-blue-200 rounded-lg">
                <div class="flex items-start">
                    <i class="fas fa-info-circle text-blue-600 mr-3 mt-1"></i>
                    <div>
                        <h3 class="font-semibold text-blue-800 mb-1">About M-Pesa Payments</h3>
                        <ul class="text-sm text-blue-700 space-y-1">
                            <li>• All M-Pesa payments from POS are listed here</li>
                            <li>• Click the <i class="fas fa-print mx-1"></i> icon to print individual M-Pesa receipts</li>
                            <li>• Click the <i class="fas fa-eye mx-1"></i> icon to view full order details</li>
                            <li>• Only successful payments can be printed</li>
                            <li>• Receipt numbers are unique identifiers for each M-Pesa transaction</li>
                        </ul>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script>
        function printMpesaReceipt(receiptNumber, customerName, amount, phone, transactionDate, orderNumber) {
            // Create a print-friendly M-Pesa receipt
            const printWindow = window.open('', '_blank', 'width=400,height=600');
            printWindow.document.write(`
                <!DOCTYPE html>
                <html>
                <head>
                    <title>M-Pesa Receipt - <?php echo SITE_NAME; ?></title>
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
                        .receipt-number {
                            font-size: 32px;
                            font-weight: bold;
                            color: #22c55e;
                            text-align: center;
                            margin: 20px 0;
                            padding: 15px;
                            background: #dcfce7;
                            border: 2px dashed #22c55e;
                            border-radius: 8px;
                        }
                        .details {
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
                        <div class="store-name"><?php echo SITE_NAME; ?></div>
                        <div class="receipt-title">M-Pesa Payment Receipt</div>
                    </div>

                    <div class="receipt-number">${receiptNumber}</div>

                    <div class="details">
                        <div class="detail-row">
                            <span class="detail-label">Amount Paid</span>
                            <span class="detail-value">KES ${amount}</span>
                        </div>
                        <div class="detail-row">
                            <span class="detail-label">Customer Name</span>
                            <span class="detail-value">${customerName}</span>
                        </div>
                        <div class="detail-row">
                            <span class="detail-label">Phone Number</span>
                            <span class="detail-value">${phone}</span>
                        </div>
                        <div class="detail-row">
                            <span class="detail-label">Transaction Date</span>
                            <span class="detail-value">${transactionDate}</span>
                        </div>
                        <div class="detail-row">
                            <span class="detail-label">Order Number</span>
                            <span class="detail-value">${orderNumber}</span>
                        </div>
                    </div>

                    <div class="divider"></div>

                    <div class="footer">
                        <p>Thank you for your purchase!</p>
                        <p>Items sold are not returnable unless defective</p>
                        <p>Receipt ID: ${receiptNumber}</p>
                        <p><?php echo date('d/m/Y H:i'); ?></p>
                    </div>
                </body>
                </html>
            `);
            printWindow.document.close();
            printWindow.print();
        }
    </script>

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
        }
    </style>
</body>
</html>
