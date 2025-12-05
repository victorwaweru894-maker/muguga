<?php
require_once 'config/database.php';
require_once 'config/security.php';

setSecurityHeaders();

// Fetch blog articles
$blog_posts = [];
try {
    $stmt = $connection->prepare("
        SELECT id, title, excerpt, content, author, image_url, created_at, category
        FROM blog_posts
        WHERE status = 'published'
        ORDER BY created_at DESC
        LIMIT 6
    ");
    $stmt->execute();
    $blog_posts = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    error_log("Database error: " . $e->getMessage());
}

// Fetch resources
$resources = [];
try {
    $stmt = $connection->prepare("
        SELECT id, title, description, file_url, file_size, resource_type
        FROM resources
        WHERE status = 'published'
        ORDER BY created_at DESC
        LIMIT 12
    ");
    $stmt->execute();
    $resources = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    error_log("Database error: " . $e->getMessage());
}

// Fetch FAQs
$faqs = [];
try {
    $stmt = $connection->prepare("
        SELECT id, question, answer, category
        FROM faqs
        WHERE status = 'published'
        ORDER BY display_order ASC
    ");
    $stmt->execute();
    $faqs = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    error_log("Database error: " . $e->getMessage());
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>Resources - Muguga Impact</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="Access Muguga Impact's resources including blog articles, educational materials, frequently asked questions, and downloadable content.">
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
    <div class="container-fluid resources-hero py-5">
        <div class="container text-center">
            <h1 class="display-4 mb-4">Community Resources</h1>
            <p class="fs-5 mb-4">Access valuable information and tools to support community development</p>
        </div>
    </div>

    <!-- Blog Section -->
    <div class="container-fluid py-5">
        <div class="container">
            <h2 class="display-6 mb-5 text-center">Latest Updates & Insights</h2>
            <div class="row g-4">
                <?php foreach (array_slice($blog_posts, 0, 3) as $post): ?>
                <div class="col-lg-4 col-md-6">
                    <div class="resource-card">
                        <?php if (!empty($post['image_url'])): ?>
                        <div class="resource-img">
                            <img src="<?php echo htmlspecialchars($post['image_url']); ?>" alt="<?php echo htmlspecialchars($post['title']); ?>">
                        </div>
                        <?php endif; ?>
                        <div class="resource-content">
                            <div class="resource-meta">
                                <i class="fa fa-calendar me-2"></i> <?php echo date('M d, Y', strtotime($post['created_at'])); ?>
                            </div>
                            <h4 class="mb-3"><?php echo htmlspecialchars($post['title']); ?></h4>
                            <p><?php echo htmlspecialchars(substr($post['excerpt'], 0, 100)) . '...'; ?></p>
                            <a href="#" class="btn btn-primary">Read More</a>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>

    <!-- FAQ Section -->
    <div class="container-fluid py-5 bg-light">
        <div class="container">
            <h2 class="display-6 mb-5 text-center">Frequently Asked Questions</h2>
            <div class="row">
                <div class="col-lg-8 mx-auto">
                    <?php foreach ($faqs as $faq): ?>
                    <div class="faq-item">
                        <div class="faq-question">
                            <span><?php echo htmlspecialchars($faq['question']); ?></span>
                            <i class="fa fa-chevron-down faq-toggle"></i>
                        </div>
                        <div class="faq-answer">
                            <p><?php echo htmlspecialchars($faq['answer']); ?></p>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
    </div>

    <!-- Downloads Section -->
    <div class="container-fluid py-5">
        <div class="container">
            <h2 class="display-6 mb-5 text-center">Downloadable Resources</h2>
            <div class="row g-4">
                <?php foreach ($resources as $resource): ?>
                <div class="col-lg-4 col-md-6">
                    <div class="download-item">
                        <i class="fa fa-file-pdf fa-3x text-primary mb-3"></i>
                        <h5><?php echo htmlspecialchars($resource['title']); ?></h5>
                        <p><?php echo htmlspecialchars(substr($resource['description'], 0, 80)) . '...'; ?></p>
                        <span class="file-size"><?php echo htmlspecialchars($resource['file_size']); ?></span>
                        <a href="<?php echo htmlspecialchars($resource['file_url']); ?>" class="btn btn-primary mt-3" download>Download</a>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>

    <!-- ... existing footer ... -->
    
    <script>
    document.querySelectorAll('.faq-question').forEach(item => {
        item.addEventListener('click', function() {
            this.parentElement.classList.toggle('active');
        });
    });
    </script>
</body>
</html>
