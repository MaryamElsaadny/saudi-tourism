<?php
require_once __DIR__ . '/../config/database.php';

echo "Fixing activities table...\n";

$columnsToAdd = [
    'city_id'     => 'INT NULL',
    'category_id' => 'INT NULL',
    'season_id'   => 'INT NULL',
    'description' => 'TEXT NULL'
];

foreach ($columnsToAdd as $col => $type) {
    try {
        $pdo->exec("ALTER TABLE activities ADD COLUMN $col $type");
        echo "Added column $col to activities.\n";
    } catch (PDOException $e) {
        if (strpos($e->getMessage(), 'Duplicate column name') !== false) {
            echo "Column $col already exists.\n";
        } else {
            echo "Error adding $col: " . $e->getMessage() . "\n";
        }
    }
}

try {
    $pdo->exec("ALTER TABLE activities ADD CONSTRAINT fk_act_city FOREIGN KEY (city_id) REFERENCES cities(id) ON DELETE SET NULL");
    echo "Added foreign key fk_act_city.\n";
} catch (PDOException $e) {
    echo "Foreign key fk_act_city may already exist or error: " . $e->getMessage() . "\n";
}

try {
    $pdo->exec("ALTER TABLE activities ADD CONSTRAINT fk_act_cat FOREIGN KEY (category_id) REFERENCES categories(id) ON DELETE SET NULL");
    echo "Added foreign key fk_act_cat.\n";
} catch (PDOException $e) {
    echo "Foreign key fk_act_cat may already exist or error: " . $e->getMessage() . "\n";
}

try {
    $pdo->exec("ALTER TABLE activities ADD CONSTRAINT fk_act_season FOREIGN KEY (season_id) REFERENCES seasons(id) ON DELETE SET NULL");
    echo "Added foreign key fk_act_season.\n";
} catch (PDOException $e) {
    echo "Foreign key fk_act_season may already exist or error: " . $e->getMessage() . "\n";
}

echo "Done.\n";
