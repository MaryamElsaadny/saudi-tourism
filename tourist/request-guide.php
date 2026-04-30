<?php
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../config/database.php';
requireRole('tourist');

$pageTitle = 'Request Tour Guide';
$touristID = getUserId();

// Handle request
if (isset($_GET['request'])) {
    $guideID = intval($_GET['request']);
    $stmt = $pdo->prepare("SELECT requestID FROM requesttour WHERE touristID = ? AND guideID = ? AND requestState = 'wait'");
    $stmt->execute([$touristID, $guideID]);
    if (!$stmt->fetch()) {
        $stmt = $pdo->prepare("INSERT INTO requesttour (touristID, guideID, requestDate) VALUES (?, ?, CURDATE())");
        $stmt->execute([$touristID, $guideID]);
        setFlash('success', 'Request sent to tour guide!');
    } else {
        setFlash('error', 'You already have a pending request for this guide.');
    }
    redirect(baseUrl() . '/tourist/request-guide.php');
}

$guides = $pdo->query("SELECT * FROM tourguide WHERE tourState = 'active' ORDER BY tourName")->fetchAll();

// Get pending requests
$pending = $pdo->prepare("SELECT guideID FROM requesttour WHERE touristID = ? AND requestState = 'wait'");
$pending->execute([$touristID]);
$pendingGuides = array_column($pending->fetchAll(), 'guideID');

require_once __DIR__ . '/../includes/header.php';
?>

<div class="page-banner" style="background-image: url('https://images.unsplash.com/photo-1578895101408-1a36b834405b?w=1200');">
    <h1>Request Tour Guide</h1>
</div>

<section class="section">
    <div class="container">
        <div class="mb-30">
            <a href="<?php echo $base; ?>/tourist/index.php" class="btn btn-outline btn-sm"><i class="fas fa-arrow-left"></i> Dashboard</a>
        </div>

        <div class="grid-3">
            <?php foreach ($guides as $g): ?>
            <div class="user-card">
                <?php $profileUrl = $base . '/tourist/guide-profile.php?id=' . $g['tourID']; ?>
                <a href="<?php echo $profileUrl; ?>" title="View <?php echo htmlspecialchars($g['tourName']); ?>'s profile" style="display:inline-block;">
                <?php if ($g['tourPhoto']): ?>
                    <img src="<?php echo $base; ?>/uploads/profiles/<?php echo htmlspecialchars($g['tourPhoto']); ?>" alt="<?php echo htmlspecialchars($g['tourName']); ?>" class="user-card-avatar" style="transition:transform .2s,box-shadow .2s;" onmouseover="this.style.transform='scale(1.06)';this.style.boxShadow='0 6px 20px rgba(0,0,0,.25)';" onmouseout="this.style.transform='';this.style.boxShadow='';">
                <?php else: ?>
                    <div class="user-card-avatar img-placeholder" style="display:inline-flex;"><i class="fas fa-user-tie"></i></div>
                <?php endif; ?>
                </a>
                <h4><a href="<?php echo $profileUrl; ?>" style="color:inherit;text-decoration:none;"><?php echo htmlspecialchars($g['tourName']); ?></a></h4>
                <p class="user-info"><i class="fas fa-globe"></i> <?php echo htmlspecialchars($g['Nationality'] ?? 'N/A'); ?></p>
                <p class="user-languages"><i class="fas fa-language"></i> <?php echo htmlspecialchars($g['tourLanguages']); ?></p>
                <div class="btn-group" style="justify-content:center; margin-top:12px;">
                    <a href="<?php echo $profileUrl; ?>" class="btn btn-outline btn-sm"><i class="fas fa-user"></i> Profile</a>
                    <a href="<?php echo $base; ?>/tourist/chat.php?guide=<?php echo $g['tourID']; ?>" class="btn btn-outline btn-sm"><i class="fas fa-comment"></i> Chat</a>
                    <?php if (in_array($g['tourID'], $pendingGuides)): ?>
                        <span class="badge badge-warning">Pending</span>
                    <?php else: ?>
                        <a href="?request=<?php echo $g['tourID']; ?>" class="btn btn-primary btn-sm"><i class="fas fa-paper-plane"></i> Request</a>
                    <?php endif; ?>
                </div>
            </div>
            <?php endforeach; ?>
        </div>

        <?php if (empty($guides)): ?>
        <div class="empty-state">
            <i class="fas fa-user-tie"></i>
            <p>No tour guides available.</p>
        </div>
        <?php endif; ?>
    </div>
</section>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
