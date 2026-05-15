<?php
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/translations.php';
require_once __DIR__ . '/../config/database.php';
requireRole('admin');

$pageTitle = t('admin_manage_photos');

foreach (['title_en', 'title_ar', 'description_en', 'description_ar'] as $__pc) {
    if (!pdo_has_column($pdo, 'photo', $__pc)) {
        try {
            $pdo->exec('ALTER TABLE photo ADD COLUMN `' . $__pc . '` VARCHAR(500) NULL');
        } catch (Throwable $e) {
        }
    }
}
try {
    if (pdo_has_column($pdo, 'photo', 'title_en')) {
        $pdo->exec("UPDATE photo SET title_en = COALESCE(NULLIF(TRIM(title_en), ''), title) WHERE (title_en IS NULL OR TRIM(title_en) = '') AND title IS NOT NULL");
        $pdo->exec("UPDATE photo SET title_ar = COALESCE(NULLIF(TRIM(title_ar), ''), title_en) WHERE (title_ar IS NULL OR TRIM(title_ar) = '') AND title_en IS NOT NULL");
    }
    if (pdo_has_column($pdo, 'photo', 'description_en')) {
        $pdo->exec("UPDATE photo SET description_en = COALESCE(NULLIF(TRIM(description_en), ''), photoDesc) WHERE (description_en IS NULL OR TRIM(description_en) = '') AND photoDesc IS NOT NULL");
        $pdo->exec("UPDATE photo SET description_ar = COALESCE(NULLIF(TRIM(description_ar), ''), description_en) WHERE (description_ar IS NULL OR TRIM(description_ar) = '') AND description_en IS NOT NULL");
    }
} catch (Throwable $e) {
}

$photoHasBi = pdo_has_column($pdo, 'photo', 'title_en');

// Load destination categories from DB (same as Destinations system)
$dbCats = [];
try {
    if (pdo_has_column($pdo, 'categories', 'name_en')) {
        $dbCats = $pdo->query('SELECT id, name_en, name_ar FROM categories ORDER BY name_en ASC')->fetchAll(PDO::FETCH_ASSOC);
    } else {
        $dbCats = $pdo->query('SELECT id, name AS name_en, name AS name_ar FROM categories ORDER BY name ASC')->fetchAll(PDO::FETCH_ASSOC);
    }
} catch (Throwable $e) {
    $dbCats = [];
}
// Build key=>label map using lowercase EN name as key (stored in photo.category)
$CATEGORIES = [];
foreach ($dbCats as $dc) {
    $key = strtolower((string) ($dc['name_en'] ?? $dc['name'] ?? 'general'));
    $CATEGORIES[$key] = translateField($dc, 'name');
}
if (empty($CATEGORIES)) {
    $CATEGORIES = ['general' => 'General'];
}

// Color & icon map keyed by lowercase category name
$catColorMap = ['adventure' => '#d97706', 'entertainment' => '#7c3aed', 'heritage' => '#92400e', 'marine' => '#0891b2', 'natural' => '#16a34a', 'religious' => '#059669', 'shopping' => '#db2777', 'general' => '#64748b'];
$catIconMap = ['adventure' => 'fa-mountain', 'entertainment' => 'fa-star', 'heritage' => 'fa-landmark', 'marine' => 'fa-water', 'natural' => 'fa-leaf', 'religious' => 'fa-mosque', 'shopping' => 'fa-shopping-bag', 'general' => 'fa-image'];

/* ── DELETE ── */
if (isset($_GET['delete'])) {
    $id = (int) $_GET['delete'];
    try {
        $row = $pdo->prepare("SELECT photoFile FROM photo WHERE photoID = ?");
        $row->execute([$id]);
        $file = $row->fetchColumn();
        $pdo->prepare("DELETE FROM photo WHERE photoID = ?")->execute([$id]);
        if ($file) {
            $path = __DIR__ . '/../uploads/photos/' . $file;
            if (file_exists($path))
                @unlink($path);
        }
        setFlash('success', 'Photo deleted successfully.');
    } catch (Throwable $e) {
        setFlash('error', 'Could not delete photo.');
    }
    redirect(baseUrl() . '/admin/manage-photos.php');
}

