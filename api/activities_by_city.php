<?php
// =============================================
// API: GET /api/activities_by_city.php
// Returns activities filtered by city name.
// =============================================
require_once dirname(__DIR__) . '/includes/functions.php';
require_once dirname(__DIR__) . '/includes/translations.php';
require_once dirname(__DIR__) . '/config/database.php';

header('Content-Type: application/json; charset=utf-8');

try {
    $cityName = trim($_GET['city'] ?? '');

    if ($cityName !== '') {
        // city stored as name_en in aaasudi schema
        $cityStmt = $pdo->prepare("SELECT id FROM cities WHERE name_en = ? LIMIT 1");
        $cityStmt->execute([$cityName]);
        $cityId = $cityStmt->fetchColumn();

        if ($cityId) {
            $stmt = $pdo->prepare("
                SELECT id, name_en, name_ar FROM activities
                WHERE city_id = ? AND (is_deleted IS NULL OR is_deleted = 0)
                ORDER BY name_en ASC
            ");
            $stmt->execute([$cityId]);
        } else {
            $stmt = $pdo->query("
                SELECT id, name_en, name_ar FROM activities
                WHERE (is_deleted IS NULL OR is_deleted = 0)
                ORDER BY name_en ASC
            ");
        }
    } else {
        $stmt = $pdo->query("
            SELECT id, name_en, name_ar FROM activities
            WHERE (is_deleted IS NULL OR is_deleted = 0)
            ORDER BY name_en ASC
        ");
    }

    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
    $activities = array_map(fn($r) => [
        'id'   => (int)$r['id'],
        'name' => translateField($r, 'name'),
    ], $rows);

    echo json_encode(['success' => true, 'activities' => $activities], JSON_UNESCAPED_UNICODE);

} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
}
