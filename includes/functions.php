<?php
// =============================================
// Helper Functions - Smart Tourism KSA
// =============================================

session_start();

// ---- Language / i18n Helpers ----

function initLang()
{
    $allowed = ['en', 'ar'];

    // Priority: session > cookie > default 'en'
    if (isset($_SESSION['lang']) && in_array($_SESSION['lang'], $allowed)) {
        $langCode = $_SESSION['lang'];
    }
    elseif (isset($_COOKIE['site_lang']) && in_array($_COOKIE['site_lang'], $allowed)) {
        $langCode = $_COOKIE['site_lang'];
        $_SESSION['lang'] = $langCode; // sync to session
    }
    else {
        $langCode = 'en';
        $_SESSION['lang'] = 'en';
    }

    $langFile = __DIR__ . '/../lang/' . $langCode . '.php';
    if (file_exists($langFile)) {
        // $lang inside the file is the translations array
        require_once $langFile;
        $GLOBALS['translations'] = isset($lang) && is_array($lang) ? $lang : [];
    }
    else {
        $GLOBALS['translations'] = [];
    }
    $GLOBALS['currentLang'] = $langCode;
}

function t($key)
{
    return $GLOBALS['translations'][$key] ?? $key;
}

/**
 * True if the given column exists on a table in the current database (cached per request).
 */
function pdo_has_column(PDO $pdo, string $table, string $column): bool
{
    static $cache = [];
    $key = $table . '.' . $column;
    if (array_key_exists($key, $cache)) {
        return $cache[$key];
    }
    try {
        $st = $pdo->prepare(
            'SELECT 1 FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND COLUMN_NAME = ? LIMIT 1'
        );
        $st->execute([$table, $column]);
        $cache[$key] = (bool) $st->fetchColumn();
    } catch (Throwable $e) {
        $cache[$key] = false;
    }
    return $cache[$key];
}

/**
 * SQL fragment for "booking is confirmed" — supports legacy `status` or bilingual `status_en`.
 *
 * @param string|null $alias Table alias (e.g. 'b') or null for unqualified column names.
 */
function bookingConfirmedPredicate(PDO $pdo, ?string $alias = 'b'): string
{
    $col = pdo_has_column($pdo, 'bookings', 'status_en') ? 'status_en' : 'status';
    $prefix = ($alias !== null && $alias !== '') ? $alias . '.' : '';

    return $prefix . $col . " = 'confirmed'";
}

/**
 * SQL expression for a localized DB column (e.g. cities.name_en / name_ar).
 */
function sqlLocalizedExpr(PDO $pdo, string $table, string $field, ?string $alias = null, ?string $lang = null): string
{
    $lang   = $lang ?? ($GLOBALS['currentLang'] ?? 'en');
    $prefix = ($alias !== null && $alias !== '') ? $alias . '.' : '';
    if (pdo_has_column($pdo, $table, $field . '_en')) {
        return $prefix . $field . ($lang === 'ar' ? '_ar' : '_en');
    }
    return $prefix . $field;
}

/** SELECT fragment: localized column AS alias. */
function sqlLocalizedCol(PDO $pdo, string $table, string $field, ?string $alias = null, ?string $as = null, ?string $lang = null): string
{
    $as = $as ?? $field;
    return sqlLocalizedExpr($pdo, $table, $field, $alias, $lang) . ' AS ' . $as;
}

/** Font Awesome icon for a trip row category (uses category_en / legacy category). */
function tripCategoryIcon(array $row): string
{
    static $icons = [
        'Cultural' => 'fa-landmark', 'cultural' => 'fa-landmark',
        'Adventure' => 'fa-mountain', 'adventure' => 'fa-mountain',
        'Historical' => 'fa-chess-rook', 'historical' => 'fa-chess-rook',
        'Nature' => 'fa-tree', 'natural' => 'fa-tree',
        'Desert' => 'fa-sun', 'desert' => 'fa-sun',
        'Entertainment' => 'fa-star', 'entertainment' => 'fa-star',
        'Heritage' => 'fa-landmark', 'heritage' => 'fa-landmark',
        'Marine' => 'fa-water', 'marine' => 'fa-water',
    ];
    $key = (string) ($row['category_en'] ?? $row['category'] ?? '');
    if ($key !== '' && isset($icons[$key])) {
        return $icons[$key];
    }
    $norm = ucfirst(strtolower($key));
    return $icons[$norm] ?? 'fa-route';
}

