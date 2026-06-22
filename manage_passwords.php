<?php
session_start();
require_once 'db.php';
require_once 'security.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

// فقط Admin يمكنه تغيير كلمات المرور
if ($_SESSION['role'] !== 'admin' || $_SESSION['username'] !== 'admin') {
    http_response_code(403);
    die('🔒 عدم وجود صلاحيات كافية');
}

$lang = 'ar';
$_SESSION['lang'] = 'ar';

$message = '';
$error = '';
$current_user_id = $_SESSION['user_id'];

// معالجة تغيير كلمة المرور
if (isset($_POST['change_password'])) {
    $target_user_id = intval($_POST['target_user_id'] ?? 0);
    $new_password = $_POST['new_password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';
    
    if (!$target_user_id) {
        $error = '❌ يرجى اختيار المستخدم';
    } elseif (empty($new_password)) {
        $error = '❌ يرجى إدخال كلمة المرور الجديدة';
    } elseif ($new_password !== $confirm_password) {
        $error = '❌ كلمات المرور غير متطابقة';
    } elseif (strlen($new_password) < 4) {
        $error = '❌ كلمة المرور قصيرة جداً (الحد الأدنى 4 أحرف)';
    } else {
        // تغيير كلمة المرور
        $result = changePassword($target_user_id, $new_password, $current_user_id);
        
        if ($result['success']) {
            $message = '✅ ' . $result['message'];
        } else {
            $error = '❌ ' . $result['message'];
        }
    }
}

// جلب جميع المستخدمين
$users_stmt = $pdo->query("SELECT id, full_name, username, phone, role FROM users ORDER BY full_name");
$users = $users_stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>إدارة كلمات المرور - مكتب أحمد حجازي</title>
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

        .container {
            max-width: 900px;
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

        .alert {
            padding: 15px 20px;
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

        .form-section {
            background: var(--bg-surface);
            border: 1px solid var(--border-color);
            border-radius: 12px;
            padding: 30px;
            margin-bottom: 30px;
        }

        .form-title {
            color: var(--gold);
            font-size: 22px;
            margin-bottom: 25px;
            padding-bottom: 15px;
            border-bottom: 2px solid var(--border-color);
        }

        .form-group {
            margin-bottom: 20px;
        }

        .form-group label {
            display: block;
            margin-bottom: 8px;
            color: var(--gold);
            font-weight: 700;
            font-size: 14px;
        }

        .form-group input,
        .form-group select {
            width: 100%;
            padding: 12px;
            background: #1a1a22;
            border: 1px solid var(--border-color);
            border-radius: 6px;
            color: var(--text-primary);
            font-family: inherit;
            font-size: 14px;
            transition: all 0.3s ease;
        }

        .form-group input:focus,
        .form-group select:focus {
            outline: none;
            border-color: var(--gold);
            box-shadow: 0 0 15px rgba(212, 175, 55, 0.2);
        }

        .form-row {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 20px;
        }

        .form-row .form-group {
            margin-bottom: 0;
        }

        .btn {
            padding: 12px 24px;
            background: linear-gradient(135deg, var(--gold), #e5b842);
            color: #000;
            border: none;
            border-radius: 6px;
            font-weight: 700;
            cursor: pointer;
            transition: all 0.3s ease;
            font-size: 14px;
        }

        .btn:hover {
            box-shadow: 0 0 20px rgba(212, 175, 55, 0.6);
            transform: translateY(-2px);
        }

        .user-info-card {
            background: linear-gradient(135deg, rgba(212, 175, 55, 0.1), rgba(212, 175, 55, 0.05));
            border: 1px solid var(--border-color);
            border-radius: 8px;
            padding: 15px;
            margin-top: 15px;
        }

        .user-info-card div {
            display: grid;
            grid-template-columns: 150px 1fr;
            gap: 15px;
            align-items: center;
            margin-bottom: 10px;
        }

        .user-info-card label {
            color: var(--gold);
            font-weight: 700;
        }

        .user-info-card span {
            color: var(--text-primary);
        }

        .security-notice {
            background: rgba(249, 115, 22, 0.15);
            border: 1px solid #f97316;
            border-radius: 8px;
            padding: 15px;
            margin-bottom: 20px;
            color: #f97316;
            font-size: 13px;
            line-height: 1.6;
        }

        @media (max-width: 768px) {
            .form-row {
                grid-template-columns: 1fr;
            }

            header h1 {
                font-size: 24px;
            }
        }
    </style>
</head>
<body>

<header>
    <h1>🔐 إدارة كلمات المرور</h1>
</header>

<div class="container">
    <a href="dashboard.php" class="back-btn">← العودة للوحة التحكم</a>

    <?php if($message): ?>
        <div class="alert alert-success"><?= htmlspecialchars($message) ?></div>
    <?php endif; ?>

    <?php if($error): ?>
        <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>

    <div class="form-section">
        <h2 class="form-title">🔑 تغيير أو إعادة تعيين كلمة المرور</h2>

        <div class="security-notice">
            ⚠️ <strong>تنبيه أمان:</strong> استخدم هذا النموذج فقط لإعادة تعيين كلمات المرور المنسية أو لأغراض أمان معينة. 
            جميع التغييرات يتم تسجيلها في سجل الأنشطة.
        </div>

        <form action="manage_passwords.php" method="POST">
            <div class="form-group">
                <label>👤 اختر المستخدم *</label>
                <select name="target_user_id" id="user_select" required onchange="updateUserInfo()">
                    <option value="">-- اختر مستخدم --</option>
                    <?php foreach($users as $user): ?>
                        <option value="<?= $user['id'] ?>" data-role="<?= $user['role'] ?>">
                            <?= htmlspecialchars($user['full_name']) ?> 
                            (<?= htmlspecialchars($user['username'] ?? $user['phone']) ?>)
                        </option>
                    <?php endforeach; ?>
                </select>
                <div id="user_info"></div>
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label>🔐 كلمة المرور الجديدة *</label>
                    <input type="password" name="new_password" placeholder="أدخل كلمة مرور قوية" required>
                </div>

                <div class="form-group">
                    <label>✔️ تأكيد كلمة المرور *</label>
                    <input type="password" name="confirm_password" placeholder="أعد إدخال كلمة المرور" required>
                </div>
            </div>

            <button type="submit" name="change_password" class="btn">
                🔄 تحديث كلمة المرور الآن
            </button>
        </form>
    </div>

    <!-- قائمة المستخدمين -->
    <div class="form-section">
        <h2 class="form-title">👥 قائمة المستخدمين</h2>

        <table style="width: 100%; border-collapse: collapse;">
            <thead>
                <tr style="background: var(--bg-card);">
                    <th style="padding: 12px; text-align: right; color: var(--gold); border-bottom: 2px solid var(--border-color);">الاسم</th>
                    <th style="padding: 12px; text-align: right; color: var(--gold); border-bottom: 2px solid var(--border-color);">المعرف</th>
                    <th style="padding: 12px; text-align: right; color: var(--gold); border-bottom: 2px solid var(--border-color);">رقم الهاتف</th>
                    <th style="padding: 12px; text-align: right; color: var(--gold); border-bottom: 2px solid var(--border-color);">الدور</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach($users as $user): ?>
                    <tr style="border-bottom: 1px solid var(--border-color);">
                        <td style="padding: 12px;"><?= htmlspecialchars($user['full_name']) ?></td>
                        <td style="padding: 12px; color: var(--gold);">@<?= htmlspecialchars($user['username']) ?></td>
                        <td style="padding: 12px;"><?= htmlspecialchars($user['phone']) ?></td>
                        <td style="padding: 12px;">
                            <?php 
                            $role_labels = [
                                'admin' => '🔴 مسؤول',
                                'lawyer' => '⚖️ محامي',
                                'client' => '👤 موكل'
                            ];
                            echo $role_labels[$user['role']] ?? $user['role'];
                            ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<script>
    const users = <?= json_encode($users) ?>;

    function updateUserInfo() {
        const select = document.getElementById('user_select');
        const selected_id = select.value;
        const info_div = document.getElementById('user_info');

        if (!selected_id) {
            info_div.innerHTML = '';
            return;
        }

        const user = users.find(u => u.id == selected_id);
        if (user) {
            const role_labels = {
                'admin': '🔴 مسؤول',
                'lawyer': '⚖️ محامي',
                'client': '👤 موكل'
            };

            info_div.innerHTML = `
                <div class="user-info-card">
                    <div>
                        <label>الاسم الكامل:</label>
                        <span>${user.full_name}</span>
                    </div>
                    <div>
                        <label>المعرف:</label>
                        <span>@${user.username}</span>
                    </div>
                    <div>
                        <label>رقم الهاتف:</label>
                        <span>${user.phone}</span>
                    </div>
                    <div>
                        <label>الدور:</label>
                        <span>${role_labels[user.role] || user.role}</span>
                    </div>
                </div>
            `;
        }
    }
</script>

</body>
</html>
