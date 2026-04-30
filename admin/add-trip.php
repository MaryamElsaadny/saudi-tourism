<?php
// =============================================
// Admin: Add Trip – Smart Tourism KSA
// =============================================
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../config/database.php';
requireRole('admin');

$pageTitle = 'Add New Trip';

// Fetch all active guides for dropdown
$guides = $pdo->query("SELECT tourID, tourName FROM tourguide WHERE tourState = 'active' ORDER BY tourName ASC")->fetchAll();

// ---- Handle Form Submit ----
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCSRF()) {
        redirect(baseUrl() . '/admin/add-trip.php');
    }

    $title       = getPost('title');
    $description = getPost('description');
    $location    = getPost('location');
    $category    = getPost('category');
    $price       = (float)getPost('price', '0');
    $startDate   = getPost('start_date');
    $endDate     = getPost('end_date');
    $maxPart     = (int)getPost('max_participants', '20');
    $guideId     = getPost('guide_id') !== '' ? (int)getPost('guide_id') : null;
    $lat         = (isset($_POST['latitude'])  && $_POST['latitude']  !== '') ? floatval($_POST['latitude'])  : null;
    $lng         = (isset($_POST['longitude']) && $_POST['longitude'] !== '') ? floatval($_POST['longitude']) : null;

    // Image upload to uploads/trips/
    $uploadDir = __DIR__ . '/../uploads/trips';
    if (!is_dir($uploadDir)) mkdir($uploadDir, 0777, true);
    $imageName = uploadFileOptimized('image', $uploadDir);
    if ($imageName === 'too_large') {
        setFlash('error', 'Image file is too large (max 10 MB).');
        redirect(baseUrl() . '/admin/add-trip.php');
    }
    if ($imageName === false) {
        setFlash('error', 'Invalid image format. Please upload JPG, PNG, or WebP.');
        redirect(baseUrl() . '/admin/add-trip.php');
    }

    $pdo->prepare("
        INSERT INTO trips (title, description, location, image, category, price,
                           start_date, end_date, max_participants, current_participants,
                           guide_id, latitude, longitude, status, status_moderation, created_at, updated_at)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, 0, ?, ?, ?, 'upcoming', 'approved', NOW(), NOW())
    ")->execute([$title, $description, $location, $imageName, $category, $price,
                 $startDate, $endDate, $maxPart, $guideId, $lat, $lng]);

    setFlash('success', 'Trip created successfully!');
    redirect(baseUrl() . '/admin/manage-trips.php');
}

require_once __DIR__ . '/../includes/header.php';
?>

<!-- Leaflet CSS -->
<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />

<style>
#trip-map-picker {
    width: 100%;
    height: 360px;
    border-radius: 12px;
    border: 2px solid #e0e0e0;
    box-shadow: 0 4px 20px rgba(0,0,0,0.09);
    position: relative;
    z-index: 1;
    background: #e8e8e8;
}
.leaflet-pane, .leaflet-tile, .leaflet-marker-icon,
.leaflet-marker-shadow, .leaflet-tile-container,
.leaflet-map-pane svg, .leaflet-map-pane canvas,
.leaflet-zoom-box, .leaflet-image-layer, .leaflet-layer {
    position: absolute; left: 0; top: 0;
}
.leaflet-container { overflow: hidden; }
</style>

<div class="page-banner" style="background-image: url('https://images.unsplash.com/photo-1469854523086-cc02fe5d8800?w=1200');">
    <h1>Add New Trip</h1>
</div>

