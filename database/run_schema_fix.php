<?php
// Quick fix: adds missing columns needed by new APIs
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../config/database.php';

$fixes = [];

// 1. Add is_deleted to tables
foreach (['cities','event','place','trips','activities'] as $t) {
    $cols = $pdo->query("SHOW COLUMNS FROM `$t` LIKE 'is_deleted'")->fetchAll();
    if (empty($cols)) {
        $pdo->exec("ALTER TABLE `$t` ADD COLUMN `is_deleted` TINYINT(1) DEFAULT 0");
        $fixes[] = "Added is_deleted to $t";
    }
}

// 2. Add image_url to event
$cols = $pdo->query("SHOW COLUMNS FROM `event` LIKE 'image_url'")->fetchAll();
if (empty($cols)) {
    $pdo->exec("ALTER TABLE `event` ADD COLUMN `image_url` VARCHAR(500) NULL");
    $fixes[] = "Added image_url to event";
}

// 3. Add featured to event
$cols = $pdo->query("SHOW COLUMNS FROM `event` LIKE 'featured'")->fetchAll();
if (empty($cols)) {
    $pdo->exec("ALTER TABLE `event` ADD COLUMN `featured` TINYINT(1) DEFAULT 0");
    $fixes[] = "Added featured to event";
}

// 4. Add Autumn season
$exists = $pdo->query("SELECT COUNT(*) FROM seasons WHERE name='Autumn'")->fetchColumn();
if (!$exists) {
    $pdo->exec("INSERT INTO seasons (name, description, icon) VALUES ('Autumn','Mild temperatures and golden landscapes.','🍂')");
    $fixes[] = "Added Autumn season";
}

// 5. Ensure full-name regions and re-point cities
foreach ([
    'Central'  => 'Central Region',
    'Western'  => 'Western Region',
    'Eastern'  => 'Eastern Region',
    'Southern' => 'Southern Region',
    'Northern' => 'Northern Region',
] as $short => $full) {
    $pdo->exec("INSERT IGNORE INTO regions (name) VALUES ('$full')");
    $shortId = $pdo->query("SELECT id FROM regions WHERE name='$short' LIMIT 1")->fetchColumn();
    $fullId  = $pdo->query("SELECT id FROM regions WHERE name='$full' LIMIT 1")->fetchColumn();
    if ($shortId && $fullId) {
        $n = $pdo->exec("UPDATE cities SET region_id=$fullId WHERE region_id=$shortId");
        if ($n > 0) {
            $fixes[] = "Moved $n cities from region '$short' to '$full'";
            $pdo->exec("DELETE FROM regions WHERE id=$shortId");
        }
    }
}

// 6. Seed Autumn city mappings
$autumnId = $pdo->query("SELECT id FROM seasons WHERE name='Autumn' LIMIT 1")->fetchColumn();
foreach (['Taif','Abha','AlUla','Riyadh','Tabuk','Baha','Qassim','Jeddah'] as $city) {
    $cid = $pdo->query("SELECT id FROM cities WHERE name='$city' LIMIT 1")->fetchColumn();
    if ($cid && $autumnId) {
        $pdo->exec("INSERT IGNORE INTO city_season (city_id, season_id) VALUES ($cid, $autumnId)");
    }
}
$fixes[] = "Seeded Autumn city-season mappings";

// 7. Update event images
$updates = [
    'Riyadh Season'  => 'https://images.unsplash.com/photo-1540575467063-178a50c2df87?w=800&q=80',
    'Jeddah Season'  => 'https://images.unsplash.com/photo-1514525253161-7a46d19cd819?w=800&q=80',
    'Tantora'        => 'https://images.unsplash.com/photo-1578662996442-48f60103fc96?w=800&q=80',
    'Asir Season'    => 'https://images.unsplash.com/photo-1469474968028-56623f02e42e?w=800&q=80',
    'Formula'        => 'https://images.unsplash.com/photo-1568605117036-5fe5e7bab0b7?w=800&q=80',
    'Dakar'          => 'https://images.unsplash.com/photo-1503376780353-7e6692767b70?w=800&q=80',
];
foreach ($updates as $kw => $img) {
    $st = $pdo->prepare("UPDATE event SET image_url=?, featured=1 WHERE eventTitle LIKE ?");
    $st->execute([$img, "%$kw%"]);
}
$fixes[] = "Updated event images for " . count($updates) . " event types";

