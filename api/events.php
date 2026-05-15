<?php
// ============================================================
// API: Events Browser — Smart Tourism KSA
// GET /api/events.php                    → all featured events
// GET /api/events.php?season=Winter      → filter by season name
// GET /api/events.php?season_id=1        → filter by season id
// GET /api/events.php?city_id=3          → filter by city
// GET /api/events.php?featured=1         → only featured events
// Returns: { status: "ok", data: [...] }
// ============================================================
header('Content-Type: application/json; charset=utf-8');
header('X-Content-Type-Options: nosniff');
header('Access-Control-Allow-Origin: *');

require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../config/database.php';

function jsonResponse(string $status, $data, int $httpCode = 200): void {
    http_response_code($httpCode);
    echo json_encode(['status' => $status, 'data' => $data],
        JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

try {
    $seasonId   = isset($_GET['season_id']) ? (int)$_GET['season_id'] : 0;
    $seasonName = isset($_GET['season'])    ? trim($_GET['season'])    : '';
    $cityId     = isset($_GET['city_id'])   ? (int)$_GET['city_id']   : 0;
    $featuredOnly = isset($_GET['featured']) && $_GET['featured'] == '1';

    // Resolve season_id from name
    if ($seasonId === 0 && $seasonName !== '') {
        $s = $pdo->prepare("SELECT id FROM seasons WHERE name = ? LIMIT 1");
        $s->execute([$seasonName]);
        $seasonId = (int)($s->fetchColumn() ?: 0);
    }

    // Build WHERE conditions
    $where  = ['(e.is_deleted IS NULL OR e.is_deleted = 0)'];
    $params = [];

    if ($featuredOnly) {
        $where[] = 'e.featured = 1';
    }
    if ($seasonId > 0) {
        $where[] = 'e.season_id = ?';
        $params[] = $seasonId;
    }
    if ($cityId > 0) {
        $where[] = 'e.city_id = ?';
        $params[] = $cityId;
    }

    $whereSQL = $where ? 'WHERE ' . implode(' AND ', $where) : '';

    $stmt = $pdo->prepare("
        SELECT
            e.eventID       AS id,
            e.eventTitle    AS name,
            e.eventLocation AS location,
            e.eventDesc     AS description,
            e.startDate     AS start_date,
            e.endDate       AS end_date,
            e.ticketPrice   AS price,
            e.openingHours  AS hours,
            e.image_url,
            e.featured,
            c.id            AS city_id,
            c.name          AS city_name,
            c.latitude      AS city_lat,
            c.longitude     AS city_lng,
            c.image_url     AS city_image,
            r.name          AS region,
            s.id            AS season_id,
            s.name          AS season,
            s.icon          AS season_icon,
            (SELECT COUNT(*) FROM place p WHERE p.city_id = c.id) AS places_count,
            (SELECT COUNT(*) FROM trips t
              WHERE (t.city_id = c.id OR t.location = c.name)
                AND (t.status_moderation = 'approved' OR t.status_moderation IS NULL)
                AND t.end_date >= CURDATE()) AS trips_count
        FROM  event e
        LEFT JOIN cities  c ON c.id = e.city_id
        LEFT JOIN regions r ON r.id = c.region_id
        LEFT JOIN seasons s ON s.id = e.season_id
        $whereSQL
        ORDER BY e.featured DESC, e.startDate ASC
        LIMIT 50
    ");
    $stmt->execute($params);
    $events = $stmt->fetchAll(PDO::FETCH_ASSOC);

    foreach ($events as &$ev) {
        $ev['id']          = (int)$ev['id'];
        $ev['city_id']     = $ev['city_id'] ? (int)$ev['city_id'] : null;
        $ev['featured']    = (bool)$ev['featured'];
        $ev['places_count']= (int)$ev['places_count'];
        $ev['trips_count'] = (int)$ev['trips_count'];
        $ev['city_lat']    = $ev['city_lat']  ? (float)$ev['city_lat']  : null;
        $ev['city_lng']    = $ev['city_lng']  ? (float)$ev['city_lng']  : null;

        // Fallback image
        if (empty($ev['image_url'])) {
            $ev['image_url'] = $ev['city_image']
                ?? 'https://images.unsplash.com/photo-1578662996442-48f60103fc96?w=800&q=80';
        }
    }
    unset($ev);

    // Also return season list for filter tabs
    $seasons = $pdo->query("SELECT id, name, icon FROM seasons ORDER BY id")->fetchAll(PDO::FETCH_ASSOC);
    foreach ($seasons as &$s) { $s['id'] = (int)$s['id']; }
    unset($s);

    jsonResponse('ok', [
        'events'  => $events,
        'seasons' => $seasons,
        'total'   => count($events),
    ]);

} catch (Throwable $e) {
    error_log('[api/events] ' . $e->getMessage());
    jsonResponse('error', ['message' => 'Server error. Please try again.'], 500);
}
