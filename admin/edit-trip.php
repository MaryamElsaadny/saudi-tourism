<?php
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/translations.php';
require_once __DIR__ . '/../config/database.php';
requireRole('admin');

$id = (int) getGet('id');
if ($id <= 0) {
    setFlash('error', t('admin_trip_invalid_id'));
    redirect(baseUrl() . '/admin/manage-trips.php');
}

$stmt = $pdo->prepare("
    SELECT t.*, g.tourName AS guide_name
    FROM trips t
    LEFT JOIN tourguide g ON g.tourID = t.guide_id
    WHERE t.id = ?
    LIMIT 1
");
$stmt->execute([$id]);
$trip = $stmt->fetch();
if (!$trip) {
    setFlash('error', t('admin_trip_not_found'));
    redirect(baseUrl() . '/admin/manage-trips.php');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCSRF()) {
        redirect(baseUrl() . '/admin/edit-trip.php?id=' . $id);
    }

    $action = getPost('action');
    if ($action === 'delete') {
        $pdo->prepare("DELETE FROM trips WHERE id = ?")->execute([$id]);
        setFlash('success', t('admin_trip_deleted_flash'));
        redirect(baseUrl() . '/admin/manage-trips.php');
    }
    if ($action === 'remove_participant') {
        $userId = (int) getPost('user_id', '0');
        $source = getPost('source', 'booking'); // 'booking' | 'trip_participant'
        if ($userId > 0) {
            if ($source === 'trip_participant') {
                $pdo->prepare("DELETE FROM trip_participants WHERE trip_id = ? AND user_id = ?")
                    ->execute([$id, $userId]);
            } else {
                // Remove from bookings (set cancelled so it stays traceable, but also physically remove)
                $pdo->prepare("DELETE FROM bookings WHERE trip_id = ? AND tourist_id = ?")
                    ->execute([$id, $userId]);
            }

            // Recalculate current_participants accurately from DB (not a simple decrement)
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
            ")->execute([$id, $id, $id, $id]);

            setFlash('success', t('admin_trip_participant_removed'));
        }
        redirect(baseUrl() . '/admin/edit-trip.php?id=' . $id);
    }

    $statusModeration = getPost('status_moderation', 'pending');
    $allowed = ['pending', 'approved', 'rejected', 'closed'];
    if (!in_array($statusModeration, $allowed, true)) {
        $statusModeration = 'pending';
    }
    $pdo->prepare("UPDATE trips SET status_moderation = ?, updated_at = NOW() WHERE id = ?")
        ->execute([$statusModeration, $id]);
    setFlash('success', t('admin_trip_moderation_updated'));
    redirect(baseUrl() . '/admin/edit-trip.php?id=' . $id);
}

