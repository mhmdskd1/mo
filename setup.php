<?php
/**
 * ملف إعداد سريع للمطورين
 * لتشغيل النظام بسرعة
 */

require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/functions.php';

echo "⚙️ إعداد سريع لنظام تسجيل الطلاب\n";
echo "========================================\n\n";

try {
    $database = new Database();
    $conn = $database->getConnection();
    
    // إنشاء قاعدة البيانات إذا لم تكن موجودة
    $conn->exec("CREATE DATABASE IF NOT EXISTS `course_registration`");
    echo "✅ تم إنشاء قاعدة البيانات\n";
    
    // إنشاء الجداول
    $database->createTables();
    echo "✅ تم إنشاء الجداول\n";
    
    // إنشاء المجلدات المطلوبة
    $dirs = ['uploads', 'uploads/courses', 'uploads/qr', 'uploads/logo', 'logs'];
    foreach ($dirs as $dir) {
        if (!is_dir(__DIR__ . '/' . $dir)) {
            mkdir(__DIR__ . '/' . $dir, 0755, true);
            echo "✅ تم إنشاء مجلد: $dir\n";
        }
    }
    
    // إنشاء المدير الافتراضي إذا لم يكن موجوداً
    $stmt = $conn->prepare("SELECT id FROM admins WHERE email = ?");
    $stmt->execute(['admin@example.com']);
    
    if ($stmt->rowCount() === 0) {
        $stmt = $conn->prepare("
            INSERT INTO admins (email, password_hash, name) 
            VALUES (?, ?, ?)
        ");
        $stmt->execute([
            'admin@example.com',
            password_hash('admin123', PASSWORD_DEFAULT),
            'مدير النظام'
        ]);
        echo "✅ تم إنشاء المدير الافتراضي\n";
        echo "   البريد الإلكتروني: admin@example.com\n";
        echo "   كلمة المرور: admin123\n";
    }
    
    echo "\n🎉 تم الإعداد بنجاح!\n";
    echo "🌐 للموقع: http://localhost:8082/course-registration\n";
    echo "🔧 لوحة التحكم: http://localhost:8082/course-registration/admin/login.php\n";
    echo "\n💡 نصائح:\n";
    echo "   - تأكد من تشغيل Apache و MySQL في XAMPP\n";
    echo "   - جرب النظام بزيارة الرابط أعلاه\n";
    echo "   - في حالة مشاكل، راجع ملف README.md\n";
    
} catch (Exception $e) {
    echo "❌ خطأ في الإعداد: " . $e->getMessage() . "\n";
    echo "💡 تأكد من تشغيل MySQL في XAMPP\n";
}
?>