<?php
require 'd:/xampp/htdocs/saudi-tourism/config/database.php';
$pdo->exec("CREATE TABLE IF NOT EXISTS touristreview (
    reviewID  INT AUTO_INCREMENT PRIMARY KEY,
    guideID   INT NOT NULL,
    touristID INT NOT NULL,
    rating    INT NOT NULL DEFAULT 5,
    reviewBody TEXT,
    reviewDate DATE,
    FOREIGN KEY (guideID)   REFERENCES tourguide(tourID)  ON DELETE CASCADE,
    FOREIGN KEY (touristID) REFERENCES tourist(touristID) ON DELETE CASCADE,
    UNIQUE KEY uq_guide_tourist (guideID, touristID)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
echo "touristreview table: OK\n";

// Also add isRead column to chat if missing
try {
    $pdo->exec("ALTER TABLE chat ADD COLUMN IF NOT EXISTS isRead TINYINT(1) DEFAULT 0");
    echo "chat.isRead: OK\n";
} catch(PDOException $e) { echo "chat.isRead note: ".$e->getMessage()."\n"; }

// Also add rating column to tourguidereview if missing
try {
    $pdo->exec("ALTER TABLE tourguidereview ADD COLUMN IF NOT EXISTS rating INT NOT NULL DEFAULT 5");
    echo "tourguidereview.rating: OK\n";
} catch(PDOException $e) { echo "tourguidereview.rating note: ".$e->getMessage()."\n"; }

echo "DONE\n";
