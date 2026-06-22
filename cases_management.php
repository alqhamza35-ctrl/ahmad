<?php
session_start();
require_once 'db.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

$current_role = $_SESSION['role'];
$current_name = $_SESSION['full_name'];
$current_user_id = $_SESSION['user_id'];
$lang = 'ar';
$_SESSION['lang'] = 'ar';

// معالجة أرشفة/إلغاء أرشفة قضية
if (isset($_GET['archive_case'])) {
    $case_id = intval($_GET['archive_case']);
    $pdo->prepare("UPDATE client_data SET status = 'archived' WHERE id = ?")->execute([$case_id]);
    header("Location: cases_management.php" . (isset($_GET['filter']) ? '?filter=' . $_GET['filter'] : ''));
    exit;
}
if (isset($_GET['unarchive_case'])) {
    $case_id = intval($_GET['unarchive_case']);
    $pdo->prepare("UPDATE client_data SET status = 'active' WHERE id = ?")->execute([$case_id]);
    header("Location: cases_management.php" . (isset($_GET['filter']) ? '?filter=' . $_GET['filter'] : ''));
    exit;
}

$filter = isset($_GET['filter']) ? $_GET['filter'] : 'active';
$search_query = isset($_GET['search']) ? trim($_GET['search']) : '';
$cases_data = [];

if ($current_role === 'admin' || $current_role === 'assistant') {
    // Admin ومساعد يرى كل القضايا بلا استثناء
    $where = "1=1";
    $params = [];
    if ($filter === 'active') { $where .= " AND cd.status = 'active'"; }
    elseif ($filter === 'archived') { $where .= " AND cd.status = 'archived'"; }
    if ($search_query) {
        $where .= " AND (u.full_name LIKE ? OR cd.title LIKE ? OR cd.details LIKE ?)";
        $params = ["%$search_query%", "%$search_query%", "%$search_query%"];
    }
    $stmt = $pdo->prepare("SELECT cd.*, u.full_name as client_name, u.phone FROM client_data cd JOIN users u ON cd.client_id = u.id WHERE $where ORDER BY cd.created_at DESC");
    $stmt->execute($params);
    $cases_data = $stmt->fetchAll();
} elseif ($current_role === 'lawyer') {
    $where = "cd.added_by = ?";
    $params = [$current_user_id];
    if ($filter === 'active') { $where .= " AND cd.status = 'active'"; }
    elseif ($filter === 'archived') { $where .= " AND cd.status = 'archived'"; }
    if ($search_query) {
        $where .= " AND (u.full_name LIKE ? OR cd.title LIKE ?)";
        $params[] = "%$search_query%"; $params[] = "%$search_query%";
    }
    $stmt = $pdo->prepare("SELECT cd.*, u.full_name as client_name, u.phone FROM client_data cd JOIN users u ON cd.client_id = u.id WHERE $where ORDER BY cd.created_at DESC");
    $stmt->execute($params);
    $cases_data = $stmt->fetchAll();
} else {
    $where = "cd.client_id = ?";
    $params = [$current_user_id];
    if ($filter === 'active') { $where .= " AND cd.status = 'active'"; }
    elseif ($filter === 'archived') { $where .= " AND cd.status = 'archived'"; }
    $stmt = $pdo->prepare("SELECT cd.*, u.full_name as client_name, u.phone FROM client_data cd JOIN users u ON cd.client_id = u.id WHERE $where ORDER BY cd.created_at DESC");
    $stmt->execute($params);
    $cases_data = $stmt->fetchAll();
}

// إحصائيات
$all_active = $pdo->query("SELECT COUNT(*) FROM client_data WHERE status = 'active'")->fetchColumn();
$all_archived = $pdo->query("SELECT COUNT(*) FROM client_data WHERE status = 'archived'")->fetchColumn();
$total = $all_active + $all_archived;

$current_active = count(array_filter($cases_data, fn($c) => $c['status'] === 'active'));
$current_archived = count(array_filter($cases_data, fn($c) => $c['status'] === 'archived'));

