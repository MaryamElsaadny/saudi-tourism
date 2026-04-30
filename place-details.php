<?php
// =============================================
// Place Details Page – Smart Tourism KSA
// =============================================
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/config/database.php';

// Fetch the place
$id = (int)getGet('id');
$stmt = $pdo->prepare("SELECT * FROM place WHERE placeID = ?");
$stmt->execute([$id]);
$place = $stmt->fetch();

if (!$place) {
    setFlash('error', 'Place not found.');
    redirect(baseUrl() . '/places.php');
}

$pageTitle = htmlspecialchars($place['placeTitle']);
$hasCoords = !empty($place['latitude']) && !empty($place['longitude']);
$lat = $hasCoords ? floatval($place['latitude']) : null;
$lng = $hasCoords ? floatval($place['longitude']) : null;
$mapsUrl = $hasCoords ? 'https://www.google.com/maps?q=' . $lat . ',' . $lng : null;
$dirsUrl = $hasCoords ? 'https://www.google.com/maps/dir/?api=1&destination=' . $lat . ',' . $lng : null;

// Image URLs (null = no image uploaded for that slot)
$imageUrl   = !empty($place['placeImage']) ? baseUrl() . '/uploads/places/' . $place['placeImage'] : null;
$imageTwo   = !empty($place['placeImage2']) ? baseUrl() . '/uploads/places/' . $place['placeImage2'] : null;
$imageThree = !empty($place['placeImage3']) ? baseUrl() . '/uploads/places/' . $place['placeImage3'] : null;

// Show the right column only when at least one side image is present
$hasSideImages = ($imageTwo !== null || $imageThree !== null);

require_once __DIR__ . '/includes/header.php';
?>

<!-- ===================== Leaflet (only if coords) ===================== -->
<?php if ($hasCoords): ?>
<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css">
<?php
endif; ?>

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

/* ------- 3-Image Gallery ------- */
/* Default: full-width single image (no side panel) */
.place-detail__gallery {
    display: grid;
    grid-template-columns: 1fr;
    gap: 16px;
    margin-bottom: 60px;
}

/* When side images are present: 67 / 33 split */
.place-detail__gallery--with-side {
    grid-template-columns: 2fr 1fr;
}

.place-detail__gallery-main {
    border-radius: 20px;
    overflow: hidden;
    aspect-ratio: 4 / 3;
}

.place-detail__gallery-main img,
.place-detail__gallery-main .gallery-placeholder {
    width: 100%;
    height: 100%;
    object-fit: cover;
    display: block;
}

.place-detail__gallery-side {
    display: flex;
    flex-direction: column;
    gap: 16px;
}

.place-detail__gallery-thumb {
    flex: 1;
    border-radius: 20px;
    overflow: hidden;
    min-height: 0;
}

.place-detail__gallery-thumb img,
.place-detail__gallery-thumb .gallery-placeholder {
    width: 100%;
    height: 100%;
    object-fit: cover;
    display: block;
}

.gallery-placeholder {
    background: var(--bg-light);
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 2.5rem;
    color: var(--text-light);
}

/* ------- Two-Column Content ------- */
.place-detail__content {
    display: grid;
    grid-template-columns: 1fr 340px;
    gap: 44px;
    align-items: start;
    margin-bottom: 100px;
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
    max-width: 680px;
}

.place-detail__about-text p + p {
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
    height: 200px;          /* must be non-zero for Leaflet to render tiles */
    border-radius: 12px;
    overflow: hidden;
    box-shadow: 0 2px 10px rgba(0,0,0,0.10);
    position: relative;     /* Leaflet tile panes are position:absolute */
    z-index: 0;
    background: #e8e8e8;    /* visible while tiles load */
}

/* ---- Leaflet internal elements must be position:absolute ---- */
/* Without these rules tiles render at position 0,0 and appear blank */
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
#detail-minimap .leaflet-container { overflow: hidden; }

/* ------- Responsive ------- */
@media (max-width: 900px) {
    .place-detail__content {
        grid-template-columns: 1fr;
    }
    .place-detail__info-card {
        position: static;
    }
    /* Gallery: main image on top, side images in a row below */
    .place-detail__gallery,
    .place-detail__gallery--with-side {
        grid-template-columns: 1fr;
    }
    .place-detail__gallery-side {
        flex-direction: row;
    }
    .place-detail__gallery-thumb {
        aspect-ratio: 4 / 3;
    }
}

