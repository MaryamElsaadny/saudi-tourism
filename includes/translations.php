<?php
// ============================================================
// Translation Helpers — Smart Tourism KSA
// Provides getCityName() and getCategoryLabel() mapping layers.
// Does NOT touch the database. Works on top of existing lang system.
// Include after functions.php (which calls initLang() and sets
// $GLOBALS['currentLang']).
// ============================================================

/**
 * Return the current active language code ('en' or 'ar').
 */
function currentLang(): string
{
    return $GLOBALS['currentLang'] ?? 'en';
}

/** Alias for currentLang() — language code `en` or `ar`. */
function getLang(): string
{
    return currentLang();
}

// ============================================================
// CITY NAME MAP  (English DB key → Arabic display)
// ============================================================
const CITY_NAMES_AR = [
    'Riyadh'   => 'الرياض',
    'Jeddah'   => 'جدة',
    'Mecca'    => 'مكة المكرمة',
    'Medina'   => 'المدينة المنورة',
    'AlUla'    => 'العلا',
    'Al-Ula'   => 'العلا',
    'Abha'     => 'أبها',
    'Taif'     => 'الطائف',
    'Baha'     => 'الباحة',
    'Jazan'    => 'جازان',
    'Yanbu'    => 'ينبع',
    'Umluj'    => 'أملج',
    'Dammam'   => 'الدمام',
    'Khobar'   => 'الخبر',
    'Al Ahsa'  => 'الأحساء',
    'Tabuk'    => 'تبوك',
    'Qassim'   => 'القصيم',
];

/**
 * Get the city's display name in the current (or specified) language.
 *
 * @param string      $englishName  The English name as stored in DB
 * @param string|null $lang         Override lang ('en'|'ar'). Defaults to currentLang().
 * @return string
 */
function getCityName(string $englishName, ?string $lang = null): string
{
    $lang = $lang ?? currentLang();
    if ($lang === 'ar') {
        return CITY_NAMES_AR[$englishName] ?? $englishName;
    }
    return $englishName;
}

/**
 * Return the full Arabic city map as JSON — useful for injecting into JS.
 */
