<?php
/**
 * Admin: Downloads Management
 * Full CRUD for downloads
 */

require_once '../config/database.php';
require_once '../config/security.php';
require_once 'config/admin-security.php';

$adminSecurity = new AdminSecurity();
$adminSecurity->checkAdminSession();

$db = getDatabase();
$security = new Security();
$action = isset($_GET['action']) ? $security->sanitizeInput($_GET['action']) : 'list';
$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$message = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $token = isset($_POST['csrf_token']) ? $_POST['csrf_token'] : '';
    if (!$adminSecurity->validateCSRFToken($token)) {
        $error = 'Invalid security token';
    } else {
        if ($action === 'create' || $action === 'edit') {
            $title = $security->sanitizeInput($_POST['title'] ?? '');
            $description = $_POST['description'] ?? '';
            $category = $security->sanitizeInput($_POST['category'] ?? '');
            $version = $security->sanitizeInput($_POST['version'] ?? '');
            $file_url = $security->sanitizeInput($_POST['file_url'] ?? '');
            $file_type = $security->sanitizeInput($_POST['file_type'] ?? '');
            $display_order = (int)($_POST['display_order'] ?? 0);
            $is_published = isset($_POST['is_published']) ? 1 : 0;
            $is_featured = isset($_POST['is_featured']) ? 1 : 0;
            $requires_login = isset($_POST['requires_login']) ? 1 : 0;
            $system_requirements = $security->sanitizeInput($_POST['system_requirements'] ?? '');
            $changelog = $_POST['changelog'] ?? '';
            $meta_keywords = $security->sanitizeInput($_POST['meta_keywords'] ?? '');
            $meta_description = $security->sanitizeInput($_POST['meta_description'] ?? '');
            
            if (empty($title) || empty($file_url)) {
                $error = 'Title and File URL are required';
            } else {
                if ($action === 'create') {
                    $stmt = $db->prepare("
                        INSERT INTO downloads 
                        (title, description, category, version, file_url, file_type, display_order, is_published, is_featured, requires_login, system_requirements, changelog, meta_keywords, meta_description, created_by, updated_by)
                        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
                    ");
                    if ($stmt->execute([$title, $description, $category, $version, $file_url, $file_type, $display_order, $is_published, $is_featured, $requires_login, $system_requirements, $changelog, $meta_keywords, $meta_description, $_SESSION['admin_id'], $_SESSION['admin_id']])) {
                        $message = 'Download created successfully';
                        $action = 'list';
                    } else {
                        $error = 'Failed to create download';
                    }
                } else {
                    $stmt = $db->prepare("
                        UPDATE downloads 
                        SET title = ?, description = ?, category = ?, version = ?, file_url = ?, file_type = ?, display_order = ?, is_published = ?, is_featured = ?, requires_login = ?, system_requirements = ?, changelog = ?, meta_keywords = ?, meta_description = ?, updated_by = ?, updated_date = NOW()
                        WHERE id = ? AND created_by = ?
                    ");
                    if ($stmt->execute([$title, $description, $category, $version, $file_url, $file_type, $display_order, $is_published, $is_featured, $requires_login, $system_requirements, $changelog, $meta_keywords, $meta_description, $_SESSION['admin_id'], $id, $_SESSION['admin_id']])) {
                        $message = 'Download updated successfully';
                        $action = 'list';
                    } else {
                        $error = 'Failed to update download';
                    }
                }
            }
        } elseif ($action === 'delete' && $id > 0) {
            $stmt = $db->prepare("DELETE FROM downloads WHERE id = ? AND created_by = ?");
            if ($stmt->execute([$id, $_SESSION['admin_id']])) {
                $message = 'Download deleted successfully';
                $action = 'list';
            } else {
                $error = 'Failed to delete download';
            }
        }
    }
}

$item = null;
if ($action === 'edit' && $id > 0) {
    $stmt = $db->prepare("SELECT * FROM downloads WHERE id = ? AND created_by = ?");
    $stmt->execute([$id, $_SESSION['admin_id']]);
    $item = $stmt->fetch(PDO::FETCH_ASSOC);
}

$downloads = [];
if ($action === 'list') {
    $stmt = $db->prepare("SELECT * FROM downloads WHERE created_by = ? ORDER BY display_order, release_date DESC");
    $stmt->execute([$_SESSION['admin_id']]);
    $downloads = $stmt->fetchAll(PDO::FETCH_ASSOC);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Downloads Management - Admin</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.7.2/font/bootstrap-icons.css" rel="stylesheet">
    <style>
        .sidebar { background-color: #343a40; min-height: 100vh; }
        .sidebar a { color: #fff; text-decoration: none; display: block; padding: 0.5rem 1rem; }
        .sidebar a:hover { background-color: #495057; }
        .sidebar a.active { background-color: #007bff; }
    </style>
</head>
<body>
    <div class="d-flex">
        <!-- Sidebar -->
        <div class="sidebar p-3" style="width: 250px;">
            <h5 class="text-white mb-4">Admin Panel</h5>
            <a href="dashboard.php"><i class="bi bi-speedometer2"></i> Dashboard</a>
            <a href="content-management.php"><i class="bi bi-files"></i> All Pages</a>
            <a href="educational-materials.php"><i class="bi bi-book"></i> Educational Materials</a>
            <a href="admin-blogs.php"><i class="bi bi-newspaper"></i> Blogs & News</a>
            <a href="admin-faqs.php"><i class="bi bi-question-circle"></i> FAQs</a>
            <a href="admin-downloads.php" class="active"><i class="bi bi-download"></i> Downloads</a>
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
                <h2>Downloads Management</h2>
                <?php if ($action === 'list'): ?>
                    <a href="?action=create" class="btn btn-primary">
                        <i class="bi bi-plus"></i> Add New Download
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
                                <th>Version</th>
                                <th>Type</th>
                                <th>Status</th>
                                <th>Downloads</th>
                                <th>Order</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($downloads as $dl): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars(substr($dl['title'], 0, 50)); ?></td>
                                    <td><span class="badge bg-info"><?php echo htmlspecialchars($dl['category']); ?></span></td>
                                    <td><?php echo htmlspecialchars($dl['version']); ?></td>
                                    <td><?php echo htmlspecialchars($dl['file_type']); ?></td>
                                    <td>
                                        <?php if ($dl['is_published']): ?>
                                            <span class="badge bg-success">Published</span>
                                        <?php else: ?>
                                            <span class="badge bg-warning">Draft</span>
                                        <?php endif; ?>
                                    </td>
                                    <td><?php echo $dl['download_count']; ?></td>
                                    <td><?php echo $dl['display_order']; ?></td>
                                    <td>
                                        <a href="?action=edit&id=<?php echo $dl['id']; ?>" class="btn btn-sm btn-primary">
                                            <i class="bi bi-pencil"></i>
                                        </a>
                                        <a href="?action=delete&id=<?php echo $dl['id']; ?>" class="btn btn-sm btn-danger" 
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
                                <div class="col-md-6">
                                    <label for="title" class="form-label">Title *</label>
                                    <input type="text" class="form-control" id="title" name="title" required
                                           value="<?php echo htmlspecialchars($item['title'] ?? ''); ?>">
                                </div>
                                <div class="col-md-3">
                                    <label for="category" class="form-label">Category</label>
                                    <input type="text" class="form-control" id="category" name="category"
                                           value="<?php echo htmlspecialchars($item['category'] ?? ''); ?>">
                                </div>
                                <div class="col-md-3">
                                    <label for="version" class="form-label">Version</label>
                                    <input type="text" class="form-control" id="version" name="version"
                                           value="<?php echo htmlspecialchars($item['version'] ?? ''); ?>">
                                </div>
                            </div>

                            <div class="mb-3">
                                <label for="description" class="form-label">Description</label>
                                <textarea class="form-control" id="description" name="description" rows="3"><?php echo htmlspecialchars($item['description'] ?? ''); ?></textarea>
                            </div>

                            <div class="row mb-3">
                                <div class="col-md-8">
                                    <label for="file_url" class="form-label">File URL *</label>
                                    <input type="text" class="form-control" id="file_url" name="file_url" required
                                           value="<?php echo htmlspecialchars($item['file_url'] ?? ''); ?>" placeholder="/uploads/file.pdf">
                                </div>
                                <div class="col-md-4">
                                    <label for="file_type" class="form-label">File Type</label>
                                    <input type="text" class="form-control" id="file_type" name="file_type"
                                           value="<?php echo htmlspecialchars($item['file_type'] ?? ''); ?>" placeholder="PDF, ZIP, etc">
                                </div>
                            </div>

                            <div class="mb-3">
                                <label for="changelog" class="form-label">Changelog</label>
                                <textarea class="form-control" id="changelog" name="changelog" rows="3"><?php echo htmlspecialchars($item['changelog'] ?? ''); ?></textarea>
                            </div>

                            <div class="mb-3">
                                <label for="system_requirements" class="form-label">System Requirements</label>
                                <input type="text" class="form-control" id="system_requirements" name="system_requirements"
                                       value="<?php echo htmlspecialchars($item['system_requirements'] ?? ''); ?>">
                            </div>

                            <div class="row mb-3">
                                <div class="col-md-6">
                                    <label for="meta_keywords" class="form-label">Meta Keywords</label>
                                    <input type="text" class="form-control" id="meta_keywords" name="meta_keywords"
                                           value="<?php echo htmlspecialchars($item['meta_keywords'] ?? ''); ?>">
                                </div>
                                <div class="col-md-6">
                                    <label for="display_order" class="form-label">Display Order</label>
                                    <input type="number" class="form-control" id="display_order" name="display_order"
                                           value="<?php echo $item['display_order'] ?? 0; ?>">
                                </div>
                            </div>

                            <div class="mb-3">
                                <label for="meta_description" class="form-label">Meta Description</label>
                                <input type="text" class="form-control" id="meta_description" name="meta_description"
                                       value="<?php echo htmlspecialchars($item['meta_description'] ?? ''); ?>">
                            </div>

                            <div class="mb-3">
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" id="is_published" name="is_published"
                                           <?php echo isset($item['is_published']) && $item['is_published'] ? 'checked' : ''; ?>>
                                    <label class="form-check-label" for="is_published">
                                        Publish Download
                                    </label>
                                </div>
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" id="is_featured" name="is_featured"
                                           <?php echo isset($item['is_featured']) && $item['is_featured'] ? 'checked' : ''; ?>>
                                    <label class="form-check-label" for="is_featured">
                                        Feature Download
                                    </label>
                                </div>
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" id="requires_login" name="requires_login"
                                           <?php echo isset($item['requires_login']) && $item['requires_login'] ? 'checked' : ''; ?>>
                                    <label class="form-check-label" for="requires_login">
                                        Requires Login
                                    </label>
                                </div>
                            </div>

                            <div class="d-grid gap-2 d-md-flex justify-content-md-end">
                                <a href="?" class="btn btn-secondary">Cancel</a>
                                <button type="submit" class="btn btn-primary">
                                    <?php echo $action === 'edit' ? 'Update' : 'Create'; ?> Download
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
