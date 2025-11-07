<?php
/**
 * صفحة إدارة الدورات
 * تتيح إضافة وتعديل وحذف الدورات
 */

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';

// التحقق من تسجيل الدخول
requireAdmin();

$message = '';
$messageType = '';

// معالجة طلبات AJAX
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    header('Content-Type: application/json; charset=utf-8');
    
    try {
        $database = new Database();
        $conn = $database->getConnection();
        
        switch ($_POST['action']) {
            case 'toggle_status':
                $courseId = (int)$_POST['course_id'];
                $newStatus = (int)$_POST['is_active'];
                
                $stmt = $conn->prepare("UPDATE courses SET is_active = ? WHERE id = ?");
                $result = $stmt->execute([$newStatus, $courseId]);
                
                if ($result) {
                    logActivity('course_status_changed', "Course ID: {$courseId}, New Status: {$newStatus}");
                    jsonResponse(['success' => true, 'message' => 'تم تغيير حالة الدورة بنجاح']);
                } else {
                    jsonResponse(['success' => false, 'message' => 'فشل في تغيير حالة الدورة']);
                }
                break;
                
            case 'delete_course':
                $courseId = (int)$_POST['course_id'];
                
                // التحقق من وجود تسجيلات للدورة
                $stmt = $conn->prepare("SELECT COUNT(*) as count FROM registrations WHERE course_id = ?");
                $stmt->execute([$courseId]);
                $registrationCount = $stmt->fetch()['count'];
                
                if ($registrationCount > 0) {
                    jsonResponse(['success' => false, 'message' => 'لا يمكن حذف الدورة لوجود تسجيلات مرتبطة بها']);
                }
                
                // حذف الدورة
                $stmt = $conn->prepare("DELETE FROM courses WHERE id = ?");
                $result = $stmt->execute([$courseId]);
                
                if ($result) {
                    logActivity('course_deleted', "Course ID: {$courseId}");
                    jsonResponse(['success' => true, 'message' => 'تم حذف الدورة بنجاح']);
                } else {
                    jsonResponse(['success' => false, 'message' => 'فشل في حذف الدورة']);
                }
                break;
                
            case 'save_course':
                $courseId = (int)($_POST['course_id'] ?? 0);
                $title = sanitizeInput($_POST['title']);
                $isFree = (int)$_POST['is_free'];
                $price = $isFree ? 0 : (float)($_POST['price'] ?? 0);
                $shortDesc = sanitizeInput($_POST['short_desc']);
                $longDesc = sanitizeInput($_POST['long_desc']);
                $startDate = !empty($_POST['start_date']) ? $_POST['start_date'] : null;
                $durationText = sanitizeInput($_POST['duration_text']);
                $location = sanitizeInput($_POST['location']);
                $isActive = (int)$_POST['is_active'];
                $whatsappLink = sanitizeInput($_POST['whatsapp_link']);
                $whyPoints = sanitizeInput($_POST['why_points']);
                
                if (empty($title)) {
                    jsonResponse(['success' => false, 'message' => 'اسم الدورة مطلوب']);
                }
                
                // التحقق من السعر
                if (!$isFree && $price <= 0) {
                    jsonResponse(['success' => false, 'message' => 'السعر يجب أن يكون أكبر من صفر']);
                }
                
                // رفع الصور
                $imagePath = null;
                $qrPath = null;
                
                if (isset($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
                    $uploadResult = uploadFile($_FILES['image'], 'courses');
                    if ($uploadResult['success']) {
                        $imagePath = $uploadResult['path'];
                    } else {
                        jsonResponse(['success' => false, 'message' => $uploadResult['message']]);
                    }
                }
                
                if (isset($_FILES['qr_code']) && $_FILES['qr_code']['error'] === UPLOAD_ERR_OK) {
                    $uploadResult = uploadFile($_FILES['qr_code'], 'qr');
                    if ($uploadResult['success']) {
                        $qrPath = $uploadResult['path'];
                    } else {
                        jsonResponse(['success' => false, 'message' => $uploadResult['message']]);
                    }
                }
                
                if ($courseId > 0) {
                    // تحديث الدورة
                    $sql = "UPDATE courses SET 
                            title = ?, is_free = ?, price = ?, short_desc = ?, long_desc = ?,
                            start_date = ?, duration_text = ?, location = ?, is_active = ?,
                            whatsapp_link = ?, why_points = ?";
                    $params = [$title, $isFree, $price, $shortDesc, $longDesc, $startDate, $durationText, $location, $isActive, $whatsappLink, $whyPoints];
                    
                    if ($imagePath) {
                        $sql .= ", image_path = ?";
                        $params[] = $imagePath;
                    }
                    
                    if ($qrPath) {
                        $sql .= ", qr_path = ?";
                        $params[] = $qrPath;
                    }
                    
                    $sql .= ", updated_at = NOW() WHERE id = ?";
                    $params[] = $courseId;
                    
                    $stmt = $conn->prepare($sql);
                    $result = $stmt->execute($params);
                    
                    if ($result) {
                        logActivity('course_updated', "Course ID: {$courseId}, Title: {$title}");
                        jsonResponse(['success' => true, 'message' => 'تم تحديث الدورة بنجاح']);
                    } else {
                        jsonResponse(['success' => false, 'message' => 'فشل في تحديث الدورة']);
                    }
                } else {
                    // إضافة دورة جديدة
                    $sql = "INSERT INTO courses (
                            title, is_free, price, short_desc, long_desc, start_date, 
                            duration_text, location, is_active, whatsapp_link, why_points";
                    $params = [$title, $isFree, $price, $shortDesc, $longDesc, $startDate, $durationText, $location, $isActive, $whatsappLink, $whyPoints];
                    
                    if ($imagePath) {
                        $sql .= ", image_path";
                        $params[] = $imagePath;
                    }
                    
                    if ($qrPath) {
                        $sql .= ", qr_path";
                        $params[] = $qrPath;
                    }
                    
                    $sql .= ", created_at, updated_at) VALUES (" . str_repeat('?,', count($params) + 1) . "NOW(), NOW())";
                    $params[] = null; // للمتغيرات المفقودة
                    
                    $stmt = $conn->prepare($sql);
                    $result = $stmt->execute($params);
                    
                    if ($result) {
                        $newCourseId = $conn->lastInsertId();
                        logActivity('course_created', "Course ID: {$newCourseId}, Title: {$title}");
                        jsonResponse(['success' => true, 'message' => 'تم إضافة الدورة بنجاح', 'course_id' => $newCourseId]);
                    } else {
                        jsonResponse(['success' => false, 'message' => 'فشل في إضافة الدورة']);
                    }
                }
                break;
        }
    } catch (Exception $e) {
        logActivity('course_management_error', "Error: " . $e->getMessage());
        jsonResponse(['success' => false, 'message' => 'حدث خطأ في النظام'], 500);
    }
}

