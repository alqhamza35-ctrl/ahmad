<?php
session_start();
require_once 'db.php';
require_once 'security.php';

// التحقق من تسجيل الدخول
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

$lang = 'ar';
$_SESSION['lang'] = 'ar';

$message = '';
$error = '';
$current_user_id = $_SESSION['user_id'];

// معالجة تغيير كلمة المرور
if (isset($_POST['btn_change_password'])) {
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
            $user_stmt = $pdo->prepare("SELECT password, full_name FROM users WHERE id = ?");
            $user_stmt->execute([$current_user_id]);
            $user = $user_stmt->fetch();
            
            if (!$user) {
                $error = '❌ لم يتم العثور على المستخدم';
            } else {
                // التحقق من صحة كلمة المرور الحالية
                if (!password_verify($current_password, $user['password'])) {
                    $error = '❌ كلمة المرور الحالية غير صحيحة';
                    logActivity($current_user_id, 'change_password_failed', 'محاولة فاشلة لتغيير كلمة المرور', 'failed');
                } else {
                    // تشفير كلمة المرور الجديدة
                    $new_hashed_password = password_hash($new_password, PASSWORD_BCRYPT);
                    
                    // تحديث كلمة المرور
                    $update_stmt = $pdo->prepare("UPDATE users SET password = ? WHERE id = ?");
                    
                    if ($update_stmt->execute([$new_hashed_password, $current_user_id])) {
                        $message = '✅ تم تغيير كلمة المرور بنجاح!';
                        logActivity($current_user_id, 'change_password', 'تغيير كلمة المرور بنجاح', 'success');
                        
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
    $current_user_stmt = $pdo->prepare("SELECT id, full_name, username, role, phone FROM users WHERE id = ?");
    $current_user_stmt->execute([$current_user_id]);
    $current_user = $current_user_stmt->fetch();
} catch (Exception $e) {
    $current_user = null;
}
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>تغيير كلمة المرور - مكتب أحمد حجازي</title>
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
            padding: 20px;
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
            max-width: 600px;
            margin: 0 auto;
        }

        .user-info {
            background: var(--bg-card);
            padding: 20px;
            border-radius: 8px;
            margin-bottom: 20px;
            border: 1px solid var(--border-color);
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 20px;
        }

        .user-info-item {
            text-align: center;
        }

        .user-info-label {
            color: var(--text-secondary);
            font-size: 12px;
            text-transform: uppercase;
            margin-bottom: 8px;
        }

        .user-info-value {
            color: var(--gold);
            font-weight: bold;
            font-size: 16px;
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
            color: var(--warning);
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
            background: linear-gradient(135deg, var(--gold) 0%, #c99c1a 100%);
            color: #000;
        }

        .btn-submit:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 25px rgba(212, 175, 55, 0.3);
        }

        .btn-submit:disabled {
            opacity: 0.5;
            cursor: not-allowed;
            transform: none;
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

        .btn-back {
            background: var(--info);
            color: white;
            margin-bottom: 20px;
            width: 100%;
            display: block;
        }

        .btn-back:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(59, 130, 246, 0.3);
        }

        .security-tips {
            background: rgba(245, 158, 11, 0.1);
            border-left: 4px solid var(--warning);
            padding: 15px;
            border-radius: 6px;
            margin-top: 20px;
            font-size: 12px;
            color: var(--text-secondary);
        }

        .security-tips h4 {
            color: var(--warning);
            margin-bottom: 8px;
            font-size: 13px;
        }

        .security-tips ul {
            list-style: none;
            margin-left: 0;
        }

        .security-tips li {
            margin-bottom: 5px;
            padding-left: 20px;
            position: relative;
        }

        .security-tips li:before {
            content: "✓";
            position: absolute;
            left: 0;
            color: var(--success);
        }

        @media (max-width: 600px) {
            .button-group {
                grid-template-columns: 1fr;
            }

            header h1 {
                font-size: 24px;
            }

            .user-info {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <!-- الرأس -->
        <header>
            <h1>🔐 تغيير كلمة المرور</h1>
            <p>حدّث كلمة مرورك بانتظام لحماية حسابك</p>
        </header>

        <!-- بيانات المستخدم الحالي -->
        <?php if ($current_user): ?>
        <div class="user-info">
            <div class="user-info-item">
                <div class="user-info-label">👤 اسم المستخدم</div>
                <div class="user-info-value"><?php echo htmlspecialchars($current_user['username']); ?></div>
            </div>
            <div class="user-info-item">
                <div class="user-info-label">👨 الاسم الكامل</div>
                <div class="user-info-value"><?php echo htmlspecialchars($current_user['full_name']); ?></div>
            </div>
            <div class="user-info-item">
                <div class="user-info-label">📞 الهاتف</div>
                <div class="user-info-value"><?php echo htmlspecialchars($current_user['phone']); ?></div>
            </div>
            <div class="user-info-item">
                <div class="user-info-label">🔑 الصلاحية</div>
                <div class="user-info-value">
                    <?php 
                    $role_names = ['admin' => 'مسؤول', 'lawyer' => 'محامي', 'client' => 'موكل'];
                    echo htmlspecialchars($role_names[$current_user['role']] ?? $current_user['role']);
                    ?>
                </div>
            </div>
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

        <!-- زر العودة -->
        <button class="btn-back" onclick="window.location.href='dashboard.php'">← العودة للوحة التحكم</button>

        <!-- نموذج تغيير كلمة المرور -->
        <div class="form-card">
            <h2>🔒 تعديل كلمة المرور</h2>
            
            <form method="POST" action="" id="changePasswordForm">
                <!-- كلمة المرور الحالية -->
                <div class="form-group">
                    <label for="current_password">كلمة المرور الحالية *</label>
                    <input type="password" id="current_password" name="current_password" required placeholder="أدخل كلمة مرورك الحالية">
                </div>

                <!-- كلمة المرور الجديدة -->
                <div class="form-group">
                    <label for="new_password">كلمة المرور الجديدة *</label>
                    <input type="password" id="new_password" name="new_password" required placeholder="أدخل كلمة مرور قوية وجديدة" minlength="4">
                    
                    <div class="password-requirements">
                        <div class="requirement">
                            <span class="requirement-icon">ℹ️</span>
                            متطلبات كلمة المرور:
                        </div>
                        <div class="requirement" id="minLengthReq">
                            <span class="requirement-icon">○</span>
                            الحد الأدنى 4 أحرف
                        </div>
                        <div class="requirement" id="differentReq">
                            <span class="requirement-icon">○</span>
                            يجب أن تكون مختلفة عن السابقة
                        </div>
                    </div>
                </div>

                <!-- تأكيد كلمة المرور الجديدة -->
                <div class="form-group">
                    <label for="confirm_password">تأكيد كلمة المرور الجديدة *</label>
                    <input type="password" id="confirm_password" name="confirm_password" required placeholder="أعد إدخال كلمة المرور الجديدة">
                </div>

                <!-- الأزرار -->
                <div class="button-group">
                    <button type="submit" name="btn_change_password" class="btn-submit" id="submitBtn">✅ تحديث كلمة المرور</button>
                    <button type="reset" class="btn-reset">🔄 إعادة تعيين</button>
                </div>
            </form>

            <!-- نصائح الأمان -->
            <div class="security-tips">
                <h4>💡 نصائح أمان مهمة:</h4>
                <ul>
                    <li>استخدم كلمة مرور قوية تحتوي على أحرف وأرقام ورموز</li>
                    <li>لا تشارك كلمة مرورك مع أي شخص</li>
                    <li>غيّر كلمة مرورك كل شهرين على الأقل</li>
                    <li>تأكد من تسجيل الخروج من جميع الأجهزة بعد الانتهاء</li>
                </ul>
            </div>
        </div>
    </div>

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
                differentReq.innerHTML = '<span class="requirement-icon">✓</span>يجب أن تكون مختلفة عن السابقة';
                differentReq.style.color = 'var(--success)';
            } else if (newPassword.value === currentPassword.value && currentPassword.value) {
                differentReq.innerHTML = '<span class="requirement-icon">✗</span>يجب أن تكون مختلفة عن السابقة';
                differentReq.style.color = 'var(--danger)';
                isValid = false;
            } else {
                differentReq.innerHTML = '<span class="requirement-icon">○</span>يجب أن تكون مختلفة عن السابقة';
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
    </script>
</body>
</html>
