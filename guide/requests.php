<?php
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/translations.php';
require_once __DIR__ . '/../config/database.php';
requireRole('guide');

$pageTitle = t('guide_requests_title');
$guideID = getUserId();
$ptGuideCol = privateTripGuideColumn($pdo);

// Filter tabs: all (default) | pending | accepted | rejected
$filter = strtolower(trim(getGet('filter', 'all')));
$allowedFilters = ['all', 'pending', 'accepted', 'rejected'];
if (!in_array($filter, $allowedFilters, true)) {
    $filter = 'all';
}

// 1. Handle Status Actions
if (isset($_GET['status_update'])) {
    $tripID = intval($_GET['trip_id']);
    $newStatus = $_GET['status_update'];
    $allowed = ['accepted', 'rejected', 'modified', 'deleted'];

    if (in_array($newStatus, $allowed, true)) {
        $notes = getGet('notes');
        $stmt = $pdo->prepare("UPDATE privatetrip SET status = ?, guide_notes = ? WHERE tripID = ? AND {$ptGuideCol} = ?");
        $stmt->execute([$newStatus, $notes, $tripID, $guideID]);
        setFlash('success', t('guide_requests_updated') . ': ' . guideRequestStatusLabel($newStatus));
    }

    $returnFilter = 'all';
    if ($newStatus === 'deleted') {
        $returnFilter = 'all';
    } elseif (in_array($newStatus, ['accepted', 'rejected'], true)) {
        $returnFilter = $newStatus;
    }
    redirect(baseUrl() . '/guide/requests.php?filter=' . urlencode($returnFilter));
}

// 2. Fetch Private Trip Requests (server-side filter)
$sql = "SELECT pt.*, t.touristName, t.touristEmail, t.touristPhoto
        FROM privatetrip pt
        JOIN tourist t ON pt.touristID = t.touristID
        WHERE pt.{$ptGuideCol} = ?";
$params = [$guideID];

$sql .= " AND pt.status != 'deleted' AND pt.{$ptGuideCol} IS NOT NULL";

$draftWithGuide = "(pt.status = 'draft' AND pt.{$ptGuideCol} IS NOT NULL)";

if ($filter === 'all') {
    $statuses = privateTripGuideRequestStatuses();
    $placeholders = implode(',', array_fill(0, count($statuses), '?'));
    $sql .= " AND (pt.status IN ({$placeholders}) OR {$draftWithGuide})";
    $params = array_merge($params, $statuses);
} elseif ($filter === 'pending') {
    $sql .= " AND (pt.status = 'pending' OR {$draftWithGuide})";
} else {
    $sql .= ' AND pt.status = ?';
    $params[] = $filter;
}

$sql .= " ORDER BY (pt.status = 'pending') DESC, pt.created_at DESC";
$privRequests = $pdo->prepare($sql);
$privRequests->execute($params);
$privRequests = $privRequests->fetchAll();

$filterQuery = htmlspecialchars($filter, ENT_QUOTES, 'UTF-8');

require_once __DIR__ . '/../includes/header.php';
?>

