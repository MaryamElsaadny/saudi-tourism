<?php
// =============================================
// Admin – Add / Edit Place  (Leaflet.js GPS)
// Smart Tourism KSA
// No API key required – uses OpenStreetMap
// =============================================
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../config/database.php';
requireRole('admin');

$pageTitle = 'Add Place';
$editMode = false;
$place = null;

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
        redirect(baseUrl() . '/admin/add-place.php');
    }

    // Text fields
    $title = getPost('title');
    $location = getPost('location');
    $category = getPost('category');
    $price = getPost('price', 'Free');
    $hours = getPost('hours');
    $desc = getPost('description');

    // GPS coordinates – cast with floatval to prevent SQL injection
    $latitude = (isset($_POST['latitude']) && $_POST['latitude'] !== '') ? floatval($_POST['latitude']) : null;
    $longitude = (isset($_POST['longitude']) && $_POST['longitude'] !== '') ? floatval($_POST['longitude']) : null;

    // Server-side coordinate range validation
    $coordsValid = (
        $latitude !== null &&
        $longitude !== null &&
        $latitude >= -90 && $latitude <= 90 &&
        $longitude >= -180 && $longitude <= 180 &&
        !($latitude === 0.0 && $longitude === 0.0)
        );

    if (!$coordsValid) {
        setFlash('error', 'Please select a valid location on the map before saving.');
        redirect(baseUrl() . '/admin/add-place.php' . ($editMode ? '?edit=' . intval($_POST['place_id']) : ''));
    }

    // ── Image uploads – automatic WebP optimization for all 3 slots ─────────
    $uploadDir = __DIR__ . '/../uploads/places';

    // Helper: validate and process one optional image slot
    // Returns: null (no file), 'too_large', false (error), or filename string
    $processSlot = function (string $inputName) use ($uploadDir): mixed {
        if (!isset($_FILES[$inputName]) || $_FILES[$inputName]['error'] === UPLOAD_ERR_NO_FILE) {
            return null; // Not uploaded – keep existing value
        }
        return uploadFileOptimized($inputName, $uploadDir);
    };

    $photoMain = $processSlot('image');
    $photoTwo = $processSlot('image_two');
    $photoThree = $processSlot('image_three');

    // Block on any size / processing error (for any slot)
    $uploadErrors = [
        'image' => $photoMain,
        'image_two' => $photoTwo,
        'image_three' => $photoThree,
    ];
    foreach ($uploadErrors as $slot => $result) {
        if ($result === 'too_large') {
            setFlash('error', 'One of the images is too large. Please upload images under 10 MB each.');
            redirect(baseUrl() . '/admin/add-place.php' . ($editMode ? '?edit=' . intval($_POST['place_id']) : ''));
        }
        if ($result === false) {
            setFlash('error', 'An image could not be processed. Please upload valid JPEG, PNG, or WebP files.');
            redirect(baseUrl() . '/admin/add-place.php' . ($editMode ? '?edit=' . intval($_POST['place_id']) : ''));
        }
    }

    // Persist using PDO prepared statements
    if ($editMode && isset($_POST['place_id'])) {
        $placeID = intval($_POST['place_id']);

        // Build dynamic UPDATE: only overwrite image columns that were re-uploaded
        $setClauses = [
            'placeTitle=?', 'placeLocation=?', 'placeCategory=?', 'ticketPrice=?',
            'openingHours=?', 'placeDesc=?', 'latitude=?', 'longitude=?',
        ];
        $params = [$title, $location, $category, $price, $hours, $desc, $latitude, $longitude];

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
        $sql = 'UPDATE place SET ' . implode(', ', $setClauses) . ' WHERE placeID=?';
        $pdo->prepare($sql)->execute($params);

        setFlash('success', 'Place updated successfully!');
    }
    else {
        $stmt = $pdo->prepare("
            INSERT INTO place
                (placeTitle, placeLocation, placeCategory, ticketPrice,
                 openingHours, placeDesc, placeImage, placeImage2, placeImage3, latitude, longitude)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
        ");
        $stmt->execute([$title, $location, $category, $price, $hours, $desc,
            $photoMain, $photoTwo, $photoThree, $latitude, $longitude]);
        setFlash('success', 'Place added successfully!');
    }

    redirect(baseUrl() . '/admin/manage-places.php');
}

