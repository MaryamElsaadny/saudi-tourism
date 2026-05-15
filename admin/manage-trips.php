<?php
// =============================================
// Admin: Manage Trips – Smart Tourism KSA
// =============================================
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/translations.php';
require_once __DIR__ . '/../config/database.php';
requireRole('admin');

$pageTitle = t('admin_manage_trips');

// ---- Handle Approve ----
if (isset($_GET['approve'])) {
    $id = (int) $_GET['approve'];
    $pdo->prepare("UPDATE trips SET status_moderation = 'approved', updated_at = NOW() WHERE id = ?")->execute([$id]);
    setFlash('success', 'Trip approved.');
    redirect(baseUrl() . '/admin/manage-trips.php');
}

// ---- Handle Reject ----
if (isset($_GET['reject'])) {
    $id = (int) $_GET['reject'];
    $pdo->prepare("UPDATE trips SET status_moderation = 'rejected', updated_at = NOW() WHERE id = ?")->execute([$id]);
    setFlash('success', 'Trip rejected.');
    redirect(baseUrl() . '/admin/manage-trips.php');
}

// ---- Handle Delete ----
if (isset($_GET['delete'])) {
    $id = (int) $_GET['delete'];
    // trip_participants deleted via CASCADE FK, but update count first doesn't matter on delete
    $pdo->prepare("DELETE FROM trips WHERE id = ?")->execute([$id]);
    setFlash('success', 'Trip deleted successfully.');
    redirect(baseUrl() . '/admin/manage-trips.php');
}

