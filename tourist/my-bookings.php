<?php
// =============================================
// My Bookings — Tourist Dashboard
// Smart Tourism KSA
// =============================================
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/translations.php';
require_once __DIR__ . '/../config/database.php';
requireRole('tourist');

$pageTitle = t('tourist_bookings_title');
$bookingStatusCol = bookingStatusColumn($pdo);
$touristID = getUserId();

// --------------------------------------------------
// Action: Cancel a pending booking
// --------------------------------------------------
if (isset($_GET['cancel']) && is_numeric($_GET['cancel'])) {
    $cancelID = intval($_GET['cancel']);
    // Only allow cancel if booking belongs to this tourist and is still 'pending'
    $cancelSet = bookingCancelledSqlSet($pdo, 'b');
    $stmt = $pdo->prepare("
        UPDATE bookings b
        JOIN trips t ON t.id = b.trip_id
        SET {$cancelSet}
        WHERE b.id = ? AND b.tourist_id = ? AND b.{$bookingStatusCol} = 'pending' AND t.start_date > CURDATE()
    ");
    $stmt->execute([$cancelID, $touristID]);
    if ($stmt->rowCount() > 0) {
        setFlash('success', t('tourist_bookings_cancel_ok'));
    } else {
        setFlash('error', t('tourist_bookings_cancel_fail'));
    }
    redirect(baseUrl() . '/tourist/my-bookings.php');
}

// --------------------------------------------------
// Filter: all | upcoming | past
// --------------------------------------------------
$filter = getGet('filter', 'all');
if (!in_array($filter, ['all', 'upcoming', 'past'])) {
    $filter = 'all';
}

$filterSQL = '';
if ($filter === 'upcoming') {
    $filterSQL = "AND t.start_date >= CURDATE()";
} elseif ($filter === 'past') {
    $filterSQL = "AND t.start_date < CURDATE()";
}

// --------------------------------------------------
// Fetch bookings
// --------------------------------------------------
try {
    $titleCol = sqlLocalizedCol($pdo, 'trips', 'title', 't', 'title');
    $locCol   = sqlLocalizedCol($pdo, 'trips', 'location', 't', 'location');
    $catCol   = pdo_has_column($pdo, 'trips', 'category_en')
        ? sqlLocalizedCol($pdo, 'trips', 'category', 't', 'category')
        : 't.category AS category';
    $stmt = $pdo->prepare("
        SELECT
            b.id            AS booking_id,
            b.seats,
            b.booking_date,
            b.{$bookingStatusCol} AS booking_status,
            b.created_at,
            t.id            AS trip_id,
            {$titleCol},
            {$locCol},
            t.title_en,
            t.title_ar,
            t.image,
            {$catCol},
            t.price,
            t.start_date,
            t.end_date,
            t.max_participants,
            t.current_participants,
            g.tourName      AS guide_name
        FROM bookings b
        JOIN trips    t ON t.id       = b.trip_id
        LEFT JOIN tourguide g ON g.tourID = t.guide_id
        WHERE b.tourist_id = ? $filterSQL
        ORDER BY b.created_at DESC
    ");
    $stmt->execute([$touristID]);
    $bookings = $stmt->fetchAll();
} catch (Throwable $e) {
    $bookings = [];
}

require_once __DIR__ . '/../includes/header.php';
?>

<!-- ==================== Scoped Styles ==================== -->
<style>
    /* ---------- Page Banner ---------- */
    .bookings-hero {
        background: linear-gradient(135deg, #0d3b1f 0%, #1a5c2e 55%, #2d7a4a 100%);
        padding: 64px 20px 48px;
        text-align: center;
        position: relative;
        overflow: hidden;
    }

    .bookings-hero::before {
        content: '';
        position: absolute;
        inset: 0;
        background: url('<?php echo photoUrl("بوكينج السايح.jpeg"); ?>') center/cover no-repeat;
        opacity: 0.55;
    }

    .bookings-hero__content {
        position: relative;
        z-index: 1;
    }

    .bookings-hero__eyebrow {
        display: inline-flex;
        align-items: center;
        gap: 8px;
        background: rgba(255, 255, 255, 0.12);
        border: 1px solid rgba(255, 255, 255, 0.22);
        border-radius: 50px;
        padding: 6px 18px;
        color: rgba(255, 255, 255, 0.9);
        font-size: 0.8rem;
        font-weight: 600;
        letter-spacing: 0.08em;
        text-transform: uppercase;
        margin-bottom: 16px;
        backdrop-filter: blur(6px);
    }

    .bookings-hero__title {
        font-family: var(--font-display);
        font-size: clamp(2rem, 5vw, 3rem);
        color: #fff;
        margin-bottom: 10px;
    }

    .bookings-hero__subtitle {
        color: rgba(255, 255, 255, 0.75);
        font-size: 1rem;
        margin: 0 auto;
    }

    /* ---------- Toolbar ---------- */
    .bookings-toolbar {
        display: flex;
        align-items: center;
        justify-content: space-between;
        flex-wrap: wrap;
        gap: 14px;
        margin-bottom: 30px;
    }

    .filter-tabs {
        display: flex;
        gap: 8px;
        flex-wrap: wrap;
    }

    .filter-tab {
        padding: 8px 20px;
        border-radius: 50px;
        border: 1.5px solid #dde8d8;
        background: #fff;
        color: var(--text-light);
        font-family: var(--font-main);
        font-size: 0.85rem;
        font-weight: 600;
        cursor: pointer;
        text-decoration: none;
        transition: all 0.2s ease;
    }

    .filter-tab:hover {
        border-color: var(--primary);
        color: var(--primary);
    }

    .filter-tab.active {
        background: var(--primary);
        border-color: var(--primary);
        color: #fff;
    }

    .bookings-count {
        font-size: 0.88rem;
        color: var(--text-light);
    }

    .bookings-count strong {
        color: var(--text-dark);
    }

    /* ---------- Booking Card ---------- */
    .booking-card {
        background: #fff;
        border-radius: 18px;
        box-shadow: 0 4px 20px rgba(0, 0, 0, 0.07);
        display: flex;
        gap: 0;
        overflow: hidden;
        transition: transform 0.25s ease, box-shadow 0.25s ease;
        margin-bottom: 22px;
    }

    .booking-card:hover {
        transform: translateY(-4px);
        box-shadow: 0 12px 40px rgba(0, 0, 0, 0.12);
    }

    /* Image */
    .booking-card__img {
        width: 220px;
        min-height: 180px;
        flex-shrink: 0;
        object-fit: cover;
        display: block;
    }

    .booking-card__img-placeholder {
        width: 220px;
        min-height: 180px;
        flex-shrink: 0;
        background: var(--bg-light);
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 3rem;
        color: var(--text-light);
    }

    /* Body */
    .booking-card__body {
        flex: 1;
        padding: 22px 24px;
        display: flex;
        flex-direction: column;
        gap: 10px;
    }

    .booking-card__header {
        display: flex;
        align-items: flex-start;
        justify-content: space-between;
        gap: 12px;
        flex-wrap: wrap;
    }

    .booking-card__title {
        font-family: var(--font-display);
        font-size: 1.2rem;
        color: var(--primary-dark);
        line-height: 1.3;
        margin: 0;
    }

    .booking-card__meta {
        display: flex;
        flex-wrap: wrap;
        gap: 14px;
    }

    .booking-card__meta-item {
        display: flex;
        align-items: center;
        gap: 6px;
        font-size: 0.84rem;
        color: var(--text-light);
    }

    .booking-card__meta-item i {
        color: var(--primary);
        font-size: 0.8rem;
        width: 14px;
    }

    /* Status badge */
    .booking-status {
        display: inline-flex;
        align-items: center;
        gap: 5px;
        padding: 5px 14px;
        border-radius: 50px;
        font-size: 0.75rem;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.06em;
        white-space: nowrap;
    }

    .booking-status--pending {
        background: #fef3c7;
        color: #92400e;
    }

    .booking-status--confirmed {
        background: #d1fae5;
        color: #065f46;
    }

    .booking-status--cancelled {
        background: #f3f4f6;
        color: #6b7280;
    }

    /* Actions */
    .booking-card__actions {
        margin-top: auto;
        display: flex;
        gap: 10px;
        flex-wrap: wrap;
        align-items: center;
        padding-top: 10px;
        border-top: 1px solid #f0f0f0;
    }

    .booking-card__booked-date {
        font-size: 0.78rem;
        color: var(--text-light);
        margin-left: auto;
    }

    /* Empty state */
    .bookings-empty {
        text-align: center;
        padding: 80px 20px;
        color: var(--text-light);
    }

    .bookings-empty i {
        font-size: 4rem;
        opacity: 0.25;
        display: block;
        margin-bottom: 20px;
        color: var(--primary);
    }

    .bookings-empty h3 {
        font-family: var(--font-display);
        font-size: 1.5rem;
        color: var(--text-dark);
        margin-bottom: 10px;
    }

    .bookings-empty p {
        font-size: 0.95rem;
        margin-bottom: 24px;
    }

    /* Responsive */
    @media (max-width: 700px) {
        .booking-card {
            flex-direction: column;
        }

        .booking-card__img,
        .booking-card__img-placeholder {
            width: 100%;
            min-height: 160px;
        }

        .booking-card__header {
            flex-direction: column;
        }

        .bookings-toolbar {
            flex-direction: column;
            align-items: flex-start;
        }
    }
</style>

<!-- ==================== Hero ==================== -->
<div class="bookings-hero">
    <div class="bookings-hero__content">
        <div class="bookings-hero__eyebrow">
            <i class="fas fa-ticket-alt"></i> <?php echo t('tourist_bookings_eyebrow'); ?>
        </div>
        <h1 class="bookings-hero__title"><?php echo t('tourist_bookings_title'); ?></h1>
        <p class="bookings-hero__subtitle"><?php echo t('tourist_bookings_sub'); ?></p>
    </div>
</div>

<!-- ==================== Main Content ==================== -->
<section class="section">
    <div class="container">

        <!-- Back button -->
        <div class="mb-30">
            <a href="<?php echo $base; ?>/tourist/index.php" class="btn btn-outline btn-sm">
                <i class="fas fa-arrow-<?php echo isArabic() ? 'right' : 'left'; ?>"></i> <?php echo t('dash_back'); ?>
            </a>
        </div>

        <?php displayFlash(); ?>

        <!-- Toolbar: filters + count -->
        <div class="bookings-toolbar">
            <div class="filter-tabs">
                <a href="?filter=all" class="filter-tab <?php echo $filter === 'all' ? 'active' : ''; ?>">
                    <i class="fas fa-list"></i> <?php echo t('tourist_bookings_filter_all'); ?>
                </a>
                <a href="?filter=upcoming" class="filter-tab <?php echo $filter === 'upcoming' ? 'active' : ''; ?>">
                    <i class="fas fa-calendar-check"></i> <?php echo t('tourist_bookings_filter_upcoming'); ?>
                </a>
                <a href="?filter=past" class="filter-tab <?php echo $filter === 'past' ? 'active' : ''; ?>">
                    <i class="fas fa-history"></i> <?php echo t('tourist_bookings_filter_past'); ?>
                </a>
            </div>
            <p class="bookings-count">
                <?php echo count($bookings) === 1
                    ? sprintf(t('tourist_bookings_count'), count($bookings))
                    : sprintf(t('tourist_bookings_count_plural'), count($bookings)); ?>
            </p>
        </div>

        <!-- Booking cards -->
        <?php if (empty($bookings)): ?>
            <div class="bookings-empty">
                <i class="fas fa-ticket-alt"></i>
                <h3><?php echo t('tourist_bookings_empty_title'); ?></h3>
                <p><?php echo t('tourist_bookings_empty_sub'); ?></p>
                <a href="<?php echo $base; ?>/trips.php" class="btn btn-primary">
                    <i class="fas fa-compass"></i> <?php echo t('tourist_bookings_explore'); ?>
                </a>
            </div>

        <?php else: ?>
            <?php
            $catIcons = [
                'Cultural' => 'fa-landmark',
                'Adventure' => 'fa-mountain',
                'Historical' => 'fa-chess-rook',
                'Nature' => 'fa-tree',
                'Desert' => 'fa-sun',
                'Entertainment' => 'fa-star',
            ];
            foreach ($bookings as $b):
                $tripImgDir = __DIR__ . '/../uploads/trips/' . $b['image'];
                $imageUrl = !empty($b['image']) && file_exists($tripImgDir)
                    ? $base . '/uploads/trips/' . htmlspecialchars($b['image'])
                    : null;
                $catLabel = translateField($b, 'category');
                $catIcon = tripCategoryIcon($b);
                $today = date('Y-m-d');
                $isUpcoming = $b['start_date'] > $today;
                $canCancel = ($b['booking_status'] === 'pending') && $isUpcoming;

                $statusBadgeClass = match ($b['booking_status']) {
                    'confirmed' => 'booking-status--confirmed',
                    'cancelled' => 'booking-status--cancelled',
                    default => 'booking-status--pending',
                };
                $statusIcon = match ($b['booking_status']) {
                    'confirmed' => 'fa-check-circle',
                    'cancelled' => 'fa-times-circle',
                    default => 'fa-clock',
                };
                $statusLabel = guideBookingStatusLabel($b['booking_status']);
                $tripTitle = translateField($b, 'title');
                $tripLocation = translateField($b, 'location');
                ?>
                <div class="booking-card">
                    <!-- Trip image -->
                    <?php if ($imageUrl): ?>
                        <img src="<?php echo $imageUrl; ?>" alt="<?php echo htmlspecialchars($tripTitle); ?>"
                            class="booking-card__img">
                    <?php else: ?>
                        <div class="booking-card__img-placeholder">
                            <i class="fas <?php echo $catIcon; ?>"></i>
                        </div>
                    <?php endif; ?>

                    <!-- Body -->
                    <div class="booking-card__body">
                        <div class="booking-card__header">
                            <h3 class="booking-card__title">
                                <?php echo htmlspecialchars($tripTitle); ?>
                            </h3>
                            <span class="booking-status <?php echo $statusBadgeClass; ?>">
                                <i class="fas <?php echo $statusIcon; ?>"></i>
                                <?php echo $statusLabel; ?>
                            </span>
                        </div>

                        <div class="booking-card__meta">
                            <span class="booking-card__meta-item">
                                <i class="fas fa-map-marker-alt"></i>
                                <?php echo htmlspecialchars($tripLocation); ?>
                            </span>
                            <span class="booking-card__meta-item">
                                <i class="fas fa-calendar-alt"></i>
                                <?php echo date('d M Y', strtotime($b['start_date'])); ?>
                                &rarr;
                                <?php echo date('d M Y', strtotime($b['end_date'])); ?>
                            </span>
                            <?php if (!empty($b['guide_name'])): ?>
                                <span class="booking-card__meta-item">
                                    <i class="fas fa-user-tie"></i>
                                    <?php echo t('tourist_bookings_guide'); ?>: <?php echo htmlspecialchars($b['guide_name']); ?>
                                </span>
                            <?php endif; ?>
                            <span class="booking-card__meta-item">
                                <i class="fas fa-users"></i>
                                <?php echo (int) $b['seats'] === 1
                                    ? sprintf(t('tourist_bookings_seats'), (int) $b['seats'])
                                    : sprintf(t('tourist_bookings_seats_plural'), (int) $b['seats']); ?>
                            </span>
                            <span class="booking-card__meta-item">
                                <i class="fas fa-chair"></i>
                                <?php $remaining = max(0, $b['max_participants'] - $b['current_participants']); ?>
                                <?php echo $remaining === 1
                                    ? sprintf(t('tourist_bookings_remaining'), $remaining)
                                    : sprintf(t('tourist_bookings_remaining_plural'), $remaining); ?>
                            </span>
                            <span class="booking-card__meta-item">
                                <i class="fas fa-tag"></i>
                                <?php echo sprintf(t('tourist_bookings_price_per'), number_format($b['price'], 2)); ?>
                            </span>
                        </div>

                        <!-- Actions row -->
                        <div class="booking-card__actions">
                            <a href="<?php echo $base; ?>/trip-details.php?id=<?php echo (int) $b['trip_id']; ?>"
                                class="btn btn-outline btn-sm">
                                <i class="fas fa-eye"></i> <?php echo t('tourist_bookings_view_trip'); ?>
                            </a>

                            <?php if ($canCancel): ?>
                                <a href="?cancel=<?php echo (int) $b['booking_id']; ?>" class="btn btn-danger btn-sm"
                                    onclick="return confirm(<?php echo json_encode(t('tourist_bookings_cancel_confirm')); ?>);">
                                    <i class="fas fa-times"></i> <?php echo t('tourist_bookings_cancel'); ?>
                                </a>
                            <?php endif; ?>

                            <span class="booking-card__booked-date">
                                <i class="fas fa-calendar-plus"></i>
                                <?php echo sprintf(t('tourist_bookings_booked_on'), formatDate($b['booking_date'])); ?>
                            </span>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>

    </div>
</section>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>