// Coordinates for edit mode (null = no saved location)
$editLat = ($editMode && isset($place['latitude']) && $place['latitude'] !== null) ? floatval($place['latitude']) : null;
$editLng = ($editMode && isset($place['longitude']) && $place['longitude'] !== null) ? floatval($place['longitude']) : null;

require_once __DIR__ . '/../includes/header.php';
?>

<?php /* ─── Leaflet CSS injected into <body> before the map div renders ─── */?>
<!-- Leaflet CSS -->
<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />



<!--
  CRITICAL inline fix: Leaflet tiles MUST have position:absolute and the container
  must establish a stacking context. This block ensures that even if the external
  stylesheet loads late, the map container is still sized correctly.
-->
<style>
#leaflet-map {
    width: 100%;
    height: 350px;
    border-radius: 12px;
    border: 2px solid #e0e0e0;
    box-shadow: 0 4px 20px rgba(0,0,0,0.10);
    /* MUST be set for Leaflet tile layers to render */
    position: relative;
    z-index: 1;
    background: #e8e8e8;
}
/* Ensure Leaflet pane elements stack above site chrome */
.leaflet-pane,
.leaflet-tile,
.leaflet-marker-icon,
.leaflet-marker-shadow,
.leaflet-tile-container,
.leaflet-map-pane svg,
.leaflet-map-pane canvas,
.leaflet-zoom-box,
.leaflet-image-layer,
.leaflet-layer {
    position: absolute;
    left: 0;
    top: 0;
}
.leaflet-container {
    overflow: hidden;
}
</style>

<!-- ===== Page Banner ===== -->
<div class="page-banner" style="background-image: url('https://images.unsplash.com/photo-1578895101408-1a36b834405b?w=1200');">
    <h1><?php echo $editMode ? 'Update Place' : 'Add New Place'; ?></h1>
</div>

<!-- ===== Form Section ===== -->
<section class="form-section">
    <div class="form-container wide">
        <a href="<?php echo $base; ?>/admin/manage-places.php" class="btn btn-outline btn-sm mb-20">
            <i class="fas fa-arrow-left"></i> Back to Places
        </a>

        <form method="POST" action="" enctype="multipart/form-data" id="placeForm">
            <?php echo csrfField(); ?>
            <?php if ($editMode): ?>
                <input type="hidden" name="place_id" value="<?php echo $place['placeID']; ?>">
            <?php
endif; ?>

            <!-- Hidden GPS inputs (submitted with form) -->
            <input type="hidden" id="latitude"  name="latitude"  value="<?php echo $editLat !== null ? $editLat : ''; ?>">
            <input type="hidden" id="longitude" name="longitude" value="<?php echo $editLng !== null ? $editLng : ''; ?>">

            <!-- Row 1: Title + City -->
            <div class="form-row">
                <div class="form-group">
                    <label for="title"><i class="fas fa-heading"></i> Title *</label>
                    <input type="text" id="title" name="title" class="form-control"
                           placeholder="Place title"
                           value="<?php echo $editMode ? htmlspecialchars($place['placeTitle']) : ''; ?>" required>
                </div>
                <div class="form-group">
                    <label for="location"><i class="fas fa-map-marker-alt"></i> City *</label>
                    <select id="location" name="location" class="form-control" required>
                        <option value="">Select City</option>
                        <?php
$cities = ['Riyadh', 'Jeddah', 'Makkah', 'Madinah', 'Dammam', 'Al-Ula', 'Abha', 'Taif', 'Tabuk', 'Jazan', 'Hail', 'Al Baha'];
foreach ($cities as $city):
    $sel = ($editMode && $place['placeLocation'] === $city) ? 'selected' : '';
?>
                            <option value="<?php echo $city; ?>" <?php echo $sel; ?>><?php echo $city; ?></option>
                        <?php
endforeach; ?>
                    </select>
                </div>
            </div>

            <!-- Row 2: Category + Price -->
            <div class="form-row">
                <div class="form-group">
                    <label for="category"><i class="fas fa-tag"></i> Category</label>
                    <select id="category" name="category" class="form-control">
                        <?php
$cats = ['History', 'Cultural & Heritage', 'Nature & Desert', 'Adventure & Outdoor', 'Entertainment & Leisure', 'Religious'];
foreach ($cats as $c):
    $sel = ($editMode && $place['placeCategory'] === $c) ? 'selected' : '';
