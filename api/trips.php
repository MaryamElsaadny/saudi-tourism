<?php
// =============================================
// API: GET /api/trips.php
// Filters: ?search= &category=(id or string) &status=
// Supports legacy single-column trips and bilingual (title_en/ar, etc.)
// =============================================
require_once dirname(__DIR__) . '/includes/functions.php';
require_once dirname(__DIR__) . '/includes/translations.php';
require_once dirname(__DIR__) . '/config/database.php';

header('Content-Type: application/json; charset=utf-8');

function getTripStatus(string $start, string $end): string
{
    $today = date('Y-m-d');
    if ($start > $today) {
        return 'upcoming';
    }
    if ($end < $today) {
        return 'finished';
    }
    return 'active';
}

try {
    $search   = trim($_GET['search'] ?? '');
    $category = trim($_GET['category'] ?? '');
    $status   = strtolower(trim($_GET['status'] ?? ''));

    $bi = pdo_has_column($pdo, 'trips', 'title_en');

    $wheres = ["t.status_moderation = 'approved'"];
    if (pdo_has_column($pdo, 'trips', 'is_deleted')) {
        $wheres[] = '(t.is_deleted IS NULL OR t.is_deleted = 0)';
    }
    $params = [];

    // ---- Search (bilingual or legacy) ----
    if ($search !== '') {
        $like = '%' . $search . '%';
        if ($bi) {
            $wheres[] = '(t.title_en LIKE ? OR t.title_ar LIKE ? OR t.location_en LIKE ? OR t.location_ar LIKE ? OR g.tourName LIKE ?)';
            array_push($params, $like, $like, $like, $like, $like);
        } else {
            $wheres[] = '(t.title LIKE ? OR t.location LIKE ? OR g.tourName LIKE ?)';
            array_push($params, $like, $like, $like);
        }
    }

    // ---- Category (dropdown sends numeric id) ----
    if ($category !== '' && $category !== 'all' && is_numeric($category)) {
        $catId = (int) $category;
        $catStmt = $pdo->prepare('SELECT name_en, name_ar FROM categories WHERE id = ? LIMIT 1');
        $catStmt->execute([$catId]);
        $catRow = $catStmt->fetch(PDO::FETCH_ASSOC) ?: ['name_en' => '', 'name_ar' => ''];
        $nameEn  = $catRow['name_en'] ?? '';
        $nameAr  = $catRow['name_ar'] ?? '';

        if ($bi) {
            $placeHasCatId   = pdo_has_column($pdo, 'place', 'category_id');
            $placeHasCatEn   = pdo_has_column($pdo, 'place', 'placeCategory_en');
            if ($placeHasCatId) {
                $subPlace = 'SELECT DISTINCT p.city_id FROM place p WHERE (p.is_deleted IS NULL OR p.is_deleted=0) AND p.category_id = ?';
            } elseif ($placeHasCatEn) {
                $subPlace = 'SELECT DISTINCT p.city_id FROM place p WHERE (p.is_deleted IS NULL OR p.is_deleted=0) AND (LOWER(p.placeCategory_en) LIKE CONCAT("%", LOWER(?), "%") OR LOWER(IFNULL(p.placeCategory_ar,"")) LIKE CONCAT("%", LOWER(?), "%"))';
            } else {
                $subPlace = 'SELECT DISTINCT p.city_id FROM place p WHERE (p.is_deleted IS NULL OR p.is_deleted=0) AND LOWER(p.placeCategory) LIKE CONCAT("%", LOWER(?), "%")';
            }

            $wheres[] = '(
                t.category_en = ? OR t.category_ar = ?
                OR LOWER(TRIM(t.category_en)) = LOWER(TRIM(?))
                OR LOWER(TRIM(t.category_ar)) = LOWER(TRIM(?))
                OR t.city_id IN (' . $subPlace . ')
            )';
            array_push($params, $nameEn, $nameAr, $nameEn, $nameAr);
            if ($placeHasCatId) {
                $params[] = $catId;
            } elseif ($placeHasCatEn) {
                $params[] = $nameEn;
                $params[] = $nameAr;
            } else {
                $params[] = $nameEn;
            }
        } else {
            $wheres[] = '(t.category = ? OR LOWER(t.category) = LOWER(?) OR t.city_id IN (
                SELECT DISTINCT p.city_id FROM place p
                WHERE (p.is_deleted IS NULL OR p.is_deleted=0)
                  AND (LOWER(p.placeCategory) = LOWER(?) OR LOWER(p.placeCategory) LIKE ?)
            ))';
            array_push($params, $nameEn, $nameEn, $nameEn, '%' . strtolower($nameEn) . '%');
        }
    } elseif ($category !== '' && $category !== 'all') {
        if ($bi) {
            $wheres[] = '(t.category_en = ? OR t.category_ar = ? OR LOWER(t.category_en) = LOWER(?))';
            array_push($params, $category, $category, $category);
        } else {
            $wheres[] = 't.category = ?';
            $params[]  = $category;
        }
    }

    // ---- Status (date-based) ----
    if ($status === 'upcoming') {
        $wheres[] = 't.start_date > CURDATE()';
    } elseif ($status === 'active') {
        $wheres[] = 't.start_date <= CURDATE() AND t.end_date >= CURDATE()';
    } elseif ($status === 'finished') {
        $wheres[] = 't.end_date < CURDATE()';
    }

    $whereSQL = 'WHERE ' . implode(' AND ', $wheres);

    if ($bi) {
        $sql = "
            SELECT
                t.id,
                t.title_en, t.title_ar,
                t.description_en, t.description_ar,
                t.location_en, t.location_ar,
                t.image,
                t.category_en, t.category_ar,
                t.price,
                t.start_date, t.end_date,
                t.max_participants, t.current_participants,
                t.guide_id,
                t.latitude, t.longitude,
                t.created_at,
                g.tourName  AS guide_name,
                g.tourPhoto AS guide_photo
            FROM trips t
            LEFT JOIN tourguide g ON g.tourID = t.guide_id
            {$whereSQL}
            ORDER BY
                CASE
                    WHEN t.start_date > CURDATE() THEN 0
                    WHEN t.start_date <= CURDATE() AND t.end_date >= CURDATE() THEN 1
                    ELSE 2
                END,
                t.start_date ASC
        ";
    } else {
        $sql = "
            SELECT
                t.id,
                t.title, t.description, t.location, t.image, t.category,
                t.price, t.start_date, t.end_date,
                t.max_participants, t.current_participants,
                t.guide_id, t.latitude, t.longitude, t.created_at,
                g.tourName  AS guide_name,
                g.tourPhoto AS guide_photo
            FROM trips t
            LEFT JOIN tourguide g ON g.tourID = t.guide_id
            {$whereSQL}
            ORDER BY
                CASE
                    WHEN t.start_date > CURDATE() THEN 0
                    WHEN t.start_date <= CURDATE() AND t.end_date >= CURDATE() THEN 1
                    ELSE 2
                END,
                t.start_date ASC
        ";
    }

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $trips = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $base = baseUrl();
    $lang  = currentLang();

    foreach ($trips as &$trip) {
        $trip['status'] = getTripStatus($trip['start_date'], $trip['end_date']);

        if ($bi) {
            $trip['title']    = translateField($trip, 'title', $lang);
            $trip['location'] = translateField($trip, 'location', $lang);
            $trip['category'] = translateField($trip, 'category', $lang);
        } else {
            $trip['title']    = (string) ($trip['title'] ?? '');
            $trip['location'] = (string) ($trip['location'] ?? '');
            $trip['category'] = (string) ($trip['category'] ?? '');
        }

        $trip['image_url'] = !empty($trip['image'])
            ? $base . '/uploads/trips/' . $trip['image']
            : null;

        $trip['guide_photo_url'] = !empty($trip['guide_photo'])
            ? $base . '/uploads/profiles/' . $trip['guide_photo']
            : null;

        $startTs = strtotime($trip['start_date']);
        $endTs   = strtotime($trip['end_date']);
        $nowTs   = time();

        if ($trip['status'] === 'upcoming') {
            $trip['countdown_seconds'] = max(0, $startTs - $nowTs);
            $trip['countdown_label']   = t('trips_cd_starts');
        } elseif ($trip['status'] === 'active') {
            $trip['countdown_seconds'] = max(0, $endTs - $nowTs + 86400);
            $trip['countdown_label']   = t('trips_cd_ends');
        } else {
            $trip['countdown_seconds'] = 0;
            $trip['countdown_label']   = t('trips_cd_finished');
        }

        $trip['price']                = (float) ($trip['price'] ?? 0);
        $trip['max_participants']     = (int) ($trip['max_participants'] ?? 0);
        $trip['current_participants'] = (int) ($trip['current_participants'] ?? 0);

        // Strip raw bilingual keys from JSON to keep payload small / avoid duplicate keys
        foreach (['title_en', 'title_ar', 'description_en', 'description_ar', 'location_en', 'location_ar', 'category_en', 'category_ar'] as $k) {
            unset($trip[$k]);
        }
    }
    unset($trip);

    echo json_encode(['success' => true, 'trips' => $trips], JSON_UNESCAPED_UNICODE);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
}
