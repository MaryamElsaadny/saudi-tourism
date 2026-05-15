<?php
/**
 * run_bilingual_migration.php
 * Safely adds bilingual _ar/_en columns. Safe to re-run (skips existing columns).
 */
require_once __DIR__ . '/../config/database.php';

$dbName  = $pdo->query("SELECT DATABASE()")->fetchColumn();
$ok      = 0;
$skipped = 0;
$errors  = [];

function addCol(PDO $pdo, string $db, string $tbl, string $col, string $def, string $after): void {
    global $ok, $skipped, $errors;
    $exists = (int)$pdo->query(
        "SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS
         WHERE TABLE_SCHEMA='$db' AND TABLE_NAME='$tbl' AND COLUMN_NAME='$col'"
    )->fetchColumn();
    if ($exists) { $skipped++; return; }
    try {
        $pdo->exec("ALTER TABLE `$tbl` ADD COLUMN `$col` $def AFTER `$after`");
        $ok++;
    } catch (PDOException $e) {
        $errors[] = "ALTER $tbl ADD $col: " . $e->getMessage();
    }
}

function upd(PDO $pdo, string $sql): void {
    global $ok, $errors;
    try { $pdo->exec($sql); $ok++; }
    catch (PDOException $e) { $errors[] = "UPDATE: " . $e->getMessage(); }
}

// ── place ─────────────────────────────────────
addCol($pdo,$dbName,'place','placeTitle_en','VARCHAR(200) NULL','placeTitle');
addCol($pdo,$dbName,'place','placeTitle_ar','VARCHAR(200) NULL','placeTitle_en');
addCol($pdo,$dbName,'place','placeDesc_en', 'TEXT NULL',       'placeDesc');
addCol($pdo,$dbName,'place','placeDesc_ar', 'TEXT NULL',       'placeDesc_en');
upd($pdo,"UPDATE `place` SET `placeTitle_en`=`placeTitle` WHERE `placeTitle_en` IS NULL OR `placeTitle_en`=''");
upd($pdo,"UPDATE `place` SET `placeDesc_en`=`placeDesc`   WHERE `placeDesc_en`  IS NULL OR `placeDesc_en`=''");

// ── grouptrip ─────────────────────────────────
addCol($pdo,$dbName,'grouptrip','tripTitle_en','VARCHAR(200) NULL','tripTitle');
addCol($pdo,$dbName,'grouptrip','tripTitle_ar','VARCHAR(200) NULL','tripTitle_en');
addCol($pdo,$dbName,'grouptrip','tripDesc_en', 'TEXT NULL',       'tripDesc');
addCol($pdo,$dbName,'grouptrip','tripDesc_ar', 'TEXT NULL',       'tripDesc_en');
upd($pdo,"UPDATE `grouptrip` SET `tripTitle_en`=`tripTitle` WHERE `tripTitle_en` IS NULL OR `tripTitle_en`=''");
upd($pdo,"UPDATE `grouptrip` SET `tripDesc_en`=`tripDesc`   WHERE `tripDesc_en`  IS NULL OR `tripDesc_en`=''");

// ── event ─────────────────────────────────────
addCol($pdo,$dbName,'event','eventTitle_en','VARCHAR(200) NULL','eventTitle');
addCol($pdo,$dbName,'event','eventTitle_ar','VARCHAR(200) NULL','eventTitle_en');
addCol($pdo,$dbName,'event','eventDesc_en', 'TEXT NULL',       'eventDesc');
addCol($pdo,$dbName,'event','eventDesc_ar', 'TEXT NULL',       'eventDesc_en');
upd($pdo,"UPDATE `event` SET `eventTitle_en`=`eventTitle` WHERE `eventTitle_en` IS NULL OR `eventTitle_en`=''");
upd($pdo,"UPDATE `event` SET `eventDesc_en`=`eventDesc`   WHERE `eventDesc_en`  IS NULL OR `eventDesc_en`=''");

