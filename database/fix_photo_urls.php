<?php
/**
 * fix_photo_urls.php
 *
 * Replaces all hardcoded photos/ and ../photos/ references in PHP files
 * with the environment-safe photoUrl() helper.
 *
 * Run once from the project root:
 *   php database/fix_photo_urls.php
 */

$root = __DIR__ . '/..';

/**
 * Map: [file relative to project root] => [replacements to apply]
 * Each replacement: ['find' => string, 'replace' => string]
 *
 * Pattern for CSS background-image inline styles:
 *   url('../photos/filename')  →  url('<?php echo photoUrl("filename"); ?>')
 *   url('photos/filename')     →  url('<?php echo photoUrl("filename"); ?>')
 */
$files = [

    // ── ROOT LEVEL PAGES (use 'photos/...' — no leading ../) ────────
    'trips.php' => [
        ["url('photos/الرحلات2.jpeg')", "url('<?php echo photoUrl(\"الرحلات2.jpeg\"); ?>')"],
    ],
    'places.php' => [
        ["url('photos/PLACES.jpeg')", "url('<?php echo photoUrl(\"PLACES.jpeg\"); ?>')"],
    ],
    'events.php' => [
        ["url('photos/الايفنت.jpeg')", "url('<?php echo photoUrl(\"الايفنت.jpeg\"); ?>')"],
    ],
    'gallery.php' => [
        ["url('photos/صور.png')", "url('<?php echo photoUrl(\"صور.png\"); ?>')"],
    ],
    'contact.php' => [
        ["url('photos/كونتنت اس.jpeg')", "url('<?php echo photoUrl(\"كونتنت اس.jpeg\"); ?>')"],
    ],

    // ── TOURIST PAGES (use '../photos/...') ─────────────────────────
    'tourist/trip-plan.php' => [
        ["url('../photos/الرحلات2.jpeg')", "url('<?php echo photoUrl(\"الرحلات2.jpeg\"); ?>')"],
    ],
    'tourist/request-guide.php' => [
        ["url('../photos/شات السياح.jpeg')", "url('<?php echo photoUrl(\"شات السياح.jpeg\"); ?>')"],
    ],
    'tourist/profile.php' => [
        ["url('../photos/بروفايل السايح.jpeg')", "url('<?php echo photoUrl(\"بروفايل السايح.jpeg\"); ?>')"],
    ],
    'tourist/preferences.php' => [
        ["url('../photos/التفضيلات.jpeg')", "url('<?php echo photoUrl(\"التفضيلات.jpeg\"); ?>')"],
    ],
    'tourist/my-bookings.php' => [
        ["url('../photos/بوكينج السايح.jpeg')", "url('<?php echo photoUrl(\"بوكينج السايح.jpeg\"); ?>')"],
    ],
    'tourist/manage-trips.php' => [
        ["url('../photos/البرايفت تريب.png')", "url('<?php echo photoUrl(\"البرايفت تريب.png\"); ?>')"],
    ],
    'tourist/index.php' => [
        ["url('../photos/داشبورد الساىح.png')", "url('<?php echo photoUrl(\"داشبورد الساىح.png\"); ?>')"],
    ],
    'tourist/chat.php' => [
        ["url('../photos/شات السياح.jpeg')", "url('<?php echo photoUrl(\"شات السياح.jpeg\"); ?>')"],
    ],
    'tourist/add-trip.php' => [
        ["url('../photos/الرحلات2.jpeg')", "url('<?php echo photoUrl(\"الرحلات2.jpeg\"); ?>')"],
    ],

    // ── GUIDE PAGES ─────────────────────────────────────────────────
    'guide/chat.php' => [
        ["url('../photos/شات الجايد.jpeg')", "url('<?php echo photoUrl(\"شات الجايد.jpeg\"); ?>')"],
    ],
    'guide/index.php' => [
        ["url('../photos/تور جايد.jpeg')", "url('<?php echo photoUrl(\"تور جايد.jpeg\"); ?>')"],
    ],
    'guide/profile.php' => [
        ["url('../photos/بروفايل.jpeg')", "url('<?php echo photoUrl(\"بروفايل.jpeg\"); ?>')"],
    ],
    'guide/reviews.php' => [
        ["url('../photos/تقيماات السياح.jpeg')", "url('<?php echo photoUrl(\"تقيماات السياح.jpeg\"); ?>')"],
    ],
    'guide/requests.php' => [
        ["url('../photos/تور ريكويست.jpeg')", "url('<?php echo photoUrl(\"تور ريكويست.jpeg\"); ?>')"],
    ],
    'guide/my-trips.php' => [
        ["url('../photos/جروب تريب.jpeg')", "url('<?php echo photoUrl(\"جروب تريب.jpeg\"); ?>')"],
    ],
    'guide/bookings.php' => [
        ["url('../photos/تريب بوكينج.jpeg')", "url('<?php echo photoUrl(\"تريب بوكينج.jpeg\"); ?>')"],
    ],
    'guide/add-group-trip.php' => [
        ["url('../photos/جروب تريب.jpeg')", "url('<?php echo photoUrl(\"جروب تريب.jpeg\"); ?>')"],
    ],

    // ── ADMIN PAGES ──────────────────────────────────────────────────
    'admin/manage-tourists.php' => [
        ["url('../photos/مانج التوريست.png')", "url('<?php echo photoUrl(\"مانج التوريست.png\"); ?>')"],
    ],
    'admin/profile.php' => [
        ["url('../photos/بروفايل الادمن.png')", "url('<?php echo photoUrl(\"بروفايل الادمن.png\"); ?>')"],
    ],
    'admin/manage-trips.php' => [
        ["url('../photos/مانج الرحلات.png')", "url('<?php echo photoUrl(\"مانج الرحلات.png\"); ?>')"],
    ],
    'admin/manage-reviews.php' => [
        ["url('../photos/مانج الكومنتات.png')", "url('<?php echo photoUrl(\"مانج الكومنتات.png\"); ?>')"],
    ],
    'admin/manage-places.php' => [
        ["url('../photos/مانج الاماكن.png')", "url('<?php echo photoUrl(\"مانج الاماكن.png\"); ?>')"],
    ],
    'admin/manage-photos.php' => [
        ["url('../photos/مانج الجالرى.png')", "url('<?php echo photoUrl(\"مانج الجالرى.png\"); ?>')"],
    ],
    'admin/manage-guides.php' => [
        ["url('../photos/مانج التورجايد.png')", "url('<?php echo photoUrl(\"مانج التورجايد.png\"); ?>')"],
    ],
    'admin/manage-events.php' => [
        ["url('../photos/الايفنت.jpeg')", "url('<?php echo photoUrl(\"الايفنت.jpeg\"); ?>')"],
    ],
    'admin/index.php' => [
        ["url('../photos/داشبورد الادمن.png')", "url('<?php echo photoUrl(\"داشبورد الادمن.png\"); ?>')"],
    ],
];

