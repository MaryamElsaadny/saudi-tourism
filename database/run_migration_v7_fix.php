<?php
// ============================================================
// Fix V7 DB — adds Autumn season, image_url to event,
// normalizes regions to full names, and seeds Autumn mappings
// ============================================================
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../config/database.php';

if (!in_array($_SERVER['REMOTE_ADDR'], ['127.0.0.1','::1'])) {
    http_response_code(403); die('Localhost only.');
}

$log = [];

function run($pdo, $sql, &$log, $label) {
    try {
        $pdo->exec($sql);
        $log[] = ['ok', $label];
        return true;
    } catch (PDOException $e) {
        $msg = $e->getMessage();
        if (stripos($msg,'Duplicate')!==false || stripos($msg,'already exists')!==false) {
            $log[] = ['skip', $label.' (already exists)'];
            return true;
        }
        $log[] = ['error', $label.' → '.$msg];
        return false;
    }
}

// 1. Add image_url to event if missing
$cols = $pdo->query("SHOW COLUMNS FROM event LIKE 'image_url'")->fetchAll();
if (empty($cols)) {
    run($pdo, "ALTER TABLE event ADD COLUMN image_url VARCHAR(500) NULL", $log, 'ADD image_url to event');
} else {
    $log[] = ['skip', 'image_url already exists on event'];
}

// 2. Add featured to event if missing
$cols2 = $pdo->query("SHOW COLUMNS FROM event LIKE 'featured'")->fetchAll();
if (empty($cols2)) {
    run($pdo, "ALTER TABLE event ADD COLUMN featured TINYINT(1) DEFAULT 0", $log, 'ADD featured to event');
} else {
    $log[] = ['skip', 'featured already exists on event'];
}

// 3. Add Autumn season
$autumnExists = $pdo->query("SELECT COUNT(*) FROM seasons WHERE name='Autumn'")->fetchColumn();
if (!$autumnExists) {
    run($pdo, "INSERT INTO seasons (name, description, icon) VALUES ('Autumn','Mild temperatures and golden landscapes — perfect for heritage and mountain exploration.','🍂')", $log, 'INSERT Autumn season');
} else {
    $log[] = ['skip', 'Autumn season already exists'];
}

// 4. Ensure full-name regions exist
foreach (['Central Region','Western Region','Eastern Region','Southern Region','Northern Region'] as $rn) {
    run($pdo, "INSERT IGNORE INTO regions (name) VALUES ('".addslashes($rn)."')", $log, "ENSURE region: $rn");
}

// 5. Re-point cities to full-name regions
$regionMap = [
    'Central'  => 'Central Region',
    'Western'  => 'Western Region',
    'Eastern'  => 'Eastern Region',
    'Southern' => 'Southern Region',
    'Northern' => 'Northern Region',
];
foreach ($regionMap as $short => $full) {
    $shortRow = $pdo->query("SELECT id FROM regions WHERE name='$short' LIMIT 1")->fetch();
    $fullRow  = $pdo->query("SELECT id FROM regions WHERE name='$full' LIMIT 1")->fetch();
    if ($shortRow && $fullRow) {
        $shortId = $shortRow['id'];
        $fullId  = $fullRow['id'];
        $count = $pdo->query("SELECT COUNT(*) FROM cities WHERE region_id=$shortId")->fetchColumn();
        if ($count > 0) {
            run($pdo, "UPDATE cities SET region_id=$fullId WHERE region_id=$shortId", $log, "Re-point cities: $short → $full ($count cities)");
        }
        // Delete short-name region only if no cities left
        $remaining = $pdo->query("SELECT COUNT(*) FROM cities WHERE region_id=$shortId")->fetchColumn();
        if ($remaining == 0) {
            run($pdo, "DELETE FROM regions WHERE id=$shortId", $log, "DELETE short region: $short");
        }
    }
}

// 6. Autumn city-season mappings
$autumnId = $pdo->query("SELECT id FROM seasons WHERE name='Autumn' LIMIT 1")->fetchColumn();
if ($autumnId) {
    $cities = ['Taif','Abha','AlUla','Riyadh','Tabuk','Baha','Qassim','Jeddah'];
    foreach ($cities as $city) {
        $cityRow = $pdo->query("SELECT id FROM cities WHERE name='".addslashes($city)."' LIMIT 1")->fetch();
        if ($cityRow) {
            run($pdo, "INSERT IGNORE INTO city_season (city_id, season_id) VALUES ({$cityRow['id']}, $autumnId)", $log, "Autumn mapping: $city");
        }
    }
}

