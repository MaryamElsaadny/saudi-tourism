<?php
// =============================================
// Language Switcher - Smart Tourism KSA
// =============================================
require_once __DIR__ . '/../includes/functions.php';

$allowed = ['en', 'ar'];
$lang = isset($_GET['lang']) && in_array($_GET['lang'], $allowed) ? $_GET['lang'] : 'en';

// Save to session
$_SESSION['lang'] = $lang;

// Save to cookie (30 days)
setcookie('site_lang', $lang, time() + (30 * 24 * 60 * 60), '/');

// Redirect back to referring page (or home). Ref may be path-only (e.g. /saudi-tourism/trips.php?x=1).
$ref = isset($_GET['ref']) ? rawurldecode((string) $_GET['ref']) : baseUrl() . '/index.php';
$ref = trim($ref);

$baseParsed = parse_url(baseUrl());
$scheme = $baseParsed['scheme'] ?? 'http';
$host    = $baseParsed['host'] ?? ($_SERVER['HTTP_HOST'] ?? 'localhost');
$basePath = isset($baseParsed['path']) ? rtrim($baseParsed['path'], '/') : '';

$parsedRef = parse_url($ref);
if ($parsedRef === false) {
    $ref = baseUrl() . '/index.php';
} elseif (!isset($parsedRef['host'])) {
    $path  = $parsedRef['path'] ?? '/';
    $query = isset($parsedRef['query']) && $parsedRef['query'] !== '' ? '?' . $parsedRef['query'] : '';
    $ref   = $scheme . '://' . $host . $path . $query;
} else {
    if (($parsedRef['host'] ?? '') !== $host) {
        $ref = baseUrl() . '/index.php';
    } else {
        $path  = $parsedRef['path'] ?? '/';
        $query = isset($parsedRef['query']) && $parsedRef['query'] !== '' ? '?' . $parsedRef['query'] : '';
        $ref   = $scheme . '://' . $host . $path . $query;
    }
}

// Optional: ref must stay under app base path if base path is set (avoid open redirects to other apps on same host)
if ($basePath !== '') {
    $refPath = parse_url($ref, PHP_URL_PATH) ?: '';
    if (!str_starts_with($refPath, $basePath)) {
        $ref = baseUrl() . '/index.php';
    }
}

header('Location: ' . $ref);
exit();
