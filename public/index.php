<?php
/**
 * الصفحة الرئيسية
 * تعرض معلومات الدورات ونموذج التسجيل
 */

require_once __DIR__ . '/includes/header.php';

// الحصول على الدورات النشطة
$courses = getActiveCourses();
$activeCourse = !empty($courses) ? $courses[0] : null; // الدورة الأولى كدورة افتراضية

// إعدادات الموقع
$settings = getSettings();

// إظهار التنبيهات المحفوظة
renderAlerts();
?>

<style>
/* تصاميم خاصة بالصفحة الرئيسية */
.hero-section {
    background: linear-gradient(135deg, var(--primary-color), var(--secondary-color));
    color: white;
    padding: 4rem 0;
    text-align: center;
    position: relative;
    overflow: hidden;
}

.hero-section::before {
    content: '';
    position: absolute;
    top: 0;
    left: 0;
    right: 0;
    bottom: 0;
    background: url('data:image/svg+xml,<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 100 100"><defs><pattern id="grid" width="10" height="10" patternUnits="userSpaceOnUse"><path d="M 10 0 L 0 0 0 10" fill="none" stroke="rgba(255,255,255,0.1)" stroke-width="0.5"/></pattern></defs><rect width="100" height="100" fill="url(%23grid)"/></svg>');
    opacity: 0.3;
}

.hero-content {
    position: relative;
    z-index: 2;
}

.hero-title {
    font-size: 3rem;
    font-weight: 700;
    margin-bottom: 1rem;
    text-shadow: 0 2px 4px rgba(0,0,0,0.3);
}

.hero-subtitle {
    font-size: 1.25rem;
    margin-bottom: 2rem;
    opacity: 0.9;
}

.course-showcase {
    margin: 4rem 0;
}

.course-card {
    background: var(--bg-primary);
    border-radius: 15px;
    box-shadow: var(--shadow-lg);
    overflow: hidden;
    transition: var(--transition);
    max-width: 800px;
    margin: 0 auto;
}

.course-card:hover {
    transform: translateY(-5px);
    box-shadow: 0 20px 40px rgba(0,0,0,0.15);
}

.course-image {
    width: 100%;
    height: 200px;
    object-fit: cover;
    background: var(--bg-tertiary);
}

.course-badge {
    position: absolute;
    top: 1rem;
    right: 1rem;
    z-index: 3;
}

.course-info {
    padding: 2rem;
}

.course-title {
    font-size: 1.75rem;
    font-weight: 700;
    margin-bottom: 1rem;
    color: var(--text-primary);
}

.course-description {
    color: var(--text-secondary);
    line-height: 1.8;
    margin-bottom: 1.5rem;
}

.course-details {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
    gap: 1rem;
    margin-bottom: 2rem;
    padding: 1.5rem;
    background: var(--bg-secondary);
    border-radius: 10px;
}

.detail-item {
    text-align: center;
}

.detail-icon {
    font-size: 1.5rem;
    color: var(--primary-color);
    margin-bottom: 0.5rem;
}

.detail-label {
    font-size: 0.9rem;
    color: var(--text-muted);
    margin-bottom: 0.25rem;
}

.detail-value {
    font-weight: 600;
    color: var(--text-primary);
}

.why-section {
    background: var(--bg-tertiary);
    padding: 3rem 0;
    margin: 4rem 0;
}

.why-points {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
    gap: 1.5rem;
    margin-top: 2rem;
}

.why-point {
    background: var(--bg-primary);
    padding: 1.5rem;
    border-radius: 10px;
    text-align: center;
    box-shadow: var(--shadow);
    transition: var(--transition);
}

.why-point:hover {
    transform: translateY(-3px);
    box-shadow: var(--shadow-lg);
}

.why-icon {
    font-size: 2.5rem;
    color: var(--primary-color);
    margin-bottom: 1rem;
}

.registration-section {
    background: var(--bg-primary);
    padding: 3rem 0;
    margin: 4rem 0;
    border-radius: 15px;
    box-shadow: var(--shadow);
}

.registration-form {
    max-width: 600px;
    margin: 0 auto;
    padding: 2rem;
    background: var(--bg-secondary);
    border-radius: 10px;
}

.form-group {
    position: relative;
}

.form-control {
    padding-right: 3rem;
}

.form-icon {
    position: absolute;
    right: 1rem;
    top: 50%;
    transform: translateY(-50%);
    color: var(--text-muted);
    z-index: 2;
}

.form-control:focus + .form-icon {
    color: var(--primary-color);
}