// 7. Update event image URLs now that column exists
$imageUpdates = [
    ['Riyadh Season',        'https://images.unsplash.com/photo-1540575467063-178a50c2df87?w=800&q=80'],
    ['Jeddah Season',        'https://images.unsplash.com/photo-1514525253161-7a46d19cd819?w=800&q=80'],
    ['Tantora',              'https://images.unsplash.com/photo-1578662996442-48f60103fc96?w=800&q=80'],
    ['Asir Season',          'https://images.unsplash.com/photo-1469474968028-56623f02e42e?w=800&q=80'],
    ['Formula',              'https://images.unsplash.com/photo-1568605117036-5fe5e7bab0b7?w=800&q=80'],
    ['Dakar',                'https://images.unsplash.com/photo-1503376780353-7e6692767b70?w=800&q=80'],
];
foreach ($imageUpdates as [$keyword, $imgUrl]) {
    $stmt = $pdo->prepare("UPDATE event SET image_url=?, featured=1 WHERE eventTitle LIKE ?");
    $stmt->execute([$imgUrl, "%$keyword%"]);
    $log[] = ['ok', "Updated image_url for events matching: $keyword ({$stmt->rowCount()} rows)"];
}

// 8. Seed new events
$newEvents = [
    ['Ramadan Nights','Riyadh','Experience the magic of Ramadan — spiritual nights and Iftar gatherings.','2026-02-28','2026-03-29','Free','Sunset – 3:00 AM','Riyadh','Special','https://images.unsplash.com/photo-1584551246679-0daf3d275d0f?w=800&q=80'],
    ['Taif Rose Festival','Taif','Celebrate the Ward Taifi rose harvest — farm tours and local crafts.','2026-03-15','2026-04-15','Free','7:00 AM – 6:00 PM','Taif','Spring','https://images.unsplash.com/photo-1490750967868-88df5691cc77?w=800&q=80'],
    ['Eid Al-Fitr Celebrations','Jeddah','Joyful Eid gatherings, fireworks and family activities.','2026-03-30','2026-04-05','Free','All Day','Jeddah','Special','https://images.unsplash.com/photo-1610832958506-aa56368176cf?w=800&q=80'],
    ['AlUla Autumn Heritage Trail','AlUla','Guided sunset treks through Nabataean tombs under autumn skies.','2025-10-01','2025-11-30','75 SR','4:00 PM – 8:00 PM','AlUla','Autumn','https://images.unsplash.com/photo-1578662996442-48f60103fc96?w=800&q=80'],
    ['Abha Mountain Festival','Abha','Annual highland festival — folk dance, zip-lines, artisan markets.','2025-11-01','2025-11-30','Free','10:00 AM – 11:00 PM','Abha','Autumn','https://images.unsplash.com/photo-1469474968028-56623f02e42e?w=800&q=80'],
];
foreach ($newEvents as [$title,$loc,$desc,$start,$end,$price,$hours,$cityName,$seasonName,$img]) {
    $exists = $pdo->query("SELECT COUNT(*) FROM event WHERE eventTitle='".addslashes($title)."'")->fetchColumn();
    if (!$exists) {
        $cityId   = $pdo->query("SELECT id FROM cities WHERE name='".addslashes($cityName)."' LIMIT 1")->fetchColumn();
        $seasonId = $pdo->query("SELECT id FROM seasons WHERE name='".addslashes($seasonName)."' LIMIT 1")->fetchColumn();
        $stmt = $pdo->prepare("INSERT INTO event (eventTitle,eventLocation,eventDesc,startDate,endDate,ticketPrice,openingHours,city_id,season_id,image_url,featured) VALUES (?,?,?,?,?,?,?,?,?,?,1)");
        $stmt->execute([$title,$loc,$desc,$start,$end,$price,$hours,$cityId,$seasonId,$img]);
        $log[] = ['ok', "INSERT new event: $title"];
    } else {
        $log[] = ['skip', "Event already exists: $title"];
    }
}