/** Localized label for private-trip request status. */
function guideRequestStatusLabel(string $status): string
{
    $key = 'guide_request_status_' . strtolower($status);
    $label = t($key);
    return ($label !== $key) ? $label : ucfirst($status);
}

/** Localized label for booking status. */
function guideBookingStatusLabel(string $status): string
{
    $key = 'guide_booking_status_' . strtolower($status);
    $label = t($key);
    return ($label !== $key) ? $label : ucfirst($status);
}

/** Column on privatetrip that stores assigned guide (guide_id or guideID). */
function privateTripGuideColumn(PDO $pdo): string
{
    return pdo_has_column($pdo, 'privatetrip', 'guide_id') ? 'guide_id' : 'guideID';
}

/** bookingtrip state column name. */
function bookingTripStateColumn(PDO $pdo): string
{
    return pdo_has_column($pdo, 'bookingtrip', 'bookingState_en') ? 'bookingState_en' : 'bookingState';
}

/** SQL: group booking is confirmed/accepted. */
function bookingTripConfirmedPredicate(PDO $pdo, ?string $alias = 'bt'): string
{
    $col    = bookingTripStateColumn($pdo);
    $prefix = ($alias !== null && $alias !== '') ? $alias . '.' : '';
    if ($col === 'bookingState_en') {
        return $prefix . $col . " = 'confirmed'";
    }
    return $prefix . $col . " IN ('accepted', 'confirmed')";
}

/** SQL: booking is not cancelled. */
function bookingNotCancelledPredicate(PDO $pdo, ?string $alias = 'b'): string
{
    $prefix = ($alias !== null && $alias !== '') ? $alias . '.' : '';
    if (pdo_has_column($pdo, 'bookings', 'status_en')) {
        return $prefix . 'status_en != \'cancelled\'';
    }
    return $prefix . 'status != \'cancelled\'';
}

/** SQL: booking is pending. */
function bookingPendingPredicate(PDO $pdo, ?string $alias = 'b'): string
{
    $col    = pdo_has_column($pdo, 'bookings', 'status_en') ? 'status_en' : 'status';
    $prefix = ($alias !== null && $alias !== '') ? $alias . '.' : '';
    return $prefix . $col . " = 'pending'";
}

/** Status column for UPDATE bookings SET status = 'cancelled'. */
function bookingStatusColumn(PDO $pdo): string
{
    return pdo_has_column($pdo, 'bookings', 'status_en') ? 'status_en' : 'status';
}

/** Cities for &lt;select&gt; dropdowns [{id, name}, ...]. */
function fetchCitiesForSelect(PDO $pdo, ?string $lang = null): array
{
    $lang = $lang ?? ($GLOBALS['currentLang'] ?? 'en');
    if (pdo_has_column($pdo, 'cities', 'name_en')) {
        $nameCol = $lang === 'ar' ? 'name_ar' : 'name_en';
        $sql     = "SELECT id, {$nameCol} AS name FROM cities
                    WHERE (is_deleted IS NULL OR is_deleted = 0)
                    ORDER BY {$nameCol}";
        return $pdo->query($sql)->fetchAll(PDO::FETCH_ASSOC);
    }
    return $pdo->query('SELECT id, name FROM cities ORDER BY name')->fetchAll(PDO::FETCH_ASSOC);
}

/** City row with name_en and name_ar for trip inserts. */
function fetchCityBilingual(PDO $pdo, int $cityId): array
{
    if ($cityId <= 0) {
        return ['name_en' => '', 'name_ar' => ''];
    }
    if (pdo_has_column($pdo, 'cities', 'name_en')) {
        $st = $pdo->prepare('SELECT name_en, name_ar FROM cities WHERE id = ? LIMIT 1');
        $st->execute([$cityId]);
        $row = $st->fetch(PDO::FETCH_ASSOC);
        return [
            'name_en' => $row['name_en'] ?? '',
            'name_ar' => $row['name_ar'] ?? '',
        ];
    }
    $st = $pdo->prepare('SELECT name AS name_en, name AS name_ar FROM cities WHERE id = ? LIMIT 1');
    $st->execute([$cityId]);
    $row = $st->fetch(PDO::FETCH_ASSOC);
    return ['name_en' => $row['name_en'] ?? '', 'name_ar' => $row['name_ar'] ?? ''];
}

