<?php
session_start();
require_once 'db.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'client') {
    header("Location: login.php");
    exit;
}

$current_user_id = $_SESSION['user_id'];
$current_name = $_SESSION['full_name'];
$current_role = $_SESSION['role'];
$lang = 'ar';

// البحث الديناميكي عن الأدمن بدلاً من افتراض id=1
$admin_id = 0;
$st = $pdo->prepare("SELECT id FROM users WHERE role = 'admin' ORDER BY id ASC LIMIT 1");
$st->execute();
$admin_row = $st->fetch();
if ($admin_row) {
    $admin_id = (int)$admin_row['id'];
} else {
    die("لم يتم العثور على حساب إدارة. تأكد من وجود مستخدم بدور admin.");
}

// إرسال الرسالة للأدمن مباشرة
if (isset($_POST['send_message']) && !empty(trim($_POST['message_text']))) {
    $msg = trim($_POST['message_text']);
    $stmt = $pdo->prepare("INSERT INTO messages (sender_id, receiver_id, message) VALUES (?, ?, ?)");
    $stmt->execute([$current_user_id, $admin_id, $msg]);
}

// تحديث آخر نشاط للموكل
$pdo->prepare("UPDATE users SET last_activity = NOW() WHERE id = ?")->execute([$current_user_id]);

