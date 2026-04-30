<?php
// One-time migration runner — delete this file after running
// Visit: http://localhost/saudi-tourism/database/run_bookings_migration.php
require_once __DIR__ . '/../config/database.php';

try {
    // Create bookings table if it doesn't exist
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS bookings (
            id           INT AUTO_INCREMENT PRIMARY KEY,
            trip_id      INT NOT NULL,
            tourist_id   INT NOT NULL,
            seats        INT NOT NULL DEFAULT 1,
            booking_date DATE NOT NULL,
            status       ENUM('pending','confirmed','cancelled') DEFAULT 'pending',
            created_at   TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (trip_id)    REFERENCES trips(id)          ON DELETE CASCADE,
            FOREIGN KEY (tourist_id) REFERENCES tourist(touristID) ON DELETE CASCADE,
            UNIQUE KEY unique_booking (trip_id, tourist_id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
    ");
    echo "<p style='color:green;font-family:monospace;'>✅ bookings table created (or already exists).</p>";

    // Show current state
    $count = $pdo->query("SELECT COUNT(*) FROM bookings")->fetchColumn();
    echo "<p style='font-family:monospace;'>Currently <strong>{$count}</strong> row(s) in bookings table.</p>";

    // Show table structure
    $cols = $pdo->query("DESCRIBE bookings")->fetchAll(PDO::FETCH_ASSOC);
    echo "<table border='1' cellpadding='6' style='font-family:monospace;border-collapse:collapse;'>";
    echo "<tr><th>Field</th><th>Type</th><th>Null</th><th>Key</th><th>Default</th></tr>";
    foreach ($cols as $col) {
        echo "<tr><td>{$col['Field']}</td><td>{$col['Type']}</td><td>{$col['Null']}</td><td>{$col['Key']}</td><td>{$col['Default']}</td></tr>";
    }
    echo "</table>";

    echo "<br><p style='color:red;font-family:monospace;'>⚠️ Delete this file (run_bookings_migration.php) after confirming!</p>";
} catch (Throwable $e) {
    echo "<p style='color:red;font-family:monospace;'>❌ Error: " . htmlspecialchars($e->getMessage()) . "</p>";
}
