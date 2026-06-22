# 🔧 المتطلبات التقنية للمطور
## تفاصيل البناء والتنفيذ

---

## 📋 قائمة المتطلبات البرمجية:

### 1. قاعدة البيانات (Database)

#### جدول Users:
```sql
CREATE TABLE users (
  id INT AUTO_INCREMENT PRIMARY KEY,
  username VARCHAR(50) NOT NULL UNIQUE,
  password VARCHAR(255) NOT NULL,
  role ENUM('admin', 'lawyer', 'client') NOT NULL,
  full_name VARCHAR(100) NOT NULL,
  phone VARCHAR(20) DEFAULT NULL,
  email VARCHAR(100) DEFAULT NULL,
  outstanding_balance DECIMAL(10,2) DEFAULT 0.00,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;
```

**الحسابات الافتراضية:**
- admin / 2014 (مخفي)
- 01 / 0000 (الأستاذ أحمد حجازي)
- zenon / zenon2024 (مسؤول الملفات)

#### جدول Client Data:
```sql
CREATE TABLE client_data (
  id INT AUTO_INCREMENT PRIMARY KEY,
  client_id INT NOT NULL,
  added_by INT NOT NULL,
  title VARCHAR(255) NOT NULL,
  details TEXT NOT NULL,
  image_path VARCHAR(255) DEFAULT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (client_id) REFERENCES users(id),
  FOREIGN KEY (added_by) REFERENCES users(id)
) ENGINE=InnoDB;
```

#### جدول Messages:
```sql
CREATE TABLE messages (
  id INT AUTO_INCREMENT PRIMARY KEY,
  sender_id INT NOT NULL,
  receiver_id INT NOT NULL,
  message TEXT NOT NULL,
  is_read BOOLEAN DEFAULT FALSE,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (sender_id) REFERENCES users(id),
  FOREIGN KEY (receiver_id) REFERENCES users(id),
  INDEX (sender_id, receiver_id),
  INDEX (created_at)
) ENGINE=InnoDB;
```

---

### 2. صفحة لوحة الموكل (client_portal.php)

#### المتطلبات:
- ✅ التحقق من تسجيل الدخول (session)
- ✅ التحقق من أن المستخدم موكل (role = 'client')
- ✅ عرض بيانات الموكل الشخصية
- ✅ عرض القضايا الخاصة به
- ✅ إمكانية إضافة قضية جديدة
- ✅ عرض المبلغ المستحق
- ✅ نظام الشات مع المحامي
- ✅ تغيير كلمة المرور الشخصية
- ✅ دعم اللغة العربية والإنجليزية

#### الحقول المطلوبة:
1. **Dashboard Tab:**
   - ترحيب باسم الموكل
   - بطاقة المبلغ المستحق
   - بطاقة عدد القضايا
   - قسم "معلومات المحامي" (الأستاذ أحمد)

2. **Cases Tab:**
   - نموذج إضافة قضية
   - قائمة القضايا الحالية

3. **Chat Tab:**
   - قائمة المحادثات
   - صندوق الرسائل
   - حقل إدخال الرسالة

4. **Security Tab:**
   - حقل تغيير كلمة المرور

---

### 3. قسم بيانات المحامي

#### العناصر المطلوبة:
```html
<div class="lawyer-info-card">
  <h3>معلومات المحامي</h3>
  <div class="lawyer-name">👨‍⚖️ الأستاذ أحمد حجازي</div>
  <div class="lawyer-title">المستشار القانوني الرئيسي</div>
  <div class="contact-row">
    <div class="contact-item">
      <a href="tel:01011521135">📱 01011521135</a>
    </div>
    <div class="contact-item">
      <a href="#chat">💬 أرسل رسالة</a>
    </div>
  </div>
</div>
```

#### الأنماط المطلوبة:
- خلفية ذهبية شفافة
- إطار ذهبي بارز (2px)
- ظل ذهبي
- نصوص واضحة
- أزرار تفاعلية

---

### 4. نظام الشات (Chat API)

#### المتطلبات:
- **GET /chat_api.php?get_messages&contact_id=**
  - جلب الرسائل بين موكل ومحامي
  
- **POST /chat_api.php**
  - إرسال رسالة جديدة
  - حقول: receiver_id, message
  
- **GET /chat_api.php?get_unread_count**
  - جلب عدد الرسائل الجديدة

#### الحماية:
- ✅ التحقق من الجلسة
- ✅ التحقق من المستخدم المرسل
- ✅ التشفير الآمن

---