// ---- Fetch all trips ----
$trips = $pdo->query("
    SELECT t.*, g.tourName AS guide_name
    FROM trips t
    LEFT JOIN tourguide g ON g.tourID = t.guide_id
    ORDER BY t.created_at DESC
")->fetchAll();

require_once __DIR__ . '/../includes/header.php';
?>

<!-- ==================== Scoped Styles ==================== -->
<style>
    /* Admin Trip Grid */
    .at-grid {
        display: grid;
        grid-template-columns: repeat(3, 1fr);
        gap: 24px;
    }

    /* Admin Trip Card */
    .at-card {
        background: var(--bg-card);
        border-radius: 18px;
        overflow: hidden;
        box-shadow: 0 4px 20px rgba(0, 0, 0, 0.07);
        display: flex;
        flex-direction: column;
        transition: box-shadow 0.2s;
    }

    .at-card:hover {
        box-shadow: 0 8px 32px rgba(0, 0, 0, 0.12);
    }

    /* Image */
    .at-card__img {
        position: relative;
        aspect-ratio: 16 / 9;
        overflow: hidden;
        background: var(--bg-light);
    }

    .at-card__img img {
        width: 100%;
        height: 100%;
        object-fit: cover;
        display: block;
    }

    .at-card__img-placeholder {
        width: 100%;
        height: 100%;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 2.5rem;
        color: var(--text-light);
    }

    /* Badges */
    .at-card__badges {
        position: absolute;
        top: 10px;
        left: 10px;
        display: flex;
        gap: 6px;
        flex-wrap: wrap;
    }

    .at-badge {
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

    .at-badge--pending {
        background: rgba(217, 119, 6, 0.85);
        color: #fff;
    }

    .at-badge--approved {
        background: rgba(22, 163, 74, 0.85);
        color: #fff;
    }

    .at-badge--rejected {
        background: rgba(220, 38, 38, 0.85);
        color: #fff;
    }

    .at-badge--closed {
        background: rgba(107, 114, 128, 0.85);
        color: #fff;
    }

    .at-badge--cat {
        background: rgba(0, 0, 0, 0.55);
        color: rgba(255, 255, 255, 0.92);
    }

    /* Body */
    .at-card__body {
        padding: 16px 18px;
        flex: 1;
        display: flex;
        flex-direction: column;
        gap: 8px;
    }

    .at-card__title {
        font-family: var(--font-display);
        font-size: 1rem;
        color: var(--primary-dark);
        font-weight: 600;
        line-height: 1.3;
    }

    .at-card__meta {
        display: flex;
        flex-direction: column;
        gap: 4px;
    }

    .at-card__meta-row {
        display: flex;
        align-items: center;
        gap: 7px;
        font-size: 0.82rem;
        color: var(--text-dark);
    }

    .at-card__meta-row i {
        color: var(--primary);
        width: 14px;
        flex-shrink: 0;
    }

    /* Participants bar */
    .at-pbar {
        height: 4px;
        background: #e8e8e8;
        border-radius: 50px;
        overflow: hidden;
        margin-top: 4px;
    }

    .at-pbar__fill {
        height: 100%;
        background: linear-gradient(90deg, var(--primary), #2d7a4a);
        border-radius: 50px;
    }

    /* Footer buttons */
    .at-card__footer {
        padding: 12px 16px 16px;
        display: flex;
        gap: 8px;
        flex-wrap: wrap;
        border-top: 1px solid #f0f0f0;
    }

    .at-btn {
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

    .at-btn--view {
        background: #f0f7f2;
        color: var(--primary);
    }

    .at-btn--view:hover {
        background: var(--primary);
        color: #fff;
    }

    .at-btn--edit {
        background: #eff6ff;
        color: #2563eb;
    }

    .at-btn--edit:hover {
        background: #2563eb;
        color: #fff;
    }

    .at-btn--users {
        background: #fefce8;
        color: #d97706;
    }

    .at-btn--users:hover {
        background: #d97706;
        color: #fff;
    }

    .at-btn--close {
        background: #fef3c7;
        color: #92400e;
    }

    .at-btn--close:hover {
        background: #92400e;
        color: #fff;
    }

    .at-btn--delete {
        background: #fef2f2;
        color: #dc2626;
    }

    .at-btn--delete:hover {
        background: #dc2626;
        color: #fff;
    }

    /* Responsive */
    @media (max-width: 991px) {
        .at-grid {
            grid-template-columns: repeat(2, 1fr);
        }
    }

    @media (max-width: 639px) {
        .at-grid {
            grid-template-columns: 1fr;
        }
    }
</style>

<!-- ==================== Banner ==================== -->
<div class="page-banner" style="background-image: url('<?php echo photoUrl("مانج الرحلات.png"); ?>');">
    <h1><?php echo t('admin_manage_trips'); ?></h1>
</div>

<!-- ==================== Content ==================== -->
<section class="section">
    <div class="container">

        <!-- Top bar -->
        <div class="d-flex justify-between align-center mb-30">
            <a href="<?php echo $base; ?>/admin/index.php" class="btn btn-outline btn-sm">
                <i class="fas fa-arrow-left"></i> <?php echo t('admin_back_dashboard'); ?>
            </a>
            <span class="btn btn-primary btn-sm" style="opacity:.7;cursor:not-allowed;">
                <i class="fas fa-shield-alt"></i> <?php echo t('admin_trips_moderation_only'); ?>
            </span>
        </div>

        <!-- Stats bar -->
        <?php
        $today = date('Y-m-d');
        $counts = ['all' => count($trips), 'pending' => 0, 'approved' => 0, 'rejected' => 0, 'closed' => 0];
        foreach ($trips as $t) {
            $mod = $t['status_moderation'] ?? 'pending';
            if (!isset($counts[$mod])) {
                $mod = 'pending';
            }
            $counts[$mod]++;
        }
        ?>
        <div style="display:flex;gap:16px;flex-wrap:wrap;margin-bottom:28px;">
            <?php
            $statStyles = [
                'all' => ['#f0f7f2', 'var(--primary)', t('admin_stat_total_trips')],
                'pending' => ['#fefce8', '#d97706', t('admin_mod_pending')],
                'approved' => ['#f0fdf4', '#16a34a', t('admin_mod_approved')],
                'rejected' => ['#fef2f2', '#dc2626', t('admin_mod_rejected')],
                'closed' => ['#f3f4f6', '#6b7280', t('admin_mod_closed')],
            ];
            foreach ($statStyles as $key => [$bg, $clr, $label]): ?>
                <div
                    style="background:<?php echo $bg; ?>;color:<?php echo $clr; ?>;padding:10px 20px;border-radius:12px;font-weight:700;font-size:0.88rem;">
                    <?php echo $label; ?>: <?php echo $counts[$key]; ?>
                </div>
            <?php endforeach; ?>
        </div>

        <!-- Trip Cards Grid -->
        <?php if (!empty($trips)): ?>
            <div class="at-grid">
                <?php foreach ($trips as $trip):
                    $displayStatus = $trip['status_moderation'] ?? 'pending';
                    $pct = ($trip['max_participants'] > 0)
                        ? min(100, round($trip['current_participants'] / $trip['max_participants'] * 100))
                        : 0;
                    $imageUrl = !empty($trip['image']) ? $base . '/uploads/trips/' . $trip['image'] : null;
                    $catKey   = translateField($trip, 'category');
                    $catIcons = ['Cultural' => 'fa-landmark', 'Adventure' => 'fa-mountain', 'Historical' => 'fa-chess-rook', 'Nature' => 'fa-tree', 'Desert' => 'fa-sun', 'Entertainment' => 'fa-star'];
                    $catIcon = $catIcons[$catKey] ?? 'fa-route';
                    $statusLabels = ['pending' => t('admin_mod_pending'), 'approved' => t('admin_mod_approved'), 'rejected' => t('admin_mod_rejected'), 'closed' => t('admin_mod_closed')];
                    $statusIcons = ['pending' => 'fa-hourglass-half', 'approved' => 'fa-circle-check', 'rejected' => 'fa-circle-xmark', 'closed' => 'fa-lock'];
                    ?>
                    <div class="at-card">
                        <!-- Image -->
                        <div class="at-card__img">
                            <?php if ($imageUrl): ?>
                                <img src="<?php echo htmlspecialchars($imageUrl); ?>"
                                    alt="<?php echo htmlspecialchars(translateField($trip, 'title')); ?>" loading="lazy">
                            <?php else: ?>
                                <div class="at-card__img-placeholder">
                                    <i class="fas <?php echo $catIcon; ?>"></i>
                                </div>
                            <?php endif; ?>
                            <!-- Badges -->
                            <div class="at-card__badges">
                                <span class="at-badge at-badge--<?php echo $displayStatus; ?>">
                                    <i class="fas <?php echo $statusIcons[$displayStatus]; ?>"></i>
                                    <?php echo $statusLabels[$displayStatus]; ?>
                                </span>
                                <span class="at-badge at-badge--cat"><?php echo htmlspecialchars(translateField($trip, 'category')); ?></span>
                            </div>
                        </div>

                        <!-- Body -->
                        <div class="at-card__body">
                            <div class="at-card__title"><?php echo htmlspecialchars(translateField($trip, 'title')); ?></div>
                            <div class="at-card__meta">
                                <div class="at-card__meta-row"><i class="fas fa-map-marker-alt"></i>
                                    <?php echo htmlspecialchars(translateField($trip, 'location')); ?></div>
                                <?php if (!empty($trip['guide_name'])): ?>
                                    <div class="at-card__meta-row"><i class="fas fa-user-tie"></i>
                                        <?php echo htmlspecialchars($trip['guide_name']); ?></div>
                                <?php endif; ?>
                                <div class="at-card__meta-row">
                                    <i class="fas fa-users"></i>
                                    <?php echo $trip['current_participants']; ?> / <?php echo $trip['max_participants']; ?>
                                    participants
                                </div>
                                <div class="at-pbar">
                                    <div class="at-pbar__fill" style="width:<?php echo $pct; ?>%;"></div>
                                </div>
                                <div class="at-card__meta-row">
                                    <i class="fas fa-calendar-alt"></i>
                                    <?php echo date('d M Y', strtotime($trip['start_date'])); ?> →
                                    <?php echo date('d M Y', strtotime($trip['end_date'])); ?>
                                </div>
                            </div>
                        </div>

                        <!-- Action Buttons -->
                        <div class="at-card__footer">
                            <a href="<?php echo $base; ?>/trip-details.php?id=<?php echo $trip['id']; ?>"
                                class="at-btn at-btn--view" target="_blank">
                                <i class="fas fa-eye"></i> <?php echo t('admin_view'); ?>
                            </a>
                            <a href="<?php echo $base; ?>/admin/edit-trip.php?id=<?php echo $trip['id']; ?>"
                                class="at-btn at-btn--edit">
                                <i class="fas fa-sliders-h"></i> <?php echo t('admin_moderate'); ?>
                            </a>
                            <a href="<?php echo $base; ?>/admin/trip-participants.php?trip_id=<?php echo $trip['id']; ?>"
                                class="at-btn at-btn--users">
                                <i class="fas fa-users"></i> <?php echo t('admin_participants'); ?>
                            </a>
                            <?php if ($displayStatus !== 'approved'): ?>
                                <a href="?approve=<?php echo $trip['id']; ?>" class="at-btn at-btn--close"
                                    onclick="return confirm('Approve this trip?')">
                                    <i class="fas fa-check"></i> Approve
                                </a>
                            <?php endif; ?>
                            <?php if ($displayStatus !== 'rejected'): ?>
                                <a href="?reject=<?php echo $trip['id']; ?>" class="at-btn at-btn--delete"
                                    onclick="return confirm('Reject this trip?')">
                                    <i class="fas fa-times"></i> Reject
                                </a>
                            <?php endif; ?>
                            <a href="?delete=<?php echo $trip['id']; ?>" class="at-btn at-btn--delete"
                                onclick="return confirm('Delete this trip and all its participants? This cannot be undone.')">
                                <i class="fas fa-trash"></i> Delete
                            </a>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>

        <?php else: ?>
            <div class="empty-state">
                <i class="fas fa-route"></i>
                <p>No trips available for moderation yet.</p>
            </div>
        <?php endif; ?>

    </div>
</section>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>