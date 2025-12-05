<?php
require_once 'config/database.php';
require_once 'config/security.php';

// Fetch donation causes from database
$causes = fetchAll("SELECT * FROM donation_causes ORDER BY created_at DESC");
$totalDonations = fetchOne("SELECT SUM(amount) as total FROM donations WHERE status = 'completed'");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>Donation - Muguga Impact</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link href="https://fonts.googleapis.com/css2?family=Josefin+Sans:wght@600;700&family=Open+Sans&display=swap" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/7.0.0/css/all.min.css" rel="stylesheet">
    <link href="css/bootstrap.min.css" rel="stylesheet">
    <link href="css/style.css" rel="stylesheet">
</head>
<body>
    <!-- Donation Causes Start -->
    <div class="container py-5">
        <h1 class="display-6 mb-4">Support Our Community Initiatives</h1>
        <p class="mb-5">Your contributions directly fund our programs and help us create sustainable change in the Muguga community.</p>
        
        <!-- Total Donations -->
        <div class="alert alert-info mb-4">
            <strong>Total Donations Received:</strong> KSH <?php echo htmlspecialchars(number_format($totalDonations['total'] ?? 0, 0), ENT_QUOTES, 'UTF-8'); ?>
        </div>

        <div class="row g-4">
            <?php 
            foreach ($causes as $cause): 
                $progress = ($cause['raised_amount'] / $cause['goal_amount']) * 100;
            ?>
            <div class="col-md-6 col-lg-4">
                <div class="card h-100">
                    <img src="<?php echo htmlspecialchars($cause['image_url'], ENT_QUOTES, 'UTF-8'); ?>" class="card-img-top" alt="<?php echo htmlspecialchars($cause['title'], ENT_QUOTES, 'UTF-8'); ?>">
                    <div class="card-body">
                        <div class="mb-3">
                            <span class="badge bg-primary"><?php echo htmlspecialchars($cause['category'], ENT_QUOTES, 'UTF-8'); ?></span>
                        </div>
                        <h5 class="card-title"><?php echo htmlspecialchars($cause['title'], ENT_QUOTES, 'UTF-8'); ?></h5>
                        <p class="card-text"><?php echo htmlspecialchars($cause['description'], ENT_QUOTES, 'UTF-8'); ?></p>
                        
                        <!-- Secure progress bar display with sanitized data -->
                        <div class="mb-3">
                            <div class="d-flex justify-content-between mb-2">
                                <small>Raised: KSH <?php echo htmlspecialchars(number_format($cause['raised_amount'], 0), ENT_QUOTES, 'UTF-8'); ?></small>
                                <small><?php echo htmlspecialchars(round($progress), ENT_QUOTES, 'UTF-8'); ?>%</small>
                            </div>
                            <div class="progress">
                                <div class="progress-bar" style="width: <?php echo htmlspecialchars(min($progress, 100), ENT_QUOTES, 'UTF-8'); ?>%"></div>
                            </div>
                            <small class="text-muted">Goal: KSH <?php echo htmlspecialchars(number_format($cause['goal_amount'], 0), ENT_QUOTES, 'UTF-8'); ?></small>
                        </div>

                        <a href="donate-form.php?cause_id=<?php echo urlencode($cause['id']); ?>" class="btn btn-primary w-100">Donate Now</a>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
    </div>
    <!-- Donation Causes End -->

    <script src="https://code.jquery.com/jquery-3.4.1.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.0.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