/* ── EDIT ── */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'edit') {
    if (!verifyCSRF())
        redirect(baseUrl() . '/admin/manage-photos.php');
    $id = (int) ($_POST['edit_id'] ?? 0);
    $titleEn = trim($_POST['title_en'] ?? $_POST['title'] ?? '');
    $titleAr = trim($_POST['title_ar'] ?? '');
    $descEn  = trim($_POST['description_en'] ?? $_POST['description'] ?? '');
    $descAr  = trim($_POST['description_ar'] ?? '');
    $catVal = strtolower(trim($_POST['category'] ?? ''));
    $category = isset($CATEGORIES[$catVal]) ? $catVal : array_key_first($CATEGORIES);
    $placeID = !empty($_POST['place_id']) ? (int) $_POST['place_id'] : null;
    $tripID = !empty($_POST['trip_id']) ? (int) $_POST['trip_id'] : null;
    try {
        // Handle optional image replacement
        $newFile = null;
        if (isset($_FILES['edit_photo']) && $_FILES['edit_photo']['error'] === UPLOAD_ERR_OK) {
            $uploadDir = __DIR__ . '/../uploads/photos/';
            if (!is_dir($uploadDir))
                mkdir($uploadDir, 0777, true);
            $newFile = uploadFileOptimized('edit_photo', $uploadDir) ?: uploadFile('edit_photo', $uploadDir);
        }
        if ($newFile && $newFile !== 'too_large' && $newFile !== false) {
            // Delete old file
            $oldRow = $pdo->prepare("SELECT photoFile FROM photo WHERE photoID=?");
            $oldRow->execute([$id]);
            $oldFile = $oldRow->fetchColumn();
            if ($oldFile) {
                $op = __DIR__ . '/../uploads/photos/' . $oldFile;
                if (file_exists($op))
                    @unlink($op);
            }
            if ($photoHasBi) {
                $pdo->prepare('UPDATE photo SET title_en=?, title_ar=?, title=?, description_en=?, description_ar=?, photoDesc=?, category=?, placeID=?, trip_id=?, photoFile=? WHERE photoID=?')
                    ->execute([$titleEn, $titleAr ?: $titleEn, $titleEn ?: null, $descEn, $descAr ?: $descEn, $descEn ?: null, $category, $placeID, $tripID, $newFile, $id]);
            } else {
                $pdo->prepare('UPDATE photo SET title=?,photoDesc=?,category=?,placeID=?,trip_id=?,photoFile=? WHERE photoID=?')
                    ->execute([$titleEn ?: null, $descEn ?: null, $category, $placeID, $tripID, $newFile, $id]);
            }
        } else {
            if ($photoHasBi) {
                $pdo->prepare('UPDATE photo SET title_en=?, title_ar=?, title=?, description_en=?, description_ar=?, photoDesc=?, category=?, placeID=?, trip_id=? WHERE photoID=?')
                    ->execute([$titleEn, $titleAr ?: $titleEn, $titleEn ?: null, $descEn, $descAr ?: $descEn, $descEn ?: null, $category, $placeID, $tripID, $id]);
            } else {
                $pdo->prepare('UPDATE photo SET title=?,photoDesc=?,category=?,placeID=?,trip_id=? WHERE photoID=?')
                    ->execute([$titleEn ?: null, $descEn ?: null, $category, $placeID, $tripID, $id]);
            }
        }
        setFlash('success', 'Photo updated.');
    } catch (Throwable $e) {
        setFlash('error', 'Update failed: ' . $e->getMessage());
    }
    redirect(baseUrl() . '/admin/manage-photos.php');
}