/** Normalize privatetrip row so guide_id is always set for templates. */
function normalizePrivateTripRow(array &$row, PDO $pdo): void
{
    $col = privateTripGuideColumn($pdo);
    if ($col === 'guideID' && !isset($row['guide_id'])) {
        $row['guide_id'] = $row['guideID'] ?? null;
    }
}

/** Insert a group trip (bilingual or legacy schema). */
function insertGroupTrip(PDO $pdo, array $data): void
{
    $guideId = $data['guide_id'];
    if (pdo_has_column($pdo, 'trips', 'title_en')) {
        $pdo->prepare("
            INSERT INTO trips
                (title_en, title_ar, description_en, description_ar,
                 location_en, location_ar, image, price,
                 start_date, end_date, max_participants, current_participants,
                 guide_id, latitude, longitude, city_id,
                 status_moderation, created_at, updated_at)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 0, ?, ?, ?, ?, 'pending', NOW(), NOW())
        ")->execute([
            $data['title_en'],
            $data['title_ar'],
            $data['description_en'] ?? '',
            $data['description_ar'] ?? '',
            $data['location_en'] ?? '',
            $data['location_ar'] ?? '',
            $data['image'],
            $data['price'],
            $data['start_date'],
            $data['end_date'],
            $data['max_participants'],
            $guideId,
            $data['latitude'],
            $data['longitude'],
            $data['city_id'],
        ]);
        return;
    }
    $pdo->prepare("
        INSERT INTO trips
            (title, description, location, image, price,
             start_date, end_date, max_participants, current_participants,
             guide_id, latitude, longitude, city_id,
             status, status_moderation, created_at, updated_at)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, 0, ?, ?, ?, ?, 'upcoming', 'pending', NOW(), NOW())
    ")->execute([
        $data['title_en'],
        $data['description_en'] ?? '',
        $data['location_en'] ?? '',
        $data['image'],
        $data['price'],
        $data['start_date'],
        $data['end_date'],
        $data['max_participants'],
        $guideId,
        $data['latitude'],
        $data['longitude'],
        $data['city_id'],
    ]);
}

initLang();

// Get base URL dynamically
function baseUrl()
{
    $protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
    $host = $_SERVER['HTTP_HOST'];
    $script = dirname($_SERVER['SCRIPT_NAME']);
    // Find the saudi-tourism part of the path
    $pos = strpos($script, 'saudi-tourism');
    if ($pos !== false) {
        $base = substr($script, 0, $pos) . 'saudi-tourism';
    }
    else {
        $base = $script;
    }
    return $protocol . '://' . $host . $base;
}

/**
 * photoUrl($filename)
 *
 * Returns a fully-qualified, environment-independent URL for a file
 * stored inside the /photos directory at the project root.
 *
 * Usage (PHP):
 *   background-image: url('<?php echo photoUrl("الرياض.jpeg"); ?>')
 *
 * Usage (CSS background shorthand or inline style):
 *   style="background-image: url('<?php echo photoUrl("صور.png"); ?>')"
 *
 * This replaces all hardcoded paths like:
 *   'photos/file.jpg'          (from root pages)
 *   '../photos/file.jpg'       (from subdirectory pages)
 *
 * @param  string $filename  Filename only (no directory prefix)
 * @return string            Full URL: https://host/saudi-tourism/photos/file.jpg
 */
function photoUrl(string $filename): string
{
    return baseUrl() . '/photos/' . rawurlencode($filename);
}

// ---- Session / Auth Helpers ----

function isLoggedIn()
{
    return isset($_SESSION['user_id']) && isset($_SESSION['user_role']);
}

function getUserRole()
{
    return $_SESSION['user_role'] ?? null;
}

