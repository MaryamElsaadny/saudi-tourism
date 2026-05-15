<?php
// =============================================
// FULL ROLLBACK — Drop ALL bilingual columns
// from add_bilingual_columns.sql migration.
// Safe idempotent — skips if column absent.
// =============================================
require __DIR__ . '/../config/database.php';

$dropped = 0; $skipped = 0; $errors = 0;

function safeDrop(PDO $pdo, string $table, string $col): void {
    global $dropped, $skipped, $errors;
    $exists = (int)$pdo->query(
        "SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS
         WHERE TABLE_SCHEMA = DATABASE()
           AND TABLE_NAME   = '$table'
           AND COLUMN_NAME  = '$col'"
    )->fetchColumn();
    if (!$exists) { echo "  SKIP  $table.$col\n"; $skipped++; return; }
    try {
        $pdo->exec("ALTER TABLE `$table` DROP COLUMN `$col`");
        echo "  DROP  $table.$col ✓\n"; $dropped++;
    } catch (Throwable $e) {
        echo "  ERR   $table.$col → " . $e->getMessage() . "\n"; $errors++;
    }
}

echo "\n=== place ===\n";
safeDrop($pdo, 'place', 'placeTitle_en');
safeDrop($pdo, 'place', 'placeTitle_ar');
safeDrop($pdo, 'place', 'placeDesc_en');
safeDrop($pdo, 'place', 'placeDesc_ar');

echo "\n=== grouptrip ===\n";
safeDrop($pdo, 'grouptrip', 'tripTitle_en');
safeDrop($pdo, 'grouptrip', 'tripTitle_ar');
safeDrop($pdo, 'grouptrip', 'tripDesc_en');
safeDrop($pdo, 'grouptrip', 'tripDesc_ar');

echo "\n=== event ===\n";
safeDrop($pdo, 'event', 'eventTitle_en');
safeDrop($pdo, 'event', 'eventTitle_ar');
safeDrop($pdo, 'event', 'eventDesc_en');
safeDrop($pdo, 'event', 'eventDesc_ar');

echo "\n=== activities ===\n";
safeDrop($pdo, 'activities', 'name_en');
safeDrop($pdo, 'activities', 'name_ar');

echo "\n=== cities ===\n";
safeDrop($pdo, 'cities', 'name_en');
safeDrop($pdo, 'cities', 'name_ar');
safeDrop($pdo, 'cities', 'desc_en');
safeDrop($pdo, 'cities', 'desc_ar');

echo "\n=== categories ===\n";
safeDrop($pdo, 'categories', 'name_en');
safeDrop($pdo, 'categories', 'name_ar');

echo "\n=== photo ===\n";
safeDrop($pdo, 'photo', 'title_en');
safeDrop($pdo, 'photo', 'title_ar');
safeDrop($pdo, 'photo', 'photoDesc_en');
safeDrop($pdo, 'photo', 'photoDesc_ar');

echo "\n=== trips ===\n";
safeDrop($pdo, 'trips', 'title_en');
safeDrop($pdo, 'trips', 'title_ar');
safeDrop($pdo, 'trips', 'description_en');
safeDrop($pdo, 'trips', 'description_ar');

echo "\n";
echo "✅ Done! Dropped=$dropped  Skipped=$skipped  Errors=$errors\n";
echo "All bilingual columns from add_bilingual_columns.sql have been removed.\n";
echo "Original single-language schema restored.\n";
