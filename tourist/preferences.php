<?php
// =============================================
// Tourist Preferences — Smart Tourism KSA
// ONE record per tourist: INSERT first time, UPDATE thereafter.
// =============================================
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/translations.php';
requireRole('tourist');

$pageTitle = t('tourist_prefs_title');
$touristID = (int) getUserId();

// ------------------------------------------------------------------
// SAFE COLUMN GUARD: ensure PrefSeason exists — add it if not.
// This runs once per request and is very fast (index lookup).
// ------------------------------------------------------------------
function ensurePrefSeasonColumn(PDO $pdo): bool
{
    try {
        $chk = $pdo->prepare("
            SELECT COUNT(*) FROM information_schema.columns
            WHERE table_schema = DATABASE()
              AND table_name   = 'preferences'
              AND column_name  = 'PrefSeason'
        ");
        $chk->execute();
        if (!(bool) $chk->fetchColumn()) {
            // Column missing — add it safely
            $pdo->exec("ALTER TABLE preferences ADD COLUMN PrefSeason VARCHAR(50) NULL");
        }
        return true;
    } catch (Throwable $e) {
        error_log('[Preferences] ensurePrefSeasonColumn: ' . $e->getMessage());
        return false; // column still missing — caller will skip it
    }
}

$hasPrefSeason = ensurePrefSeasonColumn($pdo);

// ------------------------------------------------------------------
// Handle POST: strict upsert — ONE record per tourist, clean up duplicates
// ------------------------------------------------------------------
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCSRF()) {
        redirect(baseUrl() . '/tourist/preferences.php');
    }

    $category = getPost('category');
    $city = getPost('city');
    $activity = getPost('activity');
    $budget = getPost('budget');
    $transport = getPost('transport', 'Taxi');
    $food = getPost('food', 'Local');
    $season = getPost('season');

    // Grab the NEWEST existing preference row (ORDER BY DESC handles legacy duplicates)
    $checkStmt = $pdo->prepare(
        "SELECT prefID FROM preferences WHERE touristID = ? ORDER BY prefID DESC LIMIT 1"
    );
    $checkStmt->execute([$touristID]);
    $newestID = $checkStmt->fetchColumn(); // newest prefID, or false

    try {
        if ($newestID) {
            // ── UPDATE the newest row ─────────────────────────────────
            if ($hasPrefSeason) {
                $pdo->prepare("
                    UPDATE preferences
                    SET  PrefCategory    = ?,
                         PrefCity        = ?,
                         PrefActivity    = ?,
                         PrefBudgetLimit = ?,
                         PrefTransport   = ?,
                         PrefFood        = ?,
                         PrefSeason      = ?
                    WHERE prefID = ?
                ")->execute([$category, $city, $activity, $budget, $transport, $food, $season, (int) $newestID]);
            } else {
                $pdo->prepare("
                    UPDATE preferences
                    SET  PrefCategory    = ?,
                         PrefCity        = ?,
                         PrefActivity    = ?,
                         PrefBudgetLimit = ?,
                         PrefTransport   = ?,
                         PrefFood        = ?
                    WHERE prefID = ?
                ")->execute([$category, $city, $activity, $budget, $transport, $food, (int) $newestID]);
            }

            // ── Delete ALL other rows for this tourist (clear old duplicates) ──
            $pdo->prepare(
                "DELETE FROM preferences WHERE touristID = ? AND prefID != ?"
            )->execute([$touristID, (int) $newestID]);

            setFlash('success', '✅ Preferences updated! Your recommended trips will reflect these changes.');
        } else {
            // ── INSERT — very first time ──────────────────────────────
            if ($hasPrefSeason) {
                $pdo->prepare("
                    INSERT INTO preferences
                        (touristID, PrefCategory, PrefCity, PrefActivity, PrefBudgetLimit, PrefTransport, PrefFood, PrefSeason)
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?)
                ")->execute([$touristID, $category, $city, $activity, $budget, $transport, $food, $season]);
            } else {
                $pdo->prepare("
                    INSERT INTO preferences
                        (touristID, PrefCategory, PrefCity, PrefActivity, PrefBudgetLimit, PrefTransport, PrefFood)
                    VALUES (?, ?, ?, ?, ?, ?, ?)
                ")->execute([$touristID, $category, $city, $activity, $budget, $transport, $food]);
            }

            setFlash('success', '✅ Preferences saved! Visit the Trips page to see your recommendations.');
        }
    } catch (Throwable $e) {
        error_log('[Preferences] save error: ' . $e->getMessage());
        setFlash('error', 'Could not save preferences. Please try again.');
    }

    redirect(baseUrl() . '/tourist/preferences.php');
}

// ------------------------------------------------------------------
// Load existing preferences (if any) to pre-fill the form
// ------------------------------------------------------------------
$prefStmt = $pdo->prepare("SELECT * FROM preferences WHERE touristID = ? ORDER BY prefID DESC LIMIT 1");
$prefStmt->execute([$touristID]);
$pref = $prefStmt->fetch(PDO::FETCH_ASSOC);

require_once __DIR__ . '/../includes/header.php';
?>

<!-- ==================== Scoped Styles ==================== -->
<style>
    /* ── Page banner ── */
    .pref-hero {
        background: linear-gradient(135deg, #0d3b1f 0%, #1a5c2e 60%, #2d7a4a 100%);
        padding: 64px 20px 52px;
        text-align: center;
        position: relative;
        overflow: hidden;
    }

    .pref-hero::before {
        content: '';
        position: absolute;
        inset: 0;
        background: url('<?php echo photoUrl("التفضيلات.jpeg"); ?>') center/cover no-repeat;
        opacity: 0.55;
    }

    .pref-hero__content {
        position: relative;
        z-index: 1;
    }

    .pref-hero__eyebrow {
        display: inline-flex;
        align-items: center;
        gap: 8px;
        background: rgba(255, 255, 255, 0.12);
        border: 1px solid rgba(255, 255, 255, 0.22);
        border-radius: 50px;
        padding: 5px 18px;
        color: rgba(255, 255, 255, 0.88);
        font-size: 0.78rem;
        font-weight: 700;
        letter-spacing: 0.08em;
        text-transform: uppercase;
        margin-bottom: 14px;
        backdrop-filter: blur(6px);
    }

    .pref-hero h1 {
        font-family: var(--font-display, 'Playfair Display', serif);
        font-size: clamp(1.8rem, 4vw, 2.8rem);
        color: #fff;
        margin: 0 0 10px;
    }

    .pref-hero p {
        color: rgba(255, 255, 255, 0.78);
        font-size: 1rem;
        margin: 0;
    }

    /* ── Form card ── */
    .pref-wrap {
        max-width: 700px;
        margin: -36px auto 60px;
        padding: 0 16px;
        position: relative;
        z-index: 10;
    }

    .pref-card {
        background: #fff;
        border-radius: 22px;
        box-shadow: 0 12px 50px rgba(0, 0, 0, 0.12);
        overflow: hidden;
    }

    .pref-card__header {
        background: linear-gradient(135deg, #f0faf4, #e4f5eb);
        padding: 22px 28px 18px;
        border-bottom: 1px solid rgba(26, 92, 46, 0.1);
        display: flex;
        align-items: center;
        gap: 14px;
    }

    .pref-card__header-icon {
        width: 46px;
        height: 46px;
        background: linear-gradient(135deg, #1a5c2e, #2d8a4e);
        border-radius: 14px;
        display: flex;
        align-items: center;
        justify-content: center;
        color: #fff;
        font-size: 1.2rem;
        flex-shrink: 0;
    }

    .pref-card__header-text h2 {
        font-family: var(--font-display, serif);
        font-size: 1.15rem;
        color: #0d3b1f;
        margin: 0 0 3px;
    }

    .pref-card__header-text p {
        font-size: 0.82rem;
        color: #666;
        margin: 0;
    }

    .pref-card__body {
        padding: 28px 28px 24px;
    }

    /* ── Status badge ── */
    .pref-status {
        display: inline-flex;
        align-items: center;
        gap: 7px;
        padding: 8px 16px;
        border-radius: 50px;
        font-size: 0.82rem;
        font-weight: 600;
        margin-bottom: 24px;
    }

    .pref-status--exists {
        background: #e8f5ee;
        color: #1a5c2e;
        border: 1px solid rgba(26, 92, 46, 0.2);
    }

    .pref-status--new {
        background: #fff8e8;
        color: #b45309;
        border: 1px solid rgba(180, 83, 9, 0.2);
    }

    /* ── Form groups ── */
    .pref-section-label {
        font-size: 0.72rem;
        font-weight: 800;
        letter-spacing: 0.1em;
        text-transform: uppercase;
        color: var(--primary, #1a5c2e);
        margin: 0 0 14px;
        display: flex;
        align-items: center;
        gap: 8px;
    }

    .pref-section-label::after {
        content: '';
        flex: 1;
        height: 1px;
        background: rgba(26, 92, 46, 0.12);
    }

    .pref-grid-2 {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 18px;
        margin-bottom: 22px;
    }

    @media (max-width: 560px) {
        .pref-grid-2 {
            grid-template-columns: 1fr;
        }
    }

    .pref-group {
        display: flex;
        flex-direction: column;
        gap: 7px;
        margin-bottom: 18px;
    }

    .pref-group label {
        font-size: 0.83rem;
        font-weight: 600;
        color: #374151;
        display: flex;
        align-items: center;
        gap: 6px;
    }

    .pref-group label i {
        color: var(--primary, #1a5c2e);
        font-size: 0.85rem;
    }

    .pref-select,
    .pref-input {
        width: 100%;
        padding: 11px 14px;
        border: 1.5px solid #e0e0e0;
        border-radius: 12px;
        font-family: var(--font-main, 'Poppins', sans-serif);
        font-size: 0.9rem;
        color: #1f2937;
        background: #f9fafb;
        outline: none;
        transition: border-color .2s, box-shadow .2s;
        appearance: none;
        cursor: pointer;
    }

    .pref-select:focus,
    .pref-input:focus {
        border-color: var(--primary, #1a5c2e);
        box-shadow: 0 0 0 3px rgba(26, 92, 46, 0.1);
        background: #fff;
    }

    /* ── Actions ── */
    .pref-actions {
        display: flex;
        align-items: center;
        gap: 14px;
        padding-top: 6px;
        flex-wrap: wrap;
    }

    .pref-btn-save {
        flex: 1;
        min-width: 160px;
        display: flex;
        align-items: center;
        justify-content: center;
        gap: 9px;
        background: linear-gradient(135deg, #1a5c2e, #2d8a4e);
        color: #fff;
        border: none;
        border-radius: 50px;
        padding: 13px 28px;
        font-family: var(--font-main, 'Poppins', sans-serif);
        font-size: 0.95rem;
        font-weight: 700;
        cursor: pointer;
        transition: all .25s ease;
        box-shadow: 0 4px 16px rgba(26, 92, 46, 0.3);
    }

    .pref-btn-save:hover {
        background: linear-gradient(135deg, #0d3b1f, #1a5c2e);
        transform: translateY(-2px);
        box-shadow: 0 8px 24px rgba(26, 92, 46, 0.35);
    }

    .pref-btn-trips {
        display: inline-flex;
        align-items: center;
        gap: 7px;
        color: var(--primary, #1a5c2e);
        font-size: 0.86rem;
        font-weight: 600;
        text-decoration: none;
        padding: 10px 18px;
        border: 1.5px solid rgba(26, 92, 46, 0.25);
        border-radius: 50px;
        transition: all .2s;
    }

    .pref-btn-trips:hover {
        background: var(--primary, #1a5c2e);
        color: #fff;
        border-color: var(--primary, #1a5c2e);
    }

    .pref-back-link {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        color: #6b7280;
        font-size: 0.84rem;
        text-decoration: none;
        margin-bottom: 20px;
        transition: color .2s;
    }

    .pref-back-link:hover {
        color: var(--primary, #1a5c2e);
    }
</style>

<!-- ==================== Hero ==================== -->
<div class="pref-hero">
    <div class="pref-hero__content">
        <div class="pref-hero__eyebrow">
            <i class="fas fa-sliders-h"></i>
            <?php echo t('tourist_prefs_eyebrow'); ?>
        </div>
        <h1><?php echo t('tourist_prefs_title'); ?></h1>
        <p><?php echo t('tourist_prefs_sub'); ?></p>
    </div>
</div>

<!-- ==================== Form Card ==================== -->
<section class="section" style="padding-top: 0; padding-bottom: 60px;">
    <div class="pref-wrap">

        <a href="<?php echo baseUrl(); ?>/tourist/index.php" class="pref-back-link">
            <i class="fas fa-arrow-<?php echo isArabic() ? 'right' : 'left'; ?>"></i> <?php echo t('dash_back'); ?>
        </a>

        <div class="pref-card">

            <!-- Card header -->
            <div class="pref-card__header">
                <div class="pref-card__header-icon">
                    <i class="fas fa-star"></i>
                </div>
                <div class="pref-card__header-text">
                    <h2>✨ <?php echo t('tourist_prefs_card_title'); ?></h2>
                    <p><?php echo t('tourist_prefs_card_sub'); ?></p>
                </div>
            </div>

            <!-- Card body -->
            <div class="pref-card__body">

                <!-- Status: first-time or updating -->
                <?php if ($pref): ?>
                    <div class="pref-status pref-status--exists">
                        <i class="fas fa-check-circle"></i>
                        <?php echo t('tourist_prefs_saved'); ?>
                    </div>
                <?php else: ?>
                    <div class="pref-status pref-status--new">
                        <i class="fas fa-info-circle"></i>
                        <?php echo t('tourist_prefs_new'); ?>
                    </div>
                <?php endif; ?>

                <!-- Form: action="" = posts to self -->
                <form method="POST" action="">
                    <?php echo csrfField(); ?>

                    <!-- ── Trip Type ── -->
                    <p class="pref-section-label"><i class="fas fa-tags"></i> <?php echo t('tourist_prefs_section_type'); ?></p>

                    <div class="pref-grid-2">
                        <div class="pref-group">
                            <label><i class="fas fa-compass"></i> <?php echo t('tourist_prefs_category'); ?></label>
                            <select name="category" class="pref-select">
                                <option value=""><?php echo t('tourist_prefs_select_cat'); ?></option>
                                <?php
                                $stdCats = ['entertainment', 'natural', 'heritage', 'marine', 'shopping', 'religious', 'adventure'];
                                $savedCat = strtolower($pref['PrefCategory'] ?? '');
                                foreach ($stdCats as $catKey):
                                    $sel = ($savedCat === $catKey) ? 'selected' : '';
                                    ?>
                                    <option value="<?php echo $catKey; ?>" <?php echo $sel; ?>>
                                        <?php echo getCategoryLabel($catKey); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="pref-group">
                            <label><i class="fas fa-city"></i> <?php echo t('tourist_prefs_city'); ?></label>
                            <select name="city" id="pref-city-select" class="pref-select">
                                <option value=""><?php echo t('tourist_prefs_any_city'); ?></option>
                                <?php
                                $dbCities = [];
                                try {
                                    $cityRows = $pdo->query("SELECT name_en, name_ar FROM cities ORDER BY name_en")->fetchAll(PDO::FETCH_ASSOC);
                                    $dbCities = $cityRows;
                                } catch (Throwable $e) {
                                }

                                $savedCity = $pref['PrefCity'] ?? '';
                                foreach ($dbCities as $cityRow):
                                    $cityVal = $cityRow['name_en'];
                                    $cityDisp = translateField($cityRow, 'name');
                                    $sel = ($savedCity === $cityVal) ? 'selected' : '';
                                    ?>
                                    <option value="<?php echo htmlspecialchars($cityVal); ?>" <?php echo $sel; ?>>
                                        <?php echo htmlspecialchars($cityDisp); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>

                    <!-- ── Season Preference ── -->
                    <p class="pref-section-label"><i class="fas fa-cloud-sun"></i> <?php echo t('tourist_prefs_section_season'); ?></p>
                    <div class="pref-group" style="margin-bottom:22px">
                        <label><i class="fas fa-snowflake"></i> <?php echo t('tourist_prefs_season'); ?></label>
                        <select name="season" class="pref-select">
                            <option value=""><?php echo t('tourist_prefs_any_season'); ?></option>
                            <?php
                            $szns = ['Winter' => t('season_winter'), 'Summer' => t('season_summer'), 'Spring' => t('season_spring'), 'Autumn' => t('season_autumn'), 'Special' => t('season_special')];
                            $savedSzn = $pref['PrefSeason'] ?? '';
                            foreach ($szns as $val => $label):
                                $sel = ($savedSzn === $val) ? 'selected' : '';
                                ?>
                                <option value="<?= htmlspecialchars($val) ?>" <?= $sel ?>><?= htmlspecialchars($label) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <!-- ── Activity & Budget ── -->
                    <p class="pref-section-label"><i class="fas fa-running"></i> <?php echo t('tourist_prefs_section_activity'); ?></p>

                    <div class="pref-grid-2">
                        <div class="pref-group">
                            <label><i class="fas fa-hiking"></i> <?php echo t('tourist_prefs_activity'); ?></label>
                            <select name="activity" id="pref-activity-select"
                                data-saved="<?php echo htmlspecialchars($pref['PrefActivity'] ?? ''); ?>"
                                class="pref-select">
                                <option value=""><?php echo t('tourist_prefs_any_activity'); ?></option>
                                <?php
                                $dbActivities = [];
                                try {
                                    $actRows = $pdo->query("SELECT name_en, name_ar FROM activities ORDER BY name_en")->fetchAll(PDO::FETCH_ASSOC);
                                    $dbActivities = $actRows;
                                } catch (Throwable $e) {
                                }

                                $savedAct = $pref['PrefActivity'] ?? '';
                                foreach ($dbActivities as $actRow):
                                    $actVal = $actRow['name_en'];
                                    $actDisp = translateField($actRow, 'name');
                                    $sel = ($savedAct === $actVal) ? 'selected' : '';
                                    ?>
                                    <option value="<?php echo htmlspecialchars($actVal); ?>" <?php echo $sel; ?>>
                                        <?php echo htmlspecialchars($actDisp); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="pref-group">
                            <label><i class="fas fa-money-bill-wave"></i> <?php echo t('tourist_prefs_budget'); ?></label>
                            <select name="budget" class="pref-select">
                                <?php
                                $budgets = [
                                    '100 - 300 SR' => 'Under 300 SAR',
                                    '300 - 500 SR' => '300 – 500 SAR',
                                    '500 - 1000 SR' => '500 – 1,000 SAR',
                                    '1000 - 2000 SR' => '1,000 – 2,000 SAR',
                                    '2000 - 5000 SR' => '2,000 – 5,000 SAR',
                                    '5000 - 10000 SR' => '5,000 – 10,000 SAR',
                                    '10000+ SR' => '10,000+ SAR',
                                ];
                                $savedBudget = $pref['PrefBudgetLimit'] ?? '';
                                foreach ($budgets as $val => $label):
                                    $sel = ($savedBudget === $val) ? 'selected' : '';
                                    ?>
                                    <option value="<?php echo htmlspecialchars($val); ?>" <?php echo $sel; ?>>
                                        <?php echo htmlspecialchars($label); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>

                    <!-- ── Extras ── -->
                    <p class="pref-section-label"><i class="fas fa-concierge-bell"></i> <?php echo t('tourist_prefs_section_travel'); ?></p>

                    <div class="pref-grid-2">
                        <div class="pref-group">
                            <label><i class="fas fa-car"></i> <?php echo t('tourist_prefs_transport'); ?></label>
                            <select name="transport" class="pref-select">
                                <?php
                                $transports = [
                                    'Taxi' => t('pref_transport_taxi'),
                                    'Bus' => t('pref_transport_bus'),
                                    'Train' => t('pref_transport_train'),
                                    'Rental Car' => t('pref_transport_rental'),
                                    'Private Driver' => t('pref_transport_private'),
                                ];
                                $savedTrans = $pref['PrefTransport'] ?? 'Taxi';
                                foreach ($transports as $tVal => $tLbl):
                                    $sel = ($savedTrans === $tVal) ? 'selected' : '';
                                    ?>
                                    <option value="<?php echo htmlspecialchars($tVal); ?>" <?php echo $sel; ?>><?php echo htmlspecialchars($tLbl); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="pref-group">
                            <label><i class="fas fa-utensils"></i> <?php echo t('tourist_prefs_food'); ?></label>
                            <select name="food" class="pref-select">
                                <?php
                                $foods = [
                                    'Local' => t('pref_food_local'),
                                    'International' => t('pref_food_international'),
                                    'Fast Food' => t('pref_food_fast'),
                                    'Vegetarian' => t('pref_food_vegetarian'),
                                    'Halal Only' => t('pref_food_halal'),
                                ];
                                $savedFood = $pref['PrefFood'] ?? 'Local';
                                foreach ($foods as $fVal => $fLbl):
                                    $sel = ($savedFood === $fVal) ? 'selected' : '';
                                    ?>
                                    <option value="<?php echo htmlspecialchars($fVal); ?>" <?php echo $sel; ?>><?php echo htmlspecialchars($fLbl); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>

                    <!-- Actions -->
                    <div class="pref-actions">
                        <button type="submit" class="pref-btn-save">
                            <i class="fas fa-save"></i>
                            <?php echo t('tourist_prefs_save'); ?>
                        </button>
                        <a href="<?php echo baseUrl(); ?>/trips.php" class="pref-btn-trips">
                            <i class="fas fa-map-marked-alt"></i>
                            <?php echo t('tourist_prefs_view_trips'); ?>
                        </a>
                    </div>

                </form>
            </div><!-- /pref-card__body -->
        </div><!-- /pref-card -->

    </div><!-- /pref-wrap -->
</section>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>

<script>
    // ── Preferences Page: Dynamic Activity Filtering by City ──────────────────
    (function () {
        'use strict';

        var citySelect = document.getElementById('pref-city-select');
        var activitySelect = document.getElementById('pref-activity-select');
        if (!citySelect || !activitySelect) return;

        var BASE = '<?php echo baseUrl(); ?>';

        function loadActivities(cityName) {
            // Preserve currently selected value for restore attempt
            var savedVal = activitySelect.dataset.saved || '';
            var currentVal = activitySelect.value || savedVal;

            // Show loading state
            activitySelect.disabled = true;
            activitySelect.style.opacity = '0.6';

            var url = BASE + '/api/activities_by_city.php?city=' + encodeURIComponent(cityName);

            fetch(url)
                .then(function (r) { return r.json(); })
                .then(function (data) {
                    if (!data.success) throw new Error(data.error || 'Request failed');

                    // Rebuild options
                    activitySelect.innerHTML = '<option value="">Any Activity</option>';
                    (data.activities || []).forEach(function (activity) {
                        var name = activity.name || activity;
                        var opt = document.createElement('option');
                        opt.value = name;
                        opt.textContent = name;
                        if (name === currentVal) opt.selected = true;
                        activitySelect.appendChild(opt);
                    });

                    // Re-enable
                    activitySelect.disabled = false;
                    activitySelect.style.opacity = '1';
                })
                .catch(function (err) {
                    console.warn('[Preferences] Activity AJAX error:', err);
                    activitySelect.disabled = false;
                    activitySelect.style.opacity = '1';
                });
        }

        // Trigger on city change
        citySelect.addEventListener('change', function () {
            loadActivities(this.value);
        });

        // On page load: if a city is already selected, load its activities
        // (the PHP already rendered the full list, but we refresh to be city-filtered)
        if (citySelect.value) {
            // Small delay so the PHP-rendered options don't flash before replacement
            setTimeout(function () { loadActivities(citySelect.value); }, 100);
        }
    }());
</script>