// الحصول على جميع الدورات
try {
    $database = new Database();
    $conn = $database->getConnection();
    
    $stmt = $conn->query("
        SELECT 
            c.*,
            COUNT(r.id) as registration_count,
            SUM(CASE WHEN r.status = 'submitted' THEN 1 ELSE 0 END) as pending_count,
            SUM(CASE WHEN r.status = 'confirmed' THEN 1 ELSE 0 END) as confirmed_count
        FROM courses c
        LEFT JOIN registrations r ON c.id = r.course_id
        GROUP BY c.id
        ORDER BY c.created_at DESC
    ");
    $courses = $stmt->fetchAll();
    
} catch (Exception $e) {
    $courses = [];
    logActivity('dashboard_error', "Error loading courses: " . $e->getMessage());
}

$action = $_GET['action'] ?? 'list';
$courseId = (int)($_GET['id'] ?? 0);

// الحصول على بيانات الدورة للتعديل
$courseData = null;
if ($action === 'edit' && $courseId > 0) {
    try {
        $stmt = $conn->prepare("SELECT * FROM courses WHERE id = ?");
        $stmt->execute([$courseId]);
        $courseData = $stmt->fetch();
        
        if (!$courseData) {
            showAlert('الدورة غير موجودة', 'error');
            $action = 'list';
        }
    } catch (Exception $e) {
        showAlert('خطأ في جلب بيانات الدورة', 'error');
        $action = 'list';
    }
}

logActivity('courses_view', "Action: {$action}");
?>

<style>
/* تصاميم خاصة بصفحة إدارة الدورات */
.courses-header {
    background: var(--bg-primary);
    border-radius: var(--border-radius);
    box-shadow: var(--shadow);
    padding: 2rem;
    margin-bottom: 2rem;
    display: flex;
    justify-content: space-between;
    align-items: center;
}

.courses-title {
    margin: 0;
    color: var(--text-primary);
}

.courses-actions {
    display: flex;
    gap: 1rem;
    align-items: center;
}

.filter-section {
    background: var(--bg-primary);
    border-radius: var(--border-radius);
    box-shadow: var(--shadow);
    padding: 1.5rem;
    margin-bottom: 2rem;
}

.filter-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
    gap: 1rem;
    align-items: end;
}

