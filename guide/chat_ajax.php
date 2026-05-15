<?php
/**
 * guide/chat_ajax.php
 * AJAX handler for guide-side chat.
 * Actions: send, fetch, status, tourist_info
 */
ob_start();
error_reporting(0);
if (session_status() === PHP_SESSION_NONE) session_start();
header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/translations.php';
require_once __DIR__ . '/../config/database.php';

if (!isLoggedIn() || getUserRole() !== 'guide') {
    ob_end_clean();
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

$guideID = (int)getUserId();
$action  = $_POST['action'] ?? $_GET['action'] ?? '';

// Update guide lastSeen silently
try {
    $pdo->prepare("UPDATE tourguide SET lastSeen = NOW() WHERE tourID = ?")->execute([$guideID]);
} catch (Throwable $e) {}

try {
    // ── SEND ─────────────────────────────────────────────────────────────
    if ($action === 'send') {
        $touristID = (int)($_POST['tourist_id'] ?? 0);
        $msg       = trim($_POST['message'] ?? '');
        if (!$touristID || !$msg) {
            ob_end_clean(); echo json_encode(['success' => false, 'message' => 'Invalid']); exit;
        }
        $pdo->prepare("INSERT INTO chat (touristID, guideID, chatMessage, userType, isRead) VALUES (?,?,?,'guide',0)")
            ->execute([$touristID, $guideID, $msg]);
        $id = $pdo->lastInsertId();
        ob_end_clean();
        echo json_encode(['success' => true, 'chatID' => (int)$id, 'chatDate' => date('Y-m-d H:i:s')]);
        exit;
    }

    // ── FETCH (polling) ───────────────────────────────────────────────────
    if ($action === 'fetch') {
        $touristID = (int)($_GET['tourist_id'] ?? 0);
        $afterID   = (int)($_GET['after_id']   ?? 0);
        if (!$touristID) {
            ob_end_clean(); echo json_encode(['success' => false]); exit;
        }
        $pdo->prepare("UPDATE chat SET isRead=1 WHERE touristID=? AND guideID=? AND userType='tourist' AND isRead=0")
            ->execute([$touristID, $guideID]);
        $stmt = $pdo->prepare("SELECT chatID, chatMessage, userType, chatDate FROM chat WHERE touristID=? AND guideID=? AND chatID>? ORDER BY chatDate ASC");
        $stmt->execute([$touristID, $guideID, $afterID]);
        ob_end_clean();
        echo json_encode(['success' => true, 'messages' => $stmt->fetchAll(PDO::FETCH_ASSOC)]);
        exit;
    }

    // ── STATUS (tourist has no lastSeen column) ───────────────────────────
    if ($action === 'status') {
        ob_end_clean();
        echo json_encode(['online' => false, 'lastSeen' => null]);
        exit;
    }

    // ── TOURIST INFO (for profile modal) ─────────────────────────────────
    if ($action === 'tourist_info') {
        $touristID = (int)($_GET['tourist_id'] ?? 0);
        if (!$touristID) {
            ob_end_clean(); echo json_encode(['success' => false, 'message' => 'Missing tourist ID']); exit;
        }

        // Basic tourist info — only columns that actually exist in schema
        $stmt = $pdo->prepare("SELECT touristID, touristName, touristPhoto, Nationality, Gender, touristEmail, touristPhone FROM tourist WHERE touristID=? LIMIT 1");
        $stmt->execute([$touristID]);
        $tourist = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$tourist) {
            ob_end_clean(); echo json_encode(['success' => false, 'message' => 'Tourist not found']); exit;
        }

        // Trips: group trips booked by this tourist (regardless of guide)
        $trips = [];
        try {
            $tripTitleEn = pdo_has_column($pdo, 'grouptrip', 'tripTitle_en') ? 'gt.tripTitle_en' : 'gt.tripTitle';
            $tripTitleAr = pdo_has_column($pdo, 'grouptrip', 'tripTitle_ar') ? 'gt.tripTitle_ar' : 'gt.tripTitle';
            $ts = $pdo->prepare("
                SELECT {$tripTitleEn} AS tripTitle_en, {$tripTitleAr} AS tripTitle_ar,
                       gt.tripTitle, gt.startDate, gt.endDate, bt.bookingState, g.tourName AS guideName
                FROM bookingtrip bt
                JOIN grouptrip gt ON gt.tripID = bt.tripID
                JOIN tourguide g  ON g.tourID  = gt.guideID
                WHERE bt.touristID = ?
                ORDER BY gt.startDate DESC
                LIMIT 5
            ");
            $ts->execute([$touristID]);
            $trips = $ts->fetchAll(PDO::FETCH_ASSOC);
            foreach ($trips as &$tr) {
                $tr['tripTitle'] = translateField($tr, 'tripTitle');
                $tr['bookingState'] = guideBookingStatusLabel($tr['bookingState'] ?? '');
            }
            unset($tr);
        } catch (Throwable $e) {}

        // Also fetch private trip requests
        $privateTrips = [];
        try {
            $ps = $pdo->prepare("
                SELECT pt.Destination, pt.startDate, pt.endDate, rt.requestState, g.tourName AS guideName
                FROM requesttour rt
                JOIN privatetrip pt ON pt.touristID = rt.touristID
                JOIN tourguide g    ON g.tourID     = rt.guideID
                WHERE rt.touristID = ?
                ORDER BY pt.startDate DESC
                LIMIT 5
            ");
            $ps->execute([$touristID]);
            $privateTrips = $ps->fetchAll(PDO::FETCH_ASSOC);
        } catch (Throwable $e) {}

        // All reviews THIS guide has written about this tourist
        $myReviews = [];
        try {
            $rs = $pdo->prepare("SELECT reviewID, rating, reviewBody, reviewDate FROM touristreview WHERE guideID=? AND touristID=? ORDER BY reviewDate DESC");
            $rs->execute([$guideID, $touristID]);
            $myReviews = $rs->fetchAll(PDO::FETCH_ASSOC);
        } catch (Throwable $e) {}

        $existingReview = !empty($myReviews) ? $myReviews[0] : null;

        // Tourist preferences
        $preferences = null;
        try {
            $prefStmt = $pdo->prepare("SELECT * FROM preferences WHERE touristID = ? ORDER BY prefID DESC LIMIT 1");
            $prefStmt->execute([$touristID]);
            $preferences = $prefStmt->fetch(PDO::FETCH_ASSOC) ?: null;
        } catch (Throwable $e) {}

        ob_end_clean();
        echo json_encode([
            'success'         => true,
            'data'            => [
                'tourist'        => $tourist,
                'trips'          => $trips,
                'private_trips'  => $privateTrips,
                'reviews'        => $myReviews,
                'existing_review'=> $existingReview,
                'preferences'    => $preferences,
                'can_review'     => true, // no restriction — any guide can rate any tourist
            ]
        ]);
        exit;
    }

    ob_end_clean();
    echo json_encode(['success' => false, 'message' => 'Unknown action.']);

} catch (Throwable $e) {
    ob_end_clean();
    echo json_encode(['success' => false, 'message' => 'Server error: ' . $e->getMessage()]);
}
