<?php
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../config/database.php';

$pageTitle = t('reset_banner');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCSRF()) {
        redirect(baseUrl() . '/auth/reset-password.php');
    }

    $step = getPost('step');

    if ($step === '1') {
        $email = getPost('email');
        // Check if email exists in tourist or tourguide
        $stmt = $pdo->prepare("SELECT touristID, 'tourist' as role FROM tourist WHERE touristEmail = ? UNION SELECT tourID, 'guide' as role FROM tourguide WHERE tourEmail = ?");
        $stmt->execute([$email, $email]);
        $user = $stmt->fetch();

        if ($user) {
            $_SESSION['reset_email'] = $email;
            $_SESSION['reset_role'] = $user['role'];
            $_SESSION['reset_step'] = 2;
        }
        else {
            setFlash('error', 'Email not found.');
        }
        redirect(baseUrl() . '/auth/reset-password.php');
    }

    if ($step === '2') {
        $newPass = $_POST['new_password'] ?? '';
        $confirmPass = $_POST['confirm_password'] ?? '';

        if ($newPass !== $confirmPass) {
            setFlash('error', 'Passwords do not match.');
            redirect(baseUrl() . '/auth/reset-password.php');
        }

        if (strlen($newPass) < 6) {
            setFlash('error', 'Password must be at least 6 characters.');
            redirect(baseUrl() . '/auth/reset-password.php');
        }

        $hashed = password_hash($newPass, PASSWORD_DEFAULT);
        $email = $_SESSION['reset_email'];
        $role = $_SESSION['reset_role'];

        if ($role === 'tourist') {
            $stmt = $pdo->prepare("UPDATE tourist SET touristPass = ? WHERE touristEmail = ?");
        }
        else {
            $stmt = $pdo->prepare("UPDATE tourguide SET tourPass = ? WHERE tourEmail = ?");
        }
        $stmt->execute([$hashed, $email]);

        unset($_SESSION['reset_email'], $_SESSION['reset_role'], $_SESSION['reset_step']);
        setFlash('success', 'Password reset successfully! Please login.');
        redirect(baseUrl() . '/auth/login.php');
    }
}

$step = $_SESSION['reset_step'] ?? 1;

require_once __DIR__ . '/../includes/header.php';
?>

<div class="page-banner" style="background-image: url('https://images.unsplash.com/photo-1586724237569-f3d0c1dee8c6?w=1200');">
    <h1><?php echo t('reset_banner'); ?></h1>
</div>

<section class="form-section">
    <div class="form-container">
        <?php if ($step == 1): ?>
            <h2 class="section-title" style="margin-bottom: 5px;"><?php echo t('reset_title_step1'); ?></h2>
            <p class="section-subtitle"><?php echo t('reset_subtitle_step1'); ?></p>

            <form method="POST" action="" data-validate>
                <?php echo csrfField(); ?>
                <input type="hidden" name="step" value="1">

                <div class="form-group">
                    <label for="email"><i class="fas fa-envelope"></i> <?php echo t('reset_email_lbl'); ?></label>
                    <input type="email" id="email" name="email" class="form-control" placeholder="<?php echo t('reset_email_ph'); ?>" required>
                </div>

                <div class="form-group">
                    <button type="submit" class="btn btn-primary btn-block"><?php echo t('reset_btn_continue'); ?></button>
                </div>
            </form>

        <?php
else: ?>
            <h2 class="section-title" style="margin-bottom: 5px;"><?php echo t('reset_title_step2'); ?></h2>
            <p class="section-subtitle"><?php echo t('reset_subtitle_step2'); ?> <?php echo htmlspecialchars($_SESSION['reset_email'] ?? ''); ?></p>

            <form method="POST" action="" data-validate>
                <?php echo csrfField(); ?>
                <input type="hidden" name="step" value="2">

                <div class="form-group">
                    <label for="new_password"><i class="fas fa-lock"></i> <?php echo t('reset_newpass_lbl'); ?></label>
                    <input type="password" id="new_password" name="new_password" class="form-control" placeholder="<?php echo t('reset_newpass_ph'); ?>" required minlength="6">
                </div>

                <div class="form-group">
                    <label for="confirm_password"><i class="fas fa-lock"></i> <?php echo t('reset_confirm_lbl'); ?></label>
                    <input type="password" id="confirm_password" name="confirm_password" class="form-control" placeholder="<?php echo t('reset_confirm_ph'); ?>" required minlength="6">
                </div>

                <div class="form-group">
                    <button type="submit" class="btn btn-primary btn-block"><?php echo t('reset_btn_reset'); ?></button>
                </div>
            </form>
        <?php
endif; ?>

        <div class="text-center" style="margin-top: 15px;">
            <a href="<?php echo $base; ?>/auth/login.php" style="color: var(--text-light);">
                <i class="fas fa-arrow-<?php echo $isRtl ? 'right' : 'left'; ?>"></i> <?php echo t('reset_back_login'); ?>
            </a>
        </div>
    </div>
</section>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
