<?php
/**
 * ملف دوال الأمان والحماية المتقدمة
 * Security & Protection Functions - نظام إدارة القضايا القانونية
 */

require_once 'db.php';

// ========== [ تسجيل الأنشطة - Activity Logging ] ==========

/**
 * تسجيل نشاط المستخدم في قاعدة البيانات
 * 
 * @param int $user_id - معرف المستخدم
 * @param string $action - نوع الإجراء (login, logout, create, delete, update, etc)
 * @param string $description - وصف تفصيلي للإجراء
 * @param string $status - حالة الإجراء (success, failed, warning)
 */
function logActivity($user_id, $action, $description = null, $status = 'success') {
    global $pdo;
    
    try {
        $ip_address = getUserIP();
        $user_agent = $_SERVER['HTTP_USER_AGENT'] ?? null;
        
        $stmt = $pdo->prepare("
            INSERT INTO activity_logs (user_id, action, description, ip_address, user_agent, status)
            VALUES (?, ?, ?, ?, ?, ?)
        ");
        
        return $stmt->execute([$user_id, $action, $description, $ip_address, $user_agent, $status]);
    } catch (Exception $e) {
        error_log("Activity logging error: " . $e->getMessage());
        return false;
    }
}

/**
 * الحصول على عنوان IP للمستخدم
 */
function getUserIP() {
    if (!empty($_SERVER['HTTP_CF_CONNECTING_IP'])) {
        return $_SERVER['HTTP_CF_CONNECTING_IP'];
    } elseif (!empty($_SERVER['HTTP_X_FORWARDED_FOR'])) {
        return explode(',', $_SERVER['HTTP_X_FORWARDED_FOR'])[0];
    } else {
        return $_SERVER['REMOTE_ADDR'] ?? 'Unknown';
    }
}

/**
 * الحصول على سجل الأنشطة الأخيرة
 */
function getActivityLog($user_id = null, $limit = 50) {
    global $pdo;
    
    try {
        if ($user_id) {
            $stmt = $pdo->prepare("
                SELECT * FROM activity_logs 
                WHERE user_id = ?
                ORDER BY created_at DESC
                LIMIT ?
            ");
            $stmt->execute([$user_id, $limit]);
        } else {
            $stmt = $pdo->prepare("
                SELECT * FROM activity_logs 
                ORDER BY created_at DESC
                LIMIT ?
            ");
            $stmt->execute([$limit]);
        }
        
        return $stmt->fetchAll();
    } catch (Exception $e) {
        error_log("Error fetching activity log: " . $e->getMessage());
        return [];
    }
}

// ========== [ إدارة جلسات الدخول - Session Management ] ==========

/**
 * إنشاء جلسة دخول آمنة
 */
function createLoginSession($user_id) {
    global $pdo;
    
    try {
        $session_token = bin2hex(random_bytes(32)); // توليد token آمن
        $ip_address = getUserIP();
        $user_agent = $_SERVER['HTTP_USER_AGENT'] ?? null;
        $expires_at = date('Y-m-d H:i:s', strtotime('+24 hours'));
        
        $stmt = $pdo->prepare("
            INSERT INTO login_sessions (user_id, session_token, ip_address, user_agent, expires_at)
            VALUES (?, ?, ?, ?, ?)
        ");
        
        $stmt->execute([$user_id, $session_token, $ip_address, $user_agent, $expires_at]);
        
        // تسجيل الدخول في السجل
        logActivity($user_id, 'login', 'تسجيل دخول ناجح', 'success');
        
        return $session_token;
    } catch (Exception $e) {
        error_log("Session creation error: " . $e->getMessage());
        return null;
    }
}

/**
 * التحقق من صلاحية الجلسة
 */
function validateSession($session_token) {
    global $pdo;
    
    try {
        $stmt = $pdo->prepare("
            SELECT * FROM login_sessions 
            WHERE session_token = ? 
            AND expires_at > NOW()
            LIMIT 1
        ");
        
        $stmt->execute([$session_token]);
        return $stmt->fetch();
    } catch (Exception $e) {
        return null;
    }
}

/**
 * إنهاء الجلسة (Logout)
 */
function destroySession($session_token) {
    global $pdo;
    
    try {
        $stmt = $pdo->prepare("DELETE FROM login_sessions WHERE session_token = ?");
        return $stmt->execute([$session_token]);
    } catch (Exception $e) {
        return false;
    }
}

// ========== [ إدارة كلمات المرور - Password Management ] ==========

/**
 * تغيير كلمة المرور بشكل آمن
 * يمكن لـ Admin و Zero تغيير كلمة مرور أي حساب
 */
function changePassword($target_user_id, $new_password, $current_user_id = null) {
    global $pdo;
    
    try {
        // التحقق من الصلاحيات
        if ($current_user_id && $target_user_id !== $current_user_id) {
            $stmt = $pdo->prepare("SELECT role, username FROM users WHERE id = ?");
            $stmt->execute([$current_user_id]);
            $current_user = $stmt->fetch();
            
            // فقط Admin يمكنه تغيير كلمات مرور الآخرين
            if (!$current_user || ($current_user['role'] !== 'admin')) {
                return ['success' => false, 'message' => 'عدم وجود صلاحيات كافية'];
            }
        }
        
        // التحقق من قوة كلمة المرور
        if (strlen($new_password) < 4) {
            return ['success' => false, 'message' => 'كلمة المرور قصيرة جداً (الحد الأدنى 4 أحرف)'];
        }
        
        // تشفير كلمة المرور
        $hashed_password = password_hash($new_password, PASSWORD_BCRYPT);
        
        // تحديث في قاعدة البيانات
        $stmt = $pdo->prepare("UPDATE users SET password = ? WHERE id = ?");
        $success = $stmt->execute([$hashed_password, $target_user_id]);
        
        if ($success) {
            // تسجيل في السجل
            if ($current_user_id) {
                logActivity($current_user_id, 'password_change', 
                    "تم تغيير كلمة مرور المستخدم رقم $target_user_id", 'success');
            }
            
            return ['success' => true, 'message' => 'تم تحديث كلمة المرور بنجاح'];
        } else {
            return ['success' => false, 'message' => 'حدث خطأ في التحديث'];
        }
    } catch (Exception $e) {
        error_log("Password change error: " . $e->getMessage());
        return ['success' => false, 'message' => 'خطأ في النظام'];
    }
}

/**
 * إعادة تعيين كلمة المرور (Reset Password Token)
 */
function generatePasswordResetToken($user_id) {
    global $pdo;
    
    try {
        $token = bin2hex(random_bytes(32));
        $expires_at = date('Y-m-d H:i:s', strtotime('+1 hour'));
        
        // حذف التوكنات القديمة
        $pdo->prepare("DELETE FROM password_resets WHERE user_id = ?")->execute([$user_id]);
        
        // إنشاء توكن جديد
        $stmt = $pdo->prepare("
            INSERT INTO password_resets (user_id, token, expires_at)
            VALUES (?, ?, ?)
        ");
        
        if ($stmt->execute([$user_id, $token, $expires_at])) {
            logActivity($user_id, 'password_reset_token', 'تم طلب إعادة تعيين كلمة المرور', 'success');
            return $token;
        }
        
        return null;
    } catch (Exception $e) {
        error_log("Reset token generation error: " . $e->getMessage());
        return null;
    }
}

/**
 * التحقق من صحة توكن إعادة التعيين
 */
function validateResetToken($token) {
    global $pdo;
    
    try {
        $stmt = $pdo->prepare("
            SELECT * FROM password_resets 
            WHERE token = ? 
            AND expires_at > NOW()
            LIMIT 1
        ");
        
        $stmt->execute([$token]);
        return $stmt->fetch();
    } catch (Exception $e) {
        return null;
    }
}

// ========== [ التحقق من الصلاحيات - Permission Checks ] ==========

/**
 * التحقق من أن المستخدم لديه صلاحية معينة
 */
function hasPermission($user_id, $permission) {
    global $pdo;
    
    try {
        $stmt = $pdo->prepare("SELECT role, username FROM users WHERE id = ?");
        $stmt->execute([$user_id]);
        $user = $stmt->fetch();
        
        if (!$user) {
            return false;
        }
        
        // الصلاحيات حسب الدور
        $permissions = [
            'admin' => [
                'view_all_accounts', 'create_account', 'delete_account', 'edit_account',
                'reset_password', 'view_reports', 'manage_cases', 'delete_cases',
                'add_fees', 'view_finances'
            ],
            'lawyer' => [
                'view_own_cases', 'manage_cases', 'upload_documents',
                'view_own_finances', 'add_fees', 'send_messages'
            ],
            'client' => [
                'view_own_cases', 'upload_documents', 'view_own_finances', 'send_messages'
            ]
        ];
        
        $role = $user['role'];
        return isset($permissions[$role]) && in_array($permission, $permissions[$role]);
    } catch (Exception $e) {
        return false;
    }
}

/**
 * تحديد دور المستخدم والصلاحيات
 */
function getUserRole($user_id) {
    global $pdo;
    
    try {
        $stmt = $pdo->prepare("SELECT role FROM users WHERE id = ?");
        $stmt->execute([$user_id]);
        $user = $stmt->fetch();
        return $user['role'] ?? null;
    } catch (Exception $e) {
        return null;
    }
}

// ========== [ حماية من الهجمات - Attack Prevention ] ==========

/**
 * تطهير المدخلات من الأحرف الخطرة
 */
function sanitizeInput($input) {
    if (is_array($input)) {
        return array_map('sanitizeInput', $input);
    }
    
    return htmlspecialchars(trim($input), ENT_QUOTES, 'UTF-8');
}

/**
 * التحقق من معدل الطلبات (Rate Limiting)
 */
function checkRateLimit($user_id, $action, $max_attempts = 5, $time_window = 60) {
    global $pdo;
    
    try {
        $stmt = $pdo->prepare("
            SELECT COUNT(*) as count FROM activity_logs
            WHERE user_id = ? 
            AND action = ?
            AND created_at > DATE_SUB(NOW(), INTERVAL ? SECOND)
        ");
        
        $stmt->execute([$user_id, $action, $time_window]);
        $result = $stmt->fetch();
        
        return $result['count'] < $max_attempts;
    } catch (Exception $e) {
        return true;
    }
}

/**
 * التحقق من CSRF Token
 */
function generateCSRFToken() {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function verifyCSRFToken($token) {
    return isset($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token);
}

// ========== [ تشفير البيانات - Data Encryption ] ==========

/**
 * تشفير البيانات الحساسة
 */
function encryptData($data, $key = null) {
    if (!$key) {
        $key = hash('sha256', 'hegazi_law_firm_secure_key', true);
    }
    
    $iv = openssl_random_pseudo_bytes(openssl_cipher_iv_length('aes-256-cbc'));
    $encrypted = openssl_encrypt($data, 'aes-256-cbc', $key, 0, $iv);
    
    return base64_encode($iv . $encrypted);
}

/**
 * فك تشفير البيانات
 */
function decryptData($encrypted_data, $key = null) {
    if (!$key) {
        $key = hash('sha256', 'hegazi_law_firm_secure_key', true);
    }
    
    $data = base64_decode($encrypted_data);
    $iv = substr($data, 0, openssl_cipher_iv_length('aes-256-cbc'));
    $encrypted = substr($data, openssl_cipher_iv_length('aes-256-cbc'));
    
    return openssl_decrypt($encrypted, 'aes-256-cbc', $key, 0, $iv);
}

// ========== [ مراقبة الأنشطة المريبة - Anomaly Detection ] ==========

/**
 * الكشف عن محاولات دخول فاشلة متكررة
 */
function detectBruteForceAttempt($username, $max_failed = 5) {
    global $pdo;
    
    try {
        $stmt = $pdo->prepare("
            SELECT COUNT(*) as count FROM activity_logs
            WHERE action = 'login' 
            AND status = 'failed'
            AND description LIKE ?
            AND created_at > DATE_SUB(NOW(), INTERVAL 15 MINUTE)
        ");
        
        $stmt->execute(["%$username%"]);
        $result = $stmt->fetch();
        
        return $result['count'] >= $max_failed;
    } catch (Exception $e) {
        return false;
    }
}

/**
 * الكشف عن عمليات غير عادية
 */
function detectAnomalousActivity($user_id) {
    global $pdo;
    
    try {
        // البحث عن عمليات حذف متعددة في فترة قصيرة
        $stmt = $pdo->prepare("
            SELECT COUNT(*) as count FROM activity_logs
            WHERE user_id = ?
            AND action LIKE 'delete%'
            AND created_at > DATE_SUB(NOW(), INTERVAL 10 MINUTE)
        ");
        
        $stmt->execute([$user_id]);
        $result = $stmt->fetch();
        
        if ($result['count'] > 10) {
            return ['anomaly' => true, 'type' => 'multiple_deletes'];
        }
        
        return ['anomaly' => false];
    } catch (Exception $e) {
        return ['anomaly' => false];
    }
}

?>
