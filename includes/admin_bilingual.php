<?php
// ============================================================
// Admin localization helpers — Smart Tourism KSA
// Forms: always show BOTH en + ar inputs.
// Listings/previews: current language only (with fallback).
// ============================================================

function adminActiveLang(): string
{
    return ($GLOBALS['currentLang'] ?? 'en') === 'ar' ? 'ar' : 'en';
}

function adminIsArabic(): bool
{
    return adminActiveLang() === 'ar';
}

/** Alias for translateField — listings / previews. */
function getLocalizedValue(array $row, string $field, ?string $lang = null): string
{
    return translateField($row, $field, $lang);
}

function adminEnsureColumn(PDO $pdo, string $table, string $column, string $definition): void
{
    if (!pdo_has_column($pdo, $table, $column)) {
        try {
            $pdo->exec("ALTER TABLE `{$table}` ADD COLUMN `{$column}` {$definition}");
        } catch (Throwable $e) {
            error_log("[adminEnsureColumn] {$table}.{$column}: " . $e->getMessage());
        }
    }
}

function adminEnsurePhotoMetaColumns(PDO $pdo): void
{
    adminEnsureColumn($pdo, 'photo', 'caption_en', 'VARCHAR(500) NULL');
    adminEnsureColumn($pdo, 'photo', 'caption_ar', 'VARCHAR(500) NULL');
    adminEnsureColumn($pdo, 'photo', 'alt_text_en', 'VARCHAR(500) NULL');
    adminEnsureColumn($pdo, 'photo', 'alt_text_ar', 'VARCHAR(500) NULL');
}

function adminEnsureActivityCategoryColumns(PDO $pdo): void
{
    adminEnsureColumn($pdo, 'activities', 'category_en', 'VARCHAR(100) NULL');
    adminEnsureColumn($pdo, 'activities', 'category_ar', 'VARCHAR(100) NULL');
}

function adminRowLangValue(array $row, string $dbBase, string $lang): string
{
    $key = $dbBase . '_' . $lang;
    if (isset($row[$key]) && $row[$key] !== null && (string) $row[$key] !== '') {
        return (string) $row[$key];
    }
    if ($lang === 'en' && isset($row[$dbBase]) && $row[$dbBase] !== null && (string) $row[$dbBase] !== '') {
        return (string) $row[$dbBase];
    }
    return '';
}

/** Escaped HTML — current UI language only. */
function adminLocalizedHtml(array $row, string $field): string
{
    return htmlspecialchars(getLocalizedValue($row, $field), ENT_QUOTES, 'UTF-8');
}

function adminDualLangHtml(array $row, string $field, bool $escape = true): string
{
    return adminLocalizedHtml($row, $field);
}

/** Shared admin form layout (call once per page). */
function adminFormBilingualStyles(): void
{
    static $done = false;
    if ($done) {
        return;
    }
    $done = true;
    echo '<style>
.admin-bi-pair{display:grid;grid-template-columns:1fr 1fr;gap:16px;margin-bottom:4px}
.admin-bi-pair .form-group{margin-bottom:0}
@media(max-width:768px){.admin-bi-pair{grid-template-columns:1fr}}
</style>';
}

/**
 * Label key prefix for admin_bi_{prefix}_en / admin_bi_{prefix}_ar
 *
 * @param string $postStem     POST field stem → {stem}_en & {stem}_ar (unless overridden)
 * @param string $dbBase       DB column base e.g. eventTitle, name, placeTitle
 * @param string $labelPrefix  Lang key middle part: title, name, desc, location, category, caption, alt
 */
