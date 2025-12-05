<?php
/**
 * SMS Notification Gateway
 * Supports Twilio and local SMS provider (Africa's Talking)
 */

class SmsGateway {
    private $provider = 'africas_talking'; // 'twilio' or 'africas_talking'
    private $apiKey;
    private $apiUser;
    private $sender = 'MUGUGA';

    public function __construct($config = []) {
        $this->provider = $config['provider'] ?? getenv('SMS_PROVIDER') ?? 'africas_talking';
        $this->apiKey = $config['api_key'] ?? getenv('SMS_API_KEY');
        $this->apiUser = $config['api_user'] ?? getenv('SMS_API_USER');
        $this->sender = $config['sender'] ?? 'MUGUGA';
    }

    /**
     * Send SMS notification
     * @param string $phoneNumber Phone number in international format
     * @param string $message SMS message content
     * @return array Response with status and details
     */
    public function sendSms($phoneNumber, $message) {
        // Validate phone number
        $phoneNumber = preg_replace('/[^0-9\+]/', '', $phoneNumber);
        if (!preg_match('/^\+?254\d{9}$/', $phoneNumber)) {
            return ['success' => false, 'error' => 'Invalid phone number format'];
        }

        // Ensure +254 format
        if (strpos($phoneNumber, '+') === false) {
            $phoneNumber = '+' . $phoneNumber;
        }

        // Validate message
        $message = trim($message);
        if (strlen($message) === 0 || strlen($message) > 160) {
            return ['success' => false, 'error' => 'Message must be between 1 and 160 characters'];
        }

        if ($this->provider === 'africas_talking') {
            return $this->sendViaAfricasTalking($phoneNumber, $message);
        } elseif ($this->provider === 'twilio') {
            return $this->sendViaTwilio($phoneNumber, $message);
        }

        return ['success' => false, 'error' => 'Invalid SMS provider'];
    }

    /**
     * Send SMS via Africa's Talking
     */
    private function sendViaAfricasTalking($phoneNumber, $message) {
        try {
            $url = 'https://api.sandbox.africastalking.com/version1/messaging';
            
            $postData = [
                'username' => $this->apiUser,
                'message' => $message,
                'recipients' => $phoneNumber
            ];

            $curl = curl_init();
            curl_setopt_array($curl, [
                CURLOPT_URL => $url,
                CURLOPT_HTTPHEADER => [
                    'Accept: application/json',
                    'Content-type: application/x-www-form-urlencoded',
                    'apiKey: ' . $this->apiKey
                ],
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_POST => true,
                CURLOPT_POSTFIELDS => http_build_query($postData),
                CURLOPT_TIMEOUT => 30,
                CURLOPT_SSL_VERIFYPEER => true,
            ]);

            $response = curl_exec($curl);
            $httpCode = curl_getinfo($curl, CURLINFO_HTTP_CODE);
            $error = curl_error($curl);
            curl_close($curl);

            if ($error) {
                error_log('Africa\'s Talking SMS Error: ' . $error);
                return ['success' => false, 'error' => 'Connection error'];
            }

            $result = json_decode($response, true);

            if ($httpCode === 200 && isset($result['SMSMessageData']['Recipients'][0])) {
                $recipient = $result['SMSMessageData']['Recipients'][0];
                return [
                    'success' => $recipient['status'] === 'Success',
                    'message_id' => $recipient['messageId'] ?? null,
                    'cost' => $recipient['cost'] ?? null,
                    'response' => $result
                ];
            }

            return ['success' => false, 'error' => 'SMS sending failed', 'response' => $result];

        } catch (Exception $e) {
            error_log('Africa\'s Talking SMS Error: ' . $e->getMessage());
            return ['success' => false, 'error' => 'Server error'];
        }
    }

    /**
     * Send SMS via Twilio (optional fallback)
     */
    private function sendViaTwilio($phoneNumber, $message) {
        try {
            // Twilio implementation
            $accountSid = $this->apiUser;
            $authToken = $this->apiKey;
            $twillioNumber = getenv('TWILIO_PHONE_NUMBER');

            $curl = curl_init();
            curl_setopt_array($curl, [
                CURLOPT_URL => "https://api.twilio.com/2010-04-01/Accounts/{$accountSid}/Messages.json",
                CURLOPT_HTTPAUTH => CURLAUTH_BASIC,
                CURLOPT_USERPWD => "{$accountSid}:{$authToken}",
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_POST => true,
                CURLOPT_POSTFIELDS => http_build_query([
                    'From' => $twillioNumber,
                    'To' => $phoneNumber,
                    'Body' => $message
                ]),
                CURLOPT_TIMEOUT => 30,
                CURLOPT_SSL_VERIFYPEER => true,
            ]);

            $response = curl_exec($curl);
            $httpCode = curl_getinfo($curl, CURLINFO_HTTP_CODE);
            curl_close($curl);

            $result = json_decode($response, true);

            return [
                'success' => $httpCode === 201,
                'message_id' => $result['sid'] ?? null,
                'response' => $result
            ];

        } catch (Exception $e) {
            error_log('Twilio SMS Error: ' . $e->getMessage());
            return ['success' => false, 'error' => 'Server error'];
        }
    }
}

function sanitizePhoneNumber($phone) {
    return preg_replace('/[^0-9\+]/', '', $phone);
}
?>
