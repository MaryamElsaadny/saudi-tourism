<?php
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../config/database.php';
requireRole('admin');

$pageTitle = 'Manage Tour Guides';

// Handle delete
if (isset($_GET['delete'])) {
    $id = intval($_GET['delete']);
    $stmt = $pdo->prepare("DELETE FROM tourguide WHERE tourID = ?");
    $stmt->execute([$id]);
    setFlash('success', 'Tour guide deleted successfully.');
    redirect(baseUrl() . '/admin/manage-guides.php');
}

$guides = $pdo->query("SELECT * FROM tourguide ORDER BY tourID DESC")->fetchAll();

require_once __DIR__ . '/../includes/header.php';
?>

<div class="page-banner" style="background-image: url('https://images.unsplash.com/photo-1586724237569-f3d0c1dee8c6?w=1200');">
    <h1>Manage Tour Guides</h1>
</div>

<section class="section">
    <div class="container">
        <div class="d-flex justify-between align-center mb-30">
            <a href="<?php echo $base; ?>/admin/index.php" class="btn btn-outline btn-sm"><i class="fas fa-arrow-left"></i> Back to Dashboard</a>
            <span style="color:var(--text-light);"><?php echo count($guides); ?> guides total</span>
        </div>

        <div class="grid-3">
            <?php foreach ($guides as $g): ?>
            <div class="user-card">
                <?php if ($g['tourPhoto']): ?>
                    <img src="<?php echo $base; ?>/uploads/profiles/<?php echo $g['tourPhoto']; ?>" alt="<?php echo htmlspecialchars($g['tourName']); ?>" class="user-card-avatar">
                <?php else: ?>
                    <div class="user-card-avatar img-placeholder" style="display:inline-flex;"><i class="fas fa-user-tie"></i></div>
                <?php endif; ?>
                <h4><?php echo htmlspecialchars($g['tourName']); ?></h4>
                <p class="user-info"><i class="fas fa-globe"></i> <?php echo htmlspecialchars($g['Nationality'] ?? 'N/A'); ?></p>
                <p class="user-languages"><i class="fas fa-language"></i> <?php echo htmlspecialchars($g['tourLanguages']); ?></p>
                <p class="user-info"><i class="fas fa-star"></i> <?php echo htmlspecialchars($g['experYears']); ?> years experience</p>
                <div style="margin:8px 0;">
                    <span class="badge <?php echo $g['tourState'] === 'active' ? 'badge-success' : 'badge-warning'; ?>"><?php echo $g['tourState']; ?></span>
                </div>
                <div class="btn-group" style="justify-content:center; margin-top:12px;">
                    <a href="?delete=<?php echo $g['tourID']; ?>" class="btn btn-danger btn-sm" data-confirm="Are you sure you want to delete this tour guide?"><i class="fas fa-trash"></i> Delete</a>
                </div>
            </div>
            <?php endforeach; ?>
        </div>

        <?php if (empty($guides)): ?>
        <div class="empty-state">
            <i class="fas fa-user-tie"></i>
            <p>No tour guides registered yet.</p>
        </div>
        <?php endif; ?>
    </div>
</section>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
