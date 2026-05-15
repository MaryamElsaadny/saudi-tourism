<?php
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/translations.php';
require_once __DIR__ . '/../config/database.php';
requireRole('tourist');

$touristID = getUserId();
$tripID    = isset($_GET['trip']) ? intval($_GET['trip']) : 0;

// 1. Get trip info — must belong to this tourist
$stmt = $pdo->prepare("SELECT * FROM privatetrip WHERE tripID = ? AND touristID = ?");
$stmt->execute([$tripID, $touristID]);
$trip = $stmt->fetch();

if (!$trip) {
    setFlash('error', t('pt_trip_not_found'));
    redirect(baseUrl() . '/tourist/manage-trips.php');
}

normalizePrivateTripRow($trip, $pdo);
$tripDestination = localizedPrivateTripDestination($trip);
$tripTypeLabel   = privateTripTypeLabel($trip['trip_type']);
$isPreview       = in_array($trip['status'] ?? 'draft', ['accepted', 'rejected', 'modified'], true);
$tripStatus      = $trip['status'] ?? 'draft';

// 2. Map trip_type → placeCategory (handles name variants)
$typeMap = [
    'Adventure'   => ['Adventure', 'Nature & Desert', 'Nature'],
    'Cultural'    => ['Cultural', 'Cultural & Heritage'],
    'Historical'  => ['History', 'Cultural & Heritage', 'Historical'],
    'Relaxation'  => ['Entertainment', 'Nature & Desert', 'Nature'],
    'Nature'      => ['Nature & Desert', 'Nature', 'Adventure'],
];
$tripType  = $trip['trip_type'];
$city      = localizedPrivateTripDestination($trip);
if ($city === '' && !empty($trip['Destination'])) {
    $city = $trip['Destination'];
}
$matchCats = $typeMap[$tripType] ?? [$tripType];

// Build placeholders for IN(...)
$inPlaceholders = implode(',', array_fill(0, count($matchCats), '?'));
$stmt = $pdo->prepare(
    "SELECT placeID, placeTitle_en, placeTitle_ar, placeDesc_en, placeDesc_ar,
            placeLocation_en, placeLocation_ar, placeCategory_en, placeCategory_ar,
            placeImage, ticketPrice, duration_hours, avg_rating, latitude, longitude
     FROM place
     WHERE placeCategory_en IN ($inPlaceholders)
     ORDER BY (placeLocation_en LIKE ?) DESC, avg_rating DESC
     LIMIT 18"
);
$stmt->execute(array_merge($matchCats, ['%' . $city . '%']));
$places = $stmt->fetchAll();

// Fallback: destination-only search
if (empty($places)) {
    $stmt = $pdo->prepare("SELECT placeID, placeTitle_en, placeTitle_ar, placeDesc_en, placeDesc_ar, placeLocation_en, placeLocation_ar, placeCategory_en, placeCategory_ar, placeImage, ticketPrice, duration_hours, avg_rating, latitude, longitude FROM place WHERE placeLocation_en LIKE ? ORDER BY avg_rating DESC LIMIT 12");
    $stmt->execute(['%' . $city . '%']);
    $places = $stmt->fetchAll();
}

// Final fallback: any 12 places
if (empty($places)) {
    $places = $pdo->query("SELECT placeID, placeTitle_en, placeTitle_ar, placeDesc_en, placeDesc_ar, placeLocation_en, placeLocation_ar, placeCategory_en, placeCategory_ar, placeImage, ticketPrice, duration_hours, avg_rating, latitude, longitude FROM place ORDER BY placeID DESC LIMIT 12")->fetchAll();
}

// 3. Current plan items grouped by day
$stmt = $pdo->prepare(
    "SELECT tp.*, p.placeTitle_en, p.placeTitle_ar, p.placeImage,
            p.placeLocation_en, p.placeLocation_ar,
            p.ticketPrice, p.duration_hours, p.avg_rating
     FROM tripplan tp
     LEFT JOIN place p ON tp.activityID = p.placeID
     WHERE tp.tripID = ?
     ORDER BY tp.day_number ASC, tp.sort_order ASC"
);
$stmt->execute([$tripID]);
$planItemsRaw = $stmt->fetchAll();

$totalDays  = max(1, (int) round((strtotime($trip['endDate']) - strtotime($trip['startDate'])) / 86400) + 1);
$planByDay  = [];
for ($i = 1; $i <= $totalDays; $i++) { $planByDay[$i] = []; }
foreach ($planItemsRaw as $item) {
    $d = isset($planByDay[$item['day_number']]) ? $item['day_number'] : 1;
    $planByDay[$d][] = $item;
}

// 3b. Fetch plan places with coordinates for mini-map
try {
    $stmtCoords = $pdo->prepare(
        "SELECT p.placeTitle_en, p.placeTitle_ar, p.latitude, p.longitude, p.placeLocation_en, p.placeLocation_ar
         FROM tripplan tp
         JOIN place p ON tp.activityID = p.placeID
         WHERE tp.tripID = ? AND p.latitude IS NOT NULL AND p.longitude IS NOT NULL"
    );
    $stmtCoords->execute([$tripID]);
    $planCoords = $stmtCoords->fetchAll();
    foreach ($planCoords as &$coordRow) {
        $coordRow['placeTitle']    = translateField($coordRow, 'placeTitle');
        $coordRow['placeLocation'] = translateField($coordRow, 'placeLocation');
    }
    unset($coordRow);
} catch (Throwable $e) { $planCoords = []; }

// 3c. Fetch assigned guide info
$guideInfo = null;
if (!empty($trip['guide_id'])) {
    try {
        $stmtG = $pdo->prepare("SELECT tourName, tourPhoto, tourPhone, tourLanguages, specialization, avg_rating, bio FROM tourguide WHERE tourID = ?");
        $stmtG->execute([$trip['guide_id']]);
        $guideInfo = $stmtG->fetch();
    } catch (Throwable $e) { $guideInfo = null; }
}

