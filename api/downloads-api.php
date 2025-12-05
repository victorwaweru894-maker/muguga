<?php
/**
 * API: Downloads CRUD
 */

header('Content-Type: application/json');
require_once '../config/database.php';
require_once '../config/security.php';

$security = new Security();
$db = getDatabase();
$method = $_SERVER['REQUEST_METHOD'];
$action = isset($_GET['action']) ? $security->sanitizeInput($_GET['action']) : '';

try {
    if ($method === 'GET') {
        if ($action === 'list') {
            $page = (int)($_GET['page'] ?? 1);
            $limit = (int)($_GET['limit'] ?? 12);
            $offset = ($page - 1) * $limit;
            $category = $security->sanitizeInput($_GET['category'] ?? '');
            
            $query = "SELECT * FROM downloads WHERE is_published = 1";
            $params = [];
            
            if (!empty($category)) {
                $query .= " AND category = ?";
                $params[] = $category;
            }
            
            $query .= " ORDER BY is_featured DESC, display_order ASC, release_date DESC LIMIT ? OFFSET ?";
            $params[] = $limit;
            $params[] = $offset;
            
            $stmt = $db->prepare($query);
            $stmt->execute($params);
            $downloads = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            echo json_encode(['success' => true, 'data' => $downloads, 'page' => $page]);
        } elseif ($action === 'download' && isset($_GET['id'])) {
            $id = (int)$_GET['id'];
            $stmt = $db->prepare("SELECT file_url FROM downloads WHERE id = ? AND is_published = 1");
            $stmt->execute([$id]);
            $download = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if ($download) {
                $db->prepare("UPDATE downloads SET download_count = download_count + 1 WHERE id = ?")->execute([$id]);
                echo json_encode(['success' => true, 'file_url' => $download['file_url']]);
            } else {
                http_response_code(404);
                echo json_encode(['success' => false, 'error' => 'Download not found']);
            }
        }
    }
} catch (Exception $e) {
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
}
?>
