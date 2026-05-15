<?php
require_once __DIR__ . '/../config/database.php';

echo "=== SPECIAL SEASON (id=4) - CITY_SEASON ENTRIES ===\n";
$rows = $pdo->query("SELECT cs.city_id, c.name FROM city_season cs JOIN cities c ON c.id = cs.city_id WHERE cs.season_id = 4")->fetchAll(PDO::FETCH_ASSOC);
print_r($rows);

echo "\n=== ALL CITIES IN DATABASE ===\n";
$rows = $pdo->query("SELECT id, name, region_id FROM cities ORDER BY id")->fetchAll(PDO::FETCH_ASSOC);
print_r($rows);

echo "\n=== CITY_SEASON FULL LISTING (city->season) ===\n";
$rows = $pdo->query("SELECT c.name AS city, s.name AS season, cs.city_id, cs.season_id FROM city_season cs JOIN cities c ON c.id=cs.city_id JOIN seasons s ON s.id=cs.season_id ORDER BY c.name, s.name")->fetchAll(PDO::FETCH_ASSOC);
print_r($rows);

echo "\n=== CITIES WITH NO SEASON MAPPING ===\n";
$rows = $pdo->query("SELECT c.id, c.name FROM cities c WHERE c.id NOT IN (SELECT DISTINCT city_id FROM city_season)")->fetchAll(PDO::FETCH_ASSOC);
print_r($rows);