@media (max-width: 640px) {
    .place-detail__gallery-side {
        flex-direction: column;
    }
    .place-detail__gallery-thumb {
        aspect-ratio: 4 / 3;
    }
}
</style>

<!-- ===================== Page Content ===================== -->
<div class="place-detail">

    <!-- 1. Title Section -->
    <div class="place-detail__head">
        <h1 class="place-detail__name"><?php echo htmlspecialchars($place['placeTitle']); ?></h1>
        <span class="place-detail__tagline">
            <i class="fas fa-tag" style="margin-right:5px; font-size:0.8rem;"></i>
            <?php echo htmlspecialchars($place['placeCategory'] ?? 'Attraction'); ?>
        </span>
    </div>

    <!-- 2. 3-Image Gallery -->
    <?php
// Apply the wider left-column modifier only when side images exist
$galleryClass = 'place-detail__gallery' . ($hasSideImages ? ' place-detail__gallery--with-side' : '');
?>
    <div class="<?php echo $galleryClass; ?>">

        <!-- Large Left Image (main / primary) -->
        <div class="place-detail__gallery-main">
            <?php if ($imageUrl): ?>
                <img src="<?php echo $imageUrl; ?>" alt="<?php echo htmlspecialchars($place['placeTitle']); ?>">
            <?php
else: ?>
                <div class="gallery-placeholder" style="aspect-ratio:4/3;">
                    <i class="fas fa-image"></i>
                </div>
            <?php
endif; ?>
        </div>

        <!-- Two Smaller Right Images — only rendered when at least one exists -->
        <?php if ($hasSideImages): ?>
        <div class="place-detail__gallery-side">

            <?php if ($imageTwo): ?>
            <div class="place-detail__gallery-thumb">
                <img src="<?php echo $imageTwo; ?>" alt="<?php echo htmlspecialchars($place['placeTitle']); ?> – view 2">
            </div>
            <?php
    endif; ?>

            <?php if ($imageThree): ?>
            <div class="place-detail__gallery-thumb">
                <img src="<?php echo $imageThree; ?>" alt="<?php echo htmlspecialchars($place['placeTitle']); ?> – view 3">
            </div>
            <?php
    endif; ?>

        </div>
        <?php
endif; ?>

    </div><!-- /gallery -->

    <!-- 3. Two-Column Content -->
    <div class="place-detail__content">

        <!-- Left: About -->
        <div class="place-detail__about">
            <h2 class="place-detail__about-title"><?php echo t('place_details_about'); ?> <?php echo htmlspecialchars($place['placeTitle']); ?></h2>
            <div class="place-detail__about-text">
                <?php
$desc = trim($place['placeDesc'] ?? '');
if ($desc) {
    // Split on double newline for paragraphs; fall back to single block.
    $paras = preg_split('/\r?\n\r?\n/', $desc);
    foreach ($paras as $para) {
        if (trim($para) !== '') {
            echo '<p>' . nl2br(htmlspecialchars(trim($para))) . '</p>';
        }
    }
}
else {
    echo '<p style="color:var(--text-light);font-style:italic;">' . t('place_details_no_desc') . '</p>';
}
?>
            </div>
        </div>

        <!-- Right: Sticky Info Card -->
        <aside class="place-detail__info-card">
            <div class="info-card__title"><i class="fas fa-info-circle" style="margin-right:8px; color:var(--secondary);"></i><?php echo t('place_details_quick_info'); ?></div>

            <?php if (!empty($place['placeLocation'])): ?>
            <div class="info-card__row">
                <div class="info-card__icon"><i class="fas fa-map-marker-alt"></i></div>
                <div>
                    <div class="info-card__label"><?php echo t('place_details_location'); ?></div>
                    <div class="info-card__value"><?php echo htmlspecialchars($place['placeLocation']); ?></div>
                </div>
            </div>
            <?php
endif; ?>

            <?php if (!empty($place['openingHours'])): ?>
            <div class="info-card__row">
                <div class="info-card__icon"><i class="fas fa-clock"></i></div>
                <div>
                    <div class="info-card__label"><?php echo t('place_details_hours'); ?></div>
                    <div class="info-card__value"><?php echo htmlspecialchars($place['openingHours']); ?></div>
                </div>
            </div>
            <?php
endif; ?>

            <?php if (!empty($place['placeCategory'])): ?>
            <div class="info-card__row">
                <div class="info-card__icon"><i class="fas fa-tag"></i></div>
                <div>
                    <div class="info-card__label"><?php echo t('place_details_category'); ?></div>
                    <div class="info-card__value"><?php echo htmlspecialchars($place['placeCategory']); ?></div>
                </div>
            </div>
            <?php
