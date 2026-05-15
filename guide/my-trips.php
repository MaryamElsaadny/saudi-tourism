<?php
// =============================================
// Guide: My Group Trips — Smart Tourism KSA
// Shows only this guide's trips + Create form
// =============================================
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/translations.php';
requireRole('guide');

$pageTitle = t('guide_my_trips_title');
$guideID = getUserId();

// ---- Handle Create Trip (POST) ----
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'create_trip') {
    if (!verifyCSRF()) {
        setFlash('error', t('guide_trip_invalid_csrf'));
        redirect(baseUrl() . '/guide/my-trips.php');
    }

    $titleEn = trim(getPost('title_en'));
    $titleAr = trim(getPost('title_ar'));
    $descEn  = trim(getPost('description_en'));
    $descAr  = trim(getPost('description_ar'));
    $cityId  = (int) getPost('city_id');
    $cityNames = fetchCityBilingual($pdo, $cityId);
    $location = $cityNames['name_en'];
    $price = max(0, (float) getPost('price', '0'));
    $start = getPost('start_date');
    $end = getPost('end_date');
    $maxP = max(1, (int) getPost('max_participants', '20'));
    $lat = (isset($_POST['latitude']) && $_POST['latitude'] !== '') ? floatval($_POST['latitude']) : null;
    $lng = (isset($_POST['longitude']) && $_POST['longitude'] !== '') ? floatval($_POST['longitude']) : null;

    // — Server-side validation —
    $errors = [];
    if ($titleEn === '' && $titleAr === '')
        $errors[] = t('guide_trip_title_required');
    if ($cityId <= 0)
        $errors[] = t('guide_trip_city_required');
    if ($start === '')
        $errors[] = t('guide_trip_start_required');
    if ($end === '')
        $errors[] = t('guide_trip_end_required');
    if ($start && $end && $end <= $start)
        $errors[] = t('guide_trip_end_after_start');
    if ($price <= 0)
        $errors[] = t('guide_trip_price_required');
    if ($maxP < 1)
        $errors[] = t('guide_trip_max_required');
    if ($lat === null || $lng === null)
        $errors[] = t('guide_trip_map_required');

    if (!empty($errors)) {
        setFlash('error', implode(' ', $errors));
        redirect(baseUrl() . '/guide/my-trips.php?modal=1');
    }

    // — Image upload —
    $uploadDir = __DIR__ . '/../uploads/trips';
    if (!is_dir($uploadDir))
        mkdir($uploadDir, 0777, true);
    $imageName = uploadFileOptimized('image', $uploadDir);
    if ($imageName === 'too_large') {
        setFlash('error', t('guide_trip_image_too_large'));
        redirect(baseUrl() . '/guide/my-trips.php?modal=1');
    }
    if ($imageName === false) {
        setFlash('error', t('guide_trip_image_invalid'));
        redirect(baseUrl() . '/guide/my-trips.php?modal=1');
    }
    if ($imageName === null)
        $imageName = null; // no file uploaded — OK

    insertGroupTrip($pdo, [
        'title_en'          => $titleEn,
        'title_ar'          => $titleAr,
        'description_en'    => $descEn,
        'description_ar'    => $descAr,
        'location_en'       => $cityNames['name_en'],
        'location_ar'       => $cityNames['name_ar'],
        'image'             => $imageName,
        'price'             => $price,
        'start_date'        => $start,
        'end_date'          => $end,
        'max_participants'  => $maxP,
        'guide_id'          => $guideID,
        'latitude'          => $lat,
        'longitude'         => $lng,
        'city_id'           => $cityId,
    ]);

    setFlash('success', t('guide_trip_created_flash'));
    redirect(baseUrl() . '/guide/my-trips.php');
}

