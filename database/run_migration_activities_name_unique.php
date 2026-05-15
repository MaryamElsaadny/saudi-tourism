<?php
// ============================================================
// Migration — Drop UNIQUE on activities.name_en (and name_ar)
// Allows duplicate activity names per city/context.
// Safe: only removes unique indexes; does not alter columns or data.
// ============================================================
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';

header('Content-Type: text/plain; charset=utf-8');

$steps = [];
$errors = [];

function migrationStep(PDO $pdo, string $label, callable $fn): void
{
    global $steps, $errors;
    try {
        $fn($pdo);
        $steps[] = "OK: $label";
    } catch (Throwable $e) {
        $errors[] = "FAIL: $label — " . $e->getMessage();
    }
}

function indexExists(PDO $pdo, string $table, string $indexName): bool
{
    $stmt = $pdo->prepare(
        'SELECT 1 FROM information_schema.STATISTICS
         WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND INDEX_NAME = ?
         LIMIT 1'
    );
    $stmt->execute([$table, $indexName]);

    return (bool) $stmt->fetchColumn();
}

function indexIsUnique(PDO $pdo, string $table, string $indexName): bool
{
    $stmt = $pdo->prepare(
        'SELECT NON_UNIQUE FROM information_schema.STATISTICS
         WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND INDEX_NAME = ?
         LIMIT 1'
    );
    $stmt->execute([$table, $indexName]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);

    return $row !== false && (int) ($row['NON_UNIQUE'] ?? 1) === 0;
}

echo "=== Activities name unique index migration ===\n\n";

echo "Current indexes on activities:\n";
$idx = $pdo->query('SHOW INDEX FROM activities')->fetchAll(PDO::FETCH_ASSOC);
foreach ($idx as $row) {
    echo sprintf(
        "  - %s (%s) %s\n",
        $row['Key_name'],
        $row['Column_name'],
        (int) $row['Non_unique'] === 0 ? 'UNIQUE' : 'NON-UNIQUE'
    );
}
echo "\n";

// Drop UNIQUE name_en (primary fix for duplicate entry errors)
migrationStep($pdo, 'Drop UNIQUE index name_en on activities', function (PDO $pdo) {
    if (!indexExists($pdo, 'activities', 'name_en')) {
        return;
    }
    if (!indexIsUnique($pdo, 'activities', 'name_en')) {
        return;
    }
    $pdo->exec('ALTER TABLE `activities` DROP INDEX `name_en`');
});

// Optional non-unique index for search/filter performance
migrationStep($pdo, 'Add non-unique index idx_activities_name_en', function (PDO $pdo) {
    if (indexExists($pdo, 'activities', 'idx_activities_name_en')) {
        return;
    }
    if (!pdo_has_column($pdo, 'activities', 'name_en')) {
        return;
    }
    $pdo->exec('ALTER TABLE `activities` ADD INDEX `idx_activities_name_en` (`name_en`)');
});

// name_ar also has UNIQUE in schema — duplicates are valid; drop if present
migrationStep($pdo, 'Drop UNIQUE index name_ar on activities (if unique)', function (PDO $pdo) {
    if (!indexExists($pdo, 'activities', 'name_ar')) {
        return;
    }
    if (!indexIsUnique($pdo, 'activities', 'name_ar')) {
        return;
    }
    $pdo->exec('ALTER TABLE `activities` DROP INDEX `name_ar`');
});

migrationStep($pdo, 'Add non-unique index idx_activities_name_ar', function (PDO $pdo) {
    if (indexExists($pdo, 'activities', 'idx_activities_name_ar')) {
        return;
    }
    if (!pdo_has_column($pdo, 'activities', 'name_ar')) {
        return;
    }
    $pdo->exec('ALTER TABLE `activities` ADD INDEX `idx_activities_name_ar` (`name_ar`)');
});

foreach ($steps as $s) {
    echo $s . "\n";
}
foreach ($errors as $e) {
    echo $e . "\n";
}

echo "\nIndexes after migration:\n";
$idx2 = $pdo->query('SHOW INDEX FROM activities')->fetchAll(PDO::FETCH_ASSOC);
foreach ($idx2 as $row) {
    if (($row['Key_name'] ?? '') === 'PRIMARY') {
        continue;
    }
    echo sprintf(
        "  - %s (%s) %s\n",
        $row['Key_name'],
        $row['Column_name'],
        (int) $row['Non_unique'] === 0 ? 'UNIQUE' : 'NON-UNIQUE'
    );
}

echo "\n" . (empty($errors) ? 'Done.' : 'Completed with errors.') . "\n";
