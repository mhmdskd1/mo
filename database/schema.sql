-- نظام تسجيل الطلاب للدورات التعليمية
-- Created: 2025-11-08
-- Compatible with: XAMPP, MySQL 8.0+

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
SET time_zone = "+00:00";

-- إنشاء قاعدة البيانات
CREATE DATABASE IF NOT EXISTS `course_registration` DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE `course_registration`;

-- جدول المديرين
CREATE TABLE `admins` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `email` varchar(255) NOT NULL UNIQUE,
  `password_hash` varchar(255) NOT NULL,
  `name` varchar(255) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `last_login_at` timestamp NULL DEFAULT NULL,
  `last_login_ip` varchar(45) DEFAULT NULL,
  `failed_attempts` int(3) NOT NULL DEFAULT 0,
  `locked_until` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- جدول الدورات
CREATE TABLE `courses` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `title` varchar(255) NOT NULL,
  `is_free` tinyint(1) NOT NULL DEFAULT 1,
  `price` decimal(10,2) DEFAULT NULL,
  `short_desc` text,
  `long_desc` text,
  `start_date` date DEFAULT NULL,
  `duration_text` varchar(255) DEFAULT NULL,
  `location` varchar(255) DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `image_path` varchar(255) DEFAULT NULL,
  `qr_path` varchar(255) DEFAULT NULL,
  `whatsapp_link` varchar(255) DEFAULT NULL,
  `why_points` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- جدول التسجيلات
CREATE TABLE `registrations` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `course_id` int(11) NOT NULL,
  `full_name` varchar(255) NOT NULL,
  `email` varchar(255) NOT NULL,
  `phone` varchar(20) NOT NULL,
  `notes` text DEFAULT NULL,
  `status` enum('submitted','confirmed','archived') NOT NULL DEFAULT 'submitted',
  `registration_number` varchar(20) NOT NULL UNIQUE,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `ip_address` varchar(45) DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `unique_registration` (`course_id`, `email`),
  UNIQUE KEY `unique_registration_phone` (`course_id`, `phone`),
  KEY `idx_course` (`course_id`),
  KEY `idx_status` (`status`),
  KEY `idx_email` (`email`),
  KEY `idx_created` (`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- جدول الإعدادات
CREATE TABLE `settings` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `site_name` varchar(255) NOT NULL DEFAULT 'منصة تسجيل الدورات',
  `logo_path` varchar(255) DEFAULT NULL,
  `theme_mode` enum('light','dark') NOT NULL DEFAULT 'light',
  `primary_color` varchar(7) NOT NULL DEFAULT '#3b82f6',
  `secondary_color` varchar(7) NOT NULL DEFAULT '#64748b',
  `privacy_text` text,
  `disclaimer_text` text DEFAULT NULL,
  `recaptcha_enabled` tinyint(1) NOT NULL DEFAULT 0,
  `recaptcha_site_key` varchar(255) DEFAULT NULL,
  `recaptcha_secret_key` varchar(255) DEFAULT NULL,
  `whatsapp_link_global` varchar(255) DEFAULT NULL,
  `smtp_host` varchar(255) DEFAULT NULL,
  `smtp_port` int(5) DEFAULT NULL,
  `smtp_user` varchar(255) DEFAULT NULL,
  `smtp_pass` varchar(255) DEFAULT NULL,
  `max_file_size` int(5) NOT NULL DEFAULT 2048,
  `allowed_image_types` varchar(255) NOT NULL DEFAULT 'jpg,jpeg,png,gif,webp',
  `site_description` text DEFAULT NULL,
  `contact_email` varchar(255) DEFAULT NULL,
  `contact_phone` varchar(20) DEFAULT NULL,
  `updated_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- جدول ملاحظات الإدارة
CREATE TABLE `admin_notes` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `registration_id` int(11) NOT NULL,
  `admin_id` int(11) NOT NULL,
  `note` text NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_registration` (`registration_id`),
  KEY `idx_admin` (`admin_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- جدول rate limiting
CREATE TABLE `rate_limits` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `ip_address` varchar(45) NOT NULL,
  `action_type` varchar(50) NOT NULL,
  `attempt_count` int(3) NOT NULL DEFAULT 1,
  `last_attempt` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `blocked_until` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `unique_ip_action` (`ip_address`, `action_type`),
  KEY `idx_blocked` (`blocked_until`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- إضافة الفهارس
ALTER TABLE `registrations` ADD CONSTRAINT `fk_registrations_course` FOREIGN KEY (`course_id`) REFERENCES `courses` (`id`) ON DELETE CASCADE;
ALTER TABLE `admin_notes` ADD CONSTRAINT `fk_admin_notes_registration` FOREIGN KEY (`registration_id`) REFERENCES `registrations` (`id`) ON DELETE CASCADE;
ALTER TABLE `admin_notes` ADD CONSTRAINT `fk_admin_notes_admin` FOREIGN KEY (`admin_id`) REFERENCES `admins` (`id`) ON DELETE CASCADE;

-- إدراج الإعدادات الافتراضية
INSERT INTO `settings` (
  `site_name`,
  `privacy_text`,
  `whatsapp_link_global`,
  `site_description`,
  `contact_email`,
  `contact_phone`
) VALUES (
  'منصة تسجيل الدورات التعليمية',
  'نحترم خصوصيتك ونلتزم بحماية بياناتك الشخصية. سيتم استخدام معلوماتك فقط لأغراض التسجيل في الدورات وإعلامك بالتفاصيل المتعلقة بها.',
  'https://wa.me/1234567890?text=مرحباً، أود الانضمام للدورة',
  'منصة تعليمية متقدمة لعرض التسجيل في الدورات والبرامج التعليمية مع نظام إدارة شامل',
  'info@example.com',
  '+966123456789'
);

-- إدراج مدير افتراضي
-- كلمة المرور: admin123 (سيتم تشفيرها لاحقاً)
INSERT INTO `admins` (
  `email`,
  `password_hash`,
  `name`
) VALUES (
  'admin@example.com',
  '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', -- password
  'مدير النظام'
);

-- إدراج دورة تجريبية
INSERT INTO `courses` (
  `title`,
  `is_free`,
  `price`,
  `short_desc`,
  `long_desc`,
  `start_date`,
  `duration_text`,
  `location`,
  `why_points`
) VALUES (
  'دورة البرمجة للمبتدئين',
  1,
  0.00,
  'تعلم أساسيات البرمجة من الصفر حتى الاحتراف',
  'دورة شاملة تغطي أساسيات البرمجة بتقنيات حديثة. ستتعلم مفاهيم البرمجة الأساسية، التعامل مع قواعد البيانات، و بناء تطبيقات ويب تفاعلية.',
  '2025-12-01',
  '8 أسابيع',
  'أونلاين',
  '• مدربين خبراء\n• تطبيق عملي\n• شهادة معتمدة\n• دعم مستمر\n• مشاريع حقيقية'
);

COMMIT;