<?php
/**
 * الوظائف المساعدة العامة
 * جميع الوظائف المطلوبة للمشروع
 */

require_once __DIR__ . '/../config/database.php';

/**
 * تنظيف المدخلات
 */
function sanitizeInput($data) {
    $data = trim($data);
    $data = stripslashes($data);
    $data = htmlspecialchars($data);
    return $data;
}

/**
 * التحقق من صحة البريد الإلكتروني
 */
function validateEmail($email) {
    return filter_var($email, FILTER_VALIDATE_EMAIL) && 
           strlen($email) <= 255 &&
           !preg_match('/[<>"\'\x00-\x1f\x7f]/', $email);
}

/**
 * التحقق من صحة رقم الهاتف
 */
function validatePhone($phone) {
    // إزالة المسافات والرموز الإضافية
    $phone = preg_replace('/[^0-9+]/', '', $phone);
    return strlen($phone) >= 10 && strlen($phone) <= 15;
}

/**
 * توليد رمز CSRF
 */
function generateCSRFToken() {
    if (!isset($_SESSION)) {
        session_start();
    }
    
    if (!isset($_SESSION[CSRF_TOKEN_NAME])) {
        $_SESSION[CSRF_TOKEN_NAME] = bin2hex(random_bytes(32));
    }
    
    return $_SESSION[CSRF_TOKEN_NAME];
}

/**
 * التحقق من رمز CSRF
 */
function validateCSRFToken($token) {
    if (!isset($_SESSION)) {
        session_start();
    }
    
    return isset($_SESSION[CSRF_TOKEN_NAME]) && 
           hash_equals($_SESSION[CSRF_TOKEN_NAME], $token);
}

/**
 * تشفير كلمة المرور
 */
function hashPassword($password) {
    return password_hash($password, PASSWORD_DEFAULT);
}

/**
 * التحقق من كلمة المرور
 */
function verifyPassword($password, $hash) {
    return password_verify($password, $hash);
}

/**
 * تسجيل دخول الأدمن
 */
function adminLogin($email, $password, $ip) {
    $database = new Database();
    $conn = $database->getConnection();
    
    // التحقق من محاولات فاشلة كثيرة
    if (isAdminLocked($ip)) {
        return ['success' => false, 'message' => 'الحساب محظور مؤقتاً. حاول مرة أخرى لاحقاً'];
    }
    
    try {
        $stmt = $conn->prepare("SELECT * FROM admins WHERE email = ? AND failed_attempts < ?");
        $stmt->execute([$email, RATE_LIMIT_ATTEMPTS]);
        $admin = $stmt->fetch();
        
        if ($admin && verifyPassword($password, $admin['password_hash'])) {
            // إعادة تعيين محاولات الفشل
            $updateStmt = $conn->prepare("UPDATE admins SET failed_attempts = 0, locked_until = NULL, last_login_at = NOW(), last_login_ip = ? WHERE id = ?");
            $updateStmt->execute([$ip, $admin['id']]);
            
            // بدء جلسة الآدمن
            $_SESSION['admin_id'] = $admin['id'];
            $_SESSION['admin_email'] = $admin['email'];
            $_SESSION['admin_name'] = $admin['name'];
            $_SESSION['admin_login_time'] = time();
            
            return ['success' => true, 'message' => 'تم تسجيل الدخول بنجاح'];
        } else {
            // زيادة محاولات الفشل
            $stmt = $conn->prepare("UPDATE admins SET failed_attempts = failed_attempts + 1 WHERE email = ?");
            $stmt->execute([$email]);
            
            if ($admin && $admin['failed_attempts'] + 1 >= RATE_LIMIT_ATTEMPTS) {
                $stmt = $conn->prepare("UPDATE admins SET locked_until = DATE_ADD(NOW(), INTERVAL 15 MINUTE) WHERE email = ?");
                $stmt->execute([$email]);
            }
            
            return ['success' => false, 'message' => 'بيانات الدخول غير صحيحة'];
        }
    } catch(PDOException $e) {
        return ['success' => false, 'message' => 'خطأ في قاعدة البيانات'];
    }
}

