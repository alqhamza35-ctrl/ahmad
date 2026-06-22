<?php
session_start();
require_once 'db.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'client') {
    header("Location: login.php");
    exit;
}
$current_user_id = $_SESSION['user_id'];
$current_name = $_SESSION['full_name'];
$current_role = $_SESSION['role'];
$lang = 'ar';

$msg = "";

// 1. رفع مستندات العميل
if (isset($_POST['btn_upload_doc'])) {
    $case_id = intval($_POST['case_id']);
    if (isset($_FILES['document_file']) && $_FILES['document_file']['error'] == 0) {
        $allowed = ['pdf', 'doc', 'docx', 'jpg', 'jpeg', 'png'];
        $orig_name = $_FILES['document_file']['name'];
        $ext = strtolower(pathinfo($orig_name, PATHINFO_EXTENSION));
        if (in_array($ext, $allowed)) {
            $dir = 'uploads/documents/';
            if (!file_exists($dir)) mkdir($dir, 0777, true);
            $new_name = "client_" . time() . "_" . uniqid() . "." . $ext;
            $dest = $dir . $new_name;
            if (move_uploaded_file($_FILES['document_file']['tmp_name'], $dest)) {
                try {
                    $st = $pdo->prepare("INSERT INTO documents (case_id, document_name, file_path, uploaded_by, visible_to_assistants, visible_to_client) VALUES (?, ?, ?, ?, 1, 1)");
                    $st->execute([$case_id, $orig_name, $dest, $current_user_id]);
                    $msg = "<div class='alert alert-success'>✅ تم إدخال المستند بنجاح.</div>";
                } catch (Exception $e) {
                    $msg = "<div class='alert alert-danger'>❌ حدث خطأ أثناء حفظ المستند.</div>";
                }
            } else {
                $msg = "<div class='alert alert-danger'>❌ فشل رفع الملف.</div>";
            }
        } else {
            $msg = "<div class='alert alert-danger'>❌ صيغة الملف غير مسموحة! الأنواع المسموحة: pdf, doc, docx, jpg, jpeg, png</div>";
        }
    }
}


// جلب قضايا الموكل
try {
    $st = $pdo->prepare("SELECT * FROM client_data WHERE client_id = ? ORDER BY id DESC");
    $st->execute([$current_user_id]);
    $my_cases = $st->fetchAll(PDO::FETCH_ASSOC);
    $total_cases = count($my_cases);
} catch (Exception $e) {
    $my_cases = [];
    $total_cases = 0;
}