function getUserId()
{
    return $_SESSION['user_id'] ?? null;
}

function getUserName()
{
    return $_SESSION['user_name'] ?? 'Guest';
}

function requireLogin()
{
    if (!isLoggedIn()) {
        setFlash('error', 'Please login to access this page.');
        redirect(baseUrl() . '/auth/login.php');
    }
}

function requireRole($role)
{
    requireLogin();
    if (getUserRole() !== $role) {
        setFlash('error', 'You do not have permission to access this page.');
        redirect(baseUrl() . '/index.php');
    }
}

// ---- Redirect ----

function redirect($url)
{
    header("Location: $url");
    exit();
}

// ---- Flash Messages ----

function setFlash($type, $message)
{
    $_SESSION['flash'] = ['type' => $type, 'message' => $message];
}

function getFlash()
{
    if (isset($_SESSION['flash'])) {
        $flash = $_SESSION['flash'];
        unset($_SESSION['flash']);
        return $flash;
    }
    return null;
}

function displayFlash()
{
    $flash = getFlash();
    if ($flash) {
        $type = $flash['type'] === 'error' ? 'flash-error' : 'flash-success';
        echo '<div class="flash-message ' . $type . '">' . htmlspecialchars($flash['message']) . '</div>';
    }
}

// ---- Input Helpers ----

function sanitize($data)
{
    return htmlspecialchars(trim($data), ENT_QUOTES, 'UTF-8');
}

function getPost($key, $default = '')
{
    return isset($_POST[$key]) ? sanitize($_POST[$key]) : $default;
}

function getGet($key, $default = '')
{
    return isset($_GET[$key]) ? sanitize($_GET[$key]) : $default;
}

// ---- File Upload ----

function uploadFile($fileInput, $uploadDir, $allowedTypes = ['jpg', 'jpeg', 'png', 'gif', 'webp'])
{
    if (!isset($_FILES[$fileInput]) || $_FILES[$fileInput]['error'] !== UPLOAD_ERR_OK) {
        return null;
    }

    $file = $_FILES[$fileInput];
    $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));

    if (!in_array($ext, $allowedTypes)) {
        return false;
    }

    // Create directory if not exists
    if (!is_dir($uploadDir)) {
        mkdir($uploadDir, 0777, true);
    }

    $filename = uniqid() . '_' . time() . '.' . $ext;
    $destination = $uploadDir . '/' . $filename;

    if (move_uploaded_file($file['tmp_name'], $destination)) {
        return $filename;
    }

    return false;
}

// ---- Optimized Image Upload (WebP auto-conversion) ----

/**
 * optimizeImageToWebP
 *
 * Reads $tmpPath (a validated temp image), resizes to max 1920 px wide
 * while preserving aspect ratio, converts to WebP at quality 75,
 * and saves the result to $uploadDir.
 *
 * Requirements satisfied:
 *  - Resize: imagecopyresampled() — no distortion, aspect ratio preserved
 *  - Quality: 75 (within 70-80 target)
 *  - Memory: imagedestroy() called on every GD resource before return
 *  - Errors: returns false on any failure
 *
 * @param  string $tmpPath   Absolute path to the uploaded temp file
 * @param  string $uploadDir Absolute path to destination directory
 * @param  int    $mimeType  One of IMAGETYPE_JPEG / IMAGETYPE_PNG / IMAGETYPE_WEBP
 * @return string|false      WebP filename on success, false on failure
 */
