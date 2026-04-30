<?php
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../config/database.php';
requireRole('tourist');

$pageTitle = 'Write a Review';
$touristID = (int)getUserId();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCSRF()) { setFlash('error','Security check failed.'); redirect(baseUrl().'/tourist/review.php'); }

    $guideID = (int)(getPost('guide_id') ?? 0);
    $body    = trim(getPost('review') ?? '');
    $rating  = max(1, min(5, (int)(getPost('rating') ?? 5)));

    if ($guideID && strlen($body) > 0) {
        $exists = $pdo->prepare("SELECT reviewID FROM tourguidereview WHERE tourID=? AND touristID=? LIMIT 1");
        $exists->execute([$guideID, $touristID]);
        $row = $exists->fetch();
        if ($row) {
            $pdo->prepare("UPDATE tourguidereview SET reviewBody=?, rating=?, reviewDate=CURDATE() WHERE reviewID=?")->execute([$body, $rating, $row['reviewID']]);
        } else {
            $pdo->prepare("INSERT INTO tourguidereview (tourID, touristID, reviewBody, rating, reviewDate) VALUES (?,?,?,?,CURDATE())")->execute([$guideID, $touristID, $body, $rating]);
        }
        setFlash('success', 'Review submitted successfully!');
    } else {
        setFlash('error', 'Please select a guide and write your review.');
    }
    redirect(baseUrl() . '/tourist/review.php');
}

// Count past reviews for display
$reviewCount = $pdo->prepare("SELECT COUNT(*) FROM tourguidereview WHERE touristID=?");
$reviewCount->execute([$touristID]);
$totalMyReviews = (int)$reviewCount->fetchColumn();

// ALL guides
$allGuides = $pdo->query("SELECT tourID, tourName, tourPhoto FROM tourguide ORDER BY tourName ASC")->fetchAll(PDO::FETCH_ASSOC);

require_once __DIR__ . '/../includes/header.php';
?>

<div class="page-banner" style="background-image:url('https://images.unsplash.com/photo-1578895101408-1a36b834405b?w=1200');background-size:cover;background-position:center;">
    <h1>Write a Review</h1>
</div>

