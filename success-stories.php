<?php
require_once 'config/database.php';
require_once 'config/security.php';

setSecurityHeaders();

$filter = isset($_GET['filter']) ? sanitizeInput($_GET['filter']) : 'all';

// Fetch success stories
$stories = [];
try {
    if ($filter === 'all') {
        $stmt = $connection->prepare("
            SELECT id, title, description, content, category, image_url, impact_metrics, created_at
            FROM success_stories
            WHERE status = 'published'
            ORDER BY featured DESC, created_at DESC
            LIMIT 12
        ");
    } else {
        $stmt = $connection->prepare("
            SELECT id, title, description, content, category, image_url, impact_metrics, created_at
            FROM success_stories
            WHERE status = 'published' AND category = :category
            ORDER BY featured DESC, created_at DESC
            LIMIT 12
        ");
        $stmt->bindParam(':category', $filter, PDO::PARAM_STR);
    }
    $stmt->execute();
    $stories = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    error_log("Database error: " . $e->getMessage());
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>Success Stories - Muguga Impact</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="Read inspiring success stories from Muguga Impact's community initiatives and see how we're making a difference.">
    <link href="img/favicon.ico" rel="icon">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Josefin+Sans:wght@600;700&family=Open+Sans&display=swap" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/7.0.0/css/all.min.css" rel="stylesheet">
    <link href="css/bootstrap.min.css" rel="stylesheet">
    <link href="css/style.css" rel="stylesheet">
</head>
<body>
    <!-- ... existing header ... -->
    
    <!-- Hero -->
    <div class="container-fluid stories-hero py-5">
        <div class="container text-center">
            <h1 class="display-4 mb-4">Success Stories</h1>
            <p class="fs-5 mb-4">Discover how Muguga Impact is transforming lives and creating lasting change in our community</p>
        </div>
    </div>

    <!-- Filter -->
    <div class="container-fluid py-5">
        <div class="container">
            <div class="text-center mb-4">
                <h3>Filter Stories</h3>
            </div>
            <div class="text-center">
                <a href="success-stories.php?filter=all" class="btn btn-<?php echo $filter === 'all' ? 'primary' : 'outline-primary'; ?> m-2">All Stories</a>
                <a href="success-stories.php?filter=environment" class="btn btn-<?php echo $filter === 'environment' ? 'primary' : 'outline-primary'; ?> m-2">Environmental</a>
                <a href="success-stories.php?filter=elderly" class="btn btn-<?php echo $filter === 'elderly' ? 'primary' : 'outline-primary'; ?> m-2">Elderly Care</a>
                <a href="success-stories.php?filter=youth" class="btn btn-<?php echo $filter === 'youth' ? 'primary' : 'outline-primary'; ?> m-2">Youth</a>
            </div>
        </div>
    </div>

    <!-- Stories Grid -->
    <div class="container-fluid py-5">
        <div class="container">
            <div class="row g-4">
                <?php foreach ($stories as $story): ?>
                <div class="col-lg-4 col-md-6">
                    <div class="story-card">
                        <?php if (!empty($story['image_url'])): ?>
                        <div class="story-img">
                            <img src="<?php echo htmlspecialchars($story['image_url']); ?>" alt="<?php echo htmlspecialchars($story['title']); ?>">
                            <div class="story-category"><?php echo htmlspecialchars($story['category']); ?></div>
                        </div>
                        <?php endif; ?>
                        <div class="story-content">
                            <div class="story-meta">
                                <i class="fa fa-calendar me-2"></i> <?php echo date('M d, Y', strtotime($story['created_at'])); ?>
                            </div>
                            <h4 class="mb-3"><?php echo htmlspecialchars($story['title']); ?></h4>
                            <p class="mb-3"><?php echo htmlspecialchars($story['description']); ?></p>
                            <a href="#" class="btn btn-primary">Read More</a>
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
