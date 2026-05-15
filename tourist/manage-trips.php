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
    setFlash('success', 'Trip deleted successfully.');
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
        border-radius: 16px;
        overflow: hidden;
        box-shadow: 0 8px 20px rgba(0,0,0,0.05);
        border: 1px solid #f1f5f9;
        transition: transform 0.3s ease, box-shadow 0.3s ease;
        display: flex;
        flex-direction: column;
    }

    .trip-card-rich:hover {
        transform: translateY(-5px);
        box-shadow: 0 15px 30px rgba(0,0,0,0.1);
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
        padding: 20px;
        flex: 1;
        display: flex;
        flex-direction: column;
    }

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
        width: 40px;
        height: 40px;
        border-radius: 10px;
        display: flex;
        align-items: center;
        justify-content: center;
        background: #f5f5f5;
        color: #64748b;
        cursor: pointer;
        transition: 0.2s;
        text-decoration: none;
    }

    .btn-icon:hover {
        background: #eaeaea;
        transform: scale(1.05);
        color: #1e293b;
    }
</style>

<div class="page-banner" style="background-image: url('<?php echo photoUrl("البرايفت تريب.png"); ?>');">
    <h1><?php echo t('tourist_manage_banner'); ?></h1>
</div>

<div class="section">
    <div class="container">
        <div class="d-flex justify-between align-center mb-30">
            <a href="<?php echo $base; ?>/tourist/index.php" class="btn btn-outline btn-sm"><i class="fas fa-arrow-left"></i> Dashboard</a>
            <a href="<?php echo $base; ?>/tourist/add-trip.php" class="btn btn-primary" style="border-radius: 12px;"><i class="fas fa-plus"></i> Create New Trip</a>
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
                        <h3 class="trip-card-title"><?php echo htmlspecialchars($trip['Destination']); ?></h3>
                        <span class="trip-type-label"><?php echo htmlspecialchars($trip['trip_type']); ?></span>
                    </div>

                    <div class="trip-info-row">
                        <div class="info-item">
                            <span class="label"><i class="far fa-clock"></i> Duration</span>
                            <span class="value"><?php echo formatDate($trip['startDate']); ?> - <?php echo formatDate($trip['endDate']); ?></span>
                        </div>
                        <div class="info-item">
                            <span class="label"><i class="fas fa-users"></i> Travelers</span>
                            <span class="value"><?php echo $trip['num_persons']; ?> People</span>
                        </div>
                        <div class="info-item">
                            <span class="label"><i class="fas fa-wallet"></i> Budget Range</span>
                            <span class="value"><?php echo number_format($trip['budget_min']); ?> - <?php echo number_format($trip['budget_max']); ?> SR</span>
                        </div>
                        <div class="info-item">
                            <span class="label"><i class="fas fa-map-marker-alt"></i> Planned Items</span>
                            <span class="value">
                                <?php 
                                $s = $pdo->prepare("SELECT COUNT(*) FROM tripplan WHERE tripID = ?");
                                $s->execute([$trip['tripID']]);
                                echo $s->fetchColumn();
                                ?> Places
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
                                <span>Assigned Guide</span>
                                <strong><?php echo htmlspecialchars($trip['guideName']); ?></strong>
                            </div>
                        <?php else: ?>
                            <div style="width:40px; height:40px; border-radius:50%; background:#f1f5f9; display:flex; align-items:center; justify-content:center; color:#94a3b8;"><i class="fas fa-magic"></i></div>
                            <div>
                                <span>Guide Selection</span>
                                <strong>Auto-matching...</strong>
                            </div>
                        <?php endif; ?>
                    </div>

                    <div style="margin-top: auto;">
                        <?php if ($trip['status'] === 'draft'): ?>
                            <a href="<?php echo $base; ?>/tourist/trip-plan.php?trip=<?php echo $trip['tripID']; ?>" class="btn-primary-action">
                                <i class="fas fa-map"></i> Continue Planning
                            </a>
                        <?php else: ?>
                            <a href="<?php echo $base; ?>/tourist/trip-plan.php?trip=<?php echo $trip['tripID']; ?>" class="btn-primary-action" style="background: #1e293b;">
                                <i class="fas fa-eye"></i> View Plan
                            </a>
                        <?php endif; ?>

                        <div class="secondary-actions">
                            <a href="<?php echo $base; ?>/tourist/trip-plan.php?trip=<?php echo $trip['tripID']; ?>#invite"
                               class="btn-icon" title="Invite Friend">
                                <i class="fas fa-user-plus"></i>
                            </a>
                            <a href="<?php echo $base; ?>/tourist/add-trip.php?edit=<?php echo $trip['tripID']; ?>" class="btn-icon" title="Edit Trip Details">
                                <i class="fas fa-pen"></i>
                            </a>
                            <a href="?delete=<?php echo $trip['tripID']; ?>" class="btn-icon delete" onclick="return confirm('Delete this trip?')" title="Delete">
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
            <h3>No private trips yet</h3>
            <p>Start planning your custom Saudi adventure today!</p>
            <a href="<?php echo $base; ?>/tourist/add-trip.php" class="btn btn-primary mt-20">Create My First Trip</a>
        </div>
        <?php endif; ?>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