function getCityNamesJsonAr(): string
{
    return json_encode(CITY_NAMES_AR, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
}

// ============================================================
// CATEGORY LABEL MAP
// Internal key (lowercase, as stored in DB) → display labels
// ============================================================
const CATEGORY_LABELS = [
    'en' => [
        'entertainment' => 'Entertainment',
        'natural'       => 'Nature & Desert',
        'heritage'      => 'Cultural & Heritage',
        'marine'        => 'Marine',
        'shopping'      => 'Shopping',
        'religious'     => 'Religious',
        'adventure'     => 'Adventure & Outdoor',
        // legacy aliases used in some DB records
        'history'       => 'History',
        'cultural'      => 'Cultural & Heritage',
        'nature'        => 'Nature & Desert',
        'culture'       => 'Cultural & Heritage',
    ],
    'ar' => [
        'entertainment' => 'ترفيهي',
        'natural'       => 'طبيعي',
        'heritage'      => 'تراثي',
        'marine'        => 'بحري',
        'shopping'      => 'تسوق',
        'religious'     => 'ديني',
        'adventure'     => 'مغامرات',
        // legacy aliases
        'history'       => 'تاريخ',
        'cultural'      => 'ثقافي وتراثي',
        'nature'        => 'طبيعة وصحراء',
        'culture'       => 'ثقافي وتراثي',
    ],
];

/**
 * Get the translated category label.
 *
 * @param string      $key   Internal category key (case-insensitive)
 * @param string|null $lang  Override lang. Defaults to currentLang().
 * @return string
 */
function getCategoryLabel(string $key, ?string $lang = null): string
{
    $lang      = $lang ?? currentLang();
    $normalized = strtolower(trim($key));
    return CATEGORY_LABELS[$lang][$normalized]
        ?? CATEGORY_LABELS['en'][$normalized]
        ?? ucfirst($key); // graceful fallback: show key itself
}

/**
 * Return all categories as an array for populating dropdowns.
 * Returns [['key'=>..., 'label'=>...], ...]
 *
 * @param string|null $lang
 * @return array
 */
function getAllCategories(?string $lang = null): array
{
    $lang = $lang ?? currentLang();
    $keys = ['entertainment', 'natural', 'heritage', 'marine', 'shopping', 'religious', 'adventure'];
    return array_map(fn($k) => [
        'key'   => $k,
        'label' => getCategoryLabel($k, $lang),
    ], $keys);
}

/**
 * Return all categories as JSON for injecting into JS.
 */
function getCategoryLabelsJson(?string $lang = null): string
{
    $lang = $lang ?? currentLang();
    $map  = [];
    foreach (CATEGORY_LABELS[$lang] ?? CATEGORY_LABELS['en'] as $k => $v) {
        $map[$k] = $v;
    }
    return json_encode($map, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
}

// ============================================================
// SEASON LABELS
// ============================================================
const SEASON_LABELS = [
    'en' => [
        'Winter'  => '❄️ Winter',
        'Summer'  => '☀️ Summer',
        'Spring'  => '🌸 Spring',
        'Autumn'  => '🍂 Autumn',
        'Special' => '🎉 Special Events',
    ],
    'ar' => [
        'Winter'  => '❄️ الشتاء',
        'Summer'  => '☀️ الصيف',
        'Spring'  => '🌸 الربيع',
        'Autumn'  => '🍂 الخريف',
        'Special' => '🎉 فعاليات خاصة',
    ],
];

/**
 * Get the translated season label.
 *
 * @param string      $name English season name as stored in DB
 * @param string|null $lang
 * @return string
 */
function getSeasonLabel(string $name, ?string $lang = null): string
{
    $lang = $lang ?? currentLang();
    return SEASON_LABELS[$lang][$name] ?? $name;
}

/**
 * Return all season labels as JSON for JS.
 */
function getSeasonLabelsJson(?string $lang = null): string
{
    $lang = $lang ?? currentLang();
    return json_encode(SEASON_LABELS[$lang] ?? SEASON_LABELS['en'], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
}

// ============================================================
// RTL HELPER
// ============================================================

/**
 * Return 'rtl' if current language is Arabic, else 'ltr'.
 */
function getDir(): string
{
    return currentLang() === 'ar' ? 'rtl' : 'ltr';
}

/**
 * Return true if current language is Arabic.
 */
function isArabic(): bool
{
    return currentLang() === 'ar';
}

// ============================================================
// BILINGUAL DB FIELD HELPER
// ============================================================

/**
 * Return the localized value of a bilingual DB column.
 *
 * Given a DB row and a base field name, returns:
 *   $row["{$field}_ar"]  when lang = 'ar'  (falls back: _en → legacy)
 *   $row["{$field}_en"]  when lang = 'en'  (falls back: _ar → legacy)
 *
 * Usage examples:
 *   echo translateField($place, 'placeTitle');     // placeTitle_ar or placeTitle_en
 *   echo translateField($city,  'name');            // name_ar or name_en
 *   echo translateField($event, 'eventTitle');      // eventTitle_ar or eventTitle_en
 *   echo translateField($act,   'name');            // name_ar or name_en
 *
 * @param array       $row    DB row as associative array
 * @param string      $field  Base field name (without _ar/_en suffix)
 * @param string|null $lang   Override lang ('en'|'ar'). Defaults to currentLang().
 * @return string
 */
if (file_exists(__DIR__ . '/admin_bilingual.php')) {
    require_once __DIR__ . '/admin_bilingual.php';
}

function translateField(array $row, string $field, ?string $lang = null): string
{
    $lang     = $lang ?? currentLang();
    $primary  = $field . '_' . $lang;
    $fallback = $field . '_' . ($lang === 'ar' ? 'en' : 'ar');
    $legacy   = $field;

    // Priority: requested-lang → other-lang → legacy column → empty string
    if (isset($row[$primary])  && $row[$primary]  !== null && $row[$primary]  !== '') return (string) $row[$primary];
    if (isset($row[$fallback]) && $row[$fallback] !== null && $row[$fallback] !== '') return (string) $row[$fallback];
    if (isset($row[$legacy])   && $row[$legacy]   !== null && $row[$legacy]   !== '') return (string) $row[$legacy];
    return '';
}

/** Alias of translateField() for localized DB rows (same behaviour). */
function getLocalizedField(array $row, string $field, ?string $lang = null): string
{
    return translateField($row, $field, $lang);
}

/**
 * Convenience: translate a city row's display name.
 * Prefers DB column (_ar/_en) over the static CITY_NAMES_AR map.
 *
 * @param array       $cityRow  Row from `cities` table (must include `name`)
 * @param string|null $lang
 * @return string
 */
function translateCity(array $cityRow, ?string $lang = null): string
{
    $translated = translateField($cityRow, 'name', $lang);
    if ($translated !== '') return $translated;
    // Fallback to static map for languages without DB column yet
    return getCityName($cityRow['name'] ?? '', $lang);
}
