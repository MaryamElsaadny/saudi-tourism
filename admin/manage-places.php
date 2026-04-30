<?php
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../config/database.php';
requireRole('admin');

$pageTitle = 'Manage Places';

// Handle delete
if (isset($_GET['delete'])) {
    $id = intval($_GET['delete']);
    $stmt = $pdo->prepare("DELETE FROM place WHERE placeID = ?");
    $stmt->execute([$id]);
    setFlash('success', 'Place deleted successfully.');
    redirect(baseUrl() . '/admin/manage-places.php');
}

$places = $pdo->query("SELECT * FROM place ORDER BY placeID DESC")->fetchAll();

require_once __DIR__ . '/../includes/header.php';
?>

<div class="page-banner" style="background-image: url('https://images.unsplash.com/photo-1578895101408-1a36b834405b?w=1200');">
    <h1>Manage Tourism Places</h1>
</div>

<section class="section">
    <div class="container">
        <div class="d-flex justify-between align-center mb-30">
            <a href="<?php echo $base; ?>/admin/index.php" class="btn btn-outline btn-sm"><i class="fas fa-arrow-left"></i> Back to Dashboard</a>
            <a href="<?php echo $base; ?>/admin/add-place.php" class="btn btn-primary btn-sm"><i class="fas fa-plus"></i> Add Place</a>
        </div>

        <div class="grid-3">
            <?php foreach ($places as $place): ?>
            <div class="card">
                <?php if ($place['placeImage']): ?>
                    <img src="<?php echo $base; ?>/uploads/places/<?php echo $place['placeImage']; ?>" alt="<?php echo htmlspecialchars($place['placeTitle']); ?>" class="card-img">
                <?php
    else: ?>
                    <div class="card-img img-placeholder"><i class="fas fa-map-marker-alt"></i></div>
                <?php
    endif; ?>
                <div class="card-body">
                    <h3 class="card-title"><?php echo htmlspecialchars($place['placeTitle']); ?></h3>
                    <div class="card-meta">
                        <span><i class="fas fa-map-marker-alt"></i> <?php echo htmlspecialchars($place['placeLocation']); ?></span>
                        <span><i class="fas fa-tag"></i>
                            <?php
    $rawPrice = trim($place['ticketPrice'] ?? '');
    $isFree = (strtolower($rawPrice) === 'free' || $rawPrice === '0' || $rawPrice === '');
    if ($isFree): ?>
                                <span class="price" data-price="Free">Free</span>
                            <?php
    else: ?>
                                <span class="price" data-price="<?php echo htmlspecialchars($rawPrice); ?>"><?php echo htmlspecialchars($rawPrice); ?></span>
                            <?php
    endif; ?>
                        </span>
                    </div>
                </div>
                <div class="card-footer">
                    <span class="badge badge-info"><?php echo htmlspecialchars($place['placeCategory']); ?></span>
                    <div class="btn-group">
                        <a href="<?php echo $base; ?>/admin/add-place.php?edit=<?php echo $place['placeID']; ?>" class="btn btn-outline btn-sm"><i class="fas fa-edit"></i> Update</a>
                        <a href="?delete=<?php echo $place['placeID']; ?>" class="btn btn-danger btn-sm" data-confirm="Delete this place?"><i class="fas fa-trash"></i> Delete</a>
                    </div>
                </div>
            </div>
            <?php
endforeach; ?>
        </div>

        <?php if (empty($places)): ?>
        <div class="empty-state">
            <i class="fas fa-map-marked-alt"></i>
            <p>No places added yet. <a href="<?php echo $base; ?>/admin/add-place.php">Add one now</a>.</p>
        </div>
        <?php
endif; ?>
    </div>
</section>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
