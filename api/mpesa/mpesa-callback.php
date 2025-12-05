<?php
/**
 * M-Pesa Callback Handler
 * Processes M-Pesa STK Push callback responses
 */

require_once '../../config/database.php';
require_once '../../config/security.php';

// Get the callback data
$callbackData = file_get_contents('php://input');
$logFile = '../../logs/mpesa_callback.log';

// Log all callback data for debugging
file_put_contents($logFile, date('Y-m-d H:i:s') . ' - Raw Callback: ' . $callbackData . "\n", FILE_APPEND);

$data = json_decode($callbackData, true);

try {
    $db = new Database();
    $pdo = $db->getConnection();

    // Extract callback data
    $resultCode = $data['Body']['stkCallback']['ResultCode'] ?? null;
    $resultDesc = $data['Body']['stkCallback']['ResultDesc'] ?? null;
    $checkoutRequestId = $data['Body']['stkCallback']['CheckoutRequestID'] ?? null;
    $merchantRequestId = $data['Body']['stkCallback']['MerchantRequestID'] ?? null;

    // Find the transaction
    $stmt = $pdo->prepare("
        SELECT pt.*, d.id as donation_id, d.donor_phone 
        FROM payment_transactions pt
        LEFT JOIN donations d ON pt.donation_id = d.id
        WHERE pt.reference_number = :ref_number
        LIMIT 1
    ");
    $stmt->execute([':ref_number' => $checkoutRequestId]);
    $transaction = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($transaction) {
        if ($resultCode == 0) {
            // Success
            $callbackMetadata = $data['Body']['stkCallback']['CallbackMetadata']['Item'] ?? [];
            $mpesaReceipt = '';
            $mpesaPhone = '';
            $amount = '';

            foreach ($callbackMetadata as $item) {
                if ($item['Name'] === 'MpesaReceiptNumber') {
                    $mpesaReceipt = $item['Value'];
                } elseif ($item['Name'] === 'PhoneNumber') {
                    $mpesaPhone = $item['Value'];
                } elseif ($item['Name'] === 'Amount') {
                    $amount = $item['Value'];
                }
            }

            // Update transaction status
            $updateStmt = $pdo->prepare("
                UPDATE payment_transactions 
                SET status = 'success',
                    mpesa_receipt_number = :receipt,
                    mpesa_phone_number = :phone,
                    gateway_response = :response
                WHERE id = :id
            ");
            $updateStmt->execute([
                ':receipt' => $mpesaReceipt,
                ':phone' => $mpesaPhone,
                ':response' => json_encode($data['Body']['stkCallback']),
                ':id' => $transaction['id']
            ]);

            // Update donation status
            $donationStmt = $pdo->prepare("
                UPDATE donations 
                SET status = 'completed'
                WHERE id = :id
            ");
            $donationStmt->execute([':id' => $transaction['donation_id']]);

            // Log success
            file_put_contents($logFile, date('Y-m-d H:i:s') . ' - Success: ' . $mpesaReceipt . "\n", FILE_APPEND);

        } else {
            // Failed payment
            $updateStmt = $pdo->prepare("
                UPDATE payment_transactions 
                SET status = 'failed',
                    error_message = :error,
                    gateway_response = :response
                WHERE id = :id
            ");
            $updateStmt->execute([
                ':error' => $resultDesc,
                ':response' => json_encode($data['Body']['stkCallback']),
                ':id' => $transaction['id']
            ]);

            // Update donation status
            $donationStmt = $pdo->prepare("
                UPDATE donations 
                SET status = 'failed'
                WHERE id = :id
            ");
            $donationStmt->execute([':id' => $transaction['donation_id']]);

            file_put_contents($logFile, date('Y-m-d H:i:s') . ' - Failed: ' . $resultDesc . "\n", FILE_APPEND);
        }
    }

    // Send success response to M-Pesa
    http_response_code(200);
    echo json_encode(['ResultCode' => 0]);

} catch (Exception $e) {
    file_put_contents($logFile, date('Y-m-d H:i:s') . ' - Error: ' . $e->getMessage() . "\n", FILE_APPEND);
    http_response_code(200);
    echo json_encode(['ResultCode' => 1]);
}
?>