?>
                            <option value="<?php echo $c; ?>" <?php echo $sel; ?>><?php echo $c; ?></option>
                        <?php
endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label for="price"><i class="fas fa-money-bill"></i> Ticket Price</label>
                    <input type="text" id="price" name="price" class="form-control"
                           placeholder="e.g. 50 SR or Free"
                           value="<?php echo $editMode ? htmlspecialchars($place['ticketPrice']) : 'Free'; ?>">
                </div>
            </div>

            <!-- Opening Hours -->
            <div class="form-group">
                <label for="hours"><i class="fas fa-clock"></i> Opening Hours</label>
                <input type="text" id="hours" name="hours" class="form-control"
                       placeholder="e.g. 9:00 AM - 5:00 PM"
                       value="<?php echo $editMode ? htmlspecialchars($place['openingHours'] ?? '') : ''; ?>">
            </div>

            <!-- ============================================
                 IMAGE UPLOADS (3 slots, all optional)
                 Main Image / Gallery Image 2 / Gallery Image 3
                 ============================================ -->
            <div style="background:#f8f9fa;border:1.5px solid #e9ecef;border-radius:14px;padding:22px 20px;margin-bottom:22px;">
                <div style="font-size:0.95rem;font-weight:700;color:var(--primary-dark);margin-bottom:18px;">
                    <i class="fas fa-images" style="color:var(--primary);margin-right:6px;"></i>
                    Place Images
                    <span style="font-size:0.78rem;font-weight:400;color:var(--text-light);margin-left:8px;">All optional &middot; JPEG / PNG / WebP &middot; max 10 MB each &middot; auto-converted to WebP</span>
                </div>

                <?php
// Build each image upload slot
$imgSlots = [
    ['id' => 'image', 'name' => 'image', 'label' => 'Main Image', 'icon' => 'fa-image', 'hint' => 'Large left panel', 'col' => 'placeImage'],
    ['id' => 'image_two', 'name' => 'image_two', 'label' => 'Gallery Image 2', 'icon' => 'fa-images', 'hint' => 'Top-right panel', 'col' => 'image_two'],
    ['id' => 'image_three', 'name' => 'image_three', 'label' => 'Gallery Image 3', 'icon' => 'fa-clone', 'hint' => 'Bottom-right panel', 'col' => 'image_three'],
];
foreach ($imgSlots as $slot):
    $currentFile = ($editMode && !empty($place[$slot['col']])) ? $place[$slot['col']] : null;
?>
                <div class="form-group" style="margin-bottom:18px;">
                    <label for="<?php echo $slot['id']; ?>" style="font-size:0.88rem;font-weight:600;margin-bottom:6px;display:flex;align-items:center;gap:6px;">
                        <i class="fas <?php echo $slot['icon']; ?>" style="color:var(--primary);"></i>
                        <?php echo $slot['label']; ?>
                        <span style="font-size:0.76rem;font-weight:400;color:var(--text-light);">(<?php echo $slot['hint']; ?>)</span>
                    </label>
                    <input type="file"
                           id="<?php echo $slot['id']; ?>"
                           name="<?php echo $slot['name']; ?>"
                           class="form-control"
                           accept="image/jpeg,image/png,image/webp"
                           data-warning="warn-<?php echo $slot['id']; ?>"
                           data-preview="prev-<?php echo $slot['id']; ?>">
                    <!-- 10 MB warning -->
                    <div id="warn-<?php echo $slot['id']; ?>"
                         style="display:none;margin-top:6px;padding:7px 11px;border-radius:8px;
                                background:#fff3cd;border:1.5px solid #ffc107;color:#856404;font-size:0.82rem;">
                        <i class="fas fa-exclamation-triangle"></i>
                        <strong>File too large.</strong> Please choose an image under 10 MB.
                    </div>
                    <!-- Current / live preview -->
                    <?php if ($currentFile): ?>
                    <div style="margin-top:10px;display:flex;align-items:center;gap:10px;">
                        <img id="prev-<?php echo $slot['id']; ?>"
                             src="<?php echo $base; ?>/uploads/places/<?php echo $currentFile; ?>"
                             alt="Current <?php echo $slot['label']; ?>"
                             style="width:130px;height:86px;object-fit:cover;border-radius:8px;border:1.5px solid #dee2e6;">
                        <span style="font-size:0.78rem;color:var(--text-light);">Current image — upload a new one to replace.</span>
                    </div>
                    <?php
    else: ?>
                    <img id="prev-<?php echo $slot['id']; ?>" src="" alt="Preview"
                         style="display:none;width:130px;height:86px;object-fit:cover;border-radius:8px;
                                margin-top:10px;border:1.5px solid #dee2e6;">
                    <?php
    endif; ?>
                </div>
                <?php
