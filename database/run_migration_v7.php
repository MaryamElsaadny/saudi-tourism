<?php
// ============================================================
// Run Migration V7 — Smart Tourism KSA
// Visit this page in browser once to apply migration_v7.sql
// ============================================================
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../config/database.php';

// Only allow admin/local access
if (!isset($_SERVER['HTTP_HOST']) ||
    (!in_array($_SERVER['REMOTE_ADDR'], ['127.0.0.1','::1']) && !isAdmin())) {
    http_response_code(403);
    die('Access denied. Run from localhost or as admin.');
}

$sqlFile = __DIR__ . '/smart_tourism_migration_v7.sql';
if (!file_exists($sqlFile)) {
    die('Migration file not found: ' . htmlspecialchars($sqlFile));
}

$sql = file_get_contents($sqlFile);

// Split on semicolons (ignore empty statements)
$statements = array_filter(
    array_map('trim', explode(';', $sql)),
    fn($s) => $s !== '' && !preg_match('/^--/', $s)
);

$results  = [];
$errors   = [];
$success  = 0;

foreach ($statements as $stmt) {
    if (trim($stmt) === '') continue;
    try {
        $pdo->exec($stmt);
        $success++;
        $results[] = ['ok', substr(trim($stmt), 0, 100) . '…'];
    } catch (PDOException $e) {
        // Ignore "already exists" type errors (idempotent safety)
        $msg = $e->getMessage();
        if (str_contains($msg, 'Duplicate') || str_contains($msg, 'already exists') || str_contains($msg, 'doesn\'t exist')) {
            $success++;
            $results[] = ['skip', substr(trim($stmt), 0, 80) . '… (already applied)'];
        } else {
            $errors[] = $msg;
            $results[] = ['error', substr(trim($stmt), 0, 80) . '… → ' . $msg];
        }
    }
}

// Post-migration verification
$checks = [];
try {
    $checks['Seasons (expect 5 incl Autumn)'] = $pdo->query("SELECT COUNT(*) FROM seasons")->fetchColumn();
    $checks['Regions (expect 5 full names)']  = $pdo->query("SELECT COUNT(*) FROM regions WHERE name LIKE '% Region'")->fetchColumn();
    $checks['Cities']                         = $pdo->query("SELECT COUNT(*) FROM cities")->fetchColumn();
    $checks['Autumn city-season mappings']    = $pdo->query("SELECT COUNT(*) FROM city_season cs JOIN seasons s ON s.id=cs.season_id WHERE s.name='Autumn'")->fetchColumn();
    $checks['Events with image_url']          = $pdo->query("SELECT COUNT(*) FROM event WHERE image_url IS NOT NULL")->fetchColumn();
    $checks['Activities']                     = $pdo->query("SELECT COUNT(*) FROM activities")->fetchColumn();
    $checks['Activity-City links']            = $pdo->query("SELECT COUNT(*) FROM activity_city")->fetchColumn();
} catch (Throwable $e) {
    $checks['Error'] = $e->getMessage();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Migration V7 — Smart Tourism KSA</title>
<style>
  body{font-family:system-ui,sans-serif;background:#f0fdf4;padding:32px;color:#1e293b;max-width:900px;margin:0 auto}
  h1{color:#1a5c2e;margin-bottom:4px}
  .badge{display:inline-block;padding:3px 12px;border-radius:20px;font-size:.8rem;font-weight:700}
  .ok{background:#dcfce7;color:#166534}.error{background:#fee2e2;color:#991b1b}.skip{background:#fef9c3;color:#854d0e}
  .check-grid{display:grid;grid-template-columns:1fr auto;gap:8px 24px;background:#fff;border-radius:12px;padding:20px;border:1px solid #d1fae5;margin:20px 0}
  .check-label{font-size:.9rem;color:#475569}.check-val{font-weight:700;color:#1a5c2e;text-align:right}
  table{width:100%;border-collapse:collapse;background:#fff;border-radius:12px;overflow:hidden;box-shadow:0 2px 8px rgba(0,0,0,.06)}
  th{background:#1a5c2e;color:#fff;padding:10px 14px;text-align:left;font-size:.82rem}
  td{padding:8px 14px;border-bottom:1px solid #f1f5f9;font-size:.8rem;font-family:monospace}
  tr:last-child td{border-bottom:none}
  .summary{background:#fff;border-radius:12px;padding:20px;border:1px solid #d1fae5;margin:20px 0;display:flex;gap:32px}
  .stat{text-align:center}.stat-n{font-size:2rem;font-weight:800;color:#1a5c2e}.stat-l{font-size:.8rem;color:#64748b;margin-top:2px}
  .btn{display:inline-block;background:#1a5c2e;color:#fff;padding:10px 24px;border-radius:8px;text-decoration:none;font-weight:700;margin-top:12px}
</style>
</head>
<body>
<h1>🌿 Smart Tourism KSA — Migration V7</h1>
<p style="color:#64748b">Applied: <code><?= htmlspecialchars($sqlFile) ?></code></p>

<div class="summary">
  <div class="stat"><div class="stat-n"><?= $success ?></div><div class="stat-l">Statements OK</div></div>
  <div class="stat"><div class="stat-n" style="color:<?= count($errors) ? '#dc2626':'#1a5c2e' ?>"><?= count($errors) ?></div><div class="stat-l">Errors</div></div>
</div>

<h2>📊 Post-Migration Verification</h2>
<div class="check-grid">
<?php foreach ($checks as $label => $val): ?>
  <div class="check-label"><?= htmlspecialchars($label) ?></div>
  <div class="check-val"><?= htmlspecialchars((string)$val) ?></div>
<?php endforeach; ?>
</div>

<h2>📋 Statement Log</h2>
<table>
<thead><tr><th>Status</th><th>Statement</th></tr></thead>
<tbody>
<?php foreach ($results as [$status, $text]): ?>
<tr>
  <td><span class="badge <?= $status ?>"><?= strtoupper($status) ?></span></td>
  <td><?= htmlspecialchars($text) ?></td>
</tr>
<?php endforeach; ?>
</tbody>
</table>

<p style="margin-top:24px">
  <a class="btn" href="<?= baseUrl() ?>/tourist/trip-wizard.php">🧭 Test Trip Wizard</a>
  &nbsp;
  <a class="btn" href="<?= baseUrl() ?>/api/events.php" style="background:#2e7d4f">📅 Test Events API</a>
  &nbsp;
  <a class="btn" href="<?= baseUrl() ?>/api/search.php?q=AlUla" style="background:#2e7d4f">🔍 Test Search API</a>
</p>
</body>
</html>