function optimizeImageToWebP($tmpPath, $uploadDir, $mimeType)
{
    // --- 1. Create GD resource from source ---
    $src = null;
    switch ($mimeType) {
        case IMAGETYPE_JPEG:
            $src = @imagecreatefromjpeg($tmpPath);
            break;
        case IMAGETYPE_PNG:
            $src = @imagecreatefrompng($tmpPath);
            break;
        case IMAGETYPE_WEBP:
            $src = @imagecreatefromwebp($tmpPath);
            break;
        default:
            return false; // Unsupported type
    }

    if (!$src) {
        return false; // GD could not decode the file
    }

    $origW = imagesx($src);
    $origH = imagesy($src);

    // --- 2. Resize only if width exceeds 1920 px (aspect ratio preserved) ---
    $maxWidth = 1920;
    if ($origW > $maxWidth) {
        $newW = $maxWidth;
        $newH = (int)round($origH * ($maxWidth / $origW));

        $dst = imagecreatetruecolor($newW, $newH);
        if (!$dst) {
            imagedestroy($src);
            return false;
        }

        // Preserve transparency for PNG / WebP sources
        imagealphablending($dst, false);
        imagesavealpha($dst, true);
        $transparent = imagecolorallocatealpha($dst, 0, 0, 0, 127);
        imagefilledrectangle($dst, 0, 0, $newW, $newH, $transparent);

        // High-quality resampling (no distortion, no stretching)
        $ok = imagecopyresampled($dst, $src, 0, 0, 0, 0, $newW, $newH, $origW, $origH);
        imagedestroy($src); // free original

        if (!$ok) {
            imagedestroy($dst);
            return false;
        }
    }
    else {
        // No resize needed — work with the original GD resource directly
        $dst = $src;
    }

    // --- 3. Save as WebP (quality 75 — within 70-80 target) ---
    if (!is_dir($uploadDir)) {
        mkdir($uploadDir, 0777, true);
    }

    $filename = uniqid() . '_' . time() . '.webp';
    $destination = $uploadDir . '/' . $filename;

    $saved = imagewebp($dst, $destination, 75);
    imagedestroy($dst); // always free GD resource

    return $saved ? $filename : false;
}

/**
 * uploadFileOptimized
 *
 * Drop-in replacement for uploadFile() that applies automatic WebP
 * optimization. Returns:
 *   null         – no file submitted / upload error
 *   'too_large'  – file exceeds 10 MB (caller should show flash error)
 *   false        – invalid MIME type or GD processing failure
 *   string       – WebP filename saved to $uploadDir on success
 *
 * Security: MIME validation uses getimagesize() — file extension is NOT trusted.
 *
 * @param  string $fileInput  $_FILES key (e.g. 'image')
 * @param  string $uploadDir  Absolute upload directory path
 * @return string|false|null
 */
function uploadFileOptimized($fileInput, $uploadDir)
{
    if (!isset($_FILES[$fileInput]) || $_FILES[$fileInput]['error'] !== UPLOAD_ERR_OK) {
        return null;
    }

    $file = $_FILES[$fileInput];
    $tmpPath = $file['tmp_name'];

    // --- 1. Size check: reject > 10 MB before any processing ---
    $maxBytes = 10 * 1024 * 1024; // 10 MB
    if ($file['size'] > $maxBytes) {
        return 'too_large';
    }

    // --- 2. MIME validation via getimagesize() (NOT file extension) ---
    $info = @getimagesize($tmpPath);
    if ($info === false) {
        return false; // Not a valid image
    }

    $mimeType = $info[2]; // IMAGETYPE_* constant
    $allowed = [IMAGETYPE_JPEG, IMAGETYPE_PNG, IMAGETYPE_WEBP];
    if (!in_array($mimeType, $allowed, true)) {
        return false; // Unsupported image type
    }

    // --- 3. Optimize → WebP ---
    return optimizeImageToWebP($tmpPath, $uploadDir, $mimeType);
}

// ---- CSRF Protection ----

function generateCSRF()
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function csrfField()
{
    return '<input type="hidden" name="csrf_token" value="' . generateCSRF() . '">';
}

function verifyCSRF()
{
    if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token']) {
        setFlash('error', 'Invalid request. Please try again.');
        return false;
    }
    return true;
}

// ---- Misc ----

function timeAgo($datetime)
{
    $time = strtotime($datetime);
    $diff = time() - $time;
    if ($diff < 60)
        return 'Just now';
    if ($diff < 3600)
        return floor($diff / 60) . 'm ago';
    if ($diff < 86400)
        return floor($diff / 3600) . 'h ago';
    if ($diff < 604800)
        return floor($diff / 86400) . 'd ago';
    return date('d/m/Y', $time);
}

function formatDate($date)
{
    return date('d/m/Y', strtotime($date));
}
