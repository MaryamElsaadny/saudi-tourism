<?php
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/translations.php';
require_once __DIR__ . '/config/database.php';

$pageTitle = t('events_banner');

// Fetch events with bilingual fields
$stmt = $pdo->query("
    SELECT e.eventID,
           e.eventTitle_en, e.eventTitle_ar,
           e.eventDesc_en, e.eventDesc_ar,
           e.eventLocation_en, e.eventLocation_ar,
           e.startDate, e.endDate, e.ticketPrice, e.openingHours,
           e.image_url, e.eventImage, e.is_deleted,
           e.city_id,
           c.name_en AS city_name_en, c.name_ar AS city_name_ar
    FROM event e
    LEFT JOIN cities c ON e.city_id = c.id
    WHERE (e.is_deleted IS NULL OR e.is_deleted = 0)
    ORDER BY e.startDate ASC
");
$events = $stmt->fetchAll(PDO::FETCH_ASSOC);

$seasonByCity = [];
$cityIds = array_values(array_unique(array_filter(array_map('intval', array_column($events, 'city_id')))));
if (!empty($cityIds)) {
    $sBi = pdo_has_column($pdo, 'seasons', 'name_en');
    $placeholders = implode(',', array_fill(0, count($cityIds), '?'));
    if ($sBi) {
        $sStmt = $pdo->prepare("SELECT cs.city_id, s.icon, s.name_en, s.name_ar FROM city_season cs JOIN seasons s ON s.id = cs.season_id WHERE cs.city_id IN ($placeholders)");
    } else {
        $sStmt = $pdo->prepare("SELECT cs.city_id, s.icon, s.name FROM city_season cs JOIN seasons s ON s.id = cs.season_id WHERE cs.city_id IN ($placeholders)");
    }
    $sStmt->execute($cityIds);
    while ($row = $sStmt->fetch(PDO::FETCH_ASSOC)) {
        $cid = (int) $row['city_id'];
        if ($sBi) {
            $lbl = translateField($row, 'name');
        } else {
            $lbl = getSeasonLabel((string) ($row['name'] ?? ''));
        }
        $seasonByCity[$cid][] = trim(($row['icon'] ?? '') . ' ' . $lbl);
    }
}

require_once __DIR__ . '/includes/header.php';
?>

<!-- ===================== Scoped Styles ===================== -->
<style>
/* ---- Events Card Grid (Matches Places Grid) ---- */
.events-grid {
    display: grid;
    grid-template-columns: repeat(3, 1fr);
    gap: 28px;
}

/* ---- Event Card ---- */
.event-card {
    background: var(--bg-card);
    border-radius: 20px;
    overflow: hidden;
    box-shadow: 0 4px 20px rgba(0, 0, 0, 0.08);
    transition: transform 0.3s ease, box-shadow 0.3s ease;
    cursor: pointer;
}

.event-card:hover {
    transform: translateY(-6px);
    box-shadow: 0 12px 40px rgba(0, 0, 0, 0.16);
}

/* ---- Image Wrapper & Overlay ---- */
.event-card__img-wrap {
    position: relative;
    width: 100%;
    aspect-ratio: 16 / 9;
    overflow: hidden;
}

.event-card__img-wrap img,
.event-card__img-wrap .event-card__placeholder {
    width: 100%;
    height: 100%;
    object-fit: cover;
    display: block;
    transition: transform 0.3s ease;
}

.event-card__placeholder {
    background: var(--bg-light);
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 2.5rem;
    color: var(--text-light);
}

.event-card:hover .event-card__img-wrap img {
    transform: scale(1.05);
}

/* ---- Hover Overlay ---- */
.event-card__overlay {
    position: absolute;
    inset: 0;
    background: rgba(0, 0, 0, 0.45);
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: center;
    gap: 12px;
    opacity: 0;
    transition: opacity 0.3s ease;
}

.event-card:hover .event-card__overlay {
    opacity: 1;
}

/* ---- Overlay Buttons ---- */
.event-card__btn {
    display: inline-flex;
    align-items: center;
    gap: 7px;
    padding: 10px 22px;
    border-radius: 50px;
    font-family: var(--font-main);
    font-size: 0.85rem;
    font-weight: 600;
    text-decoration: none;
    cursor: pointer;
    border: none;
    transition: background 0.25s ease, transform 0.2s ease;
    white-space: nowrap;
}

.event-card__btn--view {
    background: rgba(255, 255, 255, 0.92);
    color: var(--primary-dark);
}

.event-card__btn--view:hover {
    background: #ffffff;
    color: var(--primary-dark);
    transform: translateY(-2px);
}

/* ---- Card Title ---- */
.event-card__title {
    padding: 16px 18px;
    font-family: var(--font-main);
    font-weight: 700;
    font-size: 1.05rem;
    color: var(--primary-dark);
    letter-spacing: 0.01em;
    line-height: 1.4;
    text-align: center;
}

/* ---- Responsive ---- */
@media (max-width: 991px) {
    .events-grid { grid-template-columns: repeat(2, 1fr); gap: 24px; }
}
@media (max-width: 639px) {
    .events-grid { grid-template-columns: 1fr; gap: 20px; }
}

/* ---- Modal Styles ---- */
.event-modal {
    position: fixed; top: 0; left: 0; width: 100%; height: 100%;
    z-index: 9999; display: flex; align-items: center; justify-content: center;
    visibility: hidden; opacity: 0; transition: 0.3s ease;
}
.event-modal.active { visibility: visible; opacity: 1; }
.event-modal__backdrop {
    position: absolute; inset: 0; background: rgba(0,0,0,0.6); backdrop-filter: blur(4px);
}
.event-modal__content {
    position: relative; background: #fff; width: 90%; max-width: 650px;
    border-radius: 20px; overflow: hidden; box-shadow: 0 10px 40px rgba(0,0,0,0.2);
    transform: translateY(20px); transition: 0.3s ease;
    max-height: 90vh; display: flex; flex-direction: column;
}
.event-modal.active .event-modal__content { transform: translateY(0); }
.event-modal__close {
    position: absolute; top: 15px; right: 15px; width: 36px; height: 36px;
    background: rgba(0,0,0,0.5); color: #fff; border: none; border-radius: 50%;
    display: flex; align-items: center; justify-content: center; cursor: pointer;
    font-size: 1.2rem; transition: 0.2s; z-index: 10;
}
.event-modal__close:hover { background: var(--primary); }
.event-modal__img { width: 100%; height: 260px; object-fit: cover; display: block; }
.event-modal__body { padding: 28px; overflow-y: auto; }
.event-modal__title { font-size: 1.6rem; color: var(--primary-dark); margin-bottom: 20px; font-weight:700; }
.event-modal__meta { display: flex; gap: 12px; flex-wrap: wrap; margin-bottom: 12px; }
.event-modal__meta > span { 
    display: flex; align-items: center; gap: 6px; font-size: 0.9rem; color: #444; 
    background: #f4f6f4; padding: 6px 14px; border-radius: 50px; font-weight: 500;
}
.event-modal__meta > span i { color: var(--primary); }
.event-modal__desc { font-size: 1rem; line-height: 1.7; color: #555; margin-top: 16px; white-space: pre-wrap; }
</style>

<!-- ===================== Banner ===================== -->
<div class="page-banner" style="background-image: url('<?php echo photoUrl("الايفنت.jpeg"); ?>');">
    <h1><?php echo t('events_banner'); ?></h1>
</div>

<!-- ===================== Events Grid Section ===================== -->
<section class="section">
    <div class="container">
        <?php if (!empty($events)): ?>
        <div class="events-grid">
            <?php foreach ($events as $event):
                $title = htmlspecialchars(translateField($event, 'eventTitle'));
                $desc  = htmlspecialchars(translateField($event, 'eventDesc'));

                // Construct the exact image source
                $imgSrc = null;
                if (!empty($event['image_url'])) {
                    $imgSrc = $event['image_url'];
                } elseif (!empty($event['eventImage'])) {
                    $imgSrc = $base . '/uploads/events/' . $event['eventImage'];
                } else {
                    $imgSrc = 'https://encrypted-tbn0.gstatic.com/images?q=tbn:ANd9GcQZVxQx945JC42uslK5VZST4Jqe5yPUWFttJQ&s';
                }

                // Auto-derived location and season
                $cityRow  = ['name_en' => $event['city_name_en'] ?? '', 'name_ar' => $event['city_name_ar'] ?? ''];
                $cityDisp = translateField($cityRow, 'name') ?: translateField($event, 'eventLocation') ?: t('na');
                $location = htmlspecialchars($cityDisp);
                $season   = htmlspecialchars(implode(', ', $seasonByCity[(int) ($event['city_id'] ?? 0)] ?? []) ?: t('na'));

                // Format details
                $dates = formatDate($event['startDate']) . ' - ' . formatDate($event['endDate']);
                $hours = htmlspecialchars($event['openingHours'] ?? t('na'));
                $re = trim($event['ticketPrice'] ?? '');
                $price = (strtolower($re) === 'free' || $re === '0' || $re === '') ? t('event_free') : htmlspecialchars($re);

                // Build a clean JSON object for the modal payload
                $payload = json_encode([
                    'title'    => htmlspecialchars_decode($title),
                    'image'    => $imgSrc,
                    'desc'     => htmlspecialchars_decode($desc),
                    'location' => htmlspecialchars_decode($location),
                    'season'   => trim($season),
                    'dates'    => $dates,
                    'hours'    => htmlspecialchars_decode($hours),
                    'price'    => htmlspecialchars_decode($price)
                ], JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP);
            ?>
            
            <div class="event-card" onclick="openEventModal(this)" data-payload='<?php echo $payload; ?>'>
                <div class="event-card__img-wrap">
                    <img src="<?php echo htmlspecialchars($imgSrc); ?>" alt="<?php echo $title; ?>">
                    <div class="event-card__overlay">
                        <button type="button" class="event-card__btn event-card__btn--view">
                            <i class="fas fa-eye"></i> <?php echo t('event_view_btn'); ?>
                        </button>
                    </div>
                </div>
                <div class="event-card__title"><?php echo $title; ?></div>
            </div>
            
            <?php endforeach; ?>
        </div>
        <?php else: ?>
        <div class="empty-state">
            <i class="fas fa-calendar-alt"></i>
            <p><?php echo t('events_empty'); ?></p>
        </div>
        <?php endif; ?>
    </div>
</section>

<!-- ===================== Dynamic View Modal ===================== -->
<div id="eventModal" class="event-modal">
    <div class="event-modal__backdrop" onclick="closeEventModal()"></div>
    <div class="event-modal__content">
        <button class="event-modal__close" onclick="closeEventModal()"><i class="fas fa-times"></i></button>
        <img id="modalImg" src="" alt="Event Image" class="event-modal__img">
        <div class="event-modal__body">
            <h2 id="modalTitle" class="event-modal__title"></h2>
            
            <div class="event-modal__meta">
                <span id="modalLocation" title="Location"><i class="fas fa-map-marker-alt"></i> <span></span></span>
                <span id="modalSeason" title="Season"><i class="fas fa-cloud-sun"></i> <span></span></span>
                <span id="modalPrice" title="Ticket Price"><i class="fas fa-tag"></i> <span></span></span>
            </div>
            
            <div class="event-modal__meta">
                <span id="modalDates" title="Dates"><i class="fas fa-calendar"></i> <span></span></span>
                <span id="modalHours" title="Opening Hours"><i class="fas fa-clock"></i> <span></span></span>
            </div>
            
            <p id="modalDesc" class="event-modal__desc"></p>
        </div>
    </div>
</div>

<script>
function openEventModal(cardElement) {
    try {
        const payload = JSON.parse(cardElement.getAttribute('data-payload'));
        
        document.getElementById('modalImg').src = payload.image;
        document.getElementById('modalTitle').textContent = payload.title;
        document.querySelector('#modalLocation span').textContent = payload.location;
        document.querySelector('#modalSeason span').textContent = payload.season;
        document.querySelector('#modalPrice span').textContent = payload.price;
        document.querySelector('#modalDates span').textContent = payload.dates;
        document.querySelector('#modalHours span').textContent = payload.hours;
        
        // Handle empty descriptions gracefully
        const descEl = document.getElementById('modalDesc');
        if (payload.desc.trim() === '') {
            descEl.innerHTML = '<em style="color:#aaa;">' + <?php echo json_encode(t('event_modal_no_desc'), JSON_HEX_TAG | JSON_HEX_APOS | JSON_UNESCAPED_UNICODE); ?> + '</em>';
        } else {
            descEl.textContent = payload.desc;
        }
        
        // Activate modal and lock background scrolling
        document.getElementById('eventModal').classList.add('active');
        document.body.style.overflow = 'hidden';
    } catch (e) {
        console.error('Failed to parse event data payload', e);
    }
}

function closeEventModal() {
    document.getElementById('eventModal').classList.remove('active');
    document.body.style.overflow = '';
}

// Close modal on ESC key
document.addEventListener('keydown', function(event) {
    if (event.key === 'Escape') {
        closeEventModal();
    }
});
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
