<?php
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../config/database.php';
requireRole('tourist');

$pageTitle = t('profile_banner');
$touristID = (int)getUserId();

$stmt = $pdo->prepare("SELECT * FROM tourist WHERE touristID = ? LIMIT 1");
$stmt->execute([$touristID]);
$tourist = $stmt->fetch(PDO::FETCH_ASSOC);
if (!$tourist) {
    header('Location: ' . $base . '/auth/logout.php');
    exit;
}

// All guides for the review dropdown
$allGuides = $pdo->query("SELECT tourID, tourName FROM tourguide ORDER BY tourName ASC")->fetchAll(PDO::FETCH_ASSOC);

require_once __DIR__ . '/../includes/header.php';
?>
<div class="page-banner" style="background-image:url('https://images.unsplash.com/photo-1519817914152-22d216bb9170?w=1200');background-size:cover;background-position:center;">
    <h1><?php echo t('profile_banner'); ?></h1>
</div>
<section class="section" style="background:var(--bg-light);min-height:70vh;">
<div class="container">
    <a href="<?php echo $base; ?>/tourist/index.php" class="btn btn-outline" style="margin-bottom:24px;display:inline-flex;align-items:center;gap:8px;font-size:.88rem;"><i class="fas fa-arrow-<?php echo $isRtl ? 'right' : 'left'; ?>"></i> <?php echo t('profile_dashboard_link'); ?></a>
    <style>
    .tourist-layout { display: grid; grid-template-columns: 1fr 1fr; gap: 28px; align-items: start; }
    .tourist-col { min-width: 0; }
    @media(max-width: 900px) { .tourist-layout { grid-template-columns: 1fr; } }
    </style>
    <div class="tourist-layout">

    <!-- ====== LEFT: Profile Form ====== -->
    <div class="tourist-col">
        <div style="position:relative;margin-top:65px;background:#fff;border-radius:18px;box-shadow:0 4px 24px rgba(0,0,0,.07);padding:75px 32px 36px;text-align:<?php echo $isRtl ? 'right' : 'left'; ?>;">
            
            <!-- OVERLAPPING AVATAR -->
            <div style="position:absolute;top:-65px;left:50%;transform:translateX(-50%);z-index:10;width:130px;height:130px;border-radius:50%;background:#fff;box-shadow:0 10px 30px rgba(0,0,0,.15);display:flex;align-items:center;justify-content:center;">
                <div style="position:relative;width:116px;height:116px;">
                    <?php if (!empty($tourist['touristPhoto'])): ?>
                        <img id="avatarPreview" src="<?php echo $base; ?>/uploads/profiles/<?php echo htmlspecialchars($tourist['touristPhoto']); ?>" alt="Avatar" style="width:116px;height:116px;border-radius:50%;object-fit:cover;display:block;">
                    <?php
else: ?>
                        <div id="avatarPreview" style="width:116px;height:116px;border-radius:50%;background:linear-gradient(135deg,#7c3aed,#a78bfa);display:flex;align-items:center;justify-content:center;font-size:2.5rem;color:#fff;">
                            <i class="fas fa-user"></i>
                        </div>
                    <?php
endif; ?>
                    <label for="avatarInput" style="position:absolute;bottom:0;<?php echo $isRtl ? 'left' : 'right'; ?>:0;width:32px;height:32px;border-radius:50%;background:var(--primary);color:#fff;display:flex;align-items:center;justify-content:center;cursor:pointer;box-shadow:0 2px 8px rgba(0,0,0,.2);font-size:.85rem;border:2px solid #fff;" title="<?php echo t('profile_avatar_change'); ?>"><i class="fas fa-camera"></i></label>
                </div>
            </div>

            <div style="text-align:center;margin-bottom:30px;padding-right:0;">
                <div style="font-size:1.35rem;font-weight:700;color:var(--primary-dark);"><?php echo htmlspecialchars($tourist['touristName']); ?></div>
                <div style="font-size:.88rem;color:var(--text-light);margin-top:3px;"><?php echo htmlspecialchars($tourist['touristEmail']); ?></div>
                <div style="display:flex;justify-content:center;gap:8px;flex-wrap:wrap;margin-top:10px;">
                    <?php if (!empty($tourist['touristPhone'])): ?><span style="background:var(--bg-light);border-radius:20px;padding:4px 12px;font-size:.78rem;font-weight:500;"><i class="fas fa-phone" style="color:var(--primary);margin-<?php echo $isRtl ? 'left' : 'right'; ?>:4px;"></i><?php echo htmlspecialchars($tourist['touristPhone']); ?></span><?php