/**
 * التحقق من حجز الحساب
 */
function isAdminLocked($ip) {
    $database = new Database();
    $conn = $database->getConnection();
    
    $stmt = $conn->prepare("SELECT * FROM admins WHERE last_login_ip = ? AND locked_until > NOW()");
    $stmt->execute([$ip]);
    $admin = $stmt->fetch();
    
    return $admin !== false;
}

/**
 * التحقق من تسجيل دخول الأدمن
 */
function isAdminLoggedIn() {
    if (!isset($_SESSION)) {
        session_start();
    }
    
    if (!isset($_SESSION['admin_id'])) {
        return false;
    }
    
    // التحقق من انتهاء الجلسة
    if (isset($_SESSION['admin_login_time']) && 
        (time() - $_SESSION['admin_login_time']) > SESSION_LIFETIME) {
        adminLogout();
        return false;
    }
    
    return true;
}

/**
 * تسجيل خروج الأدمن
 */
function adminLogout() {
    if (!isset($_SESSION)) {
        session_start();
    }
    
    session_destroy();
    session_start();
}

/**
 * الحصول على الإعدادات
 */
function getSettings() {
    $database = new Database();
    $conn = $database->getConnection();
    
    $stmt = $conn->query("SELECT * FROM settings ORDER BY id LIMIT 1");
    $settings = $stmt->fetch();
    
    // قيم افتراضية في حالة عدم وجود إعدادات
    $defaults = [
        'site_name' => 'منصة تسجيل الدورات',
        'theme_mode' => 'light',
        'primary_color' => '#3b82f6',
        'secondary_color' => '#64748b'
    ];
    
    return array_merge($defaults, $settings ?: []);
}

/**
 * رفع الملفات بأمان
 */
function uploadFile($file, $directory, $allowedTypes = null) {
    if ($allowedTypes === null) {
        $allowedTypes = ALLOWED_IMAGE_TYPES;
    }
    
    $uploadDir = UPLOAD_DIR . $directory . '/';
    
    // التحقق من وجود الملف
    if (!isset($file['error']) || is_array($file['error'])) {
        return ['success' => false, 'message' => 'بيانات الملف غير صحيحة'];
    }
    
    // التحقق من الأخطاء
    switch ($file['error']) {
        case UPLOAD_ERR_OK:
            break;
        case UPLOAD_ERR_NO_FILE:
            return ['success' => false, 'message' => 'لم يتم اختيار ملف'];
        case UPLOAD_ERR_INI_SIZE:
        case UPLOAD_ERR_FORM_SIZE:
            return ['success' => false, 'message' => 'حجم الملف كبير جداً'];
        default:
            return ['success' => false, 'message' => 'خطأ غير معروف في رفع الملف'];
    }
    
    // التحقق من الحجم
    if ($file['size'] > MAX_FILE_SIZE) {
        return ['success' => false, 'message' => 'حجم الملف أكبر من الحد المسموح'];
    }
    
    // التحقق من نوع الملف
    $fileInfo = pathinfo($file['name']);
    $extension = strtolower($fileInfo['extension']);
    
    if (!in_array($extension, $allowedTypes)) {
        return ['success' => false, 'message' => 'نوع الملف غير مسموح'];
    }
    
    // إنشاء اسم ملف آمن
    $newName = uniqid() . '_' . preg_replace('/[^a-zA-Z0-9\._-]/', '', $file['name']);
    $targetFile = $uploadDir . $newName;
    
    // إنشاء المجلد إذا لم يكن موجوداً
    if (!is_dir($uploadDir)) {
        mkdir($uploadDir, 0755, true);
    }
    
    // رفع الملف
    if (move_uploaded_file($file['tmp_name'], $targetFile)) {
        return [
            'success' => true, 
            'filename' => $newName,
            'path' => $directory . '/' . $newName,
            'full_path' => UPLOAD_URL . $directory . '/' . $newName
        ];
    } else {
        return ['success' => false, 'message' => 'فشل في رفع الملف'];
    }
}

/**
 * تسجيل العمليات
 */
