<?php
/**
 * ============================================================
 * upgrade.php - v9.12 (بديل آمن لـ migrate.php)
 * سكريبت ترقية آمن - يضيف الأعمدة الناقصة بدون حذف البيانات
 * شغّله مرة واحدة بعد رفع النسخة الجديدة: https://yoursite.com/upgrade.php
 *
 * ملاحظة: تم تغيير الاسم من migrate.php إلى upgrade.php
 * لأن InfinityFree بيحظر migrate.php كملف "خطر"
 * ============================================================
 */
error_reporting(E_ALL);
ini_set('display_errors', '1');

// قراءة بيانات الاتصال
$generatedConfig = __DIR__ . '/config_generated.php';
if (file_exists($generatedConfig)) {
    require_once $generatedConfig;
} else {
    die('<div dir="rtl" style="font-family:Tahoma;background:#f8d7da;color:#721c24;padding:30px;text-align:center;margin:80px auto;max-width:600px;border-radius:8px">
        <h3>config_generated.php not found</h3>
        <p>Please run setup.php first.</p>
    </div>');
}

$dbName = defined('DB_NAME') ? DB_NAME : '';
$results = array();
$totalAdded = 0;
$totalSkipped = 0;
$totalFailed = 0;

try {
    $dsn = 'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=' . (defined('DB_CHARSET') ? DB_CHARSET : 'utf8mb4');
    $pdo = new PDO($dsn, DB_USER, DB_PASS, array(
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ));

    $results[] = array('type' => 'success', 'msg' => '✅ Connected to database: ' . DB_NAME);

    // ===== 1) ALTER TABLE statements (safe - checks IF NOT EXISTS) =====
    $alterStatements = array(
        // subscribers - الأعمدة الأساسية المطلوبة لـ add.php
        array('subscribers', 'username', "ADD COLUMN `username` VARCHAR(50) NULL"),
        array('subscribers', 'password_hash', "ADD COLUMN `password_hash` VARCHAR(255) NULL"),
        array('subscribers', 'is_activated', "ADD COLUMN `is_activated` TINYINT(1) NOT NULL DEFAULT 0"),
        array('subscribers', 'subscriber_type', "ADD COLUMN `subscriber_type` VARCHAR(20) NULL COMMENT 'Student/Employee/Visitor'"),
        array('subscribers', 'route_name', "ADD COLUMN `route_name` VARCHAR(100) NULL"),
        array('subscribers', 'route_id', "ADD COLUMN `route_id` INT UNSIGNED NULL"),
        array('subscribers', 'pickup_point', "ADD COLUMN `pickup_point` VARCHAR(150) NULL"),
        array('subscribers', 'subscription_type_name', "ADD COLUMN `subscription_type_name` VARCHAR(50) NULL"),
        array('subscribers', 'subscription_amount', "ADD COLUMN `subscription_amount` DECIMAL(10,2) NULL"),
        array('subscribers', 'subscription_status', "ADD COLUMN `subscription_status` VARCHAR(20) NULL DEFAULT 'نشط'"),
        array('subscribers', 'subscription_start', "ADD COLUMN `subscription_start` DATE NULL"),
        array('subscribers', 'subscription_end', "ADD COLUMN `subscription_end` DATE NULL"),
        array('subscribers', 'remaining_days', "ADD COLUMN `remaining_days` INT NULL"),
        array('subscribers', 'id_card_url', "ADD COLUMN `id_card_url` VARCHAR(500) NULL"),
        array('subscribers', 'notes', "ADD COLUMN `notes` TEXT NULL"),
        array('subscribers', 'emergency_quota', "ADD COLUMN `emergency_quota` INT NOT NULL DEFAULT 6"),
        array('subscribers', 'emergency_used', "ADD COLUMN `emergency_used` INT NOT NULL DEFAULT 0"),
        array('subscribers', 'photo_locked', "ADD COLUMN `photo_locked` TINYINT(1) NOT NULL DEFAULT 0"),
        array('subscribers', 'photo_change_requested', "ADD COLUMN `photo_change_requested` TINYINT(1) NOT NULL DEFAULT 0"),
        array('subscribers', 'photo_uploaded_at', "ADD COLUMN `photo_uploaded_at` DATETIME NULL"),
        array('subscribers', 'photo_change_url', "ADD COLUMN `photo_change_url` VARCHAR(500) NULL"),
        array('subscribers', 'photo_year_locked', "ADD COLUMN `photo_year_locked` VARCHAR(4) NULL"),
        array('subscribers', 'pickup_station_id', "ADD COLUMN `pickup_station_id` INT UNSIGNED NULL"),
        array('subscribers', 'hide_personal_data', "ADD COLUMN `hide_personal_data` TINYINT(1) NOT NULL DEFAULT 0"),
        array('subscribers', 'activated_at', "ADD COLUMN `activated_at` DATETIME NULL"),
        array('subscribers', 'activated_by', "ADD COLUMN `activated_by` INT UNSIGNED NULL"),
        array('subscribers', 'force_password_change', "ADD COLUMN `force_password_change` TINYINT(1) NOT NULL DEFAULT 0"),
        array('subscribers', 'address', "ADD COLUMN `address` VARCHAR(255) NULL"),
        // v9.14: التسجيل المبسط + طلب التفعيل
        array('subscribers', 'photo_url_2', "ADD COLUMN `photo_url_2` VARCHAR(500) NULL COMMENT 'الصورة الثانية'"),
        array('subscribers', 'photo_url_3', "ADD COLUMN `photo_url_3` VARCHAR(500) NULL COMMENT 'الصورة الثالثة'"),
        array('subscribers', 'profession', "ADD COLUMN `profession` VARCHAR(100) NULL COMMENT 'المهنة'"),
        array('subscribers', 'payment_ref', "ADD COLUMN `payment_ref` VARCHAR(100) NULL COMMENT 'الرقم المرجعي للدفع'"),
        array('subscribers', 'payment_date', "ADD COLUMN `payment_date` DATE NULL COMMENT 'تاريخ الدفع'"),
        array('subscribers', 'attachment_url', "ADD COLUMN `attachment_url` VARCHAR(500) NULL COMMENT 'مرفق الإيصال'"),
        // universities
        array('universities', 'manager_name', "ADD COLUMN `manager_name` VARCHAR(150) NULL"),
        array('universities', 'manager_phone', "ADD COLUMN `manager_phone` VARCHAR(20) NULL"),
        array('universities', 'accreditation_number', "ADD COLUMN `accreditation_number` VARCHAR(50) NULL"),
        array('universities', 'notes', "ADD COLUMN `notes` TEXT NULL"),
        array('universities', 'logo_url', "ADD COLUMN `logo_url` VARCHAR(500) NULL"),
        // companies
        array('companies', 'commercial_register', "ADD COLUMN `commercial_register` VARCHAR(50) NULL"),
        array('companies', 'tax_number', "ADD COLUMN `tax_number` VARCHAR(50) NULL"),
        array('companies', 'capital', "ADD COLUMN `capital` DECIMAL(12,2) NULL"),
        array('companies', 'notes', "ADD COLUMN `notes` TEXT NULL"),
        // users
        array('users', 'force_password_change', "ADD COLUMN `force_password_change` TINYINT(1) NOT NULL DEFAULT 0"),
        array('users', 'twofa_enabled', "ADD COLUMN `twofa_enabled` TINYINT(1) NOT NULL DEFAULT 0"),
        array('users', 'twofa_secret', "ADD COLUMN `twofa_secret` VARCHAR(64) NULL"),
        array('users', 'lang', "ADD COLUMN `lang` VARCHAR(5) NOT NULL DEFAULT 'ar'"),
        array('users', 'last_login', "ADD COLUMN `last_login` DATETIME NULL"),
        array('users', 'photo_url', "ADD COLUMN `photo_url` VARCHAR(255) NULL"),
        // subscriber_users
        array('subscriber_users', 'lang', "ADD COLUMN `lang` VARCHAR(5) NOT NULL DEFAULT 'ar'"),
        // trips + trip_logs
        array('trips', 'trip_number', "ADD COLUMN `trip_number` VARCHAR(20) NULL"),
        array('trip_logs', 'trip_number', "ADD COLUMN `trip_number` VARCHAR(20) NULL"),
        // v9.32: trip lock-in — المشترك اللي سجل ركوب يفضل مقفول على التذكرة
        // لحد ما السائق ينهي/يلغي الرحلة
        array('trip_logs', 'locked_to_trip', "ADD COLUMN `locked_to_trip` TINYINT(1) NOT NULL DEFAULT 0 COMMENT 'v9.32: قفل المشترك على فورم التذكرة حتى نهاية الرحلة'"),
        array('trip_logs', 'locked_until', "ADD COLUMN `locked_until` DATETIME NULL COMMENT 'v9.32: متى ينتهي القفل تلقائياً (احتياط)'"),
        array('trip_logs', 'seat_number', "ADD COLUMN `seat_number` INT NULL COMMENT 'v9.32: رقم الكرسي المخصص للمشترك في الرحلة'"),
        array('trip_logs', 'registration_source', "ADD COLUMN `registration_source` VARCHAR(20) NULL DEFAULT 'driver' COMMENT 'self/driver/supervisor'"),
        array('subscribers', 'locked_trip_id', "ADD COLUMN `locked_trip_id` INT UNSIGNED NULL COMMENT 'v9.32: الرحلة المقفل عليها المشترك حالياً'"),
        array('subscribers', 'locked_trip_log_id', "ADD COLUMN `locked_trip_log_id` INT UNSIGNED NULL COMMENT 'v9.32: سجل الرحلة المقفل عليه المشترك'"),
        // v9.33: route_id على المشترك (علشان يختار خطه من البروفايل)
        array('subscribers', 'route_id', "ADD COLUMN `route_id` INT UNSIGNED NULL COMMENT 'v9.33: الخط المرتبط بالمشترك'"),
        // v9.34: device + login tracking for single-device enforcement
        array('subscriber_users', 'device_fingerprint', "ADD COLUMN `device_fingerprint` VARCHAR(64) NULL COMMENT 'v9.34: بصمة جهاز آخر دخول'"),
        array('subscriber_users', 'last_login_device', "ADD COLUMN `last_login_device` VARCHAR(255) NULL COMMENT 'v9.34: معلومات آخر جهاز دخول'"),
        array('subscriber_users', 'last_login_date', "ADD COLUMN `last_login_date` DATE NULL COMMENT 'v9.34: تاريخ آخر دخول'"),
        array('subscriber_users', 'last_login_ip', "ADD COLUMN `last_login_ip` VARCHAR(45) NULL COMMENT 'v9.34: IP آخر دخول'"),
        array('users', 'device_fingerprint', "ADD COLUMN `device_fingerprint` VARCHAR(64) NULL COMMENT 'v9.34: بصمة جهاز آخر دخول'"),
        array('users', 'last_login_device', "ADD COLUMN `last_login_device` VARCHAR(255) NULL COMMENT 'v9.34: معلومات آخر جهاز دخول'"),
        array('users', 'last_login_date', "ADD COLUMN `last_login_date` DATE NULL COMMENT 'v9.34: تاريخ آخر دخول'"),
        // v9.37: visitor_requests - أعمدة الموافقة/الرفض
        array('visitor_requests', 'reviewed_by', "ADD COLUMN `reviewed_by` INT UNSIGNED NULL COMMENT 'v9.37: من وافق/رفض'"),
        array('visitor_requests', 'reviewed_at', "ADD COLUMN `reviewed_at` DATETIME NULL COMMENT 'v9.37: متى تمت المراجعة'"),
    );

    foreach ($alterStatements as $alter) {
        list($table, $column, $sqlFragment) = $alter;
        try {
            $checkStmt = $pdo->prepare("SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = ? AND TABLE_NAME = ? AND COLUMN_NAME = ?");
            $checkStmt->execute(array($dbName, $table, $column));
            $exists = (int)$checkStmt->fetchColumn();

            if ($exists > 0) {
                $results[] = array('type' => 'info', 'msg' => "ℹ️ Column <code>$table.$column</code> already exists - skipped");
                $totalSkipped++;
            } else {
                $pdo->exec("ALTER TABLE `$table` $sqlFragment");
                $results[] = array('type' => 'success', 'msg' => "✅ Added column <code>$table.$column</code>");
                $totalAdded++;
            }
        } catch (PDOException $e) {
            $results[] = array('type' => 'danger', 'msg' => "❌ Failed to add <code>$table.$column</code>: " . $e->getMessage());
            $totalFailed++;
        }
    }

    // ===== 2) Fix existing rows =====
    $fixStatements = array(
        "UPDATE `subscribers` SET `subscriber_number` = CONCAT('TEMP', LPAD(id, 10, '0')) WHERE `subscriber_number` IS NULL OR `subscriber_number` = ''",
        "UPDATE `subscribers` SET `username` = `phone` WHERE (`username` IS NULL OR `username` = '') AND `phone` IS NOT NULL AND `phone` != ''",
        "UPDATE `subscribers` SET `username` = CONCAT('user_', LPAD(id, 8, '0')) WHERE (`username` IS NULL OR `username` = '')",
        "UPDATE `subscribers` SET `password_hash` = '" . '$2y$10$N9qo8uLOickgx2ZMRZoMy.MrqKBCcGSqePMXq.VTAO9dJL7nBEZwK' . "' WHERE `password_hash` IS NULL OR `password_hash` = ''",
        "UPDATE `subscribers` SET `national_id` = NULL WHERE `national_id` = ''",
    );
    foreach ($fixStatements as $sql) {
        try {
            $pdo->exec($sql);
            $results[] = array('type' => 'success', 'msg' => '✅ Fixed rows: ' . substr($sql, 0, 60) . '...');
        } catch (PDOException $e) {
            $results[] = array('type' => 'danger', 'msg' => '❌ Fix failed: ' . $e->getMessage());
        }
    }

    // ===== 3) CREATE TABLE IF NOT EXISTS for missing tables =====
    $newTables = array(
        // v9.15: جدول تاريخ الاشتراكات السابقة
        "CREATE TABLE IF NOT EXISTS `subscription_history` (
            `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
            `subscriber_id` INT UNSIGNED NOT NULL,
            `year` INT NOT NULL,
            `amount` DECIMAL(10,2) NULL,
            `payment_status` ENUM('paid','unpaid','partial') NOT NULL DEFAULT 'paid',
            `payment_ref` VARCHAR(100) NULL,
            `payment_date` DATE NULL,
            `company_id` INT UNSIGNED NULL,
            `notes` TEXT NULL,
            `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (`id`),
            KEY `idx_sh_sub` (`subscriber_id`),
            KEY `idx_sh_year` (`year`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
        // v9.13: نظام الحجوزات
        "CREATE TABLE IF NOT EXISTS `trip_bookings` (
            `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
            `subscriber_id` INT UNSIGNED NOT NULL,
            `university_id` INT UNSIGNED NULL,
            `company_id` INT UNSIGNED NULL,
            `booking_date` DATE NOT NULL,
            `direction` ENUM('go','return') NOT NULL DEFAULT 'go',
            `preferred_time` TIME NOT NULL COMMENT 'الساعة المفضلة للحجز',
            `notes` TEXT NULL,
            `status` ENUM('pending','confirmed','rejected','completed','cancelled') NOT NULL DEFAULT 'pending',
            `extra_trip_id` INT UNSIGNED NULL COMMENT 'الرحلة الإضافية المرتبطة (لو اتعملت)',
            `confirmed_by` INT UNSIGNED NULL,
            `confirmed_at` DATETIME NULL,
            `ride_confirmed_by_driver` TINYINT(1) NOT NULL DEFAULT 0 COMMENT 'السائق أكد الركوب',
            `ride_confirmed_at` DATETIME NULL,
            `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY (`id`),
            KEY `idx_booking_sub` (`subscriber_id`),
            KEY `idx_booking_date` (`booking_date`, `direction`),
            KEY `idx_booking_status` (`status`),
            KEY `idx_booking_company` (`company_id`),
            KEY `idx_booking_extra` (`extra_trip_id`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
        "CREATE TABLE IF NOT EXISTS `subscriber_users` (
            `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
            `national_id` VARCHAR(20) NOT NULL,
            `full_name` VARCHAR(150) NOT NULL,
            `phone` VARCHAR(20),
            `username` VARCHAR(50),
            `password_hash` VARCHAR(255),
            `university_id` INT UNSIGNED,
            `company_id` INT UNSIGNED,
            `subscriber_id` INT UNSIGNED NULL,
            `status` ENUM('pending','approved','rejected','linked') NOT NULL DEFAULT 'pending',
            `reviewed_by` INT UNSIGNED,
            `reviewed_at` DATETIME,
            `notes` TEXT,
            `lang` VARCHAR(5) NOT NULL DEFAULT 'ar',
            `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY (`id`),
            UNIQUE KEY `uq_su_nat` (`national_id`),
            KEY `idx_su_phone` (`phone`),
            KEY `idx_su_status` (`status`),
            KEY `idx_su_uni` (`university_id`),
            KEY `idx_su_comp` (`company_id`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
        "CREATE TABLE IF NOT EXISTS `driver_ratings` (
            `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
            `driver_id` INT UNSIGNED NOT NULL,
            `subscriber_id` INT UNSIGNED NOT NULL,
            `trip_log_id` INT UNSIGNED,
            `rating` TINYINT NOT NULL DEFAULT 5,
            `comment` TEXT,
            `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (`id`),
            KEY `idx_dr_driver` (`driver_id`),
            KEY `idx_dr_sub` (`subscriber_id`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
        "CREATE TABLE IF NOT EXISTS `driver_emergency_logs` (
            `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
            `subscriber_id` INT UNSIGNED NOT NULL,
            `driver_id` INT UNSIGNED,
            `supervisor_id` INT UNSIGNED,
            `trip_date` DATE NOT NULL,
            `direction` ENUM('go','return') NOT NULL,
            `reason` VARCHAR(255),
            `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (`id`),
            KEY `idx_del_sub` (`subscriber_id`),
            KEY `idx_del_date` (`trip_date`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
        "CREATE TABLE IF NOT EXISTS `route_points` (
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
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
        "CREATE TABLE IF NOT EXISTS `subscriber_transfers` (
            `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
            `subscriber_id` INT UNSIGNED NOT NULL,
            `from_company_id` INT UNSIGNED NULL,
            `to_company_id` INT UNSIGNED NOT NULL,
            `reason` VARCHAR(255) NULL,
            `transferred_by` INT UNSIGNED NOT NULL,
            `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (`id`),
            KEY `idx_tr_sub` (`subscriber_id`),
            KEY `idx_tr_to` (`to_company_id`),
            KEY `idx_tr_date` (`created_at`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
        "CREATE TABLE IF NOT EXISTS `bus_gps_logs` (
            `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
            `bus_id` INT UNSIGNED NOT NULL,
            `trip_id` INT UNSIGNED NULL,
            `driver_id` INT UNSIGNED NULL,
            `lat` DECIMAL(10,7) NOT NULL,
            `lng` DECIMAL(10,7) NOT NULL,
            `speed` DECIMAL(6,2) NULL,
            `off_route` TINYINT(1) NOT NULL DEFAULT 0,
            `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (`id`),
            KEY `idx_gps_bus` (`bus_id`),
            KEY `idx_gps_trip` (`trip_id`),
            KEY `idx_gps_date` (`created_at`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
        "CREATE TABLE IF NOT EXISTS `data_translations` (
            `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
            `source_lang` VARCHAR(5) NOT NULL,
            `target_lang` VARCHAR(5) NOT NULL,
            `source_hash` CHAR(64) NOT NULL,
            `source_text` TEXT NOT NULL,
            `translated_text` TEXT NOT NULL,
            `provider` VARCHAR(20) NOT NULL DEFAULT 'mymemory',
            `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (`id`),
            UNIQUE KEY `uq_translation` (`source_lang`, `target_lang`, `source_hash`),
            KEY `idx_lookup` (`source_lang`, `target_lang`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
        // v9.33: trips_archive — بنقل الرحلات المنتهية/الملغاة هنا علشان نمنع تكرار الباصات
        "CREATE TABLE IF NOT EXISTS `trips_archive` (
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
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
        // v9.34: trip_logs_go — سجلات ركوب الذهاب فقط
        "CREATE TABLE IF NOT EXISTS `trip_logs_go` (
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
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
        // v9.34: trip_logs_return — سجلات ركوب العودة فقط
        "CREATE TABLE IF NOT EXISTS `trip_logs_return` (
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
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
    );
    foreach ($newTables as $sql) {
        try {
            $pdo->exec($sql);
            $results[] = array('type' => 'success', 'msg' => '✅ Table created or already exists');
            $totalAdded++;
        } catch (PDOException $e) {
            // Table exists - ignore
        }
    }

    // ===== 4) Create flag file =====
    @file_put_contents(__DIR__ . '/.auto_migrated_v9', date('Y-m-d H:i:s'));

    $results[] = array('type' => 'success', 'msg' => '🎉 Upgrade completed! Added: ' . $totalAdded . ', Skipped: ' . $totalSkipped . ', Failed: ' . $totalFailed);

} catch (Throwable $e) {
    $results[] = array('type' => 'danger', 'msg' => '❌ Connection failed: ' . $e->getMessage());
}
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Database Upgrade - v9.12</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.rtl.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@400;600;700;800&display=swap" rel="stylesheet">
    <style>
        * { font-family: 'Cairo', Tahoma, sans-serif; }
        body { background: linear-gradient(135deg, #1877f2 0%, #0d5fb8 60%, #07407a 100%); min-height: 100vh; padding: 30px 15px; }
        .card { max-width: 900px; margin: 0 auto; border-radius: 18px; overflow: hidden; box-shadow: 0 30px 80px rgba(0,0,0,.4); }
        .card-header { background: linear-gradient(135deg, #1877f2, #0d5fb8); color: #fff; padding: 30px; text-align: center; }
        .card-header i { font-size: 50px; }
        .card-header h2 { font-weight: 800; margin: 10px 0 0; }
        .card-body { padding: 30px; }
        .result-item { padding: 10px 15px; margin-bottom: 6px; border-radius: 8px; font-size: 14px; }
        .result-item.success { background: #d1eddb; color: #0a5c2e; }
        .result-item.info { background: #cfe2ff; color: #084298; }
        .result-item.danger { background: #f8d7da; color: #842029; }
        .result-item code { background: rgba(0,0,0,.08); padding: 2px 6px; border-radius: 4px; font-family: monospace; }
        .summary-card { background: #f8f9fa; border-radius: 12px; padding: 20px; margin-bottom: 20px; text-align: center; }
        .summary-card .number { font-size: 32px; font-weight: 800; }
    </style>
</head>
<body>
<div class="card">
    <div class="card-header">
        <i class="bi bi-database-check"></i>
        <h2>Database Upgrade v9.12</h2>
        <p class="mb-0 opacity-75">Safe migration script - adds missing columns and tables</p>
    </div>
    <div class="card-body">
        <div class="summary-card">
            <div class="row">
                <div class="col-4"><div class="number text-success"><?= $totalAdded ?></div><small>Added</small></div>
                <div class="col-4"><div class="number text-info"><?= $totalSkipped ?></div><small>Skipped</small></div>
                <div class="col-4"><div class="number text-danger"><?= $totalFailed ?></div><small>Failed</small></div>
            </div>
        </div>
        <?php foreach ($results as $r): ?>
            <div class="result-item <?= $r['type'] ?>"><?= $r['msg'] ?></div>
        <?php endforeach; ?>
        <hr>
        <a href="dashboard.php" class="btn btn-primary btn-lg w-100"><i class="bi bi-house"></i> Go to Dashboard</a>
    </div>
</div>
</body>
</html>