.privacy-text {
    background: var(--bg-primary);
    padding: 1rem;
    border-radius: 8px;
    margin: 1rem 0;
    font-size: 0.9rem;
    color: var(--text-muted);
    border: 1px solid var(--border-color);
}

.form-status {
    display: none;
    margin-top: 1rem;
    padding: 1rem;
    border-radius: 8px;
}

.form-status.success {
    background: #dcfce7;
    color: #166534;
    border: 1px solid #16a34a;
}

.form-status.error {
    background: #fef2f2;
    color: #991b1b;
    border: 1px solid #dc2626;
}

.rate-limit-info {
    display: none;
    background: #fef3c7;
    color: #92400e;
    border: 1px solid #f59e0b;
    border-radius: 8px;
    padding: 1rem;
    margin: 1rem 0;
    text-align: center;
}
</style>

<?php showHeader('الرئيسية'); ?>

<!-- قسم البطل -->
<section class="hero-section">
    <div class="container">
        <div class="hero-content fade-in">
            <h1 class="hero-title">مرحباً بك في منصة التسجيل</h1>
            <p class="hero-subtitle"><?= htmlspecialchars($settings['site_description'] ?? 'استكشف دوراتنا التعليمية واحصل على أفضل التعليم') ?></p>
            <a href="#registration" class="btn btn-lg btn-light">
                <i class="fas fa-graduation-cap"></i>
                سجل الآن
            </a>
        </div>
    </div>
</section>

<!-- عرض الدورة -->
<?php if ($activeCourse): ?>
<section class="course-showcase">
    <div class="container">
        <div class="card course-card">
            <?php if ($activeCourse['image_path']): ?>
            <div style="position: relative;">
                <img src="<?= htmlspecialchars($activeCourse['image_path']) ?>" 
                     alt="<?= htmlspecialchars($activeCourse['title']) ?>" 
                     class="course-image">
                <div class="course-badge">
                    <span class="badge badge-<?= $activeCourse['is_free'] ? 'success' : 'primary' ?>">
                        <?= $activeCourse['is_free'] ? 'مجاني' : number_format($activeCourse['price'], 2) . ' ريال' ?>
                    </span>
                </div>
            </div>
            <?php endif; ?>
            
            <div class="course-info">
                <h2 class="course-title"><?= htmlspecialchars($activeCourse['title']) ?></h2>
                <p class="course-description"><?= htmlspecialchars($activeCourse['short_desc']) ?></p>
                
                <div class="course-details">
                    <?php if ($activeCourse['start_date']): ?>
                    <div class="detail-item">
                        <div class="detail-icon">
                            <i class="fas fa-calendar-alt"></i>
                        </div>
                        <div class="detail-label">تاريخ البداية</div>
                        <div class="detail-value"><?= date('Y-m-d', strtotime($activeCourse['start_date'])) ?></div>
                    </div>
                    <?php endif; ?>
                    
                    <?php if ($activeCourse['duration_text']): ?>
                    <div class="detail-item">
                        <div class="detail-icon">
                            <i class="fas fa-clock"></i>
                        </div>
                        <div class="detail-label">المدة</div>
                        <div class="detail-value"><?= htmlspecialchars($activeCourse['duration_text']) ?></div>
                    </div>
                    <?php endif; ?>
                    
                    <?php if ($activeCourse['location']): ?>
                    <div class="detail-item">
                        <div class="detail-icon">
                            <i class="fas fa-map-marker-alt"></i>
                        </div>
                        <div class="detail-label">المكان</div>
                        <div class="detail-value"><?= htmlspecialchars($activeCourse['location']) ?></div>
                    </div>
                    <?php endif; ?>
                    
                    <div class="detail-item">
                        <div class="detail-icon">
                            <i class="fas fa-users"></i>
                        </div>
                        <div class="detail-label">الحالة</div>
                        <div class="detail-value"><?= $activeCourse['is_active'] ? 'متاح' : 'غير متاح' ?></div>
                    </div>
                </div>
                
                <?php if (!$activeCourse['is_active']): ?>
                <div class="alert alert-warning">
                    <i class="fas fa-exclamation-triangle"></i>
                    التسجيل مغلق حالياً لهذه الدورة
                </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</section>

