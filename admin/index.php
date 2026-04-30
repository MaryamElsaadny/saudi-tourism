<?php
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../config/database.php';
requireRole('admin');

$pageTitle = 'Admin Dashboard';

// Stats
$totalTourists = $pdo->query("SELECT COUNT(*) FROM tourist")->fetchColumn();
$totalGuides = $pdo->query("SELECT COUNT(*) FROM tourguide")->fetchColumn();
$totalPlaces = $pdo->query("SELECT COUNT(*) FROM place")->fetchColumn();
$totalEvents = $pdo->query("SELECT COUNT(*) FROM event")->fetchColumn();
$totalPhotos = $pdo->query("SELECT COUNT(*) FROM photo")->fetchColumn();
$totalTrips  = $pdo->query("SELECT COUNT(*) FROM trips")->fetchColumn();


require_once __DIR__ . '/../includes/header.php';
?>

<div class="page-banner" style="background-image: url('https://images.unsplash.com/photo-1586724237569-f3d0c1dee8c6?w=1200');">
    <h1>Administrator Dashboard</h1>
</div>

<section class="section">
    <div class="container">
        <h2 class="section-title">Management Panel</h2>
        <p class="section-subtitle">Welcome, <?php echo getUserName(); ?></p>

        <div class="dashboard-grid">
            <a href="<?php echo $base; ?>/admin/manage-tourists.php" class="dash-card">
                <div class="dash-card-icon"><i class="fas fa-users"></i></div>
                <h3>Manage Tourists</h3>
                <p style="color:var(--text-light);font-size:0.85rem;margin-top:5px;"><?php echo $totalTourists; ?> tourists</p>
            </a>

            <a href="<?php echo $base; ?>/admin/manage-guides.php" class="dash-card">
                <div class="dash-card-icon"><i class="fas fa-user-tie"></i></div>
                <h3>Manage Tour Guides</h3>
                <p style="color:var(--text-light);font-size:0.85rem;margin-top:5px;"><?php echo $totalGuides; ?> guides</p>
            </a>

            <a href="<?php echo $base; ?>/admin/manage-places.php" class="dash-card">
                <div class="dash-card-icon"><i class="fas fa-map-marked-alt"></i></div>
                <h3>Manage Tourism Places</h3>
                <p style="color:var(--text-light);font-size:0.85rem;margin-top:5px;"><?php echo $totalPlaces; ?> places</p>
            </a>

            <a href="<?php echo $base; ?>/admin/manage-events.php" class="dash-card">
                <div class="dash-card-icon"><i class="fas fa-calendar-alt"></i></div>
                <h3>Manage Events</h3>
                <p style="color:var(--text-light);font-size:0.85rem;margin-top:5px;"><?php echo $totalEvents; ?> events</p>
            </a>

            <a href="<?php echo $base; ?>/admin/manage-photos.php" class="dash-card">
                <div class="dash-card-icon"><i class="fas fa-images"></i></div>
                <h3>Manage Photos</h3>
                <p style="color:var(--text-light);font-size:0.85rem;margin-top:5px;"><?php echo $totalPhotos; ?> photos</p>
            </a>

            <a href="<?php echo $base; ?>/admin/manage-reviews.php" class="dash-card">
                <div class="dash-card-icon"><i class="fas fa-comment-slash"></i></div>
                <h3>Delete Unrelated Comments</h3>
                <p style="color:var(--text-light);font-size:0.85rem;margin-top:5px;">Manage reviews</p>
            </a>

            <a href="<?php echo $base; ?>/admin/manage-trips.php" class="dash-card">
                <div class="dash-card-icon"><i class="fas fa-route"></i></div>
                <h3>Manage Trips</h3>
                <p style="color:var(--text-light);font-size:0.85rem;margin-top:5px;"><?php echo $totalTrips; ?> trips</p>
            </a>
        </div>
    </div>
</section>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
