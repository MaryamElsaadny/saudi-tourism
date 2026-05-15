<?php
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/translations.php';
require_once __DIR__ . '/../config/database.php';
requireRole('guide');

$pageTitle = t('chat_guide_title');
$guideID         = (int)getUserId();
$activeTouristID = isset($_GET['tourist']) ? (int)$_GET['tourist'] : 0;

// Update guide lastSeen
try { $pdo->prepare("UPDATE tourguide SET lastSeen=NOW() WHERE tourID=?")->execute([$guideID]); } catch(Exception $e){}

// All tourists this guide has interacted with (chat, group trip, private trip)
$convStmt = $pdo->prepare("
    SELECT DISTINCT t.touristID, t.touristName, t.touristPhoto,
           (SELECT chatMessage FROM chat c2 WHERE c2.touristID=t.touristID AND c2.guideID=? ORDER BY c2.chatDate DESC LIMIT 1) AS lastMsg,
           (SELECT MAX(chatDate) FROM chat c4 WHERE c4.touristID=t.touristID AND c4.guideID=?) AS lastChatDate,
           (SELECT COUNT(*) FROM chat c3 WHERE c3.touristID=t.touristID AND c3.guideID=? AND c3.userType='tourist' AND c3.isRead=0) AS unread
    FROM tourist t
    LEFT JOIN chat c ON c.touristID = t.touristID AND c.guideID = ?
    LEFT JOIN bookingtrip bt ON bt.touristID = t.touristID 
    LEFT JOIN grouptrip gt ON gt.tripID = bt.tripID AND gt.guideID = ?
    LEFT JOIN requesttour rt ON rt.touristID = t.touristID AND rt.guideID = ?
    WHERE c.chatID IS NOT NULL OR gt.tripID IS NOT NULL OR rt.requestID IS NOT NULL
    ORDER BY lastChatDate DESC
");
$convStmt->execute([$guideID, $guideID, $guideID, $guideID, $guideID, $guideID]);
$conversations  = $convStmt->fetchAll(PDO::FETCH_ASSOC);
$chatTouristIDs = array_column($conversations, 'touristID');

// Discover all other tourists in the system
$allTourists = $pdo->query("SELECT touristID, touristName, touristPhoto FROM tourist ORDER BY touristName ASC")->fetchAll(PDO::FETCH_ASSOC);

// Active tourist info + messages
$activeTourist = null;
$messages      = [];
if ($activeTouristID) {
    $ts = $pdo->prepare("SELECT * FROM tourist WHERE touristID=? LIMIT 1");
    $ts->execute([$activeTouristID]);
    $activeTourist = $ts->fetch(PDO::FETCH_ASSOC);
    if ($activeTourist) {
        $pdo->prepare("UPDATE chat SET isRead=1 WHERE touristID=? AND guideID=? AND userType='tourist' AND isRead=0")
            ->execute([$activeTouristID, $guideID]);
        $ms = $pdo->prepare("SELECT * FROM chat WHERE touristID=? AND guideID=? ORDER BY chatDate ASC");
        $ms->execute([$activeTouristID, $guideID]);
        $messages = $ms->fetchAll(PDO::FETCH_ASSOC);
    }
}

function onlineSince($lastSeen): array {
    return ['online'=>false,'label'=>'Tourist'];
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

<div class="page-banner" style="background-image:url('<?php echo photoUrl("شات الجايد.jpeg"); ?>');background-size:cover;background-position:center;">
    <h1><?php echo t('chat_guide_title'); ?></h1>
</div>

<section class="section" style="background:var(--bg-light);padding-bottom:40px;">
<div class="container">
    <a href="<?php echo $base; ?>/guide/index.php" class="btn btn-outline" style="margin-bottom:16px;display:inline-flex;align-items:center;gap:8px;font-size:.88rem;"><i class="fas fa-arrow-<?php echo isArabic() ? 'right' : 'left'; ?>"></i> <?php echo t('dash_back'); ?></a>

    <div class="chat-page">

        <!-- ===== SIDEBAR ===== -->
        <div class="chat-sidebar">
            <div class="sidebar-search">
                <input type="text" id="sidebarSearch" placeholder="<?php echo htmlspecialchars(t('chat_search_tourists')); ?>" oninput="filterSidebar(this.value)">
            </div>
            <div class="sidebar-scroll" id="sidebarScroll">

                <!-- Active Conversations -->
                <?php if (!empty($conversations)): ?>
                <div class="sidebar-section-label">💬 <?php echo t('chat_conversations'); ?></div>
                <?php foreach ($conversations as $c):
                    $isActive = $c['touristID'] == $activeTouristID;
                ?>
                <a href="?tourist=<?php echo $c['touristID']; ?>" class="conv-item<?php echo $isActive?' active':''; ?>" data-name="<?php echo htmlspecialchars(strtolower($c['touristName'])); ?>">
                    <div class="conv-avatar-wrap">
                        <?php if (!empty($c['touristPhoto'])): ?>
                        <img src="<?php echo $base; ?>/uploads/profiles/<?php echo htmlspecialchars($c['touristPhoto']); ?>" class="conv-avatar" alt="" title="<?php echo htmlspecialchars(t('chat_view_profile')); ?>" onclick="event.preventDefault();event.stopPropagation();openTouristModal(<?php echo $c['touristID']; ?>);">
                        <?php else: ?>
                        <div class="conv-avatar-placeholder" title="<?php echo htmlspecialchars(t('chat_view_profile')); ?>" onclick="event.preventDefault();event.stopPropagation();openTouristModal(<?php echo $c['touristID']; ?>);"><i class="fas fa-user"></i></div>
                        <?php endif; ?>
                        <span class="offline-dot"></span>
                    </div>
                    <div class="conv-info">
                        <div class="conv-name"><?php echo htmlspecialchars($c['touristName']); ?></div>
                        <div class="conv-last"><?php echo htmlspecialchars(mb_substr($c['lastMsg']??'',0,35)); ?></div>
                    </div>
                    <?php if ($c['unread'] > 0): ?>
                    <div class="unread-badge"><?php echo (int)$c['unread']; ?></div>
                    <?php endif; ?>
                </a>
                <?php endforeach; endif; ?>

                <!-- Discover Tourists -->
                <div class="sidebar-section-label">🧭 <?php echo t('chat_discover_tourists'); ?></div>
                <?php foreach ($allTourists as $t):
                    if (in_array($t['touristID'], $chatTouristIDs)) continue; // skip already in conversations
                ?>
                <div class="disc-item" data-name="<?php echo htmlspecialchars(strtolower($t['touristName'])); ?>">
                    <div class="conv-avatar-wrap">
                        <?php if (!empty($t['touristPhoto'])): ?>
                        <img src="<?php echo $base; ?>/uploads/profiles/<?php echo htmlspecialchars($t['touristPhoto']); ?>" class="conv-avatar" style="cursor:pointer;" alt="" title="<?php echo htmlspecialchars(t('chat_view_profile')); ?>" onclick="openTouristModal(<?php echo $t['touristID']; ?>);">
                        <?php else: ?>
                        <div class="conv-avatar-placeholder" style="cursor:pointer;" title="<?php echo htmlspecialchars(t('chat_view_profile')); ?>" onclick="openTouristModal(<?php echo $t['touristID']; ?>);"><i class="fas fa-user"></i></div>
                        <?php endif; ?>
                        <span class="offline-dot"></span>
                    </div>
                    <div class="conv-info">
                        <div class="conv-name"><?php echo htmlspecialchars($t['touristName']); ?></div>
                        <div class="conv-last" style="color:#94a3b8;"><?php echo t('chat_role_tourist'); ?></div>
                    </div>
                    <a href="?tourist=<?php echo $t['touristID']; ?>" class="disc-start-btn"><i class="fas fa-comment" style="margin-right:3px;"></i><?php echo t('chat_start'); ?></a>
                </div>
                <?php endforeach; ?>

            </div>
        </div><!-- /sidebar -->

        <!-- ===== CHAT MAIN ===== -->
        <div class="chat-main">
        <?php if ($activeTourist):
            $avatarUrl = !empty($activeTourist['touristPhoto']) ? $base.'/uploads/profiles/'.htmlspecialchars($activeTourist['touristPhoto']) : null;
        ?>
            <!-- Header bar -->
            <div class="chat-header-bar">
                <div class="chat-header-avatar-wrap" onclick="openTouristModal(<?php echo $activeTouristID; ?>);" title="<?php echo htmlspecialchars(t('chat_view_profile')); ?>" style="cursor:pointer;">
                    <?php if ($avatarUrl): ?>
                    <img src="<?php echo $avatarUrl; ?>" class="chat-header-avatar" alt="">
                    <?php else: ?>
                    <div class="chat-header-ph"><i class="fas fa-user"></i></div>
                    <?php endif; ?>
                </div>
                <div>
                    <div style="font-weight:700;font-size:1rem;color:#1a202c;"><?php echo htmlspecialchars($activeTourist['touristName']); ?></div>
                    <div style="font-size:.78rem;color:#94a3b8;margin-top:1px;"><?php echo t('chat_role_tourist'); ?></div>
                </div>
                <button onclick="openTouristModal(<?php echo $activeTouristID; ?>)" style="margin-left:auto;background:linear-gradient(135deg,var(--primary),#2e7d4f);color:#fff;border:none;border-radius:8px;padding:8px 16px;font-size:.82rem;font-weight:700;cursor:pointer;display:flex;align-items:center;gap:6px;"><i class="fas fa-star"></i> <?php echo t('chat_rate_tourist'); ?></button>
                <a href="<?php echo $base; ?>/guide/chat.php" style="margin-left:10px;color:#64748b;text-decoration:none;font-size:.85rem;display:flex;align-items:center;gap:4px;"><i class="fas fa-arrow-<?php echo isArabic() ? 'right' : 'left'; ?>"></i> <?php echo t('chat_back'); ?></a>
            </div>

            <!-- Messages body -->
            <div class="chat-body" id="chatBody">
                <?php if (empty($messages)): ?>
                <div style="text-align:center;color:#94a3b8;margin-top:30px;font-size:.9rem;">
                    <i class="fas fa-comments" style="font-size:2rem;opacity:.3;display:block;margin-bottom:10px;"></i>
                    <?php echo t('chat_no_messages'); ?>
                </div>
                <?php endif; ?>
                <?php foreach ($messages as $m):
                    $isSent = $m['userType'] === 'guide';
                ?>
                <div class="msg-row<?php echo $isSent?' sent':''; ?>" data-id="<?php echo $m['chatID']; ?>">
                    <?php if (!$isSent && $avatarUrl): ?>
                    <img src="<?php echo $avatarUrl; ?>" class="msg-avatar" alt="">
                    <?php elseif (!$isSent): ?>
                    <div class="msg-avatar-ph"><i class="fas fa-user"></i></div>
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
                    <input type="text" id="msgInput" placeholder="Type a message..." autocomplete="off" onkeydown="if(event.key==='Enter'&&!event.shiftKey){event.preventDefault();sendMsg();}">
                    <button class="chat-send-btn" onclick="sendMsg()"><i class="fas fa-paper-plane"></i></button>
                </div>
            </div>

        <?php else: ?>
            <div class="chat-placeholder">
                <i class="fas fa-comments" style="font-size:3.5rem;opacity:.15;"></i>
                <p style="font-size:1rem;font-weight:600;"><?php echo t('chat_select_title'); ?></p>
                <p style="font-size:.85rem;"><?php echo t('chat_select_sub'); ?></p>
            </div>
        <?php endif; ?>
        </div><!-- /chat-main -->

    </div><!-- /chat-page -->
</div></section>

<!-- ===== TOURIST PROFILE MODAL ===== -->
<div id="touristModal" style="display:none;position:fixed;inset:0;z-index:9000;background:rgba(0,0,0,.55);align-items:center;justify-content:center;">
  <div style="background:#fff;border-radius:20px;padding:0;max-width:500px;width:92%;position:relative;max-height:92vh;overflow-y:auto;box-shadow:0 20px 60px rgba(0,0,0,.25);">
    <button onclick="closeModal()" style="position:absolute;top:14px;right:16px;background:none;border:none;font-size:1.3rem;cursor:pointer;color:#64748b;z-index:10;">✕</button>
    <div id="modalContent"><div style="text-align:center;padding:60px;"><i class="fas fa-spinner fa-spin" style="font-size:2rem;color:var(--primary);"></i></div></div>
  </div>
</div>

<script>
(function(){
'use strict';
var BASE='<?php echo $base; ?>';
var CHAT_I18N=<?php echo json_encode([
    'loadFail' => t('chat_modal_load_fail'),
    'prefsNone' => t('chat_modal_prefs_none'),
    'tripsNone' => t('chat_modal_trips_none'),
    'privateTrip' => t('chat_modal_private_trip'),
    'any' => t('chat_modal_any'),
    'updateReview' => t('chat_modal_update_review'),
    'submitReview' => t('chat_modal_submit_review'),
    'sharePh' => t('guide_reviews_share_ph'),
    'minWords' => t('guide_reviews_min_words'),
    'roleTourist' => t('chat_role_tourist'),
    'nationality' => t('chat_nationality'),
    'gender' => t('chat_gender'),
    'email' => t('chat_email'),
    'phone' => t('chat_phone'),
    'prefs' => t('chat_modal_prefs_heading'),
    'trips' => t('chat_modal_trips_heading'),
    'prevReviews' => t('chat_modal_prev_reviews'),
    'networkError' => t('chat_network_error'),
    'season' => t('chat_pref_season'),
    'budget' => t('chat_pref_budget'),
    'transport' => t('chat_pref_transport'),
    'food' => t('chat_pref_food'),
], JSON_UNESCAPED_UNICODE); ?>;
var TOURIST_ID=<?php echo $activeTouristID ?: 'null'; ?>;
var lastMsgID=<?php echo !empty($messages)?(int)end($messages)['chatID']:0; ?>;
var touristAvatarSrc=<?php echo ($activeTourist&&!empty($activeTourist['touristPhoto']))?'"'.$base.'/uploads/profiles/'.htmlspecialchars($activeTourist['touristPhoto']).'"':'null'; ?>;
var _starSel=5;

/* ── MODAL OPEN ───────────────────────────────────────────────────────── */
window.openTouristModal=function(tid){
  var m=document.getElementById('touristModal');
  m.style.display='flex';
  document.getElementById('modalContent').innerHTML='<div style="text-align:center;padding:60px;"><i class="fas fa-spinner fa-spin" style="font-size:2rem;color:var(--primary);"></i></div>';
  fetch(BASE+'/guide/chat_ajax.php?action=tourist_info&tourist_id='+tid)
  .then(function(r){return r.json();})
  .then(function(resp){
    if(!resp.success){
      document.getElementById('modalContent').innerHTML='<div style="padding:30px;color:#dc2626;text-align:center;"><i class="fas fa-exclamation-circle" style="font-size:2rem;display:block;margin-bottom:10px;"></i>'+escHtml(resp.message||CHAT_I18N.loadFail)+'</div>';
      return;
    }
    var d=resp.data;
    var t=d.tourist;
    
    /* Avatar */
    var av=t.touristPhoto
      ?'<img src="'+BASE+'/uploads/profiles/'+escHtml(t.touristPhoto)+'" style="width:90px;height:90px;border-radius:50%;object-fit:cover;border:3px solid var(--primary);display:block;margin:0 auto;box-shadow:0 8px 24px rgba(0,0,0,.2);">'
      :'<div style="width:90px;height:90px;border-radius:50%;background:linear-gradient(135deg,var(--primary),#2e7d4f);display:flex;align-items:center;justify-content:center;margin:0 auto;box-shadow:0 8px 24px rgba(0,0,0,.2);"><i class="fas fa-user" style="color:#fff;font-size:2.2rem;"></i></div>';
    
    /* Preferences */
    var prefHtml='';
    if(d.preferences){
      prefHtml='<div style="display:grid;grid-template-columns:1fr 1fr;gap:10px;background:#f8fafc;padding:12px 14px;border-radius:12px;margin-bottom:20px;font-size:.82rem;">'
        +'<div><span style="color:#94a3b8;display:block;font-size:.7rem;text-transform:uppercase;font-weight:700;margin-bottom:2px;">'+escHtml(CHAT_I18N.season)+'</span><span style="color:#334155;font-weight:600;"><i class="fas fa-cloud-sun" style="margin-right:4px;"></i>'+escHtml(d.preferences.PrefSeason||CHAT_I18N.any)+'</span></div>'
        +'<div><span style="color:#94a3b8;display:block;font-size:.7rem;text-transform:uppercase;font-weight:700;margin-bottom:2px;">'+escHtml(CHAT_I18N.budget)+'</span><span style="color:#334155;font-weight:600;"><i class="fas fa-wallet" style="margin-right:4px;"></i>'+escHtml(d.preferences.PrefBudgetLimit||CHAT_I18N.any)+'</span></div>'
        +'<div><span style="color:#94a3b8;display:block;font-size:.7rem;text-transform:uppercase;font-weight:700;margin-bottom:2px;">'+escHtml(CHAT_I18N.transport)+'</span><span style="color:#334155;font-weight:600;"><i class="fas fa-car" style="margin-right:4px;"></i>'+escHtml(d.preferences.PrefTransport||CHAT_I18N.any)+'</span></div>'
        +'<div><span style="color:#94a3b8;display:block;font-size:.7rem;text-transform:uppercase;font-weight:700;margin-bottom:2px;">'+escHtml(CHAT_I18N.food)+'</span><span style="color:#334155;font-weight:600;"><i class="fas fa-utensils" style="margin-right:4px;"></i>'+escHtml(d.preferences.PrefFood||CHAT_I18N.any)+'</span></div>'
        +'</div>';
    } else {
        prefHtml='<div style="background:#f8fafc;padding:12px;border-radius:12px;margin-bottom:20px;font-size:.82rem;color:#94a3b8;text-align:center;">'+escHtml(CHAT_I18N.prefsNone)+'</div>';
    }

    /* Trips HTML */
    var tripsHtml='';
    if(d.trips&&d.trips.length){
      d.trips.forEach(function(tr){
        tripsHtml+='<div style="display:flex;align-items:center;gap:8px;padding:8px 12px;background:#eff6ff;border-radius:8px;margin-bottom:6px;font-size:.83rem;"><i class="fas fa-users" style="color:#3b82f6;"></i><span><b>'+escHtml(tr.tripTitle)+'</b> &mdash; '+escHtml(tr.startDate||'')+'</span><span style="margin-left:auto;font-size:.75rem;color:'+(tr.bookingState==='accepted'?'#16a34a':'#94a3b8')+';">'+escHtml(tr.bookingState||'')+'</span></div>';
      });
    }
    if(d.private_trips&&d.private_trips.length){
      d.private_trips.forEach(function(tr){
        tripsHtml+='<div style="display:flex;align-items:center;gap:8px;padding:8px 12px;background:#f0fdf4;border-radius:8px;margin-bottom:6px;font-size:.83rem;"><i class="fas fa-route" style="color:var(--primary);"></i><span><b>'+(escHtml(tr.Destination)||CHAT_I18N.privateTrip)+'</b> &mdash; '+escHtml(tr.startDate||'')+'</span><span style="margin-left:auto;font-size:.75rem;color:#94a3b8;">'+escHtml(tr.requestState||'')+'</span></div>';
      });
    }
    if(!tripsHtml) tripsHtml='<p style="color:#94a3b8;font-size:.85rem;margin:0;">'+escHtml(CHAT_I18N.tripsNone)+'</p>';
    
    /* Previous Reviews HTML */
    var revHtml='';
    if(d.reviews&&d.reviews.length){
      d.reviews.forEach(function(rv){
        var stars='';for(var s=1;s<=5;s++)stars+='<i class="fas fa-star" style="color:'+(s<=rv.rating?'#f59e0b':'#d1d5db')+';font-size:.85rem;"></i>';
        revHtml+='<div style="background:#f9fafb;border-radius:10px;padding:12px 14px;margin-bottom:8px;border-left:3px solid #f59e0b;">'
          +'<div style="display:flex;align-items:center;gap:8px;margin-bottom:6px;">'+stars+'<span style="font-size:.75rem;color:#94a3b8;margin-left:auto;">'+escHtml(rv.reviewDate||'')+'</span></div>'
          +'<p style="margin:0;font-size:.88rem;color:#4b5563;">&#8220;'+escHtml(rv.reviewBody||'')+'&#8221;</p>'
          +'</div>';
      });
    }
    
    /* Existing review for form */
    var existRating=d.existing_review?parseInt(d.existing_review.rating):5;
    var existBody=d.existing_review?escHtml(d.existing_review.reviewBody||''):'';
    var btnLabel=d.existing_review?CHAT_I18N.updateReview:CHAT_I18N.submitReview;
    
    /* Build full modal */
    document.getElementById('modalContent').innerHTML=
      /* Header */
      '<div style="background:linear-gradient(135deg,var(--primary),#2e7d4f);padding:28px 24px 20px;border-radius:20px 20px 0 0;text-align:center;">'
        +av
        +'<h3 style="margin:12px 0 4px;font-size:1.25rem;color:#fff;font-weight:800;">'+escHtml(t.touristName)+'</h3>'
        +'<p style="color:rgba(255,255,255,.75);font-size:.85rem;margin:0;">'+(t.Nationality||CHAT_I18N.roleTourist)+'</p>'
      +'</div>'
      /* Body */
      +'<div style="padding:22px 24px;">'
        /* Preferences */
        +'<h4 style="font-size:.8rem;font-weight:700;text-transform:uppercase;letter-spacing:.06em;color:#94a3b8;margin:0 0 10px;">🏷 '+escHtml(CHAT_I18N.prefs)+'</h4>'
        +prefHtml
        /* Trips */
        +'<h4 style="font-size:.8rem;font-weight:700;text-transform:uppercase;letter-spacing:.06em;color:#94a3b8;margin:0 0 10px;">🗺 '+escHtml(CHAT_I18N.trips)+'</h4>'
        +tripsHtml
        /* Reviews */
        +(revHtml?'<h4 style="font-size:.8rem;font-weight:700;text-transform:uppercase;letter-spacing:.06em;color:#94a3b8;margin:16px 0 10px;">⭐ '+escHtml(CHAT_I18N.prevReviews)+'</h4>'+revHtml:'')
        /* Rating form */
        +'<div style="border-top:1px solid #f0f4f8;margin-top:18px;padding-top:18px;">'
          +'<h4 style="font-size:.95rem;font-weight:700;color:var(--primary-dark);margin:0 0 12px;"><i class="fas fa-star" style="color:#f59e0b;margin-right:5px;"></i>'+btnLabel+'</h4>'
          +'<div id="starRow" style="display:flex;gap:6px;margin-bottom:12px;"></div>'
          +'<textarea id="reviewBody" rows="3" placeholder="'+escHtml(CHAT_I18N.sharePh)+'" style="width:100%;padding:10px 12px;border:1.5px solid #e2e8f0;border-radius:10px;font-size:.9rem;box-sizing:border-box;resize:vertical;font-family:inherit;">'+existBody+'</textarea>'
          +'<button id="submitBtn" onclick="submitRating('+t.touristID+')" style="margin-top:10px;width:100%;padding:12px;background:linear-gradient(135deg,var(--primary),#2e7d4f);color:#fff;border:none;border-radius:10px;font-weight:700;font-size:.95rem;cursor:pointer;transition:opacity .2s;">'+btnLabel+'</button>'
          +'<div id="rateMsg" style="margin-top:8px;font-size:.88rem;font-weight:600;text-align:center;"></div>'
        +'</div>'
      +'</div>';
    buildStars(existRating);
  })
  .catch(function(){
    document.getElementById('modalContent').innerHTML='<div style="padding:30px;color:#dc2626;text-align:center;">'+escHtml(CHAT_I18N.networkError)+'</div>';
  });
};

/* ── BUILD STARS ────────────────────────────────────────────────────────── */
function buildStars(sel){
  _starSel=sel||5;
  var row=document.getElementById('starRow');if(!row)return;
  row.innerHTML='';
  for(var i=1;i<=5;i++){
    var s=document.createElement('i');
    s.className='fas fa-star';
    s.style.cssText='font-size:2rem;cursor:pointer;color:'+(i<=_starSel?'#f59e0b':'#d1d5db')+';transition:color .1s;margin-right:2px;';
    s.dataset.val=i;
    s.onclick=(function(v){return function(){_starSel=v;buildStars(v);};})(i);
    s.onmouseover=(function(v){return function(){document.querySelectorAll('#starRow i').forEach(function(x){x.style.color=parseInt(x.dataset.val)<=v?'#f59e0b':'#d1d5db';});};})(i);
    s.onmouseout=function(){buildStars(_starSel);};
    row.appendChild(s);
  }
}

/* ── SUBMIT RATING ──────────────────────────────────────────────────────── */
window.submitRating=function(tid){
  var rating=_starSel||5;
  var bodyEl=document.getElementById('reviewBody');
  var body=(bodyEl?bodyEl.value:'').trim();
  var msg=document.getElementById('rateMsg');
  var btn=document.getElementById('submitBtn');
  if(body.length<3){msg.style.color='#dc2626';msg.textContent=CHAT_I18N.minWords;return;}
  if(btn){btn.disabled=true;btn.style.opacity='.6';}
  var fd=new FormData();
  fd.append('tourist_id',tid);fd.append('rating',rating);fd.append('body',body);
  fetch(BASE+'/guide/submit_tourist_review.php',{method:'POST',body:fd})
  .then(function(r){return r.json();})
  .then(function(d){
    msg.style.color=d.success?'#16a34a':'#dc2626';
    msg.textContent=d.message;
    if(btn){btn.disabled=false;btn.style.opacity='1';}
    if(d.success){
      /* Live update: rebuild stars to reflect new rating + update button label */
      buildStars(d.rating);
      var b=document.getElementById('submitBtn');if(b)b.textContent='Update Review';
      /* Refresh modal to show updated review */
      setTimeout(function(){ window.openTouristModal(tid); }, 1200);
    }
  })
  .catch(function(){
    msg.style.color='#dc2626'; msg.textContent=CHAT_I18N.networkError;
    if(btn){btn.disabled=false;btn.style.opacity='1';}
  });
};

/* ── CLOSE MODAL ────────────────────────────────────────────────────────── */
window.closeModal=function(){ document.getElementById('touristModal').style.display='none'; };
document.getElementById('touristModal').addEventListener('click',function(e){if(e.target===this)closeModal();});

/* ── SEND MESSAGE ───────────────────────────────────────────────────────── */
window.sendMsg=function(){
  var inp=document.getElementById('msgInput');
  var txt=inp?inp.value.trim():'';
  if(!txt||!TOURIST_ID)return;
  inp.value='';
  var fd=new FormData();
  fd.append('action','send');fd.append('tourist_id',TOURIST_ID);fd.append('message',txt);
  fetch(BASE+'/guide/chat_ajax.php',{method:'POST',body:fd})
  .then(function(r){return r.json();})
  .then(function(d){if(d.success)appendMsg(txt,'guide',d.chatDate,d.chatID);});
};

function appendMsg(text,type,dateStr,id){
  var body=document.getElementById('chatBody');if(!body)return;
  var isSent=(type==='guide');
  var row=document.createElement('div');
  row.className='msg-row'+(isSent?' sent':'');
  row.dataset.id=id;
  var ago=relTime(new Date(dateStr));
  var ph='<div class="msg-avatar-ph"><i class="fas fa-user"></i></div>';
  var avH=isSent?'':(touristAvatarSrc?'<img src="'+touristAvatarSrc+'" class="msg-avatar" alt="">':ph);
  row.innerHTML=avH+'<div class="bubble '+(isSent?'sent':'recv')+'">'+escHtml(text)+'<div class="bubble-time">'+ago+'</div></div>';
  body.appendChild(row);
  body.scrollTop=body.scrollHeight;
  if(id>lastMsgID)lastMsgID=id;
}

function escHtml(s){if(!s)return '';return String(s).replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/"/g,'&quot;');}
function relTime(d){var s=Math.floor((Date.now()-d.getTime())/1000);if(s<60)return 'just now';if(s<3600)return Math.floor(s/60)+' min ago';if(s<86400)return Math.floor(s/3600)+' hr ago';return d.toLocaleDateString();}

function pollMessages(){
  if(!TOURIST_ID)return;
  fetch(BASE+'/guide/chat_ajax.php?action=fetch&tourist_id='+TOURIST_ID+'&after_id='+lastMsgID)
  .then(function(r){return r.json();})
  .then(function(d){if(d.success&&d.messages&&d.messages.length)d.messages.forEach(function(m){appendMsg(m.chatMessage,m.userType,m.chatDate,m.chatID);});});
}

window.filterSidebar=function(q){
  q=(q||'').toLowerCase();
  document.querySelectorAll('.conv-item,.disc-item').forEach(function(el){el.style.display=(!q||el.dataset.name.includes(q))?'':'none';});
};

if(TOURIST_ID){
  var chatBody=document.getElementById('chatBody');
  if(chatBody)chatBody.scrollTop=chatBody.scrollHeight;
  setInterval(pollMessages,3000);
}
}());
</script>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>