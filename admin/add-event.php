<?php
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/translations.php';
requireRole('admin');

$pageTitle = 'Add Event';
$editMode  = false;
$event     = null;

// ─── Fetch Cities via AJAX ───────────────────────────────────────
if (isset($_GET['ajax']) && $_GET['ajax'] === 'fetch_cities') {
    header('Content-Type: application/json');
    $wc = pdo_has_column($pdo, 'cities', 'is_deleted') ? ' WHERE (c.is_deleted IS NULL OR c.is_deleted = 0) ' : '';
    if (pdo_has_column($pdo, 'cities', 'name_en')) {
        $dbCities = $pdo->query(
            'SELECT c.id, c.name_en, c.name_ar, c.latitude, c.longitude FROM cities c' . $wc . ' ORDER BY c.name_en ASC'
        )->fetchAll(PDO::FETCH_ASSOC);
    } else {
        $dbCities = $pdo->query(
            'SELECT c.id, c.name AS name_en, c.name AS name_ar, c.latitude, c.longitude FROM cities c ORDER BY c.name ASC'
        )->fetchAll(PDO::FETCH_ASSOC);
    }
    foreach ($dbCities as &$c) {
        $c['label'] = translateField($c, 'name');
        $c['name']  = $c['label'];
    }
    unset($c);
    echo json_encode(['success' => true, 'cities' => $dbCities]);
    exit;
}

if (isset($_GET['edit'])) {
    $editMode  = true;
    $pageTitle = 'Update Event';
    $stmt = $pdo->prepare("SELECT * FROM event WHERE eventID = ?");
    $stmt->execute([intval($_GET['edit'])]);
    $event = $stmt->fetch();
    if (!$event) { setFlash('error','Event not found.'); redirect(baseUrl().'/admin/manage-events.php'); }
}