.courses-table {
    background: var(--bg-primary);
    border-radius: var(--border-radius);
    box-shadow: var(--shadow);
    overflow: hidden;
}

.courses-table th {
    background: var(--bg-tertiary);
    font-weight: 600;
    padding: 1rem 0.75rem;
    text-align: right;
}

.courses-table td {
    padding: 1rem 0.75rem;
    vertical-align: middle;
}

.course-row {
    transition: var(--transition);
}

.course-row:hover {
    background: var(--bg-secondary);
}

.course-title-cell {
    display: flex;
    align-items: center;
    gap: 1rem;
}

.course-image {
    width: 50px;
    height: 50px;
    border-radius: 8px;
    object-fit: cover;
    background: var(--bg-tertiary);
}

.course-info {
    flex: 1;
}

.course-name {
    font-weight: 600;
    color: var(--text-primary);
    margin-bottom: 0.25rem;
}

.course-meta {
    font-size: 0.85rem;
    color: var(--text-muted);
}

.course-stats {
    display: flex;
    gap: 0.5rem;
}

.stat-badge {
    font-size: 0.75rem;
    padding: 0.25rem 0.5rem;
    border-radius: 12px;
    font-weight: 500;
}

.stat-primary {
    background: #dbeafe;
    color: #1e40af;
}

.stat-success {
    background: #dcfce7;
    color: #166534;
}

.stat-warning {
    background: #fef3c7;
    color: #92400e;
}

.course-actions {
    display: flex;
    gap: 0.5rem;
    align-items: center;
}

.btn-icon {
    width: 36px;
    height: 36px;
    border: none;
    border-radius: 6px;
    cursor: pointer;
    display: flex;
    align-items: center;
    justify-content: center;
    transition: var(--transition);
    text-decoration: none;
    font-size: 0.9rem;
}

.btn-edit {
    background: #dbeafe;
    color: #1e40af;
}

.btn-edit:hover {
    background: #bfdbfe;
    color: #1e40af;
    transform: translateY(-1px);
}

.btn-toggle {
    background: #fef3c7;
    color: #92400e;
}

.btn-toggle:hover {
    background: #fed7aa;
    color: #92400e;
}

.btn-delete {
    background: #fef2f2;
    color: #dc2626;
}

.btn-delete:hover {
    background: #fecaca;
    color: #dc2626;
    transform: translateY(-1px);
}

/* نماذج إضافة/تعديل الدورة */
.course-form {
    background: var(--bg-primary);
    border-radius: var(--border-radius);
    box-shadow: var(--shadow);
    padding: 2rem;
}

.form-row {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 1.5rem;
    margin-bottom: 1.5rem;
}

.form-row.single {
    grid-template-columns: 1fr;
}

.form-group {
    position: relative;
}

.form-label {
    display: block;
    margin-bottom: 0.5rem;
    font-weight: 500;
    color: var(--text-primary);
}

.form-control {
    width: 100%;
    padding: 0.75rem;
    border: 1px solid var(--border-color);
    border-radius: var(--border-radius);
    background-color: var(--bg-primary);
    color: var(--text-primary);
    font-size: 0.9rem;
    transition: var(--transition);
}

.form-control:focus {
    outline: none;
    border-color: var(--primary-color);
    box-shadow: 0 0 0 3px rgba(59, 130, 246, 0.1);
}

.file-upload {
    border: 2px dashed var(--border-color);
    border-radius: var(--border-radius);
    padding: 2rem;
    text-align: center;
    cursor: pointer;
    transition: var(--transition);
    background: var(--bg-secondary);
}

