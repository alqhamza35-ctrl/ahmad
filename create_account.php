<?php
session_start();
require_once 'db.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

if ($_SESSION['role'] !== 'admin') {
    header("Location: dashboard.php");
    exit;
}

$lang = isset($_GET['lang']) ? $_GET['lang'] : (isset($_SESSION['lang']) ? $_SESSION['lang'] : 'ar');
$_SESSION['lang'] = $lang;

$translations = [
    'ar' => [
        'create_account' => '➕ إنشاء حساب جديد',
        'create_new_account' => 'إضافة حساب جديد للنظام',
        'username' => 'اسم المستخدم / الرقم',
        'username_placeholder' => 'أدخل الرقم أو اسم المستخدم',
        'full_name' => 'الاسم الكامل',
        'full_name_placeholder' => 'أدخل الاسم الكامل',
        'phone' => 'رقم الهاتف',
        'phone_placeholder' => '01012345678',
        'password' => 'كلمة المرور الابتدائية',
        'password_placeholder' => 'اترك فارغاً للقيمة الافتراضية (123456)',
        'role' => 'الصلاحية',
        'role_client' => 'موكل (عميل)',
        'role_lawyer' => 'محامي / مساعد',
        'create_btn' => 'إنشاء الحساب',
        'back_to_dashboard' => '← العودة للوحة التحكم',
        'success' => '✅ تم إنشاء الحساب بنجاح!',
        'error_username_exists' => '❌ اسم المستخدم موجود بالفعل',
        'error_required_fields' => '❌ يرجى ملء جميع الحقول المطلوبة',
        'error_invalid_phone' => '❌ رقم الهاتف غير صحيح',
        'message' => 'الرسالة',
    ],
    'en' => [
        'create_account' => '➕ Create New Account',
        'create_new_account' => 'Add a new account to the system',
        'username' => 'Username / Number',
        'username_placeholder' => 'Enter username or number',
        'full_name' => 'Full Name',
        'full_name_placeholder' => 'Enter full name',
        'phone' => 'Phone Number',
        'phone_placeholder' => '01012345678',
        'password' => 'Initial Password',
        'password_placeholder' => 'Leave blank for default (123456)',
        'role' => 'Role',
        'role_client' => 'Client',
        'role_lawyer' => 'Lawyer / Assistant',
        'create_btn' => 'Create Account',
        'back_to_dashboard' => '← Back to Dashboard',
        'success' => '✅ Account created successfully!',
        'error_username_exists' => '❌ Username already exists',
        'error_required_fields' => '❌ Please fill all required fields',
        'error_invalid_phone' => '❌ Invalid phone number',
        'message' => 'Message',
    ]
];

function t($key) {
    global $lang, $translations;
    return $translations[$lang][$key] ?? $key;
}

$message = '';
$error = '';

