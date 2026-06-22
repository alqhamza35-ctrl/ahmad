<?php
session_start();
require_once 'db.php';
require_once 'security.php';

// التحقق من تسجيل الدخول
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

// الصفحة متاحة لجميع المستخدمين المسجلين (admin, assistant, lawyer)

$lang = 'ar';
$_SESSION['lang'] = 'ar';

$message = '';
$error = '';
$current_user_id = $_SESSION['user_id'];
$current_role = $_SESSION['role'] ?? '';
$lang = $_SESSION['lang'] ?? 'ar';

// معالجة تحديث كلمة مرور Admin
if (isset($_POST['btn_update_admin_password'])) {
    $current_password = $_POST['current_password'] ?? '';
    $new_password = $_POST['new_password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';
    
    // التحقق من المدخلات
    if (empty($current_password)) {
        $error = '❌ يرجى إدخال كلمة المرور الحالية';
    } elseif (empty($new_password)) {
        $error = '❌ يرجى إدخال كلمة المرور الجديدة';
    } elseif ($new_password !== $confirm_password) {
        $error = '❌ كلمات المرور الجديدة غير متطابقة';
    } elseif (strlen($new_password) < 4) {
        $error = '❌ كلمة المرور قصيرة جداً (الحد الأدنى 4 أحرف)';
    } elseif ($current_password === $new_password) {
        $error = '❌ كلمة المرور الجديدة يجب أن تكون مختلفة عن الحالية';
    } else {
        try {
            // جلب كلمة المرور الحالية من قاعدة البيانات
            $user_stmt = $pdo->prepare("SELECT password, full_name, username FROM users WHERE id = ?");
            $user_stmt->execute([$current_user_id]);
            $user = $user_stmt->fetch();
            
            if (!$user) {
                $error = '❌ لم يتم العثور على حساب Admin في النظام';
            } else {
                // التحقق من صحة كلمة المرور الحالية
                if (!password_verify($current_password, $user['password'])) {
                    $error = '❌ كلمة المرور الحالية غير صحيحة';
                    logActivity($current_user_id, 'password_change_failed', 
                        'محاولة فاشلة لتغيير كلمة المرور', 'failed');
                } else {
                    // تشفير كلمة المرور الجديدة
                    $new_hashed_password = password_hash($new_password, PASSWORD_BCRYPT);
                    
                    // تحديث كلمة المرور
                    $update_stmt = $pdo->prepare("UPDATE users SET password = ? WHERE id = ?");
                    
                    if ($update_stmt->execute([$new_hashed_password, $current_user_id])) {
                        $message = '✅ تم تحديث كلمة المرور بنجاح!';
                        logActivity($current_user_id, 'password_changed', 
                            'تم تحديث كلمة المرور بنجاح', 'success');
                        
                        // إعادة تعيين الحقول
                        $current_password = '';
                        $new_password = '';
                        $confirm_password = '';
                    } else {
                        $error = '❌ حدث خطأ أثناء تحديث كلمة المرور';
                    }
                }
            }
        } catch (PDOException $e) {
            $error = '❌ خطأ في قاعدة البيانات: ' . $e->getMessage();
        }
    }
}

// جلب بيانات المستخدم الحالي
try {
    $user_stmt = $pdo->prepare("SELECT id, full_name, username, phone, role, created_at FROM users WHERE id = ?");
    $user_stmt->execute([$current_user_id]);
    $current_user_data = $user_stmt->fetch();
} catch (Exception $e) {
    $current_user_data = null;
}
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>تغيير كلمة المرور - مكتب أحمد حجازي</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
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
            padding: 0;
        }

        header {
            background: linear-gradient(180deg, var(--bg-surface) 0%, #0a0a0a 100%);
            padding: 40px 20px;
            border-bottom: 3px solid var(--gold);
            text-align: center;
            margin-bottom: 30px;
            border-radius: 10px;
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
            max-width: 700px;
            margin: 0 auto;
        }

        .admin-info {
            background: var(--bg-card);
            padding: 20px;
            border-radius: 8px;
            margin-bottom: 20px;
            border: 2px solid var(--gold);
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 20px;
        }

        .admin-info-item {
            text-align: center;
        }

        .admin-info-label {
            color: var(--gold);
            font-size: 12px;
            text-transform: uppercase;
            margin-bottom: 8px;
            font-weight: bold;
        }

        .admin-info-value {
            color: var(--text-primary);
            font-weight: 600;
            font-size: 15px;
            word-break: break-all;
        }

        .message {
            padding: 15px 20px;
            border-radius: 8px;
            margin-bottom: 20px;
            display: none;
        }

        .message.show {
            display: block;
        }

        .message.success {
            background: rgba(16, 185, 129, 0.1);
            color: var(--success);
            border-left: 4px solid var(--success);
        }

        .message.error {
            background: rgba(239, 68, 68, 0.1);
            color: var(--danger);
            border-left: 4px solid var(--danger);
        }

        .form-card {
            background: var(--bg-card);
            padding: 30px;
            border-radius: 10px;
            border: 1px solid var(--border-color);
        }

        .form-card h2 {
            color: var(--gold);
            margin-bottom: 25px;
            font-size: 20px;
            border-bottom: 2px solid var(--border-color);
            padding-bottom: 15px;
        }

        .form-group {
            margin-bottom: 20px;
        }

        label {
            display: block;
            margin-bottom: 8px;
            color: var(--text-secondary);
            font-weight: 500;
            font-size: 14px;
        }

        input {
            width: 100%;
            padding: 12px;
            background: var(--bg-surface);
            border: 1px solid var(--border-color);
            color: var(--text-primary);
            border-radius: 6px;
            font-family: inherit;
            transition: all 0.3s ease;
        }

        input:focus {
            outline: none;
            border-color: var(--gold);
            box-shadow: 0 0 10px rgba(212, 175, 55, 0.2);
        }

        .password-requirements {
            background: var(--bg-surface);
            padding: 15px;
            border-radius: 6px;
            margin-top: 8px;
            font-size: 12px;
            color: var(--text-secondary);
        }

        .requirement {
            display: flex;
            align-items: center;
            margin-bottom: 8px;
        }

        .requirement:last-child {
            margin-bottom: 0;
        }

        .requirement-icon {
            margin-right: 8px;
        }

        .button-group {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 15px;
            margin-top: 30px;
        }

        button {
            padding: 12px 20px;
            border: none;
            border-radius: 6px;
            cursor: pointer;
            font-weight: 600;
            transition: all 0.3s ease;
            font-size: 14px;
        }

        .btn-submit {
            background: linear-gradient(135deg, #c5a85c 0%, #b89840 100%);
            color: #000;
        }

        .btn-submit:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 25px rgba(197, 168, 92, 0.3);
        }

        .btn-reset {
            background: var(--bg-surface);
            color: var(--text-secondary);
            border: 1px solid var(--border-color);
        }

        .btn-reset:hover {
            background: var(--border-color);
            color: var(--text-primary);
        }

        .security-warning {
            background: rgba(197, 168, 92, 0.1);
            border-left: 4px solid #c5a85c;
            padding: 15px;
            border-radius: 6px;
            margin-top: 20px;
            font-size: 12px;
            color: var(--text-secondary);
        }

        .security-warning h4 {
            color: #c5a85c;
            margin-bottom: 8px;
            font-size: 13px;
        }

        .security-warning ul {
            list-style: none;
            margin-left: 0;
        }

        .security-warning li {
            margin-bottom: 5px;
            padding-left: 20px;
            position: relative;
        }

        .security-warning li:before {
            content: "⚠";
            position: absolute;
            left: 0;
            color: #c5a85c;
        }

        .admin-badge {
            display: inline-block;
            background: linear-gradient(135deg, #d4af37 0%, #c99c1a 100%);
            color: #000;
            padding: 8px 16px;
            border-radius: 20px;
            font-weight: bold;
            font-size: 12px;
            margin-bottom: 20px;
        }

        @media (max-width: 600px) {
            .button-group {
                grid-template-columns: 1fr;
            }

            header h1 {
                font-size: 24px;
            }

            .admin-info {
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
<?php include 'sidebar.php'; ?>
<div class="main-content-wrapper">
    <div class="container">
        <!-- الرأس -->
        <header>
            <h1>🔐 تغيير كلمة المرور</h1>
            <p>تحديث كلمة مرور حسابك بشكل آمن</p>
        </header>

        <!-- بيانات المستخدم الحالي -->
        <?php if ($current_user_data): ?>
        <div class="admin-info">
            <div class="admin-info-item">
                <div class="admin-info-label">👤 اسم المستخدم</div>
                <div class="admin-info-value"><?php echo htmlspecialchars($current_user_data['username']); ?></div>
            </div>
            <div class="admin-info-item">
                <div class="admin-info-label">👨 الاسم الكامل</div>
                <div class="admin-info-value"><?php echo htmlspecialchars($current_user_data['full_name']); ?></div>
            </div>
            <div class="admin-info-item">
                <div class="admin-info-label">📞 رقم الهاتف</div>
                <div class="admin-info-value"><?php echo htmlspecialchars($current_user_data['phone']); ?></div>
            </div>
            <div class="admin-info-item">
                <div class="admin-info-label">📅 تاريخ الإنشاء</div>
                <div class="admin-info-value"><?php echo date('Y-m-d', strtotime($current_user_data['created_at'])); ?></div>
            </div>
        </div>

        <div style="text-align: center; margin-bottom: 20px;">
            <span class="admin-badge">🔑 حساب <?php echo htmlspecialchars($current_user_data['role'] === 'admin' ? 'المسؤول الأساسي' : ($current_user_data['role'] === 'assistant' ? 'مساعد' : 'محامٍ')); ?></span>
        </div>
        <?php endif; ?>

        <!-- الرسائل -->
        <?php if (!empty($message)): ?>
        <div class="message success show">
            <?php echo $message; ?>
        </div>
        <?php endif; ?>

        <?php if (!empty($error)): ?>
        <div class="message error show">
            <?php echo $error; ?>
        </div>
        <?php endif; ?>

        <!-- نموذج تغيير كلمة المرور -->
        <div class="form-card">
            <h2>🔒 تحديث كلمة المرور</h2>
            
            <form method="POST" action="" id="changePasswordForm">
                <!-- كلمة المرور الحالية -->
                <div class="form-group">
                    <label for="current_password">كلمة المرور الحالية *</label>
                    <input type="password" id="current_password" name="current_password" required placeholder="أدخل كلمة مرورك الحالية" autocomplete="off">
                </div>

                <!-- كلمة المرور الجديدة -->
                <div class="form-group">
                    <label for="new_password">كلمة المرور الجديدة *</label>
                    <input type="password" id="new_password" name="new_password" required placeholder="أدخل كلمة مرور قوية وجديدة" minlength="4" autocomplete="off">
                    
                    <div class="password-requirements">
                        <div class="requirement">
                            <span class="requirement-icon">ℹ️</span>
                            <strong>متطلبات كلمة المرور:</strong>
                        </div>
                        <div class="requirement" id="minLengthReq">
                            <span class="requirement-icon">○</span>
                            الحد الأدنى 4 أحرف
                        </div>
                        <div class="requirement" id="differentReq">
                            <span class="requirement-icon">○</span>
                            يجب أن تكون مختلفة عن الحالية
                        </div>
                    </div>
                </div>

                <!-- تأكيد كلمة المرور الجديدة -->
                <div class="form-group">
                    <label for="confirm_password">تأكيد كلمة المرور الجديدة *</label>
                    <input type="password" id="confirm_password" name="confirm_password" required placeholder="أعد إدخال كلمة المرور الجديدة" autocomplete="off">
                </div>

                <!-- الأزرار -->
                <div class="button-group">
                    <button type="submit" name="btn_update_admin_password" class="btn-submit" id="submitBtn">✅ تحديث كلمة المرور</button>
                    <button type="reset" class="btn-reset">🔄 إعادة تعيين</button>
                </div>
            </form>

            <!-- تحذير الأمان -->
            <div class="security-warning">
                <h4>⚠️ تحذير أمان مهم:</h4>
                <ul>
                    <li>احرص على سلامة كلمة المرور الخاصة بحسابك</li>
                    <li>لا تشارك كلمة مرورك مع أي شخص تحت أي ظرف</li>
                    <li>استخدم كلمة مرور قوية تحتوي على أحرف وأرقام ورموز</li>
                    <li>سيتم تسجيل هذا التغيير في سجل الأنشطة</li>
                    <li>بعد التحديث، قد تحتاج لتسجيل الدخول مرة أخرى</li>
                </ul>
            </div>
        </div>
    </div>
</div><!-- end main-content-wrapper -->

    <script>
        const form = document.getElementById('changePasswordForm');
        const currentPassword = document.getElementById('current_password');
        const newPassword = document.getElementById('new_password');
        const confirmPassword = document.getElementById('confirm_password');
        const submitBtn = document.getElementById('submitBtn');
        const minLengthReq = document.getElementById('minLengthReq');
        const differentReq = document.getElementById('differentReq');

        // تحقق من متطلبات كلمة المرور
        newPassword.addEventListener('input', validatePassword);
        currentPassword.addEventListener('input', validatePassword);

        function validatePassword() {
            let isValid = true;

            // الحد الأدنى
            if (newPassword.value.length >= 4) {
                minLengthReq.innerHTML = '<span class="requirement-icon">✓</span>الحد الأدنى 4 أحرف';
                minLengthReq.style.color = 'var(--success)';
            } else {
                minLengthReq.innerHTML = '<span class="requirement-icon">○</span>الحد الأدنى 4 أحرف';
                minLengthReq.style.color = 'var(--text-secondary)';
                isValid = false;
            }

            // التحقق من الاختلاف
            if (newPassword.value && currentPassword.value && newPassword.value !== currentPassword.value) {
                differentReq.innerHTML = '<span class="requirement-icon">✓</span>يجب أن تكون مختلفة عن الحالية';
                differentReq.style.color = 'var(--success)';
            } else if (newPassword.value === currentPassword.value && currentPassword.value) {
                differentReq.innerHTML = '<span class="requirement-icon">✗</span>يجب أن تكون مختلفة عن الحالية';
                differentReq.style.color = 'var(--danger)';
                isValid = false;
            } else {
                differentReq.innerHTML = '<span class="requirement-icon">○</span>يجب أن تكون مختلفة عن الحالية';
                differentReq.style.color = 'var(--text-secondary)';
            }

            return isValid;
        }

        // تحقق من تطابق كلمات المرور
        confirmPassword.addEventListener('input', function() {
            if (this.value !== newPassword.value && this.value !== '') {
                this.style.borderColor = 'var(--danger)';
                submitBtn.disabled = true;
            } else {
                this.style.borderColor = '';
                submitBtn.disabled = false;
            }
        });

        // منع الإرسال إذا كانت البيانات غير صحيحة
        form.addEventListener('submit', function(e) {
            if (!validatePassword()) {
                e.preventDefault();
                alert('❌ يرجى التحقق من متطلبات كلمة المرور');
            } else if (newPassword.value !== confirmPassword.value) {
                e.preventDefault();
                alert('❌ كلمات المرور الجديدة غير متطابقة');
            }
        });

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
