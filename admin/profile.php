<?php
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../config/database.php';
requireRole('admin');

$pageTitle = 'My Profile';
$adminID   = (int)getUserId();

$stmt = $pdo->prepare("SELECT * FROM admin WHERE adminID = ? LIMIT 1");
$stmt->execute([$adminID]);
$admin = $stmt->fetch(PDO::FETCH_ASSOC);
if (!$admin) { header('Location: ' . $base . '/auth/logout.php'); exit; }

// System stats for left panel
$stats = [
    ['icon'=>'fa-users',          'label'=>'Tourists',      'val'=>$pdo->query("SELECT COUNT(*) FROM tourist")->fetchColumn()],
    ['icon'=>'fa-user-tie',       'label'=>'Tour Guides',   'val'=>$pdo->query("SELECT COUNT(*) FROM tourguide")->fetchColumn()],
    ['icon'=>'fa-map-marked-alt', 'label'=>'Places',        'val'=>$pdo->query("SELECT COUNT(*) FROM place")->fetchColumn()],
    ['icon'=>'fa-calendar-alt',   'label'=>'Events',        'val'=>$pdo->query("SELECT COUNT(*) FROM event")->fetchColumn()],
    ['icon'=>'fa-images',         'label'=>'Photos',        'val'=>$pdo->query("SELECT COUNT(*) FROM photo")->fetchColumn()],
    ['icon'=>'fa-comments',       'label'=>'Reviews',       'val'=>$pdo->query("SELECT COUNT(*) FROM tourguidereview")->fetchColumn()],
];

// Recent activity: latest 5 tourists registered
$recent = $pdo->query("SELECT touristName, touristEmail, Gender FROM tourist ORDER BY touristID DESC LIMIT 5")->fetchAll(PDO::FETCH_ASSOC);

require_once __DIR__ . '/../includes/header.php';
?>
<div class="page-banner" style="background-image:url('https://images.unsplash.com/photo-1586724237569-f3d0c1dee8c6?w=1200');background-size:cover;background-position:center;">
    <h1>My Profile</h1>
