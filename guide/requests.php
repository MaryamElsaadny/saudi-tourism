<?php
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../config/database.php';
requireRole('guide');

$pageTitle = 'Tour Requests';
$guideID = getUserId();

// 1. Handle Status Actions
if (isset($_GET['status_update'])) {
    $tripID = intval($_GET['trip_id']);
    $newStatus = $_GET['status_update'];
    $allowed = ['accepted', 'rejected', 'modified'];
    
    if (in_array($newStatus, $allowed)) {
        $notes = getGet('notes');
        $stmt = $pdo->prepare("UPDATE privatetrip SET status = ?, guide_notes = ? WHERE tripID = ? AND (guide_id = ? OR guide_id IS NULL)");
        $stmt->execute([$newStatus, $notes, $tripID, $guideID]);
        setFlash('success', 'Trip request updated to: ' . ucfirst($newStatus));
    }
    redirect(baseUrl() . '/guide/requests.php');
}

// 2. Fetch General Tour Requests (Old system)
$genRequests = $pdo->prepare("SELECT r.*, t.touristName, t.touristEmail, t.touristPhoto 
                              FROM requesttour r 
                              JOIN tourist t ON r.touristID = t.touristID 
                              WHERE r.guideID = ? ORDER BY r.requestDate DESC");
$genRequests->execute([$guideID]);
$genRequests = $genRequests->fetchAll();

// 3. Fetch Private Trip Requests (New system)
// Show trips specifically assigned to this guide OR auto-assigned (NULL) matching their profile
$privRequests = $pdo->prepare("SELECT pt.*, t.touristName, t.touristEmail, t.touristPhoto 
                               FROM privatetrip pt 
                               JOIN tourist t ON pt.touristID = t.touristID 
                               WHERE (pt.guide_id = ? OR pt.guide_id IS NULL) 
                               AND pt.status IN ('pending', 'accepted', 'rejected', 'modified')
                               ORDER BY (pt.status = 'pending') DESC, pt.created_at DESC");
$privRequests->execute([$guideID]);
$privRequests = $privRequests->fetchAll();

require_once __DIR__ . '/../includes/header.php';
?>

<style>
    .request-tabs {
        display: flex;
        gap: 20px;
        margin-bottom: 30px;
        border-bottom: 2px solid #f1f5f9;
        padding-bottom: 5px;
    }

    .tab-btn {
        padding: 10px 20px;
        font-weight: 700;
        cursor: pointer;
        color: #64748b;
        border-bottom: 3px solid transparent;
        transition: all 0.2s;
    }

    .tab-btn.active {
        color: #2e7d4f;
        border-bottom-color: #2e7d4f;
    }

    .request-card-rich {
        background: #fff;
        border-radius: 20px;
        box-shadow: 0 10px 30px rgba(0,0,0,0.06);
        border: 1px solid #f1f5f9;
        margin-bottom: 25px;
        overflow: hidden;
    }

    .card-header-guide {
        padding: 20px 25px;
        background: #fcfdfe;
        border-bottom: 1px solid #f1f5f9;
        display: flex;
        justify-content: space-between;
        align-items: center;
    }

    .tourist-info-mini {
        display: flex;
        align-items: center;
        gap: 15px;
    }

    .tourist-info-mini img {
        width: 45px;
        height: 45px;
        border-radius: 50%;
        object-fit: cover;
    }

    .card-body-guide {
        padding: 25px;
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 30px;
    }

    @media (max-width: 768px) {
        .card-body-guide { grid-template-columns: 1fr; }
    }

    .trip-essentials {
        border-right: 1px solid #f1f5f9;
        padding-right: 20px;
    }

    .essentials-row {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 15px;
        margin-bottom: 20px;
    }

    .essential-item h5 { margin:0 0 4px; font-size: 0.75rem; color: #94a3b8; text-transform: uppercase; }
    .essential-item p { margin:0; font-weight: 700; color: #1e293b; }

    .plan-summary {
        background: #f8fafc;
        border-radius: 12px;
        padding: 15px;
        margin-top: 15px;
    }

    .plan-summary h6 { margin:0 0 10px; font-size: 0.85rem; color: #64748b; }
    .plan-summary ul { list-style: none; padding:0; margin:0; font-size: 0.85rem; }
    .plan-summary li { display: flex; align-items: center; gap: 8px; margin-bottom: 6px; }

    .card-actions-guide {
        padding: 20px 25px;
        background: #fcfdfe;
        border-top: 1px solid #f1f5f9;
        display: flex;
        gap: 12px;
        justify-content: flex-end;
    }

    .trip-badge-status {
        padding: 6px 12px;
        border-radius: 20px;
        font-size: 0.8rem;
        font-weight: 700;
    }

    /* Modals */
    .modify-modal {
        display: none;
        position: fixed;
        inset: 0;
        background: rgba(0,0,0,0.5);
        z-index: 1000;
        align-items: center;
        justify-content: center;
    }
</style>

<div class="page-banner" style="background-image: url('https://images.unsplash.com/photo-1578895101408-1a36b834405b?w=1600');">
    <h1>Tour Requests</h1>
</div>

<div class="section">
    <div class="container">
        
        <div class="request-tabs">
            <div class="tab-btn active" onclick="switchRequestTab('private')">Private Trips <span class="badge badge-success"><?php echo count($privRequests); ?></span></div>
            <div class="tab-btn" onclick="switchRequestTab('general')">General Requests <span class="badge badge-info"><?php echo count($genRequests); ?></span></div>
        </div>

        <!-- NEW: Private Trip Requests -->
        <div id="private-requests-container">
            <?php foreach ($privRequests as $trip): ?>
            <div class="request-card-rich">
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
                    <div class="trip-badge-status status-<?php echo strtolower($trip['status']); ?>">
                        <?php echo strtoupper($trip['status']); ?>
                    </div>
                </div>

                <div class="card-body-guide">
                    <div class="trip-essentials">
                        <h3 style="margin:0 0 20px; color: #2e7d4f;"><?php echo htmlspecialchars($trip['Destination']); ?></h3>
                        
                        <div class="essentials-row">
                            <div class="essential-item">
                                <h5>Dates</h5>
                                <p><?php echo formatDate($trip['startDate']); ?> - <?php echo formatDate($trip['endDate']); ?></p>
                            </div>
                            <div class="essential-item">
                                <h5>Trip Type</h5>
                                <p><?php echo htmlspecialchars($trip['trip_type']); ?></p>
                            </div>
                            <div class="essential-item">
                                <h5>Group Size</h5>
                                <p><?php echo $trip['num_persons']; ?> People</p>
                            </div>
                            <div class="essential-item">
                                <h5>Budget Range</h5>
                                <p><?php echo number_format($trip['budget_min']); ?> - <?php echo number_format($trip['budget_max']); ?> SR</p>
                            </div>
                        </div>

                        <div style="margin-top: 15px;">
                            <h5>Traveler's Vision</h5>
                            <p style="font-size: 0.9rem; color: #475569; line-height: 1.6; font-style: italic;">
                                "<?php echo nl2br(htmlspecialchars($trip['description'] ?: 'No specific requests provided.')); ?>"
                            </p>
                        </div>
                    </div>

                    <div class="plan-details">
                        <h5>Proposed Plan</h5>
                        <div class="plan-summary">
                            <?php 
                            $pts = $pdo->prepare("SELECT tp.day_number, p.placeTitle FROM tripplan tp JOIN place p ON tp.activityID = p.placeID WHERE tp.tripID = ? ORDER BY tp.day_number ASC, tp.sort_order ASC");
                            $pts->execute([$trip['tripID']]);
                            $items = $pts->fetchAll();
                            $days = [];
                            foreach($items as $it) $days[$it['day_number']][] = $it['placeTitle'];
                            
                            if(empty($days)): ?>
                                <p style="margin:0; font-size:0.85rem; color:#94a3b8;">User hasn't added places yet.</p>
                            <?php else: 
                                foreach($days as $dayNum => $list): ?>
                                    <div style="margin-bottom: 12px;">
                                        <strong style="font-size: 0.8rem; color: #1e293b;">Day <?php echo $dayNum; ?></strong>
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
                            <h5>Tourist Uploaded Image</h5>
                            <img src="<?php echo $base; ?>/uploads/trip_images/<?php echo $trip['trip_image']; ?>" style="width:100%; border-radius: 12px; height: 120px; object-fit: cover; border: 1px solid #f1f5f9;" alt="">
                        </div>
                        <?php endif; ?>
                    </div>
                </div>

                <div class="card-actions-guide">
                    <?php if($trip['status'] === 'pending'): ?>
                        <a href="?status_update=accepted&trip_id=<?php echo $trip['tripID']; ?>" class="btn btn-primary btn-sm"><i class="fas fa-check"></i> Accept Trip</a>
                        <button class="btn btn-outline btn-sm" onclick="openModifyModal(<?php echo $trip['tripID']; ?>)"><i class="fas fa-edit"></i> Request Modification</button>
                        <a href="?status_update=rejected&trip_id=<?php echo $trip['tripID']; ?>" class="btn btn-danger btn-sm" onclick="return confirm('Reject this trip?')"><i class="fas fa-times"></i> Reject</a>
                    <?php else: ?>
                        <span style="color: #64748b; font-size: 0.85rem; display: flex; align-items: center; gap: 5px;">
                            <i class="fas fa-info-circle"></i> Status updated on <?php echo formatDate(date('Y-m-d')); ?>
                        </span>
                    <?php endif; ?>
                </div>
            </div>
            <?php endforeach; ?>

            <?php if(empty($privRequests)): ?>
                <div class="empty-state">
                    <i class="fas fa-suitcase-rolling"></i>
                    <p>No private trip requests yet.</p>
                </div>
            <?php endif; ?>
        </div>

        <!-- General Requests (Old system) -->
        <div id="general-requests-container" style="display:none;">
            <?php foreach ($genRequests as $r): ?>
            <div class="card" style="padding:20px; margin-bottom:15px; border-radius: 15px;">
                <div class="d-flex justify-between align-center" style="flex-wrap:wrap; gap:15px;">
                    <div style="display:flex; align-items:center; gap:15px;">
                        <?php if ($r['touristPhoto']): ?>
                            <img src="<?php echo $base; ?>/uploads/profiles/<?php echo $r['touristPhoto']; ?>" style="width:50px;height:50px;border-radius:50%;object-fit:cover;" alt="">
                        <?php else: ?>
                            <div style="width:50px;height:50px;border-radius:50%;background:var(--bg-light);display:flex;align-items:center;justify-content:center;color:var(--primary);"><i class="fas fa-user"></i></div>
                        <?php endif; ?>
                        <div>
                            <h4><?php echo htmlspecialchars($r['touristName']); ?></h4>
                            <p style="font-size:0.85rem; color:var(--text-light);"><?php echo htmlspecialchars($r['touristEmail']); ?></p>
                            <p style="font-size:0.82rem; color:var(--text-light);"><i class="fas fa-calendar"></i> Requested on: <?php echo formatDate($r['requestDate']); ?></p>
                        </div>
                    </div>
                    <div>
                        <?php if ($r['requestState'] === 'wait'): ?>
                            <a href="?accept=<?php echo $r['requestID']; ?>" class="btn btn-primary btn-sm"><i class="fas fa-check"></i> Accept</a>
                            <a href="?reject=<?php echo $r['requestID']; ?>" class="btn btn-danger btn-sm"><i class="fas fa-times"></i> Reject</a>
                        <?php else: ?>
                            <span class="badge <?php echo $r['requestState'] === 'accepted' ? 'badge-success' : 'badge-danger'; ?>"><?php echo ucfirst($r['requestState']); ?></span>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>

    </div>
</div>

<!-- Modification Modal -->
<div id="modifyModal" class="modify-modal">
    <div style="background:#fff; width: 90%; max-width: 500px; padding: 30px; border-radius: 20px;">
        <h3 style="margin-top:0;">Requested Changes</h3>
        <p style="color: #64748b; font-size: 0.9rem;">Tell the tourist what changes are needed to accept this trip.</p>
        <form action="" method="GET">
            <input type="hidden" name="status_update" value="modified">
            <input type="hidden" name="trip_id" id="modify-trip-id">
            <textarea name="notes" rows="5" class="form-control" style="width:100%; border: 1px solid #e2e8f0; border-radius: 12px; padding: 15px;" placeholder="e.g. I recommend adding 2 more hours for Al-Ula tour due to travel time." required></textarea>
            <div style="margin-top: 20px; display:flex; gap: 10px;">
                <button type="submit" class="btn btn-primary" style="flex:1;">Send Notes</button>
                <button type="button" class="btn btn-outline" style="flex:1;" onclick="closeModifyModal()">Cancel</button>
            </div>
        </form>
    </div>
</div>

<script>
    function switchRequestTab(tab) {
        document.querySelectorAll('.tab-btn').forEach(btn => btn.classList.remove('active'));
        if(tab === 'private') {
            document.querySelector('.tab-btn:first-child').classList.add('active');
            document.getElementById('private-requests-container').style.display = 'block';
            document.getElementById('general-requests-container').style.display = 'none';
        } else {
            document.querySelector('.tab-btn:nth-child(2)').classList.add('active');
            document.getElementById('private-requests-container').style.display = 'none';
            document.getElementById('general-requests-container').style.display = 'block';
        }
    }

    function openModifyModal(id) {
        document.getElementById('modify-trip-id').value = id;
        document.getElementById('modifyModal').style.display = 'flex';
    }

    function closeModifyModal() {
        document.getElementById('modifyModal').style.display = 'none';
    }
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