endif; ?>
                    <?php if (!empty($tourist['Gender'])): ?><span style="background:var(--bg-light);border-radius:20px;padding:4px 12px;font-size:.78rem;font-weight:500;"><i class="fas fa-venus-mars" style="color:var(--primary);margin-<?php echo $isRtl ? 'left' : 'right'; ?>:4px;"></i><?php echo htmlspecialchars($tourist['Gender']); ?></span><?php
endif; ?>
                    <?php if (!empty($tourist['Nationality'])): ?><span style="background:var(--bg-light);border-radius:20px;padding:4px 12px;font-size:.78rem;font-weight:500;"><i class="fas fa-globe" style="color:var(--primary);margin-<?php echo $isRtl ? 'left' : 'right'; ?>:4px;"></i><?php echo htmlspecialchars($tourist['Nationality']); ?></span><?php
endif; ?>
                </div>
            </div>
            
            <form id="profileForm" enctype="multipart/form-data">
                <input type="file" id="avatarInput" name="avatar" accept="image/*" style="display:none;">
                <div style="margin-bottom:16px;">
                    <label style="display:block;font-size:.72rem;font-weight:700;text-transform:uppercase;letter-spacing:.06em;color:var(--text-light);margin-bottom:6px;"><?php echo t('profile_label_name'); ?></label>
                    <input type="text" name="name" value="<?php echo htmlspecialchars($tourist['touristName']); ?>" maxlength="100" required style="width:100%;padding:12px 14px;border:1.5px solid #e2e8f0;border-radius:10px;font-size:.95rem;outline:none;transition:border .2s;box-sizing:border-box;text-align:<?php echo $isRtl ? 'left' : 'right'; ?>;">
                </div>
                <div style="margin-bottom:16px;">
                    <label style="display:block;font-size:.72rem;font-weight:700;text-transform:uppercase;letter-spacing:.06em;color:var(--text-light);margin-bottom:6px;"><?php echo t('profile_label_bio'); ?></label>
                    <textarea name="bio" rows="3" style="width:100%;padding:12px 14px;border:1.5px solid #e2e8f0;border-radius:10px;font-size:.95rem;resize:vertical;outline:none;transition:border .2s;box-sizing:border-box;text-align:<?php echo $isRtl ? 'left' : 'right'; ?>;"><?php echo htmlspecialchars($tourist['touristBio'] ?? ''); ?></textarea>
                </div>
                <div style="margin-bottom:20px;">
                    <label style="display:block;font-size:.72rem;font-weight:700;text-transform:uppercase;letter-spacing:.06em;color:var(--text-light);margin-bottom:6px;"><?php echo t('profile_label_phone'); ?></label>
                    <input type="text" name="phone" value="<?php echo htmlspecialchars($tourist['touristPhone'] ?? ''); ?>" style="width:100%;padding:12px 14px;border:1.5px solid #e2e8f0;border-radius:10px;font-size:.95rem;outline:none;transition:border .2s;box-sizing:border-box;text-align:<?php echo $isRtl ? 'left' : 'right'; ?>;">
                </div>
                <button id="saveBtn" type="submit" style="width:100%;padding:14px;background:linear-gradient(135deg,#7c3aed,#a78bfa);color:#fff;border:none;border-radius:12px;font-size:1rem;font-weight:600;cursor:pointer;display:flex;align-items:center;justify-content:center;gap:8px;">
                    <?php echo t('profile_btn_update'); ?> <i class="fas fa-save" style="<?php echo $isRtl ? 'margin-right' : 'margin-left'; ?>:6px;"></i>
                </button>
            </form>
        </div>
    </div>
    <!-- ====== RIGHT: Write Review ====== -->
    <div class="tourist-col">
        <div style="margin-top:65px;background:#fff;border-radius:18px;box-shadow:0 4px 24px rgba(0,0,0,.07);padding:36px 32px;text-align:<?php echo $isRtl ? 'right' : 'left'; ?>;">
            <h2 style="font-size:1.1rem;font-weight:700;color:var(--primary-dark);margin-bottom:22px;display:flex;align-items:center;gap:8px;justify-content:<?php echo $isRtl ? 'flex-start' : 'flex-start'; ?>;">
                 <?php echo t('profile_rate_title'); ?> <i class="fas fa-star" style="color:#f59e0b;<?php echo $isRtl ? 'margin-right' : 'margin-left'; ?>:8px;"></i>
            </h2>

            <!-- Guide Select -->
            <div style="margin-bottom:18px;">
                <label style="display:flex;align-items:center;justify-content:<?php echo $isRtl ? 'flex-start' : 'flex-start'; ?>;font-size:.75rem;font-weight:700;text-transform:uppercase;letter-spacing:.06em;color:var(--text-light);margin-bottom:8px;"><?php echo t('profile_rate_guide_lbl'); ?> <i class="fas fa-user-tie" style="color:var(--primary);<?php echo $isRtl ? 'margin-right' : 'margin-left'; ?>:6px;"></i></label>
                <select id="rv_guide" style="width:100%;padding:12px 14px;border:1.5px solid #e2e8f0;border-radius:10px;font-size:.95rem;outline:none;background:#fff;box-sizing:border-box;text-align:<?php echo $isRtl ? 'right' : 'left'; ?>;">
                    <option value=""><?php echo t('profile_rate_choose_ph'); ?></option>
                    <?php foreach ($allGuides as $g): ?>
                    <option value="<?php echo $g['tourID']; ?>"><?php echo htmlspecialchars($g['tourName']); ?></option>
                    <?php
