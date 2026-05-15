<?php
// ============================================================
// API: Regions — Smart Tourism KSA
// GET /api/regions.php  → all regions with city count
// Returns: { status: "ok", data: [...] }
// ============================================================
header('Content-Type: application/json; charset=utf-8');
header('X-Content-Type-Options: nosniff');

require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../config/database.php';

function jsonResponse(string $status, $data, int $code = 200): void {
    http_response_code($code);
    echo json_encode(['status' => $status, 'data' => $data],
        JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

try {
    $stmt = $pdo->query("
        SELECT r.id, r.name,
               COUNT(c.id) AS city_count
        FROM   regions r
        LEFT JOIN cities c ON c.region_id = r.id
        GROUP  BY r.id, r.name
        ORDER  BY r.name
    ");
    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
    foreach ($rows as &$r) { $r['id'] = (int)$r['id']; $r['city_count'] = (int)$r['city_count']; }
    jsonResponse('ok', $rows);
} catch (Throwable $e) {
    error_log('[api/regions] ' . $e->getMessage());
    jsonResponse('error', ['message' => 'Server error'], 500);
}
