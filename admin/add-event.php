<?php
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../config/database.php';
requireRole('admin');

$pageTitle = 'Add Event';
$editMode = false;
$event = null;

if (isset($_GET['edit'])) {
    $editMode = true;
    $pageTitle = 'Update Event';
    $stmt = $pdo->prepare("SELECT * FROM event WHERE eventID = ?");
    $stmt->execute([intval($_GET['edit'])]);
    $event = $stmt->fetch();
    if (!$event) {
        setFlash('error', 'Event not found.');
        redirect(baseUrl() . '/admin/manage-events.php');
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCSRF()) redirect(baseUrl() . '/admin/add-event.php');

    $title = getPost('title');
    $location = getPost('location');
    $desc = getPost('description');
    $startDate = getPost('start_date');
    $endDate = getPost('end_date');
    $price = getPost('price', 'Free');
    $hours = getPost('hours');

    $photo = uploadFile('image', __DIR__ . '/../uploads/places');

    if ($editMode && isset($_POST['event_id'])) {
        $id = intval($_POST['event_id']);
        if ($photo) {
            $stmt = $pdo->prepare("UPDATE event SET eventTitle=?, eventLocation=?, eventDesc=?, startDate=?, endDate=?, ticketPrice=?, openingHours=?, eventImage=? WHERE eventID=?");
            $stmt->execute([$title, $location, $desc, $startDate, $endDate, $price, $hours, $photo, $id]);
        } else {
            $stmt = $pdo->prepare("UPDATE event SET eventTitle=?, eventLocation=?, eventDesc=?, startDate=?, endDate=?, ticketPrice=?, openingHours=? WHERE eventID=?");
            $stmt->execute([$title, $location, $desc, $startDate, $endDate, $price, $hours, $id]);
        }
        setFlash('success', 'Event updated successfully!');
    } else {
        $stmt = $pdo->prepare("INSERT INTO event (eventTitle, eventLocation, eventDesc, startDate, endDate, ticketPrice, openingHours, eventImage) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
        $stmt->execute([$title, $location, $desc, $startDate, $endDate, $price, $hours, $photo]);
        setFlash('success', 'Event added successfully!');
    }
    redirect(baseUrl() . '/admin/manage-events.php');
}

require_once __DIR__ . '/../includes/header.php';
?>

<div class="page-banner" style="background-image: url('https://images.unsplash.com/photo-1609599006353-e629aaabfeae?w=1200');">
    <h1><?php echo $editMode ? 'Update Event' : 'Add New Event'; ?></h1>
</div>

<section class="form-section">
    <div class="form-container wide">
        <a href="<?php echo $base; ?>/admin/manage-events.php" class="btn btn-outline btn-sm mb-20"><i class="fas fa-arrow-left"></i> Back to Events</a>

        <form method="POST" action="" enctype="multipart/form-data" data-validate>
            <?php echo csrfField(); ?>
            <?php if ($editMode): ?>
                <input type="hidden" name="event_id" value="<?php echo $event['eventID']; ?>">
            <?php endif; ?>

            <div class="form-row">
                <div class="form-group">
                    <label for="title"><i class="fas fa-heading"></i> Event Title *</label>
                    <input type="text" id="title" name="title" class="form-control" placeholder="Event title" value="<?php echo $editMode ? htmlspecialchars($event['eventTitle']) : ''; ?>" required>
                </div>
                <div class="form-group">
                    <label for="location"><i class="fas fa-map-marker-alt"></i> Location *</label>
                    <input type="text" id="location" name="location" class="form-control" placeholder="Event location" value="<?php echo $editMode ? htmlspecialchars($event['eventLocation']) : ''; ?>" required>
                </div>
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label for="start_date"><i class="fas fa-calendar"></i> Start Date</label>
                    <input type="date" id="start_date" name="start_date" class="form-control" value="<?php echo $editMode ? $event['startDate'] : ''; ?>">
                </div>
                <div class="form-group">
                    <label for="end_date"><i class="fas fa-calendar"></i> End Date</label>
                    <input type="date" id="end_date" name="end_date" class="form-control" value="<?php echo $editMode ? $event['endDate'] : ''; ?>">
                </div>
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label for="price"><i class="fas fa-money-bill"></i> Ticket Price</label>
                    <input type="text" id="price" name="price" class="form-control" placeholder="e.g. 100 SR or Free" value="<?php echo $editMode ? htmlspecialchars($event['ticketPrice']) : 'Free'; ?>">
                </div>
                <div class="form-group">
                    <label for="hours"><i class="fas fa-clock"></i> Opening Hours</label>
                    <input type="text" id="hours" name="hours" class="form-control" placeholder="e.g. 4:00 PM - 2:00 AM" value="<?php echo $editMode ? htmlspecialchars($event['openingHours'] ?? '') : ''; ?>">
                </div>
            </div>

            <div class="form-group">
                <label for="image"><i class="fas fa-image"></i> Event Image</label>
                <input type="file" id="image" name="image" class="form-control" accept="image/*" data-preview="img-preview">
                <?php if ($editMode && $event['eventImage']): ?>
                    <img id="img-preview" src="<?php echo $base; ?>/uploads/places/<?php echo $event['eventImage']; ?>" alt="Current" style="width:150px; height:100px; object-fit:cover; border-radius:8px; margin-top:10px;">
                <?php else: ?>
                    <img id="img-preview" src="" alt="Preview" style="display:none; width:150px; height:100px; object-fit:cover; border-radius:8px; margin-top:10px;">
                <?php endif; ?>
            </div>

            <div class="form-group">
                <label for="description"><i class="fas fa-align-left"></i> Description</label>
                <textarea id="description" name="description" class="form-control" placeholder="Event description..."><?php echo $editMode ? htmlspecialchars($event['eventDesc'] ?? '') : ''; ?></textarea>
            </div>

            <button type="submit" class="btn btn-primary btn-block"><?php echo $editMode ? 'Update Event' : 'Add Event'; ?></button>
        </form>
    </div>
</section>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