.file-upload:hover {
    border-color: var(--primary-color);
    background: var(--bg-tertiary);
}

.file-upload.dragover {
    border-color: var(--primary-color);
    background: rgba(59, 130, 246, 0.1);
}

.file-upload-icon {
    font-size: 2rem;
    color: var(--primary-color);
    margin-bottom: 1rem;
}

.file-upload-text {
    color: var(--text-secondary);
    margin-bottom: 0.5rem;
}

.file-upload-hint {
    font-size: 0.8rem;
    color: var(--text-muted);
}

.preview-image {
    max-width: 200px;
    max-height: 150px;
    border-radius: var(--border-radius);
    box-shadow: var(--shadow);
    margin-top: 1rem;
}

@media (max-width: 768px) {
    .courses-header {
        flex-direction: column;
        gap: 1rem;
        text-align: center;
    }
    
    .form-row {
        grid-template-columns: 1fr;
    }
    
    .filter-grid {
        grid-template-columns: 1fr;
    }
    
    .course-title-cell {
        flex-direction: column;
        align-items: flex-start;
        gap: 0.5rem;
    }
    
    .course-stats {
        flex-wrap: wrap;
    }
    
    .course-actions {
        flex-direction: column;
        gap: 0.25rem;
    }
    
    .btn-icon {
        width: 100%;
        justify-content: center;
    }
}
</style>

<?php showHeader('إدارة الدورات', true); ?>

