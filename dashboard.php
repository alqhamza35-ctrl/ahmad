<?php
session_start();
require_once 'db.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

// --- [ نظام اللغة - العربية فقط ] ---
$lang = 'ar'; // النظام مقيد باللغة العربية فقط
$_SESSION['lang'] = 'ar';

// ترجمة النصوص الكاملة
$translations = [
    'ar' => [
        'site_title' => 'لوحة التحكم الفخمة - مكتب أحمد حجازي',
        'brand_office' => 'مكتب الأستاذ',
        'brand_name' => 'أحمد حجازي',
        'brand_desc' => 'المستشار القانوني الدولي',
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
        'chat_system' => 'نظام التواصل المباشر',
        'my_balance' => 'الرصيد المستحق',
        'my_cases' => 'قضاياي',
        'send_message' => 'إرسال رسالة',
        'conversation' => 'المحادثة',
        'new_messages' => 'رسائل جديدة',
        'select_contact_to_start' => 'اختر جهة اتصال لبدء المحادثة',
        'client_portal' => 'لوحة تحكم العميل',
        'awaiting_payment' => 'في انتظار الدفع',
        'total_cases' => 'إجمالي الحالات',
        'delete_account' => 'تصفية',
        'protected_account' => 'حساب رئيسي محمي',
        'contact_us' => 'تواصل معنا',
        'contact_phone' => '01011521135',
        'access_denied' => 'الوصول مرفوض',
        'access_denied_msg' => 'عذراً، لا توجد لديك صلاحيات كافية للوصول لهذه الصفحة. هذه الصفحة مقتصرة فقط على حسابات الإدارة العليا.',
        'return_dashboard' => '← العودة للوحة التحكم',
    ],
    'en' => [
        'site_title' => 'Admin Control Panel - Ahmed Hegazi Office',
        'brand_office' => 'Office of Mr.',
        'brand_name' => 'Ahmed Hegazi',
        'brand_desc' => 'International Legal Advisor',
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
        'chat_system' => 'Direct Messaging System',
        'my_balance' => 'Outstanding Balance',
        'my_cases' => 'My Cases',
        'send_message' => 'Send Message',
        'conversation' => 'Conversation',
        'new_messages' => 'New Messages',
        'select_contact_to_start' => 'Select a contact to start the conversation',
        'client_portal' => 'Client Dashboard',
        'awaiting_payment' => 'Awaiting Payment',
        'total_cases' => 'Total Cases',
        'delete_account' => 'Delete',
        'protected_account' => 'Protected Master Account',
        'contact_us' => 'Contact Us',
        'contact_phone' => '01011521135',
        'access_denied' => 'Access Denied',
        'access_denied_msg' => 'Sorry, you do not have sufficient permissions to access this page. This page is restricted to top-level administrative accounts only.',
        'return_dashboard' => '← Return to Dashboard',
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

if ($current_role !== 'super_admin' && $current_role !== 'admin' && $current_role !== 'lawyer' && $current_role !== 'assistant') {
    if ($current_role === 'client') {
        header("Location: client_portal.php");
        exit;
    } else {
        // بقية الأدوار أو الدخول غير المصرح
        http_response_code(403);
        header("HTTP/1.0 403 Forbidden");
        
        // تحديد اللغة للرسالة
        $error_lang = isset($_GET['lang']) ? $_GET['lang'] : 'ar';
        $error_title = $error_lang === 'ar' ? '🔒 صفحة محظورة - الوصول مرفوض' : '🔒 Access Denied - Forbidden';
        $error_code_text = $error_lang === 'ar' ? '⛔ الوصول مرفوض' : '⛔ Access Denied';
        $error_heading = $error_lang === 'ar' ? 'صفحة محظورة بالكامل' : 'Access Forbidden';
        $error_message = $error_lang === 'ar' 
            ? 'عذراً، لا توجد لديك صلاحيات كافية للوصول لهذه الصفحة.'
            : 'Sorry, you do not have sufficient permissions to access this page.';
        $error_back = $error_lang === 'ar' ? '← العودة للوحة التحكم' : '← Return to Dashboard';
        $error_footer = $error_lang === 'ar' 
            ? 'إذا كنت تعتقد أن هذا خطأ، يرجى التواصل مع الدعم الفني.'
            : 'If you believe this is an error, please contact technical support.';
        $error_dir = $error_lang === 'ar' ? 'rtl' : 'ltr';
    
    die("
    <!DOCTYPE html>
    <html lang='$error_lang' dir='$error_dir'>
    <head>
        <meta charset='UTF-8'>
        <meta name='viewport' content='width=device-width, initial-scale=1.0'>
        <title>$error_title</title>
        <style>
            * { margin: 0; padding: 0; }
            body { 
                background: linear-gradient(135deg, #09090b 0%, #1a1a2e 100%);
                color: #f4f4f5;
                font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
                display: flex;
                justify-content: center;
                align-items: center;
                min-height: 100vh;
                padding: 20px;
            }
            .error-container {
                background: #141419;
                border: 2px solid #ef4444;
                border-radius: 16px;
                padding: 50px 40px;
                text-align: center;
                max-width: 500px;
                box-shadow: 0 20px 60px rgba(239, 68, 68, 0.3);
                animation: slideIn 0.5s ease-out;
            }
            @keyframes slideIn {
                from { opacity: 0; transform: translateY(20px); }
                to { opacity: 1; transform: translateY(0); }
            }
            .error-code {
                font-size: 72px;
                color: #ef4444;
                font-weight: 900;
                margin-bottom: 20px;
            }
            h1 {
                font-size: 28px;
                margin-bottom: 20px;
                color: #f4f4f5;
            }
            p {
                font-size: 16px;
                color: #a1a1aa;
                line-height: 1.6;
                margin-bottom: 30px;
            }
            .security-badge {
                display: inline-block;
                background: rgba(239, 68, 68, 0.1);
                border: 1px solid #ef4444;
                color: #ef4444;
                padding: 12px 24px;
                border-radius: 8px;
                font-weight: 700;
                margin-bottom: 30px;
            }
            a {
                display: inline-block;
                background: #d4af37;
                color: #000;
                padding: 14px 32px;
                border-radius: 8px;
                text-decoration: none;
                font-weight: 800;
                transition: all 0.3s ease;
            }
            a:hover {
                background: #b48a1d;
                transform: translateY(-2px);
                box-shadow: 0 8px 20px rgba(212, 175, 55, 0.3);
            }
            .footer-text {
                margin-top: 30px;
                font-size: 12px;
                color: #71717a;
            }
        </style>
    </head>
    <body>
        <div class='error-container'>
            <div class='error-code'>403</div>
            <div class='security-badge'>$error_code_text</div>
            <h1>$error_heading</h1>
            <p>$error_message</p>
            <a href='dashboard.php?lang=$error_lang'>$error_back</a>
            <div class='footer-text'>$error_footer</div>
        </div>
    </body>
    </html>
    ");
    }
}

$message = '';
$error = '';

if (!file_exists('uploads')) {
    mkdir('uploads', 0777, true);
}

// --- [ أولاً: عمليات الحذف الفردية للمستندات ] ---
if (isset($_GET['delete_data'])) {
    $data_id = intval($_GET['delete_data']);
    
    // فقط Admin يمكنه الحذف
    if ($_SESSION['role'] !== 'admin' || $_SESSION['username'] !== 'admin') {
        $error = "🔒 صلاحية مرفوضة: فقط الأدمن يمكنه حذف البيانات.";
    } else {
        $stmt = $pdo->prepare("SELECT added_by, image_path FROM client_data WHERE id = ?");
        $stmt->execute([$data_id]);
        $data_row = $stmt->fetch();
        
        if ($data_row) {
            if ($data_row['image_path'] && file_exists($data_row['image_path'])) {
                unlink($data_row['image_path']);
            }
            $pdo->prepare("DELETE FROM client_data WHERE id = ?")->execute([$data_id]);
            $message = "تم حذف المستند بنجاح من الأرشيف.";
        }
    }
}

// --- [ ثانياً: لوجيك الإدارة (Admin فقط) ] ---
if ($current_role === 'admin') {
    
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
            // ✅ منع تعديل حسابات admin فقط
            if ($target_user['role'] === 'admin') {
                $error = "🔒 منع برمجي: لا يمكن تعديل بيانات حساب الأدمن.";
            }
            elseif (!empty($new_pass)) {
                $new_hashed = password_hash($new_pass, PASSWORD_BCRYPT);
                $pdo->prepare("UPDATE users SET password = ? WHERE id = ?")->execute([$new_hashed, $target_user_id]);
                $message = "✅ تم تحديث وتشفير كلمة مرور الحساب بنجاح.";
            }
        } else {
            $error = "❌ الحساب المطلوب غير موجود.";
        }
    }

    // 3. تصفية وحذف الحسابات (Admin فقط)
    if (isset($_GET['delete_user'])) {
        $delete_id = intval($_GET['delete_user']);
        
        if ($_SESSION['role'] === 'admin') {
            // حذف المرتبطات أولاً
            $pdo->prepare("DELETE FROM messages WHERE sender_id = ? OR receiver_id = ?")->execute([$delete_id, $delete_id]);
            $pdo->prepare("DELETE FROM client_data WHERE client_id = ? OR added_by = ?")->execute([$delete_id, $delete_id]);
            $pdo->prepare("DELETE FROM tasks WHERE assigned_to = ? OR created_by = ?")->execute([$delete_id, $delete_id]);
            $pdo->prepare("DELETE FROM reasons WHERE client_id = ? OR created_by = ?")->execute([$delete_id, $delete_id]);
            $pdo->prepare("DELETE FROM payments WHERE client_id = ?")->execute([$delete_id]);
            $pdo->prepare("DELETE FROM activity_logs WHERE user_id = ?")->execute([$delete_id]);
            $pdo->prepare("DELETE FROM password_resets WHERE user_id = ?")->execute([$delete_id]);
            $pdo->prepare("DELETE FROM login_sessions WHERE user_id = ?")->execute([$delete_id]);
            
            $pdo->prepare("DELETE FROM users WHERE id = ?")->execute([$delete_id]);
            $message = "✅ تم حذف الحساب بنجاح من النظام.";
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

// تغيير الباسورد للمساعد (مع التحقق من القديم)
if (isset($_POST['assistant_change_password'])) {
    $current_password = $_POST['current_password'] ?? '';
    $new_password = $_POST['new_password'] ?? '';
    $confirm_new = $_POST['confirm_new_password'] ?? '';
    
    $stmt = $pdo->prepare("SELECT password FROM users WHERE id = ?");
    $stmt->execute([$current_user_id]);
    $user = $stmt->fetch();
    
    if (!$user || !password_verify($current_password, $user['password'])) {
        $error = '❌ كلمة المرور الحالية غير صحيحة';
    } elseif (empty($new_password) || strlen($new_password) < 4) {
        $error = '❌ كلمة المرور الجديدة قصيرة جداً (الحد الأدنى 4 أحرف)';
    } elseif ($new_password !== $confirm_new) {
        $error = '❌ كلمة المرور الجديدة وتأكيدها غير متطابقين';
    } else {
        $new_hashed = password_hash($new_password, PASSWORD_BCRYPT);
        $pdo->prepare("UPDATE users SET password = ? WHERE id = ?")->execute([$new_hashed, $current_user_id]);
        $message = '✅ تم تغيير كلمة المرور بنجاح';
    }
}

// --- [ نظام الشات والتواصل ] ---
// إرسال رسالة جديدة
if (isset($_POST['send_message'])) {
    $receiver_id = intval($_POST['receiver_id']);
    $message_text = trim($_POST['message_text']);
    
    if (!empty($message_text) && $receiver_id > 0) {
        $pdo->prepare("INSERT INTO messages (sender_id, receiver_id, message) VALUES (?, ?, ?)")
            ->execute([$current_user_id, $receiver_id, $message_text]);
        $message = "تم إرسال الرسالة بنجاح.";
    }
}

// --- [ نظام إضافة الأسباب والرسوم ] ---
// Admin و Lawyers يمكنهم إضافة رسوم للموكلين
if (isset($_POST['add_reason']) && ($current_role === 'admin' || $current_role === 'lawyer')) {
    $client_id = intval($_POST['client_id']);
    $reason_title = trim($_POST['reason_title']);
    $reason_description = trim($_POST['reason_description']);
    $amount = floatval($_POST['amount']);
    $due_date = trim($_POST['due_date'] ?? '');

    if (!empty($reason_title) && !empty($reason_description) && $amount > 0 && $client_id > 0) {
        $pdo->prepare("INSERT INTO reasons (client_id, created_by, reason_title, reason_description, amount, due_date) VALUES (?, ?, ?, ?, ?, ?)")
            ->execute([$client_id, $current_user_id, $reason_title, $reason_description, $amount, $due_date ?: null]);
        
        // تحديث الرصيد المستحق للموكل
        $pdo->prepare("UPDATE users SET outstanding_balance = outstanding_balance + ? WHERE id = ?")
            ->execute([$amount, $client_id]);
        
        $message = "✅ تم إضافة الرسوم والسبب بنجاح.";
    } else {
        $error = "❌ يرجى ملء جميع الحقول بشكل صحيح.";
    }
}

// تحديد الرسائل كمقروءة
if (isset($_GET['mark_read'])) {
    $msg_id = intval($_GET['mark_read']);
    $pdo->prepare("UPDATE messages SET is_read = 1 WHERE id = ? AND receiver_id = ?")
        ->execute([$msg_id, $current_user_id]);
}
?>
<!DOCTYPE html>
<html lang="<?= $lang ?>" dir="<?= $lang === 'ar' ? 'rtl' : 'ltr' ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= t('site_title') ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@400;600;700;800&family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <link rel="stylesheet" href="global.css">
</head>
<body>

<div class="main-portal-container">
    
    <!-- ===== القائمة الجانبية ===== -->
<?php include 'sidebar.php'; ?>

    <!-- ===== المحتوى الرئيسي ===== -->
    <main class="main-content">
        
        <!-- الشريط العلوي -->
        <div class="top-header">
            <div class="top-header-right">
                <div>
                    <div class="greeting">مرحباً، <?= htmlspecialchars($current_name) ?></div>
                    <div class="greeting-sub"><?= $lang === 'ar' ? 'نظام إدارة القضايا والمحاماة' : 'Case Management System' ?></div>
                </div>
            </div>
            <div class="header-actions">
                <div class="user-widget">
                    <div class="user-avatar"><?= mb_substr($current_name, 0, 2) ?></div>
                    <div class="user-details">
                        <div class="name"><?= htmlspecialchars($current_name) ?></div>
                        <span class="role-badge"><?= $current_role === 'admin' ? 'مدير النظام' : ($current_role === 'lawyer' ? 'محامي' : ($current_role === 'assistant' ? 'مساعد' : 'موكل')) ?></span>
                    </div>
                </div>
            </div>
        </div>

        <!-- علامات التبويب الداخلية -->
        <div class="content-tabs">
            <?php if ($current_role === 'admin' || $current_role === 'lawyer'): ?>
            <button class="content-tab active" onclick="showDashboardTab('tab-dashboard-home')"><i class="fa-solid fa-chart-pie"></i> الرئيسية</button>
            <button class="content-tab" onclick="showDashboardTab('tab-reasons')"><i class="fa-solid fa-file-invoice-dollar"></i> الرسوم</button>
            <button class="content-tab" onclick="showDashboardTab('tab-chat')"><i class="fa-solid fa-comments"></i> المحادثات</button>
            <?php elseif ($current_role === 'assistant'): ?>
            <button class="content-tab active" onclick="showDashboardTab('tab-dashboard-home')"><i class="fa-solid fa-chart-simple"></i> الرئيسية</button>
            <button class="content-tab" onclick="showDashboardTab('tab-chat')"><i class="fa-solid fa-comments"></i> المحادثات</button>
            <?php endif; ?>
        </div>

        <div class="content-area">

    <?php if($message): ?> <div class="alert alert-success"><?= htmlspecialchars($message) ?></div> <?php endif; ?>
    <?php if($error): ?> <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div> <?php endif; ?>

<!-- ========== [ الصفحة الرئيسية - Dashboard Home ] ========== -->
<div id="tab-dashboard-home" class="tab-content active">

    <?php if ($current_role === 'assistant'): ?>
    <!-- ===== لوحة المساعد ===== -->
    <div class="panel-card">
        <div class="panel-title"><h3>👨‍💼 <?= $lang === 'ar' ? 'لوحة تحكم المساعد' : 'Assistant Dashboard' ?></h3></div>
        <div class="stats-row">
            <div class="card-stat featured">
                <div class="stat-icon"><i class="fa-solid fa-scale-balanced"></i></div>
                <span class="stat-label">📋 <?= $lang === 'ar' ? 'إجمالي القضايا' : 'Total Cases' ?></span>
                <span class="stat-number"><?= $pdo->query("SELECT COUNT(*) FROM client_data")->fetchColumn() ?></span>
                <span class="stat-footer"><?= $lang === 'ar' ? 'جميع القضايا المسجلة' : 'All registered cases' ?></span>
            </div>
            <div class="card-stat">
                <div class="stat-icon"><i class="fa-solid fa-check-circle"></i></div>
                <span class="stat-label">✅ <?= $lang === 'ar' ? 'مهامي المسندة' : 'My Assigned Tasks' ?></span>
                <span class="stat-number"><?php $t = $pdo->prepare("SELECT COUNT(*) FROM tasks WHERE assigned_to = ?"); $t->execute([$current_user_id]); echo $t->fetchColumn(); ?></span>
                <span class="stat-footer"><?= $lang === 'ar' ? 'المهام الموكلة إليك' : 'Tasks assigned to you' ?></span>
            </div>
            <div class="card-stat">
                <div class="stat-icon"><i class="fa-solid fa-file-lines"></i></div>
                <span class="stat-label">📄 <?= $lang === 'ar' ? 'المستندات المرفوعة' : 'Uploaded Documents' ?></span>
                <span class="stat-number"><?= $pdo->query("SELECT COUNT(*) FROM documents WHERE visible_to_assistants = 1")->fetchColumn() ?></span>
                <span class="stat-footer"><?= $lang === 'ar' ? 'المستندات المسموح لك برؤيتها' : 'Documents visible to you' ?></span>
            </div>
            <div class="card-stat">
                <div class="stat-icon"><i class="fa-solid fa-users"></i></div>
                <span class="stat-label">👥 <?= $lang === 'ar' ? 'الموكلون' : 'Clients' ?></span>
                <span class="stat-number"><?= $pdo->query("SELECT COUNT(*) FROM users WHERE role = 'client'")->fetchColumn() ?></span>
                <span class="stat-footer"><?= $lang === 'ar' ? 'إجمالي الموكلين' : 'Total clients' ?></span>
            </div>
        </div>
    </div>



    <?php else: ?>
    <!-- ===== لوحة الإدارة - Admin / Lawyer Donezo Dashboard ===== -->

    <div class="view-title-group">
        <h2>لوحة التحكم</h2>
        <p>تابع ونظم كافة شؤون مكتبك القانوني بمظهر عصري وفعال.</p>
    </div>

    <?php
    // إحصائيات حقيقية من قاعدة البيانات
    $total_cases = $pdo->query("SELECT COUNT(*) FROM client_data")->fetchColumn();
    $active_cases = $pdo->query("SELECT COUNT(*) FROM client_data WHERE status = 'active' OR status IS NULL")->fetchColumn();
    $archived_cases = $pdo->query("SELECT COUNT(*) FROM client_data WHERE status = 'archived'")->fetchColumn();
    $total_clients = $pdo->query("SELECT COUNT(*) FROM users WHERE role = 'client'")->fetchColumn();
    $total_docs = $pdo->query("SELECT COUNT(*) FROM documents")->fetchColumn();
    $total_tasks = $pdo->query("SELECT COUNT(*) FROM tasks")->fetchColumn();
    $pending_tasks = $pdo->query("SELECT COUNT(*) FROM tasks WHERE status != 'completed' OR status IS NULL")->fetchColumn();
    $total_users = $pdo->query("SELECT COUNT(*) FROM users")->fetchColumn();
    ?>

    <!-- كروت الإحصائيات العصرية -->
    <div class="stats-row">
        <div class="card-stat featured">
            <div class="stat-icon"><i class="fa-solid fa-scale-balanced"></i></div>
            <span class="stat-label">إجمالي القضايا</span>
            <span class="stat-number"><?= $total_cases ?></span>
            <span class="stat-footer">▲ إجمالي القضايا المسجلة في النظام</span>
        </div>
        <div class="card-stat">
            <div class="stat-icon"><i class="fa-solid fa-check-circle"></i></div>
            <span class="stat-label">القضايا النشطة</span>
            <span class="stat-number"><?= $active_cases ?></span>
            <span class="stat-footer">✓ قيد العمل عليها حالياً</span>
        </div>
        <div class="card-stat">
            <div class="stat-icon"><i class="fa-solid fa-archive"></i></div>
            <span class="stat-label">القضايا المؤرشفة</span>
            <span class="stat-number"><?= $archived_cases ?></span>
            <span class="stat-footer">📦 تم أرشفتها وإغلاقها</span>
        </div>
        <div class="card-stat">
            <div class="stat-icon"><i class="fa-solid fa-users"></i></div>
            <span class="stat-label">الموكلون</span>
            <span class="stat-number"><?= $total_clients ?></span>
            <span class="stat-footer">👤 إجمالي الموكلين المسجلين</span>
        </div>
    </div>

    <!-- الشبكة المزدوجة -->
    <div class="dashboard-grid">

        <div style="display:flex;flex-direction:column;gap:22px;">

            <!-- شارت الأعمدة البيضاوي -->
            <div class="panel-card">
                <div class="panel-title">
                    <h3>تحليلات القضايا الأسبوعية</h3>
                    <span>هذا الأسبوع</span>
                </div>
                <div class="chart-bars">
                    <div class="chart-bar-wrapper"><div class="chart-bar" style="height:110px;"></div><span class="chart-bar-label">ح</span></div>
                    <div class="chart-bar-wrapper active"><div class="chart-bar" style="height:150px;"></div><span class="chart-bar-label">ن</span></div>
                    <div class="chart-bar-wrapper"><div class="chart-bar" style="height:80px;"></div><span class="chart-bar-label">ث</span></div>
                    <div class="chart-bar-wrapper"><div class="chart-bar" style="height:140px;"></div><span class="chart-bar-label">ر</span></div>
                    <div class="chart-bar-wrapper"><div class="chart-bar" style="height:100px;"></div><span class="chart-bar-label">خ</span></div>
                    <div class="chart-bar-wrapper"><div class="chart-bar" style="height:60px;"></div><span class="chart-bar-label">ج</span></div>
                    <div class="chart-bar-wrapper"><div class="chart-bar" style="height:130px;"></div><span class="chart-bar-label">س</span></div>
                </div>
            </div>

            <!-- فريق العمل -->
            <div class="panel-card">
                <div class="panel-title">
                    <h3>فريق العمل</h3>
                    <a href="add_user.php" class="btn-action-sm"><i class="fa-solid fa-plus"></i> إضافة</a>
                </div>
                <?php
                $team = $pdo->query("SELECT id, full_name, role, username FROM users WHERE role IN ('admin','lawyer','assistant') ORDER BY role, full_name LIMIT 5")->fetchAll();
                $colors = ['c1','c2','c3','c4','c5'];
                $ci = 0;
                foreach ($team as $member):
                    $role_label = $member['role'] === 'admin' ? 'مدير' : ($member['role'] === 'lawyer' ? 'محامي' : 'مساعد');
                    $initials = mb_substr($member['full_name'], 0, 2);
                ?>
                <div class="list-item">
                    <div class="list-item-left">
                        <div class="list-avatar <?= $colors[$ci++ % 5] ?>"><?= $initials ?></div>
                        <div class="list-text">
                            <div class="title"><?= htmlspecialchars($member['full_name']) ?></div>
                            <div class="sub"><?= $role_label ?></div>
                        </div>
                    </div>
                    <span class="status-tag done">متصل</span>
                </div>
                <?php endforeach; ?>
            </div>

        </div>

        <div style="display:flex;flex-direction:column;gap:22px;">

            <!-- نسبة الإنجاز -->
            <div class="panel-card">
                <div class="panel-title"><h3>معدل الإنجاز العام</h3></div>
                <div class="progress-circle-wrap">
                    <div class="progress-circle">
                        <div class="progress-text">
                            <?php $pct = $total_cases > 0 ? round(($archived_cases / $total_cases) * 100) : 0; ?>
                            <h2><?= $pct ?>%</h2>
                            <p>ملفات منجزة</p>
                        </div>
                    </div>
                    <p style="text-align:center;">تم تحقيق أهداف التقويم المقررة لهذا الأسبوع بنجاح.</p>
                </div>
            </div>

        </div>
    </div>

    <!-- قسم المهام الأخيرة -->
    <div class="panel-card">
        <div class="panel-title">
            <h3>📋 أحدث المهام</h3>
            <a href="tasks.php" class="btn-action-sm">عرض الكل</a>
        </div>
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>المهمة</th>
                        <th>مسندة إلى</th>
                        <th>الحالة</th>
                        <th>التاريخ</th>
                    </tr>
                </thead>
                <tbody>
                    <?php
                    $recent_tasks = $pdo->query("SELECT t.*, u.full_name as assignee FROM tasks t LEFT JOIN users u ON t.assigned_to = u.id ORDER BY t.created_at DESC LIMIT 5")->fetchAll();
                    foreach ($recent_tasks as $task):
                        $st = $task['status'] === 'completed' ? 'done' : ($task['status'] === 'in_progress' ? 'progress' : 'pending');
                        $sl = $task['status'] === 'completed' ? 'مكتمل' : ($task['status'] === 'in_progress' ? 'قيد التنفيذ' : 'معلق');
                    ?>
                    <tr>
                        <td><?= htmlspecialchars($task['title']) ?></td>
                        <td><?= htmlspecialchars($task['assignee'] ?? '-') ?></td>
                        <td><span class="status-tag <?= $st ?>"><?= $sl ?></span></td>
                        <td><?= date('Y-m-d', strtotime($task['created_at'])) ?></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>

    <?php endif; ?>
</div>

    <!-- ========== [ نظام إضافة الأسباب والرسوم - للـ Admin و Lawyers ] ========== -->
    <?php if ($current_role === 'admin' || $current_role === 'lawyer'): ?>
    <div id="tab-reasons" class="tab-content">
        <div class="panel-card">
            <div class="panel-title"><h3>💳 <?= $lang === 'ar' ? 'إضافة رسوم وأسباب مديونية' : 'Add Fees & Reasons' ?></h3></div>
            
            <form action="dashboard.php" method="POST" class="card">
                
                <div class="form-grid-2">
                    <div class="form-group">
                        <label>👤 <?= $lang === 'ar' ? 'اختر الموكل' : 'Select Client' ?></label>
                        <select name="client_id" class="form-control" required>
                            <option value="">-- <?= $lang === 'ar' ? 'اختر موكل' : 'Select a client' ?> --</option>
                            <?php
                            $clients = $pdo->query("SELECT id, full_name, username FROM users WHERE role = 'client' ORDER BY full_name");
                            foreach ($clients->fetchAll() as $client):
                            ?>
                                <option value="<?= $client['id'] ?>">👤 <?= htmlspecialchars($client['full_name']) ?> (@<?= htmlspecialchars($client['username']) ?>)</option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="form-group">
                        <label>💰 <?= $lang === 'ar' ? 'المبلغ (ج.م)' : 'Amount (EGP)' ?></label>
                        <input type="number" name="amount" step="0.01" min="0" class="form-control" required placeholder="0.00">
                    </div>

                    <div class="form-group">
                        <label>📅 <?= $lang === 'ar' ? 'موعد الاستحقاق (اختياري)' : 'Due Date (Optional)' ?></label>
                        <input type="date" name="due_date" class="form-control">
                    </div>
                </div>

                <div class="form-group">
                    <label>📌 <?= $lang === 'ar' ? 'عنوان السبب' : 'Reason Title' ?></label>
                    <input type="text" name="reason_title" class="form-control" required placeholder="مثال: استشارة قانونية، أتعاب قضية، إلخ...">
                </div>

                <div class="form-group">
                    <label>📝 <?= $lang === 'ar' ? 'وصف مفصّل للسبب' : 'Detailed Description' ?></label>
                    <textarea name="reason_description" rows="4" class="form-control" required placeholder="اشرح بالتفصيل سبب هذه الرسوم..."></textarea>
                </div>

                <button type="submit" name="add_reason" class="btn-submit" style="width:100%">
                    ✅ <?= $lang === 'ar' ? 'إضافة الرسوم والسبب' : 'Add Fee & Reason' ?>
                </button>
            </form>

            <!-- عرض الأسباب المضافة -->
            <h4 class="section-heading">
                📋 <?= $lang === 'ar' ? 'الرسوم والأسباب المضافة' : 'Added Fees & Reasons' ?>
            </h4>

            <?php
            if ($current_role === 'admin') {
                $all_reasons = $pdo->prepare("SELECT r.*, u.full_name as client_name FROM reasons r 
                                             JOIN users u ON r.client_id = u.id 
                                             ORDER BY r.created_at DESC");
                $all_reasons->execute();
            } else if ($current_role === 'lawyer') {
                $all_reasons = $pdo->prepare("SELECT r.*, u.full_name as client_name FROM reasons r 
                                             JOIN users u ON r.client_id = u.id 
                                             WHERE r.created_by = ?
                                             ORDER BY r.created_at DESC");
                $all_reasons->execute([$current_user_id]);
            }
            $reasons_list = $all_reasons->fetchAll();

            if(count($reasons_list) > 0):
            ?>
                <div class="reasons-grid">
                    <?php foreach($reasons_list as $r): ?>
                        <div class="reason-card">
                            <div class="reason-card-top">
                                <div>
                                    <h4><?= htmlspecialchars($r['reason_title']) ?></h4>
                                    <p>👤 <?= htmlspecialchars($r['client_name']) ?></p>
                                </div>
                                <div class="reason-amount">
                                    <div><?= number_format($r['amount'], 2) ?> ج.م</div>
                                    <small><?= date('Y-m-d', strtotime($r['created_at'])) ?></small>
                                </div>
                            </div>
                            <p class="reason-desc"><strong>السبب التفصيلي:</strong> <?= htmlspecialchars($r['reason_description']) ?></p>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <p class="empty-state"><?= $lang === 'ar' ? 'لا توجد رسوم مضافة بعد' : 'No fees added yet' ?></p>
            <?php endif; ?>
        </div>
    </div>
    <?php endif; ?>

    <!-- ========== [ نظام التواصل المباشر - Inbox Chat ] ========== -->
    <div id="tab-chat" class="tab-content">
        <div class="panel-card">
            <div class="panel-title"><h3>💬 <?= $lang === 'ar' ? 'صندوق المحادثات' : 'Inbox' ?></h3></div>
            
            <div class="chat-layout">
                <!-- القائمة الجانبية لجهات الاتصال -->
                <div class="chat-sidebar-panel">
                    <div class="chat-search-header">
                        <input type="text" class="form-control" placeholder="🔍 <?= $lang === 'ar' ? 'بحث في المحادثات...' : 'Search conversations...' ?>">
                    </div>
                    <div class="chat-contacts">
                        <?php
                        // تحديد جهات الاتصال حسب الدور
                        if ($current_role === 'assistant' || $current_role === 'lawyer' || $current_role === 'client') {
                            $inbox_contacts = $pdo->query("SELECT id, full_name, username, role FROM users WHERE role = 'admin' ORDER BY full_name")->fetchAll();
                        } else {
                            $inbox_contacts = $pdo->query("SELECT id, full_name, username, role FROM users WHERE role IN ('client','lawyer','assistant') ORDER BY FIELD(role,'client','lawyer','assistant'), full_name")->fetchAll();
                        }
                        foreach ($inbox_contacts as $ic):
                            $unread = $pdo->prepare("SELECT COUNT(*) as cnt FROM messages WHERE sender_id = ? AND receiver_id = ? AND is_read = 0");
                            $unread->execute([$ic['id'], $current_user_id]);
                            $unread_count = $unread->fetch()['cnt'];
                            $initials = mb_substr($ic['full_name'], 0, 2);
                            $rc = 'c' . (($ic['id'] % 5) + 1);
                            $role_label = $ic['role'] === 'lawyer' ? 'مساعد' : ($ic['role'] === 'assistant' ? 'مساعد إداري' : 'موكل');
                        ?>
                            <div class="chat-contact" onclick="selectChat(<?= $ic['id'] ?>, '<?= htmlspecialchars($ic['full_name'], ENT_QUOTES) ?>')">
                                <div class="list-avatar <?= $rc ?>"><?= $initials ?></div>
                                <div style="flex:1">
                                    <div><?= htmlspecialchars($ic['full_name'])?></div>
                                    <div style="font-size:11px"><?= $role_label ?></div>
                                </div>
                                <?php if ($unread_count > 0): ?>
                                    <span class="chat-unread-badge"><?= $unread_count ?></span>
                                <?php endif; ?>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
                
                <!-- نافذة المحادثة -->
                <div class="chat-main-panel">
                    <div id="chat-box" class="chat-msgs">
                        <div class="chat-empty-state">
                            <div class="chat-empty-icon">💬</div>
                            <p><?= $lang === 'ar' ? 'اختر جهة اتصال من القائمة لعرض المحادثة' : 'Select a contact to view conversation' ?></p>
                        </div>
                    </div>
                    
                    <div style="display:none;" id="reply-section">
                        <form action="dashboard.php" method="POST" class="chat-input-row">
                            <input type="hidden" name="receiver_id" id="receiver_id" value="">
                            <input type="text" name="message_text" id="message_text" required placeholder="<?= $lang === 'ar' ? 'اكتب رسالتك...' : 'Type your message...' ?>">
                            <button type="submit" name="send_message" class="chat-send-btn"><i class="fa-regular fa-paper-plane"></i></button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- ========== [ لوحة تحكم العميل - المالية والحالات ] ========== -->
    <?php if ($current_role === 'client'): ?>
    <div id="tab-client-portal" class="tab-content">
        <div class="stats-row">
            <div class="card-stat featured">
                <div class="stat-icon"><i class="fa-solid fa-wallet"></i></div>
                <span class="stat-label"><?= t('my_balance') ?></span>
                <span class="stat-number">
                    <?php
                    $stmt = $pdo->prepare("SELECT outstanding_balance FROM users WHERE id = ?");
                    $stmt->execute([$current_user_id]);
                    $bal = $stmt->fetch()['outstanding_balance'] ?? 0;
                    echo number_format($bal, 2);
                    ?>
                </span>
                <span class="stat-footer"><?= t('awaiting_payment') ?? 'في انتظار الدفع' ?></span>
            </div>
            <div class="card-stat">
                <div class="stat-icon"><i class="fa-solid fa-folder-open"></i></div>
                <span class="stat-label"><?= t('my_cases') ?></span>
                <span class="stat-number">
                    <?php
                    $count_stmt = $pdo->prepare("SELECT COUNT(*) as cnt FROM client_data WHERE client_id = ?");
                    $count_stmt->execute([$current_user_id]);
                    echo $count_stmt->fetch()['cnt'];
                    ?>
                </span>
                <span class="stat-footer"><?= t('total_cases') ?? 'إجمالي الحالات' ?></span>
            </div>
        </div>

        <div class="panel-card">
            <div class="panel-title"><h3><?= t('my_cases') ?></h3></div>
            <div class="table-wrap">
                <table>
                    <thead>
                        <tr>
                            <th><?= t('title') ?></th>
                            <th><?= t('details') ?></th>
                            <th><?= t('created_at') ?></th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        $my_cases = $pdo->prepare("SELECT * FROM client_data WHERE client_id = ? ORDER BY created_at DESC");
                        $my_cases->execute([$current_user_id]);
                        foreach ($my_cases->fetchAll() as $case):
                        ?>
                        <tr>
                            <td><?= htmlspecialchars($case['title']) ?></td>
                            <td><?= htmlspecialchars(mb_substr($case['details'], 0, 50)) ?>...</td>
                            <td><?= date('Y-m-d', strtotime($case['created_at'])) ?></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

        <div id="tab-cases" class="tab-content">
            <div class="panel-card">
                <div class="panel-title"><h3><?= t('general_archive') ?></h3></div>
                <?php
                // الأدمن يرى جميع القضايا، المحامي يرى قضايا موكليه فقط، الموكل يرى قضاياه فقط
                if ($current_role === 'admin') {
                    $all_data = $pdo->query("SELECT cd.*, u.full_name FROM client_data cd JOIN users u ON cd.client_id = u.id ORDER BY cd.created_at DESC")->fetchAll();
                } else if ($current_role === 'lawyer') {
                    $all_data = $pdo->prepare("SELECT cd.*, u.full_name FROM client_data cd JOIN users u ON cd.client_id = u.id WHERE cd.added_by = ? ORDER BY cd.created_at DESC");
                    $all_data->execute([$current_user_id]);
                    $all_data = $all_data->fetchAll();
                } else if ($current_role === 'client') {
                    $all_data = $pdo->prepare("SELECT cd.*, u.full_name FROM client_data cd JOIN users u ON cd.client_id = u.id WHERE cd.client_id = ? ORDER BY cd.created_at DESC");
                    $all_data->execute([$current_user_id]);
                    $all_data = $all_data->fetchAll();
                } else {
                    $all_data = [];
                }
                foreach ($all_data as $data):
                ?>
                    <div class="case-box">
                        <h4><?= t('full_name') ?>: <?= htmlspecialchars($data['full_name']) ?> | <?= htmlspecialchars($data['title']) ?></h4>
                        <p style="white-space: pre-line;"><?= htmlspecialchars($data['details']) ?></p>
                        <small><?= $data['created_at'] ?></small>
                        <?php if ($current_role === 'admin' && $data['added_by'] == $current_user_id): ?>
                            <a href="dashboard.php?delete_data=<?= $data['id'] ?>&lang=<?= $lang ?>" class="del-case-btn">✕ حذف</a>
                        <?php endif; ?>
                        <?php if ($data['image_path']): ?><img src="<?= htmlspecialchars($data['image_path']) ?>"><?php endif; ?>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>

        <div id="tab-add-data" class="tab-content">
            <div class="panel-card">
                <div class="panel-title"><h3><?= t('add_documents') ?></h3></div>
                <form action="dashboard.php" method="POST" enctype="multipart/form-data">
                    <div class="form-group">
                        <label><?= t('full_name') ?></label>
                        <select name="client_id" class="form-control" required>
                            <option value="">-- اختر الموكل --</option>
                            <?php
                            $clients = $pdo->query("SELECT id, full_name FROM users WHERE role = 'client'")->fetchAll();
                            foreach ($clients as $c):
                            ?>
                                <option value="<?= $c['id'] ?>"><?= htmlspecialchars($c['full_name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>العنوان</label>
                        <input type="text" name="title" class="form-control" required>
                    </div>
                    <div class="form-group">
                        <label>التفاصيل</label>
                        <textarea name="details" rows="4" class="form-control" required></textarea>
                    </div>
                    <div class="form-group">
                        <label>صورة</label>
                        <input type="file" name="image" accept="image/*" class="form-control">
                    </div>
                    <button type="submit" name="add_case_data_lawyer" class="btn-submit">حفظ</button>
                </form>
            </div>
        </div>

        <?php if ($current_role === 'admin'): ?>
        <div id="tab-admin-documents" class="tab-content">
            <div class="panel-card">
                <div class="panel-title"><h3>📁 <?= $lang === 'ar' ? 'المستندات والصور' : 'Documents & Images' ?></h3></div>
                
                <!-- شريط البحث -->
                    <div class="card" style="padding:14px;">
                    <form action="dashboard.php" method="POST" class="flex-row">
                        <input type="hidden" name="search_documents" value="1">
                        <input type="text" name="search_client" class="form-control" placeholder="<?= $lang === 'ar' ? 'ابحث عن اسم الموكل...' : 'Search client name...' ?>">
                        <button type="submit" class="btn-submit">🔍 <?= $lang === 'ar' ? 'بحث' : 'Search' ?></button>
                    </form>
                </div>

                <?php
                $search_query = '';
                $all_documents = [];
                
                if ($current_role === 'admin') {
                    // معالجة البحث
                    if (isset($_POST['search_documents']) && !empty($_POST['search_client'])) {
                        $search_query = trim($_POST['search_client']);
                        $stmt = $pdo->prepare("SELECT cd.*, u.full_name, u.phone FROM client_data cd 
                                             JOIN users u ON cd.client_id = u.id 
                                             WHERE u.full_name LIKE ? OR u.phone LIKE ?
                                             ORDER BY u.full_name ASC, cd.created_at DESC");
                        $stmt->execute(["%$search_query%", "%$search_query%"]);
                        $all_documents = $stmt->fetchAll();
                    } else {
                        // عرض جميع المستندات
                        $stmt = $pdo->query("SELECT cd.*, u.full_name, u.phone FROM client_data cd 
                                           JOIN users u ON cd.client_id = u.id 
                                           ORDER BY u.full_name ASC, cd.created_at DESC");
                        $all_documents = $stmt->fetchAll();
                    }
                }
                ?>

                <?php if (count($all_documents) > 0): ?>
                    <div class="archive-grid">
                        <?php foreach ($all_documents as $doc): ?>
                            <div class="archive-card">
                                <div class="archive-card-header">
                                    <h4>👤 <?= htmlspecialchars($doc['full_name']) ?></h4>
                                    <small>📱 <?= htmlspecialchars($doc['phone']) ?></small>
                                </div>
                                <div class="archive-card-body">
                                    <h5>📄 <?= htmlspecialchars($doc['title']) ?></h5>
                                    <p><?= htmlspecialchars(mb_substr($doc['details'], 0, 100)) ?>...</p>
                                </div>
                                <?php if ($doc['image_path']): ?>
                                    <div class="archive-card-img">
                                        <img src="<?= htmlspecialchars($doc['image_path']) ?>" alt="Document">
                                    </div>
                                <?php endif; ?>
                                <div class="archive-card-footer">📅 <?= date('Y-m-d H:i', strtotime($doc['created_at'])) ?></div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php else: ?>
                    <div class="empty-state">
                        <div class="empty-state-icon">📁</div>
                        <p><?= $lang === 'ar' ? 'لا توجد مستندات' : 'No documents found' ?></p>
                        <?php if ($search_query): ?><p style="font-size:12px;">للبحث عن "<?= htmlspecialchars($search_query) ?>"</p><?php endif; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
        <?php endif; ?>

        <div id="tab-users" class="tab-content">
            <div class="panel-card">
                <div class="panel-title"><h3><?= t('create_new_account') ?></h3></div>
                <form action="dashboard.php" method="POST" class="form-width-lg">
                    <div class="form-grid-2">
                        <div class="form-group">
                            <label><?= t('full_name_label') ?></label>
                            <input type="text" name="full_name" class="form-control" required>
                        </div>
                        <div class="form-group">
                            <label><?= t('username_label') ?></label>
                            <input type="text" name="username" class="form-control" required>
                        </div>
                        <div class="form-group">
                            <label><?= t('phone') ?></label>
                            <input type="tel" name="phone" class="form-control">
                        </div>
                        <div class="form-group">
                            <label><?= t('email') ?></label>
                            <input type="email" name="email" class="form-control">
                        </div>
                        <div class="form-group">
                            <label><?= t('password_label') ?></label>
                            <input type="password" name="password" class="form-control" required>
                        </div>
                        <div class="form-group">
                            <label><?= t('role_label') ?></label>
                            <select name="role" class="form-control" required>
                                <option value="client"><?= t('role_client') ?></option>
                                <option value="lawyer"><?= t('role_lawyer') ?></option>
                            </select>
                        </div>
                    </div>
                    <button type="submit" name="add_client" class="btn-submit"><?= t('create_account_btn') ?></button>
                </form>
            </div>

            <div class="panel-card">
                <div class="panel-title"><h3><?= t('reset_password') ?></h3></div>
                <form action="dashboard.php" method="POST" class="form-width-sm">
                    <div class="form-group">
                        <label><?= t('select_user') ?></label>
                        <select name="target_user_id" class="form-control" required>
                            <option value=""><?= t('choose_user') ?></option>
                            <?php
                            $all_u = $pdo->query("SELECT id, full_name, username, phone, email, role FROM users ORDER BY created_at DESC")->fetchAll();
                            foreach ($all_u as $u_row):
                            ?>
                                <option value="<?= $u_row['id'] ?>"><?= htmlspecialchars($u_row['full_name']) ?> (<?= htmlspecialchars($u_row['username']) ?>)</option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label><?= t('new_password_label') ?></label>
                        <input type="password" name="new_user_password" class="form-control" required>
                    </div>
                    <button type="submit" name="reset_user_password" class="btn-submit"><?= t('reset_password_btn') ?></button>
                </form>
            </div>

            <div class="panel-card">
                <div class="panel-title"><h3><?= t('accounts_table') ?></h3></div>
                <div class="table-wrap">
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
                        // عرض جميع المستخدمين بما فيهم admin (الآن يتم تضمين جميع الحسابات)
                        $visible_users = $pdo->query("SELECT id, full_name, username, phone, email, role FROM users ORDER BY created_at DESC")->fetchAll();
                        
                        foreach ($visible_users as $u):
                            // تحديد ما إذا كان حساب admin الأساسي
                            $is_admin_account = $u['username'] === 'admin';
                            
                            // حساب سلطة الحذف:
                            // - الأدمن يمكنه حذف أي حساب ما عدا حسابه الخاص (admin)
                            $can_delete = false;
                            
                            if ($current_role === 'admin' && $_SESSION['username'] === 'admin') {
                                // الأدمن الأساسي يمكنه حذف كل الحسابات ما عدا حسابه نفسه
                                $can_delete = ($u['username'] !== 'admin');
                            }
                            
                            $action_html = '';

                            // عرض حالة الحسابات المحمية (admin فقط)
                            if ($is_admin_account) {
                                $action_html = '<span class="badge-protected">🔐 ' . t('protected_account') . '</span>';
                            } else {
                                $action_html = '<div class="action-cell">';
                                $action_html .= '<a href="dashboard.php?user_id=' . $u['id'] . '&lang=' . $lang . '#reset-pwd" class="btn-outline">' . t('change_password') . '</a>';
                                if ($can_delete) {
                                    $action_html .= '<a href="dashboard.php?delete_user=' . $u['id'] . '&lang=' . $lang . '" class="btn-danger-sm" onclick="return confirm(\'تأكيد الحذف؟\')">' . t('delete_account') . '</a>';
                                }
                                $action_html .= '</div>';
                            }
                        ?>
                        <tr>
                            <td><strong><?= htmlspecialchars($u['full_name']) ?></strong></td>
                            <td><code><?= htmlspecialchars($u['username']) ?></code></td>
                            <td><?= htmlspecialchars($u['phone'] ?: '-') ?></td>
                            <td><?= htmlspecialchars($u['email'] ?? '-') ?></td>
                            <td><?= $action_html ?></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
                </div><!-- end table-wrap -->
            </div>
        </div>

        <div id="tab-tasks" class="tab-content">
            <div class="panel-card">
                <div class="panel-title"><h3><?= t('tasks_assignments') ?></h3></div>
                <form action="dashboard.php" method="POST" class="form-width-md">
                    <div class="form-group">
                        <label>👤 اختار موظفاً</label>
                        <select name="assigned_to" class="form-control" required>
                            <option value="">-- اختر موظفاً --</option>
                            <?php
                            $staff = $pdo->query("SELECT id, full_name, role FROM users WHERE role IN ('lawyer', 'admin') ORDER BY full_name")->fetchAll();
                            foreach ($staff as $s):
                            ?>
                                <option value="<?= $s['id'] ?>"><?= htmlspecialchars($s['full_name']) ?> (<?= $s['role'] === 'lawyer' ? 'محامي' : 'مسؤول' ?>)</option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>📌 المهمة</label>
                        <input type="text" name="title" class="form-control" required>
                    </div>
                    <div class="form-group">
                        <label>📄 الوصف</label>
                        <textarea name="description" rows="3" class="form-control" required></textarea>
                    </div>
                    <button type="submit" name="add_task" class="btn-submit">✅ إرسال</button>
                </form>
            </div>
        </div>

        <div id="tab-payments" class="tab-content">
            <div class="panel-card">
                <div class="panel-title"><h3><?= t('financial') ?></h3></div>
                <form action="dashboard.php" method="POST" class="form-width-sm">
                    <div class="form-group">
                        <label><?= t('financial') ?></label>
                        <select name="client_id" class="form-control" required>
                            <?php foreach ($clients as $c): ?>
                                <option value="<?= $c['id'] ?>"><?= htmlspecialchars($c['full_name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>المبلغ</label>
                        <input type="number" step="0.01" name="amount" class="form-control" required>
                    </div>
                    <div class="form-group">
                        <label>الملاحظات</label>
                        <input type="text" name="notes" class="form-control">
                    </div>
                    <button type="submit" name="add_payment" class="btn-submit">حفظ</button>
                </form>
            </div>
        </div>

    <?php else: ?>
        <div id="client-archive" class="tab-content">
            <div class="panel-card">
                <div class="panel-title"><h3><?= t('my_archive') ?></h3></div>
                <?php
                $stmt = $pdo->prepare("SELECT * FROM client_data WHERE client_id = ? ORDER BY created_at DESC");
                $stmt->execute([$current_user_id]);
                $my_data = $stmt->fetchAll();
                foreach ($my_data as $data):
                ?>
                    <div class="case-box">
                        <h4><?= htmlspecialchars($data['title']) ?></h4>
                        <p style="white-space: pre-line;"><?= htmlspecialchars($data['details']) ?></p>
                        <small><?= $data['created_at'] ?></small>
                        <?php if ($data['image_path']): ?><img src="<?= htmlspecialchars($data['image_path']) ?>"><?php endif; ?>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>

        <div id="client-upload" class="tab-content">
            <div class="panel-card">
                <div class="panel-title"><h3><?= t('upload_documents') ?></h3></div>
                <form action="dashboard.php" method="POST" enctype="multipart/form-data">
                    <div class="form-group">
                        <label>العنوان</label>
                        <input type="text" name="title" class="form-control" required>
                    </div>
                    <div class="form-group">
                        <label>التفاصيل</label>
                        <textarea name="details" rows="4" class="form-control" required></textarea>
                    </div>
                    <div class="form-group">
                        <label>ملف</label>
                        <input type="file" name="image" accept="image/*" class="form-control">
                    </div>
                    <button type="submit" name="add_case_data_client" class="btn-submit">إرسال</button>
                </form>
            </div>
        </div>

        <div id="client-finances" class="tab-content">
            <div class="panel-card">
                <div class="panel-title"><h3><?= t('view_payments') ?></h3></div>
                <div class="table-wrap">
                <table>
                    <thead>
                        <tr>
                            <th>المبلغ</th>
                            <th>الملاحظات</th>
                            <th>التاريخ</th>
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
                            <td class="payment-amount"><?= number_format($mypay['amount'], 2) ?> ج.م</td>
                            <td><?= htmlspecialchars($mypay['notes']) ?></td>
                            <td><small><?= $mypay['created_at'] ?></small></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
                </div>
            </div>
        </div>
    <?php endif; ?>

        </div><!-- end content-area -->
    </main>
</div><!-- end main-portal-container -->

<script>
function showDashboardTab(tabId) {
    const contents = document.querySelectorAll('.tab-content');
    contents.forEach(c => c.classList.remove('active'));
    const target = document.getElementById(tabId);
    if (target) target.classList.add('active');

    const tabs = document.querySelectorAll('.content-tab');
    tabs.forEach(t => t.classList.remove('active'));
    const activeBtn = Array.from(tabs).find(t => t.getAttribute('onclick')?.includes(tabId));
    if (activeBtn) activeBtn.classList.add('active');
}

// ========== [ نظام الشات المتطور ] ==========
function selectChat(contactId, contactName) {
    const chatBox = document.getElementById('chat-box');
    const replySection = document.getElementById('reply-section');
    const receiverInput = document.getElementById('receiver_id');
    
    chatBox.innerHTML = '<div style="text-align: center; color: var(--text-muted); padding: 40px;">🔄 جاري تحميل المحادثة...</div>';
    
    if (receiverInput) receiverInput.value = contactId;
    if (replySection) replySection.style.display = 'block';
    
    fetch(`chat_api.php?get_messages=1&contact_id=${contactId}`)
        .then(res => res.json())
        .then(data => {
            let html = `<div style="margin-bottom: 15px; padding-bottom: 10px; border-bottom: 2px solid var(--gold);">
                <h4 style="color: var(--gold); margin: 0;">👤 ${contactName}</h4>
            </div>`;
            
            if (data.messages && data.messages.length > 0) {
                data.messages.forEach(msg => {
                    const isSent = msg.sender_id == <?= $current_user_id ?>;
                    html += `<div class="chat-bubble ${isSent ? 'sent' : 'received'}">
                        <div>${msg.message}</div>
                        <div style="font-size: 0.7em; opacity: 0.7; margin-top: 6px; text-align: left;">${msg.created_at}</div>
                    </div>`;
                });
            } else {
                html += `<div style="text-align: center; color: var(--text-muted); padding: 40px;">
                    💬 <?= $lang === 'ar' ? 'لا توجد رسائل بعد' : 'No messages yet' ?>
                </div>`;
            }
            
            chatBox.innerHTML = html;
            chatBox.scrollTop = chatBox.scrollHeight;
        })
        .catch(err => {
            chatBox.innerHTML = `<div style="color: var(--danger); text-align: center; padding: 20px;">❌ خطأ في تحميل المحادثة</div>`;
        });
}

// التحديث التلقائي للرسائل الجديدة كل 10 ثوانٍ
setInterval(function() {
    const receiverInput = document.getElementById('receiver_id');
    if (!receiverInput || !receiverInput.value) return;
    
    fetch(`chat_api.php?get_messages=1&contact_id=${receiverInput.value}`)
        .then(res => res.json())
        .then(data => {
            const chatBox = document.getElementById('chat-box');
            if (!chatBox || !data.messages || data.messages.length === 0) return;
            
            fetch('chat_api.php?get_unread_count=1')
                .then(r => r.json())
                .then(d => {
                    if (d.unread_count > 0) {
                        document.title = '📩 (' + d.unread_count + ') ' + '<?= addslashes(t('site_title')) ?>';
                    }
                });
        });
}, 10000);

// تحديث شارة المحادثات كل 5 ثوانٍ
setInterval(function() {
    fetch('chat_api.php?get_unread_count=1')
        .then(r => r.json())
        .then(d => {
            document.querySelectorAll('[id^="chatBadge"]').forEach(b => {
                if (d.unread_count > 0) {
                    b.textContent = d.unread_count;
                    b.style.display = 'inline-block';
                } else {
                    b.style.display = 'none';
                }
            });
        });
}, 5000);

// القائمة المنسدلة للشؤون الإدارية
function toggleDropdown(event, id) {
    event.preventDefault();
    const menu = document.getElementById(id);
    const button = event.currentTarget;
    const arrow = button.querySelector('.arrow-icon');

    if (menu.style.maxHeight === "0px" || menu.style.maxHeight === "") {
        menu.style.maxHeight = "500px";
        arrow.style.transform = "rotate(180deg)";
        localStorage.setItem(id + '_status', 'open');
    } else {
        menu.style.maxHeight = "0px";
        arrow.style.transform = "rotate(0deg)";
        localStorage.setItem(id + '_status', 'closed');
    }
}

document.addEventListener("DOMContentLoaded", function() {
    const assistantsMenu = document.getElementById('assistants-menu');
    if (!assistantsMenu) return;
    const currentUrl = window.location.href;

    if (currentUrl.includes('add_user.php') || currentUrl.includes('add_fees.php') || currentUrl.includes('activity_logs.php')) {
        assistantsMenu.style.maxHeight = "500px";
        const btnArrow = assistantsMenu.previousElementSibling.querySelector('.arrow-icon');
        if (btnArrow) btnArrow.style.transform = "rotate(180deg)";
    } else {
        const savedStatus = localStorage.getItem('assistants-menu_status');
        if (savedStatus === 'open') {
            assistantsMenu.style.maxHeight = "500px";
            const btnArrow = assistantsMenu.previousElementSibling.querySelector('.arrow-icon');
            if (btnArrow) btnArrow.style.transform = "rotate(180deg)";
        } else {
            if (!currentUrl.includes('add_user.php') && !currentUrl.includes('add_fees.php') && !currentUrl.includes('activity_logs.php')) {
                assistantsMenu.style.maxHeight = "0px";
                const btnArrow = assistantsMenu.previousElementSibling.querySelector('.arrow-icon');
                if (btnArrow) btnArrow.style.transform = "rotate(0deg)";
            }
        }
    }
});
</script>

</body>
</html>
