<?php
/**
 * migrate_v9.45.php - سكريبت ترقية مستقل
 * افتحه في المتصفح: https://your-site.com/migrate_v9.45.php
 */
error_reporting(E_ALL);
ini_set('display_errors', '1');

require_once __DIR__ . '/config.php';

$pdo = db();
$dbName = DB_NAME;

echo "<html dir='rtl'><head><meta charset='UTF-8'><title>Migration v9.45</title>";
echo "<style>body{font-family:Tahoma;padding:20px;background:#f8f9fa}.ok{color:#198754}.err{color:#dc3545}.warn{color:#ffc107}table{border-collapse:collapse;width:100%}td,th{border:1px solid #ddd;padding:6px}th{background:#1877f2;color:#fff}</style>";
echo "</head><body><h2>Migration v9.45</h2><table><tr><th>#</th><th>Type</th><th>Details</th></tr>";

$idx = 0;

function addCol($pdo, $dbName, $table, $column, $sql) {
    global $idx;
    $idx++;
    try {
        $check = $pdo->prepare("SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = ? AND TABLE_NAME = ? AND COLUMN_NAME = ?");
        $check->execute(array($dbName, $table, $column));
        if ((int)$check->fetchColumn() > 0) {
            echo "<tr><td>$idx</td><td class='warn'>skip</td><td>$table.$column exists</td></tr>";
            return;
        }
        $pdo->exec("ALTER TABLE `$table` $sql");
        echo "<tr><td>$idx</td><td class='ok'>ok</td><td>Added $table.$column</td></tr>";
    } catch (Throwable $e) {
        echo "<tr><td>$idx</td><td class='err'>err</td><td>$table.$column: " . htmlspecialchars($e->getMessage()) . "</td></tr>";
    }
}

function makeTable($pdo, $sql, $name) {
    global $idx;
    $idx++;
    try {
        $pdo->exec($sql);
        echo "<tr><td>$idx</td><td class='ok'>table</td><td>$name created or exists</td></tr>";
    } catch (Throwable $e) {
        echo "<tr><td>$idx</td><td class='err'>err</td><td>$name: " . htmlspecialchars($e->getMessage()) . "</td></tr>";
    }
}

