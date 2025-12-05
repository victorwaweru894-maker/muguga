<?php
require_once 'config/database.php';
require_once 'config/security.php';

// Fetch events by category filter
$eventCategory = sanitizeInput($_GET['category'] ?? 'all');
$validEventCategories = ['all', 'cleanup', 'workshop', 'social', 'fundraising', 'youth', 'elderly'];

if (!in_array($eventCategory, $validEventCategories)) {
    $eventCategory = 'all';
}

if ($eventCategory === 'all') {
    $events = fetchAll("SELECT * FROM events WHERE event_date >= NOW() ORDER BY event_date ASC LIMIT 20");
} else {
    $events = fetchAll("SELECT * FROM events WHERE event_date >= NOW() AND category = ? ORDER BY event_date ASC LIMIT 20", [$eventCategory]);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>Events - Muguga Impact</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link href="https://fonts.googleapis.com/css2?family=Josefin+Sans:wght@600;700&family=Open+Sans&display=swap" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/7.0.0/css/all.min.css" rel="stylesheet">
    <link href="css/bootstrap.min.css" rel="stylesheet">
    <link href="css/style.css" rel="stylesheet">
</head>
<body>
    <div class="container py-5">
        <h1 class="display-6 mb-4">Community Events</h1>
        <p class="mb-5">Join us in making Muguga a better place through our diverse community events</p>

        <!-- Event Filter -->
        <div class="card mb-4">
            <div class="card-body">
                <h5 class="card-title">Filter Events</h5>
                <a href="events.php?category=all" class="btn btn-<?php echo $eventCategory === 'all' ? 'primary' : 'outline-primary'; ?> me-2 mb-2">All Events</a>
                <a href="events.php?category=cleanup" class="btn btn-<?php echo $eventCategory === 'cleanup' ? 'primary' : 'outline-primary'; ?> me-2 mb-2">Cleanup</a>
                <a href="events.php?category=workshop" class="btn btn-<?php echo $eventCategory === 'workshop' ? 'primary' : 'outline-primary'; ?> me-2 mb-2">Workshops</a>
                <a href="events.php?category=social" class="btn btn-<?php echo $eventCategory === 'social' ? 'primary' : 'outline-primary'; ?> me-2 mb-2">Social</a>
                <a href="events.php?category=fundraising" class="btn btn-<?php echo $eventCategory === 'fundraising' ? 'primary' : 'outline-primary'; ?> me-2 mb-2">Fundraising</a>
                <a href="events.php?category=youth" class="btn btn-<?php echo $eventCategory === 'youth' ? 'primary' : 'outline-primary'; ?> me-2 mb-2">Youth</a>
                <a href="events.php?category=elderly" class="btn btn-<?php echo $eventCategory === 'elderly' ? 'primary' : 'outline-primary'; ?> mb-2">Elderly</a>
            </div>
        </div>

        <!-- Events List -->
        <div class="row g-4">
            <?php 
            foreach ($events as $event): 
                $eventDate = new DateTime($event['event_date']);
                $now = new DateTime();
                $interval = $now->diff($eventDate);
            ?>
            <div class="col-md-6 col-lg-4">
                <div class="card h-100">
                    <div class="position-relative">
                        <img src="<?php echo htmlspecialchars($event['image_url'], ENT_QUOTES, 'UTF-8'); ?>" class="card-img-top" alt="<?php echo htmlspecialchars($event['title'], ENT_QUOTES, 'UTF-8'); ?>">
                        <div class="badge bg-primary position-absolute top-0 start-0 m-2">
                            <?php 
                            echo htmlspecialchars($eventDate->format('d M'), ENT_QUOTES, 'UTF-8');
                            ?>
                        </div>
                        <div class="badge bg-success position-absolute top-0 end-0 m-2">
                            <?php echo htmlspecialchars($event['category'], ENT_QUOTES, 'UTF-8'); ?>
                        </div>
                    </div>
                    <div class="card-body">
                        <span class="badge bg-warning mb-2">
                            <?php 
                            echo htmlspecialchars($interval->format('%a days away'), ENT_QUOTES, 'UTF-8');
                            ?>
                        </span>
                        <h5 class="card-title"><?php echo htmlspecialchars($event['title'], ENT_QUOTES, 'UTF-8'); ?></h5>
                        <p class="card-text text-muted">
                            <i class="fa fa-clock me-2"></i><?php echo htmlspecialchars($eventDate->format('h:i A'), ENT_QUOTES, 'UTF-8'); ?>
                            <br>
                            <i class="fa fa-map-marker-alt me-2"></i><?php echo htmlspecialchars($event['location'], ENT_QUOTES, 'UTF-8'); ?>
                        </p>
                        <p class="card-text"><?php echo htmlspecialchars(substr($event['description'], 0, 80) . '...', ENT_QUOTES, 'UTF-8'); ?></p>
                        <div class="d-flex justify-content-between align-items-center">
                            <span class="badge bg-info"><?php echo htmlspecialchars($event['available_spots'], ENT_QUOTES, 'UTF-8'); ?> spots left</span>
                            <a href="event-register.php?event_id=<?php echo urlencode($event['id']); ?>" class="btn btn-primary btn-sm">Register</a>
                        </div>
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
