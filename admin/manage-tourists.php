<?php
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../config/database.php';
requireRole('admin');

$pageTitle = 'Manage Tourists';

// Handle delete
if (isset($_GET['delete'])) {
    $id = intval($_GET['delete']);
    $stmt = $pdo->prepare("DELETE FROM tourist WHERE touristID = ?");
    $stmt->execute([$id]);
    setFlash('success', 'Tourist deleted successfully.');
    redirect(baseUrl() . '/admin/manage-tourists.php');
}

$tourists = $pdo->query("SELECT * FROM tourist ORDER BY touristID DESC")->fetchAll();

require_once __DIR__ . '/../includes/header.php';
?>

<div class="page-banner" style="background-image: url('https://images.unsplash.com/photo-1586724237569-f3d0c1dee8c6?w=1200');">
    <h1>Manage Tourists</h1>
</div>

<section class="section">
    <div class="container">
        <div class="d-flex justify-between align-center mb-30">
            <a href="<?php echo $base; ?>/admin/index.php" class="btn btn-outline btn-sm"><i class="fas fa-arrow-left"></i> Back to Dashboard</a>
            <span style="color:var(--text-light);"><?php echo count($tourists); ?> tourists total</span>
        </div>

        <div class="grid-3">
            <?php foreach ($tourists as $t): ?>
            <div class="user-card">
                <?php if ($t['touristPhoto']): ?>
                    <img src="<?php echo $base; ?>/uploads/profiles/<?php echo $t['touristPhoto']; ?>" alt="<?php echo htmlspecialchars($t['touristName']); ?>" class="user-card-avatar">
                <?php else: ?>
                    <div class="user-card-avatar img-placeholder" style="display:inline-flex;"><i class="fas fa-user"></i></div>
                <?php endif; ?>
                <h4><?php echo htmlspecialchars($t['touristName']); ?></h4>
                <p class="user-info"><i class="fas fa-globe"></i> <?php echo htmlspecialchars($t['Nationality'] ?? 'N/A'); ?></p>
                <p class="user-info"><i class="fas fa-envelope"></i> <?php echo htmlspecialchars($t['touristEmail']); ?></p>
                <div class="btn-group" style="justify-content:center; margin-top:12px;">
                    <a href="?delete=<?php echo $t['touristID']; ?>" class="btn btn-danger btn-sm" data-confirm="Are you sure you want to delete this tourist?"><i class="fas fa-trash"></i> Delete</a>
                </div>
            </div>
            <?php endforeach; ?>
        </div>

        <?php if (empty($tourists)): ?>
        <div class="empty-state">
            <i class="fas fa-users"></i>
            <p>No tourists registered yet.</p>
        </div>
        <?php endif; ?>
    </div>
</section>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
