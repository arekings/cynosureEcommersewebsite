<?php
/**
 * M-Pesa Payment Flow Test
 * This file tests the M-Pesa payment integration
 */

$page_title = "M-Pesa Payment Test";
include 'header.php';
include 'auth-config.php';

// Redirect if not logged in
if (!isLoggedIn()) {
    header('Location: login.php');
    exit;
}

$user = getCurrentUser();
$test_results = [];
$errors = [];

// Test 1: Check M-Pesa Configuration
try {
    include 'mpesa-config.php';
    $mpesa = new Mpesa();
    $config = $mpesa->getConfig();
    
    $test_results[] = [
        'name' => 'M-Pesa Configuration',
        'status' => 'success',
        'message' => 'Configuration loaded successfully',
        'details' => [
            'Environment' => $config['environment'],
            'Shortcode' => $config['shortcode'],
            'Callback URL' => $config['callbackUrl']
        ]
    ];
} catch (Exception $e) {
    $errors[] = 'M-Pesa Configuration Error: ' . $e->getMessage();
    $test_results[] = [
        'name' => 'M-Pesa Configuration',
        'status' => 'error',
        'message' => $e->getMessage()
    ];
}

// Test 2: Check Database Connection
try {
    include 'database.php';
    $database = new Database();
    $conn = $database->getConnection();
    
    // Check if mpesa_transactions table exists
    $query = "SHOW TABLES LIKE 'mpesa_transactions'";
    $stmt = $conn->prepare($query);
    $stmt->execute();
    
    if ($stmt->rowCount() > 0) {
        $test_results[] = [
            'name' => 'Database Connection',
            'status' => 'success',
            'message' => 'Database connected and mpesa_transactions table exists'
        ];
    } else {
        $errors[] = 'mpesa_transactions table does not exist';
        $test_results[] = [
            'name' => 'Database Connection',
            'status' => 'error',
            'message' => 'mpesa_transactions table does not exist'
        ];
    }
} catch (Exception $e) {
    $errors[] = 'Database Error: ' . $e->getMessage();
    $test_results[] = [
        'name' => 'Database Connection',
        'status' => 'error',
        'message' => $e->getMessage()
    ];
}

// Test 3: Phone Number Formatting
try {
    include 'mpesa-config.php';
    $mpesa = new Mpesa();
    
    $test_phones = [
        '0712345678' => '254712345678',
        '254712345678' => '254712345678',
        '+254712345678' => '254712345678',
        '712345678' => '254712345678'
    ];
    
    $formatting_results = [];
    $all_correct = true;
    
    foreach ($test_phones as $input => $expected) {
        $formatted = $mpesa->formatPhoneNumber($input);
        $is_correct = $formatted === $expected;
        $all_correct = $all_correct && $is_correct;
        
        $formatting_results[] = [
            'input' => $input,
            'expected' => $expected,
            'actual' => $formatted,
            'correct' => $is_correct
        ];
    }
    
    $test_results[] = [
        'name' => 'Phone Number Formatting',
        'status' => $all_correct ? 'success' : 'warning',
        'message' => $all_correct ? 'All phone numbers formatted correctly' : 'Some phone numbers not formatted correctly',
        'details' => $formatting_results
    ];
} catch (Exception $e) {
    $errors[] = 'Phone Formatting Error: ' . $e->getMessage();
    $test_results[] = [
        'name' => 'Phone Number Formatting',
        'status' => 'error',
        'message' => $e->getMessage()
    ];
}

