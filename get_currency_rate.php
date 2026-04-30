<?php
ob_start();
error_reporting(0);
if (session_status() === PHP_SESSION_NONE) { session_start(); }
header('Content-Type: application/json; charset=utf-8');

$allowed = ['SAR', 'USD', 'EUR', 'EGP'];
$code = (isset($_SESSION['currency']) && in_array($_SESSION['currency'], $allowed, true)) ? $_SESSION['currency'] : 'SAR';
$rate = 1.0;
$symbol = 'SAR';

try {
    require_once __DIR__ . '/config/database.php';
    $stmt = $pdo->prepare('SELECT code, symbol, rate FROM currencies WHERE code = ? LIMIT 1');
    $stmt->execute([$code]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    if ($row) {
        $code = $row['code'];
        $symbol = $row['symbol'];
        $rate = (float) $row['rate'];
    }
} catch (Throwable $e) {
    $code = 'SAR'; $symbol = 'SAR'; $rate = 1.0;
}

ob_end_clean();
echo json_encode(['success' => true, 'code' => $code, 'symbol' => $symbol, 'rate' => $rate], JSON_UNESCAPED_UNICODE);
