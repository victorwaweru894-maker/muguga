<?php
/**
 * Content Management
 * Manage website pages and content with CRUD operations
 */

require_once __DIR__ . '/config/settings.php';
require_once __DIR__ . '/config/admin-database.php';
require_once __DIR__ . '/config/admin-security.php';

AdminSecurity::requireLogin();

$db = AdminDatabase::getInstance()->getConnection();
$message = '';
$error = '';

// Handle CREATE
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $_POST['action'] === 'create') {
    if (!AdminSecurity::verifyCSRFToken($_POST['csrf_token'] ?? '')) {
        $error = 'Invalid security token.';
    } else {
        $title = AdminSecurity::sanitizeInput($_POST['title'] ?? '');
        $slug = AdminSecurity::sanitizeInput($_POST['slug'] ?? '');
        $content = $_POST['content'] ?? ''; // Allow HTML
        $meta_description = AdminSecurity::sanitizeInput($_POST['meta_description'] ?? '');
        
        if (empty($title) || empty($slug) || empty($content)) {
            $error = 'All required fields must be filled.';
        } else {
            try {
                $stmt = $db->prepare('INSERT INTO pages (title, slug, content, meta_description, created_by, created_at) VALUES (?, ?, ?, ?, ?, NOW())');
                $stmt->execute([$title, $slug, $content, $meta_description, $_SESSION['admin_id']]);
                $message = 'Page created successfully.';
                AdminSecurity::logAction('CREATE_PAGE', 'Page: ' . $title);
            } catch (PDOException $e) {
                $error = 'Error creating page: ' . $e->getMessage();
            }
        }
    }
}

// Handle UPDATE
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $_POST['action'] === 'update') {
    if (!AdminSecurity::verifyCSRFToken($_POST['csrf_token'] ?? '')) {
        $error = 'Invalid security token.';
    } else {
        $id = (int)$_POST['id'];
        $title = AdminSecurity::sanitizeInput($_POST['title'] ?? '');
        $content = $_POST['content'] ?? '';
        $meta_description = AdminSecurity::sanitizeInput($_POST['meta_description'] ?? '');
        
        if (empty($id) || empty($title)) {
            $error = 'Invalid page data.';
        } else {
            try {
                $stmt = $db->prepare('UPDATE pages SET title = ?, content = ?, meta_description = ?, updated_by = ?, updated_at = NOW() WHERE id = ?');
                $stmt->execute([$title, $content, $meta_description, $_SESSION['admin_id'], $id]);
                $message = 'Page updated successfully.';
                AdminSecurity::logAction('UPDATE_PAGE', 'Page ID: ' . $id);
            } catch (PDOException $e) {
                $error = 'Error updating page: ' . $e->getMessage();
            }
        }
    }
}

// Handle DELETE
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $_POST['action'] === 'delete') {
    if (!AdminSecurity::verifyCSRFToken($_POST['csrf_token'] ?? '')) {
        $error = 'Invalid security token.';
    } else {
        $id = (int)$_POST['id'];
        
        if (empty($id)) {
            $error = 'Invalid page ID.';
        } else {
            try {
                $stmt = $db->prepare('DELETE FROM pages WHERE id = ?');
                $stmt->execute([$id]);
                $message = 'Page deleted successfully.';
                AdminSecurity::logAction('DELETE_PAGE', 'Page ID: ' . $id);
            } catch (PDOException $e) {
                $error = 'Error deleting page: ' . $e->getMessage();
            }
        }
    }
}

// Fetch all pages
$pages = $db->query('SELECT * FROM pages ORDER BY created_at DESC')->fetchAll();

