<?php
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/config/database.php';

$pageTitle = t('events_banner');
$events = $pdo->query("SELECT * FROM event ORDER BY startDate ASC")->fetchAll();

require_once __DIR__ . '/includes/header.php';
?>

<div class="page-banner" style="background-image: url('https://images.unsplash.com/photo-1609599006353-e629aaabfeae?w=1200');">
    <h1><?php echo t('events_banner'); ?></h1>
</div>

<section class="section">
    <div class="container">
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
                    <p class="card-text"><?php echo htmlspecialchars($event['eventDesc'] ?? ''); ?></p>
                    <div style="margin-top:8px;">
                        <span style="font-size:0.82rem;color:var(--text-light);"><i class="fas fa-clock"></i> <?php echo htmlspecialchars($event['openingHours'] ?? t('na')); ?></span>
                    </div>
                </div>
            </div>
            <?php
endforeach; ?>
        </div>

        <?php if (empty($events)): ?>
        <div class="empty-state">
            <i class="fas fa-calendar-alt"></i>
            <p><?php echo t('events_empty'); ?></p>
        </div>
        <?php
endif; ?>
    </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