// جلب المحادثة بين الموكل والأدمن فقط
$stmt = $pdo->prepare("
    SELECT m.*, u.full_name as sender_name
    FROM messages m
    JOIN users u ON m.sender_id = u.id
    WHERE (m.sender_id = ? AND m.receiver_id = ?)
       OR (m.sender_id = ? AND m.receiver_id = ?)
    ORDER BY m.created_at ASC
");
$stmt->execute([$current_user_id, $admin_id, $admin_id, $current_user_id]);
$messages = $stmt->fetchAll(PDO::FETCH_ASSOC);

// تعليم الرسائل الواردة كمقروءة
$pdo->prepare("UPDATE messages SET is_read = 1 WHERE sender_id = ? AND receiver_id = ?")
    ->execute([$admin_id, $current_user_id]);

// التحقق من حالة اتصال الأدمن (آخر نشاط خلال 5 دقائق = متصل)
$admin_online = false;
$st = $pdo->prepare("SELECT last_activity FROM users WHERE id = ?");
$st->execute([$admin_id]);
$admin_activity = $st->fetchColumn();
if ($admin_activity) {
    $diff = time() - strtotime($admin_activity);
    $admin_online = ($diff < 300);
}

// تحديد اسم الأدمن
$admin_name = 'أحمد حجازي';
try {
    $st = $pdo->prepare("SELECT full_name FROM users WHERE id = ?");
    $st->execute([$admin_id]);
    $ad = $st->fetch();
    if ($ad) $admin_name = $ad['full_name'];
} catch (Exception $e) {}
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>المحادثة المباشرة - نظام حجازي القاضي</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@400;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <link rel="stylesheet" href="global.css">
    <style>
        .chat-card { background: var(--bg-card); border: 1px solid var(--border-color); border-radius: var(--radius-lg); overflow: hidden; box-shadow: var(--shadow-card); }
        .chat-card-header { background: var(--bg-input); padding: 16px 20px; display: flex; align-items: center; gap: 10px; border-bottom: 1px solid var(--border-color); }
        .chat-card-header strong { color: var(--gold); }
        .chat-messages { height: 420px; overflow-y: auto; padding: 20px; display: flex; flex-direction: column; gap: 10px; }
        .msg { max-width: 75%; padding: 12px 16px; border-radius: 12px; font-size: 14px; line-height: 1.6; word-wrap: break-word; }
        .msg.sent { align-self: flex-start; background: var(--gold); color: #000; border-top-right-radius: 4px; }
        .msg.received { align-self: flex-end; background: var(--bg-input); color: var(--text-main); border-top-left-radius: 4px; }
        .msg .meta { font-size: 11px; opacity: 0.7; margin-top: 4px; display: block; }
        .chat-form { padding: 16px 20px; border-top: 1px solid var(--border-color); display: flex; gap: 10px; align-items: flex-end; }
        .chat-form textarea { flex: 1; padding: 10px 14px; background: var(--bg-input); border: 1px solid var(--border-color); border-radius: var(--radius-sm); color: var(--text-main); font-size: 13px; font-family: inherit; outline: none; resize: none; min-height: 46px; }
        .chat-form textarea:focus { border-color: var(--gold); }
        .btn-send { background: var(--gold); color: #000; border: none; padding: 12px 22px; border-radius: var(--radius-sm); font-weight: 800; cursor: pointer; display: flex; align-items: center; gap: 6px; font-size: 13px; font-family: inherit; transition: var(--transition); white-space: nowrap; }
        .btn-send:hover { background: var(--gold-hover); }
        .empty-state { text-align: center; padding: 60px 20px; color: var(--text-muted); }
        .empty-state i { font-size: 48px; color: var(--gold); margin-bottom: 15px; }
        .online-dot { display: inline-block; width: 10px; height: 10px; border-radius: 50%; }
        .online-dot.online { background: var(--green); box-shadow: 0 0 6px rgba(34,197,94,0.5); }
        .online-dot.offline { background: var(--text-dim); }
    </style>
</head>
<body>
<div class="main-portal-container">
    <?php include 'sidebar.php'; ?>

    <main class="main-content">
        <div class="top-header">
            <div class="top-header-right">
                <div>
                    <div class="greeting">مرحباً، <?= htmlspecialchars($current_name) ?></div>
                    <div class="greeting-sub">نظام إدارة القضايا والمحاماة</div>
                </div>
            </div>
            <div class="header-actions">
                <div class="user-widget">
                    <div class="user-avatar"><?= mb_substr($current_name, 0, 2) ?></div>
                    <div class="user-details">
                        <div class="name"><?= htmlspecialchars($current_name) ?></div>
                        <span class="role-badge">موكل</span>
                    </div>
                </div>
            </div>
        </div>

        <div class="page-header">
            <h1>المحادثة المباشرة</h1>
            <p>تواصل مع مكتب الأستاذ أحمد حجازي مباشرة</p>
        </div>

        <div class="chat-card">
            <div class="chat-card-header">
                <i class="fa-solid fa-user-tie" style="color:var(--gold);"></i>
                محادثة مع: <strong><?= htmlspecialchars($admin_name) ?></strong>
                <span class="online-dot <?= $admin_online ? 'online' : 'offline' ?>" title="<?= $admin_online ? 'متصل الآن' : 'غير متصل' ?>"></span>
                <span style="font-size:12px;font-weight:400;color:var(--text-dim);"><?= $admin_online ? 'متصل' : 'غير متصل' ?></span>
                <span style="margin-right:auto;font-size:12px;color:var(--text-dim);"><i class="fa-regular fa-circle-check"></i> إدارة مكتب حجازي القاضي</span>
            </div>

            <div class="chat-messages" id="chatMessages">
                <?php if (count($messages) > 0): ?>
                    <?php foreach ($messages as $m): ?>
                        <div class="msg <?= $m['sender_id'] == $current_user_id ? 'sent' : 'received' ?>">
                            <?= nl2br(htmlspecialchars($m['message'])) ?>
                            <span class="meta"><?= date('d/m/Y H:i', strtotime($m['created_at'])) ?></span>
                        </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <div class="empty-state">
                        <i class="fa-regular fa-message"></i>
                        <p>لا توجد رسائل سابقة. ابدأ محادثتك مع الإدارة الآن.</p>
                    </div>
                <?php endif; ?>
            </div>

            <form method="POST" class="chat-form">
                <textarea name="message_text" placeholder="اكتب رسالتك لمكتب الأستاذ أحمد حجازي..." required></textarea>
                <button type="submit" name="send_message" class="btn-send">
                    <i class="fa-solid fa-paper-plane"></i> إرسال
                </button>
            </form>
        </div>
    </main>
</div>

<script>
    var chatBox = document.getElementById('chatMessages');
    if (chatBox) chatBox.scrollTop = chatBox.scrollHeight;

    setInterval(function() {
        fetch(window.location.href)
            .then(function(r) { return r.text(); })
            .then(function(html) {
                var parser = new DOMParser();
                var doc = parser.parseFromString(html, 'text/html');
                var newMessages = doc.getElementById('chatMessages');
                if (newMessages && chatBox) {
                    chatBox.innerHTML = newMessages.innerHTML;
                    chatBox.scrollTop = chatBox.scrollHeight;
                }
            });
    }, 5000);
</script>
</body>
</html>