// Columns
addCol($pdo, $dbName, 'subscribers', 'username', "ADD COLUMN `username` VARCHAR(50) NULL");
addCol($pdo, $dbName, 'subscribers', 'password_hash', "ADD COLUMN `password_hash` VARCHAR(255) NULL");
addCol($pdo, $dbName, 'subscribers', 'is_activated', "ADD COLUMN `is_activated` TINYINT(1) NOT NULL DEFAULT 0");
addCol($pdo, $dbName, 'subscribers', 'subscriber_type', "ADD COLUMN `subscriber_type` VARCHAR(20) NULL");
addCol($pdo, $dbName, 'subscribers', 'route_name', "ADD COLUMN `route_name` VARCHAR(100) NULL");
addCol($pdo, $dbName, 'subscribers', 'route_id', "ADD COLUMN `route_id` INT UNSIGNED NULL");
addCol($pdo, $dbName, 'subscribers', 'pickup_point', "ADD COLUMN `pickup_point` VARCHAR(150) NULL");
addCol($pdo, $dbName, 'subscribers', 'subscription_type_name', "ADD COLUMN `subscription_type_name` VARCHAR(50) NULL");
addCol($pdo, $dbName, 'subscribers', 'subscription_amount', "ADD COLUMN `subscription_amount` DECIMAL(10,2) NULL");
addCol($pdo, $dbName, 'subscribers', 'subscription_status', "ADD COLUMN `subscription_status` VARCHAR(20) NULL DEFAULT 'نشط'");
addCol($pdo, $dbName, 'subscribers', 'subscription_start', "ADD COLUMN `subscription_start` DATE NULL");
addCol($pdo, $dbName, 'subscribers', 'subscription_end', "ADD COLUMN `subscription_end` DATE NULL");
addCol($pdo, $dbName, 'subscribers', 'remaining_days', "ADD COLUMN `remaining_days` INT NULL");
addCol($pdo, $dbName, 'subscribers', 'id_card_url', "ADD COLUMN `id_card_url` VARCHAR(500) NULL");
addCol($pdo, $dbName, 'subscribers', 'notes', "ADD COLUMN `notes` TEXT NULL");
addCol($pdo, $dbName, 'subscribers', 'emergency_quota', "ADD COLUMN `emergency_quota` INT NOT NULL DEFAULT 6");
addCol($pdo, $dbName, 'subscribers', 'emergency_used', "ADD COLUMN `emergency_used` INT NOT NULL DEFAULT 0");
addCol($pdo, $dbName, 'subscribers', 'photo_locked', "ADD COLUMN `photo_locked` TINYINT(1) NOT NULL DEFAULT 0");
addCol($pdo, $dbName, 'subscribers', 'photo_change_requested', "ADD COLUMN `photo_change_requested` TINYINT(1) NOT NULL DEFAULT 0");
addCol($pdo, $dbName, 'subscribers', 'photo_uploaded_at', "ADD COLUMN `photo_uploaded_at` DATETIME NULL");
addCol($pdo, $dbName, 'subscribers', 'photo_change_url', "ADD COLUMN `photo_change_url` VARCHAR(500) NULL");
addCol($pdo, $dbName, 'subscribers', 'photo_year_locked', "ADD COLUMN `photo_year_locked` VARCHAR(4) NULL");
addCol($pdo, $dbName, 'subscribers', 'pickup_station_id', "ADD COLUMN `pickup_station_id` INT UNSIGNED NULL");
addCol($pdo, $dbName, 'subscribers', 'hide_personal_data', "ADD COLUMN `hide_personal_data` TINYINT(1) NOT NULL DEFAULT 0");
addCol($pdo, $dbName, 'subscribers', 'activated_at', "ADD COLUMN `activated_at` DATETIME NULL");
addCol($pdo, $dbName, 'subscribers', 'activated_by', "ADD COLUMN `activated_by` INT UNSIGNED NULL");
addCol($pdo, $dbName, 'subscribers', 'force_password_change', "ADD COLUMN `force_password_change` TINYINT(1) NOT NULL DEFAULT 0");
addCol($pdo, $dbName, 'subscribers', 'address', "ADD COLUMN `address` VARCHAR(255) NULL");
addCol($pdo, $dbName, 'subscribers', 'photo_url_2', "ADD COLUMN `photo_url_2` VARCHAR(500) NULL");
addCol($pdo, $dbName, 'subscribers', 'photo_url_3', "ADD COLUMN `photo_url_3` VARCHAR(500) NULL");
addCol($pdo, $dbName, 'subscribers', 'profession', "ADD COLUMN `profession` VARCHAR(100) NULL");
addCol($pdo, $dbName, 'subscribers', 'payment_ref', "ADD COLUMN `payment_ref` VARCHAR(100) NULL");
addCol($pdo, $dbName, 'subscribers', 'payment_date', "ADD COLUMN `payment_date` DATE NULL");
addCol($pdo, $dbName, 'subscribers', 'attachment_url', "ADD COLUMN `attachment_url` VARCHAR(500) NULL");
addCol($pdo, $dbName, 'subscribers', 'locked_trip_id', "ADD COLUMN `locked_trip_id` INT UNSIGNED NULL");
addCol($pdo, $dbName, 'subscribers', 'locked_trip_log_id', "ADD COLUMN `locked_trip_log_id` INT UNSIGNED NULL");
addCol($pdo, $dbName, 'trip_logs', 'trip_number', "ADD COLUMN `trip_number` VARCHAR(20) NULL");
addCol($pdo, $dbName, 'trip_logs', 'locked_to_trip', "ADD COLUMN `locked_to_trip` TINYINT(1) NOT NULL DEFAULT 0");
addCol($pdo, $dbName, 'trip_logs', 'locked_until', "ADD COLUMN `locked_until` DATETIME NULL");
addCol($pdo, $dbName, 'trip_logs', 'seat_number', "ADD COLUMN `seat_number` INT NULL");
addCol($pdo, $dbName, 'trip_logs', 'registration_source', "ADD COLUMN `registration_source` VARCHAR(20) NULL DEFAULT 'driver'");
addCol($pdo, $dbName, 'trips', 'trip_number', "ADD COLUMN `trip_number` VARCHAR(20) NULL");
addCol($pdo, $dbName, 'users', 'force_password_change', "ADD COLUMN `force_password_change` TINYINT(1) NOT NULL DEFAULT 0");
addCol($pdo, $dbName, 'users', 'lang', "ADD COLUMN `lang` VARCHAR(5) NOT NULL DEFAULT 'ar'");
addCol($pdo, $dbName, 'users', 'last_login', "ADD COLUMN `last_login` DATETIME NULL");
addCol($pdo, $dbName, 'users', 'photo_url', "ADD COLUMN `photo_url` VARCHAR(255) NULL");
addCol($pdo, $dbName, 'users', 'device_fingerprint', "ADD COLUMN `device_fingerprint` VARCHAR(64) NULL");
addCol($pdo, $dbName, 'users', 'last_login_device', "ADD COLUMN `last_login_device` VARCHAR(255) NULL");
addCol($pdo, $dbName, 'users', 'last_login_date', "ADD COLUMN `last_login_date` DATE NULL");
addCol($pdo, $dbName, 'subscriber_users', 'lang', "ADD COLUMN `lang` VARCHAR(5) NOT NULL DEFAULT 'ar'");
addCol($pdo, $dbName, 'subscriber_users', 'device_fingerprint', "ADD COLUMN `device_fingerprint` VARCHAR(64) NULL");
addCol($pdo, $dbName, 'subscriber_users', 'last_login_device', "ADD COLUMN `last_login_device` VARCHAR(255) NULL");
addCol($pdo, $dbName, 'subscriber_users', 'last_login_date', "ADD COLUMN `last_login_date` DATE NULL");
addCol($pdo, $dbName, 'subscriber_users', 'last_login_ip', "ADD COLUMN `last_login_ip` VARCHAR(45) NULL");
addCol($pdo, $dbName, 'visitor_requests', 'reviewed_by', "ADD COLUMN `reviewed_by` INT UNSIGNED NULL");
addCol($pdo, $dbName, 'visitor_requests', 'reviewed_at', "ADD COLUMN `reviewed_at` DATETIME NULL");
// v9.45 new columns
addCol($pdo, $dbName, 'subscriber_users', 'user_type', "ADD COLUMN `user_type` VARCHAR(20) NOT NULL DEFAULT 'subscriber'");
addCol($pdo, $dbName, 'subscriber_users', 'selfie_url', "ADD COLUMN `selfie_url` VARCHAR(500) NULL");
addCol($pdo, $dbName, 'subscriber_users', 'target_university_id', "ADD COLUMN `target_university_id` INT UNSIGNED NULL");

