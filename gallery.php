<?php
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/config/database.php';

$pageTitle = t('gallery_banner');
$photos = $pdo->query("SELECT p.*, pl.placeTitle FROM photo p LEFT JOIN place pl ON p.placeID = pl.placeID ORDER BY p.photoID DESC")->fetchAll();

require_once __DIR__ . '/includes/header.php';
?>

<div class="page-banner" style="background-image: url('https://images.unsplash.com/photo-1578895101408-1a36b834405b?w=1200');">
    <h1><?php echo t('gallery_banner'); ?></h1>
</div>

<section class="section">
    <div class="container">
        <h2 class="section-title"><?php echo t('gallery_title'); ?></h2>
        <p class="section-subtitle"><?php echo t('gallery_subtitle'); ?></p>

        <div class="gallery-grid">
            <?php foreach ($photos as $photo): ?>
            <div class="gallery-item">
                <img src="<?php echo $base; ?>/uploads/photos/<?php echo $photo['photoFile']; ?>" alt="<?php echo htmlspecialchars($photo['photoDesc'] ?? t('gallery_banner')); ?>">
                <div class="gallery-overlay">
                    <strong><?php echo htmlspecialchars($photo['placeTitle'] ?? t('site_tagline')); ?></strong>
                    <?php if ($photo['photoDesc']): ?>
                        <p style="font-size:0.85rem;margin-top:4px;"><?php echo htmlspecialchars($photo['photoDesc']); ?></p>
                    <?php
    endif; ?>
                </div>
            </div>
            <?php
endforeach; ?>
        </div>

        <?php if (empty($photos)): ?>
        <div class="empty-state">
            <i class="fas fa-images"></i>
            <p><?php echo t('gallery_empty'); ?></p>
        </div>
        <?php
endif; ?>
    </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
