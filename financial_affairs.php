<?php
session_start();
require_once 'db.php';
require_once 'security.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

$current_role = $_SESSION['role'];
$current_name = $_SESSION['full_name'];
$current_user_id = $_SESSION['user_id'];
$lang = 'ar';
$_SESSION['lang'] = 'ar';

// حظر تام على المساعدين - الشؤون المالية حصرية للأدمن والمحامي والموكل
if ($current_role === 'assistant') {
    die('<div style="text-align:center;padding:80px 20px;background:#09090b;color:#f4f4f5;font-family:sans-serif;"><h1 style="color:#ef4444;">🔒 وصول ممنوع</h1><p>هذه الصفحة مخصصة للشؤون المالية ولا يسمح للمساعدين بالاطلاع عليها.</p><a href="dashboard.php" style="display:inline-block;margin-top:20px;padding:10px 24px;background:#d4af37;color:#000;text-decoration:none;border-radius:8px;">← العودة للوحة التحكم</a></div>');
}

// الترجمات الكاملة
$translations = [
    'ar' => [
        'financial_affairs' => '💳 الشؤون المالية',
        'account_statement' => 'كشف الحساب الشامل',
        'outstanding_balance' => 'الرصيد المستحق',
        'total_fees' => 'إجمالي الأتعاب',
        'paid_amount' => 'المبلغ المدفوع',
        'pending_amount' => 'المبلغ المتأخر',
        'no_reasons' => 'لا توجد رسوم مسجلة حالياً',
        'reason_title' => 'سبب الرسم',
        'reason_description' => 'التفاصيل',
        'amount' => 'المبلغ',
        'status' => 'الحالة',
        'due_date' => 'موعد الاستحقاق',
        'created_by' => 'المحامي',
        'created_date' => 'تاريخ الإضافة',
        'back_to_dashboard' => '← العودة للوحة التحكم',
        'status_pending' => '⏳ قيد الانتظار',
        'status_paid' => '✅ مدفوع',
        'status_overdue' => '⚠️ متأخر',
        'total_items' => 'العدد الكلي',
        'currency' => 'ج.م',
        'no_data' => 'لا توجد بيانات متاحة',
    ],
    'en' => [
        'financial_affairs' => '💳 Financial Affairs',
        'account_statement' => 'Account Statement',
        'outstanding_balance' => 'Outstanding Balance',
        'total_fees' => 'Total Fees',
        'paid_amount' => 'Paid Amount',
        'pending_amount' => 'Pending Amount',
        'no_reasons' => 'No fees recorded',
        'reason_title' => 'Reason',
        'reason_description' => 'Details',
        'amount' => 'Amount',
        'status' => 'Status',
        'due_date' => 'Due Date',
        'created_by' => 'Lawyer',
        'created_date' => 'Date Added',
        'back_to_dashboard' => '← Back to Dashboard',
        'status_pending' => '⏳ Pending',
        'status_paid' => '✅ Paid',
        'status_overdue' => '⚠️ Overdue',
        'total_items' => 'Total Items',
        'currency' => 'EGP',
        'no_data' => 'No data available',
    ]
];

function t($key) {
    global $lang, $translations;
    return $translations[$lang][$key] ?? $key;
}

// معالجة تحديث حالة الرسم إلى "مدفوع"
if (isset($_POST['pay_fee'])) {
    $fee_id = intval($_POST['fee_id'] ?? 0);
    
    if ($fee_id > 0) {
        try {
            // تحديث حالة الرسم
            $stmt = $pdo->prepare("UPDATE reasons SET status = 'paid' WHERE id = ?");
            $stmt->execute([$fee_id]);
            
            // جلب بيانات الرسم لتحديث الرصيد
            $stmt = $pdo->prepare("SELECT client_id, amount FROM reasons WHERE id = ?");
            $stmt->execute([$fee_id]);
            $fee = $stmt->fetch();
            
            if ($fee) {
                // تحديث الرصيد المستحق للموكل
                $pdo->prepare("UPDATE users SET outstanding_balance = outstanding_balance - ? WHERE id = ?")
                    ->execute([$fee['amount'], $fee['client_id']]);
            }
            
            // تسجيل النشاط
            logActivity($current_user_id, 'pay_fee', "تم تحديث حالة الرسم رقم $fee_id إلى مدفوع", 'success');
            
            header("Refresh: 1");
        } catch (Exception $e) {
            error_log("Pay fee error: " . $e->getMessage());
        }
    }
}