// Tables
makeTable($pdo, "CREATE TABLE IF NOT EXISTS `subscription_history` (`id` INT UNSIGNED NOT NULL AUTO_INCREMENT, `subscriber_id` INT UNSIGNED NOT NULL, `year` INT NOT NULL, `amount` DECIMAL(10,2) NULL, `payment_status` ENUM('paid','unpaid','partial') NOT NULL DEFAULT 'paid', `payment_ref` VARCHAR(100) NULL, `payment_date` DATE NULL, `company_id` INT UNSIGNED NULL, `notes` TEXT, `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP, PRIMARY KEY (`id`)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci", "subscription_history");

makeTable($pdo, "CREATE TABLE IF NOT EXISTS `trip_bookings` (`id` INT UNSIGNED NOT NULL AUTO_INCREMENT, `subscriber_id` INT UNSIGNED NOT NULL, `trip_id` INT UNSIGNED NULL, `booking_date` DATE NOT NULL, `preferred_time` VARCHAR(20), `direction` ENUM('go','return') NOT NULL DEFAULT 'go', `status` ENUM('pending','confirmed','cancelled','ride_done') NOT NULL DEFAULT 'pending', `ride_confirmed_by_driver` TINYINT(1) NOT NULL DEFAULT 0, `notes` TEXT, `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP, PRIMARY KEY (`id`)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci", "trip_bookings");

