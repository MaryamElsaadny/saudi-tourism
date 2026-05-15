<?php
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/translations.php';
require_once __DIR__ . '/config/database.php';

$pageTitle = t('gallery_page_title');

// Load destination categories from DB (same as Destinations system)
$dbCats = [];
try {
    $dbCats = $pdo->query("SELECT id, name_en, name_ar FROM categories ORDER BY name_en")->fetchAll(PDO::FETCH_ASSOC);
} catch (Throwable $e) {
    $dbCats = [];
}
$CATEGORIES = [];
foreach ($dbCats as $dc) {
    $CATEGORIES[strtolower($dc['name_en'])] = translateField($dc, 'name');
}
if (empty($CATEGORIES)) {
    $CATEGORIES = ['general' => 'General'];
}

$catColors = ['adventure' => '#d97706', 'entertainment' => '#7c3aed', 'heritage' => '#92400e', 'marine' => '#0891b2', 'natural' => '#16a34a', 'religious' => '#059669', 'shopping' => '#db2777', 'general' => '#64748b'];
$catIcons = ['adventure' => 'fa-mountain', 'entertainment' => 'fa-star', 'heritage' => 'fa-landmark', 'marine' => 'fa-water', 'natural' => 'fa-leaf', 'religious' => 'fa-mosque', 'shopping' => 'fa-shopping-bag', 'general' => 'fa-image'];

// Load cities for the city filter dropdown
$allCities = [];
try {
    $allCities = $pdo->query("SELECT id, name_en, name_ar FROM cities ORDER BY name_en")->fetchAll(PDO::FETCH_ASSOC);
} catch (Throwable $e) {
    $allCities = [];
}

