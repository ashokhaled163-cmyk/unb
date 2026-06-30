-- =====================================================================
-- University Transportation ERP - v3.0
-- Schema احترافية كاملة لـ InfinityFree
-- بدون CREATE DATABASE أو USE - زرع مباشر
-- =====================================================================
SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
SET time_zone = "+00:00";
SET foreign_key_checks = 0;

-- ---------------------------------------------------------------------
-- 1. settings - إعدادات النظام (per university + global)
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `settings` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `university_id` INT UNSIGNED NULL,
  `setting_key` VARCHAR(100) NOT NULL,
  `setting_value` TEXT,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_set` (`university_id`,`setting_key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 2. roles - الأدوار (9)
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `roles` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name` VARCHAR(50) NOT NULL,
  `display_name` VARCHAR(100) NOT NULL,
  `description` TEXT,
  `is_system` TINYINT(1) NOT NULL DEFAULT 0,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_role_name` (`name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `roles` (`id`,`name`,`display_name`,`description`,`is_system`) VALUES
(1,'super_admin','مدير عام النظام','صلاحيات كاملة',1),
(2,'platform_employee','موظف المنصة','موظف عام',1),
(3,'university_manager','مدير جامعة','مدير جامعة',1),
(4,'university_employee','موظف جامعة','موظف جامعة',1),
(5,'company_manager','مدير شركة نقل','مدير شركة',1),
(6,'company_employee','موظف شركة','موظف شركة',1),
(7,'bus_supervisor','مشرف باص','مشرف رحلات',1),
(8,'driver','سائق','سائق باص',1),
(9,'subscriber','مشترك','طالب/مستفيد',1)
ON DUPLICATE KEY UPDATE display_name=VALUES(display_name);

-- ---------------------------------------------------------------------
-- 3. permissions + role_permissions
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `permissions` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `module` VARCHAR(50) NOT NULL,
  `action` VARCHAR(50) NOT NULL,
  `display_name` VARCHAR(150) NOT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_perm` (`module`,`action`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `role_permissions` (
  `role_id` INT UNSIGNED NOT NULL,
  `permission_id` INT UNSIGNED NOT NULL,
  PRIMARY KEY (`role_id`,`permission_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 4. universities - الجامعات (كود من رقمين)
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `universities` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name` VARCHAR(150) NOT NULL,
  `code` VARCHAR(2) NOT NULL COMMENT 'كود من رقمين',
  `address` TEXT,
  `phone` VARCHAR(20),
  `email` VARCHAR(100),
  `logo_url` VARCHAR(255),
  `active` TINYINT(1) NOT NULL DEFAULT 1,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_uni_code` (`code`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 5. companies - شركات النقل (كود من رقمين)
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `companies` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name` VARCHAR(150) NOT NULL,
  `code` VARCHAR(2) NOT NULL COMMENT 'كود من رقمين',
  `contact_person` VARCHAR(100),
  `phone` VARCHAR(20),
  `email` VARCHAR(100),
  `address` TEXT,
  `active` TINYINT(1) NOT NULL DEFAULT 1,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_comp_code` (`code`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 6. university_company_links - ربط الجامعات بالشركات
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `university_company_links` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `university_id` INT UNSIGNED NOT NULL,
  `company_id` INT UNSIGNED NOT NULL,
  `active` TINYINT(1) NOT NULL DEFAULT 1,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_uni_comp` (`university_id`,`company_id`),
  KEY `idx_ucl_uni` (`university_id`),
  KEY `idx_ucl_comp` (`company_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 7. cloudinary_accounts - إعدادات Cloudinary لكل جامعة
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `cloudinary_accounts` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `university_id` INT UNSIGNED NOT NULL,
  `cloud_name` VARCHAR(100) NOT NULL,
  `api_key` VARCHAR(100) NOT NULL,
  `api_secret` VARCHAR(255) NOT NULL,
  `folder_prefix` VARCHAR(100),
  `active` TINYINT(1) NOT NULL DEFAULT 1,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_cloud_uni` (`university_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 8. users - المستخدمين (username = phone)
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `users` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name` VARCHAR(150) NOT NULL,
  `username` VARCHAR(20) NOT NULL COMMENT 'رقم التليفون',
  `phone` VARCHAR(20) NOT NULL,
  `email` VARCHAR(100),
  `password_hash` VARCHAR(255) NOT NULL,
  `role_id` INT UNSIGNED NOT NULL DEFAULT 9,
  `university_id` INT UNSIGNED NULL,
  `company_id` INT UNSIGNED NULL,
  `photo_url` VARCHAR(255),
  `force_password_change` TINYINT(1) NOT NULL DEFAULT 0,
  `twofa_enabled` TINYINT(1) NOT NULL DEFAULT 0,
  `twofa_secret` VARCHAR(64),
  `active` TINYINT(1) NOT NULL DEFAULT 1,
  `lang` VARCHAR(5) NOT NULL DEFAULT 'ar' COMMENT 'لغة الواجهة المفضلة: ar/en/ru',
  `last_login` DATETIME NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_user_username` (`username`),
  KEY `idx_user_role` (`role_id`),
  KEY `idx_user_uni` (`university_id`),
  KEY `idx_user_comp` (`company_id`),
  KEY `idx_user_active` (`active`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 9. subscription_requests - طلبات الاشتراك (Pending)
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `subscription_requests` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `full_name` VARCHAR(150) NOT NULL,
  `national_id` VARCHAR(20),
  `phone` VARCHAR(20) NOT NULL,
  `email` VARCHAR(100),
  `university_id` INT UNSIGNED NOT NULL,
  `faculty` VARCHAR(100),
  `level` VARCHAR(20),
  `gender` ENUM('male','female') DEFAULT 'male',
  `birth_month` TINYINT,
  `address` TEXT,
  `pickup_station_id` INT UNSIGNED NULL,
  `photo_url` VARCHAR(255),
  `id_card_photo_url` VARCHAR(255),
  `notes` TEXT,
  `status` ENUM('pending','approved','rejected','activated') NOT NULL DEFAULT 'pending',
  `reviewed_by` INT UNSIGNED NULL,
  `reviewed_at` DATETIME NULL,
  `rejection_reason` TEXT,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_req_phone_uni` (`phone`,`university_id`),
  KEY `idx_req_uni` (`university_id`),
  KEY `idx_req_status` (`status`),
  KEY `idx_req_national` (`national_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 10. subscribers - المشتركين المفعلين
-- رقم مشترك 14 رقم: AA BB G MM XXXXXXX
-- AA كود الجامعة (2) + BB كود الشركة (2) + G الجنس (1) + MM شهر الميلاد (2) + تسلسلي (7)
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `subscribers` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `subscriber_number` CHAR(14) NOT NULL,
  `request_id` INT UNSIGNED NULL,
  `full_name` VARCHAR(150) NOT NULL,
  `national_id` VARCHAR(20),
  `phone` VARCHAR(20) NOT NULL,
  `username` VARCHAR(20) NOT NULL,
  `password_hash` VARCHAR(255) NOT NULL,
  `university_id` INT UNSIGNED NOT NULL,
  `company_id` INT UNSIGNED NOT NULL,
  `faculty` VARCHAR(100),
  `level` VARCHAR(20),
  `gender` ENUM('male','female') DEFAULT 'male',
  `birth_month` TINYINT,
  `address` TEXT,
  `pickup_station_id` INT UNSIGNED NULL,
  `photo_url` VARCHAR(255),
  `id_card_photo_url` VARCHAR(255),
  `qr_code` TEXT,
  `barcode` VARCHAR(255),
  `subscription_start` DATE,
  `subscription_end` DATE,
  `subscription_type_id` INT UNSIGNED NULL,
  /* v3.0 أعمدة مطابقة لملف الإكسيل */
  `subscriber_type` VARCHAR(20) NULL COMMENT 'طالب/موظف/زائر',
  `route_name` VARCHAR(100) NULL COMMENT 'الخط (اسم المسار نصياً)',
  `route_id` INT UNSIGNED NULL COMMENT 'الخط (FK اختياري)',
  `pickup_point` VARCHAR(150) NULL COMMENT 'نقطة الركوب',
  `subscription_type_name` VARCHAR(50) NULL COMMENT 'نوع الاشتراك: شهري/نصف سنوي/سنوي',
  `subscription_amount` DECIMAL(10,2) NULL COMMENT 'قيمة الاشتراك',
  `subscription_status` VARCHAR(20) NULL DEFAULT 'نشط' COMMENT 'الحالة (نشط/موقوف/منتهي)',
  `remaining_days` INT NULL COMMENT 'الأيام المتبقية (محسوبة)',
  `id_card_url` VARCHAR(500) NULL COMMENT 'رابط البطاقة (Google Drive وغيره)',
  `notes` TEXT NULL,
  `active` TINYINT(1) NOT NULL DEFAULT 1,
  `force_password_change` TINYINT(1) NOT NULL DEFAULT 0,
  `activated_by` INT UNSIGNED NULL,
  `activated_at` DATETIME NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_sub_number` (`subscriber_number`),
  UNIQUE KEY `uq_sub_username` (`username`),
  UNIQUE KEY `uq_sub_national` (`national_id`),
  KEY `idx_sub_uni` (`university_id`),
  KEY `idx_sub_comp` (`company_id`),
  KEY `idx_sub_phone` (`phone`),
  KEY `idx_sub_active` (`active`),
  KEY `idx_sub_end` (`subscription_end`),
  KEY `idx_sub_type` (`subscriber_type`),
  KEY `idx_sub_route` (`route_id`),
  KEY `idx_sub_status` (`subscription_status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 11. subscriber_profiles - بيانات إضافية للمشترك
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `subscriber_profiles` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `subscriber_id` INT UNSIGNED NOT NULL,
  `guardian_name` VARCHAR(150),
  `guardian_phone` VARCHAR(20),
  `dormitory` VARCHAR(150),
  `department` VARCHAR(100),
  `gpa` DECIMAL(3,2),
  `notes` TEXT,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_sp_sub` (`subscriber_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 12. subscription_types - أنواع الاشتراك
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `subscription_types` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name` VARCHAR(50) NOT NULL,
  `display_name` VARCHAR(100) NOT NULL,
  `duration_months` INT NOT NULL,
  `price` DECIMAL(10,2) NOT NULL,
  `description` TEXT,
  `active` TINYINT(1) NOT NULL DEFAULT 1,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_st_name` (`name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `subscription_types` (`name`,`display_name`,`duration_months`,`price`) VALUES
('monthly','شهري',1,300),
('half_year','نصف سنوي',6,1500),
('yearly','سنوي',12,2700)
ON DUPLICATE KEY UPDATE display_name=VALUES(display_name);

-- ---------------------------------------------------------------------
-- 13. subscriptions - الاشتراكات الفعلية
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `subscriptions` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `subscriber_id` INT UNSIGNED NOT NULL,
  `subscription_type_id` INT UNSIGNED NOT NULL,
  `start_date` DATE NOT NULL,
  `end_date` DATE NOT NULL,
  `amount` DECIMAL(10,2) NOT NULL,
  `status` ENUM('active','frozen','cancelled','expired') NOT NULL DEFAULT 'active',
  `frozen_from` DATE,
  `frozen_to` DATE,
  `created_by` INT UNSIGNED,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_sub_sub` (`subscriber_id`),
  KEY `idx_sub_status` (`status`),
  KEY `idx_sub_end` (`end_date`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 14. drivers - السائقين
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `drivers` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `company_id` INT UNSIGNED NOT NULL,
  `name` VARCHAR(150) NOT NULL,
  `phone` VARCHAR(20) NOT NULL,
  `license_number` VARCHAR(30),
  `license_expiry` DATE,
  `photo_url` VARCHAR(255),
  `active` TINYINT(1) NOT NULL DEFAULT 1,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_driver_comp` (`company_id`),
  KEY `idx_driver_phone` (`phone`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 15. supervisors - المشرفين على الباصات
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `supervisors` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `company_id` INT UNSIGNED NOT NULL,
  `name` VARCHAR(150) NOT NULL,
  `phone` VARCHAR(20) NOT NULL,
  `national_id` VARCHAR(20),
  `photo_url` VARCHAR(255),
  `active` TINYINT(1) NOT NULL DEFAULT 1,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_sup_comp` (`company_id`),
  KEY `idx_sup_phone` (`phone`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 16. buses - الباصات
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `buses` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `company_id` INT UNSIGNED NOT NULL,
  `plate_number` VARCHAR(20) NOT NULL,
  `bus_number` VARCHAR(20),
  `model` VARCHAR(50),
  `capacity` INT UNSIGNED NOT NULL DEFAULT 30,
  `driver_id` INT UNSIGNED NULL,
  `supervisor_id` INT UNSIGNED NULL,
  `route_id` INT UNSIGNED NULL,
  `gps_device_id` VARCHAR(50),
  `status` ENUM('active','maintenance','inactive') NOT NULL DEFAULT 'active',
  `active` TINYINT(1) NOT NULL DEFAULT 1,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_bus_plate` (`plate_number`),
  KEY `idx_bus_comp` (`company_id`),
  KEY `idx_bus_driver` (`driver_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 17. routes - المسارات
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `routes` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `company_id` INT UNSIGNED NOT NULL,
  `university_id` INT UNSIGNED NOT NULL,
  `name` VARCHAR(150) NOT NULL,
  `direction` ENUM('go','return') NOT NULL DEFAULT 'go',
  `distance_km` DECIMAL(8,2),
  `estimated_minutes` INT,
  `active` TINYINT(1) NOT NULL DEFAULT 1,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_route_comp` (`company_id`),
  KEY `idx_route_uni` (`university_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 17b. route_points - نقاط المسار (حتى 1000 نقطة لكل مسار) - v8.02
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `route_points` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `route_id` INT UNSIGNED NOT NULL,
  `lat` DECIMAL(10,7) NOT NULL,
  `lng` DECIMAL(10,7) NOT NULL,
  `label` VARCHAR(150) NULL,
  `order_num` INT UNSIGNED NOT NULL DEFAULT 0,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_rp_route` (`route_id`),
  KEY `idx_rp_order` (`route_id`, `order_num`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 18. stations - محطات الصعود
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `stations` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `university_id` INT UNSIGNED NOT NULL,
  `name` VARCHAR(150) NOT NULL,
  `lat` DECIMAL(10,7),
  `lng` DECIMAL(10,7),
  `address` TEXT,
  `active` TINYINT(1) NOT NULL DEFAULT 1,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_station_uni` (`university_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 19. route_stations - محطات كل مسار بترتيبها
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `route_stations` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `route_id` INT UNSIGNED NOT NULL,
  `station_id` INT UNSIGNED NOT NULL,
  `order_num` INT UNSIGNED NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_rs` (`route_id`,`station_id`),
  KEY `idx_rs_route` (`route_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 20. trips - الرحلات
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `trips` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `route_id` INT UNSIGNED NOT NULL,
  `bus_id` INT UNSIGNED NOT NULL,
  `driver_id` INT UNSIGNED NULL,
  `supervisor_id` INT UNSIGNED NULL,
  `university_id` INT UNSIGNED NULL,
  `company_id` INT UNSIGNED NULL,
  `trip_date` DATE NOT NULL,
  `departure_time` TIME NOT NULL,
  `arrival_time` TIME,
  `passenger_count` INT UNSIGNED NOT NULL DEFAULT 0,
  `status` ENUM('scheduled','in_progress','completed','cancelled') NOT NULL DEFAULT 'scheduled',
  `notes` TEXT,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_trip_date` (`trip_date`),
  KEY `idx_trip_route` (`route_id`),
  KEY `idx_trip_bus` (`bus_id`),
  KEY `idx_trip_uni` (`university_id`),
  KEY `idx_trip_comp` (`company_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 21. trip_logs - سجلات الركوب (1 go + 1 return per day)
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `trip_logs` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `subscriber_id` INT UNSIGNED NOT NULL,
  `trip_id` INT UNSIGNED NULL,
  `direction` ENUM('go','return') NOT NULL,
  `log_date` DATE NOT NULL,
  `log_time` TIME NOT NULL,
  `bus_id` INT UNSIGNED NULL,
  `route_id` INT UNSIGNED NULL,
  `pickup_station_id` INT UNSIGNED NULL,
  `driver_id` INT UNSIGNED NULL,
  `supervisor_id` INT UNSIGNED NULL,
  `verified_by` INT UNSIGNED NULL,
  `verification_method` ENUM('qr','barcode','manual','search') DEFAULT 'qr',
  `notes` TEXT,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_tlog_day` (`subscriber_id`,`log_date`,`direction`),
  KEY `idx_tlog_sub` (`subscriber_id`),
  KEY `idx_tlog_trip` (`trip_id`),
  KEY `idx_tlog_date` (`log_date`),
  KEY `idx_tlog_bus` (`bus_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 22. trip_logs_archive - أرشيف سجلات الرحلات (تم إصلاح خطأ FK)
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `trip_logs_archive` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `subscriber_id` INT UNSIGNED NOT NULL,
  `trip_id` INT UNSIGNED NULL,
  `direction` ENUM('go','return') NOT NULL,
  `log_date` DATE NOT NULL,
  `log_time` TIME NOT NULL,
  `bus_id` INT UNSIGNED NULL,
  `route_id` INT UNSIGNED NULL,
  `pickup_station_id` INT UNSIGNED NULL,
  `driver_id` INT UNSIGNED NULL,
  `supervisor_id` INT UNSIGNED NULL,
  `verified_by` INT UNSIGNED NULL,
  `verification_method` ENUM('qr','barcode','manual','search') DEFAULT 'qr',
  `notes` TEXT,
  `archived_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_tla_sub` (`subscriber_id`),
  KEY `idx_tla_date` (`log_date`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 23. visitor_logs_archive - أرشيف سجلات الزوار
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `visitor_logs_archive` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `visitor_request_id` INT UNSIGNED,
  `name` VARCHAR(150),
  `national_id` VARCHAR(20),
  `phone` VARCHAR(20),
  `visit_date` DATE,
  `visit_time` TIME,
  `trip_id` INT UNSIGNED,
  `pickup_station_id` INT UNSIGNED,
  `reason` TEXT,
  `archived_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_vla_date` (`visit_date`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 24. attendance_logs + attendance_archive
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `attendance_logs` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` INT UNSIGNED NULL,
  `driver_id` INT UNSIGNED NULL,
  `supervisor_id` INT UNSIGNED NULL,
  `att_date` DATE NOT NULL,
  `check_in` DATETIME,
  `check_out` DATETIME,
  `status` ENUM('present','absent','late','leave') NOT NULL DEFAULT 'present',
  `notes` TEXT,
  PRIMARY KEY (`id`),
  KEY `idx_att_user` (`user_id`),
  KEY `idx_att_date` (`att_date`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `attendance_archive` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` INT UNSIGNED,
  `driver_id` INT UNSIGNED,
  `supervisor_id` INT UNSIGNED,
  `att_date` DATE,
  `check_in` DATETIME,
  `check_out` DATETIME,
  `status` VARCHAR(20),
  `notes` TEXT,
  `archived_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_aa_date` (`att_date`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 25. active_sessions - الجلسات النشطة (Single Active Session)
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `active_sessions` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` INT UNSIGNED NULL,
  `subscriber_id` INT UNSIGNED NULL,
  `session_token` VARCHAR(255) NOT NULL,
  `device_fingerprint` VARCHAR(255),
  `ip_address` VARCHAR(45),
  `browser` VARCHAR(255),
  `device_info` VARCHAR(255),
  `user_agent` TEXT,
  `expires_at` DATETIME NOT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_sess_token` (`session_token`),
  KEY `idx_sess_user` (`user_id`),
  KEY `idx_sess_sub` (`subscriber_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- جدول قديم للحفاظ على التوافق (نفس البنية)
CREATE TABLE IF NOT EXISTS `sessions` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` INT UNSIGNED NULL,
  `subscriber_id` INT UNSIGNED NULL,
  `session_token` VARCHAR(255) NOT NULL,
  `ip_address` VARCHAR(45),
  `user_agent` TEXT,
  `expires_at` DATETIME NOT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_old_sess_token` (`session_token`),
  KEY `idx_old_sess_user` (`user_id`),
  KEY `idx_old_sess_sub` (`subscriber_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 26. login_logs - سجلات الدخول
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `login_logs` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` INT UNSIGNED NULL,
  `subscriber_id` INT UNSIGNED NULL,
  `username` VARCHAR(50),
  `ip_address` VARCHAR(45),
  `browser` VARCHAR(255),
  `device_fingerprint` VARCHAR(255),
  `device_info` VARCHAR(255),
  `status` ENUM('success','failed','locked','expired') NOT NULL DEFAULT 'success',
  `failure_reason` VARCHAR(255),
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_ll_user` (`user_id`),
  KEY `idx_ll_status` (`status`),
  KEY `idx_ll_created` (`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 27. audit_logs - سجلات المراجعة (أحداث النظام)
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `audit_logs` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` INT UNSIGNED NULL,
  `subscriber_id` INT UNSIGNED NULL,
  `username` VARCHAR(50),
  `action` VARCHAR(100) NOT NULL,
  `module` VARCHAR(50),
  `description` TEXT,
  `entity` VARCHAR(50),
  `entity_id` INT UNSIGNED,
  `old_values` TEXT,
  `new_values` TEXT,
  `ip_address` VARCHAR(45),
  `browser` VARCHAR(255),
  `device_fingerprint` VARCHAR(255),
  `user_agent` TEXT,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_al_user` (`user_id`),
  KEY `idx_al_action` (`action`),
  KEY `idx_al_module` (`module`),
  KEY `idx_al_entity` (`entity`,`entity_id`),
  KEY `idx_al_created` (`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- جدول activity_logs قديم للتوافق
CREATE TABLE IF NOT EXISTS `activity_logs` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` INT UNSIGNED NULL,
  `action` VARCHAR(100) NOT NULL,
  `module` VARCHAR(50),
  `description` TEXT,
  `ip_address` VARCHAR(45),
  `user_agent` TEXT,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_log_user` (`user_id`),
  KEY `idx_log_action` (`action`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 28. visitor_requests - الزوار
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `visitor_requests` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name` VARCHAR(150) NOT NULL,
  `national_id` VARCHAR(20),
  `phone` VARCHAR(20),
  `id_card_photo_url` VARCHAR(255),
  `ocr_data` TEXT COMMENT 'بيانات OCR كـ JSON',
  `visit_date` DATE NOT NULL,
  `visit_time` TIME,
  `trip_id` INT UNSIGNED,
  `pickup_station_id` INT UNSIGNED,
  `reason` TEXT,
  `university_id` INT UNSIGNED,
  `status` ENUM('pending','approved','rejected','completed') NOT NULL DEFAULT 'pending',
  `created_by` INT UNSIGNED,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_vr_date` (`visit_date`),
  KEY `idx_vr_uni` (`university_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 29. extra_trip_requests - الرحلات الإضافية
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `extra_trip_requests` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `subscriber_id` INT UNSIGNED NOT NULL,
  `direction` ENUM('go','return') NOT NULL,
  `request_date` DATE NOT NULL,
  `reason` TEXT NOT NULL,
  `company_approved` TINYINT(1) NOT NULL DEFAULT 0,
  `company_approved_by` INT UNSIGNED,
  `company_approved_at` DATETIME,
  `university_approved` TINYINT(1) NOT NULL DEFAULT 0,
  `university_approved_by` INT UNSIGNED,
  `university_approved_at` DATETIME,
  `status` ENUM('pending','company_approved','approved','rejected','completed') NOT NULL DEFAULT 'pending',
  `rejection_reason` TEXT,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_et_sub` (`subscriber_id`),
  KEY `idx_et_date` (`request_date`),
  KEY `idx_et_status` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 30. notifications - الإشعارات
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `notifications` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` INT UNSIGNED NULL,
  `subscriber_id` INT UNSIGNED NULL,
  `university_id` INT UNSIGNED NULL,
  `company_id` INT UNSIGNED NULL,
  `title` VARCHAR(200) NOT NULL,
  `body` TEXT,
  `type` VARCHAR(50),
  `is_read` TINYINT(1) NOT NULL DEFAULT 0,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_notif_user` (`user_id`),
  KEY `idx_notif_sub` (`subscriber_id`),
  KEY `idx_notif_read` (`is_read`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 31. announcements - الإعلانات
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `announcements` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `university_id` INT UNSIGNED NULL,
  `company_id` INT UNSIGNED NULL,
  `title` VARCHAR(200) NOT NULL,
  `body` TEXT,
  `audience` ENUM('all','subscribers','employees','drivers','supervisors') NOT NULL DEFAULT 'all',
  `active` TINYINT(1) NOT NULL DEFAULT 1,
  `publish_at` DATETIME,
  `expires_at` DATETIME,
  `created_by` INT UNSIGNED,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_ann_uni` (`university_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 32. payments - المدفوعات
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `payments` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `subscriber_id` INT UNSIGNED NOT NULL,
  `subscription_id` INT UNSIGNED,
  `amount` DECIMAL(10,2) NOT NULL,
  `payment_date` DATE NOT NULL,
  `payment_method` ENUM('cash','card','transfer','wallet') NOT NULL DEFAULT 'cash',
  `period_start` DATE,
  `period_end` DATE,
  `received_by` INT UNSIGNED,
  `notes` TEXT,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_pay_sub` (`subscriber_id`),
  KEY `idx_pay_date` (`payment_date`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 33. fines - الغرامات
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `fines` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `subscriber_id` INT UNSIGNED NOT NULL,
  `amount` DECIMAL(10,2) NOT NULL,
  `reason` VARCHAR(255),
  `fine_date` DATE NOT NULL,
  `paid` TINYINT(1) NOT NULL DEFAULT 0,
  `paid_at` DATETIME,
  `created_by` INT UNSIGNED,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_fine_sub` (`subscriber_id`),
  KEY `idx_fine_paid` (`paid`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 34. complaints - الشكاوى
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `complaints` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `subscriber_id` INT UNSIGNED NOT NULL,
  `subject` VARCHAR(200) NOT NULL,
  `body` TEXT,
  `status` ENUM('open','in_progress','resolved','closed') NOT NULL DEFAULT 'open',
  `assigned_to` INT UNSIGNED,
  `resolution` TEXT,
  `resolved_at` DATETIME,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_comp_sub` (`subscriber_id`),
  KEY `idx_comp_status` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 35. reports - التقارير المحفوظة
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `reports` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `university_id` INT UNSIGNED NULL,
  `company_id` INT UNSIGNED NULL,
  `title` VARCHAR(200) NOT NULL,
  `report_type` VARCHAR(50),
  `parameters` TEXT,
  `file_path` VARCHAR(255),
  `created_by` INT UNSIGNED,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_rep_uni` (`university_id`),
  KEY `idx_rep_type` (`report_type`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================================
-- جداول v2.1 (Custom Fields + Sync Queue + Backup)
-- =====================================================================

-- ---------------------------------------------------------------------
-- 36. custom_fields
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `custom_fields` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `university_id` INT UNSIGNED NULL,
  `entity` ENUM('subscriber','driver','bus','route','trip','user','supervisor') NOT NULL,
  `field_key` VARCHAR(80) NOT NULL,
  `field_label` VARCHAR(150) NOT NULL,
  `field_label_en` VARCHAR(150),
  `field_type` ENUM('text','number','date','datetime','select','multiselect','checkbox','radio','textarea','file','email','phone','url') NOT NULL DEFAULT 'text',
  `field_options` TEXT,
  `is_required` TINYINT(1) NOT NULL DEFAULT 0,
  `is_searchable` TINYINT(1) NOT NULL DEFAULT 0,
  `is_active` TINYINT(1) NOT NULL DEFAULT 1,
  `order_num` INT NOT NULL DEFAULT 0,
  `created_by` INT UNSIGNED,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_cf` (`university_id`,`entity`,`field_key`),
  KEY `idx_cf_entity` (`entity`),
  KEY `idx_cf_uni` (`university_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 37. custom_field_values
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `custom_field_values` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `custom_field_id` INT UNSIGNED NOT NULL,
  `entity` ENUM('subscriber','driver','bus','route','trip','user','supervisor') NOT NULL,
  `entity_id` INT UNSIGNED NOT NULL,
  `field_value` TEXT,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_cfv` (`custom_field_id`,`entity`,`entity_id`),
  KEY `idx_cfv_entity` (`entity`,`entity_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 38. sync_queue - طابور المزامنة
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `sync_queue` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `job_type` ENUM('import','export','backup','restore','google_sheets','sync','cleanup','archive') NOT NULL,
  `job_module` VARCHAR(50) NOT NULL,
  `payload` TEXT,
  `total_records` INT UNSIGNED NOT NULL DEFAULT 0,
  `processed_records` INT UNSIGNED NOT NULL DEFAULT 0,
  `failed_records` INT UNSIGNED NOT NULL DEFAULT 0,
  `progress` DECIMAL(5,2) NOT NULL DEFAULT 0.00,
  `status` ENUM('queued','processing','paused','completed','failed','cancelled') NOT NULL DEFAULT 'queued',
  `started_at` DATETIME,
  `completed_at` DATETIME,
  `error_log` TEXT,
  `result_file` VARCHAR(255),
  `created_by` INT UNSIGNED,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_sq_status` (`status`),
  KEY `idx_sq_type` (`job_type`),
  KEY `idx_sq_created` (`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 39. backup_logs
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `backup_logs` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `backup_type` ENUM('manual','auto','emergency','scheduled') NOT NULL DEFAULT 'manual',
  `format` ENUM('sql','csv','excel','json','google_sheets') NOT NULL,
  `university_id` INT UNSIGNED NULL,
  `tables_included` TEXT,
  `file_path` VARCHAR(255),
  `file_size_bytes` BIGINT,
  `records_count` INT UNSIGNED,
  `status` ENUM('started','completed','failed','partial') NOT NULL DEFAULT 'started',
  `notes` TEXT,
  `created_by` INT UNSIGNED,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `completed_at` DATETIME,
  PRIMARY KEY (`id`),
  KEY `idx_bl_type` (`backup_type`),
  KEY `idx_bl_uni` (`university_id`),
  KEY `idx_bl_created` (`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 40. import_mappings
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `import_mappings` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name` VARCHAR(100) NOT NULL,
  `module` VARCHAR(50) NOT NULL,
  `mapping` TEXT NOT NULL,
  `created_by` INT UNSIGNED,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_im_module` (`module`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 40b. data_translations - cache ترجمة بيانات المستخدمين (v9.03)
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `data_translations` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `source_lang` VARCHAR(5) NOT NULL,
  `target_lang` VARCHAR(5) NOT NULL,
  `source_hash` CHAR(64) NOT NULL COMMENT 'SHA-256 of source_text',
  `source_text` TEXT NOT NULL,
  `translated_text` TEXT NOT NULL,
  `provider` VARCHAR(20) NOT NULL DEFAULT 'mymemory',
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_translation` (`source_lang`, `target_lang`, `source_hash`),
  KEY `idx_lookup` (`source_lang`, `target_lang`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 41. system_settings - إعدادات عامة للنظام (مختلفة عن settings)
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `system_settings` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `category` VARCHAR(50) NOT NULL DEFAULT 'general',
  `key_name` VARCHAR(100) NOT NULL,
  `value` TEXT,
  `display_name` VARCHAR(150),
  `field_type` ENUM('text','textarea','number','select','checkbox','color','file','url','email','phone') DEFAULT 'text',
  `field_options` TEXT,
  `is_public` TINYINT(1) NOT NULL DEFAULT 0,
  `order_num` INT DEFAULT 0,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_ss_key` (`category`,`key_name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `system_settings` (`category`,`key_name`,`value`,`display_name`,`field_type`,`is_public`,`order_num`) VALUES
('general','app_name','University Transportation ERP','اسم المنصة','text',1,1),
('general','app_name_ar','منصة النقل الجامعي','اسم المنصة (عربي)','text',1,2),
('general','logo_url','','شعار المنصة','file',1,3),
('general','favicon_url','','أيقونة الموقع','file',1,4),
('general','primary_color','#1877f2','اللون الأساسي','color',1,5),
('general','secondary_color','#0d5fb8','اللون الثانوي','color',1,6),
('general','phone','','رقم التواصل','phone',1,10),
('general','whatsapp','','واتساب','phone',1,11),
('general','email','','البريد الإلكتروني','email',1,12),
('general','facebook','','فيسبوك','url',1,13),
('general','twitter','','تويتر','url',1,14),
('general','privacy_policy','','سياسة الخصوصية','textarea',0,20),
('general','terms_of_use','','شروط الاستخدام','textarea',0,21),
('security','single_active_session','1','جلسة نشطة واحدة فقط','checkbox',0,1),
('security','max_login_attempts','5','محاولات الدخول القصوى','number',0,2),
('security','lockout_minutes','15','مدة الإيقاف بعد الفشل (دقيقة)','number',0,3),
('security','session_timeout_minutes','60','مدة الجلسة (دقيقة)','number',0,4),
('security','force_2fa_admins','0','إجبار 2FA للمدراء','checkbox',0,5),
('security','device_fingerprint_enabled','1','تفعيل بصمة الجهاز','checkbox',0,6),
('backup','auto_backup_enabled','0','النسخ التلقائي','checkbox',0,1),
('backup','retention_days','30','مدة الاحتفاظ بالنسخ (يوم)','number',0,2),
('google','google_sheets_enabled','0','تفعيل Google Sheets','checkbox',0,1),
('google','gsheet_email','','Service Account Email','email',0,2),
('google','gsheet_key','','Private Key','textarea',0,3),
('google','gsheet_id','','Sheet ID','text',0,4)
ON DUPLICATE KEY UPDATE `display_name`=VALUES(`display_name`);

SET foreign_key_checks = 1;

-- =====================================================================
-- الصلاحيات الافتراضية
-- =====================================================================
INSERT INTO `permissions` (`module`,`action`,`display_name`) VALUES
('subscribers','view','عرض المشتركين'),
('subscribers','create','إضافة مشترك'),
('subscribers','edit','تعديل مشترك'),
('subscribers','delete','حذف مشترك'),
('subscribers','activate','تفعيل مشترك'),
('subscribers','import','استيراد مشتركين'),
('subscribers','export','تصدير مشتركين'),
('drivers','view','عرض السائقين'),
('drivers','create','إضافة سائق'),
('drivers','edit','تعديل سائق'),
('drivers','delete','حذف سائق'),
('supervisors','view','عرض المشرفين'),
('supervisors','create','إضافة مشرف'),
('supervisors','edit','تعديل مشرف'),
('supervisors','delete','حذف مشرف'),
('buses','view','عرض الباصات'),
('buses','create','إضافة باص'),
('buses','edit','تعديل باص'),
('buses','delete','حذف باص'),
('routes','view','عرض المسارات'),
('routes','create','إضافة مسار'),
('routes','edit','تعديل مسار'),
('routes','delete','حذف مسار'),
('stations','view','عرض المحطات'),
('stations','manage','إدارة المحطات'),
('trips','view','عرض الرحلات'),
('trips','create','إضافة رحلة'),
('trips','edit','تعديل رحلة'),
('trips','delete','حذف رحلة'),
('trip_logs','view','عرض سجلات الركوب'),
('trip_logs','create','تسجيل رحلة'),
('trip_logs','edit','تعديل سجل'),
('trip_logs','delete','حذف سجل'),
('subscriptions','view','عرض الاشتراكات'),
('subscriptions','manage','إدارة الاشتراكات'),
('subscription_types','manage','إدارة أنواع الاشتراك'),
('visitors','view','عرض الزوار'),
('visitors','manage','إدارة الزوار'),
('extra_trips','view','عرض الرحلات الإضافية'),
('extra_trips','approve','اعتماد الرحلات الإضافية'),
('attendance','view','عرض الحضور'),
('attendance','manage','إدارة الحضور'),
('reports','view','عرض التقارير'),
('reports','generate','إنشاء تقرير'),
('backup','create','إنشاء نسخة احتياطية'),
('backup','restore','استعادة نسخة'),
('backup','download','تحميل نسخة'),
('custom_fields','manage','إدارة الحقول المخصصة'),
('sync_queue','manage','إدارة طابور المزامنة'),
('users','manage','إدارة المستخدمين'),
('universities','manage','إدارة الجامعات'),
('companies','manage','إدارة الشركات'),
('cloudinary','manage','إعدادات Cloudinary'),
('settings','manage','إدارة الإعدادات'),
('audit_logs','view','عرض سجلات المراجعة'),
('login_logs','view','عرض سجلات الدخول'),
('announcements','manage','إدارة الإعلانات'),
('notifications','manage','إدارة الإشعارات'),
('profile','view','عرض الملف الشخصي'),
('profile','edit','تعديل الملف الشخصي')
ON DUPLICATE KEY UPDATE `display_name`=VALUES(`display_name`);

-- super_admin: كل الصلاحيات
INSERT IGNORE INTO `role_permissions` (`role_id`,`permission_id`)
SELECT 1, `id` FROM `permissions`;

-- إعدادات افتراضية في settings القديم
INSERT INTO `settings` (`university_id`,`setting_key`,`setting_value`) VALUES
(NULL, 'app_version', '3.0'),
(NULL, 'default_language', 'ar'),
(NULL, 'timezone', 'Africa/Cairo'),
(NULL, 'qr_code_size', '200')
ON DUPLICATE KEY UPDATE `setting_value`=VALUES(`setting_value`);

-- =====================================================================
-- v3.0 - ALTER TABLE لترقية النسخ السابقة بدون فقدان البيانات
-- هذه الأوامر آمنة وتتجاهل الأخطاء إذا كان العمود موجوداً
-- =====================================================================
ALTER TABLE `subscribers` ADD COLUMN IF NOT EXISTS `subscriber_type` VARCHAR(20) NULL COMMENT 'طالب/موظف/زائر' AFTER `subscription_type_id`;
ALTER TABLE `subscribers` ADD COLUMN IF NOT EXISTS `route_name` VARCHAR(100) NULL COMMENT 'الخط (اسم المسار نصياً)' AFTER `subscriber_type`;
ALTER TABLE `subscribers` ADD COLUMN IF NOT EXISTS `route_id` INT UNSIGNED NULL COMMENT 'الخط (FK اختياري)' AFTER `route_name`;
ALTER TABLE `subscribers` ADD COLUMN IF NOT EXISTS `pickup_point` VARCHAR(150) NULL COMMENT 'نقطة الركوب' AFTER `route_id`;
ALTER TABLE `subscribers` ADD COLUMN IF NOT EXISTS `subscription_type_name` VARCHAR(50) NULL COMMENT 'نوع الاشتراك: شهري/نصف سنوي/سنوي' AFTER `pickup_point`;
ALTER TABLE `subscribers` ADD COLUMN IF NOT EXISTS `subscription_amount` DECIMAL(10,2) NULL COMMENT 'قيمة الاشتراك' AFTER `subscription_type_name`;
ALTER TABLE `subscribers` ADD COLUMN IF NOT EXISTS `subscription_status` VARCHAR(20) NULL DEFAULT 'نشط' COMMENT 'الحالة' AFTER `subscription_amount`;
ALTER TABLE `subscribers` ADD COLUMN IF NOT EXISTS `remaining_days` INT NULL COMMENT 'الأيام المتبقية' AFTER `subscription_status`;
ALTER TABLE `subscribers` ADD COLUMN IF NOT EXISTS `id_card_url` VARCHAR(500) NULL COMMENT 'رابط البطاقة الخارجي' AFTER `remaining_days`;
ALTER TABLE `subscribers` ADD COLUMN IF NOT EXISTS `notes` TEXT NULL AFTER `id_card_url`;
ALTER TABLE `subscribers` ADD INDEX IF NOT EXISTS `idx_sub_type` (`subscriber_type`);
ALTER TABLE `subscribers` ADD INDEX IF NOT EXISTS `idx_sub_route` (`route_id`);
ALTER TABLE `subscribers` ADD INDEX IF NOT EXISTS `idx_sub_status` (`subscription_status`);

-- إضافة أعمدة إضافية للجامعات (مدير الجامعة + حالة الاعتماد)
ALTER TABLE `universities` ADD COLUMN IF NOT EXISTS `manager_name` VARCHAR(150) NULL AFTER `email`;
ALTER TABLE `universities` ADD COLUMN IF NOT EXISTS `manager_phone` VARCHAR(20) NULL AFTER `manager_name`;
ALTER TABLE `universities` ADD COLUMN IF NOT EXISTS `accreditation_number` VARCHAR(50) NULL AFTER `manager_phone`;
ALTER TABLE `universities` ADD COLUMN IF NOT EXISTS `notes` TEXT NULL AFTER `accreditation_number`;

-- إضافة أعمدة إضافية للشركات (رأس المال + السجل التجاري)
ALTER TABLE `companies` ADD COLUMN IF NOT EXISTS `commercial_register` VARCHAR(50) NULL AFTER `address`;
ALTER TABLE `companies` ADD COLUMN IF NOT EXISTS `tax_number` VARCHAR(50) NULL AFTER `commercial_register`;
ALTER TABLE `companies` ADD COLUMN IF NOT EXISTS `capital` DECIMAL(12,2) NULL AFTER `tax_number`;
ALTER TABLE `companies` ADD COLUMN IF NOT EXISTS `notes` TEXT NULL AFTER `capital`;

SET foreign_key_checks = 1;

-- ============================================================
-- v9.32-v9.37: جداول إضافية + أعمدة جديدة
-- ============================================================

-- v9.32: trip_logs - أعمدة قفل المشترك على الرحلة
ALTER TABLE `trip_logs` ADD COLUMN IF NOT EXISTS `locked_to_trip` TINYINT(1) NOT NULL DEFAULT 0;
ALTER TABLE `trip_logs` ADD COLUMN IF NOT EXISTS `locked_until` DATETIME NULL;
ALTER TABLE `trip_logs` ADD COLUMN IF NOT EXISTS `seat_number` INT NULL;
ALTER TABLE `trip_logs` ADD COLUMN IF NOT EXISTS `registration_source` VARCHAR(20) NULL DEFAULT 'driver';

-- v9.32: subscribers - ربط المشترك بالرحلة المقفل عليها
ALTER TABLE `subscribers` ADD COLUMN IF NOT EXISTS `locked_trip_id` INT UNSIGNED NULL;
ALTER TABLE `subscribers` ADD COLUMN IF NOT EXISTS `locked_trip_log_id` INT UNSIGNED NULL;
-- v9.33: route_id على المشترك
ALTER TABLE `subscribers` ADD COLUMN IF NOT EXISTS `route_id` INT UNSIGNED NULL;

-- v9.34: device + login tracking على users + subscriber_users
ALTER TABLE `subscriber_users` ADD COLUMN IF NOT EXISTS `device_fingerprint` VARCHAR(64) NULL;
ALTER TABLE `subscriber_users` ADD COLUMN IF NOT EXISTS `last_login_device` VARCHAR(255) NULL;
ALTER TABLE `subscriber_users` ADD COLUMN IF NOT EXISTS `last_login_date` DATE NULL;
ALTER TABLE `subscriber_users` ADD COLUMN IF NOT EXISTS `last_login_ip` VARCHAR(45) NULL;
ALTER TABLE `users` ADD COLUMN IF NOT EXISTS `device_fingerprint` VARCHAR(64) NULL;
ALTER TABLE `users` ADD COLUMN IF NOT EXISTS `last_login_device` VARCHAR(255) NULL;
ALTER TABLE `users` ADD COLUMN IF NOT EXISTS `last_login_date` DATE NULL;

-- v9.37: visitor_requests - أعمدة الموافقة/الرفض
ALTER TABLE `visitor_requests` ADD COLUMN IF NOT EXISTS `reviewed_by` INT UNSIGNED NULL;
ALTER TABLE `visitor_requests` ADD COLUMN IF NOT EXISTS `reviewed_at` DATETIME NULL;

-- v9.34: trip_logs_go - سجلات ركوب الذهاب فقط
CREATE TABLE IF NOT EXISTS `trip_logs_go` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `subscriber_id` INT UNSIGNED NOT NULL,
  `trip_id` INT UNSIGNED NULL,
  `trip_number` VARCHAR(20) NULL,
  `log_date` DATE NOT NULL,
  `log_time` TIME NOT NULL,
  `bus_id` INT UNSIGNED NULL,
  `route_id` INT UNSIGNED NULL,
  `pickup_station_id` INT UNSIGNED NULL,
  `driver_id` INT UNSIGNED NULL,
  `supervisor_id` INT UNSIGNED NULL,
  `verified_by` INT UNSIGNED NULL,
  `verification_method` VARCHAR(30) DEFAULT 'search',
  `seat_number` INT NULL,
  `registration_source` VARCHAR(20) NULL DEFAULT 'driver',
  `locked_to_trip` TINYINT(1) NOT NULL DEFAULT 0,
  `notes` TEXT,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_tlog_go_day` (`subscriber_id`,`log_date`),
  KEY `idx_tlog_go_sub` (`subscriber_id`),
  KEY `idx_tlog_go_trip` (`trip_id`),
  KEY `idx_tlog_go_date` (`log_date`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- v9.34: trip_logs_return - سجلات ركوب العودة فقط
CREATE TABLE IF NOT EXISTS `trip_logs_return` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `subscriber_id` INT UNSIGNED NOT NULL,
  `trip_id` INT UNSIGNED NULL,
  `trip_number` VARCHAR(20) NULL,
  `log_date` DATE NOT NULL,
  `log_time` TIME NOT NULL,
  `bus_id` INT UNSIGNED NULL,
  `route_id` INT UNSIGNED NULL,
  `pickup_station_id` INT UNSIGNED NULL,
  `driver_id` INT UNSIGNED NULL,
  `supervisor_id` INT UNSIGNED NULL,
  `verified_by` INT UNSIGNED NULL,
  `verification_method` VARCHAR(30) DEFAULT 'search',
  `seat_number` INT NULL,
  `registration_source` VARCHAR(20) NULL DEFAULT 'driver',
  `locked_to_trip` TINYINT(1) NOT NULL DEFAULT 0,
  `notes` TEXT,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_tlog_ret_day` (`subscriber_id`,`log_date`),
  KEY `idx_tlog_ret_sub` (`subscriber_id`),
  KEY `idx_tlog_ret_trip` (`trip_id`),
  KEY `idx_tlog_ret_date` (`log_date`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- v9.33+v9.34: trips_archive - بنقل الرحلات المنتهية/الملغاة هنا
CREATE TABLE IF NOT EXISTS `trips_archive` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `original_trip_id` INT UNSIGNED NOT NULL,
  `route_id` INT UNSIGNED NULL,
  `bus_id` INT UNSIGNED NULL,
  `driver_id` INT UNSIGNED NULL,
  `supervisor_id` INT UNSIGNED NULL,
  `university_id` INT UNSIGNED NULL,
  `company_id` INT UNSIGNED NULL,
  `trip_date` DATE NOT NULL,
  `departure_time` TIME NULL,
  `arrival_time` TIME NULL,
  `passenger_count` INT UNSIGNED NOT NULL DEFAULT 0,
  `final_status` ENUM('completed','cancelled') NOT NULL DEFAULT 'completed',
  `trip_number` VARCHAR(20) NULL,
  `direction` ENUM('go','return') NOT NULL DEFAULT 'go',
  `route_name` VARCHAR(150) NULL,
  `bus_number` VARCHAR(50) NULL,
  `plate_number` VARCHAR(50) NULL,
  `driver_name` VARCHAR(150) NULL,
  `supervisor_name` VARCHAR(150) NULL,
  `archived_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `archived_by` INT UNSIGNED NULL,
  `notes` TEXT,
  PRIMARY KEY (`id`),
  KEY `idx_arch_trip_date` (`trip_date`),
  KEY `idx_arch_bus` (`bus_id`),
  KEY `idx_arch_driver` (`driver_id`),
  KEY `idx_arch_direction` (`direction`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- v9.37: إعدادات نظامية جديدة (single_device_login + one_device_per_day)
-- ============================================================
INSERT IGNORE INTO `system_settings` (`category`,`key_name`,`value`,`display_name`,`field_type`,`is_public`,`order_num`) VALUES
('driver_privacy', 'single_device_login', '0', 'منع فتح الحساب على جهازين في نفس الوقت (تشغيل = منع)', 'checkbox', 0, 30),
('driver_privacy', 'one_device_per_day', '0', 'منع الدخول من أكثر من جهاز في نفس اليوم (تشغيل = منع)', 'checkbox', 0, 31);

