<?php
// ============================================================
// Backfill Relational Fix — city_id for places & events
// Run once at: /saudi-tourism/database/backfill_city_id.php
// ============================================================
require __DIR__ . '/../config/database.php';

header('Content-Type: text/plain; charset=utf-8');
echo "=== Backfill city_id for places & events ===\n\n";

// ── Build name-to-id map for cities ─────────────────────────
// Also handles common name variants (Al-Ula = AlUla, etc.)
$cityRows = $pdo->query("SELECT id, name FROM cities")->fetchAll(PDO::FETCH_ASSOC);
$cityMap  = [];
foreach ($cityRows as $c) {
    $key = strtolower(trim($c['name']));
    $cityMap[$key] = (int)$c['id'];
    // Also map without spaces/dashes for fuzzy match
    $fuzzy = preg_replace('/[\s\-]+/', '', $key);
    $cityMap[$fuzzy] = (int)$c['id'];
}

// Extra aliases
$aliases = [
    'al-ula'  => 'alula',
    'al ula'  => 'alula',
    'madinah' => 'madinah',
    'medina'  => 'madinah',
    'mecca'   => 'makkah',
    'al baha' => 'baha',
    'albaha'  => 'baha',
    'khobar'  => 'khobar',
    'al-khobar' => 'khobar',
    'dammam'  => 'dammam',
];
foreach ($aliases as $alias => $canonical) {
    if (isset($cityMap[$canonical]) && !isset($cityMap[$alias])) {
        $cityMap[$alias] = $cityMap[$canonical];
    }
}

function resolveCityId(string $location, array $cityMap): ?int {
    $key   = strtolower(trim($location));
    $fuzzy = preg_replace('/[\s\-]+/', '', $key);
    return $cityMap[$key] ?? $cityMap[$fuzzy] ?? null;
}

// ── Backfill place.city_id ───────────────────────────────────
$places = $pdo->query("SELECT placeID, placeTitle, placeLocation FROM place WHERE city_id IS NULL")->fetchAll(PDO::FETCH_ASSOC);
echo "Places with NULL city_id: " . count($places) . "\n";

$updPlace = $pdo->prepare("UPDATE place SET city_id = ? WHERE placeID = ?");
$fixedP = 0; $skippedP = 0;
foreach ($places as $p) {
    $cid = resolveCityId($p['placeLocation'], $cityMap);
    if ($cid) {
        $updPlace->execute([$cid, $p['placeID']]);
        echo "  FIXED place #{$p['placeID']} \"{$p['placeTitle']}\" → city_id={$cid} (from '{$p['placeLocation']}')\n";
        $fixedP++;
    } else {
        echo "  SKIP  place #{$p['placeID']} \"{$p['placeTitle']}\" — no city match for '{$p['placeLocation']}'\n";
        $skippedP++;
    }
}
echo "Places fixed: $fixedP, skipped (no match): $skippedP\n\n";

// ── Backfill event.city_id ───────────────────────────────────
$events = $pdo->query("SELECT eventID, eventTitle, eventLocation FROM event WHERE city_id IS NULL")->fetchAll(PDO::FETCH_ASSOC);
echo "Events with NULL city_id: " . count($events) . "\n";

$updEvent = $pdo->prepare("UPDATE event SET city_id = ? WHERE eventID = ?");
$fixedE = 0; $skippedE = 0;
foreach ($events as $e) {
    $cid = resolveCityId($e['eventLocation'], $cityMap);
    if ($cid) {
        $updEvent->execute([$cid, $e['eventID']]);
        echo "  FIXED event #{$e['eventID']} \"{$e['eventTitle']}\" → city_id={$cid} (from '{$e['eventLocation']}')\n";
        $fixedE++;
    } else {
        echo "  SKIP  event #{$e['eventID']} \"{$e['eventTitle']}\" — no city match for '{$e['eventLocation']}'\n";
        $skippedE++;
    }
}
echo "Events fixed: $fixedE, skipped (no match): $skippedE\n\n";

// ── Verify counts after fix ──────────────────────────────────
echo "=== Final counts ===\n";
foreach ($pdo->query("SELECT c.id, c.name, COUNT(p.placeID) as place_cnt, COUNT(DISTINCT e.eventID) as event_cnt
    FROM cities c
    LEFT JOIN place p ON p.city_id = c.id
    LEFT JOIN event e ON e.city_id = c.id
    GROUP BY c.id, c.name ORDER BY c.name")->fetchAll(PDO::FETCH_ASSOC) as $row) {
    echo "  {$row['name']}: {$row['place_cnt']} places, {$row['event_cnt']} events\n";
}

echo "\nDone.";
