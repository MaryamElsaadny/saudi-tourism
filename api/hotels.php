<?php
// ============================================================
// API: Hotels by City — Smart Tourism KSA
// GET /api/hotels.php?city_id=1
// Returns: { status: "ok", data: [{id, name, stars, ...}] }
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
    $hotels = getHotelsByCity($cityId, $pdo);
    jsonResponse('ok', $hotels);
} catch (Throwable $e) {
    error_log('[api/hotels] ' . $e->getMessage());
    jsonResponse('error', ['message' => 'Server error'], 500);
}
