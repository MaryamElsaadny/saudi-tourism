<?php
require_once __DIR__ . '/../config/database.php';

$tables = ['tourist', 'tourguide', 'cities', 'place', 'event', 'activities', 'trips'];

foreach ($tables as $t) {
    echo "=== $t ===\n";
    $stmt = $pdo->query("DESCRIBE `$t`");
    $cols = $stmt->fetchAll(PDO::FETCH_ASSOC);
    foreach ($cols as $c) {
        echo "{$c['Field']} ({$c['Type']})\n";
    }
    echo "\n";
}
