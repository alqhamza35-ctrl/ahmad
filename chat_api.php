<?php
session_start();
header('Content-Type: application/json; charset=utf-8');

if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['error' => 'Unauthorized']);
    exit;
}

require_once 'db.php';

$current_user_id = $_SESSION['user_id'];
$current_role = $_SESSION['role'];

// جلب قائمة جهات الاتصال حسب الدور
if (isset($_GET['get_contacts'])) {
    if ($current_role === 'admin') {
        // Admin يرى الموكلين والمحامين والمساعدين
        $stmt = $pdo->query("SELECT id, full_name, username, role, last_activity FROM users WHERE role IN ('client', 'lawyer', 'assistant') ORDER BY FIELD(role, 'client', 'lawyer', 'assistant'), full_name");
    } elseif ($current_role === 'lawyer' || $current_role === 'client') {
        // الموكل والمحامي يريان الأدمن فقط
        $stmt = $pdo->query("SELECT id, full_name, username, role, last_activity FROM users WHERE username = 'admin' LIMIT 1");
    } elseif ($current_role === 'assistant') {
        // المساعد يرى الأدمن فقط
        $stmt = $pdo->query("SELECT id, full_name, username, role, last_activity FROM users WHERE role = 'admin' ORDER BY full_name");
    } else {
        $stmt = $pdo->query("SELECT id, full_name, username, role FROM users WHERE 1=0");
    }
    $contacts = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // إضافة عدد الرسائل غير المقروءة لكل جهة اتصال
    foreach ($contacts as &$contact) {
        $unread = $pdo->prepare("SELECT COUNT(*) as cnt FROM messages WHERE sender_id = ? AND receiver_id = ? AND is_read = 0");
        $unread->execute([$contact['id'], $current_user_id]);
        $contact['unread'] = (int)$unread->fetch()['cnt'];
        $contact['last_message'] = '';
        $lastMsg = $pdo->prepare("SELECT message, created_at FROM messages WHERE (sender_id = ? AND receiver_id = ?) OR (sender_id = ? AND receiver_id = ?) ORDER BY created_at DESC LIMIT 1");
        $lastMsg->execute([$current_user_id, $contact['id'], $contact['id'], $current_user_id]);
        $lm = $lastMsg->fetch();
        if ($lm) {
            $contact['last_message'] = mb_substr($lm['message'], 0, 50);
            $contact['last_time'] = $lm['created_at'];
        }
    }

    echo json_encode(['contacts' => $contacts]);
    exit;
}

// جلب الرسائل بين المستخدمين
if (isset($_GET['get_messages'])) {
    $contact_id = intval($_GET['contact_id']);

    // المساعد يرى فقط المحادثة مع الأدمن
    if ($current_role === 'assistant') {
        $admin_id = $pdo->query("SELECT id FROM users WHERE role = 'admin' ORDER BY id LIMIT 1")->fetchColumn();
        if ($contact_id != $admin_id) {
            echo json_encode(['messages' => []]);
            exit;
        }
    }

    $stmt = $pdo->prepare("SELECT m.*, u.full_name as sender_name, u.role as sender_role
                          FROM messages m
                          JOIN users u ON m.sender_id = u.id
                          WHERE (m.sender_id = ? AND m.receiver_id = ?)
                             OR (m.sender_id = ? AND m.receiver_id = ?)
                          ORDER BY m.created_at ASC
                          LIMIT 100");
    $stmt->execute([$current_user_id, $contact_id, $contact_id, $current_user_id]);
    $messages = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $pdo->prepare("UPDATE messages SET is_read = 1 WHERE receiver_id = ? AND sender_id = ?")
        ->execute([$current_user_id, $contact_id]);

    echo json_encode(['messages' => $messages]);
    exit;
}

// جلب إجمالي عدد الرسائل الجديدة
if (isset($_GET['get_unread_count'])) {
    $stmt = $pdo->prepare("SELECT COUNT(*) as count FROM messages WHERE receiver_id = ? AND is_read = 0");
    $stmt->execute([$current_user_id]);
    echo json_encode(['unread_count' => (int)$stmt->fetch()['count']]);
    exit;
}

// جلب عدد الرسائل الجديدة لكل جهة اتصال
if (isset($_GET['get_unread_by_contact'])) {
    $contact_id = intval($_GET['contact_id'] ?? 0);
    if ($contact_id <= 0) {
        echo json_encode(['unread' => 0]);
        exit;
    }
    $stmt = $pdo->prepare("SELECT COUNT(*) as count FROM messages WHERE sender_id = ? AND receiver_id = ? AND is_read = 0");
    $stmt->execute([$contact_id, $current_user_id]);
    echo json_encode(['unread' => (int)$stmt->fetch()['count']]);
    exit;
}

// إرسال رسالة (API)
if (isset($_POST['api_send_message'])) {
    $receiver_id = intval($_POST['receiver_id']);
    $message_text = trim($_POST['message_text']);

    // المساعد يرسل للأدمن فقط
    if ($current_role === 'assistant') {
        $admin_id = $pdo->query("SELECT id FROM users WHERE role = 'admin' ORDER BY id LIMIT 1")->fetchColumn();
        if ($receiver_id != $admin_id) {
            echo json_encode(['success' => false, 'error' => 'لا يمكنك مراسلة هذا المستخدم']);
            exit;
        }
    }

    if (!empty($message_text) && $receiver_id > 0) {
        $pdo->prepare("INSERT INTO messages (sender_id, receiver_id, message) VALUES (?, ?, ?)")
            ->execute([$current_user_id, $receiver_id, $message_text]);
        echo json_encode(['success' => true, 'message' => 'تم إرسال الرسالة']);
    } else {
        echo json_encode(['success' => false, 'error' => 'البيانات ناقصة']);
    }
    exit;
}

http_response_code(400);
echo json_encode(['error' => 'Invalid request']);
?>
