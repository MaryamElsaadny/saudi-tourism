<?php
// =============================================
// Recommendation Engine — Smart Tourism KSA
// File: includes/recommendations.php
//
// Scoring rules (per trip):
//   Category match  → +3 points  (per matched sub-category token)
//   City match      → +2 points
//   Budget match    → +2 points  (trip price ≤ parsed upper budget limit)
//   Activity match  → +1 point   (keyword in title OR description)
//
// Only trips with score > 0 are returned, ordered DESC by score.
//
// PDO NOTE: Named parameters may only appear ONCE per prepared statement
// when ATTR_EMULATE_PREPARES = false (the project default).
// The score expression is therefore computed in a subquery so each
// parameter is bound exactly once.
// =============================================

/**
 * parseBudgetUpperLimit
 *
 * Converts budget strings like "2000 - 5000 SR" or "10000+ SR"
 * into a numeric upper limit for SQL comparison.
 *
 *   "500 - 1000 SR"  → 1000.0
 *   "10000+ SR"      → 99999.0
 *   "500"            → 500.0
 *   ""               → 0.0
 */
function parseBudgetUpperLimit(string $raw): float
{
    $raw = trim($raw);
    if ($raw === '')
        return 0.0;

    // Strip non-numeric suffix (SR, SAR, etc.)
    $clean = preg_replace('/[A-Za-z]+/', '', $raw);

    // "10000+" → treat as very high budget
    if (str_contains($clean, '+')) {
        return 99999.0;
    }

    // "500 - 1000" → take the upper (right) value
    if (str_contains($clean, '-')) {
        $parts = explode('-', $clean);
        $upper = (float) trim(end($parts));
        return $upper > 0 ? $upper : 0.0;
    }

    return (float) $clean;
}

/**
 * getRecommendedTrips
 *
 * Returns an array of approved trips scored against the tourist's preferences,
 * ordered highest-score first.  Each row includes `rec_score`.
 *
 * IMPORTANT — PDO parameter uniqueness:
 *   PDO with EMULATE_PREPARES=false requires each named placeholder to appear
 *   exactly once in the SQL string.  We achieve this by wrapping the scored
 *   SELECT in a subquery (derived table `s`) and filtering on the alias in
 *   the outer WHERE — the parameters are bound to the inner query only.
 *
 * @param  PDO $pdo
 * @param  int $touristID
 * @return array
 */