// -----------------------------------------------------------------------
// Fetch participants from BOTH sources:
//   1. bookings table  (status = 'confirmed')  — tourist → booked a trip
//   2. trip_participants table                 — directly enrolled
// De-duplicate: anyone already in bookings is excluded from trip_participants.
// -----------------------------------------------------------------------
$bcb = bookingConfirmedPredicate($pdo, 'b');
$bc0 = bookingConfirmedPredicate($pdo, null);
$pStmt = $pdo->prepare("
    SELECT
        b.tourist_id  AS user_id,
        t.touristName,
        t.touristEmail,
        t.touristPhone,
        t.touristPhoto,
        b.created_at  AS joined_at,
        'booking'     AS source
    FROM bookings b
    JOIN tourist t ON t.touristID = b.tourist_id
    WHERE b.trip_id = ? AND {$bcb}

    UNION ALL

    SELECT
        tp.user_id,
        t.touristName,
        t.touristEmail,
        t.touristPhone,
        t.touristPhoto,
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
$pStmt->execute([$id, $id, $id]);
$participants = $pStmt->fetchAll();

// Also self-heal current_participants in case it drifted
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
")->execute([$id, $id, $id, $id]);

// Reload trip to get updated current_participants
$stmt2 = $pdo->prepare("SELECT t.*, g.tourName AS guide_name FROM trips t LEFT JOIN tourguide g ON g.tourID = t.guide_id WHERE t.id = ? LIMIT 1");
$stmt2->execute([$id]);
$trip = $stmt2->fetch();

$tripTitle = translateField($trip, 'title');
$tripLoc   = translateField($trip, 'location');
$guideDisp = (string) ($trip['guide_name'] ?? '');
$modLabels = [
    'pending'  => t('admin_mod_pending'),
    'approved' => t('admin_mod_approved'),
    'rejected' => t('admin_mod_rejected'),
    'closed'   => t('admin_mod_closed'),
];

$__lat = isset($trip['latitude']) ? (float) $trip['latitude'] : 0.0;
$__lng = isset($trip['longitude']) ? (float) $trip['longitude'] : 0.0;

$pageTitle = t('admin_trip_moderate_title');
require_once __DIR__ . '/../includes/header.php';
?>

<style>
    .am-grid {
        display: grid;
        grid-template-columns: 1fr 360px;
        gap: 24px;
    }

    .am-card {
        background: var(--bg-card);
        border-radius: 16px;
        box-shadow: 0 4px 18px rgba(0, 0, 0, 0.07);
        padding: 18px;
    }

    .am-row {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 12px;
        margin-bottom: 12px;
    }

    .am-field label {
        font-size: .78rem;
        font-weight: 700;
        color: var(--text-light);
        text-transform: uppercase;
    }

    .am-value {
        margin-top: 5px;
        padding: 10px 12px;
        background: #f8faf9;
        border: 1px solid #e6ece9;
        border-radius: 10px;
        font-size: .9rem;
        color: var(--text-dark);
    }

    .am-badge {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        border-radius: 999px;
        padding: 6px 12px;
        font-size: .78rem;
        font-weight: 700;
        text-transform: uppercase;
    }

    .am-badge--pending {
        background: #fef3c7;
        color: #92400e;
    }

    .am-badge--approved {
        background: #dcfce7;
        color: #166534;
    }

    .am-badge--rejected {
        background: #fee2e2;
        color: #991b1b;
    }

    .am-badge--closed {
        background: #e5e7eb;
        color: #374151;
    }

    .am-participants {
        max-height: 420px;
        overflow-y: auto;
        margin-top: 10px;
        border: 1px solid #edf1ef;
        border-radius: 10px;
    }

    .am-participant {
        display: flex;
        align-items: center;
        gap: 10px;
        padding: 10px 12px;
        border-bottom: 1px solid #f1f3f2;
    }

    .am-participant:last-child {
        border-bottom: none;
    }

    .am-avatar {
        width: 34px;
        height: 34px;
        border-radius: 50%;
        overflow: hidden;
        background: #f0f3f2;
        display: flex;
        align-items: center;
        justify-content: center;
    }

    .am-avatar img {
        width: 100%;
        height: 100%;
        object-fit: cover;
    }

    .am-remove-btn {
        margin-inline-start: auto;
        border: 1px solid #f1b9b9;
        background: #fff4f4;
        color: #c83535;
        border-radius: 8px;
        padding: 5px 10px;
        cursor: pointer;
        font-size: .78rem;
        font-weight: 600;
    }

    .am-remove-btn:hover {
        background: #c83535;
        color: #fff;
    }

    @media (max-width: 991px) {
        .am-grid {
            grid-template-columns: 1fr;
        }

        .am-row {
            grid-template-columns: 1fr;
        }
    }
</style>
<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" crossorigin="">

<div class="page-banner"
    style="background-image: url('https://images.unsplash.com/photo-1469854523086-cc02fe5d8800?w=1200');">
    <h1><?php echo t('admin_trip_moderate_title'); ?></h1>
</div>

<section class="section">
    <div class="container">
        <a href="<?php echo $base; ?>/admin/manage-trips.php" class="btn btn-outline btn-sm mb-20">
            <i class="fas fa-arrow-left"></i> <?php echo t('admin_trip_back_trips'); ?>
        </a>

        <div class="am-grid">
            <div class="am-card">
                <div class="am-row">
                    <div class="am-field">
                        <label><?php echo t('admin_trip_field_title'); ?></label>
                        <div class="am-value"><?php echo htmlspecialchars($tripTitle); ?></div>
                    </div>
                    <div class="am-field">
                        <label><?php echo t('admin_trip_field_guide'); ?></label>
                        <div class="am-value"><?php echo htmlspecialchars($guideDisp !== '' ? $guideDisp : t('admin_trip_guide_unassigned')); ?></div>
                    </div>
                </div>
                <div class="am-row">
                    <div class="am-field">
                        <label><?php echo t('admin_trip_field_start'); ?></label>
                        <div class="am-value"><?php echo date('d M Y', strtotime($trip['start_date'])); ?></div>
                    </div>
                    <div class="am-field">
                        <label><?php echo t('admin_trip_field_end'); ?></label>
                        <div class="am-value"><?php echo date('d M Y', strtotime($trip['end_date'])); ?></div>
                    </div>
                </div>
                <div class="am-row">
                    <div class="am-field">
                        <label><?php echo t('admin_trip_field_capacity'); ?></label>
                        <div class="am-value"><?php echo (int) $trip['max_participants']; ?></div>
                    </div>
                    <div class="am-field">
                        <label><?php echo t('admin_trip_field_current'); ?></label>
                        <div class="am-value"><?php echo (int) $trip['current_participants']; ?></div>
                    </div>
                </div>
                <div class="am-field">
                    <label><?php echo t('admin_trip_field_location'); ?></label>
                    <div class="am-value"><?php echo htmlspecialchars($tripLoc); ?></div>
                </div>
                <div class="am-field" style="margin-top:14px;">
                    <label>
                        <?php echo t('admin_trip_participants'); ?>
                        <span
                            style="background:#e8f5ee;color:var(--primary);padding:2px 10px;border-radius:50px;font-size:.75rem;margin-inline-start:8px;">
                            <?php echo count($participants); ?> / <?php echo (int) $trip['max_participants']; ?>
                        </span>
                    </label>
                    <div class="am-participants" id="participants-list">
                        <?php if (!empty($participants)):
                            foreach ($participants as $p):
                                $srcLabel = $p['source'] === 'booking' ? t('admin_trip_source_booking') : t('admin_trip_source_direct');
                                $srcColor = $p['source'] === 'booking' ? '#2563eb' : '#059669';
                                $rmMsg = str_replace('{name}', $p['touristName'], t('admin_trip_remove_confirm_tpl'));
                                ?>
                                <div class="am-participant" id="prow-<?php echo (int) $p['user_id']; ?>">
                                    <div class="am-avatar">
                                        <?php if (!empty($p['touristPhoto'])): ?>
                                            <img src="<?php echo $base; ?>/uploads/profiles/<?php echo htmlspecialchars($p['touristPhoto']); ?>"
                                                alt="">
                                        <?php else: ?><i class="fas fa-user"></i><?php endif; ?>
                                    </div>
                                    <div style="flex:1;min-width:0;">
                                        <div style="font-weight:600;display:flex;align-items:center;gap:7px;">
                                            <?php echo htmlspecialchars($p['touristName']); ?>
                                            <span style="font-size:.68rem;font-weight:700;text-transform:uppercase;letter-spacing:.05em;
                                                     background:<?php echo $srcColor; ?>22;color:<?php echo $srcColor; ?>;
                                                     padding:1px 7px;border-radius:50px;">
                                                <?php echo htmlspecialchars($srcLabel); ?>
                                            </span>
                                        </div>
                                        <div style="font-size:.79rem;color:var(--text-light);margin-top:2px;">
                                            <i class="fas fa-envelope" style="width:13px;"></i>
                                            <?php echo htmlspecialchars($p['touristEmail']); ?>
                                            <?php if (!empty($p['touristPhone'])): ?>
                                                &nbsp;<i class="fas fa-phone" style="width:13px;"></i>
                                                <?php echo htmlspecialchars($p['touristPhone']); ?>
                                            <?php endif; ?>
                                        </div>
                                        <div style="font-size:.72rem;color:#aaa;margin-top:1px;">
                                            <i class="fas fa-clock"></i> <?php echo t('admin_trip_joined'); ?>
                                            <?php echo date('d M Y, H:i', strtotime($p['joined_at'])); ?>
                                        </div>
                                    </div>
                                    <form method="POST" action=""
                                        onsubmit="return confirm(<?php echo json_encode($rmMsg, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT); ?>);"
                                        style="flex-shrink:0;">
                                        <?php echo csrfField(); ?>
                                        <input type="hidden" name="action" value="remove_participant">
                                        <input type="hidden" name="user_id" value="<?php echo (int) $p['user_id']; ?>">
                                        <input type="hidden" name="source"
                                            value="<?php echo htmlspecialchars($p['source']); ?>">
                                        <button type="submit" class="am-remove-btn">
                                            <i class="fas fa-user-minus"></i> <?php echo t('admin_trip_remove_btn'); ?>
                                        </button>
                                    </form>
                                </div>
                            <?php endforeach; else: ?>
                            <div class="am-participant" style="color:var(--text-light);">
                                <i class="fas fa-users" style="margin-inline-end:7px;opacity:.4;"></i>
                                <?php echo t('admin_trip_no_participants'); ?>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <div class="am-card">
                <form method="POST" action="">
                    <?php echo csrfField(); ?>
                    <div class="form-group">
                        <label for="status_moderation"><i class="fas fa-shield-alt"></i> <?php echo t('admin_trip_moderation_label'); ?></label>
                        <select id="status_moderation" name="status_moderation" class="form-control">
                            <?php foreach (['pending', 'approved', 'rejected', 'closed'] as $s): ?>
                                <option value="<?php echo $s; ?>" <?php echo ($trip['status_moderation'] ?? 'pending') === $s ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($modLabels[$s] ?? $s); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <?php $st = $trip['status_moderation'] ?? 'pending'; ?>
                    <div style="margin:10px 0 16px;">
                        <span class="am-badge am-badge--<?php echo htmlspecialchars($st); ?>">
                            <i class="fas fa-circle"></i> <?php echo htmlspecialchars($modLabels[$st] ?? $st); ?>
                        </span>
                    </div>
                    <button type="submit" class="btn btn-primary btn-block">
                        <i class="fas fa-save"></i> <?php echo t('admin_trip_save_moderation'); ?>
                    </button>
                </form>

                <form method="POST" action="" onsubmit="return confirm(<?php echo json_encode(t('admin_trip_delete_confirm'), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT); ?>);"
                    style="margin-top:10px;">
                    <?php echo csrfField(); ?>
                    <input type="hidden" name="action" value="delete">
                    <button type="submit" class="btn btn-danger btn-block">
                        <i class="fas fa-trash"></i> <?php echo t('admin_trip_delete_btn'); ?>
                    </button>
                </form>
            </div>
        </div>

        <?php if ($__lat && $__lng): ?>
        <div class="am-card" style="margin-top:24px;">
            <div class="am-field">
                <label><?php echo t('admin_trip_map'); ?></label>
                <div id="admin-trip-map" style="height:280px;border-radius:10px;border:1px solid #e6ece9;z-index:1;margin-top:8px;"></div>
            </div>
        </div>
        <?php endif; ?>
    </div>
</section>

<?php if (!empty($__lat) && !empty($__lng)): ?>
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js" crossorigin=""></script>
<script>
(function () {
    var lat = <?php echo json_encode($__lat); ?>;
    var lng = <?php echo json_encode($__lng); ?>;
    if (typeof L === 'undefined' || !lat || !lng) return;
    function initMap() {
        var el = document.getElementById('admin-trip-map');
        if (!el) return;
        var m = L.map('admin-trip-map').setView([lat, lng], 11);
        L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', { maxZoom: 19, attribution: '&copy; OpenStreetMap' }).addTo(m);
        L.marker([lat, lng]).addTo(m);
        setTimeout(function () { m.invalidateSize(); }, 300);
    }
    if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', initMap);
    else initMap();
})();
</script>
<?php endif; ?>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>