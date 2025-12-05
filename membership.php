<?php
require_once 'config/database.php';
require_once 'config/security.php';

// Fetch membership plans and statistics
$membershipPlans = fetchAll("SELECT * FROM membership_plans ORDER BY plan_order");
$memberStats = fetchOne("SELECT COUNT(*) as total_members FROM members WHERE status = 'active'");
$benefits = fetchAll("SELECT * FROM membership_benefits");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>Membership - Muguga Impact</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link href="https://fonts.googleapis.com/css2?family=Josefin+Sans:wght@600;700&family=Open+Sans&display=swap" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/7.0.0/css/all.min.css" rel="stylesheet">
    <link href="css/bootstrap.min.css" rel="stylesheet">
    <link href="css/style.css" rel="stylesheet">
</head>
<body>
    <div class="container py-5">
        <h1 class="display-6 mb-4">Join Muguga Impact</h1>
        <p class="mb-5">Become an official member and help drive positive change in our community</p>

        <!-- Member Statistics -->
        <div class="card mb-5">
            <div class="card-body text-center">
                <h3>We have <?php echo htmlspecialchars($memberStats['total_members'], ENT_QUOTES, 'UTF-8'); ?> active members working together for change!</h3>
            </div>
        </div>

        <!-- Benefits -->
        <h2 class="mb-4">Member Benefits</h2>
        <div class="row g-3 mb-5">
            <?php 
            foreach ($benefits as $benefit): 
            ?>
            <div class="col-md-4">
                <div class="card">
                    <div class="card-body text-center">
                        <i class="<?php echo htmlspecialchars($benefit['icon'], ENT_QUOTES, 'UTF-8'); ?> fa-3x mb-3" style="color: #198754;"></i>
                        <h5 class="card-title"><?php echo htmlspecialchars($benefit['title'], ENT_QUOTES, 'UTF-8'); ?></h5>
                        <p class="card-text"><?php echo htmlspecialchars($benefit['description'], ENT_QUOTES, 'UTF-8'); ?></p>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>

        <!-- Membership Plans -->
        <h2 class="mb-4">Membership Plans</h2>
        <div class="row g-4">
            <?php 
            foreach ($membershipPlans as $plan): 
            ?>
            <div class="col-md-4">
                <div class="card h-100 border-primary">
                    <div class="card-header bg-primary text-white text-center">
                        <h5 class="mb-2"><?php echo htmlspecialchars($plan['plan_name'], ENT_QUOTES, 'UTF-8'); ?></h5>
                        <h2>
                            <?php if ($plan['price'] == 0): ?>
                            Free
                            <?php else: ?>
                            KSH <?php echo htmlspecialchars(number_format($plan['price'], 0), ENT_QUOTES, 'UTF-8'); ?>/<?php echo htmlspecialchars($plan['period'], ENT_QUOTES, 'UTF-8'); ?>
                            <?php endif; ?>
                        </h2>
                    </div>
                    <div class="card-body">
                        <!-- Fetch and display features for each plan securely -->
                        <h6 class="mb-3">Features:</h6>
                        <ul class="list-unstyled">
                            <?php 
                            $features = fetchAll("SELECT feature FROM membership_features WHERE plan_id = ? ORDER BY feature_order", [$plan['id']]);
                            foreach ($features as $feature): 
                            ?>
                            <li class="mb-2">
                                <i class="fa fa-check text-success me-2"></i>
                                <?php echo htmlspecialchars($feature['feature'], ENT_QUOTES, 'UTF-8'); ?>
                            </li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                    <div class="card-footer">
                        <a href="join-membership.php?plan_id=<?php echo urlencode($plan['id']); ?>" class="btn btn-primary w-100">Join Now</a>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
    </div>

    <script src="https://code.jquery.com/jquery-3.4.1.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.0.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
