<?php
require 'config/database.php';
$pdo->exec('ALTER TABLE activities ADD COLUMN IF NOT EXISTS image_url VARCHAR(500) NULL');
echo "Success";
