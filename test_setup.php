<?php
/**
 * ملف اختبار الإعدادات - لإنشاء حسابات اختبار
 * يمكن حذفه بعد الاستخدام
 */

require_once 'db.php';

echo "<!DOCTYPE html>
<html lang='ar' dir='rtl'>
<head>
    <meta charset='UTF-8'>
    <meta name='viewport' content='width=device-width, initial-scale=1.0'>
    <title>اختبار النظام</title>
    <style>
        body { font-family: Arial, sans-serif; margin: 20px; background: #f5f5f5; }
        .container { max-width: 600px; margin: 0 auto; background: white; padding: 20px; border-radius: 8px; box-shadow: 0 2px 10px rgba(0,0,0,0.1); }
        h2 { color: #d4af37; }
        .section { margin: 20px 0; padding: 15px; background: #f9f9f9; border-left: 4px solid #d4af37; }
        table { width: 100%; border-collapse: collapse; margin-top: 10px; }
        th, td { padding: 10px; border: 1px solid #ddd; text-align: right; }
        th { background: #d4af37; color: white; }
        .btn { padding: 10px 20px; background: #d4af37; color: white; border: none; border-radius: 4px; cursor: pointer; }
        .btn:hover { background: #c4921f; }
        .success { color: green; font-weight: bold; }
        .error { color: red; font-weight: bold; }
        .info { color: blue; }
    </style>
</head>
<body>
<div class='container'>
    <h1>🔧 اختبار النظام وإعداد الحسابات</h1>";

// عرض الحسابات الموجودة
try {
    $stmt = $pdo->query('SELECT id, username, role, full_name FROM users ORDER BY id');
    $users = $stmt->fetchAll();
    
    echo "<div class='section'>
        <h3>📋 الحسابات الموجودة حالياً</h3>";
    
    if (count($users) > 0) {
        echo "<table>
            <tr>
                <th>المعرف</th>
                <th>اسم المستخدم</th>
                <th>الدور</th>
                <th>الاسم الكامل</th>
            </tr>";
        
        foreach ($users as $user) {
            echo "<tr>
                <td>{$user['id']}</td>
                <td><strong>{$user['username']}</strong></td>
                <td><span class='info'>{$user['role']}</span></td>
                <td>{$user['full_name']}</td>
            </tr>";
        }
        echo "</table>";
    } else {
        echo "<p class='error'>❌ لا توجد حسابات حالياً!</p>";
    }
    echo "</div>";
    
} catch (Exception $e) {
    echo "<p class='error'>خطأ: {$e->getMessage()}</p>";
}

// نموذج إنشاء حساب اختبار
echo "<div class='section'>
    <h3>➕ إنشاء حساب اختبار جديد</h3>
    <form method='POST'>
        <div style='margin: 10px 0;'>
            <label>الاسم الكامل:</label><br>
            <input type='text' name='full_name' value='أحمد حجازي' style='width:100%; padding:8px;'>
        </div>
        <div style='margin: 10px 0;'>
            <label>اسم المستخدم:</label><br>
            <input type='text' name='username' value='01' style='width:100%; padding:8px;'>
        </div>
        <div style='margin: 10px 0;'>
            <label>كلمة المرور:</label><br>
            <input type='password' name='password' value='0000' style='width:100%; padding:8px;'>
        </div>
        <div style='margin: 10px 0;'>
            <label>الدور:</label><br>
            <select name='role' style='width:100%; padding:8px;'>
                <option value='admin'>أدمن</option>
                <option value='client' selected>موكل</option>
                <option value='lawyer'>محامي</option>
            </select>
        </div>
        <button type='submit' class='btn' name='create_user'>إنشاء الحساب</button>
    </form>
</div>";

// معالجة إنشاء حساب جديد
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['create_user'])) {
    $full_name = $_POST['full_name'];
    $username = $_POST['username'];
    $password = $_POST['password'];
    $role = $_POST['role'];
    
    try {
        // التحقق من عدم وجود اسم مستخدم مكرر
        $stmt = $pdo->prepare('SELECT id FROM users WHERE username = ?');
        $stmt->execute([$username]);
        if ($stmt->fetch()) {
            echo "<div class='section error'>❌ اسم المستخدم موجود بالفعل!</div>";
        } else {
            // إنشاء الحساب
            $hashed_password = password_hash($password, PASSWORD_BCRYPT);
            $pdo->prepare('INSERT INTO users (username, password, role, full_name) VALUES (?, ?, ?, ?)')
                ->execute([$username, $hashed_password, $role, $full_name]);
            
            echo "<div class='section success'>✅ تم إنشاء الحساب بنجاح!<br>
                <strong>اسم المستخدم:</strong> $username<br>
                <strong>كلمة المرور:</strong> $password<br>
                <strong>الدور:</strong> $role<br>
                <br>
                <a href='login.php' class='btn'>اذهب إلى تسجيل الدخول</a>
            </div>";
        }
    } catch (Exception $e) {
        echo "<div class='section error'>❌ خطأ: {$e->getMessage()}</div>";
    }
}

echo "</div>
</body>
</html>";
?>
