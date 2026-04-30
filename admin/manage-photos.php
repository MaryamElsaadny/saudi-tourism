<?php
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../config/database.php';
requireRole('admin');

$pageTitle = 'Manage Photos';

/* ================= DELETE PHOTO ================= */
if (isset($_GET['delete'])) {
    $id = intval($_GET['delete']);

    $stmt = $pdo->prepare("DELETE FROM photo WHERE photoID = ?");
    $stmt->execute([$id]);

    setFlash('success', 'Photo deleted successfully.');
    redirect(baseUrl() . '/admin/manage-photos.php');
}

/* ================= ADD PHOTO ================= */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    if (!verifyCSRF()) {
        redirect(baseUrl() . '/admin/manage-photos.php');
    }

    $placeID = !empty($_POST['place_id']) ? intval($_POST['place_id']) : null;
    $desc    = trim($_POST['description'] ?? '');

    $photo = null;

    /* 🔥 FIX: safer upload handling */
    if (isset($_FILES['photo']) && $_FILES['photo']['error'] === UPLOAD_ERR_OK) {

        $uploadDir = __DIR__ . '/../uploads/photos/';
        if (!is_dir($uploadDir)) {
            mkdir($uploadDir, 0777, true);
        }

        // Try optimized upload first
        $photo = uploadFileOptimized('photo', $uploadDir);

        // fallback لو عندك uploadFile القديم
        if (!$photo || $photo === false) {
            $photo = uploadFile('photo', $uploadDir);
        }
    }

    if ($photo && $photo !== 'too_large' && $photo !== false) {

        $stmt = $pdo->prepare("
            INSERT INTO photo (placeID, photoDesc, photoFile)
            VALUES (?, ?, ?)
        ");

        $stmt->execute([$placeID, $desc, $photo]);

        setFlash('success', 'Photo uploaded successfully!');

    } elseif ($photo === 'too_large') {
        setFlash('error', 'Image is too large (max 10MB).');
    } else {
        setFlash('error', 'Please select a valid image file.');
    }

    redirect(baseUrl() . '/admin/manage-photos.php');
}

/* ================= DATA ================= */
$photos = $pdo->query("
    SELECT p.*, pl.placeTitle
    FROM photo p
    LEFT JOIN place pl ON p.placeID = pl.placeID
    ORDER BY p.photoID DESC
")->fetchAll();

$places = $pdo->query("
    SELECT placeID, placeTitle
    FROM place
    ORDER BY placeTitle
")->fetchAll();

require_once __DIR__ . '/../includes/header.php';
?>

<!-- ================= UI ================= -->
<div class="page-banner" style="background-image: url('https://images.unsplash.com/photo-1578895101408-1a36b834405b?w=1200');">
    <h1>Manage Photos</h1>
</div>

<section class="section">
    <div class="container">

        <div class="d-flex justify-between align-center mb-30">
            <a href="<?php echo $base; ?>/admin/index.php" class="btn btn-outline btn-sm">
                <i class="fas fa-arrow-left"></i> Back to Dashboard
            </a>
        </div>

        <?php displayFlash(); ?>

        <!-- Upload Form -->
        <div class="form-container wide mb-30">
            <h3 style="margin-bottom:15px;">Upload New Photo</h3>

            <form method="POST" enctype="multipart/form-data">
                <?php echo csrfField(); ?>

                <div class="form-row">
                    <div class="form-group">
                        <label>Place (optional)</label>
                        <select name="place_id" class="form-control">
                            <option value="">Select Place</option>
                            <?php foreach ($places as $p): ?>
                                <option value="<?php echo $p['placeID']; ?>">
                                    <?php echo htmlspecialchars($p['placeTitle']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="form-group">
                        <label>Description</label>
                        <input type="text" name="description" class="form-control" placeholder="Photo description">
                    </div>
                </div>

                <div class="form-group">
                    <label>Photo *</label>
                    <input type="file" name="photo" class="form-control" accept="image/*" required>

                    <img id="upload-preview"
                         style="display:none;width:150px;height:100px;object-fit:cover;border-radius:8px;margin-top:10px;">
                </div>

                <button type="submit" class="btn btn-primary">
                    Upload Photo
                </button>
            </form>
        </div>

        <!-- Gallery -->
        <div class="gallery-grid">
            <?php foreach ($photos as $photo): ?>
            <div class="gallery-item" style="position:relative;">

                <img src="<?php echo $base; ?>/uploads/photos/<?php echo $photo['photoFile']; ?>">

                <div class="gallery-overlay" style="opacity:1;background:linear-gradient(transparent 60%, rgba(0,0,0,0.8));">
                    <div style="display:flex;justify-content:space-between;align-items:end;">

                        <div>
                            <strong>
                                <?php echo htmlspecialchars($photo['placeTitle'] ?? 'General'); ?>
                            </strong>
                            <p style="font-size:0.8rem;">
                                <?php echo htmlspecialchars($photo['photoDesc'] ?? ''); ?>
                            </p>
                        </div>

                        <a href="?delete=<?php echo $photo['photoID']; ?>"
                           class="btn btn-danger btn-sm"
                           data-confirm="Delete this photo?">
                            <i class="fas fa-trash"></i>
                        </a>

                    </div>
                </div>

            </div>
            <?php endforeach; ?>
        </div>

        <?php if (empty($photos)): ?>
        <div class="empty-state">
            <i class="fas fa-images"></i>
            <p>No photos uploaded yet.</p>
        </div>
        <?php endif; ?>

    </div>
</section>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>