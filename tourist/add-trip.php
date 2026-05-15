<?php
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../config/database.php';
requireRole('tourist');

$pageTitle = 'Smart Trip Planner';
$touristID = getUserId();
$editMode = false;
$trip = null;

if (isset($_GET['edit'])) {
    $editMode = true;
    $stmt = $pdo->prepare("SELECT * FROM privatetrip WHERE tripID = ? AND touristID = ?");
    $stmt->execute([intval($_GET['edit']), $touristID]);
    $trip = $stmt->fetch();
    if (!$trip) {
        setFlash('error', 'Trip not found.');
        redirect(baseUrl() . '/tourist/manage-trips.php');
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCSRF()) redirect(baseUrl() . '/tourist/add-trip.php');

    $destination = getPost('destination');
    $startDate   = getPost('start_date');
    $endDate     = getPost('end_date');
    $numPersons  = intval(getPost('num_persons', '1'));
    $tripType    = getPost('trip_type', 'Cultural');
    $budgetMin   = floatval(getPost('budget_min', '0'));
    $budgetMax   = floatval(getPost('budget_max', '5000'));
    $lat         = getPost('latitude');
    $lng         = getPost('longitude');
    $description = getPost('description');
    $guide_id    = (getPost('guide_id') === 'auto' || getPost('guide_id') === '') ? null : intval(getPost('guide_id'));
    
    // Image handling
    $tripImage = $editMode ? $trip['trip_image'] : null;
    $uploaded = uploadFileOptimized('trip_image', __DIR__ . '/../uploads/trip_images');
    if ($uploaded && $uploaded !== 'too_large') {
        $tripImage = $uploaded;
    }

    $ptGuideCol = privateTripGuideColumn($pdo);
    if ($editMode && isset($_POST['trip_id'])) {
        $stmt = $pdo->prepare("UPDATE privatetrip SET Destination=?, startDate=?, endDate=?, num_persons=?, trip_type=?, budget_min=?, budget_max=?, latitude=?, longitude=?, description=?, trip_image=?, {$ptGuideCol}=?, status='draft' WHERE tripID=? AND touristID=?");
        $stmt->execute([$destination, $startDate, $endDate, $numPersons, $tripType, $budgetMin, $budgetMax, $lat, $lng, $description, $tripImage, $guide_id, intval($_POST['trip_id']), $touristID]);
        setFlash('success', 'Trip updated! Go to Plan Trip to add places.');
    } else {
        $stmt = $pdo->prepare("INSERT INTO privatetrip (touristID, Destination, startDate, endDate, num_persons, trip_type, budget_min, budget_max, latitude, longitude, description, trip_image, {$ptGuideCol}, status) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'draft')");
        $stmt->execute([$touristID, $destination, $startDate, $endDate, $numPersons, $tripType, $budgetMin, $budgetMax, $lat, $lng, $description, $tripImage, $guide_id]);
        $newTripID = $pdo->lastInsertId();
        setFlash('success', 'Trip created! Now add some places to your plan.');
        redirect(baseUrl() . '/tourist/trip-plan.php?trip=' . $newTripID);
    }
    redirect(baseUrl() . '/tourist/manage-trips.php');
}

// Get active guides for selection
$guides = $pdo->query("SELECT tourID, tourName, tourPhoto, specialization, avg_rating FROM tourguide WHERE tourState = 'active' ORDER BY tourName")->fetchAll();

require_once __DIR__ . '/../includes/header.php';
?>

<!-- Leaflet CSS -->
<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" integrity="sha256-p4NxAoJBhIIN+hmNHrzRCf9tD/miZyoHS5obTRR9BMY=" crossorigin="" />

