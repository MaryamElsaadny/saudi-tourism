<?php
// =============================================
// Trips Exploration Page – Smart Tourism KSA
// =============================================
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/translations.php';
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/recommendations.php'; // Recommendation engine

$pageTitle = t('trips_hero_title');
$pageDesc = t('trips_hero_sub');

// Fetch all active categories from DB for dynamic filtering
$dbCategories = [];
try {
    if (pdo_has_column($pdo, 'categories', 'name_en')) {
        $dbCategories = $pdo->query('SELECT id, name_en, name_ar FROM categories ORDER BY name_en ASC')->fetchAll();
    } else {
        $dbCategories = $pdo->query('SELECT id, name AS name_en, name AS name_ar FROM categories ORDER BY name ASC')->fetchAll();
    }
} catch (Throwable $e) {
    $dbCategories = [];
}

// ------------------------------------------------------------------
// Recommendation section: auto-fetch for logged-in tourists
// ------------------------------------------------------------------
$recommendedTrips = [];
$prefSummary = null;
$showRecommendations = false;

if (isLoggedIn() && getUserRole() === 'tourist') {
    $touristID = (int) getUserId();
    // ALWAYS show the section for tourists — even if rec query fails (shows empty state)
    $showRecommendations = true;
    try {
        $recommendedTrips = getRecommendedTrips($pdo, $touristID);
        $prefSummary = getUserPreferenceSummary($pdo, $touristID);
    } catch (Throwable $e) {
        // Recommendation query failed (e.g. column not yet migrated) — show empty state
        $recommendedTrips = [];
        $prefSummary = null;
    }
}

