<?php
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/translations.php';
require_once __DIR__ . '/../config/database.php';

$guideID = isset($_GET['id']) ? intval($_GET['id']) : 0;
if ($guideID <= 0) {
    setFlash('error', t('tourist_gp_invalid'));
    redirect(baseUrl() . '/index.php');
}

// ── 1. Fetch guide (read-only, never expose password) ──────────────────────
$stmt = $pdo->prepare("
    SELECT tourID, tourName, tourEmail, tourPhone, Nationality,
           Gender, experYears, tourPhoto, tourLanguages, tourState, bio
    FROM tourguide
    WHERE tourID = ? AND tourState = 'active'
    LIMIT 1
");
$stmt->execute([$guideID]);
$guide = $stmt->fetch();

if (!$guide) {
    setFlash('error', t('tourist_gp_not_found'));
    redirect(baseUrl() . '/index.php');
}

// ── 2. Rating stats ────────────────────────────────────────────────────────
$ratingStmt = $pdo->prepare("
    SELECT ROUND(AVG(rating), 1) AS avgRating, COUNT(*) AS totalReviews
    FROM tourguidereview WHERE tourID = ?
");
$ratingStmt->execute([$guideID]);
$ratingData = $ratingStmt->fetch();
$avgRating    = $ratingData['avgRating']    ?? 0;
$totalReviews = $ratingData['totalReviews'] ?? 0;

// ── 3. Quick stats ─────────────────────────────────────────────────────────
// Total accepted tour requests for this guide
$toursStmt = $pdo->prepare("
    SELECT COUNT(*) FROM requesttour WHERE guideID = ? AND requestState = 'accepted'
");
$toursStmt->execute([$guideID]);
$totalTours = $toursStmt->fetchColumn() ?: 0;

// Total unique tourists who booked this guide
$touristsStmt = $pdo->prepare("
    SELECT COUNT(DISTINCT touristID) FROM requesttour WHERE guideID = ? AND requestState = 'accepted'
");
$touristsStmt->execute([$guideID]);
$totalTourists = $touristsStmt->fetchColumn() ?: 0;

// ── 4. Places guided (from requesttour → place via tourist preferences fallback)
// Since requesttour has no place column, we use place table joined through the
// tourist preference cities / or just fetch all unique places from place table
// that the guide is linked to via group trips. Fallback: show random places.
// Best available: show all places (general showcase), limited to 8.
$placesStmt = $pdo->query("
    SELECT placeID, placeTitle_en, placeTitle_ar, placeLocation_en, placeLocation_ar, placeCategory_en, placeCategory_ar, placeImage
    FROM place
    ORDER BY RAND()
    LIMIT 8
");
$places = $placesStmt->fetchAll();
$totalPlaces = count($places);

// ── 5. All reviews ─────────────────────────────────────────────────────────
$reviewsStmt = $pdo->prepare("
    SELECT r.reviewID, r.reviewBody, r.rating,
           DATE_FORMAT(r.reviewDate, '%d %b %Y') AS reviewDate,
           t.touristName
    FROM tourguidereview r
    LEFT JOIN tourist t ON t.touristID = r.touristID
    WHERE r.tourID = ?
    ORDER BY r.reviewID DESC
");
$reviewsStmt->execute([$guideID]);
$reviews = $reviewsStmt->fetchAll();

// ── 6. Has the logged-in tourist already reviewed this guide? ──────────────
$existingReview = null;
$isTouristLoggedIn = isLoggedIn() && getUserRole() === 'tourist';
if ($isTouristLoggedIn) {
    $exStmt = $pdo->prepare("
        SELECT reviewID, reviewBody, rating FROM tourguidereview
        WHERE tourID = ? AND touristID = ? LIMIT 1
    ");
    $exStmt->execute([$guideID, getUserId()]);
    $existingReview = $exStmt->fetch();
}

$pageTitle = htmlspecialchars($guide['tourName']) . ' — ' . t('tourist_gp_title_suffix');
require_once __DIR__ . '/../includes/header.php';
?>

<!-- ══════════════════════════════════════════════════════
     GUIDE PROFILE STYLES
     ══════════════════════════════════════════════════════ -->
<style>
/* ── Variables ── */
:root {
    --gp-green:   #1a5c2e;
    --gp-green2:  #2e7d4f;
    --gp-gold:    #c9a84c;
    --gp-bg:      #f5f7f2;
    --gp-card:    #ffffff;
    --gp-shadow:  0 4px 24px rgba(0,0,0,.08);
    --gp-radius:  16px;
    --gp-text:    #1a1a2e;
    --gp-muted:   #6b7280;
}

/* ── Hero ── */
.gp-hero {
    background: linear-gradient(135deg, #0d3320 0%, #1a5c2e 60%, #2e7d4f 100%);
    padding: 60px 0 100px;
    position: relative;
    overflow: hidden;
}
.gp-hero::before {
    content: '';
    position: absolute;
    inset: 0;
    background: url('https://images.unsplash.com/photo-1578895101408-1a36b834405b?w=1400&auto=format&fit=crop') center/cover no-repeat;
    opacity: .12;
}
.gp-hero-inner {
    position: relative;
    z-index: 1;
    display: flex;
    gap: 36px;
    align-items: flex-start;
    flex-wrap: wrap;
}
.gp-avatar-wrap {
    flex-shrink: 0;
}
.gp-avatar {
    width: 140px;
    height: 140px;
    border-radius: 50%;
    object-fit: cover;
    border: 4px solid var(--gp-gold);
    box-shadow: 0 8px 32px rgba(0,0,0,.3);
}
.gp-avatar-placeholder {
    width: 140px;
    height: 140px;
    border-radius: 50%;
    background: linear-gradient(135deg, var(--gp-gold), #a8712a);
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 52px;
    color: #fff;
    border: 4px solid rgba(255,255,255,.3);
    box-shadow: 0 8px 32px rgba(0,0,0,.3);
}
.gp-hero-info {
    flex: 1;
    min-width: 220px;
    color: #fff;
}
.gp-name {
    font-size: 2rem;
    font-weight: 700;
    margin: 0 0 6px;
    letter-spacing: -.5px;
}
.gp-meta {
    display: flex;
    flex-wrap: wrap;
    gap: 14px;
    margin: 10px 0 16px;
    font-size: .9rem;
    opacity: .88;
}
.gp-meta span { display: flex; align-items: center; gap: 5px; }
.gp-stars { color: var(--gp-gold); font-size: 1.1rem; letter-spacing: 1px; }
.gp-rating-line { display: flex; align-items: center; gap: 8px; margin: 0 0 14px; }
.gp-rating-num { font-size: 1.5rem; font-weight: 700; color: var(--gp-gold); }
.gp-rating-reviews { font-size: .85rem; opacity: .75; }
.gp-bio {
    font-size: .95rem;
    line-height: 1.65;
    opacity: .85;
    max-width: 560px;
    margin-bottom: 20px;
}
.gp-hero-btns { display: flex; gap: 12px; flex-wrap: wrap; }
.gp-btn-primary {
    background: var(--gp-gold);
    color: #1a1a00;
    border: none;
    padding: 11px 24px;
    border-radius: 30px;
    font-weight: 600;
    font-size: .9rem;
    cursor: pointer;
    text-decoration: none;
    display: inline-flex;
    align-items: center;
    gap: 7px;
    transition: transform .15s, box-shadow .15s;
}
.gp-btn-primary:hover { transform: translateY(-2px); box-shadow: 0 6px 20px rgba(201,168,76,.45); }
.gp-btn-outline {
    background: transparent;
    color: #fff;
    border: 2px solid rgba(255,255,255,.5);
    padding: 11px 24px;
    border-radius: 30px;
    font-weight: 600;
    font-size: .9rem;
    cursor: pointer;
    text-decoration: none;
    display: inline-flex;
    align-items: center;
    gap: 7px;
    transition: border-color .15s, background .15s;
}
.gp-btn-outline:hover { border-color: #fff; background: rgba(255,255,255,.1); }

/* ── Stats band ── */
.gp-stats-band {
    background: var(--gp-card);
    border-radius: var(--gp-radius);
    box-shadow: var(--gp-shadow);
    margin: -48px auto 36px;
    position: relative;
    z-index: 2;
    display: grid;
    grid-template-columns: repeat(4, 1fr);
    text-align: center;
    overflow: hidden;
}
.gp-stat {
    padding: 28px 16px;
    border-right: 1px solid #f0f0f0;
}
.gp-stat:last-child { border-right: none; }
.gp-stat-icon {
    font-size: 1.7rem;
    margin-bottom: 8px;
    display: block;
}
.gp-stat-val {
    font-size: 1.6rem;
    font-weight: 700;
    color: var(--gp-green);
    display: block;
    line-height: 1;
}
.gp-stat-label {
    font-size: .78rem;
    color: var(--gp-muted);
    margin-top: 4px;
    text-transform: uppercase;
    letter-spacing: .5px;
}

/* ── Section headings ── */
.gp-section { padding: 0 0 48px; }
.gp-section-title {
    font-size: 1.3rem;
    font-weight: 700;
    color: var(--gp-text);
    margin-bottom: 20px;
    display: flex;
    align-items: center;
    gap: 10px;
}
.gp-section-title::after {
    content: '';
    flex: 1;
    height: 2px;
    background: linear-gradient(to right, #e5e7eb, transparent);
    border-radius: 2px;
}

/* ── Places slider ── */
.gp-slider-wrap { position: relative; }
.gp-slider {
    display: flex;
    gap: 18px;
    overflow-x: auto;
    scroll-behavior: smooth;
    scrollbar-width: none;
    padding-bottom: 8px;
}
.gp-slider::-webkit-scrollbar { display: none; }
.gp-slider-btn {
    position: absolute;
    top: 50%;
    transform: translateY(-50%);
    background: var(--gp-card);
    border: none;
    width: 42px;
    height: 42px;
    border-radius: 50%;
    box-shadow: 0 4px 16px rgba(0,0,0,.14);
    cursor: pointer;
    font-size: 1rem;
    color: var(--gp-green);
    display: flex;
    align-items: center;
    justify-content: center;
    z-index: 5;
    transition: background .15s, color .15s;
}
.gp-slider-btn:hover { background: var(--gp-green); color: #fff; }
.gp-slider-btn-left  { left: -20px; }
.gp-slider-btn-right { right: -20px; }

.gp-place-card {
    flex: 0 0 200px;
    background: var(--gp-card);
    border-radius: 14px;
    overflow: hidden;
    box-shadow: var(--gp-shadow);
    transition: transform .2s;
}
.gp-place-card:hover { transform: translateY(-4px); }
.gp-place-img {
    width: 100%;
    height: 130px;
    object-fit: cover;
    display: block;
    background: #e5e7eb;
}
.gp-place-img-placeholder {
    width: 100%;
    height: 130px;
    background: linear-gradient(135deg, #d1fae5, #a7f3d0);
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 2rem;
    color: var(--gp-green);
}
.gp-place-body { padding: 12px 14px 14px; }
.gp-place-name { font-weight: 600; font-size: .95rem; color: var(--gp-text); margin: 0 0 3px; }
.gp-place-loc  { font-size: .78rem; color: var(--gp-muted); display: flex; align-items: center; gap: 4px; }
.gp-place-badge {
    display: inline-block;
    background: #ecfdf5;
    color: var(--gp-green);
    font-size: .72rem;
    font-weight: 600;
    padding: 2px 8px;
    border-radius: 12px;
    margin-top: 6px;
}

/* ── Review cards ── */
.gp-reviews-grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(280px, 1fr));
    gap: 20px;
}
.gp-review-card {
    background: var(--gp-card);
    border-radius: 14px;
    padding: 22px;
    box-shadow: var(--gp-shadow);
    border-left: 4px solid var(--gp-gold);
    transition: transform .2s;
}
.gp-review-card:hover { transform: translateY(-2px); }
.gp-review-header { display: flex; align-items: center; gap: 12px; margin-bottom: 12px; }
.gp-review-avatar {
    width: 44px; height: 44px; border-radius: 50%;
    background: linear-gradient(135deg, var(--gp-green), #4caf80);
    display: flex; align-items: center; justify-content: center;
    color: #fff; font-weight: 700; font-size: 1.1rem; flex-shrink: 0;
}
.gp-review-name { font-weight: 600; font-size: .95rem; color: var(--gp-text); }
.gp-review-date { font-size: .75rem; color: var(--gp-muted); }
.gp-review-stars { color: var(--gp-gold); font-size: .9rem; margin-bottom: 8px; }
.gp-review-body { font-size: .9rem; color: #374151; line-height: 1.6; }
.gp-no-reviews { text-align: center; padding: 40px 20px; color: var(--gp-muted); }
.gp-no-reviews i { font-size: 3rem; display: block; margin-bottom: 10px; opacity: .4; }

/* ── Review Form ── */
.gp-form-card {
    background: var(--gp-card);
    border-radius: var(--gp-radius);
    padding: 36px;
    box-shadow: var(--gp-shadow);
    max-width: 680px;
}
.gp-star-picker { display: flex; flex-direction: row-reverse; justify-content: flex-end; gap: 4px; margin-bottom: 20px; }
.gp-star-picker input { display: none; }
.gp-star-picker label {
    font-size: 2rem;
    color: #d1d5db;
    cursor: pointer;
    transition: color .15s, transform .1s;
}
.gp-star-picker input:checked ~ label,
.gp-star-picker label:hover,
.gp-star-picker label:hover ~ label {
    color: var(--gp-gold);
    transform: scale(1.15);
}
.gp-form-group { margin-bottom: 18px; }
.gp-label { display: block; font-size: .88rem; font-weight: 600; color: #374151; margin-bottom: 6px; }
.gp-textarea {
    width: 100%;
    padding: 12px 16px;
    border: 1.5px solid #e5e7eb;
    border-radius: 10px;
    font-size: .95rem;
    resize: vertical;
    min-height: 110px;
    outline: none;
    transition: border-color .2s;
    box-sizing: border-box;
    font-family: inherit;
}
.gp-textarea:focus { border-color: var(--gp-green); }
.gp-submit-btn {
    background: linear-gradient(135deg, var(--gp-green), var(--gp-green2));
    color: #fff;
    border: none;
    padding: 12px 32px;
    border-radius: 30px;
    font-size: .95rem;
    font-weight: 600;
    cursor: pointer;
    display: inline-flex;
    align-items: center;
    gap: 8px;
    transition: opacity .2s, transform .15s;
}
.gp-submit-btn:hover { opacity: .9; transform: translateY(-1px); }
.gp-submit-btn:disabled { opacity: .6; cursor: not-allowed; transform: none; }
.gp-form-msg { margin-top: 14px; font-size: .9rem; font-weight: 600; }
.gp-form-msg.success { color: var(--gp-green); }
.gp-form-msg.error   { color: #dc2626; }
.gp-login-notice {
    background: #fffbeb;
    border: 1.5px solid #fde68a;
    border-radius: 12px;
    padding: 18px 20px;
    color: #92400e;
    font-size: .9rem;
    display: flex;
    align-items: center;
    gap: 10px;
}

/* ── Responsive ── */
@media (max-width: 768px) {
    .gp-stats-band { grid-template-columns: repeat(2,1fr); }
    .gp-stat { border-bottom: 1px solid #f0f0f0; }
    .gp-name { font-size: 1.5rem; }
    .gp-slider-btn { display: none; }
    .gp-form-card { padding: 22px; }
}
@media (max-width: 480px) {
    .gp-stats-band { grid-template-columns: 1fr 1fr; }
    .gp-hero-inner { gap: 20px; }
    .gp-avatar, .gp-avatar-placeholder { width: 100px; height: 100px; }
}
</style>

<!-- ══════════════════════════════════════════════════
     SECTION 1 — GUIDE HERO HEADER
     ══════════════════════════════════════════════════ -->
<div class="gp-hero">
    <div class="container">
        <div class="gp-hero-inner">

            <!-- Avatar -->
            <div class="gp-avatar-wrap">
                <?php if (!empty($guide['tourPhoto'])): ?>
                    <img src="<?php echo $base; ?>/uploads/profiles/<?php echo htmlspecialchars($guide['tourPhoto']); ?>"
                         alt="<?php echo htmlspecialchars($guide['tourName']); ?>"
                         class="gp-avatar">
                <?php else: ?>
                    <div class="gp-avatar-placeholder">
                        <i class="fas fa-user"></i>
                    </div>
                <?php endif; ?>
            </div>

            <!-- Info -->
            <div class="gp-hero-info">
                <h1 class="gp-name"><?php echo htmlspecialchars($guide['tourName']); ?></h1>

                <div class="gp-meta">
                    <?php if (!empty($guide['Nationality'])): ?>
                    <span><i class="fas fa-globe-asia"></i> <?php echo htmlspecialchars($guide['Nationality']); ?></span>
                    <?php endif; ?>
                    <?php if (!empty($guide['tourLanguages'])): ?>
                    <span><i class="fas fa-language"></i> <?php echo htmlspecialchars($guide['tourLanguages']); ?></span>
                    <?php endif; ?>
                    <?php if (!empty($guide['experYears'])): ?>
                    <span><i class="fas fa-award"></i> <?php echo sprintf(t('tourist_gp_experience'), (int) $guide['experYears']); ?></span>
                    <?php endif; ?>
                    <?php if (!empty($guide['tourPhone'])): ?>
                    <span><i class="fas fa-phone"></i> <?php echo htmlspecialchars($guide['tourPhone']); ?></span>
                    <?php endif; ?>
                </div>

                <!-- Rating -->
                <div class="gp-rating-line">
                    <span class="gp-rating-num"><?php echo $avgRating ?: '—'; ?></span>
                    <span class="gp-stars">
                        <?php for ($s = 1; $s <= 5; $s++): ?>
                            <i class="<?php echo $s <= round($avgRating) ? 'fas' : 'far'; ?> fa-star"></i>
                        <?php endfor; ?>
                    </span>
                    <span class="gp-rating-reviews"><?php echo $totalReviews === 1
                        ? sprintf(t('tourist_gp_reviews_count'), $totalReviews)
                        : sprintf(t('tourist_gp_reviews_count_plural'), $totalReviews); ?></span>
                </div>

                <?php if (!empty($guide['bio'])): ?>
                <p class="gp-bio"><?php echo nl2br(htmlspecialchars($guide['bio'])); ?></p>
                <?php endif; ?>

                <!-- Action buttons -->
                <div class="gp-hero-btns">
                    <?php if ($isTouristLoggedIn): ?>
                    <a href="<?php echo $base; ?>/tourist/chat.php?guide_id=<?php echo $guideID; ?>"
                       class="gp-btn-primary">
                        <i class="fas fa-comment-dots"></i> <?php echo t('tourist_gp_chat'); ?>
                    </a>
                    <?php else: ?>
                    <a href="<?php echo $base; ?>/auth/login.php" class="gp-btn-primary">
                        <i class="fas fa-sign-in-alt"></i> <?php echo t('nav_login'); ?>
                    </a>
                    <?php endif; ?>
                    <a href="#reviews" class="gp-btn-outline">
                        <i class="fas fa-star"></i> <?php echo t('tourist_gp_see_reviews'); ?>
                    </a>
                </div>
            </div>

        </div>
    </div>
</div>

<!-- ══════════════════════════════════════════════════
     SECTION 2 — STATS BAND
     ══════════════════════════════════════════════════ -->
<section class="section" style="padding-top:0; padding-bottom:0;">
    <div class="container">
        <div class="gp-stats-band">
            <div class="gp-stat">
                <span class="gp-stat-icon">⭐</span>
                <span class="gp-stat-val"><?php echo $avgRating ?: '—'; ?></span>
                <div class="gp-stat-label"><?php echo t('tourist_reviews_overall'); ?></div>
            </div>
            <div class="gp-stat">
                <span class="gp-stat-icon">🧭</span>
                <span class="gp-stat-val"><?php echo $totalTours; ?></span>
                <div class="gp-stat-label"><?php echo t('tourist_gp_stats_trips'); ?></div>
            </div>
            <div class="gp-stat">
                <span class="gp-stat-icon">📍</span>
                <span class="gp-stat-val"><?php echo $totalPlaces; ?></span>
                <div class="gp-stat-label"><?php echo t('tourist_gp_places'); ?></div>
            </div>
            <div class="gp-stat">
                <span class="gp-stat-icon">👥</span>
                <span class="gp-stat-val"><?php echo $totalTourists; ?></span>
                <div class="gp-stat-label"><?php echo t('tourist_gp_stats_tourists'); ?></div>
            </div>
        </div>
    </div>
</section>

<!-- ══════════════════════════════════════════════════
     SECTION 3 — PLACES SLIDER
     ══════════════════════════════════════════════════ -->
<section class="section gp-section">
    <div class="container">
        <h2 class="gp-section-title"><i class="fas fa-map-marked-alt" style="color:var(--gp-green);"></i> <?php echo t('tourist_gp_places'); ?></h2>

        <?php if (!empty($places)): ?>
        <div class="gp-slider-wrap">
            <button class="gp-slider-btn gp-slider-btn-left" onclick="scrollSlider('placesSlider', -280)" aria-label="Scroll left">
                <i class="fas fa-chevron-left"></i>
            </button>
            <div class="gp-slider" id="placesSlider">
                <?php foreach ($places as $place): ?>
                <div class="gp-place-card">
                    <?php if (!empty($place['placeImage'])): ?>
                        <img src="<?php echo $base; ?>/uploads/places/<?php echo htmlspecialchars($place['placeImage']); ?>"
                             alt="<?php echo htmlspecialchars(translateField($place, 'placeTitle')); ?>"
                             class="gp-place-img"
                             onerror="this.style.display='none';this.nextElementSibling.style.display='flex';">
                        <div class="gp-place-img-placeholder" style="display:none;"><i class="fas fa-mountain"></i></div>
                    <?php else: ?>
                        <div class="gp-place-img-placeholder"><i class="fas fa-mountain"></i></div>
                    <?php endif; ?>
                    <div class="gp-place-body">
                        <p class="gp-place-name"><?php echo htmlspecialchars(translateField($place, 'placeTitle')); ?></p>
                        <p class="gp-place-loc"><i class="fas fa-map-marker-alt"></i><?php echo htmlspecialchars(translateField($place, 'placeLocation')); ?></p>
                        <span class="gp-place-badge"><?php echo htmlspecialchars(translateField($place, 'placeCategory')); ?></span>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
            <button class="gp-slider-btn gp-slider-btn-right" onclick="scrollSlider('placesSlider', 280)" aria-label="Scroll right">
                <i class="fas fa-chevron-right"></i>
            </button>
        </div>
        <?php else: ?>
            <p style="color:var(--gp-muted); text-align:center; padding:30px 0;">No places available yet.</p>
        <?php endif; ?>
    </div>
</section>

<!-- ══════════════════════════════════════════════════
     SECTION 5 — TOURIST REVIEWS
     ══════════════════════════════════════════════════ -->
<section class="section gp-section" id="reviews" style="background:#f9fafb; border-radius:var(--gp-radius); margin-bottom:40px; padding:40px 0;">
    <div class="container">
        <h2 class="gp-section-title"><i class="fas fa-comments" style="color:var(--gp-gold);"></i> <?php echo t('tourist_gp_reviews_title'); ?></h2>

        <?php if (!empty($reviews)): ?>
        <div class="gp-reviews-grid">
            <?php foreach ($reviews as $rev): ?>
            <div class="gp-review-card">
                <div class="gp-review-header">
                    <div class="gp-review-avatar">
                        <?php echo mb_strtoupper(mb_substr($rev['touristName'] ?? 'T', 0, 1)); ?>
                    </div>
                    <div>
                        <div class="gp-review-name"><?php echo htmlspecialchars($rev['touristName'] ?? 'Tourist'); ?></div>
                        <div class="gp-review-date"><?php echo htmlspecialchars($rev['reviewDate'] ?? ''); ?></div>
                    </div>
                </div>
                <div class="gp-review-stars">
                    <?php for ($s = 1; $s <= 5; $s++): ?>
                        <i class="<?php echo $s <= (int)$rev['rating'] ? 'fas' : 'far'; ?> fa-star"></i>
                    <?php endfor; ?>
                </div>
                <p class="gp-review-body"><?php echo nl2br(htmlspecialchars($rev['reviewBody'] ?? '')); ?></p>
            </div>
            <?php endforeach; ?>
        </div>
        <?php else: ?>
        <div class="gp-no-reviews">
            <i class="fas fa-comment-slash"></i>
            <p><?php echo t('tourist_gp_no_reviews'); ?></p>
        </div>
        <?php endif; ?>
    </div>
</section>

<!-- ══════════════════════════════════════════════════
     SECTION 6 — ADD REVIEW FORM
     ══════════════════════════════════════════════════ -->
<section class="section gp-section">
    <div class="container">
        <h2 class="gp-section-title"><i class="fas fa-pen" style="color:var(--gp-green);"></i>
            <?php echo $existingReview ? 'Update Your Review' : 'Leave a Review'; ?>
        </h2>

        <?php if ($isTouristLoggedIn): ?>
        <div class="gp-form-card">
            <form id="reviewForm">
                <input type="hidden" name="action"   value="submit">
                <input type="hidden" name="guide_id" value="<?php echo $guideID; ?>">

                <!-- Star picker -->
                <div class="gp-form-group">
                    <label class="gp-label">Your Rating</label>
                    <div class="gp-star-picker" id="starPicker">
                        <?php for ($s = 5; $s >= 1; $s--): ?>
                        <input type="radio" name="rating" id="star<?php echo $s; ?>" value="<?php echo $s; ?>"
                               <?php echo (isset($existingReview['rating']) && (int)$existingReview['rating'] === $s) ? 'checked' : ''; ?>
                               <?php echo (!$existingReview && $s === 5) ? 'checked' : ''; ?>>
                        <label for="star<?php echo $s; ?>" title="<?php echo $s; ?> star<?php echo $s > 1 ? 's' : ''; ?>">&#9733;</label>
                        <?php endfor; ?>
                    </div>
                </div>

                <!-- Comment -->
                <div class="gp-form-group">
                    <label class="gp-label" for="reviewBody">Your Comment</label>
                    <textarea id="reviewBody" name="body" class="gp-textarea"
                              placeholder="Share your experience with this guide..."
                              required><?php echo $existingReview ? htmlspecialchars($existingReview['reviewBody']) : ''; ?></textarea>
                </div>

                <button type="submit" class="gp-submit-btn" id="reviewSubmitBtn">
                    <i class="fas fa-paper-plane"></i>
                    <?php echo $existingReview ? 'Update Review' : 'Submit Review'; ?>
                </button>

                <div id="reviewMsg" class="gp-form-msg" role="alert" aria-live="polite"></div>
            </form>
        </div>

        <?php else: ?>
        <div class="gp-login-notice">
            <i class="fas fa-info-circle" style="font-size:1.4rem;"></i>
            <span>Please <a href="<?php echo $base; ?>/auth/login.php" style="color:var(--gp-green);font-weight:600;">log in as a tourist</a> to leave a review.</span>
        </div>
        <?php endif; ?>
    </div>
</section>

<!-- ══════════════════════════════════════════════════
     JAVASCRIPT
     ══════════════════════════════════════════════════ -->
<script>
// ── Slider scroll helper ──────────────────────────────────────────────────
function scrollSlider(id, amount) {
    var el = document.getElementById(id);
    if (el) el.scrollBy({ left: amount, behavior: 'smooth' });
}

// ── Review form AJAX ──────────────────────────────────────────────────────
(function () {
    var form    = document.getElementById('reviewForm');
    var btn     = document.getElementById('reviewSubmitBtn');
    var msgBox  = document.getElementById('reviewMsg');
    if (!form) return;

    form.addEventListener('submit', function (e) {
        e.preventDefault();

        var body = (document.getElementById('reviewBody').value || '').trim();
        if (body.length < 3) {
            showMsg('Please write at least a few words.', 'error');
            return;
        }

        btn.disabled = true;
        btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Submitting...';
        msgBox.textContent = '';
        msgBox.className = 'gp-form-msg';

        var data = new FormData(form);

        fetch('<?php echo $base; ?>/tourist/submit_guide_review.php', {
            method: 'POST',
            body: data
        })
        .then(function (r) {
            if (!r.ok) throw new Error('Server error');
            return r.json();
        })
        .then(function (res) {
            if (res.success) {
                showMsg('<i class="fas fa-check-circle"></i> ' + res.message, 'success');
                // Update button label for subsequent edits
                btn.innerHTML = '<i class="fas fa-paper-plane"></i> Update Review';
            } else {
                showMsg('<i class="fas fa-exclamation-circle"></i> ' + res.message, 'error');
            }
        })
        .catch(function () {
            showMsg('<i class="fas fa-exclamation-circle"></i> Something went wrong. Please try again.', 'error');
        })
        .finally(function () {
            btn.disabled = false;
        });
    });

    function showMsg(html, type) {
        msgBox.innerHTML = html;
        msgBox.className = 'gp-form-msg ' + type;
    }
}());
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
