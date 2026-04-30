<?php
/**
 * invite_friend.php — AJAX endpoint
 * Saves a friend invitation to the trip_members table.
 * Email sending is attempted but failure is silent (expected on localhost).
 */
ob_start();
error_reporting(E_ALL);
ini_set('display_errors', 0); // Never leak errors into JSON output

require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../config/database.php';

ob_clean();
header('Content-Type: application/json; charset=utf-8');

// Only accept POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed.']);
    exit;
}

// Must be logged in as tourist
if (!isLoggedIn() || getUserRole() !== 'tourist') {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Please log in to send invitations.']);
    exit;
}

// Validate input
$tripID = isset($_POST['trip_id']) ? intval($_POST['trip_id']) : 0;
$email  = isset($_POST['email'])   ? trim($_POST['email'])    : '';

if ($tripID <= 0) {
    echo json_encode(['success' => false, 'message' => 'Invalid trip. Please refresh and try again.']);
    exit;
}

if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
    echo json_encode(['success' => false, 'message' => 'Please enter a valid email address.']);
    exit;
}

// Verify this trip belongs to the logged-in tourist (security check)
try {
    $stmt = $pdo->prepare("SELECT tripID FROM privatetrip WHERE tripID = ? AND touristID = ?");
    $stmt->execute([$tripID, getUserId()]);
    if (!$stmt->fetch()) {
        echo json_encode(['success' => false, 'message' => 'Trip not found or access denied.']);
        exit;
    }
} catch (Throwable $e) {
    error_log('[invite_friend] ownership check failed: ' . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Something went wrong. Please try again.']);
    exit;
}

// Ensure trip_members table exists
try {
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS `trip_members` (
            `id`         INT          NOT NULL AUTO_INCREMENT,
            `trip_id`    INT          NOT NULL,
            `user_email` VARCHAR(255) NOT NULL,
            `status`     ENUM('pending','accepted') NOT NULL DEFAULT 'pending',
            `created_at` TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (`id`),
            UNIQUE KEY `uq_trip_email` (`trip_id`, `user_email`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
    ");
} catch (Throwable $e) {
    // Table may already exist with a slight schema difference — that's fine
}

// Insert invitation (with duplicate detection)
try {
    $stmt = $pdo->prepare(
        "INSERT INTO trip_members (trip_id, user_email, status, created_at)
         VALUES (?, ?, 'pending', NOW())"
    );
    $stmt->execute([$tripID, $email]);

} catch (PDOException $e) {
    $errCode = (int)($e->errorInfo[1] ?? 0);

    if ($errCode === 1062) {
        // Duplicate entry — already invited
        echo json_encode([
            'success' => false,
            'message' => 'This email has already been invited to the trip.'
        ]);
    } else {
        error_log('[invite_friend] DB insert error: ' . $e->getMessage());
        echo json_encode([
            'success' => false,
            'message' => 'Something went wrong while saving. Please try again.'
        ]);
    }
    exit;
} catch (Throwable $e) {
    error_log('[invite_friend] unexpected error: ' . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Something went wrong. Please try again.']);
    exit;
}

// Attempt email send (secondary — failure is silently ignored on localhost)
$tripLink = baseUrl() . '/tourist/trip-plan.php?trip=' . $tripID;
$subject  = 'You\'ve been invited to a trip – Smart Tourism KSA';
$body     = "Hello,\n\n"
          . "You have been invited to join a trip on Smart Tourism KSA.\n\n"
          . "Click the link below to view the trip plan:\n"
          . $tripLink . "\n\n"
          . "We hope to see you there!\n\n"
          . "Best regards,\nSmart Tourism KSA Team";
$headers  = "From: no-reply@smarttourismksa.com\r\n"
          . "Reply-To: no-reply@smarttourismksa.com\r\n"
          . "X-Mailer: PHP/" . phpversion();

$emailSent = @mail($email, $subject, $body, $headers);

echo json_encode([
    'success' => true,
    'message' => $emailSent
        ? 'Invitation sent to ' . $email . '!'
        : 'Invitation saved! Email will be delivered when the system is live.'
]);
