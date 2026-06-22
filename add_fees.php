<?php
session_start();
require_once 'db.php';
require_once 'security.php';
if (!function_exists('logActivity')) {
    function logActivity($user_id, $action, $description, $status = 'success') {
        global $pdo;
        try {
            $ip = $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1';
            $stmt = $pdo->prepare("INSERT INTO activity_logs (user_id, action, description, status, ip_address) VALUES (?, ?, ?, ?, ?)");
            $stmt->execute([$user_id, $action, $description, $status, $ip]);
        } catch (Exception $e) {}
    }
}

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

$current_role = $_SESSION['role'];
$current_user_id = $_SESSION['user_id'];
$current_name = $_SESSION['full_name'];
$lang = 'ar';
$_SESSION['lang'] = 'ar';
if ($current_role === 'assistant') {
    die('<div style="text-align:center;padding:80px 20px;background:#ffffff;color:#064e3b;font-family:sans-serif;min-height:100vh;display:flex;flex-direction:column;align-items:center;justify-content:center;"><h1 style="font-size:48px;color:#c5a85c;margin-bottom:20px;">🔒</h1><h2>عذراً، هذه الصفحة مخصصة للإدارة فقط ولا تقع ضمن صلاحياتك الحالية.</h2></div>');
}

$message = '';
$error = '';

if ($current_role !== 'admin' && $current_role !== 'lawyer') {
    http_response_code(403);
    die('🔒 عدم وجود صلاحيات كافية');
}

