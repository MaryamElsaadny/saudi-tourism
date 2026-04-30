<?php
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../config/database.php';
requireRole('admin');

$pageTitle = 'Manage Events';

// Handle delete
if (isset($_GET['delete'])) {
    $id = intval($_GET['delete']);
    $stmt = $pdo->prepare("DELETE FROM event WHERE eventID = ?");
    $stmt->execute([$id]);
    setFlash('success', 'Event deleted successfully.');
    redirect(baseUrl() . '/admin/manage-events.php');
}

$events = $pdo->query("SELECT * FROM event ORDER BY startDate DESC")->fetchAll();

require_once __DIR__ . '/../includes/header.php';
?>

<div class="page-banner" style="background-image: url('https://images.unsplash.com/photo-1609599006353-e629aaabfeae?w=1200');">
    <h1>Manage Events</h1>
</div>

<section class="section">
    <div class="container">
        <div class="d-flex justify-between align-center mb-30">
            <a href="<?php echo $base; ?>/admin/index.php" class="btn btn-outline btn-sm"><i class="fas fa-arrow-left"></i> Back to Dashboard</a>
            <a href="<?php echo $base; ?>/admin/add-event.php" class="btn btn-primary btn-sm"><i class="fas fa-plus"></i> Add Event</a>
        </div>

        <div class="grid-3">
            <?php foreach ($events as $event): ?>
            <div class="card">
                <?php if ($event['eventImage']): ?>
                    <img src="<?php echo $base; ?>/uploads/places/<?php echo $event['eventImage']; ?>" alt="<?php echo htmlspecialchars($event['eventTitle']); ?>" class="card-img">
                <?php
    else: ?>
                    <div class="card-img img-placeholder"><i class="fas fa-calendar-alt"></i></div>
                <?php
    endif; ?>
                <div class="card-body">
                    <h3 class="card-title"><?php echo htmlspecialchars($event['eventTitle']); ?></h3>
                    <div class="card-meta">
                        <span><i class="fas fa-map-marker-alt"></i> <?php echo htmlspecialchars($event['eventLocation']); ?></span>
                        <span><i class="fas fa-tag"></i>
                            <?php
    $re = trim($event['ticketPrice'] ?? '');
    $ef = (strtolower($re) === 'free' || $re === '0' || $re === '');
?>
                            <span class="price" data-price="<?php echo $ef ? 'Free' : htmlspecialchars($re); ?>"><?php echo $ef ? 'Free' : htmlspecialchars($re); ?></span>
                        </span>
                    </div>
                    <div class="card-meta">
                        <span><i class="fas fa-calendar"></i> <?php echo formatDate($event['startDate']); ?> - <?php echo formatDate($event['endDate']); ?></span>
                    </div>
                </div>
                <div class="card-footer">
                    <a href="<?php echo $base; ?>/admin/add-event.php?edit=<?php echo $event['eventID']; ?>" class="btn btn-outline btn-sm"><i class="fas fa-edit"></i> Update</a>
                    <a href="?delete=<?php echo $event['eventID']; ?>" class="btn btn-danger btn-sm" data-confirm="Delete this event?"><i class="fas fa-trash"></i> Delete</a>
                </div>
            </div>
            <?php
endforeach; ?>
        </div>

        <?php if (empty($events)): ?>
        <div class="empty-state">
            <i class="fas fa-calendar-alt"></i>
            <p>No events yet. <a href="<?php echo $base; ?>/admin/add-event.php">Add one now</a>.</p>
        </div>
        <?php
endif; ?>
    </div>
</section>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
