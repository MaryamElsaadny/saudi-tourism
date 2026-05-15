<?php
// ============================================================
// Run Migration V7 PATCH — Smart Tourism KSA
// Applies all V7 data safely, handles IF NOT EXISTS via PHP
// ============================================================
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../config/database.php';

if (!isset($_SERVER['HTTP_HOST']) ||
    (!in_array($_SERVER['REMOTE_ADDR'], ['127.0.0.1','::1']) && !isAdmin())) {
    http_response_code(403); die('Access denied.');
}

$sqlFile = __DIR__ . '/smart_tourism_migration_v7_patch.sql';
$sql = file_get_contents($sqlFile);

$statements = array_filter(array_map('trim', explode(';', $sql)),
    fn($s) => $s !== '' && substr(ltrim($s),0,2) !== '--');

$results = []; $errors = 0; $ok = 0;

foreach ($statements as $stmt) {
    if (trim($stmt) === '') continue;
    try {
        $pdo->exec($stmt);
        $ok++;
        $results[] = ['ok', substr(trim($stmt),0,100).'…'];
    } catch (PDOException $e) {
        $msg = $e->getMessage();
        if (stripos($msg,'Duplicate')!==false || stripos($msg,'already exists')!==false ||
            stripos($msg,"doesn't exist")!==false || stripos($msg,'Multiple')!==false) {
            $ok++;
            $results[] = ['skip', substr(trim($stmt),0,80).'… (already applied)'];
        } else {
            $errors++;
            $results[] = ['error', substr(trim($stmt),0,80).'… → '.$msg];
        }
    }
}

// Verification
$checks = [];
try {
    $checks['Seasons (expect 5)']             = $pdo->query("SELECT COUNT(*) FROM seasons")->fetchColumn();
    $checks['Autumn season exists']           = $pdo->query("SELECT COUNT(*) FROM seasons WHERE name='Autumn'")->fetchColumn() ? 'YES ✅' : 'NO ❌';
    $checks['Regions (expect 5 full names)']  = $pdo->query("SELECT GROUP_CONCAT(name ORDER BY name SEPARATOR ', ') FROM regions")->fetchColumn();
    $checks['Autumn city-season mappings']    = $pdo->query("SELECT COUNT(*) FROM city_season cs JOIN seasons s ON s.id=cs.season_id WHERE s.name='Autumn'")->fetchColumn();
    $checks['Events with image_url']          = $pdo->query("SELECT COUNT(*) FROM event WHERE image_url IS NOT NULL AND image_url != ''")->fetchColumn();
    $checks['Featured events']                = $pdo->query("SELECT COUNT(*) FROM event WHERE featured=1")->fetchColumn();
    $checks['Activities total']               = $pdo->query("SELECT COUNT(*) FROM activities")->fetchColumn();
    $checks['Activity-city links']            = $pdo->query("SELECT COUNT(*) FROM activity_city")->fetchColumn();
    $checks['Cities with lat/lng']            = $pdo->query("SELECT COUNT(*) FROM cities WHERE latitude IS NOT NULL")->fetchColumn();
} catch (Throwable $e) { $checks['Error'] = $e->getMessage(); }
?>
<!DOCTYPE html>
<html lang="en"><head><meta charset="UTF-8"><title>Migration V7 Patch</title>
<style>
body{font-family:system-ui,sans-serif;background:#f0fdf4;padding:32px;color:#1e293b;max-width:900px;margin:0 auto}
h1{color:#1a5c2e}.badge{display:inline-block;padding:3px 12px;border-radius:20px;font-size:.8rem;font-weight:700}
.ok{background:#dcfce7;color:#166534}.error{background:#fee2e2;color:#991b1b}.skip{background:#fef9c3;color:#854d0e}
.check-grid{display:grid;grid-template-columns:1fr auto;gap:8px 24px;background:#fff;border-radius:12px;padding:20px;border:1px solid #d1fae5;margin:20px 0}
.check-label{font-size:.9rem;color:#475569}.check-val{font-weight:700;color:#1a5c2e;text-align:right}
table{width:100%;border-collapse:collapse;background:#fff;border-radius:12px;overflow:hidden;box-shadow:0 2px 8px rgba(0,0,0,.06)}
th{background:#1a5c2e;color:#fff;padding:10px 14px;text-align:left;font-size:.82rem}
td{padding:8px 14px;border-bottom:1px solid #f1f5f9;font-size:.78rem;font-family:monospace}
.summary{background:#fff;border-radius:12px;padding:20px;border:1px solid #d1fae5;margin:20px 0;display:flex;gap:32px}
.stat{text-align:center}.stat-n{font-size:2rem;font-weight:800;color:#1a5c2e}.stat-l{font-size:.8rem;color:#64748b}
.btn{display:inline-block;background:#1a5c2e;color:#fff;padding:10px 24px;border-radius:8px;text-decoration:none;font-weight:700;margin-top:12px;margin-right:8px}
</style></head><body>
<h1>🌿 V7 Patch Migration Complete</h1>
<div class="summary">
  <div class="stat"><div class="stat-n"><?=$ok?></div><div class="stat-l">OK</div></div>
  <div class="stat"><div class="stat-n" style="color:<?=($errors ? '#dc2626' : '#1a5c2e')?>"><?=$errors?></div><div class="stat-l">Errors</div></div>
</div>
<h2>📊 Verification</h2>
<div class="check-grid">
<?php foreach($checks as $k=>$v): ?>
<div class="check-label"><?=htmlspecialchars($k)?></div>
<div class="check-val"><?=htmlspecialchars((string)$v)?></div>
<?php endforeach; ?>
</div>
<h2>📋 Log</h2>
<table><thead><tr><th>Status</th><th>Statement</th></tr></thead><tbody>
<?php foreach($results as [$s,$t]): ?>
<tr><td><span class="badge <?=$s?>"><?=strtoupper($s)?></span></td><td><?=htmlspecialchars($t)?></td></tr>
<?php endforeach; ?>
</tbody></table>
<p style="margin-top:24px">
  <a class="btn" href="<?=baseUrl()?>/tourist/trip-wizard.php">🧭 Test Trip Wizard</a>
  <a class="btn" href="<?=baseUrl()?>/api/events.php" style="background:#2e7d4f">📅 Events API</a>
  <a class="btn" href="<?=baseUrl()?>/api/search.php?q=AlUla" style="background:#1d4ed8">🔍 Search API</a>
</p>
</body></html>
