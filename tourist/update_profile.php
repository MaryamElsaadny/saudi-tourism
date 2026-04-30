<?php
ob_start();
error_reporting(E_ALL);
ini_set('display_errors', 1);

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../config/database.php';

if (!isLoggedIn() || getUserRole() !== 'tourist') {
    ob_end_clean();
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    ob_end_clean();
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    exit;
}

$touristID = (int)getUserId();

$name  = trim($_POST['name'] ?? '');
$bio   = trim($_POST['bio'] ?? '');
$phone = trim($_POST['phone'] ?? '');

if (strlen($name) < 2 || strlen($name) > 100) {
    ob_end_clean();
    echo json_encode(['success' => false, 'message' => 'Name must be 2-100 characters.']);
    exit;
}

try {

    $photoCol = '';
    $photoVal = null;

    if (isset($_FILES['avatar']) && $_FILES['avatar']['error'] === UPLOAD_ERR_OK) {
        $uploadDir = __DIR__ . '/../uploads/profiles/';
        $result = uploadFileOptimized('avatar', $uploadDir);

        if ($result && $result !== 'too_large' && $result !== false) {
            $photoCol = ", touristPhoto = ?";
            $photoVal = $result;
        } elseif ($result === 'too_large') {
            ob_end_clean();
            echo json_encode(['success' => false, 'message' => 'Image must be under 10 MB.']);
            exit;
        }
    }

    // 🔥 IMPORTANT FIX: remove touristBio (NOT EXIST)
    $sql = "UPDATE tourist 
            SET touristName = ?, 
                touristPhone = ? 
                {$photoCol}
            WHERE touristID = ?";

    $params = [
        htmlspecialchars($name, ENT_QUOTES, 'UTF-8'),
        htmlspecialchars($phone, ENT_QUOTES, 'UTF-8')
    ];

    if ($photoVal) {
        $params[] = $photoVal;
    }

    $params[] = $touristID;

    $pdo->prepare($sql)->execute($params);

    $_SESSION['user_name'] = $name;

    ob_end_clean();
    echo json_encode([
        'success' => true,
        'message' => 'Profile updated successfully.',
        'photo' => $photoVal,
        'name' => $name
    ]);

} catch (Throwable $e) {
    ob_end_clean();
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage()
    ]);
}