// ---- Fetch this guide's trips ----
$stmt = $pdo->prepare("
    SELECT *,
        CASE
            WHEN start_date > CURDATE()                        THEN 'upcoming'
            WHEN start_date <= CURDATE() AND end_date >= CURDATE() THEN 'active'
            ELSE 'finished'
        END AS trip_status
    FROM trips
    WHERE guide_id = ?
    ORDER BY created_at DESC
");
$stmt->execute([$guideID]);
$myTrips = $stmt->fetchAll();

// Re-open modal if validation failed
$openModal = isset($_GET['modal']) && $_GET['modal'] === '1';

require_once __DIR__ . '/../includes/header.php';
?>

<!-- Leaflet CSS -->
<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />

<style>
    /* ===================== Page Layout ===================== */
    .gt-hero {
        background: linear-gradient(135deg, #0d3b1f 0%, #1a5c2e 55%, #2d7a4a 100%);
        padding: 60px 20px 44px;
        text-align: center;
        position: relative;
        overflow: hidden;
    }

    .gt-hero::before {
        content: '';
        position: absolute;
        inset: 0;
        background: url('<?php echo photoUrl("جروب تريب.jpeg"); ?>') center/cover no-repeat;
        opacity: 0.55;
    }

    .gt-hero__content {
        position: relative;
        z-index: 1;
    }

    .gt-hero__eyebrow {
        display: inline-flex;
        align-items: center;
        gap: 8px;
        background: rgba(255, 255, 255, 0.12);
        border: 1px solid rgba(255, 255, 255, 0.22);
        border-radius: 50px;
        padding: 6px 18px;
        color: rgba(255, 255, 255, 0.9);
        font-size: 0.8rem;
        font-weight: 600;
        letter-spacing: 0.08em;
        text-transform: uppercase;
        margin-bottom: 14px;
        backdrop-filter: blur(6px);
    }

    .gt-hero__title {
        font-family: var(--font-display);
        font-size: clamp(2rem, 5vw, 3rem);
        color: #fff;
        margin-bottom: 10px;
    }

    .gt-hero__subtitle {
        color: rgba(255, 255, 255, 0.75);
        font-size: 1rem;
    }

    /* ===================== Toolbar ===================== */
    .gt-toolbar {
        display: flex;
        align-items: center;
        justify-content: space-between;
        flex-wrap: wrap;
        gap: 14px;
        margin-bottom: 30px;
    }

    .gt-create-btn {
        display: inline-flex;
        align-items: center;
        gap: 8px;
        background: var(--primary);
        color: #fff;
        padding: 11px 22px;
        border-radius: 12px;
        font-family: var(--font-main);
        font-size: 0.9rem;
        font-weight: 700;
        border: none;
        cursor: pointer;
        text-decoration: none;
        box-shadow: 0 4px 18px rgba(22, 101, 52, 0.3);
        transition: all 0.2s ease;
    }

    .gt-create-btn:hover {
        background: var(--primary-dark);
        transform: translateY(-2px);
        box-shadow: 0 8px 28px rgba(22, 101, 52, 0.4);
    }

    /* ===================== Stats strip ===================== */
    .gt-stats {
        display: flex;
        gap: 14px;
        flex-wrap: wrap;
        margin-bottom: 28px;
    }

    .gt-stat {
        background: var(--bg-card);
        border-radius: 14px;
        padding: 14px 22px;
        box-shadow: 0 3px 14px rgba(0, 0, 0, 0.07);
        display: flex;
        align-items: center;
        gap: 12px;
        flex: 1;
        min-width: 130px;
    }

    .gt-stat__icon {
        width: 42px;
        height: 42px;
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 1.1rem;
    }

    .gt-stat__icon--total {
        background: #e8f5ee;
        color: var(--primary);
    }

    .gt-stat__icon--pending {
        background: #fef3c7;
        color: #92400e;
    }

    .gt-stat__icon--approved {
        background: #dcfce7;
        color: #166534;
    }

    .gt-stat__num {
        font-size: 1.5rem;
        font-weight: 700;
        color: var(--primary-dark);
        line-height: 1;
    }

    .gt-stat__label {
        font-size: 0.76rem;
        color: var(--text-light);
        font-weight: 500;
        margin-top: 2px;
    }

    /* ===================== Trip Cards Grid ===================== */
    .gt-grid {
        display: grid;
        grid-template-columns: repeat(3, 1fr);
        gap: 24px;
    }

    @media (max-width: 1100px) {
        .gt-grid {
            grid-template-columns: repeat(2, 1fr);
        }
    }

    @media (max-width: 640px) {
        .gt-grid {
            grid-template-columns: 1fr;
        }
    }

    .gt-card {
        background: var(--bg-card);
        border-radius: 18px;
        overflow: hidden;
        box-shadow: 0 4px 20px rgba(0, 0, 0, 0.07);
        display: flex;
        flex-direction: column;
        transition: transform 0.25s ease, box-shadow 0.25s ease;
    }

    .gt-card:hover {
        transform: translateY(-5px);
        box-shadow: 0 12px 40px rgba(0, 0, 0, 0.13);
    }

    .gt-card__img {
        aspect-ratio: 16/9;
        position: relative;
        overflow: hidden;
        background: var(--bg-light);
    }

    .gt-card__img img {
        width: 100%;
        height: 100%;
        object-fit: cover;
        display: block;
    }

    .gt-card__img-placeholder {
        width: 100%;
        height: 100%;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 2.5rem;
        color: var(--text-light);
    }

    /* Badges on image */
    .gt-card__badges {
        position: absolute;
        top: 10px;
        left: 10px;
        display: flex;
        gap: 6px;
        flex-wrap: wrap;
    }

    .gt-badge {
        display: inline-flex;
        align-items: center;
        gap: 4px;
        padding: 4px 10px;
        border-radius: 50px;
        font-size: 0.68rem;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.06em;
        backdrop-filter: blur(6px);
    }

    .gt-badge--pending {
        background: rgba(217, 119, 6, 0.88);
        color: #fff;
    }

    .gt-badge--approved {
        background: rgba(22, 163, 74, 0.88);
        color: #fff;
    }

    .gt-badge--rejected {
        background: rgba(220, 38, 38, 0.88);
        color: #fff;
    }

    .gt-badge--closed {
        background: rgba(107, 114, 128, 0.88);
        color: #fff;
    }

    .gt-badge--upcoming {
        background: rgba(37, 99, 235, 0.82);
        color: #fff;
    }

    .gt-badge--active {
        background: rgba(5, 150, 105, 0.88);
        color: #fff;
    }

    .gt-badge--finished {
        background: rgba(100, 116, 139, 0.82);
        color: #fff;
    }

    .gt-badge--cat {
        background: rgba(0, 0, 0, 0.55);
        color: rgba(255, 255, 255, 0.92);
    }

    /* Card body */
    .gt-card__body {
        padding: 16px 18px;
        flex: 1;
        display: flex;
        flex-direction: column;
        gap: 8px;
    }

    .gt-card__title {
        font-family: var(--font-display);
        font-size: 1rem;
        color: var(--primary-dark);
        font-weight: 600;
        line-height: 1.3;
    }

    .gt-card__meta {
        display: flex;
        flex-direction: column;
        gap: 4px;
    }

    .gt-card__meta-row {
        display: flex;
        align-items: center;
        gap: 7px;
        font-size: 0.82rem;
        color: var(--text-dark);
    }

    .gt-card__meta-row i {
        color: var(--primary);
        width: 14px;
        flex-shrink: 0;
    }

    /* Participant progress bar */
    .gt-pbar {
        height: 4px;
        background: #e8e8e8;
        border-radius: 50px;
        overflow: hidden;
        margin-top: 4px;
    }

    .gt-pbar__fill {
        height: 100%;
        background: linear-gradient(90deg, var(--primary), #2d7a4a);
        border-radius: 50px;
    }

    /* Card footer */
    .gt-card__footer {
        padding: 12px 16px 16px;
        display: flex;
        gap: 8px;
        flex-wrap: wrap;
        border-top: 1px solid #f0f0f0;
    }

    .gt-btn {
        display: inline-flex;
        align-items: center;
        gap: 5px;
        padding: 7px 12px;
        border-radius: 9px;
        font-family: var(--font-main);
        font-size: 0.78rem;
        font-weight: 600;
        text-decoration: none;
        border: none;
        cursor: pointer;
        transition: all 0.2s ease;
        white-space: nowrap;
    }

    .gt-btn--view {
        background: #f0f7f2;
        color: var(--primary);
    }

    .gt-btn--view:hover {
        background: var(--primary);
        color: #fff;
    }

    /* Empty state */
    .gt-empty {
        text-align: center;
        padding: 80px 20px;
        color: var(--text-light);
        background: var(--bg-card);
        border-radius: 18px;
        box-shadow: 0 4px 20px rgba(0, 0, 0, 0.07);
    }

    .gt-empty i {
        font-size: 4rem;
        opacity: 0.2;
        display: block;
        margin-bottom: 20px;
        color: var(--primary);
    }

    .gt-empty h3 {
        font-family: var(--font-display);
        font-size: 1.5rem;
        color: var(--text-dark);
        margin-bottom: 10px;
    }

    .gt-empty p {
        font-size: 0.95rem;
        margin-bottom: 24px;
    }

    /* ===================== Modal ===================== */
    .gt-modal-backdrop {
        display: none;
        position: fixed;
        inset: 0;
        z-index: 9999;
        background: rgba(0, 0, 0, 0.55);
        backdrop-filter: blur(4px);
        align-items: flex-start;
        justify-content: center;
        overflow-y: auto;
        padding: 30px 16px;
    }

    .gt-modal-backdrop.open {
        display: flex;
    }

    .gt-modal {
        background: #fff;
        border-radius: 22px;
        width: 100%;
        max-width: 780px;
        box-shadow: 0 24px 80px rgba(0, 0, 0, 0.2);
        animation: gt-slide-in 0.3s cubic-bezier(0.34, 1.56, 0.64, 1);
        overflow: hidden;
        margin: auto;
    }

    @keyframes gt-slide-in {
        from {
            opacity: 0;
            transform: translateY(-30px) scale(0.97);
        }

        to {
            opacity: 1;
            transform: translateY(0) scale(1);
        }
    }

    .gt-modal__header {
        background: linear-gradient(135deg, #0d3b1f, #1a5c2e);
        padding: 22px 28px;
        display: flex;
        align-items: center;
        justify-content: space-between;
    }

    .gt-modal__header h2 {
        font-family: var(--font-display);
        font-size: 1.3rem;
        color: #fff;
        margin: 0;
    }

    .gt-modal__close {
        background: rgba(255, 255, 255, 0.15);
        border: none;
        width: 36px;
        height: 36px;
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        cursor: pointer;
        color: #fff;
        font-size: 1rem;
        transition: background 0.2s;
    }

    .gt-modal__close:hover {
        background: rgba(255, 255, 255, 0.3);
    }

    .gt-modal__body {
        padding: 28px;
    }

    /* Form inside modal */
    .gt-form-row {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 16px;
        margin-bottom: 16px;
    }

    @media (max-width: 580px) {
        .gt-form-row {
            grid-template-columns: 1fr;
        }
    }

    .gt-form-group {
        display: flex;
        flex-direction: column;
        gap: 5px;
        margin-bottom: 16px;
    }

    .gt-form-group label {
        font-size: 0.79rem;
        font-weight: 700;
        color: var(--text-light);
        text-transform: uppercase;
        letter-spacing: 0.05em;
        display: flex;
        align-items: center;
        gap: 6px;
    }

    .gt-form-group label i {
        color: var(--primary);
    }

    .gt-form-group input,
    .gt-form-group select,
    .gt-form-group textarea {
        padding: 10px 14px;
        border: 1.5px solid #dde8d8;
        border-radius: 10px;
        font-family: var(--font-main);
        font-size: 0.9rem;
        color: var(--text-dark);
        background: #fafcfa;
        outline: none;
        transition: border-color 0.2s, box-shadow 0.2s;
    }

    .gt-form-group input:focus,
    .gt-form-group select:focus,
    .gt-form-group textarea:focus {
        border-color: var(--primary);
        box-shadow: 0 0 0 3px rgba(22, 101, 52, 0.1);
        background: #fff;
    }

    .gt-form-group textarea {
        resize: vertical;
        min-height: 90px;
    }

    /* Image preview */
    .gt-img-preview {
        display: none;
        width: 100%;
        max-height: 160px;
        object-fit: cover;
        border-radius: 10px;
        margin-top: 10px;
        border: 1.5px solid #dde8d8;
    }

    /* Map picker */
    #gt-map-picker {
        width: 100%;
        height: 280px;
        border-radius: 12px;
        border: 2px solid #dde8d8;
        box-shadow: 0 4px 16px rgba(0, 0, 0, 0.08);
        position: relative;
        z-index: 1;
        background: #e8e8e8;
    }

    .leaflet-pane,
    .leaflet-tile,
    .leaflet-marker-icon,
    .leaflet-marker-shadow,
    .leaflet-tile-container,
    .leaflet-map-pane svg,
    .leaflet-map-pane canvas,
    .leaflet-zoom-box,
    .leaflet-image-layer,
    .leaflet-layer {
        position: absolute;
        left: 0;
        top: 0;
    }

    .leaflet-container {
        overflow: hidden;
    }

    .gt-coord-box {
        margin-top: 12px;
        padding: 12px 16px;
        border-radius: 10px;
        background: linear-gradient(135deg, #f0f9ff, #e8f5e9);
        border: 1.5px solid #b2dfdb;
        display: flex;
        gap: 14px;
        flex-wrap: wrap;
        align-items: center;
    }

    .gt-coord-box input {
        border: 1.5px solid #b2dfdb;
        border-radius: 8px;
        padding: 6px 10px;
        font-size: 0.88rem;
        font-family: 'Courier New', monospace;
        color: #1a1a1a;
        background: #fff;
        width: 140px;
        text-align: center;
        outline: none;
    }

    .gt-coord-label {
        font-size: 0.76rem;
        font-weight: 700;
        text-transform: uppercase;
        color: #00796b;
        letter-spacing: 0.4px;
    }

    #gt-coord-status {
        font-size: 0.82rem;
        color: #777;
        flex: 1;
    }

    .gt-clear-btn {
        background: none;
        border: 1.5px solid #ef9a9a;
        color: #e53935;
        border-radius: 8px;
        padding: 5px 12px;
        cursor: pointer;
        font-size: 0.82rem;
        transition: all 0.2s;
    }

    .gt-clear-btn:hover {
        background: #e53935;
        color: #fff;
    }

    /* Map tip */
    .gt-map-tip {
        background: #e8f4fd;
        border-left: 4px solid #2196f3;
        border-radius: 0 8px 8px 0;
        padding: 10px 14px;
        margin-bottom: 12px;
        font-size: 0.84rem;
        color: #1565c0;
    }

    /* Submit row */
    .gt-modal__footer {
        padding: 0 28px 28px;
        display: flex;
        gap: 12px;
        flex-wrap: wrap;
        justify-content: flex-end;
    }

    .gt-submit-btn {
        display: inline-flex;
        align-items: center;
        gap: 8px;
        background: var(--primary);
        color: #fff;
        padding: 12px 28px;
        border-radius: 12px;
        font-family: var(--font-main);
        font-size: 0.95rem;
        font-weight: 700;
        border: none;
        cursor: pointer;
        box-shadow: 0 4px 18px rgba(22, 101, 52, 0.3);
        transition: all 0.2s ease;
    }

    .gt-submit-btn:hover {
        background: var(--primary-dark);
        transform: translateY(-1px);
    }

    .gt-cancel-btn {
        display: inline-flex;
        align-items: center;
        gap: 8px;
        background: #f3f4f6;
        color: var(--text-dark);
        padding: 12px 24px;
        border-radius: 12px;
        font-family: var(--font-main);
        font-size: 0.95rem;
        font-weight: 600;
        border: none;
        cursor: pointer;
        transition: background 0.2s;
    }

    .gt-cancel-btn:hover {
        background: #e5e7eb;
    }

    /* ===================== Toast ===================== */
    .gt-toast {
        position: fixed;
        bottom: 28px;
        right: 28px;
        z-index: 99999;
        background: var(--primary);
        color: #fff;
        padding: 14px 22px;
        border-radius: 14px;
        box-shadow: 0 8px 32px rgba(0, 0, 0, 0.18);
        font-size: 0.92rem;
        font-weight: 600;
        display: flex;
        align-items: center;
        gap: 10px;
        animation: toast-in 0.4s cubic-bezier(0.34, 1.56, 0.64, 1);
        max-width: 380px;
    }

    .gt-toast--error {
        background: #dc2626;
    }

    @keyframes toast-in {
        from {
            opacity: 0;
            transform: translateY(20px);
        }

        to {
            opacity: 1;
            transform: translateY(0);
        }
    }

    /* Pending note */
    .gt-pending-note {
        background: #fef3c7;
        border: 1px solid #fcd34d;
        border-radius: 12px;
        padding: 12px 18px;
        font-size: 0.84rem;
        color: #92400e;
        display: flex;
        align-items: flex-start;
        gap: 10px;
        margin-bottom: 24px;
    }

    .gt-pending-note i {
        margin-top: 2px;
    }
</style>

<!-- ==================== Hero ==================== -->
<div class="gt-hero">
    <div class="gt-hero__content">
        <div class="gt-hero__eyebrow"><i class="fas fa-route"></i> <?php echo t('guide_my_trips_eyebrow'); ?></div>
        <h1 class="gt-hero__title"><?php echo t('guide_my_trips_title'); ?></h1>
        <p class="gt-hero__subtitle"><?php echo t('guide_my_trips_sub'); ?></p>
    </div>
</div>

<!-- ==================== Main Section ==================== -->
<section class="section">
    <div class="container">

        <!-- Back -->
        <div class="mb-30">
            <a href="<?php echo $base; ?>/guide/index.php" class="btn btn-outline btn-sm">
                <i class="fas fa-arrow-<?php echo isArabic() ? 'right' : 'left'; ?>"></i> <?php echo t('dash_back'); ?>
            </a>
        </div>

        <?php displayFlash(); ?>

        <!-- Pending note -->
        <div class="gt-pending-note">
            <i class="fas fa-info-circle"></i>
            <div>
                <?php echo t('guide_my_trips_note'); ?>
            </div>
        </div>

        <!-- Toolbar -->
        <div class="gt-toolbar">
            <div>
                <h2 style="font-family:var(--font-display);font-size:1.4rem;color:var(--primary-dark);margin:0;">
                    <?php echo t('guide_my_trips_heading'); ?>
                </h2>
                <p style="color:var(--text-light);font-size:0.88rem;margin:4px 0 0;">
                    <?php echo sprintf(count($myTrips) === 1 ? t('guide_my_trips_count') : t('guide_my_trips_count_plural'), count($myTrips)); ?>
                </p>
            </div>
            <button class="gt-create-btn" onclick="openModal()">
                <i class="fas fa-plus"></i> <?php echo t('guide_create_trip'); ?>
            </button>
        </div>

        <!-- Stats strip -->
        <?php
        $statTotal = count($myTrips);
        $statPending = count(array_filter($myTrips, fn($t) => ($t['status_moderation'] ?? 'pending') === 'pending'));
        $statApproved = count(array_filter($myTrips, fn($t) => ($t['status_moderation'] ?? '') === 'approved'));
        $statActive = count(array_filter($myTrips, fn($t) => $t['trip_status'] === 'active'));
        ?>
        <div class="gt-stats">
            <div class="gt-stat">
                <div class="gt-stat__icon gt-stat__icon--total"><i class="fas fa-route"></i></div>
                <div>
                    <div class="gt-stat__num"><?php echo $statTotal; ?></div>
                    <div class="gt-stat__label"><?php echo t('guide_my_trips_stat_total'); ?></div>
                </div>
            </div>
            <div class="gt-stat">
                <div class="gt-stat__icon gt-stat__icon--pending"><i class="fas fa-clock"></i></div>
                <div>
                    <div class="gt-stat__num"><?php echo $statPending; ?></div>
                    <div class="gt-stat__label"><?php echo t('guide_my_trips_stat_pending'); ?></div>
                </div>
            </div>
            <div class="gt-stat">
                <div class="gt-stat__icon gt-stat__icon--approved"><i class="fas fa-check-circle"></i></div>
                <div>
                    <div class="gt-stat__num"><?php echo $statApproved; ?></div>
                    <div class="gt-stat__label"><?php echo t('guide_my_trips_stat_approved'); ?></div>
                </div>
            </div>
            <div class="gt-stat" style="background:var(--bg-card);">
                <div class="gt-stat__icon" style="background:#eff6ff;color:#2563eb;"><i class="fas fa-users-cog"></i>
                </div>
                <div>
                    <div class="gt-stat__num"><?php echo $statActive; ?></div>
                    <div class="gt-stat__label"><?php echo t('guide_my_trips_stat_active'); ?></div>
                </div>
            </div>
        </div>

        <!-- Trip Cards -->
        <?php if (!empty($myTrips)): ?>
            <div class="gt-grid">
                <?php
                $modLabels = ['pending' => t('guide_mod_pending'), 'approved' => t('guide_mod_approved'), 'rejected' => t('guide_mod_rejected'), 'closed' => t('guide_mod_closed')];
                $modIcons = ['pending' => 'fa-hourglass-half', 'approved' => 'fa-circle-check', 'rejected' => 'fa-circle-xmark', 'closed' => 'fa-lock'];
                $tripStatusLabels = ['upcoming' => t('guide_trip_upcoming'), 'active' => t('guide_trip_active'), 'finished' => t('guide_trip_finished')];
                $tripStatusIcons = ['upcoming' => 'fa-calendar-alt', 'active' => 'fa-circle-play', 'finished' => 'fa-flag-checkered'];

                foreach ($myTrips as $trip):
                    $mod = $trip['status_moderation'] ?? 'pending';
                    $tStatus = $trip['trip_status'] ?? 'upcoming';
                    $imageUrl = !empty($trip['image']) ? $base . '/uploads/trips/' . $trip['image'] : null;
                    $tripCatLabel = translateField($trip, 'category');
                    $catIcon = tripCategoryIcon($trip);
                    $pct = ($trip['max_participants'] > 0)
                        ? min(100, round($trip['current_participants'] / $trip['max_participants'] * 100))
                        : 0;
                    ?>
                    <div class="gt-card">
                        <!-- Image -->
                        <div class="gt-card__img">
                            <?php if ($imageUrl): ?>
                                <img src="<?php echo htmlspecialchars($imageUrl); ?>"
                                    alt="<?php echo htmlspecialchars(translateField($trip, 'title')); ?>" loading="lazy">
                            <?php else: ?>
                                <div class="gt-card__img-placeholder"><i class="fas <?php echo $catIcon; ?>"></i></div>
                            <?php endif; ?>
                            <!-- Badges -->
                            <div class="gt-card__badges">
                                <span class="gt-badge gt-badge--<?php echo $mod; ?>">
                                    <i class="fas <?php echo $modIcons[$mod] ?? 'fa-hourglass-half'; ?>"></i>
                                    <?php echo $modLabels[$mod] ?? ucfirst($mod); ?>
                                </span>
                                <span class="gt-badge gt-badge--<?php echo $tStatus; ?>">
                                    <i class="fas <?php echo $tripStatusIcons[$tStatus] ?? 'fa-calendar'; ?>"></i>
                                    <?php echo $tripStatusLabels[$tStatus] ?? ucfirst($tStatus); ?>
                                </span>
                                <span class="gt-badge gt-badge--cat"><?php echo htmlspecialchars($tripCatLabel); ?></span>
                            </div>
                        </div>

                        <!-- Body -->
                        <div class="gt-card__body">
                            <div class="gt-card__title"><?php echo htmlspecialchars(translateField($trip, 'title')); ?></div>
                            <div class="gt-card__meta">
                                <div class="gt-card__meta-row">
                                    <i class="fas fa-map-marker-alt"></i>
                                    <?php echo htmlspecialchars(translateField($trip, 'location')); ?>
                                </div>
                                <div class="gt-card__meta-row">
                                    <i class="fas fa-calendar-alt"></i>
                                    <?php echo date('d M Y', strtotime($trip['start_date'])); ?>
                                    &rarr; <?php echo date('d M Y', strtotime($trip['end_date'])); ?>
                                </div>
                                <div class="gt-card__meta-row">
                                    <i class="fas fa-tag"></i>
                                    <?php echo number_format($trip['price'], 2); ?> <?php echo t('currency_sar'); ?>
                                </div>
                                <div class="gt-card__meta-row">
                                    <i class="fas fa-users"></i>
                                    <?php echo sprintf(t('guide_trip_participants'), (int) $trip['current_participants'], (int) $trip['max_participants']); ?>
                                </div>
                                <!-- Progress bar -->
                                <div class="gt-pbar">
                                    <div class="gt-pbar__fill" style="width:<?php echo $pct; ?>%;"></div>
                                </div>
                            </div>
                        </div>

                        <!-- Footer -->
                        <div class="gt-card__footer">
                            <a href="<?php echo $base; ?>/trip-details.php?id=<?php echo $trip['id']; ?>"
                                class="gt-btn gt-btn--view" target="_blank">
                                <i class="fas fa-eye"></i> <?php echo t('guide_my_trips_view'); ?>
                            </a>
                            <a href="<?php echo $base; ?>/guide/bookings.php" class="gt-btn"
                                style="background:#fefce8;color:#d97706;">
                                <i class="fas fa-ticket-alt"></i> <?php echo t('guide_my_trips_bookings'); ?>
                            </a>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>

        <?php else: ?>
            <div class="gt-empty">
                <i class="fas fa-route"></i>
                <h3><?php echo t('guide_my_trips_empty'); ?></h3>
                <p><?php echo t('guide_my_trips_empty_sub'); ?></p>
                <button class="gt-create-btn" onclick="openModal()">
                    <i class="fas fa-plus"></i> <?php echo t('guide_create_trip'); ?>
                </button>
            </div>
        <?php endif; ?>

    </div>
</section>

<!-- ==================== Create Trip Modal ==================== -->
<div class="gt-modal-backdrop" id="createModal" role="dialog" aria-modal="true" aria-labelledby="modalTitle">
    <div class="gt-modal">
        <div class="gt-modal__header">
            <h2 id="modalTitle"><i class="fas fa-plus-circle" style="margin-right:8px;"></i><?php echo t('guide_create_trip'); ?></h2>
            <button class="gt-modal__close" onclick="closeModal()" aria-label="<?php echo htmlspecialchars(t('guide_trip_modal_close')); ?>">
                <i class="fas fa-times"></i>
            </button>
        </div>

        <form method="POST" action="" enctype="multipart/form-data" id="gtTripForm" novalidate>
            <div class="gt-modal__body">
                <?php echo csrfField(); ?>
                <input type="hidden" name="action" value="create_trip">
                <!-- Hidden GPS -->
                <input type="hidden" id="gt-latitude" name="latitude" value="">
                <input type="hidden" id="gt-longitude" name="longitude" value="">

                <!-- Trip title (EN + AR) -->
                <div class="gt-form-row">
                    <div class="gt-form-group" style="margin-bottom:0;">
                        <label for="gt-title-en"><i class="fas fa-heading"></i> <?php echo t('guide_trip_title_en'); ?> *</label>
                        <input type="text" id="gt-title-en" name="title_en" dir="ltr" lang="en"
                            placeholder="<?php echo htmlspecialchars(t('guide_trip_title_ph')); ?>"
                            value="<?php echo htmlspecialchars($_POST['title_en'] ?? ''); ?>">
                    </div>
                    <div class="gt-form-group" style="margin-bottom:0;">
                        <label for="gt-title-ar"><i class="fas fa-heading"></i> <?php echo t('guide_trip_title_ar'); ?> *</label>
                        <input type="text" id="gt-title-ar" name="title_ar" dir="rtl" lang="ar"
                            placeholder="<?php echo htmlspecialchars(t('guide_trip_title_ph_ar')); ?>"
                            value="<?php echo htmlspecialchars($_POST['title_ar'] ?? ''); ?>">
                    </div>
                </div>
                <p style="font-size:.78rem;color:#94a3b8;margin:0 0 14px;"><?php echo t('guide_trip_bilingual_hint'); ?></p>

                <!-- City -->
                <div class="gt-form-group">
                    <label for="gt-city_id"><i class="fas fa-city"></i> <?php echo t('admin_field_city_name'); ?> *</label>
                    <select id="gt-city_id" name="city_id" required>
                        <option value="">-- <?php echo t('guide_select_city'); ?> --</option>
                        <?php
                        foreach (fetchCitiesForSelect($pdo) as $c) {
                            $sel = (($_POST['city_id'] ?? '') == $c['id']) ? 'selected' : '';
                            echo '<option value="' . (int) $c['id'] . '" ' . $sel . '>' . htmlspecialchars($c['name']) . '</option>';
                        }
                        ?>
                    </select>
                </div>

                <!-- Row 3: Dates -->
                <div class="gt-form-row">
                    <div class="gt-form-group" style="margin-bottom:0;">
                        <label for="gt-start"><i class="fas fa-calendar-plus"></i> <?php echo t('guide_trip_start_date'); ?> *</label>
                        <input type="date" id="gt-start" name="start_date" required
                            value="<?php echo htmlspecialchars($_POST['start_date'] ?? ''); ?>">
                    </div>
                    <div class="gt-form-group" style="margin-bottom:0;">
                        <label for="gt-end"><i class="fas fa-calendar-minus"></i> <?php echo t('guide_trip_end_date'); ?> *</label>
                        <input type="date" id="gt-end" name="end_date" required
                            value="<?php echo htmlspecialchars($_POST['end_date'] ?? ''); ?>">
                    </div>
                </div>

                <!-- Row 4: Price + Max Participants -->
                <div class="gt-form-row" style="margin-top:16px;">
                    <div class="gt-form-group" style="margin-bottom:0;">
                        <label for="gt-price"><i class="fas fa-coins"></i> <?php echo t('guide_trip_price_label'); ?> *</label>
                        <input type="number" id="gt-price" name="price" placeholder="<?php echo htmlspecialchars(t('guide_trip_price_ph')); ?>" min="0.01" step="0.01"
                            required value="<?php echo htmlspecialchars($_POST['price'] ?? ''); ?>">
                    </div>
                    <div class="gt-form-group" style="margin-bottom:0;">
                        <label for="gt-maxp"><i class="fas fa-users"></i> <?php echo t('guide_trip_max_label'); ?> *</label>
                        <input type="number" id="gt-maxp" name="max_participants" placeholder="20" min="1"
                            value="<?php echo htmlspecialchars($_POST['max_participants'] ?? '20'); ?>">
                    </div>
                </div>

                <!-- Image Upload -->
                <div class="gt-form-group" style="margin-top:16px;">
                    <label for="gt-image"><i class="fas fa-image"></i> <?php echo t('guide_trip_image_optional'); ?></label>
                    <input type="file" id="gt-image" name="image" accept="image/*">
                    <img id="gt-img-preview" src="" alt="Preview" class="gt-img-preview">
                </div>

                <!-- Description (EN + AR) -->
                <div class="gt-form-row">
                    <div class="gt-form-group" style="margin-bottom:0;">
                        <label for="gt-desc-en"><i class="fas fa-align-left"></i> <?php echo t('guide_trip_desc_en'); ?></label>
                        <textarea id="gt-desc-en" name="description_en" dir="ltr" lang="en" rows="3"
                            placeholder="<?php echo htmlspecialchars(t('guide_trip_desc_ph')); ?>"><?php echo htmlspecialchars($_POST['description_en'] ?? ''); ?></textarea>
                    </div>
                    <div class="gt-form-group" style="margin-bottom:0;">
                        <label for="gt-desc-ar"><i class="fas fa-align-left"></i> <?php echo t('guide_trip_desc_ar'); ?></label>
                        <textarea id="gt-desc-ar" name="description_ar" dir="rtl" lang="ar" rows="3"
                            placeholder="<?php echo htmlspecialchars(t('guide_trip_desc_ph_ar')); ?>"><?php echo htmlspecialchars($_POST['description_ar'] ?? ''); ?></textarea>
                    </div>
                </div>

                <!-- === MAP PICKER === -->
                <div class="gt-form-group" style="margin-bottom:0;">
                    <label
                        style="font-size:0.86rem;font-weight:700;color:var(--text-dark);display:block;margin-bottom:10px;">
                        <i class="fas fa-map-marked-alt" style="color:var(--primary);"></i>
                        <?php echo t('guide_trip_map_pin'); ?> *
                    </label>
                    <div class="gt-map-tip">
                        <i class="fas fa-info-circle"></i>
                        <?php echo t('guide_trip_map_tip'); ?>
                    </div>
                    <div id="gt-map-picker"></div>
                    <div class="gt-coord-box">
                        <div style="display:flex;align-items:center;gap:7px;">
                            <span class="gt-coord-label"><?php echo t('guide_trip_coord_lat'); ?></span>
                            <input type="text" id="gt-display-lat" readonly placeholder="—">
                        </div>
                        <div style="display:flex;align-items:center;gap:7px;">
                            <span class="gt-coord-label"><?php echo t('guide_trip_coord_lng'); ?></span>
                            <input type="text" id="gt-display-lng" readonly placeholder="—">
                        </div>
                        <div id="gt-coord-status" style="font-size:0.82rem;color:#e53935;flex:1;">
                            <i class="fas fa-exclamation-circle"></i>
                            <?php echo t('guide_trip_no_location'); ?>
                        </div>
                        <button type="button" class="gt-clear-btn" onclick="gtClearLocation()">
                            <i class="fas fa-times"></i> <?php echo t('guide_trip_clear'); ?>
                        </button>
                    </div>
                </div>
            </div><!-- /modal body -->

            <!-- Validation error display -->
            <div id="gt-client-errors" style="padding:0 28px;display:none;">
                <div style="background:#fef2f2;border:1px solid #fca5a5;border-radius:10px;padding:12px 16px;color:#991b1b;font-size:0.87rem;"
                    id="gt-error-list"></div>
            </div>

            <div class="gt-modal__footer">
                <button type="button" class="gt-cancel-btn" onclick="closeModal()">
                    <i class="fas fa-times"></i> <?php echo t('guide_trip_cancel'); ?>
                </button>
                <button type="submit" class="gt-submit-btn" id="gt-submit-btn">
                    <i class="fas fa-plus-circle"></i> <?php echo t('guide_create_trip'); ?>
                </button>
            </div>
        </form>
    </div>
</div>

<!-- ==================== Scripts ==================== -->
<!-- Leaflet JS -->
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>

<script>
    (function () {
        'use strict';
        var GT_I18N = <?php echo json_encode([
            'titleRequired' => t('guide_trip_title_required'),
            'cityRequired' => t('guide_trip_city_required'),
            'startRequired' => t('guide_trip_start_required'),
            'endRequired' => t('guide_trip_end_required'),
            'endAfterStart' => t('guide_trip_end_after_start'),
            'priceRequired' => t('guide_trip_price_required'),
            'maxRequired' => t('guide_trip_max_required'),
            'mapRequired' => t('guide_trip_map_required'),
            'fixErrors' => t('guide_trip_fix_errors'),
            'noLocation' => t('guide_trip_no_location'),
            'locationOk' => t('guide_trip_location_ok'),
            'mapSelected' => t('guide_trip_map_selected'),
            'mapDrag' => t('guide_trip_map_drag'),
        ], JSON_UNESCAPED_UNICODE); ?>;

        /* ---------- Modal ---------- */
        var backdrop = document.getElementById('createModal');
        var mapInited = false;
        var gtMap, gtMarker, gtRedIcon;

        window.openModal = function () {
            backdrop.classList.add('open');
            document.body.style.overflow = 'hidden';
            // Init map only once (after modal is visible so dimensions are correct)
            setTimeout(function () {
                if (!mapInited) { initGtMap(); mapInited = true; }
                if (gtMap) gtMap.invalidateSize();
            }, 80);
        };

        window.closeModal = function () {
            backdrop.classList.remove('open');
            document.body.style.overflow = '';
        };

        // Close on backdrop click
        backdrop.addEventListener('click', function (e) {
            if (e.target === backdrop) closeModal();
        });

        // Close on Escape
        document.addEventListener('keydown', function (e) {
            if (e.key === 'Escape') closeModal();
        });

        /* ---------- Leaflet Map ---------- */
        function initGtMap() {
            var SA_LAT = 24.7136, SA_LNG = 46.6753, SA_ZOOM = 5;

            gtRedIcon = L.icon({
                iconUrl: 'https://raw.githubusercontent.com/pointhi/leaflet-color-markers/master/img/marker-icon-2x-red.png',
                shadowUrl: 'https://cdnjs.cloudflare.com/ajax/libs/leaflet/1.9.4/images/marker-shadow.png',
                iconSize: [25, 41], iconAnchor: [12, 41],
                popupAnchor: [1, -34], shadowSize: [41, 41]
            });

            gtMap = L.map('gt-map-picker', {
                center: [SA_LAT, SA_LNG], zoom: SA_ZOOM,
                scrollWheelZoom: true, doubleClickZoom: false
            });

            L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                maxZoom: 19,
                attribution: '&copy; <a href="https://www.openstreetmap.org/copyright" target="_blank">OpenStreetMap</a> contributors'
            }).addTo(gtMap);

            gtMarker = L.marker([SA_LAT, SA_LNG], { draggable: true, icon: gtRedIcon });

            gtMap.on('click', function (e) { gtDropMarker(e.latlng.lat, e.latlng.lng); });
            gtMarker.on('dragend', function () {
                var p = gtMarker.getLatLng();
                gtSetCoords(p.lat, p.lng);
                gtReverseGeocode(p.lat, p.lng);
            });
        }

        function gtDropMarker(lat, lng) {
            if (!gtMap.hasLayer(gtMarker)) gtMarker.addTo(gtMap);
            gtMarker.setLatLng([lat, lng]);
            gtMarker.bindPopup('<b>📍 '+GT_I18N.mapSelected+'</b><br>'+GT_I18N.mapDrag).openPopup();
            gtSetCoords(lat, lng);
            gtReverseGeocode(lat, lng);
        }

        function gtSetCoords(lat, lng) {
            var latStr = parseFloat(lat).toFixed(8);
            var lngStr = parseFloat(lng).toFixed(8);
            document.getElementById('gt-latitude').value = latStr;
            document.getElementById('gt-longitude').value = lngStr;
            document.getElementById('gt-display-lat').value = latStr;
            document.getElementById('gt-display-lng').value = lngStr;
            document.getElementById('gt-coord-status').innerHTML =
                '<i class="fas fa-check-circle" style="color:#43a047;"></i> '+GT_I18N.locationOk+' ✓';
            document.getElementById('gt-coord-status').style.color = '#43a047';
        }

        window.gtClearLocation = function () {
            document.getElementById('gt-latitude').value = '';
            document.getElementById('gt-longitude').value = '';
            document.getElementById('gt-display-lat').value = '';
            document.getElementById('gt-display-lng').value = '';
            document.getElementById('gt-coord-status').innerHTML =
                '<i class="fas fa-exclamation-circle"></i> '+GT_I18N.noLocation;
            document.getElementById('gt-coord-status').style.color = '#e53935';
            if (gtMarker && gtMap && gtMap.hasLayer(gtMarker)) gtMap.removeLayer(gtMarker);
        };

        function gtReverseGeocode() { /* city is selected via dropdown */ }

        /* ---------- Client-side Form Validation ---------- */
        document.getElementById('gtTripForm').addEventListener('submit', function (e) {
            var errors = [];
            var titleEn = document.getElementById('gt-title-en').value.trim();
            var titleAr = document.getElementById('gt-title-ar').value.trim();
            var cityId = document.getElementById('gt-city_id').value;
            var start = document.getElementById('gt-start').value;
            var end = document.getElementById('gt-end').value;
            var price = parseFloat(document.getElementById('gt-price').value);
            var maxP = parseInt(document.getElementById('gt-maxp').value, 10);
            var lat = document.getElementById('gt-latitude').value;

            if (!titleEn && !titleAr) errors.push(GT_I18N.titleRequired);
            if (!cityId) errors.push(GT_I18N.cityRequired);
            if (!start) errors.push(GT_I18N.startRequired);
            if (!end) errors.push(GT_I18N.endRequired);
            if (start && end && end <= start) errors.push(GT_I18N.endAfterStart);
            if (isNaN(price) || price <= 0) errors.push(GT_I18N.priceRequired);
            if (isNaN(maxP) || maxP < 1) errors.push(GT_I18N.maxRequired);
            if (!lat) errors.push(GT_I18N.mapRequired);

            if (errors.length > 0) {
                e.preventDefault();
                var errContainer = document.getElementById('gt-client-errors');
                var errList = document.getElementById('gt-error-list');
                errList.innerHTML = '<i class="fas fa-exclamation-triangle"></i> <strong>'+GT_I18N.fixErrors+'</strong><ul style="margin:8px 0 0 18px;">'
                    + errors.map(function (er) { return '<li>' + er + '</li>'; }).join('')
                    + '</ul>';
                errContainer.style.display = 'block';
                errContainer.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
                return false;
            }
        });

        /* ---------- Image preview ---------- */
        var imgInput = document.getElementById('gt-image');
        var imgPrev = document.getElementById('gt-img-preview');
        if (imgInput) {
            imgInput.addEventListener('change', function () {
                var file = this.files[0];
                if (!file) return;
                var reader = new FileReader();
                reader.onload = function (ev) {
                    imgPrev.src = ev.target.result;
                    imgPrev.style.display = 'block';
                };
                reader.readAsDataURL(file);
            });
        }

        /* ---------- Auto-open modal if redirected back after validation error ---------- */
        <?php if ($openModal): ?>
            window.addEventListener('DOMContentLoaded', function () { openModal(); });
        <?php endif; ?>

        /* ---------- Toast ---------- */
        <?php
        $flash = getFlash();
        if ($flash):
            ?>
            document.addEventListener('DOMContentLoaded', function () {
                var toast = document.createElement('div');
                toast.className = 'gt-toast<?php echo $flash['type'] === 'error' ? ' gt-toast--error' : ''; ?>';
                toast.innerHTML = '<i class="fas fa-<?php echo $flash['type'] === 'error' ? 'times-circle' : 'check-circle'; ?>"></i> '
                    + <?php echo json_encode($flash['message']); ?>;
                document.body.appendChild(toast);
                setTimeout(function () {
                    toast.style.transition = 'opacity 0.5s';
                    toast.style.opacity = '0';
                    setTimeout(function () { toast.remove(); }, 500);
                }, 4000);
            });
        <?php endif; ?>

    }());
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>