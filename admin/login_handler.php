<?php
/**
 * ملف معالجة تسجيل دخول الأدمن
 * يستقبل طلبات AJAX للتحقق من بيانات الدخول
 */

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';

// تعيين نوع المحتوى
header('Content-Type: application/json; charset=utf-8');

// التأكد من أن الطلب POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    jsonResponse(['success' => false, 'message' => 'طريقة طلب غير صحيحة'], 405);
}

// تنظيف البيانات
$email = sanitizeInput($_POST['email'] ?? '');
$password = $_POST['password'] ?? '';

// التحقق من البيانات المطلوبة
if (empty($email) || empty($password)) {
    jsonResponse(['success' => false, 'message' => 'يرجى ملء جميع الحقول'], 400);
}

// التحقق من صحة البريد الإلكتروني
if (!validateEmail($email)) {
    jsonResponse(['success' => false, 'message' => 'صيغة البريد الإلكتروني غير صحيحة'], 400);
}

// التحقق من طول كلمة المرور
if (strlen($password) < 4) {
    jsonResponse(['success' => false, 'message' => 'كلمة المرور قصيرة جداً'], 400);
}

// الحصول على معلومات الطلب
$ip = $_SERVER['REMOTE_ADDR'] ?? 'unknown';
$userAgent = $_SERVER['HTTP_USER_AGENT'] ?? 'unknown';

// التحقق من rate limiting
if (!checkRateLimit($ip, 'admin_login')) {
    jsonResponse([
        'success' => false, 
        'message' => 'محاولات كثيرة، حاول مرة أخرى لاحقاً',
        'rate_limit' => true,
        'rate_limit_time' => 15 * 60 // 15 دقيقة
    ], 429);
}

try {
    // تسجيل محاولة الدخول
    logActivity('login_attempt', "Email: {$email}, IP: {$ip}");
    
    // الاتصال بقاعدة البيانات
    $database = new Database();
    $conn = $database->getConnection();
    
    // البحث عن الأدمن بالبريد الإلكتروني
    $stmt = $conn->prepare("
        SELECT * FROM admins 
        WHERE email = ? 
        AND (locked_until IS NULL OR locked_until < NOW())
    ");
    $stmt->execute([$email]);
    $admin = $stmt->fetch();
    
    if (!$admin) {
        // تسجيل محاولة فاشلة
        logActivity('login_failed', "Admin not found: {$email}, IP: {$ip}");
        logLoginAttempt($email, false, $ip, $userAgent);
        
        jsonResponse(['success' => false, 'message' => 'بيانات الدخول غير صحيحة'], 401);
    }
    
    // التحقق من محاولات الفشل
    if ($admin['failed_attempts'] >= RATE_LIMIT_ATTEMPTS) {
        // إعادة تعيين إذا انتهت فترة الحظر
        if ($admin['locked_until'] && strtotime($admin['locked_until']) <= time()) {
            $resetStmt = $conn->prepare("
                UPDATE admins 
                SET failed_attempts = 0, locked_until = NULL 
                WHERE id = ?
            ");
            $resetStmt->execute([$admin['id']]);
            
            // إعادة تشغيل عملية التحقق
            $admin['failed_attempts'] = 0;
            $admin['locked_until'] = null;
        } else {
            // ما زال محظور
            logActivity('login_blocked', "Too many attempts: {$email}, IP: {$ip}");
            jsonResponse(['success' => false, 'message' => 'الحساب محظور مؤقتاً', 'rate_limit' => true], 429);
        }
    }
    
    // التحقق من كلمة المرور
    if (!verifyPassword($password, $admin['password_hash'])) {
        // زيادة عدد محاولات الفشل
        $attempts = $admin['failed_attempts'] + 1;
        $lockedUntil = null;
        
        if ($attempts >= RATE_LIMIT_ATTEMPTS) {
            // حظّر الحساب لمدة 15 دقيقة
            $lockedUntil = date('Y-m-d H:i:s', time() + (15 * 60));
            logActivity('admin_locked', "Too many failed attempts: {$email}, IP: {$ip}");
        }
        
        $updateStmt = $conn->prepare("
            UPDATE admins 
            SET failed_attempts = ?, locked_until = ? 
            WHERE id = ?
        ");
        $updateStmt->execute([$attempts, $lockedUntil, $admin['id']]);
        
        // تسجيل محاولة فاشلة
        logActivity('login_failed', "Invalid password: {$email}, IP: {$ip}");
        logLoginAttempt($email, false, $ip, $userAgent);
        
        if ($attempts >= RATE_LIMIT_ATTEMPTS) {
            jsonResponse([
                'success' => false, 
                'message' => 'تم حظرك مؤقتاً بعد محاولات كثيرة',
                'rate_limit' => true,
                'rate_limit_time' => 15 * 60
            ], 429);
        } else {
            jsonResponse(['success' => false, 'message' => 'بيانات الدخول غير صحيحة'], 401);
        }
    }
    
    // تسجيل دخول ناجح
    $updateStmt = $conn->prepare("
        UPDATE admins 
        SET failed_attempts = 0, 
            locked_until = NULL, 
            last_login_at = NOW(), 
            last_login_ip = ? 
        WHERE id = ?
    ");
    $updateStmt->execute([$ip, $admin['id']]);
    
    // بدء الجلسة
    session_regenerate_id(true); // منع session fixation
    
    $_SESSION['admin_id'] = $admin['id'];
    $_SESSION['admin_email'] = $admin['email'];
    $_SESSION['admin_name'] = $admin['name'];
    $_SESSION['admin_login_time'] = time();
    $_SESSION['admin_last_activity'] = time();
    
    // تسجيل نجاح العملية
    logActivity('login_success', "Admin: {$admin['name']} ({$email}), IP: {$ip}");
    logLoginAttempt($email, true, $ip, $userAgent);
    
    jsonResponse([
        'success' => true, 
        'message' => 'تم تسجيل الدخول بنجاح',
        'redirect' => 'dashboard.php'
    ]);
    
} catch (Exception $e) {
    // تسجيل خطأ
    logActivity('login_error', "Error: " . $e->getMessage() . ", IP: {$ip}");
    logLoginAttempt($email, false, $ip, $userAgent);
    
    jsonResponse(['success' => false, 'message' => 'حدث خطأ في النظام'], 500);
}
?>