endforeach; ?>
                </select>
            </div>

            <!-- Star Rating -->
            <div style="margin-bottom:18px;">
                <label style="display:flex;align-items:center;justify-content:<?php echo $isRtl ? 'flex-start' : 'flex-start'; ?>;font-size:.75rem;font-weight:700;text-transform:uppercase;letter-spacing:.06em;color:var(--text-light);margin-bottom:8px;"><?php echo t('profile_rate_rating_lbl'); ?> <i class="fas fa-star" style="color:#f59e0b;<?php echo $isRtl ? 'margin-right' : 'margin-left'; ?>:6px;"></i></label>
                <div id="starPicker" style="display:flex;gap:8px;justify-content:<?php echo $isRtl ? 'flex-start' : 'flex-start'; ?>;flex-direction:row<?php echo $isRtl ? '' : '-reverse'; ?>;">
                    <i class="fas fa-star rv-star" data-v="5" style="font-size:1.9rem;cursor:pointer;color:#d1d5db;transition:color .15s;"></i>
                    <i class="fas fa-star rv-star" data-v="4" style="font-size:1.9rem;cursor:pointer;color:#d1d5db;transition:color .15s;"></i>
                    <i class="fas fa-star rv-star" data-v="3" style="font-size:1.9rem;cursor:pointer;color:#d1d5db;transition:color .15s;"></i>
                    <i class="fas fa-star rv-star" data-v="2" style="font-size:1.9rem;cursor:pointer;color:#d1d5db;transition:color .15s;"></i>
                    <i class="fas fa-star rv-star" data-v="1" style="font-size:1.9rem;cursor:pointer;color:#d1d5db;transition:color .15s;"></i>
                </div>
                <!-- We handled visual reverse via flex-direction-reverse, but logic stays the same -->
                <input type="hidden" id="rv_rating" value="5">
            </div>

            <!-- Comment -->
            <div style="margin-bottom:22px;">
                <label style="display:flex;align-items:center;justify-content:<?php echo $isRtl ? 'flex-start' : 'flex-start'; ?>;font-size:.75rem;font-weight:700;text-transform:uppercase;letter-spacing:.06em;color:var(--text-light);margin-bottom:8px;"><?php echo t('profile_rate_review_lbl'); ?> <i class="fas fa-comment" style="color:var(--primary);<?php echo $isRtl ? 'margin-right' : 'margin-left'; ?>:6px;"></i></label>
                <textarea id="rv_body" rows="5" placeholder="<?php echo t('profile_rate_review_ph'); ?>" style="width:100%;padding:12px 14px;border:1.5px solid #e2e8f0;border-radius:10px;font-size:.92rem;resize:vertical;outline:none;box-sizing:border-box;line-height:1.6;text-align:<?php echo $isRtl ? 'right' : 'left'; ?>;"></textarea>
            </div>

            <!-- Buttons row -->
            <div style="display:flex;gap:10px;">
                <button onclick="openModal()" style="padding:13px 18px;background:linear-gradient(135deg,#f59e0b,#fbbf24);color:#fff;border:none;border-radius:10px;font-size:.88rem;font-weight:700;cursor:pointer;display:flex;align-items:center;gap:6px;white-space:nowrap;">
                    <?php echo t('profile_rate_my_reviews_btn'); ?> <i class="fas fa-list-ul" style="margin-left:6px;"></i>
                </button>
                <button id="rv_submitBtn" onclick="submitReview()" style="flex:1;padding:13px;background:linear-gradient(135deg,var(--primary),#2e7d4f);color:#fff;border:none;border-radius:10px;font-size:.95rem;font-weight:700;cursor:pointer;display:flex;align-items:center;justify-content:center;gap:8px;">
                    <?php echo t('profile_rate_submit_btn'); ?> <i class="fas fa-paper-plane" style="margin-left:6px;"></i>
                </button>
            </div>

            <!-- Inline toast -->
            <div id="rv_toast" style="display:none;margin-top:14px;padding:12px 16px;border-radius:10px;font-size:.88rem;font-weight:600;"></div>
        </div>
    </div>

    </div><!-- /grid -->
