<?php
require_once __DIR__ . '/../config/database.php';

$seasons = $pdo->query("SELECT id, name FROM seasons ORDER BY id")->fetchAll(PDO::FETCH_ASSOC);

foreach ($seasons as $s) {
    $stmt = $pdo->prepare("
        SELECT c.name, COALESCE(r.name,'?') AS region
        FROM   cities c
        LEFT JOIN regions r ON r.id = c.region_id
        JOIN   city_season cs ON cs.city_id = c.id
        WHERE  cs.season_id = ?
          AND  (c.is_deleted IS NULL OR c.is_deleted = 0)
        ORDER  BY r.name, c.name
    ");
    $stmt->execute([$s['id']]);
    $cities = $stmt->fetchAll(PDO::FETCH_ASSOC);
    echo "{$s['name']} (" . count($cities) . " cities): " . implode(', ', array_column($cities, 'name')) . "\n";
}
