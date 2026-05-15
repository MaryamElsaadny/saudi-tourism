<?php
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/translations.php';
require_once __DIR__ . '/../config/database.php';
requireRole('tourist');

$touristID = getUserId();
$editMode = false;
$trip = null;

if (isset($_GET['edit'])) {
    $editMode = true;
    $stmt = $pdo->prepare("SELECT * FROM privatetrip WHERE tripID = ? AND touristID = ?");
    $stmt->execute([intval($_GET['edit']), $touristID]);
    $trip = $stmt->fetch();
    if (!$trip) {
        setFlash('error', t('pt_trip_not_found'));
        redirect(baseUrl() . '/tourist/manage-trips.php');
    }
    normalizePrivateTripRow($trip, $pdo);
}

$pageTitle = $editMode ? t('tourist_add_trip_edit') : t('tourist_add_trip_new');
ensurePrivateTripBilingualColumns($pdo);
$formTripName = $editMode ? localizedPrivateTripDestination($trip) : '';
$formTripDesc = $editMode ? localizedPrivateTripDescription($trip) : '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCSRF()) redirect(baseUrl() . '/tourist/add-trip.php');

    $tripName    = trim(getPost('trip_name'));
    $tripDesc    = trim(getPost('trip_description'));
    $startDate   = getPost('start_date');
    $endDate     = getPost('end_date');
    $numPersons  = intval(getPost('num_persons', '1'));
    $tripType    = getPost('trip_type', 'Cultural');
    $budgetMin   = floatval(getPost('budget_min', '0'));
    $budgetMax   = floatval(getPost('budget_max', '5000'));
    $lat         = getPost('latitude');
    $lng         = getPost('longitude');
    $guide_id    = (getPost('guide_id') === 'auto' || getPost('guide_id') === '') ? null : intval(getPost('guide_id'));

    if ($tripName === '') {
        setFlash('error', t('pt_validation_name_required'));
        redirect(baseUrl() . '/tourist/add-trip.php' . ($editMode ? '?edit=' . intval($_POST['trip_id'] ?? 0) : ''));
    }

    $packed = privateTripPackLocalizedSave($tripName, $tripDesc, $editMode ? $trip : null);

    $tripImage = $editMode ? ($trip['trip_image'] ?? null) : null;
    $uploaded = uploadFileOptimized('trip_image', __DIR__ . '/../uploads/trip_images');
    if ($uploaded && $uploaded !== 'too_large') {
        $tripImage = $uploaded;
    }

    $ptGuideCol = privateTripGuideColumn($pdo);
    $hasBilingual = pdo_has_column($pdo, 'privatetrip', 'trip_name_en');

    if ($editMode && isset($_POST['trip_id'])) {
        $tripId = intval($_POST['trip_id']);
        $tripStatus = privateTripStatusAfterSave($guide_id, $trip['status'] ?? 'draft');
        if ($hasBilingual) {
            $stmt = $pdo->prepare("UPDATE privatetrip SET trip_name_en=?, trip_name_ar=?, trip_description_en=?, trip_description_ar=?, Destination=?, startDate=?, endDate=?, num_persons=?, trip_type=?, budget_min=?, budget_max=?, latitude=?, longitude=?, description=?, trip_image=?, {$ptGuideCol}=?, status=? WHERE tripID=? AND touristID=?");
            $stmt->execute([$packed['nameEn'], $packed['nameAr'], $packed['descEn'], $packed['descAr'], $packed['legacyDest'], $startDate, $endDate, $numPersons, $tripType, $budgetMin, $budgetMax, $lat, $lng, $packed['legacyDesc'], $tripImage, $guide_id, $tripStatus, $tripId, $touristID]);
        } else {
            $stmt = $pdo->prepare("UPDATE privatetrip SET Destination=?, startDate=?, endDate=?, num_persons=?, trip_type=?, budget_min=?, budget_max=?, latitude=?, longitude=?, description=?, trip_image=?, {$ptGuideCol}=?, status=? WHERE tripID=? AND touristID=?");
            $stmt->execute([$packed['legacyDest'], $startDate, $endDate, $numPersons, $tripType, $budgetMin, $budgetMax, $lat, $lng, $packed['legacyDesc'], $tripImage, $guide_id, $tripStatus, $tripId, $touristID]);
        }
        setFlash('success', t('pt_flash_updated'));
    } else {
        $tripStatus = privateTripStatusAfterSave($guide_id);
        if ($hasBilingual) {
            $stmt = $pdo->prepare("INSERT INTO privatetrip (touristID, trip_name_en, trip_name_ar, trip_description_en, trip_description_ar, Destination, startDate, endDate, num_persons, trip_type, budget_min, budget_max, latitude, longitude, description, trip_image, {$ptGuideCol}, status) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
            $stmt->execute([$touristID, $packed['nameEn'], $packed['nameAr'], $packed['descEn'], $packed['descAr'], $packed['legacyDest'], $startDate, $endDate, $numPersons, $tripType, $budgetMin, $budgetMax, $lat, $lng, $packed['legacyDesc'], $tripImage, $guide_id, $tripStatus]);
        } else {
            $stmt = $pdo->prepare("INSERT INTO privatetrip (touristID, Destination, startDate, endDate, num_persons, trip_type, budget_min, budget_max, latitude, longitude, description, trip_image, {$ptGuideCol}, status) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
            $stmt->execute([$touristID, $packed['legacyDest'], $startDate, $endDate, $numPersons, $tripType, $budgetMin, $budgetMax, $lat, $lng, $packed['legacyDesc'], $tripImage, $guide_id, $tripStatus]);
        }
        $newTripID = $pdo->lastInsertId();
        setFlash('success', t('pt_flash_created'));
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

    .form-section {
        background: var(--step-bg);
        border: 1px solid #e2e8f0;
        border-radius: 16px;
        padding: 24px;
        margin-bottom: 28px;
    }

    .form-section-title {
        font-size: 1.05rem;
        font-weight: 700;
        color: #1e293b;
        margin: 0 0 6px;
        display: flex;
        align-items: center;
        gap: 8px;
    }

    .form-section-sub {
        font-size: 0.88rem;
        color: #64748b;
        margin: 0 0 18px;
    }

    .map-section-wrap {
        background: #fff;
        border: 2px solid #e2e8f0;
        border-radius: 14px;
        padding: 16px;
        margin-bottom: 20px;
    }

    #map-selection {
        height: 350px;
        border-radius: 12px;
        margin-bottom: 14px;
        border: 1px solid #e2e8f0;
    }

    .location-preview {
        display: flex;
        align-items: center;
        gap: 10px;
        padding: 12px 14px;
        background: #ecfdf5;
        border: 1px solid #a7d7bc;
        border-radius: 10px;
        font-size: 0.9rem;
        color: #1e293b;
        margin-bottom: 12px;
        min-height: 44px;
    }

    .location-preview.empty {
        background: #f8fafc;
        border-color: #e2e8f0;
        color: #94a3b8;
    }

    .name-suggestion {
        display: none;
        align-items: center;
        justify-content: space-between;
        gap: 12px;
        flex-wrap: wrap;
        padding: 12px 14px;
        background: #fffbeb;
        border: 1px solid #fcd34d;
        border-radius: 10px;
        margin-top: 12px;
        font-size: 0.88rem;
    }

    .name-suggestion.visible { display: flex; }

    .btn-use-suggestion {
        padding: 8px 14px;
        background: #2e7d4f;
        color: #fff;
        border: none;
        border-radius: 8px;
        font-weight: 600;
        font-size: 0.82rem;
        cursor: pointer;
        white-space: nowrap;
    }

    .btn-use-suggestion:hover { background: #1a5c38; }

    .bilingual-grid {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 20px;
    }

    @media (max-width: 768px) {
        .bilingual-grid { grid-template-columns: 1fr; }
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
    <h1><?php echo $editMode ? t('tourist_add_trip_edit') : t('tourist_add_trip_new'); ?></h1>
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
                <h2><?php echo t('pt_add_step1_title'); ?></h2>
                <p><?php echo t('pt_add_step1_sub'); ?></p>
            </div>

            <div class="form-section">
                <p class="form-section-title"><i class="fas fa-map-marked-alt" style="color:#2e7d4f;"></i> <?php echo t('pt_map_section_title'); ?></p>
                <p class="form-section-sub"><?php echo t('pt_map_section_hint'); ?></p>
                <div class="map-section-wrap">
                    <div id="map-selection"></div>
                    <div id="location-preview" class="location-preview <?php echo ($editMode && $formTripName !== '') ? '' : 'empty'; ?>">
                        <i class="fas fa-map-pin" style="color:#2e7d4f;"></i>
                        <span id="location-preview-text"><?php echo $editMode ? htmlspecialchars($formTripName) : '—'; ?></span>
                    </div>
                    <div id="name-suggestion" class="name-suggestion">
                        <span><strong><?php echo t('pt_suggestion_label'); ?>:</strong> <span id="suggestion-text"></span></span>
                        <button type="button" class="btn-use-suggestion" id="btn-use-suggestion"><?php echo t('pt_use_suggestion'); ?></button>
                    </div>
                </div>
                <input type="hidden" id="lat" name="latitude" value="<?php echo $editMode ? htmlspecialchars($trip['latitude'] ?? '') : ''; ?>">
                <input type="hidden" id="lng" name="longitude" value="<?php echo $editMode ? htmlspecialchars($trip['longitude'] ?? '') : ''; ?>">

                <p class="form-section-title" style="margin-top:8px;"><i class="fas fa-tag" style="color:#2e7d4f;"></i> <?php echo t('pt_name_section_title'); ?></p>
                <p class="form-section-sub"><?php echo t('pt_name_section_sub'); ?></p>
                <div class="form-group">
                    <label for="trip_name"><?php echo t('pt_add_trip_name'); ?></label>
                    <input type="text" id="trip_name" name="trip_name" class="form-control-rich"
                           dir="<?php echo isArabic() ? 'rtl' : 'ltr'; ?>"
                           placeholder="<?php echo htmlspecialchars(t('pt_add_trip_name_ph')); ?>"
                           value="<?php echo htmlspecialchars($formTripName); ?>" required>
                </div>
                <div class="form-group" style="margin-top:16px;">
                    <label for="trip_image"><i class="fas fa-camera"></i> <?php echo t('pt_add_featured_image'); ?></label>
                    <input type="file" id="trip_image" name="trip_image" class="form-control-rich" accept="image/*">
                </div>
            </div>

            <hr style="margin: 50px 0; border: 0; border-top: 1px solid #e2e8f0;">

            <!-- Step 2: Trip Details -->
            <div class="step-header">
                <h2><?php echo t('pt_add_step2_title'); ?></h2>
                <p><?php echo t('pt_add_step2_sub'); ?></p>
            </div>

            <div class="form-grid">
                <div class="form-group">
                    <label for="start_date"><?php echo t('pt_add_start_date'); ?></label>
                    <input type="date" id="start_date" name="start_date" class="form-control-rich" value="<?php echo $editMode ? $trip['startDate'] : date('Y-m-d', strtotime('+7 days')); ?>" required>
                </div>
                <div class="form-group">
                    <label for="end_date"><?php echo t('pt_add_end_date'); ?></label>
                    <input type="date" id="end_date" name="end_date" class="form-control-rich" value="<?php echo $editMode ? $trip['endDate'] : date('Y-m-d', strtotime('+10 days')); ?>" required>
                </div>
                <div class="form-group">
                    <label for="num_persons"><?php echo t('pt_add_num_travelers'); ?></label>
                    <input type="number" id="num_persons" name="num_persons" class="form-control-rich" min="1" max="50" value="<?php echo $editMode ? $trip['num_persons'] : '1'; ?>">
                </div>
                <div class="form-group">
                    <label><?php echo t('pt_add_category'); ?></label>
                    <div class="type-grid">
                        <?php
                        $types = [
                            ['id' => 'Adventure', 'icon' => 'fa-mountain-sun'],
                            ['id' => 'Cultural', 'icon' => 'fa-landmark'],
                            ['id' => 'Relaxation', 'icon' => 'fa-umbrella-beach'],
                            ['id' => 'Historical', 'icon' => 'fa-scroll'],
                            ['id' => 'Nature', 'icon' => 'fa-leaf'],
                        ];
                        $currType = $editMode ? $trip['trip_type'] : 'Cultural';
                        foreach ($types as $typeItem):
                        ?>
                        <label class="type-pill <?php echo $currType === $typeItem['id'] ? 'active' : ''; ?>">
                            <input type="radio" name="trip_type" value="<?php echo $typeItem['id']; ?>" <?php echo $currType === $typeItem['id'] ? 'checked' : ''; ?>>
                            <i class="fas <?php echo $typeItem['icon']; ?>"></i>
                            <?php echo privateTripTypeLabel($typeItem['id']); ?>
                        </label>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>

            <hr style="margin: 50px 0; border: 0; border-top: 1px solid #e2e8f0;">

            <!-- Step 3: Budget & Description -->
            <div class="step-header">
                <h2><?php echo t('pt_add_step3_title'); ?></h2>
                <p><?php echo t('pt_add_step3_sub'); ?></p>
            </div>

            <div class="form-group">
                <label><?php echo t('pt_add_budget_label'); ?></label>
                <div class="budget-slider-container">
                    <div id="budget-slider"></div>
                    <div class="budget-values">
                        <span><?php echo t('pt_add_budget_min_word'); ?> <span id="min-val"><?php echo $editMode ? number_format($trip['budget_min']) : '500'; ?></span> <?php echo t('pt_sar'); ?></span>
                        <span><?php echo t('pt_add_budget_max_word'); ?> <span id="max-val"><?php echo $editMode ? number_format($trip['budget_max']) : '5000'; ?></span> <?php echo t('pt_sar'); ?></span>
                    </div>
                    <input type="hidden" id="budget_min" name="budget_min" value="<?php echo $editMode ? $trip['budget_min'] : '500'; ?>">
                    <input type="hidden" id="budget_max" name="budget_max" value="<?php echo $editMode ? $trip['budget_max'] : '5000'; ?>">
                </div>
            </div>

            <div class="form-group">
                <label for="trip_description"><?php echo t('pt_add_trip_description'); ?></label>
                <textarea id="trip_description" name="trip_description" class="form-control-rich" rows="5"
                          dir="<?php echo isArabic() ? 'rtl' : 'ltr'; ?>"
                          placeholder="<?php echo htmlspecialchars(t('pt_add_trip_description_ph')); ?>"><?php echo htmlspecialchars($formTripDesc); ?></textarea>
            </div>

            <hr style="margin: 50px 0; border: 0; border-top: 1px solid #e2e8f0;">

            <!-- Step 4: Guide Selection -->
            <div class="step-header">
                <h2><?php echo t('pt_add_step4_title'); ?></h2>
                <p><?php echo t('pt_add_step4_sub'); ?></p>
            </div>

            <div class="guide-selection-grid">
                <label class="auto-assign-card <?php echo ($editMode && $trip['guide_id']) ? '' : 'active'; ?>">
                    <input type="radio" name="guide_id" value="auto" <?php echo ($editMode && $trip['guide_id']) ? '' : 'checked'; ?> style="display:none;">
                    <i class="fas fa-magic" style="font-size: 1.8rem; margin-bottom: 10px; display: block;"></i>
                    <h4 style="margin:0;"><?php echo t('pt_add_auto_assign'); ?></h4>
                    <p style="margin:5px 0 0; font-size: 0.85rem; color: #64748b;"><?php echo t('pt_add_auto_assign_sub'); ?></p>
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
                <?php echo $editMode ? t('pt_add_save_update') : t('pt_add_save_create'); ?>
                <i class="fas fa-chevron-<?php echo isArabic() ? 'left' : 'right'; ?>"></i>
            </button>
        </form>
    </div>
</div>

<script>
    // Loading state on form submit
    document.getElementById('tripForm').addEventListener('submit', function(e) {
        const nameVal = (document.getElementById('trip_name').value || '').trim();
        if (!nameVal) {
            e.preventDefault();
            alert(<?php echo json_encode(t('pt_validation_name_required')); ?>);
            return;
        }
        const btn = document.getElementById('saveTripBtn');
        btn.disabled = true;
        btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> ' + <?php echo json_encode(t('pt_add_saving')); ?>;
    });
</script>

<!-- Scripts -->
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js" integrity="sha256-20nQCchB9co0qIjJZRGuk2/Z9VM+kNiyxNV1lvTlZBo=" crossorigin=""></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/noUiSlider/15.7.1/nouislider.min.js"></script>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/noUiSlider/15.7.1/nouislider.min.css" />

<script>
    const PT_FORM = <?php echo json_encode([
        'isArabic' => isArabic(),
        'locationPreview' => t('pt_location_preview'),
    ], JSON_UNESCAPED_UNICODE); ?>;

    const startLat = <?php echo ($editMode && $trip['latitude']) ? $trip['latitude'] : '24.7136'; ?>;
    const startLng = <?php echo ($editMode && $trip['longitude']) ? $trip['longitude'] : '46.6753'; ?>;

    const nameInput = document.getElementById('trip_name');
    const previewEl = document.getElementById('location-preview');
    const previewText = document.getElementById('location-preview-text');
    const suggestionBox = document.getElementById('name-suggestion');
    const suggestionText = document.getElementById('suggestion-text');

    let userEditedName = !!(nameInput && nameInput.value.trim());
    let locationSuggestion = { en: '', ar: '' };
    let geocodeTimer = null;

    if (nameInput) {
        nameInput.addEventListener('input', function () { userEditedName = true; });
    }

    function pickPlaceName(data) {
        const a = data.address || {};
        return a.city || a.town || a.village || a.municipality || a.state || a.county
            || (data.display_name ? String(data.display_name).split(',')[0].trim() : '');
    }

    function displayNameForLang() {
        return PT_FORM.isArabic
            ? (locationSuggestion.ar || locationSuggestion.en)
            : (locationSuggestion.en || locationSuggestion.ar);
    }

    function updateLocationPreview(text) {
        if (!previewEl || !previewText) return;
        if (text) {
            previewEl.classList.remove('empty');
            previewText.textContent = text;
        } else {
            previewEl.classList.add('empty');
            previewText.textContent = '—';
        }
    }

    function showSuggestion() {
        const display = displayNameForLang();
        if (!suggestionBox || !suggestionText) return;
        if (display && (locationSuggestion.en || locationSuggestion.ar)) {
            suggestionText.textContent = display;
            suggestionBox.classList.add('visible');
        } else {
            suggestionBox.classList.remove('visible');
        }
    }

    function applyAutoFillIfEmpty() {
        if (!userEditedName && nameInput && !nameInput.value.trim()) {
            const suggested = displayNameForLang();
            if (suggested) {
                nameInput.value = suggested;
            }
        }
    }

    document.getElementById('btn-use-suggestion').addEventListener('click', function () {
        const suggested = displayNameForLang();
        if (suggested && nameInput) {
            nameInput.value = suggested;
            userEditedName = true;
        }
        updateLocationPreview(displayNameForLang());
    });

    function reverseGeocode(lat, lng) {
        clearTimeout(geocodeTimer);
        geocodeTimer = setTimeout(function () {
            Promise.all(['en', 'ar'].map(function (lang) {
                return fetch('https://nominatim.openstreetmap.org/reverse?lat=' + lat + '&lon=' + lng + '&format=json&accept-language=' + lang, {
                    headers: { 'Accept-Language': lang }
                })
                    .then(function (r) { return r.json(); })
                    .then(function (data) { return { lang: lang, name: pickPlaceName(data) }; })
                    .catch(function () { return { lang: lang, name: '' }; });
            })).then(function (results) {
                results.forEach(function (r) {
                    if (r.lang === 'en') locationSuggestion.en = r.name || '';
                    if (r.lang === 'ar') locationSuggestion.ar = r.name || '';
                });
                const display = displayNameForLang();
                updateLocationPreview(display);
                showSuggestion();
                applyAutoFillIfEmpty();
                if (marker) {
                    marker.bindPopup(display || '').openPopup();
                }
            });
        }, 400);
    }

    const map = L.map('map-selection').setView([startLat, startLng], 6);
    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
        attribution: '&copy; OpenStreetMap'
    }).addTo(map);

    let marker = L.marker([startLat, startLng], { draggable: true }).addTo(map);
    const initialLabel = previewText ? previewText.textContent : '';
    if (initialLabel && initialLabel !== '—') {
        marker.bindPopup(initialLabel);
    }

    function onMapChange(lat, lng) {
        document.getElementById('lat').value = lat.toFixed(6);
        document.getElementById('lng').value = lng.toFixed(6);
        reverseGeocode(lat, lng);
    }

    map.on('click', function (e) {
        marker.setLatLng(e.latlng);
        onMapChange(e.latlng.lat, e.latlng.lng);
    });

    marker.on('dragend', function () {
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
