<?php
require_once 'config/database.php';
require_once 'config/security.php';

setSecurityHeaders();

// Fetch team members from database
$team_members = [];
try {
    $stmt = $connection->prepare("
        SELECT id, name, position, image_url, bio, social_links
        FROM team_members
        WHERE status = 'active'
        ORDER BY display_order ASC
        LIMIT 12
    ");
    $stmt->execute();
    $team_members = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    error_log("Database error: " . $e->getMessage());
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>Our Team - Muguga Impact</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link href="img/favicon.ico" rel="icon">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Josefin+Sans:wght@600;700&family=Open+Sans&display=swap" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/7.0.0/css/all.min.css" rel="stylesheet">
    <link href="css/bootstrap.min.css" rel="stylesheet">
    <link href="css/style.css" rel="stylesheet">
</head>
<body>
    <!-- ... existing header ... -->
    
    <!-- Page Header -->
    <div class="container-fluid page-header py-5">
        <div class="container text-center py-4">
            <h1 class="display-3">Our Team</h1>
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb justify-content-center mb-0">
                    <li class="breadcrumb-item"><a href="index.php">Home</a></li>
                    <li class="breadcrumb-item active">Our Team</li>
                </ol>
            </nav>
        </div>
    </div>

    <!-- Team Members Grid -->
    <div class="container-fluid py-5">
        <div class="container">
            <div class="text-center mx-auto mb-5" style="max-width: 500px;">
                <h1 class="display-6 mb-4">Meet Our Dedicated Team Members</h1>
            </div>
            <div class="row g-4">
                <?php foreach ($team_members as $member): ?>
                <div class="col-md-6 col-lg-4">
                    <div class="team-item d-flex h-100 p-4">
                        <div class="team-detail pe-4">
                            <?php if (!empty($member['image_url'])): ?>
                            <img class="img-fluid mb-4" src="<?php echo htmlspecialchars($member['image_url']); ?>" alt="<?php echo htmlspecialchars($member['name']); ?>">
                            <?php endif; ?>
                            <h3><?php echo htmlspecialchars($member['name']); ?></h3>
                            <span><?php echo htmlspecialchars($member['position']); ?></span>
                            <p class="mt-2"><?php echo htmlspecialchars(substr($member['bio'], 0, 100)) . '...'; ?></p>
                        </div>
                        <div class="team-social bg-light d-flex flex-column justify-content-center flex-shrink-0 p-4">
                            <a class="btn btn-square btn-primary my-2" href="#"><i class="fab fa-facebook-f"></i></a>
                            <a class="btn btn-square btn-primary my-2" href="#"><i class="fab fa-x-twitter"></i></a>
                            <a class="btn btn-square btn-primary my-2" href="#"><i class="fab fa-instagram"></i></a>
                            <a class="btn btn-square btn-primary my-2" href="#"><i class="fab fa-youtube"></i></a>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>

    <!-- ... existing footer ... -->
</body>
</html>