if (isset($_POST['create_account'])) {
    $username = trim($_POST['username'] ?? '');
    $full_name = trim($_POST['full_name'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $role = $_POST['role'] ?? 'client';
    $password = trim($_POST['password'] ?? '');
    
    if (empty($username) || empty($full_name) || empty($phone)) {
        $error = t('error_required_fields');
    } else {
        // التحقق من عدم وجود username أو phone مكرر
        $stmt = $pdo->prepare("SELECT id FROM users WHERE username = ? OR phone = ?");
        $stmt->execute([$username, $phone]);
        if ($stmt->fetch()) {
            $error = t('error_username_exists');
        } else {
            // استخدام كلمة السر الافتراضية إذا لم تُدخل
            $default_password = !empty($password) ? $password : '123456';
            $hashed_password = password_hash($default_password, PASSWORD_BCRYPT);
            
            try {
                $stmt = $pdo->prepare("INSERT INTO users (username, password, role, full_name, phone, is_active) VALUES (?, ?, ?, ?, ?, TRUE)");
                $stmt->execute([$username, $hashed_password, $role, $full_name, $phone]);
                $message = t('success');
                // إعادة تعيين النموذج
                $_POST = [];
            } catch (Exception $e) {
                $error = '❌ ' . $e->getMessage();
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="<?= $lang ?>" dir="<?= $lang === 'ar' ? 'rtl' : 'ltr' ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= t('create_account') ?></title>
    <style>
        :root {
            --bg-master: #09090b;
            --bg-surface: #1a1a1a;
            --bg-card: #27272a;
            --text-primary: #f4f4f5;
            --text-secondary: #a1a1aa;
            --border-color: #3f3f46;
            --gold: #d4af37;
            --danger: #ef4444;
            --success: #10b981;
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
            direction: <?= $lang === 'ar' ? 'rtl' : 'ltr' ?>;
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
            max-width: 600px;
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
            margin-bottom: 30px;
        }

        .back-btn:hover {
            background: var(--gold);
            color: #000;
            transform: translateX(<?= $lang === 'ar' ? '5px' : '-5px' ?>);
        }

        .form-card {
            background: var(--bg-surface);
            border: 1px solid var(--border-color);
            border-radius: 12px;
            padding: 40px;
        }

        .alert {
            padding: 15px;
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

        .form-group {
            margin-bottom: 25px;
        }

        label {
            display: block;
            margin-bottom: 8px;
            color: var(--gold);
            font-weight: 700;
            font-size: 14px;
        }

        input, select {
            width: 100%;
            padding: 12px;
            background: var(--bg-card);
            border: 1px solid var(--border-color);
            border-radius: 8px;
            color: var(--text-primary);
            font-family: inherit;
            font-size: 14px;
            transition: all 0.3s ease;
        }

        input:focus, select:focus {
            outline: none;
            border-color: var(--gold);
            background: rgba(212, 175, 55, 0.1);
            box-shadow: 0 0 15px rgba(212, 175, 55, 0.3);
        }

        button {
            width: 100%;
            padding: 14px;
            background: linear-gradient(135deg, #b48a1d 0%, var(--gold) 100%);
            color: #000;
            border: none;
            border-radius: 8px;
            font-weight: 700;
            font-size: 15px;
            cursor: pointer;
            transition: all 0.3s ease;
            box-shadow: 0 4px 15px rgba(212, 175, 55, 0.2);
        }

        button:hover {
            background: linear-gradient(135deg, var(--gold) 0%, #f3e5ab 100%);
            transform: translateY(-2px);
            box-shadow: 0 8px 25px rgba(212, 175, 55, 0.4);
        }

        .form-row {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 20px;
        }

        .form-row .form-group {
            margin-bottom: 0;
        }

        @media (max-width: 600px) {
            .form-row {
                grid-template-columns: 1fr;
            }

            .form-card {
                padding: 25px;
            }

            header h1 {
                font-size: 24px;
            }
        }
    </style>
</head>
<body>

<header>
    <h1><?= t('create_account') ?></h1>
    <p><?= t('create_new_account') ?></p>
</header>

<div class="container">
    <a href="dashboard.php" class="back-btn"><?= t('back_to_dashboard') ?></a>

    <div class="form-card">
        <?php if ($message): ?>
            <div class="alert alert-success"><?= htmlspecialchars($message) ?></div>
        <?php endif; ?>

        <?php if ($error): ?>
            <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
        <?php endif; ?>

        <form method="POST">
            <div class="form-row">
                <div class="form-group">
                    <label><?= t('username') ?> *</label>
                    <input type="text" name="username" required placeholder="<?= t('username_placeholder') ?>" value="<?= htmlspecialchars($_POST['username'] ?? '') ?>">
                </div>

                <div class="form-group">
                    <label><?= t('role') ?> *</label>
                    <select name="role" required>
                        <option value="client" <?= ($_POST['role'] ?? 'client') === 'client' ? 'selected' : '' ?>>
                            <?= t('role_client') ?>
                        </option>
                        <option value="lawyer" <?= ($_POST['role'] ?? 'client') === 'lawyer' ? 'selected' : '' ?>>
                            <?= t('role_lawyer') ?>
                        </option>
                    </select>
                </div>
            </div>

            <div class="form-group">
                <label><?= t('full_name') ?> *</label>
                <input type="text" name="full_name" required placeholder="<?= t('full_name_placeholder') ?>" value="<?= htmlspecialchars($_POST['full_name'] ?? '') ?>">
            </div>

            <div class="form-group">
                <label><?= t('phone') ?> *</label>
                <input type="tel" name="phone" required placeholder="<?= t('phone_placeholder') ?>" value="<?= htmlspecialchars($_POST['phone'] ?? '') ?>">
            </div>

            <div class="form-group">
                <label><?= t('password') ?></label>
                <input type="password" name="password" placeholder="<?= t('password_placeholder') ?>">
            </div>

            <button type="submit" name="create_account"><?= t('create_btn') ?></button>
        </form>
    </div>
</div>

</body>
</html>
