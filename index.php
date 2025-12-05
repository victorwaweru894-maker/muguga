<?php
require_once 'config/database.php';
require_once 'config/security.php';

// Fetch homepage content from database
$programs = fetchAll("SELECT * FROM programs LIMIT 4");
$stats = fetchAll("SELECT * FROM statistics");
$testimonials = fetchAll("SELECT * FROM testimonials LIMIT 3");

// Get top donation causes
$donations = fetchAll("SELECT * FROM donation_causes LIMIT 3");
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="utf-8">
    <title>Muguga Impact - Community Development Initiative</title>
    <meta content="width=device-width, initial-scale=1.0" name="viewport">
    <meta content="Muguga Impact, community development, environmental cleanliness, elderly care, youth empowerment" name="keywords">
    <meta content="Muguga Impact is a community initiative dedicated to environmental cleanliness, elderly support, youth empowerment, and sustainable community development." name="description">

    <!-- Favicon -->
    <link href="img/favicon.ico" rel="icon">

    <!-- Google Web Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Josefin+Sans:wght@600;700&family=Open+Sans&display=swap" rel="stylesheet">

    <!-- Icon Font Stylesheet -->
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/7.0.0/css/all.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.4.1/font/bootstrap-icons.css" rel="stylesheet">

    <!-- Libraries Stylesheet -->
    <link href="lib/animate/animate.min.css" rel="stylesheet">
    <link href="lib/owlcarousel/assets/owl.carousel.min.css" rel="stylesheet">

    <!-- Customized Bootstrap Stylesheet -->
    <link href="css/bootstrap.min.css" rel="stylesheet">

    <!-- Template Stylesheet -->
    <link href="css/style.css" rel="stylesheet">
</head>

