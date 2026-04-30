<?php
/**
 * Run Private Trip Migration
 * Visit: http://localhost/saudi-tourism/database/run_private_trip_migration.php
 */
require_once __DIR__ . '/../config/database.php';

header('Content-Type: text/plain; charset=utf-8');
echo "=== Private Trip Migration Runner ===\n\n";

$sql = file_get_contents(__DIR__ . '/private_trip_migration.sql'); // same folder

// Split by statement delimiter (handle DELIMITER changes manually)
// We'll execute the safe ALTER / UPDATE statements directly
$statements = [
    // Extend privatetrip
    "ALTER TABLE privatetrip ADD COLUMN IF NOT EXISTS guideID INT DEFAULT NULL",
    "ALTER TABLE privatetrip ADD COLUMN IF NOT EXISTS trip_type VARCHAR(50) DEFAULT 'Cultural'",
    "ALTER TABLE privatetrip ADD COLUMN IF NOT EXISTS num_persons INT DEFAULT 1",
    "ALTER TABLE privatetrip ADD COLUMN IF NOT EXISTS budget_min DECIMAL(10,2) DEFAULT 0",
    "ALTER TABLE privatetrip ADD COLUMN IF NOT EXISTS budget_max DECIMAL(10,2) DEFAULT 5000",
    "ALTER TABLE privatetrip ADD COLUMN IF NOT EXISTS description TEXT",
    "ALTER TABLE privatetrip ADD COLUMN IF NOT EXISTS trip_image VARCHAR(255) DEFAULT NULL",
    "ALTER TABLE privatetrip ADD COLUMN IF NOT EXISTS latitude DECIMAL(10,8) DEFAULT NULL",
    "ALTER TABLE privatetrip ADD COLUMN IF NOT EXISTS longitude DECIMAL(11,8) DEFAULT NULL",
    "ALTER TABLE privatetrip ADD COLUMN IF NOT EXISTS status VARCHAR(30) DEFAULT 'draft'",
    "ALTER TABLE privatetrip ADD COLUMN IF NOT EXISTS guide_notes TEXT DEFAULT NULL",
    "ALTER TABLE privatetrip ADD COLUMN IF NOT EXISTS created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP",

    // Foreign key for guideID - ignore error if exists
    "ALTER TABLE privatetrip ADD CONSTRAINT fk_pt_guide FOREIGN KEY (guideID) REFERENCES tourguide(tourID) ON DELETE SET NULL",

    // Extend tripplan
    "ALTER TABLE tripplan ADD COLUMN IF NOT EXISTS day_number INT DEFAULT 1",
    "ALTER TABLE tripplan ADD COLUMN IF NOT EXISTS sort_order INT DEFAULT 0",
    "ALTER TABLE tripplan ADD COLUMN IF NOT EXISTS added_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP",

    // Extend tourguide
    "ALTER TABLE tourguide ADD COLUMN IF NOT EXISTS specialization VARCHAR(100) DEFAULT 'General Tours'",
    "ALTER TABLE tourguide ADD COLUMN IF NOT EXISTS avg_rating DECIMAL(3,2) DEFAULT 4.50",
    "ALTER TABLE tourguide ADD COLUMN IF NOT EXISTS bio TEXT DEFAULT NULL",

    // Update specializations
    "UPDATE tourguide SET specialization = 'Heritage & History Tours' WHERE tourID = 1 AND specialization = 'General Tours'",
    "UPDATE tourguide SET specialization = 'Adventure & Nature Tours' WHERE tourID = 2 AND specialization = 'General Tours'",
    "UPDATE tourguide SET specialization = 'Cultural & Religious Tours' WHERE tourID = 3 AND specialization = 'General Tours'",
    "UPDATE tourguide SET specialization = 'Luxury & City Tours' WHERE tourID = 4 AND specialization = 'General Tours'",

    // Extend place table
    "ALTER TABLE place ADD COLUMN IF NOT EXISTS placeImage2 VARCHAR(255) DEFAULT NULL",
    "ALTER TABLE place ADD COLUMN IF NOT EXISTS placeImage3 VARCHAR(255) DEFAULT NULL",
    "ALTER TABLE place ADD COLUMN IF NOT EXISTS avg_rating DECIMAL(3,2) DEFAULT 4.00",
    "ALTER TABLE place ADD COLUMN IF NOT EXISTS duration_hours DECIMAL(4,2) DEFAULT 2.00",
];

$errors = 0;
foreach ($statements as $i => $stmt) {
    try {
        $pdo->exec($stmt);
        echo "✓ Statement " . ($i+1) . " OK\n";
    } catch (PDOException $e) {
        // Ignore "Duplicate column" and "Duplicate key" errors (already migrated)
        $code = $e->errorInfo[1] ?? 0;
        if (in_array($code, [1060, 1061, 1062, 1826])) {
            echo "~ Statement " . ($i+1) . " already applied (skipped)\n";
        } else {
            echo "✗ Statement " . ($i+1) . " ERROR: " . $e->getMessage() . "\n";
            $errors++;
        }
    }
}

echo "\n";
if ($errors === 0) {
    echo "=== Migration completed successfully! ===\n";
    echo "You can now delete or disable this file.\n";
} else {
    echo "=== Migration finished with {$errors} error(s). Check above. ===\n";
}
