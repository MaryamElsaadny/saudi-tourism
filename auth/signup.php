<?php
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../config/database.php';

if (isLoggedIn()) {
    redirect(baseUrl() . '/index.php');
}

$pageTitle = t('signup_banner');

// Handle signup form
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCSRF()) {
        redirect(baseUrl() . '/auth/signup.php');
    }

    $role = getPost('role');
    $name = getPost('name');
    $email = getPost('email');
    $phone = getPost('phone');
    $password = $_POST['password'] ?? '';
    $nationality = getPost('nationality');
    $gender = getPost('gender');

    // Validate
    if (empty($name) || empty($email) || empty($password)) {
        setFlash('error', 'Please fill in all required fields.');
        redirect(baseUrl() . '/auth/signup.php');
    }

    $hashedPass = password_hash($password, PASSWORD_DEFAULT);
    $uploadDir = __DIR__ . '/../uploads/profiles';

    if ($role === 'guide') {
        // Check duplicate email
        $stmt = $pdo->prepare("SELECT tourID FROM tourguide WHERE tourEmail = ?");
        $stmt->execute([$email]);
        if ($stmt->fetch()) {
            setFlash('error', 'Email already registered.');
            redirect(baseUrl() . '/auth/signup.php');
        }

        $experYears = getPost('experYears', '1');
        $languages = getPost('languages', 'English');
        $photo = uploadFile('photo', $uploadDir);

        $stmt = $pdo->prepare("INSERT INTO tourguide (tourName, tourEmail, tourPhone, tourPass, Nationality, Gender, experYears, tourPhoto, tourLanguages) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
        $stmt->execute([$name, $email, $phone, $hashedPass, $nationality, $gender, $experYears, $photo, $languages]);

        $_SESSION['user_id'] = $pdo->lastInsertId();
        $_SESSION['user_role'] = 'guide';
        $_SESSION['user_name'] = $name;
        $_SESSION['user_photo'] = $photo;

        setFlash('success', 'Account created successfully! Welcome, ' . $name . '!');
        redirect(baseUrl() . '/guide/index.php');

    }
    else {
        // Tourist registration
        $stmt = $pdo->prepare("SELECT touristID FROM tourist WHERE touristEmail = ?");
        $stmt->execute([$email]);
        if ($stmt->fetch()) {
            setFlash('error', 'Email already registered.');
            redirect(baseUrl() . '/auth/signup.php');
        }

        $dob = getPost('dob');
        $photo = uploadFile('photo', $uploadDir);

        $stmt = $pdo->prepare("INSERT INTO tourist (touristName, touristEmail, touristPhone, touristPass, Nationality, Gender, touristDOB, touristPhoto) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
        $stmt->execute([$name, $email, $phone, $hashedPass, $nationality, $gender, $dob ?: null, $photo]);

        $_SESSION['user_id'] = $pdo->lastInsertId();
        $_SESSION['user_role'] = 'tourist';
        $_SESSION['user_name'] = $name;
        $_SESSION['user_photo'] = $photo;

        setFlash('success', 'Account created successfully! Welcome, ' . $name . '!');
        redirect(baseUrl() . '/tourist/index.php');
    }
}

require_once __DIR__ . '/../includes/header.php';
?>

<div class="page-banner" style="background-image: url('https://images.unsplash.com/photo-1586724237569-f3d0c1dee8c6?w=1200');">
    <h1><?php echo t('signup_banner'); ?></h1>
</div>

<section class="form-section">
    <div class="form-container wide">
        <h2 class="section-title" style="margin-bottom: 5px;"><?php echo t('signup_title'); ?></h2>
        <p class="section-subtitle"><?php echo t('signup_subtitle'); ?></p>

        <!-- Tabs -->
        <div class="form-tabs">
            <button class="form-tab active" data-tab="tourist-form"><?php echo t('signup_tab_tourist'); ?></button>
            <button class="form-tab" data-tab="guide-form"><?php echo t('signup_tab_guide'); ?></button>
        </div>

        <!-- Tourist Registration -->
        <div class="tab-content active" id="tourist-form">
            <form method="POST" action="" enctype="multipart/form-data" data-validate>
                <?php echo csrfField(); ?>
                <input type="hidden" name="role" value="tourist">

                <div class="form-row">
                    <div class="form-group">
                        <label for="t-name"><i class="fas fa-user"></i> <?php echo t('signup_name_lbl'); ?></label>
                        <input type="text" id="t-name" name="name" class="form-control" placeholder="<?php echo t('signup_name_ph'); ?>" required>
                    </div>
                    <div class="form-group">
                        <label for="t-email"><i class="fas fa-envelope"></i> <?php echo t('signup_email_lbl'); ?></label>
                        <input type="email" id="t-email" name="email" class="form-control" placeholder="<?php echo t('signup_email_ph'); ?>" required>
                    </div>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label for="t-phone"><i class="fas fa-phone"></i> <?php echo t('signup_phone_lbl'); ?></label>
                        <input type="text" id="t-phone" name="phone" class="form-control" placeholder="<?php echo t('signup_phone_ph'); ?>">
                    </div>
                    <div class="form-group">
                        <label for="t-password"><i class="fas fa-lock"></i> <?php echo t('signup_pass_lbl'); ?></label>
                        <input type="password" id="t-password" name="password" class="form-control" placeholder="<?php echo t('signup_pass_ph'); ?>" required>
                    </div>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label for="t-nationality"><i class="fas fa-globe"></i> <?php echo t('signup_nationality_lbl'); ?></label>
                        <select id="t-nationality" name="nationality" class="form-control">
                            <option value=""><?php echo t('signup_nationality_ph'); ?></option>
                            <option value="Saudi">Saudi</option>
                            <option value="American">American</option>
                            <option value="British">British</option>
                            <option value="French">French</option>
                            <option value="German">German</option>
                            <option value="Italian">Italian</option>
                            <option value="Japanese">Japanese</option>
                            <option value="Chinese">Chinese</option>
                            <option value="Indian">Indian</option>
                            <option value="Egyptian">Egyptian</option>
                            <option value="Other">Other</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="t-gender"><i class="fas fa-venus-mars"></i> <?php echo t('signup_gender_lbl'); ?></label>
                        <select id="t-gender" name="gender" class="form-control">
                            <option value="Male"><?php echo t('signup_gender_male'); ?></option>
                            <option value="Female"><?php echo t('signup_gender_female'); ?></option>
                        </select>
                    </div>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label for="t-dob"><i class="fas fa-calendar"></i> <?php echo t('signup_dob_lbl'); ?></label>
                        <input type="date" id="t-dob" name="dob" class="form-control">
                    </div>
                    <div class="form-group">
                        <label for="t-photo"><i class="fas fa-camera"></i> <?php echo t('signup_photo_lbl'); ?></label>
                        <input type="file" id="t-photo" name="photo" class="form-control" accept="image/*" data-preview="t-preview">
                        <img id="t-preview" src="" alt="Preview" style="display:none; width:80px; height:80px; border-radius:50%; object-fit:cover; margin-top:10px;">
                    </div>
                </div>

                <div class="form-group">
                    <button type="submit" class="btn btn-primary btn-block"><?php echo t('signup_btn_tourist'); ?></button>
                </div>
            </form>
        </div>

        <!-- Tour Guide Registration -->
        <div class="tab-content" id="guide-form">
            <form method="POST" action="" enctype="multipart/form-data" data-validate>
                <?php echo csrfField(); ?>
                <input type="hidden" name="role" value="guide">

                <div class="form-row">
                    <div class="form-group">
                        <label for="g-name"><i class="fas fa-user"></i> <?php echo t('signup_name_lbl'); ?></label>
                        <input type="text" id="g-name" name="name" class="form-control" placeholder="<?php echo t('signup_name_ph'); ?>" required>
                    </div>
                    <div class="form-group">
                        <label for="g-email"><i class="fas fa-envelope"></i> <?php echo t('signup_email_lbl'); ?></label>
                        <input type="email" id="g-email" name="email" class="form-control" placeholder="<?php echo t('signup_email_ph'); ?>" required>
                    </div>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label for="g-phone"><i class="fas fa-phone"></i> <?php echo t('signup_phone_lbl'); ?></label>
                        <input type="text" id="g-phone" name="phone" class="form-control" placeholder="<?php echo t('signup_phone_ph'); ?>">
                    </div>
                    <div class="form-group">
                        <label for="g-password"><i class="fas fa-lock"></i> <?php echo t('signup_pass_lbl'); ?></label>
                        <input type="password" id="g-password" name="password" class="form-control" placeholder="<?php echo t('signup_pass_ph'); ?>" required>
                    </div>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label for="g-nationality"><i class="fas fa-globe"></i> <?php echo t('signup_nationality_lbl'); ?></label>
                        <select id="g-nationality" name="nationality" class="form-control">
                            <option value=""><?php echo t('signup_nationality_ph'); ?></option>
                            <option value="Saudi">Saudi</option>
                            <option value="American">American</option>
                            <option value="British">British</option>
                            <option value="French">French</option>
                            <option value="German">German</option>
                            <option value="Italian">Italian</option>
                            <option value="Other">Other</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="g-gender"><i class="fas fa-venus-mars"></i> <?php echo t('signup_gender_lbl'); ?></label>
                        <select id="g-gender" name="gender" class="form-control">
                            <option value="Male"><?php echo t('signup_gender_male'); ?></option>
                            <option value="Female"><?php echo t('signup_gender_female'); ?></option>
                        </select>
                    </div>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label for="g-exp"><i class="fas fa-star"></i> <?php echo t('signup_exp_lbl'); ?></label>
                        <input type="number" id="g-exp" name="experYears" class="form-control" value="1" min="1" max="50">
                    </div>
                    <div class="form-group">
                        <label for="g-lang"><i class="fas fa-language"></i> <?php echo t('signup_lang_lbl'); ?></label>
                        <input type="text" id="g-lang" name="languages" class="form-control" placeholder="<?php echo t('signup_lang_ph'); ?>" value="English">
                    </div>
                </div>

                <div class="form-group">
                    <label for="g-photo"><i class="fas fa-camera"></i> <?php echo t('signup_photo_lbl'); ?></label>
                    <input type="file" id="g-photo" name="photo" class="form-control" accept="image/*" data-preview="g-preview">
                    <img id="g-preview" src="" alt="Preview" style="display:none; width:80px; height:80px; border-radius:50%; object-fit:cover; margin-top:10px;">
                </div>

                <div class="form-group">
                    <button type="submit" class="btn btn-primary btn-block"><?php echo t('signup_btn_guide'); ?></button>
                </div>
            </form>
        </div>

        <div class="text-center" style="margin-top: 15px;">
            <span style="color: var(--text-light); font-size: 0.9rem;"><?php echo t('signup_has_account'); ?></span>
            <a href="<?php echo $base; ?>/auth/login.php" style="font-weight: 600;"><?php echo t('signup_signin_link'); ?></a>
        </div>
    </div>
</section>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
