<?php
/**
 * Admin Payments Dashboard
 * Main payment and donation management page
 */

session_start();
require_once '../config/security.php';
require_once 'api/payment-manager.php';

// Check admin authentication
$securityHandler = new SecurityHandler();
if (!$securityHandler->isAdminAuthenticated()) {
    header('Location: login.php');
    exit();
}

$paymentManager = new AdminPaymentManager();
$adminId = $_SESSION['admin_id'];

// Get filters from request
$page = $_GET['page'] ?? 1;
$status = $_GET['status'] ?? '';
$search = $_GET['search'] ?? '';
$from_date = $_GET['from_date'] ?? '';
$to_date = $_GET['to_date'] ?? '';

$filters = compact('status', 'search', 'from_date', 'to_date');

// Fetch donations
$donationsResult = $paymentManager->getDonations($filters, $page, 20);

// Handle actions
$action = $_POST['action'] ?? '';
$message = '';
$alertType = '';

if ($action === 'update_status' && isset($_POST['donation_id'])) {
    $result = $paymentManager->updateDonationStatus(
        $_POST['donation_id'],
        $_POST['status'],
        $adminId
    );
    $message = $result['message'] ?? $result['error'];
    $alertType = $result['success'] ? 'success' : 'danger';
}

if ($action === 'delete' && isset($_POST['donation_id'])) {
    $result = $paymentManager->deleteDonation($_POST['donation_id'], $adminId);
    $message = $result['message'] ?? $result['error'];
    $alertType = $result['success'] ? 'success' : 'danger';
}