$csrf_token = AdminSecurity::generateCSRFToken();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>Content Management - <?php echo ADMIN_TITLE; ?></title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/7.0.0/css/all.min.css" rel="stylesheet">
    <link href="https://cdn.datatables.net/1.13.4/css/dataTables.bootstrap5.min.css" rel="stylesheet">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Open+Sans&display=swap" rel="stylesheet">
    <style>
        :root {
            --primary-color: #198754;
            --secondary-color: #20c997;
            --sidebar-width: 250px;
        }
        
        body {
            font-family: 'Open Sans', sans-serif;
            background: #f8f9fa;
        }
        
        .sidebar {
            position: fixed;
            top: 0;
            left: 0;
            height: 100vh;
            width: var(--sidebar-width);
            background: linear-gradient(180deg, var(--primary-color) 0%, #146c43 100%);
            color: white;
            z-index: 1000;
            overflow-y: auto;
        }
        
        .sidebar-header {
            padding: 20px;
            background: rgba(0,0,0,0.1);
            border-bottom: 1px solid rgba(255,255,255,0.1);
        }
        
        .sidebar-header h3 {
            font-size: 1.5rem;
            margin: 0;
        }
        
        .sidebar-menu {
            padding: 20px 0;
        }
        
        .nav-link {
            color: rgba(255,255,255,0.8);
            padding: 12px 20px;
            margin: 5px 15px;
            border-radius: 8px;
            text-decoration: none;
            display: flex;
            align-items: center;
            transition: all 0.3s;
        }
        
        .nav-link:hover,
        .nav-link.active {
            color: white;
            background: rgba(255,255,255,0.1);
        }
        
        .main-content {
            margin-left: var(--sidebar-width);
            padding: 20px;
        }
        
        .header {
            background: white;
            padding: 15px 20px;
            border-radius: 10px;
            margin-bottom: 25px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        
        .header h1 {
            font-size: 1.8rem;
            margin: 0;
            color: var(--primary-color);
        }
        
        .data-table {
            background: white;
            border-radius: 12px;
            padding: 25px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.05);
        }
        
        .btn-primary {
            background: var(--primary-color);
            border-color: var(--primary-color);
        }
        
        .btn-primary:hover {
            background: #146c43;
            border-color: #146c43;
        }
        
        @media (max-width: 768px) {
            .sidebar {
                width: 70px;
            }
            .sidebar-header h3,
            .nav-link span {
                display: none;
            }
            .main-content {
                margin-left: 70px;
            }
        }
    </style>
</head>
<body>
    <!-- Sidebar Navigation -->
    <div class="sidebar">
        <div class="sidebar-header">
            <h3><i class="fas fa-leaf me-2"></i>Muguga Admin</h3>
        </div>
        <div class="sidebar-menu">
            <a class="nav-link" href="dashboard.php">
                <i class="fas fa-tachometer-alt"></i>
                <span>Dashboard</span>
            </a>
            <a class="nav-link active" href="content-management.php">
                <i class="fas fa-edit"></i>
                <span>Content</span>
            </a>
            <a class="nav-link" href="donations.php">
                <i class="fas fa-donate"></i>
                <span>Donations</span>
            </a>
            <a class="nav-link" href="volunteers.php">
                <i class="fas fa-users"></i>
                <span>Volunteers</span>
            </a>
            <a class="nav-link" href="programs.php">
                <i class="fas fa-project-diagram"></i>
                <span>Programs</span>
            </a>
            <a class="nav-link" href="logout.php">
                <i class="fas fa-sign-out-alt"></i>
                <span>Logout</span>
            </a>
        </div>
    </div>
    
    <!-- Main Content -->
    <div class="main-content">
        <div class="header">
            <h1>Content Management</h1>
            <button class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#addPageModal">
                <i class="fas fa-plus"></i> Add New Page
            </button>
        </div>
        
        <?php if (!empty($message)): ?>
            <div class="alert alert-success alert-dismissible fade show" role="alert">
                <i class="fas fa-check-circle"></i> <?php echo htmlspecialchars($message); ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>
        
        <?php if (!empty($error)): ?>
            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                <i class="fas fa-exclamation-circle"></i> <?php echo htmlspecialchars($error); ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>
        
        <div class="data-table">
            <table class="table table-hover" id="pagesTable">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Title</th>
                        <th>Slug</th>
                        <th>Created</th>
                        <th>Created By</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($pages as $page): ?>
                    <tr>
                        <td><?php echo $page['id']; ?></td>
                        <td><?php echo htmlspecialchars($page['title']); ?></td>
                        <td><code><?php echo htmlspecialchars($page['slug']); ?></code></td>
                        <td><?php echo date('M d, Y', strtotime($page['created_at'])); ?></td>
                        <td><?php echo htmlspecialchars($page['created_by']); ?></td>
                        <td>
                            <button class="btn btn-sm btn-outline-primary" data-bs-toggle="modal" data-bs-target="#editPageModal" onclick="editPage(<?php echo $page['id']; ?>)">
                                <i class="fas fa-edit"></i>
                            </button>
                            <button class="btn btn-sm btn-outline-danger" onclick="deletePage(<?php echo $page['id']; ?>)">
                                <i class="fas fa-trash"></i>
                            </button>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
    
    <!-- Add Page Modal -->
    <div class="modal fade" id="addPageModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Add New Page</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST" action="">
                    <div class="modal-body">
                        <div class="mb-3">
                            <label for="title" class="form-label">Page Title *</label>
                            <input type="text" class="form-control" id="title" name="title" required>
                        </div>
                        <div class="mb-3">
                            <label for="slug" class="form-label">URL Slug *</label>
                            <input type="text" class="form-control" id="slug" name="slug" required>
                        </div>
                        <div class="mb-3">
                            <label for="content" class="form-label">Content *</label>
                            <textarea class="form-control" id="content" name="content" rows="8" required></textarea>
                        </div>
                        <div class="mb-3">
                            <label for="meta_description" class="form-label">Meta Description</label>
                            <textarea class="form-control" id="meta_description" name="meta_description" rows="3"></textarea>
                        </div>
                        <input type="hidden" name="csrf_token" value="<?php echo $csrf_token; ?>">
                        <input type="hidden" name="action" value="create">
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-primary">Create Page</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.datatables.net/1.13.4/js/jquery.dataTables.min.js"></script>
    <script src="https://cdn.datatables.net/1.13.4/js/dataTables.bootstrap5.min.js"></script>
    
    <script>
        $(document).ready(function() {
            $('#pagesTable').DataTable();
        });
        
        function deletePage(id) {
            if (confirm('Are you sure you want to delete this page?')) {
                const form = document.createElement('form');
                form.method = 'POST';
                form.innerHTML = `
                    <input type="hidden" name="action" value="delete">
                    <input type="hidden" name="id" value="${id}">
                    <input type="hidden" name="csrf_token" value="<?php echo $csrf_token; ?>">
                `;
                document.body.appendChild(form);
                form.submit();
            }
        }
    </script>
</body>
</html>
