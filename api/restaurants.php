<?php
// ============================================================
// API: Restaurants by City — Smart Tourism KSA
// GET /api/restaurants.php?city_id=1
// Returns: { status: "ok", data: [{id, name, cuisine, ...}] }
// ============================================================
header('Content-Type: application/json; charset=utf-8');
header('X-Content-Type-Options: nosniff');

require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/hotel_api.php';

function jsonResponse(string $status, $data, int $code = 200): void {
    http_response_code($code);
    echo json_encode(['status' => $status, 'data' => $data],
        JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

$cityId = isset($_GET['city_id']) ? (int)$_GET['city_id'] : 0;
if ($cityId <= 0) {
    jsonResponse('error', ['message' => 'city_id required'], 400);
}

try {
    $restaurants = getRestaurantsByCity($cityId, $pdo);
    jsonResponse('ok', $restaurants);
} catch (Throwable $e) {
    error_log('[api/restaurants] ' . $e->getMessage());
    jsonResponse('error', ['message' => 'Server error'], 500);
}
