<?php
// ============================================================
// Run Migration V6 — Smart Tourism KSA
// Access: http://localhost/saudi-tourism/database/run_migration_v6.php
// ============================================================
require_once __DIR__ . '/../config/database.php';

$sqlFile = __DIR__ . '/smart_tourism_migration_v6.sql';
$sql     = file_get_contents($sqlFile);

// Split on semicolons (skip empty)
$statements = array_filter(
    array_map('trim', explode(';', $sql)),
    fn($s) => $s !== '' && !preg_match('/^--/', $s)
);

$errors  = [];
$success = 0;

foreach ($statements as $stmt) {
    if (trim($stmt) === '') continue;
    try {
        $pdo->exec($stmt);
        $success++;
    } catch (PDOException $e) {
        // Duplicate key / already exists warnings are OK
        if (strpos($e->getMessage(), 'Duplicate') !== false ||
            strpos($e->getMessage(), 'already exists') !== false) {
            $success++;
        } else {
            $errors[] = ['sql' => substr($stmt, 0, 120), 'err' => $e->getMessage()];
        }
    }
}
?><!DOCTYPE html>
<html lang="en">
<head><meta charset="UTF-8"><title>Migration V6</title>
<style>
  body { font-family: sans-serif; max-width: 900px; margin: 40px auto; padding: 0 20px; }
  .ok  { background: #e8f5e9; border-left: 4px solid #43a047; padding: 12px 16px; border-radius: 6px; margin-bottom: 16px; }
  .err { background: #ffebee; border-left: 4px solid #e53935; padding: 12px 16px; border-radius: 6px; margin-bottom: 10px; font-size: .85rem; }
  pre  { background: #f5f5f5; padding: 8px 12px; border-radius: 4px; overflow-x: auto; font-size: .78rem; }
  a    { display: inline-block; margin-top: 20px; background: #1b5e20; color: #fff; padding: 10px 22px; border-radius: 8px; text-decoration: none; }
</style>
</head>
<body>
<h1>🗄️ Smart Tourism KSA — Migration V6</h1>
<?php if (empty($errors)): ?>
<div class="ok">
  <strong>✅ Migration completed successfully!</strong><br>
  <?= $success ?> statements executed without errors.
</div>
<?php else: ?>
<div class="ok">✅ <?= $success ?> statements OK &nbsp;|&nbsp; ⚠️ <?= count($errors) ?> warnings</div>
<?php foreach ($errors as $e): ?>
<div class="err">
  <strong>⚠️ Statement:</strong><br>
  <pre><?= htmlspecialchars($e['sql']) ?></pre>
  <strong>Error:</strong> <?= htmlspecialchars($e['err']) ?>
</div>
<?php endforeach; ?>
<?php endif; ?>
<a href="/saudi-tourism/admin/">← Go to Admin Dashboard</a>
</body></html>
