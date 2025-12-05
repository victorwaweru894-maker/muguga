<?php
/**
 * Blogs and News Page
 * Displays blog posts and news articles from database with categories
 */

require_once 'config/database.php';
require_once 'config/security.php';

$security = new Security();
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$category = isset($_GET['category']) ? $security->sanitizeInput($_GET['category']) : '';
$search = isset($_GET['search']) ? $security->sanitizeInput($_GET['search']) : '';

$items_per_page = 10;
$offset = ($page - 1) * $items_per_page;

try {
    $db = getDatabase();
    
    // Build query
    $query = "SELECT * FROM blogs_and_news WHERE is_published = 1";
    $params = [];
    
    if (!empty($category)) {
        $query .= " AND category = ?";
        $params[] = $category;
    }
    
    if (!empty($search)) {
        $query .= " AND (title LIKE ? OR excerpt LIKE ?)";
        $params[] = "%$search%";
        $params[] = "%$search%";
    }
    
    // Get total count
    $countQuery = "SELECT COUNT(*) as total FROM blogs_and_news WHERE is_published = 1";
    if (!empty($category)) {
        $countQuery .= " AND category = ?";
    }
    if (!empty($search)) {
        $countQuery .= " AND (title LIKE ? OR excerpt LIKE ?)";
    }
    
    $stmt = $db->prepare($countQuery);
    $stmt->execute($params);
    $total_items = $stmt->fetch(PDO::FETCH_ASSOC)['total'];
    $total_pages = ceil($total_items / $items_per_page);
    
    // Get paginated results
    $query .= " ORDER BY is_featured DESC, publish_date DESC LIMIT ? OFFSET ?";
    $params[] = $items_per_page;
    $params[] = $offset;
    
    $stmt = $db->prepare($query);
    $stmt->execute($params);
    $posts = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Get categories
    $catStmt = $db->prepare("SELECT DISTINCT category FROM blogs_and_news WHERE is_published = 1 ORDER BY category");
    $catStmt->execute();
    $categories = $catStmt->fetchAll(PDO::FETCH_COLUMN);
    
    // Track page view
    $viewStmt = $db->prepare("INSERT INTO page_statistics (page_type, page_id, user_ip, session_id) VALUES (?, ?, ?, ?)");
    $viewStmt->execute(['blogs_and_news', 0, $_SERVER['REMOTE_ADDR'], session_id()]);
    
} catch (Exception $e) {
    error_log("Blogs and News Error: " . $e->getMessage());
    $posts = [];
    $categories = [];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Blogs & News - Muguga Impact</title>
    <meta name="description" content="Stay updated with latest news and blog posts from Muguga Impact.">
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
                    <li class="nav-item"><a class="nav-link active" href="/blogs-and-news.php">Blogs & News</a></li>
                    <li class="nav-item"><a class="nav-link" href="/faq.php">FAQs</a></li>
                    <li class="nav-item"><a class="nav-link" href="/download.php">Downloads</a></li>
                </ul>
            </div>
        </div>
    </nav>

    <!-- Hero Section -->
    <section class="py-5 bg-primary text-white">
        <div class="container">
            <h1>Blogs & News</h1>
            <p class="lead">Latest updates and insights from Muguga Impact</p>
        </div>
    </section>

    <!-- Search & Filter Section -->
    <section class="py-4 bg-light">
        <div class="container">
            <div class="row g-3">
                <div class="col-md-6">
                    <form method="GET" class="d-flex gap-2">
                        <input type="text" name="search" class="form-control" placeholder="Search blogs..." 
                               value="<?php echo htmlspecialchars($search); ?>">
                        <button type="submit" class="btn btn-primary">Search</button>
                    </form>
                </div>
                <div class="col-md-6">
                    <form method="GET" class="d-flex gap-2">
                        <select name="category" class="form-select" onchange="this.form.submit()">
                            <option value="">All Categories</option>
                            <?php foreach ($categories as $cat): ?>
                                <option value="<?php echo htmlspecialchars($cat); ?>" 
                                    <?php echo $category === $cat ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($cat); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </form>
                </div>
            </div>
        </div>
    </section>

    <!-- Blog Posts -->
    <section class="py-5">
        <div class="container">
            <?php if (empty($posts)): ?>
                <div class="alert alert-info text-center">
                    <p>No blog posts found. Please try another search.</p>
                </div>
            <?php else: ?>
                <div class="row">
                    <div class="col-lg-8">
                        <?php foreach ($posts as $post): ?>
                            <article class="card mb-4 shadow-sm">
                                <?php if (!empty($post['featured_image_url'])): ?>
                                    <img src="<?php echo htmlspecialchars($post['featured_image_url']); ?>" 
                                         class="card-img-top" alt="<?php echo htmlspecialchars($post['title']); ?>" style="max-height: 300px; object-fit: cover;">
                                <?php endif; ?>
                                <div class="card-body">
                                    <div class="d-flex gap-2 mb-2">
                                        <?php if (!empty($post['category'])): ?>
                                            <span class="badge bg-primary"><?php echo htmlspecialchars($post['category']); ?></span>
                                        <?php endif; ?>
                                        <?php if ($post['is_featured']): ?>
                                            <span class="badge bg-warning">Featured</span>
                                        <?php endif; ?>
                                    </div>
                                    <h3 class="card-title">
                                        <a href="blog-detail.php?id=<?php echo $post['id']; ?>" class="text-decoration-none">
                                            <?php echo htmlspecialchars($post['title']); ?>
                                        </a>
                                    </h3>
                                    <p class="text-muted small mb-3">
                                        By <strong><?php echo htmlspecialchars($post['author_name']); ?></strong> 
                                        on <?php echo date('M d, Y', strtotime($post['publish_date'])); ?>
                                    </p>
                                    <p class="card-text">
                                        <?php echo htmlspecialchars($post['excerpt']); ?>
                                    </p>
                                    <div class="d-flex justify-content-between align-items-center">
                                        <a href="blog-detail.php?id=<?php echo $post['id']; ?>" class="btn btn-sm btn-primary">
                                            Read More
                                        </a>
                                        <span class="text-muted small">
                                            <?php echo $post['view_count']; ?> views | <?php echo $post['comment_count']; ?> comments
                                        </span>
                                    </div>
                                </div>
                            </article>
                        <?php endforeach; ?>

                        <!-- Pagination -->
                        <?php if ($total_pages > 1): ?>
                            <nav aria-label="Page navigation">
                                <ul class="pagination justify-content-center">
                                    <?php if ($page > 1): ?>
                                        <li class="page-item">
                                            <a class="page-link" href="?page=<?php echo $page - 1; ?>&category=<?php echo urlencode($category); ?>">Previous</a>
                                        </li>
                                    <?php endif; ?>
                                    
                                    <?php for ($i = max(1, $page - 2); $i <= min($total_pages, $page + 2); $i++): ?>
                                        <li class="page-item <?php echo $i === $page ? 'active' : ''; ?>">
                                            <a class="page-link" href="?page=<?php echo $i; ?>&category=<?php echo urlencode($category); ?>">
                                                <?php echo $i; ?>
                                            </a>
                                        </li>
                                    <?php endfor; ?>
                                    
                                    <?php if ($page < $total_pages): ?>
                                        <li class="page-item">
                                            <a class="page-link" href="?page=<?php echo $page + 1; ?>&category=<?php echo urlencode($category); ?>">Next</a>
                                        </li>
                                    <?php endif; ?>
                                </ul>
                            </nav>
                        <?php endif; ?>
                    </div>

                    <!-- Sidebar -->
                    <div class="col-lg-4">
                        <div class="card mb-4">
                            <div class="card-header bg-primary text-white">
                                <h5 class="mb-0">Featured Articles</h5>
                            </div>
                            <div class="list-group list-group-flush" id="featured-posts">
                                <!-- Populated via API -->
                            </div>
                        </div>

                        <div class="card">
                            <div class="card-header bg-primary text-white">
                                <h5 class="mb-0">Popular Tags</h5>
                            </div>
                            <div class="card-body" id="popular-tags">
                                <!-- Populated via API -->
                            </div>
                        </div>
                    </div>
                </div>
            <?php endif; ?>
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
