<?php
$host = 'localhost';
$db   = 'hegazi_law_firm';
$user = 'root';
$pass = '';
$charset = 'utf8mb4';

$dsn = "mysql:host=$host;charset=$charset";
$options = [
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES   => false,
];

try {
    $pdo = new PDO($dsn, $user, $pass, $options);
    $pdo->exec("CREATE DATABASE IF NOT EXISTS `$db` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
    $pdo->exec("USE `$db`");

    // 1. جدول المستخدمين - Username للدخول، Phone مطلوب عند الإنشاء
    $pdo->exec("CREATE TABLE IF NOT EXISTS users (
        id INT AUTO_INCREMENT PRIMARY KEY,
        username VARCHAR(50) NOT NULL UNIQUE,
        phone VARCHAR(20) NOT NULL,
        password VARCHAR(255) NOT NULL,
        role ENUM('super_admin', 'admin', 'lawyer', 'client', 'assistant') NOT NULL,
        full_name VARCHAR(100) NOT NULL,
        outstanding_balance DECIMAL(10,2) DEFAULT 0.00,
        is_active BOOLEAN DEFAULT TRUE,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB;");

    // التحقق من إضافة الأعمدة الناقصة للجداول القديمة
    $existingColumns = array_map(function($col) { return $col['Field']; }, $pdo->query("DESCRIBE users")->fetchAll());
    
    if (!in_array('username', $existingColumns)) {
        $pdo->exec("ALTER TABLE users ADD COLUMN username VARCHAR(50) NOT NULL UNIQUE DEFAULT UUID()");
    }
    if (in_array('email', $existingColumns)) {
        $pdo->exec("ALTER TABLE users DROP COLUMN email");
    }
    $pdo->exec("ALTER TABLE users ADD COLUMN IF NOT EXISTS outstanding_balance DECIMAL(10,2) DEFAULT 0.00");
    $pdo->exec("ALTER TABLE users ADD COLUMN IF NOT EXISTS is_active BOOLEAN DEFAULT TRUE");
    $pdo->exec("ALTER TABLE users ADD COLUMN IF NOT EXISTS last_activity DATETIME NULL DEFAULT NULL");

    // ترحيل: إضافة دور 'assistant' إلى ENUM للجداول القديمة
    try {
        $pdo->exec("ALTER TABLE users MODIFY COLUMN role ENUM('super_admin', 'admin', 'lawyer', 'client', 'assistant') NOT NULL");
    } catch (Exception $e) {
        // تجاهل إذا كان الحقل يحتوي بالفعل على القيم الجديدة
    }

    // 2. جدول القضايا والمستندات
    $pdo->exec("CREATE TABLE IF NOT EXISTS client_data (
        id INT AUTO_INCREMENT PRIMARY KEY,
        client_id INT NOT NULL,
        added_by INT NOT NULL,
        title VARCHAR(255) NOT NULL,
        details TEXT NOT NULL,
        image_path VARCHAR(255) DEFAULT NULL,
        status ENUM('active', 'archived') DEFAULT 'active',
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (client_id) REFERENCES users(id) ON DELETE CASCADE,
        FOREIGN KEY (added_by) REFERENCES users(id) ON DELETE CASCADE
    ) ENGINE=InnoDB;");
    // ترحيل: إضافة عمود status للجداول القديمة
    try {
        $existingCaseColumns = array_map(function($col) { return $col['Field']; }, $pdo->query("DESCRIBE client_data")->fetchAll());
        if (!in_array('status', $existingCaseColumns)) {
            $pdo->exec("ALTER TABLE client_data ADD COLUMN status ENUM('active', 'archived') DEFAULT 'active' AFTER image_path");
        }
        if (!in_array('due_date', $existingCaseColumns)) {
            $pdo->exec("ALTER TABLE client_data ADD COLUMN due_date DATETIME DEFAULT NULL AFTER status");
        }
    } catch (Exception $e) {
        // تجاهل الخطأ إذا كان العمود موجوداً مسبقاً
    }

    // 3. جدول المهام
    $pdo->exec("CREATE TABLE IF NOT EXISTS tasks (
        id INT AUTO_INCREMENT PRIMARY KEY,
        title VARCHAR(255) NOT NULL,
        description TEXT NOT NULL,
        assigned_to INT NOT NULL,
        created_by INT NOT NULL,
        status ENUM('pending', 'in_progress', 'completed') DEFAULT 'pending',
        due_date DATETIME NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (assigned_to) REFERENCES users(id) ON DELETE CASCADE,
        FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE CASCADE
    ) ENGINE=InnoDB;");

    // إضافة الأعمدة الناقصة للجداول القديمة (إن وجدت)
    $existingTaskColumns = array_map(function($col) { return $col['Field']; }, $pdo->query("DESCRIBE tasks")->fetchAll());
    if (!in_array('created_by', $existingTaskColumns)) {
        $pdo->exec("ALTER TABLE tasks ADD COLUMN created_by INT NOT NULL DEFAULT 1");
        $pdo->exec("ALTER TABLE tasks ADD FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE CASCADE");
    }
    if (!in_array('due_date', $existingTaskColumns)) {
        $pdo->exec("ALTER TABLE tasks ADD COLUMN due_date DATETIME NULL");
    } else {
        // ترقية DATE → DATETIME للحفاظ على الوقت
        $pdo->exec("ALTER TABLE tasks MODIFY due_date DATETIME NULL");
    }
    if (in_array('status', $existingTaskColumns)) {
        try {
            $pdo->exec("ALTER TABLE tasks MODIFY status ENUM('pending', 'in_progress', 'completed') DEFAULT 'pending'");
        } catch (Exception $e) {
            // قد يحدث خطأ إذا كانت هناك قيم موجودة بالفعل
        }
    }

    // 4. جدول المدفوعات والأتعاب
    $pdo->exec("CREATE TABLE IF NOT EXISTS payments (
        id INT AUTO_INCREMENT PRIMARY KEY,
        client_id INT NOT NULL,
        amount DECIMAL(10,2) NOT NULL,
        notes VARCHAR(255) NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (client_id) REFERENCES users(id) ON DELETE CASCADE
    ) ENGINE=InnoDB;");

    // 4.1 جدول أسباب الرسوم والمديونية (REASONS TABLE)
    $pdo->exec("CREATE TABLE IF NOT EXISTS reasons (
        id INT AUTO_INCREMENT PRIMARY KEY,
        client_id INT NOT NULL,
        created_by INT NOT NULL,
        reason_title VARCHAR(255) NOT NULL,
        reason_description TEXT NOT NULL,
        amount DECIMAL(10,2) NOT NULL,
        status ENUM('pending', 'paid', 'overdue') DEFAULT 'pending',
        due_date DATE NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (client_id) REFERENCES users(id) ON DELETE CASCADE,
        FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE CASCADE,
        INDEX (client_id),
        INDEX (status)
    ) ENGINE=InnoDB;");

    // 5. جدول المستندات (DOCUMENTS TABLE)
    $pdo->exec("CREATE TABLE IF NOT EXISTS documents (
        id INT AUTO_INCREMENT PRIMARY KEY,
        case_id INT NOT NULL,
        document_name VARCHAR(255) NOT NULL,
        file_path VARCHAR(255) NOT NULL,
        uploaded_by INT NOT NULL,
        uploaded_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (case_id) REFERENCES client_data(id) ON DELETE CASCADE,
        FOREIGN KEY (uploaded_by) REFERENCES users(id) ON DELETE CASCADE,
        INDEX (case_id),
        INDEX (uploaded_by)
    ) ENGINE=InnoDB;");

    // ترحيل: إضافة أعمدة صلاحية رؤية المستندات
    try {
        $pdo->exec("ALTER TABLE documents ADD COLUMN IF NOT EXISTS visible_to_assistants TINYINT(1) DEFAULT 0");
        $pdo->exec("ALTER TABLE documents ADD COLUMN IF NOT EXISTS visible_to_client TINYINT(1) DEFAULT 0");
    } catch (Exception $e) {
        // تجاهل إذا كانت الأعمدة موجودة مسبقاً
    }

    // 6. جدول الشات والتواصل (Lawyer-Client Communication)
    $pdo->exec("CREATE TABLE IF NOT EXISTS messages (
        id INT AUTO_INCREMENT PRIMARY KEY,
        sender_id INT NOT NULL,
        receiver_id INT NOT NULL,
        message TEXT NOT NULL,
        is_read BOOLEAN DEFAULT FALSE,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (sender_id) REFERENCES users(id) ON DELETE CASCADE,
        FOREIGN KEY (receiver_id) REFERENCES users(id) ON DELETE CASCADE,
        INDEX (sender_id, receiver_id),
        INDEX (created_at)
    ) ENGINE=InnoDB;");

    // 7. جدول سجل الأنشطة (ACTIVITY LOGS - تحسينات الأمان)
    $pdo->exec("CREATE TABLE IF NOT EXISTS activity_logs (
        id INT AUTO_INCREMENT PRIMARY KEY,
        user_id INT NOT NULL,
        action VARCHAR(100) NOT NULL,
        description TEXT NULL,
        ip_address VARCHAR(45) NULL,
        user_agent VARCHAR(255) NULL,
        status ENUM('success', 'failed', 'warning') DEFAULT 'success',
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
        INDEX (user_id),
        INDEX (created_at),
        INDEX (action)
    ) ENGINE=InnoDB;");

    // 8. جدول إعادة تعيين كلمات المرور (PASSWORD RESET - أمان متقدم)
    $pdo->exec("CREATE TABLE IF NOT EXISTS password_resets (
        id INT AUTO_INCREMENT PRIMARY KEY,
        user_id INT NOT NULL,
        token VARCHAR(255) NOT NULL UNIQUE,
        expires_at TIMESTAMP NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
        INDEX (token),
        INDEX (user_id)
    ) ENGINE=InnoDB;");

    // 9. جدول جلسات الدخول (LOGIN SESSIONS - تتبع الجلسات)
    $pdo->exec("CREATE TABLE IF NOT EXISTS login_sessions (
        id INT AUTO_INCREMENT PRIMARY KEY,
        user_id INT NOT NULL,
        session_token VARCHAR(255) NOT NULL UNIQUE,
        ip_address VARCHAR(45) NULL,
        user_agent VARCHAR(255) NULL,
        last_activity TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        expires_at TIMESTAMP NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
        INDEX (user_id),
        INDEX (session_token)
    ) ENGINE=InnoDB;");

    // زرع حساب الأدمن الرئيسي ONLY (Username: admin، الباسورد: 2014 - الأستاذ أحمد حجازي)
    try {
        $stmt = $pdo->prepare("SELECT id FROM users WHERE username = 'admin'");
        $stmt->execute();
        $admin_exists = $stmt->fetch();
        
        if (!$admin_exists) {
            $admin_pass = password_hash('2014', PASSWORD_BCRYPT);
            $pdo->prepare("INSERT INTO users (username, phone, password, role, full_name, is_active) VALUES ('admin', '01011521135', ?, 'admin', 'الأستاذ أحمد حجازي - مسؤول النظام', TRUE)")->execute([$admin_pass]);
        }
    } catch (Exception $e) {
        error_log("Error setting up admin account: " . $e->getMessage());
    }



} catch (\PDOException $e) {
    die("خطأ في قاعدة البيانات: " . $e->getMessage());
}
?>