<section class="section" style="background:var(--bg-light);min-height:70vh;">
<div class="container">
    <a href="<?php echo $base; ?>/tourist/index.php" class="btn btn-outline" style="margin-bottom:24px;display:inline-flex;align-items:center;gap:8px;font-size:.88rem;"><i class="fas fa-arrow-left"></i> Dashboard</a>

    <?php if ($flash = getFlash()): ?>
    <div style="padding:14px 18px;border-radius:10px;margin-bottom:20px;font-weight:600;font-size:.9rem;background:<?php echo $flash['type']==='success'?'#d1fae5':'#fee2e2'; ?>;color:<?php echo $flash['type']==='success'?'#065f46':'#991b1b'; ?>;">
        <i class="fas fa-<?php echo $flash['type']==='success'?'check-circle':'exclamation-circle'; ?>" style="margin-right:6px;"></i><?php echo htmlspecialchars($flash['message']); ?>
    </div>
    <?php endif; ?>

    <div style="display:grid;grid-template-columns:1fr 1fr;gap:28px;align-items:start;">

        <!-- LEFT: My Reviews CTA -->
        <div>
            <div style="background:#fff;border-radius:18px;box-shadow:0 4px 24px rgba(0,0,0,.07);padding:36px 32px;text-align:center;">
                <div style="width:80px;height:80px;border-radius:50%;background:linear-gradient(135deg,#f59e0b,#fbbf24);display:flex;align-items:center;justify-content:center;margin:0 auto 20px;font-size:2rem;color:#fff;box-shadow:0 4px 18px rgba(245,158,11,.35);">
                    <i class="fas fa-star"></i>
                </div>
                <h2 style="font-size:1.2rem;font-weight:700;color:var(--primary-dark);margin-bottom:8px;">My Previous Reviews</h2>
                <p style="font-size:.88rem;color:var(--text-light);margin-bottom:28px;line-height:1.6;">
                    You have written <strong style="color:var(--primary);"><?php echo $totalMyReviews; ?></strong> review<?php echo $totalMyReviews!==1?'s':''; ?> so far.
                    <br>Click below to view all your reviews for tour guides.
                </p>
                <a href="<?php echo $base; ?>/tourist/my-reviews.php" style="display:inline-flex;align-items:center;gap:10px;background:linear-gradient(135deg,#f59e0b,#fbbf24);color:#fff;text-decoration:none;padding:14px 28px;border-radius:12px;font-size:1rem;font-weight:700;box-shadow:0 4px 16px rgba(245,158,11,.3);transition:opacity .2s;">
                    <i class="fas fa-list-ul"></i> View All My Reviews
                </a>

                <?php if ($totalMyReviews > 0): ?>
                <div style="margin-top:32px;border-top:1px solid #f0f4f8;padding-top:24px;">
                    <p style="font-size:.78rem;color:var(--text-light);text-transform:uppercase;letter-spacing:.06em;font-weight:700;margin-bottom:14px;">Quick Stats</p>
                    <?php
                        $avgStmt = $pdo->prepare("SELECT AVG(rating) as avg, MAX(reviewDate) as latest FROM tourguidereview WHERE touristID=?");
                        $avgStmt->execute([$touristID]);
                        $stats = $avgStmt->fetch();
                        $avg = round((float)($stats['avg']??0), 1);
                    ?>
                    <div style="display:flex;justify-content:center;gap:24px;">
                        <div>
                            <div style="font-size:1.6rem;font-weight:700;color:var(--primary-dark);"><?php echo $avg; ?></div>
                            <div style="font-size:.72rem;color:var(--text-light);">Avg. Rating</div>
                        </div>
                        <div style="width:1px;background:#f0f4f8;"></div>
                        <div>
                            <div style="font-size:1.6rem;font-weight:700;color:var(--primary-dark);"><?php echo $totalMyReviews; ?></div>
                            <div style="font-size:.72rem;color:var(--text-light);">Total Reviews</div>
                        </div>
                        <?php if (!empty($stats['latest'])): ?>
                        <div style="width:1px;background:#f0f4f8;"></div>
                        <div>
                            <div style="font-size:1rem;font-weight:700;color:var(--primary-dark);"><?php echo date('d M', strtotime($stats['latest'])); ?></div>
                            <div style="font-size:.72rem;color:var(--text-light);">Last Review</div>
                        </div>
                        <?php endif; ?>
                    </div>
                </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- RIGHT: Write Review Form -->
        <div>
            <div style="background:#fff;border-radius:18px;box-shadow:0 4px 24px rgba(0,0,0,.07);padding:36px 32px;">
                <h2 style="font-size:1.1rem;font-weight:700;color:var(--primary-dark);margin-bottom:22px;display:flex;align-items:center;gap:8px;"><i class="fas fa-pen" style="color:var(--primary);"></i> Share Your Experience</h2>

                <form method="POST" action="">
                    <?php echo csrfField(); ?>

                    <!-- Guide Select with photo -->
                    <div style="margin-bottom:18px;">
                        <label style="display:block;font-size:.75rem;font-weight:700;text-transform:uppercase;letter-spacing:.06em;color:var(--text-light);margin-bottom:8px;"><i class="fas fa-user-tie" style="color:var(--primary);margin-right:4px;"></i> Select Tour Guide</label>
                        <select name="guide_id" id="guideSelect" required style="width:100%;padding:12px 14px;border:1.5px solid #e2e8f0;border-radius:10px;font-size:.95rem;outline:none;background:#fff;cursor:pointer;box-sizing:border-box;">
                            <option value="">-- Choose a guide --</option>
                            <?php foreach ($allGuides as $g): ?>
                            <option value="<?php echo $g['tourID']; ?>"><?php echo htmlspecialchars($g['tourName']); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <!-- Star Rating -->
                    <div style="margin-bottom:18px;">
                        <label style="display:block;font-size:.75rem;font-weight:700;text-transform:uppercase;letter-spacing:.06em;color:var(--text-light);margin-bottom:8px;"><i class="fas fa-star" style="color:#f59e0b;margin-right:4px;"></i> Rating</label>
                        <div id="starRating" style="display:flex;gap:6px;">
                            <?php for ($i=1;$i<=5;$i++): ?>
                            <i class="fas fa-star" data-val="<?php echo $i; ?>" style="cursor:pointer;font-size:2rem;color:#d1d5db;transition:color .15s;" onmouseover="hoverStar(<?php echo $i; ?>)" onmouseout="resetStars()" onclick="selectStar(<?php echo $i; ?>)"></i>
                            <?php endfor; ?>
                        </div>
                        <input type="hidden" name="rating" id="ratingInput" value="5">
                    </div>

                    <!-- Review Text -->
                    <div style="margin-bottom:22px;">
                        <label style="display:block;font-size:.75rem;font-weight:700;text-transform:uppercase;letter-spacing:.06em;color:var(--text-light);margin-bottom:8px;"><i class="fas fa-comment" style="color:var(--primary);margin-right:4px;"></i> Your Review</label>
                        <textarea name="review" rows="5" placeholder="Share your experience with this guide — what made your trip special?" required style="width:100%;padding:12px 14px;border:1.5px solid #e2e8f0;border-radius:10px;font-size:.92rem;resize:vertical;outline:none;transition:border .2s;box-sizing:border-box;line-height:1.6;"></textarea>
                    </div>

                    <button type="submit" style="width:100%;padding:14px;background:linear-gradient(135deg,var(--primary),#2e7d4f);color:#fff;border:none;border-radius:12px;font-size:1rem;font-weight:700;cursor:pointer;display:flex;align-items:center;justify-content:center;gap:8px;letter-spacing:.02em;">
                        <i class="fas fa-paper-plane"></i> Submit Review
                    </button>
                </form>
            </div>
        </div>
    </div>
</div>
</section>

<script>
var selected = 5;
function hoverStar(v){document.querySelectorAll('#starRating i').forEach(function(s,i){s.style.color=i<v?'#f59e0b':'#d1d5db';});}
function resetStars(){document.querySelectorAll('#starRating i').forEach(function(s,i){s.style.color=i<selected?'#f59e0b':'#d1d5db';});}
function selectStar(v){selected=v;document.getElementById('ratingInput').value=v;resetStars();}
selectStar(5);
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>