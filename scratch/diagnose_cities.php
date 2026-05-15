<?php
require_once __DIR__ . '/../config/database.php';

echo "=== CITIES WITH THEIR REGION_ID ===\n";
$rows = $pdo->query("SELECT id, name, region_id FROM cities ORDER BY id")->fetchAll(PDO::FETCH_ASSOC);
foreach ($rows as $r) echo "  id={$r['id']} {$r['name']} region_id={$r['region_id']}\n";

echo "\n=== REGIONS TABLE ===\n";
$rows = $pdo->query("SELECT id, name FROM regions ORDER BY id")->fetchAll(PDO::FETCH_ASSOC);
foreach ($rows as $r) echo "  id={$r['id']} {$r['name']}\n";

echo "\n=== CITIES THAT PASS INNER JOIN regions (the bug) ===\n";
$rows = $pdo->query("SELECT c.id, c.name, r.name AS region FROM cities c JOIN regions r ON r.id = c.region_id")->fetchAll(PDO::FETCH_ASSOC);
foreach ($rows as $r) echo "  {$r['name']} => {$r['region']}\n";

echo "\n=== CITIES FILTERED OUT BY INNER JOIN (lost cities) ===\n";
$rows = $pdo->query("SELECT c.id, c.name, c.region_id FROM cities c LEFT JOIN regions r ON r.id = c.region_id WHERE r.id IS NULL")->fetchAll(PDO::FETCH_ASSOC);
foreach ($rows as $r) echo "  EXCLUDED: {$r['name']} (region_id={$r['region_id']})\n";

echo "\n=== SUMMER CITIES WITH INNER JOIN (current broken query) ===\n";
$rows = $pdo->query("
    SELECT c.id, c.name, r.name AS region
    FROM cities c
    JOIN regions r ON r.id = c.region_id
    JOIN city_season cs ON cs.city_id = c.id
    JOIN seasons s ON s.id = cs.season_id
    WHERE s.name = 'Summer'
    ORDER BY r.name, c.name
")->fetchAll(PDO::FETCH_ASSOC);
echo "  Count: " . count($rows) . "\n";
foreach ($rows as $r) echo "  {$r['name']} ({$r['region']})\n";

echo "\n=== SUMMER CITIES WITH LEFT JOIN (fixed query) ===\n";
$rows = $pdo->query("
    SELECT c.id, c.name, COALESCE(r.name,'') AS region
    FROM cities c
    LEFT JOIN regions r ON r.id = c.region_id
    JOIN city_season cs ON cs.city_id = c.id
    JOIN seasons s ON s.id = cs.season_id
    WHERE s.name = 'Summer'
    ORDER BY c.name
")->fetchAll(PDO::FETCH_ASSOC);
echo "  Count: " . count($rows) . "\n";
foreach ($rows as $r) echo "  {$r['name']} ({$r['region']})\n";
