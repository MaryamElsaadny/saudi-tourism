<?php
require 'config/database.php';
$stmt = $pdo->query("SELECT id, name, region_id FROM cities ORDER BY name");
$cities = $stmt->fetchAll(PDO::FETCH_ASSOC);

$names = [];
foreach ($cities as $c) {
    $normalized = strtolower(preg_replace('/[\s\-]+/', '', $c['name']));
    if (!isset($names[$normalized])) {
        $names[$normalized] = [];
    }
    $names[$normalized][] = $c;
}

echo "Duplicates found:\n";
foreach ($names as $norm => $list) {
    if (count($list) > 1) {
        echo "Normalized: $norm\n";
        foreach ($list as $c) {
            echo "  ID: {$c['id']}, Name: {$c['name']}, Region: {$c['region_id']}\n";
        }
    }
}
