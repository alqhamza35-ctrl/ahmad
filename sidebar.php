<aside class="sidebar">
    <div>
        <div class="logo-section">
            <div class="logo-icon"><i class="fa-solid fa-scale-balanced"></i></div>
            <span class="logo-text"><?= $lang === 'ar' ? 'حجازي القاضي' : 'Hejazi Al-Qadi' ?></span>
        </div>

        <div class="nav-section">
            <span class="nav-label">القائمة الرئيسية</span>
            <a href="dashboard.php" class="nav-item <?= basename($_SERVER['PHP_SELF']) === 'dashboard.php' ? 'active' : '' ?>"><i class="fa-solid fa-chart-pie"></i> لوحة الإحصائيات</a>
            <a href="cases_management.php" class="nav-item <?= basename($_SERVER['PHP_SELF']) === 'cases_management.php' ? 'active' : '' ?>"><i class="fa-solid fa-folder-open"></i> القضايا والملفات</a>
            <?php
                $chat_page = $current_role === 'client' ? 'chat_with_admin.php' : 'admin_chat.php';
                $chat_active = in_array(basename($_SERVER['PHP_SELF']), ['admin_chat.php', 'chat_with_admin.php']) ? 'active' : '';
                $chat_unread = 0;
                if (isset($pdo) && isset($current_user_id)) {
                    try {
                        $cu = $pdo->prepare("SELECT COUNT(*) FROM messages WHERE receiver_id = ? AND is_read = 0");
                        $cu->execute([$current_user_id]);
                        $chat_unread = (int)$cu->fetchColumn();
                    } catch (Exception $e) { $chat_unread = 0; }
                }
            ?>
            <a href="<?= $chat_page ?>" class="nav-item <?= $chat_active ?>" style="display:flex;align-items:center;justify-content:space-between;">
                <span><i class="fa-solid fa-comments"></i> المحادثات</span>
                <?php if ($chat_unread > 0): ?><span style="background:var(--gold,#d4af37);color:#000;font-size:11px;font-weight:800;min-width:20px;height:20px;border-radius:10px;display:inline-flex;align-items:center;justify-content:center;padding:0 6px;"><?= $chat_unread ?></span><?php endif; ?>
            </a>
            <?php if ($current_role !== 'client'): ?>
            <a href="insert_documents.php" class="nav-item <?= basename($_SERVER['PHP_SELF']) === 'insert_documents.php' ? 'active' : '' ?>"><i class="fa-solid fa-file-arrow-up"></i> المستندات</a>
            <a href="tasks.php" class="nav-item <?= basename($_SERVER['PHP_SELF']) === 'tasks.php' ? 'active' : '' ?>"><i class="fa-solid fa-list-check"></i> المهام</a>
            <?php endif; ?>
        </div>

        <?php if ($current_role === 'admin'): ?>
        <div class="nav-section">
            <span class="nav-label">الإدارة</span>
            <div class="dropdown-wrapper">
                <button onclick="toggleDropdown(event, 'assistants-menu')" class="dropdown-btn">
                    <i class="fa-solid fa-users-gear"></i>
                    <span>شؤون المساعدين</span>
                    <i class="fa-solid fa-chevron-down arrow-icon"></i>
                </button>
                <div id="assistants-menu" class="dropdown-content">
                    <a href="add_user.php"><i class="fa-solid fa-user-plus"></i> إضافة مساعد</a>
                    <a href="add_fees.php"><i class="fa-solid fa-file-invoice-dollar"></i> الرسوم والمطالبات</a>
                    <a href="activity_logs.php"><i class="fa-solid fa-clock-rotate-left"></i> سجل الأنشطة</a>
                </div>
            </div>
        </div>
        <?php endif; ?>
    </div>

    <div class="sidebar-footer">
        <a href="change_admin_password.php"><i class="fa-solid fa-shield-halved"></i> <?= $current_role === 'admin' ? 'أمان المسؤول' : 'تغيير كلمة المرور' ?></a>
        <a href="logout.php"><i class="fa-solid fa-right-from-bracket"></i> تسجيل خروج</a>
    </div>
</aside>
