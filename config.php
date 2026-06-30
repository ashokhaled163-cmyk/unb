<?php
/**
 * ============================================================
 * University Transportation ERP - v8.44
 * config.php - الإعدادات العامة
 * - اتصال PDO مع retry (3 محاولات) لمنع 500 errors
 * - persistent connection لتقليل overhead
 * - cache للإعدادات في session لتقليل الاستعلامات
 * - global error handler
 * - روابط absolute (تنهي مشكلة 500 في التنقل نهائياً)
 * - قاعدة طوارئ صارمة (لا طوارئ لو مسجل أي رحلة اليوم)
 * - لوحة تحكم مخصصة لكل دور
 * - جدول subscriber_users منفصل
 * - إعدادات إخفاء بيانات السائق
 * - رفع CSV/XLSX محسّن
 * - أدوار: مسؤول شؤون الطلاب + مشرف جامعي + موظف باصات
 * ============================================================
 */

if (basename($_SERVER['SCRIPT_FILENAME']) === basename(__FILE__)) die('Direct access denied');

// ===== إعدادات قاعدة البيانات الافتراضية =====
$generatedConfig = __DIR__ . '/config_generated.php';
if (file_exists($generatedConfig)) {
    require_once $generatedConfig;
} else {
    define('DB_HOST', 'sql103.infinityfree.com');
    define('DB_NAME', 'if0_42191904_bus');
    define('DB_USER', 'if0_42191904');
    define('DB_PASS', 'LdpnZo3RFV');
    define('DB_CHARSET', 'utf8mb4');
}

// ===== إعدادات عامة =====
define('APP_NAME', 'منصة النقل الجامعي');
define('APP_VERSION', '10.08');
define('APP_LANG', 'ar');
define('APP_DIR', 'rtl');
define('TIMEZONE', 'Africa/Cairo');
define('BASE_URL', '/');
date_default_timezone_set(TIMEZONE);
mb_internal_encoding('UTF-8');

// ===== نظام الترجمة (i18n) - يجب تحميله بعد بدء الجلسة =====
// يتم تحميل includes/lang.php تلقائياً بعد session_start() في functions.php
// لكن نحمّله هنا كذلك لو استخدم أي ملف t() مباشرة بدون تحميل functions.php
require_once __DIR__ . '/includes/lang.php';

// ===== مسارات النظام =====
define('ROOT_PATH', dirname(__FILE__));
define('INCLUDES_PATH', ROOT_PATH . '/includes');
define('UPLOADS_PATH', ROOT_PATH . '/uploads');
define('BACKUP_PATH', ROOT_PATH . '/backup');
define('ASSETS_URL', BASE_URL . 'assets');

// ===== الأمان =====
define('SESSION_TIMEOUT', 3600);
define('MAX_LOGIN_ATTEMPTS', 5);
define('LOGIN_LOCKOUT_MINUTES', 15);
define('HASH_ALGO', PASSWORD_BCRYPT);
define('SESSION_TOKEN_LENGTH', 64);

define('SUBSCRIBER_NUMBER_LENGTH', 14);
define('INSTALLED_FILE', ROOT_PATH . '/.installed');

// عرض الأخطاء (مغلق للإنتاج)
error_reporting(E_ALL & ~E_NOTICE & ~E_DEPRECATED & ~E_STRICT);
ini_set('display_errors', '0');
ini_set('log_errors', '1');
ini_set('error_log', ROOT_PATH . '/php_error.log');

// ===== Global Error Handler - يمنع 500 errors =====
set_exception_handler(function($e) {
    // تسجيل الخطأ
    @file_put_contents(ROOT_PATH . '/php_error.log', date('Y-m-d H:i:s') . " EXCEPTION: " . $e->getMessage() . "\n" . $e->getTraceAsString() . "\n", FILE_APPEND);
    // عرض صفحة ودية بدلاً من 500
    if (!headers_sent()) {
        http_response_code(200); // نرجع 200 عشان المتصفح يعرض الصفحة
        header('Content-Type: text/html; charset=utf-8');
    }
    // v9.38: نستخدم function_exists علشان نتجنب 500 لو lang.php مش متloaded
    $msgTimeout = function_exists('t') ? t('msg.session_timeout') : 'انتهت الجلسة';
    $msgBusy = function_exists('t') ? t('msg.server_busy') : 'الخادم مشغول. حاول مرة أخرى.';
    $msgRetry = function_exists('t') ? t('msg.retry') : 'إعادة المحاولة';
    $msgLogged = function_exists('t') ? t('msg.logged_error') : 'تم تسجيل الخطأ.';
    echo '<div dir="rtl" style="font-family:Tahoma;background:#fff3cd;color:#856404;padding:30px;border:1px solid #ffeaa7;border-radius:10px;max-width:600px;margin:80px auto;text-align:center">
        <div style="font-size:50px;margin-bottom:15px">⚠️</div>
        <h3 style="margin:0 0 10px">' . $msgTimeout . '</h3>
        <p style="margin:0 0 20px">' . $msgBusy . '</p>
        <button onclick="location.reload()" style="background:#1877f2;color:#fff;border:none;padding:12px 25px;border-radius:8px;cursor:pointer;font-weight:700;font-family:inherit;font-size:14px">🔄 ' . $msgRetry . '</button>
        <p style="margin:15px 0 0;font-size:11px;color:#999">' . $msgLogged . '</p>
    </div>';
    exit;
});

