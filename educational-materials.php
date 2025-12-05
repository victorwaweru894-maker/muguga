<?php
/**
 * Educational Materials Page
 * Displays educational resources from database with filtering and pagination
 */

require_once 'config/database.php';
require_once 'config/security.php';

$security = new Security();
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$category = isset($_GET['category']) ? $security->sanitizeInput($_GET['category']) : '';
$search = isset($_GET['search']) ? $security->sanitizeInput($_GET['search']) : '';

$items_per_page = 12;
$offset = ($page - 1) * $items_per_page;

try {
    $db = getDatabase();
    
    // Build query
    $query = "SELECT * FROM educational_materials WHERE is_published = 1";
    $params = [];
    
    if (!empty($category)) {
        $query .= " AND category = ?";
        $params[] = $category;
    }
    
    if (!empty($search)) {
        $query .= " AND (title LIKE ? OR description LIKE ?)";
        $params[] = "%$search%";
        $params[] = "%$search%";
    }
    
    // Get total count
    $countQuery = "SELECT COUNT(*) as total FROM educational_materials WHERE is_published = 1";
    if (!empty($category)) {
        $countQuery .= " AND category = ?";
    }
    if (!empty($search)) {
        $countQuery .= " AND (title LIKE ? OR description LIKE ?)";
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
    $materials = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Get categories
    $catStmt = $db->prepare("SELECT DISTINCT category FROM educational_materials WHERE is_published = 1 ORDER BY category");
    $catStmt->execute();
    $categories = $catStmt->fetchAll(PDO::FETCH_COLUMN);
    
    // Track page view
    $viewStmt = $db->prepare("INSERT INTO page_statistics (page_type, page_id, user_ip, session_id) VALUES (?, ?, ?, ?)");
    $viewStmt->execute(['educational_materials', 0, $_SERVER['REMOTE_ADDR'], session_id()]);
    
} catch (Exception $e) {
    error_log("Educational Materials Error: " . $e->getMessage());
    $materials = [];
    $categories = [];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Educational Materials - Muguga Impact</title>
    <meta name="description" content="Access our comprehensive collection of educational materials, resources, and learning materials.">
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
                    <li class="nav-item"><a class="nav-link active" href="/educational-materials.php">Educational Materials</a></li>
                    <li class="nav-item"><a class="nav-link" href="/blogs-and-news.php">Blogs & News</a></li>
                    <li class="nav-item"><a class="nav-link" href="/faq.php">FAQs</a></li>
                    <li class="nav-item"><a class="nav-link" href="/download.php">Downloads</a></li>
                </ul>
            </div>
        </div>
    </nav>

    <!-- Hero Section -->
    <section class="py-5 bg-primary text-white">
        <div class="container">
            <h1>Educational Materials</h1>
            <p class="lead">Access our comprehensive collection of educational resources</p>
        </div>
    </section>

    <!-- Search & Filter Section -->
    <section class="py-4 bg-light">
        <div class="container">
            <div class="row g-3">
                <div class="col-md-6">
                    <form method="GET" class="d-flex gap-2">
                        <input type="text" name="search" class="form-control" placeholder="Search materials..." 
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

    <!-- Materials Grid -->
    <section class="py-5">
        <div class="container">
            <?php if (empty($materials)): ?>
                <div class="alert alert-info text-center">
                    <p>No educational materials found. Please try another search.</p>
                </div>
            <?php else: ?>
                <div class="row g-4">
                    <?php foreach ($materials as $material): ?>
                        <div class="col-md-6 col-lg-4">
                            <div class="card h-100 shadow-sm">
                                <?php if (!empty($material['thumbnail_url'])): ?>
                                    <img src="<?php echo htmlspecialchars($material['thumbnail_url']); ?>" 
                                         class="card-img-top" alt="<?php echo htmlspecialchars($material['title']); ?>">
                                <?php else: ?>
                                    <div class="card-img-top bg-light d-flex align-items-center justify-content-center" style="height: 200px;">
                                        <span class="text-muted">No Image</span>
                                    </div>
                                <?php endif; ?>
                                <div class="card-body">
                                    <?php if (!empty($material['category'])): ?>
                                        <span class="badge bg-success mb-2"><?php echo htmlspecialchars($material['category']); ?></span>
                                    <?php endif; ?>
                                    <h5 class="card-title"><?php echo htmlspecialchars($material['title']); ?></h5>
                                    <p class="card-text text-muted small">
                                        <?php echo substr(htmlspecialchars($material['description']), 0, 100) . '...'; ?>
                                    </p>
                                    <div class="d-flex justify-content-between align-items-center">
                                        <small class="text-muted">
                                            <?php echo date('M d, Y', strtotime($material['publish_date'])); ?>
                                        </small>
                                        <span class="badge bg-info"><?php echo $material['view_count']; ?> views</span>
                                    </div>
                                </div>
                                <div class="card-footer bg-white border-top-0">
                                    <a href="material-detail.php?id=<?php echo $material['id']; ?>" class="btn btn-sm btn-primary w-100">
                                        View Details
                                    </a>
                                    <?php if (!empty($material['file_url'])): ?>
                                        <a href="<?php echo htmlspecialchars($material['file_url']); ?>" 
                                           class="btn btn-sm btn-outline-secondary w-100 mt-2" download>
                                            Download
                                        </a>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>

                <!-- Pagination -->
                <?php if ($total_pages > 1): ?>
                    <nav aria-label="Page navigation" class="mt-5">
                        <ul class="pagination justify-content-center">
                            <?php if ($page > 1): ?>
                                <li class="page-item">
                                    <a class="page-link" href="?page=1&category=<?php echo urlencode($category); ?>&search=<?php echo urlencode($search); ?>">First</a>
                                </li>
                                <li class="page-item">
                                    <a class="page-link" href="?page=<?php echo $page - 1; ?>&category=<?php echo urlencode($category); ?>&search=<?php echo urlencode($search); ?>">Previous</a>
                                </li>
                            <?php endif; ?>
                            
                            <?php for ($i = max(1, $page - 2); $i <= min($total_pages, $page + 2); $i++): ?>
                                <li class="page-item <?php echo $i === $page ? 'active' : ''; ?>">
                                    <a class="page-link" href="?page=<?php echo $i; ?>&category=<?php echo urlencode($category); ?>&search=<?php echo urlencode($search); ?>">
                                        <?php echo $i; ?>
                                    </a>
                                </li>
                            <?php endfor; ?>
                            
                            <?php if ($page < $total_pages): ?>
                                <li class="page-item">
                                    <a class="page-link" href="?page=<?php echo $page + 1; ?>&category=<?php echo urlencode($category); ?>&search=<?php echo urlencode($search); ?>">Next</a>
                                </li>
                                <li class="page-item">
                                    <a class="page-link" href="?page=<?php echo $total_pages; ?>&category=<?php echo urlencode($category); ?>&search=<?php echo urlencode($search); ?>">Last</a>
                                </li>
                            <?php endif; ?>
                        </ul>
                    </nav>
                <?php endif; ?>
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
        // Load footer links via API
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