<div class="container">
    
    <!-- رأس الصفحة -->
    <div class="courses-header">
        <h1 class="courses-title">إدارة الدورات</h1>
        <div class="courses-actions">
            <?php if ($action === 'list'): ?>
            <a href="?action=add" class="btn btn-primary">
                <i class="fas fa-plus"></i>
                إضافة دورة جديدة
            </a>
            <?php else: ?>
            <a href="courses.php" class="btn btn-secondary">
                <i class="fas fa-arrow-right"></i>
                العودة للدورات
            </a>
            <?php endif; ?>
        </div>
    </div>
    
    <?php if ($action === 'list'): ?>
    
    <!-- قسم الفلترة -->
    <div class="filter-section">
        <div class="filter-grid">
            <div class="form-group">
                <label class="form-label">البحث</label>
                <input type="text" id="searchInput" class="form-control" placeholder="ابحث في أسماء الدورات...">
            </div>
            
            <div class="form-group">
                <label class="form-label">الحالة</label>
                <select id="statusFilter" class="form-control">
                    <option value="">جميع الحالات</option>
                    <option value="1">نشط</option>
                    <option value="0">مخفي</option>
                </select>
            </div>
            
            <div class="form-group">
                <label class="form-label">النوع</label>
                <select id="typeFilter" class="form-control">
                    <option value="">جميع الأنواع</option>
                    <option value="1">مجاني</option>
                    <option value="0">مدفوع</option>
                </select>
            </div>
        </div>
    </div>
    
    <!-- جدول الدورات -->
    <div class="courses-table">
        <div class="table-responsive">
            <table class="table" id="coursesTable">
                <thead>
                    <tr>
                        <th style="width: 15%;">الدورة</th>
                        <th style="width: 10%;">النوع</th>
                        <th style="width: 12%;">الحالة</th>
                        <th style="width: 20%;">الإحصائيات</th>
                        <th style="width: 12%;">التاريخ</th>
                        <th style="width: 15%;">الإجراءات</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($courses as $course): ?>
                    <tr class="course-row" data-course-id="<?= $course['id'] ?>">
                        <td>
                            <div class="course-title-cell">
                                <?php if ($course['image_path']): ?>
                                <img src="<?= htmlspecialchars($course['image_path']) ?>" 
                                     alt="<?= htmlspecialchars($course['title']) ?>" 
                                     class="course-image">
                                <?php else: ?>
                                <div class="course-image" style="background: var(--bg-tertiary);"></div>
                                <?php endif; ?>
                                
                                <div class="course-info">
                                    <div class="course-name"><?= htmlspecialchars($course['title']) ?></div>
                                    <div class="course-meta">
                                        <?php if ($course['start_date']): ?>
                                        البداية: <?= date('Y-m-d', strtotime($course['start_date'])) ?>
                                        <?php endif; ?>
                                        <?php if ($course['duration_text']): ?>
                                        • المدة: <?= htmlspecialchars($course['duration_text']) ?>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>
                        </td>
                        
                        <td>
                            <span class="badge badge-<?= $course['is_free'] ? 'success' : 'primary' ?>">
                                <?= $course['is_free'] ? 'مجاني' : number_format($course['price'], 2) . ' ريال' ?>
                            </span>
                        </td>
                        
                        <td>
                            <span class="badge badge-<?= $course['is_active'] ? 'success' : 'secondary' ?>">
                                <?= $course['is_active'] ? 'نشط' : 'مخفي' ?>
                            </span>
                        </td>
                        
                        <td>
                            <div class="course-stats">
                                <span class="stat-badge stat-primary">
                                    <i class="fas fa-users"></i> <?= $course['registration_count'] ?>
                                </span>
                                <span class="stat-badge stat-warning">
                                    <i class="fas fa-clock"></i> <?= $course['pending_count'] ?>
                                </span>
                                <span class="stat-badge stat-success">
                                    <i class="fas fa-check"></i> <?= $course['confirmed_count'] ?>
                                </span>
                            </div>
                        </td>
                        
                        <td>
                            <small>
                                إضافة: <?= date('Y-m-d', strtotime($course['created_at'])) ?><br>
                                تحديث: <?= date('Y-m-d', strtotime($course['updated_at'])) ?>
                            </small>
                        </td>
                        
                        <td>
                            <div class="course-actions">
                                <a href="?action=edit&id=<?= $course['id'] ?>" 
                                   class="btn-icon btn-edit" 
                                   title="تعديل">
                                    <i class="fas fa-edit"></i>
                                </a>
                                
                                <button class="btn-icon btn-toggle" 
                                        onclick="toggleCourseStatus(<?= $course['id'] ?>, <?= $course['is_active'] ? 0 : 1 ?>)"
                                        title="<?= $course['is_active'] ? 'إخفاء' : 'إظهار' ?>">
                                    <i class="fas fa-<?= $course['is_active'] ? 'eye-slash' : 'eye' ?>"></i>
                                </button>
                                
                                <?php if ($course['registration_count'] == 0): ?>
                                <button class="btn-icon btn-delete" 
                                        onclick="deleteCourse(<?= $course['id'] ?>, '<?= htmlspecialchars($course['title']) ?>')"
                                        title="حذف">
                                    <i class="fas fa-trash"></i>
                                </button>
                                <?php endif; ?>
                            </div>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
    
    <?php elseif ($action === 'add' || $action === 'edit'): ?>
    
    <!-- نموذج إضافة/تعديل الدورة -->
    <div class="course-form">
        <h2 style="margin-bottom: 2rem; color: var(--text-primary);">
            <?= $action === 'add' ? 'إضافة دورة جديدة' : 'تعديل الدورة' ?>
        </h2>
        
        <form id="courseForm" enctype="multipart/form-data">
            <input type="hidden" name="action" value="save_course">
            <?php if ($action === 'edit'): ?>
            <input type="hidden" name="course_id" value="<?= $courseData['id'] ?>">
            <?php endif; ?>
            
            <div class="form-row">
                <div class="form-group">
                    <label class="form-label" for="title">اسم الدورة *</label>
                    <input type="text" 
                           id="title" 
                           name="title" 
                           class="form-control" 
                           required
                           value="<?= htmlspecialchars($courseData['title'] ?? '') ?>">
                </div>
                
                <div class="form-group">
                    <label class="form-label" for="start_date">تاريخ البداية</label>
                    <input type="date" 
                           id="start_date" 
                           name="start_date" 
                           class="form-control"
                           value="<?= $courseData['start_date'] ?? '' ?>">
                </div>
            </div>
            
            <div class="form-row">
                <div class="form-group">
                    <label class="form-label">نوع الدورة *</label>
                    <div class="form-check">
                        <input type="radio" 
                               id="is_free" 
                               name="is_free" 
                               value="1" 
                               class="form-check-input"
                               <?= ($courseData['is_free'] ?? 1) == 1 ? 'checked' : '' ?>
                               onchange="togglePriceField()">
                        <label class="form-check-label" for="is_free">مجاني</label>
                    </div>
                    <div class="form-check">
                        <input type="radio" 
                               id="is_paid" 
                               name="is_free" 
                               value="0" 
                               class="form-check-input"
                               <?= ($courseData['is_free'] ?? 1) == 0 ? 'checked' : '' ?>
                               onchange="togglePriceField()">
                        <label class="form-check-label" for="is_paid">مدفوع</label>
                    </div>
                </div>
                
                <div class="form-group" id="priceField" style="<?= ($courseData['is_free'] ?? 1) == 1 ? 'display: none;' : '' ?>">
                    <label class="form-label" for="price">السعر (ريال) *</label>
                    <input type="number" 
                           id="price" 
                           name="price" 
                           class="form-control" 
                           min="0" 
                           step="0.01"
                           value="<?= $courseData['price'] ?? '' ?>">
                </div>
            </div>
            
            <div class="form-row">
                <div class="form-group">
                    <label class="form-label" for="duration_text">المدة</label>
                    <input type="text" 
                           id="duration_text" 
                           name="duration_text" 
                           class="form-control" 
                           placeholder="مثال: 8 أسابيع"
                           value="<?= htmlspecialchars($courseData['duration_text'] ?? '') ?>">
                </div>
                
                <div class="form-group">
                    <label class="form-label" for="location">المكان</label>
                    <input type="text" 
                           id="location" 
                           name="location" 
                           class="form-control" 
                           placeholder="مثال: أونلاين، الرياض"
                           value="<?= htmlspecialchars($courseData['location'] ?? '') ?>">
                </div>
            </div>
            
            <div class="form-row single">
                <div class="form-group">
                    <label class="form-label" for="short_desc">الوصف المختصر</label>
                    <textarea id="short_desc" 
                              name="short_desc" 
                              class="form-control" 
                              rows="3"
                              placeholder="وصف مختصر للدورة"><?= htmlspecialchars($courseData['short_desc'] ?? '') ?></textarea>
                </div>
            </div>
            
            <div class="form-row single">
                <div class="form-group">
                    <label class="form-label" for="long_desc">الوصف التفصيلي</label>
                    <textarea id="long_desc" 
                              name="long_desc" 
                              class="form-control" 
                              rows="6"
                              placeholder="وصف تفصيلي للدورة"><?= htmlspecialchars($courseData['long_desc'] ?? '') ?></textarea>
                </div>
            </div>
            
            <div class="form-row single">
                <div class="form-group">
                    <label class="form-label" for="why_points">نقاط المميزات</label>
                    <textarea id="why_points" 
                              name="why_points" 
                              class="form-control" 
                              rows="4"
                              placeholder="• مميز 1&#10;• مميز 2&#10;• مميز 3"><?= htmlspecialchars($courseData['why_points'] ?? '') ?></textarea>
                    <div class="form-text">ضع كل نقطة في سطر جديد مع رمز •</div>
                </div>
            </div>
            
            <div class="form-row">
                <div class="form-group">
                    <label class="form-label">صورة الدورة</label>
                    <div class="file-upload" onclick="document.getElementById('image').click()">
                        <div class="file-upload-icon">
                            <i class="fas fa-cloud-upload-alt"></i>
                        </div>
                        <div class="file-upload-text">انقر لرفع صورة الدورة</div>
                        <div class="file-upload-hint">JPG, PNG, GIF (حد أقصى 2MB)</div>
                        <input type="file" 
                               id="image" 
                               name="image" 
                               class="form-control" 
                               accept="image/*"
                               onchange="previewImage(this, 'imagePreview')"
                               style="display: none;">
                        
                        <?php if (!empty($courseData['image_path'])): ?>
                        <div id="imagePreview" style="margin-top: 1rem;">
                            <img src="<?= htmlspecialchars($courseData['image_path']) ?>" 
                                 alt="صورة الدورة" 
                                 class="preview-image">
                        </div>
                        <?php else: ?>
                        <div id="imagePreview"></div>
                        <?php endif; ?>
                    </div>
                </div>
                
                <div class="form-group">
                    <label class="form-label">رمز QR</label>
                    <div class="file-upload" onclick="document.getElementById('qr_code').click()">
                        <div class="file-upload-icon">
                            <i class="fas fa-qrcode"></i>
                        </div>
                        <div class="file-upload-text">انقر لرفع رمز QR</div>
                        <div class="file-upload-hint">PNG, JPG (حد أقصى 2MB)</div>
                        <input type="file" 
                               id="qr_code" 
                               name="qr_code" 
                               class="form-control" 
                               accept="image/*"
                               onchange="previewImage(this, 'qrPreview')"
                               style="display: none;">
                        
                        <?php if (!empty($courseData['qr_path'])): ?>
                        <div id="qrPreview" style="margin-top: 1rem;">
                            <img src="<?= htmlspecialchars($courseData['qr_path']) ?>" 
                                 alt="رمز QR" 
                                 class="preview-image">
                        </div>
                        <?php else: ?>
                        <div id="qrPreview"></div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
            
            <div class="form-row single">
                <div class="form-group">
                    <label class="form-label" for="whatsapp_link">رابط الواتساب</label>
                    <input type="url" 
                           id="whatsapp_link" 
                           name="whatsapp_link" 
                           class="form-control" 
                           placeholder="https://wa.me/..."
                           value="<?= htmlspecialchars($courseData['whatsapp_link'] ?? '') ?>">
                    <div class="form-text">اتركه فارغاً لاستخدام الرابط العام من الإعدادات</div>
                </div>
            </div>
            
            <div class="form-row">
                <div class="form-group">
                    <label class="form-label">حالة النشر</label>
                    <div class="form-check">
                        <input type="radio" 
                               id="is_active_yes" 
                               name="is_active" 
                               value="1" 
                               class="form-check-input"
                               <?= ($courseData['is_active'] ?? 1) == 1 ? 'checked' : '' ?>>
                        <label class="form-check-label" for="is_active_yes">نشط</label>
                    </div>
                    <div class="form-check">
                        <input type="radio" 
                               id="is_active_no" 
                               name="is_active" 
                               value="0" 
                               class="form-check-input"
                               <?= ($courseData['is_active'] ?? 1) == 0 ? 'checked' : '' ?>>
                        <label class="form-check-label" for="is_active_no">مخفي</label>
                    </div>
                </div>
            </div>
            
            <div style="text-align: center; margin-top: 2rem;">
                <button type="submit" class="btn btn-primary btn-lg" id="submitBtn">
                    <i class="fas fa-save"></i>
                    <?= $action === 'add' ? 'إضافة الدورة' : 'حفظ التغييرات' ?>
                </button>
                
                <a href="courses.php" class="btn btn-secondary btn-lg" style="margin-right: 1rem;">
                    <i class="fas fa-times"></i>
                    إلغاء
                </a>
            </div>
        </form>
    </div>
    
    <?php endif; ?>
    
