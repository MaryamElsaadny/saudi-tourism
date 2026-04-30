<?php
// =============================================
// update_profile.php — AJAX endpoint for guide profile update
// =============================================

ob_start();

// أثناء التطوير خلي الأخطاء ظاهرة
error_reporting(E_ALL);
ini_set('display_errors', 1);

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../config/database.php';

// Auth check
if (!isLoggedIn() || getUserRole() !== 'guide') {
    ob_end_clean();
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    ob_end_clean();
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    exit;
}

$guideID = (int)getUserId();

$name  = trim($_POST['name'] ?? '');
$bio   = trim($_POST['bio'] ?? '');
$langs = trim($_POST['languages'] ?? '');
$exp   = trim($_POST['experience'] ?? '');

// =======================
// Validation
// =======================
if (strlen($name) < 2 || strlen($name) > 100) {
    ob_end_clean();
    echo json_encode(['success' => false, 'message' => 'Name must be between 2 and 100 characters.']);
    exit;
}

if (!is_numeric($exp) || (int)$exp < 0 || (int)$exp > 60) {
    ob_end_clean();
    echo json_encode(['success' => false, 'message' => 'Invalid experience value.']);
    exit;
}

try {

    // =======================
    // Image Upload
    // =======================
    $photoCol = '';
    $photoVal = null;

    if (isset($_FILES['avatar']) && $_FILES['avatar']['error'] === UPLOAD_ERR_OK) {

        $uploadDir = __DIR__ . '/../uploads/profiles/';
        $result = uploadFileOptimized('avatar', $uploadDir);

        if ($result && $result !== 'too_large') {
            $photoCol = ', tourPhoto = ?';
            $photoVal = $result;
        } elseif ($result === 'too_large') {
            ob_end_clean();
            echo json_encode(['success' => false, 'message' => 'Image must be under 10 MB.']);
            exit;
        }
    }

    // =======================
    // Params (مظبوطة 100%)
    // =======================
    $params = [
        htmlspecialchars($name, ENT_QUOTES, 'UTF-8'),
        htmlspecialchars($bio, ENT_QUOTES, 'UTF-8'), // 👈 bio مش tourBio
        htmlspecialchars($langs, ENT_QUOTES, 'UTF-8'),
        (int)$exp,
    ];

    if ($photoVal) {
        $params[] = $photoVal;
    }

    $params[] = $guideID;

    // =======================
    // SQL (اسم العمود متعدل)
    // =======================
    $sql = "UPDATE tourguide
            SET tourName = ?, bio = ?, tourLanguages = ?, experYears = ?{$photoCol}
            WHERE tourID = ?";

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);

    // تحديث السيشن
    $_SESSION['user_name'] = htmlspecialchars($name, ENT_QUOTES, 'UTF-8');

    ob_end_clean();
    echo json_encode([
        'success' => true,
        'message' => 'Profile updated successfully.',
        'photo' => $photoVal,
        'name'  => htmlspecialchars($name, ENT_QUOTES, 'UTF-8'),
    ]);

} catch (Throwable $e) {

    ob_end_clean();
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage() // مهم أثناء الديباج
    ]);
}