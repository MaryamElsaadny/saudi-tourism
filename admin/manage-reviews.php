<?php
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/translations.php';
require_once __DIR__ . '/../config/database.php';
requireRole('admin');

$pageTitle = t('admin_manage_reviews');

// Handle delete
if (isset($_GET['delete'])) {
    $id = intval($_GET['delete']);
    $stmt = $pdo->prepare("DELETE FROM tourguidereview WHERE reviewID = ?");
    $stmt->execute([$id]);
    setFlash('success', 'Review deleted successfully.');
    redirect(baseUrl() . '/admin/manage-reviews.php');
}

$reviews = $pdo->query("SELECT r.*, t.touristName, g.tourName FROM tourguidereview r LEFT JOIN tourist t ON r.touristID = t.touristID LEFT JOIN tourguide g ON r.tourID = g.tourID ORDER BY r.reviewDate DESC")->fetchAll();

require_once __DIR__ . '/../includes/header.php';
?>

<div class="page-banner" style="background-image: url('<?php echo photoUrl("مانج الكومنتات.png"); ?>');">
    <h1><?php echo t('admin_manage_reviews'); ?></h1>
</div>

<section class="section">
    <div class="container">
        <div class="mb-30">
            <a href="<?php echo $base; ?>/admin/index.php" class="btn btn-outline btn-sm"><i class="fas fa-arrow-left"></i> <?php echo t('admin_back_dashboard'); ?></a>
        </div>

        <?php if (!empty($reviews)): ?>
        <?php foreach ($reviews as $r): ?>
        <div class="card" style="padding:20px; margin-bottom:15px;">
            <div class="d-flex justify-between align-center">
                <div>
                    <p style="font-weight:600;"><i class="fas fa-user" style="color:var(--primary);"></i> <?php echo htmlspecialchars($r['touristName'] ?? 'Unknown'); ?> → <i class="fas fa-user-tie" style="color:var(--secondary);"></i> <?php echo htmlspecialchars($r['tourName'] ?? 'Unknown'); ?></p>
                    <p style="color:var(--text-light); font-size:0.9rem; margin-top:8px;"><?php echo htmlspecialchars($r['reviewBody'] ?? ''); ?></p>
                    <p style="font-size:0.82rem; color:var(--text-light); margin-top:5px;"><i class="fas fa-calendar"></i> <?php echo $r['reviewDate'] ? formatDate($r['reviewDate']) : t('na'); ?></p>
                </div>
                <a href="?delete=<?php echo $r['reviewID']; ?>" class="btn btn-danger btn-sm" data-confirm="<?php echo htmlspecialchars(t('admin_confirm_delete_review')); ?>"><i class="fas fa-trash"></i> <?php echo t('admin_delete'); ?></a>
            </div>
        </div>
        <?php endforeach; ?>
        <?php else: ?>
        <div class="empty-state">
            <i class="fas fa-comment-slash"></i>
            <p><?php echo t('admin_no_reviews'); ?></p>
        </div>
        <?php endif; ?>
    </div>
</section>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
