<?php
/**
 * إنشاء بيانات تجريبية للنظام
 * يجب تشغيلها مرة واحدة فقط
 */

require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/functions.php';

echo "🚀 بدء إنشاء البيانات التجريبية...\n\n";

try {
    $database = new Database();
    $conn = $database->getConnection();
    
    // إضافة دورات تجريبية
    $courses = [
        [
            'title' => 'دورة البرمجة للمبتدئين',
            'is_free' => 1,
            'price' => 0.00,
            'short_desc' => 'تعلم أساسيات البرمجة من الصفر حتى الاحتراف',
            'long_desc' => 'دورة شاملة تغطي أساسيات البرمجة بتقنيات حديثة. ستتعلم مفاهيم البرمجة الأساسية، التعامل مع قواعد البيانات، و بناء تطبيقات ويب تفاعلية.',
            'start_date' => '2025-12-01',
            'duration_text' => '8 أسابيع',
            'location' => 'أونلاين',
            'is_active' => 1,
            'whatsapp_link' => 'https://wa.me/1234567890?text=مرحباً، أود الانضمام لدورة البرمجة',
            'why_points' => "• مدربين خبراء\n• تطبيق عملي\n• شهادة معتمدة\n• دعم مستمر\n• مشاريع حقيقية"
        ],
        [
            'title' => 'دورة التسويق الرقمي المتقدمة',
            'is_free' => 0,
            'price' => 299.00,
            'short_desc' => 'استراتيجيات التسويق الرقمي الحديثة للرياديين',
            'long_desc' => 'تعلم أحدث استراتيجيات التسويق الرقمي، إدارة وسائل التواصل الاجتماعي، وتحليل البيانات لتحقيق النجاح في الأعمال الرقمية.',
            'start_date' => '2025-11-15',
            'duration_text' => '6 أسابيع',
            'location' => 'هجين (أونلاين + ورش عمل)',
            'is_active' => 1,
            'whatsapp_link' => 'https://wa.me/1234567890?text=مرحباً، أود الانضمام لدورة التسويق الرقمي',
            'why_points' => "• استراتيجيات مثبتة\n• أدوات احترافية\n• مشاريع عملية\n• شبكة مهنية\n• متابعة شخصية"
        ],
        [
            'title' => 'دورة التصميم الجرافيكي',
            'is_free' => 0,
            'price' => 199.00,
            'short_desc' => 'تعلم تصميم جرافيك احترافي من الصفر',
            'long_desc' => 'دورة متكاملة لتعلم أساسيات التصميم الجرافيكي، استخدام برامج Adobe، وإنشاء تصاميم تسويقية احترافية.',
            'start_date' => '2025-12-10',
            'duration_text' => '10 أسابيع',
            'location' => 'أونلاين',
            'is_active' => 1,
            'whatsapp_link' => '',
            'why_points' => "• برامج احترافية\n• مشاريع حقيقية\n• توجيه شخصي\n• شهادات دولية\n• مجتمع مصممين"
        ]
    ];
    
    foreach ($courses as $course) {
        $stmt = $conn->prepare("
            INSERT INTO courses (
                title, is_free, price, short_desc, long_desc, start_date, 
                duration_text, location, is_active, whatsapp_link, why_points
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
        ");
        
        $stmt->execute([
            $course['title'], $course['is_free'], $course['price'],
            $course['short_desc'], $course['long_desc'], $course['start_date'],
            $course['duration_text'], $course['location'], $course['is_active'],
            $course['whatsapp_link'], $course['why_points']
        ]);
        
        echo "✅ تم إضافة الدورة: " . $course['title'] . "\n";
    }
    
    // إضافة تسجيلات تجريبية
    $registrations = [
        [
            'course_id' => 1,
            'full_name' => 'أحمد محمد علي',
            'email' => 'ahmed@example.com',
            'phone' => '+966501234567',
            'status' => 'submitted',
            'registration_number' => 'REG20250001'
        ],
        [
            'course_id' => 1,
            'full_name' => 'فاطمة أحمد',
            'email' => 'fatima@example.com',
            'phone' => '+966502345678',
            'status' => 'confirmed',
            'registration_number' => 'REG20250002'
        ],
        [
            'course_id' => 2,
            'full_name' => 'خالد سعد',
            'email' => 'khalid@example.com',
            'phone' => '+966503456789',
            'status' => 'submitted',
            'registration_number' => 'REG20250003'
        ],
        [
            'course_id' => 2,
            'full_name' => 'نورا العلي',
            'email' => 'nora@example.com',
            'phone' => '+966504567890',
            'status' => 'confirmed',
            'registration_number' => 'REG20250004'
        ]
    ];
    
    foreach ($registrations as $reg) {
        $stmt = $conn->prepare("
            INSERT INTO registrations (
                course_id, full_name, email, phone, status, registration_number
            ) VALUES (?, ?, ?, ?, ?, ?)
        ");
        
        $stmt->execute([
            $reg['course_id'], $reg['full_name'], $reg['email'],
            $reg['phone'], $reg['status'], $reg['registration_number']
        ]);
        
        echo "✅ تم إضافة تسجيل: " . $reg['full_name'] . "\n";
    }
    
    echo "\n🎉 تم إنشاء البيانات التجريبية بنجاح!\n";
    echo "📊 إجمالي الدورات: " . count($courses) . "\n";
    echo "👥 إجمالي التسجيلات: " . count($registrations) . "\n";
    echo "\n🚀 يمكنك الآن زيارة الموقع والاستمتاع بالتجربة!\n";
    
} catch (Exception $e) {
    echo "❌ خطأ: " . $e->getMessage() . "\n";
}
?>