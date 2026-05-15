<?php
require 'config/database.php';
$stmt = $pdo->query("SELECT id, name, region_id FROM cities WHERE name LIKE '%Al%Ula%'");
print_r($stmt->fetchAll(PDO::FETCH_ASSOC));
