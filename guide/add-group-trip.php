<?php
// =============================================
// LEGACY PAGE — Add Group Trip (old system)
// Redirects to the new unified Trips system
// guide/add-group-trip.php → /trips.php
// =============================================
require_once __DIR__ . '/../includes/functions.php';
requireRole('guide');

// Graceful redirect — guides now use the admin-managed trips system
setFlash('success', 'Trip creation is now managed through the new unified Trips system.');
redirect(baseUrl() . '/trips.php');
