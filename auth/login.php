<?php
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../config/database.php';

// Redirect if already logged in
if (isLoggedIn()) {
    $role = getUserRole();
    if ($role === 'admin')
        redirect(baseUrl() . '/admin/index.php');
    elseif ($role === 'tourist')
        redirect(baseUrl() . '/tourist/index.php');
    elseif ($role === 'guide')
        redirect(baseUrl() . '/guide/index.php');
}

$pageTitle = t('login_banner');

// Handle login form
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCSRF()) {
        redirect(baseUrl() . '/auth/login.php');
    }

    $email = getPost('email');
    $password = $_POST['password'] ?? '';

    if (empty($email) || empty($password)) {
        setFlash('error', 'Please fill in all fields.');
        redirect(baseUrl() . '/auth/login.php');
    }

    // Check admin
    $stmt = $pdo->prepare("SELECT * FROM admin WHERE adminEmail = ?");
    $stmt->execute([$email]);
    $admin = $stmt->fetch();

    if ($admin && password_verify($password, $admin['adminPass'])) {
        $_SESSION['user_id'] = $admin['adminID'];
        $_SESSION['user_role'] = 'admin';
        $_SESSION['user_name'] = $admin['adminName'];
        setFlash('success', 'Welcome back, ' . $admin['adminName'] . '!');
        redirect(baseUrl() . '/admin/index.php');
    }

    // Check tourist
    $stmt = $pdo->prepare("SELECT * FROM tourist WHERE touristEmail = ?");
    $stmt->execute([$email]);
    $tourist = $stmt->fetch();

    if ($tourist && password_verify($password, $tourist['touristPass'])) {
        $_SESSION['user_id'] = $tourist['touristID'];
        $_SESSION['user_role'] = 'tourist';
        $_SESSION['user_name'] = $tourist['touristName'];
        $_SESSION['user_photo'] = $tourist['touristPhoto'];
        setFlash('success', 'Welcome back, ' . $tourist['touristName'] . '!');
        redirect(baseUrl() . '/tourist/index.php');
    }

    // Check tour guide
    $stmt = $pdo->prepare("SELECT * FROM tourguide WHERE tourEmail = ?");
    $stmt->execute([$email]);
    $guide = $stmt->fetch();

    if ($guide && password_verify($password, $guide['tourPass'])) {
        $_SESSION['user_id'] = $guide['tourID'];
        $_SESSION['user_role'] = 'guide';
        $_SESSION['user_name'] = $guide['tourName'];
        $_SESSION['user_photo'] = $guide['tourPhoto'];
        setFlash('success', 'Welcome back, ' . $guide['tourName'] . '!');
        redirect(baseUrl() . '/guide/index.php');
    }

    setFlash('error', 'Invalid email or password.');
    redirect(baseUrl() . '/auth/login.php');
}

require_once __DIR__ . '/../includes/header.php';
?>

<div class="page-banner" style="background-image: url('https://images.unsplash.com/photo-1586724237569-f3d0c1dee8c6?w=1200');">
    <h1><?php echo t('login_banner'); ?></h1>
</div>

<section class="form-section">
    <div class="form-container">
        <h2 class="section-title" style="margin-bottom: 5px;"><?php echo t('login_title'); ?></h2>
        <p class="section-subtitle"><?php echo t('login_subtitle'); ?></p>

        <form method="POST" action="" data-validate>
            <?php echo csrfField(); ?>

            <div class="form-group">
                <label for="email"><i class="fas fa-envelope"></i> <?php echo t('login_email_lbl'); ?></label>
                <input type="email" id="email" name="email" class="form-control" placeholder="<?php echo t('login_email_ph'); ?>" required>
            </div>

            <div class="form-group">
                <label for="password"><i class="fas fa-lock"></i> <?php echo t('login_pass_lbl'); ?></label>
                <input type="password" id="password" name="password" class="form-control" placeholder="<?php echo t('login_pass_ph'); ?>" required>
            </div>

            <div class="form-group">
                <button type="submit" class="btn btn-primary btn-block"><?php echo t('login_btn'); ?></button>
            </div>

            <div class="text-center" style="margin-top: 15px;">
                <a href="<?php echo $base; ?>/auth/reset-password.php" style="color: var(--text-light); font-size: 0.9rem;"><?php echo t('login_forgot'); ?></a>
            </div>
            <div class="text-center" style="margin-top: 10px;">
                <span style="color: var(--text-light); font-size: 0.9rem;"><?php echo t('login_no_account'); ?></span>
                <a href="<?php echo $base; ?>/auth/signup.php" style="font-weight: 600;"><?php echo t('login_signup_link'); ?></a>
            </div>
        </form>
    </div>
</section>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
