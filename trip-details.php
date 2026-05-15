<?php
// =============================================
// Trip Details Page – Smart Tourism KSA
// =============================================
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/translations.php';
require_once __DIR__ . '/config/database.php';

$id = (int) getGet('id');
if ($id <= 0) {
    setFlash('error', t('td_invalid_trip'));
    redirect(baseUrl() . '/trips.php');
}

// Fetch trip
$stmt = $pdo->prepare("
    SELECT t.*, g.tourName AS guide_name, g.tourPhoto AS guide_photo, g.tourEmail AS guide_email
    FROM trips t
    LEFT JOIN tourguide g ON g.tourID = t.guide_id
    WHERE t.id = ? AND t.status_moderation IN ('approved','closed')
    LIMIT 1
");
$stmt->execute([$id]);
$trip = $stmt->fetch();

if (!$trip) {
    setFlash('error', t('td_trip_not_found'));
    redirect(baseUrl() . '/trips.php');
}

// Computed status (manual 'closed' overrides date-based computation)
$today = date('Y-m-d');
if (($trip['status_moderation'] ?? '') === 'closed') {
    $status = 'closed';
} else {
    $status = ($trip['start_date'] > $today) ? 'upcoming'
        : (($trip['end_date'] < $today) ? 'finished' : 'active');
}

// Duration in days
$startDt = new DateTime($trip['start_date']);
$endDt = new DateTime($trip['end_date']);
$duration = $startDt->diff($endDt)->days + 1;

// Participants list
$pStmt = $pdo->prepare("
    SELECT t.touristName, t.touristPhoto, tp.joined_at
    FROM trip_participants tp
    JOIN tourist t ON t.touristID = tp.user_id
    WHERE tp.trip_id = ?
    ORDER BY tp.joined_at ASC
");
$pStmt->execute([$id]);
$participants = $pStmt->fetchAll();

// Check if current user already booked (based on the `bookings` table)
$alreadyJoined = false;
if (isLoggedIn() && getUserRole() === 'tourist') {
    $jStmt = $pdo->prepare("
        SELECT 1 FROM bookings b
        WHERE b.trip_id = ? AND b.tourist_id = ? AND " . bookingNotCancelledPredicate($pdo, 'b') . "
    ");
    $jStmt->execute([$id, getUserId()]);
    $alreadyJoined = (bool) $jStmt->fetchColumn();
}

// Handle Book/Join action
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'join') {
    if (!isLoggedIn() || getUserRole() !== 'tourist') {
        setFlash('error', t('td_login_to_book'));
        redirect(baseUrl() . '/auth/login.php');
    }
    if (!verifyCSRF()) {
        redirect(baseUrl() . '/trip-details.php?id=' . $id);
    }
    // Re-check booking status (guard against race)
    $reCheck = $pdo->prepare("
        SELECT 1 FROM bookings b
        WHERE b.trip_id = ? AND b.tourist_id = ? AND " . bookingNotCancelledPredicate($pdo, 'b') . "
    ");
    $reCheck->execute([$id, getUserId()]);
    $alreadyBooked = (bool) $reCheck->fetchColumn();

    if ($alreadyBooked) {
        setFlash('error', t('td_already_booked_flash'));
    } elseif ($status === 'closed') {
        setFlash('error', t('td_closed_flash'));
    } elseif ($trip['current_participants'] >= $trip['max_participants']) {
        setFlash('error', t('td_full_flash'));
    } elseif ($status === 'finished') {
        setFlash('error', t('td_finished_flash'));
    } else {
        try {
            $pdo->beginTransaction();

            // 1. Insert into bookings table (tourist ↔ trip relationship)
            insertTripBooking($pdo, $id, (int) getUserId(), 1);

            // 2. Increment participant counter on trip
            $updated = $pdo->prepare("
                UPDATE trips
                SET current_participants = current_participants + 1
                WHERE id = ? AND current_participants < max_participants
            ");
            $updated->execute([$id]);

            if ($updated->rowCount() === 0) {
                throw new RuntimeException('trip_full');
            }

            $pdo->commit();
            setFlash('success', t('td_book_success'));
        } catch (RuntimeException $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            if ($e->getMessage() === 'trip_full') {
                setFlash('error', t('td_full_flash'));
            } else {
                error_log('[trip-details] booking: ' . $e->getMessage());
                setFlash('error', t('td_book_error'));
            }
        } catch (PDOException $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            $errCode = (int) ($e->errorInfo[1] ?? 0);
            error_log('[trip-details] booking PDO [' . $errCode . ']: ' . $e->getMessage());

            if ($errCode === 1062) {
                setFlash('error', t('td_already_booked_flash'));
            } elseif ($errCode === 1452) {
                setFlash('error', t('td_book_invalid_ref'));
            } else {
                setFlash('error', t('td_book_error'));
            }
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            error_log('[trip-details] booking: ' . $e->getMessage());
            setFlash('error', t('td_book_error'));
        }
        redirect(baseUrl() . '/trip-details.php?id=' . $id);
    }
}

$hasCoords = !empty($trip['latitude']) && !empty($trip['longitude']);
$lat = $hasCoords ? floatval($trip['latitude']) : null;
$lng = $hasCoords ? floatval($trip['longitude']) : null;
$imageUrl = !empty($trip['image']) ? baseUrl() . '/uploads/trips/' . $trip['image'] : null;

$tripTitleDisplay = translateField($trip, 'title');
$tripLocationDisplay = translateField($trip, 'location');
$tripDescDisplay = translateField($trip, 'description');

$pageTitle = htmlspecialchars($tripTitleDisplay);
$pageDesc = htmlspecialchars(substr($tripDescDisplay ?? '', 0, 155));

$tripCityId = (int) ($trip['city_id'] ?? 0);
$tripCityName = $tripLocationDisplay !== '' ? $tripLocationDisplay : t('td_city_default');

$tdStatusLabels = [
    'upcoming' => t('td_status_upcoming'),
    'active'   => t('td_status_active'),
    'finished' => t('td_status_finished'),
    'closed'   => t('td_status_closed'),
];

$tripPlaces = [];
$tripSeasons = [];
if ($tripCityId > 0) {
    // Fetch places linked to this city
    $pStmt = $pdo->prepare("SELECT placeID, placeTitle_en, placeTitle_ar, placeImage, placeCategory_en, placeCategory_ar, avg_rating FROM place WHERE city_id = ? AND is_deleted = 0 ORDER BY avg_rating DESC LIMIT 12");
    $pStmt->execute([$tripCityId]);
    $tripPlaces = $pStmt->fetchAll();

    // Fetch seasons linked to this city
    $sStmt = $pdo->prepare("SELECT s.name_en, s.name_ar, s.icon FROM seasons s JOIN city_season cs ON s.id = cs.season_id WHERE cs.city_id = ?");
    $sStmt->execute([$tripCityId]);
    $tripSeasons = $sStmt->fetchAll();
}

require_once __DIR__ . '/includes/header.php';
?>

<?php if ($hasCoords): ?>
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css">
<?php endif; ?>

<!-- ==================== Scoped Styles ==================== -->
<style>
    /* ---- Hero ---- */
    .td-hero {
        position: relative;
        height: 60vh;
        min-height: 340px;
        max-height: 560px;
        overflow: hidden;
        background: #0d3b1f;
    }

    .td-hero__img {
        width: 100%;
        height: 100%;
        object-fit: cover;
        display: block;
        opacity: 0.7;
    }

    .td-hero__placeholder {
        width: 100%;
        height: 100%;
        background: linear-gradient(135deg, #0d3b1f, #2d7a4a);
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 5rem;
        color: rgba(255, 255, 255, 0.25);
    }

    .td-hero__overlay {
        position: absolute;
        inset: 0;
        background: linear-gradient(to top, rgba(0, 0, 0, 0.65) 0%, transparent 55%);
        display: flex;
        align-items: flex-end;
        padding: 40px 24px;
    }

    .td-hero__inner {
        max-width: 1160px;
        margin: 0 auto;
        width: 100%;
    }

    .td-hero__badges {
        display: flex;
        gap: 10px;
        flex-wrap: wrap;
        margin-bottom: 14px;
    }

    .td-hero__title {
        font-family: var(--font-display);
        font-size: clamp(1.8rem, 4vw, 2.8rem);
        color: #fff;
        line-height: 1.2;
        text-shadow: 0 2px 12px rgba(0, 0, 0, 0.4);
    }

    /* back link */
    .td-back {
        display: inline-flex;
        align-items: center;
        gap: 7px;
        font-size: 0.88rem;
        font-weight: 600;
        color: var(--primary);
        text-decoration: none;
        margin-bottom: 28px;
        transition: color 0.2s;
    }

    .td-back:hover {
        color: var(--primary-dark);
    }

    .td-back i {
        font-size: 0.8rem;
    }

    /* ---- Two-column layout ---- */
    .td-layout {
        display: grid;
        grid-template-columns: 1fr 340px;
        gap: 44px;
        align-items: start;
        padding-bottom: 80px;
    }

    /* ---- Left: description + schedule + participants ---- */
    .td-section-title {
        font-family: var(--font-display);
        font-size: 1.4rem;
        color: var(--primary-dark);
        margin-bottom: 16px;
        padding-bottom: 10px;
        border-bottom: 2px solid #f0f0f0;
    }

    .td-description {
        font-size: 1rem;
        line-height: 1.85;
        color: var(--text-dark);
    }

    .td-description p+p {
        margin-top: 14px;
    }

    /* Schedule cards */
    .td-schedule {
        display: grid;
        grid-template-columns: repeat(3, 1fr);
        gap: 14px;
        margin-bottom: 40px;
    }

    .td-schedule-card {
        background: var(--bg-card);
        border: 1.5px solid #f0f0f0;
        border-radius: 14px;
        padding: 16px 18px;
        text-align: center;
    }

    .td-schedule-card__icon {
        font-size: 1.3rem;
        color: var(--primary);
        margin-bottom: 8px;
    }

    .td-schedule-card__label {
        font-size: 0.72rem;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.06em;
        color: var(--text-light);
        margin-bottom: 4px;
    }

    .td-schedule-card__value {
        font-size: 0.92rem;
        font-weight: 600;
        color: var(--text-dark);
    }

    /* Participants list */
    .td-participants-list {
        display: flex;
        flex-wrap: wrap;
        gap: 12px;
        margin-bottom: 40px;
    }

    .td-participant {
        display: flex;
        align-items: center;
        gap: 9px;
        background: var(--bg-card);
        border: 1.5px solid #f0f0f0;
        border-radius: 50px;
        padding: 6px 14px 6px 6px;
    }

    .td-participant__avatar {
        width: 32px;
        height: 32px;
        min-width: 32px;
        border-radius: 50%;
        object-fit: cover;
        background: var(--bg-light);
        display: flex;
        align-items: center;
        justify-content: center;
        color: var(--text-light);
        font-size: 0.9rem;
        overflow: hidden;
    }

    .td-participant__avatar img {
        width: 100%;
        height: 100%;
        object-fit: cover;
        border-radius: 50%;
    }

    .td-participant__name {
        font-size: 0.85rem;
        font-weight: 600;
        color: var(--text-dark);
    }

    /* ---- Right: Sticky Info Card ---- */
    .td-info-card {
        position: sticky;
        top: 90px;
        background: var(--bg-card);
        border-radius: 20px;
        box-shadow: 0 8px 40px rgba(0, 0, 0, 0.10);
        overflow: hidden;
    }

    .td-info-card__head {
        background: linear-gradient(135deg, var(--primary-dark), var(--primary));
        padding: 20px 22px;
        color: #fff;
        font-family: var(--font-display);
        font-size: 1.1rem;
    }

    .td-info-card__body {
        padding: 20px 22px;
    }

    .td-info-row {
        display: flex;
        align-items: center;
        gap: 12px;
        padding: 10px 0;
        border-bottom: 1px solid #f0f0f0;
        font-size: 0.88rem;
    }

    .td-info-row:last-of-type {
        border-bottom: none;
    }

    .td-info-row__icon {
        width: 32px;
        height: 32px;
        min-width: 32px;
        background: #f0f7f2;
        border-radius: 9px;
        display: flex;
        align-items: center;
        justify-content: center;
        color: var(--primary);
        font-size: 0.82rem;
        flex-shrink: 0;
    }

    .td-info-row__label {
        font-size: 0.68rem;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.07em;
        color: var(--text-light);
        margin-bottom: 1px;
    }

    .td-info-row__val {
        font-weight: 600;
        color: var(--text-dark);
        line-height: 1.3;
    }

    /* Participants bar */
    .td-participants-bar-wrap {
        margin: 14px 0;
    }

    .td-participants-bar {
        height: 7px;
        background: #e8e8e8;
        border-radius: 50px;
        overflow: hidden;
        margin-bottom: 6px;
    }

    .td-participants-bar__fill {
        height: 100%;
        background: linear-gradient(90deg, var(--primary), #2d7a4a);
        border-radius: 50px;
    }

    /* Join button */
    .td-join-btn {
        display: flex;
        align-items: center;
        justify-content: center;
        gap: 9px;
        width: 100%;
        padding: 14px 20px;
        border-radius: 14px;
        font-family: var(--font-main);
        font-size: 1rem;
        font-weight: 700;
        border: none;
        cursor: pointer;
        text-decoration: none;
        transition: all 0.25s ease;
        margin-top: 18px;
    }

    .td-join-btn--primary {
        background: var(--primary);
        color: #fff;
    }

    .td-join-btn--primary:hover {
        background: var(--primary-dark);
        color: #fff;
        transform: translateY(-2px);
        box-shadow: 0 8px 24px rgba(26, 92, 46, 0.32);
    }

    .td-join-btn--disabled {
        background: #e0e0e0;
        color: #999;
        cursor: not-allowed;
    }

    .td-join-btn--login {
        background: #2563eb;
        color: #fff;
    }

    .td-join-btn--login:hover {
        background: #1d4ed8;
        color: #fff;
        transform: translateY(-2px);
    }

    /* Leaflet map inside card */
    #trip-minimap {
        margin: 16px 0 0;
        height: 180px;
        border-radius: 12px;
        overflow: hidden;
        position: relative;
        z-index: 0;
        background: #e8e8e8;
        cursor: pointer;
    }

    #trip-minimap .leaflet-pane,
    #trip-minimap .leaflet-tile,
    #trip-minimap .leaflet-marker-icon,
    #trip-minimap .leaflet-marker-shadow,
    #trip-minimap .leaflet-tile-container,
    #trip-minimap .leaflet-map-pane svg,
    #trip-minimap .leaflet-map-pane canvas,
    #trip-minimap .leaflet-zoom-box,
    #trip-minimap .leaflet-image-layer,
    #trip-minimap .leaflet-layer {
        position: absolute;
        left: 0;
        top: 0;
    }

    #trip-minimap .leaflet-container {
        overflow: hidden;
    }

    /* === Location Map Modal === */
    .map-modal-overlay {
        display: none;
        position: fixed;
        inset: 0;
        background: rgba(0, 0, 0, 0.72);
        z-index: 9999;
        align-items: center;
        justify-content: center;
        padding: 20px;
        backdrop-filter: blur(4px);
    }

    .map-modal-overlay.active {
        display: flex;
    }

    .map-modal {
        background: #fff;
        border-radius: 20px;
        width: 100%;
        max-width: 900px;
        max-height: 90vh;
        overflow: hidden;
        display: flex;
        flex-direction: column;
        box-shadow: 0 24px 80px rgba(0, 0, 0, 0.35);
        animation: modalIn 0.25s ease;
    }

    @keyframes modalIn {
        from {
            opacity: 0;
            transform: scale(0.95) translateY(20px);
        }

        to {
            opacity: 1;
            transform: scale(1) translateY(0);
        }
    }

    .map-modal__header {
        display: flex;
        align-items: center;
        justify-content: space-between;
        padding: 18px 24px;
        border-bottom: 1px solid #f0f0f0;
        background: linear-gradient(135deg, var(--primary-dark), var(--primary));
        color: #fff;
    }

    .map-modal__title {
        font-family: var(--font-display);
        font-size: 1.1rem;
    }

    .map-modal__close {
        background: rgba(255, 255, 255, 0.15);
        border: none;
        color: #fff;
        width: 34px;
        height: 34px;
        border-radius: 50%;
        cursor: pointer;
        font-size: 1rem;
        display: flex;
        align-items: center;
        justify-content: center;
        transition: background 0.2s;
    }

    .map-modal__close:hover {
        background: rgba(255, 255, 255, 0.3);
    }

    .map-modal__actions {
        display: flex;
        gap: 10px;
        padding: 14px 20px;
        background: #f8fdf9;
        border-bottom: 1px solid #f0f0f0;
        flex-wrap: wrap;
    }

    #trip-fullmap {
        flex: 1;
        min-height: 420px;
    }

    /* Responsive */
    @media (max-width: 991px) {
        .td-layout {
            grid-template-columns: 1fr;
        }

        .td-info-card {
            position: static;
        }

        .td-schedule {
            grid-template-columns: repeat(2, 1fr);
        }
    }

    @media (max-width: 639px) {
        .td-schedule {
            grid-template-columns: 1fr;
        }

        .td-hero {
            height: 50vh;
        }

        .td-hero__overlay {
            padding: 24px 16px;
        }
    }
</style>

<!-- ==================== Hero ==================== -->
<div class="td-hero">
    <?php if ($imageUrl): ?>
        <img class="td-hero__img" src="<?php echo htmlspecialchars($imageUrl); ?>"
            alt="<?php echo htmlspecialchars(translateField($trip, 'title')); ?>">
    <?php else: ?>
        <?php
        $heroIcons = ['Cultural' => '🏛️', 'Adventure' => '🧗', 'Historical' => '🏰', 'Nature' => '🌿', 'Desert' => '🏜️', 'Entertainment' => '🎭'];
        $heroIcon = $heroIcons[translateField($trip, 'category')] ?? '🗺️';
        ?>
        <div class="td-hero__placeholder"><?php echo $heroIcon; ?></div>
    <?php endif; ?>

    <div class="td-hero__overlay">
        <div class="td-hero__inner">
            <div class="td-hero__badges">
                <?php
                $statusColors = ['upcoming' => 'rgba(37,99,235,0.88)', 'active' => 'rgba(22,163,74,0.88)', 'finished' => 'rgba(107,114,128,0.88)', 'closed' => 'rgba(220,38,38,0.88)'];
                $statusLabels = $tdStatusLabels;
                $statusIcons = ['upcoming' => 'fa-clock', 'active' => 'fa-circle', 'finished' => 'fa-check', 'closed' => 'fa-lock'];
                ?>
                <span class="trip-badge trip-badge--<?php echo $status; ?>" style="font-size:0.8rem;padding:6px 14px;">
                    <i class="fas <?php echo $statusIcons[$status]; ?>"></i> <?php echo $statusLabels[$status]; ?>
                </span>
                <span class="trip-badge trip-badge--category"
                    style="font-size:0.8rem;padding:6px 14px; background:rgba(0,0,0,0.55); color:#fff; display:inline-flex; align-items:center; gap:5px;">
                    <i class="fas fa-map-marker-alt"></i> <?php echo htmlspecialchars($tripLocationDisplay !== '' ? $tripLocationDisplay : t('td_city_default')); ?>
                </span>
            </div>
            <h1 class="td-hero__title"><?php echo htmlspecialchars($tripTitleDisplay); ?></h1>
        </div>
    </div>
</div>

<!-- ==================== Main Content ==================== -->
<section class="section">
    <div class="container">
        <a href="<?php echo $base; ?>/trips.php" class="td-back">
            <i class="fas fa-arrow-<?php echo isArabic() ? 'right' : 'left'; ?>"></i> <?php echo t('td_back_trips'); ?>
        </a>

        <div class="td-layout">

            <!-- LEFT: Description + Schedule + Participants -->
            <div>

                <!-- Description -->
                <h2 class="td-section-title"><i class="fas fa-align-left"
                        style="margin-<?php echo isArabic() ? 'left' : 'right'; ?>:8px;color:var(--primary);"></i><?php echo t('td_about'); ?></h2>
                <div class="td-description" style="margin-bottom:36px;">
                    <?php
                    $desc = trim($tripDescDisplay ?? '');
                    if ($desc) {
                        $paras = preg_split('/\r?\n\r?\n/', $desc);
                        foreach ($paras as $para) {
                            if (trim($para) !== '') {
                                echo '<p>' . nl2br(htmlspecialchars(trim($para))) . '</p>';
                            }
                        }
                    } else {
                        echo '<p style="color:var(--text-light);font-style:italic;">' . htmlspecialchars(t('td_no_description')) . '</p>';
                    }
                    ?>
                </div>

                <!-- City Seasons -->
                <?php if (!empty($tripSeasons)): ?>
                    <h2 class="td-section-title"><i class="fas fa-cloud-sun"
                            style="margin-<?php echo isArabic() ? 'left' : 'right'; ?>:8px;color:var(--primary);"></i><?php echo t('td_best_seasons'); ?>
                        <?php echo htmlspecialchars($tripCityName); ?></h2>
                    <div style="display:flex; gap:10px; flex-wrap:wrap; margin-bottom:36px;">
                        <?php foreach ($tripSeasons as $season): ?>
                            <div
                                style="background:var(--bg-card); border: 1px solid #f0f0f0; border-radius: 50px; padding: 8px 16px; font-size:0.9rem; font-weight:600; color:var(--text-dark); display:flex; align-items:center; gap:6px; box-shadow:0 2px 8px rgba(0,0,0,0.03);">
                                <span><?php echo htmlspecialchars($season['icon'] ?? ''); ?></span>
                                <?php echo htmlspecialchars(translateField($season, 'name')); ?>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>

                <!-- Places to Visit -->
                <?php if (!empty($tripPlaces)): ?>
                    <h2 class="td-section-title"><i class="fas fa-map-marked-alt"
                            style="margin-<?php echo isArabic() ? 'left' : 'right'; ?>:8px;color:var(--primary);"></i><?php echo t('td_places_visit'); ?>
                        <?php echo htmlspecialchars($tripCityName); ?></h2>
                    <div
                        style="display:grid; grid-template-columns: repeat(auto-fill, minmax(180px, 1fr)); gap:16px; margin-bottom:36px;">
                        <?php foreach ($tripPlaces as $pl):
                            $plImg = !empty($pl['placeImage']) ? baseUrl() . '/uploads/places/' . $pl['placeImage'] : baseUrl() . '/assets/images/placeholder.png';
                            ?>
                            <a href="<?php echo baseUrl(); ?>/place-details.php?id=<?php echo $pl['placeID']; ?>"
                                style="text-decoration:none; display:block; background:var(--bg-card); border-radius:12px; overflow:hidden; border:1px solid #f0f0f0; transition: transform 0.2s, box-shadow 0.2s; color:inherit;"
                                onmouseover="this.style.transform='translateY(-3px)'; this.style.boxShadow='0 8px 20px rgba(0,0,0,0.08)';"
                                onmouseout="this.style.transform='translateY(0)'; this.style.boxShadow='none';">
                                <div style="height:120px; width:100%; overflow:hidden; background:var(--bg-light);">
                                    <img src="<?php echo htmlspecialchars($plImg); ?>"
                                        alt="<?php echo htmlspecialchars(translateField($pl, 'placeTitle')); ?>"
                                        style="width:100%; height:100%; object-fit:cover;">
                                </div>
                                <div style="padding:12px;">
                                    <div
                                        style="font-family:var(--font-display); font-size:0.95rem; font-weight:600; color:var(--primary-dark); margin-bottom:6px; white-space:nowrap; overflow:hidden; text-overflow:ellipsis;">
                                        <?php echo htmlspecialchars(translateField($pl, 'placeTitle')); ?>
                                    </div>
                                    <div
                                        style="display:flex; justify-content:space-between; align-items:center; font-size:0.8rem;">
                                        <span
                                            style="background:#f0f7f2; color:var(--primary); padding:3px 8px; border-radius:4px; font-weight:600;">
                                            <?php echo htmlspecialchars(translateField($pl, 'placeCategory') ?? 'Tourism'); ?>
                                        </span>
                                        <?php if (isset($pl['avg_rating']) && $pl['avg_rating'] > 0): ?>
                                            <span style="color:#f59e0b; font-weight:700;"><i class="fas fa-star"
                                                    style="font-size:0.75rem;"></i>
                                                <?php echo number_format($pl['avg_rating'], 1); ?></span>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </a>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>

                <!-- Trip Schedule -->
                <h2 class="td-section-title"><i class="fas fa-calendar-alt"
                        style="margin-<?php echo isArabic() ? 'left' : 'right'; ?>:8px;color:var(--primary);"></i><?php echo t('td_schedule'); ?></h2>
                <div class="td-schedule" style="margin-bottom:36px;">
                    <div class="td-schedule-card">
                        <div class="td-schedule-card__icon"><i class="fas fa-calendar-plus"></i></div>
                        <div class="td-schedule-card__label"><?php echo t('td_start_date'); ?></div>
                        <div class="td-schedule-card__value">
                            <?php echo date('d M Y', strtotime($trip['start_date'])); ?></div>
                    </div>
                    <div class="td-schedule-card">
                        <div class="td-schedule-card__icon"><i class="fas fa-calendar-minus"></i></div>
                        <div class="td-schedule-card__label"><?php echo t('td_end_date'); ?></div>
                        <div class="td-schedule-card__value"><?php echo date('d M Y', strtotime($trip['end_date'])); ?>
                        </div>
                    </div>
                    <div class="td-schedule-card">
                        <div class="td-schedule-card__icon"><i class="fas fa-hourglass-half"></i></div>
                        <div class="td-schedule-card__label"><?php echo t('td_duration'); ?></div>
                        <div class="td-schedule-card__value"><?php echo $duration === 1
                            ? sprintf(t('td_duration_days_one'), $duration)
                            : sprintf(t('td_duration_days'), $duration); ?></div>
                    </div>
                </div>

                <!-- Participants Section -->
                <h2 class="td-section-title"><i class="fas fa-users"
                        style="margin-<?php echo isArabic() ? 'left' : 'right'; ?>:8px;color:var(--primary);"></i><?php echo t('td_participants'); ?>
                    <small
                        style="font-size:0.8rem;font-weight:400;color:var(--text-light);margin-<?php echo isArabic() ? 'right' : 'left'; ?>:10px;"><?php echo sprintf(t('td_participants_joined'), count($participants)); ?></small>
                </h2>

                <?php if (!empty($participants)): ?>
                    <div class="td-participants-list">
                        <?php foreach ($participants as $p): ?>
                            <div class="td-participant">
                                <div class="td-participant__avatar">
                                    <?php if (!empty($p['touristPhoto'])): ?>
                                        <img src="<?php echo $base; ?>/uploads/profiles/<?php echo htmlspecialchars($p['touristPhoto']); ?>"
                                            alt="<?php echo htmlspecialchars($p['touristName']); ?>">
                                    <?php else: ?>
                                        <i class="fas fa-user"></i>
                                    <?php endif; ?>
                                </div>
                                <span class="td-participant__name"><?php echo htmlspecialchars($p['touristName']); ?></span>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php else: ?>
                    <p style="color:var(--text-light);font-style:italic;margin-bottom:36px;"><?php echo t('td_no_participants'); ?></p>
                <?php endif; ?>

            </div><!-- /left -->

            <!-- RIGHT: Sticky Info Card -->
            <aside class="td-info-card">
                <div class="td-info-card__head">
                    <i class="fas fa-info-circle" style="margin-<?php echo isArabic() ? 'left' : 'right'; ?>:8px;"></i><?php echo t('td_trip_info'); ?>
                </div>
                <div class="td-info-card__body">

                    <?php if ($tripLocationDisplay !== ''): ?>
                        <div class="td-info-row">
                            <div class="td-info-row__icon"><i class="fas fa-map-marker-alt"></i></div>
                            <div>
                                <div class="td-info-row__label"><?php echo t('td_location'); ?></div>
                                <div class="td-info-row__val"><?php echo htmlspecialchars($tripLocationDisplay); ?></div>
                            </div>
                        </div>
                    <?php endif; ?>

                    <?php if (!empty($trip['guide_name'])): ?>
                        <div class="td-info-row">
                            <div class="td-info-row__icon"><i class="fas fa-user-tie"></i></div>
                            <div>
                                <div class="td-info-row__label"><?php echo t('td_guide'); ?></div>
                                <div class="td-info-row__val"><?php echo htmlspecialchars($trip['guide_name']); ?></div>
                            </div>
                        </div>
                    <?php endif; ?>



                    <div class="td-info-row">
                        <div class="td-info-row__icon"><i class="fas fa-coins"></i></div>
                        <div>
                            <div class="td-info-row__label"><?php echo t('td_price'); ?></div>
                            <div class="td-info-row__val">
                                <span class="price" data-price="<?php echo (float) $trip['price']; ?>">
                                    <?php echo sprintf(t('td_price_sar'), number_format((float) $trip['price'], 2)); ?>
                                </span>
                            </div>
                        </div>
                    </div>

                    <!-- Participants count + bar -->
                    <div class="td-info-row" style="flex-direction:column;align-items:flex-start;gap:8px;">
                        <div style="display:flex;align-items:center;gap:12px;width:100%;">
                            <div class="td-info-row__icon"><i class="fas fa-users"></i></div>
                            <div>
                                <div class="td-info-row__label"><?php echo t('td_participants'); ?></div>
                                <div class="td-info-row__val">
                                    <?php echo $trip['current_participants']; ?> /
                                    <?php echo $trip['max_participants']; ?>
                                    <?php if ($trip['current_participants'] >= $trip['max_participants']): ?>
                                        <span
                                            style="color:#dc2626;font-size:0.75rem;margin-<?php echo isArabic() ? 'right' : 'left'; ?>:5px;font-weight:700;"><?php echo t('td_full'); ?></span>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                        <div class="td-participants-bar" style="width:100%;">
                            <?php $pct = $trip['max_participants'] > 0 ? min(100, round($trip['current_participants'] / $trip['max_participants'] * 100)) : 0; ?>
                            <div class="td-participants-bar__fill" style="width:<?php echo $pct; ?>%;"></div>
                        </div>
                    </div>

                    <!-- Map preview + View Location button -->
                    <?php if ($hasCoords): ?>
                        <div id="trip-minimap" onclick="openMapModal()" title="Click to view full map"></div>
                        <button type="button" onclick="openMapModal()" class="td-join-btn td-join-btn--primary"
                            style="margin-top:10px;background:linear-gradient(135deg,#1a5c2e,#2d7a4a);">
                            <i class="fas fa-map-marker-alt"></i> <?php echo t('td_view_map'); ?>
                        </button>
                    <?php endif; ?>

                    <!-- Book Button -->
                    <form method="POST" action="<?php echo $base; ?>/trip-details.php?id=<?php echo $id; ?>">
                        <?php echo csrfField(); ?>
                        <input type="hidden" name="action" value="join">

                        <?php if (!isLoggedIn()): ?>
                            <a href="<?php echo $base; ?>/auth/login.php" class="td-join-btn td-join-btn--login"
                                style="display:flex;margin-top:18px;">
                                <i class="fas fa-sign-in-alt"></i> <?php echo t('td_login_book'); ?>
                            </a>
                        <?php elseif (getUserRole() !== 'tourist'): ?>
                            <button type="button" class="td-join-btn td-join-btn--disabled" disabled>
                                <i class="fas fa-lock"></i> <?php echo t('td_tourists_only'); ?>
                            </button>
                        <?php elseif ($alreadyJoined): ?>
                            <button type="button" class="td-join-btn"
                                style="background:#f0f7f2;color:var(--primary);margin-top:18px;cursor:default;" disabled>
                                <i class="fas fa-check-circle"></i> <?php echo t('td_already_booked'); ?>
                            </button>
                            <a href="<?php echo $base; ?>/tourist/my-bookings.php" class="td-join-btn td-join-btn--primary"
                                style="margin-top:8px;background:var(--primary-dark);">
                                <i class="fas fa-ticket-alt"></i> <?php echo t('td_view_bookings'); ?>
                            </a>
                        <?php elseif ($status === 'closed'): ?>
                            <button type="button" class="td-join-btn td-join-btn--disabled" disabled>
                                <i class="fas fa-lock"></i> <?php echo t('td_trip_closed'); ?>
                            </button>
                        <?php elseif ($status === 'finished'): ?>
                            <button type="button" class="td-join-btn td-join-btn--disabled" disabled>
                                <i class="fas fa-flag-checkered"></i> <?php echo t('td_trip_finished'); ?>
                            </button>
                        <?php elseif ($trip['current_participants'] >= $trip['max_participants']): ?>
                            <button type="button" class="td-join-btn td-join-btn--disabled" disabled>
                                <i class="fas fa-ban"></i> <?php echo t('td_fully_booked'); ?>
                            </button>
                        <?php else: ?>
                            <button type="submit" class="td-join-btn td-join-btn--primary">
                                <i class="fas fa-ticket-alt"></i> <?php echo t('td_book_trip'); ?>
                            </button>
                        <?php endif; ?>
                    </form>

                </div><!-- /body -->
            </aside>

        </div><!-- /layout -->
    </div><!-- /container -->
</section>

<?php if ($hasCoords): ?>
    <!-- Full-screen Location Modal -->
    <div class="map-modal-overlay" id="mapModalOverlay" onclick="handleOverlayClick(event)">
        <div class="map-modal">
            <div class="map-modal__header">
                <div class="map-modal__title">
                    <i class="fas fa-map-marker-alt" style="margin-right:8px;"></i>
                    <?php echo htmlspecialchars($tripTitleDisplay); ?> — <?php echo t('td_location'); ?>
                </div>
                <button class="map-modal__close" onclick="closeMapModal()" title="<?php echo htmlspecialchars(t('chat_close')); ?>">
                    <i class="fas fa-times"></i>
                </button>
            </div>
            <div class="map-modal__actions">
                <a href="https://www.google.com/maps?q=<?php echo $lat; ?>,<?php echo $lng; ?>" target="_blank"
                    rel="noopener" class="btn btn-outline btn-sm">
                    <i class="fas fa-external-link-alt"></i> <?php echo t('td_open_google_maps'); ?>
                </a>
                <span style="font-size:0.83rem;color:var(--text-light);align-self:center;">
                    <i class="fas fa-crosshairs"></i>
                    <?php echo $lat; ?>, <?php echo $lng; ?>
                </span>
            </div>
            <div id="trip-fullmap"></div>
        </div>
    </div>
<?php endif; ?>

<?php require_once __DIR__ . '/includes/footer.php'; ?>

<?php if ($hasCoords): ?>
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
    <script>
        (function () {
            'use strict';
            var lat = <?php echo json_encode($lat); ?>;
            var lng = <?php echo json_encode($lng); ?>;
            var title = <?php echo json_encode($tripTitleDisplay, JSON_UNESCAPED_UNICODE); ?>;

            var miniMap = null;
            var fullMap = null;
            var fullMapInited = false;

            var redIcon, greenIcon;

            function makeIcons() {
                redIcon = L.icon({
                    iconUrl: 'https://raw.githubusercontent.com/pointhi/leaflet-color-markers/master/img/marker-icon-2x-red.png',
                    shadowUrl: 'https://cdnjs.cloudflare.com/ajax/libs/leaflet/1.9.4/images/marker-shadow.png',
                    iconSize: [25, 41], iconAnchor: [12, 41],
                    popupAnchor: [1, -34], shadowSize: [41, 41]
                });
            }

            function initMinimap() {
                if (typeof L === 'undefined') return;
                makeIcons();
                var container = document.getElementById('trip-minimap');
                if (!container) return;
                miniMap = L.map('trip-minimap', {
                    center: [lat, lng], zoom: 13,
                    zoomControl: false, scrollWheelZoom: false,
                    dragging: false, doubleClickZoom: false,
                    keyboard: false, attributionControl: true
                });
                L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                    attribution: '&copy; <a href="https://www.openstreetmap.org/copyright" target="_blank">OpenStreetMap</a>',
                    maxZoom: 19
                }).addTo(miniMap);
                L.marker([lat, lng], { icon: redIcon }).addTo(miniMap)
                    .bindPopup('<strong>' + title + '</strong>');
                setTimeout(function () { miniMap.invalidateSize(); }, 250);
            }

            function initFullMap() {
                if (fullMapInited) { fullMap.invalidateSize(); return; }
                if (typeof L === 'undefined') return;
                fullMapInited = true;
                fullMap = L.map('trip-fullmap', {
                    center: [lat, lng], zoom: 14,
                    scrollWheelZoom: true
                });
                L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                    attribution: '&copy; <a href="https://www.openstreetmap.org/copyright" target="_blank">OpenStreetMap</a>',
                    maxZoom: 19
                }).addTo(fullMap);
                L.marker([lat, lng], { icon: redIcon }).addTo(fullMap)
                    .bindPopup('<strong>' + title + '</strong><br><small>' + lat.toFixed(6) + ', ' + lng.toFixed(6) + '</small>')
                    .openPopup();
            }

            window.openMapModal = function () {
                var overlay = document.getElementById('mapModalOverlay');
                overlay.classList.add('active');
                document.body.style.overflow = 'hidden';
                setTimeout(function () { initFullMap(); fullMap.invalidateSize(); }, 150);
            };

            window.closeMapModal = function () {
                document.getElementById('mapModalOverlay').classList.remove('active');
                document.body.style.overflow = '';
            };

            window.handleOverlayClick = function (e) {
                if (e.target === document.getElementById('mapModalOverlay')) closeMapModal();
            };

            // ESC key closes modal
            document.addEventListener('keydown', function (e) {
                if (e.key === 'Escape') closeMapModal();
            });

            if (document.readyState === 'loading') {
                document.addEventListener('DOMContentLoaded', initMinimap);
            } else {
                initMinimap();
            }
        }());
    </script>
<?php endif; ?>