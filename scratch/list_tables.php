<?php
require __DIR__ . '/../config/database.php';
foreach (['place','grouptrip','event','activities','cities','categories','photo'] as $tbl) {
    echo "\n=== $tbl ===\n";
    try {
        $cols = $pdo->query("SHOW COLUMNS FROM `$tbl`")->fetchAll(PDO::FETCH_ASSOC);
        foreach ($cols as $c) echo "  {$c['Field']}  ({$c['Type']})\n";
    } catch (Exception $e) { echo "  [NOT FOUND: {$e->getMessage()}]\n"; }
}
