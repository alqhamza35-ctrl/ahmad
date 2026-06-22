<?php
session_start();
require_once 'db.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

$current_role = $_SESSION['role'];
$current_name = $_SESSION['full_name'];
$lang = isset($_GET['lang']) ? $_GET['lang'] : (isset($_SESSION['lang']) ? $_SESSION['lang'] : 'ar');
$_SESSION['lang'] = $lang;
?>
<!DOCTYPE html>
<html lang="<?= $lang ?>" dir="<?= $lang === 'ar' ? 'rtl' : 'ltr' ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>الموكلين والناقلين - مكتب أحمد حجازي</title>
    <style>
        :root {
            --bg-master: #09090b;
            --bg-surface: #141419;
            --text-primary: #f4f4f5;
            --text-secondary: #a1a1aa;
            --border-color: #27272a;
            --gold: #d4af37;
        }
        * { margin: 0; padding: 0; }
        body { 
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: var(--bg-master);
            color: var(--text-primary);
            direction: <?= $lang === 'ar' ? 'rtl' : 'ltr' ?>;
        }
        .container {
            padding: 40px;
            max-width: 1200px;
            margin: 0 auto;
        }
        h1 {
            color: var(--gold);
            margin-bottom: 30px;
            text-align: center;
        }
        .back-link {
            display: inline-block;
            padding: 10px 20px;
            background: var(--bg-surface);
            color: var(--gold);
            text-decoration: none;
            border-radius: 8px;
            margin-bottom: 20px;
            border: 1px solid var(--gold);
            transition: all 0.3s ease;
        }
        .back-link:hover {
            background: var(--gold);
            color: #000;
        }
    </style>
</head>
<body>
    <div class="container">
        <a href="dashboard.php" class="back-link">← العودة للوحة التحكم</a>
        <h1>👥 الموكلين والناقلين</h1>
        <p style="text-align: center; color: var(--text-secondary);">
            محتوى قسم الموكلين والناقلين قيد الإعداد...
        </p>
    </div>
</body>
</html>
