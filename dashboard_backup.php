<?php
session_start();
require_once 'db.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

// --- [ نظام اللغة الديناميكي ] ---
$lang = isset($_GET['lang']) ? $_GET['lang'] : (isset($_SESSION['lang']) ? $_SESSION['lang'] : 'ar');
$_SESSION['lang'] = $lang;

// ترجمة النصوص الكاملة
$translations = [
    'ar' => [
        'site_title' => 'لوحة التحكم الفخمة - مكتب أحمد حجازي',
        'brand_office' => 'مكتب الأستاذ',
        'brand_name' => 'أحمد حجازي',
        'brand_desc' => 'للمحاماة الدولي',
        'current_user' => 'المستعرض الحالي',
        'logout_btn' => 'تسجيل الخروج الآمن',
        'cases_archive' => '⚖ أرشيف القضايا',
        'add_documents' => '📂 إدخال مستندات',
        'manage_accounts' => '👥 السيطرة على الحسابات',
        'tasks_assignments' => '📋 المهام والتكليفات',
        'financial' => '💳 الشؤون المالية',
        'my_archive' => '📜 ملفك القضائي',
        'upload_documents' => '📤 إيداع مستندات',
        'view_payments' => '💰 كشف الأتعاب',
        'security' => '🔒 الأمان والخصوصية',
        'update_password' => 'تحديث وتشفير كلمة مرورك الشخصية الحالية',
        'new_password' => 'الكلمة السرية الجديدة',
        'password_placeholder' => 'اكتب كلمة مرور قوية جداً',
        'update_btn' => 'تحديث كلمة السر',
        'general_archive' => 'الأرشيف الرقمي العام للمكتب',
        'create_new_account' => 'توليد وصناعة حساب جديد بالنظام',
        'full_name_label' => 'الاسم بالكامل',
        'username_label' => 'اسم المستخدم (المعرف الفريد)',
        'password_label' => 'الكلمة السرية المبدئية',
        'role_label' => 'الصلاحية والرتبة',
        'role_client' => 'موكل مسجل (مستعرض لملفه فقط)',
        'role_lawyer' => 'محامي مساعد (تحكم وإضافة مستندات)',
        'create_account_btn' => 'إنشاء وتعميد الحساب',
        'reset_password' => 'إعادة تعيين كلمة مرور أي حساب (Reset Password)',
        'select_user' => 'اختر الحساب المستهدف للتغيير',
        'choose_user' => '-- اختر المستخدم --',
        'new_password_label' => 'كلمة المرور الجديدة الإجبارية',
        'new_password_placeholder' => 'اكتب الباسورد الجديد للحساب',
        'reset_password_btn' => 'تغيير باسوورد الحساب فوراً',
        'accounts_table' => 'جدول تصفية وجدار الرقابة على الحسابات',
        'username' => 'معرف المستخدم',
        'full_name' => 'الاسم الكامل',
        'phone' => 'رقم الهاتف',
        'email' => 'البريد الإلكتروني',
        'actions' => 'الإجراء الأمني',
        'change_password' => 'تغيير كلمة المرور',
        'delete_account' => 'تصفية',
        'protected_account' => 'حساب رئيسي محمي',
        'contact_us' => 'تواصل معنا',
        'contact_phone' => '0101152',
        'language_toggle' => 'العربية / English',
    ],
    'en' => [
        'site_title' => 'Admin Control Panel - Ahmed Hegazi Office',
        'brand_office' => 'Office of Mr.',
        'brand_name' => 'Ahmed Hegazi',
        'brand_desc' => 'International Law Firm',
        'current_user' => 'Current User',
        'logout_btn' => 'Secure Logout',
        'cases_archive' => '⚖ Cases Archive',
        'add_documents' => '📂 Add Documents',
        'manage_accounts' => '👥 Manage Accounts',
        'tasks_assignments' => '📋 Tasks & Assignments',
        'financial' => '💳 Financial Affairs',
        'my_archive' => '📜 My Legal File',
        'upload_documents' => '📤 Upload Documents',
        'view_payments' => '💰 Fees Overview',
        'security' => '🔒 Security & Privacy',
        'update_password' => 'Update Your Personal Password',
        'new_password' => 'New Secret Password',
        'password_placeholder' => 'Enter a strong password',
        'update_btn' => 'Update Password',
        'general_archive' => 'General Digital Archive of the Office',
        'create_new_account' => 'Create New System Account',
        'full_name_label' => 'Full Name',
        'username_label' => 'Username (Unique ID)',
        'password_label' => 'Initial Password',
        'role_label' => 'Role & Permissions',
        'role_client' => 'Registered Client (View Only)',
        'role_lawyer' => 'Assistant Lawyer (Full Control)',
        'create_account_btn' => 'Create & Authorize Account',
        'reset_password' => 'Reset Any Account Password',
        'select_user' => 'Select Target Account',
        'choose_user' => '-- Select User --',
        'new_password_label' => 'New Mandatory Password',
        'new_password_placeholder' => 'Enter new password for account',
        'reset_password_btn' => 'Change Password Immediately',
        'accounts_table' => 'Accounts Management & Control Wall',
        'username' => 'Username',
        'full_name' => 'Full Name',
        'phone' => 'Phone Number',
        'email' => 'Email Address',
        'actions' => 'Security Action',
        'change_password' => 'Change Password',
        'delete_account' => 'Delete',
        'protected_account' => 'Protected Master Account',
        'contact_us' => 'Contact Us',
        'contact_phone' => '0101152',
        'language_toggle' => 'عربي / English',
    ]
];

function t($key) {
    global $lang, $translations;
    return $translations[$lang][$key] ?? $key;
}

$current_user_id = $_SESSION['user_id'];
$current_role = $_SESSION['role'];
$current_username = $_SESSION['username'];
$current_name = $_SESSION['full_name'];

$message = '';
$error = '';

if (!file_exists('uploads')) {
    mkdir('uploads', 0777, true);
}

