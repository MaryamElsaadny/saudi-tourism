<?php
// =============================================
// API: GET /api/trips_by_city.php
// Returns grouptrip trips filtered by city_id.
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
            SELECT tripID AS id, tripTitle_en, tripTitle_ar
            FROM grouptrip
            WHERE is_deleted = 0
              AND (city_id = ? OR city_id IS NULL)
            ORDER BY tripTitle_en ASC
        ");
        $stmt->execute([$cityId]);
    } else {
        $stmt = $pdo->query("
            SELECT tripID AS id, tripTitle_en, tripTitle_ar
            FROM grouptrip
            WHERE is_deleted = 0
            ORDER BY tripTitle_en ASC
        ");
    }

    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
    $trips = array_map(fn($r) => [
        'id'    => (int)$r['id'],
        'title' => translateField($r, 'tripTitle'),
    ], $rows);

    echo json_encode(['success' => true, 'trips' => $trips], JSON_UNESCAPED_UNICODE);

} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
}