if (isset($_POST['add_fee'])) {
    $client_id = intval($_POST['client_id'] ?? 0);
    $reason_title = trim($_POST['reason_title'] ?? '');
    $reason_description = trim($_POST['reason_description'] ?? '');
    $amount = floatval($_POST['amount'] ?? 0);
    $due_date = $_POST['due_date'] ?? null;

    if (!$client_id) {
        $error = '❌ يرجى اختيار الموكل';
    } elseif (empty($reason_title)) {
        $error = '❌ يرجى إدخال عنوان السبب/الرسم';
    } elseif (empty($reason_description)) {
        $error = '❌ يرجى إدخال وصف تفصيلي للرسم';
    } elseif ($amount <= 0) {
        $error = '❌ يرجى إدخال مبلغ صحيح';
    } else {
        try {
            $stmt = $pdo->prepare("
                INSERT INTO reasons (client_id, created_by, reason_title, reason_description, amount, due_date, status, created_at)
                VALUES (?, ?, ?, ?, ?, ?, 'pending', NOW())
            ");
            $stmt->execute([
                $client_id,
                $current_user_id,
                $reason_title,
                $reason_description,
                $amount,
                !empty($due_date) ? $due_date : null
            ]);
            $pdo->prepare("UPDATE users SET outstanding_balance = outstanding_balance + ? WHERE id = ?")->execute([$amount, $client_id]);
            logActivity($current_user_id, 'add_fee', "تم إضافة رسم بقيمة $amount ج.م للموكل رقم $client_id", 'success');
            $message = '✅ تم إضافة الرسم/الحساب بنجاح';
        } catch (Exception $e) {
            error_log("Add fee error: " . $e->getMessage());
            $error = '❌ حدث خطأ في إضافة الرسم';
        }
    }
}

if (isset($_POST['pay_fee'])) {
    $fee_id = intval($_POST['fee_id'] ?? 0);
    if ($fee_id > 0) {
        try {
            $pdo->prepare("UPDATE reasons SET status = 'paid' WHERE id = ?")->execute([$fee_id]);
            $stmt = $pdo->prepare("SELECT client_id, amount FROM reasons WHERE id = ?");
            $stmt->execute([$fee_id]);
            $fee = $stmt->fetch();
            if ($fee) {
                $pdo->prepare("UPDATE users SET outstanding_balance = outstanding_balance - ? WHERE id = ?")
                    ->execute([$fee['amount'], $fee['client_id']]);
            }
            logActivity($current_user_id, 'pay_fee', "تم دفع الرسم رقم $fee_id", 'success');
            $message = '✅ تم تحديث حالة الرسم إلى مدفوع';
        } catch (Exception $e) {
            error_log("Pay fee error: " . $e->getMessage());
            $error = '❌ حدث خطأ في تحديث الرسم';
        }
    }
}

$clients = [];
if ($current_role === 'admin') {
    $stmt = $pdo->query("SELECT id, full_name, phone, outstanding_balance FROM users WHERE role = 'client' ORDER BY full_name ASC");
    $clients = $stmt->fetchAll();
} else if ($current_role === 'lawyer') {
    $stmt = $pdo->query("SELECT id, full_name, phone, outstanding_balance FROM users WHERE role = 'client' ORDER BY full_name ASC");
    $clients = $stmt->fetchAll();
}

$recent_fees = [];
if ($current_role === 'admin') {
    $stmt = $pdo->prepare("
        SELECT r.*, u.full_name as client_name, lawyer.full_name as lawyer_name
        FROM reasons r
        JOIN users u ON r.client_id = u.id
        LEFT JOIN users lawyer ON r.created_by = lawyer.id
        ORDER BY r.created_at DESC
        LIMIT 20
    ");
    $stmt->execute();
} else if ($current_role === 'lawyer') {
    $stmt = $pdo->prepare("
        SELECT r.*, u.full_name as client_name
        FROM reasons r
        JOIN users u ON r.client_id = u.id
        WHERE r.created_by = ?
        ORDER BY r.created_at DESC
        LIMIT 20
    ");
    $stmt->execute([$current_user_id]);
}
$recent_fees = isset($stmt) ? $stmt->fetchAll() : [];
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>إدارة الرسوم والمطالبات المالية - حجازي القاضي</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@400;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="global.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/flatpickr/dist/flatpickr.min.css">
    <style>
        :root {
            --green-primary: #064e3b;
            --green-hover: #065f46;
            --green-light: rgba(6, 78, 59, 0.3);
            --green-border: #c5a85c;
            --bg-canvas: #09090b;
            --bg-card: #1a1a22;
            --bg-surface: #141419;
            --text-main: #f4f4f5;
            --text-muted: #a1a1aa;
            --border-color: #2a2a35;
            --radius-lg: 24px;
            --radius-md: 12px;
            --radius-sm: 8px;
            --gold: #c5a85c;
            --gold-hover: #b89840;
            --success: #10b981;
            --danger: #ef4444;
            --info: #3b82f6;
            --shadow-sm: 0 1px 3px rgba(0,0,0,0.15);
            --shadow-md: 0 4px 12px rgba(0,0,0,0.2);
        }
        * { box-sizing: border-box; margin: 0; padding: 0; font-family: sans-serif; }
        body { background-color: var(--bg-canvas); min-height: 100vh; direction: rtl; color: var(--text-main); padding: 0; margin: 0; }
        .form-control:focus { border-color: var(--gold) !important; box-shadow: 0 0 0 3px rgba(197,168,92,0.1); }
        .btn-submit-fee { background-color: var(--green-primary); color: #fff; transition: all 0.2s ease; border: none; padding: 13px 30px; border-radius: 12px; font-size: 13px; font-weight: 700; cursor: pointer; display: flex; align-items: center; gap: 8px; }
        .btn-submit-fee:hover { background-color: var(--green-dark, #043528); transform: translateY(-1px); }
        .btn-pay-action { background-color: var(--green-primary); color: #fff; border: 1px solid var(--green-primary); transition: all 0.2s ease; padding: 8px 18px; font-size: 12px; font-weight: 700; border-radius: 10px; cursor: pointer; }
        .btn-pay-action:hover { background-color: var(--green-dark, #043528); border-color: var(--green-dark, #043528); transform: translateY(-1px); }
        .alert { padding: 14px 20px; border-radius: 12px; margin-bottom: 20px; font-weight: 600; font-size: 14px; }
        .alert-success { background: rgba(16,185,129,0.12); color: var(--success); border-right: 4px solid var(--success); }
        .alert-danger { background: rgba(239,68,68,0.12); color: var(--danger); border-right: 4px solid var(--danger); }
        .status-badge { display: inline-block; padding: 6px 14px; border-radius: 20px; font-size: 12px; font-weight: 700; }
        .status-pending { background: rgba(245,158,11,0.15); color: #f59e0b; }
        .status-paid { background: rgba(16,185,129,0.15); color: var(--success); }
        .status-overdue { background: rgba(239,68,68,0.15); color: var(--danger); }

        /* Flatpickr Dark Theme */
        .flatpickr-calendar {
            background: #1a1a22 !important;
            border: 1px solid #2a2a35 !important;
            border-radius: 16px !important;
            box-shadow: 0 10px 40px rgba(0,0,0,0.4) !important;
            direction: rtl;
            font-family: inherit;
        }
        .flatpickr-months .flatpickr-month,
        .flatpickr-current-month .flatpickr-monthDropdown-months,
        .flatpickr-current-month input.cur-year {
            color: #c5a85c !important;
            font-weight: 700;
        }
        .flatpickr-months .flatpickr-prev-month svg,
        .flatpickr-months .flatpickr-next-month svg {
            fill: #c5a85c !important;
        }
        .flatpickr-current-month .numInputWrapper span.arrowUp:after {
            border-bottom-color: #c5a85c !important;
        }
        .flatpickr-current-month .numInputWrapper span.arrowDown:after {
            border-top-color: #c5a85c !important;
        }
        .flatpickr-day {
            color: #f4f4f5 !important;
            border-radius: 10px !important;
            transition: all 0.2s ease;
        }
        .flatpickr-day:hover {
            background: #c5a85c !important;
            color: #09090b !important;
        }
        .flatpickr-day.today {
            border-color: #c5a85c !important;
        }
        .flatpickr-day.selected,
        .flatpickr-day.startRange,
        .flatpickr-day.endRange,
        .flatpickr-day.selected.inRange,
        .flatpickr-day.startRange.inRange,
        .flatpickr-day.endRange.inRange {
            background: #064e3b !important;
            color: #ffffff !important;
            font-weight: 700;
            border: none !important;
        }
        .flatpickr-day.inRange {
            background: rgba(6, 78, 59, 0.3) !important;
            border: none !important;
        }
        .flatpickr-day.flatpickr-disabled {
            color: #52525b !important;
        }
        .flatpickr-weekday {
            color: #c5a85c !important;
            font-weight: 700;
        }
        .flatpickr-time {
            border-top: 1px solid #2a2a35 !important;
        }
        .flatpickr-time input {
            color: #f4f4f5 !important;
            background: #1a1a22 !important;
        }
        .flatpickr-time .flatpickr-time-separator {
            color: #c5a85c !important;
        }
        .flatpickr-time .flatpickr-am-pm {
            color: #c5a85c !important;
        }
        .flatpickr-time .flatpickr-am-pm:hover,
        .flatpickr-time .flatpickr-am-pm:focus {
            background: #064e3b !important;
            color: #fff !important;
        }
        .flatpickr-calendar:before,
        .flatpickr-calendar:after {
            display: none !important;
        }
        .flatpickr-current-month .flatpickr-monthDropdown-months option {
            background: #1a1a22 !important;
            color: #f4f4f5 !important;
        }
        .datepicker-wrapper { position: relative; }
        .datepicker-wrapper input { cursor: pointer; padding-right: 40px !important; }
        .datepicker-icon {
            position: absolute; left: 12px; top: 50%; transform: translateY(-50%);
            color: #c5a85c; pointer-events: none; font-size: 16px;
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
<?php include 'sidebar.php'; ?>
<div class="main-content-wrapper">

    <?php if ($message): ?>
    <div class="alert alert-success"><?= htmlspecialchars($message) ?></div>
    <?php endif; ?>
    <?php if ($error): ?>
    <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>

    <div class="panel-container" style="background-color:var(--bg-card);border:1px solid var(--border-color);border-radius:24px;padding:35px;box-shadow:0 4px 20px rgba(0,0,0,0.06);">

        <div class="panel-title-area" style="margin-bottom:30px;border-bottom:1px dashed var(--border-color);padding-bottom:20px;">
            <h2 style="font-size:22px;font-weight:800;color:var(--gold);display:flex;align-items:center;gap:10px;margin:0;">
                <i class="fa-solid fa-credit-card" style="color:var(--gold);"></i> إدارة الحسابات والرسوم القضائية
            </h2>
            <p style="font-size:13px;color:var(--text-muted);margin-top:6px;margin-bottom:0;">إضافة رسوم ومطالبات مالية على قضايا الموكلين ومتابعة سدادها بشكل معاصر وفوري.</p>
        </div>

        <form action="add_fees.php" method="POST" style="background-color:var(--bg-card);padding:24px;border-radius:16px;border:1px solid var(--border-color);margin-bottom:35px;">
            <h3 style="font-size:14px;font-weight:800;color:var(--gold);margin-top:0;margin-bottom:20px;display:flex;align-items:center;gap:6px;">
                💵 إصدار مطالبة مالية جديدة
            </h3>

            <div style="display:grid;grid-template-columns:1fr 1fr 1fr;gap:20px;margin-bottom:20px;">
                <div class="form-group">
                    <label style="display:block;font-size:13px;font-weight:700;color:var(--text-muted);margin-bottom:8px;">اختر الموكل *</label>
                    <select name="client_id" class="form-control" style="width:100%;padding:12px 16px;border:1px solid var(--border-color);border-radius:12px;outline:none;font-size:13px;background-color:var(--bg-card);color:var(--text-main);" required>
                        <option value="">-- اختر الموكل --</option>
                        <?php foreach ($clients as $client): ?>
                        <option value="<?= $client['id'] ?>">
                            <?= htmlspecialchars($client['full_name']) ?> (الرصيد: <?= number_format($client['outstanding_balance'], 2) ?> ج.م)
                        </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label style="display:block;font-size:13px;font-weight:700;color:var(--text-muted);margin-bottom:8px;">المبلغ المطلوب (ج.م) *</label>
                    <input type="number" step="0.01" name="amount" class="form-control" placeholder="0.00" style="width:100%;padding:12px 16px;border:1px solid var(--border-color);border-radius:12px;outline:none;font-size:13px;background-color:var(--bg-card);color:var(--text-main);" required>
                </div>
                <div class="form-group">
                    <label style="display:block;font-size:13px;font-weight:700;color:var(--text-muted);margin-bottom:8px;">تاريخ الاستحقاق النهائي</label>
                    <div class="datepicker-wrapper">
                        <input type="text" name="due_date" id="feeDueDate" class="form-control" placeholder="اختر تاريخ الاستحقاق" autocomplete="off" style="width:100%;padding:11px 40px 11px 16px;border:1px solid var(--border-color);border-radius:12px;outline:none;font-size:13px;background-color:var(--bg-card);color:var(--text-main);cursor:pointer;">
                        <span class="datepicker-icon">📅</span>
                    </div>
                </div>
            </div>

            <div style="display:grid;grid-template-columns:1fr 1fr;gap:20px;margin-bottom:20px;">
                <div class="form-group">
                    <label style="display:block;font-size:13px;font-weight:700;color:var(--text-muted);margin-bottom:8px;">عنوان الرسم *</label>
                    <input type="text" name="reason_title" class="form-control" placeholder="مثال: أتعاب محاماة، رسوم فتح ملف..." style="width:100%;padding:12px 16px;border:1px solid var(--border-color);border-radius:12px;outline:none;font-size:13px;background-color:var(--bg-card);color:var(--text-main);" required>
                </div>
                <div class="form-group">
                    <label style="display:block;font-size:13px;font-weight:700;color:var(--text-muted);margin-bottom:8px;">الوصف التفصيلي *</label>
                    <input type="text" name="reason_description" class="form-control" placeholder="مثال: رسوم فتح ملف قضائي، أتعاب الخبراء..." style="width:100%;padding:12px 16px;border:1px solid var(--border-color);border-radius:12px;outline:none;font-size:13px;background-color:var(--bg-card);color:var(--text-main);" required>
                </div>
            </div>

            <button type="submit" name="add_fee" class="btn-submit-fee">
                <i class="fa-solid fa-plus"></i> إضافة المطالبة وإخطار الحسابات
            </button>
        </form>

        <div class="table-responsive" style="overflow-x:auto;">
            <table style="width:100%;border-collapse:separate;border-spacing:0;">
                <thead>
                    <tr style="background-color:var(--bg-surface);">
                        <th style="padding:16px;text-align:right;font-size:13px;font-weight:800;color:var(--gold);border-bottom:2px solid var(--border-color);border-top-right-radius:12px;">الموكل والقضية</th>
                        <th style="padding:16px;text-align:right;font-size:13px;font-weight:800;color:var(--gold);border-bottom:2px solid var(--border-color);">البيان المالي</th>
                        <th style="padding:16px;text-align:right;font-size:13px;font-weight:800;color:var(--gold);border-bottom:2px solid var(--border-color);">المبلغ الإجمالي</th>
                        <th style="padding:16px;text-align:right;font-size:13px;font-weight:800;color:var(--gold);border-bottom:2px solid var(--border-color);">الحالة الحالية</th>
                        <th style="padding:16px;text-align:right;font-size:13px;font-weight:800;color:var(--gold);border-bottom:2px solid var(--border-color);">تاريخ الاستحقاق</th>
                        <th style="padding:16px;text-align:right;font-size:13px;font-weight:800;color:var(--gold);border-bottom:2px solid var(--border-color);border-top-left-radius:12px;">الإجراء والتحصيل</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (!empty($recent_fees)): ?>
                        <?php foreach ($recent_fees as $fee): ?>
                        <tr style="border-bottom:1px solid var(--border-color);">
                            <td style="padding:16px;font-size:13px;color:var(--text-main);font-weight:700;"><?= htmlspecialchars($fee['client_name']) ?></td>
                            <td style="padding:16px;font-size:13px;color:var(--text-muted);"><?= htmlspecialchars($fee['reason_title']) ?></td>
                            <td style="padding:16px;font-size:13px;color:var(--gold);font-weight:800;"><?= number_format($fee['amount'], 2) ?> ج.م</td>
                            <td style="padding:16px;">
                                <span class="status-badge status-<?= $fee['status'] ?>">
                                    <?php
                                    $labels = ['pending' => '⚠️ معلق', 'paid' => '✅ مدفوع', 'overdue' => '🔴 متأخر'];
                                    echo $labels[$fee['status']] ?? '❓ غير معروف';
                                    ?>
                                </span>
                            </td>
                            <td style="padding:16px;font-size:13px;color:var(--text-muted);"><?= $fee['due_date'] ? date('d/m/Y', strtotime($fee['due_date'])) : '-' ?></td>
                            <td style="padding:16px;">
                                <?php if ($fee['status'] !== 'paid'): ?>
                                <form action="add_fees.php" method="POST" style="display:inline;">
                                    <input type="hidden" name="fee_id" value="<?= $fee['id'] ?>">
                                    <button type="submit" name="pay_fee" class="btn-pay-action" style="padding:8px 18px;font-size:12px;font-weight:700;border-radius:10px;cursor:pointer;">
                                        💳 دفع وتحصيل
                                    </button>
                                </form>
                                <?php else: ?>
                                <span style="color:var(--success);font-weight:700;">✅ مدفوع</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="6" style="padding:40px;text-align:center;color:var(--text-muted);font-size:14px;">لا توجد رسوم مضافة حالياً</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/flatpickr"></script>
<script>
flatpickr("#feeDueDate", {
    dateFormat: "Y-m-d",
    altInput: true,
    altFormat: "d/m/Y",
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
        toggleTitle: 'اضغط للتغيير'
    },
    allowInput: true
});

function toggleDropdown(event, id) {
    event.preventDefault();
    const menu = document.getElementById(id);
    const arrow = event.currentTarget.querySelector('.arrow-icon');
    if (menu.style.maxHeight === "0px" || menu.style.maxHeight === "") {
        menu.style.maxHeight = "500px";
        if(arrow) arrow.style.transform = "rotate(180deg)";
    } else {
        menu.style.maxHeight = "0px";
        if(arrow) arrow.style.transform = "rotate(0deg)";
    }
}

document.addEventListener("DOMContentLoaded", function() {
    const assistantsMenu = document.getElementById('assistants-menu');
    if (!assistantsMenu) return;
    const currentUrl = window.location.href;

    if (currentUrl.includes('add_user.php') || currentUrl.includes('add_fees.php') || currentUrl.includes('activity_logs.php')) {
        assistantsMenu.style.maxHeight = "500px";
        const btnArrow = assistantsMenu.previousElementSibling.querySelector('.arrow-icon');
        if(btnArrow) btnArrow.style.transform = "rotate(180deg)";
    }
});
</script>

</body>
</html>