// جلب البيانات المالية
$stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
$stmt->execute([$current_user_id]);
$user_data = $stmt->fetch();

// جلب الأسباب (reasons) حسب دور المستخدم
$reasons = [];
$total_pending = 0;
$total_paid = 0;

if($current_role === 'client') {
    // الموكل يرى رسومه فقط
    $stmt = $pdo->prepare("SELECT r.*, u.full_name as lawyer_name 
                          FROM reasons r 
                          JOIN users u ON r.created_by = u.id 
                          WHERE r.client_id = ? 
                          ORDER BY r.created_at DESC");
    $stmt->execute([$current_user_id]);
    $reasons = $stmt->fetchAll();
    
    foreach($reasons as $reason) {
        if($reason['status'] === 'paid') {
            $total_paid += $reason['amount'];
        } else {
            $total_pending += $reason['amount'];
        }
    }
} else if($current_role === 'lawyer') {
    // المحامي يرى الرسوم التي أضافها فقط
    $stmt = $pdo->prepare("SELECT r.*, u.full_name as client_name 
                          FROM reasons r 
                          JOIN users u ON r.client_id = u.id 
                          WHERE r.created_by = ? 
                          ORDER BY r.created_at DESC");
    $stmt->execute([$current_user_id]);
    $reasons = $stmt->fetchAll();
    
    foreach($reasons as $reason) {
        if($reason['status'] === 'paid') {
            $total_paid += $reason['amount'];
        } else {
            $total_pending += $reason['amount'];
        }
    }
} else if($current_role === 'admin') {
    // Admin يرى جميع الرسوم
    $stmt = $pdo->prepare("SELECT r.*, u.full_name as client_name, l.full_name as lawyer_name 
                          FROM reasons r 
                          JOIN users u ON r.client_id = u.id 
                          JOIN users l ON r.created_by = l.id 
                          ORDER BY r.created_at DESC");
    $stmt->execute();
    $reasons = $stmt->fetchAll();
    
    foreach($reasons as $reason) {
        if($reason['status'] === 'paid') {
            $total_paid += $reason['amount'];
        } else {
            $total_pending += $reason['amount'];
        }
    }
}
?>
<!DOCTYPE html>
<html lang="<?= $lang ?>" dir="<?= $lang === 'ar' ? 'rtl' : 'ltr' ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= t('financial_affairs') ?> - مكتب أحمد حجازي</title>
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

        html, body {
            width: 100%;
            height: 100%;
        }

        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: var(--bg-master);
            color: var(--text-primary);
            direction: <?= $lang === 'ar' ? 'rtl' : 'ltr' ?>;
            overflow-x: hidden;
        }

        header {
            background: linear-gradient(180deg, var(--bg-surface) 0%, #0a0a0a 100%);
            padding: 40px 20px;
            border-bottom: 3px solid var(--gold);
            text-align: center;
            position: relative;
        }

        .header-content {
            max-width: 1200px;
            margin: 0 auto;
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
            cursor: pointer;
            margin-bottom: 20px;
        }

        .back-btn:hover {
            background: var(--gold);
            color: #000;
            transform: translateX(<?= $lang === 'ar' ? '5px' : '-5px' ?>);
            box-shadow: 0 0 20px rgba(212, 175, 55, 0.5);
        }

        .container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 40px 20px;
        }

        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 20px;
            margin-bottom: 40px;
        }

        .stat-card {
            background: linear-gradient(135deg, rgba(212, 175, 55, 0.1), rgba(212, 175, 55, 0.05));
            border: 2px solid var(--gold);
            border-radius: 12px;
            padding: 30px;
            text-align: center;
            transition: all 0.3s ease;
        }

        .stat-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 30px rgba(212, 175, 55, 0.2);
        }

        .stat-label {
            color: var(--text-secondary);
            font-size: 14px;
            margin-bottom: 12px;
            text-transform: uppercase;
            letter-spacing: 1px;
        }

        .stat-value {
            color: var(--gold);
            font-size: 28px;
            font-weight: 900;
            margin-bottom: 5px;
        }

        .stat-currency {
            color: var(--text-secondary);
            font-size: 12px;
        }

        .reasons-section {
            background: var(--bg-surface);
            border: 1px solid var(--border-color);
            border-radius: 12px;
            padding: 30px;
            margin-bottom: 30px;
        }

        .section-title {
            color: var(--gold);
            font-size: 22px;
            margin-bottom: 25px;
            padding-bottom: 15px;
            border-bottom: 2px solid var(--border-color);
        }

        .table-wrapper {
            overflow-x: auto;
        }

        table {
            width: 100%;
            border-collapse: collapse;
        }

        th {
            background: var(--bg-card);
            color: var(--gold);
            padding: 15px;
            text-align: <?= $lang === 'ar' ? 'right' : 'left' ?>;
            font-weight: 700;
            border-bottom: 2px solid var(--border-color);
            font-size: 13px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        td {
            padding: 15px;
            border-bottom: 1px solid var(--border-color);
            color: var(--text-primary);
            text-align: <?= $lang === 'ar' ? 'right' : 'left' ?>;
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
            text-align: center;
        }

        .status-pending {
            background: rgba(249, 115, 22, 0.15);
            color: var(--warning);
            border: 1px solid var(--warning);
        }

        .status-paid {
            background: rgba(16, 185, 129, 0.15);
            color: var(--success);
            border: 1px solid var(--success);
        }

        .status-overdue {
            background: rgba(239, 68, 68, 0.15);
            color: var(--danger);
            border: 1px solid var(--danger);
        }

        .no-data {
            text-align: center;
            padding: 60px 20px;
            color: var(--text-secondary);
        }

        .no-data-icon {
            font-size: 48px;
            margin-bottom: 20px;
        }

        .no-data-text {
            font-size: 16px;
            margin-bottom: 10px;
        }

        .amount-highlight {
            color: var(--gold);
            font-weight: 700;
        }

        .reason-description-cell {
            max-width: 300px;
            word-break: break-word;
            color: var(--text-secondary);
            font-size: 13px;
        }

        .total-row {
            background: rgba(212, 175, 55, 0.08);
            font-weight: 700;
            color: var(--gold);
        }

        .total-row td {
            border-top: 2px solid var(--gold);
            border-bottom: 2px solid var(--gold);
            padding: 18px 15px;
        }

        @media (max-width: 768px) {
            header h1 {
                font-size: 24px;
            }

            .stats-grid {
                grid-template-columns: 1fr;
            }

            .table-wrapper {
                font-size: 12px;
            }

            th, td {
                padding: 10px;
            }

            .stat-value {
                font-size: 24px;
            }

            .container {
                padding: 20px 10px;
            }
        }
    </style>
</head>
<body>

<header>
    <div class="header-content">
        <h1><?= t('financial_affairs') ?></h1>
        <p><?= t('account_statement') ?></p>
    </div>
</header>

<div class="container">
    <a href="<?= $current_role === 'client' ? 'client_portal.php' : 'dashboard.php' ?>" class="back-btn">
        <?= t('back_to_dashboard') ?>
    </a>

    <?php if($current_role === 'client'): ?>
        <!-- إحصائيات الحساب -->
        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-label">💰 <?= t('outstanding_balance') ?></div>
                <div class="stat-value"><?= number_format($user_data['outstanding_balance'] ?? 0, 2) ?></div>
                <div class="stat-currency"><?= t('currency') ?></div>
            </div>

            <div class="stat-card">
                <div class="stat-label">📊 <?= t('total_fees') ?></div>
                <div class="stat-value"><?= number_format($total_pending + $total_paid, 2) ?></div>
                <div class="stat-currency"><?= t('currency') ?></div>
            </div>

            <div class="stat-card">
                <div class="stat-label">✅ <?= t('paid_amount') ?></div>
                <div class="stat-value"><?= number_format($total_paid, 2) ?></div>
                <div class="stat-currency"><?= t('currency') ?></div>
            </div>

            <div class="stat-card">
                <div class="stat-label">⏳ <?= t('pending_amount') ?></div>
                <div class="stat-value"><?= number_format($total_pending, 2) ?></div>
                <div class="stat-currency"><?= t('currency') ?></div>
            </div>
        </div>

        <!-- جدول الرسوم والأسباب - للموكل -->
        <div class="reasons-section">
            <h2 class="section-title">📋 <?= t('reason_title') ?></h2>

            <?php if(count($reasons) > 0): ?>
                <div class="table-wrapper">
                    <table>
                        <thead>
                            <tr>
                                <th>#</th>
                                <th><?= t('reason_title') ?></th>
                                <th><?= t('reason_description') ?></th>
                                <th><?= t('created_by') ?></th>
                                <th><?= t('amount') ?></th>
                                <th><?= t('status') ?></th>
                                <th><?= t('due_date') ?></th>
                                <th><?= t('created_date') ?></th>
                                <th><?= $lang === 'ar' ? 'تصرفات' : 'Actions' ?></th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php $counter = 1; foreach($reasons as $reason): ?>
                                <tr>
                                    <td><?= $counter++ ?></td>
                                    <td><strong><?= htmlspecialchars($reason['reason_title']) ?></strong></td>
                                    <td class="reason-description-cell"><?= htmlspecialchars(substr($reason['reason_description'], 0, 100)) ?><?= strlen($reason['reason_description']) > 100 ? '...' : '' ?></td>
                                    <td><?= htmlspecialchars($reason['lawyer_name']) ?></td>
                                    <td class="amount-highlight"><?= number_format($reason['amount'], 2) ?> <?= t('currency') ?></td>
                                    <td>
                                        <span class="status-badge status-<?= $reason['status'] ?>">
                                            <?= $reason['status'] === 'pending' ? t('status_pending') : ($reason['status'] === 'paid' ? t('status_paid') : t('status_overdue')) ?>
                                        </span>
                                    </td>
                                    <td><?= $reason['due_date'] ? date('Y-m-d', strtotime($reason['due_date'])) : '-' ?></td>
                                    <td><?= date('Y-m-d', strtotime($reason['created_at'])) ?></td>
                                    <td>
                                        <?php if ($reason['status'] !== 'paid'): ?>
                                            <form method="POST" style="display: inline;">
                                                <input type="hidden" name="fee_id" value="<?= $reason['id'] ?>">
                                                <button type="submit" name="pay_fee" class="action-btn pay-btn" style="padding: 6px 12px; font-size: 12px; background: var(--success); color: white; border: none; border-radius: 4px; cursor: pointer; transition: all 0.3s ease;">💳 دفع</button>
                                            </form>
                                        <?php else: ?>
                                            <span style="color: var(--success);">✅ مدفوع</span>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                            <tr class="total-row">
                                <td colspan="4"><?= t('total_items') ?></td>
                                <td><?= number_format($total_pending + $total_paid, 2) ?> <?= t('currency') ?></td>
                                <td colspan="3"></td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            <?php else: ?>
                <div class="no-data">
                    <div class="no-data-icon">📄</div>
                    <div class="no-data-text"><?= t('no_reasons') ?></div>
                </div>
            <?php endif; ?>
        </div>

    <?php elseif($current_role === 'lawyer'): ?>
        <!-- إحصائيات الرسوم للمحامي -->
        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-label">📊 <?= t('total_fees') ?></div>
                <div class="stat-value"><?= number_format($total_pending + $total_paid, 2) ?></div>
                <div class="stat-currency"><?= t('currency') ?></div>
            </div>

            <div class="stat-card">
                <div class="stat-label">✅ <?= t('paid_amount') ?></div>
                <div class="stat-value"><?= number_format($total_paid, 2) ?></div>
                <div class="stat-currency"><?= t('currency') ?></div>
            </div>

            <div class="stat-card">
                <div class="stat-label">⏳ <?= t('pending_amount') ?></div>
                <div class="stat-value"><?= number_format($total_pending, 2) ?></div>
                <div class="stat-currency"><?= t('currency') ?></div>
            </div>
        </div>

        <!-- جدول الرسوم التي أضافها المحامي -->
        <div class="reasons-section">
            <h2 class="section-title">📋 <?= $lang === 'ar' ? 'الرسوم التي أضفتها' : 'Fees You Added' ?></h2>

            <?php if(count($reasons) > 0): ?>
                <div class="table-wrapper">
                    <table>
                        <thead>
                            <tr>
                                <th>#</th>
                                <th><?= $lang === 'ar' ? 'الموكل' : 'Client' ?></th>
                                <th><?= t('reason_title') ?></th>
                                <th><?= t('reason_description') ?></th>
                                <th><?= t('amount') ?></th>
                                <th><?= t('status') ?></th>
                                <th><?= t('due_date') ?></th>
                                <th><?= t('created_date') ?></th>
                                <th><?= $lang === 'ar' ? 'تصرفات' : 'Actions' ?></th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php $counter = 1; foreach($reasons as $reason): ?>
                                <tr>
                                    <td><?= $counter++ ?></td>
                                    <td><strong><?= htmlspecialchars($reason['client_name']) ?></strong></td>
                                    <td><strong><?= htmlspecialchars($reason['reason_title']) ?></strong></td>
                                    <td class="reason-description-cell"><?= htmlspecialchars(substr($reason['reason_description'], 0, 100)) ?><?= strlen($reason['reason_description']) > 100 ? '...' : '' ?></td>
                                    <td class="amount-highlight"><?= number_format($reason['amount'], 2) ?> <?= t('currency') ?></td>
                                    <td>
                                        <span class="status-badge status-<?= $reason['status'] ?>">
                                            <?= $reason['status'] === 'pending' ? t('status_pending') : ($reason['status'] === 'paid' ? t('status_paid') : t('status_overdue')) ?>
                                        </span>
                                    </td>
                                    <td><?= $reason['due_date'] ? date('Y-m-d', strtotime($reason['due_date'])) : '-' ?></td>
                                    <td><?= date('Y-m-d', strtotime($reason['created_at'])) ?></td>
                                    <td>
                                        <?php if ($reason['status'] !== 'paid'): ?>
                                            <form method="POST" style="display: inline;">
                                                <input type="hidden" name="fee_id" value="<?= $reason['id'] ?>">
                                                <button type="submit" name="pay_fee" class="action-btn pay-btn" style="padding: 6px 12px; font-size: 12px; background: var(--success); color: white; border: none; border-radius: 4px; cursor: pointer; transition: all 0.3s ease;">💳 دفع</button>
                                            </form>
                                        <?php else: ?>
                                            <span style="color: var(--success);">✅ مدفوع</span>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                            <tr class="total-row">
                                <td colspan="4"><?= $lang === 'ar' ? 'الإجمالي' : 'Total' ?></td>
                                <td><?= number_format($total_pending + $total_paid, 2) ?> <?= t('currency') ?></td>
                                <td colspan="3"></td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            <?php else: ?>
                <div class="no-data">
                    <div class="no-data-icon">📄</div>
                    <div class="no-data-text"><?= $lang === 'ar' ? 'لم تضف أي رسوم بعد' : 'No fees added yet' ?></div>
                </div>
            <?php endif; ?>
        </div>

    <?php elseif($current_role === 'admin'): ?>
        <!-- إحصائيات الرسوم للأدمن -->
        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-label">📊 <?= t('total_fees') ?></div>
                <div class="stat-value"><?= number_format($total_pending + $total_paid, 2) ?></div>
                <div class="stat-currency"><?= t('currency') ?></div>
            </div>

            <div class="stat-card">
                <div class="stat-label">✅ <?= t('paid_amount') ?></div>
                <div class="stat-value"><?= number_format($total_paid, 2) ?></div>
                <div class="stat-currency"><?= t('currency') ?></div>
            </div>

            <div class="stat-card">
                <div class="stat-label">⏳ <?= t('pending_amount') ?></div>
                <div class="stat-value"><?= number_format($total_pending, 2) ?></div>
                <div class="stat-currency"><?= t('currency') ?></div>
            </div>
        </div>

        <!-- جدول جميع الرسوم - للأدمن -->
        <div class="reasons-section">
            <h2 class="section-title">📋 <?= $lang === 'ar' ? 'جميع الرسوم في النظام' : 'All Fees in System' ?></h2>

            <?php if(count($reasons) > 0): ?>
                <div class="table-wrapper">
                    <table>
                        <thead>
                            <tr>
                                <th>#</th>
                                <th><?= $lang === 'ar' ? 'الموكل' : 'Client' ?></th>
                                <th><?= $lang === 'ar' ? 'المحامي' : 'Lawyer' ?></th>
                                <th><?= t('reason_title') ?></th>
                                <th><?= t('reason_description') ?></th>
                                <th><?= t('amount') ?></th>
                                <th><?= t('status') ?></th>
                                <th><?= t('due_date') ?></th>
                                <th><?= t('created_date') ?></th>
                                <th><?= $lang === 'ar' ? 'تصرفات' : 'Actions' ?></th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php $counter = 1; foreach($reasons as $reason): ?>
                                <tr>
                                    <td><?= $counter++ ?></td>
                                    <td><strong><?= htmlspecialchars($reason['client_name']) ?></strong></td>
                                    <td><?= htmlspecialchars($reason['lawyer_name']) ?></td>
                                    <td><strong><?= htmlspecialchars($reason['reason_title']) ?></strong></td>
                                    <td class="reason-description-cell"><?= htmlspecialchars(substr($reason['reason_description'], 0, 100)) ?><?= strlen($reason['reason_description']) > 100 ? '...' : '' ?></td>
                                    <td class="amount-highlight"><?= number_format($reason['amount'], 2) ?> <?= t('currency') ?></td>
                                    <td>
                                        <span class="status-badge status-<?= $reason['status'] ?>">
                                            <?= $reason['status'] === 'pending' ? t('status_pending') : ($reason['status'] === 'paid' ? t('status_paid') : t('status_overdue')) ?>
                                        </span>
                                    </td>
                                    <td><?= $reason['due_date'] ? date('Y-m-d', strtotime($reason['due_date'])) : '-' ?></td>
                                    <td><?= date('Y-m-d', strtotime($reason['created_at'])) ?></td>
                                    <td>
                                        <?php if ($reason['status'] !== 'paid'): ?>
                                            <form method="POST" style="display: inline;">
                                                <input type="hidden" name="fee_id" value="<?= $reason['id'] ?>">
                                                <button type="submit" name="pay_fee" class="action-btn pay-btn" style="padding: 6px 12px; font-size: 12px; background: var(--success); color: white; border: none; border-radius: 4px; cursor: pointer; transition: all 0.3s ease;">💳 دفع</button>
                                            </form>
                                        <?php else: ?>
                                            <span style="color: var(--success);">✅ مدفوع</span>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                            <tr class="total-row">
                                <td colspan="5"><?= $lang === 'ar' ? 'الإجمالي' : 'Total' ?></td>
                                <td><?= number_format($total_pending + $total_paid, 2) ?> <?= t('currency') ?></td>
                                <td colspan="3"></td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            <?php else: ?>
                <div class="no-data">
                    <div class="no-data-icon">📄</div>
                    <div class="no-data-text"><?= t('no_reasons') ?></div>
                </div>
            <?php endif; ?>
        </div>

    <?php endif; ?>

</div>

</body>
</html>