// Get donation stats
$statsResult = $paymentManager->getDonationStats();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Payments Dashboard - Admin | Muguga Impact</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="../css/admin-style.css">
</head>
<body>
    <div class="container-fluid">
        <div class="row">
            <!-- Sidebar Navigation -->
            <nav class="col-md-3 col-lg-2 d-md-block bg-dark sidebar">
                <div class="position-sticky pt-3">
                    <ul class="nav flex-column">
                        <li class="nav-item">
                            <a class="nav-link" href="dashboard.php"><i class="fas fa-chart-line"></i> Dashboard</a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link active" href="payments-dashboard.php"><i class="fas fa-money-bill"></i> Payments</a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="payment-gateways.php"><i class="fas fa-cogs"></i> Payment Gateways</a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="content-management.php"><i class="fas fa-file-alt"></i> Content Management</a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="logout.php"><i class="fas fa-sign-out-alt"></i> Logout</a>
                        </li>
                    </ul>
                </div>
            </nav>

            <!-- Main Content -->
            <main class="col-md-9 ms-sm-auto col-lg-10 px-md-4 py-4">
                <h1 class="h2 mb-4"><i class="fas fa-money-bill"></i> Payments Dashboard</h1>

                <!-- Alert Messages -->
                <?php if ($message): ?>
                <div class="alert alert-<?php echo $alertType; ?> alert-dismissible fade show" role="alert">
                    <?php echo htmlspecialchars($message); ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
                <?php endif; ?>

                <!-- Statistics Cards -->
                <div class="row mb-4">
                    <div class="col-md-3">
                        <div class="card bg-success text-white">
                            <div class="card-body">
                                <h6 class="card-title">Total Donations</h6>
                                <h3><?php echo number_format($statsResult['stats']['successful_donations'] ?? 0); ?></h3>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="card bg-primary text-white">
                            <div class="card-body">
                                <h6 class="card-title">Total Amount</h6>
                                <h3>KES <?php echo number_format($statsResult['stats']['total_amount'] ?? 0, 2); ?></h3>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="card bg-warning text-dark">
                            <div class="card-body">
                                <h6 class="card-title">Pending</h6>
                                <h3><?php echo number_format($statsResult['stats']['pending_donations'] ?? 0); ?></h3>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="card bg-info text-white">
                            <div class="card-body">
                                <h6 class="card-title">This Month</h6>
                                <h3>KES <?php echo number_format($statsResult['stats']['monthly_total'] ?? 0, 2); ?></h3>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Filters -->
                <div class="card mb-4">
                    <div class="card-body">
                        <form method="GET" class="row g-3">
                            <div class="col-md-3">
                                <input type="text" name="search" class="form-control" placeholder="Search donor..." value="<?php echo htmlspecialchars($search); ?>">
                            </div>
                            <div class="col-md-2">
                                <select name="status" class="form-select">
                                    <option value="">All Status</option>
                                    <option value="pending" <?php echo $status === 'pending' ? 'selected' : ''; ?>>Pending</option>
                                    <option value="completed" <?php echo $status === 'completed' ? 'selected' : ''; ?>>Completed</option>
                                    <option value="failed" <?php echo $status === 'failed' ? 'selected' : ''; ?>>Failed</option>
                                    <option value="refunded" <?php echo $status === 'refunded' ? 'selected' : ''; ?>>Refunded</option>
                                </select>
                            </div>
                            <div class="col-md-2">
                                <input type="date" name="from_date" class="form-control" value="<?php echo htmlspecialchars($from_date); ?>">
                            </div>
                            <div class="col-md-2">
                                <input type="date" name="to_date" class="form-control" value="<?php echo htmlspecialchars($to_date); ?>">
                            </div>
                            <div class="col-md-2">
                                <button type="submit" class="btn btn-primary w-100"><i class="fas fa-search"></i> Filter</button>
                            </div>
                        </form>
                    </div>
                </div>

                <!-- Donations Table -->
                <div class="card">
                    <div class="table-responsive">
                        <table class="table table-hover mb-0">
                            <thead class="table-dark">
                                <tr>
                                    <th>ID</th>
                                    <th>Donor</th>
                                    <th>Email</th>
                                    <th>Phone</th>
                                    <th>Amount (KES)</th>
                                    <th>Status</th>
                                    <th>M-Pesa Receipt</th>
                                    <th>Date</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if ($donationsResult['success'] && !empty($donationsResult['donations'])): ?>
                                    <?php foreach ($donationsResult['donations'] as $donation): ?>
                                    <tr>
                                        <td><?php echo (int)$donation['id']; ?></td>
                                        <td><?php echo htmlspecialchars($donation['donor_name']); ?></td>
                                        <td><?php echo htmlspecialchars($donation['donor_email']); ?></td>
                                        <td><?php echo htmlspecialchars($donation['donor_phone']); ?></td>
                                        <td><?php echo number_format($donation['amount'], 2); ?></td>
                                        <td>
                                            <span class="badge bg-<?php echo $donation['status'] === 'completed' ? 'success' : ($donation['status'] === 'pending' ? 'warning' : 'danger'); ?>">
                                                <?php echo ucfirst($donation['status']); ?>
                                            </span>
                                        </td>
                                        <td><?php echo htmlspecialchars($donation['mpesa_receipt_number'] ?? '-'); ?></td>
                                        <td><?php echo date('M d, Y', strtotime($donation['created_at'])); ?></td>
                                        <td>
                                            <a href="donation-details.php?id=<?php echo (int)$donation['id']; ?>" class="btn btn-sm btn-info"><i class="fas fa-eye"></i></a>
                                            <button class="btn btn-sm btn-warning" data-bs-toggle="modal" data-bs-target="#updateModal" onclick="setDonationId(<?php echo (int)$donation['id']; ?>, '<?php echo htmlspecialchars($donation['status']); ?>')"><i class="fas fa-edit"></i></button>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <tr>
                                        <td colspan="9" class="text-center py-4">No donations found</td>
                                    </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>

                <!-- Pagination -->
                <?php if ($donationsResult['pagination']['total_pages'] > 1): ?>
                <nav aria-label="Page navigation" class="mt-4">
                    <ul class="pagination justify-content-center">
                        <?php for ($i = 1; $i <= $donationsResult['pagination']['total_pages']; $i++): ?>
                        <li class="page-item <?php echo $i === (int)$page ? 'active' : ''; ?>">
                            <a class="page-link" href="?page=<?php echo $i; ?>&status=<?php echo urlencode($status); ?>&search=<?php echo urlencode($search); ?>">
                                <?php echo $i; ?>
                            </a>
                        </li>
                        <?php endfor; ?>
                    </ul>
                </nav>
                <?php endif; ?>
            </main>
        </div>
    </div>

    <!-- Update Status Modal -->
    <div class="modal fade" id="updateModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Update Donation Status</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST">
                    <div class="modal-body">
                        <input type="hidden" name="action" value="update_status">
                        <input type="hidden" name="donation_id" id="donationId" value="">
                        <div class="mb-3">
                            <label for="statusSelect" class="form-label">New Status</label>
                            <select name="status" id="statusSelect" class="form-select" required>
                                <option value="">-- Select Status --</option>
                                <option value="pending">Pending</option>
                                <option value="completed">Completed</option>
                                <option value="failed">Failed</option>
                                <option value="refunded">Refunded</option>
                            </select>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-primary">Update Status</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        function setDonationId(id, currentStatus) {
            document.getElementById('donationId').value = id;
            document.getElementById('statusSelect').value = currentStatus;
        }
    </script>
</body>
</html>
