<?php
ob_start();
error_reporting(E_ALL);
ini_set('display_errors', 1);

if (session_status() === PHP_SESSION_NONE) session_start();

header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../config/database.php';

if (!isLoggedIn() || getUserRole() !== 'tourist') {
    ob_end_clean();
    echo json_encode(['success'=>false,'message'=>'Unauthorized']);
    exit;
}

$touristID = (int)getUserId();
$action = $_POST['action'] ?? $_GET['action'] ?? '';

try {

    /* ================= LOAD REVIEWS ================= */
    if ($action === 'load') {

        $stmt = $pdo->prepare("
            SELECT r.reviewID,
                   r.reviewBody,
                   r.rating,
                   DATE_FORMAT(r.reviewDate,'%d %b %Y') AS reviewDate,
                   g.tourName,
                   g.tourPhoto
            FROM tourguidereview r
            JOIN tourguide g ON g.tourID = r.tourID
            WHERE r.touristID = ?
            ORDER BY r.reviewDate DESC
        ");

        $stmt->execute([$touristID]);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

        ob_end_clean();
        echo json_encode(['success'=>true,'reviews'=>$rows]);
        exit;
    }

    /* ================= SUBMIT REVIEW ================= */
    if ($action === 'submit') {

        $guideID = (int)($_POST['guide_id'] ?? 0);
        $body    = trim($_POST['body'] ?? '');
        $rating  = max(1, min(5, (int)($_POST['rating'] ?? 5)));

        if (!$guideID || strlen($body) < 2) {
            ob_end_clean();
            echo json_encode(['success'=>false,'message'=>'Please select a guide and write review']);
            exit;
        }

        // check exists
        $exists = $pdo->prepare("
            SELECT reviewID 
            FROM tourguidereview 
            WHERE tourID=? AND touristID=? 
            LIMIT 1
        ");
        $exists->execute([$guideID, $touristID]);
        $row = $exists->fetch();

        if ($row) {

            $pdo->prepare("
                UPDATE tourguidereview 
                SET reviewBody=?, rating=?, reviewDate=CURDATE()
                WHERE reviewID=?
            ")->execute([$body, $rating, $row['reviewID']]);

            $rid = $row['reviewID'];

        } else {

            $pdo->prepare("
                INSERT INTO tourguidereview
                (tourID, touristID, reviewBody, rating, reviewDate)
                VALUES (?, ?, ?, ?, CURDATE())
            ")->execute([$guideID, $touristID, $body, $rating]);

            $rid = (int)$pdo->lastInsertId();
        }

        ob_end_clean();
        echo json_encode([
            'success'=>true,
            'message'=>'Review submitted!',
            'reviewID'=>$rid
        ]);
        exit;
    }

    /* ================= EDIT REVIEW ================= */
    if ($action === 'edit') {

        $reviewID = (int)($_POST['review_id'] ?? 0);
        $body     = trim($_POST['body'] ?? '');
        $rating   = max(1, min(5, (int)($_POST['rating'] ?? 5)));

        if (!$reviewID || strlen($body) < 2) {
            ob_end_clean();
            echo json_encode(['success'=>false,'message'=>'Invalid input']);
            exit;
        }

        $chk = $pdo->prepare("
            SELECT reviewID 
            FROM tourguidereview 
            WHERE reviewID=? AND touristID=? 
            LIMIT 1
        ");
        $chk->execute([$reviewID,$touristID]);

        if (!$chk->fetch()) {
            ob_end_clean();
            echo json_encode(['success'=>false,'message'=>'Not found']);
            exit;
        }

        $pdo->prepare("
            UPDATE tourguidereview 
            SET reviewBody=?, rating=?, reviewDate=CURDATE()
            WHERE reviewID=?
        ")->execute([$body,$rating,$reviewID]);

        ob_end_clean();
        echo json_encode(['success'=>true,'message'=>'Review updated!']);
        exit;
    }

    ob_end_clean();
    echo json_encode(['success'=>false,'message'=>'Unknown action']);

} catch (Throwable $e) {
    ob_end_clean();
    echo json_encode([
        'success'=>false,
        'message'=>$e->getMessage()
    ]);
}