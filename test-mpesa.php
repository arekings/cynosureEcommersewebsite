<?php
// test-mpesa.php
error_reporting(E_ALL);
ini_set('display_errors', 1);

include 'config.php';
include 'database.php';
include 'mpesa-config.php';

echo "<!DOCTYPE html>
<html>
<head>
    <title>M-Pesa Test</title>
    <style>
        body { font-family: Arial, sans-serif; margin: 20px; }
        .success { color: green; }
        .error { color: red; }
        .info { color: blue; }
        pre { background: #f5f5f5; padding: 10px; border-radius: 5px; }
    </style>
</head>
<body>
    <h1>M-Pesa Configuration Test</h1>";

try {
    $database = new Database();
    $conn = $database->getConnection();
    $mpesa = new Mpesa();

    echo "<h2>1. Basic Setup</h2>";
    echo "<p>SITE_URL: " . (defined('SITE_URL') ? SITE_URL : 'NOT DEFINED') . "</p>";
    echo "<p>PHP Version: " . phpversion() . "</p>";
    echo "<p>cURL: " . (function_exists('curl_init') ? 'Enabled' : 'Disabled') . "</p>";

    echo "<h2>2. Testing M-Pesa API Connection</h2>";
    $testResult = $mpesa->testConnection();

    echo "<pre>";
    print_r($testResult);
    echo "</pre>";

    if ($testResult['success']) {
        echo "<p class='success'>✓ Connected to M-Pesa API successfully!</p>";

        echo "<h2>3. Testing STK Push (1 KES Test)</h2>";

        // IMPORTANT: Change this to your actual phone number
        $testPhone = "254742771603"; // REPLACE WITH YOUR ACTUAL PHONE
        $testAmount = 1;
        $testReference = "TEST-" . date('YmdHis');
        $testDescription = "M-Pesa POS Test";

        echo "<p>Phone: $testPhone</p>";
        echo "<p>Amount: KES $testAmount</p>";
        echo "<p>Reference: $testReference</p>";
        echo "<p>Description: $testDescription</p>";

        $response = $mpesa->stkPush($testPhone, $testAmount, $testReference, $testDescription);

        echo "<h3>STK Push Response:</h3>";
        echo "<pre>";
        print_r($response);
        echo "</pre>";

        if (isset($response['error'])) {
            echo "<p class='error'>✗ STK Push Failed: " . htmlspecialchars($response['error']) . "</p>";

            // Get detailed error
            $lastError = $mpesa->getLastError();
            if ($lastError) {
                echo "<p class='error'>Last Error: " . htmlspecialchars($lastError) . "</p>";
            }

            // Common solutions
            echo "<h3>Troubleshooting:</h3>";
            echo "<ol>";
            echo "<li>Check if ngrok is running: <code>ngrok http 80</code></li>";
            echo "<li>Test ngrok URL in browser: " . (defined('SITE_URL') ? SITE_URL . '/mpesa-callback.php' : '') . "</li>";
            echo "<li>Verify M-Pesa credentials in mpesa-config.php</li>";
            echo "<li>Ensure phone number is correct: $testPhone</li>";
            echo "<li>Check Daraja portal for IP whitelisting</li>";
            echo "</ol>";
        } else {
            echo "<p class='success'>✓ STK Push initiated successfully!</p>";
            if (isset($response['ResponseCode']) && $response['ResponseCode'] == '0') {
                echo "<p class='success'>Check your phone for the M-Pesa prompt</p>";
                echo "<p>MerchantRequestID: " . $response['MerchantRequestID'] . "</p>";
                echo "<p>CheckoutRequestID: " . $response['CheckoutRequestID'] . "</p>";
            }
        }
    } else {
        echo "<p class='error'>✗ Failed to connect to M-Pesa API</p>";
        echo "<p>Error: " . htmlspecialchars($testResult['message']) . "</p>";

        // Check common issues
        echo "<h3>Common Issues:</h3>";
        echo "<ul>";
        echo "<li>Wrong Consumer Key/Secret</li>";
        echo "<li>No internet connection to safaricom.co.ke</li>";
        echo "<li>IP not whitelisted in Daraja portal</li>";
        echo "<li>cURL not enabled in PHP</li>";
        echo "</ul>";
    }

    echo "<h2>4. Database Test</h2>";
    try {
        $stmt = $conn->query("SELECT 1 as test");
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        if ($result['test'] == 1) {
            echo "<p class='success'>✓ Database connection successful</p>";
        }
    } catch (Exception $e) {
        echo "<p class='error'>✗ Database error: " . htmlspecialchars($e->getMessage()) . "</p>";
    }
} catch (Exception $e) {
    echo "<p class='error'>✗ Setup Error: " . htmlspecialchars($e->getMessage()) . "</p>";
}

echo "</body></html>";
