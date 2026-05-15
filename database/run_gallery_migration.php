<?php
require 'd:/xampp/htdocs/saudi-tourism/config/database.php';
$ops = [];

// Add category column to photo table
try {
    $pdo->exec("ALTER TABLE photo ADD COLUMN category VARCHAR(50) DEFAULT 'general' AFTER photoDesc");
    $ops[] = "photo.category: ADDED";
} catch(PDOException $e) { $ops[] = "photo.category: ".$e->getMessage(); }

// Add location column
try {
    $pdo->exec("ALTER TABLE photo ADD COLUMN location VARCHAR(200) DEFAULT NULL AFTER category");
    $ops[] = "photo.location: ADDED";
} catch(PDOException $e) { $ops[] = "photo.location: ".$e->getMessage(); }

// Add trip_id column (links to grouptrip)
try {
    $pdo->exec("ALTER TABLE photo ADD COLUMN trip_id INT DEFAULT NULL AFTER location");
    $ops[] = "photo.trip_id: ADDED";
} catch(PDOException $e) { $ops[] = "photo.trip_id: ".$e->getMessage(); }

// Add title column
try {
    $pdo->exec("ALTER TABLE photo ADD COLUMN title VARCHAR(200) DEFAULT NULL AFTER photoFile");
    $ops[] = "photo.title: ADDED";
} catch(PDOException $e) { $ops[] = "photo.title: ".$e->getMessage(); }

foreach($ops as $op) echo $op."\n";
echo "DONE\n";
