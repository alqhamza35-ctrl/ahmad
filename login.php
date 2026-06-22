<?php
session_start();
require_once 'db.php';
require_once 'security.php';

if (isset($_SESSION['user_id'])) {
    header("Location: dashboard.php");
    exit;
}

$lang = 'ar';
$_SESSION['lang'] = 'ar';
$_SESSION['csrf_token'] = generateCSRFToken();

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    if (!empty($username) && !empty($password)) {
        if (detectBruteForceAttempt($username)) {
            $error = '🔒 تم حظر حسابك مؤقتاً بسبب محاولات دخول متكررة. حاول لاحقاً.';
            logActivity(0, 'login', "محاولة دخول مشبوهة للمستخدم: $username", 'warning');
        } else {
            $stmt = $pdo->prepare("SELECT * FROM users WHERE (username = ? OR phone = ?) AND is_active = TRUE");
            $stmt->execute([$username, $username]);
            $user = $stmt->fetch();

            if ($user && password_verify($password, $user['password'])) {
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['username'] = $user['username'];
                $_SESSION['phone'] = $user['phone'];
                $_SESSION['role'] = $user['role'];
                $_SESSION['full_name'] = $user['full_name'];

                createLoginSession($user['id']);

                if ($user['role'] === 'client') {
                    header("Location: client_portal.php");
                } else {
                    header("Location: dashboard.php");
                }
                exit;
            } else {
                logActivity(0, 'login', "محاولة دخول فاشلة للمستخدم: $username", 'failed');
                $error = 'رقم الهاتف أو اسم المستخدم أو كلمة المرور غير صحيحة.';
            }
        }
    } else {
        $error = 'برجاء إدخال اسم المستخدم وكلمة المرور.';
    }
}
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>تسجيل الدخول - مكتب أحمد حجازي</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root {
            --bg-master: #09090b;
            --bg-surface: #1a1a1a;
            --bg-card: #27272a;
            --text-primary: #f4f4f5;
            --text-secondary: #a1a1aa;
            --border-color: #3f3f46;
            --gold: #c5a85c;
            --gold-hover: #b3964f;
            --emerald-dark: #064e3b;
        }
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body {
            background-color: var(--bg-master);
            background-image: radial-gradient(circle at center, var(--emerald-dark) 0%, var(--bg-master) 100%);
            display: flex;
            justify-content: center;
            align-items: center;
            min-height: 100vh;
            padding: 20px;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            color: var(--text-primary);
        }
        .login-container {
            background-color: var(--bg-surface);
            border: 2px solid var(--gold);
            border-radius: 20px;
            padding: 40px;
            width: 100%;
            max-width: 420px;
            box-shadow: 0 20px 50px rgba(0, 0, 0, 0.5);
            backdrop-filter: blur(10px);
        }
        .logo-area { text-align: center; margin-bottom: 30px; }
        .logo-icon {
            background-color: var(--emerald-dark);
            color: var(--gold);
            width: 70px; height: 70px;
            border-radius: 16px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 32px;
            margin: 0 auto 15px;
            border: 1px solid var(--gold);
            box-shadow: 0 0 20px rgba(197, 168, 92, 0.2);
        }
        .logo-title {
            font-size: 24px;
            font-weight: 800;
            color: var(--gold);
            margin: 0;
            text-shadow: 0 0 10px rgba(197, 168, 92, 0.3);
        }
        .logo-subtitle { font-size: 13px; color: var(--text-secondary); margin-top: 6px; margin-bottom: 0; }
        .form-group { margin-bottom: 20px; }
        .form-group label { display: block; font-size: 13px; font-weight: 700; color: var(--text-secondary); margin-bottom: 8px; }
        .input-wrapper { position: relative; }
        .input-wrapper i { position: absolute; right: 16px; top: 50%; transform: translateY(-50%); color: var(--gold); }
        .form-control {
            width: 100%; padding: 14px 45px 14px 16px;
            background-color: var(--bg-card);
            border: 1px solid var(--border-color);
            border-radius: 10px;
            outline: none; font-size: 14px;
            color: var(--text-primary); font-weight: 600;
            transition: all 0.2s ease;
        }
        .form-control:focus { border-color: var(--gold); box-shadow: 0 0 0 3px rgba(197, 168, 92, 0.15); }
        .btn-login {
            background-color: var(--gold); color: #000000;
            border: none; padding: 14px; width: 100%;
            border-radius: 10px; font-size: 15px; font-weight: 700;
            cursor: pointer; display: flex; align-items: center;
            justify-content: center; gap: 8px;
            transition: all 0.3s ease; margin-top: 10px;
        }
        .btn-login:hover { background-color: var(--gold-hover); transform: translateY(-2px); }
        .error-box {
            background-color: rgba(239, 68, 68, 0.1);
            border-right: 4px solid #ef4444;
            color: #fca5a5;
            padding: 12px 16px;
            border-radius: 10px;
            margin-bottom: 20px;
            font-size: 13px;
            font-weight: 600;
        }
        .contact-footer {
            margin-top: 35px;
            padding-top: 25px;
            border-top: 1px solid var(--border-color);
            text-align: center;
        }
        .contact-text {
            font-size: 13px;
            color: var(--text-secondary);
            font-weight: 600;
            margin: 0 0 12px 0;
        }
        .contact-link {
            display: inline-flex;
            align-items: center;
            gap: 10px;
            font-size: 18px;
            font-weight: 900;
            color: var(--gold);
            text-decoration: none;
            background-color: rgba(197, 168, 92, 0.08);
            padding: 12px 24px;
            border-radius: 50px;
            border: 2px solid var(--gold);
            box-shadow: 0 0 15px rgba(197, 168, 92, 0.1);
            transition: all 0.3s ease;
            letter-spacing: 1px;
        }
        .contact-link:hover {
            background-color: var(--gold);
            color: #000000;
            box-shadow: 0 0 25px rgba(197, 168, 92, 0.3);
            transform: scale(1.03);
        }
        .contact-link i { font-size: 16px; }
    </style>
</head>
<body>

<div class="login-container">

    <div class="logo-area">
        <div class="logo-icon">
            <i class="fa-solid fa-scale-balanced"></i>
        </div>
        <h1 class="logo-title">مكتب أحمد حجازي</h1>
        <p class="logo-subtitle">نظام الإدارة القانونية الموحد</p>
    </div>

    <?php if ($error): ?>
    <div class="error-box"><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>

    <form action="login.php" method="POST">

        <div class="form-group">
            <label for="username">👤 اسم المستخدم</label>
            <div class="input-wrapper">
                <i class="fa-solid fa-user"></i>
                <input type="text" id="username" name="username" class="form-control" placeholder="أدخل اسم المستخدم" required autocomplete="off">
            </div>
        </div>

        <div class="form-group">
            <label for="password">🔑 كلمة المرور</label>
            <div class="input-wrapper">
                <i class="fa-solid fa-lock"></i>
                <input type="password" id="password" name="password" class="form-control" placeholder="••••••••" required>
            </div>
        </div>

        <button type="submit" name="btn_login" class="btn-login">
            تسجيل الدخول <i class="fa-solid fa-arrow-left-to-bracket"></i>
        </button>

    </form>

    <div class="contact-footer">
        <p class="contact-text">للتواصل معنا مع صاحب المكتب:</p>
        <a href="tel:01011521135" class="contact-link">
            <i class="fa-solid fa-phone"></i> 01011521135
        </a>
    </div>

</div>

</body>
</html>