// Load ALL photos server-side for initial render (no city/category filter — AJAX handles subsequent filtering)
try {
    $initStmt = $pdo->query("
        SELECT p.*, pl.placeTitle_en, pl.placeTitle_ar, pl.placeID AS linkedPlaceID, pl.city_id AS placeCityId,
               gt.tripTitle_en, gt.tripTitle_ar, gt.tripID AS gTripID
        FROM photo p
        LEFT JOIN place     pl ON pl.placeID = p.placeID
        LEFT JOIN grouptrip gt ON gt.tripID  = p.trip_id
        ORDER BY p.photoID DESC
    ");
    $allPhotos = $initStmt->fetchAll(PDO::FETCH_ASSOC);
} catch (Throwable $e) {
    $allPhotos = [];
}

// Group by category for the initial "All Photos" grouped view
$byCategory = [];
foreach ($allPhotos as $ph) {
    $c = $ph['category'] ?? 'general';
    $byCategory[$c][] = $ph;
}

require_once __DIR__ . '/includes/header.php';
?>
<style>
    /* ── Gallery Page Styles ── */
    .sg-hero {
        background-image: url('<?php echo photoUrl("صور.png"); ?>');
        background-size: cover;
        background-position: center;
    }

    .sg-filter-wrap {
        background: #fff;
        border-radius: 20px;
        box-shadow: 0 4px 24px rgba(0, 0, 0, .08);
        padding: 20px 24px;
        margin-bottom: 28px;
    }

    .sg-filter-row {
        display: flex;
        gap: 10px;
        align-items: center;
        flex-wrap: wrap;
    }

    .sg-filter-label {
        font-size: .72rem;
        font-weight: 800;
        text-transform: uppercase;
        letter-spacing: .08em;
        color: #6b7280;
        white-space: nowrap;
    }

    .sg-filter-btn {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        padding: 9px 18px;
        border-radius: 20px;
        border: 2px solid #e2e8f0;
        background: #fff;
        font-size: .85rem;
        font-weight: 600;
        cursor: pointer;
        text-decoration: none;
        color: #64748b;
        transition: all .18s;
        white-space: nowrap;
    }

    .sg-filter-btn.active,
    .sg-filter-btn:hover {
        border-color: var(--primary);
        background: var(--primary);
        color: #fff;
    }

    .sg-city-select {
        padding: 9px 14px;
        border-radius: 20px;
        border: 2px solid #e2e8f0;
        background: #fff;
        font-size: .85rem;
        font-weight: 600;
        color: #374151;
        cursor: pointer;
        outline: none;
        transition: border-color .18s;
        appearance: none;
        min-width: 160px;
    }

    .sg-city-select:focus {
        border-color: var(--primary);
        box-shadow: 0 0 0 3px rgba(26, 92, 46, .1);
    }

    .sg-city-select.active-filter {
        border-color: var(--primary);
        background: var(--primary);
        color: #fff;
    }

    .sg-divider {
        height: 1px;
        background: #e5e7eb;
        margin: 14px 0;
    }

    /* Cards */
    .sg-cat-badge {
        display: inline-flex;
        align-items: center;
        gap: 4px;
        padding: 4px 10px;
        border-radius: 12px;
        font-size: .7rem;
        font-weight: 700;
        color: #fff;
        position: absolute;
        top: 10px;
        left: 10px;
        z-index: 2;
    }

    .sg-card {
        position: relative;
        border-radius: 16px;
        overflow: hidden;
        box-shadow: 0 4px 18px rgba(0, 0, 0, .1);
        transition: transform .22s, box-shadow .22s;
        cursor: pointer;
    }

    .sg-card:hover {
        transform: translateY(-4px);
        box-shadow: 0 12px 36px rgba(0, 0, 0, .18);
    }

    .sg-card img {
        width: 100%;
        height: 240px;
        object-fit: cover;
        display: block;
        transition: transform .35s;
    }

    .sg-card:hover img {
        transform: scale(1.06);
    }

    .sg-overlay {
        position: absolute;
        inset: 0;
        background: linear-gradient(transparent 35%, rgba(0, 0, 0, .82));
        padding: 14px;
        display: flex;
        flex-direction: column;
        justify-content: flex-end;
        opacity: 0;
        transition: opacity .22s;
    }

    .sg-card:hover .sg-overlay {
        opacity: 1;
    }

    .sg-card-title {
        font-size: .9rem;
        font-weight: 700;
        color: #fff;
        margin-bottom: 4px;
        line-height: 1.3;
    }

    .sg-card-loc {
        font-size: .75rem;
        color: rgba(255, 255, 255, .8);
        display: flex;
        align-items: center;
        gap: 4px;
        margin-bottom: 4px;
    }

    /* Linked content chips */
    .sg-linked-chip {
        display: inline-flex;
        align-items: center;
        gap: 5px;
        padding: 4px 10px;
        border-radius: 8px;
        font-size: .72rem;
        font-weight: 600;
        background: rgba(255, 255, 255, .18);
        color: #fff;
        text-decoration: none;
        margin-top: 3px;
        transition: background .15s;
        border: 1px solid rgba(255, 255, 255, .25);
    }

    .sg-linked-chip:hover {
        background: rgba(255, 255, 255, .32);
        color: #fff;
    }

    .sg-linked-chips {
        display: flex;
        flex-direction: column;
        gap: 4px;
        margin-top: 6px;
    }

    .sg-linked-label {
        font-size: .68rem;
        color: rgba(255, 255, 255, .65);
        margin-bottom: 2px;
    }

    .sg-section-head {
        display: flex;
        align-items: center;
        gap: 12px;
        margin-bottom: 18px;
        margin-top: 36px;
    }

    .sg-section-icon {
        width: 36px;
        height: 36px;
        border-radius: 10px;
        display: flex;
        align-items: center;
        justify-content: center;
        color: #fff;
        flex-shrink: 0;
    }

    .sg-section-title {
        font-size: 1.1rem;
        font-weight: 800;
        color: var(--primary-dark);
    }

    .sg-grid {
        display: grid;
        grid-template-columns: repeat(auto-fill, minmax(260px, 1fr));
        gap: 20px;
    }

    /* AJAX loading state */
    .sg-gallery-area {
        transition: opacity .25s;
    }

    .sg-gallery-area.loading {
        opacity: .45;
        pointer-events: none;
    }

    /* Empty state */
    .sg-empty {
        text-align: center;
        padding: 60px 20px;
        color: var(--text-light);
    }

    .sg-empty i {
        font-size: 3rem;
        opacity: .3;
        display: block;
        margin-bottom: 14px;
    }

    /* Lightbox */
    #sg-lightbox {
        display: none;
        position: fixed;
        inset: 0;
        z-index: 9999;
        background: rgba(0, 0, 0, .92);
        align-items: center;
        justify-content: center;
        flex-direction: column;
    }

    #sg-lightbox.open {
        display: flex;
    }

    #sg-lightbox img {
        max-width: 88vw;
        max-height: 78vh;
        border-radius: 12px;
        object-fit: contain;
    }

    #sg-lightbox-caption {
        color: #fff;
        margin-top: 12px;
        font-size: .9rem;
        opacity: .85;
        text-align: center;
    }

    #sg-lightbox-links {
        margin-top: 10px;
        display: flex;
        gap: 10px;
        flex-wrap: wrap;
        justify-content: center;
    }

    .sg-lb-link {
        display: inline-flex;
        align-items: center;
        gap: 5px;
        padding: 6px 16px;
        border-radius: 8px;
        font-size: .8rem;
        font-weight: 600;
        background: rgba(255, 255, 255, .15);
        color: #fff;
        text-decoration: none;
        border: 1px solid rgba(255, 255, 255, .3);
        transition: background .15s;
    }

    .sg-lb-link:hover {
        background: rgba(255, 255, 255, .28);
        color: #fff;
    }

    #sg-lb-close {
        position: absolute;
        top: 18px;
        right: 22px;
        color: #fff;
        font-size: 1.8rem;
        cursor: pointer;
        opacity: .7;
        transition: opacity .15s;
        background: none;
        border: none;
    }

    #sg-lb-close:hover {
        opacity: 1;
    }

    /* Lightbox desc */
    #sg-lightbox-desc {
        color: rgba(255, 255, 255, .72);
        font-size: .82rem;
        margin-top: 6px;
        text-align: center;
        max-width: 600px;
        line-height: 1.5;
    }

    /* Card desc */
    .sg-card-desc {
        font-size: .72rem;
        color: rgba(255, 255, 255, .7);
        margin-bottom: 5px;
        line-height: 1.4;
        display: -webkit-box;
        -webkit-line-clamp: 2;
        -webkit-box-orient: vertical;
        overflow: hidden;
    }

    @media(max-width:640px) {
        .sg-filter-row {
            flex-direction: column;
            align-items: flex-start;
        }

        .sg-city-select {
            width: 100%;
        }
    }