// جلب مستندات الموكل
try {
    $st = $pdo->prepare("SELECT d.*, c.title as case_title FROM documents d LEFT JOIN client_data c ON d.case_id = c.id WHERE d.uploaded_by = ? ORDER BY d.uploaded_at DESC");
    $st->execute([$current_user_id]);
    $my_docs = $st->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {
    $my_docs = [];
}

// جلب الرسوم المالية للموكل
$fees = [];
$total_pending = 0;
$total_paid = 0;
$total_overdue = 0;
try {
    $st = $pdo->prepare("SELECT * FROM reasons WHERE client_id = ? ORDER BY created_at DESC");
    $st->execute([$current_user_id]);
    $fees = $st->fetchAll(PDO::FETCH_ASSOC);
    foreach ($fees as $fee) {
        if ($fee['status'] === 'paid') $total_paid += $fee['amount'];
        elseif ($fee['status'] === 'overdue') $total_overdue += $fee['amount'];
        else $total_pending += $fee['amount'];
    }
} catch (Exception $e) {
    $fees = [];
}
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>لوحة تحكم الموكل - نظام حجازي القاضي</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@400;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <link rel="stylesheet" href="global.css">
</head>
<body>
<div class="main-portal-container">
    <?php include 'sidebar.php'; ?>

    <main class="main-content">
        <div class="top-header">
            <div class="top-header-right">
                <div>
                    <div class="greeting">مرحباً، <?= htmlspecialchars($current_name) ?></div>
                    <div class="greeting-sub">نظام إدارة القضايا والمحاماة</div>
                </div>
            </div>
            <div class="header-actions">
                <div class="user-widget">
                    <div class="user-avatar"><?= mb_substr($current_name, 0, 2) ?></div>
                    <div class="user-details">
                        <div class="name"><?= htmlspecialchars($current_name) ?></div>
                        <span class="role-badge">موكل</span>
                    </div>
                </div>
            </div>
        </div>

        <div class="page-header">
            <h1>بوابة الموكل الإلكترونية</h1>
            <p>قضاياك، مستنداتك، ورسومك في مكان واحد</p>
        </div>

        <?php if (!empty($msg)) echo $msg; ?>

        <!-- قائمة القضايا -->
        <div class="card">
            <div class="card-title"><h3><i class="fa-solid fa-folder-open"></i> ملفات القضايا الخاصة بك</h3></div>
            <?php if ($total_cases > 0): ?>
                <div class="table-wrap">
                    <table>
                        <thead>
                            <tr>
                                <th>رقم القضية</th>
                                <th>عنوان القضية</th>
                                <th>التفاصيل</th>
                                <th>الحالة</th>
                                <th>تاريخ الإضافة</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($my_cases as $case): ?>
                                <tr>
                                    <td>#<?= $case['id'] ?></td>
                                    <td><?= htmlspecialchars($case['title']) ?></td>
                                    <td style="max-width:250px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;"><?= htmlspecialchars(mb_substr($case['details'], 0, 80)) ?><?= mb_strlen($case['details']) > 80 ? '...' : '' ?></td>
                                    <td><span class="status-tag <?= $case['status'] === 'active' ? 'done' : 'pending' ?>"><?= $case['status'] === 'active' ? 'نشطة' : 'مؤرشفة' ?></span></td>
                                    <td><?= date('d/m/Y', strtotime($case['created_at'])) ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php else: ?>
                <p style="margin-top:10px;">لا توجد قضايا مسجلة باسمك حالياً.</p>
            <?php endif; ?>
        </div>

        <!-- الرسوم والمستحقات المالية -->
        <div class="card">
            <div class="card-title"><h3><i class="fa-solid fa-coins"></i> الرسوم والمستحقات المالية</h3></div>
            <?php if (!empty($fees)): ?>
                <div class="stats-row" style="grid-template-columns:repeat(3,1fr);margin-bottom:20px;">
                    <div class="card-stat">
                        <div class="stat-icon"><i class="fa-solid fa-clock"></i></div>
                        <span class="stat-label">مستحقة</span>
                        <span class="stat-number"><?= number_format($total_pending, 2) ?> ج.م</span>
                        <span class="stat-footer">⏳ في انتظار الدفع</span>
                    </div>
                    <div class="card-stat">
                        <div class="stat-icon"><i class="fa-solid fa-circle-check"></i></div>
                        <span class="stat-label">مدفوعة</span>
                        <span class="stat-number"><?= number_format($total_paid, 2) ?> ج.م</span>
                        <span class="stat-footer">✅ تم السداد</span>
                    </div>
                    <div class="card-stat">
                        <div class="stat-icon"><i class="fa-solid fa-exclamation-triangle"></i></div>
                        <span class="stat-label">متأخرة</span>
                        <span class="stat-number"><?= number_format($total_overdue, 2) ?> ج.م</span>
                        <span class="stat-footer">🔴 متأخرة عن السداد</span>
                    </div>
                </div>
                <div class="table-wrap">
                    <table>
                        <thead>
                            <tr>
                                <th>البيان</th>
                                <th>الوصف</th>
                                <th>المبلغ</th>
                                <th>تاريخ الاستحقاق</th>
                                <th>الحالة</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($fees as $fee): ?>
                                <tr>
                                    <td><?= htmlspecialchars($fee['reason_title']) ?></td>
                                    <td style="max-width:200px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;"><?= htmlspecialchars($fee['reason_description']) ?></td>
                                    <td><strong><?= number_format($fee['amount'], 2) ?> ج.م</strong></td>
                                    <td><?= $fee['due_date'] ? date('d/m/Y', strtotime($fee['due_date'])) : '—' ?></td>
                                    <td><span class="status-tag <?= $fee['status'] === 'paid' ? 'done' : ($fee['status'] === 'overdue' ? 'progress' : 'pending') ?>"><?= $fee['status'] === 'paid' ? 'مدفوعة' : ($fee['status'] === 'overdue' ? 'متأخرة' : 'مستحقة') ?></span></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php else: ?>
                <p>لا توجد رسوم أو مستحقات مالية مسجلة عليك حالياً.</p>
            <?php endif; ?>
        </div>


        <!-- إدخال المستندات -->
        <div class="card">
            <div class="card-title"><h3><i class="fa-solid fa-cloud-arrow-up"></i> إدخال المستندات والأوراق</h3></div>
            <p style="margin-bottom:15px;">يمكنك من هنا إدخال ورفع التوكيلات أو صور أوراق القضية:</p>
            <?php if ($total_cases > 0): ?>
                <form action="client_portal.php" method="POST" enctype="multipart/form-data" class="form-width-md">
                    <div class="form-group">
                        <label>اختر القضية المراد إدخال المستند لها:</label>
                        <select name="case_id" class="form-control" required>
                            <?php foreach ($my_cases as $case): ?>
                                <option value="<?= $case['id'] ?>">#<?= $case['id'] ?> — <?= htmlspecialchars(mb_substr($case['title'], 0, 50)) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>الملف المراد إدخاله (pdf, doc, docx, jpg, jpeg, png):</label>
                        <input type="file" name="document_file" class="form-control" required>
                    </div>
                    <button type="submit" name="btn_upload_doc" class="btn-submit">
                        <i class="fa-solid fa-plus"></i> إدخال المستند الآن
                    </button>
                </form>
            <?php else: ?>
                <p>يجب فتح قضية لك أولاً لتتمكن من إدخال مستنداتك.</p>
            <?php endif; ?>
        </div>

        <!-- أرشيف المستندات المرفوعة -->
        <div class="card">
            <div class="card-title"><h3><i class="fa-solid fa-archive"></i> أرشيف المستندات التي قمت بإدخالها</h3></div>
            <p style="margin-bottom:15px;">جميع المستندات التي رفعتها لمكتب الأستاذ أحمد حجازي:</p>
            <?php if (!empty($my_docs)): ?>
                <div class="table-wrap">
                    <table>
                        <thead>
                            <tr>
                                <th>اسم المستند</th>
                                <th>القضية المرتبط بها</th>
                                <th>تاريخ الرفع</th>
                                <th>المعاينة</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($my_docs as $doc): ?>
                                <tr>
                                    <td><?= htmlspecialchars($doc['document_name']) ?></td>
                                    <td><?= htmlspecialchars($doc['case_title'] ?? '—') ?></td>
                                    <td><?= date('d/m/Y H:i', strtotime($doc['uploaded_at'])) ?></td>
                                    <td><a href="<?= htmlspecialchars($doc['file_path']) ?>" class="btn-outline" target="_blank"><i class="fa-solid fa-eye"></i> عرض</a></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php else: ?>
                <p>لم تقم بإدخال أي مستندات بعد.</p>
            <?php endif; ?>
        </div>
    </main>
</div>
</body>
</html>