// 9. Verification
$checks = [
    'Seasons (expect 5)'        => $pdo->query("SELECT COUNT(*) FROM seasons")->fetchColumn(),
    'Autumn season'             => ($pdo->query("SELECT COUNT(*) FROM seasons WHERE name='Autumn'")->fetchColumn() ? 'YES ✅' : 'NO ❌'),
    'Regions'                   => $pdo->query("SELECT GROUP_CONCAT(name ORDER BY name SEPARATOR ' | ') FROM regions")->fetchColumn(),
    'Autumn city mappings'      => $pdo->query("SELECT COUNT(*) FROM city_season cs JOIN seasons s ON s.id=cs.season_id WHERE s.name='Autumn'")->fetchColumn(),
    'Events with image_url'     => $pdo->query("SELECT COUNT(*) FROM event WHERE image_url IS NOT NULL AND image_url!=''")->fetchColumn(),
    'Featured events'           => $pdo->query("SELECT COUNT(*) FROM event WHERE featured=1")->fetchColumn(),
    'Cities total'              => $pdo->query("SELECT COUNT(*) FROM cities")->fetchColumn(),
    'Cities with coordinates'   => $pdo->query("SELECT COUNT(*) FROM cities WHERE latitude IS NOT NULL")->fetchColumn(),
    'Activity-city links'       => $pdo->query("SELECT COUNT(*) FROM activity_city")->fetchColumn(),
];

$okCount  = count(array_filter($log, fn($r)=>$r[0]==='ok'));
$errCount = count(array_filter($log, fn($r)=>$r[0]==='error'));
?>
<!DOCTYPE html><html lang="en"><head><meta charset="UTF-8"><title>V7 Fix Applied</title>
<style>body{font-family:system-ui,sans-serif;background:#f0fdf4;padding:32px;color:#1e293b;max-width:900px;margin:0 auto}h1{color:#1a5c2e}.badge{display:inline-block;padding:3px 12px;border-radius:20px;font-size:.8rem;font-weight:700}.ok{background:#dcfce7;color:#166534}.error{background:#fee2e2;color:#991b1b}.skip{background:#fef9c3;color:#854d0e}.check-grid{display:grid;grid-template-columns:1fr auto;gap:8px 24px;background:#fff;border-radius:12px;padding:20px;border:1px solid #d1fae5;margin:20px 0}.check-val{font-weight:700;color:#1a5c2e;text-align:right}.summary{background:#fff;border-radius:12px;padding:20px;border:1px solid #d1fae5;margin:20px 0;display:flex;gap:32px}.stat{text-align:center}.stat-n{font-size:2rem;font-weight:800;color:#1a5c2e}.stat-l{font-size:.8rem;color:#64748b}table{width:100%;border-collapse:collapse;background:#fff;border-radius:12px;overflow:hidden;box-shadow:0 2px 8px rgba(0,0,0,.06)}th{background:#1a5c2e;color:#fff;padding:10px 14px;text-align:left;font-size:.82rem}td{padding:8px 14px;border-bottom:1px solid #f1f5f9;font-size:.78rem;font-family:monospace}.btn{display:inline-block;background:#1a5c2e;color:#fff;padding:10px 24px;border-radius:8px;text-decoration:none;font-weight:700;margin:4px}</style>
</head><body>
<h1>🌿 Smart Tourism — V7 Fix Applied</h1>
<div class="summary">
  <div class="stat"><div class="stat-n"><?=$okCount?></div><div class="stat-l">OK/Skip</div></div>
  <div class="stat"><div class="stat-n" style="color:<?=($errCount?'#dc2626':'#1a5c2e')?>"><?=$errCount?></div><div class="stat-l">Errors</div></div>
</div>
<h2>📊 Verification</h2>
<div class="check-grid">
<?php foreach($checks as $k=>$v): ?><div><?=htmlspecialchars($k)?></div><div class="check-val"><?=htmlspecialchars((string)$v)?></div><?php endforeach; ?>
</div>
<h2>📋 Log</h2>
<table><thead><tr><th>Status</th><th>Action</th></tr></thead><tbody>
<?php foreach($log as [$s,$t]): ?>
<tr><td><span class="badge <?=$s?>"><?=strtoupper($s)?></span></td><td><?=htmlspecialchars($t)?></td></tr>
<?php endforeach; ?>
</tbody></table>
<p style="margin-top:24px">
  <a class="btn" href="<?=baseUrl()?>/tourist/trip-wizard.php">🧭 Trip Wizard</a>
  <a class="btn" href="<?=baseUrl()?>/api/events.php" style="background:#2e7d4f">📅 Events API</a>
  <a class="btn" href="<?=baseUrl()?>/api/search.php?q=Jeddah" style="background:#1d4ed8">🔍 Search API</a>
</p>
</body></html>
