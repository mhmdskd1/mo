<?php
/**
 * صفحة نجاح التسجيل
 * تعرض رسالة نجاح ورمز QR مع رابط الواتساب
 */

require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';

// الحصول على رقم التسجيل من الرابط
$registrationNumber = $_GET['reg'] ?? '';

if (empty($registrationNumber)) {
    header('Location: index.php');
    exit;
}

try {
    // البحث عن التسجيل
    $database = new Database();
    $conn = $database->getConnection();
    
    $stmt = $conn->prepare("
        SELECT r.*, c.title as course_title, c.short_desc, c.qr_path, c.whatsapp_link, c.is_free, c.price
        FROM registrations r
        JOIN courses c ON r.course_id = c.id
        WHERE r.registration_number = ?
    ");
    $stmt->execute([$registrationNumber]);
    $registration = $stmt->fetch();
    
    if (!$registration) {
        showAlert('رقم التسجيل غير صحيح', 'error');
        header('Location: index.php');
        exit;
    }
    
    // الحصول على الإعدادات
    $settings = getSettings();
    
    // إعداد رابط الواتساب
    $whatsappLink = $registration['whatsapp_link'] ?: $settings['whatsapp_link_global'];
    $whatsappUrl = '';
    
    if (!empty($whatsappLink)) {
        // تنظيف الرابط من أي أحرف غير مرغوبة
        $whatsappLink = trim($whatsappLink);
        
        // إذا لم يكن الرابط يحتوي على النص المرسل، إضافة نص ترحيبي
        $welcomeMessage = "مرحباً! تم تسجيلي في دورة " . $registration['course_title'] . " - رقم التسجيل: " . $registrationNumber;
        
        if (strpos($whatsappLink, 'text=') === false) {
            // إضافة النص في نهاية الرابط
            $whatsappUrl = $whatsappLink . '?text=' . urlencode($welcomeMessage);
        } else {
            $whatsappUrl = $whatsappLink;
        }
    }
    
} catch (Exception $e) {
    // في حالة خطأ، إعادة توجيه للصفحة الرئيسية
    showAlert('حدث خطأ في جلب بيانات التسجيل', 'error');
    header('Location: index.php');
    exit;
}

// تسجيل عرض صفحة النجاح
logActivity('registration_success_view', "Registration: {$registrationNumber}, Course: {$registration['course_title']}");

// إظهار التنبيهات المحفوظة
renderAlerts();
?>

<style>
.success-page {
    min-height: 80vh;
    display: flex;
    align-items: center;
    justify-content: center;
    padding: 2rem 0;
}

.success-container {
    max-width: 600px;
    margin: 0 auto;
    text-align: center;
}

.success-header {
    margin-bottom: 3rem;
}

.success-icon {
    width: 80px;
    height: 80px;
    background: linear-gradient(135deg, var(--success-color), #059669);
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    margin: 0 auto 1.5rem;
    animation: successPulse 1.5s ease-in-out;
}

@keyframes successPulse {
    0% { transform: scale(0.8); opacity: 0; }
    50% { transform: scale(1.1); }
    100% { transform: scale(1); opacity: 1; }
}

.success-icon i {
    font-size: 2.5rem;
    color: white;
}

.success-title {
    font-size: 2rem;
    font-weight: 700;
    color: var(--text-primary);
    margin-bottom: 1rem;
}

.success-message {
    font-size: 1.125rem;
    color: var(--text-secondary);
    line-height: 1.6;
}

.registration-card {
    background: var(--bg-primary);
    border-radius: 15px;
    box-shadow: var(--shadow-lg);
    padding: 2rem;
    margin: 2rem 0;
    border: 1px solid var(--border-color);
}

.course-info {
    text-align: right;
    margin-bottom: 2rem;
}

.course-info h3 {
    color: var(--text-primary);
    margin-bottom: 0.5rem;
}

.course-info p {
    color: var(--text-secondary);
    margin-bottom: 0;
}

.registration-details {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
    gap: 1rem;
    margin: 2rem 0;
    padding: 1.5rem;
    background: var(--bg-secondary);
    border-radius: 10px;
}

.detail-item {
    text-align: center;
}

.detail-label {
    font-size: 0.85rem;
    color: var(--text-muted);
    margin-bottom: 0.5rem;
    display: block;
}

.detail-value {
    font-size: 1rem;
    font-weight: 600;
    color: var(--text-primary);
}

.qr-section {
    background: var(--bg-tertiary);
    border-radius: 15px;
    padding: 2rem;
    margin: 2rem 0;
    border: 2px solid var(--primary-color);
}

.qr-title {
    font-size: 1.25rem;
    font-weight: 600;
    color: var(--text-primary);
    margin-bottom: 1rem;
    text-align: center;
}

.qr-container {
    display: flex;
    align-items: center;
    justify-content: center;
    margin: 1.5rem 0;
    position: relative;
}

.qr-code {
    max-width: 200px;
    max-height: 200px;
    border-radius: 10px;
    box-shadow: var(--shadow);
    border: 3px solid var(--primary-color);
    background: white;
    padding: 10px;
}

.qr-placeholder {
    width: 200px;
    height: 200px;
    background: var(--bg-primary);
    border: 2px dashed var(--border-color);
    border-radius: 10px;
    display: flex;
    align-items: center;
    justify-content: center;
    flex-direction: column;
    color: var(--text-muted);
    font-size: 0.9rem;
}

.qr-placeholder i {
    font-size: 2rem;
    margin-bottom: 0.5rem;
    color: var(--primary-color);
}

.whatsapp-button {
    background: linear-gradient(135deg, #25d366, #128c7e);
    color: white;
    padding: 1rem 2rem;
    border: none;
    border-radius: 50px;
    font-size: 1.1rem;
    font-weight: 600;
    text-decoration: none;
    display: inline-flex;
    align-items: center;
    gap: 0.75rem;
    transition: var(--transition);
    box-shadow: 0 4px 15px rgba(37, 211, 102, 0.3);
    margin: 1rem 0;
}

.whatsapp-button:hover {
    transform: translateY(-2px);
    box-shadow: 0 6px 20px rgba(37, 211, 102, 0.4);
    color: white;
}

.whatsapp-button i {
    font-size: 1.25rem;
}

.actions-section {
    margin: 2rem 0;
    display: flex;
    gap: 1rem;
    justify-content: center;
    flex-wrap: wrap;
}

.btn-secondary {
    background: var(--bg-tertiary);
    color: var(--text-primary);
    border: 1px solid var(--border-color);
    padding: 0.75rem 1.5rem;
    border-radius: var(--border-radius);
    text-decoration: none;
    transition: var(--transition);
    display: inline-flex;
    align-items: center;
    gap: 0.5rem;
}

.btn-secondary:hover {
    background: var(--border-color);
    color: var(--text-primary);
    text-decoration: none;
}

.print-receipt {
    background: var(--primary-color);
    color: white;
    padding: 0.75rem 1.5rem;
    border: none;
    border-radius: var(--border-radius);
    text-decoration: none;
    transition: var(--transition);
    display: inline-flex;
    align-items: center;
    gap: 0.5rem;
    font-size: 0.9rem;
}

.print-receipt:hover {
    background: var(--secondary-color);
    color: white;
    text-decoration: none;
}

.important-note {
    background: #fef3c7;
    border: 1px solid #f59e0b;
    border-radius: 10px;
    padding: 1rem;
    margin: 1.5rem 0;
    text-align: right;
}

.important-note h4 {
    color: #92400e;
    margin-bottom: 0.5rem;
    font-size: 1rem;
}

.important-note p {
    color: #92400e;
    margin: 0;
    font-size: 0.9rem;
    line-height: 1.5;
}

@media (max-width: 768px) {
    .success-title {
        font-size: 1.5rem;
    }
    
    .qr-code, .qr-placeholder {
        width: 150px;
        height: 150px;
    }
    
    .actions-section {
        flex-direction: column;
        align-items: center;
    }
    
    .btn-secondary, .print-receipt {
        width: 100%;
        justify-content: center;
    }
}
</style>

<?php showHeader('تم التسجيل بنجاح'); ?>

<div class="success-page">
    <div class="container">
        <div class="success-container fade-in">
            
            <!-- رأس النجاح -->
            <div class="success-header">
                <div class="success-icon">
                    <i class="fas fa-check"></i>
                </div>
                <h1 class="success-title">تم تسجيلك بنجاح!</h1>
                <p class="success-message">
                    شكراً لك <?= htmlspecialchars($registration['full_name']) ?>، تم استلام تسجيلك في دورة 
                    <strong><?= htmlspecialchars($registration['course_title']) ?></strong>
                </p>
            </div>
            
            <!-- بطاقة تفاصيل التسجيل -->
            <div class="registration-card">
                <div class="course-info">
                    <h3><?= htmlspecialchars($registration['course_title']) ?></h3>
                    <p><?= htmlspecialchars($registration['short_desc'] ?? '') ?></p>
                </div>
                
                <div class="registration-details">
                    <div class="detail-item">
                        <span class="detail-label">رقم التسجيل</span>
                        <div class="detail-value"><?= htmlspecialchars($registration['registration_number']) ?></div>
                    </div>
                    
                    <div class="detail-item">
                        <span class="detail-label">الاسم</span>
                        <div class="detail-value"><?= htmlspecialchars($registration['full_name']) ?></div>
                    </div>
                    
                    <div class="detail-item">
                        <span class="detail-label">البريد</span>
                        <div class="detail-value"><?= htmlspecialchars($registration['email']) ?></div>
                    </div>
                    
                    <div class="detail-item">
                        <span class="detail-label">رقم الهاتف</span>
                        <div class="detail-value"><?= htmlspecialchars($registration['phone']) ?></div>
                    </div>
                    
                    <div class="detail-item">
                        <span class="detail-label">تاريخ التسجيل</span>
                        <div class="detail-value"><?= date('Y-m-d H:i', strtotime($registration['created_at'])) ?></div>
                    </div>
                    
                    <div class="detail-item">
                        <span class="detail-label">حالة التسجيل</span>
                        <div class="detail-value">
                            <span class="badge badge-<?= $registration['status'] === 'submitted' ? 'warning' : 'success' ?>">
                                <?= $registration['status'] === 'submitted' ? 'في الانتظار' : 'مؤكد' ?>
                            </span>
                        </div>
                    </div>
                    
                    <?php if (!$registration['is_free'] && $registration['price'] > 0): ?>
                    <div class="detail-item">
                        <span class="detail-label">السعر</span>
                        <div class="detail-value"><?= number_format($registration['price'], 2) ?> ريال</div>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
            
            <!-- قسم QR Code -->
            <?php if (!empty($whatsappUrl) || !empty($registration['qr_path'])): ?>
            <div class="qr-section">
                <h3 class="qr-title">انضم لمجموعتنا على الواتساب</h3>
                <p style="color: var(--text-secondary); margin-bottom: 1.5rem;">
                    امسح رمز QR أو انقر على الزر للانضمام إلى مجموعتنا والحصول على آخر التحديثات
                </p>
                
                <div class="qr-container">
                    <?php if (!empty($registration['qr_path']) && file_exists(__DIR__ . '/../' . $registration['qr_path'])): ?>
                        <img src="<?= htmlspecialchars($registration['qr_path']) ?>" 
                             alt="QR Code للمجموعة" 
                             class="qr-code"
                             loading="lazy">
                    <?php elseif (!empty($settings['qr_path']) && file_exists(__DIR__ . '/../' . $settings['qr_path'])): ?>
                        <img src="<?= htmlspecialchars($settings['qr_path']) ?>" 
                             alt="QR Code للمجموعة" 
                             class="qr-code"
                             loading="lazy">
                    <?php else: ?>
                        <div class="qr-placeholder">
                            <i class="fas fa-qrcode"></i>
                            <div>رمز QR</div>
                            <div>قريباً</div>
                        </div>
                    <?php endif; ?>
                </div>
                
                <?php if (!empty($whatsappUrl)): ?>
                <a href="<?= htmlspecialchars($whatsappUrl) ?>" 
                   target="_blank" 
                   class="whatsapp-button"
                   rel="noopener">
                    <i class="fab fa-whatsapp"></i>
                    <span>فتح قناة الواتساب</span>
                </a>
                <?php endif; ?>
            </div>
            <?php endif; ?>
            
            <!-- ملاحظة مهمة -->
            <?php if (!$registration['is_free'] && $registration['price'] > 0): ?>
            <div class="important-note">
                <h4>
                    <i class="fas fa-exclamation-triangle"></i>
                    ملاحظة مهمة
                </h4>
                <p>يرجى العلم أن هذا التسجيل يتطلب دفع رسوم قدرها <?= number_format($registration['price'], 2) ?> ريال. 
                سيتم إرسال تفاصيل الدفع عبر الواتساب أو البريد الإلكتروني.</p>
            </div>
            <?php endif; ?>
            
            <!-- الإجراءات -->
            <div class="actions-section">
                <a href="index.php" class="btn-secondary">
                    <i class="fas fa-home"></i>
                    العودة للصفحة الرئيسية
                </a>
                
                <a href="receipt.php?reg=<?= urlencode($registrationNumber) ?>" 
                   class="print-receipt"
                   target="_blank">
                    <i class="fas fa-file-download"></i>
                    تحميل الإيصال
                </a>
            </div>
        </div>
    </div>
</div>

<script>
$(document).ready(function() {
    // تسجيل نجاح عرض صفحة النجاح
    console.log('صفحة النجاح تم تحميلها بنجاح');
    
    // إضافة تأثير منبثق
    $('.success-container').hide().fadeIn(1000);
    
    // حفظ رقم التسجيل في localStorage للمراجعة
    localStorage.setItem('last_registration', '<?= $registrationNumber ?>');
    
    // تفعيل طباعة الإيصال
    $('.print-receipt').on('click', function(e) {
        e.preventDefault();
        
        // فتح نافذة جديدة للطباعة
        const printWindow = window.open($(this).attr('href'), '_blank');
        
        // إغلاق النافذة بعد الطباعة
        printWindow.onload = function() {
            setTimeout(function() {
                printWindow.print();
                printWindow.close();
            }, 1000);
        };
    });
    
    // تفعيل عرض QR Code في نافذة أكبر
    $('.qr-code').on('click', function() {
        const imageUrl = $(this).attr('src');
        const modal = $('<div class="modal qr-modal" style="display: block;">' +
                       '<div class="modal-content" style="max-width: 400px; text-align: center;">' +
                       '<div class="modal-header">' +
                       '<h4>رمز QR - <?= htmlspecialchars($registration['course_title']) ?></h4>' +
                       '<span class="close" style="cursor: pointer;">&times;</span>' +
                       '</div>' +
                       '<div class="modal-body">' +
                       '<img src="' + imageUrl + '" style="width: 100%; max-width: 350px; height: auto; border-radius: 8px;">' +
                       '</div>' +
                       '</div>' +
                       '</div>');
        
        $('body').append(modal);
        
        modal.find('.close, .qr-modal').on('click', function(e) {
            if (e.target === this) {
                modal.remove();
            }
        });
    });
    
    // إظهار تنبيه نجاح في حالة تم النقر على زر الواتساب
    if (window.location.hash === '#whatsapp') {
        CourseRegistration.showAlert('تم فتح الواتساب بنجاح!', 'success');
    }
});
</script>

<?php showFooter(); ?>