<?php
/**
 * ملف المصادقة للأدمن
 * يحتوي على جميع الوظائف المتعلقة بتسجيل الدخول وحماية لوحة التحكم
 */

require_once __DIR__ . '/functions.php';

/**
 * التحقق من تسجيل دخول الأدمن
 */
function requireAdmin() {
    if (!isAdminLoggedIn()) {
        if (isset($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest') {
            jsonResponse(['error' => 'غير مصرح'], 401);
        } else {
            header('Location: login.php');
            exit;
        }
    }
}

/**
 * التحقق من تسجيل دخول الأدمن (فقط بدون إعادة توجيه)
 */
function checkAdmin() {
    return isAdminLoggedIn();
}

/**
 * الحصول على معلومات الأدمن الحالي
 */
function getCurrentAdmin() {
    if (!isAdminLoggedIn()) {
        return null;
    }
    
    $database = new Database();
    $conn = $database->getConnection();
    
    $stmt = $conn->prepare("SELECT * FROM admins WHERE id = ?");
    $stmt->execute([$_SESSION['admin_id']]);
    return $stmt->fetch();
}

/**
 * تسجيل محاولة تسجيل دخول
 */
function logLoginAttempt($email, $success, $ip, $userAgent) {
    $logFile = __DIR__ . '/../logs/login.log';
    $timestamp = date('Y-m-d H:i:s');
    $status = $success ? 'SUCCESS' : 'FAILED';
    
    $logMessage = "[$timestamp] LOGIN_ATTEMPT | Email: $email | IP: $ip | Status: $status | User-Agent: $userAgent" . PHP_EOL;
    file_put_contents($logFile, $logMessage, FILE_APPEND);
}

/**
 * التحقق من صلاحيات الأدمن
 */
function requirePermission($permission) {
    // يمكن توسيع هذا لاحقاً لإضافة نظام صلاحيات متقدم
    return isAdminLoggedIn();
}

/**
 * منع الوصول المباشر للملفات
 */
function preventDirectAccess() {
    $currentScript = $_SERVER['SCRIPT_NAME'] ?? '';
    
    // منع الوصول المباشر للملفات المحمية
    $protectedFiles = [
        'functions.php',
        'auth.php',
        'config.php',
        'database.php'
    ];
    
    $basename = basename($currentScript);
    if (in_array($basename, $protectedFiles)) {
        http_response_code(403);
        die('Access Denied');
    }
}

/**
 * تنظيف الجلسة
 */
function cleanSession() {
    if (!isset($_SESSION)) {
        session_start();
    }
    
    // إزال إدارات منتهية الصلاحية
    foreach ($_SESSION as $key => $value) {
        if (strpos($key, 'temp_') === 0) {
            unset($_SESSION[$key]);
        }
    }
}

/**
 * تحديث وقت آخر نشاط
 */
function updateLastActivity() {
    if (isset($_SESSION['admin_id'])) {
        $_SESSION['admin_last_activity'] = time();
    }
}

/**
 * التحقق من انتهاء الجلسة
 */
function isSessionExpired() {
    if (isset($_SESSION['admin_last_activity'])) {
        return (time() - $_SESSION['admin_last_activity']) > SESSION_LIFETIME;
    }
    return true;
}
?>