</div>

<script>
$(document).ready(function() {
    // تفعيل البحث والفلترة
    $('#searchInput, #statusFilter, #typeFilter').on('input change', function() {
        filterCourses();
    });
    
    // تفعيل drag & drop لرفع الملفات
    $('.file-upload').on('dragover dragenter', function(e) {
        e.preventDefault();
        e.stopPropagation();
        $(this).addClass('dragover');
    });
    
    $('.file-upload').on('dragleave dragend', function(e) {
        e.preventDefault();
        e.stopPropagation();
        $(this).removeClass('dragover');
    });
    
    $('.file-upload').on('drop', function(e) {
        e.preventDefault();
        e.stopPropagation();
        $(this).removeClass('dragover');
        
        const files = e.originalEvent.dataTransfer.files;
        if (files.length > 0) {
            const input = $(this).find('input[type="file"]');
            input[0].files = files;
            const event = new Event('change', { bubbles: true });
            input[0].dispatchEvent(event);
        }
    });
    
    // تفعيل إرسال النموذج
    $('#courseForm').on('submit', function(e) {
        e.preventDefault();
        
        const form = $(this);
        const submitBtn = $('#submitBtn');
        
        // التحقق من الحقول المطلوبة
        if (!$('#title').val().trim()) {
            alert('يرجى إدخال اسم الدورة');
            return;
        }
        
        if ($('input[name="is_free"]:checked').val() === '0' && !$('#price').val()) {
            alert('يرجى إدخال سعر الدورة');
            return;
        }
        
        // تعطيل الزر وإظهار رسالة تحميل
        submitBtn.prop('disabled', true)
                .html('<i class="fas fa-spinner fa-spin"></i> جاري الحفظ...');
        
        // إعداد البيانات
        const formData = new FormData(this);
        formData.append('csrf_token', $('meta[name="csrf-token"]').attr('content'));
        
        // إرسال الطلب
        $.ajax({
            url: 'courses.php',
            method: 'POST',
            data: formData,
            processData: false,
            contentType: false,
            dataType: 'json'
        }).done(function(response) {
            if (response.success) {
                CourseRegistration.showAlert(response.message, 'success');
                setTimeout(() => {
                    window.location.href = 'courses.php';
                }, 1500);
            } else {
                CourseRegistration.showAlert(response.message, 'error');
            }
        }).fail(function(xhr) {
            let errorMessage = 'حدث خطأ في الاتصال';
            
            if (xhr.responseJSON && xhr.responseJSON.message) {
                errorMessage = xhr.responseJSON.message;
            }
            
            CourseRegistration.showAlert(errorMessage, 'error');
        }).always(function() {
            submitBtn.prop('disabled', false)
                    .html('<i class="fas fa-save"></i> حفظ الدورة');
        });
    });
});

