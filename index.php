<?php
session_start();

if (isset($_GET['logout'])) {
    $_SESSION = array();
    if (ini_get("session.use_cookies")) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000,
            $params["path"], $params["domain"],
            $params["secure"], $params["httponly"]
        );
    }
    session_destroy();
    header("Location: login.php");
    exit;
}

if (isset($_SESSION['user_id'])) {
    // توجيه ذكي على حسب دور المستخدم
    if ($_SESSION['role'] === 'admin') {
        // Admin و Zero يتوجهان للـ Dashboard
        header("Location: dashboard.php");
    } elseif ($_SESSION['role'] === 'lawyer') {
        // المحامي والمساعدون يتوجهون للـ Dashboard
        header("Location: dashboard.php");
    } elseif ($_SESSION['role'] === 'client') {
        // الموكلين يتوجهون لـ Client Portal
        header("Location: client_portal.php");
    } else {
        // أي دور آخر يتوجه للـ Dashboard
        header("Location: dashboard.php");
    }
    exit;
} else {
    header("Location: login.php");
    exit;
}
?>