<?php
session_start();
require_once 'db.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

if ($_SESSION['role'] !== 'super_admin' && $_SESSION['role'] !== 'admin') {
    header("Location: dashboard.php");
    exit;
}

$lang = 'ar';
$_SESSION['lang'] = 'ar';

$translations = [
    'ar' => [
        'manage_accounts' => '👥 إدارة الحسابات',
        'account_management' => 'إدارة كل الحسابات المسجلة',
        'username' => 'اسم المستخدم',
        'full_name' => 'الاسم الكامل',
        'phone' => 'رقم الهاتف',
        'email' => 'البريد الإلكتروني',
        'role' => 'الصلاحية',
        'balance' => 'الرصيد',
        'created_at' => 'تاريخ الإنشاء',
        'actions' => 'الإجراءات',
        'edit' => '✏️ تعديل',
        'delete' => '🗑️ حذف',
        'back_to_dashboard' => '← العودة للوحة التحكم',
        'no_accounts' => 'لا توجد حسابات مسجلة',
        'admin' => 'مسؤول',
        'lawyer' => 'محامي',
        'assistant' => 'مساعد الإدارة والحسابات',
        'client' => 'موكل',
        'total_accounts' => 'إجمالي الحسابات',
        'total_admins' => 'عدد المسؤولين',
        'total_lawyers' => 'عدد المحامين',
        'total_clients' => 'عدد الموكلين',
        'confirm_delete' => 'هل أنت متأكد من حذف هذا الحساب؟',
        'currency' => 'ج.م',
        'protected_account' => '🔒 حساب محمي',
        'total_assistants' => 'عدد المساعدين',
    ],
    'en' => [
        'manage_accounts' => '👥 Manage Accounts',
        'account_management' => 'Manage all registered accounts',
        'username' => 'Username',
        'full_name' => 'Full Name',
        'phone' => 'Phone',
        'email' => 'Email',
        'role' => 'Role',
        'balance' => 'Balance',
        'created_at' => 'Created At',
        'actions' => 'Actions',
        'edit' => '✏️ Edit',
        'delete' => '🗑️ Delete',
        'back_to_dashboard' => '← Back to Dashboard',
        'no_accounts' => 'No accounts found',
        'admin' => 'Admin',
        'lawyer' => 'Lawyer',
        'assistant' => 'Admin Assistant',
        'client' => 'Client',
        'total_accounts' => 'Total Accounts',
        'total_admins' => 'Total Admins',
        'total_lawyers' => 'Total Lawyers',
        'total_clients' => 'Total Clients',
        'confirm_delete' => 'Are you sure you want to delete this account?',
        'currency' => 'EGP',
        'protected_account' => '🔒 Protected Account',
        'account_deleted' => '✅ Account deleted successfully',
        'total_assistants' => 'Total Assistants',
    ]
];

function t($key) {
    global $lang, $translations;
    return $translations[$lang][$key] ?? $key;
}

if (isset($_POST['delete_account'])) {
    $account_id = intval($_POST['account_id']);

    if ($_SESSION['role'] === 'admin') {
        try {
            $pdo->prepare("DELETE FROM messages WHERE sender_id = ? OR receiver_id = ?")->execute([$account_id, $account_id]);
            $pdo->prepare("DELETE FROM client_data WHERE client_id = ? OR added_by = ?")->execute([$account_id, $account_id]);
            $pdo->prepare("DELETE FROM tasks WHERE assigned_to = ? OR created_by = ?")->execute([$account_id, $account_id]);
            $pdo->prepare("DELETE FROM reasons WHERE client_id = ? OR created_by = ?")->execute([$account_id, $account_id]);
            $pdo->prepare("DELETE FROM payments WHERE client_id = ?")->execute([$account_id]);
            $pdo->prepare("DELETE FROM activity_logs WHERE user_id = ?")->execute([$account_id]);
            $pdo->prepare("DELETE FROM password_resets WHERE user_id = ?")->execute([$account_id]);
            $pdo->prepare("DELETE FROM login_sessions WHERE user_id = ?")->execute([$account_id]);

            $delete_stmt = $pdo->prepare("DELETE FROM users WHERE id = ?");
            $result = $delete_stmt->execute([$account_id]);

            if ($result && $delete_stmt->rowCount() > 0) {
                $message = t('account_deleted');
                header("Refresh: 1; url=manage_accounts.php");
            } else {
                $message = '❌ فشل حذف الحساب';
            }
        } catch (Exception $e) {
            error_log("Delete account error: " . $e->getMessage());
            $message = '❌ حدث خطأ أثناء حذف الحساب';
        }
    }
}

$stmt = $pdo->query("SELECT * FROM users ORDER BY created_at DESC");
$accounts = $stmt->fetchAll();

