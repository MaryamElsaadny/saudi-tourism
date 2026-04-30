<?php
ob_start();
error_reporting(0);
if (session_status() === PHP_SESSION_NONE) session_start();
header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../config/database.php';

if (!isLoggedIn() || getUserRole() !== 'tourist') {
    ob_end_clean(); echo json_encode(['success'=>false,'message'=>'Unauthorized']); exit;
}

$touristID = (int)getUserId();
$action    = $_POST['action'] ?? $_GET['action'] ?? '';

try {
    // ---- SEND message ----
    if ($action === 'send') {
        $guideID = (int)($_POST['guide_id'] ?? 0);
        $msg     = trim($_POST['message'] ?? '');
        if (!$guideID || !$msg) { ob_end_clean(); echo json_encode(['success'=>false,'message'=>'Invalid']); exit; }
        $pdo->prepare("INSERT INTO chat (touristID, guideID, chatMessage, userType, isRead) VALUES (?,?,?,'tourist',0)")
            ->execute([$touristID, $guideID, $msg]);
        $id = $pdo->lastInsertId();
        ob_end_clean();
        echo json_encode(['success'=>true,'chatID'=>(int)$id,'chatDate'=>date('Y-m-d H:i:s')]);
        exit;
    }

    // ---- FETCH messages (polling) ----
    if ($action === 'fetch') {
        $guideID   = (int)($_GET['guide_id'] ?? 0);
        $afterID   = (int)($_GET['after_id'] ?? 0);
        if (!$guideID) { ob_end_clean(); echo json_encode(['success'=>false]); exit; }
        // mark messages from guide as read
        $pdo->prepare("UPDATE chat SET isRead=1 WHERE touristID=? AND guideID=? AND userType='guide' AND isRead=0")
            ->execute([$touristID, $guideID]);
        $stmt = $pdo->prepare("SELECT chatID, chatMessage, userType, chatDate FROM chat WHERE touristID=? AND guideID=? AND chatID>? ORDER BY chatDate ASC");
        $stmt->execute([$touristID, $guideID, $afterID]);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
        ob_end_clean();
        echo json_encode(['success'=>true,'messages'=>$rows]);
        exit;
    }

    // ---- GET guide online status ----
    if ($action === 'status') {
        $guideID = (int)($_GET['guide_id'] ?? 0);
        if (!$guideID) { ob_end_clean(); echo json_encode(['online'=>false]); exit; }
        $stmt = $pdo->prepare("SELECT lastSeen FROM tourguide WHERE tourID=? LIMIT 1");
        $stmt->execute([$guideID]);
        $row = $stmt->fetch();
        $online = false; $lastSeen = null;
        if ($row && $row['lastSeen']) {
            $diff = time() - strtotime($row['lastSeen']);
            $online = $diff < 180; // online if active within 3 min
            $lastSeen = $row['lastSeen'];
        }
        ob_end_clean();
        echo json_encode(['online'=>$online,'lastSeen'=>$lastSeen]);
        exit;
    }

    ob_end_clean();
    echo json_encode(['success'=>false,'message'=>'Unknown action.']);
} catch (Throwable $e) {
    ob_end_clean();
    echo json_encode(['success'=>false,'message'=>'Server error.']);
}