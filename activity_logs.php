<?php
session_start();
require_once 'db.php';
require_once 'security.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

// فقط Admin يمكنه رؤية سجل الأنشطة
if ($_SESSION['role'] !== 'admin' || $_SESSION['username'] !== 'admin') {
    http_response_code(403);
    die('🔒 عدم وجود صلاحيات كافية');
}

$lang = 'ar';
$_SESSION['lang'] = 'ar';

// جلب سجل الأنشطة
$filter_user = isset($_GET['user_id']) ? intval($_GET['user_id']) : null;
$filter_action = isset($_GET['action']) ? sanitizeInput($_GET['action']) : null;
$filter_status = isset($_GET['status']) ? sanitizeInput($_GET['status']) : null;

// بناء الاستعلام مع التصفية
$query = "SELECT al.*, u.full_name, u.username FROM activity_logs al 
          LEFT JOIN users u ON al.user_id = u.id WHERE 1=1";
$params = [];

if ($filter_user) {
    $query .= " AND al.user_id = ?";
    $params[] = $filter_user;
}

if ($filter_action) {
    $query .= " AND al.action = ?";
    $params[] = $filter_action;
}

if ($filter_status) {
    $query .= " AND al.status = ?";
    $params[] = $filter_status;
}

$query .= " ORDER BY al.created_at DESC LIMIT 500";

$stmt = $pdo->prepare($query);
$stmt->execute($params);
$logs = $stmt->fetchAll();

// جلب قائمة المستخدمين والإجراءات المتاحة
$users_stmt = $pdo->query("SELECT id, full_name, username FROM users ORDER BY full_name");
$users = $users_stmt->fetchAll();

