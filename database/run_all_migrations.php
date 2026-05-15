<?php
require_once __DIR__ . '/../config/database.php';

$files = [
    'smart_tourism_migration_v3.sql',
    'smart_tourism_migration_v4.sql',
    'smart_tourism_migration_v5.sql',
    'smart_tourism_migration_v6.sql'
];

foreach ($files as $f) {
    echo "Running $f...\n";
    $sqlFile = __DIR__ . '/' . $f;
    if (!file_exists($sqlFile)) {
        echo "File not found: $sqlFile\n";
        continue;
    }
    
    $sql = file_get_contents($sqlFile);
    try {
        $pdo->exec($sql);
        echo "Successfully executed $f\n";
    } catch (PDOException $e) {
        echo "Error in $f:\n" . $e->getMessage() . "\n";
    }
}
echo "Done.\n";
