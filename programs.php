<?php
require_once 'config/database.php';
require_once 'config/security.php';

setSecurityHeaders();

$category = isset($_GET['category']) ? sanitizeInput($_GET['category']) : 'all';

// Fetch programs from database
$programs = [];
try {
    if ($category === 'all') {
        $stmt = $connection->prepare("
            SELECT id, title, description, icon, image_url, category, volunteers, impact_metric
            FROM programs
            WHERE status = 'active'
            ORDER BY created_at DESC
        ");
    } else {
        $stmt = $connection->prepare("
            SELECT id, title, description, icon, image_url, category, volunteers, impact_metric
            FROM programs
            WHERE status = 'active' AND category = :category
            ORDER BY created_at DESC
        ");
        $stmt->bindParam(':category', $category, PDO::PARAM_STR);
    }
    $stmt->execute();
    $programs = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    error_log("Database error: " . $e->getMessage());
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>Community Programs - Muguga Impact</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="Explore Muguga Impact's community programs including environmental initiatives, elderly support, youth empowerment, and sustainable development.">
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
            <h1 class="display-3">Our Programs</h1>
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb justify-content-center mb-0">
                    <li class="breadcrumb-item"><a href="index.php">Home</a></li>
                    <li class="breadcrumb-item active">Programs</li>
                </ol>
            </nav>
        </div>
    </div>

    <!-- Category Filter -->
    <div class="container-fluid py-5">
        <div class="container">
            <div class="text-center mb-4">
                <h3 class="mb-3">Filter Programs by Category</h3>
            </div>
            <div class="text-center">
                <a href="programs.php?category=all" class="btn btn-<?php echo $category === 'all' ? 'primary' : 'outline-primary'; ?> m-2">All Programs</a>
                <a href="programs.php?category=environment" class="btn btn-<?php echo $category === 'environment' ? 'primary' : 'outline-primary'; ?> m-2">Environment</a>
                <a href="programs.php?category=elderly" class="btn btn-<?php echo $category === 'elderly' ? 'primary' : 'outline-primary'; ?> m-2">Elderly Care</a>
                <a href="programs.php?category=youth" class="btn btn-<?php echo $category === 'youth' ? 'primary' : 'outline-primary'; ?> m-2">Youth</a>
                <a href="programs.php?category=education" class="btn btn-<?php echo $category === 'education' ? 'primary' : 'outline-primary'; ?> m-2">Education</a>
            </div>
        </div>
    </div>

    <!-- Programs Grid -->
    <div class="container-fluid py-5">
        <div class="container">
            <div class="row g-4">
                <?php foreach ($programs as $program): ?>
                <div class="col-lg-4 col-md-6">
                    <div class="program-card">
                        <?php if (!empty($program['image_url'])): ?>
                        <div class="position-relative">
                            <img class="img-fluid w-100" src="<?php echo htmlspecialchars($program['image_url']); ?>" alt="<?php echo htmlspecialchars($program['title']); ?>">
                            <div class="program-badge"><?php echo htmlspecialchars($program['category']); ?></div>
                        </div>
                        <?php endif; ?>
                        <div class="p-4">
                            <h4 class="mb-3"><?php echo htmlspecialchars($program['title']); ?></h4>
                            <p class="mb-4"><?php echo htmlspecialchars(substr($program['description'], 0, 80)) . '...'; ?></p>
                            <div class="d-flex justify-content-between align-items-center">
                                <span class="text-primary"><strong><?php echo htmlspecialchars($program['volunteers']); ?> Volunteers</strong></span>
                                <a href="#" class="btn btn-primary">Learn More</a>
                            </div>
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
