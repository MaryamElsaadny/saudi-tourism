<?php
// =============================================
// Public Places Page - Smart Tourism KSA
// =============================================
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/translations.php';
require_once __DIR__ . '/config/database.php';

$pageTitle = t('places_banner');
$cat = trim(getGet('cat'));
$catLower = strtolower($cat);

if ($catLower) {
    if (pdo_has_column($pdo, 'place', 'placeCategory_en')) {
        $stmt = $pdo->prepare('SELECT placeID, placeTitle_en, placeTitle_ar, placeDesc_en, placeDesc_ar, placeImage, placeCategory_en, placeCategory_ar, latitude, longitude FROM place WHERE (is_deleted IS NULL OR is_deleted=0) AND (LOWER(placeCategory_en) = ? OR LOWER(placeCategory_en) LIKE ? OR LOWER(IFNULL(placeCategory_ar,\'\')) LIKE ?) ORDER BY placeTitle_en ASC');
        $stmt->execute([$catLower, "%$catLower%", "%$catLower%"]);
    } else {
        $stmt = $pdo->prepare('SELECT placeID, placeTitle, placeDesc, placeImage, placeCategory, latitude, longitude FROM place WHERE (is_deleted IS NULL OR is_deleted=0) AND (LOWER(placeCategory) = ? OR LOWER(placeCategory) LIKE ?) ORDER BY placeTitle ASC');
        $stmt->execute([$catLower, "%$catLower%"]);
    }
} else {
    if (pdo_has_column($pdo, 'place', 'placeTitle_en')) {
        $stmt = $pdo->query('SELECT placeID, placeTitle_en, placeTitle_ar, placeDesc_en, placeDesc_ar, placeImage, placeCategory_en, placeCategory_ar, latitude, longitude FROM place WHERE (is_deleted IS NULL OR is_deleted=0) ORDER BY placeTitle_en ASC');
    } else {
        $stmt = $pdo->query('SELECT placeID, placeTitle, placeDesc, placeImage, placeCategory, latitude, longitude FROM place WHERE (is_deleted IS NULL OR is_deleted=0) ORDER BY placeTitle ASC');
    }
}
$places = $stmt->fetchAll();

$allCategories = getAllCategories();

require_once __DIR__ . '/includes/header.php';
?>

<!-- ===================== Scoped Styles ===================== -->
<style>
/* ---- Places Card Grid ---- */
.places-grid {
    display: grid;
    grid-template-columns: repeat(3, 1fr);
    gap: 28px;
}

/* ---- Place Card ---- */
.place-card {
    background: var(--bg-card);
    border-radius: 20px;
    overflow: hidden;
    box-shadow: 0 4px 20px rgba(0, 0, 0, 0.08);
    transition: transform 0.3s ease, box-shadow 0.3s ease;
    cursor: pointer;
}

.place-card:hover {
    transform: translateY(-6px);
    box-shadow: 0 12px 40px rgba(0, 0, 0, 0.16);
}

/* ---- Image Wrapper & Overlay ---- */
.place-card__img-wrap {
    position: relative;
    width: 100%;
    aspect-ratio: 16 / 9;
    overflow: hidden;
}

.place-card__img-wrap img,
.place-card__img-wrap .place-card__placeholder {
    width: 100%;
    height: 100%;
    object-fit: cover;
    display: block;
    transition: transform 0.3s ease;
}

.place-card__placeholder {
    background: var(--bg-light);
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 2.5rem;
    color: var(--text-light);
}

.place-card:hover .place-card__img-wrap img {
    transform: scale(1.05);
}

/* ---- Hover Overlay ---- */
.place-card__overlay {
    position: absolute;
    inset: 0;
    background: rgba(0, 0, 0, 0.45);
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: center;
    gap: 12px;
    opacity: 0;
    transition: opacity 0.3s ease;
}

.place-card:hover .place-card__overlay {
    opacity: 1;
}

/* ---- Overlay Buttons ---- */
.place-card__btn {
    display: inline-flex;
    align-items: center;
    gap: 7px;
    padding: 10px 22px;
    border-radius: 50px;
    font-family: var(--font-main);
    font-size: 0.85rem;
    font-weight: 600;
    text-decoration: none;
    cursor: pointer;
    border: none;
    transition: background 0.25s ease, transform 0.2s ease;
    white-space: nowrap;
}

.place-card__btn--view {
    background: rgba(255, 255, 255, 0.92);
    color: var(--primary-dark);
}

.place-card__btn--view:hover {
    background: #ffffff;
    color: var(--primary-dark);
    transform: translateY(-2px);
}

.place-card__btn--map {
    background: rgba(255, 255, 255, 0.15);
    color: #ffffff;
    border: 1.5px solid rgba(255, 255, 255, 0.6);
    backdrop-filter: blur(4px);
}