</style>

<div class="page-banner sg-hero">
    <h1>✨ <?php echo t('gallery_hero'); ?></h1>
    <p style="color:rgba(255,255,255,.85);font-size:1rem;margin-top:8px;">Discover Saudi Arabia through stunning imagery
    </p>
</div>

<section class="section" style="background:var(--bg-light);">
    <div class="container">

        <!-- ── FILTER BAR ── -->
        <div class="sg-filter-wrap">
            <!-- City filter row -->
            <div class="sg-filter-row" style="margin-bottom:14px;">
                <span class="sg-filter-label"><i class="fas fa-city"></i> City</span>
                <select id="sg-city-select" class="sg-city-select">
                    <option value="">All Cities</option>
                    <?php foreach ($allCities as $city): ?>
                    <option value="<?php echo htmlspecialchars($city['name_en']); ?>">
                            <?php echo htmlspecialchars(translateField($city, 'name')); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="sg-divider"></div>
            <!-- Category filter row -->
            <div class="sg-filter-row">
                <span class="sg-filter-label"><i class="fas fa-th"></i> Category</span>
                <button class="sg-filter-btn active" data-cat="" id="sg-cat-all">
                    <i class="fas fa-th"></i> <?php echo t('gallery_all_photos'); ?>
                </button>
                <?php foreach ($CATEGORIES as $k => $v): ?>
                    <button class="sg-filter-btn" data-cat="<?php echo $k; ?>">
                        <i class="fas <?php echo $catIcons[$k]; ?>"></i> <?php echo $v; ?>
                    </button>
                <?php endforeach; ?>
            </div>
            <!-- Active filter summary -->
            <div id="sg-filter-summary" style="margin-top:12px;font-size:.82rem;color:#6b7280;display:none;">
                <i class="fas fa-filter" style="margin-right:4px;"></i>
                <span id="sg-filter-text"></span>
                <button onclick="clearAllFilters()"
                    style="margin-left:10px;background:none;border:none;color:var(--primary);font-size:.82rem;font-weight:700;cursor:pointer;text-decoration:underline;"><?php echo t('gallery_clear_filters'); ?></button>
            </div>
        </div>

        <!-- ── GALLERY AREA (dynamically updated) ── -->
        <div id="sg-gallery-area" class="sg-gallery-area">
            <?php if (empty($allPhotos)): ?>
                <div class="sg-empty">
                    <i class="fas fa-images"></i>
                    <p><?php echo t('gallery_empty'); ?></p>
                </div>
            <?php else: ?>
                <!-- Grouped by category initial view -->
                <?php foreach ($CATEGORIES as $catKey => $catLabel):
                    if (empty($byCategory[$catKey]))
                        continue;
                    $color = $catColors[$catKey];
                    $icon = $catIcons[$catKey];
                    ?>
                    <div class="sg-section-head">
                        <div class="sg-section-icon" style="background:<?php echo $color; ?>;">
                            <i class="fas <?php echo $icon; ?>"></i>
                        </div>
                        <div style="flex:1;">
                            <div class="sg-section-title"><?php echo $catLabel; ?></div>
                            <div style="font-size:.78rem;color:#94a3b8;"><?php
                                $catPhotoN = count($byCategory[$catKey]);
                                echo $catPhotoN === 1
                                    ? sprintf(t('gallery_photo_count_one'), $catPhotoN)
                                    : sprintf(t('gallery_photo_count'), $catPhotoN);
                            ?></div>
                        </div>
                        <button class="sg-filter-btn" style="font-size:.78rem;padding:6px 14px;"
                            onclick="setCategoryFilter('<?php echo $catKey; ?>')">
                            <?php echo t('gallery_see_all'); ?> <i class="fas fa-arrow-<?php echo isArabic() ? 'left' : 'right'; ?>" style="margin-<?php echo isArabic() ? 'right' : 'left'; ?>:3px;"></i>
                        </button>
                    </div>
                    <div class="sg-grid" style="margin-bottom:32px;">
                        <?php foreach (array_slice($byCategory[$catKey], 0, 6) as $ph):
                            $title = localizedPhotoTitle($ph);
                            if ($title === '') {
                                $title = t('gallery_default_title');
                            }
                            $photoDesc = localizedPhotoDescription($ph);
                            $pFile = htmlspecialchars($ph['photoFile']);
                            $hasPlace = !empty($ph['linkedPlaceID']);
                            $hasTrip = !empty($ph['gTripID']);
                            ?>
                            <div class="sg-card" onclick="openLightbox(<?php echo (int) $ph['photoID']; ?>)">
                                <img src="<?php echo $base; ?>/uploads/photos/<?php echo $pFile; ?>"
                                    alt="<?php echo htmlspecialchars($title); ?>" loading="lazy">
                                <span class="sg-cat-badge" style="background:<?php echo $color; ?>88;">
                                    <i class="fas <?php echo $icon; ?>"></i> <?php echo $catLabel; ?>
                                </span>
                                <div class="sg-overlay">
                                    <div class="sg-card-title"><?php echo htmlspecialchars($title); ?></div>
                                    <?php if ($photoDesc !== ''): ?>
                                        <div class="sg-card-desc"><?php echo htmlspecialchars($photoDesc); ?></div>
                                    <?php endif; ?>
                                    <?php if ($hasPlace || $hasTrip): ?>
                                        <div class="sg-linked-chips">
                                            <div class="sg-linked-label">📍 <?php echo t('gallery_related_to'); ?></div>
                                            <?php if ($hasPlace): ?>
                                                <a href="<?php echo $base; ?>/place-details.php?id=<?php echo (int) $ph['linkedPlaceID']; ?>"
                                                    class="sg-linked-chip" onclick="event.stopPropagation();">
                                                    <i class="fas fa-map-marker-alt"></i>
                                                    <?php echo htmlspecialchars(translateField($ph, 'placeTitle') ?? ''); ?>
                                                </a>
                                            <?php endif; ?>
                                            <?php if ($hasTrip): ?>
                                                <a href="<?php echo $base; ?>/tourist/group-trips.php?id=<?php echo (int) $ph['gTripID']; ?>"
                                                    class="sg-linked-chip" onclick="event.stopPropagation();">
                                                    <i class="fas fa-route"></i> <?php echo htmlspecialchars(translateField($ph, 'tripTitle') ?? ''); ?>
                                                </a>
                                            <?php endif; ?>
                                        </div>
                                    <?php endif; ?>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>

    </div>
