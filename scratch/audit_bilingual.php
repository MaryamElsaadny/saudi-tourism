<?php
// =============================================
// Audit: show ONLY columns ending in _en or _ar
// across all tables — to know what we have
// =============================================
require __DIR__ . '/../config/database.php';

$tables = $pdo->query("SHOW TABLES")->fetchAll(PDO::FETCH_COLUMN);
sort($tables);

foreach ($tables as $table) {
    $cols = $pdo->query("SHOW COLUMNS FROM `$table`")->fetchAll(PDO::FETCH_ASSOC);
    $bilingual = array_filter($cols, fn($c) =>
        preg_match('/_en$|_ar$/', $c['Field'])
    );
    if (empty($bilingual)) continue;
    echo "\n=== $table ===\n";
    foreach ($bilingual as $c) {
        echo "  {$c['Field']}  ({$c['Type']})\n";
    }
}
