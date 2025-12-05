<?php
require_once 'config/database.php';
require_once 'config/security.php';

// Initialize security headers
setSecurityHeaders();

// Fetch volunteer opportunities from database
$volunteers = [];
$opportunities = [];
try {
    $stmt = $connection->prepare("
        SELECT id, title, description, image_url, requirements, time_commitment
        FROM volunteer_opportunities
        WHERE status = 'active'
        ORDER BY created_at DESC
        LIMIT 6
    ");
    $stmt->execute();
    $opportunities = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    error_log("Database error: " . $e->getMessage());
}

// Handle volunteer form submission
$form_message = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['volunteer_submit'])) {
    $form_message = handleVolunteerSubmission($_POST, $connection);
}

function handleVolunteerSubmission($post_data, $connection) {
    try {
        // Validate and sanitize inputs
        $full_name = sanitizeInput($post_data['full_name'] ?? '');
        $email = sanitizeEmail($post_data['email'] ?? '');
        $phone = sanitizePhone($post_data['phone'] ?? '');
        $experience = sanitizeInput($post_data['experience'] ?? '');
        $availability = sanitizeInput($post_data['availability'] ?? '');
        
        // Validation
        if (empty($full_name) || empty($email) || empty($phone)) {
            return ['error' => 'All fields are required'];
        }
        
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return ['error' => 'Invalid email address'];
        }
        
        // Insert into database
        $stmt = $connection->prepare("
            INSERT INTO volunteer_registrations (full_name, email, phone, experience, availability)
            VALUES (:full_name, :email, :phone, :experience, :availability)
        ");
        
        $stmt->execute([
            ':full_name' => $full_name,
            ':email' => $email,
            ':phone' => $phone,
            ':experience' => $experience,
            ':availability' => $availability
        ]);
        
        return ['success' => 'Thank you for registering! We will contact you soon.'];
    } catch (Exception $e) {
        error_log("Submission error: " . $e->getMessage());
        return ['error' => 'An error occurred. Please try again.'];
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Muguga Impact - Volunteer & Partnership</title>
    <link href="img/favicon.ico" rel="icon">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Josefin+Sans:wght@600;700&family=Open+Sans&display=swap" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/7.0.0/css/all.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.4.1/font/bootstrap-icons.css" rel="stylesheet">
    <link href="lib/animate/animate.min.css" rel="stylesheet">
    <link href="lib/owlcarousel/assets/owl.carousel.min.css" rel="stylesheet">
    <link href="css/bootstrap.min.css" rel="stylesheet">
    <link href="css/style.css" rel="stylesheet">
    <!-- ... existing styles ... -->
</head>
<body>
    <!-- ... existing header and navigation ... -->
    
    <!-- Volunteer Hero Section -->
    <section class="hero">
        <div class="container">
            <h1>Volunteer With Muguga Impact</h1>
            <p>Join our community of dedicated volunteers and make a tangible difference in people's lives.</p>
            <a href="#volunteer-form" class="btn btn-primary">Become a Volunteer</a>
        </div>
    </section>

    <!-- Volunteer Opportunities from Database -->
    <section class="py-5">
        <div class="container">
            <div class="text-center mb-5">
                <h2 class="display-6">Current Volunteer Opportunities</h2>
                <p class="text-muted">Join one of our active initiatives</p>
            </div>
            <div class="volunteer-opportunities">
                <?php foreach ($opportunities as $opp): ?>
                <div class="opportunity-card">
                    <?php if (!empty($opp['image_url'])): ?>
                    <div class="card-img" style="background-image: url('<?php echo htmlspecialchars($opp['image_url']); ?>')"></div>
                    <?php endif; ?>
                    <div class="card-content">
                        <h3><?php echo htmlspecialchars($opp['title']); ?></h3>
                        <p><?php echo htmlspecialchars(substr($opp['description'], 0, 100)) . '...'; ?></p>
                        <p class="text-muted"><i class="fa fa-clock"></i> <?php echo htmlspecialchars($opp['time_commitment']); ?></p>
                        <a href="#volunteer-form" class="btn btn-primary">Apply Now</a>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
    </section>

    <!-- Volunteer Registration Form -->
    <section class="py-5" id="volunteer-form">
        <div class="container">
            <div class="volunteer-form">
                <h2 class="mb-4">Volunteer Registration</h2>
                
                <?php if (!empty($form_message)): ?>
                <div class="alert alert-<?php echo isset($form_message['success']) ? 'success' : 'danger'; ?> alert-dismissible fade show">
                    <?php echo htmlspecialchars($form_message['success'] ?? $form_message['error']); ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
                <?php endif; ?>
                
                <form method="POST" action="" novalidate>
                    <div class="form-row">
                        <div class="form-group">
                            <label for="full_name">Full Name *</label>
                            <input type="text" class="form-control" id="full_name" name="full_name" required>
                        </div>
                        <div class="form-group">
                            <label for="email">Email Address *</label>
                            <input type="email" class="form-control" id="email" name="email" required>
                        </div>
                    </div>
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label for="phone">Phone Number *</label>
                            <input type="tel" class="form-control" id="phone" name="phone" required>
                        </div>
                        <div class="form-group">
                            <label for="experience">Volunteer Experience</label>
                            <input type="text" class="form-control" id="experience" name="experience">
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <label for="availability">Availability</label>
                        <select class="form-control" id="availability" name="availability">
                            <option value="">Select availability</option>
                            <option value="weekdays">Weekdays</option>
                            <option value="weekends">Weekends</option>
                            <option value="flexible">Flexible</option>
                        </select>
                    </div>
                    
                    <button type="submit" name="volunteer_submit" class="btn btn-primary btn-lg w-100">Register as Volunteer</button>
                </form>
            </div>
        </div>
    </section>

    <!-- ... existing footer ... -->
    
    <script src="js/bootstrap.bundle.min.js"></script>
</body>
</html>