// ── activities ────────────────────────────────
addCol($pdo,$dbName,'activities','name_en','VARCHAR(100) NULL','name');
addCol($pdo,$dbName,'activities','name_ar','VARCHAR(100) NULL','name_en');
upd($pdo,"UPDATE `activities` SET `name_en`=`name` WHERE `name_en` IS NULL OR `name_en`=''");

// ── cities ────────────────────────────────────
addCol($pdo,$dbName,'cities','name_en','VARCHAR(100) NULL','name');
addCol($pdo,$dbName,'cities','name_ar','VARCHAR(100) NULL','name_en');
addCol($pdo,$dbName,'cities','desc_en','TEXT NULL',        'description');
addCol($pdo,$dbName,'cities','desc_ar','TEXT NULL',        'desc_en');
upd($pdo,"UPDATE `cities` SET `name_en`=`name`        WHERE `name_en` IS NULL OR `name_en`=''");
upd($pdo,"UPDATE `cities` SET `desc_en`=`description` WHERE `desc_en` IS NULL OR `desc_en`=''");

foreach ([
    'Riyadh'=>'الرياض','Jeddah'=>'جدة','Mecca'=>'مكة المكرمة','Medina'=>'المدينة المنورة',
    'AlUla'=>'العلا','Al-Ula'=>'العلا','Abha'=>'أبها','Taif'=>'الطائف','Baha'=>'الباحة',
    'Jazan'=>'جازان','Yanbu'=>'ينبع','Umluj'=>'أملج','Dammam'=>'الدمام','Khobar'=>'الخبر',
    'Al Ahsa'=>'الأحساء','Tabuk'=>'تبوك','Qassim'=>'القصيم','Neom'=>'نيوم','NEOM'=>'نيوم',
] as $en => $ar) {
    $enE = $pdo->quote($en); $arE = $pdo->quote($ar);
    upd($pdo,"UPDATE `cities` SET `name_ar`=$arE WHERE `name`=$enE AND (`name_ar` IS NULL OR `name_ar`='')");
}

// ── categories ────────────────────────────────
addCol($pdo,$dbName,'categories','name_en','VARCHAR(100) NULL','name');
addCol($pdo,$dbName,'categories','name_ar','VARCHAR(100) NULL','name_en');
upd($pdo,"UPDATE `categories` SET `name_en`=`name` WHERE `name_en` IS NULL OR `name_en`=''");

foreach ([
    'entertainment'=>'ترفيهي','natural'=>'طبيعي وصحراء','heritage'=>'تراثي وثقافي',
    'marine'=>'بحري','shopping'=>'تسوق','religious'=>'ديني','adventure'=>'مغامرات',
] as $en => $ar) {
    $enE = $pdo->quote($en); $arE = $pdo->quote($ar);
    upd($pdo,"UPDATE `categories` SET `name_ar`=$arE WHERE LOWER(`name`)=$enE AND (`name_ar` IS NULL OR `name_ar`='')");
}

// ── photo ─────────────────────────────────────
addCol($pdo,$dbName,'photo','title_en',    'VARCHAR(200) NULL','title');
addCol($pdo,$dbName,'photo','title_ar',    'VARCHAR(200) NULL','title_en');
addCol($pdo,$dbName,'photo','photoDesc_en','VARCHAR(255) NULL','photoDesc');
addCol($pdo,$dbName,'photo','photoDesc_ar','VARCHAR(255) NULL','photoDesc_en');
upd($pdo,"UPDATE `photo` SET `title_en`=`title`         WHERE `title_en`     IS NULL OR `title_en`=''");
upd($pdo,"UPDATE `photo` SET `photoDesc_en`=`photoDesc` WHERE `photoDesc_en` IS NULL OR `photoDesc_en`=''");

// ── Report ────────────────────────────────────
echo "=== Bilingual Migration ===\n";
echo "OK:      $ok\n";
echo "Skipped: $skipped\n";
echo "Errors:  " . count($errors) . "\n";
if ($errors) { foreach ($errors as $e) echo "  ERR: $e\n"; }
else { echo "SUCCESS: All columns created and data seeded.\n"; }
