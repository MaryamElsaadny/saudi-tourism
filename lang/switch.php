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

// Redirect back to referring page (or home)
$ref = isset($_GET['ref']) ? urldecode($_GET['ref']) : baseUrl() . '/index.php';

// Basic safety — only allow redirects within the same host
$parsedRef = parse_url($ref);
$parsedHost = parse_url(baseUrl());
if (!isset($parsedRef['host']) || $parsedRef['host'] !== $parsedHost['host']) {
    $ref = baseUrl() . '/index.php';
}

header('Location: ' . $ref);
exit();
