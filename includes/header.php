<?php
/**
 * ملف بدء الجلسات والإعدادات العامة
 * يتم تضمينه في كل صفحة
 */

require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/auth.php';

// بدء الجلسة
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// التحقق من انتهاء الجلسة
if (isset($_SESSION['admin_login_time']) && 
    (time() - $_SESSION['admin_login_time']) > SESSION_LIFETIME) {
    adminLogout();
}

// تنظيف البيانات المؤقتة
cleanSession();
updateLastActivity();

// الحصول على الإعدادات
$settings = getSettings();
$isAdminPage = strpos($_SERVER['REQUEST_URI'], '/admin/') !== false;

/**
 * عرض HTML Header
 */
function showHeader($title = '', $isAdmin = false) {
    global $settings;
    
    $pageTitle = $title ? $title . ' - ' . $settings['site_name'] : $settings['site_name'];
    $themeClass = $settings['theme_mode'] === 'dark' ? 'dark' : '';
    $currentUser = $isAdmin && isAdminLoggedIn() ? getCurrentAdmin() : null;
    
    ?>
    <!DOCTYPE html>
    <html lang="ar" dir="rtl">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title><?= htmlspecialchars($pageTitle) ?></title>
        <meta name="description" content="<?= htmlspecialchars($settings['site_description'] ?? '') ?>">
        <meta name="author" content="MiniMax Agent">
        
        <!-- الخطوط العربية -->
        <link rel="preconnect" href="https://fonts.googleapis.com">
        <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
        <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@300;400;600;700&family=IBM+Plex+Sans+Arabic:wght@300;400;500;600;700&display=swap" rel="stylesheet">
        
        <!-- الأيقونات -->
        <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
        
        <!-- ملف CSS الرئيسي -->
        <link rel="stylesheet" href="assets/css/style.css">
        
        <!-- إضافات إضافية للصفحات المحمية -->
        <?php if ($isAdmin): ?>
        <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/Chart.js/3.9.1/chart.min.css">
        <?php endif; ?>
        
        <!-- meta tags إضافية -->
        <meta name="csrf-token" content="<?= generateCSRFToken() ?>">
        <meta name="theme-color" content="<?= $settings['primary_color'] ?>">
        
        <style>
            :root {
                --primary-color: <?= $settings['primary_color'] ?>;
                --secondary-color: <?= $settings['secondary_color'] ?>;
                --font-family: 'Cairo', 'IBM Plex Sans Arabic', Arial, sans-serif;
            }
        </style>
    </head>
    <body class="<?= $themeClass ?> <?= $isAdmin ? 'admin-page' : 'public-page' ?>">
        
        <?php if ($isAdmin && $currentUser): ?>
        <!-- شريط الأدمن العلوي -->
        <header class="admin-header">
            <div class="admin-nav">
                <div class="admin-logo">
                    <?php if ($settings['logo_path']): ?>
                    <img src="<?= htmlspecialchars($settings['logo_path']) ?>" alt="شعار الموقع" class="logo-img">
                    <?php endif; ?>
                    <span class="admin-title">لوحة التحكم</span>
                </div>
                
                <div class="admin-actions">
                    <div class="admin-notifications">
                        <i class="fas fa-bell"></i>
                        <span class="notification-badge">3</span>
                    </div>
                    
                    <div class="admin-profile">
                        <i class="fas fa-user-circle"></i>
                        <span class="admin-name"><?= htmlspecialchars($currentUser['name']) ?></span>
                        <i class="fas fa-chevron-down"></i>
                    </div>
                    
                    <a href="logout.php" class="logout-btn" title="تسجيل الخروج">
                        <i class="fas fa-sign-out-alt"></i>
                    </a>
                </div>
            </div>
        </header>
        <?php endif; ?>
        
        <?php if (!$isAdmin): ?>
        <!-- شريط التنقل العام -->
        <nav class="public-nav">
            <div class="nav-container">
                <div class="nav-logo">
                    <?php if ($settings['logo_path']): ?>
                    <img src="<?= htmlspecialchars($settings['logo_path']) ?>" alt="شعار الموقع" class="logo-img">
                    <?php endif; ?>
                    <span class="site-title"><?= htmlspecialchars($settings['site_name']) ?></span>
                </div>
                
                <div class="nav-links">
                    <a href="index.php" class="nav-link">
                        <i class="fas fa-home"></i> الرئيسية
                    </a>
                    <a href="#courses" class="nav-link">
                        <i class="fas fa-graduation-cap"></i> الدورات
                    </a>
                    <a href="#about" class="nav-link">
                        <i class="fas fa-info-circle"></i> حول
                    </a>
                </div>
                
                <div class="nav-actions">
                    <button class="theme-toggle" id="themeToggle" title="تغيير المظهر">
                        <i class="fas fa-moon"></i>
                    </button>
                </div>
            </div>
        </nav>
        <?php endif; ?>
        
        <main class="main-content">
    <?php
}

