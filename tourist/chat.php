<?php
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/translations.php';
require_once __DIR__ . '/../config/database.php';
requireRole('tourist');

$pageTitle = t('chat_tourist_title');
$touristID = (int)getUserId();
$activeGuideID = isset($_GET['guide']) ? (int)$_GET['guide'] : 0;

// All guides user has chatted with, with last message + unread count
$convStmt = $pdo->prepare("
    SELECT g.tourID, g.tourName, g.tourPhoto, g.lastSeen,
           (SELECT chatMessage FROM chat c2 WHERE c2.touristID=? AND c2.guideID=g.tourID ORDER BY c2.chatDate DESC LIMIT 1) AS lastMsg,
           (SELECT COUNT(*) FROM chat c3 WHERE c3.touristID=? AND c3.guideID=g.tourID AND c3.userType='guide' AND c3.isRead=0) AS unread
    FROM tourguide g
    WHERE g.tourID IN (SELECT DISTINCT guideID FROM chat WHERE touristID=?)
    ORDER BY (SELECT MAX(chatDate) FROM chat WHERE touristID=? AND guideID=g.tourID) DESC
");
$convStmt->execute([$touristID, $touristID, $touristID, $touristID]);
$conversations = $convStmt->fetchAll(PDO::FETCH_ASSOC);

// ALL guides for discovery
$allGuides = $pdo->query("SELECT tourID, tourName, tourPhoto, lastSeen FROM tourguide ORDER BY tourName ASC")->fetchAll(PDO::FETCH_ASSOC);
$chatGuideIDs = array_column($conversations, 'tourID');

// Active guide info + messages
$activeGuide = null;
$messages    = [];
if ($activeGuideID) {
    $gs = $pdo->prepare("SELECT * FROM tourguide WHERE tourID=? LIMIT 1");
    $gs->execute([$activeGuideID]);
    $activeGuide = $gs->fetch(PDO::FETCH_ASSOC);
    if ($activeGuide) {
        // mark incoming as read
        $pdo->prepare("UPDATE chat SET isRead=1 WHERE touristID=? AND guideID=? AND userType='guide' AND isRead=0")
            ->execute([$touristID, $activeGuideID]);
        $ms = $pdo->prepare("SELECT * FROM chat WHERE touristID=? AND guideID=? ORDER BY chatDate ASC");
        $ms->execute([$touristID, $activeGuideID]);
        $messages = $ms->fetchAll(PDO::FETCH_ASSOC);
    }
}

function onlineSince($lastSeen): array {
    if (!$lastSeen) return ['online'=>false,'label'=>t('chat_offline')];
    $diff = time() - strtotime($lastSeen);
    if ($diff < 180) return ['online'=>true,'label'=>t('chat_online_now')];
    if ($diff < 3600) return ['online'=>false,'label'=>sprintf(t('chat_last_seen_min'), max(1, (int) round($diff / 60)))];
    if ($diff < 86400) return ['online'=>false,'label'=>sprintf(t('chat_last_seen_hr'), max(1, (int) round($diff / 3600)))];
    return ['online'=>false,'label'=>date('d M', strtotime($lastSeen))];
}

require_once __DIR__ . '/../includes/header.php';
?><style>
/* ===== Chat Layout ===== */
.chat-page{display:grid;grid-template-columns:320px 1fr;gap:0;height:calc(100vh - 220px);min-height:500px;background:#fff;border-radius:18px;box-shadow:0 4px 36px rgba(0,0,0,.1);overflow:hidden;}
/* ===== Sidebar ===== */
.chat-sidebar{border-right:1px solid #f0f4f8;display:flex;flex-direction:column;overflow:hidden;}
.sidebar-search{padding:14px 16px;border-bottom:1px solid #f0f4f8;}
.sidebar-search input{width:100%;padding:9px 14px 9px 36px;border:1.5px solid #e2e8f0;border-radius:22px;font-size:.88rem;outline:none;box-sizing:border-box;background:#f8fafc url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' fill='%2394a3b8' viewBox='0 0 24 24'%3E%3Cpath d='M21 21l-4.35-4.35M17 11A6 6 0 1 1 5 11a6 6 0 0 1 12 0z' stroke='%2394a3b8' stroke-width='2' stroke-linecap='round' fill='none'/%3E%3C/svg%3E") 10px center/16px no-repeat;}
.sidebar-section-label{padding:10px 16px 6px;font-size:.7rem;font-weight:700;text-transform:uppercase;letter-spacing:.07em;color:#94a3b8;}
.sidebar-scroll{overflow-y:auto;flex:1;}
.sidebar-scroll::-webkit-scrollbar{width:4px;}
.sidebar-scroll::-webkit-scrollbar-thumb{background:#e2e8f0;border-radius:4px;}
/* Conv item */
.conv-item{display:flex;align-items:center;gap:10px;padding:11px 14px;cursor:pointer;transition:background .15s;border-bottom:1px solid #f8fafc;text-decoration:none;color:inherit;}
.conv-item:hover,.conv-item.active{background:#f0fdf4;}
.conv-avatar-wrap{position:relative;flex-shrink:0;}
.conv-avatar{width:46px;height:46px;border-radius:50%;object-fit:cover;display:block;}
.conv-avatar-placeholder{width:46px;height:46px;border-radius:50%;background:linear-gradient(135deg,var(--primary),#2e7d4f);display:flex;align-items:center;justify-content:center;color:#fff;font-size:1rem;flex-shrink:0;}
.online-dot{position:absolute;bottom:2px;right:2px;width:11px;height:11px;border-radius:50%;border:2px solid #fff;background:#22c55e;}
.offline-dot{position:absolute;bottom:2px;right:2px;width:11px;height:11px;border-radius:50%;border:2px solid #fff;background:#d1d5db;}
.conv-info{flex:1;min-width:0;}
.conv-name{font-weight:700;font-size:.9rem;color:#1a202c;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;}
.conv-last{font-size:.78rem;color:#94a3b8;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;margin-top:1px;}
.unread-badge{background:#ef4444;color:#fff;font-size:.7rem;font-weight:700;min-width:18px;height:18px;border-radius:9px;display:flex;align-items:center;justify-content:center;padding:0 4px;flex-shrink:0;}
/* Discover guide card in sidebar */
.disc-item{display:flex;align-items:center;gap:10px;padding:10px 14px;border-bottom:1px solid #f8fafc;}
.disc-start-btn{margin-left:auto;padding:6px 12px;background:linear-gradient(135deg,var(--primary),#2e7d4f);color:#fff;border:none;border-radius:8px;font-size:.75rem;font-weight:700;cursor:pointer;white-space:nowrap;text-decoration:none;flex-shrink:0;}
.disc-start-btn:hover{opacity:.88;}
/* ===== Chat Main ===== */
.chat-main{display:flex;flex-direction:column;overflow:hidden;}
.chat-header-bar{padding:14px 20px;border-bottom:1px solid #f0f4f8;display:flex;align-items:center;gap:12px;background:#fff;flex-shrink:0;}
.chat-header-avatar-wrap{position:relative;cursor:pointer;}
.chat-header-avatar{width:42px;height:42px;border-radius:50%;object-fit:cover;display:block;}
.chat-header-ph{width:42px;height:42px;border-radius:50%;background:linear-gradient(135deg,var(--primary),#2e7d4f);display:flex;align-items:center;justify-content:center;color:#fff;font-size:1.1rem;cursor:pointer;}
.status-dot-h{position:absolute;bottom:2px;right:2px;width:10px;height:10px;border-radius:50%;border:2px solid #fff;}
.chat-body{flex:1;overflow-y:auto;padding:20px 24px;background:#f8fafc;}
.chat-body::-webkit-scrollbar{width:5px;}
.chat-body::-webkit-scrollbar-thumb{background:#e2e8f0;border-radius:4px;}
.msg-row{display:flex;margin-bottom:12px;gap:8px;}
.msg-row.sent{flex-direction:row-reverse;}
.msg-avatar{width:32px;height:32px;border-radius:50%;object-fit:cover;flex-shrink:0;align-self:flex-end;}
.msg-avatar-ph{width:32px;height:32px;border-radius:50%;background:linear-gradient(135deg,var(--primary),#2e7d4f);display:flex;align-items:center;justify-content:center;color:#fff;font-size:.7rem;flex-shrink:0;align-self:flex-end;}
.bubble{max-width:62%;padding:10px 14px;border-radius:18px;font-size:.9rem;line-height:1.5;word-wrap:break-word;}
.bubble.sent{background:linear-gradient(135deg,var(--primary),#2e7d4f);color:#fff;border-bottom-right-radius:4px;}
.bubble.recv{background:#fff;color:#1a202c;border-bottom-left-radius:4px;box-shadow:0 1px 4px rgba(0,0,0,.07);}
.bubble-time{font-size:.68rem;margin-top:4px;opacity:.65;text-align:right;}
.bubble.recv .bubble-time{text-align:left;}
.chat-footer{padding:14px 16px;border-top:1px solid #f0f4f8;background:#fff;flex-shrink:0;}
.chat-input-row{display:flex;gap:10px;align-items:center;}
.chat-input-row input{flex:1;padding:11px 18px;border:1.5px solid #e2e8f0;border-radius:24px;font-size:.92rem;outline:none;transition:border .2s;}
.chat-input-row input:focus{border-color:var(--primary);}
.chat-send-btn{width:44px;height:44px;border-radius:50%;background:linear-gradient(135deg,var(--primary),#2e7d4f);border:none;color:#fff;font-size:1rem;cursor:pointer;display:flex;align-items:center;justify-content:center;flex-shrink:0;transition:opacity .2s;}
.chat-send-btn:hover{opacity:.85;}
/* no-chat placeholder */
.chat-placeholder{flex:1;display:flex;flex-direction:column;align-items:center;justify-content:center;color:#94a3b8;gap:10px;padding:40px;}
@media(max-width:768px){.chat-page{grid-template-columns:1fr;}.chat-sidebar{display:none;}.chat-sidebar.mobile-open{display:flex;position:fixed;inset:0;z-index:500;width:100%;}}
</style>

<div class="page-banner" style="background-image:url('<?php echo photoUrl("شات السياح.jpeg"); ?>');background-size:cover;background-position:center;">
    <h1><?php echo t('chat_tourist_title'); ?></h1>
</div>

<section class="section" style="background:var(--bg-light);padding-bottom:40px;">
<div class="container">
    <a href="<?php echo $base; ?>/tourist/index.php" class="btn btn-outline" style="margin-bottom:16px;display:inline-flex;align-items:center;gap:8px;font-size:.88rem;"><i class="fas fa-arrow-<?php echo isArabic() ? 'right' : 'left'; ?>"></i> <?php echo t('dash_back'); ?></a>

    <div class="chat-page">

        <!-- ===== SIDEBAR ===== -->
        <div class="chat-sidebar">
            <div class="sidebar-search">
                <input type="text" id="sidebarSearch" placeholder="<?php echo htmlspecialchars(t('chat_search_guides')); ?>" oninput="filterSidebar(this.value)">
            </div>
            <div class="sidebar-scroll" id="sidebarScroll">

                <!-- Active Conversations -->
                <?php if (!empty($conversations)): ?>
                <div class="sidebar-section-label">💬 <?php echo t('chat_conversations'); ?></div>
                <?php foreach ($conversations as $c):
                    $st = onlineSince($c['lastSeen']);
                    $isActive = $c['tourID'] == $activeGuideID;
                ?>
                <a href="?guide=<?php echo $c['tourID']; ?>" class="conv-item<?php echo $isActive?' active':''; ?>" data-name="<?php echo htmlspecialchars(strtolower($c['tourName'])); ?>">
                    <div class="conv-avatar-wrap">
                        <?php if (!empty($c['tourPhoto'])): ?>
                        <img src="<?php echo $base; ?>/uploads/profiles/<?php echo htmlspecialchars($c['tourPhoto']); ?>" class="conv-avatar" alt="" title="<?php echo htmlspecialchars(t('chat_view_profile')); ?>" onclick="event.preventDefault();event.stopPropagation();window.location.href='<?php echo $base; ?>/tourist/guide-profile.php?id=<?php echo $c['tourID']; ?>';">
                        <?php else: ?>
                        <div class="conv-avatar-placeholder" title="<?php echo htmlspecialchars(t('chat_view_profile')); ?>" onclick="event.preventDefault();event.stopPropagation();window.location.href='<?php echo $base; ?>/tourist/guide-profile.php?id=<?php echo $c['tourID']; ?>';"><i class="fas fa-user-tie"></i></div>
                        <?php endif; ?>
                        <span class="<?php echo $st['online']?'online-dot':'offline-dot'; ?>"></span>
                    </div>
                    <div class="conv-info">
                        <div class="conv-name"><?php echo htmlspecialchars($c['tourName']); ?></div>
                        <div class="conv-last"><?php echo htmlspecialchars(mb_substr($c['lastMsg']??'',0,35)); ?></div>
                    </div>
                    <?php if ($c['unread'] > 0): ?>
                    <div class="unread-badge"><?php echo (int)$c['unread']; ?></div>
                    <?php endif; ?>
                </a>
                <?php endforeach; endif; ?>

                <!-- Discover All Guides -->
                <div class="sidebar-section-label">🧭 <?php echo t('chat_discover_guides'); ?></div>
                <?php foreach ($allGuides as $g):
                    if (in_array($g['tourID'], $chatGuideIDs)) continue; // skip already in conversations
                    $st = onlineSince($g['lastSeen']);
                ?>
                <div class="disc-item" data-name="<?php echo htmlspecialchars(strtolower($g['tourName'])); ?>">
                    <div class="conv-avatar-wrap">
                        <?php if (!empty($g['tourPhoto'])): ?>
                        <img src="<?php echo $base; ?>/uploads/profiles/<?php echo htmlspecialchars($g['tourPhoto']); ?>" class="conv-avatar" style="cursor:pointer;" alt="" title="<?php echo htmlspecialchars(t('chat_view_profile')); ?>" onclick="window.location.href='<?php echo $base; ?>/tourist/guide-profile.php?id=<?php echo $g['tourID']; ?>';">
                        <?php else: ?>
                        <div class="conv-avatar-placeholder" style="cursor:pointer;" title="<?php echo htmlspecialchars(t('chat_view_profile')); ?>" onclick="window.location.href='<?php echo $base; ?>/tourist/guide-profile.php?id=<?php echo $g['tourID']; ?>';"><i class="fas fa-user-tie"></i></div>
                        <?php endif; ?>
                        <span class="<?php echo $st['online']?'online-dot':'offline-dot'; ?>"></span>
                    </div>
                    <div class="conv-info">
                        <div class="conv-name"><?php echo htmlspecialchars($g['tourName']); ?></div>
                        <div class="conv-last" style="color:<?php echo $st['online']?'#22c55e':'#94a3b8'; ?>;"><?php echo $st['label']; ?></div>
                    </div>
                    <a href="?guide=<?php echo $g['tourID']; ?>" class="disc-start-btn"><i class="fas fa-comment" style="margin-right:3px;"></i><?php echo t('chat_start'); ?></a>
                </div>
                <?php endforeach; ?>

            </div>
        </div><!-- /sidebar -->

        <!-- ===== CHAT MAIN ===== -->
        <div class="chat-main">
        <?php if ($activeGuide):
            $aSt = onlineSince($activeGuide['lastSeen']);
            $avatarUrl = !empty($activeGuide['tourPhoto']) ? $base.'/uploads/profiles/'.htmlspecialchars($activeGuide['tourPhoto']) : null;
            $guideProfileUrl = $base.'/tourist/guide-profile.php?id='.$activeGuideID;
        ?>
            <!-- Header bar -->
            <div class="chat-header-bar">
                <div class="chat-header-avatar-wrap" onclick="window.open('<?php echo $guideProfileUrl; ?>','_blank');" title="<?php echo htmlspecialchars(t('chat_view_profile')); ?>">
                    <?php if ($avatarUrl): ?>
                    <img src="<?php echo $avatarUrl; ?>" class="chat-header-avatar" alt="">
                    <?php else: ?>
                    <div class="chat-header-ph"><i class="fas fa-user-tie"></i></div>
                    <?php endif; ?>
                    <span class="status-dot-h" style="background:<?php echo $aSt['online']?'#22c55e':'#d1d5db'; ?>;"></span>
                </div>
                <div>
                    <div style="font-weight:700;font-size:1rem;color:#1a202c;"><?php echo htmlspecialchars($activeGuide['tourName']); ?></div>
                    <div style="font-size:.78rem;color:<?php echo $aSt['online']?'#22c55e':'#94a3b8'; ?>;margin-top:1px;" id="statusLabel">
                        <?php if ($aSt['online']): ?><i class="fas fa-circle" style="font-size:.5rem;margin-right:3px;"></i><?php endif; ?>
                        <?php echo $aSt['label']; ?>
                    </div>
                </div>
                <a href="<?php echo $base; ?>/tourist/chat.php" style="margin-left:auto;color:#64748b;text-decoration:none;font-size:.85rem;display:flex;align-items:center;gap:4px;"><i class="fas fa-arrow-<?php echo isArabic() ? 'right' : 'left'; ?>"></i> <?php echo t('chat_back'); ?></a>
            </div>

            <!-- Messages body -->
            <div class="chat-body" id="chatBody">
                <?php if (empty($messages)): ?>
                <div style="text-align:center;color:#94a3b8;margin-top:30px;font-size:.9rem;">
                    <i class="fas fa-comments" style="font-size:2rem;opacity:.3;display:block;margin-bottom:10px;"></i>
                    <?php echo t('chat_no_messages_hello'); ?>
                </div>
                <?php endif; ?>
                <?php foreach ($messages as $m):
                    $isSent = $m['userType'] === 'tourist';
                ?>
                <div class="msg-row<?php echo $isSent?' sent':''; ?>" data-id="<?php echo $m['chatID']; ?>">
                    <?php if (!$isSent && $avatarUrl): ?>
                    <img src="<?php echo $avatarUrl; ?>" class="msg-avatar" alt="">
                    <?php elseif (!$isSent): ?>
                    <div class="msg-avatar-ph"><i class="fas fa-user-tie"></i></div>
                    <?php endif; ?>
                    <div class="bubble <?php echo $isSent?'sent':'recv'; ?>">
                        <?php echo nl2br(htmlspecialchars($m['chatMessage'])); ?>
                        <div class="bubble-time"><?php echo timeAgo($m['chatDate']); ?></div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>

            <!-- Input footer -->
            <div class="chat-footer">
                <div class="chat-input-row">
                    <input type="text" id="msgInput" placeholder="<?php echo htmlspecialchars(t('chat_placeholder')); ?>" autocomplete="off" onkeydown="if(event.key==='Enter'&&!event.shiftKey){event.preventDefault();sendMsg();}">
                    <button class="chat-send-btn" onclick="sendMsg()"><i class="fas fa-paper-plane"></i></button>
                </div>
            </div>

        <?php else: ?>
            <div class="chat-placeholder">
                <i class="fas fa-comments" style="font-size:3.5rem;opacity:.15;"></i>
                <p style="font-size:1rem;font-weight:600;"><?php echo t('chat_select_conv'); ?></p>
                <p style="font-size:.85rem;"><?php echo t('chat_select_guide_sub'); ?></p>
            </div>
        <?php endif; ?>
        </div><!-- /chat-main -->

    </div><!-- /chat-page -->
</div></section><script>
(function(){
'use strict';
var BASE = '<?php echo $base; ?>';
var CHAT_I18N = <?php echo json_encode([
    'justNow' => t('chat_just_now'),
    'minAgo' => t('chat_min_ago'),
    'hrAgo' => t('chat_hr_ago'),
    'onlineNow' => t('chat_online_now'),
    'lastSeenMin' => t('chat_last_seen_min'),
    'lastSeenHr' => t('chat_last_seen_hr'),
], JSON_UNESCAPED_UNICODE); ?>;
var GUIDE_ID = <?php echo $activeGuideID ?: 'null'; ?>;
var lastMsgID = <?php echo !empty($messages) ? (int)end($messages)['chatID'] : 0; ?>;
var pollingInterval;

/* --- send message via AJAX --- */
window.sendMsg = function() {
    var inp = document.getElementById('msgInput');
    var txt = inp ? inp.value.trim() : '';
    if (!txt || !GUIDE_ID) return;
    inp.value = '';
    var fd = new FormData();
    fd.append('action','send'); fd.append('guide_id',GUIDE_ID); fd.append('message',txt);
    fetch(BASE+'/tourist/chat_ajax.php', {method:'POST',body:fd})
    .then(function(r){return r.json();})
    .then(function(d){
        if(d.success){ appendMsg(txt,'tourist',d.chatDate,d.chatID); }
    });
};

function appendMsg(text, type, dateStr, id) {
    var body = document.getElementById('chatBody'); if(!body) return;
    var isSent = (type === 'tourist');
    var row = document.createElement('div');
    row.className = 'msg-row' + (isSent?' sent':'');
    row.dataset.id = id;
    var ago = relTime(new Date(dateStr));
    var ph = '<div class="msg-avatar-ph"><i class="fas fa-user-tie"></i></div>';
    var avatarHtml = isSent ? '' : (guideAvatarSrc ? '<img src="'+guideAvatarSrc+'" class="msg-avatar" alt="">' : ph);
    row.innerHTML = avatarHtml +
        '<div class="bubble '+(isSent?'sent':'recv')+'">' +
        escHtml(text) +
        '<div class="bubble-time">'+ago+'</div>' +
        '</div>';
    body.appendChild(row);
    body.scrollTop = body.scrollHeight;
    if (id > lastMsgID) lastMsgID = id;
}

function escHtml(s){ return s.replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;'); }

function relTime(d){
    var sec = Math.floor((Date.now()-d.getTime())/1000);
    if(sec<60) return CHAT_I18N.justNow;
    if(sec<3600) return CHAT_I18N.minAgo.replace('%d', Math.floor(sec/60));
    if(sec<86400) return CHAT_I18N.hrAgo.replace('%d', Math.floor(sec/3600));
    return d.toLocaleDateString();
}

var guideAvatarSrc = <?php echo ($activeGuide && !empty($activeGuide['tourPhoto'])) ? '"'.$base.'/uploads/profiles/'.htmlspecialchars($activeGuide['tourPhoto']).'"' : 'null'; ?>;

/* --- poll for new messages --- */
function pollMessages() {
    if(!GUIDE_ID) return;
    fetch(BASE+'/tourist/chat_ajax.php?action=fetch&guide_id='+GUIDE_ID+'&after_id='+lastMsgID)
    .then(function(r){return r.json();})
    .then(function(d){
        if(d.success && d.messages && d.messages.length){
            d.messages.forEach(function(m){
                appendMsg(m.chatMessage, m.userType, m.chatDate, m.chatID);
            });
        }
    });
}

/* --- poll guide online status --- */
function pollStatus() {
    if(!GUIDE_ID) return;
    fetch(BASE+'/tourist/chat_ajax.php?action=status&guide_id='+GUIDE_ID)
    .then(function(r){return r.json();})
    .then(function(d){
        var el = document.getElementById('statusLabel'); if(!el) return;
        if(d.online){ el.style.color='#22c55e'; el.innerHTML='<i class="fas fa-circle" style="font-size:.5rem;margin-right:3px;"></i>'+CHAT_I18N.onlineNow; }
        else if(d.lastSeen){
            var diff = Math.floor((Date.now()-new Date(d.lastSeen).getTime())/1000);
            var label = diff<3600 ? CHAT_I18N.lastSeenMin.replace('%d', Math.floor(diff/60)) : CHAT_I18N.lastSeenHr.replace('%d', Math.floor(diff/3600));
            el.style.color='#94a3b8'; el.textContent=label;
        }
        // Update dot in header
        var dot = document.querySelector('.status-dot-h');
        if(dot) dot.style.background = d.online ? '#22c55e' : '#d1d5db';
    });
}

/* --- sidebar search --- */
window.filterSidebar = function(q) {
    q = (q||'').toLowerCase();
    document.querySelectorAll('.conv-item,.disc-item').forEach(function(el){
        el.style.display = (!q || el.dataset.name.includes(q)) ? '' : 'none';
    });
};

/* --- init --- */
if(GUIDE_ID){
    var body = document.getElementById('chatBody');
    if(body) body.scrollTop = body.scrollHeight;
    pollingInterval = setInterval(pollMessages, 3000);
    setInterval(pollStatus, 30000);
}

}());
</script>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>