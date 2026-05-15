<?php
// =============================================
// Admin: Trip Participants – Smart Tourism KSA
// =============================================
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/translations.php';
require_once __DIR__ . '/../config/database.php';
requireRole('admin');

$tripId = (int) getGet('trip_id');
if ($tripId <= 0) {
    setFlash('error', t('admin_trip_invalid_id'));
    redirect(baseUrl() . '/admin/manage-trips.php');
}

// Load trip info
$tStmt = $pdo->prepare('SELECT t.*, g.tourName AS guide_name FROM trips t LEFT JOIN tourguide g ON g.tourID = t.guide_id WHERE t.id = ? LIMIT 1');
$tStmt->execute([$tripId]);
$trip = $tStmt->fetch();
if (!$trip) {
    setFlash('error', t('admin_trip_not_found'));
    redirect(baseUrl() . '/admin/manage-trips.php');
}

// ---- Handle Remove Participant (Admin only) ----
if (isset($_GET['remove'])) {
    $userId = (int) $_GET['remove'];
    $source = $_GET['source'] ?? 'booking'; // 'booking' | 'trip_participant'

    if ($source === 'trip_participant') {
        $pdo->prepare('DELETE FROM trip_participants WHERE trip_id = ? AND user_id = ?')
            ->execute([$tripId, $userId]);
    } else {
        $pdo->prepare('DELETE FROM bookings WHERE trip_id = ? AND tourist_id = ?')
            ->execute([$tripId, $userId]);
    }

    $bc = bookingConfirmedPredicate($pdo, null);
    $pdo->prepare("
        UPDATE trips SET current_participants = (
            SELECT COUNT(DISTINCT sub.uid) FROM (
                SELECT tourist_id AS uid FROM bookings   WHERE trip_id = ? AND {$bc}
                UNION ALL
                SELECT user_id    AS uid FROM trip_participants WHERE trip_id = ?
                  AND user_id NOT IN (SELECT tourist_id FROM bookings WHERE trip_id = ? AND {$bc})
            ) sub
        ) WHERE id = ?
    ")->execute([$tripId, $tripId, $tripId, $tripId]);

    setFlash('success', t('admin_trip_participant_removed'));
    redirect(baseUrl() . '/admin/trip-participants.php?trip_id=' . $tripId);
}

// -----------------------------------------------------------------------
// Load participants from BOTH sources (UNION, de-duplicated)
// -----------------------------------------------------------------------
$bcb = bookingConfirmedPredicate($pdo, 'b');
$bc0 = bookingConfirmedPredicate($pdo, null);
$pStmt = $pdo->prepare("
    SELECT
        b.tourist_id AS user_id,
        t.touristName, t.touristEmail, t.touristPhone, t.touristPhoto,
        b.created_at AS joined_at,
        'booking'    AS source
    FROM bookings b
    JOIN tourist t ON t.touristID = b.tourist_id
    WHERE b.trip_id = ? AND {$bcb}

    UNION ALL

    SELECT
        tp.user_id,
        t.touristName, t.touristEmail, t.touristPhone, t.touristPhoto,
        tp.joined_at,
        'trip_participant' AS source
    FROM trip_participants tp
    JOIN tourist t ON t.touristID = tp.user_id
    WHERE tp.trip_id = ?
      AND tp.user_id NOT IN (
          SELECT tourist_id FROM bookings WHERE trip_id = ? AND {$bc0}
      )

    ORDER BY joined_at ASC
");
$pStmt->execute([$tripId, $tripId, $tripId]);
$participants = $pStmt->fetchAll();

// Self-heal current_participants
$bc = bookingConfirmedPredicate($pdo, null);
$pdo->prepare("
    UPDATE trips SET current_participants = (
        SELECT COUNT(DISTINCT sub.uid) FROM (
            SELECT tourist_id AS uid FROM bookings   WHERE trip_id = ? AND {$bc}
            UNION ALL
            SELECT user_id    AS uid FROM trip_participants WHERE trip_id = ?
              AND user_id NOT IN (SELECT tourist_id FROM bookings WHERE trip_id = ? AND {$bc})
        ) sub
    ) WHERE id = ?
")->execute([$tripId, $tripId, $tripId, $tripId]);

// Reload trip with accurate count
$tStmt = $pdo->prepare('SELECT t.*, g.tourName AS guide_name FROM trips t LEFT JOIN tourguide g ON g.tourID = t.guide_id WHERE t.id = ? LIMIT 1');
$tStmt->execute([$tripId]);
$trip = $tStmt->fetch();

$tripTitle = translateField($trip, 'title');
$tripLoc   = translateField($trip, 'location');
$guideDisp = (string) ($trip['guide_name'] ?? '');

$pageTitle = t('admin_tp_page_title') . ' — ' . htmlspecialchars($tripTitle);
require_once __DIR__ . '/../includes/header.php';
?>

<style>
.tp-header {
    background: var(--bg-card);
    border-radius: 18px;
    padding: 24px 28px;
    box-shadow: 0 4px 20px rgba(0,0,0,0.07);
    display: flex;
    justify-content: space-between;
    align-items: center;
    flex-wrap: wrap;
    gap: 16px;
    margin-bottom: 30px;
}
.tp-header__info h2 {
    font-family: var(--font-display);
    font-size: 1.3rem;
    color: var(--primary-dark);
    margin-bottom: 4px;
}
.tp-header__info p {
    font-size: 0.88rem;
    color: var(--text-light);
}
.tp-stat {
    display: flex; gap: 16px; flex-wrap: wrap;
}
.tp-stat__item {
    padding: 10px 18px;
    border-radius: 12px;
    font-weight: 700;
    font-size: 0.88rem;
    text-align: center;
}

.tp-table-wrap {
    background: var(--bg-card);
    border-radius: 18px;
    overflow: hidden;
    box-shadow: 0 4px 20px rgba(0,0,0,0.07);
}
.tp-table-scroll {
    max-height: 420px;
    overflow-y: auto;
}
.tp-table {
    width: 100%;
    border-collapse: collapse;
    font-size: 0.9rem;
}
.tp-table th {
    background: #f8f9fa;
    padding: 14px 18px;
    text-align: start;
    font-size: 0.75rem;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: 0.07em;
    color: var(--text-light);
    border-bottom: 1px solid #f0f0f0;
}
.tp-table td {
    padding: 14px 18px;
    border-bottom: 1px solid #f5f5f5;
    vertical-align: middle;
    color: var(--text-dark);
}
.tp-table tr:last-child td { border-bottom: none; }
.tp-table tr:hover td { background: #fafafa; }

.tp-avatar {
    width: 38px; height: 38px; min-width: 38px;
    border-radius: 50%;
    object-fit: cover;
    background: var(--bg-light);
    display: inline-flex; align-items: center; justify-content: center;
    color: var(--text-light);
    font-size: 0.9rem;
    overflow: hidden;
    vertical-align: middle;
    margin-inline-end: 10px;
    flex-shrink: 0;
}
.tp-avatar img { width: 100%; height: 100%; object-fit: cover; border-radius: 50%; }
.tp-name-cell { display: flex; align-items: center; }

.tp-remove-btn {
    display: inline-flex; align-items: center; gap: 5px;
    padding: 6px 12px; border-radius: 8px;
    background: #fef2f2; color: #dc2626;
    font-size: 0.78rem; font-weight: 600;
    text-decoration: none; border: none; cursor: pointer;
    transition: background 0.2s, color 0.2s;
}
.tp-remove-btn:hover { background: #dc2626; color: #fff; }

@media (max-width: 640px) {
    .tp-table { font-size: 0.82rem; }
    .tp-table th, .tp-table td { padding: 10px 12px; }
}
</style>

<div class="page-banner" style="background-image: url('https://images.unsplash.com/photo-1469854523086-cc02fe5d8800?w=1200');">
    <h1><?php echo t('admin_tp_heading'); ?></h1>
</div>

<section class="section">
    <div class="container">

        <a href="<?php echo $base; ?>/admin/manage-trips.php" class="btn btn-outline btn-sm mb-30">
            <i class="fas fa-arrow-left"></i> <?php echo t('admin_trip_back_trips'); ?>
        </a>

        <div class="tp-header">
            <div class="tp-header__info">
                <h2><?php echo htmlspecialchars($tripTitle); ?></h2>
                <p>
                    <i class="fas fa-map-marker-alt" style="color:var(--primary);"></i>
                    <?php echo htmlspecialchars($tripLoc); ?>
                    &nbsp;·&nbsp;
                    <i class="fas fa-calendar" style="color:var(--primary);"></i>
                    <?php echo date('d M Y', strtotime($trip['start_date'])); ?> → <?php echo date('d M Y', strtotime($trip['end_date'])); ?>
                    <?php if ($guideDisp !== ''): ?>
                    &nbsp;·&nbsp;
                    <i class="fas fa-user-tie" style="color:var(--primary);"></i>
                    <?php echo t('admin_trip_field_guide'); ?>: <?php echo htmlspecialchars($guideDisp); ?>
                    <?php endif; ?>
                </p>
            </div>
            <div class="tp-stat">
                <div class="tp-stat__item" style="background:#f0f7f2;color:var(--primary);">
                    <div style="font-size:1.3rem;"><?php echo count($participants); ?></div>
                    <div style="font-size:0.72rem;font-weight:500;"><?php echo t('admin_tp_stat_joined'); ?></div>
                </div>
                <div class="tp-stat__item" style="background:#eff6ff;color:#2563eb;">
                    <div style="font-size:1.3rem;"><?php echo max(0, $trip['max_participants'] - count($participants)); ?></div>
                    <div style="font-size:0.72rem;font-weight:500;"><?php echo t('admin_tp_stat_spots'); ?></div>
                </div>
                <div class="tp-stat__item" style="background:#f9fafb;color:#6b7280;">
                    <div style="font-size:1.3rem;"><?php echo $trip['max_participants']; ?></div>
                    <div style="font-size:0.72rem;font-weight:500;"><?php echo t('admin_trip_field_capacity'); ?></div>
                </div>
            </div>
        </div>

        <?php if (!empty($participants)): ?>
        <div class="tp-table-wrap">
            <div class="tp-table-scroll">
            <table class="tp-table">
                <thead>
                    <tr>
                        <th>#</th>
                        <th><?php echo t('admin_tp_col_name'); ?></th>
                        <th><?php echo t('admin_tp_col_email'); ?></th>
                        <th><?php echo t('admin_tp_col_phone'); ?></th>
                        <th><?php echo t('admin_tp_col_source'); ?></th>
                        <th><?php echo t('admin_tp_col_joined'); ?></th>
                        <th><?php echo t('admin_tp_col_action'); ?></th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($participants as $i => $p):
                        $srcLabel = $p['source'] === 'booking' ? t('admin_trip_source_booking') : t('admin_trip_source_direct');
                        $srcColor = $p['source'] === 'booking' ? '#2563eb' : '#059669';
                        $rmMsg = str_replace('{name}', $p['touristName'], t('admin_trip_remove_confirm_tpl'));
                    ?>
                    <tr>
                        <td style="color:var(--text-light);font-weight:600;"><?php echo $i + 1; ?></td>
                        <td>
                            <div class="tp-name-cell">
                                <div class="tp-avatar">
                                    <?php if (!empty($p['touristPhoto'])): ?>
                                        <img src="<?php echo $base; ?>/uploads/profiles/<?php echo htmlspecialchars($p['touristPhoto']); ?>"
                                             alt="<?php echo htmlspecialchars($p['touristName']); ?>">
                                    <?php else: ?>
                                        <i class="fas fa-user"></i>
                                    <?php endif; ?>
                                </div>
                                <span style="font-weight:600;"><?php echo htmlspecialchars($p['touristName']); ?></span>
                            </div>
                        </td>
                        <td style="color:var(--text-light);"><?php echo htmlspecialchars($p['touristEmail']); ?></td>
                        <td style="color:var(--text-light);"><?php echo !empty($p['touristPhone']) ? htmlspecialchars($p['touristPhone']) : '<span style="opacity:.4;">—</span>'; ?></td>
                        <td>
                            <span style="font-size:.72rem;font-weight:700;text-transform:uppercase;letter-spacing:.04em;
                                         background:<?php echo $srcColor; ?>18;color:<?php echo $srcColor; ?>;
                                         padding:3px 10px;border-radius:50px;">
                                <?php echo htmlspecialchars($srcLabel); ?>
                            </span>
                        </td>
                        <td><?php echo date('d M Y, H:i', strtotime($p['joined_at'])); ?></td>
                        <td>
                            <a href="?trip_id=<?php echo $tripId; ?>&remove=<?php echo $p['user_id']; ?>&source=<?php echo urlencode($p['source']); ?>"
                               class="tp-remove-btn"
                               onclick="return confirm(<?php echo json_encode($rmMsg, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT); ?>)">
                                <i class="fas fa-user-minus"></i> <?php echo t('admin_trip_remove_btn'); ?>
                            </a>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
            </div>
        </div>
        <?php else: ?>
        <div class="empty-state">
            <i class="fas fa-users"></i>
            <p><?php echo t('admin_trip_no_participants'); ?></p>
        </div>
        <?php endif; ?>

    </div>
</section>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
