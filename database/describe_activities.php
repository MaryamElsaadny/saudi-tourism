<?php
require_once __DIR__ . '/../config/database.php';
try {
    $stmt = $pdo->query("DESCRIBE activities");
    print_r($stmt->fetchAll(PDO::FETCH_ASSOC));
} catch (PDOException $e) {
    echo "Error: " . $e->getMessage();
}
