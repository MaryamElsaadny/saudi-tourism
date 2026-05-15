<?php
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/translations.php';
require_once __DIR__ . '/../config/database.php';
requireRole('admin');

$pageTitle = t('admin_manage_places');

// ─── AJAX Delete ──────────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'delete_place') {
    $id = intval($_POST['place_id']);
    try {
        $pdo->prepare("DELETE FROM place WHERE placeID = ?")->execute([$id]);
        header('Content-Type: application/json');
        echo json_encode(['success' => true]);
    } catch (Throwable $e) {
        header('Content-Type: application/json');
        echo json_encode(['success' => false, 'error' => $e->getMessage()]);
    }
    exit;
}

// ─── Legacy GET Delete (Fallback) ───────────────────────────────
if (isset($_GET['delete'])) {
    $id = intval($_GET['delete']);
    $stmt = $pdo->prepare("DELETE FROM place WHERE placeID = ?");
    $stmt->execute([$id]);
    setFlash('success', t('admin_places_deleted_flash'));
    redirect(baseUrl() . '/admin/manage-places.php');
}

$places = $pdo->query("SELECT * FROM place ORDER BY placeID DESC")->fetchAll();

require_once __DIR__ . '/../includes/header.php';
?>
<div class="page-banner" style="background-image: url('<?php echo photoUrl("مانج الاماكن.png"); ?>');">
    <h1><?php echo t('admin_manage_places'); ?></h1>
</div>

<section class="section">
    <div class="container">
        <div class="d-flex justify-between align-center mb-30">
            <a href="<?php echo baseUrl(); ?>/admin/index.php" class="btn btn-outline btn-sm"><i
                    class="fas fa-arrow-left"></i> <?php echo t('admin_back_dashboard'); ?></a>
            <a href="<?php echo baseUrl(); ?>/admin/add-place.php" class="btn btn-primary btn-sm"><i
                    class="fas fa-plus"></i> <?php echo t('admin_add_place'); ?></a>
        </div>

        <div class="grid-3" id="placesGrid">
            <?php foreach ($places as $place):
                $ptAlt = htmlspecialchars(translateField($place, 'placeTitle'));
                $catRaw = translateField($place, 'placeCategory');
                $cats = array_filter(array_map('trim', explode(',', (string) $catRaw)));
                ?>
                <div class="card" id="placeCard_<?php echo $place['placeID']; ?>">
                    <?php if (!empty($place['placeImage'])): ?>
                        <img src="<?php echo baseUrl(); ?>/uploads/places/<?php echo $place['placeImage']; ?>"
                            alt="<?php echo $ptAlt; ?>" class="card-img">
                    <?php else: ?>
                        <div class="card-img img-placeholder"><i class="fas fa-map-marker-alt"></i></div>
                    <?php endif; ?>

                    <div class="card-body">
                        <h3 class="card-title"><?php echo adminLocalizedHtml($place, 'placeTitle'); ?></h3>
                        <?php if (translateField($place, 'placeDesc') !== ''): ?>
                        <p style="font-size:.85rem;color:#64748b;margin:8px 0 0"><?php echo adminLocalizedHtml($place, 'placeDesc'); ?></p>
                        <?php endif; ?>
                        <div class="card-meta">
                            <span><i class="fas fa-map-marker-alt"></i>
                                <?php echo adminLocalizedHtml($place, 'placeLocation'); ?></span>
                        </div>
                    </div>
                    <div class="card-footer" style="display:flex; flex-direction:column; gap:12px; align-items:stretch;">
                        <div style="display:flex; flex-wrap:wrap; gap:4px;">
                            <?php foreach ($cats as $ck):
                                $ckn = strtolower($ck);
                                ?>
                                    <span class="badge badge-info"><?php echo htmlspecialchars(getCategoryLabel($ckn)); ?></span>
                            <?php endforeach; ?>
                        </div>
                        <div class="btn-group" style="justify-content: flex-end;">
                            <a href="<?php echo baseUrl(); ?>/admin/add-place.php?edit=<?php echo $place['placeID']; ?>"
                                class="btn btn-outline btn-sm"><i class="fas fa-edit"></i> <?php echo t('admin_update'); ?></a>
                            <button type="button" class="btn btn-danger btn-sm"
                                onclick="deletePlace(this, <?php echo $place['placeID']; ?>)"><i class="fas fa-trash"></i>
                                <?php echo t('admin_delete'); ?></button>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>

        <?php if (empty($places)): ?>
            <div class="empty-state" id="emptyStatePlaceholder">
                <i class="fas fa-map-marked-alt"></i>
                <p><?php echo t('admin_places_empty'); ?> <a href="<?php echo baseUrl(); ?>/admin/add-place.php"><?php echo t('admin_places_add_one'); ?></a>.</p>
            </div>
        <?php else: ?>
            <div class="empty-state" id="emptyStatePlaceholder" style="display:none;">
                <i class="fas fa-map-marked-alt"></i>
                <p><?php echo t('admin_places_empty_after'); ?> <a href="<?php echo baseUrl(); ?>/admin/add-place.php"><?php echo t('admin_places_add_one'); ?></a>.</p>
            </div>
        <?php endif; ?>
    </div>
</section>

<script>
    const PL_MSG = {
        confirm: <?php echo json_encode(t('admin_places_delete_confirm'), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT); ?>,
        fail: <?php echo json_encode(t('admin_places_delete_fail'), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT); ?>,
        net: <?php echo json_encode(t('admin_places_network'), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT); ?>
    };
    async function deletePlace(btn, id) {
        if (!confirm(PL_MSG.confirm)) return;

        const originalHtml = btn.innerHTML;
        btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i>';
        btn.disabled = true;

        const formData = new FormData();
        formData.append('action', 'delete_place');
        formData.append('place_id', id);

        try {
            const res = await fetch('manage-places.php', { method: 'POST', body: formData });
            const json = await res.json();
            if (json.success) {
                const card = document.getElementById('placeCard_' + id);
                if (card) card.remove();

                if (document.querySelectorAll('.card').length === 0) {
                    document.getElementById('emptyStatePlaceholder').style.display = 'block';
                }
            } else {
                alert(json.error || PL_MSG.fail);
                btn.innerHTML = originalHtml;
                btn.disabled = false;
            }
        } catch (e) {
            console.error(e);
            alert(PL_MSG.net);
            btn.innerHTML = originalHtml;
            btn.disabled = false;
        }
    }
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>