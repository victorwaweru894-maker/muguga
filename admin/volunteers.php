<?php
/**
 * Volunteers Management
 * CRUD operations for volunteers/team members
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
        $name = AdminSecurity::sanitizeInput($_POST['name'] ?? '');
        $email = AdminSecurity::validateEmail($_POST['email'] ?? '');
        $phone = AdminSecurity::sanitizeInput($_POST['phone'] ?? '');
        $position = AdminSecurity::sanitizeInput($_POST['position'] ?? '');
        $bio = AdminSecurity::sanitizeInput($_POST['bio'] ?? '');
        $status = AdminSecurity::sanitizeInput($_POST['status'] ?? 'active');
        
        if (empty($name) || empty($email)) {
            $error = 'Name and email are required.';
        } else {
            try {
                $stmt = $db->prepare('INSERT INTO volunteers (name, email, phone, position, bio, status, created_at) VALUES (?, ?, ?, ?, ?, ?, NOW())');
                $stmt->execute([$name, $email, $phone, $position, $bio, $status]);
                $message = 'Volunteer added successfully.';
                AdminSecurity::logAction('CREATE_VOLUNTEER', 'Volunteer: ' . $name);
            } catch (PDOException $e) {
                $error = 'Error adding volunteer: ' . $e->getMessage();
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
        $name = AdminSecurity::sanitizeInput($_POST['name'] ?? '');
        $position = AdminSecurity::sanitizeInput($_POST['position'] ?? '');
        $bio = AdminSecurity::sanitizeInput($_POST['bio'] ?? '');
        $status = AdminSecurity::sanitizeInput($_POST['status'] ?? 'active');
        
        if (empty($id) || empty($name)) {
            $error = 'Invalid data.';
        } else {
            try {
                $stmt = $db->prepare('UPDATE volunteers SET name = ?, position = ?, bio = ?, status = ?, updated_at = NOW() WHERE id = ?');
                $stmt->execute([$name, $position, $bio, $status, $id]);
                $message = 'Volunteer updated successfully.';
                AdminSecurity::logAction('UPDATE_VOLUNTEER', 'Volunteer ID: ' . $id);
            } catch (PDOException $e) {
                $error = 'Error updating volunteer: ' . $e->getMessage();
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
            $error = 'Invalid volunteer ID.';
        } else {
            try {
                $stmt = $db->prepare('DELETE FROM volunteers WHERE id = ?');
                $stmt->execute([$id]);
                $message = 'Volunteer deleted successfully.';
                AdminSecurity::logAction('DELETE_VOLUNTEER', 'Volunteer ID: ' . $id);
            } catch (PDOException $e) {
                $error = 'Error deleting volunteer: ' . $e->getMessage();
            }
        }
    }
}

// Fetch volunteers
$volunteers = $db->query('SELECT * FROM volunteers ORDER BY created_at DESC')->fetchAll();

$csrf_token = AdminSecurity::generateCSRFToken();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>Volunteers - <?php echo ADMIN_TITLE; ?></title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/7.0.0/css/all.min.css" rel="stylesheet">
    <link href="https://cdn.datatables.net/1.13.4/css/dataTables.bootstrap5.min.css" rel="stylesheet">
    <style>
        :root {
            --primary-color: #198754;
            --sidebar-width: 250px;
        }
        .sidebar { position: fixed; top: 0; left: 0; height: 100vh; width: var(--sidebar-width); background: linear-gradient(180deg, var(--primary-color) 0%, #146c43 100%); color: white; z-index: 1000; overflow-y: auto; }
        .sidebar-header { padding: 20px; background: rgba(0,0,0,0.1); border-bottom: 1px solid rgba(255,255,255,0.1); }
        .sidebar-header h3 { font-size: 1.5rem; margin: 0; }
        .nav-link { color: rgba(255,255,255,0.8); padding: 12px 20px; margin: 5px 15px; border-radius: 8px; text-decoration: none; display: flex; align-items: center; }
        .nav-link.active { background: rgba(255,255,255,0.2); }
        .main-content { margin-left: var(--sidebar-width); padding: 20px; }
        .header { background: white; padding: 15px 20px; border-radius: 10px; margin-bottom: 25px; box-shadow: 0 2px 10px rgba(0,0,0,0.05); display: flex; justify-content: space-between; align-items: center; }
        .data-table { background: white; border-radius: 12px; padding: 25px; box-shadow: 0 4px 15px rgba(0,0,0,0.05); }
        .btn-primary { background: var(--primary-color); border-color: var(--primary-color); }
        .badge-active { background: #d4edda; color: #155724; }
        .badge-inactive { background: #f8d7da; color: #721c24; }
        @media (max-width: 768px) { .sidebar { width: 70px; } .sidebar-header h3, .nav-link span { display: none; } .main-content { margin-left: 70px; } }
    </style>
</head>
<body>
    <!-- Sidebar -->
    <div class="sidebar">
        <div class="sidebar-header">
            <h3><i class="fas fa-leaf me-2"></i>Muguga Admin</h3>
        </div>
        <div class="sidebar-menu">
            <a class="nav-link" href="dashboard.php">
                <i class="fas fa-tachometer-alt"></i>
                <span>Dashboard</span>
            </a>
            <a class="nav-link active" href="volunteers.php">
                <i class="fas fa-users"></i>
                <span>Volunteers</span>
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
            <h1>Volunteers Management</h1>
            <button class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#addVolunteerModal">
                <i class="fas fa-plus"></i> Add Volunteer
            </button>
        </div>
        
        <?php if (!empty($message)): ?>
            <div class="alert alert-success alert-dismissible fade show">
                <i class="fas fa-check-circle"></i> <?php echo htmlspecialchars($message); ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>
        
        <?php if (!empty($error)): ?>
            <div class="alert alert-danger alert-dismissible fade show">
                <i class="fas fa-exclamation-circle"></i> <?php echo htmlspecialchars($error); ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>
        
        <div class="data-table">
            <table class="table table-hover" id="volunteersTable">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Name</th>
                        <th>Email</th>
                        <th>Position</th>
                        <th>Status</th>
                        <th>Date Joined</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($volunteers as $volunteer): ?>
                    <tr>
                        <td>#<?php echo $volunteer['id']; ?></td>
                        <td><?php echo htmlspecialchars($volunteer['name']); ?></td>
                        <td><?php echo htmlspecialchars($volunteer['email']); ?></td>
                        <td><?php echo htmlspecialchars($volunteer['position']); ?></td>
                        <td>
                            <span class="badge badge-<?php echo strtolower($volunteer['status']); ?>">
                                <?php echo ucfirst($volunteer['status']); ?>
                            </span>
                        </td>
                        <td><?php echo date('M d, Y', strtotime($volunteer['created_at'])); ?></td>
                        <td>
                            <button class="btn btn-sm btn-outline-primary" onclick="editVolunteer(<?php echo $volunteer['id']; ?>)">
                                <i class="fas fa-edit"></i>
                            </button>
                            <button class="btn btn-sm btn-outline-danger" onclick="deleteVolunteer(<?php echo $volunteer['id']; ?>)">
                                <i class="fas fa-trash"></i>
                            </button>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
    
    <!-- Add Volunteer Modal -->
    <div class="modal fade" id="addVolunteerModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Add New Volunteer</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST">
                    <div class="modal-body">
                        <div class="mb-3">
                            <label class="form-label">Full Name *</label>
                            <input type="text" class="form-control" name="name" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Email *</label>
                            <input type="email" class="form-control" name="email" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Phone</label>
                            <input type="tel" class="form-control" name="phone">
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Position</label>
                            <input type="text" class="form-control" name="position">
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Bio</label>
                            <textarea class="form-control" name="bio" rows="3"></textarea>
                        </div>
                        <input type="hidden" name="action" value="create">
                        <input type="hidden" name="csrf_token" value="<?php echo $csrf_token; ?>">
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-primary">Add Volunteer</button>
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
            $('#volunteersTable').DataTable();
        });
        
        function deleteVolunteer(id) {
            if (confirm('Delete this volunteer?')) {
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
