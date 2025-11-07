<?php
/**
 * صفحة اختبار النظام
 * للتحقق من عمل جميع المكونات
 */

require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/functions.php';

// تشغيل اختبار النظام
$tests = [];
$database = new Database();

// اختبار الاتصال بقاعدة البيانات
try {
    $conn = $database->getConnection();
    $stmt = $conn->query("SELECT 1");
    $tests['database_connection'] = $stmt !== false;
} catch (Exception $e) {
    $tests['database_connection'] = false;
    $tests['database_error'] = $e->getMessage();
}

// اختبار إنشاء الجداول
try {
    if ($tests['database_connection']) {
        $result = $database->createTables();
        $tests['tables_creation'] = $result;
    }
} catch (Exception $e) {
    $tests['tables_creation'] = false;
    $tests['tables_error'] = $e->getMessage();
}

// اختبار الإعدادات
try {
    $settings = getSettings();
    $tests['settings'] = !empty($settings);
} catch (Exception $e) {
    $tests['settings'] = false;
    $tests['settings_error'] = $e->getMessage();
}

// اختبار الجلسات
try {
    session_start();
    $tests['session'] = session_status() === PHP_SESSION_ACTIVE;
} catch (Exception $e) {
    $tests['session'] = false;
    $tests['session_error'] = $e->getMessage();
}

// اختبار المجلدات
$requiredDirs = ['uploads', 'uploads/courses', 'uploads/qr', 'logs'];
$tests['directories'] = true;

foreach ($requiredDirs as $dir) {
    if (!is_dir(__DIR__ . '/' . $dir)) {
        $tests['directories'] = false;
        break;
    }
}

// اختبار الإعدادات العامة
$tests['config'] = defined('DB_HOST') && defined('SITE_NAME');

// عرض النتائج
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>اختبار النظام</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            max-width: 800px;
            margin: 50px auto;
            padding: 20px;
            background: #f5f5f5;
        }
        .container {
            background: white;
            border-radius: 8px;
            padding: 30px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        h1 {
            color: #333;
            text-align: center;
            margin-bottom: 30px;
        }
        .test-item {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 15px;
            margin: 10px 0;
            border-radius: 5px;
            background: #f8f9fa;
        }
        .test-item.success {
            background: #d4edda;
            color: #155724;
        }
        .test-item.error {
            background: #f8d7da;
            color: #721c24;
        }
        .test-name {
            font-weight: bold;
        }
        .test-status {
            padding: 5px 15px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: bold;
        }
        .status-success {
            background: #28a745;
            color: white;
        }
        .status-error {
            background: #dc3545;
            color: white;
        }
        .actions {
            text-align: center;
            margin-top: 30px;
        }
        .btn {
            background: #007bff;
            color: white;
            padding: 10px 20px;
            border: none;
            border-radius: 5px;
            text-decoration: none;
            margin: 0 10px;
            display: inline-block;
        }
        .btn:hover {
            background: #0056b3;
        }
    </style>
</head>
<body>
    <div class="container">
        <h1>🔧 اختبار النظام</h1>
        
        <div class="test-item <?= $tests['database_connection'] ? 'success' : 'error' ?>">
            <span class="test-name">🔗 الاتصال بقاعدة البيانات</span>
            <span class="test-status status-<?= $tests['database_connection'] ? 'success' : 'error' ?>">
                <?= $tests['database_connection'] ? 'نجح' : 'فشل' ?>
            </span>
        </div>
        
        <?php if (!$tests['database_connection']): ?>
        <div style="color: #721c24; font-size: 14px; margin: 5px 0;">
            خطأ: <?= $tests['database_error'] ?? 'غير معروف' ?>
        </div>
        <?php endif; ?>
        
        <div class="test-item <?= $tests['tables_creation'] ? 'success' : 'error' ?>">
            <span class="test-name">📋 إنشاء الجداول</span>
            <span class="test-status status-<?= $tests['tables_creation'] ? 'success' : 'error' ?>">
                <?= $tests['tables_creation'] ? 'نجح' : 'فشل' ?>
            </span>
        </div>
        
        <div class="test-item <?= $tests['session'] ? 'success' : 'error' ?>">
            <span class="test-name">💾 الجلسات</span>
            <span class="test-status status-<?= $tests['session'] ? 'success' : 'error' ?>">
                <?= $tests['session'] ? 'نجح' : 'فشل' ?>
            </span>
        </div>
        
        <div class="test-item <?= $tests['directories'] ? 'success' : 'error' ?>">
            <span class="test-name">📁 المجلدات المطلوبة</span>
            <span class="test-status status-<?= $tests['directories'] ? 'success' : 'error' ?>">
                <?= $tests['directories'] ? 'نجح' : 'فشل' ?>
            </span>
        </div>
        
        <div class="test-item <?= $tests['settings'] ? 'success' : 'error' ?>">
            <span class="test-name">⚙️ الإعدادات</span>
            <span class="test-status status-<?= $tests['settings'] ? 'success' : 'error' ?>">
                <?= $tests['settings'] ? 'نجح' : 'فشل' ?>
            </span>
        </div>
        
        <div class="test-item <?= $tests['config'] ? 'success' : 'error' ?>">
            <span class="test-name">🏗️ ملف التكوين</span>
            <span class="test-status status-<?= $tests['config'] ? 'success' : 'error' ?>">
                <?= $tests['config'] ? 'نجح' : 'فشل' ?>
            </span>
        </div>
        
        <?php if (isset($_SESSION['admin_id'])): ?>
        <div class="test-item success">
            <span class="test-name">🔐 تسجيل دخول الأدمن</span>
            <span class="test-status status-success">مسجل الدخول</span>
        </div>
        <?php endif; ?>
        
        <div class="actions">
            <?php if ($tests['database_connection'] && $tests['tables_creation']): ?>
            <a href="public/index.php" class="btn">🚀 زيارة الموقع</a>
            <a href="admin/login.php" class="btn">🔧 لوحة التحكم</a>
            <?php else: ?>
            <p style="color: #721c24;">
                ⚠️ يرجى إصلاح المشاكل أعلاه قبل تشغيل النظام
            </p>
            <?php endif; ?>
        </div>
        
        <div style="margin-top: 30px; padding: 15px; background: #e9ecef; border-radius: 5px; font-size: 14px;">
            <h4>📝 ملاحظات:</h4>
            <ul>
                <li>تأكد من تشغيل Apache و MySQL في XAMPP</li>
                <li>تحقق من إعدادات قاعدة البيانات في config/config.php</li>
                <li>استورد ملف database/schema.sql في phpMyAdmin</li>
                <li>تأكد من أن أذونات المجلدات صحيحة</li>
            </ul>
        </div>
    </div>
</body>
</html>