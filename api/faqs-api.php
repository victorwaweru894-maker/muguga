<?php
/**
 * API: FAQs CRUD and Feedback
 */

header('Content-Type: application/json');
require_once '../config/database.php';

$db = getDatabase();
$method = $_SERVER['REQUEST_METHOD'];
$action = isset($_GET['action']) ? $_GET['action'] : '';

try {
    if ($method === 'GET') {
        if ($action === 'list') {
            $category = isset($_GET['category']) ? $_GET['category'] : '';
            
            $query = "SELECT id, question, answer, category FROM faqs WHERE is_published = 1";
            $params = [];
            
            if (!empty($category)) {
                $query .= " AND category = ?";
                $params[] = $category;
            }
            
            $query .= " ORDER BY display_order ASC";
            
            $stmt = $db->prepare($query);
            $stmt->execute($params);
            $faqs = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            echo json_encode(['success' => true, 'data' => $faqs]);
        }
    }
} catch (Exception $e) {
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
}
?>
