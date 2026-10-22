<?php
/**
 * Cynosure Ventures - M-Pesa Daraja integration
 *
 * Credentials are read from the environment (see .env.example). Nothing
 * sensitive is stored in this file.
 */

if (!class_exists('Mpesa')) {
    require_once __DIR__ . '/config.php';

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

        const MAX_AMOUNT = 150000;

        public function __construct()
        {
            $this->consumerKey = (string) env('MPESA_CONSUMER_KEY', '');
            $this->consumerSecret = (string) env('MPESA_CONSUMER_SECRET', '');
            $this->shortcode = (string) env('MPESA_SHORTCODE', '');
            $this->passkey = (string) env('MPESA_PASSKEY', '');
            $this->initiatorName = (string) env('MPESA_INITIATOR_NAME', '');
            $this->securityCredential = (string) env('MPESA_SECURITY_CREDENTIAL', '');
            $this->environment = env('MPESA_ENVIRONMENT', 'sandbox') === 'live' ? 'live' : 'sandbox';

            $siteUrl = rtrim(SITE_URL, '/');
            $this->callbackUrl = $siteUrl . '/mpesa-callback.php';

            $this->accessToken = null;
            $this->tokenExpiry = null;
            $this->lastError = null;
        }

        /**
         * Public configuration summary. Never returns a secret.
         */
        public function getConfig()
        {
            return [
                'environment' => $this->environment,
                'shortcode'   => $this->shortcode,
                'callbackUrl' => $this->callbackUrl,
                'siteUrl'     => SITE_URL,
            ];
        }

        public function isConfigured()
        {
            return $this->consumerKey !== ''
                && $this->consumerSecret !== ''
                && $this->shortcode !== ''
                && $this->passkey !== '';
        }

        public function testConnection()
        {
            $token = $this->getAccessToken();
            return [
                'success'      => $token !== null,
                'message'      => $token ? 'Connected to M-Pesa ' . strtoupper($this->environment) . ' API' : ($this->lastError ?: 'Failed to connect'),
                'environment'  => $this->environment,
                'shortcode'    => $this->shortcode,
                'callback_url' => $this->callbackUrl,
            ];
        }

        public function getLastError()
        {
            return $this->lastError;
        }

        /**
         * Fetch and cache an OAuth access token.
         */
        private function getAccessToken()
        {
            if ($this->accessToken && $this->tokenExpiry && time() < $this->tokenExpiry) {
                return $this->accessToken;
            }

            if (!$this->isConfigured()) {
                $this->lastError = 'M-Pesa credentials are not configured. Set them in the environment file.';
                error_log('M-Pesa: ' . $this->lastError);
                return null;
            }

            $credentials = base64_encode($this->consumerKey . ':' . $this->consumerSecret);
            $url = $this->getBaseUrl() . '/oauth/v1/generate?grant_type=client_credentials';

            $curl = curl_init();
            curl_setopt_array($curl, [
                CURLOPT_URL            => $url,
                CURLOPT_HTTPHEADER     => ['Authorization: Basic ' . $credentials],
                CURLOPT_HEADER         => false,
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_SSL_VERIFYPEER => true,
                CURLOPT_SSL_VERIFYHOST => 2,
                CURLOPT_TIMEOUT        => 30,
                CURLOPT_FAILONERROR   => true,
                CURLOPT_USERAGENT      => 'CynosureVentures/1.0',
            ]);

            $curlResponse = curl_exec($curl);
            $httpCode = curl_getinfo($curl, CURLINFO_HTTP_CODE);
            $curlError = curl_error($curl);
            curl_close($curl);

            if ($httpCode !== 200) {
                $this->lastError = "HTTP $httpCode - Failed to get access token";
                if ($curlError) {
                    $this->lastError .= " (cURL: $curlError)";
                }
                error_log('M-Pesa access token error: ' . $this->lastError);
                return null;
            }

            $response = json_decode($curlResponse);
            if (isset($response->access_token)) {
                $this->accessToken = $response->access_token;
                $this->tokenExpiry = time() + 3500;
                return $this->accessToken;
            }

            $this->lastError = 'No access token in response';
            error_log('M-Pesa: ' . $this->lastError);
            return null;
        }

        private function getBaseUrl()
        {
            return $this->environment === 'live'
                ? 'https://api.safaricom.co.ke'
                : 'https://sandbox.safaricom.co.ke';
        }

        /**
         * Send an STK push request to the customer's phone.
         */
        public function stkPush($phone, $amount, $accountReference, $transactionDesc)
        {
            $this->lastError = null;

            $phone = $this->formatPhoneNumber($phone);
            if (strlen($phone) !== 12 || substr($phone, 0, 3) !== '254') {
                $this->lastError = 'Invalid phone number. Expected the format 2547XXXXXXXX.';
                return ['error' => $this->lastError];
            }

            $amount = (int) round((float) $amount);
            if ($amount < 1) {
                $this->lastError = 'Amount must be at least 1 KES.';
                return ['error' => $this->lastError];
            }
            if ($amount > self::MAX_AMOUNT) {
                $this->lastError = 'Amount must not exceed ' . number_format(self::MAX_AMOUNT) . ' KES.';
                return ['error' => $this->lastError];
            }

            $accessToken = $this->getAccessToken();
            if (!$accessToken) {
                $this->lastError = $this->lastError ?: 'Unable to obtain an access token.';
                return ['error' => $this->lastError];
            }

            $timestamp = date('YmdHis');
            $password = base64_encode($this->shortcode . $this->passkey . $timestamp);

            $payload = [
                'BusinessShortCode' => $this->shortcode,
                'Password'          => $password,
                'Timestamp'         => $timestamp,
                'TransactionType'   => 'CustomerPayBillOnline',
                'Amount'            => $amount,
                'PartyA'            => $phone,
                'PartyB'            => $this->shortcode,
                'PhoneNumber'       => $phone,
                'CallBackURL'       => $this->callbackUrl,
                'AccountReference'  => substr($accountReference, 0, 12),
                'TransactionDesc'   => substr($transactionDesc, 0, 13),
            ];

            $curl = curl_init();
            curl_setopt_array($curl, [
                CURLOPT_URL            => $this->getBaseUrl() . '/mpesa/stkpush/v1/processrequest',
                CURLOPT_HTTPHEADER     => [
                    'Content-Type: application/json',
                    'Authorization: Bearer ' . $accessToken,
                    'Cache-Control: no-cache',
                ],
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_POST           => true,
                CURLOPT_POSTFIELDS     => json_encode($payload),
                CURLOPT_HEADER         => false,
                CURLOPT_SSL_VERIFYPEER => true,
                CURLOPT_SSL_VERIFYHOST => 2,
                CURLOPT_TIMEOUT        => 30,
                CURLOPT_CONNECTTIMEOUT => 10,
                CURLOPT_FAILONERROR   => true,
            ]);

            $curlResponse = curl_exec($curl);
            $httpCode = curl_getinfo($curl, CURLINFO_HTTP_CODE);
            $curlError = curl_error($curl);
            curl_close($curl);

            if ($curlError) {
                $this->lastError = "cURL Error: $curlError";
                error_log('M-Pesa STK push: ' . $this->lastError);
                return ['error' => $this->lastError];
            }

            if ($httpCode !== 200) {
                $responseData = json_decode($curlResponse, true);
                $this->lastError = "HTTP Error: $httpCode";
                if ($httpCode == 401) {
                    $this->lastError = 'Authentication failed. Check the M-Pesa credentials.';
                } elseif ($httpCode == 404) {
                    $this->lastError = 'API endpoint not found. Check the M-Pesa environment setting.';
                }
                error_log('M-Pesa STK push: ' . $this->lastError . ' ' . substr((string) $curlResponse, 0, 300));
                return ['error' => $this->lastError, 'http_code' => $httpCode, 'response' => $responseData];
            }

            $response = json_decode($curlResponse, true);

            if (!isset($response['ResponseCode'])) {
                $this->lastError = 'Invalid response format from M-Pesa.';
                error_log('M-Pesa STK push: ' . $this->lastError);
                return ['error' => $this->lastError, 'response' => $response];
            }

            if ((string) $response['ResponseCode'] !== '0') {
                $this->lastError = $response['ResponseDescription'] ?? 'Unknown M-Pesa error';
                $knownErrors = [
                    '1'     => 'Insufficient funds',
                    '1032'  => 'Request cancelled by the customer',
                    '1037'  => 'The request timed out before it was approved',
                    '2001'  => 'Invalid phone number',
                    '2006'  => 'Phone number not registered for M-Pesa',
                ];
                if (isset($knownErrors[$response['ResponseCode']])) {
                    $this->lastError = $knownErrors[$response['ResponseCode']];
                }
                error_log('M-Pesa STK push declined: ' . $this->lastError);
                return [
                    'error'         => $this->lastError,
                    'response_code' => $response['ResponseCode'],
                    'response'      => $response,
                ];
            }

            return $response;
        }

        /**
         * Normalise a Kenyan phone number to 254XXXXXXXXX.
         */
        public function formatPhoneNumber($phone)
        {
            $phone = preg_replace('/\D/', '', (string) $phone);

            if (strpos($phone, '0') === 0) {
                $phone = '254' . substr($phone, 1);
            }
            if (strlen($phone) === 9) {
                $phone = '254' . $phone;
            }

            return $phone;
        }

        /**
         * Query Safaricom for the final status of a transaction.
         */
        public function checkTransactionStatus($checkoutRequestID)
        {
            $accessToken = $this->getAccessToken();
            if (!$accessToken) {
                return ['error' => $this->lastError ?: 'Unable to get access token'];
            }

            $timestamp = date('YmdHis');
            $password = base64_encode($this->shortcode . $this->passkey . $timestamp);

            $payload = [
                'BusinessShortCode' => $this->shortcode,
                'Password'          => $password,
                'Timestamp'         => $timestamp,
                'CheckoutRequestID' => $checkoutRequestID,
            ];

            $curl = curl_init();
            curl_setopt_array($curl, [
                CURLOPT_URL            => $this->getBaseUrl() . '/mpesa/stkpushquery/v1/query',
                CURLOPT_HTTPHEADER     => [
                    'Content-Type: application/json',
                    'Authorization: Bearer ' . $accessToken,
                ],
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_POST           => true,
                CURLOPT_POSTFIELDS     => json_encode($payload),
                CURLOPT_HEADER         => false,
                CURLOPT_SSL_VERIFYPEER => true,
                CURLOPT_SSL_VERIFYHOST => 2,
                CURLOPT_TIMEOUT        => 30,
            ]);

            $curlResponse = curl_exec($curl);
            $httpCode = curl_getinfo($curl, CURLINFO_HTTP_CODE);
            curl_close($curl);

            if ($httpCode !== 200) {
                error_log('M-Pesa status query failed with HTTP ' . $httpCode);
                return ['error' => 'Status query failed with HTTP ' . $httpCode];
            }

            return json_decode($curlResponse, true);
        }

        /**
         * Look up a confirmed transaction.
         */
        public function verifyTransaction($merchantRequestID, $checkoutRequestID)
        {
            global $conn;
            if (!isset($conn) || !($conn instanceof PDO)) {
                require_once __DIR__ . '/database.php';
                $database = new Database();
                $conn = $database->getConnection();
            }

            $stmt = $conn->prepare(
                "SELECT * FROM mpesa_transactions
                 WHERE merchant_request_id = :merchant_request_id
                   AND checkout_request_id = :checkout_request_id
                   AND status = 'success'
                 LIMIT 1"
            );
            $stmt->bindValue(':merchant_request_id', $merchantRequestID, PDO::PARAM_STR);
            $stmt->bindValue(':checkout_request_id', $checkoutRequestID, PDO::PARAM_STR);
            $stmt->execute();

            return $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
        }

        public function getEnvironment()
        {
            return $this->environment;
        }

        public function getShortcode()
        {
            return $this->shortcode;
        }

        public function getCallbackUrl()
        {
            return $this->callbackUrl;
        }
    }
}
