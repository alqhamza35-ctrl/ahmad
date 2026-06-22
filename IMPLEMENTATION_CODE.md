# 🔴 أمر تنفيذ برمجي - الأقسام الخمسة (URGENT!)

---

## ⚡ التوجيه المباشر:

> **يا هندسة، تقسيمات صفحة الموكل (Client Dashboard) أساسية ومستحيل نلغيها، لازم الصفحة تتقسم لـ 5 أقسام (Tabs أو Navigation Links) واضحة جداً للموكل أول ما يدخل.**

---

## 📌 المتطلب الحتمي:

الصفحة `client_portal.php` **يجب أن تحتوي بالفعل على 5 أقسام/تبويبات (Tabs)** مقسومة بشكل واضح:

1. **الحسابات والمبالغ المالية** (Financials)
2. **حماية الحساب - تغيير الباسورد** (Security)
3. **الشات مع الأستاذ أحمد حجازي** (Chat)
4. **إضافة القضايا والتعليمات** (Add Cases)
5. **متابعة حالة القضايا** (Track Cases)

---

## 💻 الكود الجاهز (HTML + CSS + JavaScript):

### استخدم هذا الهيكل بالظبط:

```html
<!-- client_portal.php -->
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>لوحة الموكل</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.rtl.min.css">
    <style>
        :root {
            --gold-primary: #d4af37;
            --black-bg: #09090b;
            --text-light: #f4f4f5;
            --border-color: #27272a;
        }

        body {
            background-color: var(--black-bg);
            color: var(--text-light);
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }

        .client-dashboard {
            padding: 20px;
            max-width: 1200px;
            margin: 0 auto;
        }

        .nav-tabs {
            border-bottom: 2px solid var(--gold-primary);
            margin-bottom: 30px;
        }

        .nav-link {
            color: var(--text-light) !important;
            border: none;
            border-bottom: 3px solid transparent;
            padding: 15px 20px;
            font-weight: 500;
            transition: all 0.3s ease;
        }

        .nav-link:hover {
            color: var(--gold-primary) !important;
            border-bottom-color: var(--gold-primary);
        }

        .nav-link.active {
            color: var(--gold-primary) !important;
            background-color: rgba(212, 175, 55, 0.1);
            border-bottom-color: var(--gold-primary) !important;
        }

        .tab-pane {
            display: none;
            animation: fadeIn 0.3s ease;
        }

        .tab-pane.active {
            display: block;
        }

        @keyframes fadeIn {
            from {
                opacity: 0;
                transform: translateY(10px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .section-card {
            background-color: #141419;
            border: 1px solid var(--border-color);
            border-radius: 10px;
            padding: 20px;
            margin-bottom: 20px;
            box-shadow: 0 0 20px rgba(212, 175, 55, 0.1);
        }

        .section-title {
            color: var(--gold-primary);
            font-size: 24px;
            font-weight: bold;
            margin-bottom: 20px;
            border-bottom: 2px solid var(--gold-primary);
            padding-bottom: 10px;
        }

        .form-control, .form-select {
            background-color: #1a1a1f;
            border: 1px solid var(--border-color);
            color: var(--text-light);
        }

        .form-control:focus, .form-select:focus {
            background-color: #1a1a1f;
            border-color: var(--gold-primary);
            color: var(--text-light);
            box-shadow: 0 0 0 0.2rem rgba(212, 175, 55, 0.25);
        }

        .btn-primary {
            background-color: var(--gold-primary);
            border-color: var(--gold-primary);
            color: var(--black-bg);
            font-weight: bold;
            transition: all 0.3s ease;
        }

        .btn-primary:hover {
            background-color: #f4e4a6;
            border-color: #f4e4a6;
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(212, 175, 55, 0.4);
        }

        .lawyer-info-card {
            background: linear-gradient(135deg, rgba(212, 175, 55, 0.15) 0%, rgba(212, 175, 55, 0.05) 100%);
            border: 2px solid var(--gold-primary);
            border-radius: 10px;
            padding: 20px;
            margin-bottom: 20px;
            text-align: center;
        }

        .lawyer-name {
            font-size: 20px;
            font-weight: bold;
            color: var(--gold-primary);
            margin-bottom: 10px;
        }

        .lawyer-phone {
            font-size: 16px;
            color: var(--text-light);
            margin-bottom: 10px;
        }

        .balance-display {
            background: linear-gradient(135deg, rgba(212, 175, 55, 0.2) 0%, rgba(212, 175, 55, 0.05) 100%);
            border: 2px solid var(--gold-primary);
            border-radius: 10px;
            padding: 30px;
            text-align: center;
            margin-bottom: 20px;
        }

        .balance-amount {
            font-size: 32px;
            font-weight: bold;
            color: var(--gold-primary);
            margin-bottom: 10px;
        }

        .balance-reason {
            font-size: 14px;
            color: #a1a1aa;
        }

        .messages-container {
            background-color: #0a0a0f;
            border: 1px solid var(--border-color);
            border-radius: 10px;
            height: 400px;
            overflow-y: auto;
            padding: 15px;
            margin-bottom: 20px;
        }

        .message {
            margin-bottom: 15px;
            padding: 10px;
            border-radius: 5px;
            animation: slideIn 0.3s ease;
        }

        .message.sent {
            background-color: rgba(212, 175, 55, 0.2);
            margin-left: 20px;
            text-align: left;
        }

        .message.received {
            background-color: rgba(255, 255, 255, 0.05);
            margin-right: 20px;
            text-align: right;
        }

        @keyframes slideIn {
            from {
                opacity: 0;
                transform: translateY(10px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .cases-table {
            background-color: #141419;
            border: 1px solid var(--border-color);
            border-radius: 10px;
            overflow: hidden;
        }

        .cases-table thead {
            background-color: rgba(212, 175, 55, 0.2);
        }

        .cases-table thead th {
            color: var(--gold-primary);
            border-bottom: 2px solid var(--gold-primary);
            font-weight: bold;
        }

        .cases-table tbody tr {
            border-bottom: 1px solid var(--border-color);
            transition: background-color 0.2s ease;
        }

        .cases-table tbody tr:hover {
            background-color: rgba(212, 175, 55, 0.05);
        }

        .status-badge {
            display: inline-block;
            padding: 5px 10px;
            border-radius: 5px;
            font-size: 12px;
            font-weight: bold;
        }

        .status-pending {
            background-color: rgba(255, 0, 0, 0.2);
            color: #ff6b6b;
        }

        .status-approved {
            background-color: rgba(255, 193, 7, 0.2);
            color: #ffc107;
        }

        .status-in-progress {
            background-color: rgba(76, 175, 80, 0.2);
            color: #4caf50;
        }

        .status-completed {
            background-color: rgba(33, 150, 243, 0.2);
            color: #2196f3;
        }
    </style>
</head>
<body>

<div class="client-dashboard">
    <!-- رأس الصفحة -->
    <div class="section-card">
        <h1 style="color: var(--gold-primary); margin: 0;">👤 لوحة تحكم الموكل</h1>
        <p style="margin: 0; color: #a1a1aa;">مرحباً، <?php echo $_SESSION['full_name'] ?? 'الموكل'; ?></p>
    </div>

    <!-- قائمة التنقل (الأقسام الخمسة) -->
    <ul class="nav nav-tabs" id="clientDashboardTabs" role="tablist">
        <li class="nav-item" role="presentation">
            <button class="nav-link active" id="financials-tab" data-bs-toggle="tab" data-bs-target="#financials" type="button">
                💰 1. الحسابات والمبالغ المالية
            </button>
        </li>
        <li class="nav-item" role="presentation">
            <button class="nav-link" id="security-tab" data-bs-toggle="tab" data-bs-target="#security" type="button">
                🔐 2. حماية الحساب
            </button>
        </li>
        <li class="nav-item" role="presentation">
            <button class="nav-link" id="chat-tab" data-bs-toggle="tab" data-bs-target="#chat" type="button">
                💬 3. الشات والتواصل
            </button>
        </li>
        <li class="nav-item" role="presentation">
            <button class="nav-link" id="add-cases-tab" data-bs-toggle="tab" data-bs-target="#add-cases" type="button">
                ➕ 4. إضافة القضايا
            </button>
        </li>
        <li class="nav-item" role="presentation">
            <button class="nav-link" id="track-cases-tab" data-bs-toggle="tab" data-bs-target="#track-cases" type="button">
                📋 5. متابعة القضايا
            </button>
        </li>
    </ul>

    <!-- محتوى الأقسام -->
    <div class="tab-content" id="clientDashboardContent">

        <!-- ================================ -->
        <!-- 1. القسم الأول: الحسابات والمبالغ المالية -->
        <!-- ================================ -->
        <div class="tab-pane fade show active" id="financials" role="tabpanel">
            <div class="section-card">
                <h2 class="section-title">💰 الحسابات والمبالغ المالية</h2>
                
                <!-- عرض الرصيد المستحق -->
                <div class="balance-display">
                    <div class="balance-amount">
                        <?php echo number_format($_SESSION['outstanding_balance'] ?? 0, 2); ?> ج.م
                    </div>
                    <div class="balance-reason">
                        المبلغ المستحق للمكتب
                    </div>
                    <div style="margin-top: 10px; color: #a1a1aa; font-size: 12px;">
                        تم إدخال هذه البيانات من قِبل الأستاذ أحمد حجازي شخصياً
                    </div>
                </div>

                <!-- ملاحظة مهمة -->
                <div class="alert alert-info" style="border-color: var(--gold-primary); background-color: rgba(212, 175, 55, 0.1);">
                    <strong>📝 ملاحظة:</strong> البيانات المالية والأسباب يتم إدخالها من قِبل الأستاذ أحمد حجازي من لوحة تحكمه. أنت تراها هنا للعلم فقط.
                </div>

                <!-- بيانات إضافية إن وجدت -->
                <div style="margin-top: 20px;">
                    <p style="color: #a1a1aa; font-size: 14px;">
                        ⏰ آخر تحديث: <span id="last-update">الآن</span>
                    </p>
                </div>
            </div>
        </div>

        <!-- ================================ -->
        <!-- 2. القسم الثاني: حماية الحساب -->
        <!-- ================================ -->
        <div class="tab-pane fade" id="security" role="tabpanel">
            <div class="section-card">
                <h2 class="section-title">🔐 حماية الحساب - تغيير كلمة المرور</h2>
                
                <form method="POST" action="client_portal.php?action=change_password">
                    <div class="mb-3">
                        <label for="current_password" class="form-label">كلمة المرور الحالية</label>
                        <input type="password" class="form-control" id="current_password" name="current_password" required>
                    </div>

                    <div class="mb-3">
                        <label for="new_password" class="form-label">كلمة المرور الجديدة</label>
                        <input type="password" class="form-control" id="new_password" name="new_password" required>
                    </div>

                    <div class="mb-3">
                        <label for="confirm_password" class="form-label">تأكيد كلمة المرور الجديدة</label>
                        <input type="password" class="form-control" id="confirm_password" name="confirm_password" required>
                    </div>

                    <button type="submit" class="btn btn-primary">🔄 تحديث كلمة المرور</button>
                </form>

                <div style="margin-top: 20px; padding: 15px; background-color: rgba(76, 175, 80, 0.1); border-radius: 5px;">
                    <p style="margin: 0; color: #4caf50;">✅ تأكد من أن كلمة المرور الجديدة قوية وتختلف عن القديمة.</p>
                </div>
            </div>
        </div>

        <!-- ================================ -->
        <!-- 3. القسم الثالث: الشات والتواصل -->
        <!-- ================================ -->
        <div class="tab-pane fade" id="chat" role="tabpanel">
            <div class="section-card">
                <h2 class="section-title">💬 الشات والتواصل المباشر</h2>
                
                <!-- بطاقة معلومات المحامي -->
                <div class="lawyer-info-card">
                    <div class="lawyer-name">👨‍⚖️ الأستاذ أحمد حجازي</div>
                    <div style="color: #d4af37; margin-bottom: 15px;">المستشار القانوني الرئيسي</div>
                    <div class="lawyer-phone">
                        📱 <a href="tel:01011521135" style="color: var(--gold-primary); text-decoration: none;">01011521135</a>
                    </div>
                </div>

                <!-- منطقة الرسائل -->
                <div style="margin-bottom: 20px;">
                    <p style="font-weight: bold; color: var(--gold-primary); margin-bottom: 10px;">المحادثات:</p>
                    <div class="messages-container" id="messagesContainer">
                        <!-- الرسائل تُجلب هنا بواسطة JavaScript/AJAX -->
                        <div style="text-align: center; color: #a1a1aa; padding: 20px;">
                            <p>لا توجد رسائل بعد</p>
                        </div>
                    </div>
                </div>

                <!-- إدخال الرسالة الجديدة -->
                <form method="POST" action="chat_api.php?action=send_message" id="chatForm">
                    <div class="input-group" style="margin-bottom: 20px;">
                        <textarea class="form-control" id="messageInput" name="message" placeholder="اكتب رسالتك هنا..." rows="3" required></textarea>
                        <button class="btn btn-primary" type="submit">📤 إرسال</button>
                    </div>
                </form>

                <div style="padding: 15px; background-color: rgba(212, 175, 55, 0.1); border-radius: 5px;">
                    <p style="margin: 0; font-size: 12px; color: #d4af37;">💡 يمكنك التواصل مع الأستاذ أحمد حجازي في أي وقت</p>
                </div>
            </div>
        </div>

        <!-- ================================ -->
        <!-- 4. القسم الرابع: إضافة القضايا -->
        <!-- ================================ -->
        <div class="tab-pane fade" id="add-cases" role="tabpanel">
            <div class="section-card">
                <h2 class="section-title">➕ إضافة قضية جديدة</h2>
                
                <form method="POST" action="client_portal.php?action=add_case" enctype="multipart/form-data">
                    <div class="mb-3">
                        <label for="case_title" class="form-label">عنوان القضية</label>
                        <input type="text" class="form-control" id="case_title" name="case_title" placeholder="مثال: قضية توكيل عام" required>
                    </div>

                    <div class="mb-3">
                        <label for="case_details" class="form-label">تفاصيل القضية</label>
                        <textarea class="form-control" id="case_details" name="case_details" placeholder="اكتب تفاصيل القضية بشكل مفصل..." rows="5" required></textarea>
                    </div>

                    <div class="mb-3">
                        <label for="case_documents" class="form-label">رفع المستندات (اختياري)</label>
                        <input type="file" class="form-control" id="case_documents" name="case_documents[]" multiple accept=".pdf,.doc,.docx,.jpg,.png">
                        <small style="color: #a1a1aa;">يمكنك رفع ملفات PDF أو صور أو مستندات أخرى</small>
                    </div>

                    <button type="submit" class="btn btn-primary">✅ إضافة القضية</button>
                </form>

                <div style="margin-top: 20px; padding: 15px; background-color: rgba(33, 150, 243, 0.1); border-radius: 5px;">
                    <p style="margin: 0; color: #2196f3;">ℹ️ سيتم مراجعة القضية من قِبل الأستاذ أحمد حجازي، وستظهر حالتها في قسم "متابعة القضايا"</p>
                </div>
            </div>
        </div>

        <!-- ================================ -->
        <!-- 5. القسم الخامس: متابعة القضايا -->
        <!-- ================================ -->
        <div class="tab-pane fade" id="track-cases" role="tabpanel">
            <div class="section-card">
                <h2 class="section-title">📋 متابعة حالة القضايا</h2>
                
                <!-- توضيح الحالات -->
                <div style="margin-bottom: 20px; padding: 15px; background-color: rgba(212, 175, 55, 0.1); border-radius: 5px;">
                    <p style="margin: 0; font-size: 12px;">
                        <span class="status-badge status-pending">🔴 قيد المراجعة</span> &nbsp;
                        <span class="status-badge status-approved">🟡 موافق عليها</span> &nbsp;
                        <span class="status-badge status-in-progress">🟢 قيد العمل</span> &nbsp;
                        <span class="status-badge status-completed">🔵 مكتملة</span>
                    </p>
                </div>

                <!-- جدول القضايا -->
                <table class="cases-table table" style="margin-bottom: 0;">
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>عنوان القضية</th>
                            <th>تاريخ الإضافة</th>
                            <th>الحالة</th>
                            <th>الإجراء</th>
                        </tr>
                    </thead>
                    <tbody id="casesTableBody">
                        <!-- الصفوف تُجلب هنا من قاعدة البيانات -->
                        <tr>
                            <td colspan="5" style="text-align: center; padding: 20px; color: #a1a1aa;">
                                جاري تحميل القضايا...
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>

    </div>
</div>

<!-- Bootstrap JavaScript -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>

<script>
    // تحميل الرسائل والقضايا عند فتح الصفحة
    document.addEventListener('DOMContentLoaded', function() {
        loadMessages();
        loadCases();

        // إعادة تحميل الرسائل كل 3 ثوان (polling)
        setInterval(loadMessages, 3000);
    });

    // تحميل الرسائل من API
    function loadMessages() {
        fetch('chat_api.php?get_messages&contact_id=<?php echo $_SESSION['user_id']; ?>')
            .then(response => response.json())
            .then(data => {
                const container = document.getElementById('messagesContainer');
                container.innerHTML = '';
                
                if (data.messages && data.messages.length > 0) {
                    data.messages.forEach(msg => {
                        const messageDiv = document.createElement('div');
                        messageDiv.className = 'message ' + (msg.sender_id == <?php echo $_SESSION['user_id']; ?> ? 'sent' : 'received');
                        messageDiv.innerHTML = `
                            <strong>${msg.sender_name}</strong><br>
                            ${msg.message}<br>
                            <small style="color: #a1a1aa;">${msg.created_at}</small>
                        `;
                        container.appendChild(messageDiv);
                    });
                    container.scrollTop = container.scrollHeight;
                } else {
                    container.innerHTML = '<div style="text-align: center; color: #a1a1aa; padding: 20px;"><p>لا توجد رسائل بعد</p></div>';
                }
            })
            .catch(error => console.error('Error loading messages:', error));
    }

    // تحميل القضايا من API
    function loadCases() {
        fetch('client_portal.php?action=get_cases')
            .then(response => response.json())
            .then(data => {
                const tbody = document.getElementById('casesTableBody');
                tbody.innerHTML = '';
                
                if (data.cases && data.cases.length > 0) {
                    data.cases.forEach((c, index) => {
                        const row = document.createElement('tr');
                        const statusClass = 'status-' + c.status;
                        const statusText = {
                            'pending': '🔴 قيد المراجعة',
                            'approved': '🟡 موافق عليها',
                            'in-progress': '🟢 قيد العمل',
                            'completed': '🔵 مكتملة'
                        }[c.status] || c.status;
                        
                        row.innerHTML = `
                            <td>${index + 1}</td>
                            <td>${c.title}</td>
                            <td>${c.created_at}</td>
                            <td><span class="status-badge ${statusClass}">${statusText}</span></td>
                            <td><button class="btn btn-sm btn-outline-warning" onclick="viewCase(${c.id})">عرض</button></td>
                        `;
                        tbody.appendChild(row);
                    });
                } else {
                    tbody.innerHTML = '<tr><td colspan="5" style="text-align: center; padding: 20px; color: #a1a1aa;">لا توجد قضايا بعد</td></tr>';
                }
            })
            .catch(error => console.error('Error loading cases:', error));
    }

    // دالة عرض تفاصيل القضية
    function viewCase(caseId) {
        alert('سيتم عرض تفاصيل القضية #' + caseId);
        // يمكن فتح modal أو صفحة جديدة
    }

    // إرسال الرسالة
    document.getElementById('chatForm').addEventListener('submit', function(e) {
        e.preventDefault();
        const message = document.getElementById('messageInput').value;
        
        fetch('chat_api.php?action=send_message', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded'
            },
            body: 'message=' + encodeURIComponent(message) + '&receiver_id=2' // 2 = ID الأستاذ أحمد
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                document.getElementById('messageInput').value = '';
                loadMessages();
            } else {
                alert('خطأ في إرسال الرسالة');
            }
        })
        .catch(error => console.error('Error:', error));
    });
</script>

</body>
</html>
```

