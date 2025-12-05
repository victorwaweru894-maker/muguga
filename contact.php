<?php
require_once 'config/database.php';
require_once 'config/security.php';

$message = '';
$errorMessage = '';

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Rate limiting for contact form
    if (!checkRateLimit($_SERVER['REMOTE_ADDR'] . '_contact', 3, 3600)) {
        $errorMessage = 'Too many submission attempts. Please try again later.';
    } elseif (!verifyCSRFToken($_POST['csrf_token'] ?? '')) {
        $errorMessage = 'Security token validation failed.';
    } else {
        $name = sanitizeInput($_POST['name'] ?? '');
        $email = sanitizeInput($_POST['email'] ?? '');
        $subject = sanitizeInput($_POST['subject'] ?? '');
        $inquiry_type = sanitizeInput($_POST['inquiry-type'] ?? '');
        $message_text = sanitizeInput($_POST['message'] ?? '');

        // Validate inputs
        if (empty($name) || empty($email) || empty($subject) || empty($message_text)) {
            $errorMessage = 'All fields are required.';
        } elseif (!validateEmail($email)) {
            $errorMessage = 'Invalid email address.';
        } else {
            $result = executeQuery(
                "INSERT INTO contact_messages (name, email, subject, inquiry_type, message, created_at, status) 
                 VALUES (?, ?, ?, ?, ?, ?, 'new')",
                [$name, $email, $subject, $inquiry_type, $message_text, date('Y-m-d H:i:s')]
            );

            if ($result) {
                $message = 'Thank you for contacting us! We will respond to your inquiry shortly.';
            } else {
                $errorMessage = 'Failed to send message. Please try again.';
            }
        }
    }
}

$contactInfo = fetchOne("SELECT * FROM settings WHERE key_name = 'contact_info'");
$volunteerOpportunities = fetchAll("SELECT * FROM volunteer_opportunities");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>Contact Us - Muguga Impact</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link href="https://fonts.googleapis.com/css2?family=Josefin+Sans:wght@600;700&family=Open+Sans&display=swap" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/7.0.0/css/all.min.css" rel="stylesheet">
    <link href="css/bootstrap.min.css" rel="stylesheet">
    <link href="css/style.css" rel="stylesheet">
</head>
<body>
    <!-- Contact Form Start -->
    <div class="container py-5">
        <div class="row">
            <div class="col-lg-7">
                <?php if ($message): ?>
                <div class="alert alert-success"><?php echo htmlspecialchars($message, ENT_QUOTES, 'UTF-8'); ?></div>
                <?php endif; ?>
                <?php if ($errorMessage): ?>
                <div class="alert alert-danger"><?php echo htmlspecialchars($errorMessage, ENT_QUOTES, 'UTF-8'); ?></div>
                <?php endif; ?>

                <h2 class="mb-4">Send Us a Message</h2>
                <form method="POST" action="contact.php">
                    <?php echo getCSRFTokenInput(); ?>
                    <div class="row g-3">
                        <div class="col-md-6">
                            <input type="text" name="name" class="form-control" placeholder="Your Name" required>
                        </div>
                        <div class="col-md-6">
                            <input type="email" name="email" class="form-control" placeholder="Your Email" required>
                        </div>
                        <div class="col-12">
                            <input type="text" name="subject" class="form-control" placeholder="Subject" required>
                        </div>
                        <div class="col-12">
                            <select name="inquiry-type" class="form-select">
                                <option value="general">General Inquiry</option>
                                <option value="volunteer">Volunteer Opportunity</option>
                                <option value="donation">Donation Inquiry</option>
                                <option value="partnership">Partnership</option>
                            </select>
                        </div>
                        <div class="col-12">
                            <textarea name="message" class="form-control" rows="5" placeholder="Your Message" required></textarea>
                        </div>
                        <div class="col-12">
                            <button type="submit" class="btn btn-primary w-100">Send Message</button>
                        </div>
                    </div>
                </form>
            </div>
            <div class="col-lg-5">
                <h2 class="mb-4">Volunteer Opportunities</h2>
                <?php 
                foreach ($volunteerOpportunities as $opp): 
                ?>
                <div class="card mb-3">
                    <div class="card-body">
                        <h5 class="card-title"><?php echo htmlspecialchars($opp['title'], ENT_QUOTES, 'UTF-8'); ?></h5>
                        <p class="card-text"><?php echo htmlspecialchars($opp['description'], ENT_QUOTES, 'UTF-8'); ?></p>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
    <!-- Contact Form End -->

    <script src="https://code.jquery.com/jquery-3.4.1.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.0.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
