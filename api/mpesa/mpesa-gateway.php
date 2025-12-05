<?php
/**
 * M-Pesa Payment Gateway Handler
 * Secure M-Pesa STK Push Integration with Daraja API
 */

class MpesaGateway {
    private $consumerKey;
    private $consumerSecret;
    private $businessShortCode;
    private $lipaNaMpesaOnlinePasskey;
    private $callbackUrl;
    private $accessToken;
    private $environment = 'sandbox'; // 'sandbox' or 'production'

    public function __construct($config = []) {
        $this->consumerKey = $config['consumer_key'] ?? getenv('MPESA_CONSUMER_KEY');
        $this->consumerSecret = $config['consumer_secret'] ?? getenv('MPESA_CONSUMER_SECRET');
        $this->businessShortCode = $config['business_short_code'] ?? getenv('MPESA_BUSINESS_SHORT_CODE');
        $this->lipaNaMpesaOnlinePasskey = $config['passkey'] ?? getenv('MPESA_PASSKEY');
        $this->callbackUrl = $config['callback_url'] ?? getenv('MPESA_CALLBACK_URL');
        $this->environment = $config['environment'] ?? 'sandbox';
    }

    /**
     * Get M-Pesa Access Token
     * @return string|false Access token or false on failure
     */
    public function getAccessToken() {
        try {
            $url = $this->environment === 'sandbox'
                ? 'https://sandbox.safaricom.co.ke/oauth/v1/generate?grant_type=client_credentials'
                : 'https://api.safaricom.co.ke/oauth/v1/generate?grant_type=client_credentials';

            $curl = curl_init();
            curl_setopt_array($curl, [
                CURLOPT_URL => $url,
                CURLOPT_HTTPAUTH => CURLAUTH_BASIC,
                CURLOPT_USERPWD => $this->consumerKey . ':' . $this->consumerSecret,
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_HEADER => false,
                CURLOPT_TIMEOUT => 30,
                CURLOPT_SSL_VERIFYPEER => true,
            ]);

            $response = curl_exec($curl);
            $httpCode = curl_getinfo($curl, CURLINFO_HTTP_CODE);
            curl_close($curl);

            if ($httpCode === 200) {
                $result = json_decode($response, true);
                $this->accessToken = $result['access_token'] ?? null;
                return $this->accessToken;
            }

            return false;
        } catch (Exception $e) {
            error_log('M-Pesa Access Token Error: ' . $e->getMessage());
            return false;
        }
    }

    /**
     * Initiate STK Push (Lipa Na M-Pesa Online)
     * @param string $phoneNumber Phone number in format 254XXXXXXXXX
     * @param float $amount Amount to charge
     * @param string $accountReference Account reference
     * @param string $transactionDescription Transaction description
     * @return array Response from M-Pesa API
     */
    public function initiateStkPush($phoneNumber, $amount, $accountReference, $transactionDescription) {
        try {
            if (!$this->accessToken) {
                if (!$this->getAccessToken()) {
                    return ['success' => false, 'error' => 'Failed to get access token'];
                }
            }

            // Validate phone number format
            if (!preg_match('/^254\d{9}$/', $phoneNumber)) {
                return ['success' => false, 'error' => 'Invalid phone number format'];
            }

            // Validate amount
            $amount = (int)$amount;
            if ($amount < 1) {
                return ['success' => false, 'error' => 'Invalid amount'];
            }

            // Generate timestamp
            $timestamp = date('YmdHis');
            
            // Generate password
            $password = base64_encode($this->businessShortCode . $this->lipaNaMpesaOnlinePasskey . $timestamp);

            $url = $this->environment === 'sandbox'
                ? 'https://sandbox.safaricom.co.ke/mpesa/stkpush/v1/processrequest'
                : 'https://api.safaricom.co.ke/mpesa/stkpush/v1/processrequest';

            $payload = [
                'BusinessShortCode' => $this->businessShortCode,
                'Password' => $password,
                'Timestamp' => $timestamp,
                'TransactionType' => 'CustomerPayBillOnline',
                'Amount' => $amount,
                'PartyA' => $phoneNumber,
                'PartyB' => $this->businessShortCode,
                'PhoneNumber' => $phoneNumber,
                'CallBackURL' => $this->callbackUrl,
                'AccountReference' => sanitizeInput($accountReference),
                'TransactionDesc' => sanitizeInput($transactionDescription)
            ];

            $curl = curl_init();
            curl_setopt_array($curl, [
                CURLOPT_URL => $url,
                CURLOPT_HTTPHEADER => [
                    'Content-Type: application/json',
                    'Authorization: Bearer ' . $this->accessToken
                ],
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_POST => true,
                CURLOPT_POSTFIELDS => json_encode($payload),
                CURLOPT_TIMEOUT => 30,
                CURLOPT_SSL_VERIFYPEER => true,
            ]);

            $response = curl_exec($curl);
            $httpCode = curl_getinfo($curl, CURLINFO_HTTP_CODE);
            $error = curl_error($curl);
            curl_close($curl);

            if ($error) {
                error_log('M-Pesa cURL Error: ' . $error);
                return ['success' => false, 'error' => 'Connection error'];
            }

            $result = json_decode($response, true);

            return [
                'success' => $httpCode === 200 && isset($result['ResponseCode']) && $result['ResponseCode'] === '0',
                'response' => $result,
                'http_code' => $httpCode
            ];

        } catch (Exception $e) {
            error_log('M-Pesa STK Push Error: ' . $e->getMessage());
            return ['success' => false, 'error' => 'Server error'];
        }
    }

    /**
     * Query STK Push Status
     * @param string $checkoutRequestId Checkout request ID from STK Push
     * @return array Query response
     */
    public function queryStk($checkoutRequestId) {
        try {
            if (!$this->accessToken) {
                if (!$this->getAccessToken()) {
                    return ['success' => false, 'error' => 'Failed to get access token'];
                }
            }

            $timestamp = date('YmdHis');
            $password = base64_encode($this->businessShortCode . $this->lipaNaMpesaOnlinePasskey . $timestamp);

            $url = $this->environment === 'sandbox'
                ? 'https://sandbox.safaricom.co.ke/mpesa/stkpushquery/v1/query'
                : 'https://api.safaricom.co.ke/mpesa/stkpushquery/v1/query';

            $payload = [
                'BusinessShortCode' => $this->businessShortCode,
                'Password' => $password,
                'Timestamp' => $timestamp,
                'CheckoutRequestID' => sanitizeInput($checkoutRequestId)
            ];

            $curl = curl_init();
            curl_setopt_array($curl, [
                CURLOPT_URL => $url,
                CURLOPT_HTTPHEADER => [
                    'Content-Type: application/json',
                    'Authorization: Bearer ' . $this->accessToken
                ],
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_POST => true,
                CURLOPT_POSTFIELDS => json_encode($payload),
                CURLOPT_TIMEOUT => 30,
                CURLOPT_SSL_VERIFYPEER => true,
            ]);

            $response = curl_exec($curl);
            $httpCode = curl_getinfo($curl, CURLINFO_HTTP_CODE);
            curl_close($curl);

            $result = json_decode($response, true);

            return [
                'success' => $httpCode === 200,
                'response' => $result
            ];

        } catch (Exception $e) {
            error_log('M-Pesa Query STK Error: ' . $e->getMessage());
            return ['success' => false, 'error' => 'Server error'];
        }
    }
}

function sanitizeInput($input) {
    return htmlspecialchars(strip_tags(trim($input)), ENT_QUOTES, 'UTF-8');
}
?>
