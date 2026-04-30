<?php
// =============================================
// set_currency.php — Save selected currency to session
// =============================================

require_once __DIR__ . '/includes/functions.php';

header('Content-Type: application/json');

// Only accept POST requests
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed.']);
    exit;
}

$allowed = ['SAR', 'USD', 'EUR', 'EGP'];
$currency = isset($_POST['currency']) ? strtoupper(trim($_POST['currency'])) : '';

if (!in_array($currency, $allowed, true)) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Invalid currency code.']);
    exit;
}

$_SESSION['currency'] = $currency;
echo json_encode(['success' => true, 'currency' => $currency]);
