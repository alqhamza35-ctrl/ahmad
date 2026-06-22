<?php
session_start();
require_once 'db.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: login.php");
    exit;
}

$current_name = $_SESSION['full_name'];
$current_role = $_SESSION['role'];
$current_user_id = $_SESSION['user_id'];
$lang = 'ar';

$total_cases = $pdo->query("SELECT COUNT(*) FROM client_data")->fetchColumn();
$total_clients = $pdo->query("SELECT COUNT(*) FROM users WHERE role = 'client'")->fetchColumn();
$total_tasks = $pdo->query("SELECT COUNT(*) FROM tasks")->fetchColumn();
$pending_tasks = $pdo->query("SELECT COUNT(*) FROM tasks WHERE status != 'completed' OR status IS NULL")->fetchColumn();
$total_docs = $pdo->query("SELECT COUNT(*) FROM documents")->fetchColumn();
$total_users = $pdo->query("SELECT COUNT(*) FROM users")->fetchColumn();
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>لوحة تحكم الإدارة - نظام حجازي القاضي</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@400;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <link rel="stylesheet" href="global.css">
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
                        <span class="role-badge">مدير النظام</span>
                    </div>
                </div>
            </div>
        </div>

        <div class="page-header">
            <h1>لوحة تحكم المدير العام</h1>
            <p>إدارة كافة صلاحيات النظام ومتابعة سير العمل</p>
        </div>

        <div class="stats-row">
            <div class="card-stat featured">
                <div class="stat-icon"><i class="fa-solid fa-scale-balanced"></i></div>
                <span class="stat-label">إجمالي القضايا</span>
                <span class="stat-number"><?= $total_cases ?></span>
                <span class="stat-footer">▲ جميع القضايا المسجلة</span>
            </div>
            <div class="card-stat">
                <div class="stat-icon"><i class="fa-solid fa-users"></i></div>
                <span class="stat-label">الموكلون</span>
                <span class="stat-number"><?= $total_clients ?></span>
                <span class="stat-footer">👤 إجمالي الموكلين</span>
            </div>
            <div class="card-stat">
                <div class="stat-icon"><i class="fa-solid fa-list-check"></i></div>
                <span class="stat-label">المهام</span>
                <span class="stat-number"><?= $total_tasks ?></span>
                <span class="stat-footer">📋 إجمالي المهام</span>
            </div>
            <div class="card-stat">
                <div class="stat-icon"><i class="fa-solid fa-file-lines"></i></div>
                <span class="stat-label">المستندات</span>
                <span class="stat-number"><?= $total_docs ?></span>
                <span class="stat-footer">📄 المستندات المرفوعة</span>
            </div>
        </div>

        <div class="dashboard-grid">
            <div class="card">
                <div class="card-title"><h3>المهام المعلقة</h3></div>
                <div style="font-size:48px;font-weight:900;color:var(--gold);"><?= $pending_tasks ?></div>
                <p style="color:var(--text-muted);font-size:13px;">من أصل <?= $total_tasks ?> مهمة</p>
            </div>
            <div class="card">
                <div class="card-title"><h3>مستخدمي النظام</h3></div>
                <div style="font-size:48px;font-weight:900;color:var(--gold);"><?= $total_users ?></div>
                <p style="color:var(--text-muted);font-size:13px;">إجمالي الحسابات النشطة</p>
            </div>
        </div>
    </main>
</div>
</body>
</html>