function getRecommendedTrips(PDO $pdo, int $touristID): array
{
    // ------------------------------------------------------------------
    // STEP 1 — Load the tourist's single preference row
    // Safe: tries with PrefSeason first, falls back without if column missing
    // ------------------------------------------------------------------
    $prefs = null;
    try {
        $prefStmt = $pdo->prepare("
            SELECT PrefCategory, PrefCity, PrefActivity, PrefBudgetLimit, PrefSeason
            FROM   preferences
            WHERE  touristID = :tid
            ORDER  BY prefID DESC
            LIMIT  1
        ");
        $prefStmt->execute([':tid' => $touristID]);
        $prefs = $prefStmt->fetch(PDO::FETCH_ASSOC);
    } catch (Throwable $e) {
        // PrefSeason column probably missing — retry without it
        error_log('[Recommendations] PrefSeason missing, retrying without it: ' . $e->getMessage());
        try {
            $prefStmt = $pdo->prepare("
                SELECT PrefCategory, PrefCity, PrefActivity, PrefBudgetLimit
                FROM   preferences
                WHERE  touristID = :tid
                ORDER  BY prefID DESC
                LIMIT  1
            ");
            $prefStmt->execute([':tid' => $touristID]);
            $row = $prefStmt->fetch(PDO::FETCH_ASSOC);
            $prefs = $row ? array_merge($row, ['PrefSeason' => '']) : null;
        } catch (Throwable $e2) {
            error_log('[Recommendations] preferences fetch failed: ' . $e2->getMessage());
            return [];
        }
    }

    if (!$prefs) {
        return [];
    }

    // ------------------------------------------------------------------
    // STEP 2 — Parse & sanitise
    // ------------------------------------------------------------------

    // Split "Nature & Desert" or "nature&desert" on '&', trim whitespace
    $rawCategory = trim($prefs['PrefCategory'] ?? '');
    $categories = array_values(array_filter(
        array_map('trim', explode('&', $rawCategory)),
        fn($c) => $c !== ''
    ));

    $prefCity = trim($prefs['PrefCity'] ?? '');
    $prefActivity = trim($prefs['PrefActivity'] ?? '');
    $prefBudget = parseBudgetUpperLimit($prefs['PrefBudgetLimit'] ?? '');
    $prefSeason = trim($prefs['PrefSeason'] ?? '');

    // Resolve season → list of city IDs for +2 bonus scoring
    $seasonCityIds = [];
    if ($prefSeason !== '') {
        try {
            $sStmt = $pdo->prepare("
                SELECT cs.city_id FROM city_season cs
                JOIN   seasons s ON s.id = cs.season_id
                WHERE  s.name_en = ?
            ");
            $sStmt->execute([$prefSeason]);
            $seasonCityIds = $sStmt->fetchAll(PDO::FETCH_COLUMN);
        } catch (Throwable $e) {
            $seasonCityIds = [];
        }
    }

    if (empty($categories) && $prefCity === '' && $prefActivity === '' && $prefBudget <= 0 && empty($seasonCityIds)) {
        return [];
    }

    // ------------------------------------------------------------------
    // STEP 3 — Build score expression & parameter bag
    //
    //  Each named placeholder appears ONCE in the inner query.
    //  The outer query references the `rec_score` alias — no re-binding.
    // ------------------------------------------------------------------
    $scoreExpr = '0';
    $params = [];

    // Category match: +3 per matching token (search both en and ar)
    foreach ($categories as $i => $cat) {
        $key    = ':cat' . $i;
        $keyAr  = ':catar' . $i;
        $params[$key]   = '%' . $cat . '%';
        $params[$keyAr] = '%' . $cat . '%';
        $scoreExpr .= " + (CASE WHEN LOWER(t.category_en) LIKE LOWER($key) OR LOWER(t.category_ar) LIKE LOWER($keyAr) THEN 3 ELSE 0 END)";
    }

    // Season match: +2 when trip's city_id is in preferred season's city list
    if (!empty($seasonCityIds)) {
        $inList = implode(',', array_map('intval', $seasonCityIds));
        // Use literal IN list (safe — all are intval'd integers)
        $scoreExpr .= " + (CASE WHEN t.city_id IN ($inList) THEN 2 ELSE 0 END)";
    }

    // City match: +2 — check city_id FK first, fall back to location_en text
    if ($prefCity !== '') {
        $params[':city']     = '%' . $prefCity . '%';
        $params[':cityname'] = $prefCity;
        $scoreExpr .= " + (CASE WHEN (t.location_en LIKE :city
            OR t.city_id = (SELECT id FROM cities WHERE name_en = :cityname LIMIT 1)
        ) THEN 2 ELSE 0 END)";
    }

    // Budget match: +2 when price ≤ parsed upper limit
    if ($prefBudget > 0) {
        $params[':budget'] = $prefBudget;
        $scoreExpr .= " + (CASE WHEN t.price <= :budget THEN 2 ELSE 0 END)";
    }

    // Activity match: +1 when keyword found in title_en or description_en
    if ($prefActivity !== '') {
        $params[':act']  = '%' . $prefActivity . '%';
        $params[':act2'] = '%' . $prefActivity . '%';
        $scoreExpr .= " + (CASE WHEN (t.title_en LIKE :act OR t.description_en LIKE :act2) THEN 1 ELSE 0 END)";
    }

    // ------------------------------------------------------------------
    // STEP 4 — Wrap in derived table so each parameter is used only once.
    //
    //  Inner query   → computes rec_score (parameters bound here)
    //  Outer query   → filters  score > 0, orders, limits
    //  City-strict   → when PrefCity is set, ONLY trips for that city
    //  No parameter  appears in both inner and outer SQL strings.
    // ------------------------------------------------------------------
    $innerSQL = "
        SELECT
            t.id,
            t.title_en,   t.title_ar,
            t.description_en, t.description_ar,
            t.location_en, t.location_ar,
            t.image,
            t.category_en, t.category_ar,
            t.status_en,  t.status_ar,
            t.price,
            t.start_date,
            t.end_date,
            t.max_participants,
            t.current_participants,
            t.guide_id,
            t.city_id,
            t.latitude,
            t.longitude,
            t.created_at,
            g.tourName  AS guide_name,
            g.tourPhoto AS guide_photo,
            ($scoreExpr) AS rec_score
        FROM  trips t
        LEFT  JOIN tourguide g ON g.tourID = t.guide_id
        WHERE (t.status_moderation = 'approved' OR t.status_moderation IS NULL)
    ";

    // City-strict outer filter: when a preferred city is set,
    // show ONLY trips that match that city (by location text or city_id FK).
    // This prevents unrelated-city trips from leaking in via category match alone.
    $outerWhere = 'scored.rec_score > 0';
    if ($prefCity !== '') {
        // Resolve city name to ID for the outer filter (safe literal int)
        $cityIdVal = 0;
        try {
            $cStmt = $pdo->prepare("SELECT id FROM cities WHERE name_en = ? LIMIT 1");
            $cStmt->execute([$prefCity]);
            $cityIdVal = (int) ($cStmt->fetchColumn() ?: 0);
        } catch (Throwable $e) {
            $cityIdVal = 0;
        }

        $cityLike = '%' . addslashes($prefCity) . '%';
        $cityLikeQ = $pdo->quote($cityLike);
        $cityIdLit = $cityIdVal > 0 ? $cityIdVal : 'NULL';

        $outerWhere .= " AND (
            scored.location_en LIKE $cityLikeQ
            OR scored.city_id = $cityIdLit
        )";
    }

    $sql = "
        SELECT * FROM ($innerSQL) AS scored
        WHERE  $outerWhere
        ORDER  BY scored.rec_score DESC, scored.start_date ASC
        LIMIT  12
    ";

    // ------------------------------------------------------------------
    // STEP 5 — Execute
    // ------------------------------------------------------------------
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $trips = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // ------------------------------------------------------------------
    // STEP 6 — Annotate rows with computed helper fields
    // ------------------------------------------------------------------
    $base = baseUrl();
    $today = date('Y-m-d');

    foreach ($trips as &$trip) {
        if ($trip['start_date'] > $today) {
            $trip['status'] = 'upcoming';
        } elseif ($trip['end_date'] < $today) {
            $trip['status'] = 'finished';
        } else {
            $trip['status'] = 'active';
        }

        $trip['image_url'] = !empty($trip['image'])
            ? $base . '/uploads/trips/' . $trip['image']
            : null;

        $trip['price'] = (float) $trip['price'];
        $trip['rec_score'] = (int) $trip['rec_score'];
        $trip['max_participants'] = (int) $trip['max_participants'];
        $trip['current_participants'] = (int) $trip['current_participants'];
    }
    unset($trip);

    return $trips;
}


