<?php
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/translations.php';
require_once __DIR__ . '/../config/database.php';
requireRole('admin');

$pageTitle = t('admin_dashboard_title');

// Stats
$totalTourists = $pdo->query("SELECT COUNT(*) FROM tourist")->fetchColumn();
$totalGuides = $pdo->query("SELECT COUNT(*) FROM tourguide")->fetchColumn();
$totalPlaces = $pdo->query("SELECT COUNT(*) FROM place")->fetchColumn();
$totalEvents = $pdo->query("SELECT COUNT(*) FROM event")->fetchColumn();
$totalPhotos = $pdo->query("SELECT COUNT(*) FROM photo")->fetchColumn();
$totalTrips  = $pdo->query("SELECT COUNT(*) FROM trips")->fetchColumn();
$totalCities = $pdo->query("SELECT COUNT(*) FROM cities")->fetchColumn();
$totalAirports = $pdo->query("SELECT COUNT(*) FROM airports")->fetchColumn();
$totalActivities = $pdo->query("SELECT COUNT(*) FROM activities")->fetchColumn();


require_once __DIR__ . '/../includes/header.php';
?>

<div class="page-banner" style="background-image: url('<?php echo photoUrl("داشبورد الادمن.png"); ?>');">
    <h1><?php echo t('admin_dashboard_title'); ?></h1>
</div>

<section class="section">
    <div class="container">
        <h2 class="section-title"><?php echo t('admin_panel_title'); ?></h2>
        <p class="section-subtitle"><?php echo t('admin_welcome'); ?>, <?php echo getUserName(); ?></p>

        <div class="dashboard-grid">
            <a href="<?php echo $base; ?>/admin/manage-tourists.php" class="dash-card">
                <div class="dash-card-icon"><i class="fas fa-users"></i></div>
                <h3><?php echo t('admin_manage_tourists'); ?></h3>
                <p style="color:var(--text-light);font-size:0.85rem;margin-top:5px;"><?php echo $totalTourists; ?> <?php echo t('admin_count_tourists'); ?></p>
            </a>

            <a href="<?php echo $base; ?>/admin/manage-guides.php" class="dash-card">
                <div class="dash-card-icon"><i class="fas fa-user-tie"></i></div>
                <h3><?php echo t('admin_manage_guides'); ?></h3>
                <p style="color:var(--text-light);font-size:0.85rem;margin-top:5px;"><?php echo $totalGuides; ?> <?php echo t('admin_count_guides'); ?></p>
            </a>

            <a href="<?php echo $base; ?>/admin/manage-places.php" class="dash-card">
                <div class="dash-card-icon"><i class="fas fa-map-marked-alt"></i></div>
                <h3><?php echo t('admin_manage_places'); ?></h3>
                <p style="color:var(--text-light);font-size:0.85rem;margin-top:5px;"><?php echo $totalPlaces; ?> <?php echo t('admin_count_places'); ?></p>
            </a>

            <a href="<?php echo $base; ?>/admin/manage-events.php" class="dash-card">
                <div class="dash-card-icon"><i class="fas fa-calendar-alt"></i></div>
                <h3><?php echo t('admin_manage_events'); ?></h3>
                <p style="color:var(--text-light);font-size:0.85rem;margin-top:5px;"><?php echo $totalEvents; ?> <?php echo t('admin_count_events'); ?></p>
            </a>

            <a href="<?php echo $base; ?>/admin/manage-activities.php" class="dash-card">
                <div class="dash-card-icon"><i class="fas fa-hiking"></i></div>
                <h3><?php echo t('admin_manage_activities'); ?></h3>
                <p style="color:var(--text-light);font-size:0.85rem;margin-top:5px;"><?php echo $totalActivities; ?> <?php echo t('admin_count_activities'); ?></p>
            </a>

            <a href="<?php echo $base; ?>/admin/manage-photos.php" class="dash-card">
                <div class="dash-card-icon"><i class="fas fa-images"></i></div>
                <h3><?php echo t('admin_manage_photos'); ?></h3>
                <p style="color:var(--text-light);font-size:0.85rem;margin-top:5px;"><?php echo $totalPhotos; ?> <?php echo t('admin_count_photos'); ?></p>
            </a>

            <a href="<?php echo $base; ?>/admin/manage-reviews.php" class="dash-card">
                <div class="dash-card-icon"><i class="fas fa-comment-slash"></i></div>
                <h3><?php echo t('admin_manage_reviews'); ?></h3>
                <p style="color:var(--text-light);font-size:0.85rem;margin-top:5px;"><?php echo t('admin_manage_reviews_sub'); ?></p>
            </a>

            <a href="<?php echo $base; ?>/admin/manage-trips.php" class="dash-card">
                <div class="dash-card-icon"><i class="fas fa-route"></i></div>
                <h3><?php echo t('admin_manage_trips'); ?></h3>
                <p style="color:var(--text-light);font-size:0.85rem;margin-top:5px;"><?php echo $totalTrips; ?> <?php echo t('admin_count_trips'); ?></p>
            </a>

            <a href="<?php echo $base; ?>/admin/manage-cities.php" class="dash-card">
                <div class="dash-card-icon"><i class="fas fa-city"></i></div>
                <h3><?php echo t('admin_manage_cities'); ?></h3>
                <p style="color:var(--text-light);font-size:0.85rem;margin-top:5px;"><?php echo $totalCities; ?> <?php echo t('admin_count_cities'); ?></p>
            </a>

            <a href="<?php echo $base; ?>/admin/manage-airports.php" class="dash-card">
                <div class="dash-card-icon"><i class="fas fa-plane"></i></div>
                <h3><?php echo t('admin_manage_airports'); ?></h3>
                <p style="color:var(--text-light);font-size:0.85rem;margin-top:5px;"><?php echo $totalAirports; ?> <?php echo t('admin_count_airports'); ?></p>
            </a>
        </div>
    </div>
</section>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