/* ── UPLOAD ── */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && !isset($_POST['action'])) {
    if (!verifyCSRF())
        redirect(baseUrl() . '/admin/manage-photos.php');
    $placeID = !empty($_POST['place_id']) ? (int) $_POST['place_id'] : null;
    $tripID = !empty($_POST['trip_id']) ? (int) $_POST['trip_id'] : null;
    $descEn = trim($_POST['description_en'] ?? $_POST['description'] ?? '');
    $descAr = trim($_POST['description_ar'] ?? '');
    $titleEn = trim($_POST['title_en'] ?? $_POST['title'] ?? '');
    $titleAr = trim($_POST['title_ar'] ?? '');
    $catVal = strtolower(trim($_POST['category'] ?? ''));
    $category = isset($CATEGORIES[$catVal]) ? $catVal : array_key_first($CATEGORIES);

    $photo = null;
    if (isset($_FILES['photo']) && $_FILES['photo']['error'] === UPLOAD_ERR_OK) {
        $uploadDir = __DIR__ . '/../uploads/photos/';
        if (!is_dir($uploadDir))
            mkdir($uploadDir, 0777, true);
        $photo = uploadFileOptimized('photo', $uploadDir) ?: uploadFile('photo', $uploadDir);
    }

    if ($photo && $photo !== 'too_large' && $photo !== false) {
        if ($photoHasBi) {
            $pdo->prepare('INSERT INTO photo (placeID, title_en, title_ar, title, description_en, description_ar, photoDesc, photoFile, category) VALUES (?,?,?,?,?,?,?,?,?)')
                ->execute([$placeID, $titleEn, $titleAr ?: $titleEn, $titleEn ?: null, $descEn, $descAr ?: $descEn, $descEn ?: null, $photo, $category]);
        } else {
            $pdo->prepare('INSERT INTO photo (placeID, title, photoDesc, photoFile, category) VALUES (?,?,?,?,?)')
                ->execute([$placeID, $titleEn ?: null, $descEn ?: null, $photo, $category]);
        }
        setFlash('success', 'Photo uploaded successfully!');
    } elseif ($photo === 'too_large') {
        setFlash('error', 'Image too large (max 10 MB).');
    } else {
        setFlash('error', 'Please select a valid image file.');
    }
    redirect(baseUrl() . '/admin/manage-photos.php');
}

$tripJoinSql = pdo_has_column($pdo, 'trips', 'title_en')
    ? 'LEFT JOIN trips tr ON tr.id = p.trip_id'
    : 'LEFT JOIN grouptrip gt ON gt.tripID = p.trip_id';
$tripTitleSelect = pdo_has_column($pdo, 'trips', 'title_en')
    ? 'tr.title_en AS trip_title_en, tr.title_ar AS trip_title_ar'
    : 'gt.tripTitle AS trip_title_legacy';

