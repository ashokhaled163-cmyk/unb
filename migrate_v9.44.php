<?php
/**
 * migrate_v9.44.php - سكريبت ترقية مستقل
 * 
 * طريقة الاستخدام:
 * 1. ارفع هذا الملف على الاستضافة
 * 2. افتحه في المتصفح: https://your-site.com/migrate_v9.44.php
 * 3. هينشئ كل الجداول والأعمدة الناقصة
 * 4. احذف الملف بعد الانتهاء
 */
error_reporting(E_ALL);
ini_set('display_errors', '1');

require_once __DIR__ . '/config.php';

$pdo = db();
$results = array();
$errors = array();

echo "<html dir='rtl'><head><meta charset='UTF-8'><title>Migration v9.44</title>";
echo "<style>body{font-family:Tahoma;padding:20px;background:#f8f9fa}.ok{color:#198754}.err{color:#dc3545}.warn{color:#ffc107}table{border-collapse:collapse;width:100%}td,th{border:1px solid #ddd;padding:6px}th{background:#1877f2;color:#fff}</style>";
echo "</head><body><h2>🔧 Migration v9.44</h2><table><tr><th>#</th><th>النوع</th><th>التفاصيل</th></tr>";

$idx = 0;

// ===== 1) ALTER TABLE ADD COLUMN =====
$alterStatements = array(
    array('subscribers', 'username', "ADD COLUMN `username` VARCHAR(50) NULL"),
    array('subscribers', 'password_hash', "ADD COLUMN `password_hash` VARCHAR(255) NULL"),
    array('subscribers', 'is_activated', "ADD COLUMN `is_activated` TINYINT(1) NOT NULL DEFAULT 0"),
    array('subscribers', 'subscriber_type', "ADD COLUMN `subscriber_type` VARCHAR(20) NULL"),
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
    array('subscribers', 'photo_url_2', "ADD COLUMN `photo_url_2` VARCHAR(500) NULL"),
    array('subscribers', 'photo_url_3', "ADD COLUMN `photo_url_3` VARCHAR(500) NULL"),
    array('subscribers', 'profession', "ADD COLUMN `profession` VARCHAR(100) NULL"),
    array('subscribers', 'payment_ref', "ADD COLUMN `payment_ref` VARCHAR(100) NULL"),
    array('subscribers', 'payment_date', "ADD COLUMN `payment_date` DATE NULL"),
    array('subscribers', 'attachment_url', "ADD COLUMN `attachment_url` VARCHAR(500) NULL"),
    array('subscribers', 'locked_trip_id', "ADD COLUMN `locked_trip_id` INT UNSIGNED NULL"),
    array('subscribers', 'locked_trip_log_id', "ADD COLUMN `locked_trip_log_id` INT UNSIGNED NULL"),
    // trip_logs
    array('trip_logs', 'trip_number', "ADD COLUMN `trip_number` VARCHAR(20) NULL"),
    array('trip_logs', 'locked_to_trip', "ADD COLUMN `locked_to_trip` TINYINT(1) NOT NULL DEFAULT 0"),
    array('trip_logs', 'locked_until', "ADD COLUMN `locked_until` DATETIME NULL"),
    array('trip_logs', 'seat_number', "ADD COLUMN `seat_number` INT NULL"),
    array('trip_logs', 'registration_source', "ADD COLUMN `registration_source` VARCHAR(20) NULL DEFAULT 'driver'"),
    // trips
    array('trips', 'trip_number', "ADD COLUMN `trip_number` VARCHAR(20) NULL"),
    // users
    array('users', 'force_password_change', "ADD COLUMN `force_password_change` TINYINT(1) NOT NULL DEFAULT 0"),
    array('users', 'lang', "ADD COLUMN `lang` VARCHAR(5) NOT NULL DEFAULT 'ar'"),
    array('users', 'last_login', "ADD COLUMN `last_login` DATETIME NULL"),
    array('users', 'photo_url', "ADD COLUMN `photo_url` VARCHAR(255) NULL"),
    array('users', 'device_fingerprint', "ADD COLUMN `device_fingerprint` VARCHAR(64) NULL"),
    array('users', 'last_login_device', "ADD COLUMN `last_login_device` VARCHAR(255) NULL"),
    array('users', 'last_login_date', "ADD COLUMN `last_login_date` DATE NULL"),
    // subscriber_users
    array('subscriber_users', 'lang', "ADD COLUMN `lang` VARCHAR(5) NOT NULL DEFAULT 'ar'"),
    array('subscriber_users', 'device_fingerprint', "ADD COLUMN `device_fingerprint` VARCHAR(64) NULL"),
    array('subscriber_users', 'last_login_device', "ADD COLUMN `last_login_device` VARCHAR(255) NULL"),
    array('subscriber_users', 'last_login_date', "ADD COLUMN `last_login_date` DATE NULL"),
    array('subscriber_users', 'last_login_ip', "ADD COLUMN `last_login_ip` VARCHAR(45) NULL"),
    // visitor_requests
    array('visitor_requests', 'reviewed_by', "ADD COLUMN `reviewed_by` INT UNSIGNED NULL"),
    array('visitor_requests', 'reviewed_at', "ADD COLUMN `reviewed_at` DATETIME NULL"),
);