// 4. Ensure trip_members table exists (idempotent)
try {
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS `trip_members` (
            `id`         INT          NOT NULL AUTO_INCREMENT,
            `trip_id`    INT          NOT NULL,
            `user_email` VARCHAR(255) NOT NULL,
            `status`     ENUM('pending','accepted') NOT NULL DEFAULT 'pending',
            `created_at` TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (`id`),
            UNIQUE KEY `uq_trip_email` (`trip_id`, `user_email`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
    ");
} catch (Throwable $e) {
    // Already exists — safe to ignore
}

// 5. Invited friends for this trip
try {
    $invitedMembers = fetchTripMemberInvites($pdo, $tripID);
} catch (Throwable $e) {
    error_log('[trip-plan] fetch invites failed: ' . $e->getMessage());
    $invitedMembers = [];
}

$pageTitle = sprintf(t('tourist_plan_trip'), $tripDestination);
require_once __DIR__ . '/../includes/header.php';
?>

<style>
/* =====================================================
   Private Trip Planner — Premium UI
   ===================================================== */
:root {
    --pt-green:      #1a5c2e;
    --pt-green-lt:   #2e7d4f;
    --pt-green-bg:   #ecfdf5;
    --pt-border:     #e2e8f0;
    --pt-muted:      #64748b;
    --pt-dark:       #1e293b;
    --pt-card-bg:    #ffffff;
    --pt-sidebar-w:  300px;   /* reduced from 340px */
    --pt-radius:     16px;
    --pt-shadow:     0 4px 20px rgba(0,0,0,.08);
    --pt-shadow-lg:  0 12px 40px rgba(0,0,0,.12);
    --pt-transition: all .25s ease;
}

/* ---- Layout ---- */
.pt-layout {
    display: flex;
    gap: 22px;
    align-items: flex-start;
    margin-top: -60px;
    padding-bottom: 60px;
}

.pt-catalog { flex: 1; min-width: 0; }

.pt-sidebar {
    width: min(var(--pt-sidebar-w), 30vw);  /* scales down on smaller screens */
    min-width: 240px;
    flex-shrink: 0;
    position: sticky;
    top: 80px;
    max-height: calc(100vh - 110px);
    overflow-y: auto;
    display: flex;
    flex-direction: column;
    gap: 16px;
    scrollbar-width: thin;
    scrollbar-color: #c7e5d3 transparent;
}
.pt-sidebar::-webkit-scrollbar { width: 4px; }
.pt-sidebar::-webkit-scrollbar-track { background: transparent; }
.pt-sidebar::-webkit-scrollbar-thumb { background: #c7e5d3; border-radius: 4px; }

/* Large laptops ≥1200px: give more space */
@media (min-width: 1200px) {
    :root { --pt-sidebar-w: 320px; }
    .pt-layout { gap: 28px; }
}

/* Tablet (≤1100px): stack vertically */
@media (max-width: 1100px) {
    .pt-layout {
        flex-direction: column;
        margin-top: 0;
        gap: 18px;
        padding-bottom: 40px;
    }
    .pt-sidebar {
        width: 100%;
        min-width: unset;
        position: static;
        max-height: none;
        overflow-y: visible;
    }
}

/* Mobile (≤640px) */
@media (max-width: 640px) {
    .pt-layout { gap: 14px; padding-bottom: 30px; }
    .catalog-header { padding: 16px 18px; }
    .catalog-header h2 { font-size: 1.1rem; }
    .sidebar-card-body { padding: 14px 16px; }
    .sidebar-card-header { padding: 14px 16px 10px; }
    .day-pill { padding: 5px 10px; font-size: .78rem; }
    .filter-bar { gap: 6px; }
    .filter-pill { padding: 5px 10px; font-size: .75rem; }
    .btn-submit-plan { padding: 12px; font-size: .9rem; }
}

/* ---- Catalog header ---- */
.catalog-header {
    background: var(--pt-card-bg);
    padding: 22px 26px;
    border-radius: var(--pt-radius);
    box-shadow: var(--pt-shadow);
    margin-bottom: 20px;
    border: 1px solid var(--pt-border);
}
.catalog-header h2 { margin: 0 0 4px; color: var(--pt-dark); font-size: 1.35rem; }
.catalog-header p  { margin: 0; color: var(--pt-muted); font-size: .93rem; }

/* ---- Place grid & cards ---- */
.place-grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(200px, 1fr));
    gap: 16px;
}
@media (max-width: 640px) {
    .place-grid { grid-template-columns: 1fr; gap: 14px; }
}

.place-card {
    background: var(--pt-card-bg);
    border-radius: var(--pt-radius);
    overflow: hidden;
    box-shadow: var(--pt-shadow);
    border: 1px solid var(--pt-border);
    display: flex;
    flex-direction: column;
    transition: var(--pt-transition);
}
.place-card:hover {
    transform: translateY(-6px);
    box-shadow: var(--pt-shadow-lg);
    border-color: #c7e5d3;
}

/* image wrapper — no broken images */
.place-img-wrap {
    position: relative;
    height: 180px;
    overflow: hidden;
    background: linear-gradient(135deg, #c7e5d3 0%, #e8ede3 100%);
}
.place-img-wrap img {
    width: 100%; height: 100%;
    object-fit: cover;
    display: block;
    transition: transform .4s ease;
}
.place-card:hover .place-img-wrap img { transform: scale(1.05); }
.place-img-placeholder {
    width: 100%; height: 100%;
    display: flex; align-items: center; justify-content: center;
    color: var(--pt-green); font-size: 2.8rem; opacity: .4;
}

.place-badge {
    position: absolute; top: 12px; right: 12px;
    background: rgba(255,255,255,.92);
    padding: 4px 11px; border-radius: 20px;
    font-size: .72rem; font-weight: 700;
    color: var(--pt-green-lt);
    backdrop-filter: blur(4px);
}

/* place content */
.place-body {
    padding: 18px 20px;
    flex: 1; display: flex; flex-direction: column;
}
.place-name {
    font-size: 1.05rem; font-weight: 700;
    margin: 0 0 8px; color: var(--pt-dark);
}
.place-meta-row {
    display: flex; flex-wrap: wrap; gap: 10px;
    font-size: .8rem; color: var(--pt-muted);
    margin-bottom: 12px;
}
.place-meta-row span { display: flex; align-items: center; gap: 4px; }
.place-desc {
    font-size: .87rem; color: #475569; line-height: 1.55;
    margin-bottom: 16px;
    overflow: hidden; text-overflow: ellipsis;
    display: -webkit-box;
    -webkit-line-clamp: 3;
    -webkit-box-orient: vertical;
    flex: 1;
}
.place-actions { display: flex; gap: 8px; }

.btn-add-place {
    flex: 1; background: var(--pt-green-lt);
    color: #fff; border: none; padding: 10px 14px;
    border-radius: 10px; font-weight: 600; font-size: .88rem;
    cursor: pointer; display: flex; align-items: center; justify-content: center; gap: 6px;
    transition: var(--pt-transition);
}
.btn-add-place:hover { background: var(--pt-green); transform: translateY(-1px); }
.btn-add-place.added { background: #94a3b8; cursor: not-allowed; }

.btn-view-detail {
    background: #f1f5f9; color: #334155; border: none;
    padding: 10px 14px; border-radius: 10px;
    cursor: pointer; transition: var(--pt-transition); font-size: .88rem;
}
.btn-view-detail:hover { background: var(--pt-border); }

/* ---- Sidebar cards ---- */
.sidebar-card {
    background: var(--pt-card-bg);
    border-radius: var(--pt-radius);
    box-shadow: var(--pt-shadow);
    border: 1px solid var(--pt-border);
    overflow: visible;
    
}
.sidebar-card-header {
    padding: 18px 22px 14px;
    border-bottom: 1px solid var(--pt-border);
    display: flex; align-items: center; justify-content: space-between;
}
.sidebar-card-header h3 {
    margin: 0; font-size: 1rem; color: var(--pt-dark);
    display: flex; align-items: center; gap: 8px;
}
.sidebar-card-header h3 i { color: var(--pt-green-lt); }
.sidebar-card-body { padding: 18px 22px; }

/* Day selector */
.day-selector {
    display: flex; gap: 8px; overflow-x: auto;
    padding-bottom: 12px;
    scrollbar-width: none;
}
.day-selector::-webkit-scrollbar { display: none; }
.day-pill {
    padding: 7px 16px;
    background: #f8fafc; border: 1px solid var(--pt-border);
    border-radius: 30px; font-size: .82rem; font-weight: 600;
    cursor: pointer; white-space: nowrap; transition: var(--pt-transition);
    color: var(--pt-muted);
}
.day-pill.active {
    background: var(--pt-green-lt); color: #fff;
    border-color: var(--pt-green-lt);
}
.day-pill:hover:not(.active) { border-color: var(--pt-green-lt); color: var(--pt-green-lt); }

/* Plan items */
.plan-items-list { display: flex; flex-direction: column; gap: 10px; }

.plan-item {
    padding: 12px 14px;
    background: #f8fafc; border-radius: 12px;
    border: 1px solid var(--pt-border);
    display: flex; align-items: center; gap: 12px;
    animation: ptFadeIn .3s ease both;
    transition: opacity .3s, transform .3s;
}
@keyframes ptFadeIn {
    from { opacity: 0; transform: translateY(6px); }
    to   { opacity: 1; transform: translateY(0); }
}
.plan-item-thumb {
    width: 44px; height: 44px; border-radius: 8px;
    object-fit: cover; flex-shrink: 0;
    background: linear-gradient(135deg, #c7e5d3, #e8ede3);
}
.plan-item-thumb-placeholder {
    width: 44px; height: 44px; border-radius: 8px; flex-shrink: 0;
    background: linear-gradient(135deg, #c7e5d3, #e8ede3);
    display: flex; align-items: center; justify-content: center;
    color: var(--pt-green); font-size: 1.1rem;
}
.plan-item-info { flex: 1; min-width: 0; }
.plan-item-info h4 {
    margin: 0; font-size: .88rem; color: var(--pt-dark);
    white-space: nowrap; overflow: hidden; text-overflow: ellipsis;
}
.plan-item-info p { margin: 2px 0 0; font-size: .75rem; color: var(--pt-muted); }
.btn-remove {
    color: #ef4444; background: none; border: none;
    cursor: pointer; padding: 5px; border-radius: 6px; font-size: .9rem;
    transition: var(--pt-transition); flex-shrink: 0;
}
.btn-remove:hover { background: #fee2e2; }

.plan-empty-msg {
    text-align: center; padding: 22px 16px; color: #94a3b8;
}
.plan-empty-msg i { font-size: 1.6rem; display: block; margin-bottom: 8px; }
.plan-empty-msg p { margin: 0; font-size: .85rem; }

/* Submit button */
.btn-submit-plan {
    width: 100%;
    background: linear-gradient(135deg, #1a5c38, #2e7d4f);
    color: #fff; border: none; padding: 15px;
    border-radius: 12px; font-weight: 700; font-size: 1rem;
    cursor: pointer; display: flex; align-items: center; justify-content: center; gap: 10px;
    box-shadow: 0 4px 16px rgba(46,125,79,.25);
    transition: var(--pt-transition);
}
.btn-submit-plan:hover:not(:disabled) { transform: translateY(-2px); box-shadow: 0 8px 24px rgba(46,125,79,.3); }
.btn-submit-plan:disabled { opacity: .6; cursor: not-allowed; }

/* ---- Share & Invite Card ---- */
.share-link-box {
    display: flex; gap: 8px;
}
.share-link-input {
    flex: 1; padding: 10px 14px;
    border: 1px solid var(--pt-border); border-radius: 10px;
    font-size: .85rem; color: var(--pt-muted);
    background: #f8fafc; min-width: 0;
}
.btn-copy {
    padding: 10px 16px; background: var(--pt-green-bg);
    color: var(--pt-green-lt); border: 1px solid #a7d7bc;
    border-radius: 10px; font-weight: 700; font-size: .82rem;
    cursor: pointer; white-space: nowrap; transition: var(--pt-transition);
    display: flex; align-items: center; gap: 5px;
}
.btn-copy:hover { background: var(--pt-green-lt); color: #fff; border-color: var(--pt-green-lt); }
.btn-copy.copied { background: #dcfce7; color: #16a34a; border-color: #86efac; }

.invite-form { margin-top: 18px; }
.invite-input-row { display: flex; gap: 8px; }
.invite-email-input {
    flex: 1; padding: 10px 14px;
    border: 2px solid var(--pt-border); border-radius: 10px;
    font-size: .88rem; transition: border-color .2s; min-width: 0;
}
.invite-email-input:focus { outline: none; border-color: var(--pt-green-lt); }
.btn-invite {
    padding: 10px 18px;
    background: var(--pt-green-lt); color: #fff;
    border: none; border-radius: 10px; font-weight: 700;
    cursor: pointer; font-size: .88rem; transition: var(--pt-transition);
    display: flex; align-items: center; gap: 6px; white-space: nowrap;
}
.btn-invite:hover:not(:disabled) { background: var(--pt-green); }
.btn-invite:disabled { opacity: .65; cursor: not-allowed; }
.btn-invite .spinner {
    width: 14px; height: 14px; border: 2px solid rgba(255,255,255,.4);
    border-top-color: #fff; border-radius: 50%;
    animation: spin .6s linear infinite; display: none;
}
@keyframes spin { to { transform: rotate(360deg); } }

.invite-feedback {
    margin-top: 10px; padding: 9px 14px;
    border-radius: 8px; font-size: .85rem; font-weight: 500;
    display: none;
}
.invite-feedback.success { background: #dcfce7; color: #15803d; border: 1px solid #86efac; display: flex; align-items: center; gap: 7px; }
.invite-feedback.error   { background: #fee2e2; color: #b91c1c; border: 1px solid #fca5a5; display: flex; align-items: center; gap: 7px; }

/* Invited members list */
.invited-list { margin-top: 16px; display: flex; flex-direction: column; gap: 8px; }
.invited-member {
    display: flex; align-items: center; gap: 10px;
    padding: 8px 12px; background: #f8fafc;
    border: 1px solid var(--pt-border); border-radius: 8px;
    font-size: .82rem;
}
.invited-member i { color: var(--pt-green-lt); }
.invited-member span { flex: 1; color: var(--pt-dark); white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
.badge-pending  { background: #fef3c7; color: #92400e; padding: 2px 8px; border-radius: 12px; font-size: .7rem; font-weight: 700; }
.badge-accepted { background: #dcfce7; color: #15803d; padding: 2px 8px; border-radius: 12px; font-size: .7rem; font-weight: 700; }

/* ---- Place Details Modal ---- */
#placeModal .st-modal { max-width: 600px; padding: 0; overflow: hidden; border-radius: 20px; }
.modal-place-img { width: 100%; height: 240px; object-fit: cover; display: block; }
.modal-place-img-placeholder {
    width: 100%; height: 240px;
    background: linear-gradient(135deg, #c7e5d3, #e8ede3);
    display: flex; align-items: center; justify-content: center;
    color: var(--pt-green); font-size: 3.5rem; opacity: .5;
}
.modal-place-body { padding: 28px 30px; }
.modal-place-body h3 { margin: 0 0 12px; font-size: 1.4rem; color: var(--pt-dark); }

/* ---- Category filter bar ---- */
.filter-bar {
    display: flex; align-items: center; gap: 10px;
    flex-wrap: wrap; margin-bottom: 22px;
}
.filter-bar-label { font-size: .8rem; font-weight: 700; color: var(--pt-muted); white-space: nowrap; }
.filter-pill {
    padding: 6px 16px; border-radius: 30px;
    border: 1.5px solid var(--pt-border); background: #fff;
    font-size: .8rem; font-weight: 600; cursor: pointer;
    color: var(--pt-muted); transition: var(--pt-transition);
}
.filter-pill:hover { border-color: var(--pt-green-lt); color: var(--pt-green-lt); }
.filter-pill.active { background: var(--pt-green-lt); color: #fff; border-color: var(--pt-green-lt); }
.filter-pill.matched { border-color: #a7d7bc; color: var(--pt-green); background: var(--pt-green-bg); }

/* ---- Skeleton loading cards ---- */
@keyframes shimmer {
    0%   { background-position: -600px 0; }
    100% { background-position:  600px 0; }
}
.skeleton-card {
    background: #fff; border-radius: var(--pt-radius);
    overflow: hidden; border: 1px solid var(--pt-border);
}
.skeleton-img {
    height: 180px;
    background: linear-gradient(90deg, #f1f5f9 25%, #e2e8f0 50%, #f1f5f9 75%);
    background-size: 600px 100%;
    animation: shimmer 1.4s infinite;
}
.skeleton-body { padding: 18px 20px; }
.skeleton-line {
    height: 12px; border-radius: 6px; margin-bottom: 10px;
    background: linear-gradient(90deg, #f1f5f9 25%, #e2e8f0 50%, #f1f5f9 75%);
    background-size: 600px 100%;
    animation: shimmer 1.4s infinite;
}
.skeleton-line.short { width: 60%; }
.skeleton-line.medium { width: 80%; }

/* ---- Place card "added" highlight ---- */
.place-card.is-added {
    border-color: var(--pt-green-lt);
    box-shadow: 0 0 0 2px rgba(46,125,79,.15);
}
.place-card.is-added .btn-add-place {
    background: #94a3b8; cursor: not-allowed;
}

/* ---- Guide Info card ---- */
.guide-info-card {
    display: flex; gap: 14px; align-items: flex-start;
    padding: 14px 0;
}
.guide-avatar {
    width: 58px; height: 58px; border-radius: 50%;
    object-fit: cover; flex-shrink: 0;
    border: 2px solid var(--pt-border);
}
.guide-avatar-placeholder {
    width: 58px; height: 58px; border-radius: 50%; flex-shrink: 0;
    background: linear-gradient(135deg, #c7e5d3, #e8ede3);
    display: flex; align-items: center; justify-content: center;
    color: var(--pt-green); font-size: 1.5rem;
}
.guide-details h4 { margin: 0 0 4px; font-size: .95rem; color: var(--pt-dark); }
.guide-details .guide-spec { font-size: .78rem; color: var(--pt-green-lt); font-weight: 600; margin: 0 0 6px; }
.guide-details .guide-meta { font-size: .78rem; color: var(--pt-muted); display: flex; flex-direction: column; gap: 3px; }
.guide-details .guide-meta span { display: flex; align-items: center; gap: 5px; }
.guide-no-assign {
    text-align: center; padding: 14px; color: var(--pt-muted); font-size: .85rem;
}
.guide-no-assign i { font-size: 1.4rem; display: block; margin-bottom: 6px; color: #cbd5e1; }

/* ---- Mini map ---- */
#planMiniMap {
    height: 200px; border-radius: 12px; overflow: hidden;
    border: 1px solid var(--pt-border); margin-top: 14px;
}
.map-empty-msg {
    height: 120px; display: flex; flex-direction: column;
    align-items: center; justify-content: center;
    color: #94a3b8; font-size: .83rem; gap: 6px;
    background: #f8fafc; border-radius: 12px;
    border: 1px dashed var(--pt-border); margin-top: 14px;
}
.map-empty-msg i { font-size: 1.4rem; }

/* ---- Empty state (places) ---- */
.pt-empty-state {
    grid-column: 1 / -1;
    text-align: center; padding: 60px 20px;
    background: #fff; border-radius: var(--pt-radius);
    border: 2px dashed var(--pt-border);
}
.pt-empty-state i { font-size: 3.5rem; color: #cbd5e1; display: block; margin-bottom: 16px; }
.pt-empty-state h3 { margin: 0 0 8px; color: var(--pt-dark); }
.pt-empty-state p { color: var(--pt-muted); margin: 0 0 20px; }
</style>

<!-- Page Banner -->
<div class="page-banner" style="background-image: url('<?php echo photoUrl("الرحلات2.jpeg"); ?>');">
    <h1><?php echo sprintf(t('pt_plan_banner'), htmlspecialchars($tripDestination)); ?></h1>
    <p><?php echo formatDate($trip['startDate']); ?> — <?php echo formatDate($trip['endDate']); ?> (<?php echo sprintf(t('pt_plan_days'), $totalDays); ?>)</p>
    <?php if ($isPreview): ?>
    <p style="margin-top:10px;font-size:.9rem;opacity:.95;"><?php echo t('pt_preview_banner'); ?></p>
    <?php endif; ?>
</div>

<div class="section">
    <div class="container">
        <div class="pt-layout">

            <!-- ========================
                 LEFT: Place Catalog
                 ======================== -->
            <div class="pt-catalog">
                <div class="catalog-header">
                    <h2>📍 <?php echo sprintf(t('pt_catalog_title'), htmlspecialchars($tripTypeLabel)); ?></h2>
                    <p><?php echo sprintf(t('pt_catalog_sub'), htmlspecialchars($tripTypeLabel)); ?></p>
                </div>

                <!-- Category filter bar -->
                <?php
                $allCats = $pdo->query("SELECT placeCategory_en, placeCategory_ar FROM place WHERE placeCategory_en != '' GROUP BY placeCategory_en ORDER BY placeCategory_en")->fetchAll(PDO::FETCH_ASSOC);
                ?>
                <div class="filter-bar">
                    <span class="filter-bar-label"><i class="fas fa-filter"></i> <?php echo t('pt_filter'); ?></span>
                    <span class="filter-pill active" data-cat="all" onclick="filterPlaces('all', this)"><?php echo t('pt_filter_all'); ?></span>
                    <?php foreach ($allCats as $catRow):
                        $catEn = $catRow['placeCategory_en'];
                        $catLabel = translateField($catRow, 'placeCategory');
                        $isMatched = in_array($catEn, $matchCats);
                    ?>
                    <span class="filter-pill <?php echo $isMatched ? 'matched' : ''; ?>" data-cat="<?php echo htmlspecialchars($catEn); ?>"
                          onclick="filterPlaces(<?php echo htmlspecialchars(json_encode($catEn)); ?>, this)">
                        <?php echo htmlspecialchars($catLabel); ?>
                        <?php if ($isMatched): ?><i class="fas fa-check" style="font-size:.65rem"></i><?php endif; ?>
                    </span>
                    <?php endforeach; ?>
                </div>

                <?php if (empty($places)): ?>
                <div class="place-grid">
                    <div class="pt-empty-state">
                        <i class="fas fa-search"></i>
                        <h3><?php echo t('pt_no_places_title'); ?></h3>
                        <p><?php echo sprintf(t('pt_no_places_sub'), htmlspecialchars($tripTypeLabel)); ?><br><?php echo t('pt_no_places_sub2'); ?></p>
                        <a href="<?php echo $base; ?>/places.php" class="btn btn-primary"><?php echo t('pt_browse_places'); ?></a>
                    </div>
                </div>
                <?php else: ?>
                <div class="place-grid" id="placeGrid">
                    <?php foreach ($places as $p): ?>
                    <div class="place-card" id="place-<?php echo $p['placeID']; ?>" data-cat="<?php echo htmlspecialchars($p['placeCategory_en'] ?? ''); ?>">
                        <div class="place-img-wrap">
                            <?php if (!empty($p['placeImage'])): ?>
                                <img src="<?php echo $base; ?>/uploads/places/<?php echo htmlspecialchars($p['placeImage']); ?>"
                                     alt="<?php echo htmlspecialchars(translateField($p, 'placeTitle')); ?>"
                                     onerror="this.style.display='none'; this.nextElementSibling.style.display='flex';">
                                <div class="place-img-placeholder" style="display:none;"><i class="fas fa-map-marked-alt"></i></div>
                            <?php else: ?>
                                <div class="place-img-placeholder"><i class="fas fa-map-marked-alt"></i></div>
                            <?php endif; ?>
                            <div class="place-badge"><?php echo htmlspecialchars(translateField($p, 'placeCategory')); ?></div>
                        </div>
                        <div class="place-body">
                            <h3 class="place-name"><?php echo htmlspecialchars(translateField($p, 'placeTitle')); ?></h3>
                            <div class="place-meta-row">
                                <span><i class="fas fa-star" style="color:#f59e0b"></i> <?php echo number_format($p['avg_rating'] ?: 4.5, 1); ?></span>
                                <span><i class="fas fa-map-marker-alt"></i> <?php echo htmlspecialchars(translateField($p, 'placeLocation')); ?></span>
                                <span><i class="fas fa-tag"></i>
                                    <?php
                                    $price = trim($p['ticketPrice'] ?? '');
                                    echo (strtolower($price) === 'free' || $price === '0' || $price === '') ? t('pt_free') : htmlspecialchars($price);
                                    ?>
                                </span>
                                <?php if (!empty($p['duration_hours'])): ?>
                                <span><i class="fas fa-clock"></i> <?php echo number_format($p['duration_hours'], 1); ?>h</span>
                                <?php endif; ?>
                            </div>
                            <p class="place-desc"><?php echo htmlspecialchars(translateField($p, 'placeDesc') ?? ''); ?></p>
                            <div class="place-actions">
                                <?php if (!$isPreview): ?>
                                <button class="btn-add-place" id="add-btn-<?php echo $p['placeID']; ?>"
                                        onclick="addPlaceToPlan(<?php echo $p['placeID']; ?>, this)">
                                    <i class="fas fa-plus"></i> <?php echo t('pt_add_to_plan'); ?>
                                </button>
                                <?php endif; ?>
                                <button class="btn-view-detail"
                                        onclick="viewPlaceDetails(<?php echo htmlspecialchars(json_encode(privateTripPlaceForJs($p)), ENT_QUOTES); ?>)"
                                        title="<?php echo htmlspecialchars(t('pt_view_details')); ?>">
                                    <i class="fas fa-eye"></i>
                                </button>
                            </div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
                <?php endif; ?>
            </div>

            <!-- ========================
                 RIGHT: Sticky Sidebar
                 ======================== -->
            <div class="pt-sidebar">

                <!-- Trip Plan Builder -->
                <div class="sidebar-card">
                    <div class="sidebar-card-header">
                        <h3><i class="fas fa-map"></i> <?php echo t('pt_my_plan'); ?>
                            <small style="font-size:.75rem; font-weight:500; color:#94a3b8; margin-<?php echo isArabic() ? 'right' : 'left'; ?>:auto;">
                                <?php echo sprintf(t('pt_places_in_plan'), count($planItemsRaw)); ?>
                            </small>
                        </h3>
                    </div>
                    <div class="sidebar-card-body">
                        <!-- Day selector pills -->
                        <div class="day-selector">
                            <?php for ($i = 1; $i <= $totalDays; $i++): ?>
                            <div class="day-pill <?php echo $i === 1 ? 'active' : ''; ?>" data-day="<?php echo $i; ?>"
                                 onclick="switchDay(<?php echo $i; ?>)">
                                <?php echo sprintf(t('pt_day'), $i); ?>
                            </div>
                            <?php endfor; ?>
                        </div>

                        <!-- Plan items per day -->
                        <?php for ($i = 1; $i <= $totalDays; $i++): ?>
                        <div class="plan-items-list" id="plan-day-<?php echo $i; ?>"
                             style="<?php echo $i === 1 ? '' : 'display:none;'; ?>">
                            <?php if (empty($planByDay[$i])): ?>
                                <div class="plan-empty-msg">
                                    <i class="fas fa-calendar-plus"></i>
                                    <p><?php echo sprintf(t('pt_day_empty'), $i); ?><br><?php echo t('pt_day_empty_hint'); ?></p>
                                </div>
                            <?php else: ?>
                                <?php foreach ($planByDay[$i] as $item): ?>
                                <div class="plan-item" id="plan-item-<?php echo $item['planID']; ?>">
                                    <?php if (!empty($item['placeImage'])): ?>
                                        <img class="plan-item-thumb"
                                             src="<?php echo $base; ?>/uploads/places/<?php echo htmlspecialchars($item['placeImage']); ?>"
                                             alt=""
                                             onerror="this.style.display='none'; this.nextElementSibling.style.display='flex';">
                                        <div class="plan-item-thumb-placeholder" style="display:none;"><i class="fas fa-map-marker-alt"></i></div>
                                    <?php else: ?>
                                        <div class="plan-item-thumb-placeholder"><i class="fas fa-map-marker-alt"></i></div>
                                    <?php endif; ?>
                                    <div class="plan-item-info">
                                        <h4><?php echo htmlspecialchars(translateField($item, 'placeTitle') ?: t('pt_unknown_place')); ?></h4>
                                        <p><?php echo htmlspecialchars(translateField($item, 'placeLocation') ?? ''); ?></p>
                                    </div>
                                    <?php if (!$isPreview): ?>
                                    <button class="btn-remove" onclick="removePlace(<?php echo $item['planID']; ?>)" title="<?php echo htmlspecialchars(t('pt_remove')); ?>">
                                        <i class="fas fa-times"></i>
                                    </button>
                                    <?php endif; ?>
                                </div>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </div>
                        <?php endfor; ?>

                        <!-- Stats & submit -->
                        <?php if (!$isPreview && !empty($trip['guide_id'])): ?>
                            <div style="margin-top: 22px; padding-top: 16px; border-top: 1px solid var(--pt-border);">
                                <?php if ($tripStatus === 'pending'): ?>
                                <p style="font-size:.88rem; color:#854d0e; text-align:center; margin:0; padding:12px; background:#fef9c3; border-radius:10px; border:1px solid #fde047;">
                                    <i class="fas fa-clock"></i> <?php echo t('pt_request_pending_guide'); ?>
                                </p>
                                <?php else: ?>
                                <button class="btn-submit-plan" id="submit-request-btn"
                                        onclick="submitTripRequest()"
                                        <?php echo count($planItemsRaw) === 0 ? 'disabled' : ''; ?>>
                                    <i class="fas fa-paper-plane"></i> <?php echo t('pt_submit_request'); ?>
                                </button>
                                <p style="font-size:.74rem; color:#94a3b8; text-align:center; margin:8px 0 0;">
                                    <?php echo t('pt_submit_hint'); ?>
                                </p>
                                <?php endif; ?>
                            </div>
                        <?php else: ?>
                            <div style="margin-top: 22px; padding-top: 16px; border-top: 1px solid var(--pt-border); text-align: center;">
                                <p style="font-size:.85rem; color:#64748b; margin:0;">
                                    <i class="fas fa-suitcase-rolling" style="font-size:1.2rem; display:block; margin-bottom:5px; color:#94a3b8;"></i>
                                    <?php echo t('pt_plan_saved'); ?>
                                </p>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Share & Invite Card -->
                <div class="sidebar-card">
                    <div class="sidebar-card-header">
                        <h3><i class="fas fa-share-alt"></i> <?php echo t('pt_share_invite'); ?></h3>
                    </div>
                    <div class="sidebar-card-body">

                        <!-- Copy link -->
                        <p style="font-size:.83rem; color:var(--pt-muted); margin:0 0 10px;">
                            <?php echo t('pt_share_hint'); ?>
                        </p>
                        <div class="share-link-box">
                            <input type="text" class="share-link-input" id="tripShareLink" readonly
                                   value="<?php echo htmlspecialchars(baseUrl() . '/tourist/trip-plan.php?trip=' . $tripID); ?>">
                            <button class="btn-copy" id="copyLinkBtn" onclick="copyTripLink()">
                                <i class="fas fa-link"></i> <?php echo t('pt_copy'); ?>
                            </button>
                        </div>

                        <!-- Divider -->
                        <div style="display:flex; align-items:center; gap:10px; margin: 18px 0;">
                            <div style="flex:1; height:1px; background:var(--pt-border);"></div>
                            <span style="font-size:.78rem; color:#94a3b8;"><?php echo t('pt_or_invite_email'); ?></span>
                            <div style="flex:1; height:1px; background:var(--pt-border);"></div>
                        </div>

                        <!-- Invite form -->
                        <div class="invite-form">
                            <div class="invite-input-row">
                                <input type="email" class="invite-email-input" id="inviteEmail"
                                       placeholder="<?php echo htmlspecialchars(t('pt_invite_email_ph')); ?>">
                                <button class="btn-invite" id="inviteBtn" onclick="sendInvite()">
                                    <span class="spinner" id="inviteSpinner"></span>
                                    <i class="fas fa-envelope" id="inviteIcon"></i>
                                    <?php echo t('pt_invite'); ?>
                                </button>
                            </div>
                            <div class="invite-feedback" id="inviteFeedback"></div>
                        </div>

                        <!-- Invited members list -->
                        <?php if (!empty($invitedMembers)): ?>
                        <div class="invited-list" id="invitedList">
                            <p style="font-size:.78rem; color:var(--pt-muted); margin:0 0 4px; font-weight:600;">
                                <i class="fas fa-users"></i> <?php echo sprintf(t('pt_already_invited'), count($invitedMembers)); ?>
                            </p>
                            <?php foreach ($invitedMembers as $member): ?>
                            <div class="invited-member">
                                <i class="fas fa-user-circle"></i>
                                <span title="<?php echo htmlspecialchars($member['user_email']); ?>">
                                    <?php echo htmlspecialchars($member['user_email']); ?>
                                </span>
                                <span class="badge-<?php echo $member['status']; ?>">
                                    <?php echo htmlspecialchars(privateTripMemberStatusLabel($member['status'])); ?>
                                </span>
                            </div>
                            <?php endforeach; ?>
                        </div>
                        <?php else: ?>
                        <div class="invited-list" id="invitedList" style="display:none;"></div>
                        <?php endif; ?>

                    </div>
                </div>

                <!-- Trip Summary + Guide + Map -->
                <div class="sidebar-card">
                    <div class="sidebar-card-header">
                        <h3><i class="fas fa-info-circle"></i> <?php echo t('pt_trip_summary'); ?></h3>
                    </div>
                    <div class="sidebar-card-body">
                        <!-- Stats -->
                        <div style="display:flex; flex-direction:column; gap:10px; font-size:.88rem; margin-bottom:18px;">
                            <div style="display:flex; justify-content:space-between;">
                                <span style="color:var(--pt-muted);"><?php echo t('pt_summary_destination'); ?></span>
                                <strong style="color:var(--pt-dark);"><?php echo htmlspecialchars($tripDestination); ?></strong>
                            </div>
                            <div style="display:flex; justify-content:space-between;">
                                <span style="color:var(--pt-muted);"><?php echo t('pt_summary_duration'); ?></span>
                                <strong style="color:var(--pt-dark);"><?php echo sprintf(t('pt_plan_days'), $totalDays); ?></strong>
                            </div>
                            <div style="display:flex; justify-content:space-between;">
                                <span style="color:var(--pt-muted);"><?php echo t('pt_summary_travelers'); ?></span>
                                <strong style="color:var(--pt-dark);"><?php echo $trip['num_persons']; ?></strong>
                            </div>
                            <div style="display:flex; justify-content:space-between;">
                                <span style="color:var(--pt-muted);"><?php echo t('pt_summary_budget'); ?></span>
                                <strong style="color:var(--pt-dark);"><?php echo number_format($trip['budget_min']); ?> – <?php echo number_format($trip['budget_max']); ?> <?php echo t('pt_sar'); ?></strong>
                            </div>
                            <div style="display:flex; justify-content:space-between;">
                                <span style="color:var(--pt-muted);"><?php echo t('pt_summary_category'); ?></span>
                                <strong style="color:var(--pt-dark);"><?php echo htmlspecialchars($tripTypeLabel); ?></strong>
                            </div>
                        </div>

                        <!-- Guide Info -->
                        <div style="border-top:1px solid var(--pt-border); padding-top:16px; margin-bottom:16px;">
                            <p style="font-size:.75rem; font-weight:700; color:var(--pt-muted); margin:0 0 8px; text-transform:uppercase; letter-spacing:.05em;">
                                <i class="fas fa-user-tie"></i> <?php echo t('pt_assigned_guide_heading'); ?>
                            </p>
                            <?php if ($guideInfo): ?>
                            <div class="guide-info-card">
                                <?php if (!empty($guideInfo['tourPhoto'])): ?>
                                    <img class="guide-avatar"
                                         src="<?php echo $base; ?>/uploads/profiles/<?php echo htmlspecialchars($guideInfo['tourPhoto']); ?>"
                                         alt="<?php echo htmlspecialchars($guideInfo['tourName']); ?>"
                                         onerror="this.style.display='none';this.nextElementSibling.style.display='flex';">
                                    <div class="guide-avatar-placeholder" style="display:none;"><i class="fas fa-user-tie"></i></div>
                                <?php else: ?>
                                    <div class="guide-avatar-placeholder"><i class="fas fa-user-tie"></i></div>
                                <?php endif; ?>
                                <div class="guide-details">
                                    <h4><?php echo htmlspecialchars($guideInfo['tourName']); ?></h4>
                                    <?php if (!empty($guideInfo['specialization'])): ?>
                                    <p class="guide-spec"><?php echo htmlspecialchars($guideInfo['specialization']); ?></p>
                                    <?php endif; ?>
                                    <div class="guide-meta">
                                        <span><i class="fas fa-star" style="color:#f59e0b;"></i>
                                            <?php echo sprintf(t('pt_rating'), number_format($guideInfo['avg_rating'] ?? 0, 1)); ?>
                                        </span>
                                        <?php if (!empty($guideInfo['tourLanguages'])): ?>
                                        <span><i class="fas fa-language"></i> <?php echo htmlspecialchars($guideInfo['tourLanguages']); ?></span>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>
                            <?php else: ?>
                            <div class="guide-no-assign">
                                <i class="fas fa-magic"></i>
                                <p><?php echo t('pt_guide_auto_match'); ?></p>
                            </div>
                            <?php endif; ?>
                        </div>

                        <!-- Mini Map -->
                        <div style="border-top:1px solid var(--pt-border); padding-top:16px;">
                            <p style="font-size:.75rem; font-weight:700; color:var(--pt-muted); margin:0 0 4px; text-transform:uppercase; letter-spacing:.05em;">
                                <i class="fas fa-map-marked-alt"></i> <?php echo t('pt_plan_locations'); ?>
                            </p>
                            <?php if (!empty($planCoords)): ?>
                                <div id="planMiniMap"></div>
                            <?php else: ?>
                                <div class="map-empty-msg">
                                    <i class="fas fa-map"></i>
                                    <span><?php echo t('pt_map_empty'); ?></span>
                                </div>
                            <?php endif; ?>
                        </div>

                        <div style="padding-top:14px; margin-top:10px; border-top:1px solid var(--pt-border);">
                            <a href="<?php echo $base; ?>/tourist/add-trip.php?edit=<?php echo $tripID; ?>"
                               style="font-size:.82rem; color:var(--pt-green-lt); font-weight:600;">
                                <i class="fas fa-pencil-alt"></i> <?php echo t('pt_edit_details_link'); ?>
                            </a>
                        </div>
                    </div>
                </div>

            </div><!-- /pt-sidebar -->
        </div><!-- /pt-layout -->
    </div>
</div>

<!-- Place Details Modal (self-contained) -->
<div id="placeDetailModal" aria-modal="true" role="dialog" style="
    position: fixed; inset: 0; z-index: 9999;
    background: rgba(15,23,42,.55); backdrop-filter: blur(4px);
    display: flex; align-items: center; justify-content: center;
    padding: 16px; opacity: 0; visibility: hidden;
    transition: opacity .3s ease, visibility .3s ease;
">
    <div id="placeDetailCard" style="
        background: #fff; border-radius: 20px; overflow: hidden;
        width: 100%; max-width: 560px; position: relative;
        box-shadow: 0 24px 60px rgba(0,0,0,.2);
        transform: scale(.94) translateY(12px);
        transition: transform .3s ease;
        max-height: 90vh; overflow-y: auto;
    ">
        <!-- Close button -->
        <button onclick="closePlaceModal()" aria-label="Close" style="
            position: absolute; top: 14px; right: 14px; z-index: 10;
            width: 36px; height: 36px; border-radius: 50%;
            background: rgba(255,255,255,.9); border: none;
            font-size: 1.1rem; cursor: pointer; color: #334155;
            display: flex; align-items: center; justify-content: center;
            box-shadow: 0 2px 8px rgba(0,0,0,.15);
            transition: background .2s;
        " onmouseover="this.style.background='#fff'" onmouseout="this.style.background='rgba(255,255,255,.9)'">
            &times;
        </button>
        <!-- Image -->
        <div id="pdm-img-wrap" style="height:240px; overflow:hidden; background:linear-gradient(135deg,#c7e5d3,#e8ede3); position:relative;">
            <img id="pdm-img" src="" alt="" style="width:100%;height:100%;object-fit:cover;display:block;"
                 onerror="this.style.display='none';document.getElementById('pdm-img-ph').style.display='flex';">
            <div id="pdm-img-ph" style="display:none;width:100%;height:100%;align-items:center;justify-content:center;color:#2e7d4f;font-size:3rem;opacity:.4;">
                <i class="fas fa-map-marked-alt"></i>
            </div>
        </div>
        <!-- Body -->
        <div style="padding: 24px 26px 28px;">
            <span id="pdm-cat" style="display:inline-block;background:#ecfdf5;color:#2e7d4f;font-size:.72rem;font-weight:700;
                padding:3px 10px;border-radius:20px;margin-bottom:10px;"></span>
            <h2 id="pdm-title" style="margin:0 0 10px;font-size:1.35rem;color:#1e293b;line-height:1.3;"></h2>
            <div id="pdm-meta" style="display:flex;flex-wrap:wrap;gap:12px;font-size:.83rem;color:#64748b;margin-bottom:14px;"></div>
            <p id="pdm-desc" style="color:#475569;line-height:1.65;font-size:.92rem;margin:0 0 20px;"></p>
            <div style="display:flex;gap:10px;">
                <button id="pdm-add-btn" onclick="" style="
                    flex:1; background:linear-gradient(135deg,#1a5c38,#2e7d4f);
                    color:#fff; border:none; padding:12px 18px;
                    border-radius:12px; font-weight:700; font-size:.9rem;
                    cursor:pointer; display:flex; align-items:center; justify-content:center; gap:8px;
                    box-shadow: 0 4px 14px rgba(46,125,79,.25);
                    transition: transform .2s, box-shadow .2s;
                " onmouseover="this.style.transform='translateY(-2px)'" onmouseout="this.style.transform=''">
                    <i class="fas fa-plus"></i> <?php echo t('pt_add_to_plan'); ?>
                </button>
                <button onclick="closePlaceModal()" style="
                    padding:12px 18px; border-radius:12px;
                    background:#f1f5f9; color:#334155; border:none;
                    font-weight:600; cursor:pointer; font-size:.9rem;
                    transition: background .2s;
                " onmouseover="this.style.background='#e2e8f0'" onmouseout="this.style.background='#f1f5f9'">
                    <?php echo t('pt_close'); ?>
                </button>
            </div>
        </div>
    </div>
</div>

<!-- Leaflet for mini-map -->
<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" crossorigin="">
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js" crossorigin=""></script>

<!-- SweetAlert2 -->
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

<script>
const PT_I18N = <?php echo json_encode([
    'isPreview' => $isPreview,
    'addToPlan' => t('pt_add_to_plan'),
    'adding' => t('pt_js_adding'),
    'oops' => t('pt_js_oops'),
    'errorGeneric' => t('pt_js_error_generic'),
    'connectionError' => t('pt_js_connection_error'),
    'connectionRetry' => t('pt_js_connection_retry'),
    'removeFail' => t('pt_js_remove_fail'),
    'submitTitle' => t('pt_js_submit_title'),
    'submitText' => t('pt_js_submit_text'),
    'submitYes' => t('pt_js_submit_yes'),
    'submitNo' => t('pt_js_submit_no'),
    'submitting' => t('pt_js_submitting'),
    'submitRequest' => t('pt_submit_request'),
    'submittedTitle' => t('pt_js_submitted_title'),
    'submittedText' => t('pt_js_submitted_text'),
    'note' => t('pt_js_note'),
    'error' => t('pt_js_error'),
    'copy' => t('pt_copy'),
    'copied' => t('pt_copied'),
    'invalidEmail' => t('pt_js_invalid_email'),
    'inviteSaved' => t('pt_js_invite_saved'),
    'inviteHeader' => t('pt_js_invite_header'),
    'memberPending' => t('pt_member_pending'),
    'filterNoResults' => t('pt_filter_no_results'),
    'filterTryAll' => t('pt_filter_try_all'),
    'noDescription' => t('pt_no_description'),
    'free' => t('pt_free'),
    'sar' => t('pt_sar'),
], JSON_UNESCAPED_UNICODE); ?>;

// === State ===
let activeDay = 1;
const tripId  = <?php echo $tripID; ?>;
const BASE    = '<?php echo baseUrl(); ?>';

// === Category Filter ===
function filterPlaces(cat, el) {
    document.querySelectorAll('.filter-pill').forEach(p => p.classList.remove('active'));
    el.classList.add('active');
    document.querySelectorAll('.place-card').forEach(card => {
        if (cat === 'all' || card.dataset.cat === cat) {
            card.style.display = '';
            card.style.animation = 'ptFadeIn .3s ease both';
        } else {
            card.style.display = 'none';
        }
    });
    // Show empty state if all cards hidden
    const visible = [...document.querySelectorAll('.place-card')].filter(c => c.style.display !== 'none');
    const grid = document.getElementById('placeGrid');
    if (grid) {
        let noResult = grid.querySelector('.filter-no-result');
        if (visible.length === 0) {
            if (!noResult) {
                noResult = document.createElement('div');
                noResult.className = 'pt-empty-state filter-no-result';
                noResult.style.cssText = 'grid-column:1/-1';
                noResult.innerHTML = '<i class="fas fa-search"></i><h3>' + PT_I18N.filterNoResults + '</h3><p>' + PT_I18N.filterTryAll + '</p>';
                grid.appendChild(noResult);
            }
        } else if (noResult) {
            noResult.remove();
        }
    }
}

// === Mini-Map Init ===
(function initMiniMap() {
    const mapEl = document.getElementById('planMiniMap');
    if (!mapEl) return;

    const coords = <?php echo json_encode(array_values($planCoords)); ?>;
    if (!coords.length) return;

    const map = L.map('planMiniMap', { zoomControl: true, scrollWheelZoom: false });
    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
        attribution: '&copy; OpenStreetMap'
    }).addTo(map);

    const bounds = [];
    const greenIcon = L.divIcon({
        className: '',
        html: '<div style="width:12px;height:12px;background:#2e7d4f;border:2px solid #fff;border-radius:50%;box-shadow:0 2px 4px rgba(0,0,0,.3)"></div>',
        iconSize: [12, 12], iconAnchor: [6, 6]
    });

    coords.forEach((c, i) => {
        const lat = parseFloat(c.latitude);
        const lng = parseFloat(c.longitude);
        if (isNaN(lat) || isNaN(lng)) return;
        bounds.push([lat, lng]);
        L.marker([lat, lng], { icon: greenIcon })
            .addTo(map)
            .bindPopup(`<strong>${c.placeTitle || 'Place ' + (i+1)}</strong><br><small>${c.placeLocation || ''}</small>`);
    });

    if (bounds.length === 1) {
        map.setView(bounds[0], 12);
    } else if (bounds.length > 1) {
        map.fitBounds(bounds, { padding: [20, 20] });
    }
})();

// === Day Switcher ===
function switchDay(d) {

    activeDay = d;
    document.querySelectorAll('.day-pill').forEach(p => p.classList.remove('active'));
    document.querySelector(`.day-pill[data-day="${d}"]`).classList.add('active');
    document.querySelectorAll('.plan-items-list').forEach(l => l.style.display = 'none');
    document.getElementById(`plan-day-${d}`).style.display = 'flex';
}

// === Add Place ===
function addPlaceToPlan(placeId, btn) {
    if (PT_I18N.isPreview) return;
    if (btn && btn.classList.contains('added')) return;
    if (btn) {
        btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> ' + PT_I18N.adding;
        btn.disabled = true;
    }
    const fd = new FormData();
    fd.append('action',   'add_place');
    fd.append('trip_id',  tripId);
    fd.append('place_id', placeId);
    fd.append('day',      activeDay);

    fetch(BASE + '/api/private_trip.php', { method: 'POST', body: fd })
        .then(r => r.json())
        .then(data => {
            if (data.success) {
                location.reload();
            } else {
                if (btn) { btn.innerHTML = '<i class="fas fa-plus"></i> ' + PT_I18N.addToPlan; btn.disabled = false; }
                Swal.fire({ icon: 'error', title: PT_I18N.oops, text: data.message || PT_I18N.errorGeneric, confirmButtonColor: '#2e7d4f' });
            }
        })
        .catch(() => {
            if (btn) { btn.innerHTML = '<i class="fas fa-plus"></i> ' + PT_I18N.addToPlan; btn.disabled = false; }
            Swal.fire({ icon: 'error', title: PT_I18N.connectionError, text: PT_I18N.connectionRetry, confirmButtonColor: '#2e7d4f' });
        });
}

// === Remove Place ===
function removePlace(planId) {
    const el = document.getElementById(`plan-item-${planId}`);
    if (el) { el.style.opacity = '0'; el.style.transform = 'translateX(20px)'; }

    const fd = new FormData();
    fd.append('action',  'remove_place');
    fd.append('plan_id', planId);
    fd.append('trip_id', tripId);

    fetch(BASE + '/api/private_trip.php', { method: 'POST', body: fd })
        .then(r => r.json())
        .then(data => {
            if (data.success) {
                setTimeout(() => { if (el) el.remove(); location.reload(); }, 300);
            } else {
                if (el) { el.style.opacity = '1'; el.style.transform = ''; }
                alert(PT_I18N.removeFail);
            }
        })
        .catch(() => {
            if (el) { el.style.opacity = '1'; el.style.transform = ''; }
        });
}

// === Submit Trip Request ===
function submitTripRequest() {
    Swal.fire({
        title: PT_I18N.submitTitle,
        text: PT_I18N.submitText,
        icon: 'question',
        showCancelButton: true,
        confirmButtonText: PT_I18N.submitYes,
        cancelButtonText: PT_I18N.submitNo,
        confirmButtonColor: '#2e7d4f'
    }).then(result => {
        if (!result.isConfirmed) return;

        const btn = document.getElementById('submit-request-btn');
        btn.disabled = true;
        btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> ' + PT_I18N.submitting;

        const fd = new FormData();
        fd.append('action',  'submit_request');
        fd.append('trip_id', tripId);

        fetch(BASE + '/api/private_trip.php', { method: 'POST', body: fd })
            .then(r => r.json())
            .then(data => {
                if (data.success) {
                    Swal.fire({
                        icon: 'success', title: PT_I18N.submittedTitle,
                        text: PT_I18N.submittedText,
                        confirmButtonColor: '#2e7d4f'
                    }).then(() => {
                        window.location.href = BASE + '/tourist/manage-trips.php';
                    });
                } else {
                    Swal.fire({ icon: 'warning', title: PT_I18N.note, text: data.message || PT_I18N.errorGeneric, confirmButtonColor: '#2e7d4f' });
                    btn.disabled = false;
                    btn.innerHTML = '<i class="fas fa-paper-plane"></i> ' + PT_I18N.submitRequest;
                }
            })
            .catch(() => {
                Swal.fire({ icon: 'error', title: PT_I18N.error, text: PT_I18N.connectionRetry, confirmButtonColor: '#2e7d4f' });
                btn.disabled = false;
                btn.innerHTML = '<i class="fas fa-paper-plane"></i> ' + PT_I18N.submitRequest;
            });
    });
}

// === Copy Trip Link ===
function copyTripLink() {
    const inp = document.getElementById('tripShareLink');
    const btn = document.getElementById('copyLinkBtn');
    inp.select();
    inp.setSelectionRange(0, 99999);

    navigator.clipboard.writeText(inp.value).then(() => {
        btn.innerHTML = '<i class="fas fa-check"></i> ' + PT_I18N.copied;
        btn.classList.add('copied');
        setTimeout(() => {
            btn.innerHTML = '<i class="fas fa-link"></i> ' + PT_I18N.copy;
            btn.classList.remove('copied');
        }, 2500);
    }).catch(() => {
        // Fallback for older browsers
        document.execCommand('copy');
        btn.innerHTML = '<i class="fas fa-check"></i> ' + PT_I18N.copied;
        btn.classList.add('copied');
        setTimeout(() => {
            btn.innerHTML = '<i class="fas fa-link"></i> ' + PT_I18N.copy;
            btn.classList.remove('copied');
        }, 2500);
    });
}

// === Send Invite ===
function sendInvite() {
    const emailIn = document.getElementById('inviteEmail');
    const btn     = document.getElementById('inviteBtn');
    const spinner = document.getElementById('inviteSpinner');
    const icon    = document.getElementById('inviteIcon');
    const fb      = document.getElementById('inviteFeedback');
    const email   = emailIn.value.trim();

    // Client-side validation
    fb.style.display = 'none';
    fb.className = 'invite-feedback';
    if (!email || !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email)) {
        showInviteFeedback('error', '<i class="fas fa-exclamation-circle"></i>  ' + PT_I18N.invalidEmail);
        return;
    }

    // Loading state
    btn.disabled  = true;
    spinner.style.display = 'block';
    icon.style.display    = 'none';

    const fd = new FormData();
    fd.append('trip_id', tripId);
    fd.append('email',   email);

    fetch(BASE + '/tourist/invite_friend.php', { method: 'POST', body: fd })
        .then(r => r.json())
        .then(data => {
            btn.disabled  = false;
            spinner.style.display = 'none';
            icon.style.display    = 'inline';

            if (data.success) {
                emailIn.value = '';
                showInviteFeedback('success', '<i class="fas fa-check-circle"></i>  ' + (data.message || PT_I18N.inviteSaved));
                addInvitedMember(email);
            } else {
                showInviteFeedback('error', '<i class="fas fa-times-circle"></i>  ' + (data.message || PT_I18N.errorGeneric));
            }
        })
        .catch(() => {
            btn.disabled  = false;
            spinner.style.display = 'none';
            icon.style.display    = 'inline';
            showInviteFeedback('error', '<i class="fas fa-times-circle"></i>  ' + PT_I18N.connectionRetry);
        });
}

function showInviteFeedback(type, html) {
    const fb = document.getElementById('inviteFeedback');
    fb.className = 'invite-feedback ' + type;
    fb.innerHTML = html;
    fb.style.display = 'flex';
    setTimeout(() => { fb.style.display = 'none'; }, 6000);
}

function addInvitedMember(email) {
    const list = document.getElementById('invitedList');
    list.style.display = 'flex';

    // Add header if empty
    if (list.querySelector('.invited-header-label') === null) {
        const hdr = document.createElement('p');
        hdr.className = 'invited-header-label';
        hdr.style.cssText = 'font-size:.78rem; color:var(--pt-muted); margin:0 0 4px; font-weight:600;';
        hdr.innerHTML = '<i class="fas fa-users"></i> ' + PT_I18N.inviteHeader;
        list.prepend(hdr);
    }

    const el = document.createElement('div');
    el.className = 'invited-member';
    el.innerHTML = `<i class="fas fa-user-circle"></i>
                    <span title="${email}">${email}</span>
                    <span class="badge-pending">${PT_I18N.memberPending}</span>`;
    list.appendChild(el);
}

// === Place Details Modal ===
function viewPlaceDetails(p) {
    const modal = document.getElementById('placeDetailModal');
    const card  = document.getElementById('placeDetailCard');
    const img   = document.getElementById('pdm-img');
    const imgPh = document.getElementById('pdm-img-ph');

    // Reset image state
    img.style.display = 'block';
    imgPh.style.display = 'none';

    if (p.placeImage) {
        img.src = BASE + '/uploads/places/' + p.placeImage;
    } else {
        img.style.display = 'none';
        imgPh.style.display = 'flex';
    }

    document.getElementById('pdm-cat').textContent   = p.placeCategory || '';
    document.getElementById('pdm-title').textContent = p.placeTitle    || '';
    document.getElementById('pdm-desc').textContent  = p.placeDesc     || PT_I18N.noDescription;

    const price = p.ticketPrice ? String(p.ticketPrice).trim() : '';
    const priceLabel = (!price || price === '0' || price.toLowerCase() === 'free') ? PT_I18N.free : price + ' ' + PT_I18N.sar;
    document.getElementById('pdm-meta').innerHTML = `
        <span style="display:flex;align-items:center;gap:5px;">
            <i class="fas fa-star" style="color:#f59e0b"></i>
            ${parseFloat(p.avg_rating || 4.5).toFixed(1)}
        </span>
        <span style="display:flex;align-items:center;gap:5px;">
            <i class="fas fa-map-marker-alt" style="color:#64748b"></i>
            ${p.placeLocation || ''}
        </span>
        <span style="display:flex;align-items:center;gap:5px;">
            <i class="fas fa-tag" style="color:#64748b"></i>
            ${priceLabel}
        </span>
        ${p.duration_hours ? `<span style="display:flex;align-items:center;gap:5px;"><i class="fas fa-clock" style="color:#64748b"></i>${parseFloat(p.duration_hours).toFixed(1)}h</span>` : ''}
    `;

    const addBtn = document.getElementById('pdm-add-btn');
    addBtn.onclick = () => {
        addPlaceToPlan(p.placeID, addBtn);
        closePlaceModal();
    };

    // Show modal
    modal.style.visibility = 'visible';
    modal.style.opacity    = '1';
    card.style.transform   = 'scale(1) translateY(0)';
    document.body.style.overflow = 'hidden';
}

function closePlaceModal() {
    const modal = document.getElementById('placeDetailModal');
    const card  = document.getElementById('placeDetailCard');
    modal.style.opacity    = '0';
    modal.style.visibility = 'hidden';
    card.style.transform   = 'scale(.94) translateY(12px)';
    document.body.style.overflow = '';
}

// Close on overlay click
document.getElementById('placeDetailModal').addEventListener('click', function(e) {
    if (e.target === this) closePlaceModal();
});

// Close on Escape key
document.addEventListener('keydown', function(e) {
    if (e.key === 'Escape') closePlaceModal();
});

// Enter key triggers invite
document.getElementById('inviteEmail').addEventListener('keydown', function(e) {
    if (e.key === 'Enter') { e.preventDefault(); sendInvite(); }
});
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>

