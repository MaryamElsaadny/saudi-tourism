<?php
// =============================================
// Place Details Page – Smart Tourism KSA
// =============================================
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/translations.php';
require_once __DIR__ . '/config/database.php';

// Fetch the place
$id = (int) getGet('id');

// ─── Handle AJAX Rating Submission ─────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'rate_place') {
    header('Content-Type: application/json');
    if (!isLoggedIn()) {
        echo json_encode(['success' => false, 'error' => 'You must be logged in to rate.']);
        exit;
    }

    $rating = (int) getPost('rating');
    $review_text = trim(getPost('review'));
    $userId = $_SESSION['user_id'] ?? 0;
    $userType = $_SESSION['user_role'] ?? '';

    if ($rating < 1 || $rating > 5) {
        echo json_encode(['success' => false, 'error' => 'Invalid rating value.']);
        exit;
    }

    try {
        // Upsert Rating
        $stmt = $pdo->prepare("
            INSERT INTO place_reviews (place_id, user_id, user_type, rating, review_text) 
            VALUES (?, ?, ?, ?, ?)
            ON DUPLICATE KEY UPDATE rating = VALUES(rating), review_text = VALUES(review_text)
        ");
        $stmt->execute([$id, $userId, $userType, $rating, $review_text]);

        // Recalculate Average
        $avgStmt = $pdo->prepare("SELECT AVG(rating) as avg_rating, COUNT(*) as total_ratings FROM place_reviews WHERE place_id = ?");
        $avgStmt->execute([$id]);
        $res = $avgStmt->fetch();
        $newAvg = $res['avg_rating'] ? number_format($res['avg_rating'], 1) : '0.0';

        echo json_encode(['success' => true, 'new_avg' => $newAvg, 'total' => $res['total_ratings']]);
    } catch (Throwable $e) {
        echo json_encode(['success' => false, 'error' => $e->getMessage()]);
    }
    exit;
}

$stmt = $pdo->prepare("SELECT placeID, placeTitle_en, placeTitle_ar, placeDesc_en, placeDesc_ar, placeLocation_en, placeLocation_ar, placeCategory_en, placeCategory_ar, placeImage, placeImage2, placeImage3, latitude, longitude, city_id FROM place WHERE placeID = ?");
$stmt->execute([$id]);
$place = $stmt->fetch();

if (!$place) {
    setFlash('error', 'Place not found.');
    redirect(baseUrl() . '/places.php');
}

// ─── Fetch Dynamic Stats & Relationships ──────────────────────────
// 1. Average Rating
$avgStmt = $pdo->prepare("SELECT AVG(rating) as avg_rating, COUNT(*) as total_ratings FROM place_reviews WHERE place_id = ?");
$avgStmt->execute([$id]);
$reviewData = $avgStmt->fetch();
$avgRating = $reviewData['avg_rating'] ? number_format($reviewData['avg_rating'], 1) : '0.0';
$totalRatings = $reviewData['total_ratings'] ?? 0;

// 2. City Seasons
$citySeasons = [];
if (!empty($place['city_id'])) {
    $seasonsStmt = $pdo->prepare("SELECT s.name_en, s.name_ar, s.icon FROM seasons s JOIN city_season cs ON cs.season_id = s.id WHERE cs.city_id = ?");
    $seasonsStmt->execute([$place['city_id']]);
    $citySeasons = $seasonsStmt->fetchAll(PDO::FETCH_ASSOC);
}

// 3. User's existing rating (if logged in)
$userRating = 0;
$userReviewText = '';
if (isLoggedIn()) {
    $uStmt = $pdo->prepare("SELECT rating, review_text FROM place_reviews WHERE place_id = ? AND user_id = ? AND user_type = ?");
    $uStmt->execute([$id, $_SESSION['user_id'] ?? 0, $_SESSION['user_role'] ?? '']);
    $uRev = $uStmt->fetch();
    if ($uRev) {
        $userRating = (int) $uRev['rating'];
        $userReviewText = $uRev['review_text'];
    }
}

