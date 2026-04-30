<?php
// =============================================
// Trips Exploration Page – Smart Tourism KSA
// =============================================
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/config/database.php';

$pageTitle = 'Explore Trips';
$pageDesc  = 'Discover and join amazing trips across Saudi Arabia with expert local guides.';

// Initial server-side load (all trips, no filters)
try {
    $stmt = $pdo->query("
        SELECT t.*, g.tourName AS guide_name, g.tourPhoto AS guide_photo
        FROM trips t
        LEFT JOIN tourguide g ON g.tourID = t.guide_id
        WHERE t.status_moderation = 'approved'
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
/* ---------- Hero Banner ---------- */
.trips-hero {
    background: linear-gradient(135deg, #0d3b1f 0%, #1a5c2e 50%, #2d7a4a 100%);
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
    background: rgba(255,255,255,0.12);
    border: 1px solid rgba(255,255,255,0.25);
    border-radius: 50px;
    padding: 6px 18px;
    color: rgba(255,255,255,0.9);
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
    color: rgba(255,255,255,0.8);
    max-width: 520px;
    margin: 0 auto;
}

/* ---------- Filter Bar ---------- */
.trips-filter-bar {
    background: #fff;
    border-radius: 20px;
    box-shadow: 0 8px 40px rgba(0,0,0,0.12);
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
    box-shadow: 0 0 0 3px rgba(26,92,46,0.1);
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

.status-btn[data-status="upcoming"].active { background: #2563eb; border-color: #2563eb; }
.status-btn[data-status="active"].active   { background: #16a34a; border-color: #16a34a; }
.status-btn[data-status="finished"].active { background: #6b7280; border-color: #6b7280; }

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
    box-shadow: 0 4px 20px rgba(0,0,0,0.07);
    transition: transform 0.3s ease, box-shadow 0.3s ease;
    display: flex;
    flex-direction: column;
    cursor: pointer;
    text-decoration: none;
    color: inherit;
}

.trip-card:hover {
    transform: translateY(-6px);
    box-shadow: 0 16px 48px rgba(0,0,0,0.14);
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

.trip-badge--upcoming { background: rgba(37,99,235,0.88); color: #fff; }
.trip-badge--active   { background: rgba(22,163,74,0.88);  color: #fff; }
.trip-badge--finished { background: rgba(107,114,128,0.88); color: #fff; }

.trip-badge--category {
    background: rgba(0,0,0,0.55);
    color: rgba(255,255,255,0.92);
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

.trip-card__countdown i { color: var(--primary); }
.trip-card__countdown.finished { color: var(--text-light); background: #f5f5f5; }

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
    box-shadow: 0 6px 18px rgba(26,92,46,0.28);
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
    .trips-grid              { grid-template-columns: repeat(2, 1fr); gap: 22px; }
    .trips-filter-bar        { flex-direction: column; }
    .filter-group            { min-width: 100%; }
}

@media (max-width: 639px) {
    .trips-grid              { grid-template-columns: 1fr; gap: 18px; }
    .trips-hero              { padding: 60px 16px 50px; }
    .trips-filter-bar        { padding: 18px 18px; margin: -24px 12px 32px; }
    .status-btn              { padding: 8px 14px; font-size: 0.8rem; }
}
</style>

<!-- ==================== Hero ==================== -->
<div class="trips-hero">
    <div class="trips-hero__content">
        <div class="trips-hero__eyebrow">
            <i class="fas fa-compass"></i>
            Saudi Arabia
        </div>
        <h1 class="trips-hero__title">Explore Trips</h1>
        <p class="trips-hero__subtitle">Discover and join amazing trips across Saudi Arabia</p>
    </div>
</div>

<!-- ==================== Filter Bar ==================== -->
<section class="section" style="padding-top: 0;">
    <div class="container">

        <div class="trips-filter-bar" id="trips-filter-bar">
            <!-- Search -->
            <div class="filter-group" style="flex: 2;">
                <label for="trip-search"><i class="fas fa-search"></i> Search</label>
                <div class="filter-search-wrap">
                    <i class="fas fa-search"></i>
                    <input type="text"
                           id="trip-search"
                           class="filter-input"
                           placeholder="Search trips..."
                           autocomplete="off">
                </div>
            </div>

            <!-- Category -->
            <div class="filter-group">
                <label for="trip-category"><i class="fas fa-tag"></i> Category</label>
                <select id="trip-category" class="filter-select">
                    <option value="">All Categories</option>
                    <option value="Cultural">Cultural</option>
                    <option value="Adventure">Adventure</option>
                    <option value="Historical">Historical</option>
                    <option value="Nature">Nature</option>
                    <option value="Desert">Desert</option>
                    <option value="Entertainment">Entertainment</option>
                </select>
            </div>

            <!-- Status -->
            <div class="filter-group">
                <label>Status</label>
                <div class="filter-status">
                    <button class="status-btn active" data-status="">All</button>
                    <button class="status-btn" data-status="upcoming">Upcoming</button>
                    <button class="status-btn" data-status="active">Active</button>
                    <button class="status-btn" data-status="finished">Finished</button>
                </div>
            </div>
        </div>

        <!-- Result count -->
        <div class="trips-meta">
            <p class="trips-meta__count" id="trips-count">
                Showing <strong id="trips-count-num"><?php echo count($initialTrips); ?></strong> trip<?php echo count($initialTrips) !== 1 ? 's' : ''; ?>
            </p>
        </div>

        <!-- Grid -->
        <div class="trips-grid" id="trips-grid">
            <?php
            // Server-side render on first load
            foreach ($initialTrips as $trip):
                $today      = date('Y-m-d');
                $startDate  = $trip['start_date'];
                $endDate    = $trip['end_date'];
                $status     = ($startDate > $today) ? 'upcoming' : (($endDate < $today) ? 'finished' : 'active');
                $pct        = $trip['max_participants'] > 0
                                ? min(100, round($trip['current_participants'] / $trip['max_participants'] * 100))
                                : 0;
                $imageUrl   = !empty($trip['image'])
                                ? $base . '/uploads/trips/' . $trip['image']
                                : null;
                // Countdown
                $startTs = strtotime($startDate);
                $endTs   = strtotime($endDate) + 86400;
                $nowTs   = time();
                $diffSec = ($status === 'upcoming') ? max(0, $startTs - $nowTs) : (($status === 'active') ? max(0, $endTs - $nowTs) : 0);
                $days    = floor($diffSec / 86400);
                $hours   = floor(($diffSec % 86400) / 3600);
                $statusLabels = ['upcoming' => 'Upcoming', 'active' => 'Active', 'finished' => 'Finished'];
                $countdownLabel = ($status === 'upcoming') ? 'Starts in' : (($status === 'active') ? 'Ends in' : '');
                $countdownText  = ($status === 'finished') ? 'Trip completed'
                                 : (($days > 0) ? $days . ' day' . ($days !== 1 ? 's' : '') : $hours . ' hour' . ($hours !== 1 ? 's' : ''));
            ?>
            <a href="<?php echo $base; ?>/trip-details.php?id=<?php echo (int)$trip['id']; ?>" class="trip-card">

                <!-- Image -->
                <div class="trip-card__img-wrap">
                    <?php if ($imageUrl): ?>
                        <img src="<?php echo htmlspecialchars($imageUrl); ?>" alt="<?php echo htmlspecialchars($trip['title']); ?>" loading="lazy">
                    <?php else: ?>
                        <div class="trip-card__img-placeholder">
                            <?php
                            $icons = ['Cultural'=>'fa-landmark','Adventure'=>'fa-mountain','Historical'=>'fa-chess-rook','Nature'=>'fa-tree','Desert'=>'fa-sun','Entertainment'=>'fa-star'];
                            $icon = $icons[$trip['category']] ?? 'fa-route';
                            ?>
                            <i class="fas <?php echo $icon; ?>"></i>
                        </div>
                    <?php endif; ?>

                    <div class="trip-card__badges">
                        <span class="trip-badge trip-badge--<?php echo $status; ?>">
                            <i class="fas <?php echo $status === 'upcoming' ? 'fa-clock' : ($status === 'active' ? 'fa-circle' : 'fa-check'); ?>"></i>
                            <?php echo $statusLabels[$status]; ?>
                        </span>
                        <span class="trip-badge trip-badge--category">
                            <?php echo htmlspecialchars($trip['category']); ?>
                        </span>
                    </div>
                </div>

                <!-- Body -->
                <div class="trip-card__body">
                    <h2 class="trip-card__title"><?php echo htmlspecialchars($trip['title']); ?></h2>

                    <div class="trip-card__meta">
                        <div class="trip-card__meta-row">
                            <i class="fas fa-map-marker-alt"></i>
                            <span>📍 <?php echo htmlspecialchars($trip['location']); ?></span>
                        </div>
                        <?php if (!empty($trip['guide_name'])): ?>
                        <div class="trip-card__meta-row">
                            <i class="fas fa-user-tie"></i>
                            <span>Guide: <?php echo htmlspecialchars($trip['guide_name']); ?></span>
                        </div>
                        <?php endif; ?>
                        <div class="trip-card__meta-row">
                            <i class="fas fa-tag"></i>
                            <span class="price" data-price="<?php echo $trip['price']; ?>"><?php echo number_format($trip['price'], 2); ?> SAR</span>
                        </div>
                    </div>

                    <!-- Participants -->
                    <div class="trip-card__participants">
                        <div class="participants-bar">
                            <div class="participants-bar__fill" style="width: <?php echo $pct; ?>%;"></div>
                        </div>
                        <span class="participants-label">
                            👥 <?php echo $trip['current_participants']; ?> / <?php echo $trip['max_participants']; ?> participants
                        </span>
                    </div>

                    <!-- Countdown -->
                    <div class="trip-card__countdown<?php echo $status === 'finished' ? ' finished' : ''; ?>"
                         data-countdown="<?php echo $diffSec; ?>"
                         data-status="<?php echo $status; ?>"
                         data-label="<?php echo $countdownLabel; ?>">
                        <i class="fas <?php echo $status === 'finished' ? 'fa-flag-checkered' : 'fa-hourglass-half'; ?>"></i>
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
                        <i class="fas fa-arrow-right"></i> View Trip
                    </span>
                </div>

            </a>
            <?php endforeach; ?>

            <?php if (empty($initialTrips)): ?>
            <div class="trips-empty">
                <i class="fas fa-map-marked-alt"></i>
                <h3>No trips found</h3>
                <p>Try adjusting your filters to see more results.</p>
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

    var BASE_URL = '<?php echo $base; ?>';

    // ---- DOM refs ----
    var searchInput  = document.getElementById('trip-search');
    var categorySel  = document.getElementById('trip-category');
    var statusBtns   = document.querySelectorAll('.status-btn');
    var grid         = document.getElementById('trips-grid');
    var countEl      = document.getElementById('trips-count-num');

    var currentStatus   = '';
    var debounceTimer   = null;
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
        if (searchInput.value.trim())  params.set('search',   searchInput.value.trim());
        if (categorySel.value)          params.set('category', categorySel.value);
        if (currentStatus)              params.set('status',   currentStatus);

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
        'Cultural':      'fa-landmark',
        'Adventure':     'fa-mountain',
        'Historical':    'fa-chess-rook',
        'Nature':        'fa-tree',
        'Desert':        'fa-sun',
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
                parentEl.innerHTML = 'Showing <strong id="trips-count-num">' + trips.length + '</strong> trip' + (trips.length !== 1 ? 's' : '');
                countEl = document.getElementById('trips-count-num');
            }
        }

        if (!trips.length) {
            grid.innerHTML = '<div class="trips-empty"><i class="fas fa-map-marked-alt"></i><h3>No trips found</h3><p>Try adjusting your filters to see more results.</p></div>';
            return;
        }

        var html = '';
        trips.forEach(function (trip) {
            var status = trip.status;
            var statusLabels = { upcoming: 'Upcoming', active: 'Active', finished: 'Finished' };
            var statusIcons  = { upcoming: 'fa-clock', active: 'fa-circle', finished: 'fa-check' };
            var pct = trip.max_participants > 0
                ? Math.min(100, Math.round(trip.current_participants / trip.max_participants * 100))
                : 0;

            var imgHtml = trip.image_url
                ? '<img src="' + esc(trip.image_url) + '" alt="' + esc(trip.title) + '" loading="lazy">'
                : '<div class="trip-card__img-placeholder"><i class="fas ' + (catIcons[trip.category] || 'fa-route') + '"></i></div>';

            var countdown = trip.countdown_seconds || 0;
            var cdLabel   = trip.countdown_label   || '';
            var cdText    = formatCountdown(countdown);
            var cdFinished = (status === 'finished') ? ' finished' : '';
            var cdIcon    = (status === 'finished') ? 'fa-flag-checkered' : 'fa-hourglass-half';

            var guideRow = trip.guide_name
                ? '<div class="trip-card__meta-row"><i class="fas fa-user-tie"></i><span>Guide: ' + esc(trip.guide_name) + '</span></div>'
                : '';

            html += '<a href="' + BASE_URL + '/trip-details.php?id=' + parseInt(trip.id) + '" class="trip-card">'
                + '<div class="trip-card__img-wrap">'
                +   imgHtml
                +   '<div class="trip-card__badges">'
                +     '<span class="trip-badge trip-badge--' + status + '"><i class="fas ' + statusIcons[status] + '"></i> ' + statusLabels[status] + '</span>'
                +     '<span class="trip-badge trip-badge--category">' + esc(trip.category) + '</span>'
                +   '</div>'
                + '</div>'
                + '<div class="trip-card__body">'
                +   '<h2 class="trip-card__title">' + esc(trip.title) + '</h2>'
                +   '<div class="trip-card__meta">'
                +     '<div class="trip-card__meta-row"><i class="fas fa-map-marker-alt"></i><span>📍 ' + esc(trip.location) + '</span></div>'
                +     guideRow
                +     '<div class="trip-card__meta-row"><i class="fas fa-tag"></i><span class="price" data-price="' + trip.price + '">' + parseFloat(trip.price).toFixed(2) + ' SAR</span></div>'
                +   '</div>'
                +   '<div class="trip-card__participants">'
                +     '<div class="participants-bar"><div class="participants-bar__fill" style="width:' + pct + '%;"></div></div>'
                +     '<span class="participants-label">👥 ' + trip.current_participants + ' / ' + trip.max_participants + ' participants</span>'
                +   '</div>'
                +   '<div class="trip-card__countdown' + cdFinished + '" id="cd-' + trip.id + '" data-countdown="' + countdown + '" data-status="' + status + '" data-label="' + cdLabel + '">'
                +     '<i class="fas ' + cdIcon + '"></i>'
                +     '<span class="countdown-text">' + (status !== 'finished' ? cdLabel + ': ' : '') + cdText + '</span>'
                +   '</div>'
                + '</div>'
                + '<div class="trip-card__footer">'
                +   '<span class="trip-card__btn"><i class="fas fa-arrow-right"></i> View Trip</span>'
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
                if (textEl) textEl.textContent = 'Starting now!';
                return;
            }
            if (textEl) {
                textEl.textContent = (status !== 'finished' ? label + ': ' : '') + formatCountdown(remaining);
            }
        }, 1000);
    }

    // ---- Also start countdowns on initial SSR cards ----
    document.querySelectorAll('.trip-card__countdown[data-countdown]').forEach(function (el) {
        var sec    = parseInt(el.dataset.countdown, 10) || 0;
        var status = el.dataset.status || '';
        var label  = el.dataset.label  || '';
        var tripId = el.id ? el.id.replace('cd-', '') : null;
        if (sec > 0 && tripId) startCountdown(tripId, sec, label, status);
    });

    function formatCountdown(sec) {
        if (sec <= 0) return 'Starting now!';
        var d = Math.floor(sec / 86400);
        var h = Math.floor((sec % 86400) / 3600);
        var m = Math.floor((sec % 3600) / 60);
        if (d > 0) return d + ' day' + (d !== 1 ? 's' : '') + (h > 0 ? ', ' + h + 'h' : '');
        if (h > 0) return h + ' hour' + (h !== 1 ? 's' : '') + (m > 0 ? ', ' + m + 'min' : '');
        return m + ' min';
    }

    function esc(str) {
        var d = document.createElement('div');
        d.appendChild(document.createTextNode(str || ''));
        return d.innerHTML;
    }

}());
</script>
