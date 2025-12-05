<?php
/**
 * Payment Gateways Management
 * Configure and manage payment gateway credentials
 */

session_start();
require_once '../config/security.php';
require_once 'api/payment-manager.php';

$securityHandler = new SecurityHandler();
if (!$securityHandler->isAdminAuthenticated()) {
    header('Location: login.php');
    exit();
}

$paymentManager = new AdminPaymentManager();
$adminId = $_SESSION['admin_id'];
$message = '';
$alertType = '';

// Handle gateway update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $_POST['action'] === 'update_gateway') {
    $result = $paymentManager->updatePaymentGateway(
        $_POST['gateway_id'],
        $_POST['api_key'],
        $_POST['api_secret'],
        isset($_POST['is_live']) ? 1 : 0,
        $adminId
    );
    $message = $result['message'] ?? $result['error'];
    $alertType = $result['success'] ? 'success' : 'danger';
}

$gatewaysResult = $paymentManager->getPaymentGateways();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Payment Gateways - Admin | Muguga Impact</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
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
                            <a class="nav-link" href="payments-dashboard.php"><i class="fas fa-money-bill"></i> Payments</a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link active" href="payment-gateways.php"><i class="fas fa-cogs"></i> Payment Gateways</a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="content-management.php"><i class="fas fa-file-alt"></i> Content</a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="logout.php"><i class="fas fa-sign-out-alt"></i> Logout</a>
                        </li>
                    </ul>
                </div>
            </nav>

            <main class="col-md-9 ms-sm-auto col-lg-10 px-md-4 py-4">
                <h1 class="h2 mb-4"><i class="fas fa-cogs"></i> Payment Gateway Configuration</h1>

                <?php if ($message): ?>
                <div class="alert alert-<?php echo $alertType; ?> alert-dismissible fade show">
                    <?php echo htmlspecialchars($message); ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
                <?php endif; ?>

                <div class="row">
                    <?php if ($gatewaysResult['success']): ?>
                        <?php foreach ($gatewaysResult['gateways'] as $gateway): ?>
                        <div class="col-md-6 mb-4">
                            <div class="card">
                                <div class="card-header bg-primary text-white">
                                    <h5 class="mb-0"><?php echo htmlspecialchars($gateway['gateway_name']); ?></h5>
                                </div>
                                <div class="card-body">
                                    <p class="mb-2"><strong>Type:</strong> <?php echo ucfirst($gateway['gateway_type']); ?></p>
                                    <p class="mb-2"><strong>Mode:</strong> 
                                        <span class="badge bg-<?php echo $gateway['test_mode'] ? 'warning' : 'success'; ?>">
                                            <?php echo $gateway['test_mode'] ? 'Test' : 'Live'; ?>
                                        </span>
                                    </p>
                                    <p class="mb-3"><strong>Status:</strong> 
                                        <span class="badge bg-<?php echo $gateway['is_active'] ? 'success' : 'danger'; ?>">
                                            <?php echo $gateway['is_active'] ? 'Active' : 'Inactive'; ?>
                                        </span>
                                    </p>
                                    <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#editModal" 
                                            onclick="editGateway(<?php echo htmlspecialchars(json_encode($gateway)); ?>)">
                                        <i class="fas fa-edit"></i> Configure
                                    </button>
                                </div>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </main>
        </div>
    </div>

    <!-- Edit Gateway Modal -->
    <div class="modal fade" id="editModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Configure Payment Gateway</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST">
                    <div class="modal-body">
                        <input type="hidden" name="action" value="update_gateway">
                        <input type="hidden" name="gateway_id" id="gatewayId" value="">
                        <div class="mb-3">
                            <label for="apiKey" class="form-label">API Key</label>
                            <input type="password" name="api_key" id="apiKey" class="form-control" required>
                        </div>
                        <div class="mb-3">
                            <label for="apiSecret" class="form-label">API Secret</label>
                            <input type="password" name="api_secret" id="apiSecret" class="form-control" required>
                        </div>
                        <div class="form-check mb-3">
                            <input type="checkbox" name="is_live" id="isLive" class="form-check-input">
                            <label class="form-check-label" for="isLive">Live Mode (Uncheck for Test)</label>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-primary">Save Configuration</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        function editGateway(gateway) {
            document.getElementById('gatewayId').value = gateway.id;
            document.getElementById('apiKey').value = '';
            document.getElementById('apiSecret').value = '';
            document.getElementById('isLive').checked = gateway.is_live == 1;
        }
    </script>
</body>
</html>
?>
