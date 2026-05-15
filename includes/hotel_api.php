<?php
// ============================================================
// Hotels & Restaurants — Smart Tourism KSA
// Provides getHotelsByCity() and getRestaurantsByCity()
// Primary source: hotels / restaurants tables (by city_id).
// Falls back to hotels_cache mock data when DB has no rows.
// ============================================================

require_once __DIR__ . '/translations.php';

/**
 * Ensure the hotels_cache table exists (safe guard).
 */
function ensureHotelsCacheTable(PDO $pdo): void
{
    try {
        $pdo->exec("
            CREATE TABLE IF NOT EXISTS hotels_cache (
                id        INT AUTO_INCREMENT PRIMARY KEY,
                city_id   INT NOT NULL,
                type      ENUM('hotel','restaurant') NOT NULL DEFAULT 'hotel',
                data      JSON NOT NULL,
                cached_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                UNIQUE KEY uq_city_type (city_id, type)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
        ");
    } catch (Throwable $e) {
        error_log('[hotel_api] ensureHotelsCacheTable: ' . $e->getMessage());
    }
}

/**
 * Generate realistic mock hotel data for a city.
 */
function mockHotels(string $cityName): array
{
    $tiers = [
        ['stars' => 5, 'suffix' => 'Grand Palace Hotel', 'price' => rand(850, 1500)],
        ['stars' => 5, 'suffix' => 'Luxury Collection', 'price' => rand(700, 1200)],
        ['stars' => 4, 'suffix' => 'Marriott Hotel', 'price' => rand(450, 750)],
        ['stars' => 4, 'suffix' => 'Hilton Garden Inn', 'price' => rand(400, 650)],
        ['stars' => 3, 'suffix' => 'Holiday Inn Express', 'price' => rand(250, 420)],
        ['stars' => 3, 'suffix' => 'City Centre Hotel', 'price' => rand(200, 380)],
    ];

    $images = [
        'https://images.unsplash.com/photo-1566073771259-6a8506099945?w=400',
        'https://images.unsplash.com/photo-1582719508461-905c673771fd?w=400',
        'https://images.unsplash.com/photo-1571003123894-1f0594d2b5d9?w=400',
        'https://images.unsplash.com/photo-1563911302283-d2bc129e7570?w=400',
        'https://images.unsplash.com/photo-1455587734955-081b22074882?w=400',
        'https://images.unsplash.com/photo-1542314831-068cd1dbfeeb?w=400',
    ];

    $amenities = [
        'Free WiFi',
        'Pool',
        'Gym',
        'Spa',
        'Restaurant',
        'Airport Shuttle',
        'Parking',
        'Business Centre',
        'Room Service',
        'Concierge'
    ];

    $hotels = [];
    foreach ($tiers as $i => $tier) {
        $amen = array_slice(array_keys(array_flip(array_rand(array_flip($amenities), rand(4, 7)))), 0, 5);
        $hotels[] = [
            'id' => $i + 1,
            'name' => $cityName . ' ' . $tier['suffix'],
            'stars' => $tier['stars'],
            'price_sar' => $tier['price'],
            'rating' => round(3.5 + lcg_value() * 1.5, 1),
            'reviews' => rand(120, 2400),
            'image' => $images[$i],
            'amenities' => $amen,
            'address' => 'King Fahd Road, ' . $cityName,
        ];
    }
    return $hotels;
}

/**
 * Generate realistic mock restaurant data for a city.
 */
function mockRestaurants(string $cityName): array
{
    $cuisines = [
        ['name' => 'Al Baik', 'cuisine' => 'Saudi Fast Food', 'price' => '🟢 Budget', 'rating' => 4.8],
        ['name' => 'Najd Village', 'cuisine' => 'Traditional Saudi', 'price' => '🟡 Mid-range', 'rating' => 4.6],
        ['name' => 'Diwany', 'cuisine' => 'Arabian Grill', 'price' => '🟡 Mid-range', 'rating' => 4.4],
        ['name' => 'Lusin', 'cuisine' => 'Armenian & Intl', 'price' => '🔴 Premium', 'rating' => 4.7],
        ['name' => 'Nola Eatery', 'cuisine' => 'Fusion', 'price' => '🟡 Mid-range', 'rating' => 4.5],
        ['name' => 'The Globe', 'cuisine' => 'International', 'price' => '🔴 Premium', 'rating' => 4.3],
    ];

    $images = [
        'https://images.unsplash.com/photo-1517248135467-4c7edcad34c4?w=400',
        'https://images.unsplash.com/photo-1552566626-52f8b828329?w=400',
        'https://images.unsplash.com/photo-1414235077428-338989a2e8c0?w=400',
        'https://images.unsplash.com/photo-1424847651672-bf20a4b0982b?w=400',
        'https://images.unsplash.com/photo-1537047902294-62a40c20a6ae?w=400',
        'https://images.unsplash.com/photo-1466978913421-dad2ebd01d17?w=400',
    ];

    $restaurants = [];
    foreach ($cuisines as $i => $r) {
        $restaurants[] = [
            'id' => $i + 1,
            'name' => $r['name'],
            'cuisine' => $r['cuisine'],
            'price' => $r['price'],
            'rating' => $r['rating'],
            'reviews' => rand(80, 3000),
            'image' => $images[$i],
            'open' => '11:00 AM – 11:00 PM',
            'address' => 'City Centre, ' . $cityName,
        ];
    }
    return $restaurants;
}

/**
 * Localize price_range labels stored in English in DB.
 */
function localizePriceRange(string $priceRange): string
{
    $key = strtolower(trim($priceRange));
    $lang = currentLang();
    $map = [
        'budget'    => ['en' => 'Budget', 'ar' => 'اقتصادي'],
        'mid-range' => ['en' => 'Mid-range', 'ar' => 'متوسط'],
        'premium'   => ['en' => 'Premium', 'ar' => 'فاخر'],
    ];
    if (isset($map[$key])) {
        return $map[$key][$lang] ?? $map[$key]['en'];
    }

    return $priceRange;
}

/**
 * Fetch hotels for a city from the hotels table (localized single-locale fields).
 */
function fetchHotelsFromDb(int $cityId, PDO $pdo): array
{
    try {
        if (!pdo_has_column($pdo, 'hotels', 'city_id')) {
            return [];
        }
        $deleted = pdo_has_column($pdo, 'hotels', 'is_deleted')
            ? ' AND (is_deleted IS NULL OR is_deleted = 0)' : '';
        $stmt = $pdo->prepare("
            SELECT id, city_id, name_en, name_ar, stars, price_sar, rating, reviews,
                   address_en, address_ar, image_url
            FROM hotels
            WHERE city_id = ?{$deleted}
            ORDER BY rating DESC, stars DESC, name_en
        ");
        $stmt->execute([$cityId]);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
        if (!$rows) {
            return [];
        }
        $out = [];
        foreach ($rows as $h) {
            $out[] = [
                'id'        => (int) $h['id'],
                'name'      => translateField($h, 'name'),
                'stars'     => (int) ($h['stars'] ?? 3),
                'price_sar' => (int) ($h['price_sar'] ?? 0),
                'rating'    => $h['rating'] !== null ? (float) $h['rating'] : null,
                'reviews'   => (int) ($h['reviews'] ?? 0),
                'address'   => translateField($h, 'address'),
                'image'     => $h['image_url'] ?? '',
            ];
        }

        return $out;
    } catch (Throwable $e) {
        error_log('[hotel_api] fetchHotelsFromDb: ' . $e->getMessage());

        return [];
    }
}

/**
 * Fetch restaurants for a city from the restaurants table (localized).
 */
function fetchRestaurantsFromDb(int $cityId, PDO $pdo): array
{
    try {
        if (!pdo_has_column($pdo, 'restaurants', 'city_id')) {
            return [];
        }
        $deleted = pdo_has_column($pdo, 'restaurants', 'is_deleted')
            ? ' AND (is_deleted IS NULL OR is_deleted = 0)' : '';
        $stmt = $pdo->prepare("
            SELECT id, city_id, name_en, name_ar,
                   cuisine_en, cuisine_ar, price_range,
                   rating, reviews, address_en, address_ar, image_url
            FROM restaurants
            WHERE city_id = ?{$deleted}
            ORDER BY rating DESC, name_en
        ");
        $stmt->execute([$cityId]);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
        if (!$rows) {
            return [];
        }
        $out = [];
        foreach ($rows as $r) {
            $out[] = [
                'id'      => (int) $r['id'],
                'name'    => translateField($r, 'name'),
                'cuisine' => translateField($r, 'cuisine'),
                'price'   => localizePriceRange((string) ($r['price_range'] ?? '')),
                'rating'  => $r['rating'] !== null ? (float) $r['rating'] : null,
                'reviews' => (int) ($r['reviews'] ?? 0),
                'address' => translateField($r, 'address'),
                'image'   => $r['image_url'] ?? '',
            ];
        }

        return $out;
    } catch (Throwable $e) {
        error_log('[hotel_api] fetchRestaurantsFromDb: ' . $e->getMessage());

        return [];
    }
}

/**
 * Get hotels for a city (DB first, then cache/mock).
 */
function getHotelsByCity(int $cityId, PDO $pdo): array
{
    $fromDb = fetchHotelsFromDb($cityId, $pdo);
    if ($fromDb !== []) {
        return $fromDb;
    }

    return _getCached($cityId, 'hotel', $pdo);
}

/**
 * Get restaurants for a city (DB first, then cache/mock).
 */
function getRestaurantsByCity(int $cityId, PDO $pdo): array
{
    $fromDb = fetchRestaurantsFromDb($cityId, $pdo);
    if ($fromDb !== []) {
        return $fromDb;
    }

    return _getCached($cityId, 'restaurant', $pdo);
}

/**
 * Internal: check cache, generate + store if stale / missing.
 */
function _getCached(int $cityId, string $type, PDO $pdo): array
{
    ensureHotelsCacheTable($pdo);

    try {
        $typeCol = pdo_has_column($pdo, 'hotels_cache', 'type_en') ? 'type_en' : 'type';

        // Check cache (24h TTL)
        $stmt = $pdo->prepare("
            SELECT data FROM hotels_cache
            WHERE city_id = ? AND {$typeCol} = ?
              AND cached_at > NOW() - INTERVAL 24 HOUR
            LIMIT 1
        ");
        $stmt->execute([$cityId, $type]);
        $cached = $stmt->fetchColumn();
        if ($cached) {
            return json_decode($cached, true) ?: [];
        }

        // Fetch city name for labelling mock data
        $cityName = 'Saudi';
        if (pdo_has_column($pdo, 'cities', 'name_en')) {
            $nameStmt = $pdo->prepare('SELECT name_en, name_ar FROM cities WHERE id = ? LIMIT 1');
            $nameStmt->execute([$cityId]);
            $cityRow = $nameStmt->fetch(PDO::FETCH_ASSOC);
            if ($cityRow) {
                $cityName = translateField($cityRow, 'name') ?: 'Saudi';
            }
        } else {
            $nameStmt = $pdo->prepare('SELECT name FROM cities WHERE id = ? LIMIT 1');
            $nameStmt->execute([$cityId]);
            $cityName = $nameStmt->fetchColumn() ?: 'Saudi';
        }

        // Generate mock data
        $data = ($type === 'hotel') ? mockHotels($cityName) : mockRestaurants($cityName);

        // Upsert into cache (schema-aware)
        if (pdo_has_column($pdo, 'hotels_cache', 'type_en')) {
            $typeAr = $type === 'hotel' ? 'فندق' : 'مطعم';
            $pdo->prepare("
                INSERT INTO hotels_cache (city_id, type_en, type_ar, data, cached_at)
                VALUES (?, ?, ?, ?, NOW())
                ON DUPLICATE KEY UPDATE data = VALUES(data), cached_at = NOW()
            ")->execute([$cityId, $type, $typeAr, json_encode($data, JSON_UNESCAPED_UNICODE)]);
        } else {
            $pdo->prepare("
                INSERT INTO hotels_cache (city_id, type, data, cached_at)
                VALUES (?, ?, ?, NOW())
                ON DUPLICATE KEY UPDATE data = VALUES(data), cached_at = NOW()
            ")->execute([$cityId, $type, json_encode($data, JSON_UNESCAPED_UNICODE)]);
        }

        return $data;

    } catch (Throwable $e) {
        error_log('[hotel_api] _getCached: ' . $e->getMessage());
        return [];
    }
}