/**
 * getUserPreferences
 *
 * Returns the tourist's single (newest) preference row, or null.
 */
function getUserPreferences(PDO $pdo, int $touristID): ?array
{
    $stmt = $pdo->prepare("
        SELECT * FROM preferences
        WHERE  touristID = :tid
        ORDER  BY prefID DESC
        LIMIT  1
    ");
    $stmt->execute([':tid' => $touristID]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    return $row ?: null;
}


/**
 * getUserPreferenceSummary
 *
 * Human-readable summary: "Adventure · Jeddah · Hiking"
 */
function getUserPreferenceSummary(PDO $pdo, int $touristID): ?string
{
    $prefs = getUserPreferences($pdo, $touristID);
    if (!$prefs)
        return null;

    $parts = [];

    if (!empty($prefs['PrefCategory'])) {
        $cats = array_map('trim', explode('&', $prefs['PrefCategory']));
        $cats = array_map('ucwords', $cats);
        $parts[] = implode(' & ', $cats);
    }
    if (!empty($prefs['PrefCity'])) {
        $parts[] = $prefs['PrefCity'];
    }
    if (!empty($prefs['PrefActivity'])) {
        $parts[] = $prefs['PrefActivity'];
    }

    return $parts ? implode(' · ', $parts) : null;
}