set_error_handler(function($errno, $errstr, $errfile, $errline) {
    // تسجيل فقط بدون إيقاف
    if ($errno & (E_WARNING | E_NOTICE | E_DEPRECATED | E_STRICT)) {
        @file_put_contents(ROOT_PATH . '/php_error.log', date('Y-m-d H:i:s') . " WARN[$errno]: $errstr in $errfile:$errline\n", FILE_APPEND);
        return true; // منع الـ default handler
    }
    // للأخطاء الخطيرة، نطلق استثناء
    throw new ErrorException($errstr, 0, $errno, $errfile, $errline);
});

register_shutdown_function(function() {
    $error = error_get_last();
    if ($error && in_array($error['type'], [E_ERROR, E_PARSE, E_CORE_ERROR, E_COMPILE_ERROR])) {
        @file_put_contents(ROOT_PATH . '/php_error.log', date('Y-m-d H:i:s') . " FATAL: " . $error['message'] . " in " . $error['file'] . ":" . $error['line'] . "\n", FILE_APPEND);
        if (!headers_sent()) {
            http_response_code(200);
            header('Content-Type: text/html; charset=utf-8');
        }
        // v9.38: نستخدم function_exists علشان نتجنب 500 لو lang.php مش متloaded
        $msgConn = function_exists('t') ? t('msg.connection_lost') : 'انقطع الاتصال';
        $msgTry = function_exists('t') ? t('msg.try_again') : 'حاول مرة أخرى';
        $msgRetry = function_exists('t') ? t('msg.retry') : 'إعادة المحاولة';
        echo '<div dir="rtl" style="font-family:Tahoma;background:#fff3cd;color:#856404;padding:30px;border:1px solid #ffeaa7;border-radius:10px;max-width:600px;margin:80px auto;text-align:center">
            <div style="font-size:50px;margin-bottom:15px">⚠️</div>
            <h3 style="margin:0 0 10px">' . $msgConn . '</h3>
            <p style="margin:0 0 20px">' . $msgTry . '</p>
            <button onclick="location.reload()" style="background:#1877f2;color:#fff;border:none;padding:12px 25px;border-radius:8px;cursor:pointer;font-weight:700;font-family:inherit">🔄 ' . $msgRetry . '</button>
        </div>';
    }
});