</div>
<section class="section" style="background:var(--bg-light);min-height:70vh;">
<div class="container">
    <a href="<?php echo $base; ?>/admin/index.php" class="btn btn-outline" style="margin-bottom:24px;display:inline-flex;align-items:center;gap:8px;font-size:.88rem;"><i class="fas fa-arrow-left"></i> Dashboard</a>
    <div style="display:grid;grid-template-columns:1fr 1fr;gap:28px;align-items:start;">    <!-- RIGHT: Admin Info Form -->
    <div>
        <div style="background:#fff;border-radius:18px;box-shadow:0 4px 24px rgba(0,0,0,.07);padding:36px 32px;">
            <!-- Avatar -->
            <div style="text-align:center;margin-bottom:24px;position:relative;display:inline-block;left:50%;transform:translateX(-50%);">
                <?php if (!empty($admin['adminPhoto'])): ?>
                    <img id="avatarPreview" src="<?php echo $base; ?>/uploads/profiles/<?php echo htmlspecialchars($admin['adminPhoto']); ?>" alt="Avatar" style="width:130px;height:130px;border-radius:50%;object-fit:cover;border:4px solid var(--bg-light);box-shadow:0 4px 20px rgba(0,0,0,.12);display:block;">
                <?php else: ?>
                    <div id="avatarPreview" style="width:130px;height:130px;border-radius:50%;background:linear-gradient(135deg,var(--primary),var(--secondary,#e5a95a));display:flex;align-items:center;justify-content:center;font-size:3rem;color:#fff;box-shadow:0 4px 20px rgba(0,0,0,.12);">
                        <i class="fas fa-user-shield"></i>
                    </div>
                <?php endif; ?>
                <label for="avatarInput" style="position:absolute;bottom:4px;right:4px;width:34px;height:34px;border-radius:50%;background:var(--primary);color:#fff;display:flex;align-items:center;justify-content:center;cursor:pointer;box-shadow:0 2px 8px rgba(0,0,0,.2);font-size:.9rem;" title="Change photo"><i class="fas fa-camera"></i></label>
            </div>
            <div style="text-align:center;margin-bottom:20px;">
                <div style="font-size:1.35rem;font-weight:700;color:var(--primary-dark);"><?php echo htmlspecialchars($admin['adminName']); ?></div>
                <div style="font-size:.88rem;color:var(--text-light);margin-top:3px;"><?php echo htmlspecialchars($admin['adminEmail']); ?></div>
                <span style="display:inline-block;background:linear-gradient(135deg,#1a5c2e,#2e7d4f);color:#fff;font-size:.72rem;font-weight:700;padding:3px 12px;border-radius:20px;margin-top:8px;letter-spacing:.06em;"><i class="fas fa-shield-alt" style="margin-right:4px;"></i>ADMINISTRATOR</span>
            </div>
            <form id="profileForm" enctype="multipart/form-data">
                <input type="file" id="avatarInput" name="avatar" accept="image/*" style="display:none;">
                <div style="margin-bottom:16px;">
                    <label style="display:block;font-size:.75rem;font-weight:700;text-transform:uppercase;letter-spacing:.06em;color:var(--text-light);margin-bottom:6px;">Full Name</label>
                    <input type="text" name="name" value="<?php echo htmlspecialchars($admin['adminName']); ?>" placeholder="Your full name" maxlength="100" required style="width:100%;padding:12px 14px;border:1.5px solid #e2e8f0;border-radius:10px;font-size:.95rem;outline:none;transition:border .2s;box-sizing:border-box;">
                </div>
                <div style="margin-bottom:20px;">
                    <label style="display:block;font-size:.75rem;font-weight:700;text-transform:uppercase;letter-spacing:.06em;color:var(--text-light);margin-bottom:6px;">Short Bio</label>
                    <textarea name="bio" rows="4" placeholder="Write a short description about yourself..." style="width:100%;padding:12px 14px;border:1.5px solid #e2e8f0;border-radius:10px;font-size:.95rem;resize:vertical;outline:none;transition:border .2s;box-sizing:border-box;"><?php echo htmlspecialchars($admin['adminBio'] ?? ''); ?></textarea>
                </div>
                <button id="saveBtn" type="submit" style="width:100%;padding:14px;background:linear-gradient(135deg,var(--primary),#2e7d4f);color:#fff;border:none;border-radius:12px;font-size:1rem;font-weight:600;cursor:pointer;display:flex;align-items:center;justify-content:center;gap:8px;letter-spacing:.02em;transition:opacity .2s;">
                    <i class="fas fa-save"></i> Update Profile
                </button>
            </form>
        </div>
    </div>    <!-- LEFT: System Stats & Recent Users -->
    <div>
        <div style="background:#fff;border-radius:18px;box-shadow:0 4px 24px rgba(0,0,0,.07);padding:28px 24px;margin-bottom:20px;">
            <h3 style="font-size:1rem;font-weight:700;color:var(--primary-dark);margin-bottom:18px;display:flex;align-items:center;gap:8px;"><i class="fas fa-chart-bar" style="color:var(--secondary,#e5a95a);"></i> System Overview</h3>
            <div style="display:grid;grid-template-columns:1fr 1fr;gap:12px;">
                <?php foreach ($stats as $s): ?>
                <div style="background:var(--bg-light);border-radius:12px;padding:14px 16px;display:flex;align-items:center;gap:12px;">
                    <div style="width:38px;height:38px;border-radius:10px;background:linear-gradient(135deg,var(--primary),#2e7d4f);display:flex;align-items:center;justify-content:center;flex-shrink:0;">
                        <i class="fas <?php echo $s['icon']; ?>" style="color:#fff;font-size:.9rem;"></i>
                    </div>
                    <div>
                        <div style="font-size:1.3rem;font-weight:700;color:var(--primary-dark);line-height:1;"><?php echo number_format($s['val']); ?></div>
                        <div style="font-size:.72rem;color:var(--text-light);margin-top:2px;"><?php echo $s['label']; ?></div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
        <div style="background:#fff;border-radius:18px;box-shadow:0 4px 24px rgba(0,0,0,.07);padding:28px 24px;">
            <h3 style="font-size:1rem;font-weight:700;color:var(--primary-dark);margin-bottom:16px;display:flex;align-items:center;gap:8px;"><i class="fas fa-user-plus" style="color:var(--secondary,#e5a95a);"></i> Latest Registered Tourists</h3>
            <?php if (empty($recent)): ?>
            <p style="color:var(--text-light);font-size:.9rem;">No tourists yet.</p>
            <?php else: ?>
            <div style="display:flex;flex-direction:column;gap:10px;">
                <?php foreach ($recent as $r): ?>
                <div style="display:flex;align-items:center;gap:12px;padding:10px 14px;background:var(--bg-light);border-radius:10px;">
                    <div style="width:36px;height:36px;border-radius:50%;background:linear-gradient(135deg,#7c3aed,#a78bfa);display:flex;align-items:center;justify-content:center;flex-shrink:0;">
                        <i class="fas fa-user" style="color:#fff;font-size:.85rem;"></i>
                    </div>
                    <div>
                        <div style="font-weight:600;font-size:.9rem;color:var(--text-dark);"><?php echo htmlspecialchars($r['touristName']); ?></div>
                        <div style="font-size:.75rem;color:var(--text-light);"><?php echo htmlspecialchars($r['touristEmail']); ?></div>
                    </div>
                    <div style="margin-left:auto;font-size:.72rem;color:var(--text-light);white-space:nowrap;"><?php echo htmlspecialchars($r['Gender'] ?? ''); ?></div>
                </div>
                <?php endforeach; ?>
            </div>
            <?php endif; ?>
        </div>
    </div>