<style>
    :root {
        --primary-gradient: linear-gradient(135deg, #1a5c38 0%, #2e7d4f 100%);
        --step-bg: #f8fafc;
    }

    .planner-container {
        max-width: 1000px;
        margin: -50px auto 50px;
        background: #fff;
        border-radius: 20px;
        box-shadow: 0 15px 35px rgba(0,0,0,0.1);
        padding: 40px;
        position: relative;
        z-index: 10;
    }

    .step-header {
        text-align: center;
        margin-bottom: 40px;
    }

    .step-header h2 {
        font-size: 2rem;
        color: #1a1a2e;
        margin-bottom: 5px;
    }

    .step-header p {
        color: #64748b;
        font-size: 1.1rem;
    }

    /* Map Section */
    #map-selection {
        height: 350px;
        border-radius: 12px;
        margin-bottom: 20px;
        border: 2px solid #e2e8f0;
    }

    /* Trip Type Pills */
    .type-grid {
        display: grid;
        grid-template-columns: repeat(auto-fill, minmax(130px, 1fr));
        gap: 12px;
        margin-bottom: 25px;
    }

    .type-pill {
        cursor: pointer;
        padding: 12px;
        text-align: center;
        border: 2px solid #e2e8f0;
        border-radius: 12px;
        transition: all 0.2s;
        background: #fff;
        color: #64748b;
        font-weight: 600;
    }

    .type-pill i {
        display: block;
        font-size: 1.5rem;
        margin-bottom: 8px;
    }

    .type-pill input {
        display: none;
    }

    .type-pill:hover {
        border-color: #4caf80;
        background: #f0fdf4;
    }

    .type-pill.active {
        border-color: #2e7d4f;
        background: #ecfdf5;
        color: #2e7d4f;
        box-shadow: 0 4px 12px rgba(46, 125, 79, 0.15);
    }

    /* Form Layout */
    .form-grid {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 24px;
    }

    @media (max-width: 768px) {
        .form-grid { grid-template-columns: 1fr; }
        .planner-container { padding: 25px; margin-top: -30px; }
    }

    .form-group label {
        display: block;
        font-weight: 600;
        color: #334155;
        margin-bottom: 8px;
    }

    .form-control-rich {
        width: 100%;
        padding: 12px 16px;
        border: 2px solid #e2e8f0;
        border-radius: 10px;
        font-size: 1rem;
        transition: border-color 0.2s;
        box-sizing: border-box;
    }

    .form-control-rich:focus {
        border-color: #2e7d4f;
        outline: none;
    }

    /* Budget Slider */
    .budget-slider-container {
        padding: 25px 15px;
        background: var(--step-bg);
        border-radius: 12px;
        margin-bottom: 25px;
    }

    .budget-values {
        display: flex;
        justify-content: space-between;
        margin-top: 20px;
        font-weight: 700;
        color: #2e7d4f;
    }

    /* Guide Selection */
    .guide-selection-grid {
        display: grid;
        grid-template-columns: repeat(auto-fill, minmax(200px, 1fr));
        gap: 16px;
        margin-top: 20px;
    }

    .guide-card-mini {
        position: relative;
        cursor: pointer;
        padding: 15px;
        border: 2px solid #e2e8f0;
        border-radius: 16px;
        text-align: center;
        transition: all 0.2s;
        background: #fff;
    }

    .guide-card-mini img {
        width: 60px;
        height: 60px;
        border-radius: 50%;
        object-fit: cover;
        margin-bottom: 10px;
    }

    .guide-card-mini span.no-photo {
        width: 60px;
        height: 60px;
        border-radius: 50%;
        background: #f1f5f9;
        display: flex;
        align-items: center;
        justify-content: center;
        margin: 0 auto 10px;
        font-size: 1.5rem;
        color: #94a3b8;
    }

    .guide-card-mini .rating {
        color: #f59e0b;
        font-size: 0.85rem;
        margin: 5px 0;
    }

    .guide-card-mini.active {
        border-color: #2e7d4f;
        background: #ecfdf5;
    }

    .guide-card-mini input {
        display: none;
    }

    /* Auto Assign Option */
    .auto-assign-card {
        grid-column: 1 / -1;
        background: #f1f5f9;
        border: 2px dashed #94a3b8;
        padding: 20px;
        border-radius: 16px;
        text-align: center;
        cursor: pointer;
        margin-bottom: 15px;
        transition: all 0.2s;
    }

    .auto-assign-card.active {
        border-color: #2e7d4f;
        background: #ecfdf5;
        border-style: solid;
        color: #2e7d4f;
    }

    .btn-save-trip {
        background: var(--primary-gradient);
        color: #fff;
        padding: 16px;
        border: none;
        border-radius: 12px;
        font-size: 1.1rem;
        font-weight: 700;
        width: 100%;
        cursor: pointer;
        margin-top: 30px;
        box-shadow: 0 10px 15px rgba(26, 92, 56, 0.2);
        display: flex;
        align-items: center;
        justify-content: center;
        gap: 10px;
        transition: transform 0.2s;
    }

    .btn-save-trip:hover {
        transform: translateY(-2px);
        opacity: 0.95;
    }

    /* noUiSlider Customization */
    .noUi-connect { background: #2e7d4f; }
    .noUi-horizontal { height: 8px; border: none; }
    .noUi-handle { border-radius: 50%; width: 20px; height: 20px; right: -10px; top: -7px; background: #fff; border: 2px solid #2e7d4f; box-shadow: none; }
    .noUi-handle:before, .noUi-handle:after { display: none; }
</style>

<div class="page-banner" style="background-image: url('<?php echo photoUrl("الرحلات2.jpeg"); ?>'); height: 300px;">
    <h1><?php echo $editMode ? 'Edit Your Private Trip' : 'Plan Your Smart Trip'; ?></h1>
</div>

<div class="container">
    <div class="planner-container">
        <form method="POST" enctype="multipart/form-data" id="tripForm">
            <?php echo csrfField(); ?>
            <?php if ($editMode): ?>
                <input type="hidden" name="trip_id" value="<?php echo $trip['tripID']; ?>">
            <?php endif; ?>

            <!-- Step 1: Destination & Map -->
            <div class="step-header">
                <h2>1. Where are you going?</h2>
                <p>Drag the marker or click on the map to set your destination.</p>
            </div>

            <div id="map-selection"></div>
            
            <div class="form-grid">
                <div class="form-group">
                    <label for="destination"><i class="fas fa-map-pin"></i> Destination Name</label>
                    <input type="text" id="destination" name="destination" class="form-control-rich" placeholder="e.g. Al-Ula Old Town" value="<?php echo $editMode ? htmlspecialchars($trip['Destination']) : ''; ?>" required>
                    <input type="hidden" id="lat" name="latitude" value="<?php echo $editMode ? $trip['latitude'] : ''; ?>">
                    <input type="hidden" id="lng" name="longitude" value="<?php echo $editMode ? $trip['longitude'] : ''; ?>">
                </div>
                <div class="form-group">
                    <label for="trip_image"><i class="fas fa-camera"></i> Featured Image (Optional)</label>
                    <input type="file" id="trip_image" name="trip_image" class="form-control-rich" accept="image/*">
                </div>
            </div>

            <hr style="margin: 50px 0; border: 0; border-top: 1px solid #e2e8f0;">

            <!-- Step 2: Trip Details -->
            <div class="step-header">
                <h2>2. Trip Details</h2>
                <p>Help us understand the scale of your journey.</p>
            </div>

            <div class="form-grid">
                <div class="form-group">
                    <label for="start_date">Start Date</label>
                    <input type="date" id="start_date" name="start_date" class="form-control-rich" value="<?php echo $editMode ? $trip['startDate'] : date('Y-m-d', strtotime('+7 days')); ?>" required>
                </div>
                <div class="form-group">
                    <label for="end_date">End Date</label>
                    <input type="date" id="end_date" name="end_date" class="form-control-rich" value="<?php echo $editMode ? $trip['endDate'] : date('Y-m-d', strtotime('+10 days')); ?>" required>
                </div>
                <div class="form-group">
                    <label for="num_persons">Number of Travelers</label>
                    <input type="number" id="num_persons" name="num_persons" class="form-control-rich" min="1" max="50" value="<?php echo $editMode ? $trip['num_persons'] : '1'; ?>">
                </div>
                <div class="form-group">
                    <label>Trip Category</label>
                    <div class="type-grid">
                        <?php 
                        $types = [
                            ['id' => 'Adventure', 'icon' => 'fa-mountain-sun', 'label' => 'Adventure'],
                            ['id' => 'Cultural', 'icon' => 'fa-landmark', 'label' => 'Cultural'],
                            ['id' => 'Relaxation', 'icon' => 'fa-umbrella-beach', 'label' => 'Relaxation'],
                            ['id' => 'Historical', 'icon' => 'fa-scroll', 'label' => 'Historical'],
                            ['id' => 'Nature', 'icon' => 'fa-leaf', 'label' => 'Nature']
                        ];
                        $currType = $editMode ? $trip['trip_type'] : 'Cultural';
                        foreach($types as $t): 
                        ?>
                        <label class="type-pill <?php echo $currType === $t['id'] ? 'active' : ''; ?>">
                            <input type="radio" name="trip_type" value="<?php echo $t['id']; ?>" <?php echo $currType === $t['id'] ? 'checked' : ''; ?>>
                            <i class="fas <?php echo $t['icon']; ?>"></i>
                            <?php echo $t['label']; ?>
                        </label>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>

            <hr style="margin: 50px 0; border: 0; border-top: 1px solid #e2e8f0;">

            <!-- Step 3: Budget & Description -->
            <div class="step-header">
                <h2>3. Budget & Notes</h2>
                <p>Define your spending limit and share special requests.</p>
            </div>

            <div class="form-group">
                <label>Budget range (min - max SAR)</label>
                <div class="budget-slider-container">
                    <div id="budget-slider"></div>
                    <div class="budget-values">
                        <span>Min: <span id="min-val"><?php echo $editMode ? number_format($trip['budget_min']) : '500'; ?></span> SAR</span>
                        <span>Max: <span id="max-val"><?php echo $editMode ? number_format($trip['budget_max']) : '5000'; ?></span> SAR</span>
                    </div>
                    <input type="hidden" id="budget_min" name="budget_min" value="<?php echo $editMode ? $trip['budget_min'] : '500'; ?>">
                    <input type="hidden" id="budget_max" name="budget_max" value="<?php echo $editMode ? $trip['budget_max'] : '5000'; ?>">
                </div>
            </div>

            <div class="form-group">
                <label for="description">Trip Vision / Description</label>
                <textarea id="description" name="description" class="form-control-rich" rows="5" placeholder="What kind of activities do you enjoy? Are there specific places you must visit?"><?php echo $editMode ? htmlspecialchars($trip['description'] ?? '') : ''; ?></textarea>
            </div>

            <hr style="margin: 50px 0; border: 0; border-top: 1px solid #e2e8f0;">

            <!-- Step 4: Guide Selection -->
            <div class="step-header">
                <h2>4. Select Your Expert Guide</h2>
                <p>Pick a specific guide or let us find the best match for you.</p>
            </div>

            <div class="guide-selection-grid">
                <label class="auto-assign-card <?php echo ($editMode && $trip['guide_id']) ? '' : 'active'; ?>">
                    <input type="radio" name="guide_id" value="auto" <?php echo ($editMode && $trip['guide_id']) ? '' : 'checked'; ?> style="display:none;">
                    <i class="fas fa-magic" style="font-size: 1.8rem; margin-bottom: 10px; display: block;"></i>
                    <h4 style="margin:0;">Assign Automatically</h4>
                    <p style="margin:5px 0 0; font-size: 0.85rem; color: #64748b;">Smart matching based on trip type</p>
                </label>

                <?php foreach($guides as $g): ?>
                <label class="guide-card-mini <?php echo ($editMode && $trip['guide_id'] == $g['tourID']) ? 'active' : ''; ?>">
                    <input type="radio" name="guide_id" value="<?php echo $g['tourID']; ?>" <?php echo ($editMode && $trip['guide_id'] == $g['tourID']) ? 'checked' : ''; ?>>
                    <?php if($g['tourPhoto']): ?>
                        <img src="<?php echo $base; ?>/uploads/profiles/<?php echo $g['tourPhoto']; ?>" alt="">
                    <?php else: ?>
                        <span class="no-photo"><i class="fas fa-user-tie"></i></span>
                    <?php endif; ?>
                    <h4 style="margin:0;"><?php echo htmlspecialchars($g['tourName']); ?></h4>
                    <div class="rating">
                        <i class="fas fa-star"></i> <?php echo number_format($g['avg_rating'], 1); ?>
                    </div>
                    <p style="margin:0; font-size: 0.8rem; color: #64748b;"><?php echo htmlspecialchars($g['specialization']); ?></p>
                </label>
                <?php endforeach; ?>
            </div>

            <button type="submit" class="btn-save-trip" id="saveTripBtn">
                <?php echo $editMode ? 'Update My Trip' : 'Create Trip & Start Planning'; ?>
                <i class="fas fa-chevron-right"></i>
            </button>
        </form>
    </div>
</div>

<script>
    // Loading state on form submit
    document.getElementById('tripForm').addEventListener('submit', function() {
        const btn = document.getElementById('saveTripBtn');
        btn.disabled = true;
        btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Saving…';
    });
</script>

<!-- Scripts -->
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js" integrity="sha256-20nQCchB9co0qIjJZRGuk2/Z9VM+kNiyxNV1lvTlZBo=" crossorigin=""></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/noUiSlider/15.7.1/nouislider.min.js"></script>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/noUiSlider/15.7.1/nouislider.min.css" />

<script>
    // 1. Interactive Map
    const startLat = <?php echo ($editMode && $trip['latitude']) ? $trip['latitude'] : '24.7136'; ?>;
    const startLng = <?php echo ($editMode && $trip['longitude']) ? $trip['longitude'] : '46.6753'; ?>;
    
    const map = L.map('map-selection').setView([startLat, startLng], 6);
    
    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
        attribution: '&copy; OpenStreetMap'
    }).addTo(map);

    let marker = L.marker([startLat, startLng], { draggable: true }).addTo(map);

    function onMapChange(lat, lng) {
        document.getElementById('lat').value = lat.toFixed(6);
        document.getElementById('lng').value = lng.toFixed(6);
        
        // Reverse geocoding for UI convenience
        fetch(`https://nominatim.openstreetmap.org/reverse?lat=${lat}&lon=${lng}&format=json`)
            .then(res => res.json())
            .then(data => {
                const placeName = data.address.city || data.address.town || data.address.village || data.address.province || "";
                if (placeName && !document.getElementById('destination').value) {
                    document.getElementById('destination').value = placeName;
                }
            }).catch(() => {});
    }

    map.on('click', (e) => {
        marker.setLatLng(e.latlng);
        onMapChange(e.latlng.lat, e.latlng.lng);
    });

    marker.on('dragend', () => {
        const pos = marker.getLatLng();
        onMapChange(pos.lat, pos.lng);
    });

    // 2. Budget Range Slider
    const bSlider = document.getElementById('budget-slider');
    noUiSlider.create(bSlider, {
        start: [<?php echo $editMode ? $trip['budget_min'] : '500'; ?>, <?php echo $editMode ? $trip['budget_max'] : '5000'; ?>],
        connect: true,
        range: { 'min': 500, 'max': 50000 },
        step: 500,
        format: {
            to: (v) => Math.round(v),
            from: (v) => parseFloat(v)
        }
    });

    bSlider.noUiSlider.on('update', (vals) => {
        document.getElementById('min-val').innerText = vals[0].toLocaleString();
        document.getElementById('max-val').innerText = vals[1].toLocaleString();
        document.getElementById('budget_min').value = vals[0];
        document.getElementById('budget_max').value = vals[1];
    });

    // 3. Pill & Card Interactivity
    document.querySelectorAll('.type-pill').forEach(el => {
        el.addEventListener('click', function() {
            document.querySelectorAll('.type-pill').forEach(p => p.classList.remove('active'));
            this.classList.add('active');
        });
    });

    document.querySelectorAll('.guide-card-mini, .auto-assign-card').forEach(el => {
        el.addEventListener('click', function() {
            document.querySelectorAll('.guide-card-mini, .auto-assign-card').forEach(p => p.classList.remove('active'));
            this.classList.add('active');
        });
    });
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