</section>

<!-- ── LIGHTBOX ── -->
<div id="sg-lightbox" onclick="if(event.target===this)closeLightbox();">
    <button id="sg-lb-close" onclick="closeLightbox()">✕</button>
    <img id="sg-lb-img" src="" alt="">
    <div id="sg-lightbox-caption"></div>
    <div id="sg-lightbox-desc"></div>
    <div id="sg-lightbox-links"></div>
</div>

<script>
    var BASE = '<?php echo $base; ?>';

    // Photo data for lightbox (indexed by photoID)
    var PHOTO_DATA = <?php
    $photoDataJs = [];
    foreach ($allPhotos as $ph) {
        $photoDataJs[(int) $ph['photoID']] = [
            'photoFile' => $ph['photoFile'],
            'title'      => ($t = localizedPhotoTitle($ph)) !== '' ? $t : t('gallery_default_title'),
            'photoDesc'  => localizedPhotoDescription($ph),
            'placeID'    => $ph['linkedPlaceID'] ? (int) $ph['linkedPlaceID'] : null,
            'placeTitle' => translateField($ph, 'placeTitle') ?: null,
            'gTripID'    => $ph['gTripID'] ? (int) $ph['gTripID'] : null,
            'tripTitle'  => translateField($ph, 'tripTitle') ?: null,
        ];
    }
    echo json_encode($photoDataJs, JSON_UNESCAPED_UNICODE);
    ?>;

    // Lightbox
    function openLightbox(photoId) {
        var d = PHOTO_DATA[photoId];
        if (!d) return;
        document.getElementById('sg-lb-img').src = BASE + '/uploads/photos/' + d.photoFile;
        document.getElementById('sg-lightbox-caption').textContent = d.title || '';
        // Show description if available
        var descEl = document.getElementById('sg-lightbox-desc');
        descEl.textContent = d.photoDesc || '';
        descEl.style.display = d.photoDesc ? '' : 'none';
        // Build linked items
        var linksEl = document.getElementById('sg-lightbox-links');
        linksEl.innerHTML = '';
        var hasLinks = false;
        if (d.placeID && d.placeTitle) {
            hasLinks = true;
            var a = document.createElement('a');
            a.className = 'sg-lb-link';
            a.href = BASE + '/place-details.php?id=' + d.placeID;
            a.innerHTML = '<i class="fas fa-map-marker-alt"></i> ' + d.placeTitle;
            linksEl.appendChild(a);
        }
        if (d.gTripID && d.tripTitle) {
            hasLinks = true;
            var b = document.createElement('a');
            b.className = 'sg-lb-link';
            b.href = BASE + '/tourist/group-trips.php?id=' + d.gTripID;
            b.innerHTML = '<i class="fas fa-route"></i> ' + d.tripTitle;
            linksEl.appendChild(b);
        }
        if (hasLinks) {
            var lbl = document.createElement('div');
            lbl.style.cssText = 'width:100%;text-align:center;font-size:.7rem;color:rgba(255,255,255,.55);margin-bottom:-4px;';
            lbl.textContent = GALLERY_I18N.lightboxRelated;
            linksEl.insertBefore(lbl, linksEl.firstChild);
        }
        document.getElementById('sg-lightbox').classList.add('open');
        document.body.style.overflow = 'hidden';
    }
    function closeLightbox() {
        document.getElementById('sg-lightbox').classList.remove('open');
        document.body.style.overflow = '';
    }
    document.addEventListener('keydown', function (e) { if (e.key === 'Escape') closeLightbox(); });

    var GALLERY_I18N = <?php echo json_encode([
        'noMatch' => t('gallery_no_match'),
        'noCity' => t('gallery_no_city'),
        'noCategory' => t('gallery_no_category'),
        'clearFilters' => t('gallery_clear_filters'),
        'relatedTo' => t('gallery_related_to'),
        'seeAll' => t('gallery_see_all'),
        'lightboxRelated' => t('gallery_lightbox_related'),
        'defaultTitle' => t('gallery_default_title'),
        'photoCountOne' => t('gallery_photo_count_one'),
        'photoCount' => t('gallery_photo_count'),
        'rtl' => isArabic(),
    ], JSON_UNESCAPED_UNICODE); ?>;

    function formatPhotoCount(n) {
        var tpl = n === 1 ? GALLERY_I18N.photoCountOne : GALLERY_I18N.photoCount;
        return tpl.replace('%d', String(n));
    }

    // ── Filter State ──
    var activeCity = '';
    var activeCat = '';

    var catColors = <?php echo json_encode($catColors); ?>;
    var catIcons = <?php echo json_encode($catIcons); ?>;
    var catLabels = <?php echo json_encode($CATEGORIES); ?>;

    function setCategoryFilter(cat) {
        activeCat = cat;
        document.querySelectorAll('.sg-filter-btn').forEach(function (btn) {
            btn.classList.toggle('active', btn.dataset.cat === cat);
        });
        applyFilters();
    }

    document.querySelectorAll('.sg-filter-btn').forEach(function (btn) {
        btn.addEventListener('click', function () { setCategoryFilter(this.dataset.cat); });
    });

    var citySelect = document.getElementById('sg-city-select');
    citySelect.addEventListener('change', function () {
        activeCity = this.value;
        citySelect.classList.toggle('active-filter', !!activeCity);
        applyFilters();
    });

    function clearAllFilters() {
        activeCity = '';
        activeCat = '';
        citySelect.value = '';
        citySelect.classList.remove('active-filter');
        document.querySelectorAll('.sg-filter-btn').forEach(function (btn) {
            btn.classList.toggle('active', btn.dataset.cat === '');
        });
        applyFilters();
    }

    function updateFilterSummary() {
        var summary = document.getElementById('sg-filter-summary');
        var text = document.getElementById('sg-filter-text');
        var parts = [];
        if (activeCity) parts.push('City: <strong>' + activeCity + '</strong>');
        if (activeCat) parts.push('Category: <strong>' + (catLabels[activeCat] || activeCat) + '</strong>');
        if (parts.length > 0) {
            text.innerHTML = 'Showing ' + parts.join(' + ');
            summary.style.display = '';
        } else {
            summary.style.display = 'none';
        }
    }

    function applyFilters() {
        updateFilterSummary();
        var area = document.getElementById('sg-gallery-area');
        area.classList.add('loading');

        var url = BASE + '/api/gallery_filter.php?city=' + encodeURIComponent(activeCity) + '&category=' + encodeURIComponent(activeCat);

        fetch(url)
            .then(function (r) { return r.json(); })
            .then(function (data) {
                if (!data.success) throw new Error(data.error || 'Filter failed');
                renderPhotos(data.photos || [], data.count || 0);
                // Update PHOTO_DATA with returned photos
                (data.photos || []).forEach(function (ph) {
                    PHOTO_DATA[ph.photoID] = {
                        photoFile: ph.photoFile,
                        title: ph.title,
                        photoDesc: ph.photoDesc || '',
                        placeID: ph.placeID,
                        placeTitle: ph.placeTitle,
                        gTripID: ph.gTripID,
                        tripTitle: ph.tripTitle
                    };
                });
            })
            .catch(function (e) {
                console.warn('[Gallery] Filter error:', e);
            })
            .finally(function () {
                area.classList.remove('loading');
            });
    }

    function renderPhotos(photos, count) {
        var area = document.getElementById('sg-gallery-area');

        if (!photos.length) {
            var msg = (activeCity && !activeCat)
                ? GALLERY_I18N.noCity
                : (activeCat && !activeCity)
                    ? GALLERY_I18N.noCategory
                    : GALLERY_I18N.noMatch;
            area.innerHTML = '<div class="sg-empty"><i class="fas fa-images"></i><p>' + msg + '</p></div>';
            return;
        }

        // If no category filter, group by category; else flat grid
        var html = '';
        if (!activeCat) {
            // Group
            var grouped = {};
            Object.keys(catLabels).forEach(function (k) { grouped[k] = []; });
            photos.forEach(function (ph) {
                var c = ph.category || 'general';
                if (!grouped[c]) grouped[c] = [];
                grouped[c].push(ph);
            });

            Object.keys(catLabels).forEach(function (catKey) {
                var list = grouped[catKey];
                if (!list || !list.length) return;
                var color = catColors[catKey] || '#64748b';
                var icon = catIcons[catKey] || 'fa-image';
                var label = catLabels[catKey] || catKey;
                html += '<div class="sg-section-head">' +
                    '<div class="sg-section-icon" style="background:' + color + ';">' +
                    '<i class="fas ' + icon + '"></i></div>' +
                    '<div style="flex:1;"><div class="sg-section-title">' + label + '</div>' +
                    '<div style="font-size:.78rem;color:#94a3b8;">' + formatPhotoCount(list.length) + '</div></div>' +
                    '<button class="sg-filter-btn" style="font-size:.78rem;padding:6px 14px;" onclick="setCategoryFilter(\'' + catKey + '\')">' +
                    GALLERY_I18N.seeAll + ' <i class="fas fa-arrow-' + (GALLERY_I18N.rtl ? 'left' : 'right') + '" style="margin-' + (GALLERY_I18N.rtl ? 'right' : 'left') + ':3px;"></i></button></div>';
                html += '<div class="sg-grid" style="margin-bottom:32px;">';
                list.slice(0, 6).forEach(function (ph) { html += buildCard(ph, color, icon, label); });
                html += '</div>';
            });
        } else {
            var color = catColors[activeCat] || '#64748b';
            var icon = catIcons[activeCat] || 'fa-image';
            var label = catLabels[activeCat] || activeCat;
            html += '<div class="sg-section-head">' +
                '<div class="sg-section-icon" style="background:' + color + ';">' +
                '<i class="fas ' + icon + '"></i></div>' +
                '<div><div class="sg-section-title">' + label + '</div>' +
                '<div style="font-size:.78rem;color:#94a3b8;">' + formatPhotoCount(count) + '</div></div></div>';
            html += '<div class="sg-grid">';
            photos.forEach(function (ph) { html += buildCard(ph, color, icon, label); });
            html += '</div>';
        }

        area.innerHTML = html;
    }

    function buildCard(ph, color, icon, label) {
        var title = ph.title || GALLERY_I18N.defaultTitle;
        var file = ph.photoFile || '';
        var photoId = ph.photoID || 0;
        var desc = ph.photoDesc || '';
        var hasLinks = (ph.placeID && ph.placeTitle) || (ph.gTripID && ph.tripTitle);

        var descHtml = desc ? '<div class="sg-card-desc">' + escHtml(desc) + '</div>' : '';

        var linksHtml = '';
        if (hasLinks) {
            linksHtml += '<div class="sg-linked-chips"><div class="sg-linked-label">📍 ' + escHtml(GALLERY_I18N.relatedTo) + '</div>';
            if (ph.placeID && ph.placeTitle) {
                linksHtml += '<a href="' + BASE + '/place-details.php?id=' + ph.placeID +
                    '" class="sg-linked-chip" onclick="event.stopPropagation();">' +
                    '<i class="fas fa-map-marker-alt"></i> ' + escHtml(ph.placeTitle) + '</a>';
            }
            if (ph.gTripID && ph.tripTitle) {
                linksHtml += '<a href="' + BASE + '/tourist/group-trips.php?id=' + ph.gTripID +
                    '" class="sg-linked-chip" onclick="event.stopPropagation();">' +
                    '<i class="fas fa-route"></i> ' + escHtml(ph.tripTitle) + '</a>';
            }
            linksHtml += '</div>';
        }

        return '<div class="sg-card" onclick="openLightbox(' + photoId + ')">' +
            '<img src="' + BASE + '/uploads/photos/' + escHtml(file) + '" alt="' + escHtml(title) + '" loading="lazy">' +
            '<span class="sg-cat-badge" style="background:' + color + '88;">' +
            '<i class="fas ' + icon + '"></i> ' + escHtml(label) + '</span>' +
            '<div class="sg-overlay">' +
            '<div class="sg-card-title">' + escHtml(title) + '</div>' +
            descHtml +
            linksHtml +
            '</div></div>';
    }

    function escHtml(s) {
        if (!s) return '';
        return String(s).replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;');
    }
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>