// Test 4: User Phone Number
$user_phone = $user['phone'] ?? '';
if ($user_phone) {
    include 'mpesa-config.php';
    $mpesa = new Mpesa();
    $formatted_phone = $mpesa->formatPhoneNumber($user_phone);
    
    $is_valid = strlen($formatted_phone) === 12 && substr($formatted_phone, 0, 3) === '254';
    
    $test_results[] = [
        'name' => 'User Phone Number',
        'status' => $is_valid ? 'success' : 'warning',
        'message' => $is_valid ? 'User phone number is valid for M-Pesa' : 'User phone number may not be valid for M-Pesa',
        'details' => [
            'Original' => $user_phone,
            'Formatted' => $formatted_phone,
            'Valid' => $is_valid ? 'Yes' : 'No'
        ]
    ];
} else {
    $test_results[] = [
        'name' => 'User Phone Number',
        'status' => 'warning',
        'message' => 'User does not have a phone number set'
    ];
}

// Test 5: Recent M-Pesa Transactions
try {
    include 'database.php';
    $database = new Database();
    $conn = $database->getConnection();
    
    $query = "SELECT * FROM mpesa_transactions ORDER BY created_at DESC LIMIT 5";
    $stmt = $conn->prepare($query);
    $stmt->execute();
    $transactions = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    if (count($transactions) > 0) {
        $test_results[] = [
            'name' => 'Recent M-Pesa Transactions',
            'status' => 'success',
            'message' => 'Found ' . count($transactions) . ' recent transactions',
            'details' => $transactions
        ];
    } else {
        $test_results[] = [
            'name' => 'Recent M-Pesa Transactions',
            'status' => 'info',
            'message' => 'No M-Pesa transactions found yet'
        ];
    }
} catch (Exception $e) {
    $errors[] = 'Transaction Query Error: ' . $e->getMessage();
    $test_results[] = [
        'name' => 'Recent M-Pesa Transactions',
        'status' => 'error',
        'message' => $e->getMessage()
    ];
}
?>