$actions_stmt = $pdo->query("SELECT DISTINCT action FROM activity_logs ORDER BY action");
$actions = $actions_stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@400;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="global.css">
    <title>سجل الأنشطة والعمليات - مكتب أحمد حجازي</title>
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
            --warning: #f97316;
            --danger: #ef4444;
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
            padding: 0;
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
            max-width: 1400px;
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

        .filters-section {
            background: var(--bg-surface);
            border: 1px solid var(--border-color);
            border-radius: 12px;
            padding: 25px;
            margin-bottom: 30px;
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 20px;
        }

        .filter-group {
            display: flex;
            flex-direction: column;
            gap: 8px;
        }

        .filter-group label {
            color: var(--gold);
            font-weight: 700;
            font-size: 14px;
        }

        .filter-group select,
        .filter-group input {
            padding: 12px;
            background: #1a1a22;
            border: 1px solid var(--border-color);
            border-radius: 6px;
            color: var(--text-primary);
            font-family: inherit;
        }

        .filter-btn {
            padding: 12px 24px;
            background: var(--gold);
            color: #000;
            border: none;
            border-radius: 6px;
            font-weight: 700;
            cursor: pointer;
            transition: all 0.3s ease;
            align-self: flex-end;
        }

        .filter-btn:hover {
            background: #b48a1d;
            transform: translateY(-2px);
        }

        .table-section {
            background: var(--bg-surface);
            border: 1px solid var(--border-color);
            border-radius: 12px;
            padding: 30px;
            overflow-x: auto;
        }

        .section-title {
            color: var(--gold);
            font-size: 22px;
            margin-bottom: 25px;
            padding-bottom: 15px;
            border-bottom: 2px solid var(--border-color);
        }

        table {
            width: 100%;
            border-collapse: collapse;
        }

        th {
            background: var(--bg-card);
            color: var(--gold);
            padding: 15px;
            text-align: right;
            font-weight: 700;
            border-bottom: 2px solid var(--border-color);
            font-size: 13px;
            text-transform: uppercase;
        }

        td {
            padding: 15px;
            border-bottom: 1px solid var(--border-color);
            font-size: 14px;
        }

        tr:hover {
            background: rgba(212, 175, 55, 0.05);
        }

        .status-badge {
            display: inline-block;
            padding: 6px 12px;
            border-radius: 6px;
            font-size: 12px;
            font-weight: 700;
        }

        .status-success {
            background: rgba(16, 185, 129, 0.15);
            color: var(--success);
        }

        .status-failed {
            background: rgba(239, 68, 68, 0.15);
            color: var(--danger);
        }

        .status-warning {
            background: rgba(249, 115, 22, 0.15);
            color: var(--warning);
        }

        .user-name {
            color: var(--gold);
            font-weight: 700;
        }

        .action-badge {
            display: inline-block;
            padding: 6px 12px;
            background: rgba(212, 175, 55, 0.15);
            color: var(--gold);
            border-radius: 6px;
            font-size: 12px;
            font-weight: 600;
        }

        .description {
            color: var(--text-secondary);
            font-size: 13px;
            max-width: 300px;
            white-space: normal;
        }

        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }

        .stat-card {
            background: linear-gradient(135deg, rgba(212, 175, 55, 0.1), rgba(212, 175, 55, 0.05));
            border: 2px solid var(--gold);
            border-radius: 12px;
            padding: 25px;
            text-align: center;
        }

        .stat-label {
            color: var(--text-secondary);
            font-size: 13px;
            margin-bottom: 10px;
        }

        .stat-value {
            color: var(--gold);
            font-size: 32px;
            font-weight: 900;
        }

        .no-data {
            text-align: center;
            padding: 60px 20px;
            color: var(--text-secondary);
        }

        @media (max-width: 768px) {
            header h1 {
                font-size: 24px;
            }

            table {
                font-size: 12px;
            }

            th, td {
                padding: 10px;
            }

            .filters-section {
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
    <h1>📊 سجل الأنشطة والعمليات</h1>
    <p>مراقبة شاملة لجميع نشاطات المستخدمين في النظام</p>
</header>

<div class="container">
    <a href="dashboard.php" class="back-btn">← العودة للوحة التحكم</a>

    <!-- الإحصائيات -->
    <div class="stats-grid">
        <div class="stat-card">
            <div class="stat-label">📋 إجمالي العمليات</div>
            <div class="stat-value"><?= count($logs) ?></div>
        </div>
        <div class="stat-card">
            <div class="stat-label">✅ العمليات الناجحة</div>
            <div class="stat-value">
                <?php 
                $successful = array_filter($logs, fn($log) => $log['status'] === 'success');
                echo count($successful);
                ?>
            </div>
        </div>
        <div class="stat-card">
            <div class="stat-label">❌ العمليات الفاشلة</div>
            <div class="stat-value">
                <?php 
                $failed = array_filter($logs, fn($log) => $log['status'] === 'failed');
                echo count($failed);
                ?>
            </div>
        </div>
        <div class="stat-card">
            <div class="stat-label">⚠️ تنبيهات</div>
            <div class="stat-value">
                <?php 
                $warnings = array_filter($logs, fn($log) => $log['status'] === 'warning');
                echo count($warnings);
                ?>
            </div>
        </div>
    </div>

    <!-- أدوات التصفية -->
    <form method="GET" class="filters-section">
        <div class="filter-group">
            <label>المستخدم</label>
            <select name="user_id">
                <option value="">-- الكل --</option>
                <?php foreach($users as $user): ?>
                    <option value="<?= $user['id'] ?>" <?= $filter_user === $user['id'] ? 'selected' : '' ?>>
                        <?= htmlspecialchars($user['full_name']) ?> (<?= htmlspecialchars($user['username']) ?>)
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="filter-group">
            <label>نوع الإجراء</label>
            <select name="action">
                <option value="">-- الكل --</option>
                <?php foreach($actions as $action): ?>
                    <option value="<?= htmlspecialchars($action['action']) ?>" <?= $filter_action === $action['action'] ? 'selected' : '' ?>>
                        <?= htmlspecialchars($action['action']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="filter-group">
            <label>الحالة</label>
            <select name="status">
                <option value="">-- الكل --</option>
                <option value="success" <?= $filter_status === 'success' ? 'selected' : '' ?>>✅ ناجح</option>
                <option value="failed" <?= $filter_status === 'failed' ? 'selected' : '' ?>>❌ فاشل</option>
                <option value="warning" <?= $filter_status === 'warning' ? 'selected' : '' ?>>⚠️ تنبيه</option>
            </select>
        </div>

        <button type="submit" class="filter-btn">🔍 تصفية</button>
    </form>

    <!-- جدول الأنشطة -->
    <div class="table-section">
        <h2 class="section-title">📝 سجل العمليات التفصيلي</h2>

        <?php if(count($logs) > 0): ?>
            <table>
                <thead>
                    <tr>
                        <th>#</th>
                        <th>المستخدم</th>
                        <th>نوع الإجراء</th>
                        <th>الوصف</th>
                        <th>الحالة</th>
                        <th>عنوان IP</th>
                        <th>التاريخ والوقت</th>
                    </tr>
                </thead>
                <tbody>
                    <?php $counter = 1; foreach($logs as $log): ?>
                        <tr>
                            <td><?= $counter++ ?></td>
                            <td>
                                <span class="user-name"><?= htmlspecialchars($log['full_name'] ?? 'نظام') ?></span>
                                <br>
                                <small style="color: var(--text-secondary);">@<?= htmlspecialchars($log['username'] ?? '---') ?></small>
                            </td>
                            <td>
                                <span class="action-badge"><?= htmlspecialchars($log['action']) ?></span>
                            </td>
                            <td class="description"><?= htmlspecialchars($log['description'] ?? '---') ?></td>
                            <td>
                                <span class="status-badge status-<?= $log['status'] ?>">
                                    <?php 
                                    $status_labels = [
                                        'success' => '✅ ناجح',
                                        'failed' => '❌ فاشل',
                                        'warning' => '⚠️ تنبيه'
                                    ];
                                    echo $status_labels[$log['status']] ?? $log['status'];
                                    ?>
                                </span>
                            </td>
                            <td style="font-family: monospace; font-size: 12px;">
                                <?= htmlspecialchars($log['ip_address'] ?? '---') ?>
                            </td>
                            <td><?= date('Y-m-d H:i:s', strtotime($log['created_at'])) ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php else: ?>
            <div class="no-data">
                <div style="font-size: 48px; margin-bottom: 20px;">📭</div>
                <div>لا توجد نشاطات مسجلة</div>
            </div>
        <?php endif; ?>
    </div>
</div>

</div><!-- end main-content-wrapper -->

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
</body>
</html>