<!-- قسم المميزات -->
<?php if ($activeCourse['why_points']): ?>
<section class="why-section">
    <div class="container">
        <div style="text-align: center;">
            <h2>لماذا تختار هذه الدورة؟</h2>
            <p class="text-muted">مميزات تجعل دورتنا مميزة</p>
        </div>
        
        <div class="why-points">
            <?php 
            $points = explode('\n', $activeCourse['why_points']);
            $icons = ['fas fa-star', 'fas fa-medal', 'fas fa-certificate', 'fas fa-handshake', 'fas fa-rocket'];
            foreach ($points as $index => $point):
                if (trim($point)):
            ?>
            <div class="why-point">
                <div class="why-icon">
                    <i class="<?= $icons[$index % count($icons)] ?>"></i>
                </div>
                <p><?= htmlspecialchars(trim(str_replace(['•', '–', '-'], '', $point))) ?></p>
            </div>
            <?php 
                endif;
            endforeach;
            ?>
        </div>
    </div>
</section>
<?php endif; ?>

<!-- قسم التسجيل -->
<?php if ($activeCourse && $activeCourse['is_active']): ?>
<section id="registration" class="registration-section">
    <div class="container">
        <div style="text-align: center; margin-bottom: 2rem;">
            <h2>سجل الآن</h2>
            <p class="text-muted">املأ البيانات التالية للتسجيل في الدورة</p>
        </div>
        
        <form id="registrationForm" class="registration-form">
            <input type="hidden" name="course_id" value="<?= $activeCourse['id'] ?>">
            <input type="hidden" name="action" value="register">
            
            <div class="form-group">
                <label class="form-label" for="full_name">الاسم الكامل *</label>
                <div style="position: relative;">
                    <input type="text" id="full_name" name="full_name" class="form-control" required>
                    <i class="form-icon fas fa-user"></i>
                </div>
            </div>
            
            <div class="form-group">
                <label class="form-label" for="email">البريد الإلكتروني *</label>
                <div style="position: relative;">
                    <input type="email" id="email" name="email" class="form-control" required>
                    <i class="form-icon fas fa-envelope"></i>
                </div>
                <div class="form-text">سيتم إرسال تأكيد التسجيل لهذا البريد</div>
            </div>
            
            <div class="form-group">
                <label class="form-label" for="phone">رقم الهاتف *</label>
                <div style="position: relative;">
                    <input type="tel" id="phone" name="phone" class="form-control" required>
                    <i class="form-icon fas fa-phone"></i>
                </div>
                <div class="form-text">أدخل رقم هاتفك مع رمز البلد</div>
            </div>
            
            <div class="form-group">
                <label class="form-label" for="notes">ملاحظات (اختياري)</label>
                <textarea id="notes" name="notes" class="form-control" rows="3" maxlength="300" placeholder="أي ملاحظات أو أسئلة"></textarea>
                <div class="form-text"><span class="char-count">0</span> / 300 حرف</div>
            </div>
            
            <div class="form-group">
                <div class="form-check">
                    <input type="checkbox" id="agree_privacy" name="agree_privacy" class="form-check-input" required>
                    <label class="form-check-label" for="agree_privacy">
                        أوافق على <a href="#" data-toggle="modal" data-target="#privacyModal">سياسة الخصوصية</a>
                    </label>
                </div>
            </div>
            
            <?php if ($settings['recaptcha_enabled']): ?>
            <div class="form-group">
                <div class="g-recaptcha" data-sitekey="<?= htmlspecialchars($settings['recaptcha_site_key']) ?>"></div>
            </div>
            <?php endif; ?>
            
            <div class="rate-limit-info" id="rateLimitInfo">
                <i class="fas fa-clock"></i>
                يمكنك المحاولة مرة أخرى خلال <span class="countdown" data-end-time=""></span>
            </div>
            
            <div class="form-status" id="formStatus"></div>
            
            <div class="form-group" style="text-align: center;">
                <button type="submit" class="btn btn-primary btn-lg" id="submitBtn">
                    <i class="fas fa-paper-plane"></i>
                    إرسال التسجيل
                </button>
            </div>
        </form>
    </div>
</section>
<?php endif; ?>

<!-- مودال سياسة الخصوصية -->
<div class="modal fade" id="privacyModal" tabindex="-1" role="dialog">
    <div class="modal-dialog modal-lg" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">سياسة الخصوصية</h5>
                <button type="button" class="close" data-dismiss="modal">
                    <span>&times;</span>
                </button>
            </div>
            <div class="modal-body">
                <p><?= nl2br(htmlspecialchars($settings['privacy_text'] ?? 'سياسة الخصوصية والبيانات')) ?></p>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-primary" data-dismiss="modal">موافق</button>
            </div>
        </div>
    </div>
</div>

