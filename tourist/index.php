<?php
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/translations.php';
require_once __DIR__ . '/../config/database.php';
requireRole('tourist');

$pageTitle = t('tourist_dash_title');
$touristID = getUserId();

$tripCount = $pdo->prepare("SELECT COUNT(*) FROM privatetrip WHERE touristID = ?");
$tripCount->execute([$touristID]);
$trips = $tripCount->fetchColumn();

$prefCount = $pdo->prepare("SELECT COUNT(*) FROM preferences WHERE touristID = ?");
$prefCount->execute([$touristID]);
$prefs = $prefCount->fetchColumn();

try {
    $bookCount = $pdo->prepare("SELECT COUNT(*) FROM bookings WHERE tourist_id = ?");
    $bookCount->execute([$touristID]);
    $myBookingsCount = $bookCount->fetchColumn();
} catch (Throwable $e) { $myBookingsCount = 0; }

try {
    $bookCount2 = $pdo->prepare("SELECT COUNT(*) FROM bookingtrip WHERE touristID = ?");
    $bookCount2->execute([$touristID]);
    $myBookingsCount = $myBookingsCount ?: (int)$bookCount2->fetchColumn();
} catch (Throwable $e) {}

try {
    $receivedBodyCols = sqlReviewBodySelect($pdo, 'touristreview', 'r');
    $guideNameCols    = sqlGuideNameSelect($pdo, 'g');
    $revStmt = $pdo->prepare("
        SELECT r.rating, r.reviewDate, {$receivedBodyCols}, {$guideNameCols}, g.tourPhoto
        FROM touristreview r
        JOIN tourguide g ON g.tourID = r.guideID
        WHERE r.touristID = ?
        ORDER BY r.reviewDate DESC LIMIT 10
    ");
    $revStmt->execute([$touristID]);
    $myReviews   = $revStmt->fetchAll(PDO::FETCH_ASSOC);
    $reviewCount = count($myReviews);
    $reviewAvg   = $reviewCount > 0 ? array_sum(array_column($myReviews,'rating')) / $reviewCount : 0;
} catch (Throwable $e) { $myReviews = []; $reviewCount = 0; $reviewAvg = 0; }

require_once __DIR__ . '/../includes/header.php';
?>

<div class="page-banner" style="background-image: url('<?php echo photoUrl("داشبورد الساىح.png"); ?>');">
    <h1><?php echo t('tourist_dash_title'); ?></h1>
</div>

<section class="section">
    <div class="container">
        <h2 class="section-title"><?php echo sprintf(t('guide_dash_welcome'), htmlspecialchars(getUserName())); ?></h2>
        <p class="section-subtitle"><?php echo t('tourist_dash_subtitle'); ?></p>

        <div class="dashboard-grid">
            <a href="<?php echo $base; ?>/tourist/trip-wizard.php" class="dash-card" style="background:linear-gradient(135deg,#0d3b1f,#1a5c2e);color:#fff;border:none">
                <div class="dash-card-icon" style="background:rgba(255,255,255,.15);color:#fff"><i class="fas fa-magic"></i></div>
                <h3 style="color:#fff"><?php echo t('tourist_card_wizard'); ?> ✨</h3>
                <p style="color:rgba(255,255,255,.8);font-size:0.85rem;margin-top:5px"><?php echo t('tourist_card_wizard_sub'); ?></p>
            </a>

            <a href="<?php echo $base; ?>/tourist/manage-trips.php" class="dash-card">
                <div class="dash-card-icon"><i class="fas fa-suitcase"></i></div>
                <h3><?php echo t('tourist_card_manage'); ?></h3>
                <p style="color:var(--text-light);font-size:0.85rem;margin-top:5px"><?php echo sprintf(t('guide_card_trips_sub'), (int)$trips); ?></p>
            </a>

            <a href="<?php echo $base; ?>/tourist/preferences.php" class="dash-card">
                <div class="dash-card-icon"><i class="fas fa-sliders-h"></i></div>
                <h3><?php echo t('tourist_card_prefs'); ?></h3>
                <p style="color:var(--text-light);font-size:0.85rem;margin-top:5px"><?php echo $prefs; ?> preferences</p>
            </a>

            <a href="<?php echo $base; ?>/trips.php" class="dash-card">
                <div class="dash-card-icon"><i class="fas fa-compass"></i></div>
                <h3><?php echo t('tourist_card_explore'); ?></h3>
                <p style="color:var(--text-light);font-size:0.85rem;margin-top:5px"><?php echo t('guide_card_places_sub'); ?></p>
            </a>

            <a href="<?php echo $base; ?>/places.php" class="dash-card">
                <div class="dash-card-icon"><i class="fas fa-map-marked-alt"></i></div>
                <h3>Location Details</h3>
                <p style="color:var(--text-light);font-size:0.85rem;margin-top:5px">Browse places</p>
            </a>

            <a href="<?php echo $base; ?>/gallery.php" class="dash-card">
                <div class="dash-card-icon"><i class="fas fa-images"></i></div>
                <h3><?php echo t('tourist_card_gallery'); ?></h3>
                <p style="color:var(--text-light);font-size:0.85rem;margin-top:5px">View photos</p>
            </a>

            <a href="<?php echo $base; ?>/tourist/chat.php" class="dash-card">
                <div class="dash-card-icon"><i class="fas fa-comments"></i></div>
                <h3><?php echo t('tourist_card_chat'); ?></h3>
                <p style="color:var(--text-light);font-size:0.85rem;margin-top:5px">Message guides</p>
            </a>

            <a href="<?php echo $base; ?>/tourist/my-bookings.php" class="dash-card">
                <div class="dash-card-icon"><i class="fas fa-ticket-alt"></i></div>
                <h3><?php echo t('tourist_card_bookings'); ?></h3>
                <p style="color:var(--text-light);font-size:0.85rem;margin-top:5px"><?php echo $myBookingsCount; ?> booking<?php echo $myBookingsCount !== 1 ? 's' : ''; ?></p>
            </a>
        </div>
    </div>
</section>

<!-- MY REVIEWS SECTION -->
<section class="section" style="background:#f8faf8;padding-top:0;padding-bottom:60px;">
<div class="container" style="max-width:820px;">
    <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:24px;flex-wrap:wrap;gap:12px;">
        <h2 class="section-title" style="margin:0;">&#11088; <?php echo t('tourist_my_reviews'); ?></h2>
        <?php if ($reviewCount > 0): ?>
        <div style="display:flex;align-items:center;gap:8px;background:#fff;border-radius:12px;padding:10px 18px;box-shadow:0 2px 12px rgba(0,0,0,.07);">
            <span style="font-size:1.6rem;font-weight:800;color:var(--primary-dark);line-height:1;"><?php echo number_format($reviewAvg,1); ?></span>
            <div>
                <div style="display:flex;gap:2px;"><?php for($s=1;$s<=5;$s++): ?><i class="fas fa-star" style="color:<?php echo $s<=$reviewAvg?'#f59e0b':'#d1d5db'; ?>;font-size:.9rem;"></i><?php endfor; ?></div>
                <div style="font-size:.72rem;color:var(--text-light);margin-top:1px;"><?php echo $reviewCount === 1
                    ? sprintf(t('tourist_reviews_based_on'), $reviewCount)
                    : sprintf(t('tourist_reviews_based_on_plural'), $reviewCount); ?></div>
            </div>
        </div>
        <?php endif; ?>
    </div>

    <?php if (empty($myReviews)): ?>
    <div style="background:#fff;border-radius:20px;box-shadow:0 6px 30px rgba(0,0,0,.08);padding:48px 24px;text-align:center;">
        <i class="fas fa-star" style="font-size:2.5rem;opacity:.2;display:block;margin-bottom:12px;color:var(--primary);"></i>
        <p style="color:var(--text-light);font-size:.95rem;margin:0;"><?php echo t('tourist_reviews_empty'); ?></p>
    </div>
    <?php else: ?>
    <div style="background:#fff;border-radius:20px;box-shadow:0 6px 30px rgba(0,0,0,.08);padding:24px 22px;">
        <?php foreach ($myReviews as $r):
            $stars = max(0, min(5, (int)($r['rating'] ?? 5)));
            $guideName = translateField($r, 'tourName') ?: t('tourist_reviews_guide_fallback');
            $body = translateField($r, 'reviewBody');
        ?>
        <div style="display:flex;gap:14px;padding:18px 0;border-bottom:1px solid #f0f0f0;align-items:flex-start;">
            <div style="flex-shrink:0;">
                <?php if (!empty($r['tourPhoto'])): ?>
                <img src="<?php echo $base; ?>/uploads/profiles/<?php echo htmlspecialchars($r['tourPhoto']); ?>" alt="" style="width:48px;height:48px;border-radius:50%;object-fit:cover;">
                <?php else: ?>
                <div style="width:48px;height:48px;border-radius:50%;background:var(--bg-light,#f5f5f5);display:flex;align-items:center;justify-content:center;color:var(--primary);font-size:1.1rem;"><i class="fas fa-user-tie"></i></div>
                <?php endif; ?>
            </div>
            <div style="flex:1;min-width:0;">
                <div style="font-weight:700;font-size:.95rem;color:var(--text-dark,#1a202c);margin-bottom:3px;">
                    <?php echo htmlspecialchars($guideName); ?>
                    <span style="font-size:.72rem;font-weight:400;color:#94a3b8;margin-inline-start:6px;"><?php echo t('tourist_reviews_guide_role'); ?></span>
                </div>
                <div style="display:flex;gap:2px;align-items:center;margin-bottom:4px;flex-wrap:wrap;">
                    <?php for ($s = 1; $s <= 5; $s++): ?><i class="fas fa-star" style="color:<?php echo $s<=$stars?'#f59e0b':'#d1d5db'; ?>;font-size:.9rem;"></i><?php endfor; ?>
                    <span style="font-size:.78rem;color:var(--text-light);margin-inline-start:4px;"><?php echo sprintf(t('tourist_reviews_rating_out_of'), number_format((float)($r['rating'] ?? 5), 1)); ?></span>
                </div>
                <?php if ($body !== ''): ?>
                <div style="font-size:.88rem;color:var(--text-light);line-height:1.65;">&ldquo;<?php echo nl2br(htmlspecialchars($body)); ?>&rdquo;</div>
                <?php endif; ?>
            </div>
        </div>
        <?php endforeach; ?>
        <p style="text-align:center;margin:16px 0 0;">
            <a href="<?php echo $base; ?>/tourist/my-reviews.php" class="btn btn-outline btn-sm"><?php echo t('tourist_reviews_view_all'); ?></a>
        </p>
    </div>
    <?php endif; ?>
</div>
</section>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
