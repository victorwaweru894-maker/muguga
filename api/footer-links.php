<?php
/**
 * API: Footer Links
 * Returns all active footer links as JSON
 */

header('Content-Type: application/json');
require_once '../config/database.php';

try {
    $db = getDatabase();
    $stmt = $db->prepare("SELECT * FROM footer_links WHERE is_active = 1 ORDER BY section_name, display_order");
    $stmt->execute();
    $links = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo json_encode($links);
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['error' => 'Failed to fetch footer links']);
}
?>