// فلترة الدورات
function filterCourses() {
    const search = $('#searchInput').val().toLowerCase();
    const status = $('#statusFilter').val();
    const type = $('#typeFilter').val();
    
    $('#coursesTable tbody tr').each(function() {
        const row = $(this);
        const courseName = row.find('.course-name').text().toLowerCase();
        const courseStatus = row.find('.status-badge').hasClass('success') ? '1' : '0';
        const courseType = row.find('.badge').hasClass('success') ? '1' : '0';
        
        let show = true;
        
        if (search && !courseName.includes(search)) {
            show = false;
        }
        
        if (status && courseStatus !== status) {
            show = false;
        }
        
        if (type && courseType !== type) {
            show = false;
        }
        
        row.toggle(show);
    });
}

// تبديل حالة الدورة
function toggleCourseStatus(courseId, newStatus) {
    if (!confirm('هل تريد ' + (newStatus ? 'تفعيل' : 'إخفاء') + ' هذه الدورة؟')) {
        return;
    }
    
    $.post('courses.php', {
        action: 'toggle_status',
        course_id: courseId,
        is_active: newStatus,
        csrf_token: $('meta[name="csrf-token"]').attr('content')
    }).done(function(response) {
        if (response.success) {
            location.reload();
        } else {
            CourseRegistration.showAlert(response.message, 'error');
        }
    }).fail(function() {
        CourseRegistration.showAlert('حدث خطأ في الاتصال', 'error');
    });
}

