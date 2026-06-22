<?php
session_start();
require_once 'db.php';
require_once 'security.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

if ($_SESSION['role'] !== 'admin') {
    http_response_code(403);
    die('🔒 عدم وجود صلاحيات كافية - هذه الصفحة مخصصة للمسؤول فقط');
}

$lang = 'ar';
$_SESSION['lang'] = 'ar';

$message = '';
$error = '';
$success = false;

$username = '';
$phone = '';
$password = '';
$confirm_password = '';
$full_name = '';
$role = 'client';

if (isset($_POST['btn_add_user'])) {
    $username = trim($_POST['username'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';
    $full_name = trim($_POST['full_name'] ?? '');
    $role = $_POST['role'] ?? 'client';

    if (empty($username) || empty($phone) || empty($password) || empty($full_name)) {
        $error = '❌ جميع الحقول مطلوبة';
    } elseif ($password !== $confirm_password) {
        $error = '❌ كلمات المرور غير متطابقة';
    } elseif (strlen($password) < 4) {
        $error = '❌ كلمة المرور قصيرة جداً (الحد الأدنى 4 أحرف)';
    } elseif (strlen($username) < 3) {
        $error = '❌ اسم المستخدم قصير جداً (الحد الأدنى 3 أحرف)';
    } elseif (!preg_match('/^[0-9]{10,11}$/', $phone)) {
        $error = '❌ رقم الهاتف غير صحيح (يجب أن يكون 10-11 أرقام)';
    } elseif (!in_array($role, ['assistant', 'client'])) {
        $error = '❌ صلاحية غير صحيحة';
    } else {
        try {
            $check_stmt = $pdo->prepare("SELECT id FROM users WHERE username = ? OR phone = ?");
            $check_stmt->execute([$username, $phone]);

            if ($check_stmt->rowCount() > 0) {
                $error = '❌ اسم المستخدم أو رقم الهاتف موجود بالفعل!';
            } else {
                $hashed_password = password_hash($password, PASSWORD_BCRYPT);

                $insert_stmt = $pdo->prepare("
                    INSERT INTO users (username, phone, password, role, full_name, is_active)
                    VALUES (?, ?, ?, ?, ?, TRUE)
                ");

                if ($insert_stmt->execute([$username, $phone, $hashed_password, $role, $full_name])) {
                    $new_user_id = $pdo->lastInsertId();

                    logActivity($_SESSION['user_id'], 'create_user', "تم إنشاء مستخدم جديد: {$full_name} ({$username})", 'success');

                    $message = '✅ تم إضافة المستخدم الجديد بنجاح!';
                    $success = true;

                    $username = '';
                    $phone = '';
                    $password = '';
                    $confirm_password = '';
                    $full_name = '';
                    $role = 'client';
                } else {
                    $error = '❌ حدث خطأ أثناء إضافة المستخدم';
                }
            }
        } catch (PDOException $e) {
            $error = '❌ خطأ في قاعدة البيانات: ' . $e->getMessage();
        }
    }
}

try {
    $total_users = $pdo->query("SELECT COUNT(*) FROM users")->fetchColumn();
    $total_assistants = $pdo->query("SELECT COUNT(*) FROM users WHERE role = 'assistant'")->fetchColumn();
    $total_clients = $pdo->query("SELECT COUNT(*) FROM users WHERE role = 'client'")->fetchColumn();
} catch (Exception $e) {
    $total_users = $total_assistants = $total_clients = 0;
}

$lang = $_SESSION['lang'] ?? 'ar';
$current_role = $_SESSION['role'] ?? '';
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>إضافة مستخدم جديد - مكتب أحمد حجازي</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@400;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="global.css">
    <style>
        :root {
            --green-primary: #064e3b;
            --green-hover: #065f46;
            --gold: #c5a85c;
            --bg-canvas: #09090b;
            --bg-card: #1a1a22;
            --text-primary: #f4f4f5;
            --text-secondary: #a1a1aa;
            --text-main: #f4f4f5;
            --text-muted: #a1a1aa;
            --border-color: #2a2a35;
            --radius-lg: 24px;
            --radius-md: 12px;
            --radius-sm: 8px;
            --success: #10b981;
            --danger: #ef4444;
            --info: #3b82f6;
            --shadow-sm: 0 1px 3px rgba(0,0,0,0.06);
            --shadow-md: 0 4px 12px rgba(0,0,0,0.08);
        }
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: var(--bg-canvas);
            color: var(--text-main);
            min-height: 100vh;
            padding: 0;
        }

        .top-bar {
            background: var(--bg-card);
            border: 1px solid var(--border-color);
            border-bottom: 3px solid var(--gold);
            border-radius: var(--radius-lg);
            padding: 16px 28px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-bottom: 28px;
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
            background: #141419;
            color: var(--gold);
            text-decoration: none;
            border-radius: var(--radius-md);
            font-weight: 700;
            font-size: 13px;
            border: 1px solid var(--border-color);
            transition: all 0.2s;
            cursor: pointer;
        }
        .back-link:hover { background: var(--gold); color: #09090b; }

        .container { max-width: 900px; margin: 0 auto; }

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
            grid-template-columns: repeat(3, 1fr);
            gap: 16px;
            margin-bottom: 28px;
        }
        .stat-card {
            background: var(--bg-card);
            border: 1px solid var(--border-color);
            border-bottom: 3px solid var(--gold);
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
            font-size: 28px;
            font-weight: 900;
            color: var(--green-primary);
        }

        .panel-card {
            background: var(--bg-card);
            border: 1px solid var(--border-color);
            border-radius: var(--radius-lg);
            padding: 28px;
            box-shadow: var(--shadow-sm);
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

        .form-grid-2 {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 20px;
        }
        .form-group { margin-bottom: 20px; }
        .form-group label {
            display: block;
            font-size: 13px;
            font-weight: 700;
            color: var(--text-secondary);
            margin-bottom: 8px;
        }
        .form-control {
            width: 100%;
            padding: 12px 16px;
            border: 1px solid var(--border-color);
            border-radius: var(--radius-md);
            outline: none;
            font-size: 13px;
            font-family: inherit;
            background: #141419;
            color: var(--text-primary);
            transition: border-color 0.2s;
        }
        .form-control:focus {
            border-color: var(--gold);
            box-shadow: 0 0 0 3px rgba(197, 168, 92, 0.15);
        }
        select.form-control {
            appearance: none;
            background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='12' height='12' viewBox='0 0 12 12'%3E%3Cpath fill='%2371717a' d='M6 8L1 3h10z'/%3E%3C/svg%3E");
            background-repeat: no-repeat;
            background-position: left 12px center;
            padding-left: 36px;
        }

        .role-info-box {
            background: var(--green-light);
            padding: 14px 16px;
            border-radius: var(--radius-sm);
            margin-top: 8px;
            font-size: 13px;
            color: var(--text-main);
            border: 1px solid var(--green-border);
        }

        .btn-group {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 15px;
            margin-top: 24px;
        }
        .btn-submit {
            background: var(--green-primary);
            color: #fff;
            border: none;
            padding: 12px 20px;
            border-radius: var(--radius-md);
            font-size: 14px;
            font-weight: 700;
            cursor: pointer;
            transition: background 0.2s;
        }
        .btn-submit:hover { background: var(--gold); color: #09090b; }
        .btn-reset {
            background: var(--bg-card);
            color: var(--text-muted);
            border: 1px solid var(--border-color);
            padding: 12px 20px;
            border-radius: var(--radius-md);
            font-size: 14px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.2s;
        }
        .btn-reset:hover { background: #f4f4f5; color: var(--text-main); }

        @media (max-width: 600px) {
            .stats-row { grid-template-columns: 1fr; }
            .form-grid-2 { grid-template-columns: 1fr; }
            .btn-group { grid-template-columns: 1fr; }
            .top-bar { flex-direction: column; gap: 12px; text-align: center; }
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
    <div class="top-bar">
        <h1><i class="fa-solid fa-user-plus"></i> إضافة مستخدم جديد</h1>
        <a href="manage_accounts.php" class="back-link">
            <i class="fa-solid fa-arrow-right"></i> العودة لإدارة الحسابات
        </a>
    </div>

    <div class="container">
        <!-- الإحصائيات -->
        <div class="stats-row">
            <div class="stat-card">
                <div class="stat-label"><i class="fa-solid fa-users"></i> إجمالي المستخدمين</div>
                <div class="stat-number"><?php echo $total_users; ?></div>
            </div>
            <div class="stat-card">
                <div class="stat-label"><i class="fa-solid fa-user-tie"></i> عدد المساعدين</div>
                <div class="stat-number"><?php echo $total_assistants; ?></div>
            </div>
            <div class="stat-card">
                <div class="stat-label"><i class="fa-solid fa-user"></i> عدد الموكلين</div>
                <div class="stat-number"><?php echo $total_clients; ?></div>
            </div>
        </div>

        <!-- الرسائل -->
        <?php if (!empty($message)): ?>
        <div class="alert alert-success"><i class="fa-solid fa-circle-check"></i> <?php echo $message; ?></div>
        <?php endif; ?>
        <?php if (!empty($error)): ?>
        <div class="alert alert-danger"><i class="fa-solid fa-circle-exclamation"></i> <?php echo $error; ?></div>
        <?php endif; ?>

        <!-- نموذج الإضافة -->
        <div class="panel-card">
            <div class="panel-title">
                <h2><i class="fa-solid fa-address-card"></i> بيانات المستخدم الجديد</h2>
            </div>

            <form method="POST" action="">
                <div class="form-grid-2">
                    <div class="form-group">
                        <label for="full_name">الاسم الكامل *</label>
                        <input type="text" id="full_name" name="full_name" class="form-control" value="<?php echo htmlspecialchars($full_name ?? ''); ?>" required placeholder="مثال: أحمد محمد علي">
                    </div>
                    <div class="form-group">
                        <label for="username">اسم المستخدم *</label>
                        <input type="text" id="username" name="username" class="form-control" value="<?php echo htmlspecialchars($username ?? ''); ?>" required placeholder="مثال: ahmed_assistant" minlength="3">
                    </div>
                    <div class="form-group">
                        <label for="phone">رقم الهاتف *</label>
                        <input type="tel" id="phone" name="phone" class="form-control" value="<?php echo htmlspecialchars($phone ?? ''); ?>" required placeholder="مثال: 01011521135" pattern="[0-9]{10,11}">
                    </div>
                    <div class="form-group">
                        <label for="role">نوع الحساب والصلاحية *</label>
                        <select id="role" name="role" class="form-control" onchange="updateRoleInfo()" required>
                            <option value="">-- اختر رتبة الحساب --</option>
                            <option value="assistant" <?php echo ($role === 'assistant' ? 'selected' : ''); ?>>👨‍💼 مساعد الإدارة والحسابات (صلاحيات التحكم المالي والإداري)</option>
                            <option value="client" <?php echo ($role === 'client' ? 'selected' : ''); ?>>👤 موكل (يتابع قضاياه ومستنداته فقط)</option>
                        </select>
                        <div class="role-info-box" id="roleInfo">اختر الصلاحية المناسبة للمستخدم</div>
                    </div>
                    <div class="form-group">
                        <label for="password">كلمة المرور *</label>
                        <input type="password" id="password" name="password" class="form-control" required placeholder="أدخل كلمة مرور قوية" minlength="4">
                    </div>
                    <div class="form-group">
                        <label for="confirm_password">تأكيد كلمة المرور *</label>
                        <input type="password" id="confirm_password" name="confirm_password" class="form-control" required placeholder="أعد إدخال كلمة المرور">
                    </div>
                </div>

                <div class="btn-group">
                    <button type="submit" name="btn_add_user" class="btn-submit"><i class="fa-solid fa-check"></i> إضافة المستخدم</button>
                    <button type="reset" class="btn-reset"><i class="fa-solid fa-rotate"></i> إعادة تعيين</button>
                </div>
            </form>
        </div>
    </div><!-- end container -->
</div><!-- end main-content-wrapper -->

    <script>
        function updateRoleInfo() {
            const role = document.getElementById('role').value;
            const roleInfo = document.getElementById('roleInfo');

            const roleDescriptions = {
                'assistant': '👨‍💼 مساعد الإدارة والحسابات: صلاحيات كاملة لإدارة الحسابات، الرسوم، القضايا والمستندات.',
                'client': '👤 موكل: صلاحيات محدودة - عرض القضايا والملفات الخاصة به فقط.'
            };

            roleInfo.textContent = roleDescriptions[role] || 'اختر الصلاحية المناسبة للمستخدم';
        }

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
        const passwordField = document.getElementById('password');
        const confirmField = document.getElementById('confirm_password');

        confirmField.addEventListener('input', function() {
            if (this.value !== passwordField.value) {
                this.setCustomValidity('كلمات المرور غير متطابقة');
            } else {
                this.setCustomValidity('');
            }
        });
    </script>
</body>
</html>