<style>
    /* ── Filter tabs ───────────────────────────────────────── */
    .request-tabs {
        display: flex;
        flex-wrap: wrap;
        gap: 10px;
        margin-bottom: 28px;
        padding: 6px;
        background: #f8fafc;
        border-radius: 14px;
        border: 1px solid #e2e8f0;
    }

    .request-tabs .tab-btn {
        text-decoration: none;
        background: transparent;
        border: none;
        font-family: inherit;
        padding: 10px 18px;
        font-weight: 700;
        font-size: 0.88rem;
        cursor: pointer;
        color: #64748b;
        border-radius: 999px;
        transition: background 0.2s, color 0.2s, box-shadow 0.2s, transform 0.15s;
    }

    .request-tabs .tab-btn:hover {
        background: #fff;
        color: #334155;
        box-shadow: 0 2px 8px rgba(15, 23, 42, 0.06);
    }

    .request-tabs .tab-btn.active {
        color: #fff;
        box-shadow: 0 4px 14px rgba(15, 23, 42, 0.12);
    }

    .request-tabs .tab-btn.tab-all.active {
        background: #334155;
    }

    .request-tabs .tab-btn.tab-pending.active {
        background: #eab308;
        color: #422006;
        box-shadow: 0 4px 14px rgba(234, 179, 8, 0.35);
    }

    .request-tabs .tab-btn.tab-accepted.active {
        background: #16a34a;
        box-shadow: 0 4px 14px rgba(22, 163, 74, 0.35);
    }

    .request-tabs .tab-btn.tab-rejected.active {
        background: #dc2626;
        box-shadow: 0 4px 14px rgba(220, 38, 38, 0.35);
    }

    /* ── Request cards ─────────────────────────────────────── */
    .request-card-rich {
        background: #fff;
        border-radius: 20px;
        box-shadow: 0 4px 20px rgba(15, 23, 42, 0.06);
        border: 1px solid #e2e8f0;
        margin-bottom: 22px;
        overflow: hidden;
        transition: box-shadow 0.25s, transform 0.25s, border-color 0.25s;
    }

    .request-card-rich:hover {
        box-shadow: 0 12px 32px rgba(15, 23, 42, 0.1);
        transform: translateY(-2px);
    }

    .request-card-rich[data-status="pending"] {
        border-inline-start: 4px solid #eab308;
    }

    .request-card-rich[data-status="accepted"] {
        border-inline-start: 4px solid #16a34a;
    }

    .request-card-rich[data-status="rejected"] {
        border-inline-start: 4px solid #dc2626;
    }

    .request-card-rich[data-status="modified"] {
        border-inline-start: 4px solid #6366f1;
    }

    .card-header-guide {
        padding: 20px 25px;
        background: linear-gradient(180deg, #fcfdfe 0%, #f8fafc 100%);
        border-bottom: 1px solid #f1f5f9;
        display: flex;
        justify-content: space-between;
        align-items: center;
        gap: 16px;
        flex-wrap: wrap;
    }

    .tourist-info-mini {
        display: flex;
        align-items: center;
        gap: 15px;
    }

    .tourist-info-mini img {
        width: 48px;
        height: 48px;
        border-radius: 50%;
        object-fit: cover;
        border: 2px solid #fff;
        box-shadow: 0 2px 8px rgba(0, 0, 0, 0.08);
    }

    .card-body-guide {
        padding: 25px;
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 30px;
    }

    @media (max-width: 768px) {
        .card-body-guide { grid-template-columns: 1fr; }
        .trip-essentials {
            border-inline-end: none;
            padding-inline-end: 0;
            border-bottom: 1px solid #f1f5f9;
            padding-bottom: 20px;
            margin-bottom: 8px;
        }
    }

    .trip-essentials {
        border-inline-end: 1px solid #f1f5f9;
        padding-inline-end: 20px;
    }

    .essentials-row {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 15px;
        margin-bottom: 20px;
    }

    .essential-item h5 {
        margin: 0 0 4px;
        font-size: 0.72rem;
        color: #94a3b8;
        text-transform: uppercase;
        letter-spacing: 0.04em;
        font-weight: 700;
    }

    .essential-item p {
        margin: 0;
        font-weight: 700;
        color: #1e293b;
        font-size: 0.92rem;
    }

    .plan-summary {
        background: #f8fafc;
        border-radius: 12px;
        padding: 15px;
        margin-top: 15px;
        border: 1px solid #f1f5f9;
    }

    .plan-summary h6 { margin: 0 0 10px; font-size: 0.85rem; color: #64748b; }
    .plan-summary ul { list-style: none; padding: 0; margin: 0; font-size: 0.85rem; }
    .plan-summary li { display: flex; align-items: center; gap: 8px; margin-bottom: 6px; }

    .card-actions-guide {
        padding: 18px 25px;
        background: #f8fafc;
        border-top: 1px solid #f1f5f9;
        display: flex;
        gap: 10px;
        justify-content: flex-end;
        flex-wrap: wrap;
    }

    .card-actions-guide .btn {
        border-radius: 999px;
        font-weight: 700;
        padding: 8px 16px;
        transition: transform 0.15s, box-shadow 0.2s, opacity 0.2s;
    }

    .card-actions-guide .btn:hover {
        transform: translateY(-1px);
        box-shadow: 0 4px 12px rgba(15, 23, 42, 0.12);
    }

    .card-actions-guide .btn-primary {
        background: #16a34a;
        border-color: #16a34a;
    }

    .card-actions-guide .btn-primary:hover {
        background: #15803d;
        border-color: #15803d;
    }

    .card-actions-guide .btn-danger {
        background: #dc2626;
        border-color: #dc2626;
    }

    .card-actions-guide .btn-danger:hover {
        background: #b91c1c;
        border-color: #b91c1c;
    }

    .card-actions-guide .btn-outline:hover {
        background: #fff;
        border-color: #cbd5e1;
    }

    /* ── Status pills ──────────────────────────────────────── */
    .trip-badge-status {
        display: inline-flex;
        align-items: center;
        gap: 7px;
        padding: 7px 14px;
        border-radius: 999px;
        font-size: 0.78rem;
        font-weight: 800;
        letter-spacing: 0.03em;
        text-transform: uppercase;
        line-height: 1;
        white-space: nowrap;
        box-shadow: 0 2px 8px rgba(15, 23, 42, 0.08);
    }

    .trip-badge-status::before {
        content: '';
        width: 7px;
        height: 7px;
        border-radius: 50%;
        flex-shrink: 0;
        background: currentColor;
        opacity: 0.85;
    }

    /* Pending — yellow tint, dark text */
    .trip-badge-status.status-pending {
        background: #fde047;
        color: #422006;
        box-shadow: 0 2px 10px rgba(234, 179, 8, 0.35);
    }

    /* Accepted — green, white text */
    .trip-badge-status.status-accepted {
        background: #16a34a;
        color: #fff;
        box-shadow: 0 2px 10px rgba(22, 163, 74, 0.35);
    }

    /* Rejected — red, white text */
    .trip-badge-status.status-rejected {
        background: #dc2626;
        color: #fff;
        box-shadow: 0 2px 10px rgba(220, 38, 38, 0.35);
    }

    /* Modified — info (unchanged workflow) */
    .trip-badge-status.status-modified {
        background: #4f46e5;
        color: #fff;
        box-shadow: 0 2px 10px rgba(79, 70, 229, 0.3);
    }

    .card-actions-guide .request-status-note {
        color: #64748b;
        font-size: 0.85rem;
        display: flex;
        align-items: center;
        gap: 8px;
        padding: 8px 14px;
        background: #fff;
        border-radius: 999px;
        border: 1px solid #e2e8f0;
    }

    #private-requests-container .empty-state {
        text-align: center;
        padding: 48px 24px;
        background: #f8fafc;
        border-radius: 16px;
        border: 1px dashed #cbd5e1;
        color: #64748b;
    }

    #private-requests-container .empty-state i {
        font-size: 2.5rem;
        color: #94a3b8;
        margin-bottom: 12px;
        display: block;
    }

    /* Modals */
    .modify-modal {
        display: none;
        position: fixed;
        inset: 0;
        background: rgba(0, 0, 0, 0.5);
        z-index: 1000;
        align-items: center;
        justify-content: center;
    }