// ترحيل: إضافة عمود due_date إذا لم يكن موجوداً
try {
    $cols = array_map(fn($c) => $c['Field'], $pdo->query("DESCRIBE client_data")->fetchAll());
    if (!in_array('due_date', $cols)) {
        $pdo->exec("ALTER TABLE client_data ADD COLUMN due_date DATETIME DEFAULT NULL AFTER status");
    }
} catch (Exception $e) {}

// معالجة إضافة قضية جديدة
$add_success = '';
$add_error = '';
if (isset($_POST['add_case'])) {
    $case_title = trim($_POST['case_title'] ?? '');
    $case_details = trim($_POST['case_details'] ?? '');
    $due_date = $_POST['due_date'] ?? null;
    if ($due_date === '') $due_date = null;
    $target_client = intval($_POST['target_client'] ?? 0);

    if (empty($case_title)) {
        $add_error = '❌ يرجى إدخال عنوان القضية';
    } elseif (!$target_client) {
        $add_error = '❌ يرجى اختيار الموكل';
    } else {
        $stmt = $pdo->prepare("INSERT INTO client_data (client_id, added_by, title, details, due_date, status) VALUES (?, ?, ?, ?, ?, 'active')");
        $stmt->execute([$target_client, $current_user_id, $case_title, $case_details, $due_date]);
        $add_success = '✅ تم إضافة القضية بنجاح';
        // إعادة تحميل القضايا
        if ($current_role === 'admin' || $current_role === 'assistant') {
            $stmt = $pdo->prepare("SELECT cd.*, u.full_name as client_name, u.phone FROM client_data cd JOIN users u ON cd.client_id = u.id ORDER BY cd.created_at DESC");
            $stmt->execute();
            $cases_data = $stmt->fetchAll();
        } elseif ($current_role === 'lawyer') {
            $stmt = $pdo->prepare("SELECT cd.*, u.full_name as client_name, u.phone FROM client_data cd JOIN users u ON cd.client_id = u.id WHERE cd.added_by = ? ORDER BY cd.created_at DESC");
            $stmt->execute([$current_user_id]);
            $cases_data = $stmt->fetchAll();
        }
    }
}

