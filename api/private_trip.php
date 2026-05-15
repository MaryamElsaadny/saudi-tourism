<?php
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../config/database.php';

header('Content-Type: application/json');

if (!isLoggedIn()) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit();
}

$userID = getUserId();
$action = $_GET['action'] ?? $_POST['action'] ?? '';

switch ($action) {
    case 'add_place':
        $tripID = intval($_POST['trip_id']);
        $placeID = intval($_POST['place_id']);
        $day = intval($_POST['day'] ?? 1);

        // Verify trip ownership
        $stmt = $pdo->prepare("SELECT tripID FROM privatetrip WHERE tripID = ? AND touristID = ?");
        $stmt->execute([$tripID, $userID]);
        if (!$stmt->fetch()) {
            echo json_encode(['success' => false, 'message' => 'Invalid trip']);
            break;
        }

        $stmt = $pdo->prepare("INSERT INTO tripplan (tripID, activityID, activityType, day_number) VALUES (?, ?, 'place', ?)");
        $stmt->execute([$tripID, $placeID, $day]);
        echo json_encode(['success' => true, 'message' => 'Place added to plan']);
        break;

    case 'remove_place':
        $planID = intval($_POST['plan_id']);
        $tripID = intval($_POST['trip_id']);

        // Verify trip ownership
        $stmt = $pdo->prepare("SELECT tripID FROM privatetrip WHERE tripID = ? AND touristID = ?");
        $stmt->execute([$tripID, $userID]);
        if (!$stmt->fetch()) {
            echo json_encode(['success' => false, 'message' => 'Invalid trip']);
            break;
        }

        $stmt = $pdo->prepare("DELETE FROM tripplan WHERE planID = ? AND tripID = ?");
        $stmt->execute([$planID, $tripID]);
        echo json_encode(['success' => true, 'message' => 'Place removed from plan']);
        break;

    case 'move_day':
        $planID = intval($_POST['plan_id']);
        $day = intval($_POST['day']);
        $tripID = intval($_POST['trip_id']);

        // Verify trip ownership
        $stmt = $pdo->prepare("SELECT tripID FROM privatetrip WHERE tripID = ? AND touristID = ?");
        $stmt->execute([$tripID, $userID]);
        if (!$stmt->fetch()) {
            echo json_encode(['success' => false, 'message' => 'Invalid trip']);
            break;
        }

        $stmt = $pdo->prepare("UPDATE tripplan SET day_number = ? WHERE planID = ? AND tripID = ?");
        $stmt->execute([$day, $planID, $tripID]);
        echo json_encode(['success' => true]);
        break;

    case 'submit_request':
        $tripID = intval($_POST['trip_id']);
        
        // Verify ownership, get status, and verify a guide is assigned
        $ptGuideCol = privateTripGuideColumn($pdo);
        $stmt = $pdo->prepare("SELECT status, {$ptGuideCol} AS guide_id FROM privatetrip WHERE tripID = ? AND touristID = ?");
        $stmt->execute([$tripID, $userID]);
        $row = $stmt->fetch();
        
        if (!$row) {
            echo json_encode(['success' => false, 'message' => 'Trip not found']);
            break;
        }

        if (empty($row['guide_id'])) {
            echo json_encode(['success' => false, 'message' => 'Cannot submit request: No guide selected for this trip.']);
            break;
        }

        if ($row['status'] === 'pending') {
            echo json_encode(['success' => false, 'message' => 'Already submitted']);
            break;
        }

        // Check if there are items in the plan
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM tripplan WHERE tripID = ?");
        $stmt->execute([$tripID]);
        if ($stmt->fetchColumn() == 0) {
            echo json_encode(['success' => false, 'message' => 'Plan is empty. Add some places first!']);
            break;
        }

        $stmt = $pdo->prepare("UPDATE privatetrip SET status = 'pending' WHERE tripID = ?");
        $stmt->execute([$tripID]);
        echo json_encode(['success' => true, 'message' => 'Trip request submitted to guide!']);
        break;

    default:
        echo json_encode(['success' => false, 'message' => 'Invalid action']);
}
