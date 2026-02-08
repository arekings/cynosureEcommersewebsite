<?php
// mpesa-config.php
if (!class_exists('Mpesa')) {
    class Mpesa
    {
        private $consumerKey;
        private $consumerSecret;
        private $shortcode;
        private $passkey;
        private $callbackUrl;
        private $environment;
        private $accessToken;
        private $tokenExpiry;
        private $lastError;
        private $initiatorName;
        private $securityCredential;

        public function __construct()
        {
            if (!defined('SITE_URL')) {
                // CHANGE THIS TO YOUR LIVE DOMAIN
                define('SITE_URL', 'https://cyposuremarket.com'); 
            }

            // For testing, you can temporarily use this to see current URL
            if (!defined('CURRENT_URL')) {
                $protocol = isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? 'https' : 'http';
                define('CURRENT_URL', $protocol . '://' . $_SERVER['HTTP_HOST']);
            }

            // ==============================================
            // LIVE CREDENTIALS - REPLACE WITH YOUR ACTUAL LIVE CREDENTIALS
            // ==============================================
            $this->consumerKey = '1FQKqsoMoyCvPNjl3zqyMBhoFMDPSymNcSkfdlgEv0jY7Jvu';
            $this->consumerSecret = 'D3n5AcsFUbhvZOPIGaLZRzIMf4bAzI8kl0RCSGdTS5cMjGNvKvkbfd2yPH1mQZgi';
            $this->shortcode = '3573717'; 
            $this->passkey = '5d98c77b66c8aa0caabb79efac23eae5ef88c75cfbc03f1e2ce9510b868d6437'; 
            $this->initiatorName = 'YOUR_INITIATOR_NAME'; 
            $this->securityCredential = 'YOUR_ENCRYPTED_SECURITY_CREDENTIAL'; 

            $this->environment = 'live'; // CHANGED FROM 'sandbox' TO 'live'

            // Callback URL - M-Pesa will send payment notifications here
            // Remove trailing slash from SITE_URL to avoid double slashes
            $siteUrl = rtrim(SITE_URL, '/');
            $this->callbackUrl = $siteUrl . '/mpesa-callback.php';

            error_log("M-Pesa Configuration Loaded:");
            error_log("Environment: " . $this->environment);
            error_log("Site URL: " . SITE_URL);
            error_log("Callback URL: " . $this->callbackUrl);
            error_log("Current URL: " . CURRENT_URL);

            $this->accessToken = null;
            $this->tokenExpiry = null;
            $this->lastError = null;
        }

        // Public method to get current configuration
        public function getConfig()
        {
            return [
                'environment' => $this->environment,
                'shortcode' => $this->shortcode,
                'callbackUrl' => $this->callbackUrl,
                'siteUrl' => SITE_URL
            ];
        }

     
        public function testConnection()
        {
            $token = $this->getAccessToken();

            error_log("M-Pesa Connection Test:");
            error_log("Environment: " . $this->environment);
            error_log("Success: " . ($token ? 'Yes' : 'No'));
            error_log("Error: " . $this->lastError);

            return [
                'success' => $token !== null,
                'message' => $token ? 'Connected to M-Pesa LIVE API' : ($this->lastError ?: 'Failed to connect'),
                'environment' => $this->environment,
                'token_preview' => $token ? substr($token, 0, 20) . '...' : null,
                'shortcode' => $this->shortcode,
                'callback_url' => $this->callbackUrl
            ];
        }

        public function getLastError()
        {
            return $this->lastError;
        }

   
        private function getAccessToken()
        {
            // Return cached token if available and not expired
            if ($this->accessToken && $this->tokenExpiry && time() < $this->tokenExpiry) {
                error_log("Using cached access token");
                return $this->accessToken;
            }

            $credentials = base64_encode($this->consumerKey . ':' . $this->consumerSecret);
            $url = $this->getBaseUrl() . '/oauth/v1/generate?grant_type=client_credentials';

            error_log("Getting access token from: " . $url);
            error_log("Credentials length: " . strlen($this->consumerKey) . ":" . strlen($this->consumerSecret));

            $curl = curl_init();
            curl_setopt_array($curl, [
                CURLOPT_URL => $url,
                CURLOPT_HTTPHEADER => ['Authorization: Basic ' . $credentials],
                CURLOPT_HEADER => false,
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_SSL_VERIFYPEER => true,
                CURLOPT_SSL_VERIFYHOST => 2,   
                CURLOPT_TIMEOUT => 30,
                CURLOPT_FAILONERROR => true,
                CURLOPT_USERAGENT => 'CyposureMarket/1.0'
            ]);

            $curl_response = curl_exec($curl);
            $http_code = curl_getinfo($curl, CURLINFO_HTTP_CODE);
            $curl_error = curl_error($curl);
            curl_close($curl);

            error_log("Access Token Response Code: " . $http_code);

            if ($curl_error) {
                error_log("cURL Error: " . $curl_error);
            }

            if ($http_code !== 200) {
                $this->lastError = "HTTP $http_code - Failed to get access token";
                if ($curl_error) {
                    $this->lastError .= " (cURL: $curl_error)";
                }
                error_log("M-Pesa Access Token Error: " . $this->lastError);

                if (strlen($curl_response) < 500) { 
                    error_log("Response: " . $curl_response);
                }
                return null;
            }

            $response = json_decode($curl_response);
            if (isset($response->access_token)) {
                $this->accessToken = $response->access_token;
                $this->tokenExpiry = time() + 3500; 
                error_log("Access token obtained successfully, expires in 1 hour");
                return $this->accessToken;
            }

            $this->lastError = "No access token in response";
            error_log("M-Pesa No Token Response: " . substr($curl_response, 0, 200));
            return null;
        }

        // Get base URL based on environment
        private function getBaseUrl()
        {
            $url = $this->environment === 'sandbox'
                ? 'https://sandbox.safaricom.co.ke'
                : 'https://api.safaricom.co.ke'; 

            error_log("Using M-Pesa API URL: " . $url . " (Environment: " . $this->environment . ")");
            return $url;
        }

        // STK Push - Initiate payment
        public function stkPush($phone, $amount, $accountReference, $transactionDesc)
        {
            $this->lastError = null;

            error_log("Initiating STK Push:");
            error_log("Phone: " . $phone);
            error_log("Amount: " . $amount);
            error_log("Reference: " . $accountReference);
            error_log("Description: " . $transactionDesc);
            error_log("Environment: " . $this->environment);

            // Format phone
            $phone = $this->formatPhoneNumber($phone);
            if (strlen($phone) !== 12 || substr($phone, 0, 3) !== '254') {
                $this->lastError = "Invalid phone number. Expected: 2547XXXXXXXX (12 digits). Got: " . $phone;
                error_log($this->lastError);
                return ['error' => $this->lastError];
            }

            // Validate amount
            $amount = intval($amount);
            if ($amount < 1) {
                $this->lastError = "Amount must be at least 1 KES";
                return ['error' => $this->lastError];
            }

            // Live environment has higher limits
            $maxAmount = $this->environment === 'sandbox' ? 150000 : 150000; 
            if ($amount > $maxAmount) {
                $this->lastError = "Amount must not exceed " . number_format($maxAmount) . " KES";
                return ['error' => $this->lastError];
            }

            $access_token = $this->getAccessToken();
            if (!$access_token) {
                $error = $this->lastError ?: 'Unable to get access token';
                error_log("Access token error: " . $error);
                return ['error' => $error];
            }

            $timestamp = date('YmdHis');
            $password = base64_encode($this->shortcode . $this->passkey . $timestamp);

            error_log("Timestamp: " . $timestamp);
            error_log("Shortcode: " . $this->shortcode);
            error_log("Password (first 20 chars): " . substr($password, 0, 20) . "...");

            $curl_post_data = [
                'BusinessShortCode' => $this->shortcode,
                'Password' => $password,
                'Timestamp' => $timestamp,
                'TransactionType' => 'CustomerPayBillOnline',
                'Amount' => $amount,
                'PartyA' => $phone,
                'PartyB' => $this->shortcode,
                'PhoneNumber' => $phone,
                'CallBackURL' => $this->callbackUrl,
                'AccountReference' => substr($accountReference, 0, 12),
                'TransactionDesc' => substr($transactionDesc, 0, 13)
            ];

            error_log("STK Push Request Data:");
            error_log(json_encode($curl_post_data, JSON_PRETTY_PRINT));

            $url = $this->getBaseUrl() . '/mpesa/stkpush/v1/processrequest';
            error_log("STK Push URL: " . $url);

            $curl = curl_init();
            curl_setopt_array($curl, [
                CURLOPT_URL => $url,
                CURLOPT_HTTPHEADER => [
                    'Content-Type: application/json',
                    'Authorization: Bearer ' . $access_token,
                    'Cache-Control: no-cache'
                ],
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_POST => true,
                CURLOPT_POSTFIELDS => json_encode($curl_post_data),
                CURLOPT_HEADER => false,
                CURLOPT_SSL_VERIFYPEER => true, // Important: TRUE for live environment
                CURLOPT_SSL_VERIFYHOST => 2,    // Verify host
                CURLOPT_TIMEOUT => 30,
                CURLOPT_CONNECTTIMEOUT => 10,
                CURLOPT_FAILONERROR => true
            ]);

            $curl_response = curl_exec($curl);
            $http_code = curl_getinfo($curl, CURLINFO_HTTP_CODE);
            $curl_error = curl_error($curl);
            curl_close($curl);

            error_log("STK Push Response Code: " . $http_code);
            error_log("STK Push Response: " . $curl_response);

            if ($curl_error) {
                $this->lastError = "cURL Error: " . $curl_error;
                error_log($this->lastError);
                return ['error' => $this->lastError];
            }

            if ($http_code !== 200) {
                $this->lastError = "HTTP Error: $http_code";
                $response_data = json_decode($curl_response, true);
                error_log("STK Push HTTP Error: " . $this->lastError);
                error_log("Response: " . json_encode($response_data, JSON_PRETTY_PRINT));

                // Common live environment errors
                if ($http_code == 401) {
                    $this->lastError = "Authentication failed. Check your live credentials.";
                } elseif ($http_code == 404) {
                    $this->lastError = "API endpoint not found. Check if you're using correct live environment.";
                } elseif ($http_code == 500) {
                    $this->lastError = "M-Pesa server error. Try again later.";
                }

                return [
                    'error' => $this->lastError,
                    'http_code' => $http_code,
                    'response' => $response_data
                ];
            }

            $response = json_decode($curl_response, true);

            if (!isset($response['ResponseCode'])) {
                $this->lastError = "Invalid response format from M-Pesa";
                error_log("Invalid response format: " . $curl_response);
                return ['error' => $this->lastError, 'response' => $response];
            }

            if ($response['ResponseCode'] !== '0') {
                $this->lastError = $response['ResponseDescription'] ?? 'Unknown M-Pesa error';
                error_log("M-Pesa Error Response: " . $this->lastError);

                // Common error codes for live environment
                $error_codes = [
                    '1' => 'Insufficient funds',
                    '1032' => 'Request cancelled by user',
                    '1037' => 'Timeout - No response from user',
                    '2001' => 'Invalid phone number',
                    '2006' => 'Phone number not registered for M-Pesa'
                ];

                if (isset($error_codes[$response['ResponseCode']])) {
                    $this->lastError = $error_codes[$response['ResponseCode']];
                }

                return [
                    'error' => $this->lastError,
                    'response_code' => $response['ResponseCode'],
                    'response' => $response
                ];
            }

            error_log("STK Push Success:");
            error_log("CheckoutRequestID: " . $response['CheckoutRequestID']);
            error_log("MerchantRequestID: " . $response['MerchantRequestID']);
            error_log("CustomerMessage: " . $response['CustomerMessage']);

            return $response;
        }

        // Format phone number
        public function formatPhoneNumber($phone)
        {
            error_log("Formatting phone: " . $phone);

            // Remove any non-digit characters
            $phone = preg_replace('/\D/', '', $phone);
            error_log("After removing non-digits: " . $phone);

            // If starts with 0, replace with 254
            if (substr($phone, 0, 1) === '0') {
                $phone = '254' . substr($phone, 1);
                error_log("After replacing 0 with 254: " . $phone);
            }

            // If starts with +, remove it
            if (substr($phone, 0, 1) === '+') {
                $phone = substr($phone, 1);
                error_log("After removing +: " . $phone);
            }

            // If doesn't start with 254, add it (for numbers like 712345678)
            if (substr($phone, 0, 3) !== '254' && strlen($phone) === 9) {
                $phone = '254' . $phone;
                error_log("After adding 254 to 9-digit: " . $phone);
            }

            // Final validation
            if (strlen($phone) !== 12 || substr($phone, 0, 3) !== '254') {
                error_log("Invalid phone format after processing: " . $phone);
            } else {
                error_log("Valid phone format: " . $phone);
            }

            return $phone;
        }

        // Check transaction status
        public function checkTransactionStatus($checkoutRequestID)
        {
            error_log("Checking transaction status for: " . $checkoutRequestID);

            $access_token = $this->getAccessToken();
            if (!$access_token) {
                $error = $this->lastError ?: 'Unable to get access token';
                error_log("Status check failed: " . $error);
                return ['error' => $error];
            }

            $timestamp = date('YmdHis');
            $password = base64_encode($this->shortcode . $this->passkey . $timestamp);

            $curl_post_data = [
                'BusinessShortCode' => $this->shortcode,
                'Password' => $password,
                'Timestamp' => $timestamp,
                'CheckoutRequestID' => $checkoutRequestID
            ];

            $url = $this->getBaseUrl() . '/mpesa/stkpushquery/v1/query';
            error_log("Status check URL: " . $url);

            $curl = curl_init();
            curl_setopt_array($curl, [
                CURLOPT_URL => $url,
                CURLOPT_HTTPHEADER => [
                    'Content-Type: application/json',
                    'Authorization: Bearer ' . $access_token
                ],
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_POST => true,
                CURLOPT_POSTFIELDS => json_encode($curl_post_data),
                CURLOPT_HEADER => false,
                CURLOPT_SSL_VERIFYPEER => true,
                CURLOPT_SSL_VERIFYHOST => 2,
                CURLOPT_TIMEOUT => 30
            ]);

            $curl_response = curl_exec($curl);
            $http_code = curl_getinfo($curl, CURLINFO_HTTP_CODE);
            curl_close($curl);

            error_log("Status check response code: " . $http_code);
            error_log("Status check response: " . $curl_response);

            $response = json_decode($curl_response, true);

            if (isset($response['ResultCode'])) {
                error_log("Transaction ResultCode: " . $response['ResultCode']);
                error_log("Transaction ResultDesc: " . $response['ResultDesc']);
            }

            return $response;
        }

        // Verify transaction
        public function verifyTransaction($merchantRequestID, $checkoutRequestID)
        {
            if (!class_exists('Database')) {
                include 'database.php';
            }

            $database = new Database();
            $conn = $database->getConnection();

            $query = "SELECT * FROM mpesa_transactions 
                      WHERE merchant_request_id = :merchant_request_id 
                      AND checkout_request_id = :checkout_request_id 
                      AND status = 'success'";

            $stmt = $conn->prepare($query);
            $stmt->bindParam(':merchant_request_id', $merchantRequestID);
            $stmt->bindParam(':checkout_request_id', $checkoutRequestID);
            $stmt->execute();

            return $stmt->fetch(PDO::FETCH_ASSOC);
        }

        // Get environment
        public function getEnvironment()
        {
            return $this->environment;
        }

        // Get shortcode
        public function getShortcode()
        {
            return $this->shortcode;
        }

        // Get callback URL
        public function getCallbackUrl()
        {
            return $this->callbackUrl;
        }
    }
}

// Test function to verify configuration
function testMpesaConfiguration()
{
    try {
        $mpesa = new Mpesa();
        $config = $mpesa->getConfig();

        echo "<h3>M-Pesa Configuration Status:</h3>";
        echo "<pre>";
        echo "Environment: " . $config['environment'] . "\n";
        echo "Shortcode: " . $config['shortcode'] . "\n";
        echo "Callback URL: " . $config['callbackUrl'] . "\n";
        echo "Site URL: " . $config['siteUrl'] . "\n";
        echo "\n";

        $testResult = $mpesa->testConnection();
        echo "Connection Test:\n";
        print_r($testResult);
        echo "</pre>";

        if ($testResult['success']) {
            echo "<p style='color: green;'>✓ M-Pesa is configured correctly</p>";
        } else {
            echo "<p style='color: red;'>✗ M-Pesa configuration error: " . $testResult['message'] . "</p>";
        }
    } catch (Exception $e) {
        echo "<p style='color: red;'>✗ Error: " . $e->getMessage() . "</p>";
    }
}

// Uncomment to test configuration when needed
// testMpesaConfiguration();