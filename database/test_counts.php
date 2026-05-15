<?php
require 'config/database.php';
$stmt = $pdo->query('
    SELECT c.name, COUNT(p.placeID) as places, COUNT(DISTINCT e.eventID) as events
    FROM cities c
    LEFT JOIN place p ON p.city_id = c.id
    LEFT JOIN event e ON e.city_id = c.id
    WHERE c.id = 21
');
print_r($stmt->fetchAll(PDO::FETCH_ASSOC));
