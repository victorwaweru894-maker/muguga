<?php
/**
 * Pages Management Interface
 * Full CRUD for all 17 website pages
 */

session_start();
require_once '../config/security.php';
require_once 'api/content-manager.php';

$securityHandler = new SecurityHandler();
if (!$securityHandler->isAdminAuthenticated()) {
    header('Location: login.php');
    exit();
}

$contentManager = new AdminContentManager();
$adminId = $_SESSION['admin_id'];
$message = '';
$alertType = '';

$action = $_GET['action'] ?? '';
$pageId = $_GET['id'] ?? null;

// Load page data
$page = null;
if ($action === 'edit' && $pageId) {
    $pageResult = $contentManager->getPageById($pageId);
    if ($pageResult['success']) {
        $page = $pageResult['page'];
    }
}

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $result = $contentManager->savePage($_POST, $adminId);
    $message = $result['message'] ?? $result['error'];
    $alertType = $result['success'] ? 'success' : 'danger';

    if ($result['success']) {
        header('Location: pages-management.php');
        exit();
    }
}

// Get all pages
$pagesResult = $contentManager->getPages();
$pages = $pagesResult['pages'] ?? [];
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pages Management - Admin | Muguga Impact</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <script src="https://cdn.jsdelivr.net/npm/tinymce@6/tinymce.min.js"></script>
    <link rel="stylesheet" href="../css/admin-style.css">
</head>
<body>
    <div class="container-fluid">
        <div class="row">
            <nav class="col-md-3 col-lg-2 d-md-block bg-dark sidebar">
                <div class="position-sticky pt-3">
                    <ul class="nav flex-column">
                        <li class="nav-item">
                            <a class="nav-link" href="dashboard.php"><i class="fas fa-chart-line"></i> Dashboard</a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link active" href="pages-management.php"><i class="fas fa-file-alt"></i> Pages</a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="testimonials-management.php"><i class="fas fa-quote-left"></i> Testimonials</a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="team-management.php"><i class="fas fa-users"></i> Team</a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="logout.php"><i class="fas fa-sign-out-alt"></i> Logout</a>
                        </li>
                    </ul>
                </div>
            </nav>

            <main class="col-md-9 ms-sm-auto col-lg-10 px-md-4 py-4">
                <h1 class="h2 mb-4"><i class="fas fa-file-alt"></i> Pages Management</h1>

                <?php if ($message): ?>
                <div class="alert alert-<?php echo $alertType; ?> alert-dismissible fade show">
                    <?php echo htmlspecialchars($message); ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
                <?php endif; ?>

                <?php if ($action === 'edit' && $page): ?>
                    <!-- Edit Page Form -->
                    <div class="card">
                        <div class="card-header">
                            <h5>Edit Page: <?php echo htmlspecialchars($page['title']); ?></h5>
                        </div>
                        <div class="card-body">
                            <form method="POST">
                                <input type="hidden" name="id" value="<?php echo (int)$page['id']; ?>">

                                <div class="mb-3">
                                    <label for="title" class="form-label">Page Title</label>
                                    <input type="text" name="title" id="title" class="form-control" value="<?php echo htmlspecialchars($page['title']); ?>" required>
                                </div>

                                <div class="mb-3">
                                    <label for="slug" class="form-label">Page Slug</label>
                                    <input type="text" name="slug" id="slug" class="form-control" value="<?php echo htmlspecialchars($page['slug']); ?>" disabled>
                                </div>

                                <div class="mb-3">
                                    <label for="page_name" class="form-label">Page Name</label>
                                    <input type="text" name="page_name" id="page_name" class="form-control" value="<?php echo htmlspecialchars($page['page_name']); ?>" required>
                                </div>

                                <div class="mb-3">
                                    <label for="content" class="form-label">Page Content</label>
                                    <textarea name="content" id="content" class="form-control" style="min-height: 400px;"><?php echo htmlspecialchars($page['content'] ?? ''); ?></textarea>
                                </div>

                                <div class="mb-3">
                                    <label for="meta_description" class="form-label">Meta Description</label>
                                    <input type="text" name="meta_description" id="meta_description" class="form-control" value="<?php echo htmlspecialchars($page['meta_description'] ?? ''); ?>" maxlength="160">
                                </div>

                                <div class="mb-3">
                                    <label for="meta_keywords" class="form-label">Meta Keywords</label>
                                    <input type="text" name="meta_keywords" id="meta_keywords" class="form-control" value="<?php echo htmlspecialchars($page['meta_keywords'] ?? ''); ?>">
                                </div>

                                <div class="form-check mb-3">
                                    <input type="checkbox" name="is_published" id="is_published" class="form-check-input" <?php echo $page['is_published'] ? 'checked' : ''; ?>>
                                    <label class="form-check-label" for="is_published">Publish this page</label>
                                </div>

                                <button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> Save Changes</button>
                                <a href="pages-management.php" class="btn btn-secondary">Cancel</a>
                            </form>
                        </div>
                    </div>
                <?php else: ?>
                    <!-- Pages List -->
                    <div class="row mb-3">
                        <div class="col-md-12">
                            <a href="?action=create" class="btn btn-success"><i class="fas fa-plus"></i> New Page</a>
                        </div>
                    </div>

                    <div class="table-responsive">
                        <table class="table table-hover">
                            <thead class="table-dark">
                                <tr>
                                    <th>Title</th>
                                    <th>Slug</th>
                                    <th>Status</th>
                                    <th>Last Updated</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($pages as $p): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($p['title']); ?></td>
                                    <td><code><?php echo htmlspecialchars($p['slug']); ?></code></td>
                                    <td>
                                        <span class="badge bg-<?php echo $p['is_published'] ? 'success' : 'secondary'; ?>">
                                            <?php echo $p['is_published'] ? 'Published' : 'Draft'; ?>
                                        </span>
                                    </td>
                                    <td><?php echo date('M d, Y', strtotime($p['updated_at'])); ?></td>
                                    <td>
                                        <a href="?action=edit&id=<?php echo (int)$p['id']; ?>" class="btn btn-sm btn-primary"><i class="fas fa-edit"></i></a>
                                        <button class="btn btn-sm btn-danger" onclick="deletePage(<?php echo (int)$p['id']; ?>)"><i class="fas fa-trash"></i></button>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </main>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        tinymce.init({
            selector: '#content',
            plugins: 'advlist autolink lists link image charmap print preview hr anchor pagebreak',
            toolbar: 'undo redo | formatselect | bold italic backcolor | alignleft aligncenter alignright alignjustify | bullist numlist outdent indent | link image | removeformat'
        });

        function deletePage(id) {
            if (confirm('Are you sure you want to delete this page? This cannot be undone.')) {
                window.location.href = '?action=delete&id=' + id;
            }
        }
    </script>
</body>
</html>
?>
