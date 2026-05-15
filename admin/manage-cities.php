<?php
// ============================================================
// Admin: Manage Cities — Smart Tourism KSA
// Full CRUD: Regions + Cities with Season assignments
// ============================================================
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/translations.php';
require_once __DIR__ . '/../config/database.php';
requireRole('admin');

$pageTitle = t('admin_manage_cities');

// ─── Ensure upload dir ───────────────────────────────────────
$cityUploadDir = __DIR__ . '/../uploads/cities';
if (!is_dir($cityUploadDir)) mkdir($cityUploadDir, 0777, true);

/**
 * Delete a city and dependent rows in a safe order (respects bookings).
 *
 * @return string|null Null on success, or translation key for setFlash error
 */
function adminTryDeleteCity(PDO $pdo, int $cityId): ?string
{
    if ($cityId <= 0) {
        return 'admin_cities_delete_invalid_id';
    }
    $exists = $pdo->prepare('SELECT 1 FROM cities WHERE id = ? LIMIT 1');
    $exists->execute([$cityId]);
    if (!$exists->fetchColumn()) {
        return 'admin_cities_delete_not_found';
    }

    // Block if any booking is tied to a trip still linked to this city
    try {
        if (pdo_has_column($pdo, 'bookings', 'trip_id') && pdo_has_column($pdo, 'trips', 'city_id')) {
            $bk = $pdo->prepare('
                SELECT COUNT(*) FROM bookings b
                INNER JOIN trips t ON t.id = b.trip_id
                WHERE t.city_id = ?
            ');
            $bk->execute([$cityId]);
            if ((int) $bk->fetchColumn() > 0) {
                return 'admin_cities_delete_blocked_bookings';
            }
        }
    } catch (Throwable $e) {
        error_log('[manage-cities] booking check: ' . $e->getMessage());
    }

    $run = static function (PDO $pdo, string $sql, array $params) {
        $pdo->prepare($sql)->execute($params);
    };

    try {
        $pdo->beginTransaction();

        if (pdo_has_column($pdo, 'hotels_cache', 'city_id')) {
            $run($pdo, 'DELETE FROM hotels_cache WHERE city_id = ?', [$cityId]);
        }
        if (pdo_has_column($pdo, 'hotels', 'city_id')) {
            $run($pdo, 'DELETE FROM hotels WHERE city_id = ?', [$cityId]);
        }
        if (pdo_has_column($pdo, 'restaurants', 'city_id')) {
            $run($pdo, 'DELETE FROM restaurants WHERE city_id = ?', [$cityId]);
        }
        if (pdo_has_column($pdo, 'airports', 'city_id')) {
            $run($pdo, 'DELETE FROM airports WHERE city_id = ?', [$cityId]);
        }
        if (pdo_has_column($pdo, 'activity_city', 'city_id')) {
            $run($pdo, 'DELETE FROM activity_city WHERE city_id = ?', [$cityId]);
        }
        if (pdo_has_column($pdo, 'place', 'city_id')) {
            $run($pdo, 'DELETE FROM place WHERE city_id = ?', [$cityId]);
        }
        if (pdo_has_column($pdo, 'event', 'city_id')) {
            $run($pdo, 'DELETE FROM event WHERE city_id = ?', [$cityId]);
        }
        if (pdo_has_column($pdo, 'activities', 'city_id')) {
            $run($pdo, 'UPDATE activities SET city_id = NULL WHERE city_id = ?', [$cityId]);
        }
        if (pdo_has_column($pdo, 'trips', 'city_id')) {
            $run($pdo, 'UPDATE trips SET city_id = NULL WHERE city_id = ?', [$cityId]);
        }
        if (pdo_has_column($pdo, 'grouptrip', 'city_id')) {
            $run($pdo, 'UPDATE grouptrip SET city_id = NULL WHERE city_id = ?', [$cityId]);
        }

        $run($pdo, 'DELETE FROM city_season WHERE city_id = ?', [$cityId]);
        $run($pdo, 'DELETE FROM cities WHERE id = ?', [$cityId]);

        $pdo->commit();
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        error_log('[manage-cities] delete city ' . $cityId . ': ' . $e->getMessage());
        $code = (int) ($e instanceof PDOException ? ($e->errorInfo[1] ?? 0) : 0);
        if ($code === 1451) {
            return 'admin_cities_delete_fk_blocked';
        }

        return 'admin_cities_delete_failed';
    }

    return null;
}

// ─── Load seasons ────────────────────────────
$seasonsOrder = pdo_has_column($pdo, 'seasons', 'name_en') ? 'name_en' : 'name';
$seasons = $pdo->query('SELECT * FROM seasons ORDER BY ' . $seasonsOrder)->fetchAll();
foreach ($seasons as &$___s) {
    $___s['label'] = translateField($___s, 'name');
}
unset($___s);

// ─── Fetch cities via AJAX ───────────────────────────────────
if (isset($_GET['ajax']) && $_GET['ajax'] === 'fetch_cities') {
    header('Content-Type: application/json');
    $cOrder = pdo_has_column($pdo, 'cities', 'name_en') ? 'c.name_en' : 'c.name';
    $citiesData = $pdo->query('SELECT c.* FROM cities c ORDER BY ' . $cOrder)->fetchAll(PDO::FETCH_ASSOC);
    foreach ($citiesData as &$row) {
        if (pdo_has_column($pdo, 'cities', 'name_en')) {
            $row['display_name'] = translateField($row, 'name');
            if (pdo_has_column($pdo, 'cities', 'description_en')) {
                $row['display_description'] = translateField($row, 'description');
            }
        } else {
            $row['display_name']         = (string) ($row['name'] ?? '');
            $row['display_description'] = (string) ($row['description'] ?? '');
        }
    }
    unset($row);
    $citySeasonsData = [];
    foreach ($pdo->query('SELECT city_id, season_id FROM city_season') as $row) {
        $citySeasonsData[$row['city_id']][] = $row['season_id'];
    }
    echo json_encode(['success' => true, 'cities' => $citiesData, 'citySeasons' => $citySeasonsData]);
    exit;
}
// ─── Handle POST actions ─────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCSRF()) {
        if (getPost('ajax')) {
            header('Content-Type: application/json');
            $f = $_SESSION['flash'] ?? null;
            unset($_SESSION['flash']);
            $msg = (is_array($f) && isset($f['message'])) ? $f['message'] : t('admin_invalid_request');
            echo json_encode(['success' => false, 'error' => $msg], JSON_UNESCAPED_UNICODE);
            exit;
        }
        redirect(baseUrl() . '/admin/manage-cities.php');
    }

    $action = getPost('action');

    // ADD CITY
    if ($action === 'add_city') {
        $desc     = trim(getPost('city_desc'));
        $descArOnly = trim(getPost('city_desc_ar'));
        $lat      = getPost('city_lat') !== '' ? (float)getPost('city_lat') : null;
        $lng      = getPost('city_lng') !== '' ? (float)getPost('city_lng') : null;

        // Handle image upload
        $imgValue = null;
        if (isset($_FILES['city_image']) && $_FILES['city_image']['error'] !== UPLOAD_ERR_NO_FILE) {
            $res = uploadFileOptimized('city_image', $cityUploadDir);
            $imgValue = ($res && $res !== 'too_large' && $res !== false) ? (baseUrl().'/uploads/cities/'.$res) : null;
        }
        // Fallback to URL if typed
        if (!$imgValue) $imgValue = trim(getPost('city_image_url')) ?: null;

        $editCityId = getPost('edit_city_id') ? (int)getPost('edit_city_id') : null;

        $vErr = adminValidateBilingualRequired([
            'name' => ['en' => trim(getPost('city_name')), 'ar' => trim(getPost('city_name_ar'))],
        ], currentLang());
        if ($vErr) {
            if (getPost('ajax')) {
                header('Content-Type: application/json');
                echo json_encode(['success' => false, 'error' => $vErr]);
                exit;
            }
            setFlash('error', $vErr);
            redirect(baseUrl() . '/admin/manage-cities.php');
        }
        $namePair = adminBilingualPair(trim(getPost('city_name')), trim(getPost('city_name_ar')));
        $name = $namePair['en'];
        $nameAr = $namePair['ar'];

        if ($name || $nameAr) {
            try {
                $cBi = pdo_has_column($pdo, 'cities', 'name_en');
                $defaultRegion = (int) $pdo->query('SELECT id FROM regions ORDER BY id LIMIT 1')->fetchColumn() ?: 1;
                $regionId      = $defaultRegion;

                $descArOnly    = trim(getPost('city_desc_ar'));

                if ($editCityId) {
                    $cityIdToUse = $editCityId;

                    if ($cBi) {
                        $dupCheck = $pdo->prepare('SELECT id FROM cities WHERE LOWER(TRIM(name_en)) = LOWER(TRIM(?)) AND id != ? LIMIT 1');
                        $dupCheck->execute([$name, $cityIdToUse]);
                    } else {
                        $dupCheck = $pdo->prepare('SELECT id FROM cities WHERE LOWER(TRIM(name)) = LOWER(TRIM(?)) AND id != ? LIMIT 1');
                        $dupCheck->execute([$name, $cityIdToUse]);
                    }
                    if ($dupCheck->fetch()) {
                        if (getPost('ajax')) {
                            header('Content-Type: application/json');
                            echo json_encode(['success' => false, 'error' => "Cannot rename: City \"$name\" already exists."]);
                            exit;
                        }
                        setFlash('error', "Cannot rename: City \"$name\" already exists.");
                        redirect(baseUrl() . '/admin/manage-cities.php');
                        exit;
                    }

                    if ($cBi) {
                        $updateFields = ['name_en = ?', 'name_ar = ?'];
                        $updateParams = [$name, $nameAr !== '' ? $nameAr : $name];
                        if ($desc !== '') {
                            $updateFields[] = 'description_en = ?';
                            $updateParams[] = $desc;
                            $updateFields[] = 'description_ar = ?';
                            $updateParams[] = ($descArOnly !== '' ? $descArOnly : $desc);
                        }
                    } else {
                        $updateFields = ['name = ?'];
                        $updateParams = [$name];
                        if ($desc !== '') {
                            $updateFields[] = 'description = ?';
                            $updateParams[] = $desc;
                        }
                    }
                    if ($lat !== null) {
                        $updateFields[] = 'latitude = ?';
                        $updateParams[] = $lat;
                    }
                    if ($lng !== null) {
                        $updateFields[] = 'longitude = ?';
                        $updateParams[] = $lng;
                    }
                    if ($imgValue !== null) {
                        $updateFields[] = 'image_url = ?';
                        $updateParams[] = $imgValue;
                    }
                    $updateParams[] = $cityIdToUse;
                    $stmt = $pdo->prepare('UPDATE cities SET ' . implode(', ', $updateFields) . ' WHERE id = ?');
                    $stmt->execute($updateParams);

                    setFlash('success', "City \"$name\" was updated successfully.");
                } else {
                    if ($cBi) {
                        $dupCheck = $pdo->prepare('SELECT id FROM cities WHERE LOWER(TRIM(name_en)) = LOWER(TRIM(?)) LIMIT 1');
                    } else {
                        $dupCheck = $pdo->prepare('SELECT id FROM cities WHERE LOWER(TRIM(name)) = LOWER(TRIM(?)) LIMIT 1');
                    }
                    $dupCheck->execute([$name]);
                    $existing = $dupCheck->fetch();

                    if ($existing) {
                        $cityIdToUse = (int) $existing['id'];
                        $updateFields = [];
                        $updateParams = [];
                        if ($cBi) {
                            if ($desc !== '') {
                                $updateFields[] = 'description_en = ?';
                                $updateParams[] = $desc;
                                $updateFields[] = 'description_ar = ?';
                                $updateParams[] = ($descArOnly !== '' ? $descArOnly : $desc);
                            }
                        } elseif ($desc !== '') {
                            $updateFields[] = 'description = ?';
                            $updateParams[] = $desc;
                        }
                        if ($lat !== null) {
                            $updateFields[] = 'latitude = ?';
                            $updateParams[] = $lat;
                        }
                        if ($lng !== null) {
                            $updateFields[] = 'longitude = ?';
                            $updateParams[] = $lng;
                        }
                        if ($imgValue !== null) {
                            $updateFields[] = 'image_url = ?';
                            $updateParams[] = $imgValue;
                        }
                        if (!empty($updateFields)) {
                            $updateParams[] = $cityIdToUse;
                            $stmt = $pdo->prepare('UPDATE cities SET ' . implode(', ', $updateFields) . ' WHERE id = ?');
                            $stmt->execute($updateParams);
                        }
                        setFlash('success', "City \"$name\" already existed and was updated successfully.");
                    } else {
                        if ($cBi) {
                            $stmt = $pdo->prepare('INSERT INTO cities (name_en, name_ar, region_id, description_en, description_ar, image_url, latitude, longitude) VALUES (?,?,?,?,?,?,?,?)');
                            $stmt->execute([
                                $name,
                                $nameAr !== '' ? $nameAr : $name,
                                $regionId,
                                $desc,
                                ($descArOnly !== '' ? $descArOnly : $desc),
                                $imgValue,
                                $lat,
                                $lng,
                            ]);
                        } else {
                            $stmt = $pdo->prepare('INSERT INTO cities (name, description, image_url, latitude, longitude) VALUES (?,?,?,?,?)');
                            $stmt->execute([$name, $desc, $imgValue, $lat, $lng]);
                        }
                        $cityIdToUse = (int) $pdo->lastInsertId();
                        setFlash('success', "City \"$name\" added successfully.");
                    }
                }

                // 3. ASSIGN SEASONS
                $seasonIds = $_POST['city_seasons'] ?? [];
                // Clear existing seasons first to keep it clean
                $pdo->prepare("DELETE FROM city_season WHERE city_id=?")->execute([$cityIdToUse]);
                if (!empty($seasonIds)) {
                    foreach ($seasonIds as $sid) {
                        $pdo->prepare("INSERT IGNORE INTO city_season (city_id,season_id) VALUES (?,?)")->execute([$cityIdToUse, (int)$sid]);
                    }
                }
            } catch (Throwable $e) {
                if ($e->getCode() === '23000' || (method_exists($e,'errorInfo') && ($e->errorInfo[1] ?? 0) === 1062)) {
                    setFlash('error', "Database constraint error for city \"$name\".");
                } else {
                    setFlash('error', 'Could not process city. Error: ' . $e->getMessage());
                }
            }
        } else {
            setFlash('error', 'Please fill in City Name.');
        }
    }

    // UPDATE CITY SEASONS
    if ($action === 'update_seasons') {
        $cityId    = (int)getPost('city_id');
        $seasonIds = $_POST['seasons'] ?? [];
        $pdo->prepare("DELETE FROM city_season WHERE city_id=?")->execute([$cityId]);
        foreach ($seasonIds as $sid) {
            $pdo->prepare("INSERT IGNORE INTO city_season (city_id,season_id) VALUES (?,?)")
                ->execute([$cityId, (int)$sid]);
        }
        setFlash('success', 'City seasons updated.');
    }

    // DELETE CITY
    if ($action === 'delete_city') {
        $id = (int) getPost('city_id');
        $errKey = adminTryDeleteCity($pdo, $id);
        if ($errKey !== null) {
            setFlash('error', t($errKey));
        } else {
            setFlash('success', t('admin_cities_deleted_ok'));
        }
    }

    if (getPost('ajax')) {
        header('Content-Type: application/json');
        $flash = $_SESSION['flash'] ?? null;
        unset($_SESSION['flash']);
        $isError = is_array($flash) && ($flash['type'] ?? '') === 'error';
        $isOk    = is_array($flash) && ($flash['type'] ?? '') === 'success';
        echo json_encode([
            'success' => $isOk,
            'error'   => $isError ? ($flash['message'] ?? null) : null,
            'message' => $isOk ? ($flash['message'] ?? null) : null,
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }

    redirect(baseUrl() . '/admin/manage-cities.php');
}

require_once __DIR__ . '/../includes/header.php';
?>

<!-- Leaflet CSS -->
<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css"/>

<div class="page-banner" style="background-image:url('https://images.unsplash.com/photo-1586724237569-f3d0c1dee8c6?w=1200')">
    <h1><?php echo t('admin_cities_title'); ?></h1>
</div>

<style>
.mgmt-grid { display:grid; grid-template-columns:360px 1fr; gap:28px; }
.panel { background:var(--bg-card); border-radius:16px; padding:24px; box-shadow:0 4px 20px rgba(0,0,0,.07); }
.panel h3 { margin:0 0 18px; font-size:1rem; color:var(--primary-dark); }
.city-table { width:100%; border-collapse:collapse; font-size:.88rem; }
.city-table th { background:var(--primary-dark); color:#fff; padding:10px 14px; text-align:left; }
.city-table td { padding:10px 14px; border-bottom:1px solid var(--bg-light); vertical-align:top; }
.city-table tr:hover td { background:var(--bg-light); }
.season-badges { display:flex; flex-wrap:wrap; gap:5px; }
.sbadge { background:var(--primary-light,#e8f5e9); color:var(--primary-dark); padding:2px 10px;
          border-radius:20px; font-size:.76rem; font-weight:600; }
.action-btns { display:flex; gap:6px; flex-wrap:wrap; }
#city-map { width:100%; height:250px; border-radius:10px; border:2px solid #e0e0e0; position:relative; z-index:1; background:#e8e8e8; margin-bottom:12px; }
.leaflet-pane,.leaflet-tile,.leaflet-marker-icon,.leaflet-marker-shadow,.leaflet-tile-container,
.leaflet-map-pane svg,.leaflet-map-pane canvas,.leaflet-zoom-box,.leaflet-image-layer,.leaflet-layer{position:absolute;left:0;top:0}
.leaflet-container{overflow:hidden}
.img-upload-zone{border:2px dashed #d1d5db;border-radius:10px;padding:14px;text-align:center;cursor:pointer;background:#fafafa;transition:.2s;font-size:.85rem}
.img-upload-zone:hover{border-color:var(--primary);background:#f0fdf4}
@media(max-width:900px) { .mgmt-grid { grid-template-columns:1fr; } }
</style>

<section class="section">
  <div class="container">

    <div class="mgmt-grid">

      <!-- LEFT: Add forms -->
      <div>

        <!-- Add City -->
        <div class="panel">
          <h3><i class="fas fa-city" style="color:var(--primary)"></i> <?php echo t('admin_add_city'); ?></h3>
          <div id="formAlertContainer"></div>
          <form method="POST" enctype="multipart/form-data" id="addCityForm">
            <?php echo csrfField(); ?>
            <input type="hidden" name="action" value="add_city">
            <input type="hidden" id="edit_city_id" name="edit_city_id" value="">
            <input type="hidden" id="city_lat" name="city_lat" value="">
            <input type="hidden" id="city_lng" name="city_lng" value="">

            <?php
            $cityRow = [];
            adminFormBilingualFields('city_name', 'name', $cityRow, 'name', 'text', 4, true, 'city_name', 'city_name_ar', 'city_name_input', 'city_name_ar_input');
            ?>
            <div class="form-group">
              <label>Seasons (select multiple)</label>
              <div style="display:flex;flex-direction:column;gap:6px;padding:10px;background:var(--bg-light);border-radius:8px">
                <?php foreach ($seasons as $s): ?>
                <label style="display:flex;align-items:center;gap:8px;font-size:.88rem;cursor:pointer">
                  <input type="checkbox" name="city_seasons[]" value="<?php echo $s['id']; ?>">
                  <?php echo htmlspecialchars(($s['icon'] ?? '') . ' ' . translateField($s, 'name')); ?>
                </label>
                <?php endforeach; ?>
              </div>
            </div>
            <div class="form-group">
              <label>City Cover Image</label>
              <div class="img-upload-zone" onclick="document.getElementById('cityImgInput').click()">
                <i class="fas fa-image" style="color:var(--primary)"></i> Click to upload or drag & drop
              </div>
              <input type="file" id="cityImgInput" name="city_image" accept="image/jpeg,image/png,image/webp" style="display:none" onchange="previewCityImg(this)">
              <img id="cityImgPreview" src="" alt="Preview" style="display:none;width:100%;height:120px;object-fit:cover;border-radius:8px;margin-top:8px">
              <div style="margin-top:6px;font-size:.78rem;color:#6b7280">— OR paste an image URL —</div>
              <input type="url" name="city_image_url" class="form-control" placeholder="https://..." style="margin-top:4px">
            </div>
            <div class="form-group">
              <label><i class="fas fa-map-marked-alt" style="color:var(--primary)"></i> Location on Map <span style="font-size:.75rem;color:#6b7280">(click to pin)</span></label>
              <div id="city-map"></div>
              <div style="display:flex;gap:10px;margin-top:8px">
                <input type="text" id="displayCityLat" readonly placeholder="Latitude" style="flex:1;border:1.5px solid #b2dfdb;border-radius:8px;padding:6px 10px;font-size:.85rem;text-align:center;background:#fff;outline:none">
                <input type="text" id="displayCityLng" readonly placeholder="Longitude" style="flex:1;border:1.5px solid #b2dfdb;border-radius:8px;padding:6px 10px;font-size:.85rem;text-align:center;background:#fff;outline:none">
                <button type="button" onclick="clearCityCoords()" style="background:none;border:1.5px solid #ef9a9a;color:#e53935;border-radius:8px;padding:5px 10px;cursor:pointer;font-size:.8rem"><i class="fas fa-times"></i></button>
              </div>
            </div>
            <?php adminFormBilingualFields('city_desc', 'description', $cityRow, 'desc', 'textarea', 2, false, 'city_desc', 'city_desc_ar'); ?>
            <div style="display:flex; gap:10px;">
              <button type="submit" id="submitCityBtn" class="btn btn-primary btn-block" style="flex:1;">Add City</button>
              <button type="button" id="cancelEditBtn" class="btn btn-outline btn-block" style="flex:1; display:none; margin-top:0;" onclick="resetCityForm()">Cancel</button>
            </div>
          </form>
        </div>
      </div>

      <!-- RIGHT: Cities table -->
      <div class="panel">
        <h3><i class="fas fa-map-marked-alt" style="color:var(--primary)"></i>
          All Cities (<span id="citiesCount">0</span>)
        </h3>
        <div style="overflow-x:auto">
          <table class="city-table">
            <thead>
              <tr>
                <th><?php echo t('admin_col_city'); ?></th>
                <th><?php echo t('admin_col_info'); ?></th>
                <th><?php echo t('admin_col_seasons'); ?></th>
                <th><?php echo t('admin_col_coords'); ?></th>
                <th><?php echo t('admin_actions'); ?></th>
              </tr>
            </thead>
            <tbody id="citiesTableBody">
              <!-- Rendered via JS -->
            </tbody>
          </table>
        </div>
      </div>

    </div>
  </div>
</section>

<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
<script>
const ADMIN_CITY_DELETE_CONFIRM = <?php echo json_encode(t('admin_cities_delete_confirm'), JSON_UNESCAPED_UNICODE); ?>;
// ── City image preview ────────────────────────────────────────
function previewCityImg(inp) {
    var f = inp.files[0]; if (!f) return;
    if (f.size > 10*1024*1024) { alert('File too large — max 10 MB'); inp.value=''; return; }
    var r = new FileReader();
    r.onload = function(e){
        var p = document.getElementById('cityImgPreview');
        p.src = e.target.result; p.style.display='block';
    };
    r.readAsDataURL(f);
}

// ── City map picker ───────────────────────────────────────────
var cityMapObj;
(function(){
    if (typeof L === 'undefined') return;
    cityMapObj = L.map('city-map', { center:[24.7136,46.6753], zoom:5, scrollWheelZoom:true });
    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', { maxZoom:19, attribution:'© OpenStreetMap' }).addTo(cityMapObj);
    var redIcon = L.icon({
        iconUrl:'https://raw.githubusercontent.com/pointhi/leaflet-color-markers/master/img/marker-icon-2x-red.png',
        shadowUrl:'https://cdnjs.cloudflare.com/ajax/libs/leaflet/1.9.4/images/marker-shadow.png',
        iconSize:[25,41], iconAnchor:[12,41], popupAnchor:[1,-34], shadowSize:[41,41]
    });
    var marker = L.marker([24.7136,46.6753], { draggable:true, icon:redIcon });
    function setCityCoords(lat,lng) {
        var ls=parseFloat(lat).toFixed(6), ns=parseFloat(lng).toFixed(6);
        document.getElementById('city_lat').value=ls;
        document.getElementById('city_lng').value=ns;
        document.getElementById('displayCityLat').value=ls;
        document.getElementById('displayCityLng').value=ns;
    }
    cityMapObj.on('click', function(e){
        if (!cityMapObj.hasLayer(marker)) marker.addTo(cityMapObj);
        marker.setLatLng([e.latlng.lat, e.latlng.lng]);
        marker.bindPopup('📍 <b>City location</b><br>Drag to fine-tune.').openPopup();
        setCityCoords(e.latlng.lat, e.latlng.lng);
    });
    marker.on('dragend', function(){ var p=marker.getLatLng(); setCityCoords(p.lat,p.lng); });
    window.clearCityCoords = function() {
        document.getElementById('city_lat').value='';
        document.getElementById('city_lng').value='';
        document.getElementById('displayCityLat').value='';
        document.getElementById('displayCityLng').value='';
        if (cityMapObj.hasLayer(marker)) cityMapObj.removeLayer(marker);
    };

    window.resetCityForm = function() {
        document.getElementById('addCityForm').reset();
        document.getElementById('edit_city_id').value = '';
        document.getElementById('cityImgPreview').style.display = 'none';
        clearCityCoords();
        
        // Clear checkboxes
        document.querySelectorAll('input[name="city_seasons[]"]').forEach(cb => cb.checked = false);
        
        document.getElementById('submitCityBtn').textContent = 'Add City';
        document.getElementById('cancelEditBtn').style.display = 'none';
        document.getElementById('formAlertContainer').innerHTML = '';
    };
}());

// ── Dynamic SPA Logic ──────────────────────────────────────────
const globalSeasons = <?php echo json_encode($seasons); ?>;
const CITIES_I18N = { lang: <?php echo json_encode(currentLang()); ?> };
let citiesData = [];
let citySeasonsData = {};

function cityLocalizedText(en, ar) {
    if (CITIES_I18N.lang === 'ar') return (ar || en || '');
    return (en || ar || '');
}

function escapeHtml(unsafe) {
    if (!unsafe) return '';
    return unsafe.toString()
         .replace(/&/g, "&amp;")
         .replace(/</g, "&lt;")
         .replace(/>/g, "&gt;")
         .replace(/"/g, "&quot;")
         .replace(/'/g, "&#039;");
}

function showAlert(msg, type='success') {
    const container = document.getElementById('formAlertContainer');
    const color = type === 'success' ? '#2e7d32' : '#c62828';
    const bg = type === 'success' ? '#e8f5e9' : '#ffebee';
    container.innerHTML = `<div style="padding:10px; border-radius:8px; background:${bg}; color:${color}; font-size:0.88rem; margin-bottom:14px; border:1px solid ${color};">${escapeHtml(msg)}</div>`;
    setTimeout(() => container.innerHTML='', 5000);
}

async function fetchCities() {
    try {
        const res = await fetch('?ajax=fetch_cities');
        const json = await res.json();
        if (json.success) {
            citiesData = json.cities;
            citySeasonsData = json.citySeasons;
            renderCities();
        }
    } catch (e) {
        console.error("Failed to load cities", e);
    }
}

function renderCities() {
    const tbody = document.getElementById('citiesTableBody');
    tbody.innerHTML = '';
    document.getElementById('citiesCount').textContent = citiesData.length;
    
    citiesData.forEach(city => {
        const tr = document.createElement('tr');
        
        // build seasons HTML
        let assigned = citySeasonsData[city.id] || [];
        let badgesHtml = '';
        let formCheckboxesHtml = '';
        
        globalSeasons.forEach(s => {
            const isAssigned = assigned.includes(s.id) || assigned.includes(s.id.toString());
            if (isAssigned) {
                badgesHtml += `<span class="sbadge">${escapeHtml(s.icon || '')} ${escapeHtml(s.label || s.name || '')}</span>`;
            }
            formCheckboxesHtml += `
                <label style="display:flex;align-items:center;gap:6px;font-size:.82rem;margin-bottom:4px">
                    <input type="checkbox" name="seasons[]" value="${s.id}" ${isAssigned ? 'checked' : ''}>
                    ${escapeHtml(s.icon || '')} ${escapeHtml(s.label || s.name || '')}
                </label>
            `;
        });
        
        tr.innerHTML = `
            <td><strong>${escapeHtml(city.display_name || city.name_en || city.name || '')}</strong></td>
            <td>
                ${city.image_url ? `<img src="${escapeHtml(city.image_url)}" style="width:60px;height:40px;object-fit:cover;border-radius:4px;margin-bottom:4px;display:block;">` : ''}
                ${(city.display_description || city.description) ? `<div style="font-size:0.75rem;color:#666;max-width:150px;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;" title="${escapeHtml(city.display_description || city.description || '')}">${escapeHtml(city.display_description || city.description || '')}</div>` : ''}
            </td>
            <td>
                <div class="season-badges">${badgesHtml}</div>
                <details style="margin-top:6px">
                    <summary style="font-size:.78rem;color:var(--primary);cursor:pointer">Edit seasons</summary>
                    <form onsubmit="submitUpdateSeasons(event, ${city.id})" style="padding:8px 0">
                        <input type="hidden" name="action" value="update_seasons">
                        <input type="hidden" name="city_id" value="${city.id}">
                        ${formCheckboxesHtml}
                        <button type="submit" class="btn btn-sm btn-primary" style="margin-top:6px">Save</button>
                    </form>
                </details>
            </td>
            <td style="font-size:.78rem;font-family:monospace">
                ${city.latitude ? `${parseFloat(city.latitude).toFixed(4)}, ${parseFloat(city.longitude).toFixed(4)}` : '<span style="color:#aaa">—</span>'}
            </td>
            <td>
                <div class="action-btns">
                    <button type="button" class="btn btn-sm" style="background:#e3f2fd;color:#1565c0;border:none;cursor:pointer" onclick="editCity(${city.id})">
                      <i class="fas fa-edit"></i>
                    </button>
                    <button type="button" class="btn btn-sm" style="background:#ffebee;color:#c62828;border:none;cursor:pointer" onclick="deleteCity(${city.id})">
                      <i class="fas fa-trash"></i>
                    </button>
                </div>
            </td>
        `;
        tbody.appendChild(tr);
    });
}

window.editCity = function(id) {
    const city = citiesData.find(c => c.id == id);
    if (!city) return;
    
    document.getElementById('edit_city_id').value = city.id;
    const nameEn = city.name_en || city.name || '';
    const nameAr = city.name_ar || '';
    const descEn = city.description_en || city.description || '';
    const descAr = city.description_ar || '';
    const nameEnEl = document.getElementById('city_name_input');
    const nameArEl = document.getElementById('city_name_ar_input');
    if (nameEnEl) nameEnEl.value = nameEn;
    if (nameArEl) nameArEl.value = nameAr;
    const descEnEl = document.querySelector('[name="city_desc"]');
    const descArEl = document.querySelector('[name="city_desc_ar"]');
    if (descEnEl) descEnEl.value = descEn;
    if (descArEl) descArEl.value = descAr;
    document.querySelector('[name="city_image_url"]').value = city.image_url || '';
    
    if (city.image_url) {
        var p = document.getElementById('cityImgPreview');
        p.src = city.image_url; 
        p.style.display = 'block';
    } else {
        document.getElementById('cityImgPreview').style.display = 'none';
    }
    
    if (city.latitude && city.longitude) {
        // Ensure map object is accessible globally to set view
        if (typeof cityMapObj !== 'undefined') {
            cityMapObj.setView([city.latitude, city.longitude], 10);
            let markerActive = false;
            cityMapObj.eachLayer(function(layer){ if(layer instanceof L.Marker) markerActive=layer; });
            if(markerActive) { markerActive.setLatLng([city.latitude, city.longitude]); }
        }
        document.getElementById('city_lat').value = city.latitude;
        document.getElementById('city_lng').value = city.longitude;
        document.getElementById('displayCityLat').value = parseFloat(city.latitude).toFixed(6);
        document.getElementById('displayCityLng').value = parseFloat(city.longitude).toFixed(6);
    } else {
        clearCityCoords();
    }
    
    // Check seasons
    let assigned = citySeasonsData[city.id] || [];
    document.querySelectorAll('input[name="city_seasons[]"]').forEach(cb => {
        cb.checked = assigned.includes(parseInt(cb.value)) || assigned.includes(cb.value.toString());
    });
    
    // UI updates
    document.getElementById('submitCityBtn').textContent = 'Update City';
    document.getElementById('cancelEditBtn').style.display = 'block';
    
    // Scroll to form
    document.querySelector('.panel').scrollIntoView({behavior: 'smooth'});
};

// Intercept Add/Edit form
document.getElementById('addCityForm').addEventListener('submit', async function(e) {
    e.preventDefault();
    const formData = new FormData(this);
    formData.append('ajax', '1');
    
    try {
        const res = await fetch('', { method: 'POST', body: formData });
        const json = await res.json();
        
        if (json.success) {
            showAlert(json.message || 'City saved successfully.', 'success');
            resetCityForm();
            fetchCities(); // Refresh the dynamic list
        } else {
            showAlert(json.error || 'Failed to save city.', 'error');
        }
    } catch (err) {
        console.error(err);
        showAlert('Network error occurred.', 'error');
    }
});

// Intercept Update Seasons
window.submitUpdateSeasons = async function(e, cityId) {
    e.preventDefault();
    const form = e.target;
    const formData = new FormData(form);
    formData.append('ajax', '1');
    formData.append('csrf_token', document.querySelector('input[name="csrf_token"]').value);
    
    try {
        const res = await fetch('', { method: 'POST', body: formData });
        const json = await res.json();
        if (json.success) {
            fetchCities();
        } else {
            alert(json.error || 'Failed to update seasons.');
        }
    } catch (err) {
        console.error(err);
    }
};

// Intercept Delete
window.deleteCity = async function(id) {
    const city = citiesData.find(c => c.id == id);
    if (!city) return;
    if (!confirm(String(ADMIN_CITY_DELETE_CONFIRM).replace('%s', (city.display_name || city.name_en || city.name_ar || city.name || ('#' + id))))) return;
    
    const formData = new FormData();
    formData.append('action', 'delete_city');
    formData.append('city_id', id);
    formData.append('ajax', '1');
    formData.append('csrf_token', document.querySelector('input[name="csrf_token"]').value);
    
    try {
        const res = await fetch('', { method: 'POST', body: formData });
        const json = await res.json();
        if (json.success) {
            fetchCities();
        } else {
            alert(json.error || 'Cannot delete city.');
        }
    } catch (err) {
        console.error(err);
    }
};

// Initial load
document.addEventListener('DOMContentLoaded', fetchCities);
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