</style>

<div class="page-banner" style="background-image: url('<?php echo photoUrl("تور ريكويست.jpeg"); ?>');">
    <h1><?php echo t('guide_requests_title'); ?></h1>
</div>

<div class="section">
    <div class="container">
        
        <!-- Status filters -->
        <nav class="request-tabs" aria-label="<?php echo htmlspecialchars(t('guide_requests_filter_label')); ?>">
            <a href="?filter=all" class="tab-btn tab-all<?php echo $filter === 'all' ? ' active' : ''; ?>"><?php echo t('guide_requests_filter_all'); ?></a>
            <a href="?filter=pending" class="tab-btn tab-pending<?php echo $filter === 'pending' ? ' active' : ''; ?>"><?php echo t('guide_requests_filter_pending'); ?></a>
            <a href="?filter=accepted" class="tab-btn tab-accepted<?php echo $filter === 'accepted' ? ' active' : ''; ?>"><?php echo t('guide_requests_filter_accepted'); ?></a>
            <a href="?filter=rejected" class="tab-btn tab-rejected<?php echo $filter === 'rejected' ? ' active' : ''; ?>"><?php echo t('guide_requests_filter_rejected'); ?></a>
        </nav>

        <!-- Private Trip Requests -->
        <div id="private-requests-container">
            <?php foreach ($privRequests as $trip):
                normalizePrivateTripRow($trip, $pdo);
                $requestStatus = ($trip['status'] === 'draft') ? 'pending' : $trip['status'];
            ?>
            <div class="request-card-rich" data-status="<?php echo htmlspecialchars($requestStatus); ?>" data-trip-id="<?php echo (int) $trip['tripID']; ?>">
                <div class="card-header-guide">
                    <div class="tourist-info-mini">
                        <?php if($trip['touristPhoto']): ?>
                            <img src="<?php echo $base; ?>/uploads/profiles/<?php echo $trip['touristPhoto']; ?>" alt="">
                        <?php else: ?>
                            <div style="width:45px; height:45px; border-radius:50%; background:#f1f5f9; display:flex; align-items:center; justify-content:center; color:#94a3b8;"><i class="fas fa-user"></i></div>
                        <?php endif; ?>
                        <div>
                            <h4 style="margin:0; font-size: 1.1rem;"><?php echo htmlspecialchars($trip['touristName']); ?></h4>
                            <span style="font-size: 0.8rem; color: #64748b;"><?php echo htmlspecialchars($trip['touristEmail']); ?></span>
                        </div>
                    </div>
                    <div class="trip-badge-status status-<?php echo strtolower($requestStatus); ?>">
                        <?php echo htmlspecialchars(guideRequestStatusLabel($requestStatus)); ?>
                    </div>
                </div>

                <div class="card-body-guide">
                    <div class="trip-essentials">
                        <h3 style="margin:0 0 20px; color: #2e7d4f;"><?php echo htmlspecialchars(localizedPrivateTripDestination($trip)); ?></h3>
                        
                        <div class="essentials-row">
                            <div class="essential-item">
                                <h5><?php echo t('guide_requests_dates'); ?></h5>
                                <p><?php echo formatDate($trip['startDate']); ?> - <?php echo formatDate($trip['endDate']); ?></p>
                            </div>
                            <div class="essential-item">
                                <h5><?php echo t('guide_requests_type'); ?></h5>
                                <p><?php echo htmlspecialchars($trip['trip_type']); ?></p>
                            </div>
                            <div class="essential-item">
                                <h5><?php echo t('guide_requests_group'); ?></h5>
                                <p><?php echo sprintf(t('guide_requests_people'), (int) $trip['num_persons']); ?></p>
                            </div>
                            <div class="essential-item">
                                <h5><?php echo t('guide_requests_budget'); ?></h5>
                                <p><?php echo number_format($trip['budget_min']); ?> - <?php echo number_format($trip['budget_max']); ?> SR</p>
                            </div>
                        </div>

                        <div style="margin-top: 15px;">
                            <h5><?php echo t('guide_requests_vision'); ?></h5>
                            <p style="font-size: 0.9rem; color: #475569; line-height: 1.6; font-style: italic;">
                                "<?php echo nl2br(htmlspecialchars($trip['description'] ?: t('guide_requests_no_desc'))); ?>"
                            </p>
                        </div>
                    </div>

                    <div class="plan-details">
                        <h5><?php echo t('guide_requests_plan'); ?></h5>
                        <div class="plan-summary">
                            <?php 
                            if (pdo_has_column($pdo, 'place', 'placeTitle_en')) {
                                $placeSelect = 'p.placeTitle_en, p.placeTitle_ar';
                            } else {
                                $placeSelect = 'p.placeTitle AS placeTitle_en, p.placeTitle AS placeTitle_ar';
                            }
                            $pts = $pdo->prepare("SELECT tp.day_number, {$placeSelect} FROM tripplan tp JOIN place p ON tp.activityID = p.placeID WHERE tp.tripID = ? ORDER BY tp.day_number ASC, tp.sort_order ASC");
                            $pts->execute([$trip['tripID']]);
                            $items = $pts->fetchAll();
                            $days = [];
                            foreach ($items as $it) {
                                $days[$it['day_number']][] = translateField($it, 'placeTitle');
                            }
                            
                            if(empty($days)): ?>
                                <p style="margin:0; font-size:0.85rem; color:#94a3b8;"><?php echo t('guide_requests_no_places'); ?></p>
                            <?php else: 
                                foreach($days as $dayNum => $list): ?>
                                    <div style="margin-bottom: 12px;">
                                        <strong style="font-size: 0.8rem; color: #1e293b;"><?php echo sprintf(t('guide_requests_day'), $dayNum); ?></strong>
                                        <ul>
                                            <?php foreach($list as $title): ?>
                                                <li><i class="fas fa-check-circle" style="color:#2e7d4f; font-size: 0.7rem;"></i> <?php echo htmlspecialchars($title); ?></li>
                                            <?php endforeach; ?>
                                        </ul>
                                    </div>
                            <?php endforeach; endif; ?>
                        </div>
                        
                        <?php if($trip['trip_image']): ?>
                        <div style="margin-top: 15px;">
                            <h5><?php echo t('guide_requests_image'); ?></h5>
                            <img src="<?php echo $base; ?>/uploads/trip_images/<?php echo $trip['trip_image']; ?>" style="width:100%; border-radius: 12px; height: 120px; object-fit: cover; border: 1px solid #f1f5f9;" alt="">
                        </div>
                        <?php endif; ?>
                    </div>
                </div>

                <div class="card-actions-guide">
                    <?php if ($requestStatus === 'pending'): ?>
                        <a href="?status_update=accepted&amp;trip_id=<?php echo (int) $trip['tripID']; ?>&amp;filter=<?php echo $filterQuery; ?>" class="btn btn-primary btn-sm js-request-action" data-next-status="accepted"><i class="fas fa-check"></i> <?php echo t('guide_requests_accept'); ?></a>
                        <button type="button" class="btn btn-outline btn-sm" onclick="openModifyModal(<?php echo (int) $trip['tripID']; ?>)"><i class="fas fa-edit"></i> <?php echo t('guide_requests_modify'); ?></button>
                        <a href="?status_update=rejected&amp;trip_id=<?php echo (int) $trip['tripID']; ?>&amp;filter=<?php echo $filterQuery; ?>" class="btn btn-danger btn-sm js-request-action" data-next-status="rejected" onclick="return confirm(<?php echo json_encode(t('guide_requests_reject_confirm')); ?>)"><i class="fas fa-times"></i> <?php echo t('guide_requests_reject'); ?></a>
                    <?php else: ?>
                        <span class="request-status-note">
                            <i class="fas fa-info-circle"></i> <?php echo sprintf(t('guide_requests_status_updated'), formatDate(date('Y-m-d'))); ?>
                        </span>
                    <?php endif; ?>
                    <a href="?status_update=deleted&amp;trip_id=<?php echo (int) $trip['tripID']; ?>&amp;filter=<?php echo $filterQuery; ?>" class="btn btn-outline btn-sm" onclick="return confirm(<?php echo json_encode(t('guide_requests_delete_confirm')); ?>)" title="<?php echo htmlspecialchars(t('guide_requests_delete')); ?>"><i class="fas fa-trash-alt"></i> <?php echo t('guide_requests_delete'); ?></a>
                </div>
            </div>
            <?php endforeach; ?>

            <?php if (empty($privRequests)): ?>
                <div class="empty-state" id="requests-empty-state">
                    <i class="fas fa-suitcase-rolling"></i>
                    <p><?php echo $filter === 'all' ? t('guide_requests_empty') : t('guide_requests_empty_filter'); ?></p>
                </div>
            <?php endif; ?>
        </div>



    </div>