// ─────────────────────────────────────────────────────────────────────
// Apply replacements
// ─────────────────────────────────────────────────────────────────────
$totalFiles  = 0;
$changedFiles = 0;
$errors      = [];

foreach ($files as $relPath => $replacements) {
    $fullPath = $root . '/' . $relPath;

    if (!file_exists($fullPath)) {
        $errors[] = "SKIP (not found): $relPath";
        continue;
    }

    $original = file_get_contents($fullPath);
    $updated  = $original;

    foreach ($replacements as [$find, $replace]) {
        $updated = str_replace($find, $replace, $updated);
    }

    $totalFiles++;

    if ($updated === $original) {
        echo "  NO CHANGE : $relPath\n";
        continue;
    }

    if (file_put_contents($fullPath, $updated) === false) {
        $errors[] = "ERROR writing: $relPath";
        continue;
    }

    $changedFiles++;
    echo "  ✔ UPDATED  : $relPath\n";
}

echo "\n";
echo "Summary: {$changedFiles}/{$totalFiles} files updated.\n";

if ($errors) {
    echo "\nWarnings:\n";
    foreach ($errors as $e) {
        echo "  ⚠ $e\n";
    }
}

echo "\nDone. All photos/ paths now use photoUrl() from includes/functions.php.\n";
