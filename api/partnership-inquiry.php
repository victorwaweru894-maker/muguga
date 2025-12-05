<?php
require_once '../config/database.php';
require_once '../config/security.php';

// Handle partnership inquiry form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Rate limiting and CSRF verification
    if (!checkRateLimit($_SERVER['REMOTE_ADDR'] . '_partnership', 2, 3600)) {
        http_response_code(429);
        die(json_encode(['error' => 'Too many inquiry attempts']));
    }
    
    if (!verifyCSRFToken($_POST['csrf_token'] ?? '')) {
        http_response_code(403);
        die(json_encode(['error' => 'Security validation failed']));
    }

    $org_name = sanitizeInput($_POST['org_name'] ?? '');
    $email = sanitizeInput($_POST['email'] ?? '');
    $contact_person = sanitizeInput($_POST['contact_person'] ?? '');
    $phone = sanitizeInput($_POST['phone'] ?? '');
    $partnership_type = sanitizeInput($_POST['partnership_type'] ?? '');
    $message = sanitizeInput($_POST['message'] ?? '');

    // Validate inputs
    if (empty($org_name) || empty($email) || empty($contact_person) || empty($message)) {
        http_response_code(400);
        die(json_encode(['error' => 'All fields are required']));
    }
    
    if (!validateEmail($email)) {
        http_response_code(400);
        die(json_encode(['error' => 'Invalid email address']));
    }

    // Validate partnership type exists
    $typeExists = fetchOne("SELECT id FROM partnership_types WHERE id = ?", [$partnership_type]);
    if (!$typeExists) {
        http_response_code(400);
        die(json_encode(['error' => 'Invalid partnership type']));
    }

    $result = executeQuery(
        "INSERT INTO partnership_inquiries (org_name, contact_person, email, phone, partnership_type, message, status, created_at) 
         VALUES (?, ?, ?, ?, ?, ?, 'new', ?)",
        [$org_name, $contact_person, $email, $phone, $partnership_type, $message, date('Y-m-d H:i:s')]
    );

    if ($result) {
        http_response_code(200);
        die(json_encode(['success' => 'Partnership inquiry submitted successfully']));
    } else {
        http_response_code(500);
        die(json_encode(['error' => 'Failed to submit inquiry']));
    }
} else {
    http_response_code(405);
    die(json_encode(['error' => 'Method not allowed']));
}
?>
