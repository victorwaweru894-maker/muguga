<?php
/**
 * API: FAQ Feedback
 * Track helpful/not helpful votes on FAQs
 */

header('Content-Type: application/json');
require_once '../config/database.php';
require_once '../config/security.php';

try {
    $data = json_decode(file_get_contents('php://input'), true);
    $faq_id = (int)($data['faq_id'] ?? 0);
    $helpful = (int)($data['helpful'] ?? 0);
    
    if ($faq_id === 0) {
        http_response_code(400);
        echo json_encode(['error' => 'Invalid FAQ ID', 'message' => 'Invalid request']);
        exit;
    }
    
    $db = getDatabase();
    
    if ($helpful === 1) {
        $stmt = $db->prepare("UPDATE faqs SET helpful_count = helpful_count + 1 WHERE id = ?");
    } else {
        $stmt = $db->prepare("UPDATE faqs SET not_helpful_count = not_helpful_count + 1 WHERE id = ?");
    }
    
    if ($stmt->execute([$faq_id])) {
        echo json_encode(['message' => 'Thank you for your feedback!', 'success' => true]);
    } else {
        http_response_code(500);
        echo json_encode(['error' => 'Failed to record feedback', 'message' => 'Please try again']);
    }
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['error' => 'Server error', 'message' => $e->getMessage()]);
}
?>