// --- [ أولاً: عمليات الحذف الفردية للمستندات ] ---
if (isset($_GET['delete_data'])) {
    $data_id = intval($_GET['delete_data']);
    $stmt = $pdo->prepare("SELECT added_by, image_path FROM client_data WHERE id = ?");
    $stmt->execute([$data_id]);
    $data_row = $stmt->fetch();
    
    if ($data_row && $data_row['added_by'] == $current_user_id) {
        if ($data_row['image_path'] && file_exists($data_row['image_path'])) {
            unlink($data_row['image_path']);
        }
        $pdo->prepare("DELETE FROM client_data WHERE id = ?")->execute([$data_id]);
        $message = "تم حذف المستند بنجاح من الأرشيف.";
    }
}

// --- [ ثانياً: لوجيك الإدارة القوي (الأدمن وحساب 01) ] ---
if ($current_role === 'admin' || $current_username === '01') {
    
    // 1. إضافة حساب جديد
    if (isset($_POST['add_client'])) {
        $username = trim($_POST['username']);
        $password = $_POST['password'];
        $full_name = trim($_POST['full_name']);
        $phone = trim($_POST['phone'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $chosen_role = $_POST['role']; 

        if ($username === 'admin') {
            $error = "محاولة غير مصرح بها لتزوير حساب الأدمن العام.";
        } elseif (!empty($username) && !empty($password) && !empty($full_name)) {
            $stmt = $pdo->prepare("SELECT id FROM users WHERE username = ?");
            $stmt->execute([$username]);
            if ($stmt->fetch()) {
                $error = "اسم المستخدم مسجل بالفعل بالنظام.";
            } else {
                $hashed_pass = password_hash($password, PASSWORD_BCRYPT);
                $pdo->prepare("INSERT INTO users (username, password, role, full_name, phone, email) VALUES (?, ?, ?, ?, ?, ?)")
                    ->execute([$username, $hashed_pass, $chosen_role, $full_name, $phone, $email]);
                $message = "تم إنشاء وتعميد الحساب الجديد بنجاح.";
            }
        }
    }

    // 2. تحديث وإعادة تعيين كلمة مرور أي مستخدم
    if (isset($_POST['reset_user_password'])) {
        $target_user_id = intval($_POST['target_user_id']);
        $new_pass = $_POST['new_user_password'];

        $stmt = $pdo->prepare("SELECT role, username FROM users WHERE id = ?");
        $stmt->execute([$target_user_id]);
        $target_user = $stmt->fetch();

        if ($target_user) {
            // منع أي شخص من تعديل كلمة مرور الأدمن
            if ($target_user['role'] === 'admin') {
                $error = "حظر أمني: لا يمكن تعديل بيانات حساب الأدمن.";
            } 
            // منع الـ Admin العادي من تعديل كلمة مرور حساب 01
            elseif ($target_user['username'] === '01' && $current_role !== 'admin') {
                $error = "صلاحية مرفوضة: فقط الأدمن الأساسي يستطيع تعديل حساب 01.";
            }
            elseif (!empty($new_pass)) {
                $new_hashed = password_hash($new_pass, PASSWORD_BCRYPT);
                $pdo->prepare("UPDATE users SET password = ? WHERE id = ?")->execute([$new_hashed, $target_user_id]);
                $message = "تم إعادة تعيين وتحديث كلمة مرور الحساب بنجاح.";
            }
        } else {
            $error = "الحساب المطلوب غير موجود.";
        }
    }

    // 3. تصفية وحذف الحسابات مع حماية صارمة
    if (isset($_GET['delete_user'])) {
        $delete_id = intval($_GET['delete_user']);
        $stmt = $pdo->prepare("SELECT username, role FROM users WHERE id = ?");
        $stmt->execute([$delete_id]);
        $user_to_delete = $stmt->fetch();
        
        if ($user_to_delete) {
            if ($user_to_delete['role'] === 'admin') {
                $error = "خطأ قطعي: مستحيل الوصول أو حذف حساب الأدمن الشبح.";
            } elseif ($user_to_delete['username'] === '01' && $current_role !== 'admin') {
                $error = "صلاحية مرفوضة: حساب القائد 01 لا يتم تدميره إلا بواسطة الأدمن الأعلى.";
            } else {
                $pdo->prepare("DELETE FROM users WHERE id = ?")->execute([$delete_id]);
                $message = "تم تصفية وإقصاء الحساب المستهدف من الخدمة.";
            }
        }
    }

    // 4. إضافة قضية من الإدارة
    if (isset($_POST['add_case_data_lawyer'])) {
        $client_id = intval($_POST['client_id']);
        $title = trim($_POST['title']);
        $details = trim($_POST['details']);
        $image_path = null;

        if (isset($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
            $file_extension = pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION);
            $image_path = 'uploads/' . uniqid('img_', true) . '.' . $file_extension;
            move_uploaded_file($_FILES['image']['tmp_name'], $image_path);
        }

        if (!empty($title) && !empty($details)) {
            $pdo->prepare("INSERT INTO client_data (client_id, added_by, title, details, image_path) VALUES (?, ?, ?, ?, ?)")
                ->execute([$client_id, $current_user_id, $title, $details, $image_path]);
            $message = "تم تسجيل التحديث بالأرشيف بملف الموكل.";
        }
    }

    // 5. تعيين المهام والمدفوعات
    if (isset($_POST['add_task'])) {
        $title = trim($_POST['title']);
        $desc = trim($_POST['description']);
        $assigned_to = intval($_POST['assigned_to']);
        $pdo->prepare("INSERT INTO tasks (title, description, assigned_to) VALUES (?, ?, ?)")->execute([$title, $desc, $assigned_to]);
        $message = "تم إرسال التكليف بنجاح.";
    }

    if (isset($_POST['add_payment'])) {
        $client_id = intval($_POST['client_id']);
        $amount = floatval($_POST['amount']);
        $notes = trim($_POST['notes']);
        $pdo->prepare("INSERT INTO payments (client_id, amount, notes) VALUES (?, ?, ?)")->execute([$client_id, $amount, $notes]);
        $message = "تم إثبات القيد المالي بنجاح.";
    }
}

// --- [ تحديث حالة المهام للمحامين المساعدين ] ---
if (isset($_GET['complete_task']) && ($current_role === 'lawyer' || $current_role === 'admin')) {
    $task_id = intval($_GET['complete_task']);
    $pdo->prepare("UPDATE tasks SET status = 'completed' WHERE id = ? AND (assigned_to = ? OR ? = 'admin')")
        ->execute([$task_id, $current_user_id, $current_role]);
    $message = "تم إنهاء وتأشير المهمة بنجاح.";
}

// --- [ عمليات الموكل الشخصية ] ---
if ($current_role === 'client' && isset($_POST['add_case_data_client'])) {
    $title = trim($_POST['title']);
    $details = trim($_POST['details']);
    $image_path = null;

    if (isset($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
        $file_extension = pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION);
        $image_path = 'uploads/' . uniqid('img_', true) . '.' . $file_extension;
        move_uploaded_file($_FILES['image']['tmp_name'], $image_path);
    }

    if (!empty($title) && !empty($details)) {
        $pdo->prepare("INSERT INTO client_data (client_id, added_by, title, details, image_path) VALUES (?, ?, ?, ?, ?)")
            ->execute([$current_user_id, $current_user_id, $title, $details, $image_path]);
        $message = "تم رفع وحفظ مستندك بملفك القانوني.";
    }
}

// تغيير الباسورد الشخصي
if (isset($_POST['change_password'])) {
    $new_password = $_POST['new_password'];
    if (!empty($new_password)) {
        $new_hashed = password_hash($new_password, PASSWORD_BCRYPT);
        $pdo->prepare("UPDATE users SET password = ? WHERE id = ?")->execute([$new_hashed, $current_user_id]);
        $message = "تم تحديث وتشفير كلمة مرورك بنجاح.";
    }
}
?>
<!DOCTYPE html>
<html lang="<?= $lang ?>" dir="<?= $lang === 'ar' ? 'rtl' : 'ltr' ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= t('site_title') ?></title>
    <style>
        :root {
            --bg-master: #09090b;
            --bg-surface: #141419;
            --gold: #d4af37;
            --gold-glow: rgba(212, 175, 55, 0.3);
            --text-primary: #f4f4f5;
            --text-secondary: #a1a1aa;
            --border-color: #27272a;
            --danger: #ef4444;
            --success: #10b981;
        }

        @keyframes scaleUp {
            from { opacity: 0; transform: scale(0.98) translateY(10px); }
            to { opacity: 1; transform: scale(1) translateY(0); }
        }

        @keyframes balanceFloat {
            0%, 100% { opacity: 0.08; transform: translateY(0px) rotate(0deg); }
            50% { opacity: 0.12; transform: translateY(-10px) rotate(2deg); }
        }

        body { 
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; 
            background: var(--bg-master); 
            color: var(--text-primary); 
            margin: 0; 
            display: flex; 
            flex-direction: column; 
            min-height: 100vh;
            position: relative;
            overflow-x: hidden;
        }

        body::before {
            content: "⚖"; 
            position: fixed; 
            top: 50%; 
            left: 50%; 
            transform: translate(-50%, -50%); 
            font-size: 35rem; 
            color: #d4af37; 
            opacity: 0.1;
            pointer-events: none; 
            user-select: none; 
            z-index: 0;
            animation: balanceFloat 8s ease-in-out infinite;
        }

        .navbar { 
            background: var(--bg-surface); 
            padding: 20px 40px; 
            display: flex; 
            justify-content: space-between; 
            align-items: center; 
            border-bottom: 1px solid rgba(212, 175, 55, 0.2); 
            box-shadow: 0 10px 30px rgba(0,0,0,0.5); 
            z-index: 10;
            flex-wrap: wrap;
            gap: 15px;
        }

        .navbar .brand { 
            font-size: 22px; 
            font-weight: 900; 
            flex: 1;
            min-width: 250px;
        }

        .navbar .brand span { 
            color: var(--gold); 
            text-shadow: 0 0 15px var(--gold-glow); 
        }

        .navbar-right {
            display: flex;
            align-items: center;
            gap: 15px;
            flex-wrap: wrap;
        }

        .navbar .user-badge { 
            font-size: 13px; 
            color: var(--gold); 
            border: 1px solid var(--gold); 
            padding: 6px 16px; 
            border-radius: 30px; 
            background: rgba(212,175,55,0.05); 
            white-space: nowrap;
        }

        .lang-toggle-btn {
            background: linear-gradient(135deg, rgba(212, 175, 55, 0.15) 0%, rgba(212, 175, 55, 0.05) 100%);
            border: 1.5px solid var(--gold);
            color: var(--gold);
            padding: 8px 16px;
            border-radius: 20px;
            font-weight: 700;
            font-size: 12px;
            cursor: pointer;
            transition: all 0.3s ease;
            text-decoration: none;
            display: inline-block;
            white-space: nowrap;
        }

        .lang-toggle-btn:hover {
            background: var(--gold);
            color: #000;
            box-shadow: 0 0 20px rgba(212, 175, 55, 0.4);
            transform: translateY(-2px);
        }

        .navbar a.logout-btn { 
            background: #1f1f23; 
            border: 1px solid var(--danger); 
            color: var(--danger); 
            padding: 8px 20px; 
            border-radius: 8px; 
            font-weight: 700; 
            text-decoration: none; 
            transition: all 0.3s ease;
            white-space: nowrap;
        }

        .navbar a.logout-btn:hover { 
            background: var(--danger); 
            color: #fff; 
            box-shadow: 0 0 15px rgba(239,68,68,0.4); 
        }

        /* منطقة التبويبات الفخمة العلوية */
        .tabs-container { 
            background: var(--bg-surface); 
            border-bottom: 1px solid var(--border-color); 
            padding: 10px 40px; 
            display: flex; 
            gap: 15px; 
            overflow-x: auto; 
            z-index: 9; 
            -webkit-overflow-scrolling: touch;
        }

        .tab-btn { 
            background: none; 
            border: none; 
            color: var(--text-secondary); 
            padding: 12px 24px; 
            font-size: 15px; 
            font-weight: 700; 
            cursor: pointer; 
            border-radius: 8px; 
            transition: all 0.3s ease;
            white-space: nowrap;
        }

        .tab-btn:hover { 
            color: var(--gold); 
            background: rgba(212, 175, 55, 0.05); 
        }

        .tab-btn.active { 
            color: #000; 
            background: var(--gold); 
            box-shadow: 0 0 20px var(--gold-glow); 
            font-weight: 800; 
        }

        .container { 
            padding: 40px; 
            max-width: 1300px; 
            margin: 0 auto; 
            flex: 1; 
            width: 100%; 
            box-sizing: border-box; 
            z-index: 2; 
        }
        
        .alert { 
            padding: 18px; 
            margin-bottom: 30px; 
            border-radius: 12px; 
            font-weight: 700; 
        }

        .alert-success { 
            background: rgba(16, 185, 129, 0.1); 
            color: var(--success); 
            border-right: 5px solid var(--success); 
        }

        .alert-danger { 
            background: rgba(239, 68, 68, 0.1); 
            color: var(--danger); 
            border-right: 5px solid var(--danger); 
        }

        .tab-content { 
            display: none; 
            animation: scaleUp 0.4s ease-out forwards; 
        }

        .tab-content.active { 
            display: block; 
        }

        .card { 
            background: var(--bg-surface); 
            border: 1px solid var(--border-color); 
            padding: 35px; 
            border-radius: 16px; 
            margin-bottom: 35px; 
            box-shadow: 0 15px 35px rgba(0,0,0,0.4); 
            transition: all 0.3s ease;
        }

        .card:hover { 
            border-color: var(--gold); 
            box-shadow: 0 20px 40px rgba(212, 175, 55, 0.08); 
            transform: translateY(-2px); 
        }

        h3 { 
            color: var(--gold); 
            margin-top: 0; 
            font-size: 22px; 
            font-weight: 800; 
            border-bottom: 1px solid var(--border-color); 
            padding-bottom: 15px; 
            margin-bottom: 30px; 
        }

        .form-group { 
            margin-bottom: 25px; 
        }

        .form-group label { 
            display: block; 
            margin-bottom: 10px; 
            color: var(--text-secondary); 
            font-size: 14px; 
        }
        
        .form-group input, 
        .form-group textarea, 
        .form-group select { 
            width: 100%; 
            padding: 14px; 
            border: 1.5px solid var(--border-color); 
            border-radius: 10px; 
            box-sizing: border-box; 
            font-size: 15px; 
            background: #1c1c24; 
            color: var(--text-primary); 
            transition: all 0.3s ease; 
        }

        .form-group input:focus, 
        .form-group textarea:focus, 
        .form-group select:focus { 
            outline: none; 
            border-color: var(--gold); 
            background: #22222a; 
            box-shadow: 0 0 15px rgba(212, 175, 55, 0.2); 
        }
        
        .btn { 
            padding: 14px 28px; 
            border: none; 
            border-radius: 10px; 
            cursor: pointer; 
            color: #000; 
            font-weight: 800; 
            font-size: 15px; 
            display: inline-block; 
            transition: all 0.3s ease; 
            text-align: center; 
        }

        .btn-primary { 
            background: linear-gradient(135deg, #b48a1d 0%, var(--gold) 100%); 
        }

        .btn-primary:hover { 
            transform: translateY(-2px); 
            box-shadow: 0 8px 25px rgba(212, 175, 55, 0.4); 
        }
        
        .btn-danger { 
            background: rgba(239, 68, 68, 0.15); 
            border: 1px solid var(--danger); 
            color: var(--danger); 
            padding: 6px 12px; 
            font-size: 13px; 
            border-radius: 6px; 
            text-decoration: none;
            display: inline-block;
        }

        .btn-danger:hover { 
            background: var(--danger); 
            color: white; 
        }

        .btn-secondary {
            background: rgba(161, 161, 170, 0.15);
            border: 1px solid var(--text-secondary);
            color: var(--text-secondary);
            padding: 6px 12px;
            font-size: 13px;
            border-radius: 6px;
            text-decoration: none;
            display: inline-block;
            margin-left: 8px;
        }

        .btn-secondary:hover {
            background: var(--text-secondary);
            color: #000;
        }

        table { 
            width: 100%; 
            border-collapse: collapse; 
            margin-top: 20px; 
            border-radius: 10px; 
            overflow: hidden; 
        }

        th, td { 
            padding: 16px 20px; 
            text-align: right; 
            border-bottom: 1px solid var(--border-color); 
        }

        th { 
            background: #1a1a22; 
            color: var(--gold); 
            font-weight: 800;
        }

        tr:hover td { 
            background: #1c1c24; 
        }

        .action-cell {
            display: flex;
            gap: 8px;
            flex-wrap: wrap;
            justify-content: flex-end;
        }

        .case-box { 
            background: #18181f; 
            border: 1px solid var(--border-color); 
            border-right: 5px solid var(--gold); 
            padding: 25px; 
            margin-bottom: 25px; 
            border-radius: 12px; 
            position: relative; 
        }

        .case-box img { 
            max-width: 100%; 
            width: 400px; 
            display: block; 
            margin-top: 20px; 
            border-radius: 10px; 
        }

        .delete-data-btn { 
            position: absolute; 
            top: 25px; 
            left: 25px; 
            background: rgba(239, 68, 68, 0.1); 
            border: 1px solid var(--danger); 
            color: var(--danger); 
            padding: 6px 14px; 
            font-size: 12px; 
            text-decoration: none; 
            border-radius: 6px; 
        }

        .delete-data-btn:hover { 
            background: var(--danger); 
            color: white; 
        }

        .badge-status { 
            padding: 4px 12px; 
            border-radius: 20px; 
            font-size: 12px; 
            font-weight: 700; 
        }

        .badge-success { 
            background: rgba(16,185,129,0.15); 
            color: var(--success); 
            border: 1px solid var(--success); 
        }

        .badge-pending { 
            background: rgba(245,158,11,0.15); 
            color: #f59e0b; 
            border: 1px solid #f59e0b; 
        }

        .badge-protected {
            color: var(--gold);
            font-weight: 800;
            padding: 4px 12px;
            background: rgba(212, 175, 55, 0.1);
            border-radius: 6px;
            border: 1px solid var(--gold);
        }

        footer { 
            background: var(--bg-surface); 
            color: #71717a; 
            text-align: center; 
            padding: 25px; 
            margin-top: auto; 
            border-top: 1px solid rgba(212, 175, 55, 0.2); 
            z-index: 5;
        }

        @media (max-width: 768px) {
            .navbar {
                flex-direction: column;
                align-items: flex-start;
            }

            .navbar .brand {
                width: 100%;
            }

            .navbar-right {
                width: 100%;
                justify-content: space-between;
            }

            .tabs-container {
                overflow-x: auto;
                -webkit-overflow-scrolling: touch;
            }

            .container {
                padding: 20px;
            }

            .card {
                padding: 20px;
            }

            body::before {
                font-size: 20rem;
                opacity: 0.05;
            }
        }
    </style>
</head>
<body>

<div class="navbar">
    <div class="brand"><?= t('brand_office') ?> <span><?= t('brand_name') ?></span> <?= t('brand_desc') ?></div>
    <div class="navbar-right">
        <div class="user-badge"><?= t('current_user') ?>: <strong><?= htmlspecialchars($current_name) ?></strong></div>
        <a href="?lang=<?= $lang === 'ar' ? 'en' : 'ar' ?>" class="lang-toggle-btn">🌐 <?= t('language_toggle') ?></a>
        <a href="index.php?logout=1" class="logout-btn"><?= t('logout_btn') ?></a>
    </div>
</div>

<div class="tabs-container">
    <?php if ($current_role === 'admin' || $current_username === '01'): ?>
        <button class="tab-btn active" onclick="switchTab('tab-cases')"><?= t('cases_archive') ?></button>
        <button class="tab-btn" onclick="switchTab('tab-add-data')"><?= t('add_documents') ?></button>
        <button class="tab-btn" onclick="switchTab('tab-users')"><?= t('manage_accounts') ?></button>
        <button class="tab-btn" onclick="switchTab('tab-tasks')"><?= t('tasks_assignments') ?></button>
        <button class="tab-btn" onclick="switchTab('tab-payments')"><?= t('financial') ?></button>
    <?php else: ?>
        <button class="tab-btn active" onclick="switchTab('client-archive')"><?= t('my_archive') ?></button>
        <button class="tab-btn" onclick="switchTab('client-upload')"><?= t('upload_documents') ?></button>
        <button class="tab-btn" onclick="switchTab('client-finances')"><?= t('view_payments') ?></button>
    <?php endif; ?>
    <button class="tab-btn" onclick="switchTab('tab-security')"><?= t('security') ?></button>
</div>

<div class="container">

    <?php if($message): ?> <div class="alert alert-success"><?= htmlspecialchars($message) ?></div> <?php endif; ?>
    <?php if($error): ?> <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div> <?php endif; ?>

    <div id="tab-security" class="tab-content">
        <div class="card">
            <h3><?= t('update_password') ?></h3>
            <form action="dashboard.php" method="POST">
                <div class="form-group">
                    <label><?= t('new_password') ?></label>
                    <input type="password" name="new_password" required placeholder="<?= t('password_placeholder') ?>">
                </div>
                <button type="submit" name="change_password" class="btn btn-primary"><?= t('update_btn') ?></button>
            </form>
        </div>
    </div>

    <?php if ($current_role === 'admin' || $current_username === '01'): ?>
        <div id="tab-cases" class="tab-content active">
            <div class="card">
                <h3><?= t('general_archive') ?></h3>
                <?php
                $all_data = $pdo->query("SELECT cd.*, u.full_name FROM client_data cd JOIN users u ON cd.client_id = u.id ORDER BY cd.created_at DESC")->fetchAll();
                foreach ($all_data as $data):
                ?>
                    <div class="case-box">
                        <h4><?= t('full_name') ?>: <?= htmlspecialchars($data['full_name']) ?> | <?= htmlspecialchars($data['title']) ?></h4>
                        <p style="white-space: pre-line;"><?= htmlspecialchars($data['details']) ?></p>
                        <small><?= t('cases_archive') ?>: <?= $data['created_at'] ?></small>
                        <?php if ($data['added_by'] == $current_user_id): ?>
                            <a href="dashboard.php?delete_data=<?= $data['id'] ?>" class="delete-data-btn">✕ حذف</a>
                        <?php endif; ?>
                        <?php if ($data['image_path']): ?><img src="<?= htmlspecialchars($data['image_path']) ?>"><?php endif; ?>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>

        <div id="tab-add-data" class="tab-content">
            <div class="card">
                <h3><?= t('add_documents') ?> - إدخال مستند جديد</h3>
                <form action="dashboard.php" method="POST" enctype="multipart/form-data">
                    <div class="form-group">
                        <label><?= t('full_name') ?></label>
                        <select name="client_id" required>
                            <option value="">-- اختر الموكل المستهدف --</option>
                            <?php
                            $clients = $pdo->query("SELECT id, full_name FROM users WHERE role = 'client'")->fetchAll();
                            foreach ($clients as $c):
                            ?>
                                <option value="<?= $c['id'] ?>"><?= htmlspecialchars($c['full_name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>العنوان القانوني للإجراء</label>
                        <input type="text" name="title" required>
                    </div>
                    <div class="form-group">
                        <label>التفاصيل والشروحات</label>
                        <textarea name="details" rows="5" required></textarea>
                    </div>
                    <div class="form-group">
                        <label>إرفاق صورة المستند</label>
                        <input type="file" name="image" accept="image/*">
                    </div>
                    <button type="submit" name="add_case_data_lawyer" class="btn btn-primary">حفظ في الأرشيف</button>
                </form>
            </div>
        </div>

        <div id="tab-users" class="tab-content">
            <div class="card">
                <h3><?= t('create_new_account') ?></h3>
                <form action="dashboard.php" method="POST">
                    <div class="form-group">
                        <label><?= t('full_name_label') ?></label>
                        <input type="text" name="full_name" required>
                    </div>
                    <div class="form-group">
                        <label><?= t('username_label') ?></label>
                        <input type="text" name="username" required autocomplete="off">
                    </div>
                    <div class="form-group">
                        <label><?= t('phone') ?></label>
                        <input type="tel" name="phone" placeholder="مثال: 01012345678">
                    </div>
                    <div class="form-group">
                        <label><?= t('email') ?></label>
                        <input type="email" name="email" placeholder="مثال: email@example.com">
                    </div>
                    <div class="form-group">
                        <label><?= t('password_label') ?></label>
                        <input type="password" name="password" required>
                    </div>
                    <div class="form-group">
                        <label><?= t('role_label') ?></label>
                        <select name="role" required>
                            <option value="client"><?= t('role_client') ?></option>
                            <option value="lawyer"><?= t('role_lawyer') ?></option>
                        </select>
                    </div>
                    <button type="submit" name="add_client" class="btn btn-primary"><?= t('create_account_btn') ?></button>
                </form>
            </div>

            <div class="card">
                <h3><?= t('reset_password') ?></h3>
                <form action="dashboard.php" method="POST">
                    <div class="form-group">
                        <label><?= t('select_user') ?></label>
                        <select name="target_user_id" required>
                            <option value=""><?= t('choose_user') ?></option>
                            <?php
                            $all_u = $pdo->query("SELECT id, full_name, username, phone, email FROM users WHERE role != 'admin' ORDER BY created_at DESC")->fetchAll();
                            foreach ($all_u as $u_row):
                            ?>
                                <option value="<?= $u_row['id'] ?>"><?= htmlspecialchars($u_row['full_name']) ?> (<?= htmlspecialchars($u_row['username']) ?>)</option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label><?= t('new_password_label') ?></label>
                        <input type="password" name="new_user_password" required placeholder="<?= t('new_password_placeholder') ?>">
                    </div>
                    <button type="submit" name="reset_user_password" class="btn btn-primary"><?= t('reset_password_btn') ?></button>
                </form>
            </div>

            <div class="card">
                <h3><?= t('accounts_table') ?></h3>
                <table>
                    <thead>
                        <tr>
                            <th><?= t('full_name') ?></th>
                            <th><?= t('username') ?></th>
                            <th><?= t('phone') ?></th>
                            <th><?= t('email') ?></th>
                            <th><?= t('actions') ?></th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        foreach ($all_u as $u):
                            $action_html = '';
                            $is_admin = $u['username'] === '01';
                            $can_delete = ($current_role === 'admin') || (!$is_admin && $current_username === '01');
                            $can_reset = true;

                            if ($is_admin && $current_role !== 'admin') {
                                $action_html = '<span class="badge-protected">🔐 ' . t('protected_account') . '</span>';
                            } else {
                                $action_html = '<div class="action-cell">';
                                $action_html .= '<a href="dashboard.php?lang=' . $lang . '#tab-users" onclick="resetPassword(' . $u['id'] . ')" class="btn btn-secondary">' . t('change_password') . '</a>';
                                if ($can_delete) {
                                    $action_html .= '<a href="dashboard.php?delete_user=' . $u['id'] . '&lang=' . $lang . '" class="btn btn-danger" onclick="return confirm(\'تأكيد: هل تريد حذف هذا الحساب؟\')">' . t('delete_account') . '</a>';
                                }
                                $action_html .= '</div>';
                            }
                        ?>
                        <tr>
                            <td><strong><?= htmlspecialchars($u['full_name']) ?></strong></td>
                            <td><code><?= htmlspecialchars($u['username']) ?></code></td>
                            <td><?= htmlspecialchars($u['phone'] ?? t('contact_phone')) ?></td>
                            <td><?= htmlspecialchars($u['email'] ?? '-') ?></td>
                            <td><?= $action_html ?></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <div id="tab-tasks" class="tab-content">
            <div class="card">
                <h3><?= t('tasks_assignments') ?> - إصدار تكليف جديد</h3>
                <form action="dashboard.php" method="POST">
                    <div class="form-group">
                        <label>المحامي المكلف</label>
                        <select name="assigned_to" required>
                            <?php
                            $lawyers = $pdo->query("SELECT id, full_name FROM users WHERE role = 'lawyer' AND username != '01'")->fetchAll();
                            foreach ($lawyers as $l):
                            ?>
                                <option value="<?= $l['id'] ?>"><?= htmlspecialchars($l['full_name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>عنوان المهمة والتكليف</label>
                        <input type="text" name="title" required>
                    </div>
                    <div class="form-group">
                        <label>الخطوات القضائية المطلوبة بالتفصيل</label>
                        <textarea name="description" rows="3" required></textarea>
                    </div>
                    <button type="submit" name="add_task" class="btn btn-primary">إرسال التكليف الصارم</button>
                </form>
            </div>
        </div>

        <div id="tab-payments" class="tab-content">
            <div class="card">
                <h3><?= t('financial') ?> - إصدار مطالبة مالية</h3>
    <?php else: ?>
        <button class="tab-btn active" onclick="switchTab('client-archive')">📜 ملفك القضائي</button>
        <button class="tab-btn" onclick="switchTab('client-upload')">📤 إيداع مستندات</button>
        <button class="tab-btn" onclick="switchTab('client-finances')">💰 كشف الأتعاب</button>
    <?php endif; ?>
    <button class="tab-btn" onclick="switchTab('tab-security')">🔒 الأمان والخصوصية</button>
</div>

<div class="container">

    <?php if($message): ?> <div class="alert alert-success"><?= htmlspecialchars($message) ?></div> <?php endif; ?>
    <?php if($error): ?> <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div> <?php endif; ?>

    <div id="tab-security" class="tab-content">
        <div class="card">
            <h3>تحديث وتشفير كلمة مرورك الشخصية الحالية</h3>
            <form action="dashboard.php" method="POST">
                <div class="form-group">
                    <label>الكلمة السرية الجديدة</label>
                    <input type="password" name="new_password" required placeholder="اكتب كلمة مرور قوية جداً">
                </div>
                <button type="submit" name="change_password" class="btn btn-primary">تحديث كلمة السر</button>
            </form>
        </div>
    </div>

    <?php if ($current_role === 'admin' || $current_username === '01'): ?>
        <div id="tab-cases" class="tab-content active">
            <div class="card">
                <h3>الأرشيف الرقمي العام للمكتب</h3>
                <?php
                $all_data = $pdo->query("SELECT cd.*, u.full_name FROM client_data cd JOIN users u ON cd.client_id = u.id ORDER BY cd.created_at DESC")->fetchAll();
                foreach ($all_data as $data):
                ?>
                    <div class="case-box">
                        <h4>الموكل: <?= htmlspecialchars($data['full_name']) ?> | الإجراء: <?= htmlspecialchars($data['title']) ?></h4>
                        <p style="white-space: pre-line;"><?= htmlspecialchars($data['details']) ?></p>
                        <small>التاريخ: <?= $data['created_at'] ?></small>
                        <?php if ($data['added_by'] == $current_user_id): ?>
                            <a href="dashboard.php?delete_data=<?= $data['id'] ?>" class="delete-data-btn">حذف المستند</a>
                        <?php endif; ?>
                        <?php if ($data['image_path']): ?><img src="<?= htmlspecialchars($data['image_path']) ?>"><?php endif; ?>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>

        <div id="tab-add-data" class="tab-content">
            <div class="card">
                <h3>حقن مستندات جديدة في قضية موكل</h3>
                <form action="dashboard.php" method="POST" enctype="multipart/form-data">
                    <div class="form-group">
                        <label>اختر الموكل</label>
                        <select name="client_id" required>
                            <option value="">-- اختر الموكل المستهدف --</option>
                            <?php
                            $clients = $pdo->query("SELECT id, full_name FROM users WHERE role = 'client'")->fetchAll();
                            foreach ($clients as $c):
                            ?>
                                <option value="<?= $c['id'] ?>"><?= htmlspecialchars($c['full_name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>العنوان القانوني للإجراء</label>
                        <input type="text" name="title" required>
                    </div>
                    <div class="form-group">
                        <label>التفاصيل والشروحات</label>
                        <textarea name="details" rows="5" required></textarea>
                    </div>
                    <div class="form-group">
                        <label>إرفاق صورة المستند</label>
                        <input type="file" name="image" accept="image/*">
                    </div>
                    <button type="submit" name="add_case_data_lawyer" class="btn btn-primary">حفظ في الأرشيف</button>
                </form>
            </div>
        </div>

        <div id="tab-users" class="tab-content">
            <div class="card">
                <h3>توليد وصناعة حساب جديد بالنظام</h3>
                <form action="dashboard.php" method="POST">
                    <div class="form-group">
                        <label>الاسم بالكامل</label>
                        <input type="text" name="full_name" required>
                    </div>
                    <div class="form-group">
                        <label>اسم المستخدم (المعرف الفريد)</label>
                        <input type="text" name="username" required autocomplete="off">
                    </div>
                    <div class="form-group">
                        <label>الكلمة السرية المبدئية</label>
                        <input type="password" name="password" required>
                    </div>
                    <div class="form-group">
                        <label>الصلاحية والرتبة</label>
                        <select name="role" required>
                            <option value="client">موكل مسجل (مستعرض لملفه فقط)</option>
                            <option value="lawyer">محامي مساعد (تحكم وإضافة مستندات)</option>
                        </select>
                    </div>
                    <button type="submit" name="add_client" class="btn btn-primary">إنشاء وتعميد الحساب</button>
                </form>
            </div>

            <div class="card">
                <h3>إعادة تعيين كلمة مرور أي حساب (Reset Password)</h3>
                <form action="dashboard.php" method="POST">
                    <div class="form-group">
                        <label>اختر الحساب المستهدف للتغيير</label>
                        <select name="target_user_id" required>
                            <option value="">-- اختر المستخدم --</option>
                            <?php
                            // جلب كل الحسابات عدا الأدمن لإبقائه شبحاً ومخفياً تماماً
                            $all_u = $pdo->query("SELECT id, full_name, username FROM users WHERE role != 'admin'")->fetchAll();
                            foreach ($all_u as $u_row):
                            ?>
                                <option value="<?= $u_row['id'] ?>"><?= htmlspecialchars($u_row['full_name']) ?> (<?= htmlspecialchars($u_row['username']) ?>)</option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>كلمة المرور الجديدة الإجبارية</label>
                        <input type="password" name="new_user_password" required placeholder="اكتب الباسورد الجديد للحساب">
                    </div>
                    <button type="submit" name="reset_user_password" class="btn btn-primary">تغيير باسوورد الحساب فوراً</button>
                </form>
            </div>

            <div class="card">
                <h3>جدول تصفية وجدار الرقابة على الحسابات</h3>
                <table>
                    <thead>
                        <tr>
                            <th>الاسم الكامل</th>
                            <th>معرف المستخدم</th>
                            <th>الرتبة</th>
                            <th>الإجراء الأمني</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        // حظر استعلام: الأدمن الخفي مستحيل يظهر هنا لأي مخلوق حتى لـ 01
                        foreach ($all_u as $u):
                            $action_html = '';
                            if ($u['username'] === '01') {
                                if ($current_role === 'admin') {
                                    $action_html = '<a href="dashboard.php?delete_user=' . $u['id'] . '" class="btn btn-danger" onclick="return confirm(\'تنبيه صارم: حذف حساب 01 الرئيسي؟\')">تصفية حساب 01</a>';
                                } else {
                                    $action_html = '<span style="color: var(--gold); font-weight:800;">حساب رئيسي محمي</span>';
                                }
                            } else {
                                $action_html = '<a href="dashboard.php?delete_user=' . $u['id'] . '" class="btn btn-danger" onclick="return confirm(\'تصفية وإسقاط الحساب نهائياً؟\')">تصفية</a>';
                            }
                        ?>
                        <tr>
                            <td><strong><?= htmlspecialchars($u['full_name']) ?></strong></td>
                            <td>`<?= htmlspecialchars($u['username']) ?>`</td>
                            <td><?= $u['username'] === '01' ? 'القائد القانوني 01' : 'مستخدم نظام' ?></td>
                            <td><?= $action_html ?></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <div id="tab-tasks" class="tab-content">
            <div class="card">
                <h3>إصدار تكليف بمهمة قانونية للمحامين المساعدين</h3>
                <form action="dashboard.php" method="POST">
                    <div class="form-group">
                        <label>المحامي المكلف</label>
                        <select name="assigned_to" required>
                            <?php
                            $lawyers = $pdo->query("SELECT id, full_name FROM users WHERE role = 'lawyer' AND username != '01'")->fetchAll();
                            foreach ($lawyers as $l):
                            ?>
                                <option value="<?= $l['id'] ?>"><?= htmlspecialchars($l['full_name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>عنوان المهمة والتكليف</label>
                        <input type="text" name="title" required>
                    </div>
                    <div class="form-group">
                        <label>الخطوات القضائية المطلوبة بالتفصيل</label>
                        <textarea name="description" rows="3" required></textarea>
                    </div>
                    <button type="submit" name="add_task" class="btn btn-primary">إرسال التكليف الصارم</button>
                </form>
            </div>
        </div>

        <div id="tab-payments" class="tab-content">
            <div class="card">
                <h3>إصدار مطالبة مالية وأتعاب قانونية</h3>
                <form action="dashboard.php" method="POST">
                    <div class="form-group">
                        <label>اختر الموكل</label>
                        <select name="client_id" required>
                            <?php foreach ($clients as $c): ?>
                                <option value="<?= $c['id'] ?>"><?= htmlspecialchars($c['full_name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>قيمة الأتعاب (EGP)</label>
                        <input type="number" step="0.01" name="amount" required>
                    </div>
                    <div class="form-group">
                        <label>البيان / سبب المطالبة المالية</label>
                        <input type="text" name="notes">
                    </div>
                    <button type="submit" name="add_payment" class="btn btn-primary">تثبيت السند المالي</button>
                </form>
            </div>
        </div>

    <?php else: ?>
        <div id="client-archive" class="tab-content active">
            <div class="card">
                <h3>الملف القانوني والملخص القضائي الحصري لسيادتكم</h3>
                <?php
                $stmt = $pdo->prepare("SELECT * FROM client_data WHERE client_id = ? ORDER BY created_at DESC");
                $stmt->execute([$current_user_id]);
                $my_data = $stmt->fetchAll();
                foreach ($my_data as $data):
                ?>
                    <div class="case-box">
                        <h4>تحديث: <?= htmlspecialchars($data['title']) ?></h4>
                        <p style="white-space: pre-line;"><?= htmlspecialchars($data['details']) ?></p>
                        <small>التوقيت الرسمي: <?= $data['created_at'] ?></small>
                        <?php if ($data['image_path']): ?><img src="<?= htmlspecialchars($data['image_path']) ?>"><?php endif; ?>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>

        <div id="client-upload" class="tab-content">
            <div class="card">
                <h3>إيداع ورفع مستند أو دليل إلى دفاع المكتب</h3>
                <form action="dashboard.php" method="POST" enctype="multipart/form-data">
                    <div class="form-group">
                        <label>عنوان المستند المراد إرفاقه</label>
                        <input type="text" name="title" required>
                    </div>
                    <div class="form-group">
                        <label>شروحات إضافية للمستشار القانوني</label>
                        <textarea name="details" rows="4" required></textarea>
                    </div>
                    <div class="form-group">
                        <label>تحميل الملف</label>
                        <input type="file" name="image" accept="image/*">
                    </div>
                    <button type="submit" name="add_case_data_client" class="btn btn-primary">إرسال للمكتب</button>
                </form>
            </div>
        </div>

        <div id="client-finances" class="tab-content">
            <div class="card">
                <h3>كشف ببيان المطالبات المالية والأتعاب الصادرة</h3>
                <table>
                    <thead>
                        <tr>
                            <th>المبلغ المطلوب</th>
                            <th>السبب والبيان</th>
                            <th>تاريخ الإصدار</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        $stmt = $pdo->prepare("SELECT * FROM payments WHERE client_id = ? ORDER BY created_at DESC");
                        $stmt->execute([$current_user_id]);
                        $my_payments = $stmt->fetchAll();
                        foreach ($my_payments as $mypay):
                        ?>
                        <tr>
                            <td style="color: var(--gold); font-weight:800;"><?= number_format($mypay['amount'], 2) ?> ج.م</td>
                            <td><?= htmlspecialchars($mypay['notes']) ?></td>
                            <td><small><?= $mypay['created_at'] ?></small></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    <?php endif; ?>

</div>

<footer>
    &copy; 2026 مكتب المستشار أحمد حجازي الدولي للمحاماة والاستشارات القانونية والتحكيم. محمي تماماً.
</footer>

<script>
function switchTab(tabId) {
    const contents = document.querySelectorAll('.tab-content');
    contents.forEach(content => content.classList.remove('active'));
    
    const buttons = document.querySelectorAll('.tab-btn');
    buttons.forEach(btn => btn.classList.remove('active'));
    
    document.getElementById(tabId).classList.add('active');
    
    const activeBtn = Array.from(buttons).find(btn => btn.getAttribute('onclick').includes(tabId));
    if(activeBtn) activeBtn.classList.add('active');
}
</script>

</body>
</html>