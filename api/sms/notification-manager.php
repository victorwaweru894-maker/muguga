<?php
/**
 * Notification Manager
 * Manages SMS and email notifications for donations and transactions
 */

require_once '../../config/database.php';
require_once 'sms-gateway.php';

class NotificationManager {
    private $db;
    private $smsGateway;

    public function __construct() {
        $this->db = new Database();
        $this->smsGateway = new SmsGateway();
    }

    /**
     * Send donation confirmation SMS
     */
    public function sendDonationConfirmationSms($phoneNumber, $donorName, $amount, $transactionId) {
        $message = "Hello {$donorName}, thank you for your donation of KES {$amount}. Your donation helps us make a difference. Ref: {$transactionId}";

        $result = $this->smsGateway->sendSms($phoneNumber, $message);

        if ($result['success']) {
            $this->logNotification($phoneNumber, $message, 'donation_confirmation', 'sent');
        } else {
            $this->logNotification($phoneNumber, $message, 'donation_confirmation', 'failed', $result['error']);
        }

        return $result;
    }

    /**
     * Send payment success SMS
     */
    public function sendPaymentSuccessSms($phoneNumber, $donorName, $amount, $receiptNumber) {
        $message = "Thank you {$donorName}! Payment of KES {$amount} successful. M-Pesa ref: {$receiptNumber}. Muguga Impact";

        $result = $this->smsGateway->sendSms($phoneNumber, $message);

        if ($result['success']) {
            $this->logNotification($phoneNumber, $message, 'payment_success', 'sent');
        } else {
            $this->logNotification($phoneNumber, $message, 'payment_success', 'failed', $result['error']);
        }

        return $result;
    }

    /**
     * Send payment failed SMS
     */
    public function sendPaymentFailedSms($phoneNumber, $donorName, $error) {
        $message = "Hi {$donorName}, your payment failed. Error: {$error}. Please try again.";

        $result = $this->smsGateway->sendSms($phoneNumber, $message);

        if ($result['success']) {
            $this->logNotification($phoneNumber, $message, 'payment_failed', 'sent');
        } else {
            $this->logNotification($phoneNumber, $message, 'payment_failed', 'failed', $result['error']);
        }

        return $result;
    }

    /**
     * Send receipt SMS
     */
    public function sendReceiptSms($phoneNumber, $donorName, $amount, $date) {
        $message = "Receipt: {$donorName} donated KES {$amount} on {$date}. Tax-exempt charity. Muguga Impact";

        $result = $this->smsGateway->sendSms($phoneNumber, $message);

        if ($result['success']) {
            $this->logNotification($phoneNumber, $message, 'receipt', 'sent');
        } else {
            $this->logNotification($phoneNumber, $message, 'receipt', 'failed', $result['error']);
        }

        return $result;
    }

    /**
     * Log notification to database
     */
    private function logNotification($phone, $message, $type, $status, $error = null) {
        try {
            $pdo = $this->db->getConnection();
            $stmt = $pdo->prepare("
                INSERT INTO sms_notifications (recipient_phone, message, message_type, status, gateway_response)
                VALUES (:phone, :message, :type, :status, :response)
            ");

            $stmt->execute([
                ':phone' => $phone,
                ':message' => $message,
                ':type' => $type,
                ':status' => $status,
                ':response' => $error ?? 'Success'
            ]);
        } catch (Exception $e) {
            error_log('Notification Log Error: ' . $e->getMessage());
        }
    }

    /**
     * Get pending notifications
     */
    public function getPendingNotifications() {
        try {
            $pdo = $this->db->getConnection();
            $stmt = $pdo->query("
                SELECT * FROM sms_notifications 
                WHERE status = 'pending'
                ORDER BY created_at ASC
                LIMIT 100
            ");
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (Exception $e) {
            error_log('Get Pending Notifications Error: ' . $e->getMessage());
            return [];
        }
    }

    /**
     * Retry failed notifications
     */
    public function retryFailedNotifications() {
        try {
            $pdo = $this->db->getConnection();
            $stmt = $pdo->query("
                SELECT * FROM sms_notifications 
                WHERE status = 'failed'
                AND created_at > DATE_SUB(NOW(), INTERVAL 24 HOUR)
                ORDER BY created_at ASC
                LIMIT 50
            ");

            $failed = $stmt->fetchAll(PDO::FETCH_ASSOC);
            $retryCount = 0;

            foreach ($failed as $notification) {
                $result = $this->smsGateway->sendSms($notification['recipient_phone'], $notification['message']);

                if ($result['success']) {
                    $updateStmt = $pdo->prepare("
                        UPDATE sms_notifications 
                        SET status = 'sent', sent_at = NOW()
                        WHERE id = :id
                    ");
                    $updateStmt->execute([':id' => $notification['id']]);
                    $retryCount++;
                }
            }

            return ['success' => true, 'retried' => $retryCount];
        } catch (Exception $e) {
            error_log('Retry Failed Notifications Error: ' . $e->getMessage());
            return ['success' => false, 'error' => $e->getMessage()];
        }
    }
}
?>
