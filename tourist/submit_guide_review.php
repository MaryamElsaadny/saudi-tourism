<?php
/**
 * submit_guide_review.php
 * AJAX endpoint — tourist submits or updates a review for a guide.
 * Returns JSON {success, message}.
 */
ob_start();
error_reporting(E_ALL);
ini_set('display_errors', 0);

require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../config/database.php';

ob_clean();
header('Content-Type: application/json; charset=utf-8');

// ── Auth guard: only logged-in tourists ──────────────────────────────────
if (!isLoggedIn() || getUserRole() !== 'tourist') {
    echo json_encode(['success' => false, 'message' => 'You must be logged in as a tourist to submit a review.']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed.']);
    exit;
}

// ── Validate input ────────────────────────────────────────────────────────
$guideID   = isset($_POST['guide_id']) ? intval($_POST['guide_id'])      : 0;
$body      = isset($_POST['body'])     ? trim($_POST['body'])             : '';
$rating    = isset($_POST['rating'])   ? max(1, min(5, intval($_POST['rating']))) : 5;
$touristID = (int) getUserId();

if ($guideID <= 0) {
    echo json_encode(['success' => false, 'message' => 'Invalid guide ID.']);
    exit;
}
if (strlen($body) < 3) {
    echo json_encode(['success' => false, 'message' => 'Review must be at least 3 characters long.']);
    exit;
}

// ── Verify guide exists and is active ────────────────────────────────────
try {
    $chk = $pdo->prepare("SELECT tourID FROM tourguide WHERE tourID = ? AND tourState = 'active' LIMIT 1");
    $chk->execute([$guideID]);
    if (!$chk->fetch()) {
        echo json_encode(['success' => false, 'message' => 'Guide not found.']);
        exit;
    }
} catch (PDOException $e) {
    error_log('[submit_guide_review] guide check: ' . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Database error. Please try again.']);
    exit;
}

// ── Insert or update review ───────────────────────────────────────────────
try {
    $exists = $pdo->prepare("
        SELECT reviewID FROM tourguidereview
        WHERE tourID = ? AND touristID = ? LIMIT 1
    ");
    $exists->execute([$guideID, $touristID]);
    $existingRow = $exists->fetch();

    if ($existingRow) {
        // Update existing review
        $pdo->prepare("
            UPDATE tourguidereview
            SET reviewBody = ?, rating = ?, reviewDate = CURDATE()
            WHERE reviewID = ?
        ")->execute([$body, $rating, $existingRow['reviewID']]);
        $msg = 'Your review has been updated!';
    } else {
        // Insert new review
        $pdo->prepare("
            INSERT INTO tourguidereview (tourID, touristID, reviewBody, rating, reviewDate)
            VALUES (?, ?, ?, ?, CURDATE())
        ")->execute([$guideID, $touristID, $body, $rating]);
        $msg = 'Thank you! Your review has been submitted.';
    }

    echo json_encode(['success' => true, 'message' => $msg]);

} catch (PDOException $e) {
    error_log('[submit_guide_review] insert/update: ' . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Database error while saving your review.']);
}
