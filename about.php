<?php
require_once 'config/database.php';
require_once 'config/security.php';

// Fetch about page content
$aboutContent = fetchOne("SELECT * FROM pages WHERE slug = 'about'");
$teamMembers = fetchAll("SELECT * FROM team_members ORDER BY position_order");
$missions = fetchAll("SELECT * FROM missions");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title><?php echo htmlspecialchars($aboutContent['page_title'] ?? 'About Us - Muguga Impact', ENT_QUOTES, 'UTF-8'); ?></title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link href="https://fonts.googleapis.com/css2?family=Josefin+Sans:wght@600;700&family=Open+Sans&display=swap" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/7.0.0/css/all.min.css" rel="stylesheet">
    <link href="css/bootstrap.min.css" rel="stylesheet">
    <link href="css/style.css" rel="stylesheet">
</head>
<body>
    <!-- Navbar Start -->
    <div class="container-fluid bg-secondary px-0 wow fadeIn" data-wow-delay="0.1s">
        <div class="nav-bar">
            <nav class="navbar navbar-expand-lg bg-primary navbar-dark px-4 py-lg-0">
                <div class="collapse navbar-collapse" id="navbarCollapse">
                    <div class="navbar-nav me-auto">
                        <a href="index.php" class="nav-item nav-link">Home</a>
                        <a href="about.php" class="nav-item nav-link active">About</a>
                    </div>
                </div>
            </nav>
        </div>
    </div>
    <!-- Navbar End -->

    <!-- About Section Start -->
    <div class="container-fluid py-5">
        <div class="container">
            <h1 class="display-6 mb-4"><?php echo htmlspecialchars($aboutContent['title'] ?? 'About Muguga Impact', ENT_QUOTES, 'UTF-8'); ?></h1>
            <p class="mb-4"><?php echo nl2br(htmlspecialchars($aboutContent['content'] ?? 'Content coming soon', ENT_QUOTES, 'UTF-8')); ?></p>
            
            <!-- Our Mission Section -->
            <div class="row g-4 mt-5">
                <h2 class="mb-4">Our Missions & Values</h2>
                <?php 
                foreach ($missions as $mission): 
                ?>
                <div class="col-md-6">
                    <div class="card">
                        <div class="card-body">
                            <h5 class="card-title"><?php echo htmlspecialchars($mission['title'], ENT_QUOTES, 'UTF-8'); ?></h5>
                            <p class="card-text"><?php echo htmlspecialchars($mission['description'], ENT_QUOTES, 'UTF-8'); ?></p>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>

            <!-- Team Members Section -->
            <div class="row g-4 mt-5">
                <h2 class="mb-4">Our Team</h2>
                <?php 
                foreach ($teamMembers as $member): 
                ?>
                <div class="col-md-4">
                    <div class="card text-center">
                        <img src="<?php echo htmlspecialchars($member['image_url'], ENT_QUOTES, 'UTF-8'); ?>" class="card-img-top" alt="<?php echo htmlspecialchars($member['name'], ENT_QUOTES, 'UTF-8'); ?>">
                        <div class="card-body">
                            <h5 class="card-title"><?php echo htmlspecialchars($member['name'], ENT_QUOTES, 'UTF-8'); ?></h5>
                            <p class="card-text text-muted"><?php echo htmlspecialchars($member['position'], ENT_QUOTES, 'UTF-8'); ?></p>
                            <p class="card-text"><?php echo htmlspecialchars($member['bio'], ENT_QUOTES, 'UTF-8'); ?></p>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
    <!-- About Section End -->

    <script src="https://code.jquery.com/jquery-3.4.1.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.0.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