<div class="container mx-auto px-4 py-8">
    <div class="max-w-4xl mx-auto">
        <div class="flex items-center mb-6">
            <a href="checkout.php" class="text-blue-600 hover:text-blue-800 mr-4">
                <i class="fas fa-arrow-left"></i>
            </a>
            <h1 class="text-3xl font-bold text-gray-800">M-Pesa Payment Test</h1>
        </div>

        <?php if (!empty($errors)): ?>
            <div class="bg-red-50 border border-red-200 rounded-lg p-4 mb-6">
                <h3 class="text-red-800 font-semibold mb-2">
                    <i class="fas fa-exclamation-triangle mr-2"></i>Errors Found
                </h3>
                <ul class="text-red-700 text-sm space-y-1">
                    <?php foreach ($errors as $error): ?>
                        <li><?php echo htmlspecialchars($error); ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>

        <div class="space-y-4">
            <?php foreach ($test_results as $result): ?>
                <div class="bg-white rounded-lg shadow-sm p-6">
                    <div class="flex items-center justify-between mb-4">
                        <h3 class="text-lg font-semibold"><?php echo htmlspecialchars($result['name']); ?></h3>
                        <span class="px-3 py-1 rounded-full text-sm font-medium
                            <?php
                            switch ($result['status']) {
                                case 'success':
                                    echo 'bg-green-100 text-green-800';
                                    break;
                                case 'error':
                                    echo 'bg-red-100 text-red-800';
                                    break;
                                case 'warning':
                                    echo 'bg-yellow-100 text-yellow-800';
                                    break;
                                default:
                                    echo 'bg-gray-100 text-gray-800';
                            }
                            ?>">
                            <?php echo ucfirst($result['status']); ?>
                        </span>
                    </div>
                    <p class="text-gray-600 mb-4"><?php echo htmlspecialchars($result['message']); ?></p>
                    
                    <?php if (isset($result['details'])): ?>
                        <div class="bg-gray-50 rounded-lg p-4">
                            <h4 class="text-sm font-medium text-gray-700 mb-2">Details:</h4>
                            <?php if (is_array($result['details'])): ?>
                                <?php if (isset($result['details'][0]) && isset($result['details'][0]['input'])): ?>
                                    <!-- Phone formatting results -->
                                    <table class="w-full text-sm">
                                        <thead>
                                            <tr class="border-b">
                                                <th class="text-left py-2">Input</th>
                                                <th class="text-left py-2">Expected</th>
                                                <th class="text-left py-2">Actual</th>
                                                <th class="text-left py-2">Status</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php foreach ($result['details'] as $detail): ?>
                                                <tr class="border-b">
                                                    <td class="py-2"><?php echo htmlspecialchars($detail['input']); ?></td>
                                                    <td class="py-2"><?php echo htmlspecialchars($detail['expected']); ?></td>
                                                    <td class="py-2"><?php echo htmlspecialchars($detail['actual']); ?></td>
                                                    <td class="py-2">
                                                        <?php if ($detail['correct']): ?>
                                                            <span class="text-green-600"><i class="fas fa-check"></i></span>
                                                        <?php else: ?>
                                                            <span class="text-red-600"><i class="fas fa-times"></i></span>
                                                        <?php endif; ?>
                                                    </td>
                                                </tr>
                                            <?php endforeach; ?>
                                        </tbody>
                                    </table>
                                <?php elseif (isset($result['details'][0]) && isset($result['details'][0]['merchant_request_id'])): ?>
                                    <!-- Transaction results -->
                                    <div class="space-y-2">
                                        <?php foreach ($result['details'] as $detail): ?>
                                            <div class="border-b pb-2">
                                                <p class="text-sm"><strong>Order:</strong> <?php echo htmlspecialchars($detail['order_id'] ?? 'N/A'); ?></p>
                                                <p class="text-sm"><strong>Status:</strong> <?php echo htmlspecialchars($detail['status'] ?? 'N/A'); ?></p>
                                                <p class="text-sm"><strong>Phone:</strong> <?php echo htmlspecialchars($detail['phone_number'] ?? 'N/A'); ?></p>
                                                <p class="text-sm"><strong>Amount:</strong> KES <?php echo number_format($detail['amount'] ?? 0, 2); ?></p>
                                                <p class="text-sm"><strong>Created:</strong> <?php echo htmlspecialchars($detail['created_at'] ?? 'N/A'); ?></p>
                                            </div>
                                        <?php endforeach; ?>
                                    </div>
                                <?php else: ?>
                                    <!-- Key-value details -->
                                    <dl class="grid grid-cols-2 gap-2 text-sm">
                                        <?php foreach ($result['details'] as $key => $value): ?>
                                            <dt class="text-gray-600"><?php echo htmlspecialchars($key); ?>:</dt>
                                            <dd class="font-medium"><?php echo htmlspecialchars($value); ?></dd>
                                        <?php endforeach; ?>
                                    </dl>
                                <?php endif; ?>
                            <?php else: ?>
                                <p class="text-sm text-gray-600"><?php echo htmlspecialchars($result['details']); ?></p>
                            <?php endif; ?>
                        </div>
                    <?php endif; ?>
                </div>
            <?php endforeach; ?>
        </div>

        <div class="mt-8 bg-blue-50 border border-blue-200 rounded-lg p-6">
            <h3 class="text-lg font-semibold text-blue-800 mb-4">
                <i class="fas fa-info-circle mr-2"></i>How to Test M-Pesa Payment
            </h3>
            <ol class="text-blue-700 space-y-2 list-decimal list-inside">
                <li>Add items to your cart</li>
                <li>Go to checkout page</li>
                <li>Ensure your phone number is correct (format: 2547XXXXXXXX or 07XXXXXXXX)</li>
                <li>Select M-Pesa as payment method</li>
                <li>Click "Complete Order"</li>
                <li>You should receive an M-Pesa prompt on your phone</li>
                <li>Enter your M-Pesa PIN to complete payment</li>
                <li>Wait for payment confirmation</li>
            </ol>
        </div>
    </div>
</div>

<?php include 'footer.php'; ?>
