<?php
require_once 'config/database.php';
require_once 'config/security.php';

setSecurityHeaders();

// Fetch testimonials from database
$testimonials = [];
try {
    $stmt = $connection->prepare("
        SELECT id, author_name, author_role, content, rating, image_url, category
        FROM testimonials
        WHERE status = 'published'
        ORDER BY featured DESC, created_at DESC
        LIMIT 9
    ");
    $stmt->execute();
    $testimonials = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    error_log("Database error: " . $e->getMessage());
}

// Handle testimonial submission
$testimonial_message = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit_testimonial'])) {
    $testimonial_message = handleTestimonialSubmission($_POST, $connection);
}

function handleTestimonialSubmission($post_data, $connection) {
    try {
        $author_name = sanitizeInput($post_data['author_name'] ?? '');
        $author_role = sanitizeInput($post_data['author_role'] ?? '');
        $email = sanitizeEmail($post_data['email'] ?? '');
        $content = sanitizeInput($post_data['content'] ?? '');
        $rating = (int)($post_data['rating'] ?? 5);
        
        if (empty($author_name) || empty($content)) {
            return ['error' => 'Name and testimonial content are required'];
        }
        
        $stmt = $connection->prepare("
            INSERT INTO testimonials (author_name, author_role, email, content, rating, status)
            VALUES (:author_name, :author_role, :email, :content, :rating, 'pending')
        ");
        
        $stmt->execute([
            ':author_name' => $author_name,
            ':author_role' => $author_role,
            ':email' => $email,
            ':content' => $content,
            ':rating' => $rating
        ]);
        
        return ['success' => 'Thank you! Your testimonial has been submitted for review.'];
    } catch (Exception $e) {
        error_log("Testimonial submission error: " . $e->getMessage());
        return ['error' => 'An error occurred. Please try again.'];
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>Testimonials - Muguga Impact</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link href="img/favicon.ico" rel="icon">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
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
            <h1 class="display-3">Testimonials</h1>
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb justify-content-center mb-0">
                    <li class="breadcrumb-item"><a href="index.php">Home</a></li>
                    <li class="breadcrumb-item active">Testimonials</li>
                </ol>
            </nav>
        </div>
    </div>

    <!-- Testimonials Grid -->
    <div class="container-fluid py-5">
        <div class="container">
            <div class="row g-4">
                <?php foreach ($testimonials as $testimonial): ?>
                <div class="col-lg-4 col-md-6">
                    <div class="testimonial-item">
                        <div class="row g-5 align-items-center">
                            <div class="col-md-6">
                                <?php if (!empty($testimonial['image_url'])): ?>
                                <img class="img-fluid" src="<?php echo htmlspecialchars($testimonial['image_url']); ?>" alt="<?php echo htmlspecialchars($testimonial['author_name']); ?>">
                                <?php endif; ?>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-2">
                                    <?php for ($i = 0; $i < $testimonial['rating']; $i++): ?>
                                    <i class="fa fa-star text-primary"></i>
                                    <?php endfor; ?>
                                </div>
                                <p><?php echo htmlspecialchars(substr($testimonial['content'], 0, 150)) . '...'; ?></p>
                                <div class="d-flex align-items-center">
                                    <h5 class="mb-0"><?php echo htmlspecialchars($testimonial['author_name']); ?></h5>
                                    <span><?php echo htmlspecialchars($testimonial['author_role']); ?></span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>

    <!-- Submit Testimonial Form -->
    <div class="container-fluid py-5">
        <div class="container">
            <div class="row justify-content-center">
                <div class="col-lg-8">
                    <h2 class="text-center mb-4">Share Your Experience</h2>
                    
                    <?php if (!empty($testimonial_message)): ?>
                    <div class="alert alert-<?php echo isset($testimonial_message['success']) ? 'success' : 'danger'; ?>">
                        <?php echo htmlspecialchars($testimonial_message['success'] ?? $testimonial_message['error']); ?>
                    </div>
                    <?php endif; ?>
                    
                    <form method="POST" action="">
                        <div class="mb-3">
                            <label for="author_name" class="form-label">Your Name</label>
                            <input type="text" class="form-control" id="author_name" name="author_name" required>
                        </div>
                        <div class="mb-3">
                            <label for="author_role" class="form-label">Your Role/Position</label>
                            <input type="text" class="form-control" id="author_role" name="author_role">
                        </div>
                        <div class="mb-3">
                            <label for="email" class="form-label">Email Address</label>
                            <input type="email" class="form-control" id="email" name="email" required>
                        </div>
                        <div class="mb-3">
                            <label for="rating" class="form-label">Rating</label>
                            <select class="form-control" id="rating" name="rating">
                                <option value="5">5 Stars</option>
                                <option value="4">4 Stars</option>
                                <option value="3">3 Stars</option>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label for="content" class="form-label">Your Testimonial</label>
                            <textarea class="form-control" id="content" name="content" rows="5" required></textarea>
                        </div>
                        <button type="submit" name="submit_testimonial" class="btn btn-primary">Submit Testimonial</button>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <!-- ... existing footer ... -->
</body>
</html>
