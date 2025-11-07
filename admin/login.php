<?php
/**
 * صفحة تسجيل دخول الأدمن
 * صفحة آمنة لتسجيل دخول المدراء
 */

require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';

// إعدادات عامة
$title = 'تسجيل دخول الأدمن';

// التحقق من إرسال النموذج
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $response = adminLogin(
        $_POST['email'] ?? '',
        $_POST['password'] ?? '',
        $_SERVER['REMOTE_ADDR'] ?? 'unknown'
    );
    
    if ($response['success']) {
        // تسجيل محاولة ناجحة
        logLoginAttempt($_POST['email'] ?? '', true, $_SERVER['REMOTE_ADDR'] ?? 'unknown', $_SERVER['HTTP_USER_AGENT'] ?? '');
        header('Location: dashboard.php');
        exit;
    } else {
        // تسجيل محاولة فاشلة
        logLoginAttempt($_POST['email'] ?? '', false, $_SERVER['REMOTE_ADDR'] ?? 'unknown', $_SERVER['HTTP_USER_AGENT'] ?? '');
        $errorMessage = $response['message'];
    }
}

// إذا كان مسجل دخول بالفعل
if (isAdminLoggedIn()) {
    header('Location: dashboard.php');
    exit;
}
?>

<style>
.login-container {
    min-height: 100vh;
    display: flex;
    align-items: center;
    justify-content: center;
    background: linear-gradient(135deg, var(--primary-color), var(--secondary-color));
    padding: 2rem;
    position: relative;
}

.login-container::before {
    content: '';
    position: absolute;
    top: 0;
    left: 0;
    right: 0;
    bottom: 0;
    background: url('data:image/svg+xml,<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 100 100"><defs><pattern id="grid" width="10" height="10" patternUnits="userSpaceOnUse"><path d="M 10 0 L 0 0 0 10" fill="none" stroke="rgba(255,255,255,0.1)" stroke-width="0.5"/></pattern></defs><rect width="100" height="100" fill="url(%23grid)"/></svg>');
    opacity: 0.3;
}

.login-card {
    background: var(--bg-primary);
    border-radius: 15px;
    box-shadow: 0 20px 40px rgba(0,0,0,0.2);
    overflow: hidden;
    width: 100%;
    max-width: 400px;
    position: relative;
    z-index: 2;
    animation: loginCardSlide 0.8s ease-out;
}

@keyframes loginCardSlide {
    0% { 
        transform: translateY(50px) scale(0.9);
        opacity: 0;
    }
    100% { 
        transform: translateY(0) scale(1);
        opacity: 1;
    }
}

.login-header {
    background: linear-gradient(135deg, var(--primary-color), var(--secondary-color));
    color: white;
    padding: 2rem;
    text-align: center;
}

.login-logo {
    width: 60px;
    height: 60px;
    background: rgba(255,255,255,0.2);
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    margin: 0 auto 1rem;
    font-size: 1.5rem;
}

.login-title {
    font-size: 1.5rem;
    font-weight: 600;
    margin-bottom: 0.5rem;
}

.login-subtitle {
    opacity: 0.9;
    font-size: 0.9rem;
}

.login-body {
    padding: 2rem;
}

.login-form {
    display: flex;
    flex-direction: column;
    gap: 1.5rem;
}

.form-group {
    position: relative;
}

.form-icon {
    position: absolute;
    right: 1rem;
    top: 50%;
    transform: translateY(-50%);
    color: var(--text-muted);
    z-index: 2;
    transition: var(--transition);
}

.form-control {
    padding-right: 3rem;
    background: var(--bg-secondary);
    border: 1px solid var(--border-color);
    border-radius: 8px;
    transition: var(--transition);
}

.form-control:focus {
    background: var(--bg-primary);
    border-color: var(--primary-color);
    box-shadow: 0 0 0 3px rgba(59, 130, 246, 0.1);
}

.form-control:focus + .form-icon {
    color: var(--primary-color);
}

.password-toggle {
    position: absolute;
    left: 1rem;
    top: 50%;
    transform: translateY(-50%);
    background: none;
    border: none;
    color: var(--text-muted);
    cursor: pointer;
    z-index: 3;
    transition: var(--transition);
}

.password-toggle:hover {
    color: var(--primary-color);
}

.login-button {
    background: linear-gradient(135deg, var(--primary-color), var(--secondary-color));
    color: white;
    border: none;
    padding: 1rem;
    border-radius: 8px;
    font-size: 1rem;
    font-weight: 600;
    cursor: pointer;
    transition: var(--transition);
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 0.5rem;
}

.login-button:hover {
    transform: translateY(-2px);
    box-shadow: 0 5px 15px rgba(59, 130, 246, 0.4);
}

.login-button:disabled {
    opacity: 0.6;
    cursor: not-allowed;
    transform: none;
}