$pageTitle = htmlspecialchars(translateField($place, 'placeTitle'));
$placeDisplayTitle = htmlspecialchars(translateField($place, 'placeTitle'));
$placeTitlePlain = translateField($place, 'placeTitle');
$hasCoords = !empty($place['latitude']) && !empty($place['longitude']);
$lat = $hasCoords ? floatval($place['latitude']) : null;
$lng = $hasCoords ? floatval($place['longitude']) : null;
$mapsUrl = $hasCoords ? 'https://www.google.com/maps?q=' . $lat . ',' . $lng : null;
$dirsUrl = $hasCoords ? 'https://www.google.com/maps/dir/?api=1&destination=' . $lat . ',' . $lng : null;

// Image URLs (null = no image uploaded for that slot)
$imageUrl = !empty($place['placeImage']) ? baseUrl() . '/uploads/places/' . $place['placeImage'] : null;
$imageTwo = !empty($place['placeImage2']) ? baseUrl() . '/uploads/places/' . $place['placeImage2'] : null;
$imageThree = !empty($place['placeImage3']) ? baseUrl() . '/uploads/places/' . $place['placeImage3'] : null;

// Show the right column only when at least one side image is present
$hasSideImages = ($imageTwo !== null || $imageThree !== null);

require_once __DIR__ . '/includes/header.php';
?>

<!-- ===================== Leaflet (only if coords) ===================== -->
<?php if ($hasCoords): ?>
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css">
<?php endif; ?>