</div></section>
<!-- ====== REVIEWS MODAL ====== -->
<div id="reviewsModal" style="display:none;position:fixed;inset:0;z-index:9998;background:rgba(0,0,0,.5);backdrop-filter:blur(4px);justify-content:center;align-items:center;padding:20px;">
    <div style="background:#fff;border-radius:20px;width:100%;max-width:720px;max-height:88vh;display:flex;flex-direction:column;box-shadow:0 20px 60px rgba(0,0,0,.25);overflow:hidden;">
        <!-- Modal Header -->
        <div style="padding:22px 28px;border-bottom:1px solid #f0f4f8;display:flex;align-items:center;justify-content:space-between;flex-shrink:0;">
            <h3 style="font-size:1.1rem;font-weight:700;color:var(--primary-dark);margin:0;display:flex;align-items:center;gap:8px;"><i class="fas fa-star" style="color:#f59e0b;"></i> <?php echo t('profile_modal_my_reviews'); ?></h3>
            <button onclick="closeModal()" style="width:34px;height:34px;border-radius:50%;border:none;background:#f1f5f9;cursor:pointer;font-size:1rem;color:#64748b;display:flex;align-items:center;justify-content:center;transition:background .2s;"><i class="fas fa-times"></i></button>
        </div>
        <!-- Modal Body (scrollable) -->
        <div id="modalBody" style="padding:22px 28px;overflow-y:auto;flex:1;">
            <div id="modalLoader" style="text-align:center;padding:40px;color:var(--text-light);">
                <i class="fas fa-spinner fa-spin" style="font-size:1.6rem;margin-bottom:10px;display:block;color:var(--primary);"></i><?php echo t('profile_modal_loading'); ?>
            </div>
            <div id="modalReviews" style="display:flex;flex-direction:column;gap:14px;"></div>
        </div>
    </div>
</div>

