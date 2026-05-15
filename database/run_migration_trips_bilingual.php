<?php
/**
 * Safe migration: add bilingual title/description columns to trips if missing.
 * Does not remove legacy columns. Safe to re-run.
 */
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';

header('Content-Type: text/plain; charset=utf-8');

$dbName = $pdo->query('SELECT DATABASE()')->fetchColumn();
$ok = 0;
$skipped = 0;
$errors = [];

function tripsAddCol(PDO $pdo, string $db, string $col, string $def, string $after): void
{
    global $ok, $skipped, $errors;
    if (pdo_has_column($pdo, 'trips', $col)) {
        $skipped++;
        return;
    }
    try {
        $pdo->exec("ALTER TABLE `trips` ADD COLUMN `$col` $def AFTER `$after`");
        $ok++;
        echo "Added trips.$col\n";
    } catch (PDOException $e) {
        $errors[] = "trips.$col: " . $e->getMessage();
    }
}

$afterTitle = pdo_has_column($pdo, 'trips', 'title') ? 'title' : 'id';
$afterDesc  = pdo_has_column($pdo, 'trips', 'description') ? 'description' : 'title_ar';

tripsAddCol($pdo, $dbName, 'title_en', 'VARCHAR(200) NULL', $afterTitle);
tripsAddCol($pdo, $dbName, 'title_ar', 'VARCHAR(200) NULL', 'title_en');
tripsAddCol($pdo, $dbName, 'description_en', 'TEXT NULL', $afterDesc);
tripsAddCol($pdo, $dbName, 'description_ar', 'TEXT NULL', 'description_en');

if (pdo_has_column($pdo, 'trips', 'title') && pdo_has_column($pdo, 'trips', 'title_en')) {
    try {
        $pdo->exec("UPDATE `trips` SET `title_en` = `title` WHERE (`title_en` IS NULL OR `title_en` = '') AND `title` IS NOT NULL AND `title` != ''");
        $pdo->exec("UPDATE `trips` SET `title_ar` = `title` WHERE (`title_ar` IS NULL OR `title_ar` = '') AND `title` IS NOT NULL AND `title` != ''");
        $ok++;
        echo "Backfilled title_en/ar from legacy title\n";
    } catch (PDOException $e) {
        $errors[] = 'backfill title: ' . $e->getMessage();
    }
}

if (pdo_has_column($pdo, 'trips', 'description') && pdo_has_column($pdo, 'trips', 'description_en')) {
    try {
        $pdo->exec("UPDATE `trips` SET `description_en` = `description` WHERE (`description_en` IS NULL OR `description_en` = '') AND `description` IS NOT NULL");
        $pdo->exec("UPDATE `trips` SET `description_ar` = `description` WHERE (`description_ar` IS NULL OR `description_ar` = '') AND `description` IS NOT NULL");
        $ok++;
        echo "Backfilled description_en/ar from legacy description\n";
    } catch (PDOException $e) {
        $errors[] = 'backfill description: ' . $e->getMessage();
    }
}

echo "\nDone. Added/updated: $ok, skipped (exists): $skipped\n";
if ($errors) {
    echo "Errors:\n" . implode("\n", $errors) . "\n";
}
