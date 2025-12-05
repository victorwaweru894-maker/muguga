<?php
/**
 * Admin: Footer Links Management
 * Manage all footer section links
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
$section = isset($_GET['section']) ? $security->sanitizeInput($_GET['section']) : '';
$message = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $token = isset($_POST['csrf_token']) ? $_POST['csrf_token'] : '';
    if (!$adminSecurity->validateCSRFToken($token)) {
        $error = 'Invalid security token';
    } else {
        if ($action === 'create' || $action === 'edit') {
            $section_name = $security->sanitizeInput($_POST['section_name'] ?? '');
            $link_title = $security->sanitizeInput($_POST['link_title'] ?? '');
            $link_url = $security->sanitizeInput($_POST['link_url'] ?? '');
            $display_order = (int)($_POST['display_order'] ?? 0);
            $link_type = in_array($_POST['link_type'] ?? '', ['internal', 'external', 'page', 'email', 'phone']) ? $_POST['link_type'] : 'internal';
            $is_active = isset($_POST['is_active']) ? 1 : 0;
            $target_blank = isset($_POST['target_blank']) ? 1 : 0;
            $icon_class = $security->sanitizeInput($_POST['icon_class'] ?? '');
            
            if (empty($section_name) || empty($link_title) || empty($link_url)) {
                $error = 'Section, Title, and URL are required';
            } else {
                if ($action === 'create') {
                    $stmt = $db->prepare("
                        INSERT INTO footer_links 
                        (section_name, link_title, link_url, display_order, link_type, is_active, target_blank, icon_class, created_by, updated_by)
                        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
                    ");
                    if ($stmt->execute([$section_name, $link_title, $link_url, $display_order, $link_type, $is_active, $target_blank, $icon_class, $_SESSION['admin_id'], $_SESSION['admin_id']])) {
                        $message = 'Footer link created successfully';
                        $action = 'list';
                        $section = '';
                    } else {
                        $error = 'Failed to create footer link';
                    }
                } else {
                    $stmt = $db->prepare("
                        UPDATE footer_links 
                        SET section_name = ?, link_title = ?, link_url = ?, display_order = ?, link_type = ?, is_active = ?, target_blank = ?, icon_class = ?, updated_by = ?, updated_date = NOW()
                        WHERE id = ?
                    ");
                    if ($stmt->execute([$section_name, $link_title, $link_url, $display_order, $link_type, $is_active, $target_blank, $icon_class, $_SESSION['admin_id'], $id])) {
                        $message = 'Footer link updated successfully';
                        $action = 'list';
                        $section = '';
                    } else {
                        $error = 'Failed to update footer link';
                    }
                }
            }
        } elseif ($action === 'delete' && $id > 0) {
            $stmt = $db->prepare("DELETE FROM footer_links WHERE id = ?");
            if ($stmt->execute([$id])) {
                $message = 'Footer link deleted successfully';
                $action = 'list';
            } else {
                $error = 'Failed to delete footer link';
            }
        }
    }
}

$item = null;
if ($action === 'edit' && $id > 0) {
    $stmt = $db->prepare("SELECT * FROM footer_links WHERE id = ?");
    $stmt->execute([$id]);
    $item = $stmt->fetch(PDO::FETCH_ASSOC);
}

$links = [];
$sections = [];
if ($action === 'list') {
    $stmt = $db->prepare("SELECT * FROM footer_links ORDER BY section_name, display_order");
    $stmt->execute();
    $links = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Get unique sections
    $stmt = $db->prepare("SELECT DISTINCT section_name FROM footer_links ORDER BY section_name");
    $stmt->execute();
    $sections = $stmt->fetchAll(PDO::FETCH_COLUMN);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Footer Links Management - Admin</title>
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
            <a href="admin-downloads.php"><i class="bi bi-download"></i> Downloads</a>
            <a href="admin-footer.php" class="active"><i class="bi bi-layout-bottom"></i> Footer Links</a>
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
                <h2>Footer Links Management</h2>
                <?php if ($action === 'list'): ?>
                    <a href="?action=create" class="btn btn-primary">
                        <i class="bi bi-plus"></i> Add New Link
                    </a>
                <?php else: ?>
                    <a href="?" class="btn btn-secondary">Back to List</a>
                <?php endif; ?>
            </div>

            <?php if ($action === 'list'): ?>
                <!-- Filter by Section -->
                <div class="mb-3">
                    <div class="btn-group" role="group">
                        <a href="?" class="btn btn-outline-primary <?php echo empty($section) ? 'active' : ''; ?>">All Sections</a>
                        <?php foreach ($sections as $sec): ?>
                            <a href="?section=<?php echo urlencode($sec); ?>" 
                               class="btn btn-outline-primary <?php echo $section === $sec ? 'active' : ''; ?>">
                                <?php echo htmlspecialchars($sec); ?>
                            </a>
                        <?php endforeach; ?>
                    </div>
                </div>

                <!-- Links by Section -->
                <div class="table-responsive">
                    <table class="table table-striped table-hover">
                        <thead class="table-dark">
                            <tr>
                                <th>Section</th>
                                <th>Title</th>
                                <th>URL</th>
                                <th>Type</th>
                                <th>Order</th>
                                <th>Status</th>
                                <th>Target</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php 
                            $filtered_links = empty($section) ? $links : array_filter($links, fn($l) => $l['section_name'] === $section);
                            foreach ($filtered_links as $link): 
                            ?>
                                <tr>
                                    <td><strong><?php echo htmlspecialchars($link['section_name']); ?></strong></td>
                                    <td><?php echo htmlspecialchars($link['link_title']); ?></td>
                                    <td><small><?php echo htmlspecialchars(substr($link['link_url'], 0, 40)); ?></small></td>
                                    <td><span class="badge bg-info"><?php echo htmlspecialchars($link['link_type']); ?></span></td>
                                    <td><?php echo $link['display_order']; ?></td>
                                    <td>
                                        <?php if ($link['is_active']): ?>
                                            <span class="badge bg-success">Active</span>
                                        <?php else: ?>
                                            <span class="badge bg-warning">Inactive</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <?php if ($link['target_blank']): ?>
                                            <i class="bi bi-box-arrow-up-right text-info"></i> New Window
                                        <?php else: ?>
                                            Same
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <a href="?action=edit&id=<?php echo $link['id']; ?>" class="btn btn-sm btn-primary">
                                            <i class="bi bi-pencil"></i>
                                        </a>
                                        <a href="?action=delete&id=<?php echo $link['id']; ?>" class="btn btn-sm btn-danger" 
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
                                <div class="col-md-4">
                                    <label for="section_name" class="form-label">Section *</label>
                                    <input type="text" class="form-control" id="section_name" name="section_name" required
                                           value="<?php echo htmlspecialchars($item['section_name'] ?? ''); ?>"
                                           placeholder="e.g., Quick Links, Resources, Legal">
                                </div>
                                <div class="col-md-4">
                                    <label for="link_type" class="form-label">Link Type *</label>
                                    <select class="form-select" id="link_type" name="link_type" required>
                                        <option value="internal" <?php echo ($item['link_type'] ?? 'internal') === 'internal' ? 'selected' : ''; ?>>Internal</option>
                                        <option value="external" <?php echo ($item['link_type'] ?? '') === 'external' ? 'selected' : ''; ?>>External</option>
                                        <option value="page" <?php echo ($item['link_type'] ?? '') === 'page' ? 'selected' : ''; ?>>Page</option>
                                        <option value="email" <?php echo ($item['link_type'] ?? '') === 'email' ? 'selected' : ''; ?>>Email</option>
                                        <option value="phone" <?php echo ($item['link_type'] ?? '') === 'phone' ? 'selected' : ''; ?>>Phone</option>
                                    </select>
                                </div>
                                <div class="col-md-4">
                                    <label for="display_order" class="form-label">Order</label>
                                    <input type="number" class="form-control" id="display_order" name="display_order"
                                           value="<?php echo $item['display_order'] ?? 0; ?>">
                                </div>
                            </div>

                            <div class="row mb-3">
                                <div class="col-md-6">
                                    <label for="link_title" class="form-label">Link Title *</label>
                                    <input type="text" class="form-control" id="link_title" name="link_title" required
                                           value="<?php echo htmlspecialchars($item['link_title'] ?? ''); ?>">
                                </div>
                                <div class="col-md-6">
                                    <label for="link_url" class="form-label">Link URL *</label>
                                    <input type="text" class="form-control" id="link_url" name="link_url" required
                                           value="<?php echo htmlspecialchars($item['link_url'] ?? ''); ?>" 
                                           placeholder="https://example.com or /page.php">
                                </div>
                            </div>

                            <div class="mb-3">
                                <label for="icon_class" class="form-label">Icon Class (Bootstrap Icons)</label>
                                <input type="text" class="form-control" id="icon_class" name="icon_class"
                                       value="<?php echo htmlspecialchars($item['icon_class'] ?? ''); ?>" 
                                       placeholder="e.g., bi-facebook, bi-twitter">
                            </div>

                            <div class="mb-3">
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" id="is_active" name="is_active"
                                           <?php echo isset($item['is_active']) && $item['is_active'] ? 'checked' : ''; ?>>
                                    <label class="form-check-label" for="is_active">
                                        Active
                                    </label>
                                </div>
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" id="target_blank" name="target_blank"
                                           <?php echo isset($item['target_blank']) && $item['target_blank'] ? 'checked' : ''; ?>>
                                    <label class="form-check-label" for="target_blank">
                                        Open in New Window
                                    </label>
                                </div>
                            </div>

                            <div class="d-grid gap-2 d-md-flex justify-content-md-end">
                                <a href="?" class="btn btn-secondary">Cancel</a>
                                <button type="submit" class="btn btn-primary">
                                    <?php echo $action === 'edit' ? 'Update' : 'Create'; ?> Link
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
