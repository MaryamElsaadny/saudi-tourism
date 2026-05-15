<?php
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/translations.php';
require_once __DIR__ . '/../config/database.php';
requireRole('tourist');

$pageTitle = t('tourist_manage_trips_title');
$ptGuideCol = privateTripGuideColumn($pdo);
$touristID = getUserId();

// Handle cancel/delete
if (isset($_GET['delete'])) {
    $id = intval($_GET['delete']);
    $stmt = $pdo->prepare("DELETE FROM privatetrip WHERE tripID = ? AND touristID = ?");
    $stmt->execute([$id, $touristID]);
    setFlash('success', t('pt_delete_success'));
    redirect(baseUrl() . '/tourist/manage-trips.php');
}

// Fetch trips with guide info
$stmt = $pdo->prepare("SELECT pt.*, g.tourName as guideName, g.tourPhoto as guidePhoto 
                       FROM privatetrip pt 
                       LEFT JOIN tourguide g ON pt.{$ptGuideCol} = g.tourID 
                       WHERE pt.touristID = ? 
                       ORDER BY pt.created_at DESC");
$stmt->execute([$touristID]);
$trips = $stmt->fetchAll();
foreach ($trips as &$tripRow) {
    normalizePrivateTripRow($tripRow, $pdo);
}
unset($tripRow);

require_once __DIR__ . '/../includes/header.php';
?>

<style>
    .trips-grid {
        display: grid;
        grid-template-columns: 1fr;
        gap: 25px;
        margin-top: 20px;
    }

    @media (min-width: 768px) {
        .trips-grid {
            grid-template-columns: repeat(2, 1fr);
        }
    }

    @media (min-width: 1024px) {
        .trips-grid {
            grid-template-columns: repeat(auto-fill, minmax(320px, 1fr));
        }
    }

    .trip-card-rich {
        background: #fff;
        border-radius: 18px;
        overflow: hidden;
        box-shadow: 0 4px 16px rgba(15, 23, 42, 0.06), 0 1px 3px rgba(15, 23, 42, 0.04);
        border: 1px solid #e8edf2;
        transition: transform 0.25s ease, box-shadow 0.25s ease, border-color 0.25s ease;
        display: flex;
        flex-direction: column;
    }

    .trip-card-rich:hover {
        transform: translateY(-4px);
        box-shadow: 0 14px 28px rgba(15, 23, 42, 0.1);
        border-color: #dbe4ee;
    }

    .trip-card-img {
        width: 100%;
        height: 200px;
        position: relative;
    }

    .trip-card-img img {
        width: 100%;
        height: 100%;
        object-fit: cover;
        border-top-left-radius: 16px;
        border-top-right-radius: 16px;
    }

    .trip-card-content {
        padding: 22px 22px 20px;
        flex: 1;
        display: flex;
        flex-direction: column;
        gap: 4px;
    }

    .trip-status-badge {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        padding: 5px 12px;
        border-radius: 999px;
        font-size: 0.72rem;
        font-weight: 800;
        text-transform: uppercase;
        letter-spacing: 0.03em;
        margin-bottom: 6px;
    }

    .trip-status-badge.status-pending { background: #fde047; color: #422006; }
    .trip-status-badge.status-accepted { background: #16a34a; color: #fff; }
    .trip-status-badge.status-rejected { background: #dc2626; color: #fff; }
    .trip-status-badge.status-draft { background: #f1f5f9; color: #64748b; }
    .trip-status-badge.status-modified { background: #4f46e5; color: #fff; }

    .trip-card-header {
        margin-bottom: 15px;
    }

    .trip-card-title {
        font-size: 1.3rem;
        font-weight: 800;
        color: #1a1a2e;
        margin: 0 0 8px 0;
    }

    .trip-type-label {
        display: inline-block;
        background: #f1f5f9;
        color: #64748b;
        padding: 4px 12px;
        border-radius: 999px;
        font-size: 0.75rem;
        font-weight: 600;
    }

    .trip-info-row {
        display: grid;
        grid-template-columns: repeat(2, 1fr);
        gap: 10px;
        margin-bottom: 20px;
    }

    .info-item {
        display: flex;
        flex-direction: column;
        gap: 4px;
        background: #f8fafc;
        padding: 10px;
        border-radius: 10px;
    }

    .info-item span.label {
        font-size: 0.7rem;
        color: #94a3b8;
        font-weight: 600;
        text-transform: uppercase;
    }

    .info-item span.value {
        font-size: 0.9rem;
        color: #334155;
        font-weight: 700;
    }

    .guide-box {
        background: #f8fafc;
        border-radius: 12px;
        padding: 12px;
        display: flex;
        align-items: center;
        gap: 12px;
        margin-bottom: 20px;
    }

    .guide-box img {
        width: 40px;
        height: 40px;
        border-radius: 50%;
        object-fit: cover;
    }

    .guide-box div span {
        display: block;
        font-size: 0.7rem;
        color: #94a3b8;
    }

    .guide-box div strong {
        font-size: 0.9rem;
        color: #1e293b;
    }

    .btn-primary-action {
        display: block;
        width: 100%;
        padding: 12px;
        background: #2e7d4f;
        color: white;
        text-align: center;
        border-radius: 12px;
        font-weight: 700;
        font-size: 0.95rem;
        transition: 0.2s;
        text-decoration: none;
        margin-bottom: 10px;
    }

    .btn-primary-action:hover {
        background: #24633e;
        color: white;
        transform: translateY(-2px);
    }

    .secondary-actions {
        display: flex;
        justify-content: space-between;
        gap: 8px;
        margin-top: 10px;
    }

    .btn-icon {
        flex: 1;
        min-width: 44px;
        height: 44px;
        border-radius: 12px;
        display: flex;
        align-items: center;
        justify-content: center;
        background: #f8fafc;
        color: #64748b;
        border: 1px solid #e2e8f0;
        cursor: pointer;
        transition: background 0.2s, color 0.2s, border-color 0.2s, transform 0.15s, box-shadow 0.2s;
        text-decoration: none;
    }

    .btn-icon:hover {
        transform: translateY(-1px);
        box-shadow: 0 4px 10px rgba(15, 23, 42, 0.08);
    }

    .btn-icon.btn-icon-invite:hover {
        background: #f0fdf4;
        border-color: #86efac;
        color: #15803d;
    }

    .btn-icon.btn-icon-edit {
        background: #eff6ff;
        border-color: #93c5fd;
        color: #1d4ed8;
    }

    .btn-icon.btn-icon-edit:hover {
        background: #dbeafe;
        border-color: #60a5fa;
        color: #1e40af;
    }

    .btn-icon.btn-icon-delete {
        background: #fef2f2;
        border-color: #fca5a5;
        color: #dc2626;
    }

    .btn-icon.btn-icon-delete:hover {
        background: #fee2e2;
        border-color: #f87171;
        color: #b91c1c;
    }
</style>

<div class="page-banner" style="background-image: url('<?php echo photoUrl("البرايفت تريب.png"); ?>');">
    <h1><?php echo t('tourist_manage_banner'); ?></h1>
</div>

<div class="section">
    <div class="container">
        <div class="d-flex justify-between align-center mb-30">
            <a href="<?php echo $base; ?>/tourist/index.php" class="btn btn-outline btn-sm"><i class="fas fa-arrow-<?php echo isArabic() ? 'right' : 'left'; ?>"></i> <?php echo t('pt_back_dashboard'); ?></a>
            <a href="<?php echo $base; ?>/tourist/add-trip.php" class="btn btn-primary" style="border-radius: 12px;"><i class="fas fa-plus"></i> <?php echo t('pt_create_new'); ?></a>
        </div>

        <div class="trips-grid">
            <?php foreach ($trips as $trip): ?>
            <div class="trip-card-rich">
                <div class="trip-card-img">
                    <?php if ($trip['trip_image']): ?>
                        <img src="<?php echo $base; ?>/uploads/trip_images/<?php echo htmlspecialchars($trip['trip_image']); ?>" alt=""
                             onerror="this.style.display='none'; this.nextElementSibling.style.display='flex';">
                        <div style="width:100%; height:100%; background: linear-gradient(135deg, #1e293b 0%, #334155 100%); display:none; align-items:center; justify-content:center; color:#fff;">
                            <i class="fas fa-map-marked-alt" style="font-size: 3rem; opacity: 0.3;"></i>
                        </div>
                    <?php else: ?>
                        <div style="width:100%; height:100%; background: linear-gradient(135deg, #1e293b 0%, #334155 100%); display:flex; align-items:center; justify-content:center; color:#fff;">
                            <i class="fas fa-map-marked-alt" style="font-size: 3rem; opacity: 0.3;"></i>
                        </div>
                    <?php endif; ?>
                </div>
                
                <div class="trip-card-content">
                    <div class="trip-card-header">
                        <?php
                        $cardStatus = $trip['status'] ?? 'draft';
                        $cardStatusClass = in_array($cardStatus, ['pending', 'accepted', 'rejected', 'modified', 'draft'], true)
                            ? $cardStatus : 'draft';
                        ?>
                        <span class="trip-status-badge status-<?php echo htmlspecialchars($cardStatusClass); ?>">
                            <?php echo htmlspecialchars(privateTripStatusLabel($cardStatus)); ?>
                        </span>
                        <h3 class="trip-card-title"><?php echo htmlspecialchars(localizedPrivateTripDestination($trip)); ?></h3>
                        <span class="trip-type-label"><?php echo htmlspecialchars(privateTripTypeLabel($trip['trip_type'])); ?></span>
                    </div>

                    <div class="trip-info-row">
                        <div class="info-item">
                            <span class="label"><i class="far fa-clock"></i> <?php echo t('pt_duration'); ?></span>
                            <span class="value"><?php echo formatDate($trip['startDate']); ?> - <?php echo formatDate($trip['endDate']); ?></span>
                        </div>
                        <div class="info-item">
                            <span class="label"><i class="fas fa-users"></i> <?php echo t('pt_travelers'); ?></span>
                            <span class="value"><?php echo sprintf(t('pt_travelers_count'), (int) $trip['num_persons']); ?></span>
                        </div>
                        <div class="info-item">
                            <span class="label"><i class="fas fa-wallet"></i> <?php echo t('pt_budget_range'); ?></span>
                            <span class="value"><?php echo number_format($trip['budget_min']); ?> - <?php echo number_format($trip['budget_max']); ?> SR</span>
                        </div>
                        <div class="info-item">
                            <span class="label"><i class="fas fa-map-marker-alt"></i> <?php echo t('pt_planned_items'); ?></span>
                            <span class="value">
                                <?php
                                $s = $pdo->prepare("SELECT COUNT(*) FROM tripplan WHERE tripID = ?");
                                $s->execute([$trip['tripID']]);
                                echo sprintf(t('pt_places_count'), (int) $s->fetchColumn());
                                ?>
                            </span>
                        </div>
                    </div>

                    <div class="guide-box">
                        <?php if ($trip['guide_id']): ?>
                            <?php if ($trip['guidePhoto']): ?>
                                <img src="<?php echo $base; ?>/uploads/profiles/<?php echo $trip['guidePhoto']; ?>" alt="">
                            <?php else: ?>
                                <div style="width:40px; height:40px; border-radius:50%; background:#e2e8f0; display:flex; align-items:center; justify-content:center;"><i class="fas fa-user-tie"></i></div>
                            <?php endif; ?>
                            <div>
                                <span><?php echo t('pt_assigned_guide'); ?></span>
                                <strong><?php echo htmlspecialchars($trip['guideName']); ?></strong>
                            </div>
                        <?php else: ?>
                            <div style="width:40px; height:40px; border-radius:50%; background:#f1f5f9; display:flex; align-items:center; justify-content:center; color:#94a3b8;"><i class="fas fa-magic"></i></div>
                            <div>
                                <span><?php echo t('pt_guide_selection'); ?></span>
                                <strong><?php echo t('pt_auto_matching'); ?></strong>
                            </div>
                        <?php endif; ?>
                    </div>

                    <div style="margin-top: auto;">
                        <?php if ($trip['status'] === 'draft'): ?>
                            <a href="<?php echo $base; ?>/tourist/trip-plan.php?trip=<?php echo $trip['tripID']; ?>" class="btn-primary-action">
                                <i class="fas fa-map"></i> <?php echo t('pt_continue_planning'); ?>
                            </a>
                        <?php else: ?>
                            <a href="<?php echo $base; ?>/tourist/trip-plan.php?trip=<?php echo $trip['tripID']; ?>" class="btn-primary-action" style="background: #1e293b;">
                                <i class="fas fa-eye"></i> <?php echo t('pt_view_plan'); ?>
                            </a>
                        <?php endif; ?>

                        <div class="secondary-actions">
                            <a href="<?php echo $base; ?>/tourist/trip-plan.php?trip=<?php echo $trip['tripID']; ?>#invite"
                               class="btn-icon btn-icon-invite" title="<?php echo htmlspecialchars(t('pt_invite_friend')); ?>">
                                <i class="fas fa-user-plus"></i>
                            </a>
                            <a href="<?php echo $base; ?>/tourist/add-trip.php?edit=<?php echo $trip['tripID']; ?>" class="btn-icon btn-icon-edit" title="<?php echo htmlspecialchars(t('pt_edit_trip')); ?>">
                                <i class="fas fa-pen"></i>
                            </a>
                            <a href="?delete=<?php echo $trip['tripID']; ?>" class="btn-icon btn-icon-delete" onclick="return confirm(<?php echo json_encode(t('pt_delete_confirm')); ?>)" title="<?php echo htmlspecialchars(t('pt_delete_trip')); ?>">
                                <i class="fas fa-trash"></i>
                            </a>
                        </div>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>

        <?php if (empty($trips)): ?>
        <div class="empty-state">
            <i class="fas fa-suitcase" style="font-size: 4rem; color: #cbd5e1; margin-bottom: 20px;"></i>
            <h3><?php echo t('pt_empty_title'); ?></h3>
            <p><?php echo t('pt_empty_sub'); ?></p>
            <a href="<?php echo $base; ?>/tourist/add-trip.php" class="btn btn-primary mt-20"><?php echo t('pt_empty_cta'); ?></a>
        </div>
        <?php endif; ?>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