$dbName = DB_NAME;
foreach ($alterStatements as $alter) {
    list($table, $column, $sqlFragment) = $alter;
    $idx++;
    try {
        $checkStmt = $pdo->prepare("SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = ? AND TABLE_NAME = ? AND COLUMN_NAME = ?");
        $checkStmt->execute(array($dbName, $table, $column));
        $exists = (int)$checkStmt->fetchColumn();
        if ($exists > 0) {
            echo "<tr><td>$idx</td><td class='warn'>⚠️ skip</td><td>$table.$column — موجود بالفعل</td></tr>";
        } else {
            $pdo->exec("ALTER TABLE `$table` $sqlFragment");
            echo "<tr><td>$idx</td><td class='ok'>✅ added</td><td>$table.$column</td></tr>";
        }
    } catch (PDOException $e) {
        echo "<tr><td>$idx</td><td class='err'>❌ error</td><td>$table.$column — " . htmlspecialchars($e->getMessage()) . "</td></tr>";
    }
}

// ===== 2) CREATE TABLE IF NOT EXISTS =====
$newTables = array(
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
        PRIMARY KEY (`id`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

    "CREATE TABLE IF NOT EXISTS `trip_bookings` (
        `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
        `subscriber_id` INT UNSIGNED NOT NULL,
        `trip_id` INT UNSIGNED NULL,
        `booking_date` DATE NOT NULL,
        `preferred_time` VARCHAR(20),
        `direction` ENUM('go','return') NOT NULL DEFAULT 'go',
        `status` ENUM('pending','confirmed','cancelled','ride_done') NOT NULL DEFAULT 'pending',
        `ride_confirmed_by_driver` TINYINT(1) NOT NULL DEFAULT 0,
        `notes` TEXT,
        `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY (`id`)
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
        `device_fingerprint` VARCHAR(64) NULL,
        `last_login_device` VARCHAR(255) NULL,
        `last_login_date` DATE NULL,
        `last_login_ip` VARCHAR(45) NULL,
        `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
        `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        PRIMARY KEY (`id`),
        UNIQUE KEY `uq_su_nat` (`national_id`),
        KEY `idx_su_phone` (`phone`),
        KEY `idx_su_status` (`status`)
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
        PRIMARY KEY (`id`)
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
        UNIQUE KEY `uq_translation` (`source_lang`, `target_lang`, `source_hash`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

    // v9.33: trips_archive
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
        PRIMARY KEY (`id`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

    // v9.34: trip_logs_go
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
        UNIQUE KEY `uq_tlog_go_day` (`subscriber_id`,`log_date`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

    // v9.34: trip_logs_return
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
        UNIQUE KEY `uq_tlog_ret_day` (`subscriber_id`,`log_date`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
);

foreach ($newTables as $sql) {
    $idx++;
    try {
        $pdo->exec($sql);
        echo "<tr><td>$idx</td><td class='ok'>✅ table</td><td>تم إنشاء أو موجود بالفعل</td></tr>";
    } catch (PDOException $e) {
        echo "<tr><td>$idx</td><td class='err'>❌ error</td><td>" . htmlspecialchars($e->getMessage()) . "</td></tr>";
    }
}

// ===== 3) إدراج أنواع اشتراك جديدة =====
$idx++;
try {
    $pdo->exec("INSERT IGNORE INTO `subscription_types` (`name`,`display_name`,`duration_months`,`price`) VALUES
        ('daily','يومي',0,15),
        ('weekly','أسبوعي',0,80),
        ('monthly','شهري',1,300),
        ('half_year','نصف سنوي',6,1500),
        ('yearly','سنوي',12,2700)");
    echo "<tr><td>$idx</td><td class='ok'>✅ data</td><td>أنواع الاشتراك (يومي + أسبوعي + شهري + نصف سنوي + سنوي)</td></tr>";
} catch (PDOException $e) {
    echo "<tr><td>$idx</td><td class='warn'>⚠️ skip</td><td>أنواع الاشتراك — " . htmlspecialchars($e->getMessage()) . "</td></tr>";
}

// ===== 4) إعدادات نظامية جديدة =====
$idx++;
try {
    $pdo->exec("INSERT IGNORE INTO `system_settings` (`category`,`key_name`,`value`,`display_name`,`field_type`,`is_public`,`order_num`) VALUES
        ('driver_privacy', 'single_device_login', '0', 'منع فتح الحساب على جهازين في نفس الوقت', 'checkbox', 0, 30),
        ('driver_privacy', 'one_device_per_day', '0', 'منع الدخول من أكثر من جهاز في نفس اليوم', 'checkbox', 0, 31)");
    echo "<tr><td>$idx</td><td class='ok'>✅ settings</td><td>إعدادات الجهاز الواحد</td></tr>";
} catch (PDOException $e) {
    echo "<tr><td>$idx</td><td class='warn'>⚠️ skip</td><td>إعدادات — " . htmlspecialchars($e->getMessage()) . "</td></tr>";
}

// ===== 5) إنشاء flag file =====
$flagFile = __DIR__ . '/.migrated_v9_44.php';
@file_put_contents($flagFile, "<?php http_response_code(403); die('migrated'); // v9.44 " . date('Y-m-d H:i:s'));
$idx++;
echo "<tr><td>$idx</td><td class='ok'>✅ flag</td><td>flag file تم إنشاؤه</td></tr>";

echo "</table>";
echo "<div style='margin-top:20px;padding:15px;background:#d4edda;border-radius:8px'>";
echo "<h3>✅ تم الانتهاء! ($idx عملية)</h3>";
echo "<p>احذف هذا الملف الآن لأسباب أمنية.</p>";
echo "<p><a href='dashboard.php' style='background:#1877f2;color:#fff;padding:10px 20px;border-radius:8px;text-decoration:none'>الذهاب للوحة التحكم</a></p>";
echo "</div>";
echo "</body></html>";
