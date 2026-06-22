<?php
session_start();
require_once 'db.php';
require_once 'security.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

$current_role = $_SESSION['role'];
$current_user_id = $_SESSION['user_id'];
$current_name = $_SESSION['full_name'];
$lang = 'ar';
$_SESSION['lang'] = 'ar';

$message = '';
$error = '';

// فقط Admin, مساعد, Zero, و Lawyers يمكنهم إدارة المهام
$is_assistant = ($current_role === 'assistant');
if ($current_role !== 'admin' && $current_role !== 'lawyer' && $_SESSION['username'] !== '01' && !$is_assistant) {
    http_response_code(403);
    die('🔒 عدم وجود صلاحيات كافية');
}

// المساعد يرى فقط المهام المسندة إليه ويُمنع من إنشاء مهام جديدة
if ($is_assistant && isset($_POST['add_task'])) {
    $error = '❌ لا تملك صلاحية إنشاء مهام جديدة';
}

// معالجة إضافة مهمة جديدة
if (isset($_POST['add_task'])) {
    $title = trim($_POST['title'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $assigned_to = intval($_POST['assigned_to'] ?? 0);
    $due_date = $_POST['due_date'] ?? null;
    
    // التحقق من البيانات
    if (empty($title)) {
        $error = '❌ يرجى إدخال عنوان المهمة';
    } elseif (empty($description)) {
        $error = '❌ يرجى إدخال وصف المهمة';
    } elseif (!$assigned_to) {
        $error = '❌ يرجى اختيار المستخدم المسؤول';
    } else {
        try {
            // إضافة المهمة في جدول tasks
            $stmt = $pdo->prepare("
                INSERT INTO tasks (title, description, assigned_to, created_by, status, due_date, created_at)
                VALUES (?, ?, ?, ?, 'pending', ?, NOW())
            ");
            
            $stmt->execute([
                $title,
                $description,
                $assigned_to,
                $current_user_id,
                !empty($due_date) ? $due_date : null
            ]);
            
            // تسجيل النشاط
            logActivity($current_user_id, 'create_task', "تم إنشاء مهمة جديدة: $title", 'success');
            
            $message = '✅ تم إضافة المهمة بنجاح';
            
        } catch (Exception $e) {
            error_log("Add task error: " . $e->getMessage());
            $error = '❌ حدث خطأ في إضافة المهمة';
        }
    }
}

// معالجة تحديث حالة المهمة
if (isset($_POST['update_task_status'])) {
    $task_id = intval($_POST['task_id'] ?? 0);
    $new_status = $_POST['new_status'] ?? 'pending';
    
    if ($task_id && in_array($new_status, ['pending', 'completed', 'in_progress'])) {
        try {
            $stmt = $pdo->prepare("UPDATE tasks SET status = ? WHERE id = ?");
            $stmt->execute([$new_status, $task_id]);
            
            logActivity($current_user_id, 'update_task', "تم تحديث حالة المهمة رقم $task_id", 'success');
            $message = '✅ تم تحديث حالة المهمة بنجاح';
            
        } catch (Exception $e) {
            error_log("Update task error: " . $e->getMessage());
            $error = '❌ حدث خطأ في تحديث المهمة';
        }
    }
}

// جلب قائمة المستخدمين (الأغراض المسندة إليهم)
$users = [];
if ($current_role === 'admin' || $_SESSION['username'] === '01') {
    // الأدمن يمكنه إسناد مهام لأي مستخدم
    $stmt = $pdo->query("
        SELECT id, full_name, role FROM users 
        WHERE role IN ('lawyer', 'admin', 'assistant')
        ORDER BY full_name ASC
    ");
    $users = $stmt->fetchAll();
} else if ($current_role === 'lawyer') {
    // المحامي يمكنه إسناد مهام للمحامين والمساعدين
    $stmt = $pdo->query("
        SELECT id, full_name, role FROM users 
        WHERE role IN ('lawyer', 'assistant')
        ORDER BY full_name ASC
    ");
    $users = $stmt->fetchAll();
}

// جلب المهام
$tasks = [];
if ($current_role === 'admin' || $_SESSION['username'] === '01') {
    // الأدمن و Zero يرون جميع المهام
    $stmt = $pdo->prepare("
        SELECT t.*, u.full_name as assigned_to_name, creator.full_name as created_by_name
        FROM tasks t
        JOIN users u ON t.assigned_to = u.id
        LEFT JOIN users creator ON t.created_by = creator.id
        ORDER BY t.due_date ASC, t.created_at DESC
    ");
    $stmt->execute();
} else if ($current_role === 'lawyer') {
    // المحامي يرى المهام المسندة إليه والمهام التي أنشأها
    $stmt = $pdo->prepare("
        SELECT t.*, u.full_name as assigned_to_name, creator.full_name as created_by_name
        FROM tasks t
        JOIN users u ON t.assigned_to = u.id
        LEFT JOIN users creator ON t.created_by = creator.id
        WHERE t.assigned_to = ? OR t.created_by = ?
        ORDER BY t.due_date ASC, t.created_at DESC
    ");
    $stmt->execute([$current_user_id, $current_user_id]);
} else if ($current_role === 'assistant') {
    // المساعد يرى فقط المهام المسندة إليه
    $stmt = $pdo->prepare("
        SELECT t.*, u.full_name as assigned_to_name, creator.full_name as created_by_name
        FROM tasks t
        JOIN users u ON t.assigned_to = u.id
        LEFT JOIN users creator ON t.created_by = creator.id
        WHERE t.assigned_to = ?
        ORDER BY t.due_date ASC, t.created_at DESC
    ");
    $stmt->execute([$current_user_id]);
}

$tasks = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>المهام والتكليفات - مكتب أحمد حجازي</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/flatpickr/dist/flatpickr.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@400;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="global.css">
    <style>
        :root {
            --bg-master: #09090b;
            --bg-surface: #1a1a1a;
            --bg-card: #27272a;
            --text-primary: #f4f4f5;
            --text-secondary: #a1a1aa;
            --border-color: #3f3f46;
            --gold: #d4af37;
            --success: #10b981;
            --danger: #ef4444;
            --warning: #f59e0b;
            --info: #3b82f6;
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: var(--bg-master);
            color: var(--text-primary);
            overflow-x: hidden;
        }

        header {
            background: linear-gradient(180deg, var(--bg-surface) 0%, #0a0a0a 100%);
            padding: 40px 20px;
            border-bottom: 3px solid var(--gold);
            text-align: center;
        }

        header h1 {
            color: var(--gold);
            font-size: 32px;
            margin-bottom: 8px;
            text-shadow: 0 0 20px rgba(212, 175, 55, 0.4);
        }

        header p {
            color: var(--text-secondary);
            font-size: 14px;
        }

        .container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 40px 20px;
        }

        .back-btn {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 12px 24px;
            background: var(--bg-card);
            color: var(--gold);
            text-decoration: none;
            border-radius: 8px;
            border: 2px solid var(--gold);
            transition: all 0.3s ease;
            font-weight: 700;
            margin-bottom: 20px;
        }

        .back-btn:hover {
            background: var(--gold);
            color: #000;
            transform: translateX(5px);
        }

        .alert {
            padding: 15px 20px;
            border-radius: 8px;
            margin-bottom: 20px;
            font-weight: 600;
        }

        .alert-success {
            background: rgba(16, 185, 129, 0.15);
            color: var(--success);
            border-left: 4px solid var(--success);
        }

        .alert-danger {
            background: rgba(239, 68, 68, 0.15);
            color: var(--danger);
            border-left: 4px solid var(--danger);
        }

        .form-section {
            background: var(--bg-surface);
            border: 1px solid var(--border-color);
            border-radius: 12px;
            padding: 30px;
            margin-bottom: 30px;
        }

        .form-title {
            color: var(--gold);
            font-size: 22px;
            margin-bottom: 25px;
            padding-bottom: 15px;
            border-bottom: 2px solid var(--border-color);
        }

        .form-group {
            margin-bottom: 20px;
        }

        .form-group label {
            display: block;
            margin-bottom: 8px;
            color: var(--gold);
            font-weight: 700;
            font-size: 14px;
        }

        .form-group input,
        .form-group select,
        .form-group textarea {
            width: 100%;
            padding: 12px;
            background: #1a1a22;
            border: 1px solid var(--border-color);
            border-radius: 6px;
            color: var(--text-primary);
            font-family: inherit;
            font-size: 14px;
            transition: all 0.3s ease;
        }

        .form-group input:focus,
        .form-group select:focus,
        .form-group textarea:focus {
            outline: none;
            border-color: var(--gold);
            box-shadow: 0 0 15px rgba(212, 175, 55, 0.2);
        }

        .form-group textarea {
            resize: vertical;
            min-height: 100px;
        }

        .form-row {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 20px;
        }

        .form-row .form-group {
            margin-bottom: 0;
        }

        .btn {
            padding: 12px 24px;
            background: linear-gradient(135deg, var(--gold), #e5b842);
            color: #000;
            border: none;
            border-radius: 6px;
            font-weight: 700;
            cursor: pointer;
            transition: all 0.3s ease;
            font-size: 14px;
        }

        .btn:hover {
            box-shadow: 0 0 20px rgba(212, 175, 55, 0.6);
            transform: translateY(-2px);
        }

        .tasks-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
            gap: 20px;
            margin-top: 20px;
        }

        .task-card {
            background: var(--bg-card);
            border: 1px solid var(--border-color);
            border-radius: 8px;
            padding: 20px;
            transition: all 0.3s ease;
        }

        .task-card:hover {
            border-color: var(--gold);
            box-shadow: 0 10px 30px rgba(212, 175, 55, 0.1);
        }

        .task-card h3 {
            color: var(--gold);
            margin-bottom: 10px;
        }

        .task-card p {
            color: var(--text-secondary);
            font-size: 13px;
            line-height: 1.5;
            margin-bottom: 10px;
        }

        .task-meta {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 15px;
            padding-top: 10px;
            border-top: 1px solid var(--border-color);
            font-size: 12px;
        }

        .task-assigned {
            color: var(--info);
        }

        .task-duedate {
            color: var(--warning);
        }

        .status-badge {
            display: inline-block;
            padding: 4px 12px;
            border-radius: 4px;
            font-size: 11px;
            font-weight: 700;
        }

        .status-pending {
            background: rgba(245, 158, 11, 0.15);
            color: var(--warning);
        }

        .status-in_progress {
            background: rgba(59, 130, 246, 0.15);
            color: var(--info);
        }

        .status-completed {
            background: rgba(16, 185, 129, 0.15);
            color: var(--success);
        }

        .task-actions {
            display: flex;
            gap: 8px;
            margin-top: 15px;
        }

        .task-actions form {
            display: flex;
            gap: 8px;
            align-items: center;
        }

        .task-actions select {
            padding: 6px 10px;
            background: #1a1a22;
            border: 1px solid var(--border-color);
            border-radius: 4px;
            color: var(--text-primary);
            font-size: 12px;
        }

        .task-actions button {
            padding: 6px 12px;
            background: var(--gold);
            color: #000;
            border: none;
            border-radius: 4px;
            font-weight: 700;
            cursor: pointer;
            font-size: 12px;
            transition: all 0.3s ease;
        }

        .task-actions button:hover {
            opacity: 0.8;
        }

        .empty-state {
            text-align: center;
            padding: 40px;
            color: var(--text-secondary);
        }

        /* Flatpickr Gold/Black Theme */
        .flatpickr-calendar {
            background: #1a1a22 !important;
            border: 1px solid #3f3f46 !important;
            border-radius: 12px !important;
            box-shadow: 0 10px 40px rgba(0,0,0,0.5) !important;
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
        .flatpickr-current-month .numInputWrapper span.arrowUp:after,
        .flatpickr-current-month .numInputWrapper span.arrowDown:after {
            border-bottom-color: #d4af37 !important;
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
            color: #3f3f46 !important;
        }
        .flatpickr-weekdays {
            background: transparent !important;
        }
        .flatpickr-weekday {
            color: #d4af37 !important;
            font-weight: 700;
        }
        .flatpickr-months .flatpickr-prev-month,
        .flatpickr-months .flatpickr-next-month {
            padding: 10px !important;
        }
        .flatpickr-current-month .flatpickr-monthDropdown-months {
            background: transparent !important;
            appearance: none;
            -webkit-appearance: none;
        }
        .flatpickr-current-month .flatpickr-monthDropdown-months option {
            background: #1a1a22 !important;
            color: #f4f4f5 !important;
        }
        .numInputWrapper span.arrowUp:after {
            border-bottom-color: #d4af37 !important;
        }
        .numInputWrapper span.arrowDown:after {
            border-top-color: #d4af37 !important;
        }
        .flatpickr-time {
            border-top: 1px solid #3f3f46 !important;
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

        @media (max-width: 768px) {
            .form-row {
                grid-template-columns: 1fr;
            }

            header h1 {
                font-size: 24px;
            }

            .tasks-grid {
                grid-template-columns: 1fr;
            }
        }
    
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
    <h1>📋 المهام والتكليفات</h1>
    <p>إدارة وتتبع مهام المحامين والمساعدين</p>
</header>

<div class="container">
    <a href="dashboard.php" class="back-btn">← العودة للوحة التحكم</a>

    <?php if ($message): ?>
        <div class="alert alert-success"><?= htmlspecialchars($message) ?></div>
    <?php endif; ?>

    <?php if ($error): ?>
        <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>

    <!-- نموذج إضافة مهمة جديدة (مخفي عن المساعد) -->
    <?php if ($current_role !== 'assistant'): ?>
    <div class="form-section">
        <h2 class="form-title">📝 إنشاء مهمة جديدة</h2>

        <form action="tasks.php" method="POST">
            <div class="form-group">
                <label>📌 عنوان المهمة *</label>
                <input type="text" name="title" placeholder="مثال: مراجعة العقد القانوني..." required>
            </div>

            <div class="form-group">
                <label>📄 وصف المهمة التفصيلي *</label>
                <textarea name="description" placeholder="اكتب وصفاً تفصيلياً للمهمة والمتطلبات..." required></textarea>
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label>👤 أسند المهمة إلى *</label>
                    <select name="assigned_to" required>
                        <option value="">-- اختر موظفاً --</option>
                        <?php foreach ($users as $user): ?>
                            <option value="<?= $user['id'] ?>">
                                <?= htmlspecialchars($user['full_name']) ?> 
                                (<?= $user['role'] === 'lawyer' ? '⚖️ محامي' : ($user['role'] === 'assistant' ? '👨‍💼 مساعد' : '👤 موكل') ?>)
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-group">
                    <label>📅 موعد التسليم المطلوب <span style="color: var(--text-secondary); font-weight: 400; font-size: 12px;">(اختياري — اتركه فارغاً لمهمة مفتوحة)</span></label>
                    <div class="datepicker-wrapper" style="position: relative;">
                        <input type="text" name="due_date" id="dueDatePicker" class="datepicker-input" placeholder="اختر التاريخ والوقت" autocomplete="off" style="cursor: pointer; padding-right: 40px;">
                        <span class="datepicker-icon" style="position: absolute; left: 12px; top: 50%; transform: translateY(-50%); color: #d4af37; pointer-events: none; font-size: 16px;">📅</span>
                    </div>
                </div>
            </div>

            <button type="submit" name="add_task" class="btn">✅ إنشاء المهمة</button>
        </form>
    </div>
    <?php endif; ?>

    <!-- عرض المهام -->
    <div class="form-section">
        <h2 class="form-title">📊 المهام والتكليفات الحالية</h2>

        <?php if (!empty($tasks)): ?>
            <div class="tasks-grid">
                <?php foreach ($tasks as $task): ?>
                    <div class="task-card">
                        <h3>📌 <?= htmlspecialchars($task['title']) ?></h3>
                        <p><?= htmlspecialchars(substr($task['description'], 0, 100)) ?>...</p>
                        
                        <div class="task-meta">
                            <span class="task-assigned">👤 <?= htmlspecialchars($task['assigned_to_name']) ?></span>
                            <?php if ($task['due_date']): ?>
                                <span class="task-duedate">📅 <?= date('d/m/Y', strtotime($task['due_date'])) ?> <?= date('H:i', strtotime($task['due_date'])) !== '00:00' ? '⌚ ' . date('H:i', strtotime($task['due_date'])) : '' ?></span>
                            <?php else: ?>
                                <span class="task-duedate" style="color: var(--text-secondary);">📅 مهمة مفتوحة بدون موعد تسليم محدد</span>
                            <?php endif; ?>
                        </div>

                        <div style="margin-bottom: 10px;">
                            <span class="status-badge status-<?= $task['status'] ?>">
                                <?php
                                $status_labels = [
                                    'pending' => '⏳ قيد الانتظار',
                                    'in_progress' => '🔄 جاري التنفيذ',
                                    'completed' => '✅ مكتملة'
                                ];
                                echo $status_labels[$task['status']] ?? '❓ غير معروف';
                                ?>
                            </span>
                        </div>

                        <div class="task-actions">
                            <form action="tasks.php" method="POST" style="width: 100%;">
                                <input type="hidden" name="task_id" value="<?= $task['id'] ?>">
                                <select name="new_status">
                                    <option value="pending" <?= $task['status'] === 'pending' ? 'selected' : '' ?>>قيد الانتظار</option>
                                    <option value="in_progress" <?= $task['status'] === 'in_progress' ? 'selected' : '' ?>>جاري التنفيذ</option>
                                    <option value="completed" <?= $task['status'] === 'completed' ? 'selected' : '' ?>>مكتملة</option>
                                </select>
                                <button type="submit" name="update_task_status">تحديث</button>
                            </form>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <div class="empty-state">
                📭 لا توجد مهام حالياً
            </div>
        <?php endif; ?>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/flatpickr"></script>
<script>
document.addEventListener('DOMContentLoaded', function() {
    flatpickr("#dueDatePicker", {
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
</script>
<script>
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