---

## ⚙️ الخطوات التنفيذية:

### 1. **استبدل محتوى `client_portal.php` بالكود أعلاه:**
   - نسخ الكود بالكامل
   - ضعه في ملف `client_portal.php`
   - احفظ الملف

### 2. **ربط قاعدة البيانات:**
   ```php
   // في أول الملف
   <?php
   session_start();
   require 'db.php';

   // معالجة الإجراءات
   if ($_SERVER['REQUEST_METHOD'] === 'POST') {
       // معالجة تغيير كلمة المرور
       // معالجة إضافة قضية جديدة
   }
   ?>
   ```

### 3. **تطوير `chat_api.php` و API الأخرى:**
   - تنفيذ جلب الرسائل
   - تنفيذ إرسال الرسائل
   - تنفيذ جلب القضايا

### 4. **اختبر الأقسام الخمسة:**
   - ✅ الحسابات المالية
   - ✅ تغيير الباسورد
   - ✅ الشات
   - ✅ إضافة قضايا
   - ✅ متابعة القضايا

---

## 🔑 النقاط المهمة:

```
✅ استخدم الكود المعطى بالظبط
✅ الأقسام الخمسة يجب أن تكون واضحة جداً
✅ كل قسم مرتبط بـ Backend محدد
✅ استخدم Bootstrap للتنسيق
✅ اختبر الـ JavaScript والـ AJAX
✅ تأكد من الترجمة العربية
```

---

## 📞 معلومات المحامي (ثابتة):

```
الاسم: الأستاذ أحمد حجازي
الرقم: 01011521135
البريد: ahmed@hegazi-law.com
ID في قاعدة البيانات: 2
```

---

**يا بشمهندس، الكود جاهز ومكتوب بالظبط! انسخه واستخدمه فوراً! 🚀**