$photos = $pdo->query("
    SELECT p.*,
           pl.placeTitle_en AS placeTitle_en, pl.placeTitle_ar AS placeTitle_ar,
           pl.city_id AS place_city_id,
           {$tripTitleSelect}
    FROM photo p
    LEFT JOIN place pl ON pl.placeID = p.placeID
    {$tripJoinSql}
    ORDER BY p.photoID DESC
")->fetchAll(PDO::FETCH_ASSOC);

if (pdo_has_column($pdo, 'cities', 'name_en')) {
    $wc = pdo_has_column($pdo, 'cities', 'is_deleted') ? ' WHERE (is_deleted IS NULL OR is_deleted = 0) ' : '';
    $cities = $pdo->query('SELECT id, name_en, name_ar FROM cities' . $wc . ' ORDER BY name_en ASC')->fetchAll(PDO::FETCH_ASSOC);
} else {
    $cities = $pdo->query('SELECT id, name AS name_en, name AS name_ar FROM cities ORDER BY name ASC')->fetchAll(PDO::FETCH_ASSOC);
}

if (pdo_has_column($pdo, 'place', 'placeTitle_en')) {
    $pw = pdo_has_column($pdo, 'place', 'is_deleted') ? ' WHERE (is_deleted IS NULL OR is_deleted=0) ' : '';
    $places = $pdo->query('SELECT placeID, placeTitle_en, placeTitle_ar, city_id FROM place' . $pw . ' ORDER BY placeTitle_en ASC')->fetchAll(PDO::FETCH_ASSOC);
} else {
    $places = $pdo->query('SELECT placeID, placeTitle AS placeTitle_legacy, city_id FROM place WHERE is_deleted=0 ORDER BY placeTitle ASC')->fetchAll(PDO::FETCH_ASSOC);
}

$catCounts = ['all' => count($photos)];
foreach ($CATEGORIES as $k => $_)
    $catCounts[$k] = 0;
foreach ($photos as $p) {
    $k = strtolower($p['category'] ?? '');
    if (isset($catCounts[$k]))
        $catCounts[$k]++;
}

require_once __DIR__ . '/../includes/header.php';
?>
<style>
    .gal-filter-bar {
        display: flex;
        gap: 8px;
        flex-wrap: wrap;
        margin-bottom: 28px;
    }

    .gal-filter-btn {
        padding: 8px 18px;
        border-radius: 20px;
        border: 2px solid #e2e8f0;
        background: #fff;
        font-size: .85rem;
        font-weight: 600;
        cursor: pointer;
        text-decoration: none;
        color: #64748b;
        transition: all .15s;
    }

    .gal-filter-btn.active,
    .gal-filter-btn:hover {
        background: var(--primary);
        border-color: var(--primary);
        color: #fff;
    }

    .gal-cat-badge {
        display: inline-flex;
        align-items: center;
        gap: 4px;
        padding: 3px 10px;
        border-radius: 12px;
        font-size: .72rem;
        font-weight: 700;
        color: #fff;
        margin-bottom: 6px;
    }

    .gal-admin-card {
        position: relative;
        border-radius: 14px;
        overflow: hidden;
        box-shadow: 0 4px 18px rgba(0, 0, 0, .1);
        transition: transform .2s;
    }

    .gal-admin-card:hover {
        transform: translateY(-3px);
    }

    .gal-admin-card img {
        width: 100%;
        height: 200px;
        object-fit: cover;
        display: block;
    }

    .gal-admin-grid {
        display: grid;
        grid-template-columns: repeat(auto-fill, minmax(240px, 1fr));
        gap: 18px;
        padding: 8px 0;
    }

    .gal-card-footer {
        padding: 10px 12px;
        background: #fff;
        display: flex;
        gap: 8px;
        align-items: center;
        border-top: 1px solid #f1f5f9;
    }

    .gal-card-meta {
        flex: 1;
        font-size: .78rem;
        color: #64748b;
        overflow: hidden;
    }

    .gal-card-meta strong {
        display: block;
        color: #1f2937;
        font-size: .84rem;
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
    }

    .btn-edit-photo {
        display: inline-flex;
        align-items: center;
        gap: 4px;
        padding: 5px 12px;
        border-radius: 8px;
        background: #2563eb;
        color: #fff;
        border: none;
        font-size: .75rem;
        font-weight: 600;
        cursor: pointer;
        text-decoration: none;
        transition: background .15s;
    }

    .btn-edit-photo:hover {
        background: #1d4ed8;
        color: #fff;
    }

    .btn-del-photo {
        display: inline-flex;
        align-items: center;
        gap: 4px;
        padding: 5px 12px;
        border-radius: 8px;
        background: #dc2626;
        color: #fff;
        border: none;
        font-size: .75rem;
        font-weight: 600;
        cursor: pointer;
        text-decoration: none;
        transition: background .15s;
    }

    .btn-del-photo:hover {
        background: #b91c1c;
        color: #fff;
    }

    /* Modal */
    #edit-modal {
        display: none;
        position: fixed;
        inset: 0;
        z-index: 9900;
        background: rgba(0, 0, 0, .55);
        align-items: center;
        justify-content: center;
        padding: 20px;
    }

    #edit-modal.open {
        display: flex;
    }

    .edit-modal-box {
        background: #fff;
        border-radius: 20px;
        width: 100%;
        max-width: 560px;
        max-height: 90vh;
        overflow-y: auto;
        box-shadow: 0 20px 60px rgba(0, 0, 0, .25);
    }

    .edit-modal-hdr {
        padding: 20px 24px 16px;
        border-bottom: 1px solid #f1f5f9;
        display: flex;
        align-items: center;
        justify-content: space-between;
    }

    .edit-modal-hdr h3 {
        font-size: 1.05rem;
        color: #0d3b1f;
        margin: 0;
    }

    .edit-modal-body {
        padding: 22px 24px;
    }

    .edit-modal-close {
        background: none;
        border: none;
        font-size: 1.4rem;
        cursor: pointer;
        color: #9ca3af;
        line-height: 1;
    }

    .edit-modal-close:hover {
        color: #374151;
    }

    .form-city-row {
        background: #f0fdf4;
        border-radius: 12px;
        padding: 12px 14px;
        margin-bottom: 14px;
        border: 1px dashed rgba(26, 92, 46, .2);
    }

    .form-city-row label {
        font-size: .75rem;
        font-weight: 700;
        color: #1a5c2e;
        display: block;
        margin-bottom: 6px;
    }

    .form-city-note {
        font-size: .7rem;
        color: #6b7280;
        margin-top: 4px;
    }
</style>

