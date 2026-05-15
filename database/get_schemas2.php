<?php
require_once __DIR__ . '/../config/database.php';

$tables = ['bookingtrip', 'trip_items', 'categories', 'seasons'];

foreach ($tables as $t) {
    echo "=== $t ===\n";
    try {
        $stmt = $pdo->query("DESCRIBE `$t`");
        $cols = $stmt->fetchAll(PDO::FETCH_ASSOC);
        foreach ($cols as $c) {
            echo "{$c['Field']} ({$c['Type']})\n";
        }
    } catch(Throwable $e) { echo $e->getMessage(); }
    echo "\n";
}
