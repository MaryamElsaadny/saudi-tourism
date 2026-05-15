<?php
require 'config/database.php';
$stmt = $pdo->prepare('SELECT eventID, eventTitle, eventLocation, city_id FROM event WHERE eventTitle LIKE "%Tantora%"');
$stmt->execute();
print_r($stmt->fetchAll(PDO::FETCH_ASSOC));
