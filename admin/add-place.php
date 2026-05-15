<?php
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/translations.php';
requireRole('admin');

$pageTitle = 'Add Place';
$editMode = false;
$place = null;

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

// ---- Edit mode: load existing place ----
if (isset($_GET['edit'])) {
    $editMode = true;
    $pageTitle = 'Update Place';
    $stmt = $pdo->prepare("SELECT * FROM place WHERE placeID = ?");
    $stmt->execute([intval($_GET['edit'])]);
    $place = $stmt->fetch();
    if (!$place) {
        setFlash('error', 'Place not found.');
        redirect(baseUrl() . '/admin/manage-places.php');
    }
}

// ---- Handle form submission ----
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCSRF()) {
        header('Content-Type: application/json');
        echo json_encode(['success' => false, 'error' => 'Invalid CSRF token.']);
        exit;
    }

    $title    = trim(getPost('title_en'));
    $titleAr  = trim(getPost('title_ar'));
    $cityId   = (int)getPost('city_id') ?: null;
    $descEn   = trim(getPost('description_en'));
    $descAr   = trim(getPost('description_ar'));
    
    // Process Multi-select Category
    $categoryArray = isset($_POST['category']) && is_array($_POST['category']) ? $_POST['category'] : [];

    if (!$title || !$cityId) {
        header('Content-Type: application/json');
        echo json_encode(['success' => false, 'error' => 'Title (EN) and City are required.']);
        exit;
    }

    // ─── Auto-derive Location & Coordinates from City ──────────────────
    $locEn = '';
    $locAr = '';
    $lat = null;
    $lng = null;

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
    }

    $catKeys = implode(',', array_map(static fn ($x) => strtolower(trim((string) $x)), $categoryArray));
    $uploadDir = __DIR__ . '/../uploads/places';
    if (!is_dir($uploadDir)) mkdir($uploadDir, 0777, true);
    
    $processSlot = function (string $inputName) use ($uploadDir): mixed {
        if (!isset($_FILES[$inputName]) || $_FILES[$inputName]['error'] === UPLOAD_ERR_NO_FILE) {
            return null; 
        }
        return uploadFileOptimized($inputName, $uploadDir);
    };

    $photoMain  = $processSlot('image');
    $photoTwo   = $processSlot('image_two');
    $photoThree = $processSlot('image_three');

    // Block on processing errors
    foreach ([$photoMain, $photoTwo, $photoThree] as $result) {
        if ($result === 'too_large') {
            header('Content-Type: application/json');
            echo json_encode(['success' => false, 'error' => 'One of the images is too large (max 10 MB).']);
            exit;
        }
        if ($result === false) {
            header('Content-Type: application/json');
            echo json_encode(['success' => false, 'error' => 'Invalid image format.']);
            exit;
        }
    }

    // Persist via PDO
    $hasBiPlace = pdo_has_column($pdo, 'place', 'placeTitle_en');

    if ($editMode && isset($_POST['place_id'])) {
        $placeID = intval($_POST['place_id']);
        $titleArUse = $titleAr !== '' ? $titleAr : $title;
        $descArUse  = $descAr !== '' ? $descAr : $descEn;

        if ($hasBiPlace) {
            $setClauses = [
                'placeTitle_en=?', 'placeTitle_ar=?',
                'placeLocation_en=?', 'placeLocation_ar=?',
                'placeCategory_en=?', 'placeCategory_ar=?',
                'placeDesc_en=?', 'placeDesc_ar=?',
                'latitude=?', 'longitude=?', 'city_id=?',
            ];
            $params = [$title, $titleArUse, $locEn, $locAr, $catKeys, $catKeys, $descEn, $descArUse, $lat, $lng, $cityId];
        } else {
            $location = $locEn;
            $setClauses = [
                'placeTitle=?', 'placeTitle_en=?', 'placeTitle_ar=?',
                'placeLocation=?', 'placeCategory=?',
                'placeDesc=?', 'placeDesc_en=?', 'placeDesc_ar=?',
                'latitude=?', 'longitude=?', 'city_id=?',
            ];
            $params = [$title, $title, $titleArUse, $location, $catKeys, $descEn, $descEn, $descArUse, $lat, $lng, $cityId];
        }

        if ($photoMain !== null) {
            $setClauses[] = 'placeImage=?';
            $params[] = $photoMain;
        }
        if ($photoTwo !== null) {
            $setClauses[] = 'placeImage2=?';
            $params[] = $photoTwo;
        }
        if ($photoThree !== null) {
            $setClauses[] = 'placeImage3=?';
            $params[] = $photoThree;
        }

        $params[] = $placeID;

        try {
            $pdo->prepare('UPDATE place SET ' . implode(', ', $setClauses) . ' WHERE placeID=?')->execute($params);
            header('Content-Type: application/json');
            echo json_encode(['success' => true, 'message' => 'Place updated successfully!']);
            exit;
        } catch (Throwable $e) {
            header('Content-Type: application/json');
            echo json_encode(['success' => false, 'error' => 'Database error: ' . $e->getMessage()]);
            exit;
        }
    } else {
        try {
            if ($hasBiPlace) {
                $titleArUse = $titleAr !== '' ? $titleAr : $title;
                $descArUse  = $descAr !== '' ? $descAr : $descEn;
                $stmt = $pdo->prepare('
                    INSERT INTO place
                        (placeTitle_en, placeTitle_ar, placeLocation_en, placeLocation_ar,
                         placeCategory_en, placeCategory_ar, placeDesc_en, placeDesc_ar,
                         placeImage, placeImage2, placeImage3, latitude, longitude, city_id)
                    VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?)
                ');
                $stmt->execute([
                    $title, $titleArUse, $locEn, $locAr, $catKeys, $catKeys, $descEn, $descArUse,
                    $photoMain, $photoTwo, $photoThree, $lat, $lng, $cityId,
                ]);
            } else {
                $location = $locEn;
                $stmt = $pdo->prepare('
                    INSERT INTO place
                        (placeTitle, placeTitle_en, placeTitle_ar,
                         placeLocation, placeCategory,
                         placeDesc, placeDesc_en, placeDesc_ar,
                         placeImage, placeImage2, placeImage3, latitude, longitude, city_id)
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
                ');
                $stmt->execute([
                    $title, $title, $titleAr !== '' ? $titleAr : $title,
                    $location, $catKeys,
                    $descEn, $descEn, $descAr !== '' ? $descAr : $descEn,
                    $photoMain, $photoTwo, $photoThree, $lat, $lng, $cityId,
                ]);
            }
            header('Content-Type: application/json');
            echo json_encode(['success' => true, 'message' => 'Place added successfully!']);
            exit;
        } catch (Throwable $e) {
            header('Content-Type: application/json');
            echo json_encode(['success' => false, 'error' => 'Database error: ' . $e->getMessage()]);
            exit;
        }
    }
}