</div>

<!-- Modification Modal -->
<div id="modifyModal" class="modify-modal">
    <div style="background:#fff; width: 90%; max-width: 500px; padding: 30px; border-radius: 20px;">
        <h3 style="margin-top:0;"><?php echo t('guide_requests_modal_title'); ?></h3>
        <p style="color: #64748b; font-size: 0.9rem;"><?php echo t('guide_requests_modal_sub'); ?></p>
        <form action="" method="GET">
            <input type="hidden" name="status_update" value="modified">
            <input type="hidden" name="filter" value="<?php echo $filterQuery; ?>">
            <input type="hidden" name="trip_id" id="modify-trip-id">
            <textarea name="notes" rows="5" class="form-control" style="width:100%; border: 1px solid #e2e8f0; border-radius: 12px; padding: 15px;" placeholder="<?php echo htmlspecialchars(t('guide_requests_modal_ph')); ?>" required></textarea>
            <div style="margin-top: 20px; display:flex; gap: 10px;">
                <button type="submit" class="btn btn-primary" style="flex:1;"><?php echo t('guide_requests_send'); ?></button>
                <button type="button" class="btn btn-outline" style="flex:1;" onclick="closeModifyModal()"><?php echo t('guide_reviews_cancel'); ?></button>
            </div>
        </form>
    </div>
</div>

<script>
(function () {
    'use strict';

    var currentFilter = <?php echo json_encode($filter); ?>;

    window.openModifyModal = function (id) {
        document.getElementById('modify-trip-id').value = id;
        document.getElementById('modifyModal').style.display = 'flex';
    };

    window.closeModifyModal = function () {
        document.getElementById('modifyModal').style.display = 'none';
    };

    /* After accept/reject on pending tab: hide card immediately before redirect */
    document.querySelectorAll('.js-request-action').forEach(function (link) {
        link.addEventListener('click', function () {
            var next = link.getAttribute('data-next-status');
            if (!next || currentFilter === 'all' || currentFilter === next) {
                return;
            }
            var card = link.closest('.request-card-rich');
            if (card) {
                card.style.transition = 'opacity 0.2s';
                card.style.opacity = '0.35';
                card.style.pointerEvents = 'none';
            }
        });
    });
})();
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
