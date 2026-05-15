<?php
require_once __DIR__ . '/../config/database.php';

echo "=== SEASONS TABLE ===\n";
$rows = $pdo->query("SELECT * FROM seasons ORDER BY id")->fetchAll(PDO::FETCH_ASSOC);
print_r($rows);

echo "\n=== CITY_SEASON MAPPINGS ===\n";
$rows = $pdo->query("SELECT cs.city_id, c.name AS city, cs.season_id, s.name AS season 
                     FROM city_season cs 
                     JOIN cities c ON c.id = cs.city_id 
                     JOIN seasons s ON s.id = cs.season_id
                     ORDER BY s.name, c.name")->fetchAll(PDO::FETCH_ASSOC);
print_r($rows);

echo "\n=== CITIES COUNT PER SEASON ===\n";
$rows = $pdo->query("SELECT s.name AS season, COUNT(cs.city_id) AS city_count
                     FROM seasons s
                     LEFT JOIN city_season cs ON cs.season_id = s.id
                     GROUP BY s.id, s.name
                     ORDER BY s.id")->fetchAll(PDO::FETCH_ASSOC);
print_r($rows);

echo "\n=== TRIPS WITH SEASON/CITY ===\n";
$rows = $pdo->query("SELECT id, title, city_id, location, status, status_moderation, start_date, end_date FROM trips LIMIT 10")->fetchAll(PDO::FETCH_ASSOC);
print_r($rows);

echo "\n=== TRIPS TABLE HAS season_id COLUMN? ===\n";
$cols = $pdo->query("SHOW COLUMNS FROM trips")->fetchAll(PDO::FETCH_COLUMN);
print_r($cols);
