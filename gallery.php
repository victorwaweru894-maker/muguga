<?php
require_once 'config/database.php';
require_once 'config/security.php';

// Fetch gallery items by category
$category = sanitizeInput($_GET['category'] ?? 'all');
$validCategories = ['all', 'cleanup', 'elderly', 'youth', 'events', 'education'];

if (!in_array($category, $validCategories)) {
    $category = 'all';
}

if ($category === 'all') {
    $galleryItems = fetchAll("SELECT * FROM gallery_items ORDER BY created_at DESC LIMIT 50");
} else {
    $galleryItems = fetchAll("SELECT * FROM gallery_items WHERE category = ? ORDER BY created_at DESC LIMIT 50", [$category]);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>Gallery - Muguga Impact</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link href="https://fonts.googleapis.com/css2?family=Josefin+Sans:wght@600;700&family=Open+Sans&display=swap" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/7.0.0/css/all.min.css" rel="stylesheet">
    <link href="css/bootstrap.min.css" rel="stylesheet">
    <link href="css/style.css" rel="stylesheet">
</head>
<body>
    <!-- Gallery Filter Start -->
    <div class="container py-5">
        <h1 class="display-6 mb-4">Community Gallery</h1>
        
        <div class="mb-4">
            <a href="gallery.php?category=all" class="btn btn-primary">All Photos</a>
            <a href="gallery.php?category=cleanup" class="btn btn-outline-primary">Environmental Cleanup</a>
            <a href="gallery.php?category=elderly" class="btn btn-outline-primary">Elderly Care</a>
            <a href="gallery.php?category=youth" class="btn btn-outline-primary">Youth Programs</a>
            <a href="gallery.php?category=events" class="btn btn-outline-primary">Events</a>
            <a href="gallery.php?category=education" class="btn btn-outline-primary">Education</a>
        </div>

        <!-- Gallery Grid -->
        <div class="row g-3">
            <?php 
            foreach ($galleryItems as $item): 
            ?>
            <div class="col-md-4">
                <div class="card">
                    <img src="<?php echo htmlspecialchars($item['image_url'], ENT_QUOTES, 'UTF-8'); ?>" class="card-img-top" alt="<?php echo htmlspecialchars($item['title'], ENT_QUOTES, 'UTF-8'); ?>">
                    <div class="card-body">
                        <span class="badge bg-primary mb-2"><?php echo htmlspecialchars($item['category'], ENT_QUOTES, 'UTF-8'); ?></span>
                        <h5 class="card-title"><?php echo htmlspecialchars($item['title'], ENT_QUOTES, 'UTF-8'); ?></h5>
                        <p class="card-text"><?php echo htmlspecialchars($item['description'], ENT_QUOTES, 'UTF-8'); ?></p>
                        <small class="text-muted"><?php echo htmlspecialchars(date('M d, Y', strtotime($item['created_at'])), ENT_QUOTES, 'UTF-8'); ?></small>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
    </div>
    <!-- Gallery End -->

    <script src="https://code.jquery.com/jquery-3.4.1.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.0.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
