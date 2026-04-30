<?php
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../config/database.php';
requireRole('tourist');

$pageTitle = 'My Reviews';
$touristID = (int)getUserId();

$stmt = $pdo->prepare("
    SELECT r.reviewID, r.reviewBody, r.rating, r.reviewDate,
           g.tourID, g.tourName, g.tourPhoto, g.tourBio, g.experYears
    FROM tourguidereview r
    JOIN tourguide g ON g.tourID = r.tourID
    WHERE r.touristID = ?
    ORDER BY r.reviewDate DESC
");
$stmt->execute([$touristID]);
$reviews = $stmt->fetchAll(PDO::FETCH_ASSOC);

require_once __DIR__ . '/../includes/header.php';
?>

<div class="page-banner" style="background-image:url('https://images.unsplash.com/photo-1531973576160-7125cd663d86?w=1200');background-size:cover;background-position:center;">
    <h1>My Reviews</h1>
</div>

<section class="section" style="background:var(--bg-light);min-height:70vh;">
<div class="container">

    <!-- Header row -->
    <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:28px;flex-wrap:wrap;gap:12px;">
        <div>
            <a href="<?php echo $base; ?>/tourist/review.php" style="display:inline-flex;align-items:center;gap:8px;color:var(--primary);text-decoration:none;font-size:.88rem;font-weight:600;margin-bottom:6px;"><i class="fas fa-arrow-left"></i> Back to Write Review</a>
            <h2 style="font-size:1.4rem;font-weight:700;color:var(--primary-dark);margin:0;"><?php echo count($reviews); ?> Review<?php echo count($reviews)!==1?'s':''; ?> Written</h2>
        </div>
        <a href="<?php echo $base; ?>/tourist/review.php" style="display:inline-flex;align-items:center;gap:8px;background:linear-gradient(135deg,var(--primary),#2e7d4f);color:#fff;text-decoration:none;padding:11px 22px;border-radius:10px;font-size:.9rem;font-weight:700;">
            <i class="fas fa-plus"></i> Write New Review
        </a>
    </div>

    <?php if (empty($reviews)): ?>
    <div style="text-align:center;background:#fff;border-radius:18px;padding:60px 24px;box-shadow:0 4px 24px rgba(0,0,0,.07);">
        <i class="fas fa-star" style="font-size:3rem;color:#d1d5db;display:block;margin-bottom:16px;"></i>
        <h3 style="color:var(--text-light);font-weight:600;margin-bottom:10px;">No Reviews Yet</h3>
        <p style="color:var(--text-light);font-size:.9rem;margin-bottom:24px;">Share your experience with tour guides you've met.</p>
        <a href="<?php echo $base; ?>/tourist/review.php" style="display:inline-flex;align-items:center;gap:8px;background:linear-gradient(135deg,var(--primary),#2e7d4f);color:#fff;text-decoration:none;padding:12px 24px;border-radius:10px;font-weight:700;">
            <i class="fas fa-pen"></i> Write Your First Review
        </a>
    </div>
    <?php else: ?>

    <!-- Cards grid — wide horizontal cards -->
    <div style="display:flex;flex-direction:column;gap:18px;">
        <?php foreach ($reviews as $rev):
            $stars  = max(0, min(5, (int)($rev['rating'] ?? 5)));
            $photo  = !empty($rev['tourPhoto']) ? $base.'/uploads/profiles/'.htmlspecialchars($rev['tourPhoto']) : null;
            $labels = ['','Terrible','Poor','Average','Good','Excellent'];
            $colors = ['','#ef4444','#f97316','#eab308','#22c55e','#10b981'];
        ?>
        <div style="background:#fff;border-radius:16px;box-shadow:0 2px 16px rgba(0,0,0,.06);padding:24px 28px;display:flex;gap:22px;align-items:flex-start;transition:box-shadow .2s;border-left:4px solid <?php echo $colors[$stars]; ?>;">

            <!-- Guide Avatar -->
            <div style="flex-shrink:0;">
                <?php if ($photo): ?>
                <img src="<?php echo $photo; ?>" alt="" style="width:70px;height:70px;border-radius:50%;object-fit:cover;border:3px solid <?php echo $colors[$stars]; ?>;">
                <?php else: ?>
                <div style="width:70px;height:70px;border-radius:50%;background:linear-gradient(135deg,var(--primary),#2e7d4f);display:flex;align-items:center;justify-content:center;border:3px solid <?php echo $colors[$stars]; ?>;">
                    <i class="fas fa-user-tie" style="color:#fff;font-size:1.5rem;"></i>
                </div>
                <?php endif; ?>
            </div>

            <!-- Content -->
            <div style="flex:1;min-width:0;">
                <div style="display:flex;align-items:flex-start;justify-content:space-between;flex-wrap:wrap;gap:8px;margin-bottom:10px;">
                    <div>
                        <div style="font-size:1.1rem;font-weight:700;color:var(--primary-dark);"><?php echo htmlspecialchars($rev['tourName']); ?></div>
                        <?php if (!empty($rev['experYears'])): ?>
                        <div style="font-size:.78rem;color:var(--text-light);margin-top:2px;"><i class="fas fa-briefcase" style="margin-right:3px;"></i><?php echo (int)$rev['experYears']; ?> years experience</div>
                        <?php endif; ?>
                    </div>
                    <div style="text-align:right;">
                        <!-- Stars -->
                        <div style="display:flex;gap:3px;margin-bottom:4px;">
                            <?php for ($s=1;$s<=5;$s++): ?>
                            <i class="fas fa-star" style="color:<?php echo $s<=$stars?'#f59e0b':'#d1d5db'; ?>;font-size:1.1rem;"></i>
                            <?php endfor; ?>
                            <span style="margin-left:6px;font-size:.82rem;font-weight:700;color:<?php echo $colors[$stars]; ?>;"><?php echo $labels[$stars]; ?></span>
                        </div>
                        <div style="font-size:.75rem;color:var(--text-light);"><i class="fas fa-calendar-alt" style="margin-right:3px;"></i><?php echo date('d M Y', strtotime($rev['reviewDate']??'now')); ?></div>
                    </div>
                </div>

                <!-- Review text -->
                <p style="font-size:.92rem;color:#4b5563;line-height:1.7;margin:0;padding:14px 16px;background:#f9fafb;border-radius:10px;">&#8220;<?php echo nl2br(htmlspecialchars($rev['reviewBody'])); ?>&#8221;</p>
            </div>
        </div>
        <?php endforeach; ?>
    </div>

    <?php endif; ?>
</div>
</section>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>