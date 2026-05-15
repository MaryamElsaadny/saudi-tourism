<?php
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../config/database.php';
requireRole('guide');

$pageTitle = t('guide_dash_title');
$guideID = getUserId();

$ptGuideCol = privateTripGuideColumn($pdo);
$reqCount = $pdo->prepare(
    "SELECT COUNT(*) FROM privatetrip
     WHERE {$ptGuideCol} = ? AND status != 'deleted'
     AND (status = 'pending' OR status = 'draft')"
);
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
        WHERE t.guide_id = ? AND " . bookingPendingPredicate($pdo, 'b') . "
    ");
    $bkCount->execute([$guideID]);
    $pendingNewBooks = $bkCount->fetchColumn();
} catch (Throwable $e) {
    $pendingNewBooks = 0;
}

require_once __DIR__ . '/../includes/header.php';
?>

<div class="page-banner" style="background-image: url('<?php echo photoUrl("تور جايد.jpeg"); ?>');">
    <h1><?php echo t('guide_dash_title'); ?></h1>
</div>

<section class="section">
    <div class="container">
        <h2 class="section-title"><?php echo sprintf(t('guide_dash_welcome'), htmlspecialchars(getUserName())); ?></h2>
        <p class="section-subtitle"><?php echo t('guide_dash_subtitle'); ?></p>

        <div class="dashboard-grid">
            <a href="<?php echo $base; ?>/guide/requests.php" class="dash-card">
                <div class="dash-card-icon"><i class="fas fa-bell"></i></div>
                <h3><?php echo t('guide_card_requests'); ?></h3>
                <p style="color:var(--text-light);font-size:0.85rem;margin-top:5px;"><?php echo sprintf(t('guide_card_requests_sub'), (int)$pendingReqs); ?></p>
            </a>

            <a href="<?php echo $base; ?>/guide/my-trips.php" class="dash-card">
                <div class="dash-card-icon"><i class="fas fa-route"></i></div>
                <h3><?php echo t('guide_card_trips'); ?></h3>
                <p style="color:var(--text-light);font-size:0.85rem;margin-top:5px;"><?php echo sprintf(t('guide_card_trips_sub'), (int)$myTrips); ?></p>
            </a>

            <a href="<?php echo $base; ?>/guide/reviews.php" class="dash-card">
                <div class="dash-card-icon"><i class="fas fa-star"></i></div>
                <h3><?php echo t('guide_card_reviews'); ?></h3>
                <p style="color:var(--text-light);font-size:0.85rem;margin-top:5px;"><?php echo t('guide_card_reviews_sub'); ?></p>
            </a>

            <a href="<?php echo $base; ?>/guide/chat.php" class="dash-card">
                <div class="dash-card-icon"><i class="fas fa-comments"></i></div>
                <h3><?php echo t('guide_card_chat'); ?></h3>
                <p style="color:var(--text-light);font-size:0.85rem;margin-top:5px;"><?php echo t('guide_card_chat_sub'); ?></p>
            </a>

            <a href="<?php echo $base; ?>/guide/bookings.php" class="dash-card">
                <div class="dash-card-icon"><i class="fas fa-ticket-alt"></i></div>
                <h3><?php echo t('guide_card_bookings'); ?></h3>
                <p style="color:var(--text-light);font-size:0.85rem;margin-top:5px;"><?php echo sprintf(t('guide_card_bookings_sub'), (int)$pendingNewBooks); ?></p>
            </a>

            <a href="<?php echo $base; ?>/places.php" class="dash-card">
                <div class="dash-card-icon"><i class="fas fa-map-marked-alt"></i></div>
                <h3><?php echo t('guide_card_places'); ?></h3>
                <p style="color:var(--text-light);font-size:0.85rem;margin-top:5px;"><?php echo t('guide_card_places_sub'); ?></p>
            </a>
        </div>
    </div>
</section>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
