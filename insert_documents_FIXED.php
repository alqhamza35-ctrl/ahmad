<?php
session_start();
require_once 'db.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

$current_role = $_SESSION['role'];
$current_name = $_SESSION['full_name'];
$current_user_id = $_SESSION['user_id'];
$lang = 'ar';
$_SESSION['lang'] = 'ar';

$message = '';
$error = '';

// معالجة AJAX لجلب القضايا بناءً على الموكل المختار
if(isset($_GET['get_cases_json'])) {
    header('Content-Type: application/json');
    $client_id = intval($_GET['client_id'] ?? 0);

    if($client_id > 0) {
        $stmt = $pdo->prepare("SELECT id, title FROM client_data WHERE client_id = ? ORDER BY created_at DESC");
        $stmt->execute([$client_id]);
        $cases = $stmt->fetchAll();
        echo json_encode($cases);
    } else {
        echo json_encode([]);
    }
    exit;
}

// رفع مستند جديد
if(isset($_POST['upload_document'])) {
    $client_id = intval($_POST['client_id'] ?? 0);
    $case_id = intval($_POST['case_id'] ?? 0);
    $document_name = trim($_POST['document_name'] ?? '');

    // تحديد صلاحيات الرؤية من الـ checkbox
    $visible_to = $_POST['visible_to'] ?? [];
    $visible_to_assistants = in_array('assistants', $visible_to) ? 1 : 0;
    $visible_to_client = in_array('client', $visible_to) ? 1 : 0;

    if($client_id > 0 && $case_id > 0 && isset($_FILES['document']) && $_FILES['document']['error'] === UPLOAD_ERR_OK && !empty($document_name)) {
        $file = $_FILES['document'];
        $file_ext = pathinfo($file['name'], PATHINFO_EXTENSION);
        $allowed_exts = ['pdf', 'doc', 'docx', 'jpg', 'jpeg', 'png'];

        if(in_array(strtolower($file_ext), $allowed_exts)) {
            $upload_dir = 'uploads/documents/';
            if(!file_exists($upload_dir)) mkdir($upload_dir, 0777, true);

            $file_name = 'doc_' . time() . '_' . uniqid() . '.' . $file_ext;
            $file_path = $upload_dir . $file_name;

            if(move_uploaded_file($file['tmp_name'], $file_path)) {
                $stmt = $pdo->prepare("INSERT INTO documents (case_id, document_name, file_path, uploaded_by, uploaded_at, visible_to_assistants, visible_to_client)
                                      VALUES (?, ?, ?, ?, NOW(), ?, ?)");
                $stmt->execute([$case_id, $document_name, $file_path, $current_user_id, $visible_to_assistants, $visible_to_client]);
                $message = $lang === 'ar' ? '✅ تم رفع المستند بنجاح' : '✅ Document uploaded successfully';
            }
        } else {
            $error = $lang === 'ar' ? '❌ نوع ملف غير مدعوم' : '❌ Unsupported file type';
        }
    } else {
        $error = $lang === 'ar' ? '❌ يرجى ملء جميع الحقول والموكل والقضية' : '❌ Please fill all fields, client and case';
    }
}

// جلب قائمة الموكلين (للأدمن والمحامي والمساعد)
$clients = [];
if($current_role === 'admin' || $current_role === 'lawyer' || $current_role === 'assistant') {
    $stmt = $pdo->query("SELECT id, full_name, phone FROM users WHERE role = 'client' ORDER BY full_name ASC");
    $clients = $stmt->fetchAll();
}

// جلب القضايا (ستُملأ ديناميكياً بـ JavaScript)
$selected_client_id = isset($_GET['client_id']) ? intval($_GET['client_id']) : 0;
$cases = [];
if($selected_client_id > 0) {
    $stmt = $pdo->prepare("SELECT id, title FROM client_data WHERE client_id = ? ORDER BY created_at DESC");
    $stmt->execute([$selected_client_id]);
    $cases = $stmt->fetchAll();
}

// جلب المستندات المرفوعة بناءً على الدور مع مراعاة صلاحيات الرؤية
$documents = [];
if($current_role === 'admin') {
    // Admin يرى جميع المستندات
    $stmt = $pdo->prepare("SELECT d.*, c.title as case_title, u.full_name as client_name
                          FROM documents d
                          LEFT JOIN client_data c ON d.case_id = c.id
                          LEFT JOIN users u ON c.client_id = u.id
                          ORDER BY d.uploaded_at DESC");
    $stmt->execute();
    $documents = $stmt->fetchAll();
} else if($current_role === 'lawyer' && $selected_client_id > 0) {
    $stmt = $pdo->prepare("SELECT d.*, c.title as case_title, u.full_name as client_name
                          FROM documents d
                          LEFT JOIN client_data c ON d.case_id = c.id
                          LEFT JOIN users u ON c.client_id = u.id
                          WHERE c.client_id = ?
                          ORDER BY d.uploaded_at DESC");
    $stmt->execute([$selected_client_id]);
    $documents = $stmt->fetchAll();
} else if($current_role === 'assistant') {
    // المساعد يرى فقط المستندات المسموح له برؤيتها
    $stmt = $pdo->prepare("SELECT d.*, c.title as case_title, u.full_name as client_name
                          FROM documents d
                          LEFT JOIN client_data c ON d.case_id = c.id
                          LEFT JOIN users u ON c.client_id = u.id
                          WHERE d.visible_to_assistants = 1
                          ORDER BY d.uploaded_at DESC");
    $stmt->execute();
    $documents = $stmt->fetchAll();
} else if($current_role === 'client') {
    $stmt = $pdo->prepare("SELECT d.*, c.title as case_title FROM documents d
                          LEFT JOIN client_data c ON d.case_id = c.id
                          WHERE c.client_id = ? AND d.visible_to_client = 1
                          ORDER BY d.uploaded_at DESC");
    $stmt->execute([$current_user_id]);
    $documents = $stmt->fetchAll();
}
?>
<!DOCTYPE html>
<html lang="<?= $lang ?>" dir="<?= $lang === 'ar' ? 'rtl' : 'ltr' ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $lang === 'ar' ? 'رفع المستندات' : 'Upload Documents' ?> - مكتب أحمد حجازي</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@400;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="global.css">
    <style>
        :root {
            --green-primary: #064e3b;
            --green-hover: #065f46;
            --green-light: #ecfdf5;
            --green-border: #a7f3d0;
            --gold: #c5a85c;
            --bg-canvas: #09090b;
            --bg-card: #1a1a22;
            --text-main: #f4f4f5;
            --text-muted: #a1a1aa;
            --border-color: #2a2a35;
            --radius-lg: 24px;
            --radius-md: 12px;
            --radius-sm: 8px;
            --success: #10b981;
            --danger: #ef4444;
            --shadow-sm: 0 1px 3px rgba(0,0,0,0.3);
            --shadow-md: 0 4px 12px rgba(0,0,0,0.4);
        }
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: var(--bg-canvas);
            color: var(--text-main);
            direction: <?= $lang === 'ar' ? 'rtl' : 'ltr' ?>;
            padding: 0;
            min-height: 100vh;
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


        .top-bar {
            background: var(--bg-card);
            border-bottom: 2px solid var(--gold);
            padding: 16px 32px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            position: sticky;
            top: 0;
            z-index: 100;
            box-shadow: var(--shadow-sm);
        }
        .top-bar h1 {
            font-size: 18px;
            font-weight: 800;
            color: var(--green-primary);
            display: flex;
            align-items: center;
            gap: 10px;
        }
        .top-bar .back-link {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 10px 20px;
            background: #141419;
            color: var(--gold);
            text-decoration: none;
            border-radius: var(--radius-md);
            font-weight: 700;
            font-size: 13px;
            border: 1px solid var(--gold);
            transition: all 0.3s;
        }
        .top-bar .back-link:hover {
            background: var(--gold);
            color: var(--green-primary);
        }

        .container {
            max-width: 1100px;
            margin: 0 auto;
            padding: 32px 20px;
        }

        .alert {
            padding: 14px 20px;
            border-radius: var(--radius-md);
            margin-bottom: 20px;
            font-weight: 600;
            font-size: 14px;
        }
        .alert-success {
            background: #1a2a1a;
            color: var(--gold);
            border-right: 4px solid var(--gold);
        }
        .alert-danger {
            background: #fef2f2;
            color: var(--danger);
            border-right: 4px solid var(--danger);
        }

        .panel-card {
            background: var(--bg-card);
            border: 1px solid var(--border-color);
            border-radius: var(--radius-lg);
            padding: 28px;
            margin-bottom: 28px;
            box-shadow: var(--shadow-sm);
        }
        .panel-title {
            margin-bottom: 24px;
            padding-bottom: 16px;
            border-bottom: 2px solid var(--gold);
        }
        .panel-title h2 {
            font-size: 20px;
            font-weight: 800;
            color: var(--gold);
        }
        .panel-title p {
            font-size: 13px;
            color: var(--text-muted);
            margin-top: 4px;
        }

        .form-grid-2 {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 20px;
            margin-bottom: 20px;
        }
        .form-group {
            margin-bottom: 20px;
        }
        .form-group label {
            display: block;
            font-size: 13px;
            font-weight: 700;
            color: var(--text-main);
            margin-bottom: 8px;
        }
        .form-control {
            width: 100%;
            padding: 12px 16px;
            border: 1px solid var(--border-color);
            border-radius: var(--radius-md);
            outline: none;
            font-size: 13px;
            font-family: inherit;
            background: #141419;
            color: var(--text-main);
            transition: border-color 0.2s;
        }
        .form-control:focus {
            border-color: var(--gold);
            box-shadow: 0 0 0 3px rgba(197, 168, 92, 0.15);
        }
        select.form-control {
            appearance: none;
            background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='12' height='12' viewBox='0 0 12 12'%3E%3Cpath fill='%2371717a' d='M6 8L1 3h10z'/%3E%3C/svg%3E");
            background-repeat: no-repeat;
            background-position: left 12px center;
            padding-left: 36px;
        }

        .visibility-section {
            background: #141419;
            padding: 20px;
            border-radius: 16px;
            border: 1px solid var(--border-color);
            margin-bottom: 24px;
        }
        .visibility-section .section-title {
            display: block;
            font-size: 14px;
            font-weight: 800;
            color: var(--gold);
            margin-bottom: 12px;
        }
        .visibility-option {
            display: flex;
            align-items: center;
            gap: 10px;
            font-size: 13px;
            font-weight: 700;
            color: var(--text-main);
            cursor: pointer;
            padding: 8px 0;
        }
        .visibility-option input[type="checkbox"] {
            width: 18px;
            height: 18px;
            accent-color: var(--green-primary);
            cursor: pointer;
        }

        .btn-submit {
            background: var(--green-primary);
            color: #fff;
            border: 2px solid var(--gold);
            padding: 14px 28px;
            border-radius: var(--radius-md);
            font-size: 14px;
            font-weight: 700;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            transition: all 0.3s;
        }
        .btn-submit:hover {
            background: var(--gold);
            color: var(--green-primary);
        }

        /* Document listing grid */
        .doc-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(280px, 1fr));
            gap: 16px;
        }
        .doc-card {
            background: var(--bg-card);
            border: 1px solid var(--border-color);
            border-radius: var(--radius-md);
            padding: 18px;
            transition: box-shadow 0.2s;
        }
        .doc-card:hover {
            box-shadow: var(--shadow-md);
        }
        .doc-card h4 {
            color: var(--gold);
            font-size: 15px;
            margin-bottom: 8px;
        }
        .doc-card .doc-info {
            font-size: 12px;
            color: var(--text-muted);
            margin: 4px 0;
        }
        .doc-card .doc-info strong {
            color: var(--text-main);
        }
        .doc-card .visibility-badge {
            display: inline-block;
            font-size: 11px;
            padding: 3px 10px;
            border-radius: 20px;
            margin: 6px 0 8px;
            font-weight: 600;
        }
        .badge-all { background: #dbeafe; color: #1e40af; }
        .badge-assistants { background: var(--green-light); color: var(--green-primary); }
        .badge-client { background: #fef3c7; color: #92400e; }
        .badge-both { background: #ede9fe; color: #5b21b6; }
        .doc-link {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            margin-top: 8px;
            padding: 8px 14px;
            background: var(--green-primary);
            color: #fff;
            text-decoration: none;
            border-radius: var(--radius-sm);
            font-weight: 700;
            font-size: 12px;
            transition: opacity 0.2s;
        }
        .doc-link:hover { opacity: 0.85; }

        .empty-state {
            text-align: center;
            padding: 60px 20px;
            color: var(--text-muted);
        }
        .empty-state .empty-icon {
            font-size: 56px;
            margin-bottom: 16px;
            opacity: 0.4;
        }
        .empty-state h3 {
            font-size: 18px;
            margin-bottom: 6px;
            color: var(--text-main);
        }
        .empty-state p { font-size: 13px; }

        @media (max-width: 768px) {
            .form-grid-2 { grid-template-columns: 1fr; }
            .container { padding: 20px 12px; }
            .panel-card { padding: 20px; }
            .top-bar { padding: 12px 16px; flex-wrap: wrap; gap: 10px; }
            .doc-grid { grid-template-columns: 1fr; }
        }
    </style>
</head>
<body>
<?php include 'sidebar.php'; ?>
<div class="main-content-wrapper">

<div class="top-bar" style="position:static;margin-bottom:25px;border-radius:var(--radius-lg);">
    <h1><i class="fa-solid fa-file-arrow-up"></i> <?= $lang === 'ar' ? 'رفع المستندات' : 'Upload Documents' ?></h1>
    <a href="<?= $current_role === 'client' ? 'client_portal.php' : 'dashboard.php' ?>" class="back-link">
        <i class="fa-solid fa-arrow-right"></i> <?= $lang === 'ar' ? 'العودة للوحة التحكم' : 'Back to Dashboard' ?>
    </a>
</div>

<div class="container" style="max-width:100%;padding:0;">

    <?php if($message): ?>
    <div class="alert alert-success"><i class="fa-solid fa-circle-check"></i> <?= $message ?></div>
    <?php endif; ?>
    <?php if($error): ?>
    <div class="alert alert-danger"><i class="fa-solid fa-circle-exclamation"></i> <?= $error ?></div>
    <?php endif; ?>

    <!-- ===== كرت رفع المستندات المطور ===== -->
    <div class="panel-card">
        <div class="panel-title">
            <h2><i class="fa-solid fa-cloud-arrow-up"></i> <?= $lang === 'ar' ? 'رفع مستند جديد وتحديد صلاحيات الرؤية' : 'Upload New Document & Set Visibility' ?></h2>
            <p><?= $lang === 'ar' ? 'بصفتك المسؤول، يمكنك التحكم بمن يمكنه استعراض هذا الملف.' : 'As an admin, you control who can view this file.' ?></p>
        </div>

        <form action="insert_documents.php" method="POST" enctype="multipart/form-data">

            <?php if($current_role === 'admin' || $current_role === 'lawyer' || $current_role === 'assistant'): ?>
            <div class="form-grid-2">
                <div class="form-group">
                    <label><i class="fa-solid fa-user"></i> <?= $lang === 'ar' ? 'اختر الموكل' : 'Select Client' ?> *</label>
                    <select name="client_id" id="client_select" class="form-control" required onchange="loadCases(this.value)">
                        <option value="">-- <?= $lang === 'ar' ? 'اختر موكل' : 'Select a client' ?> --</option>
                        <?php foreach($clients as $client): ?>
                        <option value="<?= $client['id'] ?>" <?= $selected_client_id === $client['id'] ? 'selected' : '' ?>>
                            👤 <?= htmlspecialchars($client['full_name']) ?> (<?= htmlspecialchars($client['phone']) ?>)
                        </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group" id="case_group_lawyer" style="display: <?= $selected_client_id > 0 ? 'block' : 'none' ?>;">
                    <label><i class="fa-solid fa-scale-balanced"></i> <?= $lang === 'ar' ? 'اختر القضية' : 'Select Case' ?> *</label>
                    <select name="case_id" id="case_select" class="form-control" required>
                        <option value="">-- <?= $lang === 'ar' ? 'اختر قضية' : 'Select a case' ?> --</option>
                        <?php foreach($cases as $case): ?>
                        <option value="<?= $case['id'] ?>">⚖️ <?= htmlspecialchars($case['title']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>
            <?php else: ?>
            <input type="hidden" name="client_id" value="<?= $current_user_id ?>">
            <input type="hidden" name="case_id" id="case_select" value="">
            <?php endif; ?>

            <div class="form-group">
                <label><i class="fa-solid fa-heading"></i> <?= $lang === 'ar' ? 'عنوان أو اسم المستند' : 'Document Title' ?> *</label>
                <input type="text" name="document_name" class="form-control" placeholder="<?= $lang === 'ar' ? 'مثال: عقد تأسيس، مذكرة دفاع...' : 'Example: Contract, Legal memo...' ?>" required>
            </div>

            <div class="form-group">
                <label><i class="fa-solid fa-paperclip"></i> <?= $lang === 'ar' ? 'الملف' : 'File' ?> * (PDF, DOC, DOCX, JPG, PNG)</label>
                <input type="file" name="document" class="form-control" accept=".pdf,.doc,.docx,.jpg,.jpeg,.png" required>
            </div>

            <!-- قسّم صلاحيات الرؤية -->
            <div class="visibility-section">
                <span class="section-title"><i class="fa-solid fa-eye-slash"></i> <?= $lang === 'ar' ? 'تحديد من يشوف المستند (صلاحيات الوصول):' : 'Document Visibility Permissions:' ?></span>
                <div style="display: flex; flex-direction: column; gap: 4px;">
                    <label class="visibility-option">
                        <input type="checkbox" name="visible_to[]" value="assistants" checked>
                        <span>👨‍💼 <?= $lang === 'ar' ? 'طاقم العمل والمساعدين (يشوفه كل المساعدين والآدمن تلقائياً)' : 'Staff & Assistants (visible to all assistants + admin)' ?></span>
                    </label>
                    <label class="visibility-option">
                        <input type="checkbox" name="visible_to[]" value="client">
                        <span>👤 <?= $lang === 'ar' ? 'الموكل (السماح للموكل المرتبط بهذه القضية برؤية وتحميل الملف من حسابه)' : 'Client (allow the client to view & download from their portal)' ?></span>
                    </label>
                </div>
            </div>

            <button type="submit" name="upload_document" class="btn-submit">
                <i class="fa-solid fa-cloud-arrow-up"></i> <?= $lang === 'ar' ? 'رفع المستند وحفظ الصلاحيات' : 'Upload & Save Permissions' ?>
            </button>
        </form>
    </div>

    <!-- ===== قائمة المستندات المرفوعة ===== -->
    <div class="panel-card">
        <div class="panel-title">
            <h2><i class="fa-solid fa-list"></i> <?= $lang === 'ar' ? 'المستندات المرفوعة' : 'Uploaded Documents' ?></h2>
        </div>

        <?php if(count($documents) > 0): ?>
        <div class="doc-grid">
            <?php foreach($documents as $doc): ?>
            <div class="doc-card">
                <h4><i class="fa-solid fa-file-lines"></i> <?= htmlspecialchars($doc['document_name']) ?></h4>
                <?php if (isset($doc['client_name'])): ?>
                <div class="doc-info"><strong>👤 <?= $lang === 'ar' ? 'الموكل:' : 'Client:' ?></strong> <?= htmlspecialchars($doc['client_name']) ?></div>
                <?php endif; ?>
                <div class="doc-info">
                    <strong>⚖️ <?= $lang === 'ar' ? 'القضية:' : 'Case:' ?></strong>
                    <?= htmlspecialchars($doc['case_title'] ?? ($lang === 'ar' ? 'غير محددة' : 'Unassigned')) ?>
                </div>
                <div class="doc-info">📅 <?= date('Y-m-d H:i', strtotime($doc['uploaded_at'])) ?></div>
                <?php
                $v = [];
                if (($doc['visible_to_assistants'] ?? 0) == 1) $v[] = 'assistants';
                if (($doc['visible_to_client'] ?? 0) == 1) $v[] = 'client';
                $badge_class = 'badge-all';
                $badge_text = $lang === 'ar' ? 'الكل' : 'All';
                if (count($v) === 2) { $badge_class = 'badge-both'; $badge_text = $lang === 'ar' ? 'مساعدين + موكل' : 'Assistants + Client'; }
                elseif (in_array('assistants', $v)) { $badge_class = 'badge-assistants'; $badge_text = $lang === 'ar' ? 'مساعدين فقط' : 'Assistants only'; }
                elseif (in_array('client', $v)) { $badge_class = 'badge-client'; $badge_text = $lang === 'ar' ? 'موكل فقط' : 'Client only'; }
                ?>
                <div class="visibility-badge <?= $badge_class ?>">
                    <i class="fa-solid fa-eye"></i> <?= $badge_text ?>
                </div>
                <a href="<?= htmlspecialchars($doc['file_path']) ?>" class="doc-link" target="_blank">
                    <i class="fa-solid fa-external-link-alt"></i> <?= $lang === 'ar' ? 'فتح الملف' : 'Open File' ?>
                </a>
            </div>
            <?php endforeach; ?>
        </div>
        <?php else: ?>
        <div class="empty-state">
            <div class="empty-icon"><i class="fa-solid fa-folder-open"></i></div>
            <h3><?= $lang === 'ar' ? 'لا توجد مستندات' : 'No Documents' ?></h3>
            <p><?= $lang === 'ar' ? 'ابدأ برفع المستندات من الأعلى' : 'Start uploading documents from above' ?></p>
        </div>
        <?php endif; ?>
    </div><!-- end container -->

</div><!-- end main-content-wrapper -->

<script>
function loadCases(clientId) {
    const caseSelect = document.getElementById('case_select');
    const caseGroup = document.getElementById('case_group_lawyer');

    if(!clientId) {
        if(caseGroup) caseGroup.style.display = 'none';
        caseSelect.innerHTML = '<option value="">-- <?= $lang === "ar" ? "اختر قضية" : "Select a case" ?> --</option>';
        return;
    }

    if(caseGroup) caseGroup.style.display = 'block';

    fetch('insert_documents.php?get_cases_json=1&client_id=' + clientId)
        .then(response => response.json())
        .then(data => {
            caseSelect.innerHTML = '<option value="">-- <?= $lang === "ar" ? "اختر قضية" : "Select a case" ?> --</option>';
            data.forEach(caseItem => {
                const option = document.createElement('option');
                option.value = caseItem.id;
                option.textContent = '⚖️ ' + caseItem.title;
                caseSelect.appendChild(option);
            });
        })
        .catch(error => console.error('Error:', error));
}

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

document.addEventListener('DOMContentLoaded', function() {
    const clientSelect = document.getElementById('client_select');
    if(clientSelect && clientSelect.value) {
        loadCases(clientSelect.value);
    }
});
</script>

</body>
</html>