endif; ?>

            <div class="info-card__row">
                <div class="info-card__icon"><i class="fas fa-star" style="color:#f59e0b"></i></div>
                <div>
                    <div class="info-card__label">Rating</div>
                    <div class="info-card__value"><?php echo number_format($place['avg_rating'] ?: 4.5, 1); ?> / 5.0</div>
                </div>
            </div>

            <div class="info-card__row">
                <div class="info-card__icon"><i class="fas fa-hourglass-half"></i></div>
                <div>
                    <div class="info-card__label">Est. Duration</div>
                    <div class="info-card__value"><?php echo number_format($place['duration_hours'] ?: 2, 1); ?> Hours</div>
                </div>
            </div>

            <?php if (!empty($place['ticketPrice'])): ?>
            <div class="info-card__row">
                <div class="info-card__icon"><i class="fas fa-ticket-alt"></i></div>
                <div>
                    <div class="info-card__label"><?php echo t('place_details_ticket'); ?></div>
                    <div class="info-card__value">
                        <?php
    $rawPrice = trim($place['ticketPrice']);
    $isFree = (strtolower($rawPrice) === 'free' || $rawPrice === '0');
    if ($isFree): ?>
                            <span class="price" data-price="Free"><?php echo t('event_free'); ?></span>
                        <?php
    else: ?>
                            <span class="price" data-price="<?php echo htmlspecialchars($rawPrice); ?>"><?php echo htmlspecialchars($rawPrice); ?></span>
                        <?php
    endif; ?>
                    </div>
                </div>
            </div>
            <?php
endif; ?>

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
            <?php
endif; ?>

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
                <?php
else: ?>
                <span class="info-card__btn" style="background:var(--bg-light);color:var(--text-light);cursor:default;justify-content:center;">
                    <i class="fas fa-map"></i> <?php echo t('place_details_no_location'); ?>
                </span>
                <?php
endif; ?>
            </div>

            <!-- Leaflet Mini-map -->
            <?php if ($hasCoords): ?>
            <div id="detail-minimap"></div>
            <?php
endif; ?>

        </aside>

    </div><!-- /content -->

</div><!-- /place-detail -->

<?php require_once __DIR__ . '/includes/footer.php'; ?>

<!-- ===================== Leaflet JS ===================== -->
<?php if ($hasCoords): ?>
<!-- No integrity attr: avoids SRI mismatch on CDN edge caches (same reason as add-place.php) -->
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
<script>
(function () {
    'use strict';

    var lat   = <?php echo json_encode($lat); ?>;
    var lng   = <?php echo json_encode($lng); ?>;
    var title = <?php echo json_encode(htmlspecialchars($place['placeTitle'], ENT_QUOTES)); ?>;

    function initMiniMap() {
        // Guard: L must be defined (CDN load failure)
        if (typeof L === 'undefined') return;

        var container = document.getElementById('detail-minimap');
        if (!container) return;

        var map = L.map('detail-minimap', {
            center: [lat, lng],
            zoom: 14,
            zoomControl:      false,
            scrollWheelZoom:  false,
            dragging:         false,
            doubleClickZoom:  false,
            keyboard:         false,
            attributionControl: true
        });

        L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
            attribution: '&copy; <a href="https://www.openstreetmap.org/copyright" target="_blank">OpenStreetMap</a>',
            maxZoom: 19
        }).addTo(map);

        var redIcon = L.icon({
            iconUrl:     'https://raw.githubusercontent.com/pointhi/leaflet-color-markers/master/img/marker-icon-2x-red.png',
            shadowUrl:   'https://cdnjs.cloudflare.com/ajax/libs/leaflet/1.9.4/images/marker-shadow.png',
            iconSize:    [25, 41],
            iconAnchor:  [12, 41],
            popupAnchor: [1, -34],
            shadowSize:  [41, 41]
        });

        L.marker([lat, lng], { icon: redIcon })
         .addTo(map)
         .bindPopup('<strong>' + title + '</strong>');

        // Force Leaflet to re-measure the container after the sticky card
        // has finished its layout pass. Without this, tiles don't appear
        // when the map is inside a position:sticky element.
        setTimeout(function () { map.invalidateSize(); }, 250);
    }

    // Run after full DOM parse so the container has a real height
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initMiniMap);
    } else {
        initMiniMap();
    }
}());
</script>
<?php
endif; ?>
