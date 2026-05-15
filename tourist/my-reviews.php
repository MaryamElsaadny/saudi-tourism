<?php
/**
 * tourist/my-reviews.php
 * Reviews received from guides + reviews written by this tourist.
 */
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/translations.php';
require_once __DIR__ . '/../config/database.php';
requireRole('tourist');

$pageTitle  = t('tourist_my_reviews');
$touristID  = (int) getUserId();
$isRtl      = isArabic();

$receivedBodyCols = sqlReviewBodySelect($pdo, 'touristreview', 'r');
$guideNameCols    = sqlGuideNameSelect($pdo, 'g');

$reviewStmt = $pdo->prepare("
    SELECT r.reviewID, r.rating, r.reviewDate, {$receivedBodyCols},
           {$guideNameCols}, g.tourPhoto
    FROM touristreview r
    JOIN tourguide g ON g.tourID = r.guideID
    WHERE r.touristID = ?
    ORDER BY r.reviewDate DESC
");
$reviewStmt->execute([$touristID]);
$reviews = $reviewStmt->fetchAll(PDO::FETCH_ASSOC);

$givenBodyCols = sqlReviewBodySelect($pdo, 'tourguidereview', 'r');
$givenStmt = $pdo->prepare("
    SELECT r.reviewID, r.rating, r.reviewDate, {$givenBodyCols},
           {$guideNameCols}, g.tourPhoto, g.tourID AS guide_id
    FROM tourguidereview r
    JOIN tourguide g ON g.tourID = r.tourID
    WHERE r.touristID = ?
    ORDER BY r.reviewDate DESC
");
$givenStmt->execute([$touristID]);
$givenReviews = $givenStmt->fetchAll(PDO::FETCH_ASSOC);

$totalReviews = count($reviews);
$avgRating    = 0;
if ($totalReviews > 0) {
    $avgRating = array_sum(array_column($reviews, 'rating')) / $totalReviews;
}

function renderStarsR(float $r): string {
    $h = '';
    for ($i = 1; $i <= 5; $i++) {
        if ($r >= $i)        $h .= '<i class="fas fa-star"></i>';
        elseif ($r >= $i-.5) $h .= '<i class="fas fa-star-half-alt"></i>';
        else                  $h .= '<i class="far fa-star"></i>';
    }
    return $h;
}

function touristReviewGuideName(array $row): string {
    $name = translateField($row, 'tourName');
    return $name !== '' ? $name : t('tourist_reviews_guide_fallback');
}

function touristReviewBodyText(array $row): string {
    return translateField($row, 'reviewBody');
}

require_once __DIR__ . '/../includes/header.php';
?>
<style>
.tourist-reviews-page .rating-card{background:var(--bg-card,#fff);border-radius:20px;box-shadow:0 6px 30px rgba(0,0,0,.08);padding:28px 26px;margin-bottom:24px;text-align:center}
.tourist-reviews-page .rating-stars-big{font-size:2rem;color:#f59e0b;letter-spacing:2px;margin:10px 0 4px}
.tourist-reviews-page .rating-number{font-size:2.8rem;font-weight:800;color:var(--primary-dark);line-height:1}
.tourist-reviews-page .rating-count{font-size:.85rem;color:var(--text-light);margin-top:4px}
.tourist-reviews-page .reviews-panel{background:var(--bg-card,#fff);border-radius:20px;box-shadow:0 6px 30px rgba(0,0,0,.08);padding:24px 22px;margin-bottom:24px}
.tourist-reviews-page .reviews-panel h3{font-family:var(--font-display,serif);font-size:1.15rem;color:var(--primary-dark);margin-bottom:18px;padding-bottom:12px;border-bottom:2px solid var(--bg-light,#f5f5f5);display:flex;align-items:center;gap:8px}
.tourist-reviews-page .reviews-scroll{max-height:none;overflow-y:visible;padding-inline-end:4px}
.tourist-reviews-page .review-item{display:flex;gap:14px;padding:18px 0;border-bottom:1px solid #f0f0f0;align-items:flex-start}
.tourist-reviews-page .review-item:last-child{border-bottom:none}
.tourist-reviews-page .review-avatar{width:48px;height:48px;border-radius:50%;object-fit:cover;flex-shrink:0;background:var(--bg-light,#f5f5f5);display:flex;align-items:center;justify-content:center;color:var(--primary);font-size:1.1rem}
.tourist-reviews-page .review-body{flex:1;min-width:0}
.tourist-reviews-page .review-author{font-weight:700;font-size:.95rem;color:var(--text-dark);margin-bottom:3px}
.tourist-reviews-page .review-role{font-size:.72rem;font-weight:400;color:#94a3b8;margin-inline-start:6px}
.tourist-reviews-page .review-stars{color:#f59e0b;font-size:.85rem;letter-spacing:1px;margin-bottom:4px;display:flex;align-items:center;flex-wrap:wrap;gap:4px}
.tourist-reviews-page .review-stars .rating-num{font-size:.78rem;color:var(--text-light)}
.tourist-reviews-page .review-text{font-size:.88rem;color:var(--text-light);line-height:1.65;margin-top:4px}
.tourist-reviews-page .review-date{font-size:.75rem;color:#bbb;margin-top:8px}
.tourist-reviews-page .review-dist-row{display:flex;align-items:center;gap:8px;font-size:.8rem}
.tourist-reviews-page .review-dist-num{width:14px;text-align:end;color:var(--text-light);flex-shrink:0}
.tourist-reviews-page .review-dist-bar{flex:1;height:8px;background:#f0f4f8;border-radius:4px;overflow:hidden}
.tourist-reviews-page .review-dist-fill{height:100%;background:linear-gradient(90deg,#f59e0b,#fbbf24);border-radius:4px}
[dir="rtl"] .tourist-reviews-page .review-dist-fill{background:linear-gradient(270deg,#f59e0b,#fbbf24)}
.tourist-reviews-page .review-dist-count{width:28px;color:var(--text-light);flex-shrink:0}
.tourist-reviews-page .empty-state{padding:40px 0;text-align:center}
</style>

<div class="page-banner" style="background-image:url('https://images.unsplash.com/photo-1578895101408-1a36b834405b?w=1200');background-size:cover;background-position:center;">
    <h1><?php echo t('tourist_my_reviews'); ?></h1>
</div>

<section class="section tourist-reviews-page" style="background:var(--bg-light);min-height:70vh;">
<div class="container" style="max-width:820px;">

    <a href="<?php echo $base; ?>/tourist/index.php" class="btn btn-outline btn-sm" style="margin-bottom:28px;display:inline-flex;align-items:center;gap:8px;">
        <i class="fas fa-arrow-<?php echo $isRtl ? 'right' : 'left'; ?>"></i> <?php echo t('dash_back'); ?>
    </a>

    <div class="rating-card">
        <div style="font-family:var(--font-display,serif);font-size:1.1rem;color:var(--primary-dark);margin-bottom:6px;">
            <i class="fas fa-star" style="color:#f59e0b;margin-inline-end:6px;"></i><?php echo t('tourist_reviews_overall'); ?>
        </div>
        <div class="rating-number"><?php echo $totalReviews > 0 ? number_format($avgRating, 1) : '&mdash;'; ?></div>
        <div class="rating-stars-big"><?php echo renderStarsR($avgRating); ?></div>
        <div class="rating-count"><?php echo $totalReviews === 1
            ? sprintf(t('tourist_reviews_based_on'), $totalReviews)
            : sprintf(t('tourist_reviews_based_on_plural'), $totalReviews); ?></div>

        <?php if ($totalReviews > 0):
            $counts = [5=>0,4=>0,3=>0,2=>0,1=>0];
            foreach ($reviews as $rv) { $st = max(1,min(5,(int)($rv['rating']??5))); $counts[$st]++; }
        ?>
        <div style="margin-top:20px;display:flex;flex-direction:column;gap:6px;max-width:300px;margin-inline:auto;">
            <?php foreach ([5,4,3,2,1] as $s): $pct=$totalReviews>0?round($counts[$s]/$totalReviews*100):0; ?>
            <div class="review-dist-row">
                <span class="review-dist-num"><?php echo $s; ?></span>
                <i class="fas fa-star" style="color:#f59e0b;font-size:.75rem;"></i>
                <div class="review-dist-bar">
                    <div class="review-dist-fill" style="width:<?php echo $pct; ?>%;"></div>
                </div>
                <span class="review-dist-count"><?php echo $counts[$s]; ?></span>
            </div>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>
    </div>

    <div class="reviews-panel">
        <h3><i class="fas fa-comments" style="color:var(--secondary,#e5a95a);"></i><?php echo t('tourist_reviews_panel'); ?></h3>

        <?php if (empty($reviews)): ?>
        <div class="empty-state">
            <i class="fas fa-star" style="font-size:2.5rem;opacity:.2;display:block;margin-bottom:12px;color:var(--primary);"></i>
            <p style="color:var(--text-light);font-size:.9rem;margin:0;"><?php echo t('tourist_reviews_empty'); ?></p>
        </div>
        <?php else: ?>
        <div class="reviews-scroll">
            <?php foreach ($reviews as $r):
                $stars = max(0, min(5, (int)($r['rating'] ?? 5)));
                $body  = touristReviewBodyText($r);
            ?>
            <div class="review-item">
                <?php if (!empty($r['tourPhoto'])): ?>
                    <img src="<?php echo $base; ?>/uploads/profiles/<?php echo htmlspecialchars($r['tourPhoto']); ?>" alt="" class="review-avatar">
                <?php else: ?>
                    <div class="review-avatar"><i class="fas fa-user-tie"></i></div>
                <?php endif; ?>
                <div class="review-body">
                    <div class="review-author">
                        <?php echo htmlspecialchars(touristReviewGuideName($r)); ?>
                        <span class="review-role"><?php echo t('tourist_reviews_guide_role'); ?></span>
                    </div>
                    <div class="review-stars">
                        <?php for ($s = 1; $s <= 5; $s++): ?>
                        <i class="fas fa-star" style="color:<?php echo $s <= $stars ? '#f59e0b' : '#d1d5db'; ?>;font-size:.9rem;"></i>
                        <?php endfor; ?>
                        <span class="rating-num"><?php echo sprintf(t('tourist_reviews_rating_out_of'), number_format((float)($r['rating'] ?? 5), 1)); ?></span>
                    </div>
                    <?php if ($body !== ''): ?>
                    <div class="review-text">&ldquo;<?php echo nl2br(htmlspecialchars($body)); ?>&rdquo;</div>
                    <?php endif; ?>
                    <?php if (!empty($r['reviewDate'])): ?>
                    <div class="review-date"><i class="fas fa-calendar-alt" style="margin-inline-end:4px;"></i> <?php echo formatDate($r['reviewDate']); ?></div>
                    <?php endif; ?>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>
    </div>

    <div class="reviews-panel">
        <h3><i class="fas fa-pen" style="color:var(--primary);"></i><?php echo t('tourist_reviews_given_panel'); ?></h3>

        <?php if (empty($givenReviews)): ?>
        <div class="empty-state">
            <i class="fas fa-comment-dots" style="font-size:2.5rem;opacity:.2;display:block;margin-bottom:12px;color:var(--primary);"></i>
            <p style="color:var(--text-light);font-size:.9rem;margin:0;"><?php echo t('tourist_reviews_given_empty'); ?></p>
        </div>
        <?php else: ?>
        <div class="reviews-scroll">
            <?php foreach ($givenReviews as $r):
                $stars = max(0, min(5, (int)($r['rating'] ?? 5)));
                $body  = touristReviewBodyText($r);
            ?>
            <div class="review-item">
                <?php if (!empty($r['tourPhoto'])): ?>
                    <img src="<?php echo $base; ?>/uploads/profiles/<?php echo htmlspecialchars($r['tourPhoto']); ?>" alt="" class="review-avatar">
                <?php else: ?>
                    <div class="review-avatar"><i class="fas fa-user-tie"></i></div>
                <?php endif; ?>
                <div class="review-body">
                    <div class="review-author"><?php echo htmlspecialchars(touristReviewGuideName($r)); ?></div>
                    <div class="review-stars">
                        <?php for ($s = 1; $s <= 5; $s++): ?>
                        <i class="fas fa-star" style="color:<?php echo $s <= $stars ? '#f59e0b' : '#d1d5db'; ?>;font-size:.9rem;"></i>
                        <?php endfor; ?>
                        <span class="rating-num"><?php echo sprintf(t('tourist_reviews_rating_out_of'), number_format((float)($r['rating'] ?? 5), 1)); ?></span>
                    </div>
                    <?php if ($body !== ''): ?>
                    <div class="review-text">&ldquo;<?php echo nl2br(htmlspecialchars($body)); ?>&rdquo;</div>
                    <?php endif; ?>
                    <?php if (!empty($r['reviewDate'])): ?>
                    <div class="review-date"><i class="fas fa-calendar-alt" style="margin-inline-end:4px;"></i> <?php echo formatDate($r['reviewDate']); ?></div>
                    <?php endif; ?>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>
    </div>

</div>
</section>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