function adminFormBilingualFields(
    string $postStem,
    string $dbBase,
    array $row = [],
    string $labelPrefix = '',
    string $type = 'text',
    int $textareaRows = 4,
    bool $requireEnglish = false,
    ?string $enInputName = null,
    ?string $arInputName = null,
    ?string $enInputId = null,
    ?string $arInputId = null
): void {
    adminFormBilingualStyles();

    $labelPrefix = $labelPrefix !== '' ? $labelPrefix : $postStem;
    if ($labelPrefix === 'description') {
        $labelPrefix = 'desc';
    }
    if ($labelPrefix === 'alt_text') {
        $labelPrefix = 'alt';
    }

    $enName = $enInputName ?? ($postStem . '_en');
    $arName = $arInputName ?? ($postStem . '_ar');
    $enId   = $enInputId ?? '';
    $arId   = $arInputId ?? '';

    $enVal = adminRowLangValue($row, $dbBase, 'en');
    $arVal = adminRowLangValue($row, $dbBase, 'ar');

    $enLabel = t('admin_bi_' . $labelPrefix . '_en');
    $arLabel = t('admin_bi_' . $labelPrefix . '_ar');
    $reqEn   = $requireEnglish ? ' required' : '';
    $reqStar = $requireEnglish ? ' *' : '';

    echo '<div class="admin-bi-pair">';
    echo '<div class="form-group">';
    echo '<label>' . htmlspecialchars($enLabel) . $reqStar . '</label>';
    if ($type === 'textarea') {
        echo '<textarea name="' . htmlspecialchars($enName) . '" class="form-control" rows="' . (int) $textareaRows . '"'
            . ($enId ? ' id="' . htmlspecialchars($enId) . '"' : '') . $reqEn . '>'
            . htmlspecialchars($enVal, ENT_QUOTES, 'UTF-8') . '</textarea>';
    } else {
        echo '<input type="text" name="' . htmlspecialchars($enName) . '" class="form-control" value="'
            . htmlspecialchars($enVal, ENT_QUOTES, 'UTF-8') . '"'
            . ($enId ? ' id="' . htmlspecialchars($enId) . '"' : '') . $reqEn . '>';
    }
    echo '</div>';
    echo '<div class="form-group">';
    echo '<label>' . htmlspecialchars($arLabel) . '</label>';
    if ($type === 'textarea') {
        echo '<textarea name="' . htmlspecialchars($arName) . '" class="form-control" rows="' . (int) $textareaRows . '" dir="rtl"'
            . ($arId ? ' id="' . htmlspecialchars($arId) . '"' : '') . '>'
            . htmlspecialchars($arVal, ENT_QUOTES, 'UTF-8') . '</textarea>';
    } else {
        echo '<input type="text" name="' . htmlspecialchars($arName) . '" class="form-control" dir="rtl" value="'
            . htmlspecialchars($arVal, ENT_QUOTES, 'UTF-8') . '"'
            . ($arId ? ' id="' . htmlspecialchars($arId) . '"' : '') . '>';
    }
    echo '</div>';
    echo '</div>';
}

/** @deprecated Use adminFormBilingualFields — kept for backward compatibility. */
function adminFormLocalizedInput(
    string $inputStem,
    string $dbBase,
    array $row = [],
    bool $required = false,
    string $type = 'text',
    int $textareaRows = 4,
    string $labelKey = '',
    ?string $postStem = null
): void {
    $labelPrefix = $labelKey !== '' ? str_replace(['admin_field_', 'admin_bi_'], '', $labelKey) : $inputStem;
    if ($labelPrefix === 'title') {
        $labelPrefix = 'title';
    }
    adminFormBilingualFields($inputStem, $dbBase, $row, $labelPrefix, $type, $textareaRows, $required, $postStem);
}

function adminValidateBilingualRequired(array $fields, ?string $lang = null): ?string
{
    $lang = $lang ?? adminActiveLang();
    foreach ($fields as $label => $vals) {
        $en = trim($vals['en'] ?? '');
        $ar = trim($vals['ar'] ?? '');
        if ($lang === 'ar') {
            if ($ar === '' && $en === '') {
                return t('admin_bi_required_ar') . ' (' . $label . ')';
            }
        } else {
            if ($en === '') {
                return t('admin_bi_required_en') . ' (' . $label . ')';
            }
        }
    }
    return null;
}

/** @return array{en:string,ar:string} */
function adminBilingualPair(string $en, string $ar): array
{
    $en = trim($en);
    $ar = trim($ar);
    if ($en === '' && $ar !== '') {
        $en = $ar;
    }
    if ($ar === '' && $en !== '') {
        $ar = $en;
    }
    return ['en' => $en, 'ar' => $ar];
}
