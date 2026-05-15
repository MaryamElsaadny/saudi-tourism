<?php
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/translations.php';
require_once __DIR__ . '/../config/database.php';
requireRole('guide');

$pageTitle = t('guide_reviews_title');
$btConfirmed = bookingTripConfirmedPredicate($pdo, 'bt');
$guideID   = (int)getUserId();

// Reviews tourists wrote ABOUT this guide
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
$avgRating    = 0;
if ($totalReviews > 0) {
    $avgRating = array_sum(array_column($reviews, 'rating')) / $totalReviews;
}

// Tourists this guide has interacted with (private + group + chat)
$touristStmt = $pdo->prepare("
    SELECT DISTINCT t.touristID, t.touristName, t.touristPhoto,
           (SELECT reviewID FROM touristreview WHERE guideID=? AND touristID=t.touristID LIMIT 1) AS alreadyReviewedID,
           (SELECT rating   FROM touristreview WHERE guideID=? AND touristID=t.touristID LIMIT 1) AS myRating,
           (SELECT reviewBody FROM touristreview WHERE guideID=? AND touristID=t.touristID LIMIT 1) AS myReviewBody,
           (SELECT reviewDate FROM touristreview WHERE guideID=? AND touristID=t.touristID LIMIT 1) AS myReviewDate
    FROM tourist t
    WHERE t.touristID IN (
        SELECT touristID FROM requesttour WHERE guideID=? AND requestState='accepted'
        UNION
        SELECT bt.touristID FROM bookingtrip bt
        JOIN grouptrip gt ON gt.tripID=bt.tripID
        WHERE gt.guideID=? AND {$btConfirmed}
        UNION
        SELECT touristID FROM chat WHERE guideID=?
    )
    ORDER BY t.touristName ASC
");
$touristStmt->execute([$guideID, $guideID, $guideID, $guideID, $guideID, $guideID, $guideID]);
$myTourists = $touristStmt->fetchAll(PDO::FETCH_ASSOC);

$activeTab = isset($_GET['tab']) && $_GET['tab'] === 'rate' ? 'rate' : 'received';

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
.tab-bar{display:flex;border-bottom:2px solid #e5e7eb;margin-bottom:24px;}
.tab-btn{padding:11px 22px;font-size:.9rem;font-weight:700;border:none;background:none;cursor:pointer;color:#64748b;border-bottom:3px solid transparent;margin-bottom:-2px;transition:color .15s,border-color .15s;}
.tab-btn.active{color:var(--primary);border-bottom-color:var(--primary);}
.tab-panel{display:none;}.tab-panel.active{display:block;}
.tourist-card{background:#fff;border-radius:14px;box-shadow:0 2px 14px rgba(0,0,0,.07);padding:18px 20px;display:flex;align-items:center;gap:16px;margin-bottom:14px;}
.tourist-card-avatar{width:54px;height:54px;border-radius:50%;object-fit:cover;flex-shrink:0;background:linear-gradient(135deg,var(--primary),#2e7d4f);display:flex;align-items:center;justify-content:center;color:#fff;font-size:1.2rem;}
.rate-form{display:none;margin-top:14px;padding-top:14px;border-top:1px solid #f0f4f8;}
.rate-form.open{display:block;}
</style>

<div class="page-banner" style="background-image:url('<?php echo photoUrl("تقيماات السياح.jpeg"); ?>');background-size:cover;background-position:center;">
    <h1><?php echo t('guide_reviews_title'); ?></h1>
</div>

<section class="section" style="background:var(--bg-light);min-height:70vh;">
<div class="container" style="max-width:820px;">
    <a href="<?php echo $base; ?>/guide/index.php" class="btn btn-outline btn-sm" style="margin-bottom:20px;display:inline-flex;align-items:center;gap:8px;">
        <i class="fas fa-arrow-<?php echo isArabic() ? 'right' : 'left'; ?>"></i> <?php echo t('guide_reviews_dashboard'); ?>
    </a>

    <!-- Tab Bar -->
    <div class="tab-bar">
        <button class="tab-btn <?php echo $activeTab==='received'?'active':''; ?>" onclick="switchTab('received',this)">
            <i class="fas fa-comments" style="margin-right:6px;"></i><?php echo t('guide_reviews_received'); ?>
            <span style="background:#e5e7eb;color:#64748b;font-size:.7rem;padding:1px 7px;border-radius:10px;margin-left:6px;"><?php echo $totalReviews; ?></span>
        </button>
        <button class="tab-btn <?php echo $activeTab==='rate'?'active':''; ?>" onclick="switchTab('rate',this)">
            <i class="fas fa-star" style="margin-right:6px;color:#f59e0b;"></i><?php echo t('guide_reviews_rate'); ?>
            <span style="background:<?php echo count($myTourists)>0?'#d1fae5':'#e5e7eb'; ?>;color:<?php echo count($myTourists)>0?'#065f46':'#64748b'; ?>;font-size:.7rem;padding:1px 7px;border-radius:10px;margin-left:6px;"><?php echo count($myTourists); ?></span>
        </button>
    </div>

    <!-- Tab: Reviews I Received -->
    <div id="tab-received" class="tab-panel <?php echo $activeTab==='received'?'active':''; ?>">

    <!-- ===== OVERALL RATING CARD ===== -->
    <div class="rating-card">
        <div style="font-family:var(--font-display,serif);font-size:1.1rem;color:var(--primary-dark);margin-bottom:6px;">
            <i class="fas fa-star" style="color:#f59e0b;margin-right:6px;"></i><?php echo t('guide_reviews_overall'); ?>
        </div>
        <div class="rating-number"><?php echo $totalReviews > 0 ? number_format($avgRating, 1) : '&mdash;'; ?></div>
        <div class="rating-stars-big"><?php echo renderStarsR($avgRating); ?></div>
        <div class="rating-count"><?php echo sprintf(t('guide_reviews_based_on'), $totalReviews); ?></div>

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

    <!-- ===== CUSTOMER TESTIMONIALS ===== -->
    <div class="reviews-panel">
        <h3><i class="fas fa-comments" style="margin-right:8px;color:var(--secondary,#e5a95a);"></i><?php echo t('guide_reviews_testimonials'); ?></h3>

        <?php if (empty($reviews)): ?>
        <div class="empty-state" style="padding:40px 0;text-align:center;">
            <i class="fas fa-star" style="font-size:2.5rem;opacity:.2;display:block;margin-bottom:12px;color:var(--primary);"></i>
            <p style="color:var(--text-light);font-size:.9rem;"><?php echo t('guide_reviews_no_tourists_sub'); ?></p>
        </div>
        <?php else: ?>
        <div class="reviews-scroll">
            <?php foreach ($reviews as $r):
                $stars = max(0, min(5, (int)($r['rating'] ?? 5)));
            ?>
            <div class="review-item">
                <!-- Avatar -->
                <?php if (!empty($r['touristPhoto'])): ?>
                    <img src="<?php echo $base; ?>/uploads/profiles/<?php echo htmlspecialchars($r['touristPhoto']); ?>" alt="" class="review-avatar">
                <?php else: ?>
                    <div class="review-avatar"><i class="fas fa-user"></i></div>
                <?php endif; ?>

                <!-- Content -->
                <div class="review-body">
                    <div class="review-author"><?php echo htmlspecialchars($r['touristName'] ?? 'Anonymous'); ?></div>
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
    </div><!-- /tab-received -->

    <!-- Tab: Review Tourists -->
    <div id="tab-rate" class="tab-panel <?php echo $activeTab==='rate'?'active':''; ?>">
    <?php if (empty($myTourists)): ?>
    <div style="text-align:center;background:#fff;border-radius:18px;padding:60px 24px;box-shadow:0 4px 24px rgba(0,0,0,.07);">
        <i class="fas fa-users" style="font-size:3rem;color:#d1d5db;display:block;margin-bottom:16px;"></i>
        <h3 style="color:var(--text-light);font-weight:600;margin-bottom:10px;"><?php echo t('guide_reviews_no_tourists'); ?></h3>
        <p style="color:var(--text-light);font-size:.9rem;"><?php echo t('guide_reviews_no_tourists_sub'); ?></p>
    </div>
    <?php else: ?>
    <div>
        <?php foreach ($myTourists as $tc):
            $tid  = $tc['touristID'];
            $tpic = !empty($tc['touristPhoto']) ? $base.'/uploads/profiles/'.htmlspecialchars($tc['touristPhoto']) : null;
            $rated = !empty($tc['alreadyReviewedID']);
            $myR   = (int)($tc['myRating'] ?? 0);
            $myBody = $tc['myReviewBody'] ?? '';
            $myDate = $tc['myReviewDate'] ?? '';
        ?>
        <div class="tourist-card" id="tc-<?php echo $tid; ?>" style="flex-direction:column;align-items:stretch;">
            <div style="display:flex;align-items:center;gap:16px;">
                <?php if ($tpic): ?>
                <img src="<?php echo $tpic; ?>" class="tourist-card-avatar" alt="">
                <?php else: ?>
                <div class="tourist-card-avatar"><i class="fas fa-user"></i></div>
                <?php endif; ?>
                <div style="flex:1;min-width:0;">
                    <div style="font-weight:700;font-size:.95rem;color:var(--primary-dark);"><?php echo htmlspecialchars($tc['touristName']); ?></div>
                    <?php if ($rated): ?>
                    <div style="font-size:.78rem;color:#16a34a;margin-top:2px;display:flex;align-items:center;gap:6px;">
                        <div><i class="fas fa-check-circle" style="margin-right:3px;"></i><?php echo t('guide_reviews_rated'); ?></div>
                        <div><?php for($s=1;$s<=5;$s++): ?><i class="fas fa-star" style="color:<?php echo $s<=$myR?'#f59e0b':'#d1d5db'; ?>;font-size:.75rem;"></i><?php endfor; ?></div>
                        <?php if(!empty($myDate)): ?><div style="color:var(--text-light);margin-left:4px;">&bull; <?php echo date('M j, Y', strtotime($myDate)); ?></div><?php endif; ?>
                    </div>
                    <?php endif; ?>
                </div>
                <button onclick="toggleForm(<?php echo $tid; ?>, <?php echo $rated ? $myR : 5; ?>)" style="background:linear-gradient(135deg,var(--primary),#2e7d4f);color:#fff;border:none;border-radius:8px;padding:8px 16px;font-size:.82rem;font-weight:700;cursor:pointer;white-space:nowrap;flex-shrink:0;">
                    <i class="fas fa-star" style="margin-right:4px;"></i><?php echo $rated ? t('guide_reviews_edit_btn') : t('guide_reviews_rate_btn'); ?>
                </button>
            </div>
            <?php if ($rated && !empty($myBody)): ?>
            <div class="review-text" style="margin-top:12px;padding:12px;background:#f8fafc;border-radius:8px;border-left:3px solid #f59e0b;">
                &ldquo;<?php echo nl2br(htmlspecialchars($myBody)); ?>&rdquo;
            </div>
            <?php endif; ?>
        </div>
        <div class="rate-form" id="form-<?php echo $tid; ?>">
            <div style="background:#fff;border-radius:12px;padding:20px 22px;box-shadow:0 2px 12px rgba(0,0,0,.08);margin-bottom:16px;">
                <div style="display:flex;gap:6px;margin-bottom:12px;" id="stars-<?php echo $tid; ?>"></div>
                <textarea id="body-<?php echo $tid; ?>" rows="3" placeholder="<?php echo htmlspecialchars(t('guide_reviews_share_ph')); ?>" style="width:100%;padding:10px;border:1.5px solid #e2e8f0;border-radius:10px;font-size:.9rem;box-sizing:border-box;resize:vertical;"><?php echo htmlspecialchars($myBody); ?></textarea>
                <div style="display:flex;gap:10px;margin-top:10px;">
                    <button onclick="submitRating(<?php echo $tid; ?>)" style="background:linear-gradient(135deg,var(--primary),#2e7d4f);color:#fff;border:none;border-radius:8px;padding:10px 22px;font-weight:700;cursor:pointer;"><?php echo t('guide_reviews_submit'); ?></button>
                    <button onclick="toggleForm(<?php echo $tid; ?>, <?php echo $rated ? $myR : 5; ?>)" style="background:#f1f5f9;color:#64748b;border:none;border-radius:8px;padding:10px 16px;cursor:pointer;"><?php echo t('guide_reviews_cancel'); ?></button>
                </div>
                <div id="msg-<?php echo $tid; ?>" style="margin-top:8px;font-size:.88rem;font-weight:600;"></div>
            </div>
        </div>
        <?php endforeach; ?>
    </div>
    <?php endif; ?>
    </div><!-- /tab-rate -->

</div>
</section>

<script>
var BASE='<?php echo $base; ?>';
var starSel={};

function switchTab(tab,btn){
    document.querySelectorAll('.tab-panel').forEach(function(p){p.classList.remove('active');});
    document.querySelectorAll('.tab-btn').forEach(function(b){b.classList.remove('active');});
    document.getElementById('tab-'+tab).classList.add('active');
    btn.classList.add('active');
}

function toggleForm(tid, initialRating){
    var f=document.getElementById('form-'+tid);
    f.classList.toggle('open');
    if(f.classList.contains('open')){
        buildStars(tid, initialRating || 5);
    }
}

function buildStars(tid,sel){
    starSel[tid]=sel;
    var row=document.getElementById('stars-'+tid);if(!row)return;
    row.innerHTML='';
    for(var i=1;i<=5;i++){
        var s=document.createElement('i');
        s.className='fas fa-star';
        s.style.cssText='font-size:1.8rem;cursor:pointer;color:'+(i<=sel?'#f59e0b':'#d1d5db')+';transition:color .1s;';
        s.dataset.tid=tid;s.dataset.val=i;
        s.onclick=function(){buildStars(this.dataset.tid,parseInt(this.dataset.val));};
        s.onmouseover=function(){var v=parseInt(this.dataset.val),t=this.dataset.tid;document.querySelectorAll('#stars-'+t+' i').forEach(function(x){x.style.color=parseInt(x.dataset.val)<=v?'#f59e0b':'#d1d5db';});};
        s.onmouseout=function(){buildStars(this.dataset.tid,starSel[this.dataset.tid]||5);};
        row.appendChild(s);
    }
}

function submitRating(tid){
    var rating=starSel[tid]||5;
    var body=(document.getElementById('body-'+tid).value||'').trim();
    var msg=document.getElementById('msg-'+tid);
    if(body.length<3){msg.style.color='#dc2626';msg.textContent=<?php echo json_encode(t('guide_reviews_min_words')); ?>;return;}
    var fd=new FormData();
    fd.append('tourist_id',tid);fd.append('rating',rating);fd.append('body',body);
    fetch(BASE+'/guide/submit_tourist_review.php',{method:'POST',body:fd})
    .then(function(r){return r.json();})
    .then(function(d){
        msg.style.color=d.success?'#16a34a':'#dc2626';
        msg.textContent=d.message;
        if(d.success){
            setTimeout(function(){
                window.location.href = window.location.pathname + '?tab=rate';
            }, 1000);
        }
    });
}

// init stars for all tourist cards
document.querySelectorAll('[id^="stars-"]').forEach(function(el){
    var tid=el.id.replace('stars-','');buildStars(tid,5);
});
</script>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>