<?php
/**
 * صفحة تسجيل خروج الأدمن
 * تقوم بإلغاء الجلسة وإعادة توجيه للصفحة الرئيسية
 */

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';

// تسجيل عملية تسجيل الخروج
if (isset($_SESSION['admin_id'])) {
    logActivity('admin_logout', "Admin ID: {$_SESSION['admin_id']}, Name: {$_SESSION['admin_name']}");
}

// تسجيل خروج الأدمن
adminLogout();

// إعادة توجيه للصفحة الرئيسية
header('Location: ../public/index.php');
exit;
?>