endforeach; ?>
            </div><!-- /image-uploads -->

            <!-- Shared JS: wire all image inputs with size-check + live preview -->
            <script>
            (function(){
                var MAX = 10 * 1024 * 1024;
                var inputs = document.querySelectorAll('input[type="file"][data-preview]');
                inputs.forEach(function(inp){
                    var warnId = inp.getAttribute('data-warning');
                    var prevId = inp.getAttribute('data-preview');
                    var warn   = document.getElementById(warnId);
                    var prev   = document.getElementById(prevId);
                    inp.addEventListener('change', function(){
                        var file = this.files[0];
                        if (!file) return;
                        if (file.size > MAX) {
                            warn.style.display = 'block';
                            this.value = '';
                            return;
                        }
                        warn.style.display = 'none';
                        var reader = new FileReader();
                        reader.onload = function(e){
                            prev.src = e.target.result;
                            prev.style.display = 'block';
                        };
                        reader.readAsDataURL(file);
                    });
                });
            }());
            </script>

            <!-- Description -->
            <div class="form-group">
                <label for="description"><i class="fas fa-align-left"></i> Description</label>
                <textarea id="description" name="description" class="form-control"
                          placeholder="Place description..."><?php echo $editMode ? htmlspecialchars($place['placeDesc'] ?? '') : ''; ?></textarea>
            </div>

            <!-- =============================================
                 GPS LOCATION PICKER
                 Leaflet.js + OpenStreetMap — no API key
                 ============================================= -->
            <div class="form-group" style="margin-top:28px;">
                <label style="font-size:1rem;font-weight:600;color:var(--text-dark);display:block;margin-bottom:10px;">
                    <i class="fas fa-map-marked-alt" style="color:var(--primary);"></i>
                    GPS Location *
                    <span style="font-size:0.78rem;font-weight:400;color:var(--text-light);margin-left:6px;">
                        Click on the map to drop a pin, then drag to fine-tune.
                    </span>
                </label>

                <!-- Info tip -->
                <div style="background:#e8f4fd;border-left:4px solid #2196f3;border-radius:0 8px 8px 0;
                            padding:10px 14px;margin-bottom:12px;font-size:0.85rem;color:#1565c0;">
                    <i class="fas fa-info-circle"></i>
                    <strong>Tip:</strong> Click anywhere on the map to place the red marker.
                    Drag the marker to fine-tune the position.
                </div>

                <!-- THE MAP DIV – Leaflet renders into this element.
                     Height must be set via CSS BEFORE Leaflet init.
                     The <style> block above handles this. -->
                <div id="leaflet-map"></div>

                <!-- Coordinate display panel -->
                <div style="margin-top:14px;padding:14px 18px;border-radius:10px;
                            background:linear-gradient(135deg,#f0f9ff,#e8f5e9);
                            border:1.5px solid #b2dfdb;display:flex;gap:16px;
                            flex-wrap:wrap;align-items:center;">

                    <div style="display:flex;align-items:center;gap:8px;">
                        <span style="font-size:0.78rem;font-weight:600;text-transform:uppercase;
                                     color:#00796b;letter-spacing:.5px;">Latitude</span>
                        <input type="text" id="displayLat" readonly
                               value="<?php echo $editLat !== null ? $editLat : ''; ?>"
                               placeholder="Not selected"
                               style="border:1.5px solid #b2dfdb;border-radius:8px;padding:6px 12px;
                                      font-size:0.95rem;font-family:'Courier New',monospace;
                                      color:#1a1a1a;background:#fff;width:160px;text-align:center;outline:none;">
                    </div>

                    <div style="display:flex;align-items:center;gap:8px;">
                        <span style="font-size:0.78rem;font-weight:600;text-transform:uppercase;
                                     color:#00796b;letter-spacing:.5px;">Longitude</span>
                        <input type="text" id="displayLng" readonly
                               value="<?php echo $editLng !== null ? $editLng : ''; ?>"
                               placeholder="Not selected"
                               style="border:1.5px solid #b2dfdb;border-radius:8px;padding:6px 12px;
                                      font-size:0.95rem;font-family:'Courier New',monospace;
                                      color:#1a1a1a;background:#fff;width:160px;text-align:center;outline:none;">
                    </div>

                    <div id="coordStatus" style="font-size:0.82rem;color:#777;flex:1;">
                        <?php if ($editLat !== null): ?>
                            <i class="fas fa-check-circle" style="color:#43a047;"></i> Location selected
                        <?php
else: ?>
                            <i class="fas fa-info-circle"></i> No location selected
                        <?php
endif; ?>
                    </div>

                    <button type="button" onclick="clearLocation()"
                            style="background:none;border:1.5px solid #ef9a9a;color:#e53935;
                                   border-radius:8px;padding:5px 12px;cursor:pointer;
                                   font-size:0.82rem;transition:all .2s;">
                        <i class="fas fa-times"></i> Clear
                    </button>
                </div>

                <!-- Validation error shown by JS -->
                <div id="mapError"
                     style="display:none;margin-top:10px;padding:10px 14px;border-radius:8px;
                            background:#fff3cd;border:1.5px solid #ffc107;color:#856404;font-size:0.85rem;">
                    <i class="fas fa-exclamation-triangle"></i>
                    Please click on the map to select a GPS location before saving.
                </div>
            </div>
            <!-- END GPS SECTION -->

            <button type="submit" class="btn btn-primary btn-block" style="margin-top:28px;">
                <?php echo $editMode ? 'Update Place' : 'Add Place'; ?>
            </button>
        </form>
    </div>
</section>

<!-- ════════════════════════════════════════════════════
     Leaflet JS + Map Initialisation
     Placed BEFORE footer.php so it is inside <main>,
     within the valid document body.
     ════════════════════════════════════════════════════ -->

<!-- ── Graceful error function if CDN fails ─────────────────────────── -->
<script>
function showMapLoadError() {
    var el = document.getElementById('leaflet-map');
    if (el) {
        el.innerHTML =
            '<div style="display:flex;flex-direction:column;align-items:center;'+
            'justify-content:center;height:100%;gap:12px;color:#c62828;'+
            'background:#fff8f8;border-radius:10px;padding:20px;text-align:center;">'+
            '<i class="fas fa-exclamation-triangle" style="font-size:2rem;"></i>'+
            '<strong>Map failed to load</strong>'+
            '<span style="font-size:0.85rem;color:#555;">'+
            'Check your internet connection and <a href="" style="color:#1565c0;">refresh the page</a>.'+
            '</span></div>';
    }
}
</script>

<!-- Leaflet JS – no integrity attribute (avoids SRI mismatch on CDN edge caches) -->
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"
        id="leafletScript"
        onerror="showMapLoadError()"></script>

<!-- Step 2: initialise the map once Leaflet is available and the DOM is ready -->
<script>
(function () {
    'use strict';

    // ── Coordinates passed from PHP ──────────────────────────
    var EDIT_LAT = <?php echo($editLat !== null) ? json_encode($editLat) : 'null'; ?>;
    var EDIT_LNG = <?php echo($editLng !== null) ? json_encode($editLng) : 'null'; ?>;

    // Saudi Arabia centre / zoom defaults
    var SA_LAT  = 24.7136;
    var SA_LNG  = 46.6753;
    var SA_ZOOM = 6;

    var map, marker;

    // ── initMap – create map, tiles, marker, events ───────────
    function initMap() {

        // Red marker icon (created inside initMap so L is guaranteed to exist)
        var redIcon = L.icon({
            iconUrl:     'https://raw.githubusercontent.com/pointhi/leaflet-color-markers/master/img/marker-icon-2x-red.png',
            shadowUrl:   'https://cdnjs.cloudflare.com/ajax/libs/leaflet/1.9.4/images/marker-shadow.png',
            iconSize:    [25, 41],
            iconAnchor:  [12, 41],
            popupAnchor: [1, -34],
            shadowSize:  [41, 41]
        });
        var startLat  = (EDIT_LAT !== null) ? EDIT_LAT  : SA_LAT;
        var startLng  = (EDIT_LNG !== null) ? EDIT_LNG  : SA_LNG;
        var startZoom = (EDIT_LAT !== null) ? 14         : SA_ZOOM;

        // Create the Leaflet map instance
        map = L.map('leaflet-map', {
            center:          [startLat, startLng],
            zoom:            startZoom,
            scrollWheelZoom: true,
            doubleClickZoom: false   // we use dblclick for nothing; single click places marker
        });

        // OpenStreetMap tile layer (free, no API key)
        L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
            maxZoom:     19,
            attribution: '&copy; <a href="https://www.openstreetmap.org/copyright" target="_blank">OpenStreetMap</a> contributors'
        }).addTo(map);

        // Create the draggable marker
        marker = L.marker([startLat, startLng], {
            draggable: true,
            icon:      redIcon
        });

        // In edit mode: show marker at saved position
        // In add mode: hide marker until user clicks
        if (EDIT_LAT !== null) {
            marker.addTo(map);
            marker.bindPopup('📍 <b>Saved location</b><br>Drag to adjust.').openPopup();
        }

        // ── Event: single click on map → place/move marker ───
        map.on('click', function (e) {
            dropMarker(e.latlng.lat, e.latlng.lng);
        });

        // ── Event: drag end → update coords ──────────────────
        marker.on('dragend', function () {
            var pos = marker.getLatLng();
            setCoords(pos.lat, pos.lng);
        });
    }

    // ── dropMarker – move marker and update all inputs ───────
    function dropMarker(lat, lng) {
        if (!map.hasLayer(marker)) {
            marker.addTo(map);
        }
        marker.setLatLng([lat, lng]);
        marker.bindPopup('📍 <b>Selected location</b><br>Drag to adjust.').openPopup();
        setCoords(lat, lng);
    }

    // ── setCoords – sync hidden inputs + visible display ──────
    function setCoords(lat, lng) {
        var latStr = parseFloat(lat).toFixed(8);
        var lngStr = parseFloat(lng).toFixed(8);

        // Hidden form fields
        document.getElementById('latitude').value  = latStr;
        document.getElementById('longitude').value = lngStr;

        // Visible readonly display
        document.getElementById('displayLat').value = latStr;
        document.getElementById('displayLng').value = lngStr;

        // Status badge
        document.getElementById('coordStatus').innerHTML =
            '<i class="fas fa-check-circle" style="color:#43a047;"></i> Location selected';

        // Hide error if previously shown
        document.getElementById('mapError').style.display = 'none';
        document.getElementById('leaflet-map').style.border = '2px solid #e0e0e0';
    }

    // ── clearLocation – exposed globally for the Clear button ─
    window.clearLocation = function () {
        document.getElementById('latitude').value   = '';
        document.getElementById('longitude').value  = '';
        document.getElementById('displayLat').value = '';
        document.getElementById('displayLng').value = '';
        document.getElementById('coordStatus').innerHTML =
            '<i class="fas fa-info-circle"></i> No location selected';
        if (marker && map.hasLayer(marker)) {
            map.removeLayer(marker);
        }
    };

    // ── Form validation: block submit without coords ──────────
    document.getElementById('placeForm').addEventListener('submit', function (e) {
        var lat = document.getElementById('latitude').value;
        var lng = document.getElementById('longitude').value;
        if (lat === '' || lng === '') {
            e.preventDefault();
            document.getElementById('leaflet-map').scrollIntoView({ behavior: 'smooth', block: 'center' });
            document.getElementById('leaflet-map').style.border = '2px solid #e53935';
            document.getElementById('mapError').style.display   = 'block';
            document.getElementById('coordStatus').innerHTML =
                '<i class="fas fa-exclamation-circle" style="color:#e53935;"></i>' +
                ' <span style="color:#e53935;">Click the map to select a location.</span>';
            // Reset border highlight after 3 s
            setTimeout(function () {
                document.getElementById('leaflet-map').style.border = '2px solid #e0e0e0';
            }, 3000);
        }
    });

    // ── Boot: run initMap after DOM is fully parsed ───────────
    // Wrapped in boot() to guard against L being undefined
    // when Leaflet fails to load (CDN down / no internet).
    function boot() {
        if (typeof L === 'undefined') {
            // Leaflet script failed to load – show a friendly message
            showMapLoadError();
            return;
        }
        initMap();
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', boot);
    } else {
        boot();
    }

}());
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
