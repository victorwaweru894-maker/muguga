<?php
require_once 'config/database.php';
require_once 'config/security.php';

// Fetch partnership data
$partnershipTypes = fetchAll("SELECT * FROM partnership_types");
$currentPartners = fetchAll("SELECT * FROM partners WHERE status = 'active'");
$partnershipBenefits = fetchAll("SELECT * FROM partnership_benefits");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>Partnership - Muguga Impact</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link href="https://fonts.googleapis.com/css2?family=Josefin+Sans:wght@600;700&family=Open+Sans&display=swap" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/7.0.0/css/all.min.css" rel="stylesheet">
    <link href="css/bootstrap.min.css" rel="stylesheet">
    <link href="css/style.css" rel="stylesheet">
</head>
<body>
    <div class="container py-5">
        <h1 class="display-6 mb-4">Partnerships</h1>
        <p class="mb-5">Join us in creating positive change through strategic partnerships and collaborations</p>

        <!-- Partnership Types -->
        <h2 class="mb-4">Partnership Opportunities</h2>
        <div class="row g-4 mb-5">
            <?php 
            foreach ($partnershipTypes as $type): 
            ?>
            <div class="col-md-6 col-lg-4">
                <div class="card">
                    <div class="card-body">
                        <i class="<?php echo htmlspecialchars($type['icon'], ENT_QUOTES, 'UTF-8'); ?> fa-3x text-primary mb-3"></i>
                        <h5 class="card-title"><?php echo htmlspecialchars($type['title'], ENT_QUOTES, 'UTF-8'); ?></h5>
                        <p class="card-text"><?php echo htmlspecialchars($type['description'], ENT_QUOTES, 'UTF-8'); ?></p>
                        <ul class="list-unstyled">
                            <?php 
                            $benefits = fetchAll("SELECT benefit FROM partnership_type_benefits WHERE type_id = ?", [$type['id']]);
                            foreach ($benefits as $benefit): 
                            ?>
                            <li><i class="fa fa-check text-success me-2"></i><?php echo htmlspecialchars($benefit['benefit'], ENT_QUOTES, 'UTF-8'); ?></li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>

        <!-- Current Partners -->
        <?php if (!empty($currentPartners)): ?>
        <h2 class="mb-4">Our Partners</h2>
        <div class="row g-3 mb-5">
            <?php 
            foreach ($currentPartners as $partner): 
            ?>
            <div class="col-md-4 col-lg-3">
                <div class="card text-center">
                    <div class="card-body d-flex align-items-center justify-content-center" style="height: 150px;">
                        <img src="<?php echo htmlspecialchars($partner['logo_url'], ENT_QUOTES, 'UTF-8'); ?>" alt="<?php echo htmlspecialchars($partner['name'], ENT_QUOTES, 'UTF-8'); ?>" class="img-fluid" style="max-height: 100px;">
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>

        <!-- Partnership Inquiry Form -->
        <h2 class="mb-4">Become a Partner</h2>
        <div class="card">
            <div class="card-body">
                <form method="POST" action="api/partnership-inquiry.php">
                    <?php echo getCSRFTokenInput(); ?>
                    <div class="row g-3">
                        <div class="col-md-6">
                            <input type="text" name="org_name" class="form-control" placeholder="Organization Name" required>
                        </div>
                        <div class="col-md-6">
                            <input type="email" name="email" class="form-control" placeholder="Contact Email" required>
                        </div>
                        <div class="col-md-6">
                            <input type="text" name="contact_person" class="form-control" placeholder="Contact Person" required>
                        </div>
                        <div class="col-md-6">
                            <input type="tel" name="phone" class="form-control" placeholder="Phone Number" required>
                        </div>
                        <div class="col-12">
                            <select name="partnership_type" class="form-select" required>
                                <option value="">Select Partnership Type</option>
                                <?php 
                                foreach ($partnershipTypes as $type): 
                                ?>
                                <option value="<?php echo htmlspecialchars($type['id'], ENT_QUOTES, 'UTF-8'); ?>">
                                    <?php echo htmlspecialchars($type['title'], ENT_QUOTES, 'UTF-8'); ?>
                                </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-12">
                            <textarea name="message" class="form-control" rows="5" placeholder="Tell us about your organization and partnership goals" required></textarea>
                        </div>
                        <div class="col-12">
                            <button type="submit" class="btn btn-primary w-100">Submit Partnership Inquiry</button>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script src="https://code.jquery.com/jquery-3.4.1.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.0.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
