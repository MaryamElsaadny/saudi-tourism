<?php
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/translations.php';
require_once __DIR__ . '/../config/database.php';

header('Content-Type: application/json; charset=utf-8');

if (!isLoggedIn()) {
    echo json_encode(['success' => false, 'message' => t('pt_api_unauthorized')]);
    exit();
}

$userID = getUserId();
$action = $_GET['action'] ?? $_POST['action'] ?? '';

switch ($action) {
    case 'add_place':
        $tripID = intval($_POST['trip_id']);
        $placeID = intval($_POST['place_id']);
        $day = intval($_POST['day'] ?? 1);

        $stmt = $pdo->prepare("SELECT tripID FROM privatetrip WHERE tripID = ? AND touristID = ?");
        $stmt->execute([$tripID, $userID]);
        if (!$stmt->fetch()) {
            echo json_encode(['success' => false, 'message' => t('pt_api_invalid_trip')]);
            break;
        }

        $stmt = $pdo->prepare("INSERT INTO tripplan (tripID, activityID, activityType, day_number) VALUES (?, ?, 'place', ?)");
        $stmt->execute([$tripID, $placeID, $day]);
        echo json_encode(['success' => true, 'message' => t('pt_api_place_added')]);
        break;

    case 'remove_place':
        $planID = intval($_POST['plan_id']);
        $tripID = intval($_POST['trip_id']);

        $stmt = $pdo->prepare("SELECT tripID FROM privatetrip WHERE tripID = ? AND touristID = ?");
        $stmt->execute([$tripID, $userID]);
        if (!$stmt->fetch()) {
            echo json_encode(['success' => false, 'message' => t('pt_api_invalid_trip')]);
            break;
        }

        $stmt = $pdo->prepare("DELETE FROM tripplan WHERE planID = ? AND tripID = ?");
        $stmt->execute([$planID, $tripID]);
        echo json_encode(['success' => true, 'message' => t('pt_api_place_removed')]);
        break;

    case 'move_day':
        $planID = intval($_POST['plan_id']);
        $day = intval($_POST['day']);
        $tripID = intval($_POST['trip_id']);

        $stmt = $pdo->prepare("SELECT tripID FROM privatetrip WHERE tripID = ? AND touristID = ?");
        $stmt->execute([$tripID, $userID]);
        if (!$stmt->fetch()) {
            echo json_encode(['success' => false, 'message' => t('pt_api_invalid_trip')]);
            break;
        }

        $stmt = $pdo->prepare("UPDATE tripplan SET day_number = ? WHERE planID = ? AND tripID = ?");
        $stmt->execute([$day, $planID, $tripID]);
        echo json_encode(['success' => true]);
        break;

    case 'submit_request':
        $tripID = intval($_POST['trip_id']);

        $ptGuideCol = privateTripGuideColumn($pdo);
        $stmt = $pdo->prepare("SELECT status, {$ptGuideCol} AS guide_id FROM privatetrip WHERE tripID = ? AND touristID = ?");
        $stmt->execute([$tripID, $userID]);
        $row = $stmt->fetch();

        if (!$row) {
            echo json_encode(['success' => false, 'message' => t('pt_api_trip_not_found')]);
            break;
        }

        if (empty($row['guide_id'])) {
            echo json_encode(['success' => false, 'message' => t('pt_api_no_guide')]);
            break;
        }

        if ($row['status'] === 'pending') {
            echo json_encode(['success' => true, 'message' => t('pt_api_already_submitted')]);
            break;
        }

        if (in_array($row['status'], ['accepted', 'rejected', 'modified'], true)) {
            echo json_encode(['success' => false, 'message' => t('pt_api_request_closed')]);
            break;
        }

        $stmt = $pdo->prepare("SELECT COUNT(*) FROM tripplan WHERE tripID = ?");
        $stmt->execute([$tripID]);
        if ($stmt->fetchColumn() == 0) {
            echo json_encode(['success' => false, 'message' => t('pt_api_plan_empty')]);
            break;
        }

        $stmt = $pdo->prepare("UPDATE privatetrip SET status = 'pending' WHERE tripID = ? AND touristID = ?");
        $stmt->execute([$tripID, $userID]);
        echo json_encode(['success' => true, 'message' => t('pt_api_submitted')]);
        break;

    default:
        echo json_encode(['success' => false, 'message' => t('pt_api_invalid_action')]);
}
