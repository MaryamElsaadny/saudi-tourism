<?php
require_once __DIR__ . '/../config/database.php';

echo "=== PLACES BY CITY ===\n";
$rows = $pdo->query("SELECT c.id AS city_id, c.name AS city, COUNT(p.placeID) AS places_count
                     FROM cities c
                     LEFT JOIN place p ON p.city_id = c.id AND (p.is_deleted IS NULL OR p.is_deleted=0)
                     GROUP BY c.id, c.name ORDER BY places_count DESC")->fetchAll(PDO::FETCH_ASSOC);
print_r($rows);

echo "\n=== EVENTS BY CITY ===\n";
$rows = $pdo->query("SELECT c.id AS city_id, c.name AS city, COUNT(e.eventID) AS event_count
                     FROM cities c
                     LEFT JOIN event e ON e.city_id = c.id AND (e.is_deleted IS NULL OR e.is_deleted=0)
                     GROUP BY c.id, c.name ORDER BY event_count DESC")->fetchAll(PDO::FETCH_ASSOC);
print_r($rows);

echo "\n=== ACTIVITIES BY CITY ===\n";
$rows = $pdo->query("SELECT c.id AS city_id, c.name AS city, COUNT(a.id) AS act_count
                     FROM cities c
                     LEFT JOIN activities a ON a.city_id = c.id
                     GROUP BY c.id, c.name ORDER BY act_count DESC")->fetchAll(PDO::FETCH_ASSOC);
print_r($rows);

echo "\n=== AIRPORTS BY CITY ===\n";
$rows = $pdo->query("SELECT c.name AS city, a.name AS airport, a.iata_code
                     FROM airports a
                     JOIN cities c ON c.id = a.city_id")->fetchAll(PDO::FETCH_ASSOC);
print_r($rows);

echo "\n=== SPECIAL SEASON CITIES (id=4) ===\n";
$rows = $pdo->query("SELECT c.id, c.name, cs.season_id FROM cities c
                     JOIN city_season cs ON cs.city_id = c.id
                     WHERE cs.season_id = 4")->fetchAll(PDO::FETCH_ASSOC);
print_r($rows);

echo "\n=== TRIPS NOT MATCHING ANY ACTIVE CITY_SEASON ===\n";
$rows = $pdo->query("SELECT t.id, t.title, t.city_id, t.location, t.status_moderation, t.end_date 
                     FROM trips t 
                     LEFT JOIN city_season cs ON cs.city_id = t.city_id
                     WHERE cs.city_id IS NULL
                     LIMIT 10")->fetchAll(PDO::FETCH_ASSOC);
print_r($rows);
