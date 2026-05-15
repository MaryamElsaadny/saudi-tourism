<?php
// =============================================
// API: GET /api/places_by_city.php
// Returns places filtered by city_id.
// =============================================
require_once dirname(__DIR__) . '/includes/functions.php';
require_once dirname(__DIR__) . '/includes/translations.php';
require_once dirname(__DIR__) . '/config/database.php';

header('Content-Type: application/json; charset=utf-8');

try {
    $cityId = isset($_GET['city_id']) && is_numeric($_GET['city_id'])
        ? (int) $_GET['city_id']
        : 0;

    if ($cityId > 0) {
        $stmt = $pdo->prepare("
            SELECT placeID, placeTitle_en, placeTitle_ar
            FROM place
            WHERE city_id = ? AND is_deleted = 0
            ORDER BY placeTitle_en ASC
        ");
        $stmt->execute([$cityId]);
    } else {
        $stmt = $pdo->query("
            SELECT placeID, placeTitle_en, placeTitle_ar
            FROM place
            WHERE is_deleted = 0
            ORDER BY placeTitle_en ASC
        ");
    }

    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
    $places = array_map(fn($r) => [
        'placeID'    => (int)$r['placeID'],
        'placeTitle' => translateField($r, 'placeTitle'),
    ], $rows);

    echo json_encode(['success' => true, 'places' => $places], JSON_UNESCAPED_UNICODE);

} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
}
