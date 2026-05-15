<?php
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/translations.php';
requireRole('admin');
$pageTitle = t('admin_manage_airports');

$hasAirportNameEn = pdo_has_column($pdo, 'airports', 'airport_name_en');
$hasNameEn        = pdo_has_column($pdo, 'airports', 'name_en');

if (!$hasNameEn && !$hasAirportNameEn && pdo_has_column($pdo, 'airports', 'name')) {
    foreach (['airport_name_en', 'airport_name_ar'] as $__ac) {
        if (!pdo_has_column($pdo, 'airports', $__ac)) {
            try {
                $pdo->exec('ALTER TABLE airports ADD COLUMN `' . $__ac . '` VARCHAR(200) NULL');
            } catch (Throwable $e) {
            }
        }
    }
    try {
        $pdo->exec("UPDATE airports SET airport_name_en = COALESCE(NULLIF(TRIM(airport_name_en), ''), name), airport_name_ar = COALESCE(NULLIF(TRIM(airport_name_ar), ''), name) WHERE airport_name_en IS NULL OR TRIM(airport_name_en) = '' OR airport_name_ar IS NULL OR TRIM(airport_name_ar) = ''");
    } catch (Throwable $e) {
    }
    $hasAirportNameEn = pdo_has_column($pdo, 'airports', 'airport_name_en');
}

