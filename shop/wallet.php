<?php
// Start session at the very beginning
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$page_title = "My Wallet";
include 'header.php';
include '../auth-config.php';
include '../database.php';

// Require login
requireLogin('wallet.php');

$database = new Database();
$conn = $database->getConnection();
$user = getCurrentUser();

// Get wallet balance
$wallet_balance = 0;
try {
    $query = "SELECT wallet_balance FROM users WHERE id = :user_id";
    $stmt = $conn->prepare($query);
    $stmt->bindParam(':user_id', $user['id']);
    $stmt->execute();
    $user_data = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($user_data && isset($user_data['wallet_balance'])) {
        $wallet_balance = floatval($user_data['wallet_balance']);
    }
} catch (Exception $e) {
    error_log("Wallet balance error: " . $e->getMessage());
}
?>

<div class="container mx-auto px-4 py-8">
    <div class="max-w-2xl mx-auto">
        <h1 class="text-3xl font-bold text-gray-800 mb-8">My Wallet</h1>

        <!-- Wallet Balance Card -->
        <div class="bg-gradient-to-r from-blue-500 to-blue-600 rounded-lg p-6 text-white mb-6">
            <div class="flex justify-between items-center">
                <div>
                    <p class="text-blue-100">Current Balance</p>
                    <p class="text-3xl font-bold">KES <?php echo number_format($wallet_balance, 2); ?></p>
                </div>
                <div class="text-4xl">
                    <i class="fas fa-wallet"></i>
                </div>
            </div>
        </div>

        <!-- Wallet Actions -->
        <div class="grid grid-cols-1 md:grid-cols-2 gap-6 mb-8">
            <div class="bg-white rounded-lg shadow-sm p-6 text-center">
                <div class="w-12 h-12 bg-green-100 rounded-full flex items-center justify-center mx-auto mb-4">
                    <i class="fas fa-plus text-green-600 text-xl"></i>
                </div>
                <h3 class="font-semibold text-gray-800 mb-2">Add Funds</h3>
                <p class="text-gray-600 text-sm mb-4">Top up your wallet balance</p>
                <button class="bg-green-600 text-white px-4 py-2 rounded-lg hover:bg-green-700 transition-colors">
                    Add Money
                </button>
            </div>

            <div class="bg-white rounded-lg shadow-sm p-6 text-center">
                <div class="w-12 h-12 bg-blue-100 rounded-full flex items-center justify-center mx-auto mb-4">
                    <i class="fas fa-history text-blue-600 text-xl"></i>
                </div>
                <h3 class="font-semibold text-gray-800 mb-2">Transaction History</h3>
                <p class="text-gray-600 text-sm mb-4">View your wallet transactions</p>
                <button class="bg-blue-600 text-white px-4 py-2 rounded-lg hover:bg-blue-700 transition-colors">
                    View History
                </button>
            </div>
        </div>

        <!-- Wallet Tips -->
        <div class="bg-yellow-50 border border-yellow-200 rounded-lg p-6">
            <h3 class="font-semibold text-yellow-800 mb-3">About Your Wallet</h3>
            <ul class="text-yellow-700 text-sm space-y-2">
                <li class="flex items-start">
                    <i class="fas fa-check-circle mt-1 mr-2 text-yellow-600"></i>
                    <span>Use your wallet balance for faster checkout</span>
                </li>
                <li class="flex items-start">
                    <i class="fas fa-check-circle mt-1 mr-2 text-yellow-600"></i>
                    <span>Get refunds directly to your wallet</span>
                </li>
                <li class="flex items-start">
                    <i class="fas fa-check-circle mt-1 mr-2 text-yellow-600"></i>
                    <span>Wallet funds never expire</span>
                </li>
            </ul>
        </div>
    </div>
</div>

<?php include 'footer.php'; ?>