/**
 * عرض HTML Footer
 */
function showFooter($isAdmin = false) {
    global $settings;
    ?>
        </main>
        
        <?php if (!$isAdmin): ?>
        <!-- Footer العام -->
        <footer class="public-footer">
            <div class="footer-container">
                <div class="footer-content">
                    <div class="footer-section">
                        <h3><?= htmlspecialchars($settings['site_name']) ?></h3>
                        <p><?= htmlspecialchars($settings['site_description'] ?? '') ?></p>
                    </div>
                    
                    <div class="footer-section">
                        <h4>روابط مفيدة</h4>
                        <ul>
                            <li><a href="index.php">الرئيسية</a></li>
                            <li><a href="#courses">الدورات</a></li>
                            <li><a href="#about">حول المنصة</a></li>
                        </ul>
                    </div>
                    
                    <div class="footer-section">
                        <h4>تواصل معنا</h4>
                        <div class="contact-info">
                            <?php if ($settings['contact_email']): ?>
                            <p><i class="fas fa-envelope"></i> <?= htmlspecialchars($settings['contact_email']) ?></p>
                            <?php endif; ?>
                            <?php if ($settings['contact_phone']): ?>
                            <p><i class="fas fa-phone"></i> <?= htmlspecialchars($settings['contact_phone']) ?></p>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
                
                <div class="footer-bottom">
                    <p>&copy; <?= date('Y') ?> <?= htmlspecialchars($settings['site_name']) ?>. جميع الحقوق محفوظة</p>
                    <p>تطوير: <strong>MiniMax Agent</strong></p>
                </div>
            </div>
        </footer>
        <?php endif; ?>
        
        <!-- Modal للتنبيهات -->
        <div id="alertModal" class="modal">
            <div class="modal-content">
                <div class="modal-header">
                    <h3 id="modalTitle">تنبيه</h3>
                    <span class="close">&times;</span>
                </div>
                <div class="modal-body">
                    <p id="modalMessage"></p>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-primary" id="modalOk">موافق</button>
                </div>
            </div>
        </div>
        
        <!-- JavaScript -->
        <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
        <?php if ($isAdmin): ?>
        <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
        <script src="assets/js/admin.js"></script>
        <?php else: ?>
        <script src="assets/js/main.js"></script>
        <?php endif; ?>
        
    </body>
    </html>
    <?php
}

/**
 * عرض رسالة تنبيه
 */
function showAlert($message, $type = 'info', $autoClose = true) {
    $_SESSION['alert'] = [
        'message' => $message,
        'type' => $type,
        'autoClose' => $autoClose
    ];
}

/**
 * عرض التنبيهات المحفوظة
 */
function renderAlerts() {
    if (isset($_SESSION['alert'])) {
        $alert = $_SESSION['alert'];
        unset($_SESSION['alert']);
        
        $alertClass = 'alert alert-' . $alert['type'];
        $iconClass = 'fas fa-';
        
        switch ($alert['type']) {
            case 'success':
                $iconClass .= 'check-circle';
                break;
            case 'error':
                $iconClass .= 'exclamation-circle';
                break;
            case 'warning':
                $iconClass .= 'exclamation-triangle';
                break;
            default:
                $iconClass .= 'info-circle';
        }
        ?>
        <div class="<?= $alertClass ?>" id="autoAlert">
            <i class="<?= $iconClass ?>"></i>
            <span><?= htmlspecialchars($alert['message']) ?></span>
            <button type="button" class="alert-close" onclick="this.parentElement.style.display='none'">
                <i class="fas fa-times"></i>
            </button>
        </div>
        <?php
    }
}
?>