<?php
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/translations.php';
requireRole('admin');

$pageTitle = t('admin_activities_title');
adminEnsureActivityCategoryColumns($pdo);
$actHasCatBi = pdo_has_column($pdo, 'activities', 'category_en');

// Ensure upload directory exists
$uploadDir = __DIR__ . '/../uploads/activities';
if (!is_dir($uploadDir))
    mkdir($uploadDir, 0777, true);

// ─── Fetch activities via AJAX ───────────────────────────────────
if (isset($_GET['ajax']) && $_GET['ajax'] === 'fetch_activities') {
    header('Content-Type: application/json');
    $actBi = pdo_has_column($pdo, 'activities', 'name_en');
    $cityBi = pdo_has_column($pdo, 'cities', 'name_en');
    $regBi = pdo_has_column($pdo, 'regions', 'name_en');

    if ($actBi) {
        $aw = pdo_has_column($pdo, 'activities', 'is_deleted') ? 'WHERE (a.is_deleted IS NULL OR a.is_deleted = 0) ' : '';
        $catCols = $actHasCatBi ? ', a.category_en, a.category_ar' : '';
        $activitiesData = $pdo->query('
            SELECT a.id, a.name_en, a.name_ar, a.description_en, a.description_ar, a.image_url, a.city_id' . $catCols . '
            FROM activities a ' . $aw . 'ORDER BY a.name_en ASC
        ')->fetchAll(PDO::FETCH_ASSOC);
    } else {
        $aw = pdo_has_column($pdo, 'activities', 'is_deleted') ? 'WHERE (a.is_deleted IS NULL OR a.is_deleted = 0) ' : '';
        $activitiesData = $pdo->query('
            SELECT a.id, a.name AS name_en, a.name AS name_ar, a.description AS description_en, a.description AS description_ar, a.image_url, a.city_id
            FROM activities a ' . $aw . 'ORDER BY a.name ASC
        ')->fetchAll(PDO::FETCH_ASSOC);
    }

    foreach ($activitiesData as &$a) {
        $a['name']         = translateField(['name_en' => $a['name_en'] ?? '', 'name_ar' => $a['name_ar'] ?? ''], 'name');
        $a['description'] = translateField(['description_en' => $a['description_en'] ?? '', 'description_ar' => $a['description_ar'] ?? ''], 'description');
    }
    unset($a);

    if ($cityBi) {
        $regJoin = 'r.name_en AS region_name_en, r.name_ar AS region_name_ar';
        if (!$regBi) {
            $regJoin = 'r.name AS region_name_en, r.name AS region_name_ar';
        }
        $citiesData = $pdo->query("
            SELECT c.id, c.name_en, c.name_ar, {$regJoin}
            FROM cities c
            LEFT JOIN regions r ON r.id = c.region_id
            ORDER BY c.name_en ASC
        ")->fetchAll(PDO::FETCH_ASSOC);
    } else {
        $citiesData = $pdo->query('
            SELECT c.id, c.name AS name_en, c.name AS name_ar, r.name AS region_name_en, r.name AS region_name_ar
            FROM cities c
            LEFT JOIN regions r ON r.id = c.region_id
            ORDER BY c.name ASC
        ')->fetchAll(PDO::FETCH_ASSOC);
    }

    foreach ($citiesData as &$c) {
        $c['name']         = translateField(['name_en' => $c['name_en'] ?? '', 'name_ar' => $c['name_ar'] ?? ''], 'name');
        $c['region_name'] = translateField(['name_en' => $c['region_name_en'] ?? '', 'name_ar' => $c['region_name_ar'] ?? ''], 'name');
    }
    unset($c);

    foreach ($activitiesData as &$a2) {
        if (!empty($a2['city_id'])) {
            $cid = (int) $a2['city_id'];
            foreach ($citiesData as $c) {
                if ((int) $c['id'] === $cid) {
                    $a2['city_name'] = $c['name'];
                    break;
                }
            }
        } else {
            $a2['city_name'] = '';
        }
    }
    unset($a2);

    echo json_encode(['success' => true, 'activities' => $activitiesData, 'cities' => $citiesData]);
    exit;
}

// ─── Handle POST actions ─────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && verifyCSRF()) {
    $action = getPost('action');

    if ($action === 'add_activity' || $action === 'edit_activity') {
        $nameEn = trim(getPost('name_en'));
        $nameAr = trim(getPost('name_ar'));
        $cityId = getPost('city_id') !== '' ? (int) getPost('city_id') : null;
        $descEn = trim(getPost('description_en')) !== '' ? trim(getPost('description_en')) : trim(getPost('description'));
        $descAr = trim(getPost('description_ar'));
        $editId = getPost('edit_activity_id') ? (int) getPost('edit_activity_id') : null;
        $actBi = pdo_has_column($pdo, 'activities', 'name_en');

        $vErr = adminValidateBilingualRequired(['name' => ['en' => $nameEn, 'ar' => $nameAr]], currentLang());
        if ($vErr) {
            if (getPost('ajax')) {
                header('Content-Type: application/json');
                echo json_encode(['success' => false, 'error' => $vErr]);
                exit;
            }
        }

        $namePair = adminBilingualPair($nameEn, $nameAr);
        $nameEn = $namePair['en'];
        $nameAr = $namePair['ar'];
        $descPair = adminBilingualPair($descEn, $descAr);
        $descEn = $descPair['en'];
        $descAr = $descPair['ar'];

        // Image upload handling
        $imgValue = null;
        if (isset($_FILES['activity_image']) && $_FILES['activity_image']['error'] !== UPLOAD_ERR_NO_FILE) {
            $res = uploadFileOptimized('activity_image', $uploadDir);
            $imgValue = ($res && $res !== 'too_large' && $res !== false) ? (baseUrl() . '/uploads/activities/' . $res) : null;
        }
        if (!$imgValue)
            $imgValue = trim(getPost('activity_image_url')) ?: null;

        if ($nameEn) {
            try {
                if ($editId) {
                    if ($actBi) {
                        $updateFields = ['name_en = ?', 'name_ar = ?', 'city_id = ?', 'description_en = ?', 'description_ar = ?'];
                        $updateParams = [$nameEn, $nameAr, $cityId, $descEn, $descAr];
                    } else {
                        $updateFields = ['name = ?', 'city_id = ?', 'description = ?'];
                        $updateParams = [$nameEn, $cityId, $descEn];
                    }

                    if ($imgValue !== null) {
                        $updateFields[] = 'image_url = ?';
                        $updateParams[] = $imgValue;
                    }

                    if ($actBi) {
                        $updateFields[] = 'category_id = NULL';
                        $updateFields[] = 'season_id = NULL';
                        $updateFields[] = 'icon = NULL';
                    }

                    $updateParams[] = $editId;

                    $stmt = $pdo->prepare('UPDATE activities SET ' . implode(', ', $updateFields) . ' WHERE id = ?');
                    $stmt->execute($updateParams);
                    $msg = t('admin_act_updated');
                } else {
                    if ($actBi) {
                        $stmt = $pdo->prepare('INSERT INTO activities (name_en, name_ar, city_id, description_en, description_ar, image_url, category_id, season_id, icon) VALUES (?, ?, ?, ?, ?, ?, NULL, NULL, NULL)');
                        $stmt->execute([$nameEn, $nameAr, $cityId, $descEn, $descAr, $imgValue]);
                    } else {
                        $stmt = $pdo->prepare('INSERT INTO activities (name, city_id, description, image_url, category_id, season_id, icon) VALUES (?, ?, ?, ?, NULL, NULL, NULL)');
                        $stmt->execute([$nameEn, $cityId, $descEn, $imgValue]);
                    }
                    $msg = t('admin_act_saved');
                }

                if (getPost('ajax')) {
                    header('Content-Type: application/json');
                    echo json_encode(['success' => true, 'message' => $msg]);
                    exit;
                }
            } catch (Throwable $e) {
                if (getPost('ajax')) {
                    header('Content-Type: application/json');
                    echo json_encode(['success' => false, 'error' => 'Database error: ' . $e->getMessage()]);
                    exit;
                }
            }
        } else {
            if (getPost('ajax')) {
                header('Content-Type: application/json');
                echo json_encode(['success' => false, 'error' => t('admin_bi_required_en')]);
                exit;
            }
        }
    }

    if ($action === 'delete_activity') {
        $id = (int) getPost('activity_id');
        try {
            $pdo->prepare("DELETE FROM activities WHERE id=?")->execute([$id]);
            if (getPost('ajax')) {
                header('Content-Type: application/json');
                echo json_encode(['success' => true]);
                exit;
            }
        } catch (Throwable $e) {
            if (getPost('ajax')) {
                header('Content-Type: application/json');
                echo json_encode(['success' => false, 'error' => 'Could not delete activity.']);
                exit;
            }
        }
    }

    redirect(baseUrl() . '/admin/manage-activities.php');
}

require_once __DIR__ . '/../includes/header.php';
?>

<div class="page-banner"
    style="background-image:url('https://images.unsplash.com/photo-1533105079780-92b9be482077?w=1200')">
    <h1><?php echo t('admin_activities_title'); ?></h1>
</div>

<style>
    .mgmt-grid {
        display: grid;
        grid-template-columns: 360px 1fr;
        gap: 28px;
    }

    .panel {
        background: var(--bg-card);
        border-radius: 16px;
        padding: 24px;
        box-shadow: 0 4px 20px rgba(0, 0, 0, .07);
    }

    .panel h3 {
        margin: 0 0 18px;
        font-size: 1rem;
        color: var(--primary-dark);
    }

    .activity-table {
        width: 100%;
        border-collapse: collapse;
        font-size: .88rem;
    }

    .activity-table th {
        background: var(--primary-dark);
        color: #fff;
        padding: 10px 14px;
        text-align: left;
    }

    .activity-table td {
        padding: 10px 14px;
        border-bottom: 1px solid var(--bg-light);
        vertical-align: middle;
    }

    .activity-table tr:hover td {
        background: var(--bg-light);
    }

    .action-btns {
        display: flex;
        gap: 6px;
        flex-wrap: wrap;
    }

    .img-upload-zone {
        border: 2px dashed #d1d5db;
        border-radius: 10px;
        padding: 14px;
        text-align: center;
        cursor: pointer;
        background: #fafafa;
        transition: .2s;
        font-size: .85rem;
    }

    .img-upload-zone:hover {
        border-color: var(--primary);
        background: #f0fdf4;
    }

    .img-preview {
        width: 100%;
        height: 120px;
        object-fit: cover;
        border-radius: 8px;
        margin-top: 8px;
        display: none;
    }

    .row-img {
        width: 60px;
        height: 40px;
        object-fit: cover;
        border-radius: 4px;
    }

    @media(max-width:900px) {
        .mgmt-grid {
            grid-template-columns: 1fr;
        }
    }
</style>

<section class="section">
    <div class="container">
        <a href="<?php echo baseUrl(); ?>/admin/" class="btn btn-outline btn-sm mb-20"><i class="fas fa-arrow-left"></i>
            <?php echo t('admin_back_dashboard'); ?></a>

        <div class="mgmt-grid">

            <!-- LEFT: Add / Edit Form -->
            <div>
                <div class="panel">
                    <h3><i class="fas fa-hiking" style="color:var(--primary)"></i> <span id="formTitle"><?php echo t('admin_act_add'); ?></span></h3>
                    <div id="formAlertContainer"></div>

                    <form id="activityForm" method="POST" enctype="multipart/form-data">
                        <?php echo csrfField(); ?>
                        <input type="hidden" name="action" id="formAction" value="add_activity">
                        <input type="hidden" name="edit_activity_id" id="edit_activity_id" value="">

                        <?php
                        $actRow = [];
                        adminFormBilingualFields('name', 'name', $actRow, 'name', 'text', 4, true, 'name_en', 'name_ar', 'activity_name_en', 'activity_name_ar');
                        ?>

                        <div class="form-group">
                            <label><?php echo t('admin_city_label'); ?></label>
                            <select name="city_id" id="city_dropdown" class="form-control">
                                <option value=""><?php echo t('admin_act_all_cities'); ?></option>
                                <!-- Dynamically loaded -->
                            </select>
                        </div>

                        <div class="form-group">
                            <label>Activity Image</label>
                            <div class="img-upload-zone" onclick="document.getElementById('activityImgInput').click()">
                                <i class="fas fa-image" style="color:var(--primary)"></i> Click to upload or drag & drop
                            </div>
                            <input type="file" id="activityImgInput" name="activity_image"
                                accept="image/jpeg,image/png,image/webp" style="display:none"
                                onchange="previewImg(this)">
                            <img id="activityImgPreview" class="img-preview" src="" alt="Preview">
                            <div style="margin-top:6px;font-size:.78rem;color:#6b7280">— OR paste an image URL —</div>
                            <input type="url" name="activity_image_url" id="activity_image_url" class="form-control"
                                placeholder="https://..." style="margin-top:4px">
                        </div>

                        <?php
                        adminFormBilingualFields('description', 'description', $actRow, 'desc', 'textarea', 3, false, 'description_en', 'description_ar', 'activity_desc_en', 'activity_desc_ar');
                        ?>

                        <div style="display:flex; gap:10px;">
                            <button type="submit" id="submitBtn" class="btn btn-primary btn-block" style="flex:1;"><?php echo t('admin_act_add'); ?></button>
                            <button type="button" id="cancelBtn" class="btn btn-outline btn-block"
                                style="flex:1; display:none; margin-top:0;" onclick="resetForm()">Cancel</button>
                        </div>
                    </form>
                </div>
            </div>

            <!-- RIGHT: Activities Table -->
            <div class="panel">
                <h3><i class="fas fa-list" style="color:var(--primary)"></i> <?php echo t('admin_activities_title'); ?> (<span
                        id="activitiesCount">0</span>)</h3>
                <div class="form-group" style="margin-bottom:12px">
                    <input type="search" id="actSearch" class="form-control" placeholder="<?php echo htmlspecialchars(t('admin_act_search')); ?>">
                </div>
                <div style="overflow-x:auto">
                    <table class="activity-table">
                        <thead>
                            <tr>
                                <th><?php echo t('admin_col_image'); ?></th>
                                <th><?php echo t('admin_act_col_name'); ?></th>
                                <th><?php echo t('admin_city_label'); ?></th>
                                <th><?php echo t('admin_actions'); ?></th>
                            </tr>
                        </thead>
                        <tbody id="tableBody">
                            <!-- Rendered via JS -->
                        </tbody>
                    </table>
                    <div id="emptyState" class="empty-state" style="display:none; text-align:center; padding: 20px;">
                        <i class="fas fa-hiking" style="font-size:2rem; color:#ccc; margin-bottom:10px;"></i>
                        <p style="color:#888;"><?php echo t('admin_act_empty'); ?></p>
                    </div>
                </div>
            </div>

        </div>
    </div>
</section>

<script>
    const ACT_I18N = {
        lang: <?php echo json_encode(currentLang()); ?>,
        add: <?php echo json_encode(t('admin_act_add')); ?>,
        edit: <?php echo json_encode(t('admin_act_edit')); ?>,
        update: <?php echo json_encode(t('admin_act_update_btn')); ?>,
        allCities: <?php echo json_encode(t('admin_act_all_cities')); ?>,
        confirmDel: <?php echo json_encode(t('admin_act_confirm_del')); ?>,
        empty: <?php echo json_encode(t('admin_act_empty')); ?>
    };
    let activitiesData = [];
    let citiesData = [];
    let actSearchQuery = '';

    function localizedText(en, ar) {
        if (ACT_I18N.lang === 'ar') return (ar || en || '');
        return (en || ar || '');
    }

    function escapeHtml(unsafe) {
        if (!unsafe) return '';
        return unsafe.toString().replace(/&/g, "&amp;").replace(/</g, "&lt;").replace(/>/g, "&gt;").replace(/"/g, "&quot;").replace(/'/g, "&#039;");
    }

    function showAlert(msg, type = 'success') {
        const container = document.getElementById('formAlertContainer');
        const color = type === 'success' ? '#2e7d32' : '#c62828';
        const bg = type === 'success' ? '#e8f5e9' : '#ffebee';
        container.innerHTML = `<div style="padding:10px; border-radius:8px; background:${bg}; color:${color}; font-size:0.88rem; margin-bottom:14px; border:1px solid ${color};">${escapeHtml(msg)}</div>`;
        setTimeout(() => container.innerHTML = '', 5000);
    }

    function previewImg(inp) {
        var f = inp.files[0]; if (!f) return;
        if (f.size > 10 * 1024 * 1024) { alert('File too large — max 10 MB'); inp.value = ''; return; }
        var r = new FileReader();
        r.onload = function (e) {
            var p = document.getElementById('activityImgPreview');
            p.src = e.target.result; p.style.display = 'block';
        };
        r.readAsDataURL(f);
    }

    async function fetchActivities() {
        try {
            const res = await fetch('?ajax=fetch_activities');
            const json = await res.json();
            if (json.success) {
                activitiesData = json.activities;
                citiesData = json.cities;
                renderDropdowns();
                renderTable();
            }
        } catch (e) {
            console.error("Failed to load activities", e);
        }
    }

    function renderDropdowns() {
        const select = document.getElementById('city_dropdown');
        // Keep the first default option
        select.innerHTML = '<option value="">' + ACT_I18N.allCities + '</option>';
        citiesData.forEach(city => {
            const option = document.createElement('option');
            option.value = city.id;
            option.textContent = `${city.name} (${city.region_name || 'No Region'})`;
            select.appendChild(option);
        });
    }

    function renderTable() {
        const tbody = document.getElementById('tableBody');
        const countSpan = document.getElementById('activitiesCount');
        const emptyState = document.getElementById('emptyState');

        tbody.innerHTML = '';
        const q = actSearchQuery.toLowerCase().trim();
        const filtered = q ? activitiesData.filter(act => {
            const hay = [
                act.name_en, act.name_ar, act.description_en, act.description_ar,
                act.category_en, act.category_ar, act.city_name
            ].join(' ').toLowerCase();
            return hay.includes(q);
        }) : activitiesData;
        countSpan.textContent = filtered.length;

        if (filtered.length === 0) {
            emptyState.style.display = 'block';
        } else {
            emptyState.style.display = 'none';
            filtered.forEach(act => {
                const tr = document.createElement('tr');

                const imgHtml = act.image_url
                    ? `<img src="${escapeHtml(act.image_url)}" class="row-img" alt="cover">`
                    : `<div style="width:60px;height:40px;background:#eee;border-radius:4px;display:flex;align-items:center;justify-content:center;color:#aaa;font-size:12px">No Img</div>`;

                const descEn = act.description_en || '';
                const descAr = act.description_ar || '';
                const descTxt = localizedText(descEn, descAr);
                const descHtml = descTxt
                    ? `<div style="margin-top:4px;max-width:220px;font-size:.75rem;color:#666;">${escapeHtml(descTxt)}</div>` : '';

                const cityName = act.city_name ? escapeHtml(act.city_name) : '<span style="color:#aaa">' + ACT_I18N.allCities + '</span>';

                tr.innerHTML = `
                <td>${imgHtml}</td>
                <td>
                    <strong>${escapeHtml(localizedText(act.name_en || act.name || '', act.name_ar || ''))}</strong>
                    ${descHtml}
                </td>
                <td>${cityName}</td>
                <td>
                    <div class="action-btns">
                        <button type="button" class="btn btn-sm" style="background:#e3f2fd;color:#1565c0;border:none;cursor:pointer" onclick="editActivity(${act.id})">
                          <i class="fas fa-edit"></i>
                        </button>
                        <button type="button" class="btn btn-sm" style="background:#ffebee;color:#c62828;border:none;cursor:pointer" onclick="deleteActivity(${act.id})">
                          <i class="fas fa-trash"></i>
                        </button>
                    </div>
                </td>
            `;
                tbody.appendChild(tr);
            });
        }
    }

    window.editActivity = function (id) {
        const act = activitiesData.find(a => a.id == id);
        if (!act) return;

        document.getElementById('formTitle').textContent = ACT_I18N.edit;
        document.getElementById('formAction').value = 'edit_activity';
        document.getElementById('edit_activity_id').value = act.id;

        const nameEn = act.name_en || act.name || '';
        const nameAr = act.name_ar || '';
        const descEn = act.description_en || act.description || '';
        const descAr = act.description_ar || '';
        document.getElementById('activity_name_en').value = nameEn;
        document.getElementById('activity_name_ar').value = nameAr;
        document.getElementById('activity_desc_en').value = descEn;
        document.getElementById('activity_desc_ar').value = descAr;
        document.getElementById('city_dropdown').value = act.city_id || '';
        document.getElementById('activity_image_url').value = act.image_url || '';

        if (act.image_url) {
            const p = document.getElementById('activityImgPreview');
            p.src = act.image_url;
            p.style.display = 'block';
        } else {
            document.getElementById('activityImgPreview').style.display = 'none';
        }

        document.getElementById('submitBtn').textContent = ACT_I18N.update;
        document.getElementById('cancelBtn').style.display = 'block';
        document.querySelector('.panel').scrollIntoView({ behavior: 'smooth' });
    };

    window.resetForm = function () {
        document.getElementById('activityForm').reset();
        document.getElementById('formTitle').textContent = ACT_I18N.add;
        document.getElementById('formAction').value = 'add_activity';
        document.getElementById('edit_activity_id').value = '';
        document.getElementById('activityImgPreview').style.display = 'none';

        document.getElementById('submitBtn').textContent = ACT_I18N.add;
        document.getElementById('cancelBtn').style.display = 'none';
        document.getElementById('formAlertContainer').innerHTML = '';
    };

    // Handle Form Submit dynamically
    document.getElementById('activityForm').addEventListener('submit', async function (e) {
        e.preventDefault();
        const formData = new FormData(this);
        formData.append('ajax', '1');

        try {
            const res = await fetch('', { method: 'POST', body: formData });
            const json = await res.json();

            if (json.success) {
                showAlert(json.message || 'Saved successfully.', 'success');
                resetForm();
                fetchActivities();
            } else {
                showAlert(json.error || 'Failed to save.', 'error');
            }
        } catch (err) {
            console.error(err);
            showAlert('Network error occurred.', 'error');
        }
    });

    // Handle Delete dynamically
    window.deleteActivity = async function (id) {
        const act = activitiesData.find(a => a.id == id);
        if (!act) return;
        const dn = ACT_I18N.lang === 'ar' ? (act.name_ar || act.name_en || act.name) : (act.name_en || act.name);
        if (!confirm(ACT_I18N.confirmDel.replace('%s', dn))) return;

        const formData = new FormData();
        formData.append('action', 'delete_activity');
        formData.append('activity_id', id);
        formData.append('ajax', '1');
        formData.append('csrf_token', document.querySelector('input[name="csrf_token"]').value);

        try {
            const res = await fetch('', { method: 'POST', body: formData });
            const json = await res.json();
            if (json.success) {
                fetchActivities();
            } else {
                alert(json.error || 'Cannot delete activity.');
            }
        } catch (err) {
            console.error(err);
        }
    };

    // Init
    document.getElementById('actSearch')?.addEventListener('input', function (e) {
        actSearchQuery = e.target.value;
        renderTable();
    });

    document.addEventListener('DOMContentLoaded', fetchActivities);
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>