### 5. الحماية والأمان

#### قواعد الإخفاء:
```php
// إخفاء حساب admin
WHERE username != 'admin'

// حماية حساب 01
if ($user['username'] === '01' && $current_role !== 'admin') {
  // رفع الوصول
}

// حماية zenon
if ($user['username'] === 'zenon' && $current_role !== 'admin') {
  // رفع الوصول
}
```

#### تشفير كلمات المرور:
```php
password_hash($password, PASSWORD_BCRYPT)
password_verify($input_password, $stored_hash)
```

---

### 6. نظام الترجمة

#### المتطلبات:
- ✅ دعم العربية (ar) والإنجليزية (en)
- ✅ حفظ اللغة في الجلسة
- ✅ قاموس شامل للنصوص

#### مثال:
```php
$translations = [
  'ar' => [
    'lawyer_name' => 'الأستاذ أحمد حجازي',
    'lawyer_info' => 'معلومات المحامي',
    ...
  ],
  'en' => [
    'lawyer_name' => 'Mr. Ahmed Hegazi',
    'lawyer_info' => 'Lawyer Information',
    ...
  ]
];
```

---

### 7. التأثيرات البصرية

#### الألوان:
```css
--gold: #d4af37
--gold-glow: rgba(212, 175, 55, 0.3)
--bg-master: #09090b
--bg-surface: #141419
--text-primary: #f4f4f5
--text-secondary: #a1a1aa
--border-color: #27272a
```

#### الرسوم المتحركة:
```css
@keyframes balanceFloat {
  0%, 100% { opacity: 0.08; }
  50% { opacity: 0.12; }
}

@keyframes scaleUp {
  from { opacity: 0; transform: scale(0.98); }
  to { opacity: 1; transform: scale(1); }
}
```

---

## 🔐 قواعد الأمان المطلوبة:

### 1. منع الوصول غير المصرح:
```php
if (!isset($_SESSION['user_id'])) {
  header("Location: login.php");
  exit;
}

if ($_SESSION['role'] !== 'client') {
  header("Location: dashboard.php");
  exit;
}
```

### 2. منع حذف الحسابات المحمية:
```php
if ($user['username'] === '01' || $user['username'] === 'zenon' 
    || $user['role'] === 'admin') {
  if ($current_role !== 'admin') {
    die("Access Denied");
  }
}
```

### 3. منع تعديل البيانات الحساسة:
```php
if ($target_user['username'] === '01' && $current_role !== 'admin') {
  die("Cannot modify protected account");
}
```

---

## 📊 الاستعلامات المطلوبة:

### جلب بيانات الموكل:
```sql
SELECT * FROM users WHERE id = ? AND role = 'client'
```

### جلب القضايا:
```sql
SELECT * FROM client_data 
WHERE client_id = ? 
ORDER BY created_at DESC
```

### جلب الرسائل:
```sql
SELECT m.*, u.full_name as sender_name FROM messages m
JOIN users u ON m.sender_id = u.id
WHERE (m.sender_id = ? AND m.receiver_id = ?)
   OR (m.sender_id = ? AND m.receiver_id = ?)
ORDER BY m.created_at ASC
```

### جلب المحاميين:
```sql
SELECT * FROM users WHERE role = 'lawyer' AND username != 'admin'
```

---

## 🚀 خطوات التنفيذ:

1. **إنشاء قاعدة البيانات:**
   - تشغيل استعلامات SQL
   - زرع الحسابات الافتراضية

2. **بناء صفحة الموكل:**
   - HTML + CSS
   - PHP للمنطق
   - JavaScript للتفاعل

3. **تطبيق نظام الشات:**
   - API للرسائل
   - AJAX للتحديث الحي
   - قاعدة بيانات للتخزين

4. **الأمان والحماية:**
   - التحقق من الجلسات
   - الحماية من الهجمات
   - التشفير والتجزئة

5. **الترجمة والتصميم:**
   - نظام الترجمة
   - CSS والتأثيرات
   - الاستجابة (Responsive)

6. **الاختبار:**
   - اختبار الوظائف
   - اختبار الأمان
   - اختبار الأداء

---

## 📝 الملاحظات المهمة:

1. **الأداء:** استخدم Prepared Statements دائماً
2. **الأمان:** تحقق من الصلاحيات قبل أي عملية
3. **المرونة:** اجعل النظام قابل للتوسع
4. **التوثيق:** وثق الكود بشكل جيد
5. **الاختبار:** اختبر جميع الحالات

---

**هذا الملف للمطور! ✅**
