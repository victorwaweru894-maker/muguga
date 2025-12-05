<?php
/**
 * FAQ Page
 * Displays frequently asked questions from database with categories
 */

require_once 'config/database.php';
require_once 'config/security.php';

$security = new Security();
$category = isset($_GET['category']) ? $security->sanitizeInput($_GET['category']) : '';

try {
    $db = getDatabase();
    
    // Build query
    $query = "SELECT * FROM faqs WHERE is_published = 1";
    $params = [];
    
    if (!empty($category)) {
        $query .= " AND category = ?";
        $params[] = $category;
    }
    
    $query .= " ORDER BY display_order ASC, id ASC";
    
    $stmt = $db->prepare($query);
    $stmt->execute($params);
    $faqs = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Get categories
    $catStmt = $db->prepare("SELECT DISTINCT category FROM faqs WHERE is_published = 1 ORDER BY category");
    $catStmt->execute();
    $categories = $catStmt->fetchAll(PDO::FETCH_COLUMN);
    
    // Track page view
    $viewStmt = $db->prepare("INSERT INTO page_statistics (page_type, page_id, user_ip, session_id) VALUES (?, ?, ?, ?)");
    $viewStmt->execute(['faqs', 0, $_SERVER['REMOTE_ADDR'], session_id()]);
    
} catch (Exception $e) {
    error_log("FAQ Error: " . $e->getMessage());
    $faqs = [];
    $categories = [];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>FAQs - Muguga Impact</title>
    <meta name="description" content="Frequently asked questions about Muguga Impact programs and services.">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="assets/css/style.css" rel="stylesheet">
</head>
<body>
    <!-- Navigation -->
    <nav class="navbar navbar-expand-lg navbar-dark bg-dark">
        <div class="container">
            <a class="navbar-brand" href="/">Muguga Impact</a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav ms-auto">
                    <li class="nav-item"><a class="nav-link" href="/">Home</a></li>
                    <li class="nav-item"><a class="nav-link" href="/educational-materials.php">Educational Materials</a></li>
                    <li class="nav-item"><a class="nav-link" href="/blogs-and-news.php">Blogs & News</a></li>
                    <li class="nav-item"><a class="nav-link active" href="/faq.php">FAQs</a></li>
                    <li class="nav-item"><a class="nav-link" href="/download.php">Downloads</a></li>
                </ul>
            </div>
        </div>
    </nav>

    <!-- Hero Section -->
    <section class="py-5 bg-primary text-white">
        <div class="container">
            <h1>Frequently Asked Questions</h1>
            <p class="lead">Find answers to common questions about our programs and services</p>
        </div>
    </section>

    <!-- Category Filter -->
    <section class="py-4 bg-light">
        <div class="container">
            <div class="btn-group" role="group">
                <a href="?" class="btn btn-outline-primary <?php echo empty($category) ? 'active' : ''; ?>">All Categories</a>
                <?php foreach ($categories as $cat): ?>
                    <a href="?category=<?php echo urlencode($cat); ?>" 
                       class="btn btn-outline-primary <?php echo $category === $cat ? 'active' : ''; ?>">
                        <?php echo htmlspecialchars($cat); ?>
                    </a>
                <?php endforeach; ?>
            </div>
        </div>
    </section>

    <!-- FAQs Section -->
    <section class="py-5">
        <div class="container">
            <div class="row">
                <div class="col-lg-8 offset-lg-2">
                    <?php if (empty($faqs)): ?>
                        <div class="alert alert-info text-center">
                            <p>No FAQs found in this category.</p>
                        </div>
                    <?php else: ?>
                        <div class="accordion" id="faqAccordion">
                            <?php foreach ($faqs as $index => $faq): ?>
                                <div class="accordion-item">
                                    <h2 class="accordion-header">
                                        <button class="accordion-button <?php echo $index > 0 ? 'collapsed' : ''; ?>" 
                                                type="button" data-bs-toggle="collapse" 
                                                data-bs-target="#faq<?php echo $faq['id']; ?>">
                                            <?php echo htmlspecialchars($faq['question']); ?>
                                        </button>
                                    </h2>
                                    <div id="faq<?php echo $faq['id']; ?>" 
                                         class="accordion-collapse collapse <?php echo $index === 0 ? 'show' : ''; ?>" 
                                         data-bs-parent="#faqAccordion">
                                        <div class="accordion-body">
                                            <p><?php echo nl2br(htmlspecialchars($faq['answer'])); ?></p>
                                            <div class="mt-3 pt-3 border-top">
                                                <small class="text-muted">
                                                    Was this helpful? 
                                                    <button class="btn btn-sm btn-link" onclick="markHelpful(<?php echo $faq['id']; ?>, 1)">Yes</button>
                                                    <button class="btn btn-sm btn-link" onclick="markHelpful(<?php echo $faq['id']; ?>, 0)">No</button>
                                                </small>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </section>

    <!-- Contact Section -->
    <section class="py-5 bg-light">
        <div class="container">
            <div class="row text-center">
                <div class="col-lg-8 offset-lg-2">
                    <h2>Didn't find what you're looking for?</h2>
                    <p class="lead mb-4">Contact our support team for more assistance</p>
                    <a href="/contact.php" class="btn btn-primary btn-lg">Contact Us</a>
                </div>
            </div>
        </div>
    </section>

    <!-- Footer -->
    <footer class="bg-dark text-white py-5 mt-5">
        <div class="container">
            <div class="row g-4">
                <div class="col-md-3">
                    <h5>Quick Links</h5>
                    <ul class="list-unstyled">
                        <li><a href="/" class="text-decoration-none text-light">Home</a></li>
                        <li><a href="/about.php" class="text-decoration-none text-light">About</a></li>
                        <li><a href="/contact.php" class="text-decoration-none text-light">Contact</a></li>
                    </ul>
                </div>
                <div class="col-md-3">
                    <h5>Resources</h5>
                    <ul class="list-unstyled" id="footer-resources">
                        <!-- Populated via API -->
                    </ul>
                </div>
                <div class="col-md-3">
                    <h5>Support</h5>
                    <ul class="list-unstyled" id="footer-support">
                        <!-- Populated via API -->
                    </ul>
                </div>
                <div class="col-md-3">
                    <h5>Contact</h5>
                    <p>Email: info@mugugaimpact.org</p>
                    <p>Phone: +254 700 000 000</p>
                </div>
            </div>
            <hr class="border-secondary">
            <div class="text-center">
                <p>&copy; 2025 Muguga Impact. All rights reserved.</p>
            </div>
        </div>
    </footer>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        function markHelpful(faqId, helpful) {
            fetch('api/faq-feedback.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ faq_id: faqId, helpful: helpful })
            }).then(r => r.json())
              .then(data => alert(data.message))
              .catch(e => console.error(e));
        }

        fetch('api/footer-links.php')
            .then(r => r.json())
            .then(data => {
                const resourcesSection = document.getElementById('footer-resources');
                const supportSection = document.getElementById('footer-support');
                
                data.forEach(link => {
                    const li = document.createElement('li');
                    const target = link.target_blank ? '_blank' : '_self';
                    li.innerHTML = `<a href="${link.link_url}" target="${target}" class="text-decoration-none text-light">${link.link_title}</a>`;
                    
                    if (link.section_name === 'Resources') {
                        resourcesSection.appendChild(li);
                    } else if (link.section_name === 'Support') {
                        supportSection.appendChild(li);
                    }
                });
            });
    </script>
</body>
</html>
