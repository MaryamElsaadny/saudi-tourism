<?php
// =============================================
// ROLLBACK — Drop today's bilingual additions
// SAFE: only drops columns added in today's
// Phase 1 migration. Pre-existing bilingual
// columns (trips, place title/desc, events,
// categories, cities, photo, grouptrip) are
// left completely untouched.
// =============================================
require __DIR__ . '/../config/database.php';

$dropped = 0; $skipped = 0; $errs = 0;

function safeDrop(PDO $pdo, string $table, string $col): void {
    global $dropped, $skipped, $errs;
    $exists = (int)$pdo->query(
        "SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS
         WHERE TABLE_SCHEMA = DATABASE()
           AND TABLE_NAME   = '$table'
           AND COLUMN_NAME  = '$col'"
    )->fetchColumn();
    if (!$exists) { echo "  SKIP  $table.$col (not found)\n"; $skipped++; return; }
    try {
        $pdo->exec("ALTER TABLE `$table` DROP COLUMN `$col`");
        echo "  DROP  $table.$col\n";
        $dropped++;
    } catch (Throwable $e) {
        echo "  ERR   $table.$col → " . $e->getMessage() . "\n";
        $errs++;
    }
}

// ── activities (keep name_en, name_ar — they pre-existed) ────────
echo "\n=== activities ===\n";
safeDrop($pdo, 'activities', 'description_en');
safeDrop($pdo, 'activities', 'description_ar');

// ── airports ─────────────────────────────────────────────────────
echo "\n=== airports ===\n";
safeDrop($pdo, 'airports', 'name_en');
safeDrop($pdo, 'airports', 'name_ar');

// ── hotels ───────────────────────────────────────────────────────
echo "\n=== hotels ===\n";
safeDrop($pdo, 'hotels', 'name_en');
safeDrop($pdo, 'hotels', 'name_ar');
safeDrop($pdo, 'hotels', 'address_en');
safeDrop($pdo, 'hotels', 'address_ar');

// ── place (keep placeTitle_en/ar, placeDesc_en/ar — pre-existed) ─
echo "\n=== place ===\n";
safeDrop($pdo, 'place', 'placeLocation_en');
safeDrop($pdo, 'place', 'placeLocation_ar');

// ── place_reviews ─────────────────────────────────────────────────
echo "\n=== place_reviews ===\n";
safeDrop($pdo, 'place_reviews', 'review_text_en');
safeDrop($pdo, 'place_reviews', 'review_text_ar');

// ── privatetrip ───────────────────────────────────────────────────
echo "\n=== privatetrip ===\n";
safeDrop($pdo, 'privatetrip', 'Destination_en');
safeDrop($pdo, 'privatetrip', 'Destination_ar');
safeDrop($pdo, 'privatetrip', 'description_en');
safeDrop($pdo, 'privatetrip', 'description_ar');
safeDrop($pdo, 'privatetrip', 'guide_notes_en');
safeDrop($pdo, 'privatetrip', 'guide_notes_ar');

// ── regions ───────────────────────────────────────────────────────
echo "\n=== regions ===\n";
safeDrop($pdo, 'regions', 'name_en');
safeDrop($pdo, 'regions', 'name_ar');

// ── restaurants ───────────────────────────────────────────────────
echo "\n=== restaurants ===\n";
safeDrop($pdo, 'restaurants', 'name_en');
safeDrop($pdo, 'restaurants', 'name_ar');
safeDrop($pdo, 'restaurants', 'cuisine_en');
safeDrop($pdo, 'restaurants', 'cuisine_ar');
safeDrop($pdo, 'restaurants', 'address_en');
safeDrop($pdo, 'restaurants', 'address_ar');

// ── seasons ───────────────────────────────────────────────────────
echo "\n=== seasons ===\n";
safeDrop($pdo, 'seasons', 'name_en');
safeDrop($pdo, 'seasons', 'name_ar');
safeDrop($pdo, 'seasons', 'description_en');
safeDrop($pdo, 'seasons', 'description_ar');

// ── tourguide ─────────────────────────────────────────────────────
echo "\n=== tourguide ===\n";
safeDrop($pdo, 'tourguide', 'bio_en');
safeDrop($pdo, 'tourguide', 'bio_ar');
safeDrop($pdo, 'tourguide', 'specialization_en');
safeDrop($pdo, 'tourguide', 'specialization_ar');

// ── tourguidereview ───────────────────────────────────────────────
echo "\n=== tourguidereview ===\n";
safeDrop($pdo, 'tourguidereview', 'reviewBody_en');
safeDrop($pdo, 'tourguidereview', 'reviewBody_ar');

// ── touristreview ─────────────────────────────────────────────────
echo "\n=== touristreview ===\n";
safeDrop($pdo, 'touristreview', 'reviewBody_en');
safeDrop($pdo, 'touristreview', 'reviewBody_ar');

echo "\n";
echo "✅ Rollback complete!\n";
echo "   Dropped : $dropped columns\n";
echo "   Skipped : $skipped columns\n";
echo "   Errors  : $errs\n";
echo "\nPre-existing bilingual columns (trips, place, event, etc.) were NOT touched.\n";