<section class="form-section">
    <div class="form-container wide">
        <a href="<?php echo $base; ?>/admin/manage-trips.php" class="btn btn-outline btn-sm mb-20">
            <i class="fas fa-arrow-left"></i> Back to Trips
        </a>

        <form method="POST" action="" enctype="multipart/form-data" id="tripForm">
            <?php echo csrfField(); ?>

            <!-- Hidden GPS inputs (populated by map) -->
            <input type="hidden" id="latitude"  name="latitude"  value="">
            <input type="hidden" id="longitude" name="longitude" value="">

            <!-- Row 1: Title + Location -->
            <div class="form-row">
                <div class="form-group">
                    <label for="title"><i class="fas fa-heading"></i> Trip Title *</label>
                    <input type="text" id="title" name="title" class="form-control" placeholder="e.g. AlUla Desert Expedition" required>
                </div>
                <div class="form-group">
                    <label for="location"><i class="fas fa-map-marker-alt"></i> Location *</label>
                    <input type="text" id="location" name="location" class="form-control" placeholder="e.g. Riyadh" required>
                </div>
            </div>

            <!-- Row 2: Category + Guide -->
            <div class="form-row">
                <div class="form-group">
                    <label for="category"><i class="fas fa-tag"></i> Category *</label>
                    <select id="category" name="category" class="form-control" required>
                        <option value="">-- Select Category --</option>
                        <option value="Cultural">Cultural</option>
                        <option value="Adventure">Adventure</option>
                        <option value="Historical">Historical</option>
                        <option value="Nature">Nature</option>
                        <option value="Desert">Desert</option>
                        <option value="Entertainment">Entertainment</option>
                    </select>
                </div>
                <div class="form-group">
                    <label for="guide_id"><i class="fas fa-user-tie"></i> Assign Guide</label>
                    <select id="guide_id" name="guide_id" class="form-control">
                        <option value="">-- No Guide --</option>
                        <?php foreach ($guides as $g): ?>
                        <option value="<?php echo $g['tourID']; ?>"><?php echo htmlspecialchars($g['tourName']); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>

            <!-- Row 3: Price + Max Participants -->
            <div class="form-row">
                <div class="form-group">
                    <label for="price"><i class="fas fa-coins"></i> Price (SAR)</label>
                    <input type="number" id="price" name="price" class="form-control" placeholder="0.00" min="0" step="0.01" value="0">
                </div>
                <div class="form-group">
                    <label for="max_participants"><i class="fas fa-users"></i> Max Participants</label>
                    <input type="number" id="max_participants" name="max_participants" class="form-control" placeholder="20" min="1" value="20">
                </div>
            </div>

            <!-- Row 4: Start Date + End Date -->
            <div class="form-row">
                <div class="form-group">
                    <label for="start_date"><i class="fas fa-calendar-plus"></i> Start Date *</label>
                    <input type="date" id="start_date" name="start_date" class="form-control" required>
                </div>
                <div class="form-group">
                    <label for="end_date"><i class="fas fa-calendar-minus"></i> End Date *</label>
                    <input type="date" id="end_date" name="end_date" class="form-control" required>
                </div>
            </div>

            <!-- Image Upload -->
            <div class="form-group">
                <label for="image"><i class="fas fa-image"></i> Trip Image</label>
                <input type="file" id="image" name="image" class="form-control" accept="image/*" data-preview="img-preview">
                <img id="img-preview" src="" alt="Preview" style="display:none; width:200px; height:130px; object-fit:cover; border-radius:10px; margin-top:10px;">
            </div>

            <!-- Description -->
            <div class="form-group">
                <label for="description"><i class="fas fa-align-left"></i> Description</label>
                <textarea id="description" name="description" class="form-control" rows="5" placeholder="Describe what participants will experience on this trip..."></textarea>
            </div>

            <!-- ============================================================
                 GPS LOCATION PICKER — Leaflet.js + OpenStreetMap (no API key)
                 ============================================================ -->
            <div class="form-group" style="margin-top:28px;">
                <label style="font-size:1rem;font-weight:600;color:var(--text-dark);display:block;margin-bottom:10px;">
                    <i class="fas fa-map-marked-alt" style="color:var(--primary);"></i>
                    Trip Location on Map
                    <span style="font-size:0.78rem;font-weight:400;color:var(--text-light);margin-left:6px;">
                        Click the map to pin the exact location. Drag to fine-tune.
                    </span>
                </label>

                <!-- Info tip -->
                <div style="background:#e8f4fd;border-left:4px solid #2196f3;border-radius:0 8px 8px 0;
                            padding:10px 14px;margin-bottom:12px;font-size:0.85rem;color:#1565c0;">
                    <i class="fas fa-info-circle"></i>
                    <strong>Tip:</strong> Click anywhere on the map to drop a red marker. Drag it to fine-tune.
                    The coordinates update automatically.
                </div>

                <div id="trip-map-picker"></div>

                <!-- Coordinate display -->
                <div style="margin-top:14px;padding:14px 18px;border-radius:10px;
                            background:linear-gradient(135deg,#f0f9ff,#e8f5e9);
                            border:1.5px solid #b2dfdb;display:flex;gap:16px;
                            flex-wrap:wrap;align-items:center;">

                    <div style="display:flex;align-items:center;gap:8px;">
                        <span style="font-size:0.78rem;font-weight:600;text-transform:uppercase;color:#00796b;letter-spacing:.5px;">Latitude</span>
                        <input type="text" id="displayLat" readonly placeholder="Not selected"
                               style="border:1.5px solid #b2dfdb;border-radius:8px;padding:6px 12px;
                                      font-size:0.95rem;font-family:'Courier New',monospace;
                                      color:#1a1a1a;background:#fff;width:160px;text-align:center;outline:none;">
                    </div>

                    <div style="display:flex;align-items:center;gap:8px;">
                        <span style="font-size:0.78rem;font-weight:600;text-transform:uppercase;color:#00796b;letter-spacing:.5px;">Longitude</span>
                        <input type="text" id="displayLng" readonly placeholder="Not selected"
                               style="border:1.5px solid #b2dfdb;border-radius:8px;padding:6px 12px;
                                      font-size:0.95rem;font-family:'Courier New',monospace;
                                      color:#1a1a1a;background:#fff;width:160px;text-align:center;outline:none;">
                    </div>

                    <div id="coordStatus" style="font-size:0.82rem;color:#777;flex:1;">
                        <i class="fas fa-info-circle"></i> No location selected (optional)
                    </div>

                    <button type="button" onclick="clearLocation()"
                            style="background:none;border:1.5px solid #ef9a9a;color:#e53935;
                                   border-radius:8px;padding:5px 12px;cursor:pointer;
                                   font-size:0.82rem;transition:all .2s;">
                        <i class="fas fa-times"></i> Clear
                    </button>
                </div>
            </div>
            <!-- END GPS SECTION -->

            <button type="submit" class="btn btn-primary btn-block" style="margin-top:28px;">
                <i class="fas fa-plus-circle"></i> Create Trip
            </button>
        </form>
    </div>
</section>

<!-- Image preview script -->
<script>
(function(){
    var inp = document.getElementById('image');
    var prev = document.getElementById('img-preview');
    if (inp && prev) {
        inp.addEventListener('change', function(){
            var file = this.files[0];
            if (!file) return;
            var reader = new FileReader();
            reader.onload = function(e){ prev.src = e.target.result; prev.style.display = 'block'; };
            reader.readAsDataURL(file);
        });
    }
}());
</script>

<!-- Leaflet JS -->
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
<script>
(function () {
    'use strict';

    var SA_LAT = 24.7136, SA_LNG = 46.6753, SA_ZOOM = 6;
    var map, marker;

    var redIcon = null;

    function initMap() {
        if (typeof L === 'undefined') return;

        redIcon = L.icon({
            iconUrl:     'https://raw.githubusercontent.com/pointhi/leaflet-color-markers/master/img/marker-icon-2x-red.png',
            shadowUrl:   'https://cdnjs.cloudflare.com/ajax/libs/leaflet/1.9.4/images/marker-shadow.png',
            iconSize: [25,41], iconAnchor: [12,41], popupAnchor: [1,-34], shadowSize: [41,41]
        });

        map = L.map('trip-map-picker', {
            center: [SA_LAT, SA_LNG], zoom: SA_ZOOM, scrollWheelZoom: true, doubleClickZoom: false
        });

        L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
            maxZoom: 19,
            attribution: '&copy; <a href="https://www.openstreetmap.org/copyright" target="_blank">OpenStreetMap</a> contributors'
        }).addTo(map);

        marker = L.marker([SA_LAT, SA_LNG], { draggable: true, icon: redIcon });

        map.on('click', function (e) { dropMarker(e.latlng.lat, e.latlng.lng); });
        marker.on('dragend', function () { var p = marker.getLatLng(); setCoords(p.lat, p.lng); });
    }

    function dropMarker(lat, lng) {
        if (!map.hasLayer(marker)) marker.addTo(map);
        marker.setLatLng([lat, lng]);
        marker.bindPopup('📍 <b>Selected location</b><br>Drag to adjust.').openPopup();
        setCoords(lat, lng);
    }

    function setCoords(lat, lng) {
        var latStr = parseFloat(lat).toFixed(8);
        var lngStr = parseFloat(lng).toFixed(8);
        document.getElementById('latitude').value  = latStr;
        document.getElementById('longitude').value = lngStr;
        document.getElementById('displayLat').value = latStr;
        document.getElementById('displayLng').value = lngStr;
        document.getElementById('coordStatus').innerHTML =
            '<i class="fas fa-check-circle" style="color:#43a047;"></i> Location selected';
    }

    window.clearLocation = function () {
        document.getElementById('latitude').value   = '';
        document.getElementById('longitude').value  = '';
        document.getElementById('displayLat').value = '';
        document.getElementById('displayLng').value = '';
        document.getElementById('coordStatus').innerHTML =
            '<i class="fas fa-info-circle"></i> No location selected (optional)';
        if (marker && map.hasLayer(marker)) map.removeLayer(marker);
    };

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initMap);
    } else {
        initMap();
    }
}());
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>