<div class="page-banner" style="background-image:url('<?php echo photoUrl("مانج الجالرى.png"); ?>');">
    <h1><?php echo t('admin_gallery_title'); ?></h1>
</div>

<section class="section">
    <div class="container">

        <div class="d-flex justify-between align-center mb-30">
            <a href="<?php echo $base; ?>/admin/index.php" class="btn btn-outline btn-sm">
                <i class="fas fa-arrow-left"></i> Dashboard
            </a>
            <span style="font-size:.9rem;color:var(--text-light);"><?php echo $catCounts['all']; ?> total photos</span>
        </div>

        <?php displayFlash(); ?>

        <!-- ── UPLOAD FORM ── -->
        <div class="form-container wide mb-30">
            <h3 style="margin-bottom:18px;display:flex;align-items:center;gap:8px;">
                <i class="fas fa-cloud-upload-alt" style="color:var(--primary);"></i> Upload New Photo
            </h3>
            <form method="POST" enctype="multipart/form-data">
                <?php echo csrfField(); ?>
                <div class="form-row">
                    <?php if (!empty($photoHasBi)): ?>
                    <div class="form-group">
                        <label>Title (English) <span style="color:#94a3b8;font-size:.8rem;">(optional)</span></label>
                        <input type="text" name="title_en" class="form-control" placeholder="Photo title in English">
                    </div>
                    <div class="form-group">
                        <label>Title (Arabic) <span style="color:#94a3b8;font-size:.8rem;">(optional)</span></label>
                        <input type="text" name="title_ar" class="form-control" dir="rtl" placeholder="عنوان الصورة">
                    </div>
                    <?php else: ?>
                    <div class="form-group">
                        <label>Title <span style="color:#94a3b8;font-size:.8rem;">(optional)</span></label>
                        <input type="text" name="title" class="form-control"
                            placeholder="e.g. Edge of the World Sunset">
                    </div>
                    <?php endif; ?>
                    <div class="form-group">
                        <label>Category *</label>
                        <select name="category" class="form-control" required>
                            <?php foreach ($CATEGORIES as $k => $v): ?>
                                <option value="<?php echo $k; ?>"><?php echo $v; ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
                <?php if (!empty($photoHasBi)): ?>
                <div class="form-row">
                    <div class="form-group">
                        <label>Description (English) <span style="color:#94a3b8;font-size:.8rem;">(optional)</span></label>
                        <input type="text" name="description_en" class="form-control" placeholder="Short description">
                    </div>
                    <div class="form-group">
                        <label>Description (Arabic) <span style="color:#94a3b8;font-size:.8rem;">(optional)</span></label>
                        <input type="text" name="description_ar" class="form-control" dir="rtl" placeholder="وصف قصير">
                    </div>
                </div>
                <?php else: ?>
                <div class="form-group">
                    <label>Description <span style="color:#94a3b8;font-size:.8rem;">(optional)</span></label>
                    <input type="text" name="description" class="form-control" placeholder="Short description">
                </div>
                <?php endif; ?>

                <!-- City filter row (filters linked place list only) -->
                <div class="form-city-row">
                    <label><i class="fas fa-city"></i> Filter by City <span style="font-weight:400;">(optional)</span></label>
                    <select id="upload-city" class="form-control" style="background:#fff;">
                        <option value="">— All Cities —</option>
                        <?php foreach ($cities as $city): ?>
                            <option value="<?php echo (int) $city['id']; ?>"
                                data-name="<?php echo htmlspecialchars(translateField($city, 'name')); ?>">
                                <?php echo htmlspecialchars(translateField($city, 'name')); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <div class="form-city-note">Selecting a city filters the Linked Place list below.</div>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label>Linked Place <span style="color:#94a3b8;font-size:.8rem;">(optional)</span></label>
                        <select name="place_id" id="upload-place" class="form-control">
                            <option value="">— None —</option>
                            <?php foreach ($places as $p): ?>
                                <?php
                                $pDisp = translateField($p, 'placeTitle');
                                ?>
                                <option value="<?php echo (int) $p['placeID']; ?>"
                                    data-city="<?php echo (int) ($p['city_id'] ?? 0); ?>">
                                    <?php echo htmlspecialchars($pDisp); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>

                <div class="form-group">
                    <label>Photo *</label>
                    <input type="file" name="photo" class="form-control" accept="image/*" required
                        onchange="var r=new FileReader();r.onload=function(e){var i=document.getElementById('upload-prev');i.src=e.target.result;i.style.display='block';};r.readAsDataURL(this.files[0]);">
                    <img id="upload-prev"
                        style="display:none;width:160px;height:110px;object-fit:cover;border-radius:10px;margin-top:10px;border:2px solid #e2e8f0;">
                </div>
                <button type="submit" class="btn btn-primary">
                    <i class="fas fa-upload" style="margin-right:6px;"></i>Upload Photo
                </button>
            </form>
        </div>

        <!-- ── GALLERY MANAGEMENT ── -->
        <div
            style="margin-bottom:12px;display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:10px;">
            <h3 style="margin:0;font-size:1.05rem;color:#0d3b1f;"><i class="fas fa-images"
                    style="margin-right:8px;color:var(--primary);"></i>Uploaded Photos</h3>
        </div>

        <!-- Category tabs -->
        <div class="gal-filter-bar">
            <a href="?" class="gal-filter-btn <?php echo !isset($_GET['cat']) ? 'active' : ''; ?>">
                All <span style="opacity:.7;font-size:.78rem;">(<?php echo $catCounts['all']; ?>)</span>
            </a>
            <?php
            foreach ($CATEGORIES as $k => $v):
                $active = (($_GET['cat'] ?? '') === $k) ? 'active' : '';
                $ico = $catIconMap[$k] ?? 'fa-image';
                ?>
                <a href="?cat=<?php echo $k; ?>" class="gal-filter-btn <?php echo $active; ?>">
                    <i class="fas <?php echo $ico; ?>"></i> <?php echo $v; ?>
                    <span style="opacity:.7;font-size:.78rem;">(<?php echo $catCounts[$k] ?? 0; ?>)</span>
                </a>
            <?php endforeach; ?>
        </div>

        <?php
        $filterCat = $_GET['cat'] ?? '';
        $filtered = ($filterCat && isset($CATEGORIES[$filterCat]))
            ? array_filter($photos, fn($p) => strtolower($p['category'] ?? '') === $filterCat)
            : $photos;
        ?>

        <?php if (empty($filtered)): ?>
            <div class="empty-state">
                <i class="fas fa-images"></i>
                <p>No photos in this category yet.</p>
            </div>
        <?php else: ?>
            <div class="gal-admin-grid">
                <?php foreach ($filtered as $ph):
                    $cat = strtolower($ph['category'] ?? '');
                    $color = $catColorMap[$cat] ?? '#64748b';
                    $label = $CATEGORIES[$cat] ?? ucfirst($ph['category'] ?? 'general');
                    $icon = $catIconMap[$cat] ?? 'fa-image';
                    $pTitle = translateField($ph, 'placeTitle');
                    $tTitle = '';
                    if (isset($ph['trip_title_en']) || isset($ph['trip_title_ar'])) {
                        $tTitle = translateField(['title_en' => $ph['trip_title_en'] ?? '', 'title_ar' => $ph['trip_title_ar'] ?? ''], 'title');
                    } elseif (!empty($ph['trip_title_legacy'])) {
                        $tTitle = (string) $ph['trip_title_legacy'];
                    }
                    $title = $photoHasBi ? translateField($ph, 'title') : (string) ($ph['title'] ?? ($pTitle ?: 'Untitled'));
                    $editCfg = [
                        'id'         => (int) $ph['photoID'],
                        'titleEn'    => (string) ($ph['title_en'] ?? $ph['title'] ?? ''),
                        'titleAr'    => (string) ($ph['title_ar'] ?? ''),
                        'descEn'     => (string) ($ph['description_en'] ?? $ph['photoDesc'] ?? ''),
                        'descAr'     => (string) ($ph['description_ar'] ?? ''),
                        'category'   => $cat,
                        'placeId'    => (int) ($ph['placeID'] ?? 0),
                        'placeCityId'=> (int) ($ph['place_city_id'] ?? 0),
                        'photoFile'  => (string) ($ph['photoFile'] ?? ''),
                    ];
                    ?>
                    <div class="gal-admin-card">
                        <img src="<?php echo $base; ?>/uploads/photos/<?php echo htmlspecialchars($ph['photoFile']); ?>" alt="">
                        <div style="position:absolute;top:10px;left:10px;">
                            <span class="gal-cat-badge" style="background:<?php echo $color; ?>;">
                                <i class="fas <?php echo $icon; ?>"></i> <?php echo $label; ?>
                            </span>
                        </div>
                        <div class="gal-card-footer">
                            <div class="gal-card-meta">
                                <strong><?php echo htmlspecialchars($title); ?></strong>
                                <?php if ($pTitle !== ''): ?>
                                    <span><i class="fas fa-map-marker-alt"></i>
                                        <?php echo htmlspecialchars($pTitle); ?></span>
                                <?php endif; ?>
                                <?php if ($tTitle !== ''): ?>
                                    <span><i class="fas fa-route"></i> <?php echo htmlspecialchars($tTitle); ?></span>
                                <?php endif; ?>
                            </div>
                            <button type="button" class="btn-edit-photo" onclick='openEditModal(<?php echo json_encode($editCfg, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE); ?>)'>
                                <i class="fas fa-edit"></i>
                            </button>
                            <a href="?delete=<?php echo (int) $ph['photoID']; ?>" class="btn-del-photo"
                                onclick="return confirm('Delete this photo? This cannot be undone.')">
                                <i class="fas fa-trash"></i>
                            </a>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

    </div>
