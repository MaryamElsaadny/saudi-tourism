<?php
require 'config/database.php';

$badId = 15; // AlUla (region 0)
$goodId = 21; // Al-Ula (region 9)

echo "Merging City ID $badId into City ID $goodId...\n";

// 1. Update place
$pdo->prepare("UPDATE place SET city_id = ? WHERE city_id = ?")->execute([$goodId, $badId]);
echo "Places updated.\n";

// 2. Update event
$pdo->prepare("UPDATE event SET city_id = ? WHERE city_id = ?")->execute([$goodId, $badId]);
echo "Events updated.\n";

// 3. Update activities
try {
    $pdo->prepare("UPDATE activities SET city_id = ? WHERE city_id = ?")->execute([$goodId, $badId]);
    echo "Activities updated.\n";
} catch (Exception $e) { echo "Activities skip: " . $e->getMessage() . "\n"; }
try {
    $pdo->prepare("UPDATE activity_city SET city_id = ? WHERE city_id = ?")->execute([$goodId, $badId]);
    echo "Activity_City updated.\n";
} catch (Exception $e) { echo "Activity_City skip: " . $e->getMessage() . "\n"; }

// 4. Update airports
try {
    $pdo->prepare("UPDATE airports SET city_id = ? WHERE city_id = ?")->execute([$goodId, $badId]);
    echo "Airports updated.\n";
} catch (Exception $e) { echo "Airports skip: " . $e->getMessage() . "\n"; }

// 5. Update trips
try {
    $pdo->prepare("UPDATE trips SET city_id = ? WHERE city_id = ?")->execute([$goodId, $badId]);
    echo "Trips updated.\n";
} catch (Exception $e) { echo "Trips skip: " . $e->getMessage() . "\n"; }

// 6. Update city_season (INSERT IGNORE then DELETE)
try {
    $seasons = $pdo->prepare("SELECT season_id FROM city_season WHERE city_id = ?");
    $seasons->execute([$badId]);
    $seasonIds = $seasons->fetchAll(PDO::FETCH_COLUMN);
    foreach ($seasonIds as $sid) {
        $pdo->prepare("INSERT IGNORE INTO city_season (city_id, season_id) VALUES (?, ?)")->execute([$goodId, $sid]);
    }
    $pdo->prepare("DELETE FROM city_season WHERE city_id = ?")->execute([$badId]);
    echo "City_Season updated.\n";
} catch (Exception $e) { echo "City_Season skip: " . $e->getMessage() . "\n"; }

// 7. Delete bad city
$pdo->prepare("DELETE FROM cities WHERE id = ?")->execute([$badId]);
echo "Bad city deleted.\n";

echo "Merge complete.\n";