// جلب قائمة الموكلين لإضافتهم في المودال
$clients = $pdo->query("SELECT id, full_name, phone FROM users WHERE role = 'client' ORDER BY full_name ASC")->fetchAll();
?>
<!DOCTYPE html>
<html lang="<?= $lang ?>" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>إدارة القضايا - مكتب أحمد حجازي</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/flatpickr/dist/flatpickr.min.css">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@400;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="global.css">
    <style>
        :root {
            --bg-master: #09090b; --bg-surface: #141419;
            --text-primary: #f4f4f5; --text-secondary: #a1a1aa;
            --border-color: #27272a; --gold: #d4af37;
            --success: #10b981; --danger: #ef4444; --warning: #f59e0b;
        }
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: var(--bg-master); color: var(--text-primary);
            direction: rtl; overflow-x: hidden; padding: 0;
        }
        header {
            background: linear-gradient(180deg, #1a1a1a 0%, #0a0a0a 100%);
            padding: 30px 20px; border-bottom: 3px solid var(--gold); text-align: center;
        }
        header h1 { color: var(--gold); font-size: 28px; margin-bottom: 8px; }
        header p { color: var(--text-secondary); font-size: 14px; }
        .container { padding: 30px 20px; max-width: 1200px; margin: 0 auto; }
        .back-btn {
            display: inline-block; padding: 10px 20px;
            background: var(--bg-surface); color: var(--gold);
            text-decoration: none; border-radius: 8px;
            margin-bottom: 20px; border: 1px solid var(--gold);
            transition: all 0.3s ease; font-weight: 700;
        }
        .back-btn:hover { background: var(--gold); color: #000; }

        .stats { display: grid; grid-template-columns: repeat(auto-fit, minmax(180px, 1fr)); gap: 15px; margin-bottom: 25px; }
        .stat-card {
            background: linear-gradient(135deg, rgba(212,175,55,0.1), rgba(212,175,55,0.05));
            border: 2px solid var(--gold); border-radius: 10px; padding: 20px; text-align: center;
        }
        .stat-card .label { color: var(--text-secondary); font-size: 13px; margin-bottom: 8px; }
        .stat-card .value { color: var(--gold); font-size: 28px; font-weight: 900; }
        .stat-card.archived { border-color: var(--text-secondary); background: rgba(161,161,170,0.08); }
        .stat-card.archived .value { color: var(--text-secondary); }

        .tabs { display: flex; gap: 10px; margin-bottom: 20px; }
        .tabs a {
            padding: 10px 24px; border-radius: 8px; text-decoration: none;
            font-weight: 700; font-size: 14px; transition: all 0.2s;
            background: var(--bg-surface); color: var(--text-secondary); border: 1px solid var(--border-color);
        }
        .tabs a.active { background: var(--gold); color: #000; border-color: var(--gold); }
        .tabs a:hover:not(.active) { border-color: var(--gold); }

        .search-box {
            background: var(--bg-surface); border: 1px solid var(--border-color);
            border-radius: 10px; padding: 20px; margin-bottom: 25px;
        }
        .search-box form { display: flex; gap: 10px; flex-wrap: wrap; }
        .search-box input {
            flex: 1; min-width: 200px; padding: 12px; background: #1a1a22;
            border: 1px solid var(--gold); border-radius: 6px;
            color: var(--text-primary); font-size: 14px;
        }
        .search-box input:focus { outline: none; border-color: #e5b842; }
        .search-box button {
            padding: 12px 24px; background: linear-gradient(135deg, var(--gold), #e5b842);
            color: #000; border: none; border-radius: 6px;
            font-weight: 700; cursor: pointer; transition: all 0.3s ease;
        }
        .search-box button:hover { box-shadow: 0 0 20px rgba(212,175,55,0.4); }

        .case-card {
            background: var(--bg-surface); border: 1px solid var(--border-color);
            border-right: 5px solid var(--gold); border-radius: 10px;
            padding: 20px; margin-bottom: 15px; transition: all 0.3s ease;
        }
        .case-card:hover { border-color: var(--gold); box-shadow: 0 5px 20px rgba(212,175,55,0.1); }
        .case-card.archived { border-right-color: var(--text-secondary); opacity: 0.8; }
        .case-card .client-name { color: var(--gold); font-weight: 700; font-size: 16px; margin-bottom: 8px; }
        .case-card .case-title { color: var(--text-primary); font-weight: 600; margin-bottom: 5px; }
        .case-card .case-details { color: var(--text-secondary); font-size: 14px; margin-bottom: 8px; white-space: pre-line; }
        .case-card .case-meta { color: var(--text-secondary); font-size: 12px; }
        .case-card img { max-width: 100%; width: 300px; margin-top: 10px; border-radius: 6px; }
        .case-card .actions { margin-top: 12px; padding-top: 12px; border-top: 1px solid var(--border-color); display: flex; gap: 8px; }
        .case-card .actions a {
            padding: 6px 16px; border-radius: 6px; text-decoration: none;
            font-size: 13px; font-weight: 600; transition: all 0.2s;
        }
        .btn-archive { background: var(--warning); color: #000; }
        .btn-archive:hover { box-shadow: 0 0 12px rgba(245,158,11,0.4); }
        .btn-unarchive { background: var(--success); color: #000; }
        .btn-unarchive:hover { box-shadow: 0 0 12px rgba(16,185,129,0.4); }
        .status-badge {
            display: inline-block; padding: 2px 12px; border-radius: 12px;
            font-size: 12px; font-weight: 700; margin-right: 8px;
        }
        .status-badge.active { background: rgba(16,185,129,0.2); color: var(--success); border: 1px solid var(--success); }
        .status-badge.archived { background: rgba(161,161,170,0.2); color: var(--text-secondary); border: 1px solid var(--text-secondary); }

        .empty { text-align: center; padding: 60px 20px; color: var(--text-secondary); }
        .empty-icon { font-size: 64px; margin-bottom: 20px; opacity: 0.5; }

        /* Flatpickr Gold/Black Theme */
        .flatpickr-calendar {
            background: #141419 !important;
            border: 1px solid #27272a !important;
            border-radius: 12px !important;
            box-shadow: 0 10px 40px rgba(0,0,0,0.6) !important;
            direction: rtl;
            font-family: inherit;
        }
        .flatpickr-months .flatpickr-month,
        .flatpickr-current-month .flatpickr-monthDropdown-months,
        .flatpickr-current-month input.cur-year {
            color: #d4af37 !important;
            font-weight: 700;
        }
        .flatpickr-months .flatpickr-prev-month svg,
        .flatpickr-months .flatpickr-next-month svg {
            fill: #d4af37 !important;
        }
        .flatpickr-current-month .numInputWrapper span.arrowUp:after {
            border-bottom-color: #d4af37 !important;
        }
        .flatpickr-current-month .numInputWrapper span.arrowDown:after {
            border-top-color: #d4af37 !important;
        }
        .flatpickr-day {
            color: #f4f4f5 !important;
            border-radius: 8px !important;
            transition: all 0.2s ease;
        }
        .flatpickr-day:hover {
            background: #d4af37 !important;
            color: #000 !important;
        }
        .flatpickr-day.today {
            border-color: #d4af37 !important;
        }
        .flatpickr-day.selected,
        .flatpickr-day.startRange,
        .flatpickr-day.endRange,
        .flatpickr-day.selected.inRange,
        .flatpickr-day.startRange.inRange,
        .flatpickr-day.endRange.inRange {
            background: #d4af37 !important;
            color: #000 !important;
            font-weight: 700;
            border: none !important;
        }
        .flatpickr-day.inRange {
            background: rgba(212, 175, 55, 0.2) !important;
            border: none !important;
        }
        .flatpickr-day.flatpickr-disabled {
            color: #27272a !important;
        }
        .flatpickr-weekday {
            color: #d4af37 !important;
            font-weight: 700;
        }
        .flatpickr-time {
            border-top: 1px solid #27272a !important;
        }
        .flatpickr-time input {
            color: #f4f4f5 !important;
        }
        .flatpickr-time .flatpickr-time-separator {
            color: #d4af37 !important;
        }
        .flatpickr-time .flatpickr-am-pm {
            color: #d4af37 !important;
        }
        .flatpickr-time .flatpickr-am-pm:hover,
        .flatpickr-time .flatpickr-am-pm:focus {
            background: #d4af37 !important;
            color: #000 !important;
        }
        .flatpickr-calendar:before,
        .flatpickr-calendar:after {
            display: none !important;
        }

        /* زر إضافة قضية جديدة */
        .add-case-btn {
            display: inline-flex;
            align-items: center;
            gap: 10px;
            padding: 14px 28px;
            background: linear-gradient(135deg, #d4af37, #e5b842);
            color: #000;
            border: none;
            border-radius: 10px;
            font-weight: 800;
            font-size: 15px;
            cursor: pointer;
            transition: all 0.3s ease;
            margin-bottom: 20px;
        }
        .add-case-btn:hover {
            box-shadow: 0 0 25px rgba(212, 175, 55, 0.5);
            transform: translateY(-2px);
        }

        /* المودال */
        .modal-overlay {
            display: none;
            position: fixed;
            top: 0; left: 0; right: 0; bottom: 0;
            background: rgba(0,0,0,0.7);
            backdrop-filter: blur(4px);
            z-index: 1000;
            justify-content: center;
            align-items: center;
            animation: fadeIn 0.2s ease;
        }
        .modal-overlay.active {
            display: flex;
        }
        @keyframes fadeIn {
            from { opacity: 0; }
            to { opacity: 1; }
        }
        @keyframes slideUp {
            from { transform: translateY(40px); opacity: 0; }
            to { transform: translateY(0); opacity: 1; }
        }
        .modal-box {
            background: #141419;
            border: 1px solid #27272a;
            border-radius: 16px;
            width: 90%;
            max-width: 560px;
            max-height: 90vh;
            overflow-y: auto;
            padding: 30px;
            animation: slideUp 0.3s ease;
            box-shadow: 0 20px 60px rgba(0,0,0,0.5);
        }
        .modal-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 25px;
            padding-bottom: 15px;
            border-bottom: 2px solid #27272a;
        }
        .modal-header h2 {
            color: #d4af37;
            font-size: 22px;
        }
        .modal-close {
            background: none;
            border: none;
            color: #a1a1aa;
            font-size: 28px;
            cursor: pointer;
            transition: color 0.2s;
            line-height: 1;
        }
        .modal-close:hover {
            color: #ef4444;
        }
        .modal-box .form-group {
            margin-bottom: 18px;
        }
        .modal-box .form-group label {
            display: block;
            color: #d4af37;
            font-weight: 700;
            font-size: 14px;
            margin-bottom: 6px;
        }
        .modal-box .form-group input,
        .modal-box .form-group select,
        .modal-box .form-group textarea {
            width: 100%;
            padding: 12px;
            background: #1a1a22;
            border: 1px solid #27272a;
            border-radius: 8px;
            color: #f4f4f5;
            font-family: inherit;
            font-size: 14px;
            transition: all 0.3s ease;
        }
        .modal-box .form-group input:focus,
        .modal-box .form-group select:focus,
        .modal-box .form-group textarea:focus {
            outline: none;
            border-color: #d4af37;
            box-shadow: 0 0 15px rgba(212, 175, 55, 0.2);
        }
        .modal-box .form-group textarea {
            min-height: 80px;
            resize: vertical;
        }
        .datepicker-wrapper {
            position: relative;
        }
        .datepicker-wrapper input {
            cursor: pointer;
            padding-right: 40px !important;
        }
        .datepicker-icon {
            position: absolute;
            left: 12px;
            top: 50%;
            transform: translateY(-50%);
            color: #d4af37;
            pointer-events: none;
            font-size: 16px;
        }
        .modal-submit {
            width: 100%;
            padding: 14px;
            background: linear-gradient(135deg, #d4af37, #e5b842);
            color: #000;
            border: none;
            border-radius: 10px;
            font-weight: 800;
            font-size: 16px;
            cursor: pointer;
            transition: all 0.3s ease;
            margin-top: 10px;
        }
        .modal-submit:hover {
            box-shadow: 0 0 25px rgba(212, 175, 55, 0.4);
            transform: translateY(-1px);
        }
        .modal-alert {
            padding: 12px 16px;
            border-radius: 8px;
            margin-bottom: 15px;
            font-weight: 600;
            font-size: 14px;
        }
        .modal-alert.success {
            background: rgba(16, 185, 129, 0.15);
            color: #10b981;
            border-right: 4px solid #10b981;
        }
        .modal-alert.error {
            background: rgba(239, 68, 68, 0.15);
            color: #ef4444;
            border-right: 4px solid #ef4444;
        }

        @media (max-width: 768px) { header h1 { font-size: 22px; } .search-box form { flex-direction: column; } .tabs { flex-wrap: wrap; } .modal-box { padding: 20px; } }
    
        /* يدفع المحتوى بعيداً عن القائمة الجانبية الثابتة (RTL) */
        .main-content-wrapper {
            margin-right: var(--sidebar-width, 240px);
            flex: 1 1 auto;
            min-width: 0;
            padding: 32px 40px;
            min-height: 100vh;
        }
        @media (max-width: 768px) {
            .main-content-wrapper {
                margin-right: 0;
                padding: 16px;
            }
        }
    </style>
</head>
<body>
<?php 
$current_role = $_SESSION['role'] ?? '';
$lang = $_SESSION['lang'] ?? 'ar';
include 'sidebar.php'; 
?>
<div class="main-content-wrapper">
    <header>
        <h1>⚖️ أرشيف القضايا</h1>
        <p>الأرشيف الكامل لقضايا ومستندات الموكلين</p>
    </header>
    <div class="container">
        <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 15px; margin-bottom: 20px;">
            <a href="dashboard.php" class="back-btn" style="margin-bottom: 0;">← العودة للوحة التحكم</a>
            <button onclick="openModal()" class="add-case-btn">➕ إضافة قضية جديدة</button>
        </div>

        <?php if ($add_success): ?>
            <div class="modal-alert success" style="margin-bottom: 20px;"><?= $add_success ?></div>
        <?php endif; ?>
        <?php if ($add_error): ?>
            <div class="modal-alert error" style="margin-bottom: 20px;"><?= $add_error ?></div>
        <?php endif; ?>

        <div class="stats">
            <div class="stat-card">
                <div class="label">إجمالي القضايا</div>
                <div class="value"><?= $total ?></div>
            </div>
            <div class="stat-card">
                <div class="label">قضايا نشطة</div>
                <div class="value"><?= $all_active ?></div>
            </div>
            <div class="stat-card archived">
                <div class="label">قضايا مؤرشفة</div>
                <div class="value"><?= $all_archived ?></div>
            </div>
        </div>

        <div class="tabs">
            <a href="?filter=active<?= $search_query ? '&search=' . urlencode($search_query) : '' ?>" class="<?= $filter === 'active' ? 'active' : '' ?>">📋 نشطة</a>
            <a href="?filter=archived<?= $search_query ? '&search=' . urlencode($search_query) : '' ?>" class="<?= $filter === 'archived' ? 'active' : '' ?>">📦 مؤرشفة</a>
            <a href="?filter=all<?= $search_query ? '&search=' . urlencode($search_query) : '' ?>" class="<?= $filter === 'all' ? 'active' : '' ?>">📂 الجميع</a>
        </div>

        <div class="search-box">
            <form method="GET">
                <input type="hidden" name="filter" value="<?= htmlspecialchars($filter) ?>">
                <input type="text" name="search" placeholder="🔍 ابحث باسم الموكل أو عنوان القضية..." value="<?= htmlspecialchars($search_query) ?>">
                <button type="submit">🔍 بحث</button>
            </form>
        </div>

        <?php if (count($cases_data) > 0): ?>
            <?php foreach ($cases_data as $case): ?>
                <div class="case-card <?= $case['status'] === 'archived' ? 'archived' : '' ?>">
                    <div class="client-name">
                        👤 <?= htmlspecialchars($case['client_name']) ?>
                        <span class="status-badge <?= $case['status'] ?>"><?= $case['status'] === 'archived' ? 'مؤرشفة' : 'نشطة' ?></span>
                    </div>
                    <div class="case-title">📄 <?= htmlspecialchars($case['title']) ?></div>
                    <div class="case-details"><?= htmlspecialchars($case['details']) ?></div>
                    <?php if ($case['image_path']): ?>
                        <img src="<?= htmlspecialchars($case['image_path']) ?>" alt="صورة القضية">
                    <?php endif; ?>
                    <div class="case-meta">
                        📅 <?= date('Y-m-d H:i', strtotime($case['created_at'])) ?>
                        <?php if ($case['due_date']): ?>
                            <span style="margin-right: 15px; color: var(--gold);">⏰ التسليم: <?= date('d/m/Y', strtotime($case['due_date'])) ?></span>
                        <?php endif; ?>
                    </div>
                    <?php if ($current_role === 'admin' || $current_role === 'lawyer'): ?>
                        <div class="actions">
                            <?php if ($case['status'] === 'active'): ?>
                                <a href="?archive_case=<?= $case['id'] ?>&filter=<?= urlencode($filter) ?><?= $search_query ? '&search=' . urlencode($search_query) : '' ?>" class="btn-archive" onclick="return confirm('نقل القضية إلى الأرشيف؟')">📦 أرشفة</a>
                            <?php else: ?>
                                <a href="?unarchive_case=<?= $case['id'] ?>&filter=<?= urlencode($filter) ?><?= $search_query ? '&search=' . urlencode($search_query) : '' ?>" class="btn-unarchive">↩ إلغاء الأرشفة</a>
                            <?php endif; ?>
                        </div>
                    <?php endif; ?>
                </div>
            <?php endforeach; ?>
        <?php else: ?>
            <div class="empty">
                <div class="empty-icon">📂</div>
                <h3><?= $search_query ? 'لا توجد نتائج للبحث' : 'لا توجد قضايا في هذا القسم' ?></h3>
                <p><?= $filter === 'archived' ? 'لم يتم أرشفة أي قضايا بعد' : ($filter === 'active' ? 'لم يتم إضافة أي قضايا نشطة' : 'لم يتم إضافة أي قضايا بعد') ?></p>
            </div>
        <?php endif; ?>
    </div>
<!-- المودال: إضافة قضية جديدة -->
<div class="modal-overlay" id="addCaseModal">
    <div class="modal-box">
        <div class="modal-header">
            <h2>➕ إضافة قضية جديدة</h2>
            <button onclick="closeModal()" class="modal-close">&times;</button>
        </div>
        <form method="POST">
            <div class="form-group">
                <label>👤 الموكل *</label>
                <select name="target_client" required>
                    <option value="">-- اختر الموكل --</option>
                    <?php foreach ($clients as $client): ?>
                        <option value="<?= $client['id'] ?>"><?= htmlspecialchars($client['full_name']) ?> (<?= htmlspecialchars($client['phone']) ?>)</option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group">
                <label>📄 عنوان القضية *</label>
                <input type="text" name="case_title" placeholder="مثال: قضية مخالفة بناء رقم 2025/..." required>
            </div>
            <div class="form-group">
                <label>📝 تفاصيل القضية</label>
                <textarea name="case_details" placeholder="وصف القضية والمرفقات المطلوبة..."></textarea>
            </div>
            <div class="form-group">
                <label>⏰ موعد التسليم <span style="color: #a1a1aa; font-weight: 400; font-size: 12px;">(اختياري)</span></label>
                <div class="datepicker-wrapper">
                    <input type="text" name="due_date" id="modalDueDate" class="datepicker-input" placeholder="اختر التاريخ والوقت" autocomplete="off">
                    <span class="datepicker-icon">📅</span>
                </div>
            </div>
            <button type="submit" name="add_case" class="modal-submit">💾 حفظ القضية</button>
        </form>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/flatpickr"></script>
<script>
document.addEventListener('DOMContentLoaded', function() {
    flatpickr("#modalDueDate", {
        enableTime: true,
        dateFormat: "Y-m-d H:i",
        altInput: true,
        altFormat: "d/m/Y h:i K",
        locale: {
            months: {
                shorthand: ['يناير', 'فبراير', 'مارس', 'أبريل', 'مايو', 'يونيو', 'يوليو', 'أغسطس', 'سبتمبر', 'أكتوبر', 'نوفمبر', 'ديسمبر'],
                longhand: ['يناير', 'فبراير', 'مارس', 'أبريل', 'مايو', 'يونيو', 'يوليو', 'أغسطس', 'سبتمبر', 'أكتوبر', 'نوفمبر', 'ديسمبر']
            },
            weekdays: {
                shorthand: ['أحد', 'اثنين', 'ثلاثاء', 'أربعاء', 'خميس', 'جمعة', 'سبت'],
                longhand: ['الأحد', 'الإثنين', 'الثلاثاء', 'الأربعاء', 'الخميس', 'الجمعة', 'السبت']
            },
            rangeSeparator: ' إلى ',
            scrollTitle: 'قم بالتمرير للزيادة',
            toggleTitle: 'اضغط للتغيير',
            amPM: ['ص', 'م']
        },
        allowInput: true,
        position: 'auto'
    });
});

function openModal() {
    document.getElementById('addCaseModal').classList.add('active');
    document.body.style.overflow = 'hidden';
}

function closeModal() {
    document.getElementById('addCaseModal').classList.remove('active');
    document.body.style.overflow = '';
}

// إغلاق المودال عند الضغط خارج المحتوى
document.getElementById('addCaseModal').addEventListener('click', function(e) {
    if (e.target === this) closeModal();
});

// إغلاق المودال بـ Escape
document.addEventListener('keydown', function(e) {
    if (e.key === 'Escape') closeModal();
});

function toggleDropdown(event, id) {
    event.stopPropagation();
    const menu = document.getElementById(id);
    const icon = event.currentTarget.querySelector('.arrow-icon');
    if (menu.style.maxHeight === '0px' || menu.style.maxHeight === '') {
        menu.style.maxHeight = '500px';
        if (icon) icon.style.transform = 'rotate(180deg)';
    } else {
        menu.style.maxHeight = '0px';
        if (icon) icon.style.transform = 'rotate(0deg)';
    }
}
</script>
</div><!-- end main-content-wrapper -->
</body>
</html>