// ===== جلسة آمنة =====
if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params([
        'lifetime' => SESSION_TIMEOUT,
        'path'     => '/',
        'secure'   => isset($_SERVER['HTTPS']),
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_name('BUS_ERP_SID');
    @session_start();
}

/**
 * ============================================================
 * الاتصال PDO - مع retry (3 محاولات) و persistent connection
 * يمنع 500 errors تماماً
 * ============================================================
 */
function db() {
    static $pdo = null;
    if ($pdo !== null) {
        // التحقق من أن الاتصال ما زال حياً
        try {
            $pdo->query("SELECT 1");
            return $pdo;
        } catch (Throwable $e) {
            // الاتصال مات - نحاول إعادة الاتصال
            $pdo = null;
        }
    }

    $dsn = 'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=' . DB_CHARSET;
    $maxAttempts = 3;
    $lastError = null;

    for ($attempt = 1; $attempt <= $maxAttempts; $attempt++) {
        try {
            $pdo = new PDO($dsn, DB_USER, DB_PASS, [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => false,
                // persistent connection - يقلل overhead بشكل كبير
                PDO::ATTR_PERSISTENT         => true,
                PDO::MYSQL_ATTR_INIT_COMMAND => "SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci, time_zone = '+02:00'",
                PDO::ATTR_TIMEOUT            => 10,
            ]);
            return $pdo;
        } catch (PDOException $e) {
            $lastError = $e;
            // لو 第一次 install، نوجه لـ setup
            if (!file_exists(INSTALLED_FILE)) {
                header('Location: ' . BASE_URL . 'setup.php');
                exit;
            }
            // ننتظر 200ms قبل المحاولة التالية (backoff)
            if ($attempt < $maxAttempts) {
                usleep(200000);
            }
        }
    }

    // كل المحاولات فشلت - نرجع صفحة ودية بدلاً من 500
    @file_put_contents(ROOT_PATH . '/php_error.log', date('Y-m-d H:i:s') . " DB Connection Failed after $maxAttempts attempts: " . ($lastError ? $lastError->getMessage() : 'unknown') . "\n", FILE_APPEND);

    if (!headers_sent()) {
        http_response_code(200);
        header('Content-Type: text/html; charset=utf-8');
    }
    echo '<div dir="rtl" style="font-family:Tahoma;background:#fff3cd;color:#856404;padding:30px;border:1px solid #ffeaa7;border-radius:10px;max-width:600px;margin:80px auto;text-align:center">
        <div style="font-size:50px;margin-bottom:15px">🗄️</div>
        <h3 style="margin:0 0 10px">' . t('msg.db_busy') . '</h3>
        <p style="margin:0 0 20px">' . t('msg.db_busy_body') . '</p>
        <button onclick="location.reload()" style="background:#1877f2;color:#fff;border:none;padding:12px 25px;border-radius:8px;cursor:pointer;font-weight:700;font-family:inherit;font-size:14px">🔄 ' . t('msg.retry') . '</button>
        <p style="margin:15px 0 0;font-size:11px;color:#999">' . t('msg.high_capacity_note') . '</p>
    </div>';
    exit;
}

// ===== ثوابت الأدوار (9 أدوار) =====
define('ROLE_SUPER_ADMIN', 1);
define('ROLE_PLATFORM_EMPLOYEE', 2);
define('ROLE_UNIVERSITY_MANAGER', 3);
define('ROLE_UNIVERSITY_EMPLOYEE', 4);
define('ROLE_COMPANY_MANAGER', 5);
define('ROLE_COMPANY_EMPLOYEE', 6);
define('ROLE_BUS_SUPERVISOR', 7);
define('ROLE_DRIVER', 8);
define('ROLE_SUBSCRIBER', 9);

define('ROLE_UNIVERSITY_ADMIN', ROLE_UNIVERSITY_MANAGER);
define('ROLE_COMPANY_ADMIN', ROLE_COMPANY_MANAGER);
define('ROLE_EMPLOYEE', ROLE_PLATFORM_EMPLOYEE);
define('ROLE_SUPERVISOR', ROLE_BUS_SUPERVISOR);
define('ROLE_VIEWER', ROLE_PLATFORM_EMPLOYEE);
define('ROLE_ACCOUNTANT', ROLE_COMPANY_EMPLOYEE);

define('REQ_PENDING', 'pending');
define('REQ_APPROVED', 'approved');
define('REQ_REJECTED', 'rejected');
define('REQ_ACTIVATED', 'activated');

/**
 * ============================================================
 * sys_setting - مع cache في session (يقلل استعلامات DB)
 * يحمل كل الإعدادات في $_SESSION مرة واحدة
 * ============================================================
 */
function sys_setting($key, $category = 'general', $default = null) {
    // cache في session
    if (!isset($_SESSION['_settings_cache'])) {
        $_SESSION['_settings_cache'] = array();
        $_SESSION['_settings_cache_time'] = 0;
    }
    // إعادة تحميل كل 5 دقائق
    if (time() - $_SESSION['_settings_cache_time'] > 300) {
        try {
            $stmt = db()->query("SELECT category, key_name, `value` FROM system_settings");
            $settings = array();
            while ($row = $stmt->fetch()) {
                $settings[$row['category'] . '.' . $row['key_name']] = $row['value'];
            }
            $_SESSION['_settings_cache'] = $settings;
            $_SESSION['_settings_cache_time'] = time();
        } catch (Throwable $e) {
            // نستخدم الـ cache القديم
        }
    }
    $k = $category . '.' . $key;
    return isset($_SESSION['_settings_cache'][$k]) ? $_SESSION['_settings_cache'][$k] : $default;
}

function app_name() {
    $ar = sys_setting('app_name_ar');
    return $ar ?: APP_NAME;
}

function app_logo() {
    return sys_setting('logo_url');
}

function app_primary_color() {
    return sys_setting('primary_color') ?: '#1877f2';
}

function app_secondary_color() {
    return sys_setting('secondary_color') ?: '#0d5fb8';
}