// 8. Seed new events (Autumn + special)
$newEvents = [
    ['Ramadan Nights','Riyadh','Experience Ramadan — spiritual nights and Iftar gatherings.','2026-02-28','2026-03-29','Free','Sunset – 3:00 AM','Riyadh','Special','https://images.unsplash.com/photo-1584551246679-0daf3d275d0f?w=800&q=80'],
    ['Taif Rose Festival','Taif','Celebrate the Ward Taifi rose harvest with farm tours.','2026-03-15','2026-04-15','Free','7:00 AM – 6:00 PM','Taif','Spring','https://images.unsplash.com/photo-1490750967868-88df5691cc77?w=800&q=80'],
    ['Eid Al-Fitr Celebrations','Jeddah','Joyful Eid gatherings and fireworks.','2026-03-30','2026-04-05','Free','All Day','Jeddah','Special','https://images.unsplash.com/photo-1610832958506-aa56368176cf?w=800&q=80'],
    ['AlUla Autumn Heritage Trail','AlUla','Guided sunset treks through Nabataean tombs.','2025-10-01','2025-11-30','75 SR','4:00 PM – 8:00 PM','AlUla','Autumn','https://images.unsplash.com/photo-1578662996442-48f60103fc96?w=800&q=80'],
    ['Abha Mountain Festival','Abha','Annual highland festival — folk dance and artisan markets.','2025-11-01','2025-11-30','Free','10:00 AM – 11:00 PM','Abha','Autumn','https://images.unsplash.com/photo-1469474968028-56623f02e42e?w=800&q=80'],
];
foreach ($newEvents as [$title,$loc,$desc,$start,$end,$price,$hours,$cityN,$seasonN,$img]) {
    $exists = $pdo->query("SELECT COUNT(*) FROM event WHERE eventTitle='" . addslashes($title) . "'")->fetchColumn();
    if (!$exists) {
        $cid = $pdo->query("SELECT id FROM cities WHERE name='" . addslashes($cityN) . "' LIMIT 1")->fetchColumn();
        $sid = $pdo->query("SELECT id FROM seasons WHERE name='" . addslashes($seasonN) . "' LIMIT 1")->fetchColumn();
        $st  = $pdo->prepare("INSERT INTO event (eventTitle,eventLocation,eventDesc,startDate,endDate,ticketPrice,openingHours,city_id,season_id,image_url,featured) VALUES (?,?,?,?,?,?,?,?,?,?,1)");
        $st->execute([$title,$loc,$desc,$start,$end,$price,$hours,$cid,$sid,$img]);
        $fixes[] = "Seeded event: $title";
    }
}

// 9. Add extra activities
$activities = ['Desert Safari'=>'🐪','Rock Climbing'=>'🧗','Snorkeling'=>'🤿','Bird Watching'=>'🦅','Heritage Tour'=>'🏛️','Stargazing'=>'🔭','Water Sports'=>'🚣','Photography Tour'=>'📸','Food Tour'=>'🍽️','Camel Riding'=>'🐫'];
foreach ($activities as $name => $icon) {
    $pdo->exec("INSERT IGNORE INTO activities (name, icon) VALUES ('" . addslashes($name) . "', '$icon')");
}
$fixes[] = "Seeded " . count($activities) . " additional activities";

echo "<pre>" . implode("\n", $fixes) . "\n\nDone! All fixes applied.</pre>";
echo '<p><a href="/saudi-tourism/tourist/trip-wizard.php">→ Test Trip Wizard</a></p>';
echo '<p><a href="/saudi-tourism/api/events.php">→ Test Events API</a></p>';
echo '<p><a href="/saudi-tourism/api/search.php?q=AlUla">→ Test Search API</a></p>';
