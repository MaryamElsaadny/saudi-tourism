<?php
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/config/database.php';
$pageTitle = t('contact_banner');
require_once __DIR__ . '/includes/header.php';
?>

<div class="page-banner" style="background-image: url('https://images.unsplash.com/photo-1609599006353-e629aaabfeae?w=1200');">
    <h1><?php echo t('contact_banner'); ?></h1>
</div>

<section class="form-section">
    <div class="container">
        <div class="grid-2" style="align-items:start;">
            <div class="form-container" style="max-width:100%;">
                <h3 style="color:var(--primary-dark); margin-bottom:20px;"><?php echo t('contact_send_h'); ?></h3>
                <form method="POST" action="" data-validate>
                    <div class="form-group">
                        <label for="name"><i class="fas fa-user"></i> <?php echo t('contact_name_lbl'); ?></label>
                        <input type="text" id="name" name="name" class="form-control" placeholder="<?php echo t('contact_name_ph'); ?>" required>
                    </div>
                    <div class="form-group">
                        <label for="email"><i class="fas fa-envelope"></i> <?php echo t('contact_email_lbl'); ?></label>
                        <input type="email" id="email" name="email" class="form-control" placeholder="<?php echo t('contact_email_ph'); ?>" required>
                    </div>
                    <div class="form-group">
                        <label for="subject"><i class="fas fa-tag"></i> <?php echo t('contact_subject_lbl'); ?></label>
                        <input type="text" id="subject" name="subject" class="form-control" placeholder="<?php echo t('contact_subject_ph'); ?>">
                    </div>
                    <div class="form-group">
                        <label for="message"><i class="fas fa-comment"></i> <?php echo t('contact_msg_lbl'); ?></label>
                        <textarea id="message" name="message" class="form-control" placeholder="<?php echo t('contact_msg_ph'); ?>" required></textarea>
                    </div>
                    <button type="submit" class="btn btn-primary btn-block"><?php echo t('contact_submit'); ?></button>
                </form>
            </div>

            <div>
                <div class="card" style="padding:30px; margin-bottom:20px;">
                    <h3 style="color:var(--primary-dark); margin-bottom:20px;"><?php echo t('contact_info_h'); ?></h3>
                    <div style="margin-bottom:20px;">
                        <p style="display:flex; align-items:center; gap:12px; margin-bottom:15px;">
                            <span style="width:40px;height:40px;border-radius:50%;background:var(--bg-light);display:flex;align-items:center;justify-content:center;color:var(--primary);"><i class="fas fa-map-marker-alt"></i></span>
                            <span><?php echo t('contact_address'); ?></span>
                        </p>
                        <p style="display:flex; align-items:center; gap:12px; margin-bottom:15px;">
                            <span style="width:40px;height:40px;border-radius:50%;background:var(--bg-light);display:flex;align-items:center;justify-content:center;color:var(--primary);"><i class="fas fa-phone"></i></span>
                            <span><?php echo t('contact_phone'); ?></span>
                        </p>
                        <p style="display:flex; align-items:center; gap:12px; margin-bottom:15px;">
                            <span style="width:40px;height:40px;border-radius:50%;background:var(--bg-light);display:flex;align-items:center;justify-content:center;color:var(--primary);"><i class="fas fa-envelope"></i></span>
                            <span><?php echo t('contact_email'); ?></span>
                        </p>
                    </div>
                </div>

                <div class="card" style="padding:30px;">
                    <h3 style="color:var(--primary-dark); margin-bottom:15px;"><?php echo t('contact_follow_h'); ?></h3>
                    <div style="display:flex; gap:15px;">
                        <a href="#" style="width:40px;height:40px;border-radius:50%;background:var(--primary);display:flex;align-items:center;justify-content:center;color:white;font-size:1.1rem;"><i class="fab fa-twitter"></i></a>
                        <a href="#" style="width:40px;height:40px;border-radius:50%;background:var(--primary);display:flex;align-items:center;justify-content:center;color:white;font-size:1.1rem;"><i class="fab fa-instagram"></i></a>
                        <a href="#" style="width:40px;height:40px;border-radius:50%;background:var(--primary);display:flex;align-items:center;justify-content:center;color:white;font-size:1.1rem;"><i class="fab fa-facebook-f"></i></a>
                        <a href="#" style="width:40px;height:40px;border-radius:50%;background:var(--primary);display:flex;align-items:center;justify-content:center;color:white;font-size:1.1rem;"><i class="fab fa-youtube"></i></a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
