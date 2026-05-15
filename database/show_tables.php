<?php
require_once __DIR__ . '/../config/database.php';
$stmt = $pdo->query("SHOW TABLES");
$tables = $stmt->fetchAll(PDO::FETCH_COLUMN);
echo "Tables:\n" . implode("\n", $tables);
