<?php
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/translations.php';
require_once __DIR__ . '/../config/database.php';
requireRole('admin');

$pageTitle = t('admin_manage_events');

// ─── AJAX Delete ──────────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'delete_event') {
    $id = intval($_POST['event_id']);
    try {
        $pdo->prepare("DELETE FROM event WHERE eventID = ?")->execute([$id]);
        header('Content-Type: application/json');
        echo json_encode(['success' => true]);
    } catch (Throwable $e) {
        header('Content-Type: application/json');
        echo json_encode(['success' => false, 'error' => $e->getMessage()]);
    }
    exit;
}

// ─── Legacy GET Delete (Fallback) ───────────────────────────────
if (isset($_GET['delete'])) {
    $id = intval($_GET['delete']);
    $stmt = $pdo->prepare("DELETE FROM event WHERE eventID = ?");
    $stmt->execute([$id]);
    setFlash('success', t('admin_events_deleted_flash'));
    redirect(baseUrl() . '/admin/manage-events.php');
}

$events = $pdo->query('SELECT * FROM event ORDER BY startDate DESC')->fetchAll();

require_once __DIR__ . '/../includes/header.php';
?>
<div class="page-banner" style="background-image: url('<?php echo photoUrl("الايفنت.jpeg"); ?>');">
    <h1><?php echo t('admin_manage_events'); ?></h1>
</div>

<section class="section">
    <div class="container">
        <div class="d-flex justify-between align-center mb-30">
            <a href="<?php echo baseUrl(); ?>/admin/index.php" class="btn btn-outline btn-sm"><i
                    class="fas fa-arrow-left"></i> <?php echo t('admin_back_dashboard'); ?></a>
            <a href="<?php echo baseUrl(); ?>/admin/add-event.php" class="btn btn-primary btn-sm"><i
                    class="fas fa-plus"></i> <?php echo t('admin_add_event'); ?></a>
        </div>

        <div class="grid-3" id="eventsGrid">
            <?php foreach ($events as $event):
                $evTitleAlt = htmlspecialchars(translateField($event, 'eventTitle'));
                ?>
                <div class="card" id="eventCard_<?php echo $event['eventID']; ?>">
                    <?php if (!empty($event['image_url'])): ?>
                        <img src="<?php echo htmlspecialchars($event['image_url']); ?>"
                            alt="<?php echo $evTitleAlt; ?>" class="card-img">
                    <?php elseif (!empty($event['eventImage'])): ?>
                        <img src="<?php echo baseUrl(); ?>/uploads/events/<?php echo $event['eventImage']; ?>"
                            alt="<?php echo $evTitleAlt; ?>" class="card-img">
                    <?php else: ?>
                        <img src="https://encrypted-tbn0.gstatic.com/images?q=tbn:ANd9GcQZVxQx945JC42uslK5VZST4Jqe5yPUWFttJQ&s"
                            alt="<?php echo $evTitleAlt; ?>" class="card-img">
                    <?php endif; ?>

                    <div class="card-body">
                        <h3 class="card-title"><?php echo adminLocalizedHtml($event, 'eventTitle'); ?></h3>
                        <?php if (translateField($event, 'eventDesc') !== ''): ?>
                        <p style="font-size:.85rem;color:#64748b;margin:8px 0 0;line-height:1.4"><?php echo adminLocalizedHtml($event, 'eventDesc'); ?></p>
                        <?php endif; ?>
                        <div class="card-meta">
                            <span><i class="fas fa-map-marker-alt"></i>
                                <?php echo adminLocalizedHtml($event, 'eventLocation'); ?></span>
                            <span><i class="fas fa-tag"></i>
                                <?php
                                $re = trim($event['ticketPrice'] ?? '');
                                $ef = (strtolower($re) === 'free' || $re === '0' || $re === '');
                                $freeLbl = t('admin_price_free');
                                ?>
                                <span class="price"
                                    data-price="<?php echo $ef ? htmlspecialchars($freeLbl) : htmlspecialchars($re); ?>"><?php echo $ef ? htmlspecialchars($freeLbl) : htmlspecialchars($re); ?></span>
                            </span>
                        </div>
                        <div class="card-meta">
                            <span><i class="fas fa-calendar"></i> <?php echo formatDate($event['startDate']); ?> -
                                <?php echo formatDate($event['endDate']); ?></span>
                        </div>
                    </div>
                    <div class="card-footer">
                        <a href="<?php echo baseUrl(); ?>/admin/add-event.php?edit=<?php echo $event['eventID']; ?>"
                            class="btn btn-outline btn-sm"><i class="fas fa-edit"></i> <?php echo t('admin_update'); ?></a>
                        <button type="button" class="btn btn-danger btn-sm"
                            onclick="deleteEvent(this, <?php echo $event['eventID']; ?>)"><i class="fas fa-trash"></i>
                            <?php echo t('admin_delete'); ?></button>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>

        <?php if (empty($events)): ?>
            <div class="empty-state" id="emptyStatePlaceholder">
                <i class="fas fa-calendar-alt"></i>
                <p><?php echo t('admin_events_empty'); ?> <a href="<?php echo baseUrl(); ?>/admin/add-event.php"><?php echo t('admin_events_add_one'); ?></a>.</p>
            </div>
        <?php else: ?>
            <div class="empty-state" id="emptyStatePlaceholder" style="display:none;">
                <i class="fas fa-calendar-alt"></i>
                <p><?php echo t('admin_events_none_left'); ?> <a href="<?php echo baseUrl(); ?>/admin/add-event.php"><?php echo t('admin_events_add_one'); ?></a>.</p>
            </div>
        <?php endif; ?>
    </div>
</section>

<script>
    const EV_MSG = {
        confirmDel: <?php echo json_encode(t('admin_confirm_delete_event'), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP); ?>,
        fail: <?php echo json_encode(t('admin_delete_event_failed'), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP); ?>,
        net: <?php echo json_encode(t('admin_delete_event_network'), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP); ?>
    };
    async function deleteEvent(btn, id) {
        if (!confirm(EV_MSG.confirmDel)) return;

        // UI Feedback
        const originalHtml = btn.innerHTML;
        btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i>';
        btn.disabled = true;

        const formData = new FormData();
        formData.append('action', 'delete_event');
        formData.append('event_id', id);

        try {
            const res = await fetch('manage-events.php', { method: 'POST', body: formData });
            const json = await res.json();
            if (json.success) {
                const card = document.getElementById('eventCard_' + id);
                if (card) card.remove();

                // Check if grid is empty
                if (document.querySelectorAll('.card').length === 0) {
                    document.getElementById('emptyStatePlaceholder').style.display = 'block';
                }
            } else {
                alert(json.error || EV_MSG.fail);
                btn.innerHTML = originalHtml;
                btn.disabled = false;
            }
        } catch (e) {
            console.error(e);
            alert(EV_MSG.net);
            btn.innerHTML = originalHtml;
            btn.disabled = false;
        }
    }
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>