<!-- ===================== Page Styles ===================== -->
<style>
    /* ------- Detail Page Layout ------- */
    .place-detail {
        max-width: 1200px;
        margin: 0 auto;
        padding: 0 20px;
    }

    /* ------- Title Section ------- */
    .place-detail__head {
        padding: 60px 0 40px;
        text-align: center;
    }

    .place-detail__name {
        font-family: var(--font-display);
        font-size: clamp(2rem, 5vw, 3rem);
        color: var(--primary-dark);
        margin-bottom: 10px;
        line-height: 1.2;
    }

    .place-detail__tagline {
        display: inline-block;
        font-family: var(--font-main);
        font-size: 0.95rem;
        color: var(--text-light);
        background: var(--bg-light);
        padding: 5px 18px;
        border-radius: 50px;
        letter-spacing: 0.04em;
        text-transform: uppercase;
        font-weight: 500;
    }

    /* ------- Layout Blocks ------- */
    .place-detail__hero-gallery {
        margin-bottom: 50px;
        width: 100%;
    }

    .place-detail__content-split {
        display: grid;
        grid-template-columns: 1fr 340px;
        gap: 44px;
        align-items: start;
        margin-bottom: 100px;
    }

    /* ═══════════════════════════════════════════════════════════
       IMAGE GALLERY  — aspect-ratio driven (no vh stretching)
       ═══════════════════════════════════════════════════════════
       All image containers use a fixed aspect ratio so the gallery
       height is controlled by width, not viewport height.
       This ensures:
         • 1-image places: main fills 16/9 ratio — never stretches full-screen
         • 2–3-image places: side column splits height evenly via CSS grid
         • Any image size/orientation: object-fit:cover clips neatly
         • Mobile: switches to single-column, retains 16/9 ratio per slot
    ══════════════════════════════════════════════════════════════ */

    /* Outer wrapper — just controls bottom margin */
    .place-detail__gallery {
        display: grid;
        grid-template-columns: 1fr;
        gap: 10px;
    }

    /* Two-column layout when side images exist */
    .place-detail__gallery--with-side {
        grid-template-columns: 2fr 1fr;
        align-items: stretch;
    }

    /* ── Main image ──────────────────────────────────────────── */
    /* Aspect-ratio box: always 16:9, never taller than 560px */
    .place-detail__gallery-main {
        border-radius: 20px;
        overflow: hidden;
        position: relative;
        aspect-ratio: 16 / 9;
        max-height: 560px;
        /* absolute cap on very wide screens */
        background: var(--bg-light);
    }

    .place-detail__gallery-main img,
    .place-detail__gallery-main .gallery-placeholder {
        position: absolute;
        inset: 0;
        width: 100%;
        height: 100%;
        object-fit: cover;
        display: block;
        transition: transform 0.35s ease;
    }

    .place-detail__gallery-main:hover img {
        transform: scale(1.03);
    }

    /* ── Side column ─────────────────────────────────────────── */
    /* Stretches to match the main image height via align-items:stretch */
    .place-detail__gallery-side {
        display: grid;
        gap: 10px;
        /* When one thumb: 1 row. When two: split 50/50 */
        grid-template-rows: 1fr;
    }

    /* Two thumbs → equal split */
    .place-detail__gallery-side--two {
        grid-template-rows: 1fr 1fr;
    }

    .place-detail__gallery-thumb {
        border-radius: 16px;
        overflow: hidden;
        position: relative;
        background: var(--bg-light);
        min-height: 0;
        /* prevent grid blowout */
    }

    .place-detail__gallery-thumb img,
    .place-detail__gallery-thumb .gallery-placeholder {
        position: absolute;
        inset: 0;
        width: 100%;
        height: 100%;
        object-fit: cover;
        display: block;
        transition: transform 0.35s ease;
    }

    .place-detail__gallery-thumb:hover img {
        transform: scale(1.04);
    }

    /* ── Placeholder (no image uploaded) ─────────────────────── */
    .gallery-placeholder {
        background: var(--bg-light);
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 2.5rem;
        color: var(--text-light);
    }

    /* ── Responsive ─────────────────────────────────────────── */
    /* Tablet: stack gallery into single column */
    @media (max-width: 900px) {

        .place-detail__gallery,
        .place-detail__gallery--with-side {
            grid-template-columns: 1fr;
        }

        /* On single-column the side thumbs sit below main */
        .place-detail__gallery-side,
        .place-detail__gallery-side--two {
            grid-template-rows: unset;
            grid-template-columns: 1fr 1fr;
            /* side-by-side thumbnails */
        }

        .place-detail__gallery-thumb {
            aspect-ratio: 4 / 3;
            /* fixed ratio once column-stacked */
            position: relative;
        }
    }

    /* Mobile: thumbnails stack vertically */
    @media (max-width: 540px) {

        .place-detail__gallery-side,
        .place-detail__gallery-side--two {
            grid-template-columns: 1fr;
        }

        .place-detail__gallery-thumb {
            aspect-ratio: 16 / 9;
        }
    }

    /* -- About Column -- */
    .place-detail__about-title {
        font-family: var(--font-display);
        font-size: 1.75rem;
        color: var(--primary-dark);
        margin-bottom: 22px;
    }

    .place-detail__about-text {
        font-family: var(--font-main);
        font-size: 1.02rem;
        line-height: 1.85;
        color: var(--text-dark);
    }

    .place-detail__about-text p+p {
        margin-top: 18px;
    }

    /* -- Sticky Info Card (compact) -- */
    .place-detail__info-card {
        position: sticky;
        top: 90px;
        background: var(--bg-card);
        border-radius: 20px;
        box-shadow: 0 6px 30px rgba(0, 0, 0, 0.10);
        padding: 20px 22px;
    }

    .info-card__title {
        font-family: var(--font-display);
        font-size: 1.1rem;
        color: var(--primary-dark);
        margin-bottom: 12px;
        padding-bottom: 10px;
        border-bottom: 2px solid var(--bg-light);
    }

    .info-card__row {
        display: flex;
        align-items: center;
        gap: 10px;
        padding: 8px 0;
        border-bottom: 1px solid #f0f0f0;
        font-size: 0.88rem;
        color: var(--text-dark);
    }

    .info-card__row:last-of-type {
        border-bottom: none;
    }

    .info-card__icon {
        width: 28px;
        height: 28px;
        min-width: 28px;
        border-radius: 7px;
        background: var(--bg-light);
        display: flex;
        align-items: center;
        justify-content: center;
        color: var(--primary);
        font-size: 0.78rem;
        flex-shrink: 0;
    }

    .info-card__label {
        font-size: 0.7rem;
        font-weight: 600;
        color: var(--text-light);
        text-transform: uppercase;
        letter-spacing: 0.05em;
        margin-bottom: 1px;
        line-height: 1;
    }

    .info-card__value {
        font-weight: 500;
        color: var(--text-dark);
        font-size: 0.88rem;
        line-height: 1.3;
    }

    .info-card__btns {
        display: flex;
        flex-direction: column;
        gap: 8px;
        margin-top: 14px;
    }

    .info-card__btn {
        display: flex;
        align-items: center;
        justify-content: center;
        gap: 7px;
        padding: 9px 16px;
        border-radius: 50px;
        font-family: var(--font-main);
        font-size: 0.84rem;
        font-weight: 600;
        text-decoration: none;
        transition: all 0.25s ease;
        border: none;
        cursor: pointer;
    }

    .info-card__btn--primary {
        background: var(--primary);
        color: #fff;
    }

    .info-card__btn--primary:hover {
        background: var(--primary-dark);
        color: #fff;
        transform: translateY(-2px);
        box-shadow: 0 4px 14px rgba(26, 92, 46, 0.30);
    }

    .info-card__btn--outline {
        background: transparent;
        border: 2px solid var(--primary);
        color: var(--primary);
    }

    .info-card__btn--outline:hover {
        background: var(--primary);
        color: #fff;
        transform: translateY(-2px);
    }

    /* Mini-map inside card */
    #detail-minimap {
        margin-top: 14px;
        height: 200px;
        border-radius: 12px;
        overflow: hidden;
        box-shadow: 0 2px 10px rgba(0, 0, 0, 0.10);
        position: relative;
        z-index: 400;
        background: #e8e8e8;
    }

    #detail-minimap .leaflet-pane,
    #detail-minimap .leaflet-tile,
    #detail-minimap .leaflet-marker-icon,
    #detail-minimap .leaflet-marker-shadow,
    #detail-minimap .leaflet-tile-container,
    #detail-minimap .leaflet-map-pane svg,
    #detail-minimap .leaflet-map-pane canvas,
    #detail-minimap .leaflet-zoom-box,
    #detail-minimap .leaflet-image-layer,
    #detail-minimap .leaflet-layer {
        position: absolute;
        left: 0;
        top: 0;
    }

    #detail-minimap .leaflet-container {
        overflow: hidden;
    }

    /* ------- Responsive: content split (info card) ------- */
    @media (max-width: 900px) {
        .place-detail__content-split {
            grid-template-columns: 1fr;
        }

        .place-detail__info-card {
            position: static;
        }
    }
