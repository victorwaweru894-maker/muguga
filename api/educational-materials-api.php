<?php
/**
 * API: Educational Materials CRUD
 * Handles create, read, update, delete for educational materials
 */

header('Content-Type: application/json');
require_once '../config/database.php';
require_once '../config/security.php';
require_once '../admin/config/admin-security.php';

$security = new Security();
$adminSecurity = new AdminSecurity();
$db = getDatabase();
$method = $_SERVER['REQUEST_METHOD'];
$action = isset($_GET['action']) ? $security->sanitizeInput($_GET['action']) : '';

try {
    // Check admin authentication for write operations
    if (in_array($method, ['POST', 'PUT', 'DELETE'])) {
        if (!isset($_SESSION['admin_id'])) {
            http_response_code(401);
            throw new Exception('Unauthorized');
        }
    }

    if ($method === 'GET') {
        if ($action === 'list') {
            $page = (int)($_GET['page'] ?? 1);
            $limit = (int)($_GET['limit'] ?? 12);
            $offset = ($page - 1) * $limit;
            $category = $security->sanitizeInput($_GET['category'] ?? '');
            
            $query = "SELECT * FROM educational_materials WHERE is_published = 1";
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
            $materials = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            echo json_encode(['success' => true, 'data' => $materials, 'page' => $page]);
        } elseif ($action === 'detail' && isset($_GET['id'])) {
            $id = (int)$_GET['id'];
            $stmt = $db->prepare("SELECT * FROM educational_materials WHERE id = ? AND is_published = 1");
            $stmt->execute([$id]);
            $material = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if ($material) {
                // Increment view count
                $db->prepare("UPDATE educational_materials SET view_count = view_count + 1 WHERE id = ?")->execute([$id]);
                echo json_encode(['success' => true, 'data' => $material]);
            } else {
                http_response_code(404);
                echo json_encode(['success' => false, 'error' => 'Material not found']);
            }
        }
    } elseif ($method === 'POST') {
        if ($action === 'create') {
            $input = json_decode(file_get_contents('php://input'), true);
            $title = $security->sanitizeInput($input['title'] ?? '');
            $description = $input['description'] ?? '';
            $content = $input['content'] ?? '';
            $category = $security->sanitizeInput($input['category'] ?? '');
            $author = $security->sanitizeInput($input['author'] ?? '');
            
            if (empty($title)) {
                throw new Exception('Title is required');
            }
            
            $stmt = $db->prepare("
                INSERT INTO educational_materials 
                (title, description, content, category, author, created_by, updated_by)
                VALUES (?, ?, ?, ?, ?, ?, ?)
            ");
            
            if ($stmt->execute([$title, $description, $content, $category, $author, $_SESSION['admin_id'], $_SESSION['admin_id']])) {
                echo json_encode(['success' => true, 'message' => 'Material created', 'id' => $db->lastInsertId()]);
            } else {
                throw new Exception('Failed to create material');
            }
        }
    } elseif ($method === 'PUT') {
        if ($action === 'update' && isset($_GET['id'])) {
            $input = json_decode(file_get_contents('php://input'), true);
            $id = (int)$_GET['id'];
            $title = $security->sanitizeInput($input['title'] ?? '');
            $description = $input['description'] ?? '';
            $content = $input['content'] ?? '';
            $category = $security->sanitizeInput($input['category'] ?? '');
            $is_published = (int)($input['is_published'] ?? 0);
            
            if (empty($title)) {
                throw new Exception('Title is required');
            }
            
            $stmt = $db->prepare("
                UPDATE educational_materials 
                SET title = ?, description = ?, content = ?, category = ?, is_published = ?, updated_by = ?, updated_date = NOW()
                WHERE id = ? AND created_by = ?
            ");
            
            if ($stmt->execute([$title, $description, $content, $category, $is_published, $_SESSION['admin_id'], $id, $_SESSION['admin_id']])) {
                echo json_encode(['success' => true, 'message' => 'Material updated']);
            } else {
                throw new Exception('Failed to update material');
            }
        }
    } elseif ($method === 'DELETE') {
        if ($action === 'delete' && isset($_GET['id'])) {
            $id = (int)$_GET['id'];
            $stmt = $db->prepare("DELETE FROM educational_materials WHERE id = ? AND created_by = ?");
            
            if ($stmt->execute([$id, $_SESSION['admin_id']])) {
                echo json_encode(['success' => true, 'message' => 'Material deleted']);
            } else {
                throw new Exception('Failed to delete material');
            }
        }
    }
} catch (Exception $e) {
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
}
?>