<script>
$(document).ready(function() {
    // تفعيل العداد للحقل notes
    const notesField = $('#notes');
    const charCount = notesField.siblings('.form-text').find('.char-count');
    
    notesField.on('input', function() {
        const length = $(this).val().length;
        charCount.text(length);
        
        if (length > 250) {
            charCount.parent().addClass('text-warning');
        } else {
            charCount.parent().removeClass('text-warning');
        }
    });
    
    // تفعيل reCAPTCHA إذا كانت مفعلة
    <?php if ($settings['recaptcha_enabled']): ?>
    // تحميل مكتبة reCAPTCHA
    const script = document.createElement('script');
    script.src = 'https://www.google.com/recaptcha/api.js?hl=ar';
    document.head.appendChild(script);
    <?php endif; ?>
    
    // معالجة إرسال النموذج
    $('#registrationForm').on('submit', function(e) {
        e.preventDefault();
        
        const form = $(this);
        const submitBtn = $('#submitBtn');
        const statusDiv = $('#formStatus');
        const rateLimitInfo = $('#rateLimitInfo');
        
        // التحقق من الموافقة على سياسة الخصوصية
        if (!$('#agree_privacy').is(':checked')) {
            CourseRegistration.showAlert('يرجى الموافقة على سياسة الخصوصية', 'error');
            return;
        }
        
        // التحقق من reCAPTCHA إذا كانت مفعلة
        <?php if ($settings['recaptcha_enabled']): ?>
        const recaptchaResponse = grecaptcha.getResponse();
        if (!recaptchaResponse) {
            CourseRegistration.showAlert('يرجى التحقق من أنك لست روبوت', 'error');
            return;
        }
        form.data('recaptcha-response', recaptchaResponse);
        <?php endif; ?>
        
        // تعطيل الزر
        submitBtn.prop('disabled', true).html('<i class="fas fa-spinner fa-spin"></i> جاري الإرسال...');
        
        // إعداد البيانات
        const formData = new FormData(this);
        formData.append('action', 'register');
        formData.append('csrf_token', $('meta[name="csrf-token"]').attr('content'));
        
        // إرسال الطلب
        $.ajax({
            url: 'register.php',
            method: 'POST',
            data: formData,
            processData: false,
            contentType: false,
            dataType: 'json'
        }).done(function(response) {
            if (response.success) {
                statusDiv.removeClass('error').addClass('success').text(response.message).show();
                
                // إعادة توجيه لصفحة النجاح
                setTimeout(() => {
                    window.location.href = 'success.php?reg=' + response.registration_number;
                }, 2000);
            } else {
                statusDiv.removeClass('success').addClass('error').text(response.message).show();
                
                // إظهار معلومات rate limit إذا وُجدت
                if (response.rate_limit_end) {
                    const endTime = new Date(response.rate_limit_end);
                    rateLimitInfo.find('.countdown').data('end-time', endTime.getTime());
                    rateLimitInfo.show();
                    
                    // بدء العد التنازلي
                    const countdown = rateLimitInfo.find('.countdown');
                    const updateCountdown = () => {
                        const now = new Date().getTime();
                        const distance = endTime.getTime() - now;
                        
                        if (distance < 0) {
                            rateLimitInfo.hide();
                            return;
                        }
                        
                        const minutes = Math.floor((distance % (1000 * 60 * 60)) / (1000 * 60));
                        const seconds = Math.floor((distance % (1000 * 60)) / 1000);
                        countdown.text(`${minutes}:${seconds.toString().padStart(2, '0')}`);
                    };
                    
                    updateCountdown();
                    setInterval(updateCountdown, 1000);
                }
            }
        }).fail(function(xhr) {
            let errorMessage = 'حدث خطأ في الاتصال';
            
            if (xhr.responseJSON && xhr.responseJSON.message) {
                errorMessage = xhr.responseJSON.message;
            } else if (xhr.status === 429) {
                errorMessage = 'محاولات كثيرة، حاول مرة أخرى لاحقاً';
            }
            
            statusDiv.removeClass('success').addClass('error').text(errorMessage).show();
        }).always(function() {
            submitBtn.prop('disabled', false).html('<i class="fas fa-paper-plane"></i> إرسال التسجيل');
            
            // إعادة تعيين reCAPTCHA
            <?php if ($settings['recaptcha_enabled']): ?>
            if (typeof grecaptcha !== 'undefined') {
                grecaptcha.reset();
            }
            <?php endif; ?>
        });
    });
    
    // التمرير السلس للروابط
    $('a[href^="#"]').on('click', function(e) {
        e.preventDefault();
        const target = $(this.getAttribute('href'));
        if (target.length) {
            $('html, body').animate({
                scrollTop: target.offset().top - 100
            }, 800);
        }
    });
});
</script>

<?php showFooter(); ?>