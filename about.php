<?php
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/config/database.php';
$pageTitle = t('about_banner');
require_once __DIR__ . '/includes/header.php';
?>

<div class="page-banner" style="background-image: url('https://images.unsplash.com/photo-1586724237569-f3d0c1dee8c6?w=1200');">
    <h1><?php echo t('about_banner'); ?></h1>
</div>

<section class="section">
    <div class="container">
        <div style="max-width:800px; margin:0 auto;">
            <h2 class="section-title"><?php echo t('about_title'); ?></h2>
            <p class="section-subtitle"><?php echo t('about_subtitle'); ?></p>

            <div class="card" style="padding:30px; margin-bottom:30px;">
                <h3 style="color:var(--primary-dark); margin-bottom:15px;"><i class="fas fa-bullseye" style="color:var(--secondary);"></i> <?php echo t('about_mission_h'); ?></h3>
                <p style="line-height:1.8; color:var(--text-light);">
                    <?php echo t('about_mission_p'); ?>
                </p>
            </div>

            <div class="card" style="padding:30px; margin-bottom:30px;">
                <h3 style="color:var(--primary-dark); margin-bottom:15px;"><i class="fas fa-star" style="color:var(--secondary);"></i> <?php echo t('about_offer_h'); ?></h3>
                <ul style="line-height:2; color:var(--text-light); list-style:none;">
                    <li><i class="fas fa-check-circle" style="color:var(--primary); margin-<?php echo $isRtl ? 'left' : 'right'; ?>:10px;"></i> <?php echo t('about_offer_1'); ?></li>
                    <li><i class="fas fa-check-circle" style="color:var(--primary); margin-<?php echo $isRtl ? 'left' : 'right'; ?>:10px;"></i> <?php echo t('about_offer_2'); ?></li>
                    <li><i class="fas fa-check-circle" style="color:var(--primary); margin-<?php echo $isRtl ? 'left' : 'right'; ?>:10px;"></i> <?php echo t('about_offer_3'); ?></li>
                    <li><i class="fas fa-check-circle" style="color:var(--primary); margin-<?php echo $isRtl ? 'left' : 'right'; ?>:10px;"></i> <?php echo t('about_offer_4'); ?></li>
                    <li><i class="fas fa-check-circle" style="color:var(--primary); margin-<?php echo $isRtl ? 'left' : 'right'; ?>:10px;"></i> <?php echo t('about_offer_5'); ?></li>
                    <li><i class="fas fa-check-circle" style="color:var(--primary); margin-<?php echo $isRtl ? 'left' : 'right'; ?>:10px;"></i> <?php echo t('about_offer_6'); ?></li>
                </ul>
            </div>

            <div class="card" style="padding:30px;">
                <h3 style="color:var(--primary-dark); margin-bottom:15px;"><i class="fas fa-users" style="color:var(--secondary);"></i> <?php echo t('about_team_h'); ?></h3>
                <p style="line-height:1.8; color:var(--text-light);">
                    <?php echo t('about_team_p'); ?>
                </p>
            </div>
        </div>
    </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
