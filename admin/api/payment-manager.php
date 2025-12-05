<?php
/**
 * Admin Payment Manager
 * CRUD operations for donations and payment transactions
 */

require_once '../../config/database.php';
require_once '../../config/security.php';

class AdminPaymentManager {
    private $db;
    private $securityHandler;

    public function __construct() {
        $this->db = new Database();
        $this->securityHandler = new SecurityHandler();
    }

    /**
     * Get all donations with filtering and pagination
     */
    public function getDonations($filters = [], $page = 1, $perPage = 20) {
        try {
            $pdo = $this->db->getConnection();
            $offset = ($page - 1) * $perPage;

            $query = "
                SELECT d.*, pt.status as transaction_status, pt.mpesa_receipt_number
                FROM donations d
                LEFT JOIN payment_transactions pt ON d.id = pt.donation_id
                WHERE 1=1
            ";

            $params = [];

            // Status filter
            if (!empty($filters['status'])) {
                $query .= " AND d.status = :status";
                $params[':status'] = $filters['status'];
            }

            // Date range filter
            if (!empty($filters['from_date'])) {
                $query .= " AND DATE(d.created_at) >= :from_date";
                $params[':from_date'] = $filters['from_date'];
            }

            if (!empty($filters['to_date'])) {
                $query .= " AND DATE(d.created_at) <= :to_date";
                $params[':to_date'] = $filters['to_date'];
            }

            // Donor email/name search
            if (!empty($filters['search'])) {
                $query .= " AND (d.donor_name LIKE :search OR d.donor_email LIKE :search OR d.donor_phone LIKE :search)";
                $params[':search'] = '%' . $filters['search'] . '%';
            }

            // Amount range filter
            if (!empty($filters['min_amount'])) {
                $query .= " AND d.amount >= :min_amount";
                $params[':min_amount'] = (float)$filters['min_amount'];
            }

            if (!empty($filters['max_amount'])) {
                $query .= " AND d.amount <= :max_amount";
                $params[':max_amount'] = (float)$filters['max_amount'];
            }

            // Get total count
            $countQuery = str_replace('SELECT d.*, pt.status as transaction_status, pt.mpesa_receipt_number', 'SELECT COUNT(*) as total', $query);
            $countStmt = $pdo->prepare($countQuery);
            $countStmt->execute($params);
            $totalCount = $countStmt->fetch(PDO::FETCH_ASSOC)['total'];

            // Get paginated results
            $query .= " ORDER BY d.created_at DESC LIMIT :limit OFFSET :offset";
            $stmt = $pdo->prepare($query);
            foreach ($params as $key => $value) {
                $stmt->bindValue($key, $value);
            }
            $stmt->bindValue(':limit', $perPage, PDO::PARAM_INT);
            $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
            $stmt->execute();

            $donations = $stmt->fetchAll(PDO::FETCH_ASSOC);

            return [
                'success' => true,
                'donations' => $donations,
                'pagination' => [
                    'total' => $totalCount,
                    'current_page' => $page,
                    'per_page' => $perPage,
                    'total_pages' => ceil($totalCount / $perPage)
                ]
            ];

        } catch (Exception $e) {
            error_log('Get Donations Error: ' . $e->getMessage());
            return ['success' => false, 'error' => 'Server error'];
        }
    }

    /**
     * Get donation details with transaction info
     */
    public function getDonationDetails($donationId) {
        try {
            $pdo = $this->db->getConnection();

            $stmt = $pdo->prepare("
                SELECT d.*, pt.*, sms.* 
                FROM donations d
                LEFT JOIN payment_transactions pt ON d.id = pt.donation_id
                LEFT JOIN sms_notifications sms ON d.id = sms.related_donation_id
                WHERE d.id = :id
            ");

            $stmt->execute([':id' => (int)$donationId]);
            $donation = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$donation) {
                return ['success' => false, 'error' => 'Donation not found'];
            }

            return ['success' => true, 'donation' => $donation];

        } catch (Exception $e) {
            error_log('Get Donation Details Error: ' . $e->getMessage());
            return ['success' => false, 'error' => 'Server error'];
        }
    }