makeTable($pdo, "CREATE TABLE IF NOT EXISTS `subscriber_users` (`id` INT UNSIGNED NOT NULL AUTO_INCREMENT, `national_id` VARCHAR(20) NOT NULL, `full_name` VARCHAR(150) NOT NULL, `phone` VARCHAR(20), `username` VARCHAR(50), `password_hash` VARCHAR(255), `university_id` INT UNSIGNED, `company_id` INT UNSIGNED, `subscriber_id` INT UNSIGNED NULL, `status` ENUM('pending','approved','rejected','linked') NOT NULL DEFAULT 'pending', `user_type` VARCHAR(20) NOT NULL DEFAULT 'subscriber', `selfie_url` VARCHAR(500) NULL, `target_university_id` INT UNSIGNED NULL, `reviewed_by` INT UNSIGNED, `reviewed_at` DATETIME, `notes` TEXT, `lang` VARCHAR(5) NOT NULL DEFAULT 'ar', `device_fingerprint` VARCHAR(64) NULL, `last_login_device` VARCHAR(255) NULL, `last_login_date` DATE NULL, `last_login_ip` VARCHAR(45) NULL, `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP, `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP, PRIMARY KEY (`id`), UNIQUE KEY `uq_su_nat` (`national_id`), KEY `idx_su_phone` (`phone`), KEY `idx_su_status` (`status`)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci", "subscriber_users");

makeTable($pdo, "CREATE TABLE IF NOT EXISTS `driver_emergency_logs` (`id` INT UNSIGNED NOT NULL AUTO_INCREMENT, `subscriber_id` INT UNSIGNED NOT NULL, `driver_id` INT UNSIGNED, `supervisor_id` INT UNSIGNED, `trip_date` DATE NOT NULL, `direction` ENUM('go','return') NOT NULL, `reason` VARCHAR(255), `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP, PRIMARY KEY (`id`)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci", "driver_emergency_logs");

makeTable($pdo, "CREATE TABLE IF NOT EXISTS `data_translations` (`id` INT UNSIGNED NOT NULL AUTO_INCREMENT, `source_lang` VARCHAR(5) NOT NULL, `target_lang` VARCHAR(5) NOT NULL, `source_hash` CHAR(64) NOT NULL, `source_text` TEXT NOT NULL, `translated_text` TEXT NOT NULL, `provider` VARCHAR(20) NOT NULL DEFAULT 'mymemory', `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP, PRIMARY KEY (`id`), UNIQUE KEY `uq_translation` (`source_lang`, `target_lang`, `source_hash`)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci", "data_translations");

makeTable($pdo, "CREATE TABLE IF NOT EXISTS `trips_archive` (`id` INT UNSIGNED NOT NULL AUTO_INCREMENT, `original_trip_id` INT UNSIGNED NOT NULL, `route_id` INT UNSIGNED NULL, `bus_id` INT UNSIGNED NULL, `driver_id` INT UNSIGNED NULL, `supervisor_id` INT UNSIGNED NULL, `university_id` INT UNSIGNED NULL, `company_id` INT UNSIGNED NULL, `trip_date` DATE NOT NULL, `departure_time` TIME NULL, `arrival_time` TIME NULL, `passenger_count` INT UNSIGNED NOT NULL DEFAULT 0, `final_status` ENUM('completed','cancelled') NOT NULL DEFAULT 'completed', `trip_number` VARCHAR(20) NULL, `direction` ENUM('go','return') NOT NULL DEFAULT 'go', `route_name` VARCHAR(150) NULL, `bus_number` VARCHAR(50) NULL, `plate_number` VARCHAR(50) NULL, `driver_name` VARCHAR(150) NULL, `supervisor_name` VARCHAR(150) NULL, `archived_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP, `archived_by` INT UNSIGNED NULL, `notes` TEXT, PRIMARY KEY (`id`)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci", "trips_archive");