// ─── Fetch via AJAX ──────────────────────────────────────────────
if (isset($_GET['ajax']) && $_GET['ajax'] === 'fetch_airports') {
    header('Content-Type: application/json');
    $cBi = pdo_has_column($pdo, 'cities', 'name_en');
    $wc  = pdo_has_column($pdo, 'cities', 'is_deleted') ? ' WHERE (c.is_deleted IS NULL OR c.is_deleted = 0) ' : '';
    if ($cBi) {
        $cities = $pdo->query('SELECT c.id, c.name_en, c.name_ar FROM cities c' . $wc . ' ORDER BY c.name_en ASC')->fetchAll(PDO::FETCH_ASSOC);
    } else {
        $cities = $pdo->query('SELECT c.id, c.name AS name_en, c.name AS name_ar FROM cities c ORDER BY c.name ASC')->fetchAll(PDO::FETCH_ASSOC);
    }
    foreach ($cities as &$cc) {
        $cc['name'] = translateField($cc, 'name');
    }
    unset($cc);

    if ($hasNameEn) {
        $aSel   = 'a.id, a.iata_code, a.city_id, a.name_en AS airport_name_en, a.name_ar AS airport_name_ar';
        $aOrder = 'a.name_en';
    } elseif ($hasAirportNameEn) {
        $aSel   = 'a.id, a.iata_code, a.city_id, a.airport_name_en, a.airport_name_ar';
        if (pdo_has_column($pdo, 'airports', 'name')) {
            $aSel .= ', a.name';
        }
        $aOrder = "COALESCE(NULLIF(TRIM(a.airport_name_en), ''), a.id)";
    } else {
        $aSel   = 'a.id, a.iata_code, a.city_id, a.name AS airport_name_en, a.name AS airport_name_ar';
        $aOrder = 'a.name';
    }

    if ($cBi) {
        $airports = $pdo->query("
            SELECT {$aSel}, c.name_en AS c_ne, c.name_ar AS c_na
            FROM airports a
            LEFT JOIN cities c ON c.id = a.city_id
            ORDER BY {$aOrder} ASC
        ")->fetchAll(PDO::FETCH_ASSOC);
    } else {
        $airports = $pdo->query("
            SELECT {$aSel}, c.name AS c_ne, c.name AS c_na
            FROM airports a
            LEFT JOIN cities c ON c.id = a.city_id
            ORDER BY {$aOrder} ASC
        ")->fetchAll(PDO::FETCH_ASSOC);
    }
    foreach ($airports as &$ap) {
        $ap['display_name'] = translateField(['name_en' => $ap['airport_name_en'] ?? '', 'name_ar' => $ap['airport_name_ar'] ?? ''], 'name')
            ?: (string) ($ap['name'] ?? '');
        $ap['city_name'] = translateField(['name_en' => $ap['c_ne'] ?? '', 'name_ar' => $ap['c_na'] ?? ''], 'name');
    }
    unset($ap);

    echo json_encode(['success' => true, 'cities' => $cities, 'airports' => $airports]);
    exit;
}

// ─── POST Actions ────────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && verifyCSRF()) {
    $action = getPost('action');
    if ($action === 'add') {
        $cityId = (int) getPost('city_id');
        $nameEn = trim(getPost('airport_name_en'));
        $nameAr = trim(getPost('airport_name_ar'));
        $iata   = strtoupper(trim(getPost('iata_code')));
        if ($cityId && $nameEn) {
            try {
                $nameAr = $nameAr !== '' ? $nameAr : $nameEn;
                if ($hasNameEn) {
                    $pdo->prepare('INSERT INTO airports (city_id, name_en, name_ar, iata_code) VALUES (?,?,?,?)')->execute([$cityId, $nameEn, $nameAr, $iata ?: null]);
                } elseif ($hasAirportNameEn) {
                    if (pdo_has_column($pdo, 'airports', 'name')) {
                        $pdo->prepare('INSERT INTO airports (city_id, airport_name_en, airport_name_ar, name, iata_code) VALUES (?,?,?,?,?)')->execute([$cityId, $nameEn, $nameAr, $nameEn, $iata ?: null]);
                    } else {
                        $pdo->prepare('INSERT INTO airports (city_id, airport_name_en, airport_name_ar, iata_code) VALUES (?,?,?,?)')->execute([$cityId, $nameEn, $nameAr, $iata ?: null]);
                    }
                } elseif (pdo_has_column($pdo, 'airports', 'name')) {
                    $pdo->prepare('INSERT INTO airports (city_id, name, iata_code) VALUES (?,?,?)')->execute([$cityId, $nameEn, $iata ?: null]);
                } else {
                    throw new RuntimeException('Airports table schema not supported.');
                }
                $msg = 'Airport added.';
                if (getPost('ajax')) {
                    header('Content-Type: application/json');
                    echo json_encode(['success' => true, 'message' => $msg]);
                    exit;
                }
                setFlash('success', $msg);
            } catch (Throwable $e) {
                if (getPost('ajax')) {
                    header('Content-Type: application/json');
                    echo json_encode(['success' => false, 'error' => 'Error: ' . $e->getMessage()]);
                    exit;
                }
                setFlash('error', 'Error: ' . $e->getMessage());
            }
        } else {
            if (getPost('ajax')) {
                header('Content-Type: application/json');
                echo json_encode(['success' => false, 'error' => 'City and Name are required.']);
                exit;
            }
        }
    }
    if ($action === 'delete') {
        try {
            $pdo->prepare("DELETE FROM airports WHERE id=?")->execute([(int)getPost('airport_id')]);
            if (getPost('ajax')) {
                header('Content-Type: application/json');
                echo json_encode(['success' => true, 'message' => 'Airport deleted.']);
                exit;
            }
            setFlash('success', 'Airport deleted.');
        } catch (Throwable $e) {
            if (getPost('ajax')) {
                header('Content-Type: application/json');
                echo json_encode(['success' => false, 'error' => 'Error: ' . $e->getMessage()]);
                exit;
            }
        }
    }
    redirect(baseUrl() . '/admin/manage-airports.php');
}

require_once __DIR__ . '/../includes/header.php';
?>
<div class="page-banner" style="background-image:url('https://images.unsplash.com/photo-1436491865332-7a61a109cc05?w=1200')">
    <h1><?php echo t('admin_manage_airports'); ?></h1>
</div>
<section class="section"><div class="container">
<a href="<?php echo baseUrl();?>/admin/index.php" class="btn btn-outline btn-sm mb-20"><i class="fas fa-arrow-left"></i> <?php echo t('admin_back_dashboard'); ?></a>

<div style="display:grid;grid-template-columns:320px 1fr;gap:28px">
  
  <!-- Add Form -->
  <div style="background:var(--bg-card);border-radius:16px;padding:24px;box-shadow:0 4px 20px rgba(0,0,0,.07)">
    <h3 style="margin:0 0 18px;color:var(--primary-dark)"><i class="fas fa-plane-arrival" style="color:var(--primary)"></i> <?php echo t('admin_airport_add_title'); ?></h3>
    <div id="formAlertContainer"></div>
    <form id="airportForm" method="POST">
      <?php echo csrfField();?>
      <input type="hidden" name="action" value="add">
      <div class="form-group"><label><?php echo t('admin_airport_city'); ?> *</label>
        <select name="city_id" id="city_dropdown" class="form-control" required>
          <option value=""><?php echo t('admin_airport_select_city'); ?></option>
          <!-- Dynamically populated via JS -->
        </select>
      </div>
      <div class="form-group"><label><?php echo t('admin_airport_name_en'); ?> *</label>
        <input type="text" name="airport_name_en" class="form-control" placeholder="<?php echo htmlspecialchars(t('admin_airport_ph_en')); ?>" required>
      </div>
      <div class="form-group"><label><?php echo t('admin_airport_name_ar'); ?></label>
        <input type="text" name="airport_name_ar" class="form-control" dir="rtl" placeholder="<?php echo htmlspecialchars(t('admin_airport_ph_ar')); ?>">
      </div>
      <div class="form-group"><label><?php echo t('admin_airport_iata'); ?></label>
        <input type="text" name="iata_code" class="form-control" placeholder="<?php echo htmlspecialchars(t('admin_airport_ph_iata')); ?>" maxlength="4" style="text-transform:uppercase">
      </div>
      <button type="submit" class="btn btn-primary btn-block"><i class="fas fa-plus"></i> <?php echo t('admin_airport_submit'); ?></button>
    </form>
  </div>

  <!-- Table -->
  <div style="background:var(--bg-card);border-radius:16px;padding:24px;box-shadow:0 4px 20px rgba(0,0,0,.07)">
    <h3 style="margin:0 0 18px;color:var(--primary-dark)"><i class="fas fa-plane" style="color:var(--primary)"></i> <?php echo t('admin_airport_list_title'); ?> (<span id="airportsCount">0</span>)</h3>
    <div id="emptyState" class="empty-state" style="display:none;"><i class="fas fa-plane"></i><p><?php echo t('admin_airport_empty'); ?></p></div>
    
    <div style="overflow-x:auto" id="tableWrapper">
      <table style="width:100%;border-collapse:collapse;font-size:.88rem">
        <thead>
          <tr style="background:var(--primary-dark);color:#fff">
            <th style="padding:10px 14px; text-align:left;"><?php echo t('admin_airport_col_iata'); ?></th>
            <th style="padding:10px 14px; text-align:left;"><?php echo t('admin_airport_col_name'); ?></th>
            <th style="padding:10px 14px; text-align:left;"><?php echo t('admin_airport_col_city'); ?></th>
            <th style="padding:10px 14px; text-align:left;"><?php echo t('admin_airport_col_action'); ?></th>
          </tr>
        </thead>
        <tbody id="airportsTableBody">
          <!-- Dynamically populated via JS -->
        </tbody>
      </table>
    </div>
  </div>

</div>
</div></section>

<script>
let airportsData = [];
let citiesData = [];

function escapeHtml(unsafe) {
    if (!unsafe) return '';
    return unsafe.toString().replace(/&/g, "&amp;").replace(/</g, "&lt;").replace(/>/g, "&gt;").replace(/"/g, "&quot;").replace(/'/g, "&#039;");
}

function showAlert(msg, type='success') {
    const container = document.getElementById('formAlertContainer');
    const color = type === 'success' ? '#2e7d32' : '#c62828';
    const bg = type === 'success' ? '#e8f5e9' : '#ffebee';
    container.innerHTML = `<div style="padding:10px; border-radius:8px; background:${bg}; color:${color}; font-size:0.88rem; margin-bottom:14px; border:1px solid ${color};">${escapeHtml(msg)}</div>`;
    setTimeout(() => container.innerHTML='', 5000);
}

async function fetchData() {
    try {
        const res = await fetch('?ajax=fetch_airports');
        const json = await res.json();
        if (json.success) {
            citiesData = json.cities;
            airportsData = json.airports;
            renderCitiesDropdown();
            renderAirportsTable();
        }
    } catch (e) {
        console.error("Failed to fetch data:", e);
    }
}

function renderCitiesDropdown() {
    const select = document.getElementById('city_dropdown');
    const currentVal = select.value; // preserve selection if any
    select.innerHTML = '<option value="">' + <?php echo json_encode(t('admin_airport_select_city'), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT); ?> + '</option>';
    
    citiesData.forEach(c => {
        const opt = document.createElement('option');
        opt.value = c.id;
        opt.textContent = c.name || '';
        select.appendChild(opt);
    });
    
    // restore selected value if it still exists
    if (currentVal && citiesData.some(c => c.id == currentVal)) {
        select.value = currentVal;
    }
}

function renderAirportsTable() {
    const tbody = document.getElementById('airportsTableBody');
    const countSpan = document.getElementById('airportsCount');
    const emptyState = document.getElementById('emptyState');
    const tableWrapper = document.getElementById('tableWrapper');
    
    tbody.innerHTML = '';
    countSpan.textContent = airportsData.length;
    
    if (airportsData.length === 0) {
        emptyState.style.display = 'block';
        tableWrapper.style.display = 'none';
    } else {
        emptyState.style.display = 'none';
        tableWrapper.style.display = 'block';
        
        airportsData.forEach(ap => {
            const tr = document.createElement('tr');
            tr.style.borderBottom = '1px solid var(--bg-light)';
            
            const iata = ap.iata_code ? `<span style="background:var(--primary-dark);color:#fff;padding:2px 10px;border-radius:6px;font-family:monospace;font-weight:700">${escapeHtml(ap.iata_code)}</span>` : '<span style="background:var(--primary-dark);color:#fff;padding:2px 10px;border-radius:6px;font-family:monospace;font-weight:700">—</span>';
            
            tr.innerHTML = `
                <td style="padding:10px 14px">${iata}</td>
                <td style="padding:10px 14px">${escapeHtml(ap.display_name || ap.name || '')}</td>
                <td style="padding:10px 14px">${escapeHtml(ap.city_name || '—')}</td>
                <td style="padding:10px 14px">
                    <button type="button" onclick="deleteAirport(${ap.id})" style="background:#ffebee;color:#c62828;border:none;cursor:pointer;padding:6px 10px;border-radius:6px">
                        <i class="fas fa-trash"></i>
                    </button>
                </td>
            `;
            tbody.appendChild(tr);
        });
    }
}

document.getElementById('airportForm').addEventListener('submit', async function(e) {
    e.preventDefault();
    const formData = new FormData(this);
    formData.append('ajax', '1');
    
    try {
        const res = await fetch('', { method: 'POST', body: formData });
        const json = await res.json();
        
        if (json.success) {
            showAlert(json.message || 'Airport added successfully.', 'success');
            this.reset();
            fetchData(); // dynamically refresh list and dropdown
        } else {
            showAlert(json.error || 'Failed to add airport.', 'error');
        }
    } catch (err) {
        console.error(err);
        showAlert('Network error occurred.', 'error');
    }
});

window.deleteAirport = async function(id) {
    const ap = airportsData.find(a => a.id == id);
    if (!ap) return;
    if (!confirm('Delete airport ' + (ap.display_name || ap.name || '') + '?')) return;
    
    const formData = new FormData();
    formData.append('action', 'delete');
    formData.append('airport_id', id);
    formData.append('ajax', '1');
    formData.append('csrf_token', document.querySelector('input[name="csrf_token"]').value);
    
    try {
        const res = await fetch('', { method: 'POST', body: formData });
        const json = await res.json();
        if (json.success) {
            fetchData();
        } else {
            alert(json.error || 'Cannot delete airport.');
        }
    } catch (err) {
        console.error(err);
    }
};

// Initial Fetch
document.addEventListener('DOMContentLoaded', fetchData);
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
