<?php
/**
 * Admin Dashboard
 * Main admin control panel with CRUD operations
 */

require_once __DIR__ . '/config/settings.php';
require_once __DIR__ . '/config/admin-database.php';
require_once __DIR__ . '/config/admin-security.php';

AdminSecurity::requireLogin();

$db = AdminDatabase::getInstance()->getConnection();

// Fetch dashboard statistics
$donations = $db->query('SELECT COUNT(*) as count, SUM(amount) as total FROM donations WHERE status = "completed"')->fetch();
$volunteers = $db->query('SELECT COUNT(*) as count FROM volunteers WHERE status = "active"')->fetch();
$programs = $db->query('SELECT COUNT(*) as count FROM programs WHERE is_active = 1')->fetch();
$events = $db->query('SELECT COUNT(*) as count FROM events WHERE event_date >= NOW()')->fetch();

// Recent donations
$recent_donations = $db->query('SELECT * FROM donations ORDER BY created_at DESC LIMIT 5')->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title><?php echo ADMIN_TITLE; ?></title>
    <meta content="width=device-width, initial-scale=1.0" name="viewport">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/7.0.0/css/all.min.css" rel="stylesheet">
    <link href="https://cdn.datatables.net/1.13.4/css/dataTables.bootstrap5.min.css" rel="stylesheet">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Josefin+Sans:wght@600;700&family=Open+Sans&display=swap" rel="stylesheet">
    
    <style>
        :root {
            --primary-color: #198754;
            --secondary-color: #20c997;
            --sidebar-width: 250px;
        }
        
        body {
            font-family: 'Open Sans', sans-serif;
            background: #f8f9fa;
            overflow-x: hidden;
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
            box-shadow: 3px 0 10px rgba(0,0,0,0.1);
            overflow-y: auto;
        }
        
        .sidebar-header {
            padding: 20px;
            background: rgba(0,0,0,0.1);
            border-bottom: 1px solid rgba(255,255,255,0.1);
        }
        
        .sidebar-header h3 {
            font-family: 'Josefin Sans', sans-serif;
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
            transition: all 0.3s;
            display: flex;
            align-items: center;
            text-decoration: none;
        }
        
        .nav-link i {
            width: 25px;
            margin-right: 10px;
        }
        
        .nav-link:hover,
        .nav-link.active {
            color: white;
            background: rgba(255,255,255,0.1);
        }
        
        .nav-link.active {
            background: rgba(255,255,255,0.2);
        }
        
        .main-content {
            margin-left: var(--sidebar-width);
            padding: 20px;
            min-height: 100vh;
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
        
        .user-info {
            display: flex;
            align-items: center;
            gap: 15px;
        }
        
        .user-avatar {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            background: var(--primary-color);
            color: white;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: bold;
        }
        
        .dashboard-card {
            background: white;
            border-radius: 12px;
            padding: 25px;
            margin-bottom: 25px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.05);
            transition: transform 0.3s ease;
        }
        
        .dashboard-card:hover {
            transform: translateY(-5px);
        }
        
        .card-icon {
            width: 60px;
            height: 60px;
            background: linear-gradient(135deg, var(--primary-color), var(--secondary-color));
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            margin-bottom: 20px;
            font-size: 1.8rem;
            color: white;
        }
        
        .stat-number {
            font-size: 2.2rem;
            font-weight: bold;
            color: var(--primary-color);
            margin-bottom: 5px;
        }
        
        .stat-label {
            color: #6c757d;
            font-size: 0.9rem;
            text-transform: uppercase;
            letter-spacing: 1px;
        }
        
        .data-table {
            background: white;
            border-radius: 12px;
            padding: 25px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.05);
        }
        
        .table-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
        }
        
        .status-badge {
            padding: 5px 12px;
            border-radius: 20px;
            font-size: 0.85rem;
            font-weight: 600;
        }
        
        .badge-success {
            background: #d4edda;
            color: #155724;
        }
        
        .badge-warning {
            background: #fff3cd;
            color: #856404;
        }
        
        @media (max-width: 768px) {
            .sidebar {
                width: 70px;
            }
            .sidebar-header h3 {
                display: none;
            }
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
    <!-- Sidebar -->
    <div class="sidebar">
        <div class="sidebar-header">
            <h3><i class="fas fa-leaf me-2"></i>Muguga Admin</h3>
        </div>
        <div class="sidebar-menu">
            <a class="nav-link active" href="dashboard.php">
                <i class="fas fa-tachometer-alt"></i>
                <span>Dashboard</span>
            </a>
            <a class="nav-link" href="content-management.php">
                <i class="fas fa-edit"></i>
                <span>Content Management</span>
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
            <a class="nav-link" href="events.php">
                <i class="fas fa-calendar-alt"></i>
                <span>Events</span>
            </a>
            <a class="nav-link" href="gallery.php">
                <i class="fas fa-images"></i>
                <span>Gallery</span>
            </a>
            <a class="nav-link" href="testimonials.php">
                <i class="fas fa-comments"></i>
                <span>Testimonials</span>
            </a>
            <a class="nav-link" href="settings.php">
                <i class="fas fa-cog"></i>
                <span>Settings</span>
            </a>
            <a class="nav-link" href="logout.php">
                <i class="fas fa-sign-out-alt"></i>
                <span>Logout</span>
            </a>
        </div>
    </div>
    
    <!-- Main Content -->
    <div class="main-content">
        <!-- Header -->
        <div class="header">
            <h1>Dashboard Overview</h1>
            <div class="user-info">
                <div class="user-avatar"><?php echo substr($_SESSION['admin_name'], 0, 1); ?></div>
                <div>
                    <strong><?php echo htmlspecialchars($_SESSION['admin_name']); ?></strong><br>
                    <small><?php echo htmlspecialchars($_SESSION['admin_role']); ?></small>
                </div>
                <a href="logout.php" class="btn btn-outline-primary btn-sm">
                    <i class="fas fa-sign-out-alt"></i> Logout
                </a>
            </div>
        </div>
        
        <!-- Dashboard Stats -->
        <div class="row">
            <div class="col-lg-3 col-md-6">
                <div class="dashboard-card">
                    <div class="card-icon">
                        <i class="fas fa-donate"></i>
                    </div>
                    <div class="stat-number">KSH <?php echo number_format($donations['total'] ?? 0); ?></div>
                    <div class="stat-label">Total Donations</div>
                    <small class="text-success"><i class="fas fa-arrow-up"></i> <?php echo $donations['count'] ?? 0; ?> donations</small>
                </div>
            </div>
            <div class="col-lg-3 col-md-6">
                <div class="dashboard-card">
                    <div class="card-icon">
                        <i class="fas fa-users"></i>
                    </div>
                    <div class="stat-number"><?php echo $volunteers['count'] ?? 0; ?></div>
                    <div class="stat-label">Active Volunteers</div>
                    <small class="text-success"><i class="fas fa-check-circle"></i> Verified</small>
                </div>
            </div>
            <div class="col-lg-3 col-md-6">
                <div class="dashboard-card">
                    <div class="card-icon">
                        <i class="fas fa-project-diagram"></i>
                    </div>
                    <div class="stat-number"><?php echo $programs['count'] ?? 0; ?></div>
                    <div class="stat-label">Active Programs</div>
                    <small class="text-info"><i class="fas fa-info-circle"></i> Running</small>
                </div>
            </div>
            <div class="col-lg-3 col-md-6">
                <div class="dashboard-card">
                    <div class="card-icon">
                        <i class="fas fa-calendar-alt"></i>
                    </div>
                    <div class="stat-number"><?php echo $events['count'] ?? 0; ?></div>
                    <div class="stat-label">Upcoming Events</div>
                    <small class="text-warning"><i class="fas fa-clock"></i> Scheduled</small>
                </div>
            </div>
        </div>
        
        <!-- Recent Donations Table -->
        <div class="data-table">
            <div class="table-header">
                <h3 class="mb-0">Recent Donations</h3>
                <a href="donations.php" class="btn btn-primary btn-sm">
                    <i class="fas fa-plus"></i> New Donation
                </a>
            </div>
            <table class="table table-hover">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Donor</th>
                        <th>Amount</th>
                        <th>Program</th>
                        <th>Date</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($recent_donations as $donation): ?>
                    <tr>
                        <td>#<?php echo $donation['id']; ?></td>
                        <td><?php echo htmlspecialchars($donation['donor_name']); ?></td>
                        <td>KSH <?php echo number_format($donation['amount']); ?></td>
                        <td><?php echo htmlspecialchars($donation['program'] ?? 'General'); ?></td>
                        <td><?php echo date('M d, Y', strtotime($donation['created_at'])); ?></td>
                        <td>
                            <span class="status-badge badge-<?php echo $donation['status'] === 'completed' ? 'success' : 'warning'; ?>">
                                <?php echo ucfirst($donation['status']); ?>
                            </span>
                        </td>
                        <td>
                            <a href="view-donation.php?id=<?php echo $donation['id']; ?>" class="btn btn-sm btn-outline-primary">
                                <i class="fas fa-eye"></i>
                            </a>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.datatables.net/1.13.4/js/jquery.dataTables.min.js"></script>
    <script src="https://cdn.datatables.net/1.13.4/js/dataTables.bootstrap5.min.js"></script>
</body>
</html>
