<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header('Location: index.php');
    exit;
}
require_once 'db.php';

$current_user_id = $_SESSION['user_id'];
$current_role = $_SESSION['role'];

// إذا كان المساعد، حدد الأدمن تلقائياً كجهة الاتصال الوحيدة
$force_admin = false;
if ($current_role === 'assistant') {
    $force_admin = true;
    $admin_row = $pdo->query("SELECT id, full_name FROM users WHERE role = 'admin' ORDER BY id LIMIT 1")->fetch();
    if ($admin_row) {
        $selected_contact_id = (int)$admin_row['id'];
        $selected_contact_name = $admin_row['full_name'];
        $selected_contact_role = 'admin';
    }
}

// تحديث آخر نشاط
$pdo->prepare("UPDATE users SET last_activity = NOW() WHERE id = ?")->execute([$current_user_id]);

// تحديد المستلم من GET (فقط لو مش مساعد)
if (!$force_admin) {
    $selected_contact_id = isset($_GET['contact_id']) ? intval($_GET['contact_id']) : null;
    $selected_contact_name = '';
    $selected_contact_role = '';
    if ($selected_contact_id) {
        $sc = $pdo->prepare("SELECT full_name, role FROM users WHERE id = ? LIMIT 1");
        $sc->execute([$selected_contact_id]);
        $scData = $sc->fetch();
        if ($scData) {
            $selected_contact_name = $scData['full_name'];
            $selected_contact_role = $scData['role'];
        }
    }
}
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>💬 نظام المحادثات</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/prism/1.29.0/themes/prism-okaidia.min.css">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        :root { --bg-primary: #09090b; --bg-surface: #141419; --bg-sidebar: #0c0c0e; --gold: #d4af37; --gold-dim: #b8942e; --text: #f4f4f5; --text-dim: #a1a1aa; --border: #27272a; --hover: #1f1f23; }
        body { background: var(--bg-primary); color: var(--text); font-family: 'Segoe UI', Tahoma, sans-serif; height: 100vh; overflow: hidden; display: flex; flex-direction: column; }
        /* Top bar */
        .topbar { background: var(--bg-surface); border-bottom: 1px solid var(--border); padding: 12px 30px; display: flex; align-items: center; justify-content: space-between; }
        .topbar h1 { color: var(--gold); font-size: 20px; }
        .topbar .back-link { color: var(--text-dim); text-decoration: none; font-size: 14px; border: 1px solid var(--border); padding: 6px 16px; border-radius: 6px; }
        .topbar .back-link:hover { color: var(--gold); border-color: var(--gold); }
        /* Main layout */
        .chat-layout { display: flex; height: calc(100vh - 62px); }
        /* Sidebar */
        .sidebar { width: 320px; min-width: 320px; background: var(--bg-sidebar); border-left: 1px solid var(--border); display: flex; flex-direction: column; }
        .sidebar-search { padding: 12px 15px; border-bottom: 1px solid var(--border); }
        .sidebar-search input { width: 100%; padding: 10px 14px; background: var(--bg-primary); border: 1px solid var(--border); border-radius: 6px; color: var(--text); font-size: 13px; }
        .sidebar-search input:focus { outline: none; border-color: var(--gold); }
        .contacts-list { flex: 1; overflow-y: auto; padding: 10px 0; }
        /* Section header */
        .section-header { padding: 8px 15px 6px; font-size: 12px; font-weight: 700; text-transform: uppercase; letter-spacing: 1px; color: var(--gold); border-bottom: 1px solid var(--border); margin: 0 10px 5px; display: flex; align-items: center; gap: 6px; }
        .section-header:not(:first-child) { margin-top: 12px; }
        /* Contact item */
        .contact-item { display: flex; align-items: center; padding: 12px 15px; cursor: pointer; border-bottom: 1px solid transparent; transition: background 0.15s; text-decoration: none; color: var(--text); margin: 0 5px; border-radius: 6px; }
        .contact-item:hover { background: var(--hover); }
        .contact-item.active { background: var(--hover); border-right: 3px solid var(--gold); }
        .contact-avatar { width: 40px; height: 40px; border-radius: 50%; display: flex; align-items: center; justify-content: center; font-size: 17px; margin-left: 12px; flex-shrink: 0; }
        .contact-avatar.client { background: #1a3a4a; color: #4fc3f7; }
        .contact-avatar.lawyer { background: #3a2a1a; color: var(--gold); }
        .contact-avatar.assistant { background: #1a2a3a; color: #60a5fa; }
        .contact-info { flex: 1; min-width: 0; }
        .contact-name { font-size: 14px; font-weight: 600; display: flex; align-items: center; gap: 6px; }
        .contact-name .role-badge { font-size: 10px; padding: 1px 7px; border-radius: 10px; font-weight: 400; }
        .role-badge.client { background: #1a3a4a; color: #4fc3f7; }
        .role-badge.lawyer { background: #3a2a1a; color: var(--gold); }
        .role-badge.assistant { background: #1a2a3a; color: #60a5fa; }
        .contact-preview { font-size: 12px; color: var(--text-dim); margin-top: 2px; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
        .online-dot { display: inline-block; width: 8px; height: 8px; border-radius: 50%; margin-left: 6px; flex-shrink: 0; }
        .online-dot.on { background: #10b981; box-shadow: 0 0 6px rgba(16,185,129,0.6); }
        .online-dot.off { background: #3f3f46; }
        .contact-meta { display: flex; flex-direction: column; align-items: flex-end; margin-right: 8px; }
        .contact-time { font-size: 11px; color: var(--text-dim); }
        .unread-badge { background: var(--gold); color: #000; font-size: 11px; font-weight: 700; padding: 2px 8px; border-radius: 12px; margin-top: 4px; display: none; }
        .unread-badge.show { display: inline-block; }
        /* Chat area */
        .chat-area { flex: 1; display: flex; flex-direction: column; background: var(--bg-primary); }
        .chat-header { padding: 15px 25px; border-bottom: 1px solid var(--border); background: var(--bg-surface); display: flex; align-items: center; gap: 12px; }
        .chat-header .avatar { width: 42px; height: 42px; border-radius: 50%; display: flex; align-items: center; justify-content: center; font-size: 18px; }
        .chat-header .name { font-size: 16px; font-weight: 600; }
        .chat-header .role-tag { font-size: 12px; color: var(--text-dim); }
        .messages-box { flex: 1; padding: 20px 25px; overflow-y: auto; display: flex; flex-direction: column; gap: 8px; }
        .msg { max-width: 70%; padding: 10px 16px; border-radius: 12px; font-size: 14px; line-height: 1.5; }
        .msg.sent { background: var(--gold); color: #000; align-self: flex-start; border-bottom-right-radius: 4px; }
        .msg.received { background: var(--bg-surface); color: var(--text); align-self: flex-end; border-bottom-left-radius: 4px; border: 1px solid var(--border); }
        .msg .msg-time { font-size: 10px; opacity: 0.6; margin-top: 4px; display: block; }
        .msg.sent .msg-time { color: #000; text-align: left; }
        .msg.received .msg-time { color: var(--text-dim); text-align: left; }
        .chat-footer { padding: 15px 25px; border-top: 1px solid var(--border); background: var(--bg-surface); }
        .chat-footer form { display: flex; gap: 10px; align-items: flex-end; }
        .chat-footer textarea { flex: 1; background: var(--bg-primary); color: var(--text); border: 1px solid var(--border); padding: 12px 16px; border-radius: 8px; resize: none; font-size: 14px; }
        .chat-footer textarea:focus { outline: none; border-color: var(--gold); }
        .chat-footer button { background: var(--gold); color: #000; border: none; padding: 12px 28px; border-radius: 8px; font-weight: 700; cursor: pointer; font-size: 14px; transition: background 0.2s; }
        .chat-footer button:hover { background: var(--gold-dim); }
        .no-chat { flex: 1; display: flex; align-items: center; justify-content: center; color: var(--text-dim); font-size: 16px; text-align: center; }
        .no-chat h3 { font-weight: 400; margin-bottom: 6px; }
        .no-chat p { font-size: 13px; }
        /* Date separator */
        .date-sep { text-align: center; font-size: 12px; color: var(--text-dim); padding: 10px 0; }
        .date-sep span { background: var(--bg-surface); padding: 4px 14px; border-radius: 12px; border: 1px solid var(--border); }
        /* Scrollbar */
        ::-webkit-scrollbar { width: 5px; }
        ::-webkit-scrollbar-track { background: transparent; }
        ::-webkit-scrollbar-thumb { background: var(--border); border-radius: 3px; }
        ::-webkit-scrollbar-thumb:hover { background: #3f3f46; }
        /* Code blocks in messages */
        .msg pre { margin: 8px 0 0; border-radius: 8px; overflow-x: auto; direction: ltr; text-align: left; font-size: 13px; }
        .msg code { font-family: 'Fira Code', 'Cascadia Code', monospace; }
        .msg.sent pre { background: rgba(0,0,0,0.2) !important; }
        .msg.sent pre code { color: #fff !important; }
        .code-inline { background: rgba(212,175,55,0.15); color: #d4af37; padding: 1px 6px; border-radius: 4px; font-family: monospace; font-size: 13px; }

        /* Fix Code button */
        .fix-code-btn {
            background: transparent; border: 1px solid #d4af37; color: #d4af37;
            padding: 4px 12px; border-radius: 6px; font-size: 11px; font-weight: 700;
            cursor: pointer; transition: all 0.2s; margin-top: 6px;
        }
        .fix-code-btn:hover { background: #d4af37; color: #000; }

        /* Debugger Modal */
        .modal-overlay {
            display: none; position: fixed; top: 0; left: 0; right: 0; bottom: 0;
            background: rgba(0,0,0,0.8); backdrop-filter: blur(4px);
            z-index: 2000; justify-content: center; align-items: center;
        }
        .modal-overlay.active { display: flex; }
        .debug-modal {
            background: #141419; border: 1px solid #27272a; border-radius: 16px;
            width: 90%; max-width: 800px; max-height: 85vh; overflow-y: auto;
            padding: 30px; animation: slideUp 0.3s ease;
        }
        @keyframes slideUp { from { transform: translateY(40px); opacity: 0; } to { transform: translateY(0); opacity: 1; } }
        .debug-modal-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px; }
        .debug-modal-header h2 { color: #d4af37; font-size: 20px; display: flex; align-items: center; gap: 10px; }
        .debug-close { background: none; border: none; color: #a1a1aa; font-size: 28px; cursor: pointer; line-height: 1; }
        .debug-close:hover { color: #ef4444; }

        .debug-issue { display: flex; align-items: flex-start; gap: 12px; padding: 12px 16px; border-radius: 8px; margin-bottom: 10px; }
        .debug-issue.error { background: rgba(239,68,68,0.1); border-right: 3px solid #ef4444; }
        .debug-issue.security { background: rgba(245,158,11,0.1); border-right: 3px solid #f59e0b; }
        .debug-issue.style { background: rgba(59,130,246,0.1); border-right: 3px solid #3b82f6; }
        .debug-issue .icon { font-size: 18px; flex-shrink: 0; }
        .debug-issue .msg-text { font-size: 13px; color: #f4f4f5; line-height: 1.5; }

        .debug-diff {
            display: grid; grid-template-columns: 1fr 1fr; gap: 15px; margin-top: 15px;
        }
        .diff-panel { border-radius: 10px; overflow: hidden; }
        .diff-panel .diff-header { padding: 8px 14px; font-size: 12px; font-weight: 700; }
        .diff-panel.original .diff-header { background: rgba(239,68,68,0.2); color: #ef4444; }
        .diff-panel.fixed .diff-header { background: rgba(16,185,129,0.2); color: #10b981; }
        .diff-panel pre { margin: 0; padding: 14px; background: #0c0c0e; overflow-x: auto; direction: ltr; text-align: left; font-size: 13px; max-height: 300px; }
        .diff-panel pre code { background: none !important; }

        .debug-status {
            text-align: center; padding: 30px; color: #a1a1aa;
        }
        .debug-status .spinner { 
            width: 36px; height: 36px; border: 3px solid #27272a;
            border-top-color: #d4af37; border-radius: 50%;
            animation: spin 0.8s linear infinite; margin: 0 auto 15px;
        }
        @keyframes spin { to { transform: rotate(360deg); } }

        .debug-explanation {
            background: rgba(212,175,55,0.08); border: 1px solid rgba(212,175,55,0.2);
            border-radius: 10px; padding: 14px 18px; margin-top: 15px;
            font-size: 13px; color: #f4f4f5; line-height: 1.7; white-space: pre-line;
        }

        @media (max-width: 768px) { .sidebar { width: 240px; min-width: 240px; } .msg { max-width: 85%; } .debug-diff { grid-template-columns: 1fr; } .debug-modal { padding: 20px; } }
    </style>
</head>
<body>

<!-- Debugger Modal -->
<div class="modal-overlay" id="debugModal">
    <div class="debug-modal">
        <div class="debug-modal-header">
            <h2>🔧 تصحيح الكود الذكي</h2>
            <button onclick="closeDebugModal()" class="debug-close">&times;</button>
        </div>
        <div id="debugContent">
            <div class="debug-status">
                <div class="spinner"></div>
                <p>جارٍ تحليل الكود...</p>
            </div>
        </div>
    </div>
</div>

<div class="topbar">
    <h1>💬 مركز المحادثات</h1>
    <a href="dashboard.php" class="back-link">← العودة للوحة التحكم</a>
</div>

<div class="chat-layout">
    <!-- Sidebar (مخفية للمساعد) -->
    <?php if (!$force_admin): ?>
    <div class="sidebar" id="sidebar">
        <div class="sidebar-search">
            <input type="text" id="searchInput" placeholder="🔍 بحث عن موكل أو مساعد..." oninput="filterContacts()">
        </div>
        <div class="contacts-list" id="contactsList"></div>
    </div>

    <?php endif; ?>

    <!-- Chat Area -->
    <div class="chat-area" id="chatArea" <?= $force_admin ? 'style="max-width:700px;margin:0 auto;"' : '' ?>>
        <?php if ($selected_contact_id && $selected_contact_name): ?>
        <div class="chat-header">
            <div class="avatar" style="background:<?= $selected_contact_role === 'lawyer' ? '#3a2a1a;color:var(--gold)' : ($selected_contact_role === 'assistant' ? '#1a2a3a;color:#60a5fa' : '#1a3a4a;color:#4fc3f7') ?>">
                <?= $selected_contact_role === 'lawyer' ? '⚖' : ($selected_contact_role === 'assistant' ? '👨‍💼' : '👤') ?>
            </div>
            <div>
                <div class="name">
                    <?= htmlspecialchars($selected_contact_name) ?>
                    <span id="onlineIndicator" style="font-size:12px;font-weight:400;color:var(--text-dim);margin-right:8px;"></span>
                </div>
                <div class="role-tag"><?= $selected_contact_role === 'lawyer' ? 'مساعد قانوني' : ($selected_contact_role === 'assistant' ? 'مساعد مكتبي' : 'موكل') ?></div>
            </div>
        </div>
        <div class="messages-box" id="messagesBox"></div>
        <div class="chat-footer">
            <form id="sendForm">
                <input type="hidden" name="receiver_id" value="<?= $selected_contact_id ?>">
                <textarea name="message_text" rows="2" placeholder="اكتب رسالتك هنا..." required></textarea>
                <button type="submit">إرسال</button>
            </form>
        </div>
        <?php else: ?>
        <div class="no-chat">
            <div>
                <h3>👈 اختر موكلاً أو مساعداً من القائمة</h3>
                <p>تبدأ المحادثة بالضغط على اسم الشخص</p>
            </div>
        </div>
        <?php endif; ?>
    </div>
</div>

<script src="https://cdnjs.cloudflare.com/ajax/libs/prism/1.29.0/prism.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/prism/1.29.0/plugins/autoloader/prism-autoloader.min.js"></script>
<script>
const currentUserId = <?= $current_user_id ?>;
const currentRole = '<?= $current_role ?>';
let selectedContactId = <?= $selected_contact_id ?: 'null' ?>;
let contacts = [];

// ======== تحميل قائمة جهات الاتصال ========
function loadContacts() {
    fetch('chat_api.php?get_contacts=1')
        .then(r => r.json())
        .then(data => {
            contacts = data.contacts;
            renderContacts();
            updateOnlineStatus();
        });
}

// ======== عرض القائمة ========
function renderContacts() {
    const clients = contacts.filter(c => c.role === 'client');
    const lawyers = contacts.filter(c => c.role === 'lawyer');
    const assistants = contacts.filter(c => c.role === 'assistant');
    let html = '';

    if (assistants.length) {
        html += `<div class="section-header">👨‍💼 المساعدون (${assistants.length})</div>`;
        assistants.forEach(c => html += contactHtml(c));
    }
    if (lawyers.length) {
        html += `<div class="section-header">⚖ المساعدون القانونيون (${lawyers.length})</div>`;
        lawyers.forEach(c => html += contactHtml(c));
    }
    if (clients.length) {
        html += `<div class="section-header">👤 الموكلين (${clients.length})</div>`;
        clients.forEach(c => html += contactHtml(c));
    }
    document.getElementById('contactsList').innerHTML = html || '<div style="padding:30px;text-align:center;color:var(--text-dim)">لا يوجد جهات اتصال</div>';
}

function contactHtml(c) {
    const isActive = selectedContactId == c.id;
    const unreadClass = c.unread > 0 ? 'show' : '';
    const roleLabel = c.role === 'lawyer' ? 'مساعد قانوني' : (c.role === 'assistant' ? 'مساعد' : 'موكل');
    const roleClass = c.role === 'lawyer' ? 'lawyer' : (c.role === 'assistant' ? 'assistant' : 'client');
    const icon = c.role === 'lawyer' ? '⚖' : (c.role === 'assistant' ? '👨‍💼' : '👤');
    const lastMsg = c.last_message || '';
    const lastTime = c.last_time ? formatTime(c.last_time) : '';
    const isOnline = c.last_activity && (Date.now() - new Date(c.last_activity + ' UTC').getTime() < 300000);
    const onlineDot = `<span class="online-dot ${isOnline ? 'on' : 'off'}"></span>`;
    return `
        <a href="?contact_id=${c.id}" class="contact-item ${isActive ? 'active' : ''}" data-role="${c.role}">
            <div class="contact-avatar ${roleClass}">${icon}</div>
            <div class="contact-info">
                <div class="contact-name">
                    ${onlineDot} ${c.full_name}
                    <span class="role-badge ${roleClass}">${roleLabel}</span>
                </div>
                <div class="contact-preview">${lastMsg}</div>
            </div>
            <div class="contact-meta">
                <span class="contact-time">${lastTime}</span>
                <span class="unread-badge ${unreadClass}">${c.unread}</span>
            </div>
        </a>`;
}

// ======== تحميل الرسائل ========
function loadMessages() {
    if (!selectedContactId) return;
    fetch('chat_api.php?get_messages=1&contact_id=' + selectedContactId)
        .then(r => r.json())
        .then(data => {
            renderMessages(data.messages);
        });
}

function renderMessages(messages) {
    const box = document.getElementById('messagesBox');
    if (!box) return;
    if (!messages.length) {
        box.innerHTML = '<div style="text-align:center;color:var(--text-dim);padding:30px">🚀 اكتب أول رسالة لبدء المحادثة</div>';
        return;
    }
    let html = '';
    let lastDate = '';
    messages.forEach(m => {
        const msgDate = m.created_at ? m.created_at.split(' ')[0] : '';
        if (msgDate && msgDate !== lastDate) {
            lastDate = msgDate;
            html += `<div class="date-sep"><span>${formatDate(msgDate)}</span></div>`;
        }
        const isSent = parseInt(m.sender_id) === currentUserId;
        let msgContent = m.message;

        // كشف الكود المحصور بين ```
        let hasCode = false;
        if (msgContent.includes('```')) {
            hasCode = true;
            msgContent = msgContent.replace(/```(\w*)\n?([\s\S]*?)```/g, (match, lang, code) => {
                const langClass = lang ? `language-${lang}` : 'language-none';
                return `<pre><code class="${langClass}">${escapeHtml(code.trim())}</code></pre>`;
            });
        }

        // كشف الكود المضمن inline (بدون ```
        if (!hasCode && /&lt;\?php|[;$]|function\s*\(|SELECT\s|INSERT\s/i.test(msgContent)) {
            hasCode = true;
        }

        html += `<div class="msg ${isSent ? 'sent' : 'received'}">
                    ${msgContent}
                    <span class="msg-time">${formatTime(m.created_at)}</span>
                    ${hasCode && !isSent ? `<br><button class="fix-code-btn" onclick="analyzeCode(\`${escapeJs(m.message)}\`)">🔧 تصحيح الكود</button>` : ''}
                 </div>`;
    });
    box.innerHTML = html;
    // Highlight code blocks
    if (window.Prism) {
        box.querySelectorAll('pre code').forEach(el => Prism.highlightElement(el));
    }
    box.scrollTop = box.scrollHeight;
}

// تحديث حالة اتصال الشخص المحدد
function updateOnlineStatus() {
    if (!selectedContactId) return;
    const contacts = document.querySelectorAll('.contact-item');
    contacts.forEach(el => {
        const contactId = el.getAttribute('href').match(/contact_id=(\d+)/)?.[1];
        if (contactId == selectedContactId) {
            const dot = el.querySelector('.online-dot');
            const isOn = dot?.classList.contains('on');
            const indicator = document.getElementById('onlineIndicator');
            if (indicator) {
                indicator.innerHTML = isOn
                    ? '<span style="color:#10b981;">🟢 متصل</span>'
                    : '<span style="color:#a1a1aa;">⚪ غير متصل</span>';
            }
        }
    });
}

// ======== دوال التصحيح الذكي ========
function escapeHtml(str) {
    return str.replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/"/g,'&quot;');
}

function escapeJs(str) {
    return str.replace(/\\/g, '\\\\').replace(/`/g, '\\`').replace(/\$/g, '\\$');
}

function analyzeCode(code) {
    const modal = document.getElementById('debugModal');
    const content = document.getElementById('debugContent');
    modal.classList.add('active');
    content.innerHTML = `<div class="debug-status"><div class="spinner"></div><p>جارٍ تحليل الكود...</p></div>`;

    const fd = new FormData();
    fd.append('code', code);

    fetch('debug_api.php?action=analyze_code', { method: 'POST', body: fd })
        .then(r => r.json())
        .then(data => {
            displayDebugResult(data);
        })
        .catch(err => {
            content.innerHTML = `<div class="debug-status"><p style="color:#ef4444;">❌ فشل الاتصال بخادم التصحيح</p></div>`;
        });
}

function displayDebugResult(data) {
    const content = document.getElementById('debugContent');
    if (!data || !data.issues) {
        content.innerHTML = `<div class="debug-status"><p style="color:#ef4444;">❌ حدث خطأ أثناء تحليل الكود</p></div>`;
        return;
    }

    let html = '';

    // المشاكل
    if (data.issues.length) {
        html += `<div style="margin-bottom:15px;"><strong style="color:#ef4444;font-size:14px;">⚠️ تم العثور على ${data.issues.length} مشكلة:</strong></div>`;
        data.issues.forEach(issue => {
            const typeClass = issue.type === 'syntax' ? 'error' : (issue.type === 'security' ? 'security' : 'style');
            const icon = issue.type === 'syntax' ? '❌' : (issue.type === 'security' ? '⚠️' : '💡');
            html += `<div class="debug-issue ${typeClass}"><span class="icon">${icon}</span><span class="msg-text">${escapeHtml(issue.message)}</span></div>`;
        });
    } else {
        html += `<div style="text-align:center;padding:20px;color:#10b981;font-size:18px;">✅ ${data.explanation}</div>`;
    }

    // Diff view
    if (data.fixed && data.fixed !== data.original) {
        html += `<div class="debug-diff">
                    <div class="diff-panel original">
                        <div class="diff-header">❌ الكود الأصلي</div>
                        <pre><code class="language-php">${escapeHtml(data.original)}</code></pre>
                    </div>
                    <div class="diff-panel fixed">
                        <div class="diff-header">✅ الكود المُصحَّح</div>
                        <pre><code class="language-php">${escapeHtml(data.fixed)}</code></pre>
                    </div>
                 </div>`;
    }

    // الشرح
    if (data.explanation && data.issues.length) {
        html += `<div class="debug-explanation">📋 ${escapeHtml(data.explanation)}</div>`;
    }

    content.innerHTML = html;
    if (window.Prism) {
        content.querySelectorAll('pre code').forEach(el => Prism.highlightElement(el));
    }
}

function closeDebugModal() {
    document.getElementById('debugModal').classList.remove('active');
}

// إغلاق المودال بـ Escape
document.addEventListener('keydown', function(e) {
    if (e.key === 'Escape') closeDebugModal();
});

// إغلاق عند الضغط خارج المحتوى
document.getElementById('debugModal').addEventListener('click', function(e) {
    if (e.target === this) closeDebugModal();
});

// ======== إرسال رسالة ========
document.addEventListener('submit', function(e) {
    if (e.target.id === 'sendForm') {
        e.preventDefault();
        const form = e.target;
        const fd = new FormData(form);
        fd.append('api_send_message', '1');
        fetch('chat_api.php', { method: 'POST', body: fd })
            .then(r => r.json())
            .then(data => {
                if (data.success) {
                    form.querySelector('textarea').value = '';
                    loadMessages();
                    loadContacts();
                }
            });
    }
});

// ======== دوال مساعدة ========
function formatTime(dt) {
    if (!dt) return '';
    const d = new Date(dt + ' UTC');
    return d.toLocaleTimeString('ar-SA', { hour: '2-digit', minute: '2-digit', hour12: true });
}
function formatDate(dt) {
    const d = new Date(dt + 'T00:00:00');
    return d.toLocaleDateString('ar-SA', { weekday: 'long', year: 'numeric', month: 'long', day: 'numeric' });
}

// ======== فلترة البحث ========
function filterContacts() {
    const q = document.getElementById('searchInput').value.toLowerCase();
    document.querySelectorAll('.contact-item').forEach(el => {
        const name = el.querySelector('.contact-name')?.textContent?.toLowerCase() || '';
        el.style.display = name.includes(q) ? 'flex' : 'none';
    });
}

// ======== Polling (كل 3 ثوان) ========
setInterval(() => {
    <?php if (!$force_admin): ?>
    loadContacts();
    <?php endif; ?>
    if (selectedContactId) { loadMessages(); updateOnlineStatus(); }
}, 3000);

// Initial load
<?php if (!$force_admin): ?>
loadContacts();
<?php endif; ?>
if (selectedContactId) { loadMessages(); updateOnlineStatus(); }
</script>
</body>
</html>
