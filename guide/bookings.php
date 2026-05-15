<?php
// =============================================
// Guide — Trip Bookings Management
// Handles both: new `bookings` table (trips system)
//               + legacy bookingtrip (grouptrip system)
// Smart Tourism KSA
// =============================================
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/translations.php';
require_once __DIR__ . '/../config/database.php';
requireRole('guide');

$pageTitle = t('guide_bookings_title');
$guideID = getUserId();
$bookingStatusCol = bookingStatusColumn($pdo);

// --------------------------------------------------
// Action: Update booking status (new `bookings` table)
// --------------------------------------------------
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['booking_id'], $_POST['new_status'])) {
    $bookingID = intval($_POST['booking_id']);
    $newStatus = $_POST['new_status'];
    if (in_array($newStatus, ['confirmed', 'cancelled'])) {
        // Only allow update if booking belongs to a trip assigned to this guide
        $statusSet = bookingStatusSqlSet($pdo, $newStatus, 'b');
        $upd = $pdo->prepare("
            UPDATE bookings b
            JOIN trips t ON t.id = b.trip_id
            SET {$statusSet}
            WHERE b.id = ? AND t.guide_id = ?
        ");
        $upd->execute([$bookingID, $guideID]);
        if ($upd->rowCount() > 0) {
            setFlash('success', sprintf(t('guide_bookings_updated'), guideBookingStatusLabel($newStatus)));
        }
    }
    redirect(baseUrl() . '/guide/bookings.php');
}

// --------------------------------------------------
// Fetch new bookings (trips table)
// --------------------------------------------------
try {
    $titleCol = sqlLocalizedCol($pdo, 'trips', 'title', 't', 'trip_title');
    $locCol   = sqlLocalizedCol($pdo, 'trips', 'location', 't', 'location');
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
            t.start_date,
            t.end_date,
            t.price,
            t.image,
            t.category_en,
            t.category_ar,
            t.max_participants,
            t.current_participants,
            tourist.touristName  AS tourist_name,
            tourist.touristEmail AS tourist_email
        FROM bookings b
        JOIN trips   t       ON t.id          = b.trip_id
        JOIN tourist          ON tourist.touristID = b.tourist_id
        WHERE t.guide_id = ?
        ORDER BY b.created_at DESC
    ");
    $stmt->execute([$guideID]);
    $newBookings = $stmt->fetchAll();
} catch (Throwable $e) {
    $newBookings = [];
}

// --------------------------------------------------
// Pending counts for badges
// --------------------------------------------------
$pendingCount = count(array_filter($newBookings, fn($b) => $b['booking_status'] === 'pending'));

require_once __DIR__ . '/../includes/header.php';
?>

<style>
    /* ---------- Hero ---------- */
    .gbk-hero {
        background: linear-gradient(135deg, #0d3b1f 0%, #1a5c2e 55%, #2d7a4a 100%);
        padding: 60px 20px 44px;
        text-align: center;
        position: relative;
        overflow: hidden;
    }

    .gbk-hero::before {
        content: '';
        position: absolute;
        inset: 0;
        background: url('<?php echo photoUrl("تريب بوكينج.jpeg"); ?>') center/cover no-repeat;
        opacity: 0.55;
    }

    .gbk-hero__content {
        position: relative;
        z-index: 1;
    }

    .gbk-hero__eyebrow {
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
        margin-bottom: 14px;
        backdrop-filter: blur(6px);
    }

    .gbk-hero__title {
        font-family: var(--font-display);
        font-size: clamp(1.9rem, 4vw, 2.8rem);
        color: #fff;
        margin-bottom: 8px;
    }

    .gbk-hero__subtitle {
        color: rgba(255, 255, 255, 0.75);
        font-size: 0.95rem;
    }

    /* ---------- Stats strip ---------- */
    .gbk-stats {
        display: flex;
        gap: 16px;
        flex-wrap: wrap;
        margin-bottom: 28px;
    }

    .gbk-stat {
        background: #fff;
        border-radius: 14px;
        padding: 16px 24px;
        box-shadow: 0 3px 14px rgba(0, 0, 0, 0.07);
        display: flex;
        align-items: center;
        gap: 12px;
        flex: 1;
        min-width: 140px;
    }

    .gbk-stat__icon {
        width: 44px;
        height: 44px;
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 1.2rem;
    }

    .gbk-stat__icon--pending {
        background: #fef3c7;
        color: #92400e;
    }

    .gbk-stat__icon--confirmed {
        background: #d1fae5;
        color: #065f46;
    }

    .gbk-stat__icon--total {
        background: var(--bg-light);
        color: var(--primary);
    }

    .gbk-stat__num {
        font-size: 1.6rem;
        font-weight: 700;
        color: var(--primary-dark);
        line-height: 1;
    }

    .gbk-stat__label {
        font-size: 0.78rem;
        color: var(--text-light);
        font-weight: 500;
    }

    /* ---------- Table ---------- */
    .gbk-table-wrap {
        background: #fff;
        border-radius: 18px;
        box-shadow: 0 4px 20px rgba(0, 0, 0, 0.07);
        overflow: hidden;
    }

    .gbk-table {
        width: 100%;
        border-collapse: collapse;
        font-size: 0.87rem;
    }

    .gbk-table thead th {
        background: var(--primary);
        color: #fff;
        padding: 14px 16px;
        text-align: left;
        font-weight: 600;
        font-size: 0.78rem;
        text-transform: uppercase;
        letter-spacing: 0.06em;
        white-space: nowrap;
    }

    .gbk-table tbody tr {
        border-bottom: 1px solid #f0f0f0;
        transition: background 0.15s;
    }

    .gbk-table tbody tr:last-child {
        border: none;
    }

    .gbk-table tbody tr:hover {
        background: #fafdf8;
    }

    .gbk-table td {
        padding: 14px 16px;
        vertical-align: middle;
        color: var(--text-dark);
    }

    /* trip thumbnail */
    .gbk-thumb {
        width: 52px;
        height: 42px;
        border-radius: 8px;
        object-fit: cover;
        display: block;
    }

    .gbk-thumb-placeholder {
        width: 52px;
        height: 42px;
        border-radius: 8px;
        background: var(--bg-light);
        display: flex;
        align-items: center;
        justify-content: center;
        color: var(--text-light);
        font-size: 1.1rem;
    }

    /* status badge */
    .gbk-badge {
        display: inline-flex;
        align-items: center;
        gap: 5px;
        padding: 4px 12px;
        border-radius: 50px;
        font-size: 0.72rem;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.05em;
        white-space: nowrap;
    }

    .gbk-badge--pending {
        background: #fef3c7;
        color: #92400e;
    }

    .gbk-badge--confirmed {
        background: #d1fae5;
        color: #065f46;
    }

    .gbk-badge--cancelled {
        background: #f3f4f6;
        color: #6b7280;
    }

    /* action form */
    .gbk-actions {
        display: flex;
        gap: 6px;
        flex-wrap: wrap;
    }

    /* empty state */
    .gbk-empty {
        text-align: center;
        padding: 60px 20px;
        color: var(--text-light);
    }

    .gbk-empty i {
        font-size: 3rem;
        opacity: 0.25;
        display: block;
        margin-bottom: 16px;
        color: var(--primary);
    }

    .gbk-empty h3 {
        font-family: var(--font-display);
        font-size: 1.3rem;
        color: var(--text-dark);
        margin-bottom: 6px;
    }

    /* responsive */
    @media (max-width: 768px) {
        .gbk-table thead {
            display: none;
        }

        .gbk-table tbody tr {
            display: block;
            padding: 14px;
            border-radius: 14px;
            margin-bottom: 12px;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.06);
        }

        .gbk-table td {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 6px 0;
            border: none;
        }

        .gbk-table td::before {
            content: attr(data-label);
            font-weight: 600;
            font-size: 0.77rem;
            color: var(--text-light);
            flex-shrink: 0;
        }
    }
</style>

<!-- Hero -->
<div class="gbk-hero">
    <div class="gbk-hero__content">
        <div class="gbk-hero__eyebrow"><i class="fas fa-user-tie"></i> <?php echo t('guide_bookings_eyebrow'); ?></div>
        <h1 class="gbk-hero__title"><?php echo t('guide_bookings_title'); ?></h1>
        <p class="gbk-hero__subtitle"><?php echo t('guide_bookings_sub'); ?></p>
    </div>
</div>

<section class="section">
    <div class="container">

        <!-- Back -->
        <div class="mb-30">
            <a href="<?php echo $base; ?>/guide/index.php" class="btn btn-outline btn-sm">
                <i class="fas fa-arrow-<?php echo isArabic() ? 'right' : 'left'; ?>"></i> <?php echo t('dash_back'); ?>
            </a>
        </div>

        <?php displayFlash(); ?>

        <!-- Stats strip -->
        <?php
        $confirmedCount = count(array_filter($newBookings, fn($b) => $b['booking_status'] === 'confirmed'));
        ?>
        <div class="gbk-stats">
            <div class="gbk-stat">
                <div class="gbk-stat__icon gbk-stat__icon--total"><i class="fas fa-ticket-alt"></i></div>
                <div>
                    <div class="gbk-stat__num"><?php echo count($newBookings); ?></div>
                    <div class="gbk-stat__label"><?php echo t('guide_bookings_total'); ?></div>
                </div>
            </div>
            <div class="gbk-stat">
                <div class="gbk-stat__icon gbk-stat__icon--pending"><i class="fas fa-clock"></i></div>
                <div>
                    <div class="gbk-stat__num"><?php echo $pendingCount; ?></div>
                    <div class="gbk-stat__label"><?php echo t('guide_bookings_pending'); ?></div>
                </div>
            </div>
            <div class="gbk-stat">
                <div class="gbk-stat__icon gbk-stat__icon--confirmed"><i class="fas fa-check-circle"></i></div>
                <div>
                    <div class="gbk-stat__num"><?php echo $confirmedCount; ?></div>
                    <div class="gbk-stat__label"><?php echo t('guide_bookings_confirmed'); ?></div>
                </div>
            </div>
        </div>

        <!-- Bookings table -->
        <div class="gbk-table-wrap">
            <?php if (empty($newBookings)): ?>
                <div class="gbk-empty">
                    <i class="fas fa-ticket-alt"></i>
                    <h3><?php echo t('guide_bookings_empty_title'); ?></h3>
                    <p><?php echo t('guide_bookings_empty_sub'); ?></p>
                </div>
            <?php else: ?>
                <table class="gbk-table">
                    <thead>
                        <tr>
                            <th></th>
                            <th><?php echo t('guide_bookings_col_trip'); ?></th>
                            <th><?php echo t('guide_bookings_col_tourist'); ?></th>
                            <th><?php echo t('guide_bookings_col_dates'); ?></th>
                            <th><?php echo t('guide_bookings_col_seats'); ?></th>
                            <th><?php echo t('guide_bookings_col_booked'); ?></th>
                            <th><?php echo t('guide_bookings_col_status'); ?></th>
                            <th><?php echo t('guide_bookings_col_actions'); ?></th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        foreach ($newBookings as $b):
                            $imgPath = __DIR__ . '/../uploads/trips/' . $b['image'];
                            $imgUrl = !empty($b['image']) && file_exists($imgPath)
                                ? $base . '/uploads/trips/' . htmlspecialchars($b['image'])
                                : null;
                            $catIcon = tripCategoryIcon($b);
                            $tripTitle = !empty($b['trip_title']) ? $b['trip_title'] : translateField($b, 'title');
                            $tripLoc = !empty($b['location']) ? $b['location'] : translateField($b, 'location');
                            $badgeClass = match ($b['booking_status']) {
                                'confirmed' => 'gbk-badge--confirmed',
                                'cancelled' => 'gbk-badge--cancelled',
                                default => 'gbk-badge--pending',
                            };
                            $statusIcon = match ($b['booking_status']) {
                                'confirmed' => 'fa-check-circle',
                                'cancelled' => 'fa-times-circle',
                                default => 'fa-clock',
                            };
                            ?>
                            <tr>
                                <td data-label="Image">
                                    <?php if ($imgUrl): ?>
                                        <img src="<?php echo $imgUrl; ?>" alt="<?php echo htmlspecialchars($tripTitle); ?>"
                                            class="gbk-thumb">
                                    <?php else: ?>
                                        <div class="gbk-thumb-placeholder"><i class="fas <?php echo $catIcon; ?>"></i></div>
                                    <?php endif; ?>
                                </td>
                                <td data-label="Trip">
                                    <strong><?php echo htmlspecialchars($tripTitle); ?></strong><br>
                                    <small style="color:var(--text-light);"><i class="fas fa-map-marker-alt"></i>
                                        <?php echo htmlspecialchars($tripLoc); ?></small>
                                </td>
                                <td data-label="Tourist">
                                    <?php echo htmlspecialchars($b['tourist_name']); ?><br>
                                    <small
                                        style="color:var(--text-light);"><?php echo htmlspecialchars($b['tourist_email']); ?></small>
                                </td>
                                <td data-label="Dates">
                                    <?php echo date('d M Y', strtotime($b['start_date'])); ?><br>
                                    <small style="color:var(--text-light);">→
                                        <?php echo date('d M Y', strtotime($b['end_date'])); ?></small>
                                </td>
                                <td data-label="Seats"><?php echo (int) $b['seats']; ?></td>
                                <td data-label="Booked On"><?php echo date('d M Y', strtotime($b['booking_date'])); ?></td>
                                <td data-label="Status">
                                    <span class="gbk-badge <?php echo $badgeClass; ?>">
                                        <i class="fas <?php echo $statusIcon; ?>"></i>
                                        <?php echo htmlspecialchars(guideBookingStatusLabel($b['booking_status'])); ?>
                                    </span>
                                </td>
                                <td data-label="Actions">
                                    <?php if ($b['booking_status'] === 'pending'): ?>
                                        <div class="gbk-actions">
                                            <form method="POST" style="display:inline;">
                                                <input type="hidden" name="booking_id" value="<?php echo (int) $b['booking_id']; ?>">
                                                <input type="hidden" name="new_status" value="confirmed">
                                                <button type="submit" class="btn btn-primary btn-sm">
                                                    <i class="fas fa-check"></i> <?php echo t('guide_bookings_confirm'); ?>
                                                </button>
                                            </form>
                                            <form method="POST" style="display:inline;"
                                                onsubmit="return confirm(<?php echo json_encode(t('guide_bookings_cancel_confirm')); ?>);">
                                                <input type="hidden" name="booking_id" value="<?php echo (int) $b['booking_id']; ?>">
                                                <input type="hidden" name="new_status" value="cancelled">
                                                <button type="submit" class="btn btn-danger btn-sm">
                                                    <i class="fas fa-times"></i> <?php echo t('guide_bookings_cancel'); ?>
                                                </button>
                                            </form>
                                        </div>
                                    <?php else: ?>
                                        <span style="color:var(--text-light);font-size:0.82rem;">—</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php endif; ?>
        </div>

    </div>
</section>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>