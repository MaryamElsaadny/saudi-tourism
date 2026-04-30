<?php
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../config/database.php';
requireRole('tourist');

$pageTitle = 'Manage Preferences';
$touristID = getUserId();

// Handle delete
if (isset($_GET['delete'])) {
    $stmt = $pdo->prepare("DELETE FROM preferences WHERE prefID = ? AND touristID = ?");
    $stmt->execute([intval($_GET['delete']), $touristID]);
    setFlash('success', 'Preference deleted.');
    redirect(baseUrl() . '/tourist/preferences.php');
}

$prefs = $pdo->prepare("SELECT * FROM preferences WHERE touristID = ? ORDER BY prefID DESC");
$prefs->execute([$touristID]);
$prefs = $prefs->fetchAll();

require_once __DIR__ . '/../includes/header.php';
?>

<div class="page-banner" style="background-image: url('https://images.unsplash.com/photo-1578895101408-1a36b834405b?w=1200');">
    <h1>Manage Preferences</h1>
</div>

<section class="section">
    <div class="container">
        <div class="d-flex justify-between align-center mb-30">
            <a href="<?php echo $base; ?>/tourist/index.php" class="btn btn-outline btn-sm"><i class="fas fa-arrow-left"></i> Dashboard</a>
            <a href="<?php echo $base; ?>/tourist/add-preference.php" class="btn btn-primary btn-sm"><i class="fas fa-plus"></i> Add Preference</a>
        </div>

        <div class="grid-3">
            <?php foreach ($prefs as $pref): ?>
            <div class="card">
                <div class="card-body">
                    <h3 class="card-title"><i class="fas fa-heart" style="color:var(--secondary);"></i> Preference #<?php echo $pref['prefID']; ?></h3>
                    <div style="margin-top:12px;">
                        <p style="font-size:0.9rem;margin-bottom:6px;"><strong>Category:</strong> <?php echo htmlspecialchars($pref['PrefCategory'] ?? '-'); ?></p>
                        <p style="font-size:0.9rem;margin-bottom:6px;"><strong>City:</strong> <?php echo htmlspecialchars($pref['PrefCity'] ?? '-'); ?></p>
                        <p style="font-size:0.9rem;margin-bottom:6px;"><strong>Activity:</strong> <?php echo htmlspecialchars($pref['PrefActivity'] ?? '-'); ?></p>
                        <p style="font-size:0.9rem;margin-bottom:6px;"><strong>Budget:</strong> <?php echo htmlspecialchars($pref['PrefBudgetLimit'] ?? '-'); ?></p>
                        <p style="font-size:0.9rem;margin-bottom:6px;"><strong>Transport:</strong> <?php echo htmlspecialchars($pref['PrefTransport'] ?? 'Taxi'); ?></p>
                        <p style="font-size:0.9rem;"><strong>Food:</strong> <?php echo htmlspecialchars($pref['PrefFood'] ?? 'Local'); ?></p>
                    </div>
                </div>
                <div class="card-footer">
                    <a href="?delete=<?php echo $pref['prefID']; ?>" class="btn btn-danger btn-sm" data-confirm="Delete this preference?"><i class="fas fa-trash"></i> Delete</a>
                </div>
            </div>
            <?php endforeach; ?>
        </div>

        <?php if (empty($prefs)): ?>
        <div class="empty-state">
            <i class="fas fa-sliders-h"></i>
            <p>No preferences set. <a href="<?php echo $base; ?>/tourist/add-preference.php">Add your preferences</a> for better recommendations.</p>
        </div>
        <?php endif; ?>
    </div>
</section>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