// ─── POST Handler ────────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCSRF()) {
        header('Content-Type: application/json');
        echo json_encode(['success' => false, 'error' => 'Invalid CSRF token.']);
        exit;
    }

    $titleEn  = trim(getPost('title_en'));
    $titleAr  = trim(getPost('title_ar'));
    $cityId   = (int)getPost('city_id') ?: null;
    $descEn   = trim(getPost('description_en'));
    $descAr   = trim(getPost('description_ar'));
    $start    = getPost('start_date');
    $end      = getPost('end_date');
    $price    = getPost('price', 'Free');
    $hours    = getPost('hours');
    $featured = isset($_POST['featured']) ? 1 : 0;

    $vErr = adminValidateBilingualRequired(['title' => ['en' => $titleEn, 'ar' => $titleAr]], currentLang());
    if ($vErr || !$cityId) {
        header('Content-Type: application/json');
        echo json_encode(['success' => false, 'error' => $vErr ?: t('admin_bi_city_required')]);
        exit;
    }
    $titlePair = adminBilingualPair($titleEn, $titleAr);
    $titleEn = $titlePair['en'];
    $titleAr = $titlePair['ar'];
    $descPair = adminBilingualPair($descEn, $descAr);
    $descEn = $descPair['en'];
    $descAr = $descPair['ar'];

    // ─── Auto-derive Location & Season from City ──────────────────
    $locEn = '';
    $locAr = '';
    $lat = null;
    $lng = null;
    $seasonId = null;

    if ($cityId) {
        if (pdo_has_column($pdo, 'cities', 'name_en')) {
            $cRow = $pdo->prepare('SELECT id, name_en, name_ar, latitude, longitude FROM cities WHERE id=? LIMIT 1');
        } else {
            $cRow = $pdo->prepare('SELECT id, name AS name_en, name AS name_ar, latitude, longitude FROM cities WHERE id=? LIMIT 1');
        }
        $cRow->execute([$cityId]);
        $cityData = $cRow->fetch();
        if ($cityData) {
            $locEn = translateField($cityData, 'name', 'en');
            $locAr = translateField($cityData, 'name', 'ar') ?: $locEn;
            $lat = $cityData['latitude'];
            $lng = $cityData['longitude'];
        }

        // Fetch season inherited from city
        $sRow = $pdo->prepare('SELECT season_id FROM city_season WHERE city_id=? LIMIT 1');
        $sRow->execute([$cityId]);
        $seasonId = $sRow->fetchColumn() ?: null;
    }

    $locPair = adminBilingualPair($locEn, $locAr);
    $locEn = $locPair['en'];
    $locAr = $locPair['ar'];

    $hasBiEvent = pdo_has_column($pdo, 'event', 'eventTitle_en');
    $uploadDir = __DIR__ . '/../uploads/events';
    if (!is_dir($uploadDir)) mkdir($uploadDir, 0777, true);
    
    $photo = null;
    if (isset($_FILES['image']) && $_FILES['image']['error'] !== UPLOAD_ERR_NO_FILE) {
        $result = uploadFileOptimized('image', $uploadDir);
        if ($result === 'too_large') {
            header('Content-Type: application/json');
            echo json_encode(['success' => false, 'error' => 'Image too large (max 10 MB).']);
            exit;
        }
        if ($result === false) {
            header('Content-Type: application/json');
            echo json_encode(['success' => false, 'error' => 'Invalid image format.']);
            exit;
        }
        // Save full URL like the activities module does for consistency, or base name
        $photo = baseUrl() . '/uploads/events/' . $result;
    }

    if ($editMode && isset($_POST['event_id'])) {
        $id = intval($_POST['event_id']);
        if ($hasBiEvent) {
            $fields = 'eventTitle_en=?, eventTitle_ar=?, eventLocation_en=?, eventLocation_ar=?, eventDesc_en=?, eventDesc_ar=?, startDate=?, endDate=?, ticketPrice=?, openingHours=?, city_id=?, season_id=?, featured=?';
            $params  = [$titleEn, $titleAr, $locEn, $locAr, $descEn, $descAr, $start, $end, $price, $hours, $cityId, $seasonId, $featured];
        } else {
            $location = $locEn;
            $fields = 'eventTitle=?, eventTitle_en=?, eventTitle_ar=?, eventLocation=?, eventDesc=?, eventDesc_en=?, eventDesc_ar=?, startDate=?, endDate=?, ticketPrice=?, openingHours=?, city_id=?, season_id=?, featured=?';
            $params  = [$titleEn, $titleEn, $titleAr, $location, $descEn, $descEn, $descAr, $start, $end, $price, $hours, $cityId, $seasonId, $featured];
        }

        if ($photo) {
            $fields .= ', image_url=?';
            $params[] = $photo;
        }

        $params[] = $id;

        try {
            $pdo->prepare("UPDATE event SET {$fields} WHERE eventID=?")->execute($params);
            header('Content-Type: application/json');
            echo json_encode(['success' => true, 'message' => t('admin_event_updated')]);
            exit;
        } catch (Throwable $e) {
            header('Content-Type: application/json');
            echo json_encode(['success' => false, 'error' => 'Database error: ' . $e->getMessage()]);
            exit;
        }
    } else {
        try {
            if ($hasBiEvent) {
                $pdo->prepare('INSERT INTO event (eventTitle_en, eventTitle_ar, eventLocation_en, eventLocation_ar, eventDesc_en, eventDesc_ar, startDate, endDate, ticketPrice, openingHours, image_url, city_id, season_id, featured) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?)')
                    ->execute([$titleEn, $titleAr, $locEn, $locAr, $descEn, $descAr, $start, $end, $price, $hours, $photo, $cityId, $seasonId, $featured]);
            } else {
                $location = $locEn;
                $pdo->prepare('INSERT INTO event (eventTitle, eventTitle_en, eventTitle_ar, eventLocation, eventDesc, eventDesc_en, eventDesc_ar, startDate, endDate, ticketPrice, openingHours, image_url, city_id, season_id, featured) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)')
                    ->execute([$titleEn, $titleEn, $titleAr, $location, $descEn, $descEn, $descAr, $start, $end, $price, $hours, $photo, $cityId, $seasonId, $featured]);
            }

            header('Content-Type: application/json');
            echo json_encode(['success' => true, 'message' => t('admin_event_saved')]);
            exit;
        } catch (Throwable $e) {
            header('Content-Type: application/json');
            echo json_encode(['success' => false, 'error' => 'Database error: ' . $e->getMessage()]);
            exit;
        }
    }
}