    /**
     * Update donation status
     */
    public function updateDonationStatus($donationId, $status, $adminId) {
        try {
            $pdo = $this->db->getConnection();
            $pdo->beginTransaction();

            $validStatuses = ['pending', 'completed', 'failed', 'refunded'];
            if (!in_array($status, $validStatuses)) {
                return ['success' => false, 'error' => 'Invalid status'];
            }

            $stmt = $pdo->prepare("
                UPDATE donations 
                SET status = :status, updated_at = NOW()
                WHERE id = :id
            ");

            $stmt->execute([
                ':status' => $status,
                ':id' => (int)$donationId
            ]);

            // Log audit
            $this->logAudit($adminId, 'update_donation_status', 'donations', $donationId, null, ['status' => $status]);

            $pdo->commit();

            return ['success' => true, 'message' => 'Donation status updated'];

        } catch (Exception $e) {
            error_log('Update Donation Status Error: ' . $e->getMessage());
            return ['success' => false, 'error' => 'Server error'];
        }
    }

    /**
     * Delete donation (soft delete)
     */
    public function deleteDonation($donationId, $adminId) {
        try {
            $pdo = $this->db->getConnection();
            $pdo->beginTransaction();

            // Get old values for audit
            $oldStmt = $pdo->prepare("SELECT * FROM donations WHERE id = :id");
            $oldStmt->execute([':id' => (int)$donationId]);
            $oldValues = $oldStmt->fetch(PDO::FETCH_ASSOC);

            // Delete related transactions
            $txnStmt = $pdo->prepare("DELETE FROM payment_transactions WHERE donation_id = :id");
            $txnStmt->execute([':id' => (int)$donationId]);

            // Delete donation
            $stmt = $pdo->prepare("DELETE FROM donations WHERE id = :id");
            $stmt->execute([':id' => (int)$donationId]);

            // Log audit
            $this->logAudit($adminId, 'delete_donation', 'donations', $donationId, $oldValues, null);

            $pdo->commit();

            return ['success' => true, 'message' => 'Donation deleted'];

        } catch (Exception $e) {
            error_log('Delete Donation Error: ' . $e->getMessage());
            return ['success' => false, 'error' => 'Server error'];
        }
    }

    /**
     * Export donations to CSV
     */
    public function exportDonationsToCSV($filters = []) {
        try {
            $pdo = $this->db->getConnection();

            $query = "
                SELECT d.id, d.donor_name, d.donor_email, d.donor_phone, d.amount, 
                       d.currency, d.donation_type, d.status, d.created_at,
                       pt.mpesa_receipt_number, pt.transaction_id
                FROM donations d
                LEFT JOIN payment_transactions pt ON d.id = pt.donation_id
                WHERE 1=1
            ";

            $params = [];

            if (!empty($filters['status'])) {
                $query .= " AND d.status = :status";
                $params[':status'] = $filters['status'];
            }

            if (!empty($filters['from_date'])) {
                $query .= " AND DATE(d.created_at) >= :from_date";
                $params[':from_date'] = $filters['from_date'];
            }

            if (!empty($filters['to_date'])) {
                $query .= " AND DATE(d.created_at) <= :to_date";
                $params[':to_date'] = $filters['to_date'];
            }

            $query .= " ORDER BY d.created_at DESC";

            $stmt = $pdo->prepare($query);
            $stmt->execute($params);
            $donations = $stmt->fetchAll(PDO::FETCH_ASSOC);

            return [
                'success' => true,
                'data' => $donations,
                'filename' => 'donations_' . date('Y-m-d_H-i-s') . '.csv'
            ];

        } catch (Exception $e) {
            error_log('Export Donations Error: ' . $e->getMessage());
            return ['success' => false, 'error' => 'Export failed'];
        }
    }

    /**
     * Get payment gateway configuration
     */
    public function getPaymentGateways() {
        try {
            $pdo = $this->db->getConnection();
            $stmt = $pdo->query("
                SELECT id, gateway_name, gateway_type, is_live, is_active, test_mode, created_at
                FROM payment_gateways
                ORDER BY created_at DESC
            ");

            $gateways = $stmt->fetchAll(PDO::FETCH_ASSOC);

            return ['success' => true, 'gateways' => $gateways];

        } catch (Exception $e) {
            error_log('Get Payment Gateways Error: ' . $e->getMessage());
            return ['success' => false, 'error' => 'Server error'];
        }
    }

    /**
     * Update payment gateway
     */
    public function updatePaymentGateway($gatewayId, $apiKey, $apiSecret, $isLive, $adminId) {
        try {
            $pdo = $this->db->getConnection();
            $pdo->beginTransaction();

            // Validate inputs
            if (empty($apiKey) || empty($apiSecret)) {
                return ['success' => false, 'error' => 'API credentials required'];
            }

            // Get old values
            $oldStmt = $pdo->prepare("SELECT * FROM payment_gateways WHERE id = :id");
            $oldStmt->execute([':id' => (int)$gatewayId]);
            $oldValues = $oldStmt->fetch(PDO::FETCH_ASSOC);

            // Update gateway
            $stmt = $pdo->prepare("
                UPDATE payment_gateways 
                SET api_key = :key, api_secret = :secret, is_live = :live, updated_at = NOW()
                WHERE id = :id
            ");

            $stmt->execute([
                ':key' => $this->encryptSensitiveData($apiKey),
                ':secret' => $this->encryptSensitiveData($apiSecret),
                ':live' => (int)$isLive,
                ':id' => (int)$gatewayId
            ]);

            // Log audit
            $this->logAudit($adminId, 'update_payment_gateway', 'payment_gateways', $gatewayId, $oldValues, 
                ['is_live' => $isLive]);

            $pdo->commit();

            return ['success' => true, 'message' => 'Payment gateway updated'];

        } catch (Exception $e) {
            error_log('Update Payment Gateway Error: ' . $e->getMessage());
            return ['success' => false, 'error' => 'Server error'];
        }
    }

    /**
     * Log audit trail
     */
    private function logAudit($adminId, $action, $tableName, $recordId, $oldValues, $newValues) {
        try {
            $pdo = $this->db->getConnection();
            $stmt = $pdo->prepare("
                INSERT INTO audit_log (admin_id, action, table_name, record_id, old_values, new_values, ip_address, user_agent, created_at)
                VALUES (:admin_id, :action, :table, :record_id, :old, :new, :ip, :agent, NOW())
            ");

            $stmt->execute([
                ':admin_id' => $adminId,
                ':action' => $action,
                ':table' => $tableName,
                ':record_id' => $recordId,
                ':old' => json_encode($oldValues),
                ':new' => json_encode($newValues),
                ':ip' => $_SERVER['REMOTE_ADDR'] ?? '',
                ':agent' => $_SERVER['HTTP_USER_AGENT'] ?? ''
            ]);
        } catch (Exception $e) {
            error_log('Audit Log Error: ' . $e->getMessage());
        }
    }

    /**
     * Encrypt sensitive data
     */
    private function encryptSensitiveData($data) {
        $encryptionKey = getenv('ENCRYPTION_KEY');
        if (!$encryptionKey) {
            return $data; // Fallback if key not set
        }
        return base64_encode(openssl_encrypt($data, 'AES-256-CBC', $encryptionKey, false, substr($encryptionKey, 0, 16)));
    }
}
?>
