<?php
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../config/database.php';
requireRole('tourist');

$pageTitle = 'Tourist Dashboard';
$touristID = getUserId();

$tripCount = $pdo->prepare("SELECT COUNT(*) FROM privatetrip WHERE touristID = ?");
$tripCount->execute([$touristID]);
$trips = $tripCount->fetchColumn();

$prefCount = $pdo->prepare("SELECT COUNT(*) FROM preferences WHERE touristID = ?");
$prefCount->execute([$touristID]);
$prefs = $prefCount->fetchColumn();

// My Bookings count
try {
    $bookCount = $pdo->prepare("SELECT COUNT(*) FROM bookings WHERE tourist_id = ?");
    $bookCount->execute([$touristID]);
    $myBookingsCount = $bookCount->fetchColumn();
} catch (Throwable $e) {
    $myBookingsCount = 0;
}

require_once __DIR__ . '/../includes/header.php';
?>

<div class="page-banner" style="background-image: url('https://images.unsplash.com/photo-1578895101408-1a36b834405b?w=1200');">
    <h1>Tourist Dashboard</h1>
</div>

<section class="section">
    <div class="container">
        <h2 class="section-title">Welcome, <?php echo getUserName(); ?></h2>
        <p class="section-subtitle">What would you like to do today?</p>

        <div class="dashboard-grid">
            <a href="<?php echo $base; ?>/tourist/manage-trips.php" class="dash-card">
                <div class="dash-card-icon"><i class="fas fa-suitcase"></i></div>
                <h3>Manage Private Trip</h3>
                <p style="color:var(--text-light);font-size:0.85rem;margin-top:5px;"><?php echo $trips; ?> trips</p>
            </a>

            <a href="<?php echo $base; ?>/tourist/preferences.php" class="dash-card">
                <div class="dash-card-icon"><i class="fas fa-sliders-h"></i></div>
                <h3>Manage Preferences</h3>
                <p style="color:var(--text-light);font-size:0.85rem;margin-top:5px;"><?php echo $prefs; ?> preferences</p>
            </a>

            <a href="<?php echo $base; ?>/trips.php" class="dash-card">
                <div class="dash-card-icon"><i class="fas fa-compass"></i></div>
                <h3>Explore Trips</h3>
                <p style="color:var(--text-light);font-size:0.85rem;margin-top:5px;">Browse all trips</p>
            </a>

            <a href="<?php echo $base; ?>/places.php" class="dash-card">
                <div class="dash-card-icon"><i class="fas fa-map-marked-alt"></i></div>
                <h3>Location Details</h3>
                <p style="color:var(--text-light);font-size:0.85rem;margin-top:5px;">Browse places</p>
            </a>

            <a href="<?php echo $base; ?>/gallery.php" class="dash-card">
                <div class="dash-card-icon"><i class="fas fa-images"></i></div>
                <h3>Photo Gallery</h3>
                <p style="color:var(--text-light);font-size:0.85rem;margin-top:5px;">View photos</p>
            </a>

            <a href="<?php echo $base; ?>/tourist/chat.php" class="dash-card">
                <div class="dash-card-icon"><i class="fas fa-comments"></i></div>
                <h3>Chat with Tour Guides</h3>
                <p style="color:var(--text-light);font-size:0.85rem;margin-top:5px;">Message guides</p>
            </a>

            <a href="<?php echo $base; ?>/tourist/my-bookings.php" class="dash-card">
                <div class="dash-card-icon"><i class="fas fa-ticket-alt"></i></div>
                <h3>My Bookings</h3>
                <p style="color:var(--text-light);font-size:0.85rem;margin-top:5px;"><?php echo $myBookingsCount; ?> booking<?php echo $myBookingsCount !== 1 ? 's' : ''; ?></p>
            </a>
        </div>
    </div>
</section>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
