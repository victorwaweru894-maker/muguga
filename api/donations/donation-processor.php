<?php
/**
 * Donation Processor
 * Handles donation creation and payment initiation
 */

require_once '../../config/database.php';
require_once '../../config/security.php';
require_once '../mpesa/mpesa-gateway.php';
require_once '../sms/notification-manager.php';

class DonationProcessor {
    private $db;
    private $mpesaGateway;
    private $notificationManager;
    private $securityHandler;

    public function __construct() {
        $this->db = new Database();
        $this->securityHandler = new SecurityHandler();
        $this->mpesaGateway = new MpesaGateway([
            'consumer_key' => getenv('MPESA_CONSUMER_KEY'),
            'consumer_secret' => getenv('MPESA_CONSUMER_SECRET'),
            'business_short_code' => getenv('MPESA_BUSINESS_SHORT_CODE'),
            'passkey' => getenv('MPESA_PASSKEY'),
            'callback_url' => getenv('MPESA_CALLBACK_URL'),
            'environment' => getenv('MPESA_ENVIRONMENT') ?? 'sandbox'
        ]);
        $this->notificationManager = new NotificationManager();
    }

    /**
     * Create donation and initiate payment
     */
    public function processDonation($donorName, $donorEmail, $donorPhone, $amount, $donationType = 'one_time', $message = '') {
        try {
            // Validate inputs
            $validation = $this->validateDonationInput($donorName, $donorEmail, $donorPhone, $amount);
            if (!$validation['valid']) {
                return ['success' => false, 'error' => $validation['error']];
            }

            $pdo = $this->db->getConnection();
            $pdo->beginTransaction();

            // Create donation record
            $donationStmt = $pdo->prepare("
                INSERT INTO donations (donor_name, donor_email, donor_phone, amount, currency, donation_type, status, message)
                VALUES (:name, :email, :phone, :amount, 'KES', :type, 'pending', :message)
            ");

            $donationStmt->execute([
                ':name' => sanitizeInput($donorName),
                ':email' => sanitizeEmail($donorEmail),
                ':phone' => sanitizePhoneNumber($donorPhone),
                ':amount' => (float)$amount,
                ':type' => $donationType,
                ':message' => sanitizeInput($message)
            ]);

            $donationId = $pdo->lastInsertId();

            // Create payment transaction record
            $transactionStmt = $pdo->prepare("
                INSERT INTO payment_transactions (donation_id, payment_method, status, amount)
                VALUES (:donation_id, 'mpesa', 'initiated', :amount)
            ");

            $transactionStmt->execute([
                ':donation_id' => $donationId,
                ':amount' => (float)$amount
            ]);

            $transactionId = $pdo->lastInsertId();

            // Get transaction for reference
            $txnStmt = $pdo->prepare("SELECT id, reference_number FROM payment_transactions WHERE id = :id");
            $txnStmt->execute([':id' => $transactionId]);
            $transaction = $txnStmt->fetch(PDO::FETCH_ASSOC);

            // Update transaction reference
            $refStmt = $pdo->prepare("
                UPDATE payment_transactions 
                SET reference_number = :ref 
                WHERE id = :id
            ");
            $refStmt->execute([
                ':ref' => 'DGT-' . date('YmdHis') . '-' . $transactionId,
                ':id' => $transactionId
            ]);

            // Initiate M-Pesa STK Push
            $stkResponse = $this->mpesaGateway->initiateStkPush(
                sanitizePhoneNumber($donorPhone),
                (int)$amount,
                'DGT-' . $donationId,
                'Muguga Impact Donation'
            );

            if (!$stkResponse['success']) {
                $pdo->rollBack();
                return [
                    'success' => false,
                    'error' => 'Failed to initiate payment. Please try again.',
                    'details' => $stkResponse['response'] ?? []
                ];
            }

            // Update transaction with M-Pesa response
            $updateStmt = $pdo->prepare("
                UPDATE payment_transactions 
                SET gateway_response = :response,
                    status = 'processing'
                WHERE id = :id
            ");
            $updateStmt->execute([
                ':response' => json_encode($stkResponse['response']),
                ':id' => $transactionId
            ]);

            $pdo->commit();

            // Send confirmation SMS
            $this->notificationManager->sendDonationConfirmationSms(
                $donorPhone,
                $donorName,
                $amount,
                'DGT-' . $donationId
            );

            return [
                'success' => true,
                'donation_id' => $donationId,
                'transaction_id' => $transactionId,
                'message' => 'Payment initiated. Please enter your M-Pesa PIN to complete the transaction.',
                'stk_response' => $stkResponse['response']
            ];

        } catch (Exception $e) {
            error_log('Donation Processing Error: ' . $e->getMessage());
            return ['success' => false, 'error' => 'Server error. Please try again later.'];
        }
    }

    /**
     * Validate donation inputs
     */
    private function validateDonationInput($name, $email, $phone, $amount) {
        if (empty($name) || strlen($name) < 2) {
            return ['valid' => false, 'error' => 'Please provide a valid name'];
        }

        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return ['valid' => false, 'error' => 'Please provide a valid email address'];
        }

        if (!preg_match('/^254\d{9}$|^\+254\d{9}$|^0\d{9}$/', str_replace([' ', '-'], '', $phone))) {
            return ['valid' => false, 'error' => 'Please provide a valid Kenyan phone number'];
        }

        $amount = (float)$amount;
        if ($amount < 1 || $amount > 999999) {
            return ['valid' => false, 'error' => 'Donation amount must be between KES 1 and KES 999,999'];
        }

        return ['valid' => true];
    }

    /**
     * Query donation status
     */
    public function getDonationStatus($donationId) {
        try {
            $pdo = $this->db->getConnection();
            $stmt = $pdo->prepare("
                SELECT d.*, pt.status as transaction_status, pt.mpesa_receipt_number
                FROM donations d
                LEFT JOIN payment_transactions pt ON d.id = pt.donation_id
                WHERE d.id = :id
                LIMIT 1
            ");

            $stmt->execute([':id' => (int)$donationId]);
            $donation = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$donation) {
                return ['success' => false, 'error' => 'Donation not found'];
            }

            return ['success' => true, 'donation' => $donation];

        } catch (Exception $e) {
            error_log('Get Donation Status Error: ' . $e->getMessage());
            return ['success' => false, 'error' => 'Server error'];
        }
    }

    /**
     * Get donation statistics
     */
    public function getDonationStats() {
        try {
            $pdo = $this->db->getConnection();

            $stats = [
                'total_donations' => 0,
                'total_amount' => 0,
                'successful_donations' => 0,
                'pending_donations' => 0,
                'average_donation' => 0,
                'monthly_total' => 0
            ];

            // Total donations and amount
            $stmt = $pdo->query("
                SELECT COUNT(*) as count, COALESCE(SUM(amount), 0) as total
                FROM donations
                WHERE status = 'completed'
            ");
            $result = $stmt->fetch(PDO::FETCH_ASSOC);
            $stats['successful_donations'] = $result['count'];
            $stats['total_amount'] = $result['total'];

            if ($result['count'] > 0) {
                $stats['average_donation'] = $result['total'] / $result['count'];
            }

            // Pending donations
            $stmt = $pdo->query("
                SELECT COUNT(*) as count FROM donations WHERE status = 'pending'
            ");
            $stats['pending_donations'] = $stmt->fetch(PDO::FETCH_ASSOC)['count'];

            // Monthly total (current month)
            $stmt = $pdo->query("
                SELECT COALESCE(SUM(amount), 0) as total
                FROM donations
                WHERE status = 'completed'
                AND MONTH(created_at) = MONTH(NOW())
                AND YEAR(created_at) = YEAR(NOW())
            ");
            $stats['monthly_total'] = $stmt->fetch(PDO::FETCH_ASSOC)['total'];

            $stats['total_donations'] = $result['count'];

            return ['success' => true, 'stats' => $stats];

        } catch (Exception $e) {
            error_log('Get Donation Stats Error: ' . $e->getMessage());
            return ['success' => false, 'error' => 'Server error'];
        }
    }
}

function sanitizeInput($input) {
    return htmlspecialchars(strip_tags(trim($input)), ENT_QUOTES, 'UTF-8');
}

function sanitizeEmail($email) {
    return filter_var(trim($email), FILTER_SANITIZE_EMAIL);
}

function sanitizePhoneNumber($phone) {
    $phone = preg_replace('/[^0-9\+]/', '', trim($phone));
    if (strpos($phone, '254') === false && strpos($phone, '+254') === false) {
        if (strpos($phone, '0') === 0) {
            $phone = '254' . substr($phone, 1);
        }
    }
    return str_replace('+', '', $phone);
}
?>
