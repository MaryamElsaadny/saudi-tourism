<?php
// ============================================================
// API: Cities — Smart Tourism KSA
// GET /api/cities.php?season_id=1   → cities for that season
// GET /api/cities.php?region_id=2   → cities in that region
// GET /api/cities.php?search=Jed    → city name search
// GET /api/cities.php               → all cities
// Returns: { status: "ok", data: [...] }
// ============================================================
header('Content-Type: application/json; charset=utf-8');
header('X-Content-Type-Options: nosniff');

require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/translations.php';
require_once __DIR__ . '/../config/database.php';

function jsonResponse(string $status, $data, int $httpCode = 200): void
{
    http_response_code($httpCode);
    echo json_encode([
        'status' => $status,
        'data'   => $data,
    ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

try {
    $lang       = $GLOBALS['currentLang'] ?? 'en';
    $seasonId   = isset($_GET['season_id']) ? (int) $_GET['season_id'] : 0;
    $regionId   = isset($_GET['region_id']) ? (int) $_GET['region_id'] : 0;
    $seasonName = isset($_GET['season']) ? trim($_GET['season']) : '';

    $nameCol  = sqlLocalizedCol($pdo, 'cities', 'name', 'c', 'name', $lang);
    $descCol  = sqlLocalizedCol($pdo, 'cities', 'description', 'c', 'description', $lang);
    $regExpr  = sqlLocalizedExpr($pdo, 'regions', 'name', 'r', $lang);
    $seasonNm = sqlLocalizedCol($pdo, 'seasons', 'name', 's', 'season', $lang);

    if ($seasonId === 0 && $seasonName !== '') {
        $seasonNameCol = pdo_has_column($pdo, 'seasons', 'name_en') ? 'name_en' : 'name';
        $sStmt = $pdo->prepare("SELECT id FROM seasons WHERE {$seasonNameCol} = ? LIMIT 1");
        $sStmt->execute([$seasonName]);
        $seasonId = (int) ($sStmt->fetchColumn() ?: 0);
    }

    $baseSelect = "
            SELECT
                c.id,
                {$nameCol},
                {$descCol},
                c.image_url,
                c.latitude,
                c.longitude,
                COALESCE({$regExpr}, '') AS region,
                (SELECT COUNT(*) FROM place p WHERE p.city_id = c.id
                   AND (p.is_deleted IS NULL OR p.is_deleted = 0)) AS place_count,
                (SELECT COUNT(*) FROM event e WHERE e.city_id = c.id
                   AND (e.is_deleted IS NULL OR e.is_deleted = 0)) AS event_count,
                (SELECT COUNT(*) FROM airports a WHERE a.city_id = c.id) AS has_airport
    ";

    if ($seasonId > 0) {
        $stmt = $pdo->prepare("
            {$baseSelect},
                {$seasonNm},
                s.icon AS season_icon
            FROM cities c
            LEFT JOIN regions r ON r.id = c.region_id
            JOIN city_season cs ON cs.city_id = c.id
            JOIN seasons s ON s.id = cs.season_id
            WHERE cs.season_id = ?
              AND (c.is_deleted IS NULL OR c.is_deleted = 0)
            ORDER BY COALESCE(" . sqlLocalizedExpr($pdo, 'regions', 'name', 'r', $lang) . ', ' . sqlLocalizedExpr($pdo, 'cities', 'name', 'c', $lang) . ")
        ");
        $stmt->execute([$seasonId]);

    } elseif ($regionId > 0) {
        $stmt = $pdo->prepare("
            {$baseSelect}
            FROM cities c
            LEFT JOIN regions r ON r.id = c.region_id
            WHERE c.region_id = ?
              AND (c.is_deleted IS NULL OR c.is_deleted = 0)
            ORDER BY " . sqlLocalizedExpr($pdo, 'cities', 'name', 'c', $lang) . "
        ");
        $stmt->execute([$regionId]);

    } elseif (!empty($_GET['search'])) {
        $search   = '%' . trim($_GET['search']) . '%';
        $nameExpr = sqlLocalizedExpr($pdo, 'cities', 'name', 'c', $lang);
        $descExpr = sqlLocalizedExpr($pdo, 'cities', 'description', 'c', $lang);
        $stmt     = $pdo->prepare("
            {$baseSelect}
            FROM cities c
            LEFT JOIN regions r ON r.id = c.region_id
            WHERE ({$nameExpr} LIKE ? OR {$descExpr} LIKE ?)
              AND (c.is_deleted IS NULL OR c.is_deleted = 0)
            ORDER BY ({$nameExpr} LIKE ?) DESC, {$nameExpr}
            LIMIT 20
        ");
        $stmt->execute([$search, $search, $search]);

    } else {
        $stmt = $pdo->prepare("
            {$baseSelect}
            FROM cities c
            LEFT JOIN regions r ON r.id = c.region_id
            WHERE (c.is_deleted IS NULL OR c.is_deleted = 0)
            ORDER BY COALESCE(" . sqlLocalizedExpr($pdo, 'regions', 'name', 'r', $lang) . ', ' . sqlLocalizedExpr($pdo, 'cities', 'name', 'c', $lang) . ")
        ");
        $stmt->execute();
    }

    $cities = $stmt->fetchAll(PDO::FETCH_ASSOC);

    foreach ($cities as &$city) {
        $city['id']          = (int) $city['id'];
        $city['name']        = $city['name'] ?? '';
        $city['description'] = $city['description'] ?? '';
        $city['place_count'] = (int) $city['place_count'];
        $city['event_count'] = (int) $city['event_count'];
        $city['has_airport'] = (bool) $city['has_airport'];
        $city['latitude']    = $city['latitude'] ? (float) $city['latitude'] : null;
        $city['longitude']   = $city['longitude'] ? (float) $city['longitude'] : null;
    }
    unset($city);

    jsonResponse('ok', $cities);

} catch (Throwable $e) {
    error_log('[api/cities] ' . $e->getMessage());
    jsonResponse('error', ['message' => 'Server error. Please try again.'], 500);
}
