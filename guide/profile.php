<?php
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../config/database.php';
requireRole('guide');

$pageTitle = t('profile_banner');
$guideID = (int) getUserId();

$stmt = $pdo->prepare("SELECT * FROM tourguide WHERE tourID = ?");
$stmt->execute([$guideID]);
$guide = $stmt->fetch();

// Fetch reviews for this guide
$reviewStmt = $pdo->prepare("
    SELECT r.reviewID, r.reviewBody, r.reviewDate, r.rating,
           t.touristName, t.touristPhoto
    FROM tourguidereview r
    JOIN tourist t ON r.touristID = t.touristID
    WHERE r.tourID = ?
    ORDER BY r.reviewDate DESC
");
$reviewStmt->execute([$guideID]);
$reviews = $reviewStmt->fetchAll(PDO::FETCH_ASSOC);

$totalReviews = count($reviews);
$avgRating = 0;
if ($totalReviews > 0) {
    $avgRating = array_sum(array_column($reviews, 'rating')) / $totalReviews;
}

function renderStarsP(float $r): string
{
    $h = '';
    for ($i = 1; $i <= 5; $i++) {
        if ($r >= $i)
            $h .= '<i class="fas fa-star"></i>';
        elseif ($r >= $i - .5)
            $h .= '<i class="fas fa-star-half-alt"></i>';
        else
            $h .= '<i class="far fa-star"></i>';
    }
    return $h;
}

$avatarUrl = !empty($guide['tourPhoto']) ? baseUrl() . '/uploads/profiles/' . $guide['tourPhoto'] : null;
require_once __DIR__ . '/../includes/header.php';

$isRtl = (isset($_SESSION['lang']) && $_SESSION['lang'] === 'ar');
?>
<style>
    .profile-layout {
        display: grid;
        grid-template-columns: 1fr 1.2fr;
        gap: 30px;
        align-items: start;
        padding-top: 30px;
    }

    .profile-col-info {
        min-width: 0;
    }

    .profile-col-stats {
        min-width: 0;
    }

    .profile-info-card {
        position: relative;
        background: var(--bg-card);
        border-radius: 20px;
        box-shadow: 0 6px 30px rgba(0, 0, 0, .08);
        padding: 32px 28px;
        text-align:
            <?php echo $isRtl ? 'left' : 'right'; ?>
        ;
    }

    .profile-name {
        font-family: var(--font-display);
        font-size: 1.5rem;
        color: var(--primary-dark);
        margin-bottom: 4px;
        text-align: center;
        padding-right: 0;
    }

    .profile-email {
        color: var(--text-light);
        font-size: .85rem;
        text-align: center;
    }

    .profile-meta {
        display: flex;
        justify-content: center;
        flex-wrap: wrap;
        gap: 12px;
        margin: 14px 0 22px;
    }

    .profile-badge {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        background: var(--bg-light);
        color: var(--primary);
        padding: 5px 13px;
        border-radius: 50px;
        font-size: .82rem;
        font-weight: 600;
    }

    .profile-section-label {
        font-size: .72rem;
        font-weight: 700;
        letter-spacing: .07em;
        text-transform: uppercase;
        color: var(--text-light);
        margin-bottom: 6px;
        margin-top: 16px;
        text-align:
            <?php echo $isRtl ? 'left' : 'right'; ?>
        ;
    }

    .profile-form textarea,
    .profile-form input {
        width: 100%;
        padding: 10px 14px;
        border: 2px solid #e0e8d8;
        border-radius: 10px;
        font-family: var(--font-main);
        font-size: .9rem;
        background: var(--bg-light);
        color: var(--text-dark);
        transition: border-color .2s;
        box-sizing: border-box;
        text-align:
            <?php echo $isRtl ? 'left' : 'right'; ?>
        ;
    }

    .profile-form textarea:focus,
    .profile-form input:focus {
        outline: none;
        border-color: var(--primary);
        background: var(--bg-card);
    }

    .rating-card {
        background: var(--bg-card);
        border-radius: 20px;
        box-shadow: 0 6px 30px rgba(0, 0, 0, .08);
        padding: 28px 26px;
        margin-bottom: 24px;
        text-align: center;
    }

    .rating-stars-big {
        font-size: 2rem;
        color: #f59e0b;
        letter-spacing: 2px;
        margin: 10px 0 4px;
    }

    .rating-number {
        font-size: 2.8rem;
        font-weight: 800;
        color: var(--primary-dark);
        line-height: 1;
    }

    .rating-count {
        font-size: .85rem;
        color: var(--text-light);
        margin-top: 4px;
    }

    .reviews-panel {
        background: var(--bg-card);
        border-radius: 20px;
        box-shadow: 0 6px 30px rgba(0, 0, 0, .08);
        padding: 24px 22px;
    }

    .reviews-panel h3 {
        font-family: var(--font-display);
        font-size: 1.15rem;
        color: var(--primary-dark);
        margin-bottom: 18px;
        padding-bottom: 12px;
        border-bottom: 2px solid var(--bg-light);
        text-align:
            <?php echo $isRtl ? 'right' : 'left'; ?>
        ;
    }

    .reviews-scroll {
        max-height: 500px;
        overflow-y: auto;
        padding-right: 4px;
    }

    .review-item {
        display: flex;
        gap: 14px;
        padding: 14px 0;
        border-bottom: 1px solid #f0f0f0;
        text-align:
            <?php echo $isRtl ? 'right' : 'left'; ?>
        ;
    }

    .review-avatar {
        width: 42px;
        height: 42px;
        border-radius: 50%;
        object-fit: cover;
        flex-shrink: 0;
        background: var(--bg-light);
        display: flex;
        align-items: center;
        justify-content: center;
        color: var(--primary);
        font-size: 1rem;
    }

    .review-body {
        flex: 1;
    }

    .review-author {
        font-weight: 700;
        font-size: .9rem;
        color: var(--text-dark);
        margin-bottom: 2px;
    }

    .review-stars {
        color: #f59e0b;
        font-size: .75rem;
        letter-spacing: 1px;
    }

    .review-text {
        font-size: .88rem;
        color: var(--text-light);
        margin-top: 5px;
        line-height: 1.55;
    }

    .review-date {
        font-size: .75rem;
        color: #bbb;
        margin-top: 5px;
    }

    .toast-msg {
        position: fixed;
        bottom: 24px;
        right: 24px;
        padding: 12px 22px;
        border-radius: 10px;
        font-size: .9rem;
        font-weight: 600;
        color: #fff;
        z-index: 9999;
        transform: translateY(80px);
        opacity: 0;
        transition: all .35s ease;
        pointer-events: none;
    }

    .toast-msg.show {
        transform: translateY(0);
        opacity: 1;
    }

    .toast-msg.success {
        background: var(--primary);
    }

    .toast-msg.error {
        background: #e53e3e;
    }

    @media(max-width: 900px) {
        .profile-layout {
            grid-template-columns: 1fr;
        }

        .profile-col-info,
        .profile-col-stats {
            width: 100%;
            flex: none;
            order: 0 !important;
        }
    }
</style>

<div class="page-banner" style="background-image:url('<?php echo photoUrl("بروفايل.jpeg"); ?>');">
    <h1><?php echo t('profile_banner'); ?></h1>
</div>

<section>
    <div class="container">
        <div class="mb-20" style="padding-top:30px; text-align: <?php echo $isRtl ? 'right' : 'left'; ?>;">
            <a href="<?php echo $base; ?>/guide/index.php" class="btn btn-outline btn-sm">
                <i class="fas fa-arrow-<?php echo $isRtl ? 'right' : 'left'; ?>"></i>
                <?php echo t('profile_dashboard_link'); ?>
            </a>
        </div>

        <div class="profile-layout">
            <!-- LEFT COLUMN: Ratings & Reviews -->
            <!-- LEFT COLUMN: Guide Info Form -->
            <div class="profile-col-info" style="margin-top:65px;">
                <div class="profile-info-card" style="padding-top:75px;">

                    <!-- OVERLAPPING AVATAR -->
                    <div
                        style="position:absolute;top:-65px;left:50%;transform:translateX(-50%);z-index:10;width:130px;height:130px;border-radius:50%;background:#fff;box-shadow:0 10px 30px rgba(0,0,0,.15);display:flex;align-items:center;justify-content:center;">
                        <div style="position:relative;width:116px;height:116px;">
                            <?php if ($avatarUrl): ?>
                                <img src="<?php echo $avatarUrl; ?>"
                                    alt="<?php echo htmlspecialchars($guide['tourName']); ?>" id="avatarPreview"
                                    style="width:116px;height:116px;border-radius:50%;object-fit:cover;display:block;">
                                <?php
                            else: ?>
                                <div id="avatarPreview"
                                    style="width:116px;height:116px;border-radius:50%;background:linear-gradient(135deg,var(--primary),var(--primary-dark));display:flex;align-items:center;justify-content:center;color:#fff;font-size:2.5rem;">
                                    <i class="fas fa-user"></i></div>
                                <?php
                            endif; ?>
                            <label for="avatarInput"
                                style="position:absolute;bottom:0;<?php echo $isRtl ? 'left' : 'right'; ?>:0;background:var(--primary);color:#fff;border:2px solid #fff;border-radius:50%;width:32px;height:32px;display:flex;align-items:center;justify-content:center;cursor:pointer;font-size:.85rem;box-shadow:0 2px 8px rgba(0,0,0,.2);"
                                title="<?php echo t('profile_avatar_change'); ?>"><i class="fas fa-camera"></i></label>
                        </div>
                    </div>

                    <div style="text-align:center;margin-bottom:30px;padding-right:0;">
                        <div class="profile-name"><?php echo htmlspecialchars($guide['tourName']); ?></div>
                        <div class="profile-email"><?php echo htmlspecialchars($guide['tourEmail']); ?></div>
                        <div class="profile-meta">
                            <span class="profile-badge"><i class="fas fa-phone"
                                    style="margin-<?php echo $isRtl ? 'left' : 'right'; ?>:4px;"></i>
                                <?php echo htmlspecialchars($guide['tourPhone'] ?? ''); ?></span>
                            <span class="profile-badge"><i class="fas fa-venus-mars"
                                    style="margin-<?php echo $isRtl ? 'left' : 'right'; ?>:4px;"></i>
                                <?php echo t('signup_gender_lbl'); ?>:
                                <?php echo htmlspecialchars($guide['Gender'] ?? t('na')); ?></span>
                            <span class="profile-badge"><i class="fas fa-globe"
                                    style="margin-<?php echo $isRtl ? 'left' : 'right'; ?>:4px;"></i>
                                <?php echo t('signup_nationality_lbl'); ?>:
                                <?php echo htmlspecialchars($guide['Nationality'] ?? t('na')); ?></span>
                        </div>
                    </div>

                    <form class="profile-form" id="profileForm" enctype="multipart/form-data">
                        <input type="file" id="avatarInput" name="avatar" accept="image/*" style="display:none;">

                        <div class="profile-section-label"><?php echo t('profile_label_name'); ?></div>
                        <input type="text" name="name" value="<?php echo htmlspecialchars($guide['tourName']); ?>"
                            placeholder="<?php echo t('guide_profile_name_ph'); ?>" maxlength="100" required>

                        <div class="profile-section-label"><?php echo t('profile_label_bio'); ?></div>
                        <textarea name="bio"
                            placeholder="<?php echo t('guide_profile_bio_ph'); ?>"><?php echo htmlspecialchars($guide['tourBio'] ?? ''); ?></textarea>

                        <div class="profile-section-label"><?php echo t('profile_label_phone'); ?></div>
                        <input type="text" name="phone"
                            value="<?php echo htmlspecialchars($guide['tourPhone'] ?? ''); ?>">

                        <div class="profile-section-label"><?php echo t('signup_lang_lbl'); ?></div>
                        <input type="text" name="languages"
                            value="<?php echo htmlspecialchars($guide['tourLanguages'] ?? ''); ?>"
                            placeholder="<?php echo t('guide_profile_lang_ph'); ?>">

                        <div class="profile-section-label"><?php echo t('signup_exp_lbl'); ?></div>
                        <input type="number" name="experience" value="<?php echo (int) ($guide['experYears'] ?? 0); ?>"
                            min="0" max="60">

                        <div style="margin-top:22px;">
                            <button type="submit" class="btn btn-primary"
                                style="width:100%;display:flex;align-items:center;justify-content:center;gap:8px;"
                                id="saveBtn">
                                <?php echo t('profile_btn_update'); ?> <i class="fas fa-save"
                                    style="<?php echo $isRtl ? 'margin-right' : 'margin-left'; ?>:6px;"></i>
                            </button>
                        </div>
                    </form>
                </div>
            </div>

            <!-- RIGHT COLUMN: Ratings & Reviews -->
            <div class="profile-col-stats" style="margin-top:65px;">
                <div class="rating-card">
                    <div
                        style="font-family:var(--font-display); font-size:1.1rem; color:var(--primary-dark); margin-bottom:6px;">
                        <i class="fas fa-star"
                            style="color:#f59e0b; <?php echo $isRtl ? 'margin-left' : 'margin-right'; ?>:6px;"></i><?php echo t('guide_rating_overall'); ?>
                    </div>
                    <div class="rating-number"><?php echo $totalReviews > 0 ? number_format($avgRating, 1) : '--'; ?>
                    </div>
                    <div class="rating-stars-big"><?php echo renderStarsP($avgRating); ?></div>
                    <div class="rating-count">
                        <?php echo t('guide_rating_based_on'); ?> <?php echo $totalReviews; ?>
                        <?php echo $totalReviews === 1 ? t('guide_rating_review') : t('guide_rating_reviews'); ?>
                    </div>
                </div>

                <div class="reviews-panel">
                    <h3><i class="fas fa-comments"
                            style="<?php echo $isRtl ? 'margin-left' : 'margin-right'; ?>:8px; color:var(--secondary,#e5a95a);"></i><?php echo t('guide_rating_testimonials'); ?>
                    </h3>
                    <?php if (empty($reviews)): ?>
                        <div style="text-align:center; padding:40px 0;">
                            <i class="fas fa-star"
                                style="font-size:2.5rem; opacity:.2; display:block; margin-bottom:12px; color:var(--primary);"></i>
                            <p style="color:var(--text-light); font-size:.9rem;"><?php echo t('guide_rating_no_reviews'); ?>
                            </p>
                        </div>
                        <?php
                    else: ?>
                        <div class="reviews-scroll">
                            <?php foreach ($reviews as $r):
                                $stars = (int) ($r['rating'] ?? 5); ?>
                                <div class="review-item">
                                    <?php if (!empty($r['touristPhoto'])): ?>
                                        <img src="<?php echo $base; ?>/uploads/profiles/<?php echo htmlspecialchars($r['touristPhoto']); ?>"
                                            alt="" class="review-avatar">
                                        <?php
                                    else: ?>
                                        <div class="review-avatar"><i class="fas fa-user"></i></div>
                                        <?php
                                    endif; ?>
                                    <div class="review-body">
                                        <div class="review-author">
                                            <?php echo htmlspecialchars($r['touristName'] ?? 'Anonymous'); ?></div>
                                        <div class="review-stars">
                                            <?php for ($s = 1; $s <= 5; $s++): ?>
                                                <i class="fas fa-star"
                                                    style="color:<?php echo $s <= $stars ? '#f59e0b' : '#d1d5db'; ?>;"></i>
                                                <?php
                                            endfor; ?>
                                        </div>
                                        <div class="review-text">
                                            &ldquo;<?php echo nl2br(htmlspecialchars($r['reviewBody'])); ?>&rdquo;</div>
                                        <div class="review-date"><i class="fas fa-calendar-alt"></i>
                                            <?php echo formatDate($r['reviewDate']); ?></div>
                                    </div>
                                </div>
                                <?php
                            endforeach; ?>
                        </div>
                        <?php
                    endif; ?>
                </div>
            </div>
        </div>
    </div>
</section>

<div class="toast-msg" id="toast"></div>

<script>
    (function () {
        'use strict';
        var BASE_URL = '<?php echo $base; ?>';
        var avatarInput = document.getElementById('avatarInput');
        var avatarPreview = document.getElementById('avatarPreview');
        if (avatarInput && avatarPreview) {
            avatarInput.addEventListener('change', function () {
                var file = this.files[0]; if (!file) return;
                var reader = new FileReader();
                reader.onload = function (e) {
                    if (avatarPreview.tagName === 'DIV') {
                        var img = document.createElement('img');
                        img.id = 'avatarPreview'; img.alt = 'Avatar';
                        img.style.cssText = 'width:130px;height:130px;border-radius:50%;object-fit:cover;border:4px solid var(--bg-light);box-shadow:0 4px 20px rgba(0,0,0,.12);display:block;';
                        avatarPreview.parentNode.replaceChild(img, avatarPreview);
                        avatarPreview = img;
                    }
                    avatarPreview.src = e.target.result;
                };
                reader.readAsDataURL(file);
            });
        }

        function showToast(msg, type) {
            var t = document.getElementById('toast');
            t.textContent = msg; t.className = 'toast-msg ' + (type || 'success') + ' show';
            setTimeout(function () { t.classList.remove('show'); }, 3500);
        }

        var form = document.getElementById('profileForm');
        var saveBtn = document.getElementById('saveBtn');
        if (form) {
            form.addEventListener('submit', function (e) {
                e.preventDefault();
                saveBtn.disabled = true;
                saveBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> ' + '<?php echo t('profile_saving'); ?>';

                fetch(BASE_URL + '/guide/update_profile.php', { method: 'POST', body: new FormData(form) })
                    .then(function (r) { return r.json(); })
                    .then(function (data) {
                        saveBtn.disabled = false;
                        saveBtn.innerHTML = '<i class="fas fa-save"></i> ' + '<?php echo t('profile_btn_update'); ?>';
                        showToast(data.message || (data.success ? '<?php echo t('profile_saved'); ?>' : '<?php echo t('profile_failed'); ?>'), data.success ? 'success' : 'error');

                        if (data.success && data.name) {
                            var navName = document.querySelector('.nav-user-toggle');
                            if (navName) {
                                var lastText = navName.lastChild;
                                if (lastText && lastText.nodeType === 3) lastText.textContent = ' ' + data.name + ' ';
                            }
                        }
                    })
                    .catch(function () {
                        saveBtn.disabled = false;
                        saveBtn.innerHTML = '<i class="fas fa-save"></i> ' + '<?php echo t('profile_btn_update'); ?>';
                        showToast('<?php echo t('profile_connection_error'); ?>', 'error');
                    });
            });
        }
    }());
</script>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>