<body>
    <!-- Spinner Start -->
    <div id="spinner" class="show bg-white position-fixed translate-middle w-100 vh-100 top-50 start-50 d-flex align-items-center justify-content-center">
        <div class="spinner-border text-primary" role="status" style="width: 3rem; height: 3rem;"></div>
    </div>
    <!-- Spinner End -->

    <!-- Topbar Start -->
    <div class="container-fluid bg-secondary top-bar wow fadeIn" data-wow-delay="0.1s">
        <div class="row align-items-center h-100">
            <div class="col-lg-4 text-center text-lg-start">
                <a href="index.php">
                    <h1 class="display-5 text-primary m-0">Muguga Impact</h1>
                </a>
            </div>
            <div class="col-lg-8 d-none d-lg-block">
                <div class="row">
                    <div class="col-lg-4">
                        <div class="d-flex justify-content-end">
                            <div class="flex-shrink-0 btn-square bg-primary">
                                <i class="fa fa-phone-alt text-dark"></i>
                            </div>
                            <div class="ms-2">
                                <h6 class="text-primary mb-0">Call Us</h6>
                                <span class="text-white"><?php echo htmlspecialchars(fetchOne("SELECT value FROM settings WHERE key_name = 'phone'")['value'] ?? '+254 712 345 678', ENT_QUOTES, 'UTF-8'); ?></span>
                            </div>
                        </div>
                    </div>
                    <div class="col-lg-4">
                        <div class="d-flex justify-content-end">
                            <div class="flex-shrink-0 btn-square bg-primary">
                                <i class="fa fa-envelope-open text-dark"></i>
                            </div>
                            <div class="ms-2">
                                <h6 class="text-primary mb-0">Mail Us</h6>
                                <span class="text-white"><?php echo htmlspecialchars(fetchOne("SELECT value FROM settings WHERE key_name = 'email'")['value'] ?? 'info@mugugaimpact.org', ENT_QUOTES, 'UTF-8'); ?></span>
                            </div>
                        </div>
                    </div>
                    <div class="col-lg-4">
                        <div class="d-flex justify-content-end">
                            <div class="flex-shrink-0 btn-square bg-primary">
                                <i class="fa fa-map-marker-alt text-dark"></i>
                            </div>
                            <div class="ms-2">
                                <h6 class="text-primary mb-0">Address</h6>
                                <span class="text-white"><?php echo htmlspecialchars(fetchOne("SELECT value FROM settings WHERE key_name = 'address'")['value'] ?? 'Muguga, Kiambu County, Kenya', ENT_QUOTES, 'UTF-8'); ?></span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <!-- Topbar End -->

    <!-- Navbar Start -->
    <div class="container-fluid bg-secondary px-0 wow fadeIn" data-wow-delay="0.1s">
        <div class="nav-bar">
            <nav class="navbar navbar-expand-lg bg-primary navbar-dark px-4 py-lg-0">
                <h4 class="d-lg-none m-0">Menu</h4>
                <button type="button" class="navbar-toggler me-0" data-bs-toggle="collapse" data-bs-target="#navbarCollapse">
                    <span class="navbar-toggler-icon"></span>
                </button>
                <div class="collapse navbar-collapse" id="navbarCollapse">
                    <div class="navbar-nav me-auto">
                        <a href="index.php" class="nav-item nav-link active">Home</a>
                        <a href="about.php" class="nav-item nav-link">About</a>
                        <a href="programs.php" class="nav-item nav-link">Programs</a>
                        <div class="nav-item dropdown">
                            <a href="#" class="nav-link dropdown-toggle" data-bs-toggle="dropdown">Get Involved</a>
                            <div class="dropdown-menu bg-light m-0">
                                <a href="volunteer.php" class="dropdown-item">Volunteer</a>
                                <a href="donation.php" class="dropdown-item">Donate</a>
                                <a href="partnership.php" class="dropdown-item">Partnership</a>
                                <a href="events.php" class="dropdown-item">Events</a>
                                <a href="membership.php" class="dropdown-item">Membership</a>
                            </div>
                        </div>
                        <div class="nav-item dropdown">
                            <a href="#" class="nav-link dropdown-toggle" data-bs-toggle="dropdown">Our Impact</a>
                            <div class="dropdown-menu bg-light m-0">
                                <a href="success-stories.php" class="dropdown-item">Success Stories</a>
                                <a href="annual-reports.php" class="dropdown-item">Annual Reports</a>
                                <a href="gallery.php" class="dropdown-item">Gallery</a>
                                <a href="testimonials.php" class="dropdown-item">Testimonials</a>
                            </div>
                        </div>
                        <div class="nav-item dropdown">
                            <a href="#" class="nav-link dropdown-toggle" data-bs-toggle="dropdown">Resources</a>
                            <div class="dropdown-menu bg-light m-0">
                                <a href="blog.php" class="dropdown-item">Blog & News</a>
                                <a href="educational-materials.php" class="dropdown-item">Educational Materials</a>
                                <a href="faq.php" class="dropdown-item">FAQ</a>
                                <a href="downloads.php" class="dropdown-item">Downloads</a>
                            </div>
                        </div>
                        <a href="contact.php" class="nav-item nav-link">Contact</a>
                    </div>
                    <div class="d-none d-lg-flex ms-auto">
                        <a class="btn btn-square btn-dark ms-2" href=""><i class="fab fa-twitter"></i></a>
                        <a class="btn btn-square btn-dark ms-2" href=""><i class="fab fa-facebook-f"></i></a>
                        <a class="btn btn-square btn-dark ms-2" href=""><i class="fab fa-youtube"></i></a>
                        <a class="btn btn-square btn-dark ms-2" href=""><i class="fab fa-instagram"></i></a>
                    </div>
                </div>
            </nav>
        </div>
    </div>
    <!-- Navbar End -->

    <!-- Community Impact Stats Start -->
    <div class="container-fluid py-5">
        <div class="container">
            <div class="text-center mx-auto wow fadeIn" data-wow-delay="0.1s" style="max-width: 700px;">
                <p class="section-title bg-white text-center text-primary px-3">Our Impact</p>
                <h1 class="display-6 mb-4">Making a Difference in Muguga</h1>
            </div>
            <div class="row g-4">
                <?php 
                foreach ($stats as $stat): 
                ?>
                <div class="col-md-6 col-lg-3 wow fadeIn" data-wow-delay="0.1s">
                    <div class="community-stats">
                        <i class="<?php echo htmlspecialchars($stat['icon'], ENT_QUOTES, 'UTF-8'); ?> fa-3x text-primary mb-3"></i>
                        <h1 class="display-5 mb-0" data-toggle="counter-up"><?php echo htmlspecialchars($stat['value'], ENT_QUOTES, 'UTF-8'); ?></h1>
                        <span class="fs-5"><?php echo htmlspecialchars($stat['label'], ENT_QUOTES, 'UTF-8'); ?></span>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
    <!-- Community Impact Stats End -->

    <!-- Programs Start -->
    <div class="container-fluid py-5">
        <div class="container">
            <div class="text-center mx-auto wow fadeIn" data-wow-delay="0.1s" style="max-width: 500px;">
                <p class="section-title bg-white text-center text-primary px-3">Our Programs</p>
                <h1 class="display-6 mb-4">Community Initiatives Making a Difference</h1>
            </div>
            <div class="row g-4">
                <?php 
                foreach ($programs as $program): 
                ?>
                <div class="col-md-6 col-lg-4 wow fadeIn" data-wow-delay="0.1s">
                    <div class="activity-card">
                        <div class="position-relative">
                            <img class="img-fluid w-100" src="<?php echo htmlspecialchars($program['image_url'], ENT_QUOTES, 'UTF-8'); ?>" alt="<?php echo htmlspecialchars($program['title'], ENT_QUOTES, 'UTF-8'); ?>">
                            <div class="program-badge"><?php echo htmlspecialchars($program['category'], ENT_QUOTES, 'UTF-8'); ?></div>
                        </div>
                        <div class="p-4">
                            <h4 class="mb-3"><?php echo htmlspecialchars($program['title'], ENT_QUOTES, 'UTF-8'); ?></h4>
                            <p><?php echo htmlspecialchars(substr($program['description'], 0, 100) . '...', ENT_QUOTES, 'UTF-8'); ?></p>
                            <a href="program-details.php?id=<?php echo urlencode($program['id']); ?>" class="btn btn-primary mt-3">Learn More</a>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
    <!-- Programs End -->

    <!-- Newsletter Start -->
    <div class="container-fluid bg-primary py-5 mt-5 wow fadeIn" data-wow-delay="0.1s">
        <div class="container">
            <div class="row justify-content-center">
                <div class="col-lg-7 text-center wow fadeIn" data-wow-delay="0.5s">
                    <h1 class="display-6 mb-4">Subscribe the Newsletter</h1>
                    <form method="POST" action="api/subscribe.php" class="d-flex">
                        <input type="email" class="form-control border-0 w-100 ps-4 pe-5" name="email" placeholder="Enter Your Email" required>
                        <button type="submit" class="btn btn-lg-square shadow-none position-absolute top-0 end-0 mt-2 me-2"><i class="fa fa-paper-plane text-primary fs-4"></i></button>
                    </form>
                    <p class="mb-0">Don't worry, we won't spam you with emails.</p>
                </div>
            </div>
        </div>
    </div>
    <!-- Newsletter End -->

    <!-- Footer Start -->
    <div class="container-fluid footer py-5 wow fadeIn" data-wow-delay="0.1s">
        <div class="container">
            <div class="row g-5 py-5">
                <div class="col-lg-3 col-md-6">
                    <h4 class="text-light mb-4">Our Office</h4>
                    <p class="mb-2"><i class="fa fa-map-marker-alt me-3"></i><?php echo htmlspecialchars(fetchOne("SELECT value FROM settings WHERE key_name = 'address'")['value'] ?? '123 Street, New York, USA', ENT_QUOTES, 'UTF-8'); ?></p>
                    <p class="mb-2"><i class="fa fa-phone-alt me-3"></i><?php echo htmlspecialchars(fetchOne("SELECT value FROM settings WHERE key_name = 'phone'")['value'] ?? '+012 345 67890', ENT_QUOTES, 'UTF-8'); ?></p>
                    <p class="mb-2"><i class="fa fa-envelope me-3"></i><?php echo htmlspecialchars(fetchOne("SELECT value FROM settings WHERE key_name = 'email'")['value'] ?? 'info@example.com', ENT_QUOTES, 'UTF-8'); ?></p>
                </div>
                <div class="col-lg-3 col-md-6">
                    <h4 class="text-light mb-4">Quick Links</h4>
                    <a class="btn btn-link" href="about.php">About Us</a>
                    <a class="btn btn-link" href="contact.php">Contact Us</a>
                    <a class="btn btn-link" href="programs.php">Our Services</a>
                    <a class="btn btn-link" href="#">Terms & Condition</a>
                    <a class="btn btn-link" href="#">Support</a>
                </div>
                <div class="col-lg-3 col-md-6">
                    <h4 class="text-light mb-4">Business Hours</h4>
                    <p class="mb-1">Monday - Friday</p>
                    <h6 class="text-light">09:00 am - 07:00 pm</h6>
                    <p class="mb-1">Saturday</p>
                    <h6 class="text-light">09:00 am - 12:00 pm</h6>
                    <p class="mb-1">Sunday</p>
                    <h6 class="text-light">Closed</h6>
                </div>
                <div class="col-lg-3 col-md-6">
                    <h4 class="text-light mb-4">Gallery</h4>
                    <div class="row g-2">
                        <?php 
                        $gallery = fetchAll("SELECT image_url FROM gallery LIMIT 6");
                        foreach ($gallery as $item):
                        ?>
                        <div class="col-4">
                            <img class="img-fluid w-100" src="<?php echo htmlspecialchars($item['image_url'], ENT_QUOTES, 'UTF-8'); ?>" alt="Gallery">
                        </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
            <div class="copyright pt-5">
                <div class="row">
                    <div class="col-md-6 text-center text-md-start mb-3 mb-md-0">
                        &copy; <a class="fw-semi-bold" href="#">Muguga Impact</a>, All Right Reserved.
                    </div>
                    <div class="col-md-6 text-center text-md-end">
                        Designed By <a class="fw-semi-bold" href="#">Muguga Development Team</a>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <!-- Footer End -->

    <!-- Back to Top -->
    <a href="#" class="btn btn-lg btn-primary btn-lg-square back-to-top"><i class="bi bi-arrow-up"></i></a>

    <!-- JavaScript Libraries -->
    <script src="https://code.jquery.com/jquery-3.4.1.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.0.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="lib/wow/wow.min.js"></script>
    <script src="lib/easing/easing.min.js"></script>
    <script src="lib/waypoints/waypoints.min.js"></script>
    <script src="lib/owlcarousel/owl.carousel.min.js"></script>
    <script src="lib/counterup/counterup.min.js"></script>

    <!-- Template Javascript -->
    <script src="js/main.js"></script>
</body>

</html>
