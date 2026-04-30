<?php
// =============================================
// LEGACY PAGE — Redirects to new Trips system
// tourist/group-trips.php → /trips.php
// =============================================
require_once __DIR__ . '/../includes/functions.php';
requireRole('tourist');

// Graceful redirect — old bookmarks / links still work
setFlash('success', 'Group Trips have moved! Explore all available trips below.');
redirect(baseUrl() . '/trips.php');
