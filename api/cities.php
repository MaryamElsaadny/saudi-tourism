<?php
// ============================================================
// API: Cities — Smart Tourism KSA
// GET /api/cities.php?season_id=1   → cities for that season
// GET /api/cities.php?region_id=2   → cities in that region
// GET /api/cities.php?search=Jed    → city name search
// GET /api/cities.php               → all cities
// Returns: { status: "ok", data: [...] }
//
// FIX: All JOINs to `regions` are LEFT JOINs so that cities
//      with a missing or zero region_id are never excluded.
//      No LIMIT is applied to season-filtered results so that
//      ALL matching cities are always returned.
// ============================================================
header('Content-Type: application/json; charset=utf-8');
header('X-Content-Type-Options: nosniff');

require_once __DIR__ . '/../includes/functions.php';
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
    $seasonId   = isset($_GET['season_id'])  ? (int) $_GET['season_id']  : 0;
    $regionId   = isset($_GET['region_id'])  ? (int) $_GET['region_id']  : 0;
    $seasonName = isset($_GET['season'])     ? trim($_GET['season'])      : '';

    // ── Resolve season_id from name if only name given ──────────
    if ($seasonId === 0 && $seasonName !== '') {
        $sStmt = $pdo->prepare("SELECT id FROM seasons WHERE name = ? LIMIT 1");
        $sStmt->execute([$seasonName]);
        $seasonId = (int) ($sStmt->fetchColumn() ?: 0);
    }

    if ($seasonId > 0) {
        // ── Cities for a specific season ─────────────────────────
        // LEFT JOIN regions: cities with region_id=0 or no matching
        // region row are still included (region column returns NULL/empty).
        // NO LIMIT — always return ALL matching cities.
        $stmt = $pdo->prepare("
            SELECT
                c.id,
                c.name,
                c.description,
                c.image_url,
                c.latitude,
                c.longitude,
                COALESCE(r.name, '') AS region,
                s.name               AS season,
                s.icon               AS season_icon,
                (SELECT COUNT(*) FROM place    p WHERE p.city_id = c.id
                   AND (p.is_deleted IS NULL OR p.is_deleted = 0)) AS place_count,
                (SELECT COUNT(*) FROM event    e WHERE e.city_id = c.id
                   AND (e.is_deleted IS NULL OR e.is_deleted = 0)) AS event_count,
                (SELECT COUNT(*) FROM airports a WHERE a.city_id = c.id) AS has_airport
            FROM   cities c
            LEFT JOIN regions     r  ON r.id  = c.region_id
            JOIN  city_season     cs ON cs.city_id  = c.id
            JOIN  seasons         s  ON s.id  = cs.season_id
            WHERE  cs.season_id = ?
              AND  (c.is_deleted IS NULL OR c.is_deleted = 0)
            ORDER  BY COALESCE(r.name, c.name), c.name
        ");
        $stmt->execute([$seasonId]);

    } elseif ($regionId > 0) {
        // ── Cities filtered by region ─────────────────────────────
        $stmt = $pdo->prepare("
            SELECT
                c.id,
                c.name,
                c.description,
                c.image_url,
                c.latitude,
                c.longitude,
                COALESCE(r.name, '') AS region,
                (SELECT COUNT(*) FROM place    p WHERE p.city_id = c.id
                   AND (p.is_deleted IS NULL OR p.is_deleted = 0)) AS place_count,
                (SELECT COUNT(*) FROM event    e WHERE e.city_id = c.id
                   AND (e.is_deleted IS NULL OR e.is_deleted = 0)) AS event_count,
                (SELECT COUNT(*) FROM airports a WHERE a.city_id = c.id) AS has_airport
            FROM   cities c
            LEFT JOIN regions r ON r.id = c.region_id
            WHERE  c.region_id = ?
              AND  (c.is_deleted IS NULL OR c.is_deleted = 0)
            ORDER  BY c.name
        ");
        $stmt->execute([$regionId]);

    } elseif (!empty($_GET['search'])) {
        // ── Text search across city names ─────────────────────────
        $search = '%' . trim($_GET['search']) . '%';
        $stmt = $pdo->prepare("
            SELECT
                c.id,
                c.name,
                c.description,
                c.image_url,
                c.latitude,
                c.longitude,
                COALESCE(r.name, '') AS region,
                (SELECT COUNT(*) FROM place    p WHERE p.city_id = c.id
                   AND (p.is_deleted IS NULL OR p.is_deleted = 0)) AS place_count,
                (SELECT COUNT(*) FROM event    e WHERE e.city_id = c.id
                   AND (e.is_deleted IS NULL OR e.is_deleted = 0)) AS event_count,
                (SELECT COUNT(*) FROM airports a WHERE a.city_id = c.id) AS has_airport
            FROM   cities c
            LEFT JOIN regions r ON r.id = c.region_id
            WHERE  (c.name LIKE ? OR c.description LIKE ?)
              AND  (c.is_deleted IS NULL OR c.is_deleted = 0)
            ORDER  BY (c.name LIKE ?) DESC, c.name
            LIMIT  20
        ");
        $stmt->execute([$search, $search, $search]);

    } else {
        // ── All cities ────────────────────────────────────────────
        $stmt = $pdo->prepare("
            SELECT
                c.id,
                c.name,
                c.description,
                c.image_url,
                c.latitude,
                c.longitude,
                COALESCE(r.name, '') AS region,
                (SELECT COUNT(*) FROM place    p WHERE p.city_id = c.id
                   AND (p.is_deleted IS NULL OR p.is_deleted = 0)) AS place_count,
                (SELECT COUNT(*) FROM event    e WHERE e.city_id = c.id
                   AND (e.is_deleted IS NULL OR e.is_deleted = 0)) AS event_count,
                (SELECT COUNT(*) FROM airports a WHERE a.city_id = c.id) AS has_airport
            FROM   cities c
            LEFT JOIN regions r ON r.id = c.region_id
            WHERE  (c.is_deleted IS NULL OR c.is_deleted = 0)
            ORDER  BY COALESCE(r.name, c.name), c.name
        ");
        $stmt->execute();
    }

    $cities = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Cast to correct types
    foreach ($cities as &$city) {
        $city['id']          = (int)   $city['id'];
        $city['place_count'] = (int)   $city['place_count'];
        $city['event_count'] = (int)   $city['event_count'];
        $city['has_airport'] = (bool)  $city['has_airport'];
        $city['latitude']    = $city['latitude']  ? (float) $city['latitude']  : null;
        $city['longitude']   = $city['longitude'] ? (float) $city['longitude'] : null;
    }
    unset($city);

    jsonResponse('ok', $cities);

} catch (Throwable $e) {
    error_log('[api/cities] ' . $e->getMessage());
    jsonResponse('error', ['message' => 'Server error. Please try again.'], 500);
}