require_once __DIR__ . '/../includes/header.php';
$editCityId = $event['city_id'] ?? null;
$evRow = ($editMode && $event) ? $event : [];
?>
<style>
.img-upload-zone{border:2px dashed #d1d5db;border-radius:12px;padding:20px;text-align:center;cursor:pointer;transition:.2s;background:#fafafa}
.img-upload-zone:hover{border-color:var(--primary);background:#f0fdf4}
.img-preview-wrap{position:relative;display:inline-block;margin-top:10px}
.img-preview-wrap img{width:200px;height:130px;object-fit:cover;border-radius:10px;display:block}
</style>

<?php
$defaultBannerImg = 'https://encrypted-tbn0.gstatic.com/images?q=tbn:ANd9GcQZVxQx945JC42uslK5VZST4Jqe5yPUWFttJQ&s';
$bannerImg = $defaultBannerImg;

if ($editMode && !empty($event)) {
    if (!empty($event['image_url'])) {
        $bannerImg = $event['image_url'];
    } elseif (!empty($event['eventImage'])) {
        $bannerImg = baseUrl() . '/uploads/events/' . $event['eventImage'];
    }
}
?>
<div class="page-banner" style="background-image:url('<?php echo htmlspecialchars($bannerImg); ?>')">
    <h1><?php echo $editMode ? t('admin_update_event_title') : t('admin_add_event_title'); ?></h1>
</div>

<section class="form-section"><div class="form-container wide">
  <div class="d-flex justify-between align-center mb-20">
    <a href="<?php echo baseUrl();?>/admin/manage-events.php" class="btn btn-outline btn-sm">
      <i class="fas fa-arrow-left"></i> <?php echo t('admin_bi_back_events'); ?>
    </a>
  </div>

  <div id="formAlertContainer"></div>

  <form id="eventForm" method="POST" enctype="multipart/form-data">
    <?php echo csrfField(); ?>
    <?php if($editMode):?><input type="hidden" name="event_id" value="<?php echo $event['eventID'];?>"><?php endif;?>

    <?php adminFormBilingualFields('title', 'eventTitle', $evRow, 'title', 'text', 4, true); ?>

    <div class="form-row">
      <div class="form-group" style="flex:1">
        <label><i class="fas fa-city"></i> <?php echo t('admin_city_label'); ?> *</label>
        <select name="city_id" class="form-control" id="evCitySelect" required>
          <option value=""><?php echo t('admin_bi_loading_cities'); ?></option>
        </select>
        <small style="color:#666; margin-top:6px; display:block;">
            <i class="fas fa-info-circle"></i> <?php echo t('admin_bi_city_derived'); ?>
        </small>
      </div>
    </div>

    <div class="form-row">
      <div class="form-group">
        <label><i class="fas fa-calendar"></i> <?php echo t('admin_start_date'); ?></label>
        <input type="date" name="start_date" class="form-control" value="<?php echo $editMode ? $event['startDate'] : '';?>">
      </div>
      <div class="form-group">
        <label><i class="fas fa-calendar"></i> <?php echo t('admin_end_date'); ?></label>
        <input type="date" name="end_date" class="form-control" value="<?php echo $editMode ? $event['endDate'] : '';?>">
      </div>
    </div>

    <div class="form-row">
      <div class="form-group">
        <label><i class="fas fa-money-bill"></i> Ticket Price</label>
        <input type="text" name="price" class="form-control" placeholder="e.g. 100 SR or Free"
               value="<?php echo $editMode ? htmlspecialchars($event['ticketPrice']) : 'Free';?>">
      </div>
      <div class="form-group">
        <label><i class="fas fa-clock"></i> Opening Hours</label>
        <input type="text" name="hours" class="form-control" placeholder="e.g. 4:00 PM - 2:00 AM"
               value="<?php echo $editMode ? htmlspecialchars($event['openingHours'] ?? '') : '';?>">
      </div>
    </div>

    <div class="form-group">
      <label style="display:flex;align-items:center;gap:10px;cursor:pointer">
        <input type="checkbox" name="featured" value="1" <?php echo ($editMode && !empty($event['featured'])) ? 'checked' : ''; ?> style="width:18px;height:18px;accent-color:var(--primary)">
        <span><i class="fas fa-star" style="color:var(--gold,#f59e0b)"></i> <strong><?php echo t('admin_featured_event'); ?></strong> — <?php echo t('admin_featured_event_hint'); ?></span>
      </label>
    </div>

    <div class="form-group">
      <label><i class="fas fa-image"></i> Event Cover Image</label>
      <div class="img-upload-zone" onclick="document.getElementById('evImg').click()">
        <i class="fas fa-cloud-upload-alt fa-2x" style="color:var(--primary);margin-bottom:8px"></i>
        <div style="font-weight:600;margin-bottom:4px">Click to upload image</div>
        <div style="font-size:.8rem;color:#6b7280">JPEG, PNG, WebP · max 10 MB · auto-converted to WebP</div>
      </div>
      <input type="file" id="evImg" name="image" accept="image/jpeg,image/png,image/webp" style="display:none" onchange="previewEvImg(this)">
      
      <?php if($editMode && (!empty($event['image_url']) || !empty($event['eventImage']))): 
          $imgSrc = !empty($event['image_url']) ? $event['image_url'] : (baseUrl() . '/uploads/events/' . $event['eventImage']);
      ?>
      <div class="img-preview-wrap" id="evImgWrap">
        <img id="evImgPreview" src="<?php echo htmlspecialchars($imgSrc);?>" alt="Current">
        <div style="font-size:.75rem;color:#6b7280;margin-top:4px">Current image · upload new to replace</div>
      </div>
      <?php else: ?>
      <div class="img-preview-wrap" id="evImgWrap" style="display:none">
        <img id="evImgPreview" src="" alt="Preview">
      </div>
      <?php endif; ?>
    </div>

    <?php adminFormBilingualFields('description', 'eventDesc', $evRow, 'desc', 'textarea', 4); ?>

    <button type="submit" id="submitBtn" class="btn btn-primary btn-block" style="margin-top:28px">
      <i class="fas fa-<?php echo $editMode ? 'save' : 'plus-circle';?>"></i> <?php echo $editMode ? t('admin_update_event_title') : t('admin_add_event_title'); ?>
    </button>
  </form>
</div></section>

<script>
const editCityId = <?php echo json_encode($editCityId); ?>;
const isEditMode = <?php echo json_encode($editMode); ?>;

function escapeHtml(unsafe) {
    if (!unsafe) return '';
    return unsafe.toString().replace(/&/g, "&amp;").replace(/</g, "&lt;").replace(/>/g, "&gt;").replace(/"/g, "&quot;").replace(/'/g, "&#039;");
}

function showAlert(msg, type='success') {
    const container = document.getElementById('formAlertContainer');
    const color = type === 'success' ? '#2e7d32' : '#c62828';
    const bg = type === 'success' ? '#e8f5e9' : '#ffebee';
    container.innerHTML = `<div style="padding:14px; border-radius:8px; background:${bg}; color:${color}; font-size:0.95rem; font-weight:500; margin-bottom:20px; border:1px solid ${color};"><i class="fas fa-${type === 'success' ? 'check-circle' : 'exclamation-circle'}"></i> ${escapeHtml(msg)}</div>`;
    // Scroll to alert seamlessly
    window.scrollTo({ top: container.offsetTop - 100, behavior: 'smooth' });
    setTimeout(() => container.innerHTML='', 6000);
}

function previewEvImg(inp) {
    var f = inp.files[0]; if (!f) return;
    if (f.size > 10*1024*1024) { alert('File too large — max 10 MB'); inp.value=''; return; }
    var r = new FileReader();
    r.onload = function(e){
        var p = document.getElementById('evImgPreview');
        p.src = e.target.result; p.style.display='block';
        document.getElementById('evImgWrap').style.display='inline-block';
    };
    r.readAsDataURL(f);
}

async function fetchCities() {
    try {
        const res = await fetch('?ajax=fetch_cities');
        const json = await res.json();
        if (json.success) {
            const sel = document.getElementById('evCitySelect');
            sel.innerHTML = '<option value="">-- Select City --</option>';
            json.cities.forEach(c => {
                const opt = document.createElement('option');
                opt.value = c.id;
                opt.textContent = `${c.name} (${c.region || 'No Region'})`;
                if (editCityId && editCityId == c.id) opt.selected = true;
                sel.appendChild(opt);
            });
        }
    } catch (e) {
        console.error("Failed to load cities", e);
        const sel = document.getElementById('evCitySelect');
        sel.innerHTML = '<option value="">-- Error Loading Cities --</option>';
    }
}

document.getElementById('eventForm').addEventListener('submit', async function(e) {
    e.preventDefault();
    const btn = document.getElementById('submitBtn');
    const originalText = btn.innerHTML;
    
    btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Processing...';
    btn.disabled = true;
    
    const formData = new FormData(this);
    
    try {
        const res = await fetch('', { method: 'POST', body: formData });
        const text = await res.text();
        let json;
        try { 
            json = JSON.parse(text); 
        } catch(err) { 
            console.error("Raw response:", text);
            json = { success: false, error: "Invalid server response. Please check the console." }; 
        }
        
        if (json.success) {
            showAlert(json.message || 'Saved successfully!', 'success');
            if (!isEditMode) {
                // Only reset if we are adding a NEW event
                this.reset();
                document.getElementById('evImgPreview').src = '';
                document.getElementById('evImgWrap').style.display = 'none';
                fetchCities(); // Repopulate and reset select
            }
        } else {
            showAlert(json.error || 'Failed to save event.', 'error');
        }
    } catch (err) {
        console.error(err);
        showAlert('Network error occurred.', 'error');
    } finally {
        btn.innerHTML = originalText;
        btn.disabled = false;
    }
});

// Init
document.addEventListener('DOMContentLoaded', fetchCities);
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