</style>

<!-- ===================== Page Content ===================== -->
<div class="place-detail">

    <!-- 1. Title Section -->
    <div class="place-detail__head">
        <h1 class="place-detail__name"><?php echo $placeDisplayTitle; ?></h1>
        <span class="place-detail__tagline">
            <i class="fas fa-tag" style="margin-right:5px; font-size:0.8rem;"></i>
            <?php
            $catStr = translateField($place, 'placeCategory') ?: 'Attraction';
            $cats = array_map('trim', explode(',', $catStr));
            echo htmlspecialchars($cats[0] ?? $catStr);
            ?>
        </span>
    </div>

    <!-- 2. Top Gallery Section -->
    <div class="place-detail__hero-gallery">
        <?php
        // Build gallery wrapper class
        $galleryClass = 'place-detail__gallery' . ($hasSideImages ? ' place-detail__gallery--with-side' : '');
        // Build side class: --two when both extra images exist
        $sideClass = 'place-detail__gallery-side' . (($imageTwo && $imageThree) ? ' place-detail__gallery-side--two' : '');
        // Fallback placeholder URL (inline SVG data URI — no external dependency)
        $imgFallback = "this.onerror=null;this.style.opacity='0.3';";
        ?>
        <div class="<?php echo $galleryClass; ?>">

            <!-- Main image -->
            <div class="place-detail__gallery-main">
                <?php if ($imageUrl): ?>
                    <img src="<?php echo htmlspecialchars($imageUrl); ?>"
                        alt="<?php echo htmlspecialchars($placeTitlePlain); ?>" loading="eager"
                        onerror="<?php echo $imgFallback; ?>">
                <?php else: ?>
                    <div class="gallery-placeholder">
                        <i class="fas fa-image"></i>
                    </div>
                <?php endif; ?>
            </div>

            <!-- Side thumbnails (only when at least one extra image) -->
            <?php if ($hasSideImages): ?>
                <div class="<?php echo $sideClass; ?>">
                    <?php if ($imageTwo): ?>
                        <div class="place-detail__gallery-thumb">
                            <img src="<?php echo htmlspecialchars($imageTwo); ?>"
                                alt="<?php echo htmlspecialchars($placeTitlePlain); ?> – view 2" loading="lazy"
                                onerror="<?php echo $imgFallback; ?>">
                        </div>
                    <?php endif; ?>
                    <?php if ($imageThree): ?>
                        <div class="place-detail__gallery-thumb">
                            <img src="<?php echo htmlspecialchars($imageThree); ?>"
                                alt="<?php echo htmlspecialchars($placeTitlePlain); ?> – view 3" loading="lazy"
                                onerror="<?php echo $imgFallback; ?>">
                        </div>
                    <?php endif; ?>
                </div>
            <?php endif; ?>

        </div>
    </div>

    <!-- 3. Two-Column Content Split -->
    <div class="place-detail__content-split">

        <!-- Left Column: About & Reviews -->
        <div class="place-detail__left-col">
            <div class="place-detail__about">
                <h2 class="place-detail__about-title"><?php echo t('place_details_about'); ?>
                    <?php echo $placeDisplayTitle; ?>
                </h2>
                <div class="place-detail__about-text">
                    <?php
                    $desc = trim(translateField($place, 'placeDesc'));
                    if ($desc) {
                        $paras = preg_split('/\r?\n\r?\n/', $desc);
                        foreach ($paras as $para) {
                            if (trim($para) !== '') {
                                echo '<p>' . nl2br(htmlspecialchars(trim($para))) . '</p>';
                            }
                        }
                    } else {
                        echo '<p style="color:var(--text-light);font-style:italic;">' . t('place_details_no_desc') . '</p>';
                    }
                    ?>
                </div>
            </div>

            <!-- Rate this Place Section -->
            <?php if (isLoggedIn()): ?>
                <div class="rate-card"
                    style="margin-top:40px; padding:24px; background:var(--bg-card); border-radius:16px; border:1px solid #e9ecef; box-shadow:0 2px 10px rgba(0,0,0,0.03);">
                    <h3
                        style="font-family:var(--font-display); color:var(--primary-dark); margin-bottom:14px; font-size:1.3rem;">
                        <?php echo t('place_rate_title'); ?></h3>
                    <form id="ratingForm">
                        <input type="hidden" name="action" value="rate_place">
                        <div class="star-rating"
                            style="display:flex; gap:8px; font-size:1.5rem; margin-bottom:14px; cursor:pointer;">
                            <?php for ($i = 1; $i <= 5; $i++): ?>
                                <i class="fa-star <?php echo $i <= $userRating ? 'fas' : 'far'; ?>" data-val="<?php echo $i; ?>"
                                    style="color:#f59e0b; transition:0.2s;"></i>
                            <?php endfor; ?>
                        </div>
                        <input type="hidden" name="rating" id="ratingValue" value="<?php echo $userRating; ?>">
                        <textarea name="review" class="form-control" rows="3"
                            placeholder="<?php echo htmlspecialchars(t('place_rate_placeholder')); ?>"
                            style="margin-bottom:14px; font-size:0.9rem;"><?php echo htmlspecialchars($userReviewText); ?></textarea>
                        <button type="submit" class="btn btn-primary" id="submitRatingBtn"><?php echo t('place_rate_submit'); ?></button>
                        <div id="ratingMsg" style="margin-top:10px; font-size:0.85rem; font-weight:500;"></div>
                    </form>
                </div>
                <script>
                    document.querySelectorAll('.star-rating i').forEach(star => {
                        star.addEventListener('click', function () {
                            const val = parseInt(this.getAttribute('data-val'));
                            document.getElementById('ratingValue').value = val;
                            document.querySelectorAll('.star-rating i').forEach(s => {
                                if (parseInt(s.getAttribute('data-val')) <= val) {
                                    s.classList.remove('far'); s.classList.add('fas');
                                } else {
                                    s.classList.remove('fas'); s.classList.add('far');
                                }
                            });
                        });
                    });

                    document.getElementById('ratingForm').addEventListener('submit', async function (e) {
                        e.preventDefault();
                        const btn = document.getElementById('submitRatingBtn');
                        const msg = document.getElementById('ratingMsg');
                        const val = document.getElementById('ratingValue').value;
                        if (val == 0) {
                            msg.style.color = '#c62828';
                            msg.textContent = <?php echo json_encode(t('place_rate_select'), JSON_HEX_TAG | JSON_HEX_APOS | JSON_UNESCAPED_UNICODE); ?>;
                            return;
                        }
                        btn.disabled = true;
                        btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> ' + <?php echo json_encode(t('place_rate_saving'), JSON_HEX_TAG | JSON_HEX_APOS | JSON_UNESCAPED_UNICODE); ?>;

                        try {
                            const res = await fetch(window.location.href, {
                                method: 'POST',
                                body: new FormData(this)
                            });
                            const json = await res.json();
                            if (json.success) {
                                msg.style.color = '#2e7d32';
                                msg.innerHTML = '<i class="fas fa-check-circle"></i> ' + <?php echo json_encode(t('place_rate_saved'), JSON_HEX_TAG | JSON_HEX_APOS | JSON_UNESCAPED_UNICODE); ?>;
                                document.getElementById('displayAvgRating').textContent = json.new_avg;
                                var revOne = <?php echo json_encode(t('place_details_review'), JSON_HEX_TAG | JSON_HEX_APOS | JSON_UNESCAPED_UNICODE); ?>;
                                var revMany = <?php echo json_encode(t('place_details_reviews'), JSON_HEX_TAG | JSON_HEX_APOS | JSON_UNESCAPED_UNICODE); ?>;
                                document.getElementById('displayTotalRatings').textContent = '(' + json.total + ' ' + (parseInt(json.total, 10) === 1 ? revOne : revMany) + ')';
                            } else {
                                msg.style.color = '#c62828';
                                msg.textContent = json.error || <?php echo json_encode(t('place_rate_failed'), JSON_HEX_TAG | JSON_HEX_APOS | JSON_UNESCAPED_UNICODE); ?>;
                            }
                        } catch (err) {
                            msg.style.color = '#c62828';
                            msg.textContent = <?php echo json_encode(t('place_rate_network'), JSON_HEX_TAG | JSON_HEX_APOS | JSON_UNESCAPED_UNICODE); ?>;
                        }
                        btn.disabled = false;
                        btn.innerHTML = <?php echo json_encode(t('place_rate_submit'), JSON_HEX_TAG | JSON_HEX_APOS | JSON_UNESCAPED_UNICODE); ?>;
                    });
                </script>
            <?php else: ?>
                <div
                    style="margin-top:40px; padding:20px; background:#f8f9fa; border-radius:12px; border:1px solid #e9ecef; color:#666;">
                    <i class="fas fa-lock"></i> <a href="<?php echo baseUrl(); ?>/auth/login.php"
                        style="color:var(--primary); font-weight:600;"><?php echo t('place_rate_login'); ?></a> <?php echo t('place_rate_login_hint'); ?>
                </div>
            <?php endif; ?>
        </div>

        <!-- Right Column: Sticky Info Card -->
        <aside class="place-detail__info-card">
            <div class="info-card__title"><i class="fas fa-info-circle"
                    style="margin-right:8px; color:var(--secondary);"></i><?php echo t('place_details_quick_info'); ?>
            </div>

            <?php
            $locDisp = translateField($place, 'placeLocation');
            if ($locDisp !== ''): ?>
                <div class="info-card__row">
                    <div class="info-card__icon"><i class="fas fa-map-marker-alt"></i></div>
                    <div>
                        <div class="info-card__label"><?php echo t('place_details_location'); ?></div>
                        <div class="info-card__value"><?php echo htmlspecialchars($locDisp); ?></div>
                    </div>
                </div>
            <?php endif; ?>

            <?php
            $catDisp = translateField($place, 'placeCategory');
            if ($catDisp !== ''): ?>
                <div class="info-card__row">
                    <div class="info-card__icon"><i class="fas fa-tags"></i></div>
                    <div>
                        <div class="info-card__label"><?php echo t('place_details_category'); ?></div>
                        <div class="info-card__value" style="display:flex; flex-wrap:wrap; gap:4px; margin-top:4px;">
                            <?php
                            $cats = array_map('trim', explode(',', $catDisp));
                            foreach ($cats as $c):
                                if (trim($c)):
                                    ?>
                                    <span class="badge badge-info"
                                        style="font-size:0.7rem; padding:3px 8px;"><?php echo htmlspecialchars(trim($c)); ?></span>
                                    <?php
                                endif;
                            endforeach;
                            ?>
                        </div>
                    </div>
                </div>
            <?php endif; ?>

            <?php if (!empty($citySeasons)): ?>
                <div class="info-card__row">
                    <div class="info-card__icon"><i class="fas fa-cloud-sun"></i></div>
                    <div>
                        <div class="info-card__label"><?php echo t('place_details_seasons'); ?></div>
                        <div class="info-card__value" style="display:flex; flex-wrap:wrap; gap:4px; margin-top:4px;">
                            <?php foreach ($citySeasons as $season): ?>
                                <span class="badge badge-info"
                                    style="font-size:0.7rem; padding:3px 8px;"><?php echo htmlspecialchars(($season['icon'] ?? '') . ' ' . translateField($season, 'name')); ?></span>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>
            <?php endif; ?>

            <div class="info-card__row">
                <div class="info-card__icon"><i class="fas fa-star" style="color:#f59e0b"></i></div>
                <div>
                    <div class="info-card__label"><?php echo t('place_details_rating'); ?></div>
                    <div class="info-card__value" style="display:flex; align-items:center; gap:6px;">
                        <span id="displayAvgRating"
                            style="font-weight:700; color:var(--primary-dark); font-size:1.05rem;"><?php echo $avgRating; ?></span>
                        / 5.0
                        <span style="font-size:0.75rem; color:var(--text-light);"
                            id="displayTotalRatings">(<?php echo (int) $totalRatings; ?> <?php echo ((int) $totalRatings === 1) ? t('place_details_review') : t('place_details_reviews'); ?>)</span>
                    </div>
                </div>
            </div>

            <?php if ($hasCoords): ?>
                <div class="info-card__row">
                    <div class="info-card__icon"><i class="fas fa-crosshairs"></i></div>
                    <div>
                        <div class="info-card__label"><?php echo t('place_details_coords'); ?></div>
                        <div class="info-card__value" style="font-family:'Courier New',monospace;font-size:0.82rem;">
                            <?php echo number_format($lat, 5); ?>, <?php echo number_format($lng, 5); ?>
                        </div>
                    </div>
                </div>
            <?php endif; ?>

            <!-- Action Buttons -->
            <div class="info-card__btns">
                <?php if ($hasCoords): ?>
                    <a href="<?php echo $mapsUrl; ?>" target="_blank" rel="noopener noreferrer"
                        class="info-card__btn info-card__btn--primary">
                        <i class="fas fa-map-marked-alt"></i> <?php echo t('place_details_view_map'); ?>
                    </a>
                    <a href="<?php echo $dirsUrl; ?>" target="_blank" rel="noopener noreferrer"
                        class="info-card__btn info-card__btn--outline">
                        <i class="fas fa-directions"></i> <?php echo t('place_details_directions'); ?>
                    </a>
                <?php else: ?>
                    <span class="info-card__btn"
                        style="background:var(--bg-light);color:var(--text-light);cursor:default;justify-content:center;">
                        <i class="fas fa-map"></i> <?php echo t('place_details_no_location'); ?>
                    </span>
                <?php endif; ?>
            </div>

            <!-- Leaflet Mini-map -->
            <?php if ($hasCoords): ?>
                <div id="detail-minimap"></div>
            <?php endif; ?>

        </aside>

    </div><!-- /content -->

