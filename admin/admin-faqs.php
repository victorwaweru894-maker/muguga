<?php
/**
 * Admin: FAQs Management
 * Full CRUD for frequently asked questions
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
            $question = $security->sanitizeInput($_POST['question'] ?? '');
            $answer = $_POST['answer'] ?? '';
            $category = $security->sanitizeInput($_POST['category'] ?? '');
            $display_order = (int)($_POST['display_order'] ?? 0);
            $is_published = isset($_POST['is_published']) ? 1 : 0;
            
            if (empty($question) || empty($answer)) {
                $error = 'Question and Answer are required';
            } else {
                if ($action === 'create') {
                    $stmt = $db->prepare("
                        INSERT INTO faqs (question, answer, category, display_order, is_published, created_by, updated_by)
                        VALUES (?, ?, ?, ?, ?, ?, ?)
                    ");
                    if ($stmt->execute([$question, $answer, $category, $display_order, $is_published, $_SESSION['admin_id'], $_SESSION['admin_id']])) {
                        $message = 'FAQ created successfully';
                        $action = 'list';
                    } else {
                        $error = 'Failed to create FAQ';
                    }
                } else {
                    $stmt = $db->prepare("
                        UPDATE faqs 
                        SET question = ?, answer = ?, category = ?, display_order = ?, is_published = ?, updated_by = ?, updated_date = NOW()
                        WHERE id = ? AND created_by = ?
                    ");
                    if ($stmt->execute([$question, $answer, $category, $display_order, $is_published, $_SESSION['admin_id'], $id, $_SESSION['admin_id']])) {
                        $message = 'FAQ updated successfully';
                        $action = 'list';
                    } else {
                        $error = 'Failed to update FAQ';
                    }
                }
            }
        } elseif ($action === 'delete' && $id > 0) {
            $stmt = $db->prepare("DELETE FROM faqs WHERE id = ? AND created_by = ?");
            if ($stmt->execute([$id, $_SESSION['admin_id']])) {
                $message = 'FAQ deleted successfully';
                $action = 'list';
            } else {
                $error = 'Failed to delete FAQ';
            }
        }
    }
}

$item = null;
if ($action === 'edit' && $id > 0) {
    $stmt = $db->prepare("SELECT * FROM faqs WHERE id = ? AND created_by = ?");
    $stmt->execute([$id, $_SESSION['admin_id']]);
    $item = $stmt->fetch(PDO::FETCH_ASSOC);
}

$faqs = [];
if ($action === 'list') {
    $stmt = $db->prepare("SELECT * FROM faqs WHERE created_by = ? ORDER BY category, display_order");
    $stmt->execute([$_SESSION['admin_id']]);
    $faqs = $stmt->fetchAll(PDO::FETCH_ASSOC);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>FAQs Management - Admin</title>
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
            <a href="admin-faqs.php" class="active"><i class="bi bi-question-circle"></i> FAQs</a>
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
                <h2>FAQs Management</h2>
                <?php if ($action === 'list'): ?>
                    <a href="?action=create" class="btn btn-primary">
                        <i class="bi bi-plus"></i> Add New FAQ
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
                                <th>Question</th>
                                <th>Category</th>
                                <th>Order</th>
                                <th>Status</th>
                                <th>Helpful Votes</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($faqs as $faq): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars(substr($faq['question'], 0, 60)); ?></td>
                                    <td><span class="badge bg-info"><?php echo htmlspecialchars($faq['category']); ?></span></td>
                                    <td><?php echo $faq['display_order']; ?></td>
                                    <td>
                                        <?php if ($faq['is_published']): ?>
                                            <span class="badge bg-success">Published</span>
                                        <?php else: ?>
                                            <span class="badge bg-warning">Draft</span>
                                        <?php endif; ?>
                                    </td>
                                    <td><?php echo $faq['helpful_count'] - $faq['not_helpful_count']; ?></td>
                                    <td>
                                        <a href="?action=edit&id=<?php echo $faq['id']; ?>" class="btn btn-sm btn-primary">
                                            <i class="bi bi-pencil"></i>
                                        </a>
                                        <a href="?action=delete&id=<?php echo $faq['id']; ?>" class="btn btn-sm btn-danger" 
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
                                <div class="col-md-9">
                                    <label for="question" class="form-label">Question *</label>
                                    <input type="text" class="form-control" id="question" name="question" required
                                           value="<?php echo htmlspecialchars($item['question'] ?? ''); ?>">
                                </div>
                                <div class="col-md-3">
                                    <label for="category" class="form-label">Category</label>
                                    <input type="text" class="form-control" id="category" name="category"
                                           value="<?php echo htmlspecialchars($item['category'] ?? ''); ?>">
                                </div>
                            </div>

                            <div class="mb-3">
                                <label for="answer" class="form-label">Answer *</label>
                                <textarea class="form-control" id="answer" name="answer" rows="6" required><?php echo htmlspecialchars($item['answer'] ?? ''); ?></textarea>
                            </div>

                            <div class="mb-3">
                                <label for="display_order" class="form-label">Display Order</label>
                                <input type="number" class="form-control" id="display_order" name="display_order" value="<?php echo $item['display_order'] ?? 0; ?>">
                            </div>

                            <div class="mb-3">
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" id="is_published" name="is_published"
                                           <?php echo isset($item['is_published']) && $item['is_published'] ? 'checked' : ''; ?>>
                                    <label class="form-check-label" for="is_published">
                                        Publish FAQ
                                    </label>
                                </div>
                            </div>

                            <div class="d-grid gap-2 d-md-flex justify-content-md-end">
                                <a href="?" class="btn btn-secondary">Cancel</a>
                                <button type="submit" class="btn btn-primary">
                                    <?php echo $action === 'edit' ? 'Update' : 'Create'; ?> FAQ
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
