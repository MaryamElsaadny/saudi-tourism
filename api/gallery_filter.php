<?php
// =============================================
// API: GET /api/gallery_filter.php
// Returns gallery photos filtered by city and/or category.
// =============================================
require_once dirname(__DIR__) . '/includes/functions.php';
require_once dirname(__DIR__) . '/includes/translations.php';
require_once dirname(__DIR__) . '/config/database.php';

header('Content-Type: application/json; charset=utf-8');

// Build valid category list from DB (lowercase keys)
$validCats = [];
try {
    $catRows = $pdo->query("SELECT name_en FROM categories")->fetchAll(PDO::FETCH_COLUMN);
    foreach ($catRows as $cn) {
        $validCats[] = strtolower($cn);
    }
} catch (Throwable $e) {
    $validCats = [];
}
$useDbCats = !empty($validCats);

try {
    $cityName = trim($_GET['city'] ?? '');
    $category = strtolower(trim($_GET['category'] ?? ''));

    if ($category !== '' && $useDbCats && !in_array($category, $validCats)) {
        $category = '';
    }

    $wheres = [];
    $params = [];

    if ($category !== '') {
        $wheres[] = 'LOWER(p.category) = ?';
        $params[] = $category;
    }

    if ($cityName !== '') {
        // city name stored as name_en in aaasudi schema
        $cityStmt = $pdo->prepare("SELECT id FROM cities WHERE name_en = ? LIMIT 1");
        $cityStmt->execute([$cityName]);
        $cityId = $cityStmt->fetchColumn();

        if ($cityId) {
            $wheres[] = 'pl.city_id = ?';
            $params[] = $cityId;
        } else {
            echo json_encode([
                'success'   => true,
                'photos'    => [],
                'count'     => 0,
                'cityFound' => false,
            ], JSON_UNESCAPED_UNICODE);
            exit;
        }
    }

    $whereSQL = count($wheres) > 0 ? 'WHERE ' . implode(' AND ', $wheres) : '';
    $joinType = ($cityName !== '') ? 'INNER' : 'LEFT';

    $sql = "
        SELECT
            p.*,
            p.photoID,
            p.photoFile,
            p.category,
            p.placeID,
            p.trip_id,
            pl.placeTitle_en,
            pl.placeTitle_ar,
            gt.tripTitle_en,
            gt.tripTitle_ar,
            gt.tripID AS gTripID
        FROM photo p
        {$joinType} JOIN place     pl ON pl.placeID = p.placeID
        LEFT JOIN  grouptrip gt ON gt.tripID  = p.trip_id
        {$whereSQL}
        ORDER BY p.photoID DESC
    ";

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $base = baseUrl();
    $photos = [];

    foreach ($rows as $row) {
        $placeTitle = translateField($row, 'placeTitle');
        $tripTitle  = translateField($row, 'tripTitle');
        $locTitle = localizedPhotoTitle($row);
        $photos[] = [
            'photoID'    => (int) $row['photoID'],
            'title'      => $locTitle !== '' ? $locTitle : ($placeTitle !== '' ? $placeTitle : t('gallery_default_title')),
            'photoFile'  => $row['photoFile'],
            'photoUrl'   => $base . '/uploads/photos/' . $row['photoFile'],
            'category'   => $row['category'] ?? 'general',
            'photoDesc'  => localizedPhotoDescription($row),
            'placeID'    => $row['placeID']   ? (int) $row['placeID']  : null,
            'placeTitle' => $placeTitle ?: null,
            'tripID'     => $row['trip_id']   ? (int) $row['trip_id']  : null,
            'gTripID'    => $row['gTripID']   ? (int) $row['gTripID']  : null,
            'tripTitle'  => $tripTitle ?: null,
        ];
    }

    echo json_encode([
        'success'   => true,
        'photos'    => $photos,
        'count'     => count($photos),
        'cityFound' => true,
    ], JSON_UNESCAPED_UNICODE);

} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
}