// حذف الدورة
function deleteCourse(courseId, courseName) {
    if (!confirm('هل أنت متأكد من حذف الدورة "' + courseName + '"؟\n\nلا يمكن التراجع عن هذا الإجراء!')) {
        return;
    }
    
    $.post('courses.php', {
        action: 'delete_course',
        course_id: courseId,
        csrf_token: $('meta[name="csrf-token"]').attr('content')
    }).done(function(response) {
        if (response.success) {
            location.reload();
        } else {
            CourseRegistration.showAlert(response.message, 'error');
        }
    }).fail(function() {
        CourseRegistration.showAlert('حدث خطأ في الاتصال', 'error');
    });
}

// تبديل حقل السعر
function togglePriceField() {
    const isFree = $('input[name="is_free"]:checked').val() === '1';
    const priceField = $('#priceField');
    
    if (isFree) {
        priceField.hide();
        $('#price').val('');
    } else {
        priceField.show();
    }
}

// معاينة الصورة
function previewImage(input, previewId) {
    const file = input.files[0];
    
    if (file) {
        const reader = new FileReader();
        
        reader.onload = function(e) {
            const preview = document.getElementById(previewId);
            preview.innerHTML = '<img src="' + e.target.result + '" class="preview-image" alt="معاينة">';
        };
        
        reader.readAsDataURL(file);
    }
}

console.log('📚 تم تحميل صفحة إدارة الدورات');
</script>

<?php showFooter(true); ?>