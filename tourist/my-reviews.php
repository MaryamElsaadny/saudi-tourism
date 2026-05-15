<?php
/**
 * tourist/my-reviews.php
 * Shows reviews written ABOUT this tourist by guides (touristreview table).
 * UI is a pixel-perfect mirror of guide/reviews.php.
 */
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../config/database.php';
requireRole('tourist');

$pageTitle  = 'My Reviews';
$touristID  = (int)getUserId();

// Reviews guides wrote ABOUT this tourist
$reviewStmt = $pdo->prepare("
    SELECT r.reviewID, r.reviewBody, r.reviewDate, r.rating,
           g.tourName, g.tourPhoto
    FROM touristreview r
    JOIN tourguide g ON g.tourID = r.guideID
    WHERE r.touristID = ?
    ORDER BY r.reviewDate DESC
");
$reviewStmt->execute([$touristID]);
$reviews = $reviewStmt->fetchAll(PDO::FETCH_ASSOC);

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

require_once __DIR__ . '/../includes/header.php';
?>
<style>
/* ── Exact same CSS as guide/reviews.php ── */
.rating-card{background:var(--bg-card,#fff);border-radius:20px;box-shadow:0 6px 30px rgba(0,0,0,.08);padding:28px 26px;margin-bottom:24px;text-align:center}
.rating-stars-big{font-size:2rem;color:#f59e0b;letter-spacing:2px;margin:10px 0 4px}
.rating-number{font-size:2.8rem;font-weight:800;color:var(--primary-dark);line-height:1}
.rating-count{font-size:.85rem;color:var(--text-light);margin-top:4px}
.reviews-panel{background:var(--bg-card,#fff);border-radius:20px;box-shadow:0 6px 30px rgba(0,0,0,.08);padding:24px 22px}
.reviews-panel h3{font-family:var(--font-display,serif);font-size:1.15rem;color:var(--primary-dark);margin-bottom:18px;padding-bottom:12px;border-bottom:2px solid var(--bg-light,#f5f5f5)}
.reviews-scroll{max-height:none;overflow-y:visible;padding-right:4px}
.review-item{display:flex;gap:14px;padding:18px 0;border-bottom:1px solid #f0f0f0}
.review-item:last-child{border-bottom:none}
.review-avatar{width:48px;height:48px;border-radius:50%;object-fit:cover;flex-shrink:0;background:var(--bg-light,#f5f5f5);display:flex;align-items:center;justify-content:center;color:var(--primary);font-size:1.1rem}
.review-body{flex:1}
.review-author{font-weight:700;font-size:.95rem;color:var(--text-dark);margin-bottom:3px}
.review-stars{color:#f59e0b;font-size:.85rem;letter-spacing:1px;margin-bottom:4px}
.review-text{font-size:.88rem;color:var(--text-light);line-height:1.6}
.review-date{font-size:.75rem;color:#bbb;margin-top:6px}
</style>

<div class="page-banner" style="background-image:url('https://images.unsplash.com/photo-1578895101408-1a36b834405b?w=1200');background-size:cover;background-position:center;">
    <h1>My Reviews</h1>
</div>

<section class="section" style="background:var(--bg-light);min-height:70vh;">
<div class="container" style="max-width:820px;">

    <a href="<?php echo $base; ?>/tourist/index.php" class="btn btn-outline btn-sm" style="margin-bottom:28px;display:inline-flex;align-items:center;gap:8px;">
        <i class="fas fa-arrow-left"></i> Dashboard
    </a>

    <!-- ===== OVERALL RATING CARD ===== -->
    <div class="rating-card">
        <div style="font-family:var(--font-display,serif);font-size:1.1rem;color:var(--primary-dark);margin-bottom:6px;">
            <i class="fas fa-star" style="color:#f59e0b;margin-right:6px;"></i>My Overall Rating
        </div>
        <div class="rating-number"><?php echo $totalReviews > 0 ? number_format($avgRating, 1) : '&mdash;'; ?></div>
        <div class="rating-stars-big"><?php echo renderStarsR($avgRating); ?></div>
        <div class="rating-count">Based on <?php echo $totalReviews; ?> review<?php echo $totalReviews !== 1 ? 's' : ''; ?> from guides</div>

        <!-- Rating breakdown bars -->
        <?php if ($totalReviews > 0):
            $counts = [5=>0,4=>0,3=>0,2=>0,1=>0];
            foreach ($reviews as $rv) { $st = max(1,min(5,(int)($rv['rating']??5))); $counts[$st]++; }
        ?>
        <div style="margin-top:20px;display:flex;flex-direction:column;gap:6px;max-width:300px;margin-left:auto;margin-right:auto;">
            <?php foreach ([5,4,3,2,1] as $s): $pct=$totalReviews>0?round($counts[$s]/$totalReviews*100):0; ?>
            <div style="display:flex;align-items:center;gap:8px;font-size:.8rem;">
                <span style="width:14px;text-align:right;color:var(--text-light);"><?php echo $s; ?></span>
                <i class="fas fa-star" style="color:#f59e0b;font-size:.75rem;"></i>
                <div style="flex:1;height:8px;background:#f0f4f8;border-radius:4px;overflow:hidden;">
                    <div style="width:<?php echo $pct; ?>%;height:100%;background:linear-gradient(90deg,#f59e0b,#fbbf24);border-radius:4px;"></div>
                </div>
                <span style="width:28px;color:var(--text-light);"><?php echo $counts[$s]; ?></span>
            </div>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>
    </div>

    <!-- ===== GUIDE REVIEWS ===== -->
    <div class="reviews-panel">
        <h3><i class="fas fa-comments" style="margin-right:8px;color:var(--secondary,#e5a95a);"></i>Reviews From Guides</h3>

        <?php if (empty($reviews)): ?>
        <div class="empty-state" style="padding:40px 0;text-align:center;">
            <i class="fas fa-star" style="font-size:2.5rem;opacity:.2;display:block;margin-bottom:12px;color:var(--primary);"></i>
            <p style="color:var(--text-light);font-size:.9rem;">No reviews yet. Reviews written about you by guides will appear here.</p>
        </div>
        <?php else: ?>
        <div class="reviews-scroll">
            <?php foreach ($reviews as $r):
                $stars = max(0, min(5, (int)($r['rating'] ?? 5)));
            ?>
            <div class="review-item">
                <!-- Avatar -->
                <?php if (!empty($r['tourPhoto'])): ?>
                    <img src="<?php echo $base; ?>/uploads/profiles/<?php echo htmlspecialchars($r['tourPhoto']); ?>" alt="" class="review-avatar">
                <?php else: ?>
                    <div class="review-avatar"><i class="fas fa-user-tie"></i></div>
                <?php endif; ?>

                <!-- Content -->
                <div class="review-body">
                    <div class="review-author"><?php echo htmlspecialchars($r['tourName'] ?? 'Guide'); ?></div>
                    <div class="review-stars">
                        <?php for ($s = 1; $s <= 5; $s++): ?>
                        <i class="fas fa-star" style="color:<?php echo $s <= $stars ? '#f59e0b' : '#d1d5db'; ?>;font-size:.9rem;"></i>
                        <?php endfor; ?>
                        <span style="font-size:.78rem;color:var(--text-light);margin-left:4px;"><?php echo number_format((float)($r['rating']??5),1); ?> / 5</span>
                    </div>
                    <?php if (!empty($r['reviewBody'])): ?>
                    <div class="review-text">&ldquo;<?php echo nl2br(htmlspecialchars($r['reviewBody'])); ?>&rdquo;</div>
                    <?php endif; ?>
                    <?php if (!empty($r['reviewDate'])): ?>
                    <div class="review-date"><i class="fas fa-calendar-alt"></i> <?php echo formatDate($r['reviewDate']); ?></div>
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