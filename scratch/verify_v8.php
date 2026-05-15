<?php
require_once __DIR__ . '/../config/database.php';
echo "=== CITIES COUNT PER SEASON (after migration) ===\n";
$rows = $pdo->query("SELECT s.name AS season, COUNT(DISTINCT cs.city_id) AS city_count,
                     GROUP_CONCAT(c.name ORDER BY c.name SEPARATOR ', ') AS cities
                     FROM seasons s
                     LEFT JOIN city_season cs ON cs.season_id = s.id
                     LEFT JOIN cities c ON c.id = cs.city_id
                     GROUP BY s.id, s.name ORDER BY s.id")->fetchAll(PDO::FETCH_ASSOC);
foreach ($rows as $r) {
    echo "  {$r['season']}: {$r['city_count']} cities — {$r['cities']}\n";
}

echo "\n=== HOTELS PER CITY ===\n";
$rows = $pdo->query("SELECT c.name, COUNT(h.id) AS hotel_count FROM cities c LEFT JOIN hotels h ON h.city_id = c.id GROUP BY c.id, c.name ORDER BY hotel_count DESC")->fetchAll(PDO::FETCH_ASSOC);
foreach ($rows as $r) echo "  {$r['name']}: {$r['hotel_count']}\n";

echo "\n=== RESTAURANTS PER CITY ===\n";
$rows = $pdo->query("SELECT c.name, COUNT(r.id) AS rest_count FROM cities c LEFT JOIN restaurants r ON r.city_id = c.id GROUP BY c.id, c.name ORDER BY rest_count DESC")->fetchAll(PDO::FETCH_ASSOC);
foreach ($rows as $r) echo "  {$r['name']}: {$r['rest_count']}\n";

echo "\n=== TRIPS WITH season_id ===\n";
$rows = $pdo->query("SELECT id, title, city_id, season_id FROM trips ORDER BY id")->fetchAll(PDO::FETCH_ASSOC);
foreach ($rows as $r) echo "  Trip#{$r['id']} city={$r['city_id']} season={$r['season_id']} — {$r['title']}\n";

echo "\n=== CITY_DETAILS API TEST (Makkah, season Special) ===\n";
$stmt = $pdo->prepare("SELECT COUNT(*) FROM hotels WHERE city_id = 4");
$stmt->execute();
echo "  Hotels for Makkah: " . $stmt->fetchColumn() . "\n";
$stmt = $pdo->prepare("SELECT COUNT(*) FROM restaurants WHERE city_id = 4");
$stmt->execute();
echo "  Restaurants for Makkah: " . $stmt->fetchColumn() . "\n";