.login-footer {
    background: var(--bg-tertiary);
    padding: 1rem 2rem;
    text-align: center;
    color: var(--text-muted);
    font-size: 0.85rem;
}

.login-alert {
    background: #fef2f2;
    color: #991b1b;
    border: 1px solid #fecaca;
    border-radius: 8px;
    padding: 1rem;
    margin-bottom: 1.5rem;
    display: flex;
    align-items: center;
    gap: 0.5rem;
    animation: alertSlideIn 0.5s ease-out;
}

@keyframes alertSlideIn {
    0% { 
        transform: translateX(20px);
        opacity: 0;
    }
    100% { 
        transform: translateX(0);
        opacity: 1;
    }
}

.rate-limit-warning {
    background: #fef3c7;
    color: #92400e;
    border: 1px solid #fde047;
    border-radius: 8px;
    padding: 1rem;
    margin-top: 1rem;
    text-align: center;
    display: none;
}

.forgot-password {
    text-align: center;
    margin-top: 1rem;
}

.forgot-password a {
    color: var(--primary-color);
    text-decoration: none;
    font-size: 0.9rem;
    transition: var(--transition);
}

.forgot-password a:hover {
    color: var(--secondary-color);
    text-decoration: underline;
}

@media (max-width: 480px) {
    .login-container {
        padding: 1rem;
    }
    
    .login-card {
        max-width: 100%;
    }
    
    .login-header,
    .login-body {
        padding: 1.5rem;
    }
}
</style>

<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($title . ' - ' . getSettings()['site_name']) ?></title>
    
    <!-- خطوط Google -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@300;400;600;700&family=IBM+Plex+Sans+Arabic:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <style>
        :root {
            --primary-color: <?= getSettings()['primary_color'] ?>;
            --secondary-color: <?= getSettings()['secondary_color'] ?>;
            --font-family: 'Cairo', 'IBM Plex Sans Arabic', Arial, sans-serif;
        }
        
        body {
            margin: 0;
            padding: 0;
            font-family: var(--font-family);
            background: var(--primary-color);
            min-height: 100vh;
        }
    </style>
</head>
<body>

<div class="login-container">
    <div class="login-card">
        <!-- رأس النموذج -->
        <div class="login-header">
            <div class="login-logo">
                <i class="fas fa-user-shield"></i>
            </div>
            <h1 class="login-title">تسجيل دخول</h1>
            <p class="login-subtitle">لوحة تحكم الموقع</p>
        </div>
        
        <!-- جسم النموذج -->
        <div class="login-body">
            <?php if (isset($errorMessage)): ?>
            <div class="login-alert">
                <i class="fas fa-exclamation-triangle"></i>
                <span><?= htmlspecialchars($errorMessage) ?></span>
            </div>
            <?php endif; ?>
            
            <form id="loginForm" class="login-form" method="POST" autocomplete="on">
                <div class="form-group">
                    <label for="email" class="sr-only">البريد الإلكتروني</label>
                    <input type="email" 
                           id="email" 
                           name="email" 
                           class="form-control" 
                           placeholder="البريد الإلكتروني"
                           required
                           autocomplete="username"
                           value="<?= htmlspecialchars($_POST['email'] ?? '') ?>">
                    <i class="form-icon fas fa-envelope"></i>
                </div>
                
                <div class="form-group">
                    <label for="password" class="sr-only">كلمة المرور</label>
                    <input type="password" 
                           id="password" 
                           name="password" 
                           class="form-control" 
                           placeholder="كلمة المرور"
                           required
                           autocomplete="current-password">
                    <i class="form-icon fas fa-lock"></i>
                    <button type="button" class="password-toggle" onclick="togglePassword()">
                        <i class="fas fa-eye" id="passwordIcon"></i>
                    </button>
                </div>
                
                <div class="rate-limit-warning" id="rateLimitWarning">
                    <i class="fas fa-clock"></i>
                    <span>محاولات كثيرة. يمكنك المحاولة مرة أخرى خلال <span id="countdown">00:00</span></span>
                </div>
                
                <button type="submit" class="login-button" id="loginButton">
                    <i class="fas fa-sign-in-alt"></i>
                    <span>تسجيل الدخول</span>
                </button>
            </form>
            
            <div class="forgot-password">
                <a href="#" onclick="showForgotPassword()">نسيت كلمة المرور؟</a>
            </div>
        </div>
        
        <!-- تذييل النموذج -->
        <div class="login-footer">
            <p>© <?= date('Y') ?> <?= htmlspecialchars(getSettings()['site_name']) ?>. جميع الحقوق محفوظة</p>
            <p>تطوير: <strong>MiniMax Agent</strong></p>
        </div>
    </div>
</div>

<!-- مكتبة jQuery -->
<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>