require_once __DIR__ . '/../includes/header.php';
$editCityId = $place['city_id'] ?? null;
?>
<style>
.img-upload-zone{border:2px dashed #d1d5db;border-radius:12px;padding:20px;text-align:center;cursor:pointer;transition:.2s;background:#fafafa}
.img-upload-zone:hover{border-color:var(--primary);background:#f0fdf4}
.img-preview-wrap{position:relative;display:inline-block;margin-top:10px}
.img-preview-wrap img{width:130px;height:86px;object-fit:cover;border-radius:8px;display:block;border:1.5px solid #dee2e6;}
</style>

<div class="page-banner" style="background-image: url('https://images.unsplash.com/photo-1578895101408-1a36b834405b?w=1200');">
    <h1><?php echo $editMode ? t('admin_update_place_title') : t('admin_add_place_title'); ?></h1>
</div>

<section class="form-section">
    <div class="form-container wide">
        <div class="d-flex justify-between align-center mb-20">
            <a href="<?php echo baseUrl();?>/admin/manage-places.php" class="btn btn-outline btn-sm">
                <i class="fas fa-arrow-left"></i> Back to Places
            </a>
        </div>

        <div id="formAlertContainer"></div>

        <form id="placeForm" method="POST" enctype="multipart/form-data">
            <?php echo csrfField(); ?>
            <?php if ($editMode): ?>
                <input type="hidden" name="place_id" value="<?php echo $place['placeID']; ?>">
            <?php endif; ?>

            <div class="form-row">
                <!-- English Title -->
                <div class="form-group" style="flex:2">
                    <label for="title_en"><i class="fas fa-heading"></i> Title (English) *</label>
                    <input type="text" id="title_en" name="title_en" class="form-control"
                           placeholder="Place title in English"
                           value="<?php echo $editMode ? htmlspecialchars($place['placeTitle_en'] ?? $place['placeTitle'] ?? '') : ''; ?>" required>
                </div>
                <!-- Arabic Title -->
                <div class="form-group" style="flex:2">
                    <label for="title_ar"><i class="fas fa-language"></i> Title (Arabic)</label>
                    <input type="text" id="title_ar" name="title_ar" class="form-control"
                           dir="rtl" placeholder="عنوان المكان بالعربية"
                           value="<?php echo $editMode ? htmlspecialchars($place['placeTitle_ar'] ?? '') : ''; ?>">
                </div>
                <!-- City -->
                <div class="form-group" style="flex:1">
                    <label for="city_id"><i class="fas fa-city"></i> City *</label>
                    <select id="city_id" name="city_id" class="form-control" required>
                        <option value="">-- Loading Cities --</option>
                    </select>
                    <small style="color:#666; margin-top:6px; display:block;">
                        <i class="fas fa-info-circle"></i> Season and Location are automatically derived from the city.
                    </small>
                </div>
            </div>

            <div class="form-group">
                <label for="category"><i class="fas fa-tags"></i> Categories (Multi-select)</label>
                <select id="category" name="category[]" class="form-control" multiple style="height:120px;" required>
                    <?php
                    $stdCats = ['entertainment','natural','heritage','marine','shopping','religious','adventure'];
                    $currentCats = [];
                    if ($editMode && !empty($place['placeCategory_en'])) {
                        $currentCats = array_map('trim', explode(',', strtolower($place['placeCategory_en'])));
                    } elseif ($editMode && !empty($place['placeCategory'])) {
                        $currentCats = array_map('trim', explode(',', strtolower($place['placeCategory'])));
                    }
                    foreach ($stdCats as $c):
                        $sel = in_array($c, $currentCats) ? 'selected' : '';
                    ?>
                        <option value="<?php echo $c; ?>" <?php echo $sel; ?>><?php echo getCategoryLabel($c); ?></option>
                    <?php endforeach; ?>
                </select>
                <small style="color:#666; margin-top:6px; display:block;">Hold CTRL (or CMD on Mac) to select multiple categories.</small>
            </div>

            <!-- Image Uploads -->
            <div style="background:#f8f9fa;border:1.5px solid #e9ecef;border-radius:14px;padding:22px 20px;margin-bottom:22px;">
                <div style="font-size:0.95rem;font-weight:700;color:var(--primary-dark);margin-bottom:18px;">
                    <i class="fas fa-images" style="color:var(--primary);margin-right:6px;"></i> Place Images
                    <span style="font-size:0.78rem;font-weight:400;color:var(--text-light);margin-left:8px;">All optional &middot; max 10 MB each</span>
                </div>

                <?php
                $imgSlots = [
                    ['id' => 'image', 'name' => 'image', 'label' => 'Main Image', 'col' => 'placeImage'],
                    ['id' => 'image_two', 'name' => 'image_two', 'label' => 'Gallery Image 2', 'col' => 'placeImage2'],
                    ['id' => 'image_three', 'name' => 'image_three', 'label' => 'Gallery Image 3', 'col' => 'placeImage3'],
                ];
                foreach ($imgSlots as $slot):
                    $currentFile = ($editMode && !empty($place[$slot['col']])) ? $place[$slot['col']] : null;
                ?>
                <div class="form-group" style="margin-bottom:18px;">
                    <label style="font-size:0.88rem;font-weight:600;margin-bottom:6px;display:block;">
                        <?php echo $slot['label']; ?>
                    </label>
                    <div class="img-upload-zone" onclick="document.getElementById('<?php echo $slot['id']; ?>').click()" style="padding:10px;">
                        <span style="font-weight:600;font-size:0.9rem;">Click to upload</span>
                    </div>
                    <input type="file" id="<?php echo $slot['id']; ?>" name="<?php echo $slot['name']; ?>" accept="image/*" style="display:none" onchange="previewImg(this, 'prev-<?php echo $slot['id']; ?>', 'wrap-<?php echo $slot['id']; ?>')">
                    
                    <div class="img-preview-wrap" id="wrap-<?php echo $slot['id']; ?>" style="<?php echo $currentFile ? '' : 'display:none;'; ?>">
                        <img id="prev-<?php echo $slot['id']; ?>" src="<?php echo $currentFile ? baseUrl().'/uploads/places/'.$currentFile : ''; ?>" alt="Preview">
                    </div>
                </div>
                <?php endforeach; ?>
            </div>

            <!-- English Description -->
            <div class="form-group">
                <label for="description_en"><i class="fas fa-align-left"></i> Description (English)</label>
                <textarea id="description_en" name="description_en" class="form-control" rows="4"
                          placeholder="Place description in English..."><?php echo $editMode ? htmlspecialchars($place['placeDesc_en'] ?? $place['placeDesc'] ?? '') : ''; ?></textarea>
            </div>
            <!-- Arabic Description -->
            <div class="form-group">
                <label for="description_ar"><i class="fas fa-language"></i> Description (Arabic)</label>
                <textarea id="description_ar" name="description_ar" class="form-control" rows="4"
                          dir="rtl" placeholder="وصف المكان بالعربية..."><?php echo $editMode ? htmlspecialchars($place['placeDesc_ar'] ?? '') : ''; ?></textarea>
            </div>

            <button type="submit" id="submitBtn" class="btn btn-primary btn-block" style="margin-top:28px;">
                <i class="fas fa-<?php echo $editMode ? 'save' : 'plus-circle';?>"></i> <?php echo $editMode ? 'Update Place' : 'Add Place'; ?>
            </button>
        </form>
    </div>
</section>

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
    window.scrollTo({ top: container.offsetTop - 100, behavior: 'smooth' });
    setTimeout(() => container.innerHTML='', 6000);
}

function previewImg(inp, imgId, wrapId) {
    var f = inp.files[0]; if (!f) return;
    if (f.size > 10*1024*1024) { alert('File too large — max 10 MB'); inp.value=''; return; }
    var r = new FileReader();
    r.onload = function(e){
        var p = document.getElementById(imgId);
        p.src = e.target.result; 
        document.getElementById(wrapId).style.display = 'inline-block';
    };
    r.readAsDataURL(f);
}

async function fetchCities() {
    try {
        const res = await fetch('?ajax=fetch_cities');
        const json = await res.json();
        if (json.success) {
            const sel = document.getElementById('city_id');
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
        document.getElementById('city_id').innerHTML = '<option value="">-- Error Loading Cities --</option>';
    }
}

document.getElementById('placeForm').addEventListener('submit', async function(e) {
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
            json = { success: false, error: "Invalid server response. Please check console." }; 
        }
        
        if (json.success) {
            showAlert(json.message || 'Saved successfully!', 'success');
            if (!isEditMode) {
                this.reset();
                ['wrap-image', 'wrap-image_two', 'wrap-image_three'].forEach(id => {
                    document.getElementById(id).style.display = 'none';
                });
                fetchCities(); 
            }
        } else {
            showAlert(json.error || 'Failed to save place.', 'error');
        }
    } catch (err) {
        console.error(err);
        showAlert('Network error occurred.', 'error');
    } finally {
        btn.innerHTML = originalText;
        btn.disabled = false;
    }
});

document.addEventListener('DOMContentLoaded', fetchCities);
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
