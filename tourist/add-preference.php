<?php
// =============================================
// add-preference.php — RETIRED
// All preference management is now handled by preferences.php
// (single-record upsert model: one row per tourist)
// =============================================
require_once __DIR__ . '/../includes/functions.php';
requireRole('tourist');

// Redirect permanently to the unified preferences page
redirect(baseUrl() . '/tourist/preferences.php');