<script>
$(document).ready(function() {
    // تبديل عرض/إخفاء كلمة المرور
    window.togglePassword = function() {
        const passwordField = document.getElementById('password');
        const passwordIcon = document.getElementById('passwordIcon');
        
        if (passwordField.type === 'password') {
            passwordField.type = 'text';
            passwordIcon.className = 'fas fa-eye-slash';
        } else {
            passwordField.type = 'password';
            passwordIcon.className = 'fas fa-eye';
        }
    };
    
    // إظهار نموذج نسيان كلمة المرور
    window.showForgotPassword = function() {
        const email = document.getElementById('email').value;
        const message = email ? 
            `سيتم إرسال رابط إعادة تعيين كلمة المرور إلى: ${email}` : 
            'يرجى إدخال بريدك الإلكتروني أولاً';
            
        if (confirm(message)) {
            // هنا يمكن إضافة وظيفة إرسال البريد
            alert('ستتم إضافة هذه الميزة قريباً');
        }
    };
    
    // معالجة إرسال النموذج
    $('#loginForm').on('submit', function(e) {
        e.preventDefault();
        
        const form = $(this);
        const submitBtn = $('#loginButton');
        const email = $('#email').val().trim();
        const password = $('#password').val();
        
        // التحقق من الحقول
        if (!email || !password) {
            alert('يرجى ملء جميع الحقول');
            return;
        }
        
        // تعطيل الزر وإظهار رسالة تحميل
        submitBtn.prop('disabled', true)
                .html('<i class="fas fa-spinner fa-spin"></i> جاري تسجيل الدخول...');
        
        // إرسال الطلب
        $.ajax({
            url: 'login.php',
            method: 'POST',
            data: {
                email: email,
                password: password
            },
            dataType: 'json'
        }).done(function(response) {
            if (response.success) {
                // إعادة توجيه للوحة التحكم
                window.location.href = 'dashboard.php';
            } else {
                // عرض رسالة الخطأ
                showError(response.message);
                
                // إظهار تحذير rate limiting إذا وُجد
                if (response.rate_limit) {
                    showRateLimitWarning(response.rate_limit_time);
                }
            }
        }).fail(function(xhr) {
            let errorMessage = 'حدث خطأ في الاتصال';
            
            if (xhr.responseJSON && xhr.responseJSON.message) {
                errorMessage = xhr.responseJSON.message;
            } else if (xhr.status === 429) {
                errorMessage = 'محاولات كثيرة، حاول مرة أخرى لاحقاً';
                showRateLimitWarning(15 * 60); // 15 دقيقة
            }
            
            showError(errorMessage);
        }).always(function() {
            submitBtn.prop('disabled', false)
                    .html('<i class="fas fa-sign-in-alt"></i><span>تسجيل الدخول</span>');
        });
    });
    
    // عرض رسالة خطأ
    function showError(message) {
        // إزالة أي رسائل خطأ سابقة
        $('.login-alert').remove();
        
        // إضافة رسالة خطأ جديدة
        const alertHtml = `
            <div class="login-alert">
                <i class="fas fa-exclamation-triangle"></i>
                <span>${message}</span>
            </div>
        `;
        
        $('.login-body').prepend(alertHtml);
        
        // إخفاء الرسالة بعد 5 ثوان
        setTimeout(function() {
            $('.login-alert').fadeOut(500, function() {
                $(this).remove();
            });
        }, 5000);
    }
    
    // عرض تحذير rate limiting
    function showRateLimitWarning(seconds) {
        const warningDiv = $('#rateLimitWarning');
        const countdownSpan = $('#countdown');
        
        // بدء العد التنازلي
        function updateCountdown() {
            if (seconds <= 0) {
                warningDiv.hide();
                return;
            }
            
            const minutes = Math.floor(seconds / 60);
            const remainingSeconds = seconds % 60;
            countdownSpan.text(`${minutes.toString().padStart(2, '0')}:${remainingSeconds.toString().padStart(2, '0')}`);
            
            seconds--;
        }
        
        updateCountdown();
        warningDiv.show();
        
        const interval = setInterval(function() {
            updateCountdown();
            if (seconds < 0) {
                clearInterval(interval);
                warningDiv.hide();
            }
        }, 1000);
    }
    
    // التركيز على حقل البريد عند تحميل الصفحة
    $('#email').focus();
    
    // تفعيل الحفظ التلقائي للبريد الإلكتروني
    $('#email').on('blur', function() {
        localStorage.setItem('admin_email', $(this).val());
    });
    
    // استعادة البريد الإلكتروني المحفوظ
    const savedEmail = localStorage.getItem('admin_email');
    if (savedEmail && !$('#email').val()) {
        $('#email').val(savedEmail);
    }
    
    // تسجيل دخول سريع بالمفاتيح
    $(document).on('keydown', function(e) {
        if (e.ctrlKey && e.key === 'Enter' && $('#email').val() && $('#password').val()) {
            $('#loginForm').submit();
        }
    });
});

console.log('🔐 تم تحميل صفحة تسجيل دخول الأدمن');
</script>

</body>
</html>