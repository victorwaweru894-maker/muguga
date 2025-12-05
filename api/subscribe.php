<?php
require_once '../config/database.php';
require_once '../config/security.php';

// Handle newsletter subscription
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Rate limiting
    if (!checkRateLimit($_SERVER['REMOTE_ADDR'], 5, 3600)) {
        http_response_code(429);
        die(json_encode(['error' => 'Too many subscription attempts. Please try again later.']));
    }

    $email = sanitizeInput($_POST['email'] ?? '');

    // Validate email
    if (!validateEmail($email)) {
        http_response_code(400);
        die(json_encode(['error' => 'Invalid email address']));
    }

    $stmt = executeQuery(
        "INSERT INTO newsletter_subscribers (email, subscription_date, status) VALUES (?, ?, 'active') 
         ON DUPLICATE KEY UPDATE status = 'active'",
        [$email, date('Y-m-d H:i:s')]
    );

    if ($stmt) {
        http_response_code(200);
        die(json_encode(['success' => 'Successfully subscribed to our newsletter!']));
    } else {
        http_response_code(500);
        die(json_encode(['error' => 'Subscription failed. Please try again.']));
    }
} else {
    http_response_code(405);
    die(json_encode(['error' => 'Method not allowed']));
}
?>
