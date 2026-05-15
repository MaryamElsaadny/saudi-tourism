<?php
// ============================================================
// API: Events Browser — Smart Tourism KSA
// ============================================================
header('Content-Type: application/json; charset=utf-8');
header('X-Content-Type-Options: nosniff');
header('Access-Control-Allow-Origin: *');

require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/translations.php';
require_once __DIR__ . '/../config/database.php';

function jsonResponse(string $status, $data, int $httpCode = 200): void
{
    http_response_code($httpCode);
    echo json_encode(['status' => $status, 'data' => $data],
        JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

try {
    $lang         = $GLOBALS['currentLang'] ?? 'en';
    $seasonId     = isset($_GET['season_id']) ? (int) $_GET['season_id'] : 0;
    $seasonName   = isset($_GET['season']) ? trim($_GET['season']) : '';
    $cityId       = isset($_GET['city_id']) ? (int) $_GET['city_id'] : 0;
    $featuredOnly = isset($_GET['featured']) && $_GET['featured'] == '1';

    if ($seasonId === 0 && $seasonName !== '') {
        $seasonNameCol = pdo_has_column($pdo, 'seasons', 'name_en') ? 'name_en' : 'name';
        $s             = $pdo->prepare("SELECT id FROM seasons WHERE {$seasonNameCol} = ? LIMIT 1");
        $s->execute([$seasonName]);
        $seasonId = (int) ($s->fetchColumn() ?: 0);
    }

    $evTitle = sqlLocalizedCol($pdo, 'event', 'eventTitle', 'e', 'name', $lang);
    $evLoc   = sqlLocalizedCol($pdo, 'event', 'eventLocation', 'e', 'location', $lang);
    $evDesc  = sqlLocalizedCol($pdo, 'event', 'eventDesc', 'e', 'description', $lang);
    $cityNm  = sqlLocalizedCol($pdo, 'cities', 'name', 'c', 'city_name', $lang);
    $regNm   = sqlLocalizedCol($pdo, 'regions', 'name', 'r', 'region', $lang);
    $seasonNm = sqlLocalizedCol($pdo, 'seasons', 'name', 's', 'season', $lang);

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

    $whereSQL   = $where ? 'WHERE ' . implode(' AND ', $where) : '';
    $cityNameExpr = sqlLocalizedExpr($pdo, 'cities', 'name', 'c', $lang);
    $tripLocCol   = pdo_has_column($pdo, 'trips', 'location_en') ? 'location_en' : 'location';

    $stmt = $pdo->prepare("
        SELECT
            e.eventID AS id,
            {$evTitle},
            {$evLoc},
            {$evDesc},
            e.startDate AS start_date,
            e.endDate AS end_date,
            e.ticketPrice AS price,
            e.openingHours AS hours,
            e.image_url,
            e.featured,
            c.id AS city_id,
            {$cityNm},
            c.latitude AS city_lat,
            c.longitude AS city_lng,
            c.image_url AS city_image,
            {$regNm},
            s.id AS season_id,
            {$seasonNm},
            s.icon AS season_icon,
            (SELECT COUNT(*) FROM place p WHERE p.city_id = c.id) AS places_count,
            (SELECT COUNT(*) FROM trips t
              WHERE (t.city_id = c.id OR t.{$tripLocCol} = {$cityNameExpr})
                AND (t.status_moderation = 'approved' OR t.status_moderation IS NULL)
                AND t.end_date >= CURDATE()) AS trips_count
        FROM event e
        LEFT JOIN cities c ON c.id = e.city_id
        LEFT JOIN regions r ON r.id = c.region_id
        LEFT JOIN seasons s ON s.id = e.season_id
        {$whereSQL}
        ORDER BY e.featured DESC, e.startDate ASC
        LIMIT 50
    ");
    $stmt->execute($params);
    $events = $stmt->fetchAll(PDO::FETCH_ASSOC);

    foreach ($events as &$ev) {
        $ev['id']           = (int) $ev['id'];
        $ev['city_id']      = $ev['city_id'] ? (int) $ev['city_id'] : null;
        $ev['featured']     = (bool) $ev['featured'];
        $ev['places_count'] = (int) $ev['places_count'];
        $ev['trips_count']  = (int) $ev['trips_count'];
        if (empty($ev['name'])) {
            $ev['name'] = translateField($ev, 'eventTitle');
        }
        $ev['city_lat']     = $ev['city_lat'] ? (float) $ev['city_lat'] : null;
        $ev['city_lng']     = $ev['city_lng'] ? (float) $ev['city_lng'] : null;
        if (empty($ev['image_url'])) {
            $ev['image_url'] = $ev['city_image']
                ?? 'https://images.unsplash.com/photo-1578662996442-48f60103fc96?w=800&q=80';
        }
    }
    unset($ev);

    if (pdo_has_column($pdo, 'seasons', 'name_en')) {
        $sName = $lang === 'ar' ? 'name_ar' : 'name_en';
        $seasons = $pdo->query("SELECT id, {$sName} AS name, icon FROM seasons ORDER BY id")->fetchAll(PDO::FETCH_ASSOC);
    } else {
        $seasons = $pdo->query('SELECT id, name, icon FROM seasons ORDER BY id')->fetchAll(PDO::FETCH_ASSOC);
    }
    foreach ($seasons as &$s) {
        $s['id']   = (int) $s['id'];
        $s['name'] = translateField($s, 'name') ?: ($s['name'] ?? '');
    }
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
