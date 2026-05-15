<?php
require_once __DIR__ . '/../config/database.php';

// Map city names to their correct region_id
// Regions: 6=Central, 7=Western, 8=Eastern, 9=Southern, 10=Northern
$cityRegions = [
    'Jeddah'  => 7,   // Western Region
    'Makkah'  => 7,   // Western Region
    'Medina'  => 7,   // Western Region
    'Umluj'   => 7,   // Western Region (Red Sea coast)
    'Al Ahsa' => 8,   // Eastern Region
    'Abha'    => 9,   // Southern Region
];

$stmt = $pdo->prepare("UPDATE cities SET region_id = ? WHERE name = ? AND (region_id IS NULL OR region_id = 0)");

foreach ($cityRegions as $name => $regionId) {
    $stmt->execute([$regionId, $name]);
    echo "{$name} -> region_id={$regionId} (rows affected: {$stmt->rowCount()})\n";
}

echo "\n=== CITIES AFTER REGION FIX ===\n";
$rows = $pdo->query("SELECT c.id, c.name, c.region_id, COALESCE(r.name,'(no region)') AS region
                     FROM cities c LEFT JOIN regions r ON r.id = c.region_id ORDER BY c.id")->fetchAll(PDO::FETCH_ASSOC);
foreach ($rows as $r) {
    echo "  id={$r['id']} {$r['name']} -> {$r['region']}\n";
}