// ------------------------------------------------------------------
// Initial server-side load (all trips, no filters)
// ------------------------------------------------------------------
try {
    $tripWhere = pdo_has_column($pdo, 'trips', 'is_deleted') ? ' AND (t.is_deleted IS NULL OR t.is_deleted = 0) ' : '';
    $stmt = $pdo->query("
        SELECT t.*, g.tourName AS guide_name, g.tourPhoto AS guide_photo
        FROM trips t
        LEFT JOIN tourguide g ON g.tourID = t.guide_id
        WHERE t.status_moderation = 'approved' {$tripWhere}
        ORDER BY
            CASE
                WHEN t.start_date > CURDATE()                              THEN 0
                WHEN t.start_date <= CURDATE() AND t.end_date >= CURDATE() THEN 1
                ELSE 2
            END, t.start_date ASC
    ");
    $initialTrips = $stmt->fetchAll();
} catch (Throwable $e) {
    $initialTrips = [];
}

require_once __DIR__ . '/includes/header.php';
?>

<!-- ==================== Scoped Styles ==================== -->
<style>
    /* ================================================================
   RECOMMENDATION SECTION STYLES
   ================================================================ */

    /* ---------- Section wrapper ---------- */
    .rec-section {
        background: linear-gradient(135deg, #f0faf4 0%, #e8f5ee 50%, #f7f9f7 100%);
        padding: 56px 0 48px;
        position: relative;
        overflow: hidden;
    }

    .rec-section::before {
        content: '';
        position: absolute;
        top: -60px;
        right: -80px;
        width: 340px;
        height: 340px;
        background: radial-gradient(circle, rgba(26, 92, 46, 0.08) 0%, transparent 70%);
        pointer-events: none;
    }

    .rec-section::after {
        content: '';
        position: absolute;
        bottom: -40px;
        left: -60px;
        width: 260px;
        height: 260px;
        background: radial-gradient(circle, rgba(212, 160, 57, 0.07) 0%, transparent 70%);
        pointer-events: none;
    }

    /* ---------- Section header ---------- */
    .rec-header {
        display: flex;
        align-items: flex-end;
        justify-content: space-between;
        gap: 16px;
        margin-bottom: 32px;
        flex-wrap: wrap;
    }

    .rec-header__left {}

    .rec-eyebrow {
        display: inline-flex;
        align-items: center;
        gap: 8px;
        background: rgba(26, 92, 46, 0.1);
        border: 1px solid rgba(26, 92, 46, 0.18);
        border-radius: 50px;
        padding: 5px 16px;
        font-size: 0.75rem;
        font-weight: 700;
        letter-spacing: 0.08em;
        text-transform: uppercase;
        color: var(--primary, #1a5c2e);
        margin-bottom: 10px;
    }

    .rec-title {
        font-family: var(--font-display, 'Playfair Display', serif);
        font-size: clamp(1.55rem, 3vw, 2.1rem);
        color: var(--primary-dark, #0d3b1f);
        line-height: 1.2;
        margin: 0 0 6px;
    }

    .rec-subtitle {
        font-size: 0.9rem;
        color: var(--text-light, #666);
        margin: 0;
    }

    .rec-header__right {}

    .rec-pref-link {
        display: inline-flex;
        align-items: center;
        gap: 7px;
        font-size: 0.84rem;
        font-weight: 600;
        color: var(--primary, #1a5c2e);
        background: #fff;
        border: 1.5px solid rgba(26, 92, 46, 0.25);
        border-radius: 50px;
        padding: 8px 18px;
        text-decoration: none;
        transition: all 0.2s ease;
        white-space: nowrap;
    }

    .rec-pref-link:hover {
        background: var(--primary, #1a5c2e);
        color: #fff;
        border-color: var(--primary, #1a5c2e);
        transform: translateY(-1px);
        box-shadow: 0 4px 14px rgba(26, 92, 46, 0.25);
    }

    /* ---------- Horizontal scroll track ---------- */
    .rec-scroll-wrap {
        position: relative;
    }

    .rec-track {
        display: flex;
        gap: 22px;
        overflow-x: auto;
        scroll-snap-type: x mandatory;
        -webkit-overflow-scrolling: touch;
        padding-bottom: 12px;
        scrollbar-width: thin;
        scrollbar-color: rgba(26, 92, 46, 0.25) transparent;
    }

    .rec-track::-webkit-scrollbar {
        height: 4px;
    }

    .rec-track::-webkit-scrollbar-track {
        background: transparent;
    }

    .rec-track::-webkit-scrollbar-thumb {
        background: rgba(26, 92, 46, 0.25);
        border-radius: 50px;
    }

    /* ---------- Recommendation card ---------- */
    .rec-card {
        flex: 0 0 280px;
        scroll-snap-align: start;
        background: #fff;
        border-radius: 18px;
        overflow: hidden;
        box-shadow: 0 4px 18px rgba(0, 0, 0, 0.07);
        text-decoration: none;
        color: inherit;
        display: flex;
        flex-direction: column;
        transition: transform 0.3s ease, box-shadow 0.3s ease;
        position: relative;
    }

    .rec-card:hover {
        transform: translateY(-5px);
        box-shadow: 0 16px 40px rgba(0, 0, 0, 0.13);
    }

    /* Card image */
    .rec-card__img-wrap {
        position: relative;
        aspect-ratio: 16 / 10;
        overflow: hidden;
        background: #e8f2ec;
        flex-shrink: 0;
    }

    .rec-card__img-wrap img {
        width: 100%;
        height: 100%;
        object-fit: cover;
        display: block;
        transition: transform 0.4s ease;
    }

    .rec-card:hover .rec-card__img-wrap img {
        transform: scale(1.07);
    }

    .rec-card__img-placeholder {
        width: 100%;
        height: 100%;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 2.6rem;
        color: var(--primary, #1a5c2e);
        opacity: 0.35;
    }

    /* Score badge (top-right overlay) */
    .rec-score-badge {
        position: absolute;
        top: 12px;
        right: 12px;
        background: linear-gradient(135deg, #1a5c2e 0%, #2d8a4e 100%);
        color: #fff;
        font-size: 0.7rem;
        font-weight: 800;
        letter-spacing: 0.05em;
        padding: 5px 11px;
        border-radius: 50px;
        display: flex;
        align-items: center;
        gap: 5px;
        box-shadow: 0 2px 8px rgba(26, 92, 46, 0.4);
        backdrop-filter: blur(4px);
    }

    .rec-score-badge i {
        font-size: 0.65rem;
    }

    /* Status badge (top-left overlay) */
    .rec-status-badge {
        position: absolute;
        top: 12px;
        left: 12px;
        font-size: 0.68rem;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.06em;
        padding: 4px 10px;
        border-radius: 50px;
        backdrop-filter: blur(6px);
    }

    .rec-status-badge--upcoming {
        background: rgba(37, 99, 235, 0.88);
        color: #fff;
    }

    .rec-status-badge--active {
        background: rgba(22, 163, 74, 0.88);
        color: #fff;
    }

    .rec-status-badge--finished {
        background: rgba(107, 114, 128, 0.88);
        color: #fff;
    }

    /* Card body */
    .rec-card__body {
        padding: 16px 18px 14px;
        flex: 1;
        display: flex;
        flex-direction: column;
        gap: 8px;
    }

    .rec-card__category {
        font-size: 0.72rem;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.07em;
        color: var(--primary, #1a5c2e);
    }

    .rec-card__title {
        font-family: var(--font-display, 'Playfair Display', serif);
        font-size: 1rem;
        font-weight: 600;
        color: var(--primary-dark, #0d3b1f);
        line-height: 1.35;
        margin: 0;
        /* Two-line clamp */
        display: -webkit-box;
        -webkit-line-clamp: 2;
        -webkit-box-orient: vertical;
        overflow: hidden;
    }

    .rec-card__location {
        display: flex;
        align-items: center;
        gap: 5px;
        font-size: 0.82rem;
        color: var(--text-light, #666);
    }

    .rec-card__location i {
        color: var(--primary, #1a5c2e);
        font-size: 0.75rem;
    }

    .rec-card__price {
        display: flex;
        align-items: baseline;
        gap: 4px;
        margin-top: auto;
    }

    .rec-card__price-val {
        font-size: 1.05rem;
        font-weight: 700;
        color: var(--primary-dark, #0d3b1f);
    }

    .rec-card__price-val.price {
        /* hook for currency JS */
    }

    .rec-card__price-unit {
        font-size: 0.78rem;
        color: var(--text-light, #666);
    }

    /* ---------- Empty state ---------- */
    .rec-empty {
        text-align: center;
        padding: 40px 20px;
        background: #fff;
        border-radius: 18px;
        border: 2px dashed rgba(26, 92, 46, 0.18);
    }

    .rec-empty i {
        font-size: 2.8rem;
        color: rgba(26, 92, 46, 0.25);
        display: block;
        margin-bottom: 14px;
    }

    .rec-empty p {
        font-size: 0.95rem;
        color: var(--text-light, #666);
        margin: 0 0 18px;
    }

    .rec-empty__link {
        display: inline-flex;
        align-items: center;
        gap: 7px;
        background: var(--primary, #1a5c2e);
        color: #fff;
        font-size: 0.86rem;
        font-weight: 700;
        padding: 10px 22px;
        border-radius: 50px;
        text-decoration: none;
        transition: background 0.2s, transform 0.2s;
    }

    .rec-empty__link:hover {
        background: var(--primary-dark, #0d3b1f);
        transform: translateY(-1px);
        color: #fff;
    }

    /* ---------- Scroll arrows (desktop) ---------- */
    .rec-arrow {
        position: absolute;
        top: 50%;
        transform: translateY(-50%);
        width: 38px;
        height: 38px;
        border-radius: 50%;
        background: #fff;
        border: 1.5px solid rgba(26, 92, 46, 0.2);
        color: var(--primary, #1a5c2e);
        font-size: 0.9rem;
        cursor: pointer;
        display: flex;
        align-items: center;
        justify-content: center;
        z-index: 5;
        transition: all 0.2s ease;
        box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
    }

    .rec-arrow:hover {
        background: var(--primary, #1a5c2e);
        color: #fff;
        border-color: var(--primary, #1a5c2e);
    }

    .rec-arrow--left {
        left: -18px;
    }

    .rec-arrow--right {
        right: -18px;
    }

    @media (max-width: 768px) {
        .rec-arrow {
            display: none;
        }
    }

    /* ================================================================
   END RECOMMENDATION STYLES — existing styles follow unchanged
   ================================================================ */

    /* ---------- Hero Banner ---------- */
    .trips-hero {
        background-image: url('<?php echo photoUrl("الرحلات2.jpeg"); ?>');
        background-size: cover;
        background-position: center;
        padding: 80px 20px 60px;
        text-align: center;
        position: relative;
        overflow: hidden;
    }

    .trips-hero::before {
        content: '';
        position: absolute;
        inset: 0;
        background: url('https://images.unsplash.com/photo-1578895101408-1a36b834405b?w=1400&q=70') center/cover no-repeat;
        opacity: 0.18;
    }

    .trips-hero__content {
        position: relative;
        z-index: 1;
    }

    .trips-hero__eyebrow {
        display: inline-flex;
        align-items: center;
        gap: 8px;
        background: rgba(255, 255, 255, 0.12);
        border: 1px solid rgba(255, 255, 255, 0.25);
        border-radius: 50px;
        padding: 6px 18px;
        color: rgba(255, 255, 255, 0.9);
        font-size: 0.82rem;
        font-weight: 600;
        letter-spacing: 0.08em;
        text-transform: uppercase;
        margin-bottom: 18px;
        backdrop-filter: blur(6px);
    }

    .trips-hero__title {
        font-family: var(--font-display);
        font-size: clamp(2.2rem, 5vw, 3.4rem);
        color: #fff;
        line-height: 1.15;
        margin-bottom: 14px;
    }

    .trips-hero__subtitle {
        font-family: var(--font-main);
        font-size: 1.1rem;
        color: rgba(255, 255, 255, 0.8);
        max-width: 520px;
        margin: 0 auto;
    }

    /* ---------- Filter Bar ---------- */
    .trips-filter-bar {
        background: #fff;
        border-radius: 20px;
        box-shadow: 0 8px 40px rgba(0, 0, 0, 0.12);
        padding: 24px 28px;
        margin: -32px auto 40px;
        max-width: 960px;
        position: relative;
        z-index: 10;
        display: flex;
        flex-wrap: wrap;
        gap: 16px;
        align-items: flex-end;
    }

    .filter-group {
        flex: 1;
        min-width: 180px;
        display: flex;
        flex-direction: column;
        gap: 6px;
    }

    .filter-group label {
        font-size: 0.72rem;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.07em;
        color: var(--text-light);
    }

    .filter-search-wrap {
        position: relative;
    }

    .filter-search-wrap i {
        position: absolute;
        left: 14px;
        top: 50%;
        transform: translateY(-50%);
        color: var(--text-light);
        font-size: 0.9rem;
        pointer-events: none;
    }

    .filter-input,
    .filter-select {
        width: 100%;
        padding: 10px 14px 10px 38px;
        border: 1.5px solid #e8e8e8;
        border-radius: 12px;
        font-family: var(--font-main);
        font-size: 0.9rem;
        color: var(--text-dark);
        background: #f9f9fb;
        outline: none;
        transition: border-color 0.2s, box-shadow 0.2s;
        appearance: none;
    }

    .filter-select {
        padding-left: 14px;
        cursor: pointer;
    }

    .filter-input:focus,
    .filter-select:focus {
        border-color: var(--primary);
        box-shadow: 0 0 0 3px rgba(26, 92, 46, 0.1);
        background: #fff;
    }

    .filter-status {
        display: flex;
        gap: 8px;
        flex-wrap: wrap;
    }

    .status-btn {
        border: 1.5px solid #e0e0e0;
        background: #f9f9fb;
        color: var(--text-dark);
        padding: 9px 18px;
        border-radius: 50px;
        font-family: var(--font-main);
        font-size: 0.84rem;
        font-weight: 600;
        cursor: pointer;
        transition: all 0.2s ease;
        white-space: nowrap;
    }

    .status-btn:hover {
        border-color: var(--primary);
        color: var(--primary);
    }

    .status-btn.active {
        background: var(--primary);
        color: #fff;
        border-color: var(--primary);
    }

    .status-btn[data-status="upcoming"].active {
        background: #2563eb;
        border-color: #2563eb;
    }

    .status-btn[data-status="active"].active {
        background: #16a34a;
        border-color: #16a34a;
    }

    .status-btn[data-status="finished"].active {
        background: #6b7280;
        border-color: #6b7280;
    }

    /* ---------- Result count ---------- */
    .trips-meta {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-bottom: 24px;
        padding: 0 4px;
    }

    .trips-meta__count {
        font-family: var(--font-main);
        font-size: 0.92rem;
        color: var(--text-light);
    }

    .trips-meta__count strong {
        color: var(--text-dark);
        font-weight: 700;
    }

    /* ---------- Trips Grid ---------- */
    .trips-grid {
        display: grid;
        grid-template-columns: repeat(3, 1fr);
        gap: 28px;
    }

    /* ---------- Trip Card ---------- */
    .trip-card {
        background: var(--bg-card);
        border-radius: 20px;
        overflow: hidden;
        box-shadow: 0 4px 20px rgba(0, 0, 0, 0.07);
        transition: transform 0.3s ease, box-shadow 0.3s ease;
        display: flex;
        flex-direction: column;
        cursor: pointer;
        text-decoration: none;
        color: inherit;
    }

    .trip-card:hover {
        transform: translateY(-6px);
        box-shadow: 0 16px 48px rgba(0, 0, 0, 0.14);
    }

    /* Image */
    .trip-card__img-wrap {
        position: relative;
        aspect-ratio: 16 / 10;
        overflow: hidden;
        background: var(--bg-light);
    }

    .trip-card__img-wrap img {
        width: 100%;
        height: 100%;
        object-fit: cover;
        display: block;
        transition: transform 0.4s ease;
    }

    .trip-card:hover .trip-card__img-wrap img {
        transform: scale(1.06);
    }

    .trip-card__img-placeholder {
        width: 100%;
        height: 100%;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 3rem;
        color: var(--text-light);
    }

    /* Badges overlay */
    .trip-card__badges {
        position: absolute;
        top: 14px;
        left: 14px;
        display: flex;
        gap: 8px;
        flex-wrap: wrap;
    }

    .trip-badge {
        display: inline-flex;
        align-items: center;
        gap: 5px;
        padding: 5px 12px;
        border-radius: 50px;
        font-size: 0.72rem;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.06em;
        backdrop-filter: blur(8px);
    }

    .trip-badge--upcoming {
        background: rgba(37, 99, 235, 0.88);
        color: #fff;
    }

    .trip-badge--active {
        background: rgba(22, 163, 74, 0.88);
        color: #fff;
    }

    .trip-badge--finished {
        background: rgba(107, 114, 128, 0.88);
        color: #fff;
    }

    .trip-badge--category {
        background: rgba(0, 0, 0, 0.55);
        color: rgba(255, 255, 255, 0.92);
    }

    /* Body */
    .trip-card__body {
        padding: 20px 20px 16px;
        flex: 1;
        display: flex;
        flex-direction: column;
        gap: 10px;
    }

    .trip-card__title {
        font-family: var(--font-display);
        font-size: 1.1rem;
        color: var(--primary-dark);
        line-height: 1.3;
        font-weight: 600;
    }

    .trip-card__meta {
        display: flex;
        flex-direction: column;
        gap: 6px;
    }

    .trip-card__meta-row {
        display: flex;
        align-items: center;
        gap: 7px;
        font-size: 0.84rem;
        color: var(--text-dark);
    }

    .trip-card__meta-row i {
        width: 16px;
        color: var(--primary);
        font-size: 0.8rem;
        flex-shrink: 0;
    }

    /* Participants bar */
    .trip-card__participants {
        display: flex;
        flex-direction: column;
        gap: 5px;
    }

    .participants-bar {
        height: 5px;
        background: #e8e8e8;
        border-radius: 50px;
        overflow: hidden;
    }

    .participants-bar__fill {
        height: 100%;
        background: linear-gradient(90deg, var(--primary), var(--secondary, #d4a039));
        border-radius: 50px;
        transition: width 0.4s ease;
    }

    .participants-label {
        font-size: 0.78rem;
        color: var(--text-light);
    }

    /* Countdown */
    .trip-card__countdown {
        display: flex;
        align-items: center;
        gap: 7px;
        font-size: 0.82rem;
        font-weight: 600;
        color: var(--primary-dark);
        background: #f0f7f2;
        padding: 7px 12px;
        border-radius: 10px;
    }

    .trip-card__countdown i {
        color: var(--primary);
    }

    .trip-card__countdown.finished {
        color: var(--text-light);
        background: #f5f5f5;
    }

    /* Footer */
    .trip-card__footer {
        padding: 0 20px 20px;
    }

    .trip-card__btn {
        display: flex;
        align-items: center;
        justify-content: center;
        gap: 8px;
        width: 100%;
        padding: 11px 20px;
        border-radius: 12px;
        background: var(--primary);
        color: #fff;
        font-family: var(--font-main);
        font-size: 0.88rem;
        font-weight: 700;
        text-decoration: none;
        border: none;
        cursor: pointer;
        transition: background 0.2s ease, transform 0.2s ease, box-shadow 0.2s;
    }

    .trip-card__btn:hover {
        background: var(--primary-dark);
        color: #fff;
        transform: translateY(-2px);
        box-shadow: 0 6px 18px rgba(26, 92, 46, 0.28);
    }

    /* Empty State */
    .trips-empty {
        grid-column: 1 / -1;
        text-align: center;
        padding: 80px 20px;
        color: var(--text-light);
    }

    .trips-empty i {
        font-size: 3.5rem;
        margin-bottom: 18px;
        opacity: 0.35;
        display: block;
    }

    .trips-empty h3 {
        font-family: var(--font-display);
        font-size: 1.4rem;
        color: var(--text-dark);
        margin-bottom: 8px;
    }

    /* Loading skeleton */
    .trips-loading {
        grid-column: 1 / -1;
        text-align: center;
        padding: 60px 20px;
        color: var(--text-light);
        font-size: 1rem;
    }

    /* ---------- Responsive ---------- */
    @media (max-width: 991px) {
        .trips-grid {
            grid-template-columns: repeat(2, 1fr);
            gap: 22px;
        }

        .trips-filter-bar {
            flex-direction: column;
        }

        .filter-group {
            min-width: 100%;
        }
    }

    @media (max-width: 639px) {
        .trips-grid {
            grid-template-columns: 1fr;
            gap: 18px;
        }

        .trips-hero {
            padding: 60px 16px 50px;
        }

        .trips-filter-bar {
            padding: 18px 18px;
            margin: -24px 12px 32px;
        }

        .status-btn {
            padding: 8px 14px;
            font-size: 0.8rem;
        }
    }
</style>

<!-- ==================== Hero ==================== -->
<div class="trips-hero">
    <div class="trips-hero__content">
        <div class="trips-hero__eyebrow">
            <i class="fas fa-compass"></i>
            <?php echo t('trips_hero_eyebrow'); ?>
        </div>
        <h1 class="trips-hero__title"><?php echo t('trips_hero_title'); ?></h1>
        <p class="trips-hero__subtitle"><?php echo t('trips_hero_sub'); ?></p>
    </div>
</div>

<?php if ($showRecommendations): ?>
    <!-- ==================== ✨ Recommended For You ==================== -->
    <section class="rec-section">
        <div class="container">

            <!-- Header row -->
            <div class="rec-header">
                <div class="rec-header__left">
                    <div class="rec-eyebrow">
                        <i class="fas fa-star"></i>
                        <?php echo t('trips_rec_eyebrow'); ?>
                    </div>
                    <h2 class="rec-title"><?php echo t('trips_rec_title'); ?></h2>
                    <?php if ($prefSummary): ?>
                        <p class="rec-subtitle"><?php echo t('trips_rec_sub_prefs'); ?>
                            <strong><?php echo htmlspecialchars($prefSummary); ?></strong></p>
                    <?php else: ?>
                        <p class="rec-subtitle"><?php echo t('trips_rec_sub'); ?></p>
                    <?php endif; ?>
                </div>
                <div class="rec-header__right">
                    <a href="<?php echo baseUrl(); ?>/tourist/preferences.php" class="rec-pref-link">
                        <i class="fas fa-sliders-h"></i>
                        <?php echo t('trips_rec_update'); ?>
                    </a>
                </div>
            </div>

            <?php if (!empty($recommendedTrips)): ?>
                <!-- Scrollable card track -->
                <div class="rec-scroll-wrap">
                    <button class="rec-arrow rec-arrow--left" id="recArrowLeft" aria-label="Scroll left">&#8592;</button>
                    <button class="rec-arrow rec-arrow--right" id="recArrowRight" aria-label="Scroll right">&#8594;</button>

                    <div class="rec-track" id="recTrack">
                        <?php
                        $catIcons = [
                            'Cultural' => 'fa-landmark',
                            'Adventure' => 'fa-mountain',
                            'Historical' => 'fa-chess-rook',
                            'Nature' => 'fa-tree',
                            'Desert' => 'fa-sun',
                            'Entertainment' => 'fa-star',
                        ];
                        $statusLabels = ['upcoming' => t('trips_status_upcoming'), 'active' => t('trips_status_active'), 'finished' => t('trips_status_finished')];

                        foreach ($recommendedTrips as $rTrip):
                            $rStatus = $rTrip['status_en'] ?? $rTrip['status'] ?? 'upcoming';
                            $rImgUrl = $rTrip['image_url'];
                            $rIcon = $catIcons[translateField($rTrip, 'category')] ?? 'fa-route';
                            $rScore = (int) $rTrip['rec_score'];
                            $rMaxScore = count(explode('&', $prefSummary ?? '')) * 3 + 5; // rough max for star display
                            // Score label: show dots proportional to score
                            $rStars = min($rScore, 8); // cap display at 8
                            ?>
                            <a href="<?php echo baseUrl(); ?>/trip-details.php?id=<?php echo (int) $rTrip['id']; ?>"
                                class="rec-card">

                                <!-- Image -->
                                <div class="rec-card__img-wrap">
                                    <?php if ($rImgUrl): ?>
                                        <img src="<?php echo htmlspecialchars($rImgUrl); ?>"
                                        alt="<?php echo htmlspecialchars(translateField($rTrip, 'title')); ?>" loading="lazy">
                                    <?php else: ?>
                                        <div class="rec-card__img-placeholder">
                                            <i class="fas <?php echo $rIcon; ?>"></i>
                                        </div>
                                    <?php endif; ?>

                                    <!-- Status badge (top-left) -->
                                    <span class="rec-status-badge rec-status-badge--<?php echo $rStatus; ?>">
                                        <?php echo $statusLabels[$rStatus] ?? ucfirst($rStatus); ?>
                                    </span>

                                    <!-- Score badge (top-right) -->
                                    <span class="rec-score-badge" title="<?php echo t('trips_rec_pts'); ?>: <?php echo $rScore; ?>">
                                        <i class="fas fa-star"></i>
                                        <?php echo $rScore; ?> <?php echo t('trips_rec_pts'); ?>
                                    </span>
                                </div>

                                <!-- Body -->
                                <div class="rec-card__body">
                                    <div class="rec-card__category"><?php echo htmlspecialchars(translateField($rTrip, 'category')); ?></div>
                                    <h3 class="rec-card__title"><?php echo htmlspecialchars(translateField($rTrip, 'title')); ?></h3>
                                    <div class="rec-card__location">
                                        <i class="fas fa-map-marker-alt"></i>
                                        <span><?php echo htmlspecialchars(translateField($rTrip, 'location')); ?></span>
                                    </div>
                                    <div class="rec-card__price">
                                        <span class="rec-card__price-val price" data-price="<?php echo $rTrip['price']; ?>">
                                            <?php echo number_format($rTrip['price'], 2); ?>
                                        </span>
                                        <span class="rec-card__price-unit">SAR / person</span>
                                    </div>
                                </div>

                            </a>
                        <?php endforeach; ?>
                    </div><!-- /rec-track -->
                </div><!-- /rec-scroll-wrap -->

            <?php else: ?>
                <!-- Empty state: user is tourist but has no matching trips -->
                <div class="rec-empty">
                    <i class="fas fa-map-marked-alt"></i>
                    <?php
                    // Build city-specific empty state message
                    $emptyPrefCity = '';
                    if (!empty($prefSummary)) {
                        // Extract city from summary (format: "Category · City · Activity")
                        $summaryParts = array_map('trim', explode('·', $prefSummary));
                    }
                    // Fetch city directly from preferences for the empty state
                    try {
                        $emptyPrefStmt = $pdo->prepare("SELECT PrefCity FROM preferences WHERE touristID = ? ORDER BY prefID DESC LIMIT 1");
                        $emptyPrefStmt->execute([$touristID]);
                        $emptyPrefCity = trim($emptyPrefStmt->fetchColumn() ?: '');
                    } catch (Throwable $e) {
                        $emptyPrefCity = '';
                    }
                    ?>
                    <p>
                        <?php if ($emptyPrefCity !== ''): ?>
                            <?php echo t('trips_rec_empty_city'); ?> <strong><?php echo htmlspecialchars($emptyPrefCity); ?></strong>.
                        <?php else: ?>
                            <?php echo t('trips_rec_empty'); ?>
                        <?php endif; ?>
                    </p>
                    <a href="<?php echo baseUrl(); ?>/tourist/preferences.php" class="rec-empty__link">
                        <i class="fas fa-sliders-h"></i>
                        <?php echo t('trips_rec_update'); ?>
                    </a>
                </div>
            <?php endif; ?>

        </div><!-- /container -->
    </section>
    <!-- ==================== /Recommended For You ==================== -->
<?php endif; ?>

<!-- ==================== Filter Bar ==================== -->
<section class="section" style="padding-top: 0;">
    <div class="container">

        <div class="trips-filter-bar" id="trips-filter-bar">
            <!-- Search -->
            <div class="filter-group" style="flex: 2;">
                <label for="trip-search"><i class="fas fa-search"></i> <?php echo t('trips_filter_search'); ?></label>
                <div class="filter-search-wrap">
                    <i class="fas fa-search"></i>
                    <input type="text" id="trip-search" class="filter-input" placeholder="<?php echo htmlspecialchars(t('trips_filter_search_ph')); ?>"
                        autocomplete="off">
                </div>
            </div>

            <!-- Category -->
            <div class="filter-group">
                <label for="trip-category"><i class="fas fa-tag"></i> <?php echo t('trips_filter_category'); ?></label>
                <select id="trip-category" class="filter-select">
                    <option value=""><?php echo t('filter_all_categories'); ?></option>
                    <?php foreach ($dbCategories as $cat): ?>
                    <option value="<?php echo $cat['id']; ?>"><?php echo htmlspecialchars(translateField($cat, 'name')); ?></option>
                    <?php endforeach; ?>
                </select>
            </div>

            <!-- Status -->
            <div class="filter-group">
                <label><?php echo t('trips_filter_status'); ?></label>
                <div class="filter-status">
                    <button class="status-btn active" data-status=""><?php echo t('trips_status_all'); ?></button>
                    <button class="status-btn" data-status="upcoming"><?php echo t('trips_status_upcoming'); ?></button>
                    <button class="status-btn" data-status="active"><?php echo t('trips_status_active'); ?></button>
                    <button class="status-btn" data-status="finished"><?php echo t('trips_status_finished'); ?></button>
                </div>
            </div>
        </div>

        <!-- Result count -->
        <div class="trips-meta">
            <p class="trips-meta__count" id="trips-count">
                <?php echo t('trips_count_showing'); ?> <strong id="trips-count-num"><?php echo count($initialTrips); ?></strong>
                <?php echo count($initialTrips) !== 1 ? t('trips_count_trips') : t('trips_count_trip'); ?>
            </p>
        </div>

        <!-- Grid -->
        <div class="trips-grid" id="trips-grid">
            <?php
            // Server-side render on first load
            foreach ($initialTrips as $trip):
                $today = date('Y-m-d');
                $startDate = $trip['start_date'];
                $endDate = $trip['end_date'];
                $status = ($startDate > $today) ? 'upcoming' : (($endDate < $today) ? 'finished' : 'active');
                $pct = $trip['max_participants'] > 0
                    ? min(100, round($trip['current_participants'] / $trip['max_participants'] * 100))
                    : 0;
                $imageUrl = !empty($trip['image'])
                    ? $base . '/uploads/trips/' . $trip['image']
                    : null;
                // Countdown
                $startTs = strtotime($startDate);
                $endTs = strtotime($endDate) + 86400;
                $nowTs = time();
                $diffSec = ($status === 'upcoming') ? max(0, $startTs - $nowTs) : (($status === 'active') ? max(0, $endTs - $nowTs) : 0);
                $days = floor($diffSec / 86400);
                $hours = floor(($diffSec % 86400) / 3600);
                $statusLabels = ['upcoming' => t('trips_status_upcoming'), 'active' => t('trips_status_active'), 'finished' => t('trips_status_finished')];
                $countdownLabel = ($status === 'upcoming') ? t('trips_cd_starts') : (($status === 'active') ? t('trips_cd_ends') : '');
                $countdownText = ($status === 'finished') ? t('trips_cd_completed')
                    : (($days > 0) ? $days . ' ' . ($days !== 1 ? t('trips_cd_days') : t('trips_cd_day')) : $hours . ' ' . ($hours !== 1 ? t('trips_cd_hours') : t('trips_cd_hour')));
                ?>
                <a href="<?php echo $base; ?>/trip-details.php?id=<?php echo (int) $trip['id']; ?>" class="trip-card">

                    <!-- Image -->
                    <div class="trip-card__img-wrap">
                        <?php if ($imageUrl): ?>
                            <img src="<?php echo htmlspecialchars($imageUrl); ?>"
                                alt="<?php echo htmlspecialchars(translateField($trip, 'title')); ?>" loading="lazy">
                        <?php else: ?>
                            <div class="trip-card__img-placeholder">
                                <?php
                                $icons = ['Cultural' => 'fa-landmark', 'Adventure' => 'fa-mountain', 'Historical' => 'fa-chess-rook', 'Nature' => 'fa-tree', 'Desert' => 'fa-sun', 'Entertainment' => 'fa-star'];
                                $icon = $icons[translateField($trip, 'category')] ?? 'fa-route';
                                ?>
                                <i class="fas <?php echo $icon; ?>"></i>
                            </div>
                        <?php endif; ?>

                        <div class="trip-card__badges">
                            <span class="trip-badge trip-badge--<?php echo $status; ?>">
                                <i
                                    class="fas <?php echo $status === 'upcoming' ? 'fa-clock' : ($status === 'active' ? 'fa-circle' : 'fa-check'); ?>"></i>
                                <?php echo $statusLabels[$status]; ?>
                            </span>
                            <span class="trip-badge trip-badge--category">
                                <?php echo htmlspecialchars(translateField($trip, 'category')); ?>
                            </span>
                        </div>
                    </div>

                    <!-- Body -->
                    <div class="trip-card__body">
                        <h2 class="trip-card__title"><?php echo htmlspecialchars(translateField($trip, 'title')); ?></h2>

                        <div class="trip-card__meta">
                            <div class="trip-card__meta-row">
                                <i class="fas fa-map-marker-alt"></i>
                                <span>📍 <?php echo htmlspecialchars(translateField($trip, 'location')); ?></span>
                            </div>
                            <?php if (!empty($trip['guide_name'])): ?>
                                <div class="trip-card__meta-row">
                                    <i class="fas fa-user-tie"></i>
                                    <span><?php echo t('trips_guide'); ?>: <?php echo htmlspecialchars($trip['guide_name']); ?></span>
                                </div>
                            <?php endif; ?>
                            <div class="trip-card__meta-row">
                                <i class="fas fa-tag"></i>
                                <span class="price"
                                    data-price="<?php echo $trip['price']; ?>"><?php echo number_format($trip['price'], 2); ?>
                                    SAR</span>
                            </div>
                        </div>

                        <!-- Participants -->
                        <div class="trip-card__participants">
                            <div class="participants-bar">
                                <div class="participants-bar__fill" style="width: <?php echo $pct; ?>%;"></div>
                            </div>
                            <span class="participants-label">
                                👥                                 <?php echo $trip['current_participants']; ?> / <?php echo $trip['max_participants']; ?>
                                <?php echo t('trips_participants'); ?>
                            </span>
                        </div>

                        <!-- Countdown -->
                        <div class="trip-card__countdown<?php echo $status === 'finished' ? ' finished' : ''; ?>"
                            data-countdown="<?php echo $diffSec; ?>" data-status="<?php echo $status; ?>"
                            data-label="<?php echo $countdownLabel; ?>">
                            <i
                                class="fas <?php echo $status === 'finished' ? 'fa-flag-checkered' : 'fa-hourglass-half'; ?>"></i>
                            <span class="countdown-text">
                                <?php if ($status !== 'finished'): ?>
                                    <?php echo $countdownLabel; ?>:
                                <?php endif; ?>
                                <?php echo $countdownText; ?>
                            </span>
                        </div>
                    </div>

                    <!-- Footer -->
                    <div class="trip-card__footer">
                        <span class="trip-card__btn">
                            <i class="fas fa-arrow-right"></i> <?php echo t('trips_view'); ?>
                        </span>
                    </div>

                </a>
            <?php endforeach; ?>

            <?php if (empty($initialTrips)): ?>
                <div class="trips-empty">
                    <i class="fas fa-map-marked-alt"></i>
                    <h3><?php echo t('trips_empty_title'); ?></h3>
                    <p><?php echo t('trips_empty_hint'); ?></p>
                </div>
            <?php endif; ?>
        </div><!-- /trips-grid -->

    </div><!-- /container -->
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>

<!-- ==================== Trips JS ==================== -->
<script>
    (function () {
        'use strict';

        var TR = <?php echo json_encode([
            'upcoming' => t('trips_status_upcoming'),
            'active' => t('trips_status_active'),
            'finished' => t('trips_status_finished'),
            'showing' => t('trips_count_showing'),
            'trip' => t('trips_count_trip'),
            'trips' => t('trips_count_trips'),
            'guide' => t('trips_guide'),
            'participants' => t('trips_participants'),
            'viewTrip' => t('trips_view'),
            'emptyTitle' => t('trips_empty_title'),
            'emptyHint' => t('trips_empty_hint'),
            'cdStarts' => t('trips_cd_starts'),
            'cdEnds' => t('trips_cd_ends'),
            'cdFinished' => t('trips_cd_finished'),
            'cdCompleted' => t('trips_cd_completed'),
            'day' => t('trips_cd_day'),
            'days' => t('trips_cd_days'),
            'hour' => t('trips_cd_hour'),
            'hours' => t('trips_cd_hours'),
            'min' => t('trips_cd_min'),
            'now' => t('trips_cd_now'),
        ], JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_APOS); ?>;

        var BASE_URL = '<?php echo $base; ?>';

        // ---- DOM refs ----
        var searchInput = document.getElementById('trip-search');
        var categorySel = document.getElementById('trip-category');
        var statusBtns = document.querySelectorAll('.status-btn');
        var grid = document.getElementById('trips-grid');
        var countEl = document.getElementById('trips-count-num');

        var currentStatus = '';
        var debounceTimer = null;
        var countdownTimers = {};

        // ---- Status button selection ----
        statusBtns.forEach(function (btn) {
            btn.addEventListener('click', function () {
                statusBtns.forEach(function (b) { b.classList.remove('active'); });
                btn.classList.add('active');
                currentStatus = btn.dataset.status;
                doFetch();
            });
        });

        // ---- Search debounce ----
        searchInput.addEventListener('input', function () {
            clearTimeout(debounceTimer);
            debounceTimer = setTimeout(doFetch, 350);
        });

        // ---- Category ----
        categorySel.addEventListener('change', doFetch);

        // ---- Fetch & render ----
        function doFetch() {
            var params = new URLSearchParams();
            if (searchInput.value.trim()) params.set('search', searchInput.value.trim());
            if (categorySel.value) params.set('category', categorySel.value);
            if (currentStatus) params.set('status', currentStatus);

            grid.style.opacity = '0.5';

            fetch(BASE_URL + '/api/trips.php?' + params.toString())
                .then(function (r) { return r.json(); })
                .then(function (data) {
                    if (!data.success) return;
                    renderTrips(data.trips);
                    grid.style.opacity = '1';
                })
                .catch(function () { grid.style.opacity = '1'; });
        }

        // ---- Category icons map ----
        var catIcons = {
            'Cultural': 'fa-landmark',
            'Adventure': 'fa-mountain',
            'Historical': 'fa-chess-rook',
            'Nature': 'fa-tree',
            'Desert': 'fa-sun',
            'Entertainment': 'fa-star'
        };

        function renderTrips(trips) {
            // Clear old countdown intervals
            Object.values(countdownTimers).forEach(clearInterval);
            countdownTimers = {};

            if (countEl) {
                countEl.textContent = trips.length;
                var parentEl = countEl.closest('.trips-meta__count');
                if (parentEl) {
                    parentEl.innerHTML = TR.showing + ' <strong id="trips-count-num">' + trips.length + '</strong> ' + (trips.length !== 1 ? TR.trips : TR.trip);
                    countEl = document.getElementById('trips-count-num');
                }
            }

            if (!trips.length) {
                grid.innerHTML = '<div class="trips-empty"><i class="fas fa-map-marked-alt"></i><h3>' + esc(TR.emptyTitle) + '</h3><p>' + esc(TR.emptyHint) + '</p></div>';
                return;
            }

            var html = '';
            trips.forEach(function (trip) {
                var status = trip.status;
                var statusLabels = { upcoming: TR.upcoming, active: TR.active, finished: TR.finished };
                var statusIcons = { upcoming: 'fa-clock', active: 'fa-circle', finished: 'fa-check' };
                var pct = trip.max_participants > 0
                    ? Math.min(100, Math.round(trip.current_participants / trip.max_participants * 100))
                    : 0;

                var imgHtml = trip.image_url
                    ? '<img src="' + esc(trip.image_url) + '" alt="' + esc(trip.title) + '" loading="lazy">'
                    : '<div class="trip-card__img-placeholder"><i class="fas ' + (catIcons[trip.category] || 'fa-route') + '"></i></div>';

                var countdown = trip.countdown_seconds || 0;
                var cdLabel = trip.countdown_label || '';
                var cdText = formatCountdown(countdown);
                var cdFinished = (status === 'finished') ? ' finished' : '';
                var cdIcon = (status === 'finished') ? 'fa-flag-checkered' : 'fa-hourglass-half';

                var guideRow = trip.guide_name
                    ? '<div class="trip-card__meta-row"><i class="fas fa-user-tie"></i><span>' + esc(TR.guide) + ': ' + esc(trip.guide_name) + '</span></div>'
                    : '';

                html += '<a href="' + BASE_URL + '/trip-details.php?id=' + parseInt(trip.id) + '" class="trip-card">'
                    + '<div class="trip-card__img-wrap">'
                    + imgHtml
                    + '<div class="trip-card__badges">'
                    + '<span class="trip-badge trip-badge--' + status + '"><i class="fas ' + statusIcons[status] + '"></i> ' + statusLabels[status] + '</span>'
                    + '<span class="trip-badge trip-badge--category">' + esc(trip.category) + '</span>'
                    + '</div>'
                    + '</div>'
                    + '<div class="trip-card__body">'
                    + '<h2 class="trip-card__title">' + esc(trip.title) + '</h2>'
                    + '<div class="trip-card__meta">'
                    + '<div class="trip-card__meta-row"><i class="fas fa-map-marker-alt"></i><span>📍 ' + esc(trip.location) + '</span></div>'
                    + guideRow
                    + '<div class="trip-card__meta-row"><i class="fas fa-tag"></i><span class="price" data-price="' + trip.price + '">' + parseFloat(trip.price).toFixed(2) + ' SAR</span></div>'
                    + '</div>'
                    + '<div class="trip-card__participants">'
                    + '<div class="participants-bar"><div class="participants-bar__fill" style="width:' + pct + '%;"></div></div>'
                    + '<span class="participants-label">👥 ' + trip.current_participants + ' / ' + trip.max_participants + ' ' + esc(TR.participants) + '</span>'
                    + '</div>'
                    + '<div class="trip-card__countdown' + cdFinished + '" id="cd-' + trip.id + '" data-countdown="' + countdown + '" data-status="' + status + '" data-label="' + cdLabel + '">'
                    + '<i class="fas ' + cdIcon + '"></i>'
                    + '<span class="countdown-text">' + (status !== 'finished' ? cdLabel + ': ' : '') + cdText + '</span>'
                    + '</div>'
                    + '</div>'
                    + '<div class="trip-card__footer">'
                    + '<span class="trip-card__btn"><i class="fas fa-arrow-right"></i> ' + esc(TR.viewTrip) + '</span>'
                    + '</div>'
                    + '</a>';
            });

            grid.innerHTML = html;

            // Start live countdowns
            trips.forEach(function (trip) {
                if (trip.countdown_seconds > 0) {
                    startCountdown(trip.id, parseInt(trip.countdown_seconds), trip.countdown_label, trip.status);
                }
            });

            // Re-run currency conversion if available
            if (typeof updatePrices === 'function') updatePrices();
        }

        // ---- Live countdown per card ----
        function startCountdown(tripId, seconds, label, status) {
            var el = document.getElementById('cd-' + tripId);
            if (!el) return;
            var textEl = el.querySelector('.countdown-text');
            var remaining = seconds - Math.floor((Date.now() / 1000) % 1);

            countdownTimers[tripId] = setInterval(function () {
                remaining--;
                if (remaining <= 0) {
                    clearInterval(countdownTimers[tripId]);
                    if (textEl) textEl.textContent = TR.now;
                    return;
                }
                if (textEl) {
                    textEl.textContent = (status !== 'finished' ? label + ': ' : '') + formatCountdown(remaining);
                }
            }, 1000);
        }

        // ---- Also start countdowns on initial SSR cards ----
        document.querySelectorAll('.trip-card__countdown[data-countdown]').forEach(function (el) {
            var sec = parseInt(el.dataset.countdown, 10) || 0;
            var status = el.dataset.status || '';
            var label = el.dataset.label || '';
            var tripId = el.id ? el.id.replace('cd-', '') : null;
            if (sec > 0 && tripId) startCountdown(tripId, sec, label, status);
        });

        function formatCountdown(sec) {
            if (sec <= 0) return TR.now;
            var d = Math.floor(sec / 86400);
            var h = Math.floor((sec % 86400) / 3600);
            var m = Math.floor((sec % 3600) / 60);
            if (d > 0) return d + ' ' + (d !== 1 ? TR.days : TR.day) + (h > 0 ? ', ' + h + 'h' : '');
            if (h > 0) return h + ' ' + (h !== 1 ? TR.hours : TR.hour) + (m > 0 ? ', ' + m + TR.min : '');
            return m + ' ' + TR.min;
        }

        function esc(str) {
            var d = document.createElement('div');
            d.appendChild(document.createTextNode(str || ''));
            return d.innerHTML;
        }

    }());
</script>

<!-- ==================== Recommendation Carousel JS ==================== -->
<script>
    (function () {
        'use strict';

        var track = document.getElementById('recTrack');
        var arrowLeft = document.getElementById('recArrowLeft');
        var arrowRight = document.getElementById('recArrowRight');

        if (!track) return; // section not rendered (non-tourist / guest)

        var CARD_WIDTH = 280 + 22; // card flex-basis + gap

        function scrollBy(delta) {
            track.scrollBy({ left: delta, behavior: 'smooth' });
        }

        if (arrowLeft) arrowLeft.addEventListener('click', function () { scrollBy(-CARD_WIDTH); });
        if (arrowRight) arrowRight.addEventListener('click', function () { scrollBy(CARD_WIDTH); });

        // Show / hide arrows based on scroll position
        function updateArrows() {
            if (!arrowLeft || !arrowRight) return;
            arrowLeft.style.opacity = track.scrollLeft > 10 ? '1' : '0.3';
            arrowRight.style.opacity = (track.scrollLeft + track.clientWidth + 10 < track.scrollWidth) ? '1' : '0.3';
        }
        track.addEventListener('scroll', updateArrows, { passive: true });
        updateArrows(); // initial state
    }());
</script>