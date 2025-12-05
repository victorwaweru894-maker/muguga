<?php
/**
 * API: Blogs and News CRUD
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
            $limit = (int)($_GET['limit'] ?? 10);
            $offset = ($page - 1) * $limit;
            $category = $security->sanitizeInput($_GET['category'] ?? '');
            
            $query = "SELECT id, title, slug, excerpt, category, author_name, publish_date, view_count, comment_count FROM blogs_and_news WHERE is_published = 1";
            $params = [];
            
            if (!empty($category)) {
                $query .= " AND category = ?";
                $params[] = $category;
            }
            
            $query .= " ORDER BY is_featured DESC, publish_date DESC LIMIT ? OFFSET ?";
            $params[] = $limit;
            $params[] = $offset;
            
            $stmt = $db->prepare($query);
            $stmt->execute($params);
            $posts = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            echo json_encode(['success' => true, 'data' => $posts, 'page' => $page]);
        } elseif ($action === 'detail' && isset($_GET['id'])) {
            $id = (int)$_GET['id'];
            $stmt = $db->prepare("SELECT * FROM blogs_and_news WHERE id = ? AND is_published = 1");
            $stmt->execute([$id]);
            $post = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if ($post) {
                $db->prepare("UPDATE blogs_and_news SET view_count = view_count + 1 WHERE id = ?")->execute([$id]);
                echo json_encode(['success' => true, 'data' => $post]);
            } else {
                http_response_code(404);
                echo json_encode(['success' => false, 'error' => 'Post not found']);
            }
        }
    }
} catch (Exception $e) {
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
}
?>