.place-card__btn--map:hover {
    background: rgba(255, 255, 255, 0.28);
    color: #ffffff;
    transform: translateY(-2px);
}

/* ---- Card Title ---- */
.place-card__title {
    padding: 14px 18px 16px;
    font-family: var(--font-main);
    font-weight: 700;
    font-size: 1rem;
    color: var(--primary-dark);
    letter-spacing: 0.01em;
    line-height: 1.4;
}

/* ---- Responsive ---- */
@media (max-width: 991px) {
    .places-grid {
        grid-template-columns: repeat(2, 1fr);
        gap: 24px;
    }
}

@media (max-width: 639px) {
    .places-grid {
        grid-template-columns: 1fr;
        gap: 20px;
    }
}
</style>

<!-- ===================== Banner ===================== -->
<div class="page-banner" style="background-image: url('<?php echo photoUrl("PLACES.jpeg"); ?>');">
    <h1><?php echo $catLower ? getCategoryLabel($catLower) . ' ' . t('places_banner_cat') : t('places_banner'); ?></h1>
</div>

<!-- ===================== Category Filter Bar ===================== -->
<section style="background:#f8faf8;border-bottom:1px solid #e2e8f0;padding:18px 0">
    <div class="container" style="display:flex;flex-wrap:wrap;gap:10px;align-items:center">
        <a href="<?php echo $base; ?>/places.php"
           class="btn btn-sm <?php echo !$catLower ? 'btn-primary' : 'btn-outline'; ?>"
           style="border-radius:30px">
            <?php echo t('cat_all'); ?>
        </a>
        <?php foreach ($allCategories as $c): ?>
        <a href="<?php echo $base; ?>/places.php?cat=<?php echo $c['key']; ?>"
           class="btn btn-sm <?php echo $catLower === $c['key'] ? 'btn-primary' : 'btn-outline'; ?>"
           style="border-radius:30px">
            <?php echo htmlspecialchars($c['label']); ?>
        </a>
        <?php endforeach; ?>
    </div>
</section>

<!-- ===================== Cards Section ===================== -->
<section class="section">
    <div class="container">

        <?php if ($catLower): ?>
        <div class="mb-20">
            <a href="<?php echo $base; ?>/places.php" class="btn btn-outline btn-sm">
                <i class="fas fa-arrow-<?php echo $isRtl ? 'right' : 'left'; ?>"></i>
                <?php echo t('places_all_btn'); ?>
            </a>
        </div>
        <?php endif; ?>


        <?php if (!empty($places)): ?>
        <div class="places-grid">
            <?php foreach ($places as $place):
        $placeId = (int)$place['placeID'];
        $title = htmlspecialchars(translateField($place, 'placeTitle'));
        $image = $place['placeImage'];
        $hasCoords = !empty($place['latitude']) && !empty($place['longitude']);
        $lat = $hasCoords ? floatval($place['latitude']) : null;
        $lng = $hasCoords ? floatval($place['longitude']) : null;
        $mapsUrl = $hasCoords ? 'https://www.google.com/maps?q=' . $lat . ',' . $lng : null;
        $detailUrl = $base . '/place-details.php?id=' . $placeId;
?>
            <div class="place-card">

                <!-- Image + Hover Overlay -->
                <div class="place-card__img-wrap">
                    <?php if ($image): ?>
                        <img src="<?php echo $base; ?>/uploads/places/<?php echo $image; ?>"
                             alt="<?php echo $title; ?>">
                    <?php
        else: ?>
                        <div class="place-card__placeholder">
                            <i class="fas fa-map-marker-alt"></i>
                        </div>
                    <?php
        endif; ?>

                    <div class="place-card__overlay">
                        <a href="<?php echo $detailUrl; ?>" class="place-card__btn place-card__btn--view">
                            <i class="fas fa-eye"></i>
                            <?php echo t('place_view_place'); ?>
                        </a>
                        <?php if ($hasCoords): ?>
                        <a href="<?php echo $mapsUrl; ?>"
                           target="_blank"
                           rel="noopener noreferrer"
                           class="place-card__btn place-card__btn--map">
                            <i class="fas fa-map-marked-alt"></i>
                            <?php echo t('place_view_location'); ?>
                        </a>
                        <?php
        endif; ?>
                    </div>
                </div>

                <!-- Place Name Only -->
                <div class="place-card__title"><?php echo $title; ?></div>

            </div>
            <?php
    endforeach; ?>
        </div>

        <?php
else: ?>
        <div class="empty-state">
            <i class="fas fa-map-marked-alt"></i>
            <p><?php echo t('places_empty'); ?><?php echo $cat ? ' ' . t('places_empty_cat') : ''; ?>.</p>
        </div>
        <?php
endif; ?>

    </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
