<?php
/**
 * Admin: Blogs and News Management
 * Full CRUD for blog posts and news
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
            $excerpt = $security->sanitizeInput($_POST['excerpt'] ?? '');
            $content = $_POST['content'] ?? '';
            $category = $security->sanitizeInput($_POST['category'] ?? '');
            $author_name = $security->sanitizeInput($_POST['author_name'] ?? '');
            $author_email = $security->sanitizeEmail($_POST['author_email'] ?? '');
            $is_published = isset($_POST['is_published']) ? 1 : 0;
            $is_featured = isset($_POST['is_featured']) ? 1 : 0;
            $tags = $security->sanitizeInput($_POST['tags'] ?? '');
            $meta_keywords = $security->sanitizeInput($_POST['meta_keywords'] ?? '');
            $meta_description = $security->sanitizeInput($_POST['meta_description'] ?? '');
            
            if (empty($title)) {
                $error = 'Title is required';
            } else {
                $slug = strtolower(preg_replace('/[^a-z0-9]+/', '-', trim($title, '-')));
                
                if ($action === 'create') {
                    $stmt = $db->prepare("
                        INSERT INTO blogs_and_news 
                        (title, slug, excerpt, content, category, author_name, author_email, is_published, is_featured, tags, meta_keywords, meta_description, created_by, updated_by)
                        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
                    ");
                    if ($stmt->execute([$title, $slug, $excerpt, $content, $category, $author_name, $author_email, $is_published, $is_featured, $tags, $meta_keywords, $meta_description, $_SESSION['admin_id'], $_SESSION['admin_id']])) {
                        $message = 'Blog post created successfully';
                        $action = 'list';
                    } else {
                        $error = 'Failed to create blog post';
                    }
                } else {
                    $stmt = $db->prepare("
                        UPDATE blogs_and_news 
                        SET title = ?, slug = ?, excerpt = ?, content = ?, category = ?, author_name = ?, author_email = ?, is_published = ?, is_featured = ?, tags = ?, meta_keywords = ?, meta_description = ?, updated_by = ?, publish_date = NOW()
                        WHERE id = ? AND created_by = ?
                    ");
                    if ($stmt->execute([$title, $slug, $excerpt, $content, $category, $author_name, $author_email, $is_published, $is_featured, $tags, $meta_keywords, $meta_description, $_SESSION['admin_id'], $id, $_SESSION['admin_id']])) {
                        $message = 'Blog post updated successfully';
                        $action = 'list';
                    } else {
                        $error = 'Failed to update blog post';
                    }
                }
            }
        } elseif ($action === 'delete' && $id > 0) {
            $stmt = $db->prepare("DELETE FROM blogs_and_news WHERE id = ? AND created_by = ?");
            if ($stmt->execute([$id, $_SESSION['admin_id']])) {
                $message = 'Blog post deleted successfully';
                $action = 'list';
            } else {
                $error = 'Failed to delete blog post';
            }
        }
    }
}

$item = null;
if ($action === 'edit' && $id > 0) {
    $stmt = $db->prepare("SELECT * FROM blogs_and_news WHERE id = ? AND created_by = ?");
    $stmt->execute([$id, $_SESSION['admin_id']]);
    $item = $stmt->fetch(PDO::FETCH_ASSOC);
}

$posts = [];
if ($action === 'list') {
    $stmt = $db->prepare("SELECT * FROM blogs_and_news WHERE created_by = ? ORDER BY publish_date DESC");
    $stmt->execute([$_SESSION['admin_id']]);
    $posts = $stmt->fetchAll(PDO::FETCH_ASSOC);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Blogs & News Management - Admin</title>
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
            <a href="admin-blogs.php" class="active"><i class="bi bi-newspaper"></i> Blogs & News</a>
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
                <h2>Blogs & News Management</h2>
                <?php if ($action === 'list'): ?>
                    <a href="?action=create" class="btn btn-primary">
                        <i class="bi bi-plus"></i> Add New Blog Post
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
                                <th>Author</th>
                                <th>Category</th>
                                <th>Status</th>
                                <th>Views</th>
                                <th>Published Date</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($posts as $post): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars(substr($post['title'], 0, 50)); ?></td>
                                    <td><?php echo htmlspecialchars($post['author_name']); ?></td>
                                    <td><span class="badge bg-info"><?php echo htmlspecialchars($post['category']); ?></span></td>
                                    <td>
                                        <?php if ($post['is_published']): ?>
                                            <span class="badge bg-success">Published</span>
                                        <?php else: ?>
                                            <span class="badge bg-warning">Draft</span>
                                        <?php endif; ?>
                                    </td>
                                    <td><?php echo $post['view_count']; ?></td>
                                    <td><?php echo date('M d, Y', strtotime($post['publish_date'])); ?></td>
                                    <td>
                                        <a href="?action=edit&id=<?php echo $post['id']; ?>" class="btn btn-sm btn-primary">
                                            <i class="bi bi-pencil"></i>
                                        </a>
                                        <a href="?action=delete&id=<?php echo $post['id']; ?>" class="btn btn-sm btn-danger" 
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

                            <div class="row mb-3">
                                <div class="col-md-6">
                                    <label for="author_name" class="form-label">Author Name *</label>
                                    <input type="text" class="form-control" id="author_name" name="author_name" required
                                           value="<?php echo htmlspecialchars($item['author_name'] ?? ''); ?>">
                                </div>
                                <div class="col-md-6">
                                    <label for="author_email" class="form-label">Author Email</label>
                                    <input type="email" class="form-control" id="author_email" name="author_email"
                                           value="<?php echo htmlspecialchars($item['author_email'] ?? ''); ?>">
                                </div>
                            </div>

                            <div class="mb-3">
                                <label for="excerpt" class="form-label">Excerpt</label>
                                <textarea class="form-control" id="excerpt" name="excerpt" rows="2"><?php echo htmlspecialchars($item['excerpt'] ?? ''); ?></textarea>
                            </div>

                            <div class="mb-3">
                                <label for="content" class="form-label">Content</label>
                                <textarea class="form-control" id="content" name="content" rows="8"><?php echo htmlspecialchars($item['content'] ?? ''); ?></textarea>
                            </div>

                            <div class="row mb-3">
                                <div class="col-md-6">
                                    <label for="tags" class="form-label">Tags (comma separated)</label>
                                    <input type="text" class="form-control" id="tags" name="tags"
                                           value="<?php echo htmlspecialchars($item['tags'] ?? ''); ?>">
                                </div>
                                <div class="col-md-6">
                                    <label for="meta_keywords" class="form-label">Meta Keywords</label>
                                    <input type="text" class="form-control" id="meta_keywords" name="meta_keywords"
                                           value="<?php echo htmlspecialchars($item['meta_keywords'] ?? ''); ?>">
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
                                        Publish Blog Post
                                    </label>
                                </div>
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" id="is_featured" name="is_featured"
                                           <?php echo isset($item['is_featured']) && $item['is_featured'] ? 'checked' : ''; ?>>
                                    <label class="form-check-label" for="is_featured">
                                        Feature this Post
                                    </label>
                                </div>
                            </div>

                            <div class="d-grid gap-2 d-md-flex justify-content-md-end">
                                <a href="?" class="btn btn-secondary">Cancel</a>
                                <button type="submit" class="btn btn-primary">
                                    <?php echo $action === 'edit' ? 'Update' : 'Create'; ?> Blog Post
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
