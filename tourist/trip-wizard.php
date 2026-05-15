<?php
// ============================================================
// Tourist Trip Wizard — Smart Tourism KSA
// 5-Step: Season → Cities → City Details → Trips → Summary
// Saves selected places into tripplan table.
// ============================================================
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/translations.php';
requireRole('tourist');

$touristID = (int) getUserId();
$base = baseUrl();

// ── AJAX: Save selected places to tripplan ─────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && !empty($_SERVER['HTTP_X_REQUESTED_WITH'])) {
  header('Content-Type: application/json; charset=utf-8');
  if (!verifyCSRF()) {
    echo json_encode(['status' => 'error', 'message' => 'Invalid CSRF token.']);
    exit;
  }
  $action = $_POST['action'] ?? '';

  if ($action === 'save_plan') {
    try {
      $cityId = isset($_POST['city_id']) ? (int) $_POST['city_id'] : 0;
      $seasonId = isset($_POST['season_id']) ? (int) $_POST['season_id'] : 0;
      $placeIds = array_map('intval', (array) json_decode($_POST['place_ids'] ?? '[]', true));
      $actIds = array_map('intval', (array) json_decode($_POST['act_ids'] ?? '[]', true));

      if (!$cityId) {
        echo json_encode(['status' => 'error', 'message' => 'No city selected.']);
        exit;
      }

      // Resolve city name safely
      $cityNameStmt = $pdo->prepare("SELECT name FROM cities WHERE id = ? LIMIT 1");
      $cityNameStmt->execute([$cityId]);
      $cityName = $cityNameStmt->fetchColumn() ?: 'Unknown City';

      // Create privatetrip record
      $pdo->prepare("
                INSERT INTO privatetrip (touristID, startDate, endDate, Destination, status, created_at)
                VALUES (?, CURDATE(), DATE_ADD(CURDATE(), INTERVAL 3 DAY), ?, 'wait', NOW())
            ")->execute([$touristID, $cityName]);
      $tripId = (int) $pdo->lastInsertId();

      // Build JSON snapshots
      $placesJson = json_encode($placeIds);
      $actsJson = json_encode($actIds);

      // Determine tripplan columns that exist (migration may not have run)
      $hasCols = false;
      try {
        $pdo->query("SELECT selected_places FROM tripplan LIMIT 0");
        $hasCols = true;
      } catch (Throwable $e) {
        $hasCols = false;
      }

      if (!empty($placeIds)) {
        $order = 1;
        foreach ($placeIds as $pid) {
          if ($hasCols) {
            $pdo->prepare("
                            INSERT INTO tripplan
                                (tripID, activityID, activityType, day_number, sort_order,
                                 selected_places, selected_activities, user_id, city_id, created_at)
                            VALUES (?,?,'place',1,?,?,?,?,?,NOW())
                        ")->execute([$tripId, $pid, $order, $placesJson, $actsJson, $touristID, $cityId]);
          } else {
            $pdo->prepare("
                            INSERT INTO tripplan (tripID, activityID, activityType)
                            VALUES (?,?,'place')
                        ")->execute([$tripId, $pid]);
          }
          $order++;
        }
      } else {
        // No places — single summary row
        if ($hasCols) {
          $pdo->prepare("
                        INSERT INTO tripplan
                            (tripID, activityID, activityType, day_number, sort_order,
                             selected_places, selected_activities, user_id, city_id, created_at)
                        VALUES (?,NULL,'wizard',1,1,?,?,?,?,NOW())
                    ")->execute([$tripId, $placesJson, $actsJson, $touristID, $cityId]);
        } else {
          $pdo->prepare("
                        INSERT INTO tripplan (tripID, activityID, activityType)
                        VALUES (?,NULL,'wizard')
                    ")->execute([$tripId]);
        }
      }

      echo json_encode(['status' => 'ok', 'trip_id' => $tripId, 'message' => 'Trip plan saved!']);
    } catch (Throwable $e) {
      error_log('[TripWizard] save_plan error: ' . $e->getMessage());
      echo json_encode(['status' => 'error', 'message' => 'Could not save your plan. Please try again.']);
    }
    exit;
  }

  echo json_encode(['status' => 'error', 'message' => 'Unknown action.']);
  exit;
}

// ── Load seasons for Step 1 ──
$seasons = [];
$dbSetupNeeded = false;
$dbSetupMessage = '';
$wzLang = $GLOBALS['currentLang'] ?? 'en';

try {
  if (pdo_has_column($pdo, 'seasons', 'name_en')) {
    $sName = $wzLang === 'ar' ? 'name_ar' : 'name_en';
    $sDesc = $wzLang === 'ar' ? 'description_ar' : 'description_en';
    $seasons = $pdo->query("SELECT id, {$sName} AS name, {$sDesc} AS description, icon FROM seasons ORDER BY id")->fetchAll();
  } else {
    $seasons = $pdo->query('SELECT id, name, description, icon FROM seasons ORDER BY id')->fetchAll();
  }
} catch (Throwable $e) {
  error_log('[TripWizard] seasons load error: ' . $e->getMessage());
  $seasons = [
    ['id' => 1, 'name' => t('season_winter'),  'description' => '', 'icon' => '❄️'],
    ['id' => 2, 'name' => t('season_summer'),  'description' => '', 'icon' => '☀️'],
    ['id' => 3, 'name' => t('season_spring'),  'description' => '', 'icon' => '🌸'],
    ['id' => 4, 'name' => t('season_special'), 'description' => '', 'icon' => '🎉'],
  ];
}

$pageTitle = t('wz_title');
require_once __DIR__ . '/../includes/header.php';
$csrf = generateCSRF();
?>
<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
<style>
  :root {
    --wz-green: #1a5c2e;
    --wz-green-lt: #2e7d4f;
    --wz-gold: #d4a039;
    --wz-bg: #f8faf8;
    --wz-card: #fff;
    --wz-border: #e2e8f0;
    --wz-muted: #64748b;
    --wz-dark: #1e293b;
    --wz-radius: 18px;
    --wz-shadow: 0 4px 24px rgba(0, 0, 0, .08);
    --wz-transition: all .25s ease
  }

  .wz-shell {
    background: linear-gradient(135deg, #0d3b1f 0%, #1a5c2e 55%, #2d7a4a 100%);
    position: relative;
    overflow: hidden;
    padding-bottom: clamp(40px, 6vw, 64px)
  }

  .wz-shell::before {
    content: '';
    position: absolute;
    inset: 0;
    background: url('https://images.unsplash.com/photo-1578662996442-48f60103fc96?w=1400&q=60') center/cover no-repeat;
    opacity: .15;
    pointer-events: none
  }

  .wz-hero {
    background: transparent;
    padding: 0 20px 8px;
    text-align: center;
    position: relative;
    z-index: 1
  }

  .wz-hero__content {
    position: relative;
    z-index: 1;
    max-width: 720px;
    margin: 0 auto;
    padding: clamp(32px, 4.5vw, 52px) 8px clamp(14px, 2.5vw, 22px)
  }

  .wz-hero__badge {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    background: rgba(255, 255, 255, .12);
    border: 1px solid rgba(255, 255, 255, .22);
    border-radius: 50px;
    padding: 6px 18px;
    color: rgba(255, 255, 255, .9);
    font-size: .78rem;
    font-weight: 700;
    letter-spacing: .06em;
    text-transform: uppercase;
    margin-bottom: 12px
  }

  .wz-hero h1 {
    font-family: var(--font-display, 'Playfair Display', serif);
    font-size: clamp(2rem, 5vw, 3.1rem);
    color: #fff;
    margin: 0 0 10px;
    line-height: 1.2;
    font-weight: 800
  }

  .wz-hero p {
    color: rgba(255, 255, 255, .88);
    font-size: clamp(1rem, 2.2vw, 1.12rem);
    margin: 0 auto;
    max-width: 540px;
    line-height: 1.5
  }

  @media (max-width: 768px) {
    .wz-hero__content {
      padding-top: clamp(26px, 6vw, 40px);
      padding-bottom: 10px
    }

    .wz-surface {
      padding: 22px 16px 28px
    }
  }

  @media (max-width: 480px) {
    .wz-hero__badge {
      margin-bottom: 10px;
      padding: 5px 14px;
      font-size: .72rem
    }

    .wz-hero h1 {
      margin-bottom: 8px
    }
  }

  [dir="rtl"] .wz-hero,
  [dir="rtl"] .wz-hero__content {
    text-align: center
  }

  .wz-container {
    max-width: 1080px;
    margin: 0 auto;
    padding: 0 20px;
    position: relative;
    z-index: 2
  }

  .wz-surface {
    background: var(--wz-card);
    border-radius: var(--wz-radius);
    box-shadow: var(--wz-shadow);
    border: 1px solid rgba(255, 255, 255, .35);
    padding: clamp(24px, 3.5vw, 36px) clamp(20px, 3vw, 32px) clamp(28px, 4vw, 40px);
    margin-top: clamp(8px, 1.5vw, 16px)
  }

  #wizardSection.wz-surface {
    background: transparent;
    border: none;
    box-shadow: none;
    padding: clamp(8px, 1.5vw, 12px) 0 0
  }

  .wz-section-intro {
    text-align: center;
    margin-bottom: 24px
  }

  .wz-section-intro__eyebrow {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    background: #fff;
    border: 1px solid var(--wz-border);
    border-radius: 50px;
    padding: 6px 20px;
    font-size: .8rem;
    font-weight: 700;
    color: var(--wz-green-lt);
    box-shadow: var(--wz-shadow);
    margin-bottom: 12px
  }

  .wz-section-intro h2 {
    font-size: clamp(1.35rem, 3.5vw, 1.7rem);
    font-weight: 800;
    color: var(--wz-dark);
    margin: 0 0 8px
  }

  .wz-section-intro p {
    color: var(--wz-muted);
    font-size: .95rem;
    margin: 0 auto;
    max-width: 640px;
    line-height: 1.55
  }

  .wz-panel-intro {
    margin-bottom: 20px
  }

  .wz-panel-intro h2 {
    font-size: clamp(1.25rem, 3vw, 1.5rem);
    font-weight: 800;
    color: var(--wz-dark);
    margin: 0 0 6px
  }

  .wz-panel-intro p {
    color: var(--wz-muted);
    margin: 0;
    font-size: .9rem;
    line-height: 1.55
  }

  .wz-progress {
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 0;
    margin-bottom: 32px;
    background: var(--wz-card);
    border-radius: 60px;
    padding: 8px 16px;
    box-shadow: var(--wz-shadow)
  }

  .wz-step-indicator {
    display: flex;
    align-items: center;
    gap: 0
  }

  .wz-step-dot {
    width: 34px;
    height: 34px;
    border-radius: 50%;
    border: 2px solid var(--wz-border);
    background: #f8fafc;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: .78rem;
    font-weight: 700;
    color: var(--wz-muted);
    transition: var(--wz-transition);
    flex-shrink: 0
  }

  .wz-step-dot.active {
    background: var(--wz-green-lt);
    border-color: var(--wz-green-lt);
    color: #fff;
    box-shadow: 0 0 0 4px rgba(46, 125, 79, .15)
  }

  .wz-step-dot.done {
    background: var(--wz-green);
    border-color: var(--wz-green);
    color: #fff
  }

  .wz-step-label {
    font-size: .72rem;
    font-weight: 600;
    color: var(--wz-muted);
    padding: 0 10px;
    white-space: nowrap
  }

  .wz-step-label.active {
    color: var(--wz-green-lt)
  }

  .wz-step-line {
    width: 32px;
    height: 2px;
    background: var(--wz-border);
    transition: background .3s
  }

  .wz-step-line.done {
    background: var(--wz-green)
  }

  .wz-panel {
    background: var(--wz-card);
    border-radius: var(--wz-radius);
    box-shadow: var(--wz-shadow);
    border: 1px solid var(--wz-border);
    overflow: hidden;
    display: none
  }

  .wz-panel.active {
    display: block;
    animation: wzFadeIn .35s ease
  }

  @keyframes wzFadeIn {
    from {
      opacity: 0;
      transform: translateY(12px)
    }

    to {
      opacity: 1;
      transform: translateY(0)
    }
  }

  .wz-panel-header {
    padding: 28px 32px 20px;
    border-bottom: 1px solid var(--wz-border)
  }

  .wz-panel-header h2 {
    margin: 0 0 6px;
    font-size: 1.4rem;
    color: var(--wz-dark)
  }

  .wz-panel-header p {
    margin: 0;
    color: var(--wz-muted);
    font-size: .9rem
  }

  .wz-panel-body {
    padding: 28px 32px
  }

  /* Season cards */
  .season-grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(200px, 1fr));
    gap: 18px
  }

  .season-card {
    border: 2px solid var(--wz-border);
    border-radius: 16px;
    padding: 28px 20px;
    text-align: center;
    cursor: pointer;
    transition: var(--wz-transition);
    background: #fff
  }

  .season-card:hover,
  .season-card.selected {
    border-color: var(--wz-green-lt);
    background: linear-gradient(135deg, #f0faf4, #e8f5ee);
    transform: translateY(-4px);
    box-shadow: 0 8px 28px rgba(26, 92, 46, .12)
  }

  .season-icon {
    font-size: 2.8rem;
    display: block;
    margin-bottom: 12px
  }

  .season-name {
    font-weight: 700;
    font-size: 1.05rem;
    color: var(--wz-dark);
    margin-bottom: 6px
  }

  .season-desc {
    font-size: .82rem;
    color: var(--wz-muted);
    line-height: 1.5
  }

  /* City cards */
  .city-grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(220px, 1fr));
    gap: 18px
  }

  .city-card {
    border-radius: 16px;
    overflow: hidden;
    cursor: pointer;
    border: 2px solid transparent;
    transition: var(--wz-transition);
    box-shadow: var(--wz-shadow)
  }

  .city-card:hover,
  .city-card.selected {
    border-color: var(--wz-green-lt);
    transform: translateY(-4px);
    box-shadow: 0 12px 36px rgba(26, 92, 46, .15)
  }

  .city-card__img {
    height: 140px;
    object-fit: cover;
    width: 100%;
    display: block
  }

  .city-card__body {
    padding: 14px 16px;
    background: #fff
  }

  .city-card__name {
    font-weight: 700;
    font-size: .98rem;
    color: var(--wz-dark);
    margin-bottom: 4px
  }

  .city-card__region {
    font-size: .75rem;
    color: var(--wz-muted)
  }

  .city-card__counts {
    display: flex;
    gap: 12px;
    margin-top: 8px;
    font-size: .74rem;
    color: var(--wz-green-lt);
    font-weight: 600
  }

  /* Details tabs */
  .wz-tabs {
    display: flex;
    gap: 8px;
    flex-wrap: wrap;
    margin-bottom: 22px
  }

  .wz-tab {
    padding: 8px 18px;
    border-radius: 30px;
    border: 1.5px solid var(--wz-border);
    background: #fff;
    font-size: .83rem;
    font-weight: 600;
    color: var(--wz-muted);
    cursor: pointer;
    transition: var(--wz-transition)
  }

  .wz-tab.active {
    background: var(--wz-green-lt);
    color: #fff;
    border-color: var(--wz-green-lt)
  }

  .wz-tab-pane {
    display: none
  }

  .wz-tab-pane.active {
    display: block;
    animation: wzFadeIn .25s ease
  }

  /* Place/activity picker */
  .pick-grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(180px, 1fr));
    gap: 14px
  }

  .pick-card {
    border: 2px solid var(--wz-border);
    border-radius: 14px;
    overflow: hidden;
    cursor: pointer;
    transition: var(--wz-transition);
    background: #fff
  }

  .pick-card:hover {
    border-color: #a7d7bc
  }

  .pick-card.selected {
    border-color: var(--wz-green-lt);
    box-shadow: 0 0 0 3px rgba(46, 125, 79, .12)
  }

  .pick-card__img {
    height: 100px;
    object-fit: cover;
    width: 100%;
    display: block;
    background: linear-gradient(135deg, #c7e5d3, #e8ede3)
  }

  .pick-card__body {
    padding: 10px 12px
  }

  .pick-card__name {
    font-weight: 600;
    font-size: .85rem;
    color: var(--wz-dark);
    margin-bottom: 4px
  }

  .pick-card__meta {
    font-size: .75rem;
    color: var(--wz-muted)
  }

  .pick-card__check {
    display: none;
    position: absolute;
    top: 8px;
    right: 8px;
    background: var(--wz-green-lt);
    color: #fff;
    width: 24px;
    height: 24px;
    border-radius: 50%;
    align-items: center;
    justify-content: center;
    font-size: .7rem
  }

  .pick-card.selected .pick-card__check {
    display: flex
  }

  .pick-card-wrap {
    position: relative
  }

  /* Hotels & restaurants — explore cards */
  .wz-explore-section__title {
    font-size: 1.05rem;
    font-weight: 800;
    color: var(--wz-dark);
    margin: 0 0 16px;
    display: flex;
    align-items: center;
    gap: 10px
  }

  .wz-explore-section__title i {
    color: var(--wz-green-lt);
    font-size: 1rem
  }

  .hr-grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(260px, 1fr));
    gap: 20px
  }

  .hr-card {
    background: #fff;
    border-radius: 16px;
    overflow: hidden;
    border: 1px solid var(--wz-border);
    box-shadow: var(--wz-shadow);
    transition: var(--wz-transition);
    display: flex;
    flex-direction: column
  }

  .hr-card:hover {
    transform: translateY(-4px);
    box-shadow: 0 12px 32px rgba(26, 92, 46, .12);
    border-color: rgba(46, 125, 79, .35)
  }

  .hr-card__img-wrap {
    position: relative;
    height: 160px;
    overflow: hidden;
    background: #e2e8f0
  }

  .hr-card__img {
    width: 100%;
    height: 100%;
    object-fit: cover;
    display: block;
    transition: transform .35s ease
  }

  .hr-card:hover .hr-card__img {
    transform: scale(1.04)
  }

  .hr-card__body {
    padding: 16px 18px 18px;
    flex: 1;
    display: flex;
    flex-direction: column;
    gap: 6px
  }

  .hr-card__name {
    font-size: 1rem;
    font-weight: 800;
    color: var(--wz-dark);
    line-height: 1.3;
    margin: 0
  }

  .hr-card__rating {
    font-size: .82rem;
    color: var(--wz-gold);
    font-weight: 600
  }

  .hr-card__stars {
    letter-spacing: 1px
  }

  .hr-card__meta {
    font-size: .78rem;
    color: var(--wz-muted);
    line-height: 1.45;
    display: flex;
    align-items: flex-start;
    gap: 6px
  }

  .hr-card__meta i {
    margin-top: 2px;
    flex-shrink: 0
  }

  .hr-card__cuisine {
    font-size: .8rem;
    color: #475569
  }

  .hr-card__price {
    font-size: .8rem;
    font-weight: 700;
    color: var(--wz-green-lt);
    margin-top: auto;
    padding-top: 4px
  }

  .hr-grid-empty {
    grid-column: 1 / -1
  }

  @media (max-width: 640px) {
    .hr-grid {
      grid-template-columns: 1fr
    }
  }

  /* Activity pill */
  .act-grid {
    display: flex;
    flex-wrap: wrap;
    gap: 12px
  }

  .act-pill {
    display: flex;
    align-items: center;
    gap: 8px;
    padding: 10px 18px;
    border-radius: 30px;
    border: 2px solid var(--wz-border);
    background: #fff;
    cursor: pointer;
    font-size: .88rem;
    font-weight: 600;
    color: var(--wz-dark);
    transition: var(--wz-transition)
  }

  .act-pill:hover {
    border-color: #a7d7bc
  }

  .act-pill.selected {
    border-color: var(--wz-green-lt);
    background: linear-gradient(135deg, #f0faf4, #e8f5ee);
    color: var(--wz-green)
  }

  /* Airport card */
  .airport-card {
    background: linear-gradient(135deg, #f0faf4, #e8f5ee);
    border-radius: 14px;
    padding: 20px 24px;
    border: 1px solid #c7e5d3;
    display: flex;
    align-items: center;
    gap: 16px
  }

  .airport-icon {
    font-size: 2.4rem
  }

  .airport-name {
    font-weight: 700;
    font-size: 1.05rem;
    color: var(--wz-dark)
  }

  .airport-iata {
    display: inline-block;
    background: var(--wz-green);
    color: #fff;
    font-size: .72rem;
    font-weight: 800;
    padding: 3px 10px;
    border-radius: 20px;
    margin-top: 4px
  }

  /* Summary */
  .wz-summary-grid {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 18px
  }

  @media(max-width:640px) {
    .wz-summary-grid {
      grid-template-columns: 1fr
    }
  }

  .summary-box {
    background: #f8fafc;
    border-radius: 14px;
    padding: 18px 20px;
    border: 1px solid var(--wz-border)
  }

  .summary-box h4 {
    margin: 0 0 12px;
    font-size: .88rem;
    text-transform: uppercase;
    letter-spacing: .06em;
    color: var(--wz-muted)
  }

  .summary-chip {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    background: #fff;
    border: 1px solid var(--wz-border);
    border-radius: 20px;
    padding: 5px 12px;
    font-size: .8rem;
    margin: 4px;
    color: var(--wz-dark)
  }

  /* Buttons */
  .wz-footer {
    padding: 20px 32px;
    border-top: 1px solid var(--wz-border);
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 12px
  }

  .wz-btn {
    padding: 12px 28px;
    border-radius: 30px;
    font-weight: 700;
    font-size: .9rem;
    cursor: pointer;
    border: none;
    transition: var(--wz-transition);
    display: inline-flex;
    align-items: center;
    gap: 8px
  }

  .wz-btn-primary {
    background: linear-gradient(135deg, #1a5c2e, #2e7d4f);
    color: #fff;
    box-shadow: 0 4px 16px rgba(26, 92, 46, .25)
  }

  .wz-btn-primary:hover {
    transform: translateY(-2px);
    box-shadow: 0 8px 24px rgba(26, 92, 46, .3)
  }

  .wz-btn-primary:disabled {
    opacity: .5;
    cursor: not-allowed;
    transform: none
  }

  .wz-btn-secondary {
    background: #f1f5f9;
    color: var(--wz-dark);
    border: 1.5px solid var(--wz-border)
  }

  .wz-btn-secondary:hover {
    background: var(--wz-border)
  }

  /* Loading / Empty */
  .wz-loading {
    text-align: center;
    padding: 48px 20px;
    color: var(--wz-muted)
  }

  .wz-spinner {
    width: 40px;
    height: 40px;
    border: 3px solid #e2e8f0;
    border-top-color: var(--wz-green-lt);
    border-radius: 50%;
    animation: spin .7s linear infinite;
    margin: 0 auto 16px
  }

  @keyframes spin {
    to {
      transform: rotate(360deg)
    }
  }

  .wz-empty {
    text-align: center;
    padding: 48px 20px;
    color: var(--wz-muted);
    border: 2px dashed var(--wz-border);
    border-radius: 16px
  }

  .wz-empty i {
    font-size: 2.6rem;
    opacity: .3;
    display: block;
    margin-bottom: 12px
  }

  @media(max-width:768px) {

    .wz-panel-header,
    .wz-panel-body,
    .wz-footer {
      padding-left: 18px;
      padding-right: 18px
    }

    .wz-progress {
      overflow-x: auto;
      justify-content: flex-start
    }

    .wz-step-label {
      display: none
    }
  }

  /* ── Gateway Screen ─────────────────────────────────────── */
  .wz-gateway {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
    gap: 24px;
    margin-bottom: 0
  }

  .gw-card {
    background: #fff;
    border-radius: 24px;
    padding: 40px 32px;
    text-align: center;
    cursor: pointer;
    border: 2px solid var(--wz-border);
    transition: var(--wz-transition);
    box-shadow: var(--wz-shadow);
    position: relative;
    overflow: hidden
  }

  .gw-card::before {
    content: '';
    position: absolute;
    inset: 0;
    opacity: 0;
    transition: .3s;
    border-radius: 22px
  }

  .gw-card:nth-child(1)::before {
    background: linear-gradient(135deg, #f0fdf4, #dcfce7)
  }

  .gw-card:nth-child(2)::before {
    background: linear-gradient(135deg, #fef3c7, #fde68a)
  }

  .gw-card:nth-child(3)::before {
    background: linear-gradient(135deg, #eff6ff, #dbeafe)
  }

  .gw-card:hover::before {
    opacity: 1
  }

  .gw-card:hover {
    border-color: var(--wz-green-lt);
    transform: translateY(-6px);
    box-shadow: 0 16px 48px rgba(26, 92, 46, .15)
  }

  .gw-card * {
    position: relative;
    z-index: 1
  }

  .gw-icon {
    width: 72px;
    height: 72px;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 2rem;
    margin: 0 auto 20px
  }

  .gw-card:nth-child(1) .gw-icon {
    background: linear-gradient(135deg, #1a5c2e, #2e7d4f);
    color: #fff
  }

  .gw-card:nth-child(2) .gw-icon {
    background: linear-gradient(135deg, #d97706, #f59e0b);
    color: #fff
  }

  .gw-card:nth-child(3) .gw-icon {
    background: linear-gradient(135deg, #1d4ed8, #3b82f6);
    color: #fff
  }

  .gw-title {
    font-size: 1.3rem;
    font-weight: 800;
    color: var(--wz-dark);
    margin-bottom: 10px
  }

  .gw-desc {
    font-size: .88rem;
    color: var(--wz-muted);
    line-height: 1.6;
    margin-bottom: 20px
  }

  .gw-examples {
    display: flex;
    flex-wrap: wrap;
    gap: 6px;
    justify-content: center
  }

  .gw-pill {
    background: #f1f5f9;
    border-radius: 20px;
    padding: 4px 12px;
    font-size: .74rem;
    color: var(--wz-muted);
    font-weight: 600
  }

  .gw-btn {
    margin-top: 20px;
    padding: 12px 28px;
    border-radius: 30px;
    font-weight: 700;
    font-size: .9rem;
    border: none;
    cursor: pointer;
    transition: var(--wz-transition);
    display: inline-flex;
    align-items: center;
    gap: 8px;
    color: #fff
  }

  .gw-card:nth-child(1) .gw-btn {
    background: linear-gradient(135deg, #1a5c2e, #2e7d4f);
    box-shadow: 0 4px 16px rgba(26, 92, 46, .3)
  }

  .gw-card:nth-child(2) .gw-btn {
    background: linear-gradient(135deg, #d97706, #f59e0b);
    box-shadow: 0 4px 16px rgba(217, 119, 6, .3)
  }

  .gw-card:nth-child(3) .gw-btn {
    background: linear-gradient(135deg, #1d4ed8, #3b82f6);
    box-shadow: 0 4px 16px rgba(29, 78, 216, .3)
  }

  .gw-btn:hover {
    transform: translateY(-2px)
  }

  /* ── Events Panel ───────────────────────────────────────── */
  #eventsPanel {
    display: none;
    animation: wzFadeIn .35s ease
  }

  .ev-filters {
    display: flex;
    gap: 8px;
    flex-wrap: wrap;
    margin-bottom: 24px
  }

  .ev-filter {
    padding: 8px 18px;
    border-radius: 30px;
    border: 1.5px solid var(--wz-border);
    background: #fff;
    font-size: .83rem;
    font-weight: 600;
    color: var(--wz-muted);
    cursor: pointer;
    transition: var(--wz-transition)
  }

  .ev-filter.active {
    background: var(--wz-green-lt);
    color: #fff;
    border-color: var(--wz-green-lt)
  }

  .ev-grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
    gap: 20px
  }

  .ev-card {
    background: #fff;
    border-radius: 20px;
    overflow: hidden;
    box-shadow: var(--wz-shadow);
    border: 1px solid var(--wz-border);
    transition: var(--wz-transition)
  }

  .ev-card:hover {
    transform: translateY(-4px);
    box-shadow: 0 16px 40px rgba(0, 0, 0, .12)
  }

  .ev-card__img {
    height: 180px;
    object-fit: cover;
    width: 100%;
    display: block
  }

  .ev-card__body {
    padding: 18px
  }

  .ev-card__season {
    display: inline-flex;
    align-items: center;
    gap: 5px;
    background: #f0fdf4;
    color: var(--wz-green);
    border-radius: 20px;
    padding: 3px 10px;
    font-size: .72rem;
    font-weight: 700;
    margin-bottom: 10px
  }

  .ev-card__title {
    font-weight: 800;
    font-size: 1rem;
    color: var(--wz-dark);
    margin-bottom: 6px
  }

  .ev-card__loc {
    font-size: .8rem;
    color: var(--wz-muted);
    margin-bottom: 8px;
    display: flex;
    align-items: center;
    gap: 5px
  }

  .ev-card__desc {
    font-size: .82rem;
    color: #475569;
    line-height: 1.55;
    margin-bottom: 12px;
    display: -webkit-box;
    -webkit-line-clamp: 2;
    -webkit-box-orient: vertical;
    overflow: hidden
  }

  .ev-card__meta {
    display: flex;
    justify-content: space-between;
    align-items: center;
    border-top: 1px solid var(--wz-border);
    padding-top: 12px
  }

  .ev-card__price {
    font-weight: 700;
    color: var(--wz-green);
    font-size: .9rem
  }

  .ev-card__cta {
    padding: 8px 16px;
    background: linear-gradient(135deg, #1a5c2e, #2e7d4f);
    color: #fff;
    border-radius: 20px;
    font-size: .78rem;
    font-weight: 700;
    border: none;
    cursor: pointer;
    transition: var(--wz-transition)
  }

  .ev-card__cta:hover {
    transform: translateY(-1px);
    box-shadow: 0 4px 12px rgba(26, 92, 46, .25)
  }

  /* ── Search Panel ───────────────────────────────────────── */
  #searchPanel {
    display: none;
    animation: wzFadeIn .35s ease
  }

  .srch-box {
    position: relative;
    margin-bottom: 28px
  }

  .srch-input {
    width: 100%;
    padding: 18px 56px 18px 56px;
    border-radius: 50px;
    border: 2px solid var(--wz-border);
    font-size: 1rem;
    background: #fff;
    box-shadow: 0 4px 20px rgba(0, 0, 0, .06);
    transition: var(--wz-transition);
    box-sizing: border-box
  }

  .srch-input:focus {
    outline: none;
    border-color: var(--wz-green-lt);
    box-shadow: 0 4px 20px rgba(46, 125, 79, .15)
  }

  .srch-icon {
    position: absolute;
    left: 20px;
    top: 50%;
    transform: translateY(-50%);
    color: var(--wz-muted);
    font-size: 1rem
  }

  .srch-clear {
    position: absolute;
    right: 20px;
    top: 50%;
    transform: translateY(-50%);
    color: var(--wz-muted);
    cursor: pointer;
    background: none;
    border: none;
    font-size: 1rem;
    display: none
  }

  .srch-hints {
    display: flex;
    flex-wrap: wrap;
    gap: 8px;
    margin-bottom: 24px
  }

  .srch-hint {
    padding: 7px 16px;
    border-radius: 20px;
    border: 1.5px solid var(--wz-border);
    background: #fff;
    font-size: .82rem;
    font-weight: 600;
    color: var(--wz-dark);
    cursor: pointer;
    transition: var(--wz-transition)
  }

  .srch-hint:hover {
    border-color: var(--wz-green-lt);
    color: var(--wz-green-lt)
  }

  #searchResults {
    min-height: 120px
  }

  .srch-city-banner {
    background: linear-gradient(135deg, #0d3b1f, #1a5c2e);
    border-radius: 20px;
    padding: 24px 28px;
    color: #fff;
    display: flex;
    align-items: center;
    gap: 20px;
    margin-bottom: 24px
  }

  .srch-city-img {
    width: 80px;
    height: 80px;
    border-radius: 12px;
    object-fit: cover;
    flex-shrink: 0
  }

  .srch-city-info h3 {
    margin: 0 0 4px;
    font-size: 1.3rem;
    font-weight: 800
  }

  .srch-city-info .region-tag {
    font-size: .78rem;
    opacity: .8;
    margin-bottom: 10px
  }

  .srch-city-info .badges {
    display: flex;
    flex-wrap: wrap;
    gap: 8px
  }

  .srch-badge {
    background: rgba(255, 255, 255, .15);
    border-radius: 20px;
    padding: 4px 12px;
    font-size: .75rem;
    font-weight: 600
  }

  .srch-sections {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 18px
  }

  @media(max-width:640px) {
    .srch-sections {
      grid-template-columns: 1fr
    }
  }

  .srch-section {
    background: #fff;
    border-radius: 16px;
    padding: 18px;
    border: 1px solid var(--wz-border)
  }

  .srch-section h4 {
    margin: 0 0 12px;
    font-size: .85rem;
    text-transform: uppercase;
    letter-spacing: .06em;
    color: var(--wz-muted)
  }

  .srch-place-chip {
    display: flex;
    align-items: center;
    gap: 8px;
    padding: 8px 10px;
    border-radius: 10px;
    font-size: .82rem;
    border-bottom: 1px solid #f1f5f9;
    color: var(--wz-dark)
  }

  .srch-place-chip:last-child {
    border-bottom: none
  }

  .srch-plan-btn {
    width: 100%;
    margin-top: 16px;
    padding: 12px;
    background: linear-gradient(135deg, #1a5c2e, #2e7d4f);
    color: #fff;
    border: none;
    border-radius: 12px;
    font-weight: 700;
    font-size: .9rem;
    cursor: pointer;
    transition: var(--wz-transition)
  }

  .srch-plan-btn:hover {
    transform: translateY(-2px);
    box-shadow: 0 6px 20px rgba(26, 92, 46, .25)
  }

  /* ── Back to Gateway button ─────────────────────────────── */
  .back-to-gw {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    font-size: .85rem;
    color: var(--wz-muted);
    cursor: pointer;
    background: none;
    border: none;
    padding: 0;
    margin-bottom: 20px;
    transition: color .2s
  }

  .back-to-gw:hover {
    color: var(--wz-green-lt)
  }
</style>
<div class="wz-shell">
<!-- Hero -->
<div class="wz-hero">
  <div class="wz-hero__content">
    <div class="wz-hero__badge">
      <i class="fas fa-magic"></i> <?php echo t('wz_hero_badge'); ?>
    </div>
    <h1><?php echo t('wz_hero_title'); ?></h1>
    <p><?php echo t('wz_hero_sub'); ?></p>
  </div>
</div>

<!-- DB Setup Warning Banner -->
<?php if ($dbSetupNeeded): ?>
  <div id="dbSetupBanner"
    style="background:#fef3c7;border-bottom:1px solid #fcd34d;padding:14px 24px;display:flex;align-items:center;gap:14px;flex-wrap:wrap">
    <i class="fas fa-exclamation-triangle" style="color:#d97706;font-size:1.2rem;flex-shrink:0"></i>
    <div style="flex:1;min-width:200px">
      <strong style="color:#92400e">Database Setup Needed</strong>
      <span style="color:#78350f;font-size:.88rem;margin-left:8px"><?= $dbSetupMessage ?></span>
    </div>
    <div style="display:flex;gap:10px;align-items:center">
      <a href="<?= $base ?>/database/run_migration_v3.php" target="_blank"
        style="background:#d97706;color:#fff;padding:7px 16px;border-radius:8px;text-decoration:none;font-size:.84rem;font-weight:700">
        <i class="fas fa-database"></i> Run Migration
      </a>
      <button onclick="document.getElementById('dbSetupBanner').remove()"
        style="background:none;border:none;color:#92400e;cursor:pointer;font-size:.82rem;padding:6px">
        Dismiss ✕
      </button>
    </div>
  </div>
<?php endif; ?>

<div class="wz-container">

  <!-- ══════════════════════════════════════════════════════ -->
  <!-- GATEWAY SCREEN — shown first, hidden once mode chosen  -->
  <!-- ══════════════════════════════════════════════════════ -->
  <div id="gatewayScreen" class="wz-surface">
    <div class="wz-section-intro">
      <div class="wz-section-intro__eyebrow">
        <i class="fas fa-route"></i> <?php echo t('wz_gateway_eyebrow'); ?>
      </div>
      <h2><?php echo t('wz_gateway_title'); ?></h2>
      <p><?php echo t('wz_gateway_sub'); ?></p>
    </div>
    <div class="wz-gateway">
      <!-- Card 1: By Season -->
      <div class="gw-card" onclick="openMode('season')">
        <div class="gw-icon"><i class="fas fa-cloud-sun"></i></div>
        <div class="gw-title"><?php echo t('wz_mode_season'); ?></div>
        <div class="gw-desc"><?php echo t('wz_mode_season_desc'); ?></div>
        <div class="gw-examples">
          <?php foreach ($seasons as $s): ?>
          <span class="gw-pill"><?php echo htmlspecialchars(trim(($s['icon'] ?? '') . ' ' . ($s['name'] ?? ''))); ?></span>
          <?php endforeach; ?>
        </div>
        <button class="gw-btn"><i class="fas fa-arrow-<?php echo isArabic() ? 'left' : 'right'; ?>"></i> <?php echo t('wz_mode_season_btn'); ?></button>
      </div>
      <!-- Card 2: Special Events -->
      <div class="gw-card" onclick="openMode('events')">
        <div class="gw-icon"><i class="fas fa-star"></i></div>
        <div class="gw-title"><?php echo t('wz_mode_events'); ?></div>
        <div class="gw-desc"><?php echo t('wz_mode_events_desc'); ?></div>
        <div class="gw-examples">
          <span class="gw-pill">🎪 Riyadh Season</span>
          <span class="gw-pill">🌊 Jeddah Season</span>
          <span class="gw-pill">🕌 Ramadan</span>
          <span class="gw-pill">🏎️ F1</span>
        </div>
        <button class="gw-btn"><i class="fas fa-calendar-star"></i> <?php echo t('wz_mode_events_btn'); ?></button>
      </div>
      <!-- Card 3: Direct Search -->
      <div class="gw-card" onclick="openMode('search')">
        <div class="gw-icon"><i class="fas fa-search"></i></div>
        <div class="gw-title"><?php echo t('wz_mode_search'); ?></div>
        <div class="gw-desc"><?php echo t('wz_mode_search_desc'); ?></div>
        <div class="gw-examples">
          <span class="gw-pill">🏜️ AlUla</span>
          <span class="gw-pill">🌊 Umluj</span>
          <span class="gw-pill">🏔️ Abha</span>
          <span class="gw-pill">🕌 Jeddah</span>
        </div>
        <button class="gw-btn"><i class="fas fa-map-marker-alt"></i> <?php echo t('wz_mode_search_btn'); ?></button>
      </div>
    </div>
  </div><!-- /#gatewayScreen -->

  <!-- ══════════════════════════════════════════════════════ -->
  <!-- EVENTS PANEL                                           -->
  <!-- ══════════════════════════════════════════════════════ -->
  <div id="eventsPanel" class="wz-surface">
    <button class="back-to-gw" onclick="backToGateway()">
      <i class="fas fa-arrow-<?php echo isArabic() ? 'right' : 'left'; ?>"></i> <?php echo t('wz_back_gateway'); ?>
    </button>
    <div class="wz-panel-intro">
      <h2><i class="fas fa-star" style="color:var(--wz-gold)"></i> <?php echo t('wz_events_panel_title'); ?></h2>
      <p><?php echo t('wz_events_panel_sub'); ?></p>
    </div>
    <div class="ev-filters" id="evFilters">
      <button class="ev-filter active" onclick="filterEvents('all',this)" data-season="all"><?php echo t('wz_filter_all_events'); ?></button>
    </div>
    <div id="evGrid">
      <div class="wz-loading">
        <div class="wz-spinner"></div>Loading events…
      </div>
    </div>
  </div><!-- /#eventsPanel -->

  <!-- SEARCH PANEL -->
  <!-- ══════════════════════════════════════════════════════ -->
  <div id="searchPanel" class="wz-surface">
    <button class="back-to-gw" onclick="backToGateway()">
      <i class="fas fa-arrow-<?php echo isArabic() ? 'right' : 'left'; ?>"></i> <?php echo t('wz_back_gateway'); ?>
    </button>
    <div class="wz-panel-intro">
      <h2><i class="fas fa-search" style="color:#3b82f6"></i> <?php echo t('wz_search_panel_title'); ?></h2>
      <p><?php echo t('wz_search_panel_sub'); ?></p>
    </div>
    <div class="srch-box">
      <i class="fas fa-search srch-icon"></i>
      <input type="text" class="srch-input" id="srchInput" placeholder="<?php echo htmlspecialchars(t('wz_search_ph')); ?>"
        autocomplete="off" oninput="onSearchInput(this.value)">
      <button class="srch-clear" id="srchClear" onclick="clearSearch()"><i class="fas fa-times"></i></button>
    </div>
    <!-- Dynamic city grid (shown before user types) -->
    <div id="srchAllCities">
      <div class="wz-loading" style="padding:24px 0"><div class="wz-spinner"></div>Loading cities…</div>
    </div>
    <!-- Live search results (shown while user types) -->
    <div id="searchResults" style="display:none"></div>
  </div><!-- /#searchPanel -->

  <!-- ══════════════════════════════════════════════════════ -->
  <!-- WIZARD (hidden until "By Season" is chosen)           -->
  <!-- ══════════════════════════════════════════════════════ -->
  <div id="wizardSection" class="wz-surface" style="display:none">
    <button class="back-to-gw" id="wizardBackBtn" onclick="backToGateway()" style="margin-bottom:12px">
      <i class="fas fa-arrow-<?php echo isArabic() ? 'right' : 'left'; ?>"></i> <?php echo t('wz_back_gateway'); ?>
    </button>

    <!-- Progress bar -->
    <div class="wz-progress" id="wzProgress">
      <div class="wz-step-indicator">
        <div class="wz-step-dot active" id="dot1">1</div>
        <span class="wz-step-label active" id="lbl1"><?php echo t('wz_step_season'); ?></span>
        <div class="wz-step-line" id="line1"></div>
        <div class="wz-step-dot" id="dot2">2</div>
        <span class="wz-step-label" id="lbl2"><?php echo t('wz_step_city'); ?></span>
        <div class="wz-step-line" id="line2"></div>
        <div class="wz-step-dot" id="dot3">3</div>
        <span class="wz-step-label" id="lbl3"><?php echo t('wz_step_explore'); ?></span>
        <div class="wz-step-line" id="line3"></div>
        <div class="wz-step-dot" id="dot4">4</div>
        <span class="wz-step-label" id="lbl4"><?php echo t('wz_step_trips'); ?></span>
        <div class="wz-step-line" id="line4"></div>
        <div class="wz-step-dot" id="dot5">5</div>
        <span class="wz-step-label" id="lbl5"><?php echo t('wz_step_summary'); ?></span>
      </div>
    </div>

    <!-- STEP 1: Choose Season -->
    <div class="wz-panel active" id="step1">
      <div class="wz-panel-header">
        <h2><i class="fas fa-sun" style="color:var(--wz-gold)"></i> Choose Your Travel Season</h2>
        <p>We'll suggest the best cities for your chosen season</p>
      </div>
      <div class="wz-panel-body">
        <div class="season-grid">
          <?php foreach ($seasons as $s): ?>
            <div class="season-card" onclick="selectSeason(<?= $s['id'] ?>, '<?= htmlspecialchars($s['name']) ?>')"
              data-sid="<?= $s['id'] ?>">
              <span class="season-icon"><?= htmlspecialchars($s['icon']) ?></span>
              <div class="season-name"><?= htmlspecialchars($s['name']) ?></div>
              <div class="season-desc"><?= htmlspecialchars($s['description']) ?></div>
            </div>
          <?php endforeach; ?>
        </div>
      </div>
      <div class="wz-footer">
        <span style="font-size:.85rem;color:var(--wz-muted)">Select a season to continue</span>
        <button class="wz-btn wz-btn-primary" id="btn1Next" onclick="goStep(2)" disabled>
          Next: Choose City <i class="fas fa-arrow-right"></i>
        </button>
      </div>
    </div>

    <!-- STEP 2: Choose City -->
    <div class="wz-panel" id="step2">
      <div class="wz-panel-header">
        <h2><i class="fas fa-city" style="color:var(--wz-green-lt)"></i> Select Your Destination</h2>
        <p id="step2Sub">Cities recommended for your selected season</p>
      </div>
      <div class="wz-panel-body">
        <div id="cityGridWrap">
          <div class="wz-loading">
            <div class="wz-spinner"></div>Loading cities…
          </div>
        </div>
      </div>
      <div class="wz-footer">
        <button class="wz-btn wz-btn-secondary" onclick="goStep(1)"><i class="fas fa-arrow-left"></i> Back</button>
        <button class="wz-btn wz-btn-primary" id="btn2Next" onclick="goStep(3)" disabled>
          Explore City <i class="fas fa-arrow-right"></i>
        </button>
      </div>
    </div>

    <!-- STEP 3: Explore City (Places / Events / Activities / Airport) -->
    <div class="wz-panel" id="step3">
      <div class="wz-panel-header">
        <h2 id="step3CityName"><i class="fas fa-map-marked-alt" style="color:var(--wz-green-lt)"></i> Explore</h2>
        <p>Pick the places and activities you want to include</p>
      </div>
      <div class="wz-panel-body">
        <div class="wz-tabs">
          <button class="wz-tab active" onclick="showTab('places',this)"><i class="fas fa-landmark"></i> Places</button>
          <button class="wz-tab" onclick="showTab('events',this)"><i class="fas fa-calendar-star"></i> Events</button>
          <button class="wz-tab" onclick="showTab('activities',this)"><i class="fas fa-hiking"></i> <?php echo t('wz_tab_activities'); ?></button>
          <button class="wz-tab" onclick="showTab('restaurants',this)"><i class="fas fa-utensils"></i> <?php echo t('wz_tab_dining'); ?></button>
          <button class="wz-tab" onclick="showTab('hotels',this)"><i class="fas fa-hotel"></i> <?php echo t('wz_tab_hotels'); ?></button>
          <button class="wz-tab" onclick="showTab('airport',this)"><i class="fas fa-plane"></i> Airport</button>
        </div>
        <div id="cityDetailsWrap">
          <div class="wz-loading">
            <div class="wz-spinner"></div>Loading city info…
          </div>
        </div>
      </div>
      <div class="wz-footer">
        <button class="wz-btn wz-btn-secondary" onclick="goStep(2)"><i class="fas fa-arrow-left"></i> Back</button>
        <button class="wz-btn wz-btn-primary" onclick="goStep(4)">
          See Matching Trips <i class="fas fa-arrow-right"></i>
        </button>
      </div>
    </div>

    <!-- STEP 4: Matching Trips -->
    <div class="wz-panel" id="step4">
      <div class="wz-panel-header">
        <h2><i class="fas fa-compass" style="color:var(--wz-gold)"></i> Available Trips</h2>
        <p>Trips matching your destination — book directly or create a private plan</p>
      </div>
      <div class="wz-panel-body">
        <div id="tripsWrap">
          <div class="wz-loading">
            <div class="wz-spinner"></div>Loading trips…
          </div>
        </div>
      </div>
      <div class="wz-footer">
        <button class="wz-btn wz-btn-secondary" onclick="goStep(3)"><i class="fas fa-arrow-left"></i> Back</button>
        <button class="wz-btn wz-btn-primary" id="btnSavePlan" onclick="savePlan()">
          <i class="fas fa-save"></i> Save My Plan
        </button>
      </div>
    </div>

    <!-- STEP 5: Summary -->
    <div class="wz-panel" id="step5">
      <div class="wz-panel-header">
        <h2><i class="fas fa-check-circle" style="color:#16a34a"></i> Your Trip Plan is Ready!</h2>
        <p>Here is a summary of your personalised Saudi itinerary</p>
      </div>
      <div class="wz-panel-body" id="summaryBody">
      </div>
      <div class="wz-panel-body" style="padding-top:0">
        <div id="summaryMap"
          style="width:100%; height:400px; border-radius:16px; border:2px solid var(--wz-border); box-shadow:var(--wz-shadow);">
        </div>
      </div>
      <div class="wz-footer">
        <a href="<?= $base ?>/tourist/manage-trips.php" class="wz-btn wz-btn-secondary"><i class="fas fa-suitcase"></i>
          My Trips</a>
        <a href="<?= $base ?>/trips.php" class="wz-btn wz-btn-primary"><i class="fas fa-compass"></i> Browse All
          Trips</a>
      </div>
    </div><!-- /#step5 -->

  </div><!-- /#wizardSection -->
</div><!-- /.wz-container -->
</div><!-- /.wz-shell -->
<?php
$wzI18n = [
    'loadingCitiesFor' => t('wz_loading_cities_for'),
    'citySubFor'       => t('wz_city_sub_for'),
    'loadingCity'      => t('wz_loading_city'),
    'explorePrefix'    => t('wz_explore_prefix'),
    'loadingEvents'    => t('wz_loading_events'),
    'loadingCities'    => t('wz_loading_cities'),
    'searching'        => t('wz_searching'),
    'noCities'         => t('wz_no_cities'),
    'noPlaces'         => t('wz_no_places'),
    'noEvents'         => t('wz_no_events'),
    'noActivities'     => t('wz_no_activities'),
    'noAirport'        => t('wz_no_airport'),
    'noTrips'          => t('wz_no_trips'),
    'free'             => t('wz_free_label'),
    'special'          => t('wz_special_label'),
    'noneSelected'     => t('wz_none_selected'),
    'saving'           => t('wz_saving'),
    'savePlan'         => t('wz_save_plan'),
    'saveFailed'       => t('wz_save_failed'),
    'networkError'     => t('wz_network_error'),
    'loadFailed'       => t('wz_load_failed'),
    'filterAllEvents'  => t('wz_filter_all_events'),
    'allDestinations'  => t('wz_all_destinations'),
    'placesLabel'      => t('wz_places_label'),
    'eventsLabel'      => t('wz_events_label'),
    'topPlaces'        => t('wz_top_places'),
    'placesListed'     => t('wz_places_listed'),
    'noEventsShort'    => t('wz_no_events_short'),
    'matchingCities'   => t('wz_matching_cities'),
    'matchingPlaces'   => t('wz_matching_places'),
    'planTripTo'       => t('wz_plan_trip_to'),
    'noResults'        => t('wz_no_results'),
    'tryOtherCity'     => t('wz_try_other_city'),
    'bookNow'          => t('wz_book_now'),
    'browseTrips'      => t('wz_browse_trips'),
    'tba'              => t('wz_tba'),
    'stop'             => t('wz_stop'),
    'noMapCoords'      => t('wz_no_map_coords'),
    'seasonCity'       => t('wz_season_city'),
    'selPlaces'        => t('wz_sel_places'),
    'activities'       => t('wz_activities_heading'),
    'planSaved'        => t('wz_plan_saved'),
    'planSavedMsg'     => t('wz_plan_saved_msg'),
    'viewTrips'        => t('wz_view_trips'),
    'sectionRestaurants' => t('wz_section_restaurants'),
    'sectionHotels'      => t('wz_section_hotels'),
    'noHotels'           => t('wz_no_hotels'),
    'noRestaurants'      => t('wz_no_restaurants'),
    'priceFromNight'     => t('wz_price_from_night'),
    'reviewsCount'       => t('wz_reviews_count'),
];
?>
<script>
  const WZ_I18N = <?= json_encode($wzI18n, JSON_UNESCAPED_UNICODE) ?>;

  function itemName(o) {
    if (!o) return '';
    return String(o.display_name || o.name || o.title || '');
  }

  const HR_IMG_HOTEL = 'https://images.unsplash.com/photo-1566073771259-6a8506099945?w=400';
  const HR_IMG_REST = 'https://images.unsplash.com/photo-1517248135467-4c7edcad34c4?w=400';

  function resolveHrImage(item, fallback) {
    const raw = item.image || item.image_url || '';
    if (!raw) return fallback;
    if (raw.startsWith('http://') || raw.startsWith('https://') || raw.startsWith('//')) return raw;
    if (raw.startsWith('/')) return WZ.base + raw;
    return WZ.base + '/' + raw.replace(/^\/+/, '');
  }

  function renderHotelHrCard(h) {
    const name = escH(itemName(h));
    const img = escH(resolveHrImage(h, HR_IMG_HOTEL));
    const stars = Math.min(5, Math.max(0, parseInt(h.stars, 10) || 0));
    const starStr = stars ? '★'.repeat(stars) : '';
    const rating = h.rating != null && h.rating !== '' ? Number(h.rating).toFixed(1) : '—';
    const reviews = h.reviews ? wzFmt(WZ_I18N.reviewsCount, h.reviews) : '';
    const addr = escH(h.address || '');
    const price = h.price_sar ? wzFmt(WZ_I18N.priceFromNight, h.price_sar) : '';
    return `<div class="hr-card">
      <div class="hr-card__img-wrap">
        <img class="hr-card__img" src="${img}" alt="${name}" loading="lazy" onerror="this.src='${HR_IMG_HOTEL}'">
      </div>
      <div class="hr-card__body">
        <h4 class="hr-card__name">${name}</h4>
        <div class="hr-card__rating"><span class="hr-card__stars">${starStr}</span> ${rating}${reviews ? ` · ${escH(reviews)}` : ''}</div>
        ${addr ? `<div class="hr-card__meta"><i class="fas fa-map-marker-alt"></i><span>${addr}</span></div>` : ''}
        ${price ? `<div class="hr-card__price">${escH(price)}</div>` : ''}
      </div>
    </div>`;
  }

  function renderRestaurantHrCard(r) {
    const name = escH(itemName(r));
    const img = escH(resolveHrImage(r, HR_IMG_REST));
    const rating = r.rating != null && r.rating !== '' ? Number(r.rating).toFixed(1) : '—';
    const reviews = r.reviews ? wzFmt(WZ_I18N.reviewsCount, r.reviews) : '';
    const cuisine = escH(r.cuisine || '');
    const price = escH(r.price || r.price_range || '');
    const addr = escH(r.address || '');
    return `<div class="hr-card">
      <div class="hr-card__img-wrap">
        <img class="hr-card__img" src="${img}" alt="${name}" loading="lazy" onerror="this.src='${HR_IMG_REST}'">
      </div>
      <div class="hr-card__body">
        <h4 class="hr-card__name">${name}</h4>
        <div class="hr-card__rating">★ ${rating}${reviews ? ` · ${escH(reviews)}` : ''}</div>
        ${cuisine ? `<div class="hr-card__cuisine"><i class="fas fa-utensils"></i> ${cuisine}</div>` : ''}
        ${price ? `<div class="hr-card__price">${price}</div>` : ''}
        ${addr ? `<div class="hr-card__meta"><i class="fas fa-map-marker-alt"></i><span>${addr}</span></div>` : ''}
      </div>
    </div>`;
  }

  function renderHrSection(type, items) {
    const isHotel = type === 'hotel';
    const title = isHotel ? WZ_I18N.sectionHotels : WZ_I18N.sectionRestaurants;
    const icon = isHotel ? 'fa-hotel' : 'fa-utensils';
    let inner = '';
    if (items && items.length) {
      inner = '<div class="hr-grid">';
      items.forEach(item => {
        inner += isHotel ? renderHotelHrCard(item) : renderRestaurantHrCard(item);
      });
      inner += '</div>';
    } else {
      const emptyMsg = isHotel ? WZ_I18N.noHotels : WZ_I18N.noRestaurants;
      inner = `<div class="wz-empty hr-grid-empty"><i class="fas ${icon}"></i><p>${escH(emptyMsg)}</p></div>`;
    }
    return `<div class="wz-explore-section">
      <h3 class="wz-explore-section__title"><i class="fas ${icon}"></i> ${escH(title)}</h3>
      ${inner}
    </div>`;
  }

  function wzFmt(template) {
    const args = Array.prototype.slice.call(arguments, 1);
    let i = 0;
    return String(template).replace(/%s/g, () => args[i++] ?? '');
  }

  // ── State ──────────────────────────────────────────────────
  const WZ = {
    step: 1,
    seasonId: null,
    seasonName: '',
    cityId: null,
    cityName: '',
    cityData: null,
    selectedPlaces: new Set(),
    selectedActs: new Set(),
    csrf: '<?= $csrf ?>',
    base: '<?= $base ?>'
  };

  // ── Progress bar ───────────────────────────────────────────
  function updateProgress(step) {
    for (let i = 1; i <= 5; i++) {
      const dot = document.getElementById('dot' + i);
      const lbl = document.getElementById('lbl' + i);
      dot.classList.toggle('active', i === step);
      dot.classList.toggle('done', i < step);
      if (lbl) { lbl.classList.toggle('active', i === step); }
      if (i < 5) {
        const line = document.getElementById('line' + i);
        if (line) line.classList.toggle('done', i < step);
      }
      if (i < step) dot.innerHTML = '<i class="fas fa-check" style="font-size:.65rem"></i>';
      else dot.textContent = i;
    }
  }

  // ── Navigate steps ─────────────────────────────────────────
  function goStep(n) {
    document.querySelectorAll('.wz-panel').forEach(p => p.classList.remove('active'));
    document.getElementById('step' + n).classList.add('active');
    WZ.step = n;
    updateProgress(n);
    if (n === 2 && WZ.seasonId) loadCities();
    if (n === 3 && WZ.cityId) loadCityDetails();
    if (n === 4) renderTrips();
    window.scrollTo({ top: 200, behavior: 'smooth' });
  }

  // ── Step 1: Season selection ───────────────────────────────
  function selectSeason(id, name) {
    WZ.seasonId = id;
    WZ.seasonName = name;
    document.querySelectorAll('.season-card').forEach(c => {
      c.classList.toggle('selected', +c.dataset.sid === id);
    });
    document.getElementById('btn1Next').disabled = false;
  }

  // ── Step 2: Load cities ────────────────────────────────────
  async function loadCities() {
    const wrap = document.getElementById('cityGridWrap');
    wrap.innerHTML = '<div class="wz-loading"><div class="wz-spinner"></div>' + wzFmt(WZ_I18N.loadingCitiesFor, WZ.seasonName) + '</div>';
    document.getElementById('step2Sub').textContent = wzFmt(WZ_I18N.citySubFor, WZ.seasonName);
    try {
      const res = await fetch(WZ.base + '/api/cities.php?season_id=' + WZ.seasonId);
      const json = await res.json();
      if (json.status !== 'ok' || !json.data.length) {
        wrap.innerHTML = '<div class="wz-empty"><i class="fas fa-city"></i><p>' + escH(WZ_I18N.noCities) + '</p></div>';
        return;
      }
      let html = '<div class="city-grid">';
      json.data.forEach(c => {
        const img = c.image_url || 'https://images.unsplash.com/photo-1586724237569-f3d0c1dee8c6?w=400&q=70';
        html += `<div class="city-card" onclick="selectCity(${c.id},'${escH(c.name)}')" data-cid="${c.id}">
        <img class="city-card__img" src="${img}" alt="${escH(c.name)}" loading="lazy" onerror="this.src='https://images.unsplash.com/photo-1534481016308-0faa2bed5e4f?w=400&q=60'">
        <div class="city-card__body">
          <div class="city-card__name">${escH(c.name)}</div>
          <div class="city-card__region">${escH(c.region)}</div>
          <div class="city-card__counts">
            <span><i class="fas fa-landmark"></i> ${c.place_count} places</span>
            <span><i class="fas fa-calendar"></i> ${c.event_count} events</span>
          </div>
        </div>
      </div>`;
      });
      html += '</div>';
      wrap.innerHTML = html;
    } catch (e) {
      wrap.innerHTML = '<div class="wz-empty"><i class="fas fa-wifi"></i><p>' + escH(WZ_I18N.loadFailed) + '</p></div>';
    }
  }

  function selectCity(id, name) {
    WZ.cityId = id;
    WZ.cityName = name;
    WZ.cityData = null;
    WZ.selectedPlaces.clear();
    WZ.selectedActs.clear();
    document.querySelectorAll('.city-card').forEach(c => c.classList.toggle('selected', +c.dataset.cid === id));
    document.getElementById('btn2Next').disabled = false;
  }

  // ── Step 3: Load city details ──────────────────────────────
  async function loadCityDetails() {
    document.getElementById('step3CityName').innerHTML =
      '<i class="fas fa-map-marked-alt" style="color:var(--wz-green-lt)"></i> ' + wzFmt(WZ_I18N.explorePrefix, WZ.cityName);
    const wrap = document.getElementById('cityDetailsWrap');
    wrap.innerHTML = '<div class="wz-loading"><div class="wz-spinner"></div>' + wzFmt(WZ_I18N.loadingCity, WZ.cityName) + '</div>';
    try {
      let detUrl = WZ.base + '/api/city_details.php?city_id=' + WZ.cityId;
      if (WZ.seasonId) detUrl += '&season_id=' + WZ.seasonId;
      const [resDet, resHotels, resRest] = await Promise.all([
        fetch(detUrl),
        fetch(WZ.base + '/api/hotels.php?city_id=' + WZ.cityId),
        fetch(WZ.base + '/api/restaurants.php?city_id=' + WZ.cityId)
      ]);
      const jDet = await resDet.json();
      const jHot = await resHotels.json();
      const jRes = await resRest.json();

      if (jDet.status !== 'ok') { wrap.innerHTML = '<div class="wz-empty"><i class="fas fa-exclamation"></i><p>Failed to load city data.</p></div>'; return; }

      WZ.cityData = jDet.data;
      WZ.cityData.hotels = jHot.status === 'ok' ? jHot.data : [];
      WZ.cityData.restaurants = jRes.status === 'ok' ? jRes.data : [];

      renderCityDetails(WZ.cityData);
    } catch (e) {
      console.error(e);
      wrap.innerHTML = '<div class="wz-empty"><i class="fas fa-wifi"></i><p>Network error. Please try again.</p></div>';
    }
  }

  function renderCityDetails(d) {
    // Places
    let placesHtml = '<div class="pick-grid">';
    if (d.places.length) {
      d.places.forEach(p => {
        const img = p.image_url || ('https://images.unsplash.com/photo-1578662996442-48f60103fc96?w=300&q=60');
        placesHtml += `<div class="pick-card-wrap">
        <div class="pick-card" onclick="togglePlace(${p.id},this)" data-pid="${p.id}">
          <img class="pick-card__img" src="${img}" alt="${escH(itemName(p))}" loading="lazy" onerror="this.style.display='none'">
          <div class="pick-card__body">
            <div class="pick-card__name">${escH(itemName(p))}</div>
            <div class="pick-card__meta">${escH(p.category || '')} · ${escH(p.price || WZ_I18N.free)}</div>
          </div>
          <div class="pick-card__check"><i class="fas fa-check"></i></div>
        </div>
      </div>`;
      });
    } else { placesHtml += '<div class="wz-empty" style="grid-column:1/-1"><i class="fas fa-landmark"></i><p>No places found for this city.</p></div>'; }
    placesHtml += '</div>';

    // Events
    let eventsHtml = '';
    if (d.events.length) {
      eventsHtml = '<div style="display:flex;flex-direction:column;gap:12px">';
      d.events.forEach(ev => {
        eventsHtml += `<div style="padding:16px 18px;background:#f8fafc;border-radius:14px;border:1px solid var(--wz-border)">
        <div style="font-weight:700;color:var(--wz-dark)">${escH(itemName(ev))} <span style="font-size:.72rem;background:var(--wz-green);color:#fff;padding:2px 8px;border-radius:20px;margin-left:6px">${escH(ev.season_icon || '')} ${escH(ev.season || '')}</span></div>
        <div style="font-size:.82rem;color:var(--wz-muted);margin-top:4px">${escH(ev.description || '')}</div>
        <div style="font-size:.78rem;color:var(--wz-green-lt);margin-top:6px"><i class="fas fa-calendar"></i> ${escH(ev.start_date || '')} — ${escH(ev.end_date || '')} · ${escH(ev.price || 'Free')}</div>
      </div>`;
      });
      eventsHtml += '</div>';
    } else { eventsHtml = '<div class="wz-empty"><i class="fas fa-calendar"></i><p>No events currently in this city.</p></div>'; }

    // Activities
    let actsHtml = '<div class="act-grid">';
    if (d.activities.length) {
      d.activities.forEach(a => {
        actsHtml += `<div class="act-pill" onclick="toggleAct(${a.id},this)" data-aid="${a.id}">
        <span>${escH(a.icon || '🎯')}</span> ${escH(itemName(a))}
      </div>`;
      });
    } else { actsHtml += '<div class="wz-empty" style="width:100%"><i class="fas fa-hiking"></i><p>No activities listed.</p></div>'; }
    actsHtml += '</div>';

    // Airport
    let airportHtml = '';
    if (d.airport) {
      airportHtml = `<div class="airport-card">
      <div class="airport-icon">✈️</div>
      <div>
        <div class="airport-name">${escH(d.airport.name)}</div>
        <div class="airport-iata">${escH(d.airport.iata_code || '')}</div>
      </div>
    </div>`;
    } else {
      airportHtml = '<div class="wz-empty"><i class="fas fa-plane"></i><p>No direct airport found for this city.</p></div>';
    }

    const restaurantsHtml = renderHrSection('restaurant', d.restaurants || []);
    const hotelsHtml = renderHrSection('hotel', d.hotels || []);

    const wrap = document.getElementById('cityDetailsWrap');
    wrap.innerHTML = `
    <div class="wz-tab-pane active" id="tabPlaces">${placesHtml}</div>
    <div class="wz-tab-pane" id="tabEvents">${eventsHtml}</div>
    <div class="wz-tab-pane" id="tabActivities">${actsHtml}</div>
    <div class="wz-tab-pane" id="tabRestaurants">${restaurantsHtml}</div>
    <div class="wz-tab-pane" id="tabHotels">${hotelsHtml}</div>
    <div class="wz-tab-pane" id="tabAirport">${airportHtml}</div>
  `;
  }

  function showTab(name, el) {
    document.querySelectorAll('.wz-tab').forEach(t => t.classList.remove('active'));
    document.querySelectorAll('.wz-tab-pane').forEach(p => p.classList.remove('active'));
    el.classList.add('active');
    const map = { places: 'tabPlaces', events: 'tabEvents', activities: 'tabActivities', hotels: 'tabHotels', restaurants: 'tabRestaurants', airport: 'tabAirport' };
    document.getElementById(map[name]).classList.add('active');
  }

  function togglePlace(id, el) {
    const card = el.closest ? el : el;
    if (WZ.selectedPlaces.has(id)) { WZ.selectedPlaces.delete(id); card.classList.remove('selected'); }
    else { WZ.selectedPlaces.add(id); card.classList.add('selected'); }
  }

  function toggleAct(id, el) {
    if (WZ.selectedActs.has(id)) { WZ.selectedActs.delete(id); el.classList.remove('selected'); }
    else { WZ.selectedActs.add(id); el.classList.add('selected'); }
  }

  // ── Step 4: Render trips ───────────────────────────────────
  function renderTrips() {
    const wrap = document.getElementById('tripsWrap');
    const trips = (WZ.cityData && WZ.cityData.trips) ? WZ.cityData.trips : [];
    if (!trips.length) {
      wrap.innerHTML = `<div class="wz-empty"><i class="fas fa-compass"></i><p>No active trips for ${escH(WZ.cityName)} right now.</p><p style="margin-top:8px"><a href="${WZ.base}/trips.php" class="wz-btn wz-btn-primary" style="display:inline-flex">Browse All Trips</a></p></div>`;
      return;
    }
    let html = '<div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(260px,1fr));gap:18px">';
    trips.forEach(t => {
      const img = t.image_url || 'https://images.unsplash.com/photo-1578662996442-48f60103fc96?w=400&q=60';
      html += `<div style="background:#fff;border-radius:16px;overflow:hidden;box-shadow:var(--wz-shadow);border:1px solid var(--wz-border)">
      <img src="${img}" alt="${escH(t.title)}" style="width:100%;height:140px;object-fit:cover;display:block">
      <div style="padding:16px">
        <div style="font-weight:700;color:var(--wz-dark);margin-bottom:6px">${escH(t.title)}</div>
        <div style="font-size:.8rem;color:var(--wz-muted);margin-bottom:10px"><i class="fas fa-tag"></i> ${escH(t.category)} · <i class="fas fa-user-tie"></i> ${escH(t.guide_name || 'TBA')}</div>
        <div style="display:flex;align-items:center;justify-content:space-between">
          <span style="font-weight:700;color:var(--wz-green);font-size:1rem">${escH(String(t.price))} SAR</span>
          <a href="${WZ.base}/trip-details.php?id=${t.id}" class="wz-btn wz-btn-primary" style="padding:8px 16px;font-size:.82rem">Book Now</a>
        </div>
      </div>
    </div>`;
    });
    html += '</div>';
    wrap.innerHTML = html;
  }

  // ── Save plan (AJAX POST) ──────────────────────────────────
  async function savePlan() {
    const btn = document.getElementById('btnSavePlan');
    btn.disabled = true;
    btn.innerHTML = '<div class="wz-spinner" style="width:18px;height:18px;border-width:2px;display:inline-block;margin-right:8px"></div>Saving…';
    const fd = new FormData();
    fd.append('action', 'save_plan');
    fd.append('csrf_token', WZ.csrf);
    fd.append('city_id', WZ.cityId);
    fd.append('season_id', WZ.seasonId);
    fd.append('place_ids', JSON.stringify([...WZ.selectedPlaces]));
    fd.append('act_ids', JSON.stringify([...WZ.selectedActs]));
    try {
      const res = await fetch(window.location.href, { method: 'POST', body: fd, headers: { 'X-Requested-With': 'XMLHttpRequest' } });
      const json = await res.json();
      if (json.status === 'ok') {
        renderSummary(json.trip_id);
        goStep(5);
      } else {
        alert(json.message || 'Could not save plan. Please try again.');
        btn.disabled = false;
        btn.innerHTML = '<i class="fas fa-save"></i> Save My Plan';
      }
    } catch (e) {
      alert('Network error. Please try again.');
      btn.disabled = false;
      btn.innerHTML = '<i class="fas fa-save"></i> Save My Plan';
    }
  }

  function renderSummary(tripId) {
    const places = WZ.cityData ? WZ.cityData.places.filter(p => WZ.selectedPlaces.has(p.id)) : [];
    const acts = WZ.cityData ? WZ.cityData.activities.filter(a => WZ.selectedActs.has(a.id)) : [];
    const airport = WZ.cityData ? WZ.cityData.airport : null;
    let html = `<div class="wz-summary-grid">
    <div class="summary-box"><h4><i class="fas fa-sun"></i> Season & City</h4>
      <div class="summary-chip"><i class="fas fa-cloud-sun"></i> ${escH(WZ.seasonName)}</div>
      <div class="summary-chip"><i class="fas fa-city"></i> ${escH(WZ.cityName)}</div>
      ${airport ? '<div class="summary-chip"><i class="fas fa-plane"></i> ' + escH(airport.name) + '</div>' : ''}
    </div>
    <div class="summary-box"><h4><i class="fas fa-landmark"></i> Selected Places (${places.length})</h4>
      ${places.length ? places.map(p => '<div class="summary-chip"><i class="fas fa-map-pin" style="color:var(--wz-green)"></i>' + escH(itemName(p)) + '</div>').join('') : '<span style="color:var(--wz-muted);font-size:.85rem">None selected</span>'}
    </div>
    <div class="summary-box"><h4><i class="fas fa-hiking"></i> Activities</h4>
      ${acts.length ? acts.map(a => '<div class="summary-chip">' + escH(a.icon || '🎯') + ' ' + escH(a.name) + '</div>').join('') : '<span style="color:var(--wz-muted);font-size:.85rem">None selected</span>'}
    </div>
    <div class="summary-box" style="background:linear-gradient(135deg,#f0faf4,#e8f5ee);border-color:#c7e5d3">
      <h4><i class="fas fa-check-circle" style="color:#16a34a"></i> Plan Saved!</h4>
      <p style="font-size:.85rem;color:var(--wz-muted);margin:0 0 12px">Your trip plan has been saved. View and manage it from your dashboard.</p>
      <a href="<?= $base ?>/tourist/manage-trips.php" class="wz-btn wz-btn-primary" style="width:100%;justify-content:center">
        <i class="fas fa-suitcase"></i> View My Trips
      </a>
    </div>
  </div>`;
    document.getElementById('summaryBody').innerHTML = html;

    // Render Leaflet Map
    setTimeout(() => {
      if (window.wzMap) { window.wzMap.remove(); }
      const mapEl = document.getElementById('summaryMap');
      if (!mapEl) return;

      // Check if we have places with coordinates
      const placesWithCoords = places.filter(p => p.latitude && p.longitude);
      if (placesWithCoords.length === 0) {
        mapEl.innerHTML = '<div class="wz-empty"><i class="fas fa-map"></i><p>No coordinates available for the selected places to draw a map.</p></div>';
        return;
      }

      mapEl.innerHTML = '';
      const map = L.map('summaryMap');
      window.wzMap = map;

      L.tileLayer('https://{s}.basemaps.cartocdn.com/rastertiles/voyager/{z}/{x}/{y}{r}.png', {
        attribution: '&copy; OpenStreetMap contributors &copy; CARTO'
      }).addTo(map);

      const bounds = [];
      const latlngs = [];

      // Custom Icon
      const pinIcon = L.divIcon({
        className: 'custom-pin',
        html: '<div style="background:var(--wz-green);color:white;width:24px;height:24px;border-radius:50%;display:flex;align-items:center;justify-content:center;border:2px solid white;box-shadow:0 2px 5px rgba(0,0,0,0.3);font-size:10px;"><i class="fas fa-map-marker-alt"></i></div>',
        iconSize: [24, 24],
        iconAnchor: [12, 12]
      });

      placesWithCoords.forEach((p, index) => {
        const point = [parseFloat(p.latitude), parseFloat(p.longitude)];
        latlngs.push(point);
        bounds.push(point);

        L.marker(point, { icon: pinIcon })
          .addTo(map)
          .bindPopup('<b>' + escH(itemName(p)) + '</b><br>Stop ' + (index + 1));
      });

      // Draw route line if multiple points
      if (latlngs.length > 1) {
        L.polyline(latlngs, {
          color: '#1a5c2e',
          weight: 4,
          opacity: 0.8,
          dashArray: '8, 8',
          lineJoin: 'round'
        }).addTo(map);
      }

      if (bounds.length > 0) {
        map.fitBounds(bounds, { padding: [50, 50], maxZoom: 14 });
      }
    }, 300);
  }

  function escH(s) {
    return String(s).replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;');
  }

  // ══════════════════════════════════════════════════════════
  // GATEWAY — Mode switching
  // ══════════════════════════════════════════════════════════
  let eventsLoaded = false;
  let searchTimer = null;
  let allEvents = [];

  function openMode(mode) {
    document.getElementById('gatewayScreen').style.display = 'none';
    document.getElementById('eventsPanel').style.display = 'none';
    document.getElementById('searchPanel').style.display = 'none';
    document.getElementById('wizardSection').style.display = 'none';

    if (mode === 'season') {
      document.getElementById('wizardSection').style.display = 'block';
      goStep(1);
      window.scrollTo({ top: 300, behavior: 'smooth' });
    } else if (mode === 'events') {
      document.getElementById('eventsPanel').style.display = 'block';
      if (!eventsLoaded) loadEvents();
      window.scrollTo({ top: 200, behavior: 'smooth' });
    } else if (mode === 'search') {
      document.getElementById('searchPanel').style.display = 'block';
      // Load all cities dynamically on first open (lazy, single fetch)
      loadAllCitiesForSearch();
      setTimeout(() => document.getElementById('srchInput').focus(), 200);
      window.scrollTo({ top: 200, behavior: 'smooth' });
    }
  }

  function backToGateway() {
    document.getElementById('gatewayScreen').style.display = 'block';
    document.getElementById('eventsPanel').style.display = 'none';
    document.getElementById('searchPanel').style.display = 'none';
    document.getElementById('wizardSection').style.display = 'none';
    window.scrollTo({ top: 150, behavior: 'smooth' });
  }

  // ══════════════════════════════════════════════════════════
  // EVENTS PANEL
  // ══════════════════════════════════════════════════════════
  async function loadEvents() {
    eventsLoaded = true;
    try {
      const res = await fetch(WZ.base + '/api/events.php');
      const json = await res.json();
      if (json.status !== 'ok') throw new Error('API error');

      allEvents = json.data.events;

      // Build season filter tabs
      const filtersEl = document.getElementById('evFilters');
      filtersEl.innerHTML = '<button class="ev-filter active" onclick="filterEvents(\'all\',this)" data-season="all">' + escH(WZ_I18N.filterAllEvents) + '</button>';
      (json.data.seasons || []).forEach(s => {
        filtersEl.innerHTML += `<button class="ev-filter" onclick="filterEvents('${escH(s.name)}',this)" data-season="${escH(s.name)}">${escH(s.icon)} ${escH(s.name)}</button>`;
      });

      renderEventCards(allEvents);
    } catch (e) {
      document.getElementById('evGrid').innerHTML = '<div class="wz-empty"><i class="fas fa-calendar"></i><p>Could not load events. Please try again.</p></div>';
    }
  }

  function filterEvents(season, el) {
    document.querySelectorAll('.ev-filter').forEach(b => b.classList.remove('active'));
    el.classList.add('active');
    const filtered = season === 'all' ? allEvents : allEvents.filter(e => e.season === season);
    renderEventCards(filtered);
  }

  function renderEventCards(events) {
    const wrap = document.getElementById('evGrid');
    if (!events.length) {
      wrap.innerHTML = '<div class="wz-empty"><i class="fas fa-calendar-times"></i><p>No events found for this filter.</p></div>';
      return;
    }
    let html = '<div class="ev-grid">';
    events.forEach(ev => {
      const img = ev.image_url || 'https://images.unsplash.com/photo-1540575467063-178a50c2df87?w=600&q=70';
      const dates = ev.start_date ? `${ev.start_date.substring(0, 7)} — ${(ev.end_date || '').substring(0, 7)}` : '';
      html += `<div class="ev-card">
      <img class="ev-card__img" src="${img}" alt="${escH(itemName(ev))}" loading="lazy" onerror="this.src='https://images.unsplash.com/photo-1578662996442-48f60103fc96?w=600&q=60'">
      <div class="ev-card__body">
        <div class="ev-card__season">${escH(ev.season_icon || '🎉')} ${escH(ev.season || 'Special')}</div>
        <div class="ev-card__title">${escH(itemName(ev))}</div>
        <div class="ev-card__loc"><i class="fas fa-map-marker-alt"></i> ${escH(ev.city_name || ev.location || '')} · <span style="color:var(--wz-green-lt)">${escH(ev.region || '')}</span></div>
        <div class="ev-card__desc">${escH(ev.description || '')}</div>
        <div class="ev-card__meta">
          <div>
            <div class="ev-card__price">${escH(ev.price || 'Free')}</div>
            <div style="font-size:.72rem;color:var(--wz-muted);margin-top:2px"><i class="fas fa-calendar"></i> ${escH(dates)}</div>
          </div>
          ${ev.city_id ? `<button class="ev-card__cta" onclick="planFromEvent(${ev.city_id},'${escH(ev.city_name || '')}','${ev.season_id || ''}','${escH(ev.season || '')}')"><i class="fas fa-map"></i> Plan Trip</button>` : ''}
        </div>
        ${ev.places_count ? `<div style="font-size:.72rem;color:var(--wz-muted);margin-top:8px"><i class="fas fa-landmark"></i> ${ev.places_count} places · <i class="fas fa-suitcase"></i> ${ev.trips_count} trips available</div>` : ''}
      </div>
    </div>`;
    });
    html += '</div>';
    wrap.innerHTML = html;
  }

  function planFromEvent(cityId, cityName, seasonId, seasonName) {
    // Jump directly into wizard at city selection
    WZ.cityId = cityId;
    WZ.cityName = cityName;
    if (seasonId) {
      WZ.seasonId = parseInt(seasonId);
      WZ.seasonName = seasonName;
    }
    openMode('season');
    // Skip to step 3 (explore city)
    setTimeout(() => {
      goStep(3);
      window.scrollTo({ top: 300, behavior: 'smooth' });
    }, 150);
  }

  // ══════════════════════════════════════════════════════════
  // SEARCH PANEL
  // ══════════════════════════════════════════════════════════
  let allCitiesLoaded = false;

  async function loadAllCitiesForSearch() {
    if (allCitiesLoaded) return;
    allCitiesLoaded = true;
    const wrap = document.getElementById('srchAllCities');
    try {
      const res  = await fetch(WZ.base + '/api/search.php?all=1');
      const json = await res.json();
      if (json.status !== 'ok' || !json.data.cities.length) {
        wrap.innerHTML = '<div class="wz-empty"><i class="fas fa-city"></i><p>No cities found.</p></div>';
        return;
      }
      let html = '<p style="font-size:.8rem;color:var(--wz-muted);margin:0 0 14px;font-weight:600;text-transform:uppercase;letter-spacing:.06em">All Destinations</p>';
      html += '<div class="city-grid">';
      json.data.cities.forEach(c => {
        const img = c.image_url || 'https://images.unsplash.com/photo-1586724237569-f3d0c1dee8c6?w=400&q=70';
        html += `<div class="city-card" data-cid="${c.id}" data-cname="${escH(c.name)}">
          <img class="city-card__img" src="${escH(img)}" alt="${escH(c.name)}" loading="lazy"
               onerror="this.src='https://images.unsplash.com/photo-1586724237569-f3d0c1dee8c6?w=400&q=70'">
          <div class="city-card__body">
            <div class="city-card__name">${escH(c.name)}</div>
            <div class="city-card__region">${escH(c.region || '')}</div>
            <div class="city-card__counts">
              <span><i class="fas fa-landmark"></i> ${c.place_count} places</span>
              <span><i class="fas fa-calendar"></i> ${c.event_count} events</span>
            </div>
          </div>
        </div>`;
      });
      html += '</div>';
      wrap.innerHTML = html;
      // Attach click handlers via delegation (no inline JS with city name strings)
      wrap.querySelectorAll('.city-card').forEach(card => {
        card.addEventListener('click', () => {
          planFromSearch(+card.dataset.cid, card.dataset.cname);
        });
      });
    } catch (e) {
      wrap.innerHTML = '<div class="wz-empty"><i class="fas fa-wifi"></i><p>Could not load cities. Please try again.</p></div>';
    }
  }

  function onSearchInput(val) {
    const clearBtn      = document.getElementById('srchClear');
    const allWrap       = document.getElementById('srchAllCities');
    const resultsWrap   = document.getElementById('searchResults');
    clearBtn.style.display = val.length > 0 ? 'block' : 'none';

    clearTimeout(searchTimer);

    if (val.trim().length === 0) {
      // Restore the all-cities grid
      allWrap.style.display     = 'block';
      resultsWrap.style.display = 'none';
      resultsWrap.innerHTML     = '';
      return;
    }

    if (val.trim().length < 2) return;

    // Hide city grid, show live results
    allWrap.style.display     = 'none';
    resultsWrap.style.display = 'block';
    resultsWrap.innerHTML     = '<div class="wz-loading" style="padding:32px 0"><div class="wz-spinner"></div>Searching…</div>';
    searchTimer = setTimeout(() => doSearch(val.trim()), 350);
  }

  function clearSearch() {
    const allWrap     = document.getElementById('srchAllCities');
    const resultsWrap = document.getElementById('searchResults');
    document.getElementById('srchInput').value = '';
    document.getElementById('srchClear').style.display = 'none';
    resultsWrap.innerHTML     = '';
    resultsWrap.style.display = 'none';
    allWrap.style.display     = 'block';
  }

  async function doSearch(q) {
    const resultsWrap = document.getElementById('searchResults');
    const allWrap     = document.getElementById('srchAllCities');

    document.getElementById('srchInput').value         = q;
    document.getElementById('srchClear').style.display = 'block';

    // Hide all-cities grid, show and populate the results pane
    allWrap.style.display     = 'none';
    resultsWrap.style.display = 'block';
    resultsWrap.innerHTML     = '<div class="wz-loading" style="padding:32px 0"><div class="wz-spinner"></div>Searching\u2026</div>';

    try {
      const res  = await fetch(WZ.base + '/api/search.php?q=' + encodeURIComponent(q));
      const json = await res.json();
      if (json.status !== 'ok') throw new Error('API error');
      renderSearchResults(json.data);
    } catch (e) {
      console.error('[doSearch]', e);
      resultsWrap.innerHTML = '<div class="wz-empty"><i class="fas fa-exclamation-circle"></i><p>Search failed. Please check your connection and try again.</p></div>';
    }
  }

  function renderSearchResults(data) {
    const wrap = document.getElementById('searchResults');
    // Always make sure the results pane is visible
    wrap.style.display = 'block';
    let html = '';

    // ── Case 1: Exact / near-exact city match ────────────────
    if (data.type === 'city' && data.city) {
      const c          = data.city;
      const img        = c.image_url || 'https://images.unsplash.com/photo-1578662996442-48f60103fc96?w=300&q=70';
      const airportBadge  = data.airport
        ? `<span class="srch-badge">✈️ ${escH(data.airport.iata_code)}</span>` : '';
      const seasonBadges  = (data.seasons || [])
        .map(s => `<span class="srch-badge">${escH(s.icon)} ${escH(s.name)}</span>`).join('');

      html += `<div class="srch-city-banner">
        <img class="srch-city-img" src="${escH(img)}" alt="${escH(c.name)}"
             onerror="this.src='https://images.unsplash.com/photo-1578662996442-48f60103fc96?w=300&q=60'">
        <div class="srch-city-info">
          <h3>${escH(itemName(c))}</h3>
          <div class="region-tag"><i class="fas fa-map-marker-alt"></i> ${escH(c.region || '')}</div>
          <div class="badges">
            ${seasonBadges}${airportBadge}
            <span class="srch-badge">🏛️ ${(data.places || []).length} places</span>
            <span class="srch-badge">🗺️ ${(data.trips  || []).length} trips</span>
          </div>
        </div>
      </div>`;

      html += '<div class="srch-sections">';

      // Places column
      html += '<div class="srch-section"><h4><i class="fas fa-landmark"></i> Top Places</h4>';
      if ((data.places || []).length) {
        data.places.slice(0, 6).forEach(p => {
          html += `<div class="srch-place-chip">
            <i class="fas fa-map-pin" style="color:var(--wz-green);flex-shrink:0"></i>
            ${escH(itemName(p))}
            <span style="margin-left:auto;font-size:.72rem;color:var(--wz-muted)">${escH(p.category || '')}</span>
          </div>`;
        });
      } else {
        html += '<p style="color:var(--wz-muted);font-size:.85rem">No places listed yet</p>';
      }
      html += '</div>';

      // Events column
      html += '<div class="srch-section"><h4><i class="fas fa-calendar-star"></i> Events</h4>';
      if ((data.events || []).length) {
        data.events.slice(0, 4).forEach(ev => {
          html += `<div class="srch-place-chip">
            <span>${escH(ev.season_icon || '🎉')}</span>
            ${escH(itemName(ev))}
            <span style="margin-left:auto;font-size:.72rem;color:var(--wz-muted)">${escH(ev.price || 'Free')}</span>
          </div>`;
        });
      } else {
        html += '<p style="color:var(--wz-muted);font-size:.85rem">No events currently</p>';
      }
      html += '</div>';
      html += '</div>'; // /.srch-sections

      // CTA — use data attributes, click handler attached below
      html += `<button class="srch-plan-btn" id="srchPlanBtn" data-cid="${c.id}" data-cname="${escH(c.name)}">
        <i class="fas fa-route"></i> Plan a Trip to ${escH(c.name)}
      </button>`;

    // ── Case 2: Partial / fallback search results ─────────────
    } else if (data.type === 'search') {

      // Suggested city cards
      if ((data.suggested_cities || []).length) {
        html += '<p style="font-size:.8rem;color:var(--wz-muted);margin:0 0 12px;font-weight:600;text-transform:uppercase;letter-spacing:.06em">Matching Cities</p>';
        html += '<div class="city-grid" id="srchSuggestedGrid" style="margin-bottom:24px">';
        data.suggested_cities.forEach(c => {
          const img = c.image_url || 'https://images.unsplash.com/photo-1586724237569-f3d0c1dee8c6?w=400&q=70';
          html += `<div class="city-card" data-cid="${c.id}" data-cname="${escH(c.name)}">
            <img class="city-card__img" src="${escH(img)}" alt="${escH(c.name)}" loading="lazy"
                 onerror="this.src='https://images.unsplash.com/photo-1586724237569-f3d0c1dee8c6?w=400&q=70'">
            <div class="city-card__body">
              <div class="city-card__name">${escH(c.name)}</div>
              <div class="city-card__region">${escH(c.region || '')}</div>
              <div class="city-card__counts"><span><i class="fas fa-landmark"></i> ${c.place_count} places</span></div>
            </div>
          </div>`;
        });
        html += '</div>';
      }

      // Matching places
      if ((data.places || []).length) {
        html += '<p style="font-size:.8rem;color:var(--wz-muted);margin:0 0 10px;font-weight:600;text-transform:uppercase;letter-spacing:.06em">Matching Places</p>';
        html += '<div class="srch-section" style="margin-bottom:16px">';
        data.places.slice(0, 8).forEach(p => {
          html += `<div class="srch-place-chip">
            <i class="fas fa-map-pin" style="color:var(--wz-green);flex-shrink:0"></i>
            ${escH(itemName(p))}
            <span style="margin-left:4px;color:var(--wz-muted);font-size:.72rem">
              · ${escH(p.city_name || '')} · ${escH(p.region || '')}
            </span>
          </div>`;
        });
        html += '</div>';
      }

      // ── Empty state (no city, no places, no events) ────────
      if (!data.suggested_cities?.length && !data.places?.length && !data.events?.length) {
        html = `<div class="wz-empty">
          <i class="fas fa-map-marker-slash" style="font-size:2rem;color:var(--wz-muted)"></i>
          <p style="margin-top:12px">No results found for <strong>"${escH(data.query || '')}"</strong>.</p>
          <p style="font-size:.82rem;color:var(--wz-muted);margin-top:6px">
            Try a different city name — e.g. Riyadh, Jeddah, or AlUla.
          </p>
        </div>`;
      }
    }

    // Render
    wrap.innerHTML = html || '<div class="wz-empty"><i class="fas fa-search"></i><p>Start typing to search\u2026</p></div>';

    // ── Attach event handlers (no inline JS strings) ──────────
    // City exact-match CTA button
    const planBtn = document.getElementById('srchPlanBtn');
    if (planBtn) {
      planBtn.addEventListener('click', () => {
        planFromSearch(+planBtn.dataset.cid, planBtn.dataset.cname);
      });
    }
    // Suggested city cards
    const suggestedGrid = document.getElementById('srchSuggestedGrid');
    if (suggestedGrid) {
      suggestedGrid.querySelectorAll('.city-card').forEach(card => {
        card.addEventListener('click', () => {
          planFromSearch(+card.dataset.cid, card.dataset.cname);
        });
      });
    }
  }


  function planFromSearch(cityId, cityName) {
    WZ.cityId   = +cityId;
    WZ.cityName = String(cityName);
    WZ.seasonId   = null;
    WZ.seasonName = '';
    // Show the wizard section and jump straight to Explore (step 3)
    document.getElementById('gatewayScreen').style.display  = 'none';
    document.getElementById('eventsPanel').style.display    = 'none';
    document.getElementById('searchPanel').style.display    = 'none';
    document.getElementById('wizardSection').style.display  = 'block';
    document.querySelectorAll('.wz-panel').forEach(p => p.classList.remove('active'));
    WZ.step = 3;
    updateProgress(3);
    document.getElementById('step3').classList.add('active');
    loadCityDetails();
    window.scrollTo({ top: 300, behavior: 'smooth' });
  }

</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>