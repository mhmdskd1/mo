<?php
/**
 * لوحة التحكم الرئيسية
 * صفحة dashboard شاملة مع الإحصائيات والمعلومات
 */

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';

// التحقق من تسجيل الدخول
requireAdmin();

// الحصول على إحصائيات الموقع
try {
    $database = new Database();
    $conn = $database->getConnection();
    
    // إحصائيات اليوم
    $todayRegistrations = $conn->query("
        SELECT COUNT(*) as count 
        FROM registrations 
        WHERE DATE(created_at) = CURDATE()
    ")->fetch()['count'];
    
    // إحصائيات الأسبوع
    $weekRegistrations = $conn->query("
        SELECT COUNT(*) as count 
        FROM registrations 
        WHERE created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)
    ")->fetch()['count'];
    
    // إحصائيات الشهر
    $monthRegistrations = $conn->query("
        SELECT COUNT(*) as count 
        FROM registrations 
        WHERE MONTH(created_at) = MONTH(NOW()) 
        AND YEAR(created_at) = YEAR(NOW())
    ")->fetch()['count'];
    
    // إجمالي التسجيلات
    $totalRegistrations = $conn->query("SELECT COUNT(*) as count FROM registrations")->fetch()['count'];
    
    // إجمالي الدورات النشطة
    $activeCourses = $conn->query("SELECT COUNT(*) as count FROM courses WHERE is_active = 1")->fetch()['count'];
    
    // إجمالي الدورات المخفية
    $inactiveCourses = $conn->query("SELECT COUNT(*) as count FROM courses WHERE is_active = 0")->fetch()['count'];
    
    // آخر التسجيلات
    $latestRegistrations = $conn->query("
        SELECT r.*, c.title as course_title 
        FROM registrations r 
        JOIN courses c ON r.course_id = c.id 
        ORDER BY r.created_at DESC 
        LIMIT 10
    ")->fetchAll();
    
    // إحصائيات كل دورة
    $courseStats = $conn->query("
        SELECT 
            c.id,
            c.title,
            c.is_free,
            c.price,
            c.is_active,
            COUNT(r.id) as registration_count,
            SUM(CASE WHEN r.status = 'submitted' THEN 1 ELSE 0 END) as pending_count,
            SUM(CASE WHEN r.status = 'confirmed' THEN 1 ELSE 0 END) as confirmed_count
        FROM courses c
        LEFT JOIN registrations r ON c.id = r.course_id
        GROUP BY c.id, c.title, c.is_free, c.price, c.is_active
        ORDER BY registration_count DESC
    ")->fetchAll();
    
    // إحصائيات حالة التسجيل
    $statusStats = $conn->query("
        SELECT 
            status,
            COUNT(*) as count,
            ROUND(COUNT(*) * 100.0 / (SELECT COUNT(*) FROM registrations), 2) as percentage
        FROM registrations 
        GROUP BY status
    ")->fetchAll();
    
    // بيانات الرسوم البيانية (آخر 7 أيام)
    $chartData = $conn->query("
        SELECT 
            DATE(created_at) as date,
            COUNT(*) as count
        FROM registrations 
        WHERE created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)
        GROUP BY DATE(created_at)
        ORDER BY date ASC
    ")->fetchAll();
    
} catch (Exception $e) {
    // في حالة خطأ، تعيين قيم افتراضية
    $todayRegistrations = 0;
    $weekRegistrations = 0;
    $monthRegistrations = 0;
    $totalRegistrations = 0;
    $activeCourses = 0;
    $inactiveCourses = 0;
    $latestRegistrations = [];
    $courseStats = [];
    $statusStats = [];
    $chartData = [];
    
    logActivity('dashboard_error', "Error loading stats: " . $e->getMessage());
}

// الحصول على معلومات الأدمن الحالي
$currentAdmin = getCurrentAdmin();

// تسجيل عرض لوحة التحكم
logActivity('dashboard_view', "Admin: {$currentAdmin['name']}");
?>

<style>
/* تصاميم خاصة بلوحة التحكم */
.dashboard-header {
    background: linear-gradient(135deg, var(--primary-color), var(--secondary-color));
    color: white;
    padding: 2rem 0;
    margin-bottom: 2rem;
}

.dashboard-title {
    font-size: 2rem;
    font-weight: 700;
    margin-bottom: 0.5rem;
}

.dashboard-subtitle {
    opacity: 0.9;
    font-size: 1.1rem;
}

.stats-section {
    margin-bottom: 3rem;
}

.chart-section {
    background: var(--bg-primary);
    border-radius: var(--border-radius);
    box-shadow: var(--shadow);
    padding: 2rem;
    margin-bottom: 2rem;
}

.chart-container {
    position: relative;
    height: 300px;
    margin: 1rem 0;
}

.latest-registrations {
    background: var(--bg-primary);
    border-radius: var(--border-radius);
    box-shadow: var(--shadow);
    padding: 2rem;
}

.registrations-table {
    font-size: 0.9rem;
}

.registrations-table th {
    background: var(--bg-tertiary);
    font-weight: 600;
    padding: 1rem 0.75rem;
}

.registrations-table td {
    padding: 0.75rem;
    vertical-align: middle;
}

.status-badge {
    font-size: 0.75rem;
    padding: 0.25rem 0.5rem;
    border-radius: 12px;
    text-transform: uppercase;
    font-weight: 500;
}

.status-submitted {
    background: #fef3c7;
    color: #92400e;
}

.status-confirmed {
    background: #dcfce7;
    color: #166534;
}

.status-archived {
    background: #f3f4f6;
    color: #374151;
}

.quick-actions {
    background: var(--bg-primary);
    border-radius: var(--border-radius);
    box-shadow: var(--shadow);
    padding: 2rem;
    margin-bottom: 2rem;
}

.action-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
    gap: 1rem;
}

.action-card {
    padding: 1.5rem;
    border: 1px solid var(--border-color);
    border-radius: var(--border-radius);
    text-align: center;
    cursor: pointer;
    transition: var(--transition);
    text-decoration: none;
    color: var(--text-primary);
    display: block;
}

.action-card:hover {
    background: var(--bg-secondary);
    border-color: var(--primary-color);
    transform: translateY(-2px);
    text-decoration: none;
    color: var(--text-primary);
}

.action-icon {
    font-size: 2rem;
    color: var(--primary-color);
    margin-bottom: 1rem;
}

.action-title {
    font-weight: 600;
    margin-bottom: 0.5rem;
    color: var(--text-primary);
}

.action-description {
    font-size: 0.9rem;
    color: var(--text-secondary);
    margin: 0;
}

.course-overview {
    background: var(--bg-primary);
    border-radius: var(--border-radius);
    box-shadow: var(--shadow);
    padding: 2rem;
    margin-bottom: 2rem;
}

.course-card {
    border: 1px solid var(--border-color);
    border-radius: var(--border-radius);
    padding: 1.5rem;
    margin-bottom: 1rem;
    transition: var(--transition);
}

.course-card:hover {
    box-shadow: var(--shadow-lg);
    transform: translateY(-1px);
}

.course-header {
    display: flex;
    justify-content: space-between;
    align-items: start;
    margin-bottom: 1rem;
}

.course-title {
    font-weight: 600;
    color: var(--text-primary);
    margin: 0;
}

.course-badge {
    font-size: 0.75rem;
    padding: 0.25rem 0.5rem;
    border-radius: 12px;
    text-transform: uppercase;
}

.course-stats {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(100px, 1fr));
    gap: 1rem;
    font-size: 0.9rem;
}

.course-stat {
    text-align: center;
}

.course-stat-value {
    font-size: 1.25rem;
    font-weight: 700;
    color: var(--primary-color);
}

.course-stat-label {
    color: var(--text-muted);
    font-size: 0.8rem;
}

.welcome-section {
    background: var(--bg-primary);
    border-radius: var(--border-radius);
    box-shadow: var(--shadow);
    padding: 2rem;
    margin-bottom: 2rem;
    border-right: 4px solid var(--primary-color);
}

.welcome-content {
    display: flex;
    align-items: center;
    gap: 1.5rem;
}

.welcome-avatar {
    width: 60px;
    height: 60px;
    background: linear-gradient(135deg, var(--primary-color), var(--secondary-color));
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    color: white;
    font-size: 1.5rem;
}

.welcome-text h3 {
    margin: 0 0 0.5rem 0;
    color: var(--text-primary);
}

.welcome-text p {
    margin: 0;
    color: var(--text-secondary);
}

@media (max-width: 768px) {
    .dashboard-title {
        font-size: 1.5rem;
    }
    
    .action-grid {
        grid-template-columns: 1fr;
    }
    
    .welcome-content {
        flex-direction: column;
        text-align: center;
    }
    
    .course-header {
        flex-direction: column;
        gap: 0.5rem;
    }
}
</style>

<?php showHeader('لوحة التحكم', true); ?>

<!-- رأس لوحة التحكم -->
<section class="dashboard-header">
    <div class="container">
        <div class="row">
            <div class="col-12">
                <h1 class="dashboard-title">لوحة التحكم</h1>
                <p class="dashboard-subtitle">مرحباً <?= htmlspecialchars($currentAdmin['name']) ?>، إليك نظرة شاملة على الموقع</p>
            </div>
        </div>
    </div>
</section>

<div class="container">
    
    <!-- رسالة الترحيب -->
    <div class="welcome-section fade-in">
        <div class="welcome-content">
            <div class="welcome-avatar">
                <i class="fas fa-user"></i>
            </div>
            <div class="welcome-text">
                <h3>مرحباً <?= htmlspecialchars($currentAdmin['name']) ?></h3>
                <p>آخر دخول: <?= $currentAdmin['last_login_at'] ? date('Y-m-d H:i', strtotime($currentAdmin['last_login_at'])) : 'أول مرة' ?></p>
            </div>
        </div>
    </div>
    
    <!-- الإحصائيات العامة -->
    <section class="stats-section">
        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-icon" style="color: var(--success-color);">
                    <i class="fas fa-calendar-day"></i>
                </div>
                <div class="stat-value"><?= $todayRegistrations ?></div>
                <div class="stat-label">تسجيلات اليوم</div>
            </div>
            
            <div class="stat-card">
                <div class="stat-icon" style="color: var(--warning-color);">
                    <i class="fas fa-calendar-week"></i>
                </div>
                <div class="stat-value"><?= $weekRegistrations ?></div>
                <div class="stat-label">تسجيلات الأسبوع</div>
            </div>
            
            <div class="stat-card">
                <div class="stat-icon" style="color: var(--primary-color);">
                    <i class="fas fa-calendar-alt"></i>
                </div>
                <div class="stat-value"><?= $monthRegistrations ?></div>
                <div class="stat-label">تسجيلات الشهر</div>
            </div>
            
            <div class="stat-card">
                <div class="stat-icon" style="color: var(--secondary-color);">
                    <i class="fas fa-users"></i>
                </div>
                <div class="stat-value"><?= $totalRegistrations ?></div>
                <div class="stat-label">إجمالي التسجيلات</div>
            </div>
            
            <div class="stat-card">
                <div class="stat-icon" style="color: var(--success-color);">
                    <i class="fas fa-graduation-cap"></i>
                </div>
                <div class="stat-value"><?= $activeCourses ?></div>
                <div class="stat-label">دورات نشطة</div>
            </div>
            
            <div class="stat-card">
                <div class="stat-icon" style="color: var(--error-color);">
                    <i class="fas fa-eye-slash"></i>
                </div>
                <div class="stat-value"><?= $inactiveCourses ?></div>
                <div class="stat-label">دورات مخفية</div>
            </div>
        </div>
    </section>
    
    <!-- الإجراءات السريعة -->
    <section class="quick-actions">
        <h3 style="margin-bottom: 1.5rem; color: var(--text-primary);">إجراءات سريعة</h3>
        <div class="action-grid">
            <a href="courses.php?action=add" class="action-card">
                <div class="action-icon">
                    <i class="fas fa-plus-circle"></i>
                </div>
                <div class="action-title">إضافة دورة جديدة</div>
                <p class="action-description">إنشاء دورة تعليمية جديدة</p>
            </a>
            
            <a href="registrations.php" class="action-card">
                <div class="action-icon">
                    <i class="fas fa-users"></i>
                </div>
                <div class="action-title">إدارة التسجيلات</div>
                <p class="action-description">عرض وتأكيد التسجيلات</p>
            </a>
            
            <a href="settings.php" class="action-card">
                <div class="action-icon">
                    <i class="fas fa-cogs"></i>
                </div>
                <div class="action-title">الإعدادات</div>
                <p class="action-description">تخصيص إعدادات الموقع</p>
            </a>
            
            <a href="reports.php" class="action-card">
                <div class="action-icon">
                    <i class="fas fa-chart-bar"></i>
                </div>
                <div class="action-title">التقارير</div>
                <p class="action-description">تقارير مفصلة وإحصائيات</p>
            </a>
        </div>
    </section>
    
    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 2rem; margin-bottom: 2rem;">
        
        <!-- الرسم البياني -->
        <div class="chart-section">
            <h3 style="margin-bottom: 1rem; color: var(--text-primary);">تسجيلات آخر 7 أيام</h3>
            <div class="chart-container">
                <canvas id="registrationsChart"></canvas>
            </div>
        </div>
        
        <!-- إحصائيات الحالة -->
        <div class="chart-section">
            <h3 style="margin-bottom: 1rem; color: var(--text-primary);">توزيع حالات التسجيل</h3>
            <div class="chart-container">
                <canvas id="statusChart"></canvas>
            </div>
        </div>
        
    </div>
    
    <!-- عرض الدورات -->
    <section class="course-overview">
        <h3 style="margin-bottom: 1.5rem; color: var(--text-primary);">نظرة عامة على الدورات</h3>
        <?php if (!empty($courseStats)): ?>
            <?php foreach ($courseStats as $course): ?>
            <div class="course-card">
                <div class="course-header">
                    <h4 class="course-title"><?= htmlspecialchars($course['title']) ?></h4>
                    <div>
                        <span class="badge badge-<?= $course['is_active'] ? 'success' : 'secondary' ?>">
                            <?= $course['is_active'] ? 'نشط' : 'مخفي' ?>
                        </span>
                        <span class="badge badge-<?= $course['is_free'] ? 'success' : 'primary' ?>">
                            <?= $course['is_free'] ? 'مجاني' : number_format($course['price'], 2) . ' ريال' ?>
                        </span>
                    </div>
                </div>
                
                <div class="course-stats">
                    <div class="course-stat">
                        <div class="course-stat-value"><?= $course['registration_count'] ?></div>
                        <div class="course-stat-label">إجمالي</div>
                    </div>
                    <div class="course-stat">
                        <div class="course-stat-value" style="color: var(--warning-color);"><?= $course['pending_count'] ?></div>
                        <div class="course-stat-label">في الانتظار</div>
                    </div>
                    <div class="course-stat">
                        <div class="course-stat-value" style="color: var(--success-color);"><?= $course['confirmed_count'] ?></div>
                        <div class="course-stat-label">مؤكد</div>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
        <?php else: ?>
        <p style="text-align: center; color: var(--text-muted); padding: 2rem;">لا توجد دورات حالياً</p>
        <?php endif; ?>
    </section>
    
    <!-- آخر التسجيلات -->
    <section class="latest-registrations">
        <h3 style="margin-bottom: 1.5rem; color: var(--text-primary);">آخر التسجيلات</h3>
        <?php if (!empty($latestRegistrations)): ?>
        <div class="table-responsive">
            <table class="table registrations-table">
                <thead>
                    <tr>
                        <th>الرقم</th>
                        <th>الاسم</th>
                        <th>البريد</th>
                        <th>الدورة</th>
                        <th>الحالة</th>
                        <th>التاريخ</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($latestRegistrations as $reg): ?>
                    <tr>
                        <td>
                            <code><?= htmlspecialchars($reg['registration_number']) ?></code>
                        </td>
                        <td><?= htmlspecialchars($reg['full_name']) ?></td>
                        <td><?= htmlspecialchars($reg['email']) ?></td>
                        <td><?= htmlspecialchars($reg['course_title']) ?></td>
                        <td>
                            <span class="status-badge status-<?= $reg['status'] ?>">
                                <?php 
                                switch($reg['status']) {
                                    case 'submitted': echo 'في الانتظار'; break;
                                    case 'confirmed': echo 'مؤكد'; break;
                                    case 'archived': echo 'مؤرشف'; break;
                                    default: echo $reg['status'];
                                }
                                ?>
                            </span>
                        </td>
                        <td>
                            <small><?= date('Y-m-d H:i', strtotime($reg['created_at'])) ?></small>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        
        <div style="text-align: center; margin-top: 1rem;">
            <a href="registrations.php" class="btn btn-primary">
                <i class="fas fa-list"></i>
                عرض جميع التسجيلات
            </a>
        </div>
        <?php else: ?>
        <p style="text-align: center; color: var(--text-muted); padding: 2rem;">لا توجد تسجيلات حالياً</p>
        <?php endif; ?>
    </section>
    
</div>

<!-- مكتبة Chart.js -->
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

<script>
$(document).ready(function() {
    // بيانات الرسم البياني للتسجيلات
    const registrationData = <?= json_encode($chartData) ?>;
    const labels = registrationData.map(item => new Date(item.date).toLocaleDateString('ar-SA'));
    const data = registrationData.map(item => item.count);
    
    // رسم بياني للتسجيلات
    const ctx1 = document.getElementById('registrationsChart').getContext('2d');
    new Chart(ctx1, {
        type: 'line',
        data: {
            labels: labels,
            datasets: [{
                label: 'عدد التسجيلات',
                data: data,
                borderColor: getComputedStyle(document.documentElement).getPropertyValue('--primary-color').trim(),
                backgroundColor: getComputedStyle(document.documentElement).getPropertyValue('--primary-color').trim() + '20',
                fill: true,
                tension: 0.4
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: {
                    display: false
                }
            },
            scales: {
                y: {
                    beginAtZero: true,
                    ticks: {
                        stepSize: 1
                    }
                }
            }
        }
    });
    
    // رسم دائري لحالات التسجيل
    const statusData = <?= json_encode($statusStats) ?>;
    const statusLabels = statusData.map(item => {
        switch(item.status) {
            case 'submitted': return 'في الانتظار';
            case 'confirmed': return 'مؤكد';
            case 'archived': return 'مؤرشف';
            default: return item.status;
        }
    });
    const statusCounts = statusData.map(item => item.count);
    
    const ctx2 = document.getElementById('statusChart').getContext('2d');
    new Chart(ctx2, {
        type: 'doughnut',
        data: {
            labels: statusLabels,
            datasets: [{
                data: statusCounts,
                backgroundColor: [
                    '#f59e0b', // في الانتظار
                    '#10b981', // مؤكد
                    '#6b7280'  // مؤرشف
                ],
                borderWidth: 2,
                borderColor: '#ffffff'
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: {
                    position: 'bottom'
                }
            }
        }
    });
    
    // تحديث الإحصائيات كل دقيقة
    setInterval(function() {
        location.reload();
    }, 60000); // كل دقيقة
    
    // إضافة تأثيرات تفاعلية
    $('.stat-card').hover(
        function() {
            $(this).addClass('hover-lift');
        },
        function() {
            $(this).removeClass('hover-lift');
        }
    );
    
    console.log('📊 تم تحميل لوحة التحكم بنجاح');
});
</script>

<?php showFooter(true); ?>