<?php
/**
 * ملف التكوين الرئيسي لنظام تسجيل الطلاب
 * الإصدار: 1.0
 * التاريخ: 2025-11-08
 */

// إعدادات قاعدة البيانات
define('DB_HOST', 'localhost:8082');
define('DB_NAME', 'course_registration');
define('DB_USER', 'root');
define('DB_PASS', '');

// إعدادات الموقع
define('SITE_NAME', 'منصة تسجيل الدورات');
define('SITE_URL', 'http://localhost:8082/course-registration');
define('ADMIN_URL', SITE_URL . '/admin');

// إعدادات الأمان
define('SECRET_KEY', 'your-secret-key-here-2025');
define('SESSION_LIFETIME', 86400); // 24 ساعة
define('CSRF_TOKEN_NAME', 'csrf_token');
define('RATE_LIMIT_ATTEMPTS', 5);
define('RATE_LIMIT_TIME', 900); // 15 دقيقة

// إعدادات الملفات
define('UPLOAD_DIR', __DIR__ . '/../uploads/');
define('UPLOAD_URL', SITE_URL . '/uploads/');
define('MAX_FILE_SIZE', 2 * 1024 * 1024); // 2MB
define('ALLOWED_IMAGE_TYPES', ['jpg', 'jpeg', 'png', 'gif', 'webp']);

// إعدادات البريد الإلكتروني
define('MAIL_HOST', 'localhost');
define('MAIL_PORT', 587);
define('MAIL_USERNAME', '');
define('MAIL_PASSWORD', '');

// إعدادات زمنية
date_default_timezone_set('Asia/Riyadh');

// تقرير الأخطاء
error_reporting(E_ALL);
ini_set('display_errors', 1);
ini_set('log_errors', 1);
ini_set('error_log', __DIR__ . '/../logs/error.log');

// إعدادات الجلسة
ini_set('session.cookie_httponly', 1);
ini_set('session.use_only_cookies', 1);
ini_set('session.cookie_secure', 0); // تعيين إلى 1 عند استخدام HTTPS

// تكوين المجلدات
if (!is_dir(__DIR__ . '/../uploads/courses')) {
    mkdir(__DIR__ . '/../uploads/courses', 0755, true);
}
if (!is_dir(__DIR__ . '/../uploads/qr')) {
    mkdir(__DIR__ . '/../uploads/qr', 0755, true);
}
if (!is_dir(__DIR__ . '/../uploads/logo')) {
    mkdir(__DIR__ . '/../uploads/logo', 0755, true);
}
if (!is_dir(__DIR__ . '/../logs')) {
    mkdir(__DIR__ . '/../logs', 0755, true);
}
?>