makeTable($pdo, "CREATE TABLE IF NOT EXISTS `trip_logs_go` (`id` INT UNSIGNED NOT NULL AUTO_INCREMENT, `subscriber_id` INT UNSIGNED NOT NULL, `trip_id` INT UNSIGNED NULL, `trip_number` VARCHAR(20) NULL, `log_date` DATE NOT NULL, `log_time` TIME NOT NULL, `bus_id` INT UNSIGNED NULL, `route_id` INT UNSIGNED NULL, `pickup_station_id` INT UNSIGNED NULL, `driver_id` INT UNSIGNED NULL, `supervisor_id` INT UNSIGNED NULL, `verified_by` INT UNSIGNED NULL, `verification_method` VARCHAR(30) DEFAULT 'search', `seat_number` INT NULL, `registration_source` VARCHAR(20) NULL DEFAULT 'driver', `locked_to_trip` TINYINT(1) NOT NULL DEFAULT 0, `notes` TEXT, `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP, PRIMARY KEY (`id`), UNIQUE KEY `uq_tlog_go_day` (`subscriber_id`,`log_date`)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci", "trip_logs_go");

makeTable($pdo, "CREATE TABLE IF NOT EXISTS `trip_logs_return` (`id` INT UNSIGNED NOT NULL AUTO_INCREMENT, `subscriber_id` INT UNSIGNED NOT NULL, `trip_id` INT UNSIGNED NULL, `trip_number` VARCHAR(20) NULL, `log_date` DATE NOT NULL, `log_time` TIME NOT NULL, `bus_id` INT UNSIGNED NULL, `route_id` INT UNSIGNED NULL, `pickup_station_id` INT UNSIGNED NULL, `driver_id` INT UNSIGNED NULL, `supervisor_id` INT UNSIGNED NULL, `verified_by` INT UNSIGNED NULL, `verification_method` VARCHAR(30) DEFAULT 'search', `seat_number` INT NULL, `registration_source` VARCHAR(20) NULL DEFAULT 'driver', `locked_to_trip` TINYINT(1) NOT NULL DEFAULT 0, `notes` TEXT, `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP, PRIMARY KEY (`id`), UNIQUE KEY `uq_tlog_ret_day` (`subscriber_id`,`log_date`)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci", "trip_logs_return");

makeTable($pdo, "CREATE TABLE IF NOT EXISTS `visitor_activities` (`id` INT UNSIGNED NOT NULL AUTO_INCREMENT, `visitor_user_id` INT UNSIGNED NOT NULL, `activity_type` VARCHAR(50) NOT NULL, `description` TEXT, `trip_id` INT UNSIGNED NULL, `trip_date` DATE NULL, `direction` ENUM('go','return') NULL, `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP, PRIMARY KEY (`id`)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci", "visitor_activities");

// Subscription types
$idx++;
try {
    $pdo->exec("INSERT IGNORE INTO `subscription_types` (`name`,`display_name`,`duration_months`,`price`) VALUES ('daily','يومي',0,15), ('weekly','أسبوعي',0,80), ('monthly','شهري',1,300), ('half_year','نصف سنوي',6,1500), ('yearly','سنوي',12,2700)");
    echo "<tr><td>$idx</td><td class='ok'>data</td><td>subscription_types</td></tr>";
} catch (Throwable $e) {
    echo "<tr><td>$idx</td><td class='warn'>skip</td><td>subscription_types</td></tr>";
}

// Settings
$idx++;
try {
    $pdo->exec("INSERT IGNORE INTO `system_settings` (`category`,`key_name`,`value`,`display_name`,`field_type`,`is_public`,`order_num`) VALUES ('driver_privacy','single_device_login','0','single device','checkbox',0,30), ('driver_privacy','one_device_per_day','0','one device per day','checkbox',0,31)");
    echo "<tr><td>$idx</td><td class='ok'>settings</td><td>system_settings</td></tr>";
} catch (Throwable $e) {
    echo "<tr><td>$idx</td><td class='warn'>skip</td><td>system_settings</td></tr>";
}

// Flag file
$idx++;
@file_put_contents(__DIR__ . '/.migrated_v9_45.php', "<?php http_response_code(403); die('migrated'); // v9.45");
echo "<tr><td>$idx</td><td class='ok'>flag</td><td>flag file created</td></tr>";

echo "</table>";
echo "<div style='margin-top:20px;padding:15px;background:#d4edda;border-radius:8px'>";
echo "<h3>Done! ($idx operations)</h3>";
echo "<p>Delete this file now.</p>";
echo "<p><a href='dashboard.php' style='background:#1877f2;color:#fff;padding:10px 20px;border-radius:8px;text-decoration:none'>Go to Dashboard</a></p>";
echo "</div></body></html>";
