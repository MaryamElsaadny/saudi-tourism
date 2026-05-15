<?php
// =============================================
// Guide: Add Group Trip - Smart Tourism KSA
// Uses Region -> City dropdown cascade
// =============================================
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/translations.php';
requireRole('guide');

$pageTitle = 'Add Group Trip';

try {
    $lang = currentLang();
    if (pdo_has_column($pdo, 'regions', 'name_en')) {
        $rName   = $lang === 'ar' ? 'name_ar' : 'name_en';
        $regions = $pdo->query("SELECT id, {$rName} AS name FROM regions ORDER BY {$rName}")->fetchAll();
    } else {
        $regions = $pdo->query('SELECT id, name FROM regions ORDER BY name')->fetchAll();
    }
} catch (Throwable $e) {
    $regions = [];
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCSRF())
        redirect(baseUrl() . '/guide/add-group-trip.php');

    $title = getPost('title');
    $description = getPost('description');
    $cityId    = (int) getPost('city_id') ?: null;
    $cityNames = ['name_en' => '', 'name_ar' => ''];
    $location  = '';
    if ($cityId) {
        $cityNames = fetchCityBilingual($pdo, $cityId);
        $location  = $cityNames['name_en'];
    }

    $price = (float) getPost('price', '0');
    $startDate = getPost('start_date');
    $endDate = getPost('end_date');
    $maxPart = (int) getPost('max_participants', '20');
    $guideId = $_SESSION['user_id'] ?? null;
    $lat = (isset($_POST['latitude']) && $_POST['latitude'] !== '') ? floatval($_POST['latitude']) : null;
    $lng = (isset($_POST['longitude']) && $_POST['longitude'] !== '') ? floatval($_POST['longitude']) : null;

    $imageName = uploadFile('image', __DIR__ . '/../uploads/trips');
    if (!$imageName) {
        $imageName = 'default-trip.jpg';
    }

    insertGroupTrip($pdo, [
        'title_en'         => $title,
        'title_ar'         => $title,
        'description_en'   => $description,
        'description_ar'   => $description,
        'location_en'      => $cityNames['name_en'] ?? $location,
        'location_ar'      => $cityNames['name_ar'] ?? $location,
        'image'            => $imageName,
        'price'            => $price,
        'start_date'       => $startDate,
        'end_date'         => $endDate,
        'max_participants' => $maxPart,
        'guide_id'         => $guideId,
        'latitude'         => $lat,
        'longitude'        => $lng,
        'city_id'          => $cityId,
    ]);

    setFlash('success', 'Trip created and is pending approval!');
    redirect(baseUrl() . '/trips.php');
}

require_once __DIR__ . '/../includes/header.php';
?>

<div class="page-banner" style="background-image: url('<?php echo photoUrl("جروب تريب.jpeg"); ?>');">
    <h1>Add Group Trip</h1>
</div>

<section class="form-section">
    <div class="form-container wide">
        <a href="<?php echo $base; ?>/profile.php" class="btn btn-outline btn-sm mb-20"><i
                class="fas fa-arrow-left"></i> Back to Profile</a>

        <form method="POST" action="" enctype="multipart/form-data" data-validate>
            <?php echo csrfField(); ?>
            <input type="hidden" id="latitude" name="latitude" value="">
            <input type="hidden" id="longitude" name="longitude" value="">

            <div class="form-group">
                <label for="title"><i class="fas fa-heading"></i> Trip Title *</label>
                <input type="text" id="title" name="title" class="form-control"
                    placeholder="e.g. AlUla Desert Expedition" required>
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label for="region_id"><i class="fas fa-globe-asia"></i> Region *</label>
                    <select id="region_id" class="form-control" required>
                        <option value="">-- Select Region --</option>
                        <?php foreach ($regions as $rgn): ?>
                            <option value="<?php echo $rgn['id']; ?>"><?php echo htmlspecialchars($rgn['name']); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label for="city_id"><i class="fas fa-city"></i> City *</label>
                    <select id="city_id" name="city_id" class="form-control" required>
                        <option value="">-- Select Region first --</option>
                    </select>
                </div>
            </div>

            <div class="form-group">
                <label for="price"><i class="fas fa-money-bill-wave"></i> Price (SR) *</label>
                <input type="number" id="price" name="price" class="form-control" placeholder="0 for free" min="0"
                    required>
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label for="start_date"><i class="fas fa-calendar-alt"></i> Start Date *</label>
                    <input type="date" id="start_date" name="start_date" class="form-control" required>
                </div>
                <div class="form-group">
                    <label for="end_date"><i class="fas fa-calendar-check"></i> End Date *</label>
                    <input type="date" id="end_date" name="end_date" class="form-control" required>
                </div>
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label for="max_participants"><i class="fas fa-users"></i> Max Participants *</label>
                    <input type="number" id="max_participants" name="max_participants" class="form-control" value="20"
                        min="1" required>
                </div>
                <div class="form-group">
                    <label for="image"><i class="fas fa-image"></i> Cover Image</label>
                    <input type="file" id="image" name="image" class="form-control" accept="image/*">
                    <img id="img-preview" src="" alt="Preview"
                        style="display:none; width:150px; height:100px; object-fit:cover; border-radius:8px; margin-top:10px;">
                </div>
            </div>

            <div class="form-group">
                <label for="description"><i class="fas fa-align-left"></i> Description *</label>
                <textarea id="description" name="description" class="form-control" rows="4"
                    placeholder="Describe the trip..." required></textarea>
            </div>

            <button type="submit" class="btn btn-primary btn-block" style="margin-top:28px;">
                <i class="fas fa-paper-plane"></i> Submit Trip for Approval
            </button>
        </form>
    </div>
</section>

<script>
    document.addEventListener('DOMContentLoaded', function () {
        const regionSelect = document.getElementById('region_id');
        const citySelect = document.getElementById('city_id');

        if (regionSelect && citySelect) {
            regionSelect.addEventListener('change', function () {
                const regionId = this.value;
                citySelect.innerHTML = '<option value="">Loading cities...</option>';

                if (!regionId) {
                    citySelect.innerHTML = '<option value="">-- Select Region first --</option>';
                    return;
                }

                fetch('<?php echo $base; ?>/api/cities.php?region_id=' + regionId)
                    .then(response => response.json())
                    .then(data => {
                        citySelect.innerHTML = '<option value="">-- Select City --</option>';
                        if (data.status === 'ok' && data.data.length > 0) {
                            data.data.forEach(city => {
                                citySelect.innerHTML += `<option value="${city.id}">${city.name}</option>`;
                            });
                        } else {
                            citySelect.innerHTML = '<option value="">No cities found in this region</option>';
                        }
                    })
                    .catch(err => {
                        console.error('Error fetching cities:', err);
                        citySelect.innerHTML = '<option value="">Error loading cities</option>';
                    });
            });
        }

        var inp = document.getElementById('image');
        var prev = document.getElementById('img-preview');
        if (inp && prev) {
            inp.addEventListener('change', function () {
                var file = this.files[0];
                if (!file) return;
                var reader = new FileReader();
                reader.onload = function (e) { prev.src = e.target.result; prev.style.display = 'block'; };
                reader.readAsDataURL(file);
            });
        }
    });
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>