<?php
/**
 * Public Donation Processing API Endpoint
 * POST endpoint for donation form submissions
 */

require_once '../../config/database.php';
require_once '../../config/security-enhanced.php';
require_once '../donations/donation-processor.php';

// Initialize security
SecurityHandler::initSecurityHeaders();
header('Content-Type: application/json');

// Rate limiting
$securityHandler = new SecurityHandler();
$clientIp = $_SERVER['REMOTE_ADDR'] ?? '';

if (!$securityHandler->checkRateLimit('donation_' . $clientIp, 10, 3600)) {
    http_response_code(429);
    echo json_encode([
        'success' => false,
        'error' => 'Too many requests. Please try again later.'
    ]);
    exit();
}

// Only allow POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'error' => 'Method not allowed']);
    exit();
}

try {
    // Validate and sanitize input
    $donorName = $_POST['donor_name'] ?? '';
    $donorEmail = $_POST['donor_email'] ?? '';
    $donorPhone = $_POST['donor_phone'] ?? '';
    $amount = $_POST['amount'] ?? '';
    $donationType = $_POST['donation_type'] ?? 'one_time';
    $message = $_POST['message'] ?? '';

    // Validate all fields
    if (empty($donorName) || empty($donorEmail) || empty($donorPhone) || empty($amount)) {
        http_response_code(400);
        echo json_encode([
            'success' => false,
            'error' => 'All fields are required'
        ]);
        exit();
    }

    // Validate email
    if (!SecurityHandler::validateEmail($donorEmail)) {
        http_response_code(400);
        echo json_encode([
            'success' => false,
            'error' => 'Invalid email address'
        ]);
        exit();
    }

    // Validate phone
    if (!SecurityHandler::validatePhoneNumber($donorPhone)) {
        http_response_code(400);
        echo json_encode([
            'success' => false,
            'error' => 'Invalid phone number. Please use Kenyan format.'
        ]);
        exit();
    }

    // Process donation
    $processor = new DonationProcessor();
    $result = $processor->processDonation(
        $donorName,
        $donorEmail,
        $donorPhone,
        $amount,
        $donationType,
        $message
    );

    if ($result['success']) {
        http_response_code(200);
        echo json_encode($result);
    } else {
        http_response_code(400);
        echo json_encode($result);
    }

} catch (Exception $e) {
    error_log('Donation API Error: ' . $e->getMessage());
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'error' => 'Server error. Please try again later.'
    ]);
}
?>
