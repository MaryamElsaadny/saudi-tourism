<?php
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../config/database.php';
requireRole('guide');

$pageTitle = 'Chat';
$guideID = getUserId();
$touristID = isset($_GET['tourist']) ? intval($_GET['tourist']) : 0;

// Send message
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $touristID) {
    $msg = trim($_POST['message'] ?? '');
    if ($msg) {
        $stmt = $pdo->prepare("INSERT INTO chat (touristID, guideID, chatMessage, userType) VALUES (?, ?, ?, 'guide')");
        $stmt->execute([$touristID, $guideID, $msg]);
    }
    redirect(baseUrl() . '/guide/chat.php?tourist=' . $touristID);
}

// Get tourist info
$tourist = null;
if ($touristID) {
    $stmt = $pdo->prepare("SELECT * FROM tourist WHERE touristID = ?");
    $stmt->execute([$touristID]);
    $tourist = $stmt->fetch();
}

// Get messages
$messages = [];
if ($touristID) {
    $stmt = $pdo->prepare("SELECT * FROM chat WHERE touristID = ? AND guideID = ? ORDER BY chatDate ASC");
    $stmt->execute([$touristID, $guideID]);
    $messages = $stmt->fetchAll();
}

// Get chat list
$chatTourists = $pdo->prepare("SELECT DISTINCT t.touristID, t.touristName, t.touristPhoto FROM chat c JOIN tourist t ON c.touristID = t.touristID WHERE c.guideID = ? ORDER BY t.touristName");
$chatTourists->execute([$guideID]);
$chatList = $chatTourists->fetchAll();

require_once __DIR__ . '/../includes/header.php';
?>

<div class="page-banner" style="background-image: url('https://images.unsplash.com/photo-1609599006353-e629aaabfeae?w=1200');">
    <h1>Chat with Tourists</h1>
</div>

<section class="section">
    <div class="container">
        <div class="mb-30">
            <a href="<?php echo $base; ?>/guide/index.php" class="btn btn-outline btn-sm"><i class="fas fa-arrow-left"></i> Dashboard</a>
        </div>

        <?php if ($tourist): ?>
        <div class="chat-container">
            <div class="chat-header">
                <i class="fas fa-user"></i> <?php echo htmlspecialchars($tourist['touristName']); ?>
            </div>
            <div class="chat-messages">
                <?php if (empty($messages)): ?>
                    <p style="text-align:center; color:var(--text-light);">No messages yet.</p>
                <?php endif; ?>
                <?php foreach ($messages as $msg): ?>
                <div class="chat-bubble <?php echo $msg['userType'] === 'guide' ? 'sent' : 'received'; ?>">
                    <div class="bubble-name"><?php echo $msg['userType'] === 'guide' ? getUserName() : $tourist['touristName']; ?></div>
                    <?php echo htmlspecialchars($msg['chatMessage']); ?>
                    <div class="bubble-time"><?php echo timeAgo($msg['chatDate']); ?></div>
                </div>
                <?php endforeach; ?>
            </div>
            <form class="chat-input" method="POST" action="">
                <input type="text" name="message" placeholder="Type a message..." autocomplete="off" required>
                <button type="submit"><i class="fas fa-paper-plane"></i></button>
            </form>
        </div>
        <?php else: ?>
        <h3 style="margin-bottom:20px;">Your Conversations</h3>
        <?php if (!empty($chatList)): ?>
        <div class="grid-4">
            <?php foreach ($chatList as $ct): ?>
            <a href="?tourist=<?php echo $ct['touristID']; ?>" class="user-card" style="text-decoration:none;">
                <?php if ($ct['touristPhoto']): ?>
                    <img src="<?php echo $base; ?>/uploads/profiles/<?php echo $ct['touristPhoto']; ?>" class="user-card-avatar" alt="">
                <?php else: ?>
                    <div class="user-card-avatar img-placeholder" style="display:inline-flex;"><i class="fas fa-user"></i></div>
                <?php endif; ?>
                <h4><?php echo htmlspecialchars($ct['touristName']); ?></h4>
                <p class="user-info">Click to chat</p>
            </a>
            <?php endforeach; ?>
        </div>
        <?php else: ?>
        <div class="empty-state">
            <i class="fas fa-comments"></i>
            <p>No conversations yet.</p>
        </div>
        <?php endif; ?>
        <?php endif; ?>
    </div>
</section>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
