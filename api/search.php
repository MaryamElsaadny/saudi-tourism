<?php
header('Content-Type: application/json; charset=utf-8');
header('X-Content-Type-Options: nosniff');
header('Access-Control-Allow-Origin: *');

require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/translations.php';
require_once __DIR__ . '/../config/database.php';

function jsonResponse(string $status, $data, int $httpCode = 200): void {
    http_response_code($httpCode);
    echo json_encode(['status' => $status, 'data' => $data],
        JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

try {
    $q      = isset($_GET['q'])       ? trim($_GET['q'])        : '';
    $all    = isset($_GET['all'])     ? (bool)$_GET['all']      : false;
    $cityId = isset($_GET['city_id']) ? (int)$_GET['city_id']   : 0;

    // ── Mode A: Return ALL cities ─────────────────────────────
    if ($all || ($q === '' && !$cityId)) {
        $lang   = $GLOBALS['currentLang'] ?? 'en';
        $regExpr = sqlLocalizedExpr($pdo, 'regions', 'name', 'r', $lang);
        $cityOrder = sqlLocalizedExpr($pdo, 'cities', 'name', 'c', $lang);
        $stmt = $pdo->prepare("
            SELECT
                c.id, c.name_en, c.name_ar,
                c.description_en, c.description_ar,
                c.image_url, c.latitude, c.longitude,
                COALESCE({$regExpr}, '') AS region,
                (SELECT COUNT(*) FROM place p
                 WHERE p.city_id = c.id
                   AND (p.is_deleted IS NULL OR p.is_deleted = 0)) AS place_count,
                (SELECT COUNT(*) FROM event e
                 WHERE e.city_id = c.id
                   AND (e.is_deleted IS NULL OR e.is_deleted = 0)) AS event_count,
                (SELECT COUNT(*) FROM airports a WHERE a.city_id = c.id) AS has_airport
            FROM cities c
            LEFT JOIN regions r ON r.id = c.region_id
            WHERE (c.is_deleted IS NULL OR c.is_deleted = 0)
            ORDER BY COALESCE({$regExpr}, {$cityOrder}), {$cityOrder}
        ");
        $stmt->execute();
        $cities = $stmt->fetchAll(PDO::FETCH_ASSOC);
        foreach ($cities as &$city) {
            $city['id']           = (int)  $city['id'];
            $city['place_count']  = (int)  $city['place_count'];
            $city['event_count']  = (int)  $city['event_count'];
            $city['has_airport']  = (bool) $city['has_airport'];
            $city['latitude']     = $city['latitude']  ? (float)$city['latitude']  : null;
            $city['longitude']    = $city['longitude'] ? (float)$city['longitude'] : null;
            $city['display_name'] = translateField($city, 'name');
            $city['name']         = $city['display_name'];
        }
        unset($city);
        jsonResponse('ok', ['type' => 'all_cities', 'cities' => $cities]);
    }

    // ── Mode B: Single city lookup by ID ─────────────────────
    if ($cityId > 0) {
        $stmt = $pdo->prepare("
            SELECT c.id, c.name_en, c.name_ar,
                   c.description_en, c.description_ar,
                   c.image_url, c.latitude, c.longitude,
                   COALESCE(r.name_en,'') AS region
            FROM   cities c
            LEFT JOIN regions r ON r.id = c.region_id
            WHERE  c.id = ?
              AND  (c.is_deleted IS NULL OR c.is_deleted = 0)
            LIMIT 1
        ");
        $stmt->execute([$cityId]);
        $city = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$city) {
            jsonResponse('error', ['message' => 'City not found.'], 404);
        }
        $city['id']           = (int)  $city['id'];
        $city['latitude']     = $city['latitude']  ? (float)$city['latitude']  : null;
        $city['longitude']    = $city['longitude'] ? (float)$city['longitude'] : null;
        $city['display_name'] = translateField($city, 'name');
        $city['name']         = $city['display_name'];
        $city['region']       = translateField($city, 'region') ?: ($city['region'] ?? '');
        jsonResponse('ok', ['type' => 'city_lookup', 'city' => $city]);
    }

    // ── Mode C: Full text search ──────────────────────────────
    if (strlen($q) < 1) {
        jsonResponse('error', ['message' => 'Query parameter q is required.'], 400);
    }

    $like = '%' . $q . '%';

    // ── 1. City match (search name_en and name_ar) ────────────
    $stmtCity = $pdo->prepare("
        SELECT c.id, c.name_en, c.name_ar,
               c.description_en, c.description_ar,
               c.image_url, c.latitude, c.longitude,
               COALESCE(r.name_en, '') AS region
        FROM   cities c
        LEFT JOIN regions r ON r.id = c.region_id
        WHERE  (c.name_en = ? OR c.name_en LIKE ? OR c.name_ar LIKE ?)
          AND  (c.is_deleted IS NULL OR c.is_deleted = 0)
        ORDER BY (c.name_en = ?) DESC
        LIMIT  1
    ");
    $stmtCity->execute([$q, $like, $like, $q]);
    $city = $stmtCity->fetch(PDO::FETCH_ASSOC);

    if ($city) {
        $cid = (int)$city['id'];
        $city['id']           = $cid;
        $city['latitude']     = $city['latitude']  ? (float)$city['latitude']  : null;
        $city['longitude']    = $city['longitude'] ? (float)$city['longitude'] : null;
        $city['display_name'] = translateField($city, 'name');
        $city['name']         = $city['display_name'];
        $city['region']       = translateField($city, 'region') ?: ($city['region'] ?? '');

        // Places
        $stmtPlaces = $pdo->prepare("
            SELECT placeID AS id,
                   placeTitle_en, placeTitle_ar,
                   placeCategory_en, placeCategory_ar,
                   placeDesc_en AS description,
                   ticketPrice AS price, openingHours AS hours,
                   placeImage AS image, avg_rating, latitude, longitude
            FROM  place
            WHERE city_id = ?
              AND (is_deleted IS NULL OR is_deleted = 0)
            ORDER BY (avg_rating IS NULL), avg_rating DESC
            LIMIT 20
        ");
        $stmtPlaces->execute([$cid]);
        $places = $stmtPlaces->fetchAll(PDO::FETCH_ASSOC);
        foreach ($places as &$p) {
            $p['id']           = (int)$p['id'];
            $p['avg_rating']   = $p['avg_rating'] !== null ? (float)$p['avg_rating'] : null;
            $p['image_url']    = !empty($p['image']) ? baseUrl() . '/uploads/places/' . $p['image'] : null;
            $p['latitude']     = $p['latitude']  ? (float)$p['latitude']  : null;
            $p['longitude']    = $p['longitude'] ? (float)$p['longitude'] : null;
            $p['display_name'] = translateField($p, 'placeTitle');
            $p['name']         = $p['display_name'];
            $p['category']     = translateField($p, 'placeCategory') ?: ($p['category'] ?? '');
        }
        unset($p);

        // Events
        $stmtEvents = $pdo->prepare("
            SELECT e.eventID AS id,
                   e.eventTitle_en, e.eventTitle_ar,
                   e.eventDesc_en AS description,
                   e.startDate AS start_date, e.endDate AS end_date,
                   e.ticketPrice AS price, e.image_url,
                   s.name_en AS season, s.icon AS season_icon
            FROM  event e
            LEFT JOIN seasons s ON s.id = e.season_id
            WHERE e.city_id = ?
              AND (e.is_deleted IS NULL OR e.is_deleted = 0)
            ORDER BY e.startDate ASC
            LIMIT 10
        ");
        $stmtEvents->execute([$cid]);
        $events = $stmtEvents->fetchAll(PDO::FETCH_ASSOC);
        foreach ($events as &$ev) {
            $ev['id']           = (int)$ev['id'];
            $ev['display_name'] = translateField($ev, 'eventTitle');
            $ev['name']         = $ev['display_name'];
        }
        unset($ev);

        // Activities
        $stmtActs = $pdo->prepare("
            SELECT id, name_en, name_ar, icon
            FROM   activities
            WHERE  city_id = ?
              AND  (is_deleted IS NULL OR is_deleted = 0)
            ORDER BY name_en
        ");
        $stmtActs->execute([$cid]);
        $activities = $stmtActs->fetchAll(PDO::FETCH_ASSOC);
        foreach ($activities as &$act) {
            $act['id']           = (int)$act['id'];
            $act['display_name'] = translateField($act, 'name');
        }
        unset($act);

        // Airport
        $stmtAirport = $pdo->prepare("
            SELECT id, name_en, name_ar, iata_code, latitude, longitude
            FROM airports WHERE city_id = ? LIMIT 1
        ");
        $stmtAirport->execute([$cid]);
        $airportData = $stmtAirport->fetch(PDO::FETCH_ASSOC) ?: null;
        if ($airportData) {
            $airportData['id']        = (int)$airportData['id'];
            $airportData['name']      = translateField($airportData, 'name');
            $airportData['latitude']  = $airportData['latitude']  ? (float)$airportData['latitude']  : null;
            $airportData['longitude'] = $airportData['longitude'] ? (float)$airportData['longitude'] : null;
        }

        // Trips
        $stmtTrips = $pdo->prepare("
            SELECT t.id, t.title_en, t.title_ar,
                   t.category_en, t.category_ar,
                   t.price, t.start_date, t.end_date,
                   t.max_participants, t.current_participants, t.image,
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
        $stmtTrips->execute([$cid, $city['name_en']]);
        $trips = $stmtTrips->fetchAll(PDO::FETCH_ASSOC);
        foreach ($trips as &$tr) {
            $tr['id']        = (int)$tr['id'];
            $tr['price']     = (float)$tr['price'];
            $tr['title']     = translateField($tr, 'title');
            $tr['image_url'] = !empty($tr['image'])
                ? baseUrl() . '/uploads/trips/' . $tr['image'] : null;
        }
        unset($tr);

        // Hotels count
        $hotelsCount = 0;
        try {
            $hc = $pdo->prepare("SELECT COUNT(*) FROM hotels WHERE city_id=? AND (is_deleted IS NULL OR is_deleted=0)");
            $hc->execute([$cid]);
            $hotelsCount = (int)$hc->fetchColumn();
        } catch (Throwable $e) {}

        // Restaurants count
        $restCount = 0;
        try {
            $rc = $pdo->prepare("SELECT COUNT(*) FROM restaurants WHERE city_id=? AND (is_deleted IS NULL OR is_deleted=0)");
            $rc->execute([$cid]);
            $restCount = (int)$rc->fetchColumn();
        } catch (Throwable $e) {}

        // Related cities
        $stmtRelated = $pdo->prepare("
            SELECT c2.id, c2.name_en, c2.name_ar, c2.image_url, COALESCE(r.name_en,'') AS region
            FROM cities c2
            LEFT JOIN regions r ON r.id = c2.region_id
            WHERE c2.region_id = (SELECT region_id FROM cities WHERE id = ? LIMIT 1)
              AND c2.region_id > 0
              AND c2.id != ?
              AND (c2.is_deleted IS NULL OR c2.is_deleted = 0)
            LIMIT 4
        ");
        $stmtRelated->execute([$cid, $cid]);
        $relatedCities = $stmtRelated->fetchAll(PDO::FETCH_ASSOC);
        foreach ($relatedCities as &$rc2) {
            $rc2['id']           = (int)$rc2['id'];
            $rc2['display_name'] = translateField($rc2, 'name');
        }
        unset($rc2);

        // Seasons
        $stmtSeasons = $pdo->prepare("
            SELECT s.id, s.name_en, s.name_ar, s.icon
            FROM   seasons s
            JOIN   city_season cs ON cs.season_id = s.id
            WHERE  cs.city_id = ?
            ORDER BY s.id
        ");
        $stmtSeasons->execute([$cid]);
        $citySeasons = $stmtSeasons->fetchAll(PDO::FETCH_ASSOC);
        foreach ($citySeasons as &$cs) {
            $cs['name'] = translateField($cs, 'name');
        }
        unset($cs);

        jsonResponse('ok', [
            'type'              => 'city',
            'city'              => $city,
            'places'            => $places,
            'events'            => $events,
            'activities'        => $activities,
            'airport'           => $airportData,
            'trips'             => $trips,
            'seasons'           => $citySeasons,
            'related_cities'    => $relatedCities,
            'hotels_count'      => $hotelsCount,
            'restaurants_count' => $restCount,
        ]);
    }

    // ── 2. No city — search places & events ───────────────────
    $stmtPlaces = $pdo->prepare("
        SELECT p.placeID AS id,
               p.placeTitle_en, p.placeTitle_ar,
               p.placeCategory_en, p.placeCategory_ar,
               p.placeDesc_en AS description,
               p.ticketPrice AS price,
               p.placeImage AS image, p.latitude, p.longitude,
               c.id AS city_id, c.name_en AS city_name,
               COALESCE(r.name_en,'') AS region
        FROM   place p
        LEFT JOIN cities  c ON c.id = p.city_id
        LEFT JOIN regions r ON r.id = c.region_id
        WHERE  (p.placeTitle_en LIKE ? OR p.placeTitle_ar LIKE ?
             OR p.placeDesc_en LIKE ? OR p.placeDesc_ar LIKE ?
             OR p.placeLocation_en LIKE ? OR p.placeLocation_ar LIKE ?)
          AND  (p.is_deleted IS NULL OR p.is_deleted = 0)
        ORDER BY p.placeTitle_en
        LIMIT 12
    ");
    $stmtPlaces->execute([$like, $like, $like, $like, $like, $like]);
    $places = $stmtPlaces->fetchAll(PDO::FETCH_ASSOC);
    foreach ($places as &$p) {
        $p['id']           = (int)$p['id'];
        $p['city_id']      = $p['city_id'] ? (int)$p['city_id'] : null;
        $p['image_url']    = !empty($p['image']) ? baseUrl() . '/uploads/places/' . $p['image'] : null;
        $p['display_name'] = translateField($p, 'placeTitle');
        $p['name']         = $p['display_name'];
        $p['category']     = translateField($p, 'placeCategory') ?: ($p['category'] ?? '');
        $p['city_name']    = translateField($p, 'city_name') ?: ($p['city_name'] ?? '');
    }
    unset($p);

    $stmtEvents = $pdo->prepare("
        SELECT e.eventID AS id,
               e.eventTitle_en, e.eventTitle_ar,
               e.eventDesc_en AS description,
               e.startDate AS start_date, e.endDate AS end_date,
               e.ticketPrice AS price, e.image_url,
               c.id AS city_id, c.name_en AS city_name,
               COALESCE(r.name_en,'') AS region,
               s.name_en AS season, s.icon AS season_icon
        FROM   event e
        LEFT JOIN cities  c ON c.id = e.city_id
        LEFT JOIN regions r ON r.id = c.region_id
        LEFT JOIN seasons s ON s.id = e.season_id
        WHERE  (e.eventTitle_en LIKE ? OR e.eventTitle_ar LIKE ?
             OR e.eventDesc_en  LIKE ? OR e.eventDesc_ar  LIKE ?
             OR e.eventLocation_en LIKE ? OR e.eventLocation_ar LIKE ?)
          AND  (e.is_deleted IS NULL OR e.is_deleted = 0)
        ORDER BY e.startDate ASC
        LIMIT 8
    ");
    $stmtEvents->execute([$like, $like, $like, $like, $like, $like]);
    $events = $stmtEvents->fetchAll(PDO::FETCH_ASSOC);
    foreach ($events as &$ev) {
        $ev['id']           = (int)$ev['id'];
        $ev['display_name'] = translateField($ev, 'eventTitle');
        $ev['name']         = $ev['display_name'];
    }
    unset($ev);

    // Suggested cities
    $stmtCitySuggest = $pdo->prepare("
        SELECT c.id, c.name_en, c.name_ar, c.image_url, c.latitude, c.longitude,
               COALESCE(r.name_en,'') AS region,
               (SELECT COUNT(*) FROM place p WHERE p.city_id = c.id
                  AND (p.is_deleted IS NULL OR p.is_deleted = 0)) AS place_count
        FROM   cities c
        LEFT JOIN regions r ON r.id = c.region_id
        WHERE  (c.name_en LIKE ? OR c.name_ar LIKE ?)
          AND  (c.is_deleted IS NULL OR c.is_deleted = 0)
        LIMIT 8
    ");
    $stmtCitySuggest->execute([$like, $like]);
    $suggestedCities = $stmtCitySuggest->fetchAll(PDO::FETCH_ASSOC);
    foreach ($suggestedCities as &$sc) {
        $sc['id']           = (int)  $sc['id'];
        $sc['place_count']  = (int)  $sc['place_count'];
        $sc['latitude']     = $sc['latitude']  ? (float)$sc['latitude']  : null;
        $sc['longitude']    = $sc['longitude'] ? (float)$sc['longitude'] : null;
        $sc['display_name'] = translateField($sc, 'name');
        $sc['name']         = $sc['display_name'];
    }
    unset($sc);

    jsonResponse('ok', [
        'type'             => 'search',
        'query'            => $q,
        'city'             => null,
        'places'           => $places,
        'events'           => $events,
        'suggested_cities' => $suggestedCities,
    ]);

} catch (Throwable $e) {
    error_log('[api/search] ' . $e->getMessage());
    jsonResponse('error', ['message' => 'Server error. Please try again.'], 500);
}