</div></div></section>
<div id="toast" style="position:fixed;bottom:28px;right:28px;padding:14px 22px;border-radius:12px;font-weight:600;font-size:.9rem;color:#fff;z-index:9999;opacity:0;pointer-events:none;transition:opacity .4s;box-shadow:0 4px 20px rgba(0,0,0,.15);"></div>
<script>
(function(){
    'use strict';
    var BASE_URL = '<?php echo $base; ?>';
    var avatarInput = document.getElementById('avatarInput');
    var avatarPreview = document.getElementById('avatarPreview');
    if (avatarInput) {
        avatarInput.addEventListener('change', function() {
            var file = this.files[0]; if (!file) return;
            var reader = new FileReader();
            reader.onload = function(e) {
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
        t.textContent = msg;
        t.style.background = (type === 'success') ? '#22c55e' : '#ef4444';
        t.style.opacity = '1'; t.style.pointerEvents = 'auto';
        setTimeout(function(){ t.style.opacity='0'; t.style.pointerEvents='none'; }, 3500);
    }
    var form = document.getElementById('profileForm');
    var saveBtn = document.getElementById('saveBtn');
    if (form) {
        form.addEventListener('submit', function(e) {
            e.preventDefault();
            saveBtn.disabled = true; saveBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Saving...';
            fetch(BASE_URL + '/admin/update_profile.php', { method:'POST', body:new FormData(form) })
            .then(function(r){ return r.json(); })
            .then(function(data){
                saveBtn.disabled = false; saveBtn.innerHTML = '<i class="fas fa-save"></i> Update Profile';
                showToast(data.message || (data.success ? 'Saved!' : 'Failed.'), data.success ? 'success' : 'error');
                if (data.success && data.name) {
                    var toggle = document.querySelector('.nav-user-toggle');
                    if (toggle) {
                        var nodes = toggle.childNodes;
                        for (var i = 0; i < nodes.length; i++) {
                            if (nodes[i].nodeType === 3 && nodes[i].textContent.trim().length > 0) {
                                nodes[i].textContent = ' ' + data.name + ' '; break;
                            }
                        }
                    }
                }
            })
            .catch(function(){ saveBtn.disabled=false; saveBtn.innerHTML='<i class="fas fa-save"></i> Update Profile'; showToast('Connection error.','error'); });
        });
    }
}());
</script>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>