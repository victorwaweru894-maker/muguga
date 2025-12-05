<?php
require_once 'config/database.php';
require_once 'config/security.php';

setSecurityHeaders();

$filter = isset($_GET['category']) ? sanitizeInput($_GET['category']) : 'all';

// Fetch testimonials with optional filtering
$testimonials = [];
try {
    if ($filter === 'all') {
        $stmt = $connection->prepare("
            SELECT id, author_name, author_role, content, rating, image_url, category
            FROM testimonials
            WHERE status = 'published'
            ORDER BY featured DESC, created_at DESC
            LIMIT 12
        ");
    } else {
        $stmt = $connection->prepare("
            SELECT id, author_name, author_role, content, rating, image_url, category
            FROM testimonials
            WHERE status = 'published' AND category = :category
            ORDER BY featured DESC, created_at DESC
            LIMIT 12
        ");
        $stmt->bindParam(':category', $filter, PDO::PARAM_STR);
    }
    $stmt->execute();
    $testimonials = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    error_log("Database error: " . $e->getMessage());
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>Testimonials - Muguga Impact</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="Read heartfelt testimonials from community members, volunteers, and partners about their experiences with Muguga Impact's initiatives.">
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
    <div class="container-fluid testimonials-hero py-5">
        <div class="container text-center">
            <h1 class="display-4 mb-4">Community Testimonials</h1>
            <p class="fs-5 mb-4">Hear directly from those whose lives have been touched by Muguga Impact's initiatives</p>
        </div>
    </div>

    <!-- Filter -->
    <div class="container-fluid py-5">
        <div class="container">
            <div class="text-center mb-4">
                <h3>Filter Testimonials</h3>
            </div>
            <div class="text-center">
                <a href="testimonials.php?category=all" class="btn btn-<?php echo $filter === 'all' ? 'primary' : 'outline-primary'; ?> m-2">All</a>
                <a href="testimonials.php?category=volunteer" class="btn btn-<?php echo $filter === 'volunteer' ? 'primary' : 'outline-primary'; ?> m-2">Volunteers</a>
                <a href="testimonials.php?category=community" class="btn btn-<?php echo $filter === 'community' ? 'primary' : 'outline-primary'; ?> m-2">Community</a>
                <a href="testimonials.php?category=elderly" class="btn btn-<?php echo $filter === 'elderly' ? 'primary' : 'outline-primary'; ?> m-2">Elderly</a>
                <a href="testimonials.php?category=youth" class="btn btn-<?php echo $filter === 'youth' ? 'primary' : 'outline-primary'; ?> m-2">Youth</a>
            </div>
        </div>
    </div>

    <!-- Testimonials Grid -->
    <div class="container-fluid py-5">
        <div class="container">
            <div class="row g-4">
                <?php foreach ($testimonials as $testimonial): ?>
                <div class="col-lg-4 col-md-6">
                    <div class="testimonial-card">
                        <div class="testimonial-header">
                            <?php if (!empty($testimonial['image_url'])): ?>
                            <div class="testimonial-avatar">
                                <img src="<?php echo htmlspecialchars($testimonial['image_url']); ?>" alt="<?php echo htmlspecialchars($testimonial['author_name']); ?>">
                            </div>
                            <?php endif; ?>
                            <div>
                                <h5 class="mb-1"><?php echo htmlspecialchars($testimonial['author_name']); ?></h5>
                                <p class="text-muted mb-0"><?php echo htmlspecialchars($testimonial['author_role']); ?></p>
                            </div>
                        </div>
                        <div class="testimonial-rating">
                            <?php for ($i = 0; $i < $testimonial['rating']; $i++): ?>
                            <i class="fa fa-star"></i>
                            <?php endfor; ?>
                        </div>
                        <div class="testimonial-quote">
                            <p><?php echo htmlspecialchars($testimonial['content']); ?></p>
                        </div>
                        <span class="testimonial-category"><?php echo htmlspecialchars($testimonial['category']); ?></span>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>

    <!-- ... existing footer ... -->
</body>
</html>