<!-- ====== EDIT MODAL ====== -->
<div id="editModal" style="display:none;position:fixed;inset:0;z-index:9999;background:rgba(0,0,0,.55);backdrop-filter:blur(4px);justify-content:center;align-items:center;padding:20px;">
    <div style="background:#fff;border-radius:16px;width:100%;max-width:480px;padding:28px 28px 24px;box-shadow:0 16px 50px rgba(0,0,0,.25);">
        <h3 style="font-size:1rem;font-weight:700;color:var(--primary-dark);margin-bottom:18px;display:flex;align-items:center;gap:8px;">
            <i class="fas fa-pen" style="color:var(--primary);"></i> <?php echo t('profile_edit_title'); ?>
            <button onclick="closeEdit()" style="margin-left:auto;width:30px;height:30px;border-radius:50%;border:none;background:#f1f5f9;cursor:pointer;font-size:.9rem;color:#64748b;"><i class="fas fa-times"></i></button>
        </h3>
        <input type="hidden" id="edit_rid">
        <!-- Stars -->
        <div style="margin-bottom:14px;">
            <label style="display:block;font-size:.75rem;font-weight:700;text-transform:uppercase;letter-spacing:.06em;color:var(--text-light);margin-bottom:8px;"><?php echo t('profile_rate_rating_lbl'); ?></label>
            <div id="editStarPicker" style="display:flex;gap:8px;">
                <i class="fas fa-star e-star" data-v="1" style="font-size:1.7rem;cursor:pointer;color:#d1d5db;transition:color .15s;"></i>
                <i class="fas fa-star e-star" data-v="2" style="font-size:1.7rem;cursor:pointer;color:#d1d5db;transition:color .15s;"></i>
                <i class="fas fa-star e-star" data-v="3" style="font-size:1.7rem;cursor:pointer;color:#d1d5db;transition:color .15s;"></i>
                <i class="fas fa-star e-star" data-v="4" style="font-size:1.7rem;cursor:pointer;color:#d1d5db;transition:color .15s;"></i>
                <i class="fas fa-star e-star" data-v="5" style="font-size:1.7rem;cursor:pointer;color:#d1d5db;transition:color .15s;"></i>
            </div>
            <input type="hidden" id="edit_rating" value="5">
        </div>
        <!-- Textarea -->
        <div style="margin-bottom:18px;">
            <label style="display:block;font-size:.75rem;font-weight:700;text-transform:uppercase;letter-spacing:.06em;color:var(--text-light);margin-bottom:8px;"><?php echo t('profile_rate_review_lbl'); ?></label>
            <textarea id="edit_body" rows="4" style="width:100%;padding:12px 14px;border:1.5px solid #e2e8f0;border-radius:10px;font-size:.92rem;resize:vertical;outline:none;box-sizing:border-box;"></textarea>
        </div>
        <button onclick="saveEdit()" id="editSaveBtn" style="width:100%;padding:13px;background:linear-gradient(135deg,var(--primary),#2e7d4f);color:#fff;border:none;border-radius:10px;font-size:.95rem;font-weight:700;cursor:pointer;display:flex;align-items:center;justify-content:center;gap:8px;">
            <i class="fas fa-save"></i> <?php echo t('profile_edit_save_btn'); ?>
        </button>
    </div>
</div>

