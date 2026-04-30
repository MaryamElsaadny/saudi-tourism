<?php
ob_start();
error_reporting(E_ALL);

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../config/database.php';

if (!isLoggedIn() || getUserRole() !== 'admin') {
    ob_end_clean();
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    ob_end_clean();
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    exit;
}

$adminID = (int)getUserId();
$name = trim($_POST['name'] ?? '');
$bio  = trim($_POST['bio'] ?? '');

if (strlen($name) < 2 || strlen($name) > 100) {
    ob_end_clean();
    echo json_encode(['success' => false, 'message' => 'Name must be 2-100 characters.']);
    exit;
}

try {

    $sql = "UPDATE admin SET adminName = ?, adminBio = ?";
    $params = [
        htmlspecialchars($name, ENT_QUOTES, 'UTF-8'),
        htmlspecialchars($bio, ENT_QUOTES, 'UTF-8')
    ];

    // ===== Upload Image (optional) =====
    if (isset($_FILES['avatar']) && $_FILES['avatar']['error'] === UPLOAD_ERR_OK) {

        $uploadDir = __DIR__ . '/../uploads/profiles/';
        if (!is_dir($uploadDir)) {
            mkdir($uploadDir, 0777, true);
        }

        $result = uploadFileOptimized('avatar', $uploadDir);

        if ($result === 'too_large') {
            ob_end_clean();
            echo json_encode(['success' => false, 'message' => 'Image must be under 10 MB.']);
            exit;
        }

        if ($result && $result !== false) {
            $sql .= ", adminPhoto = ?";
            $params[] = $result;
        }
    }

    $sql .= " WHERE adminID = ?";
    $params[] = $adminID;

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);

    $_SESSION['user_name'] = htmlspecialchars($name, ENT_QUOTES, 'UTF-8');

    ob_end_clean();
    echo json_encode([
        'success' => true,
        'message' => 'Profile updated successfully.',
        'name' => $name
    ]);

} catch (Throwable $e) {
    ob_end_clean();
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage()
    ]);
}