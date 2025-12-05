<?php
require_once 'config/database.php';
require_once 'config/security.php';

// Fetch annual reports from database
$reports = fetchAll("SELECT * FROM annual_reports ORDER BY report_year DESC");
$latestReport = fetchOne("SELECT * FROM annual_reports ORDER BY report_year DESC LIMIT 1");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>Annual Reports - Muguga Impact</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link href="https://fonts.googleapis.com/css2?family=Josefin+Sans:wght@600;700&family=Open+Sans&display=swap" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/7.0.0/css/all.min.css" rel="stylesheet">
    <link href="css/bootstrap.min.css" rel="stylesheet">
    <link href="css/style.css" rel="stylesheet">
</head>
<body>
    <div class="container py-5">
        <h1 class="display-6 mb-4">Annual Reports</h1>
        <p class="mb-5">Transparent reporting on our impact, finances, and community development initiatives</p>

        <!-- Latest Report -->
        <?php if ($latestReport): ?>
        <div class="card mb-5">
            <div class="card-header bg-primary text-white">
                <h3><?php echo htmlspecialchars($latestReport['report_year'], ENT_QUOTES, 'UTF-8'); ?> Annual Report</h3>
            </div>
            <div class="card-body">
                <h5 class="card-title">Executive Summary</h5>
                <p><?php echo nl2br(htmlspecialchars($latestReport['summary'], ENT_QUOTES, 'UTF-8')); ?></p>
                
                <!-- Display financial metrics with secure data formatting -->
                <div class="row g-3 mt-4">
                    <div class="col-md-3">
                        <div class="card text-center">
                            <div class="card-body">
                                <p class="card-text">Total Funding</p>
                                <h4>KSH <?php echo htmlspecialchars(number_format($latestReport['total_funding'], 0), ENT_QUOTES, 'UTF-8'); ?></h4>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="card text-center">
                            <div class="card-body">
                                <p class="card-text">Program Allocation</p>
                                <h4><?php echo htmlspecialchars($latestReport['program_percentage'], ENT_QUOTES, 'UTF-8'); ?>%</h4>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="card text-center">
                            <div class="card-body">
                                <p class="card-text">People Served</p>
                                <h4><?php echo htmlspecialchars(number_format($latestReport['people_served'], 0), ENT_QUOTES, 'UTF-8'); ?></h4>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="card text-center">
                            <div class="card-body">
                                <p class="card-text">Projects Completed</p>
                                <h4><?php echo htmlspecialchars($latestReport['projects_completed'], ENT_QUOTES, 'UTF-8'); ?></h4>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="mt-4">
                    <a href="<?php echo htmlspecialchars($latestReport['pdf_url'], ENT_QUOTES, 'UTF-8'); ?>" class="btn btn-primary">Download Full Report (PDF)</a>
                </div>
            </div>
        </div>
        <?php endif; ?>

        <!-- All Reports -->
        <h3 class="mb-4">All Reports</h3>
        <div class="row g-3">
            <?php 
            foreach ($reports as $report): 
            ?>
            <div class="col-md-6 col-lg-4">
                <div class="card h-100">
                    <div class="card-header bg-secondary text-white">
                        <h5 class="mb-0"><?php echo htmlspecialchars($report['report_year'], ENT_QUOTES, 'UTF-8'); ?></h5>
                    </div>
                    <div class="card-body">
                        <p class="card-text"><?php echo htmlspecialchars(substr($report['summary'], 0, 100) . '...', ENT_QUOTES, 'UTF-8'); ?></p>
                        <ul class="list-unstyled">
                            <li><strong>Total Funding:</strong> KSH <?php echo htmlspecialchars(number_format($report['total_funding'], 0), ENT_QUOTES, 'UTF-8'); ?></li>
                            <li><strong>People Served:</strong> <?php echo htmlspecialchars(number_format($report['people_served'], 0), ENT_QUOTES, 'UTF-8'); ?></li>
                            <li><strong>Projects:</strong> <?php echo htmlspecialchars($report['projects_completed'], ENT_QUOTES, 'UTF-8'); ?></li>
                        </ul>
                    </div>
                    <div class="card-footer">
                        <a href="<?php echo htmlspecialchars($report['pdf_url'], ENT_QUOTES, 'UTF-8'); ?>" class="btn btn-primary btn-sm w-100">Download</a>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
    </div>

    <script src="https://code.jquery.com/jquery-3.4.1.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.0.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
