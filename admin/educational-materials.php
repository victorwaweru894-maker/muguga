<?php
/**
 * Admin: Educational Materials Management
 * Full CRUD operations for educational materials
 */

require_once '../config/database.php';
require_once '../config/security.php';
require_once 'config/admin-security.php';

// Check admin session
$adminSecurity = new AdminSecurity();
$adminSecurity->checkAdminSession();

$db = getDatabase();
$security = new Security();
$action = isset($_GET['action']) ? $security->sanitizeInput($_GET['action']) : 'list';
$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$message = '';
$error = '';

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $token = isset($_POST['csrf_token']) ? $_POST['csrf_token'] : '';
    if (!$adminSecurity->validateCSRFToken($token)) {
        $error = 'Invalid security token';
    } else {
        if ($action === 'create' || $action === 'edit') {
            $title = $security->sanitizeInput($_POST['title'] ?? '');
            $description = $_POST['description'] ?? '';
            $content = $_POST['content'] ?? '';
            $category = $security->sanitizeInput($_POST['category'] ?? '');
            $author = $security->sanitizeInput($_POST['author'] ?? '');
            $is_published = isset($_POST['is_published']) ? 1 : 0;
            $is_featured = isset($_POST['is_featured']) ? 1 : 0;
            $meta_keywords = $security->sanitizeInput($_POST['meta_keywords'] ?? '');
            $meta_description = $security->sanitizeInput($_POST['meta_description'] ?? '');
            
            if (empty($title)) {
                $error = 'Title is required';
            } else {
                if ($action === 'create') {
                    $stmt = $db->prepare("
                        INSERT INTO educational_materials 
                        (title, description, content, category, author, is_published, is_featured, meta_keywords, meta_description, created_by, updated_by)
                        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
                    ");
                    if ($stmt->execute([$title, $description, $content, $category, $author, $is_published, $is_featured, $meta_keywords, $meta_description, $_SESSION['admin_id'], $_SESSION['admin_id']])) {
                        $message = 'Educational material created successfully';
                        $action = 'list';
                    } else {
                        $error = 'Failed to create educational material';
                    }
                } else {
                    $stmt = $db->prepare("
                        UPDATE educational_materials 
                        SET title = ?, description = ?, content = ?, category = ?, author = ?, is_published = ?, is_featured = ?, meta_keywords = ?, meta_description = ?, updated_by = ?, updated_date = NOW()
                        WHERE id = ? AND created_by = ?
                    ");
                    if ($stmt->execute([$title, $description, $content, $category, $author, $is_published, $is_featured, $meta_keywords, $meta_description, $_SESSION['admin_id'], $id, $_SESSION['admin_id']])) {
                        $message = 'Educational material updated successfully';
                        $action = 'list';
                    } else {
                        $error = 'Failed to update educational material';
                    }
                }
            }
        } elseif ($action === 'delete' && $id > 0) {
            $stmt = $db->prepare("DELETE FROM educational_materials WHERE id = ? AND created_by = ?");
            if ($stmt->execute([$id, $_SESSION['admin_id']])) {
                $message = 'Educational material deleted successfully';
                $action = 'list';
            } else {
                $error = 'Failed to delete educational material';
            }
        }
    }
}

// Fetch data for edit/view
$item = null;
if ($action === 'edit' && $id > 0) {
    $stmt = $db->prepare("SELECT * FROM educational_materials WHERE id = ? AND created_by = ?");
    $stmt->execute([$id, $_SESSION['admin_id']]);
    $item = $stmt->fetch(PDO::FETCH_ASSOC);
}

// Fetch list
$materials = [];
if ($action === 'list') {
    $stmt = $db->prepare("SELECT * FROM educational_materials WHERE created_by = ? ORDER BY created_at DESC");
    $stmt->execute([$_SESSION['admin_id']]);
    $materials = $stmt->fetchAll(PDO::FETCH_ASSOC);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Educational Materials Management - Admin</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.7.2/font/bootstrap-icons.css" rel="stylesheet">
    <style>
        .sidebar { background-color: #343a40; min-height: 100vh; }
        .sidebar a { color: #fff; text-decoration: none; display: block; padding: 0.5rem 1rem; }
        .sidebar a:hover { background-color: #495057; }
    </style>
</head>
<body>
    <div class="d-flex">
        <!-- Sidebar -->
        <div class="sidebar p-3" style="width: 250px;">
            <h5 class="text-white mb-4">Admin Panel</h5>
            <a href="dashboard.php"><i class="bi bi-speedometer2"></i> Dashboard</a>
            <a href="content-management.php"><i class="bi bi-files"></i> All Pages</a>
            <a href="educational-materials.php" class="active bg-primary"><i class="bi bi-book"></i> Educational Materials</a>
            <a href="admin-blogs.php"><i class="bi bi-newspaper"></i> Blogs & News</a>
            <a href="admin-faqs.php"><i class="bi bi-question-circle"></i> FAQs</a>
            <a href="admin-downloads.php"><i class="bi bi-download"></i> Downloads</a>
            <a href="admin-footer.php"><i class="bi bi-layout-bottom"></i> Footer Links</a>
            <a href="payments-dashboard.php"><i class="bi bi-credit-card"></i> Payments</a>
            <hr class="border-secondary">
            <a href="logout.php"><i class="bi bi-box-arrow-right"></i> Logout</a>
        </div>

        <!-- Main Content -->
        <div class="flex-grow-1 p-4">
            <?php if (!empty($message)): ?>
                <div class="alert alert-success alert-dismissible fade show" role="alert">
                    <?php echo htmlspecialchars($message); ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>

            <?php if (!empty($error)): ?>
                <div class="alert alert-danger alert-dismissible fade show" role="alert">
                    <?php echo htmlspecialchars($error); ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>

            <div class="d-flex justify-content-between align-items-center mb-4">
                <h2>Educational Materials Management</h2>
                <?php if ($action === 'list'): ?>
                    <a href="?action=create" class="btn btn-primary">
                        <i class="bi bi-plus"></i> Add New Material
                    </a>
                <?php else: ?>
                    <a href="?" class="btn btn-secondary">Back to List</a>
                <?php endif; ?>
            </div>

            <?php if ($action === 'list'): ?>
                <!-- List View -->
                <div class="table-responsive">
                    <table class="table table-striped table-hover">
                        <thead class="table-dark">
                            <tr>
                                <th>Title</th>
                                <th>Category</th>
                                <th>Author</th>
                                <th>Status</th>
                                <th>Views</th>
                                <th>Created</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($materials as $mat): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars(substr($mat['title'], 0, 50)); ?></td>
                                    <td><span class="badge bg-info"><?php echo htmlspecialchars($mat['category']); ?></span></td>
                                    <td><?php echo htmlspecialchars($mat['author']); ?></td>
                                    <td>
                                        <?php if ($mat['is_published']): ?>
                                            <span class="badge bg-success">Published</span>
                                        <?php else: ?>
                                            <span class="badge bg-warning">Draft</span>
                                        <?php endif; ?>
                                    </td>
                                    <td><?php echo $mat['view_count']; ?></td>
                                    <td><?php echo date('M d, Y', strtotime($mat['created_at'])); ?></td>
                                    <td>
                                        <a href="?action=edit&id=<?php echo $mat['id']; ?>" class="btn btn-sm btn-primary">
                                            <i class="bi bi-pencil"></i>
                                        </a>
                                        <a href="?action=delete&id=<?php echo $mat['id']; ?>" class="btn btn-sm btn-danger" 
                                           onclick="return confirm('Are you sure?')">
                                            <i class="bi bi-trash"></i>
                                        </a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>

            <?php else: ?>
                <!-- Create/Edit Form -->
                <div class="card">
                    <div class="card-body">
                        <form method="POST">
                            <input type="hidden" name="csrf_token" value="<?php echo $adminSecurity->generateCSRFToken(); ?>">
                            
                            <div class="row mb-3">
                                <div class="col-md-8">
                                    <label for="title" class="form-label">Title *</label>
                                    <input type="text" class="form-control" id="title" name="title" required
                                           value="<?php echo htmlspecialchars($item['title'] ?? ''); ?>">
                                </div>
                                <div class="col-md-4">
                                    <label for="category" class="form-label">Category</label>
                                    <input type="text" class="form-control" id="category" name="category"
                                           value="<?php echo htmlspecialchars($item['category'] ?? ''); ?>">
                                </div>
                            </div>

                            <div class="mb-3">
                                <label for="author" class="form-label">Author</label>
                                <input type="text" class="form-control" id="author" name="author"
                                       value="<?php echo htmlspecialchars($item['author'] ?? ''); ?>">
                            </div>

                            <div class="mb-3">
                                <label for="description" class="form-label">Description</label>
                                <textarea class="form-control" id="description" name="description" rows="3"><?php echo htmlspecialchars($item['description'] ?? ''); ?></textarea>
                            </div>

                            <div class="mb-3">
                                <label for="content" class="form-label">Content</label>
                                <textarea class="form-control" id="content" name="content" rows="6"><?php echo htmlspecialchars($item['content'] ?? ''); ?></textarea>
                            </div>

                            <div class="row mb-3">
                                <div class="col-md-6">
                                    <label for="meta_keywords" class="form-label">Meta Keywords</label>
                                    <input type="text" class="form-control" id="meta_keywords" name="meta_keywords"
                                           value="<?php echo htmlspecialchars($item['meta_keywords'] ?? ''); ?>">
                                </div>
                                <div class="col-md-6">
                                    <label for="meta_description" class="form-label">Meta Description</label>
                                    <input type="text" class="form-control" id="meta_description" name="meta_description"
                                           value="<?php echo htmlspecialchars($item['meta_description'] ?? ''); ?>">
                                </div>
                            </div>

                            <div class="mb-3">
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" id="is_published" name="is_published"
                                           <?php echo isset($item['is_published']) && $item['is_published'] ? 'checked' : ''; ?>>
                                    <label class="form-check-label" for="is_published">
                                        Publish Material
                                    </label>
                                </div>
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" id="is_featured" name="is_featured"
                                           <?php echo isset($item['is_featured']) && $item['is_featured'] ? 'checked' : ''; ?>>
                                    <label class="form-check-label" for="is_featured">
                                        Featured Material
                                    </label>
                                </div>
                            </div>

                            <div class="d-grid gap-2 d-md-flex justify-content-md-end">
                                <a href="?" class="btn btn-secondary">Cancel</a>
                                <button type="submit" class="btn btn-primary">
                                    <?php echo $action === 'edit' ? 'Update' : 'Create'; ?> Material
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
