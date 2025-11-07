<?php
/**
 * صفحة معالجة التسجيل
 * تستقبل البيانات من نموذج التسجيل وتحفظها في قاعدة البيانات
 */

require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';

// تعيين نوع المحتوى
header('Content-Type: application/json; charset=utf-8');

// التأكد من أن الطلب POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    jsonResponse(['success' => false, 'message' => 'طريقة طلب غير صحيحة'], 405);
}

// التحقق من وجود action
if (!isset($_POST['action']) || $_POST['action'] !== 'register') {
    jsonResponse(['success' => false, 'message' => 'طلب غير صحيح'], 400);
}

// التحقق من CSRF Token
if (!validateCSRFToken($_POST['csrf_token'] ?? '')) {
    jsonResponse(['success' => false, 'message' => 'رمز الأمان غير صحيح'], 403);
}

// التحقق من rate limiting
$ip = $_SERVER['REMOTE_ADDR'] ?? 'unknown';
if (!checkRateLimit($ip, 'registration')) {
    jsonResponse(['success' => false, 'message' => 'محاولات كثيرة، حاول مرة أخرى لاحقاً'], 429);
}

try {
    // تنظيف البيانات المدخلة
    $courseId = (int)($_POST['course_id'] ?? 0);
    $fullName = sanitizeInput($_POST['full_name'] ?? '');
    $email = sanitizeInput($_POST['email'] ?? '');
    $phone = sanitizeInput($_POST['phone'] ?? '');
    $notes = sanitizeInput($_POST['notes'] ?? '');
    
    // التحقق من البيانات المطلوبة
    $errors = [];
    
    if (empty($fullName) || strlen(trim($fullName)) < 2) {
        $errors[] = 'الاسم يجب أن يكون حرفين على الأقل';
    }
    
    if (!validateEmail($email)) {
        $errors[] = 'صيغة البريد الإلكتروني غير صحيحة';
    }
    
    if (!validatePhone($phone)) {
        $errors[] = 'صيغة رقم الهاتف غير صحيحة';
    }
    
    if (empty($courseId) || $courseId <= 0) {
        $errors[] = 'يجب اختيار دورة صحيحة';
    }
    
    // التحقق من الموافقة على سياسة الخصوصية
    if (!isset($_POST['agree_privacy']) || $_POST['agree_privacy'] !== 'on') {
        $errors[] = 'يجب الموافقة على سياسة الخصوصية';
    }
    
    // التحقق من reCAPTCHA إذا كانت مفعلة
    $settings = getSettings();
    if ($settings['recaptcha_enabled']) {
        // يمكن إضافة التحقق من reCAPTCHA هنا
        // في الوقت الحالي نتركها اختيارية
    }
    
    if (!empty($errors)) {
        jsonResponse(['success' => false, 'message' => implode('\n', $errors)], 400);
    }
    
    // الاتصال بقاعدة البيانات
    $database = new Database();
    $conn = $database->getConnection();
    
    // التحقق من وجود الدورة وأنها نشطة
    $stmt = $conn->prepare("SELECT * FROM courses WHERE id = ? AND is_active = 1");
    $stmt->execute([$courseId]);
    $course = $stmt->fetch();
    
    if (!$course) {
        jsonResponse(['success' => false, 'message' => 'الدورة غير موجودة أو غير نشطة'], 404);
    }
    
    // التحقق من التكرار (البريد الإلكتروني أو الهاتف)
    if (checkDuplicateRegistration($courseId, $email, $phone)) {
        jsonResponse(['success' => false, 'message' => 'يبدو أنك مسجل مسبقاً لهذه الدورة'], 409);
    }
    
    // تسجيل العملية في ملف log
    logActivity('registration_attempt', "Course: {$course['title']}, Email: {$email}, Phone: {$phone}", null);
    
    // بدء المعاملة
    $conn->beginTransaction();
    
    try {
        // إنشاء رقم تسجيل فريد
        $registrationNumber = generateRegistrationNumber();
        
        // التحقق من أن الرقم فريد
        $checkStmt = $conn->prepare("SELECT id FROM registrations WHERE registration_number = ?");
        $checkStmt->execute([$registrationNumber]);
        
        if ($checkStmt->rowCount() > 0) {
            // رقم مكرر، إنشاء رقم آخر
            $registrationNumber = generateRegistrationNumber();
        }
        
        // إدراج التسجيل
        $insertStmt = $conn->prepare("
            INSERT INTO registrations (
                course_id, full_name, email, phone, notes, 
                status, registration_number, ip_address
            ) VALUES (
                ?, ?, ?, ?, ?, 'submitted', ?, ?
            )
        ");
        
        $insertStmt->execute([
            $courseId, $fullName, $email, $phone, 
            $notes, $registrationNumber, $ip
        ]);
        
        $registrationId = $conn->lastInsertId();
        
        // حفظ معاملة
        $conn->commit();
        
        // تسجيل نجاح العملية
        logActivity('registration_success', "Registration ID: {$registrationId}, Course: {$course['title']}, Email: {$email}", null);
        
        // إشعار نجاح
        $message = "تم تسجيلك بنجاح في دورة " . $course['title'];
        if (!$course['is_free'] && $course['price'] > 0) {
            $message .= ". يرجى مراجعة طرق الدفع";
        }
        
        jsonResponse([
            'success' => true,
            'message' => $message,
            'registration_number' => $registrationNumber,
            'redirect' => 'success.php?reg=' . $registrationNumber
        ]);
        
    } catch (PDOException $e) {
        // إلغاء المعاملة
        $conn->rollback();
        
        // تسجيل خطأ قاعدة البيانات
        logActivity('registration_error', "Database error: " . $e->getMessage());
        
        // خطأ في قاعدة البيانات
        jsonResponse(['success' => false, 'message' => 'خطأ في قاعدة البيانات. حاول مرة أخرى'], 500);
    }
    
} catch (Exception $e) {
    // تسجيل خطأ عام
    logActivity('registration_error', "General error: " . $e->getMessage());
    
    jsonResponse(['success' => false, 'message' => 'حدث خطأ غير متوقع. حاول مرة أخرى'], 500);
}
?>