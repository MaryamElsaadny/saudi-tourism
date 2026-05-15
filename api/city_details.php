<?php
// ============================================================
// API: City Details — Smart Tourism KSA
// GET /api/city_details.php?city_id=3[&season_id=1]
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
    $cityId   = isset($_GET['city_id'])   ? (int) $_GET['city_id']   : 0;
    $seasonId = isset($_GET['season_id']) ? (int) $_GET['season_id'] : 0;

    if ($cityId <= 0) {
        jsonResponse('error', ['message' => 'city_id is required and must be a positive integer.'], 400);
    }

    // ── City info ─────────────────────────────────────────────
    $stmtCity = $pdo->prepare("
        SELECT c.id, c.name_en, c.name_ar,
               c.description_en, c.description_ar,
               c.image_url, c.latitude, c.longitude,
               COALESCE(r.name_en, '') AS region
        FROM   cities c
        LEFT JOIN regions r ON r.id = c.region_id
        WHERE  c.id = ?
        LIMIT  1
    ");
    $stmtCity->execute([$cityId]);
    $city = $stmtCity->fetch(PDO::FETCH_ASSOC);

    if (!$city) {
        jsonResponse('error', ['message' => 'City not found.'], 404);
    }
    $city['display_name']        = translateField($city, 'name');
    $city['display_description'] = translateField($city, 'description');
    $city['id']        = (int)   $city['id'];
    $city['latitude']  = $city['latitude']  ? (float) $city['latitude']  : null;
    $city['longitude'] = $city['longitude'] ? (float) $city['longitude'] : null;

    // ── Places in this city ───────────────────────────────────
    $stmtPlaces = $pdo->prepare("
        SELECT
            placeID          AS id,
            placeTitle_en,
            placeTitle_ar,
            placeCategory_en,
            placeCategory_ar,
            placeCategory_en AS category,
            placeDesc_en     AS description,
            ticketPrice      AS price,
            openingHours     AS hours,
            placeImage       AS image,
            avg_rating,
            latitude,
            longitude
        FROM  place
        WHERE city_id = ?
          AND (is_deleted IS NULL OR is_deleted = 0)
        ORDER BY (avg_rating IS NULL), avg_rating DESC, placeTitle_en
        LIMIT 20
    ");
    $stmtPlaces->execute([$cityId]);
    $places = $stmtPlaces->fetchAll(PDO::FETCH_ASSOC);

    foreach ($places as &$p) {
        $p['id']                  = (int)   $p['id'];
        $p['avg_rating']          = $p['avg_rating'] !== null ? (float) $p['avg_rating'] : null;
        $p['latitude']            = $p['latitude']  ? (float) $p['latitude']  : null;
        $p['longitude']           = $p['longitude'] ? (float) $p['longitude'] : null;
        $p['image_url']           = !empty($p['image']) ? baseUrl() . '/uploads/places/' . $p['image'] : null;
        $p['display_name']        = translateField($p, 'placeTitle');
        $p['name']                = $p['display_name'];
        $p['category']            = translateField($p, 'placeCategory') ?: ($p['category'] ?? '');
        $p['display_description'] = translateField($p, 'placeDesc') ?: ($p['description'] ?? '');
    }
    unset($p);

    // ── Events in this city ───────────────────────────────────
    if ($seasonId > 0) {
        $evSql = "
            SELECT
                e.eventID          AS id,
                e.eventTitle_en,
                e.eventTitle_ar,
                e.eventDesc_en     AS description,
                e.startDate        AS start_date,
                e.endDate          AS end_date,
                e.ticketPrice      AS price,
                e.openingHours     AS hours,
                e.image_url,
                e.featured,
                s.name_en          AS season_en,
                s.name_ar          AS season_ar,
                s.icon             AS season_icon
            FROM  event e
            LEFT JOIN seasons s ON s.id = e.season_id
            WHERE e.city_id = ?
              AND (e.season_id = ? OR e.season_id IS NULL)
              AND (e.is_deleted IS NULL OR e.is_deleted = 0)
            ORDER BY (e.season_id = ?) DESC, e.startDate ASC
            LIMIT 10
        ";
        $stmtEvents = $pdo->prepare($evSql);
        $stmtEvents->execute([$cityId, $seasonId, $seasonId]);
    } else {
        $stmtEvents = $pdo->prepare("
            SELECT
                e.eventID          AS id,
                e.eventTitle_en,
                e.eventTitle_ar,
                e.eventDesc_en     AS description,
                e.startDate        AS start_date,
                e.endDate          AS end_date,
                e.ticketPrice      AS price,
                e.openingHours     AS hours,
                e.image_url,
                e.featured,
                s.name_en          AS season_en,
                s.name_ar          AS season_ar,
                s.icon             AS season_icon
            FROM  event e
            LEFT JOIN seasons s ON s.id = e.season_id
            WHERE e.city_id = ?
              AND (e.is_deleted IS NULL OR e.is_deleted = 0)
            ORDER BY e.startDate ASC
            LIMIT 10
        ");
        $stmtEvents->execute([$cityId]);
    }
    $events = $stmtEvents->fetchAll(PDO::FETCH_ASSOC);
    foreach ($events as &$ev) {
        $ev['id']                  = (int)  $ev['id'];
        $ev['featured']            = (bool) $ev['featured'];
        $ev['display_name']        = translateField($ev, 'eventTitle');
        $ev['name']                = $ev['display_name'];
        $ev['season']              = translateField($ev, 'season') ?: ($ev['season'] ?? '');
        $ev['display_description'] = translateField($ev, 'eventDesc') ?: ($ev['description'] ?? '');
    }
    unset($ev);

    // ── Activities in this city ───────────────────────────────
    if ($seasonId > 0) {
        $stmtActs = $pdo->prepare("
            SELECT id, name_en, name_ar, icon
            FROM   activities
            WHERE  city_id = ?
              AND  (season_id = ? OR season_id IS NULL)
              AND  (is_deleted IS NULL OR is_deleted = 0)
            ORDER BY (season_id = ?) DESC, name_en
        ");
        $stmtActs->execute([$cityId, $seasonId, $seasonId]);
    } else {
        $stmtActs = $pdo->prepare("
            SELECT id, name_en, name_ar, icon
            FROM   activities
            WHERE  city_id = ?
              AND  (is_deleted IS NULL OR is_deleted = 0)
            ORDER BY name_en
        ");
        $stmtActs->execute([$cityId]);
    }
    $acts = $stmtActs->fetchAll(PDO::FETCH_ASSOC);
    foreach ($acts as &$act) {
        $act['id']           = (int) $act['id'];
        $act['display_name'] = translateField($act, 'name');
        $act['name']         = $act['display_name'];
    }
    unset($act);

    // ── Airport(s) for this city ──────────────────────────────
    $stmtAirport = $pdo->prepare("
        SELECT id, name_en, name_ar, iata_code
        FROM   airports
        WHERE  city_id = ?
        LIMIT  1
    ");
    $stmtAirport->execute([$cityId]);
    $airport = $stmtAirport->fetch(PDO::FETCH_ASSOC) ?: null;
    if ($airport) {
        $airport['id']   = (int) $airport['id'];
        $airport['name'] = translateField($airport, 'name');
    }

    // ── Hotels in this city ───────────────────────────────────
    $stmtHotels = $pdo->prepare("
        SELECT id, name_en, name_ar, stars, price_sar, rating, reviews,
               address_en, address_ar, image_url
        FROM   hotels
        WHERE  city_id = ?
          AND  (is_deleted IS NULL OR is_deleted = 0)
        ORDER BY stars DESC, rating DESC
        LIMIT 8
    ");
    $stmtHotels->execute([$cityId]);
    $hotels = $stmtHotels->fetchAll(PDO::FETCH_ASSOC);
    foreach ($hotels as &$h) {
        $h['id']        = (int)   $h['id'];
        $h['stars']     = (int)   $h['stars'];
        $h['price_sar'] = (int)   $h['price_sar'];
        $h['rating']    = (float) $h['rating'];
        $h['reviews']   = (int)   $h['reviews'];
        $h['name']      = translateField($h, 'name');
        $h['address']   = translateField($h, 'address');
        $h['image']     = empty($h['image_url'])
            ? 'https://images.unsplash.com/photo-1566073771259-6a8506099945?w=400'
            : $h['image_url'];
    }
    unset($h);

    // ── Restaurants in this city ──────────────────────────────
    $stmtRest = $pdo->prepare("
        SELECT id, name_en, name_ar, cuisine_en, cuisine_ar,
               price_range AS price, rating, reviews, address_en, address_ar, image_url
        FROM   restaurants
        WHERE  city_id = ?
          AND  (is_deleted IS NULL OR is_deleted = 0)
        ORDER BY rating DESC
        LIMIT 8
    ");
    $stmtRest->execute([$cityId]);
    $restaurants = $stmtRest->fetchAll(PDO::FETCH_ASSOC);
    foreach ($restaurants as &$r) {
        $r['id']      = (int)   $r['id'];
        $r['rating']  = (float) $r['rating'];
        $r['reviews'] = (int)   $r['reviews'];
        $r['name']    = translateField($r, 'name');
        $r['cuisine'] = translateField($r, 'cuisine');
        $r['address'] = translateField($r, 'address');
        $r['image']   = empty($r['image_url'])
            ? 'https://images.unsplash.com/photo-1517248135467-4c7edcad34c4?w=400'
            : $r['image_url'];
    }
    unset($r);

    // ── Seasons this city belongs to ──────────────────────────
    $stmtSeasons = $pdo->prepare("
        SELECT s.id, s.name_en, s.name_ar, s.icon
        FROM   seasons s
        JOIN   city_season cs ON cs.season_id = s.id
        WHERE  cs.city_id = ?
        ORDER BY s.id
    ");
    $stmtSeasons->execute([$cityId]);
    $citySeasons = $stmtSeasons->fetchAll(PDO::FETCH_ASSOC);
    foreach ($citySeasons as &$cs) {
        $cs['id']   = (int) $cs['id'];
        $cs['name'] = translateField($cs, 'name');
    }
    unset($cs);

    // ── Matching trips ────────────────────────────────────────
    if ($seasonId > 0) {
        $tripSql = "
            SELECT
                t.id, t.title_en, t.title_ar,
                t.category_en, t.category_ar,
                t.price,
                t.start_date, t.end_date,
                t.max_participants, t.current_participants,
                t.image,
                g.tourName AS guide_name
            FROM  trips t
            LEFT JOIN tourguide g ON g.tourID = t.guide_id
            WHERE (t.city_id = ? OR t.location_en = ?)
              AND (t.status_moderation = 'approved' OR t.status_moderation IS NULL)
              AND (t.is_deleted IS NULL OR t.is_deleted = 0)
              AND t.end_date >= CURDATE()
            ORDER BY
                (t.season_id = ?) DESC,
                t.start_date ASC
            LIMIT 8
        ";
        $stmtTrips = $pdo->prepare($tripSql);
        $stmtTrips->execute([$cityId, $city['name_en'], $seasonId]);
    } else {
        $stmtTrips = $pdo->prepare("
            SELECT
                t.id, t.title_en, t.title_ar,
                t.category_en, t.category_ar,
                t.price,
                t.start_date, t.end_date,
                t.max_participants, t.current_participants,
                t.image,
                g.tourName AS guide_name
            FROM  trips t
            LEFT JOIN tourguide g ON g.tourID = t.guide_id
            WHERE (t.city_id = ? OR t.location_en = ?)
              AND (t.status_moderation = 'approved' OR t.status_moderation IS NULL)
              AND (t.is_deleted IS NULL OR t.is_deleted = 0)
              AND t.end_date >= CURDATE()
            ORDER BY t.start_date ASC
            LIMIT 8
        ");
        $stmtTrips->execute([$cityId, $city['name_en']]);
    }
    $trips = $stmtTrips->fetchAll(PDO::FETCH_ASSOC);
    foreach ($trips as &$tr) {
        $tr['id']       = (int)   $tr['id'];
        $tr['price']    = (float) $tr['price'];
        $tr['title']    = translateField($tr, 'title');
        $tr['category'] = translateField($tr, 'category');
        $tr['image_url'] = !empty($tr['image'])
            ? baseUrl() . '/uploads/trips/' . $tr['image']
            : null;
    }
    unset($tr);

    jsonResponse('ok', [
        'city'        => $city,
        'places'      => $places,
        'events'      => $events,
        'activities'  => $acts,
        'airport'     => $airport,
        'hotels'      => $hotels,
        'restaurants' => $restaurants,
        'seasons'     => $citySeasons,
        'trips'       => $trips,
    ]);

} catch (Throwable $e) {
    error_log('[city_details] ' . $e->getMessage());
    jsonResponse('error', ['message' => 'Server error. Please try again.'], 500);
}