$total_accounts = count($accounts);
$total_admins = count(array_filter($accounts, fn($a) => $a['role'] === 'admin'));
$total_lawyers = count(array_filter($accounts, fn($a) => $a['role'] === 'lawyer'));
$total_assistants = count(array_filter($accounts, fn($a) => $a['role'] === 'assistant'));
$total_clients = count(array_filter($accounts, fn($a) => $a['role'] === 'client'));
?>
<!DOCTYPE html>
<html lang="<?= $lang ?>" dir="<?= $lang === 'ar' ? 'rtl' : 'ltr' ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= t('manage_accounts') ?> - مكتب أحمد حجازي</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <style>
        :root {
            --green-primary: #064e3b;
            --green-hover: #065f46;
            --green-light: #ecfdf5;
            --green-border: #a7f3d0;
            --bg-canvas: #f0f2f5;
            --bg-card: #ffffff;
            --text-main: #09090b;
            --text-muted: #71717a;
            --border-color: #e4e4e7;
            --radius-lg: 24px;
            --radius-md: 12px;
            --radius-sm: 8px;
            --success: #10b981;
            --danger: #ef4444;
            --shadow-sm: 0 1px 3px rgba(0,0,0,0.06);
            --shadow-md: 0 4px 12px rgba(0,0,0,0.08);
        }
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: var(--bg-canvas);
            color: var(--text-main);
            direction: <?= $lang === 'ar' ? 'rtl' : 'ltr' ?>;
            min-height: 100vh;
        }

        .top-bar {
            background: var(--bg-card);
            border-bottom: 1px solid var(--border-color);
            padding: 16px 32px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            position: sticky;
            top: 0;
            z-index: 100;
            box-shadow: var(--shadow-sm);
        }
        .top-bar h1 {
            font-size: 18px;
            font-weight: 800;
            color: var(--green-primary);
            display: flex;
            align-items: center;
            gap: 10px;
        }
        .back-link {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 10px 20px;
            background: var(--green-light);
            color: var(--green-primary);
            text-decoration: none;
            border-radius: var(--radius-md);
            font-weight: 700;
            font-size: 13px;
            border: 1px solid var(--green-border);
            transition: all 0.2s;
        }
        .back-link:hover { background: var(--green-primary); color: #fff; }

        .container { max-width: 1400px; margin: 0 auto; padding: 32px 20px; }

        .alert {
            padding: 14px 20px;
            border-radius: var(--radius-md);
            margin-bottom: 20px;
            font-weight: 600;
            font-size: 14px;
        }
        .alert-success { background: var(--green-light); color: var(--green-primary); border-right: 4px solid var(--green-primary); }
        .alert-danger { background: #fef2f2; color: var(--danger); border-right: 4px solid var(--danger); }

        .stats-row {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(180px, 1fr));
            gap: 16px;
            margin-bottom: 28px;
        }
        .stat-card {
            background: var(--bg-card);
            border: 1px solid var(--border-color);
            border-radius: var(--radius-lg);
            padding: 22px;
            text-align: center;
            box-shadow: var(--shadow-sm);
        }
        .stat-card .stat-label {
            font-size: 12px;
            font-weight: 700;
            color: var(--text-muted);
            margin-bottom: 6px;
        }
        .stat-card .stat-number {
            font-size: 26px;
            font-weight: 900;
            color: var(--green-primary);
        }

        .panel-card {
            background: var(--bg-card);
            border: 1px solid var(--border-color);
            border-radius: var(--radius-lg);
            padding: 28px;
            box-shadow: var(--shadow-sm);
            overflow-x: auto;
        }
        .panel-title {
            margin-bottom: 24px;
            padding-bottom: 16px;
            border-bottom: 2px solid var(--green-primary);
        }
        .panel-title h2 {
            font-size: 20px;
            font-weight: 800;
            color: var(--green-primary);
        }

        table {
            width: 100%;
            border-collapse: collapse;
            font-size: 13px;
        }
        thead tr {
            background: #f8fafc;
        }
        th {
            padding: 14px 12px;
            text-align: <?= $lang === 'ar' ? 'right' : 'left' ?>;
            font-weight: 800;
            color: var(--green-primary);
            border-bottom: 2px solid #e2e8f0;
            white-space: nowrap;
            font-size: 12px;
        }
        td {
            padding: 14px 12px;
            border-bottom: 1px solid #f1f5f9;
            color: var(--text-main);
        }
        tbody tr { transition: background 0.2s; }
        tbody tr:hover { background: #f8fafc; }

        .role-badge {
            display: inline-block;
            padding: 6px 14px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 700;
            white-space: nowrap;
        }
        .role-admin {
            background: #fee2e2;
            color: #b91c1c;
        }
        .role-lawyer {
            background: #fef3c7;
            color: #92400e;
        }
        .role-assistant {
            background: var(--green-light);
            color: var(--green-primary);
        }
        .role-client {
            background: #dbeafe;
            color: #1e40af;
        }

        .actions-cell {
            display: flex;
            gap: 8px;
            flex-wrap: wrap;
        }
        .btn-delete {
            padding: 6px 12px;
            border: 1px solid var(--danger);
            border-radius: var(--radius-sm);
            background: transparent;
            color: var(--danger);
            cursor: pointer;
            font-weight: 700;
            font-size: 12px;
            transition: all 0.2s;
        }
        .btn-delete:hover { background: var(--danger); color: #fff; }

        .no-data {
            text-align: center;
            padding: 60px 20px;
            color: var(--text-muted);
        }
        .no-data .empty-icon { font-size: 48px; margin-bottom: 16px; opacity: 0.4; }
        .no-data p { font-size: 14px; }

        @media (max-width: 768px) {
            .stats-row { grid-template-columns: repeat(2, 1fr); }
            .top-bar { padding: 12px 16px; flex-wrap: wrap; gap: 10px; }
            .panel-card { padding: 16px; }
            th, td { padding: 10px 8px; font-size: 12px; }
            .actions-cell { flex-direction: column; }
        }
    </style>
</head>
<body>

<div class="top-bar">
    <h1><i class="fa-solid fa-users-gear"></i> <?= t('manage_accounts') ?></h1>
    <a href="dashboard.php" class="back-link"><i class="fa-solid fa-arrow-right"></i> <?= t('back_to_dashboard') ?></a>
</div>

<div class="container">

    <?php if (!empty($message)): ?>
        <div class="alert alert-success"><i class="fa-solid fa-circle-check"></i> <?= htmlspecialchars($message) ?></div>
    <?php endif; ?>

    <!-- الإحصائيات -->
    <div class="stats-row">
        <div class="stat-card">
            <div class="stat-label">👥 <?= t('total_accounts') ?></div>
            <div class="stat-number"><?= $total_accounts ?></div>
        </div>
        <div class="stat-card">
            <div class="stat-label">🔴 <?= t('total_admins') ?></div>
            <div class="stat-number"><?= $total_admins ?></div>
        </div>
        <div class="stat-card">
            <div class="stat-label">👨‍💼 <?= t('total_assistants') ?></div>
            <div class="stat-number"><?= $total_assistants ?></div>
        </div>
        <div class="stat-card">
            <div class="stat-label">👤 <?= t('total_clients') ?></div>
            <div class="stat-number"><?= $total_clients ?></div>
        </div>
    </div>

    <!-- جدول الحسابات -->
    <div class="panel-card">
        <div class="panel-title">
            <h2><i class="fa-solid fa-list"></i> <?= t('manage_accounts') ?></h2>
        </div>

        <?php if (count($accounts) > 0): ?>
            <table>
                <thead>
                    <tr>
                        <th>#</th>
                        <th><?= t('username') ?></th>
                        <th><?= t('full_name') ?></th>
                        <th><?= t('phone') ?></th>
                        <th><?= t('role') ?></th>
                        <th><?= t('balance') ?></th>
                        <th><?= t('created_at') ?></th>
                        <th><?= t('actions') ?></th>
                    </tr>
                </thead>
                <tbody>
                    <?php $counter = 1; foreach ($accounts as $account): ?>
                        <tr>
                            <td><?= $counter++ ?></td>
                            <td><strong><?= htmlspecialchars($account['username']) ?></strong></td>
                            <td><?= htmlspecialchars($account['full_name']) ?></td>
                            <td><?= htmlspecialchars($account['phone'] ?? '-') ?></td>
                            <td>
                                <?php
                                $role_key = $account['role'];
                                $role_classes = [
                                    'admin' => 'role-admin',
                                    'lawyer' => 'role-lawyer',
                                    'assistant' => 'role-assistant',
                                    'client' => 'role-client',
                                ];
                                $role_class = $role_classes[$role_key] ?? 'role-client';
                                $role_label = t($role_key);
                                ?>
                                <span class="role-badge <?= $role_class ?>"><?= $role_label ?></span>
                            </td>
                            <td><?= number_format($account['outstanding_balance'] ?? 0, 2) ?> <?= t('currency') ?></td>
                            <td><?= date('Y-m-d', strtotime($account['created_at'])) ?></td>
                            <td>
                                <div class="actions-cell">
                                    <form method="POST" style="display:inline;">
                                        <input type="hidden" name="account_id" value="<?= $account['id'] ?>">
                                        <input type="hidden" name="account_username" value="<?= $account['username'] ?>">
                                        <button type="submit" name="delete_account" class="btn-delete" onclick="return confirm('<?= t('confirm_delete') ?>')">
                                            <i class="fa-solid fa-trash-can"></i> <?= t('delete') ?>
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php else: ?>
            <div class="no-data">
                <div class="empty-icon"><i class="fa-solid fa-users-slash"></i></div>
                <p><?= t('no_accounts') ?></p>
            </div>
        <?php endif; ?>
    </div>
</div>

</body>
</html>
