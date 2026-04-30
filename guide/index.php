<?php
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../config/database.php';
requireRole('guide');

$pageTitle = 'Tour Guide Dashboard';
$guideID = getUserId();

$reqCount = $pdo->prepare("SELECT COUNT(*) FROM requesttour WHERE guideID = ? AND requestState = 'wait'");
$reqCount->execute([$guideID]);
$pendingReqs = $reqCount->fetchColumn();

$tripCount = $pdo->prepare("SELECT COUNT(*) FROM trips WHERE guide_id = ?");
$tripCount->execute([$guideID]);
$myTrips = $tripCount->fetchColumn();

// Pending bookings for trips I guide (new bookings table)
try {
    $bkCount = $pdo->prepare("
        SELECT COUNT(*) FROM bookings b
        JOIN trips t ON t.id = b.trip_id
        WHERE t.guide_id = ? AND b.status = 'pending'
    ");
    $bkCount->execute([$guideID]);
    $pendingNewBooks = $bkCount->fetchColumn();
} catch (Throwable $e) {
    $pendingNewBooks = 0;
}

require_once __DIR__ . '/../includes/header.php';
?>

<div class="page-banner" style="background-image: url('https://images.unsplash.com/photo-1609599006353-e629aaabfeae?w=1200');">
    <h1>Tour Guide Dashboard</h1>
</div>

<section class="section">
    <div class="container">
        <h2 class="section-title">Welcome, <?php echo getUserName(); ?></h2>
        <p class="section-subtitle">Manage your tours and requests</p>

        <div class="dashboard-grid">
            <a href="<?php echo $base; ?>/guide/requests.php" class="dash-card">
                <div class="dash-card-icon"><i class="fas fa-bell"></i></div>
                <h3>Tour Requests</h3>
                <p style="color:var(--text-light);font-size:0.85rem;margin-top:5px;"><?php echo $pendingReqs; ?> pending</p>
            </a>

            <a href="<?php echo $base; ?>/guide/my-trips.php" class="dash-card">
                <div class="dash-card-icon"><i class="fas fa-route"></i></div>
                <h3>My Trips</h3>
                <p style="color:var(--text-light);font-size:0.85rem;margin-top:5px;"><?php echo $myTrips; ?> trips</p>
            </a>

            <a href="<?php echo $base; ?>/guide/reviews.php" class="dash-card">
                <div class="dash-card-icon"><i class="fas fa-star"></i></div>
                <h3>My Reviews</h3>
                <p style="color:var(--text-light);font-size:0.85rem;margin-top:5px;">View ratings</p>
            </a>

            <a href="<?php echo $base; ?>/guide/chat.php" class="dash-card">
                <div class="dash-card-icon"><i class="fas fa-comments"></i></div>
                <h3>Chat with Tourists</h3>
                <p style="color:var(--text-light);font-size:0.85rem;margin-top:5px;">Message tourists</p>
            </a>

            <a href="<?php echo $base; ?>/guide/bookings.php" class="dash-card">
                <div class="dash-card-icon"><i class="fas fa-ticket-alt"></i></div>
                <h3>Trip Bookings</h3>
                <p style="color:var(--text-light);font-size:0.85rem;margin-top:5px;"><?php echo $pendingNewBooks; ?> pending</p>
            </a>

            <a href="<?php echo $base; ?>/places.php" class="dash-card">
                <div class="dash-card-icon"><i class="fas fa-map-marked-alt"></i></div>
                <h3>Explore Places</h3>
                <p style="color:var(--text-light);font-size:0.85rem;margin-top:5px;">Browse locations</p>
            </a>
        </div>
    </div>
</section>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