function logActivity($action, $details = '', $userId = null) {
    $logFile = __DIR__ . '/../logs/activity.log';
    $timestamp = date('Y-m-d H:i:s');
    $ip = $_SERVER['REMOTE_ADDR'] ?? 'unknown';
    $user = $userId ?? (isset($_SESSION['admin_id']) ? $_SESSION['admin_id'] : 'guest');
    
    $logMessage = "[$timestamp] User: $user | IP: $ip | Action: $action | Details: $details" . PHP_EOL;
    file_put_contents($logFile, $logMessage, FILE_APPEND);
}

/**
 * إنشاء رقم تسجيل فريد
 */
function generateRegistrationNumber() {
    return 'REG' . date('Y') . str_pad(rand(1, 9999), 4, '0', STR_PAD_LEFT);
}

/**
 * التحقق من التكرار في التسجيل
 */
function checkDuplicateRegistration($courseId, $email, $phone = null) {
    $database = new Database();
    $conn = $database->getConnection();
    
    $sql = "SELECT id FROM registrations WHERE course_id = ? AND email = ?";
    $params = [$courseId, $email];
    
    if ($phone) {
        $sql .= " OR (course_id = ? AND phone = ?)";
        $params[] = $courseId;
        $params[] = $phone;
    }
    
    $stmt = $conn->prepare($sql);
    $stmt->execute($params);
    
    return $stmt->rowCount() > 0;
}

/**
 * إرسال الاستجابة JSON
 */
function jsonResponse($data, $statusCode = 200) {
    http_response_code($statusCode);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}

/**
 * التحقق من معدل الطلبات
 */
function checkRateLimit($ip, $action = 'general') {
    $database = new Database();
    $conn = $database->getConnection();
    
    // التحقق من الحظر الحالي
    $stmt = $conn->prepare("SELECT * FROM rate_limits WHERE ip_address = ? AND action_type = ? AND blocked_until > NOW()");
    $stmt->execute([$ip, $action]);
    if ($stmt->fetch()) {
        return false;
    }
    
    // الحصول على آخر محاولة
    $stmt = $conn->prepare("SELECT * FROM rate_limits WHERE ip_address = ? AND action_type = ?");
    $stmt->execute([$ip, $action]);
    $record = $stmt->fetch();
    
    if ($record) {
        $timeSinceLastAttempt = time() - strtotime($record['last_attempt']);
        
        if ($timeSinceLastAttempt < 60) { // أقل من دقيقة
            $newCount = $record['attempt_count'] + 1;
            
            if ($newCount >= RATE_LIMIT_ATTEMPTS) {
                // حظّر لمدة 15 دقيقة
                $stmt = $conn->prepare("UPDATE rate_limits SET attempt_count = ?, blocked_until = DATE_ADD(NOW(), INTERVAL 15 MINUTE) WHERE id = ?");
                $stmt->execute([$newCount, $record['id']]);
                return false;
            } else {
                $stmt = $conn->prepare("UPDATE rate_limits SET attempt_count = ? WHERE id = ?");
                $stmt->execute([$newCount, $record['id']]);
            }
        } else {
            // إعادة تعيين العداد
            $stmt = $conn->prepare("UPDATE rate_limits SET attempt_count = 1, last_attempt = NOW() WHERE id = ?");
            $stmt->execute([$record['id']]);
        }
    } else {
        // إضافة سجل جديد
        $stmt = $conn->prepare("INSERT INTO rate_limits (ip_address, action_type, attempt_count) VALUES (?, ?, 1)");
        $stmt->execute([$ip, $action]);
    }
    
    return true;
}

/**
 * الحصول على جميع الدورات النشطة
 */
function getActiveCourses() {
    $database = new Database();
    $conn = $database->getConnection();
    
    $stmt = $conn->query("SELECT * FROM courses WHERE is_active = 1 ORDER BY created_at DESC");
    return $stmt->fetchAll();
}

/**
 * الحصول على دورة محددة
 */
function getCourseById($id) {
    $database = new Database();
    $conn = $database->getConnection();
    
    $stmt = $conn->prepare("SELECT * FROM courses WHERE id = ? AND is_active = 1");
    $stmt->execute([$id]);
    return $stmt->fetch();
}
?>