</div><!-- /place-detail -->

<?php require_once __DIR__ . '/includes/footer.php'; ?>

<!-- ===================== Leaflet JS ===================== -->
<?php if ($hasCoords): ?>
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
    <script>
        (function () {
            'use strict';
            var lat = <?php echo json_encode($lat); ?>;
            var lng = <?php echo json_encode($lng); ?>;
            var title = <?php echo json_encode($placeTitlePlain, JSON_HEX_TAG | JSON_HEX_APOS | JSON_UNESCAPED_UNICODE); ?>;

            function initMiniMap() {
                if (typeof L === 'undefined') return;
                var container = document.getElementById('detail-minimap');
                if (!container) return;

                var map = L.map('detail-minimap', {
                    center: [lat, lng],
                    zoom: 14,
                    zoomControl: true,
                    scrollWheelZoom: false,
                    dragging: true,
                    doubleClickZoom: false,
                    keyboard: false,
                    attributionControl: true
                });

                L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                    attribution: '&copy; <a href="https://www.openstreetmap.org/copyright" target="_blank">OpenStreetMap</a>',
                    maxZoom: 19
                }).addTo(map);

                L.marker([lat, lng])
                    .addTo(map)
                    .bindPopup('<strong>' + String(title).replace(/</g, '&lt;') + '</strong>');

                setTimeout(function () { map.invalidateSize(); }, 100);
                setTimeout(function () { map.invalidateSize(); }, 400);
            }

            if (document.readyState === 'loading') {
                document.addEventListener('DOMContentLoaded', initMiniMap);
            } else {
                initMiniMap();
            }
        }());
    </script>
<?php endif; ?>