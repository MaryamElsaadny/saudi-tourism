<?php
// =============================================
// LEGACY PAGE — Redirects to new Trips system
// guide/group-trips.php → /trips.php
// =============================================
require_once __DIR__ . '/../includes/functions.php';
requireRole('guide');

// Graceful redirect — old bookmarks / links still work
setFlash('success', 'Group Trips have moved to the new unified Trips system.');
redirect(baseUrl() . '/trips.php');
