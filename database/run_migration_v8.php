<?php
// ============================================================
// Migration V8 — Wizard Data Fix
// Fixes city_season mappings, adds missing Special cities,
// seeds hotels table or restores hotels_cache with real data.
// ALL statements are safe / idempotent.
// ============================================================
require_once __DIR__ . '/../config/database.php';

$steps = [];
$errors = [];

function run(PDO $pdo, string $label, string $sql): void {
    global $steps, $errors;
    try {
        $pdo->exec($sql);
        $steps[] = "✅ $label";
    } catch (Throwable $e) {
        $errors[] = "❌ $label — " . $e->getMessage();
    }
}

// ── 1. Ensure hotels table exists (real hotel data storage) ──
run($pdo, 'Create hotels table', "
    CREATE TABLE IF NOT EXISTS hotels (
        id          INT AUTO_INCREMENT PRIMARY KEY,
        city_id     INT NOT NULL,
        name        VARCHAR(200) NOT NULL,
        stars       TINYINT NOT NULL DEFAULT 3,
        price_sar   INT NOT NULL DEFAULT 300,
        rating      DECIMAL(3,1) DEFAULT 4.0,
        reviews     INT DEFAULT 100,
        address     VARCHAR(300) DEFAULT '',
        image_url   VARCHAR(500) DEFAULT NULL,
        is_deleted  TINYINT(1) DEFAULT 0,
        created_at  TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        INDEX idx_hotels_city (city_id)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
");

// ── 2. Ensure restaurants table exists ─────────────────────
run($pdo, 'Create restaurants table', "
    CREATE TABLE IF NOT EXISTS restaurants (
        id          INT AUTO_INCREMENT PRIMARY KEY,
        city_id     INT NOT NULL,
        name        VARCHAR(200) NOT NULL,
        cuisine     VARCHAR(100) DEFAULT 'Saudi',
        price_range VARCHAR(50)  DEFAULT 'Mid-range',
        rating      DECIMAL(3,1) DEFAULT 4.0,
        reviews     INT DEFAULT 100,
        address     VARCHAR(300) DEFAULT '',
        image_url   VARCHAR(500) DEFAULT NULL,
        is_deleted  TINYINT(1) DEFAULT 0,
        created_at  TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        INDEX idx_restaurants_city (city_id)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
");

// ── 3. Fix city_season: add missing Special mappings ───────
// Special season = id 4. Cities with real data: Riyadh(1), Jeddah(3), Makkah(4), Medina(5)
run($pdo, 'Add Riyadh → Special', "INSERT IGNORE INTO city_season (city_id, season_id) VALUES (1, 4)");
run($pdo, 'Add Jeddah → Special', "INSERT IGNORE INTO city_season (city_id, season_id) VALUES (3, 4)");

// ── 4. Fix city_season: add missing Winter mappings ────────
// Winter: Riyadh(1), Jeddah(3), Medina(5), Makkah(4), Al-Ula(21), AlAhsa(10)
run($pdo, 'Add Jeddah → Winter',  "INSERT IGNORE INTO city_season (city_id, season_id) VALUES (3, 1)");
run($pdo, 'Add AlAhsa → Winter',  "INSERT IGNORE INTO city_season (city_id, season_id) VALUES (10, 1)");
run($pdo, 'Add Abha → Winter',    "INSERT IGNORE INTO city_season (city_id, season_id) VALUES (11, 1)");

// ── 5. Fix city_season: add missing Spring mappings ────────
// Spring: AlUla(21), Riyadh(1), Jeddah(3), Umluj(7)
run($pdo, 'Add AlUla → Spring',   "INSERT IGNORE INTO city_season (city_id, season_id) VALUES (21, 3)");
run($pdo, 'Add Riyadh → Spring',  "INSERT IGNORE INTO city_season (city_id, season_id) VALUES (1, 3)");
run($pdo, 'Add Jeddah → Spring',  "INSERT IGNORE INTO city_season (city_id, season_id) VALUES (3, 3)");

// ── 6. Add missing Summer mappings ─────────────────────────
// Summer: Abha(11), Jeddah(3), Umluj(7), Makkah(4), Medina(5)
// (already mapped mostly, just check missing)
run($pdo, 'Add Riyadh → Summer',  "INSERT IGNORE INTO city_season (city_id, season_id) VALUES (1, 2)");
run($pdo, 'Add AlAhsa → Summer',  "INSERT IGNORE INTO city_season (city_id, season_id) VALUES (10, 2)");

// ── 7. Ensure Autumn mappings are complete ─────────────────
// Autumn(6): Riyadh(1), Jeddah(3), Makkah(4), Medina(5), AlAhsa(10), AlUla(21)
run($pdo, 'Add Umluj → Autumn',   "INSERT IGNORE INTO city_season (city_id, season_id) VALUES (7, 6)");
run($pdo, 'Add Abha → Autumn',    "INSERT IGNORE INTO city_season (city_id, season_id) VALUES (11, 6)");

// ── 8. Seed hotel data per city ────────────────────────────
$hotelSeeds = [
    // city_id, name, stars, price_sar, rating, reviews, address, image_url
    [1,  'Four Seasons Hotel Riyadh',        5, 1200, 4.8, 2150, 'Kingdom Centre, Riyadh',        'https://images.unsplash.com/photo-1566073771259-6a8506099945?w=600'],
    [1,  'Hilton Riyadh Hotel & Residences', 5,  950, 4.7, 1830, 'Al Urubah Road, Riyadh',        'https://images.unsplash.com/photo-1582719508461-905c673771fd?w=600'],
    [1,  'Marriott Hotel Riyadh',            4,  650, 4.5,  980, 'King Fahd Road, Riyadh',        'https://images.unsplash.com/photo-1571003123894-1f0594d2b5d9?w=600'],
    [1,  'Holiday Inn Riyadh',               3,  320, 4.1,  640, 'Olaya Street, Riyadh',          'https://images.unsplash.com/photo-1542314831-068cd1dbfeeb?w=600'],
    [3,  'Rosewood Jeddah',                  5, 1400, 4.9, 1750, 'Corniche Road, Jeddah',         'https://images.unsplash.com/photo-1563911302283-d2bc129e7570?w=600'],
    [3,  'Hyatt Regency Jeddah',             5, 1100, 4.7, 1420, 'Al-Corniche, Jeddah',           'https://images.unsplash.com/photo-1455587734955-081b22074882?w=600'],
    [3,  'Movenpick Hotel Jeddah',           4,  750, 4.5,  890, 'Al Andalus, Jeddah',            'https://images.unsplash.com/photo-1566073771259-6a8506099945?w=600'],
    [3,  'Holiday Inn Jeddah',               3,  350, 4.0,  510, 'Palestine Street, Jeddah',      'https://images.unsplash.com/photo-1542314831-068cd1dbfeeb?w=600'],
    [4,  'InterContinental Makkah',          5, 1800, 4.8, 3200, 'Adjacent Grand Mosque, Makkah', 'https://images.unsplash.com/photo-1582719508461-905c673771fd?w=600'],
    [4,  'Swissotel Al Maqam',              5, 2200, 4.9, 4100, 'Abraj Al-Bait, Makkah',         'https://images.unsplash.com/photo-1566073771259-6a8506099945?w=600'],
    [4,  'Hilton Makkah Convention Hotel',  4, 1100, 4.6, 2800, 'Ibrahim Al Khalil, Makkah',     'https://images.unsplash.com/photo-1571003123894-1f0594d2b5d9?w=600'],
    [5,  'Oberoi Madina',                    5, 1600, 4.9, 2900, 'Near Prophet Mosque, Medina',   'https://images.unsplash.com/photo-1563911302283-d2bc129e7570?w=600'],
    [5,  'Anwar Al Madinah Movenpick',      5, 1400, 4.8, 2400, 'Prophet Mosque District',        'https://images.unsplash.com/photo-1455587734955-081b22074882?w=600'],
    [5,  'Hilton Medina',                    4,  900, 4.5, 1600, 'Ibrahim Al Khalil, Medina',     'https://images.unsplash.com/photo-1571003123894-1f0594d2b5d9?w=600'],
    [7,  'Umluj Beach Resort',               4,  850, 4.6,  420, 'North Beach, Umluj',            'https://images.unsplash.com/photo-1507525428034-b723cf961d3e?w=600'],
    [7,  'Red Sea Garden Hotel',             3,  480, 4.2,  280, 'Town Centre, Umluj',            'https://images.unsplash.com/photo-1542314831-068cd1dbfeeb?w=600'],
    [10, 'Al Ahsa InterContinental',         5,  980, 4.6,  760, 'Al Hofuf, Al Ahsa',             'https://images.unsplash.com/photo-1566073771259-6a8506099945?w=600'],
    [10, 'Heritage Oasis Hotel',             4,  550, 4.3,  430, 'Al Mubarraz, Al Ahsa',          'https://images.unsplash.com/photo-1571003123894-1f0594d2b5d9?w=600'],
    [11, 'Abha Palace Hotel',                5,  900, 4.7,  880, 'King Faisal Road, Abha',        'https://images.unsplash.com/photo-1582719508461-905c673771fd?w=600'],
    [11, 'Aseer View Hotel',                 4,  650, 4.5,  620, 'Al Arous, Abha',                'https://images.unsplash.com/photo-1563911302283-d2bc129e7570?w=600'],
    [11, 'Green Mountain Resort',            3,  420, 4.1,  310, 'Green Mountain Area, Abha',     'https://images.unsplash.com/photo-1455587734955-081b22074882?w=600'],
    [21, 'Banyan Tree AlUla',               5, 2800, 4.9,  690, 'AlUla Heritage District',       'https://images.unsplash.com/photo-1566073771259-6a8506099945?w=600'],
    [21, 'Shaden Resort AlUla',             4, 1200, 4.7,  520, 'Old Town AlUla',                 'https://images.unsplash.com/photo-1571003123894-1f0594d2b5d9?w=600'],
    [21, 'AlUla Moon Hotel',               3,  580, 4.3,  310, 'Downtown AlUla',                  'https://images.unsplash.com/photo-1542314831-068cd1dbfeeb?w=600'],
];

$hotelStmt = $pdo->prepare("
    INSERT IGNORE INTO hotels (city_id, name, stars, price_sar, rating, reviews, address, image_url)
    SELECT ?,?,?,?,?,?,?,?
    WHERE NOT EXISTS (SELECT 1 FROM hotels WHERE city_id=? AND name=? LIMIT 1)
");
foreach ($hotelSeeds as $h) {
    try {
        $hotelStmt->execute([$h[0],$h[1],$h[2],$h[3],$h[4],$h[5],$h[6],$h[7],$h[0],$h[1]]);
        $steps[] = "✅ Hotel seed: {$h[1]}";
    } catch (Throwable $e) {
        $errors[] = "❌ Hotel seed {$h[1]}: " . $e->getMessage();
    }
}

// ── 9. Seed restaurant data per city ───────────────────────
$restSeeds = [
    [1,  'Al Najdiyah Village',   'Traditional Saudi',    'Mid-range',  4.7, 1840, 'Thumama Road, Riyadh',       'https://images.unsplash.com/photo-1517248135467-4c7edcad34c4?w=600'],
    [1,  'Lusin',                 'Armenian & Fusion',     'Premium',    4.8, 1200, 'Olaya, Riyadh',              'https://images.unsplash.com/photo-1552566626-52f8b828329?w=600'],
    [1,  'Al Baik',               'Saudi Fast Food',       'Budget',     4.9, 9800, 'Multiple Locations, Riyadh', 'https://images.unsplash.com/photo-1414235077428-338989a2e8c0?w=600'],
    [1,  'Nola Eatery',           'Modern Fusion',         'Mid-range',  4.6,  980, 'Al Nakheel, Riyadh',         'https://images.unsplash.com/photo-1537047902294-62a40c20a6ae?w=600'],
    [3,  'Al Shurfa Floating Restaurant','Saudi Seafood',  'Premium',    4.7, 1560, 'Corniche, Jeddah',           'https://images.unsplash.com/photo-1466978913421-dad2ebd01d17?w=600'],
    [3,  'Naseef House',          'Traditional Hejazi',    'Mid-range',  4.8,  820, 'Al-Balad, Jeddah',           'https://images.unsplash.com/photo-1517248135467-4c7edcad34c4?w=600'],
    [3,  'Al Baik Jeddah',        'Saudi Fast Food',       'Budget',     4.9, 8200, 'Multiple, Jeddah',           'https://images.unsplash.com/photo-1414235077428-338989a2e8c0?w=600'],
    [4,  'Al Marwa Rayhaan',      'International Buffet',  'Premium',    4.6, 2100, 'Grand Mosque Area, Makkah',  'https://images.unsplash.com/photo-1552566626-52f8b828329?w=600'],
    [4,  'Makkah Grill House',    'Traditional Saudi',     'Mid-range',  4.4,  980, 'Al Aziziyah, Makkah',        'https://images.unsplash.com/photo-1537047902294-62a40c20a6ae?w=600'],
    [5,  'Medina Bukhari Kitchen','Bukhari Rice',           'Mid-range',  4.7, 1640, 'Near Prophet Mosque',        'https://images.unsplash.com/photo-1466978913421-dad2ebd01d17?w=600'],
    [5,  'Al Andalus Restaurant', 'Saudi & Lebanese',      'Mid-range',  4.5,  890, 'Quba District, Medina',      'https://images.unsplash.com/photo-1517248135467-4c7edcad34c4?w=600'],
    [7,  'Al Marsa Seafood',      'Fresh Seafood',         'Mid-range',  4.6,  340, 'Beach Road, Umluj',          'https://images.unsplash.com/photo-1552566626-52f8b828329?w=600'],
    [7,  'Umluj Fish Market',     'Seafood & Grills',      'Budget',     4.4,  210, 'Harbour, Umluj',             'https://images.unsplash.com/photo-1414235077428-338989a2e8c0?w=600'],
    [10, 'Al Ahsa Date Palace',   'Traditional Saudi',     'Mid-range',  4.5,  620, 'Al Hofuf Souk, Al Ahsa',    'https://images.unsplash.com/photo-1537047902294-62a40c20a6ae?w=600'],
    [10, 'Oasis Restaurant',      'Saudi & International', 'Mid-range',  4.3,  480, 'Al Mubarraz, Al Ahsa',       'https://images.unsplash.com/photo-1466978913421-dad2ebd01d17?w=600'],
    [11, 'Shallal Abha',          'Saudi Mountain Food',   'Mid-range',  4.7,  760, 'Abha Corniche, Abha',        'https://images.unsplash.com/photo-1517248135467-4c7edcad34c4?w=600'],
    [11, 'Al Jabal Restaurant',   'Grills & Mezze',        'Mid-range',  4.5,  530, 'Green Mountain, Abha',       'https://images.unsplash.com/photo-1552566626-52f8b828329?w=600'],
    [21, 'Hegra Kitchen',         'Traditional Nabataean', 'Premium',    4.8,  390, 'AlUla Heritage Village',     'https://images.unsplash.com/photo-1414235077428-338989a2e8c0?w=600'],
    [21, 'Wadi AlUla Café',      'Light Bites & Coffee',  'Budget',     4.5,  280, 'Old Town, AlUla',            'https://images.unsplash.com/photo-1537047902294-62a40c20a6ae?w=600'],
];

$restStmt = $pdo->prepare("
    INSERT IGNORE INTO restaurants (city_id, name, cuisine, price_range, rating, reviews, address, image_url)
    SELECT ?,?,?,?,?,?,?,?
    WHERE NOT EXISTS (SELECT 1 FROM restaurants WHERE city_id=? AND name=? LIMIT 1)
");
foreach ($restSeeds as $r) {
    try {
        $restStmt->execute([$r[0],$r[1],$r[2],$r[3],$r[4],$r[5],$r[6],$r[7],$r[0],$r[1]]);
        $steps[] = "✅ Restaurant seed: {$r[1]}";
    } catch (Throwable $e) {
        $errors[] = "❌ Restaurant seed {$r[1]}: " . $e->getMessage();
    }
}

// ── 10. Add trips.season_id if not exists ──────────────────
run($pdo, 'Add trips.season_id column', "
    ALTER TABLE trips ADD COLUMN IF NOT EXISTS season_id INT NULL DEFAULT NULL
");

// ── 11. Backfill trips.season_id from city_season ──────────
// For trips with a city_id, pick the first season from city_season
run($pdo, 'Backfill trips.season_id from city_season', "
    UPDATE trips t
    INNER JOIN (
        SELECT city_id, MIN(season_id) AS season_id
        FROM city_season
        GROUP BY city_id
    ) cs ON cs.city_id = t.city_id
    SET t.season_id = cs.season_id
    WHERE t.season_id IS NULL AND t.city_id IS NOT NULL
");

// ── 12. Add indexes ─────────────────────────────────────────
run($pdo, 'Index hotels.city_id',      "CREATE INDEX IF NOT EXISTS idx_hotels_city_id ON hotels(city_id)");
run($pdo, 'Index restaurants.city_id', "CREATE INDEX IF NOT EXISTS idx_restaurants_city_id ON restaurants(city_id)");
run($pdo, 'Index trips.season_id',     "CREATE INDEX IF NOT EXISTS idx_trips_season_id ON trips(season_id)");

// ── Summary ─────────────────────────────────────────────────
echo "<h2>Migration V8 — Wizard Data Fix</h2>";
echo "<h3>Steps:</h3><ul>";
foreach ($steps as $s) echo "<li>$s</li>";
echo "</ul>";
if ($errors) {
    echo "<h3>Errors:</h3><ul>";
    foreach ($errors as $e) echo "<li>$e</li>";
    echo "</ul>";
} else {
    echo "<p><strong>✅ All done — no errors!</strong></p>";
}
