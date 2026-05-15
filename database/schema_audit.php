<?php
require __DIR__ . '/../config/database.php';
echo "<pre>";
echo "=== place columns ===\n";
foreach($pdo->query('SHOW COLUMNS FROM place')->fetchAll(PDO::FETCH_ASSOC) as $c)
    echo $c['Field'].' ('.$c['Type'].') NULL='.$c['Null']."\n";
echo "\n=== event columns ===\n";
foreach($pdo->query('SHOW COLUMNS FROM event')->fetchAll(PDO::FETCH_ASSOC) as $c)
    echo $c['Field'].' ('.$c['Type'].') NULL='.$c['Null']."\n";
echo "\n=== place city_id sample ===\n";
$rows = $pdo->query("SELECT placeID, placeTitle, placeLocation, city_id FROM place LIMIT 10")->fetchAll(PDO::FETCH_ASSOC);
foreach($rows as $r) echo json_encode($r)."\n";
echo "\n=== event city_id sample ===\n";
$rows = $pdo->query("SELECT eventID, eventTitle, eventLocation, city_id FROM event LIMIT 10")->fetchAll(PDO::FETCH_ASSOC);
foreach($rows as $r) echo json_encode($r)."\n";
echo "</pre>";
