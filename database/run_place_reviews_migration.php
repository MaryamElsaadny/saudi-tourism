<?php
require __DIR__ . '/../config/database.php';
$sql = "CREATE TABLE IF NOT EXISTS place_reviews (
    id INT AUTO_INCREMENT PRIMARY KEY,
    place_id INT(11) NOT NULL,
    user_id INT(11) NOT NULL,
    user_type ENUM('tourist', 'guide', 'admin') NOT NULL,
    rating INT NOT NULL CHECK(rating >= 1 AND rating <= 5),
    review_text TEXT DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY unique_user_place (place_id, user_id, user_type),
    FOREIGN KEY (place_id) REFERENCES place(placeID) ON DELETE CASCADE
)";
try {
    $pdo->exec($sql);
    echo "Migration successful.\n";
} catch (PDOException $e) {
    echo "Error: " . $e->getMessage() . "\n";
}