<!-- Profile AJAX toast -->
<div id="prof_toast" style="position:fixed;bottom:28px;right:28px;padding:14px 22px;border-radius:12px;font-weight:600;font-size:.9rem;color:#fff;z-index:9997;opacity:0;pointer-events:none;transition:opacity .4s;box-shadow:0 4px 20px rgba(0,0,0,.15);"></div><script>
(function(){
'use strict';
var BASE = '<?php echo $base; ?>';

/* ======= Profile Update ======= */
var avatarInput = document.getElementById('avatarInput');
var avatarPreview = document.getElementById('avatarPreview');
if(avatarInput){
    avatarInput.addEventListener('change',function(){
        var f=this.files[0]; if(!f) return;
        var r=new FileReader();
        r.onload=function(e){
            if(avatarPreview.tagName==='DIV'){
                var img=document.createElement('img');
                img.id='avatarPreview';img.alt='Avatar';
                img.style.cssText='width:130px;height:130px;border-radius:50%;object-fit:cover;border:4px solid var(--bg-light);box-shadow:0 4px 20px rgba(0,0,0,.12);display:block;';
                avatarPreview.parentNode.replaceChild(img,avatarPreview);
                avatarPreview=img;
            }
            avatarPreview.src=e.target.result;
        };
        r.readAsDataURL(f);
    });
}
function showProfToast(msg,type){
    var t=document.getElementById('prof_toast');
    t.textContent=msg;
    t.style.background=type==='success'?'#22c55e':'#ef4444';
    t.style.opacity='1';t.style.pointerEvents='auto';
    setTimeout(function(){t.style.opacity='0';t.style.pointerEvents='none';},3500);
}
var profForm=document.getElementById('profileForm');
var saveBtn=document.getElementById('saveBtn');
if(profForm){
    profForm.addEventListener('submit',function(e){
        e.preventDefault();
        saveBtn.disabled=true;saveBtn.innerHTML='<i class="fas fa-spinner fa-spin"></i> ' + '<?php echo t('profile_saving'); ?>';
        fetch(BASE+'/tourist/update_profile.php',{method:'POST',body:new FormData(profForm)})
        .then(function(r){return r.json();})
        .then(function(d){
            saveBtn.disabled=false;saveBtn.innerHTML='<i class="fas fa-save"></i> ' + '<?php echo t('profile_btn_update'); ?>';
            showProfToast(d.message||(d.success?'<?php echo t('profile_saved'); ?>':'<?php echo t('profile_failed'); ?>'),d.success?'success':'error');
            if(d.success&&d.name){
                var tog=document.querySelector('.nav-user-toggle');
                if(tog){var nodes=tog.childNodes;for(var i=0;i<nodes.length;i++){if(nodes[i].nodeType===3&&nodes[i].textContent.trim().length>0){nodes[i].textContent=' '+d.name+' ';break;}}}
            }
        })
        .catch(function(){saveBtn.disabled=false;saveBtn.innerHTML='<i class="fas fa-save"></i> ' + '<?php echo t('profile_btn_update'); ?>';showProfToast('<?php echo t('profile_connection_error'); ?>','error');});
    });
}

/* ======= Write Review Stars ======= */
var rvSelected=5;
function rvColor(sel){document.querySelectorAll('.rv-star').forEach(function(s){s.style.color=parseInt(s.dataset.v)<=sel?'#f59e0b':'#d1d5db';});}
document.querySelectorAll('.rv-star').forEach(function(s){
    s.addEventListener('mouseover',function(){rvColor(parseInt(this.dataset.v));});
    s.addEventListener('mouseout',function(){rvColor(rvSelected);});
    s.addEventListener('click',function(){rvSelected=parseInt(this.dataset.v);document.getElementById('rv_rating').value=rvSelected;rvColor(rvSelected);});
});
rvColor(5);

/* ======= Submit Review (AJAX) ======= */
window.submitReview=function(){
    var guide=document.getElementById('rv_guide').value;
    var body=document.getElementById('rv_body').value.trim();
    var rating=document.getElementById('rv_rating').value;
    var toast=document.getElementById('rv_toast');
    if(!guide||!body){
        toast.textContent='<?php echo t('profile_fill_fields'); ?>';
        toast.style.background='#fee2e2';toast.style.color='#991b1b';toast.style.display='block';
        setTimeout(function(){toast.style.display='none';},3000);return;
    }
    var btn=document.getElementById('rv_submitBtn');
    btn.disabled=true;btn.innerHTML='<i class="fas fa-spinner fa-spin"></i> ' + '<?php echo t('profile_submitting'); ?>';
    var fd=new FormData();
    fd.append('action','submit');fd.append('guide_id',guide);fd.append('body',body);fd.append('rating',rating);
    fetch(BASE+'/tourist/ajax_review.php',{method:'POST',body:fd})
    .then(function(r){return r.json();})
    .then(function(d){
        btn.disabled=false;btn.innerHTML='<i class="fas fa-paper-plane"></i> ' + '<?php echo t('profile_rate_submit_btn'); ?>';
        toast.textContent=d.message;
        if(d.success){
            toast.style.background='#d1fae5';toast.style.color='#065f46';
            document.getElementById('rv_body').value='';
            document.getElementById('rv_guide').value='';
            rvSelected=5;rvColor(5);
        } else {toast.style.background='#fee2e2';toast.style.color='#991b1b';}
        toast.style.display='block';
        setTimeout(function(){toast.style.display='none';},3500);
    })
    .catch(function(){btn.disabled=false;btn.innerHTML='<i class="fas fa-paper-plane"></i> Submit Review';});
};

/* ======= Modal Open / Close ======= */
window.openModal=function(){
    var m=document.getElementById('reviewsModal');
    m.style.display='flex';
    document.body.style.overflow='hidden';
    loadReviews();
};
window.closeModal=function(){
    document.getElementById('reviewsModal').style.display='none';
    document.body.style.overflow='';
};
document.getElementById('reviewsModal').addEventListener('click',function(e){if(e.target===this)closeModal();});

function starsHtml(r){var h='';for(var i=1;i<=5;i++)h+='<i class="fas fa-star" style="color:'+(i<=r?'#f59e0b':'#d1d5db')+';font-size:.9rem;"></i>';return h;}

function loadReviews(){
    var body=document.getElementById('modalReviews');
    var loader=document.getElementById('modalLoader');
    body.innerHTML='';loader.style.display='block';
    fetch(BASE+'/tourist/ajax_review.php?action=load')
    .then(function(r){return r.json();})
    .then(function(d){
        loader.style.display='none';
        if(!d.success||!d.reviews.length){
            body.innerHTML='<div style="text-align:center;padding:40px;color:var(--text-light);"><i class="fas fa-star" style="font-size:2rem;opacity:.2;display:block;margin-bottom:12px;"></i><p><?php echo t('profile_modal_no_reviews'); ?></p></div>';
            return;
        }
        d.reviews.forEach(function(rev){
            var photo=rev.tourPhoto?'<img src="'+BASE+'/uploads/profiles/'+rev.tourPhoto+'" style="width:44px;height:44px;border-radius:50%;object-fit:cover;flex-shrink:0;">':'<div style="width:44px;height:44px;border-radius:50%;background:linear-gradient(135deg,var(--primary),#2e7d4f);display:flex;align-items:center;justify-content:center;flex-shrink:0;"><i class=\"fas fa-user-tie\" style=\"color:#fff;\"></i></div>';
            var card=document.createElement('div');
            card.style.cssText='border:1.5px solid #f0f4f8;border-radius:12px;padding:16px 18px;';
            card.innerHTML='<div style="display:flex;align-items:center;gap:12px;margin-bottom:10px;">'+photo+'<div><div style="font-weight:700;font-size:.95rem;color:var(--text-dark);">'+rev.tourName+'</div><div>'+starsHtml(parseInt(rev.rating))+'</div></div><div style="<?php echo $isRtl ? 'margin-right' : 'margin-left'; ?>:auto;font-size:.75rem;color:var(--text-light);">'+rev.reviewDate+'</div></div><p style="font-size:.88rem;color:#4b5563;margin:0 0 10px;line-height:1.6;padding:12px;background:#f9fafb;border-radius:8px;">'+escHtml(rev.reviewBody)+'</p><button onclick="openEdit('+rev.reviewID+','+rev.rating+',\''+escAttr(rev.reviewBody)+'\')" style="font-size:.8rem;padding:7px 14px;border:1.5px solid var(--primary);border-radius:8px;background:#fff;color:var(--primary);cursor:pointer;font-weight:600;"><i class="fas fa-pen" style="<?php echo $isRtl ? 'margin-left' : 'margin-right'; ?>:4px;"></i><?php echo t('edit_btn'); ?></button>';
            body.appendChild(card);
        });
    })
    .catch(function(){loader.style.display='none';body.innerHTML='<p style="color:red;">Failed to load reviews.</p>';});
}

function escHtml(s){return s.replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/\n/g,'<br>');}
function escAttr(s){return s.replace(/\\/g,'\\\\').replace(/'/g,"\\'").replace(/\n/g,'\\n');}

/* ======= Edit Modal ======= */
var eSelected=5;
function eColor(sel){document.querySelectorAll('.e-star').forEach(function(s){s.style.color=parseInt(s.dataset.v)<=sel?'#f59e0b':'#d1d5db';});}
document.querySelectorAll('.e-star').forEach(function(s){
    s.addEventListener('mouseover',function(){eColor(parseInt(this.dataset.v));});
    s.addEventListener('mouseout',function(){eColor(eSelected);});
    s.addEventListener('click',function(){eSelected=parseInt(this.dataset.v);document.getElementById('edit_rating').value=eSelected;eColor(eSelected);});
});

window.openEdit=function(rid,rating,body){
    eSelected=rating;
    document.getElementById('edit_rid').value=rid;
    document.getElementById('edit_body').value=body.replace(/\\n/g,'\n');
    document.getElementById('edit_rating').value=rating;
    eColor(rating);
    document.getElementById('editModal').style.display='flex';
};
window.closeEdit=function(){document.getElementById('editModal').style.display='none';};
document.getElementById('editModal').addEventListener('click',function(e){if(e.target===this)closeEdit();});

window.saveEdit=function(){
    var btn=document.getElementById('editSaveBtn');
    btn.disabled=true;btn.innerHTML='<i class="fas fa-spinner fa-spin"></i> ' + '<?php echo t('profile_saving'); ?>';
    var fd=new FormData();
    fd.append('action','edit');
    fd.append('review_id',document.getElementById('edit_rid').value);
    fd.append('body',document.getElementById('edit_body').value.trim());
    fd.append('rating',document.getElementById('edit_rating').value);
    fetch(BASE+'/tourist/ajax_review.php',{method:'POST',body:fd})
    .then(function(r){return r.json();})
    .then(function(d){
        btn.disabled=false;btn.innerHTML='<i class="fas fa-save"></i> ' + '<?php echo t('profile_edit_save_btn'); ?>';
        if(d.success){closeEdit();loadReviews();}
        else{alert(d.message);}
    })
    .catch(function(){btn.disabled=false;btn.innerHTML='<i class="fas fa-save"></i> Save Changes';});
};

}());
</script>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>