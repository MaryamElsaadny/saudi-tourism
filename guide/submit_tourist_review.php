<?php
/**
 * guide/submit_tourist_review.php
 * AJAX — guide submits or updates a review for ANY tourist (no trip restriction).
 * Returns JSON {success, message, reviewID?}
 */
ob_start();
error_reporting(E_ALL);
ini_set('display_errors', 0);
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../config/database.php';

ob_clean();
header('Content-Type: application/json; charset=utf-8');

if (!isLoggedIn() || getUserRole() !== 'guide') {
    echo json_encode(['success' => false, 'message' => 'You must be logged in as a guide.']);
    exit;
}
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed.']);
    exit;
}

$guideID   = (int)getUserId();
$touristID = (int)($_POST['tourist_id'] ?? 0);
$body      = trim($_POST['body'] ?? '');
$rating    = max(1, min(5, (int)($_POST['rating'] ?? 5)));

if ($touristID <= 0) {
    echo json_encode(['success' => false, 'message' => 'Invalid tourist ID.']);
    exit;
}
if (strlen($body) < 3) {
    echo json_encode(['success' => false, 'message' => 'Review must be at least 3 characters.']);
    exit;
}

// Verify tourist exists
$chk = $pdo->prepare("SELECT touristID FROM tourist WHERE touristID = ? LIMIT 1");
$chk->execute([$touristID]);
if (!$chk->fetch()) {
    echo json_encode(['success' => false, 'message' => 'Tourist not found.']);
    exit;
}

try {
    $exists = $pdo->prepare("SELECT reviewID FROM touristreview WHERE guideID = ? AND touristID = ? LIMIT 1");
    $exists->execute([$guideID, $touristID]);
    $existingRow = $exists->fetch();

    if ($existingRow) {
        $pdo->prepare("UPDATE touristreview SET rating=?, reviewBody=?, reviewDate=CURDATE() WHERE reviewID=?")
            ->execute([$rating, $body, $existingRow['reviewID']]);
        $reviewID = $existingRow['reviewID'];
        $msg = 'Your review has been updated!';
    } else {
        $pdo->prepare("INSERT INTO touristreview (guideID, touristID, rating, reviewBody, reviewDate) VALUES (?,?,?,?,CURDATE())")
            ->execute([$guideID, $touristID, $rating, $body]);
        $reviewID = (int)$pdo->lastInsertId();
        $msg = 'Review submitted successfully!';
    }
    echo json_encode(['success' => true, 'message' => $msg, 'reviewID' => $reviewID, 'rating' => $rating, 'body' => $body]);
} catch (PDOException $e) {
    error_log('[submit_tourist_review] ' . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
}