</section>

<!-- ── EDIT MODAL ── -->
<div id="edit-modal">
    <div class="edit-modal-box">
        <div class="edit-modal-hdr">
            <h3><i class="fas fa-edit" style="color:var(--primary);margin-right:8px;"></i>Edit Photo</h3>
            <button class="edit-modal-close" onclick="closeEditModal()">✕</button>
        </div>
        <div class="edit-modal-body">
            <form method="POST" enctype="multipart/form-data">
                <?php echo csrfField(); ?>
                <input type="hidden" name="action" value="edit">
                <input type="hidden" name="edit_id" id="modal-id">
                <?php if (!empty($photoHasBi)): ?>
                <div class="form-row">
                    <div class="form-group">
                        <label>Title (English)</label>
                        <input type="text" name="title_en" id="modal-title-en" class="form-control" placeholder="Photo title">
                    </div>
                    <div class="form-group">
                        <label>Title (Arabic)</label>
                        <input type="text" name="title_ar" id="modal-title-ar" class="form-control" dir="rtl" placeholder="عنوان الصورة">
                    </div>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label>Description (English)</label>
                        <input type="text" name="description_en" id="modal-desc-en" class="form-control" placeholder="Short description">
                    </div>
                    <div class="form-group">
                        <label>Description (Arabic)</label>
                        <input type="text" name="description_ar" id="modal-desc-ar" class="form-control" dir="rtl" placeholder="وصف قصير">
                    </div>
                </div>
                <?php else: ?>
                <div class="form-group">
                    <label>Title</label>
                    <input type="text" name="title" id="modal-title" class="form-control" placeholder="Photo title">
                </div>
                <div class="form-group">
                    <label>Description</label>
                    <input type="text" name="description" id="modal-desc" class="form-control"
                        placeholder="Short description">
                </div>
                <?php endif; ?>
                <div class="form-group">
                    <label>Category *</label>
                    <select name="category" id="modal-category" class="form-control">
                        <?php foreach ($CATEGORIES as $k => $v): ?>
                            <option value="<?php echo $k; ?>"><?php echo $v; ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <!-- Replace Image (optional) -->
                <div class="form-group">
                    <label>Replace Image <span style="color:#94a3b8;font-size:.78rem;">(leave blank to keep
                            current)</span></label>
                    <div style="display:flex;align-items:center;gap:12px;flex-wrap:wrap;">
                        <img id="modal-img-prev" src=""
                            style="width:80px;height:60px;object-fit:cover;border-radius:8px;border:2px solid #e2e8f0;flex-shrink:0;">
                        <input type="file" name="edit_photo" class="form-control" accept="image/*" style="flex:1;"
                            onchange="var r=new FileReader();r.onload=function(e){document.getElementById('modal-img-prev').src=e.target.result;};r.readAsDataURL(this.files[0]);">
                    </div>
                </div>

                <!-- City filter (modal) -->
                <div class="form-city-row">
                    <label><i class="fas fa-city"></i> Filter by City</label>
                    <select id="modal-city" class="form-control" style="background:#fff;">
                        <option value="">— All Cities —</option>
                        <?php foreach ($cities as $city): ?>
                            <option value="<?php echo (int) $city['id']; ?>"
                                data-name="<?php echo htmlspecialchars(translateField($city, 'name')); ?>">
                                <?php echo htmlspecialchars(translateField($city, 'name')); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <div class="form-city-note">Filters the linked place list below.</div>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label>Linked Place</label>
                        <select name="place_id" id="modal-place" class="form-control">
                            <option value="">— None —</option>
                            <?php foreach ($places as $p): ?>
                                <?php
                                $pDisp = translateField($p, 'placeTitle');
                                ?>
                                <option value="<?php echo (int) $p['placeID']; ?>"
                                    data-city="<?php echo (int) ($p['city_id'] ?? 0); ?>">
                                    <?php echo htmlspecialchars($pDisp); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>

                <div style="display:flex;gap:10px;margin-top:6px;">
                    <button type="submit" class="btn btn-primary" style="flex:1;">
                        <i class="fas fa-save"></i> Save Changes
                    </button>
                    <button type="button" onclick="closeEditModal()" class="btn btn-outline">Cancel</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
    var BASE_ADMIN = '<?php echo $base; ?>';

    // ── Places: lightweight client-side visibility filter ─────────────────
    // Works reliably because places always have a valid city_id in the DB.
    function filterPlaces(cityId, placeSelectId, selectedPlace) {
        cityId = parseInt(cityId) || 0;
        var pSel = document.getElementById(placeSelectId);
        if (!pSel) return;
        Array.from(pSel.options).forEach(function (opt) {
            if (!opt.value) { opt.style.display = ''; return; }
            var oc = parseInt(opt.dataset.city) || 0;
            opt.style.display = (!cityId || oc === cityId) ? '' : 'none';
        });
        if (selectedPlace !== undefined) pSel.value = selectedPlace;
        var pOpt = pSel.options[pSel.selectedIndex];
        if (pOpt && pOpt.style.display === 'none') pSel.value = '';
    }

    // ── Upload form ────────────────────────────────────────────────────────
    document.getElementById('upload-city').addEventListener('change', function () {
        filterPlaces(this.value, 'upload-place');
    });

    // ── Modal city filter ─────────────────────────────────────────────────
    document.getElementById('modal-city').addEventListener('change', function () {
        filterPlaces(this.value, 'modal-place');
    });

    // ── Edit Modal ─────────────────────────────────────────────────────────
    function openEditModal(cfg) {
        cfg = cfg || {};
        document.getElementById('modal-id').value = cfg.id || '';
        var te = document.getElementById('modal-title-en');
        if (te) {
            te.value = cfg.titleEn || '';
            var ta = document.getElementById('modal-title-ar'); if (ta) ta.value = cfg.titleAr || '';
            var de = document.getElementById('modal-desc-en'); if (de) de.value = cfg.descEn || '';
            var da = document.getElementById('modal-desc-ar'); if (da) da.value = cfg.descAr || '';
        } else {
            var t0 = document.getElementById('modal-title'); if (t0) t0.value = cfg.titleEn || '';
            var d0 = document.getElementById('modal-desc'); if (d0) d0.value = cfg.descEn || '';
        }
        document.getElementById('modal-category').value = cfg.category || '';

        // Show current image preview
        var prev = document.getElementById('modal-img-prev');
        if (cfg.photoFile) { prev.src = BASE_ADMIN + '/uploads/photos/' + cfg.photoFile; prev.style.display = ''; }
        else { prev.src = ''; }

        // Clear previously chosen replacement file
        var fileInput = document.querySelector('[name="edit_photo"]');
        if (fileInput) fileInput.value = '';

        // Set city dropdown and filter places
        document.getElementById('modal-city').value = cfg.placeCityId || '';
        filterPlaces(cfg.placeCityId, 'modal-place', cfg.placeId);

        document.getElementById('edit-modal').classList.add('open');
        document.body.style.overflow = 'hidden';
    }

    function closeEditModal() {
        document.getElementById('edit-modal').classList.remove('open');
        document.body.style.overflow = '';
    }

    // Close modal on backdrop click / Escape
    document.getElementById('edit-modal').addEventListener('click', function (e) {
        if (e.target === this) closeEditModal();
    });
    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape') closeEditModal();
    });

</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>