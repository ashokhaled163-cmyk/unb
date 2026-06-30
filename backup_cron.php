<?php
/**
 * backup_cron.php - v9.42
 * سكريبت نسخ احتياطي مجدول — يشتغل من cron job
 *
 * الاستخدام في cPanel cron:
 * 0 2 * * * php -f /home/USERNAME/public_html/backup_cron.php
 *
 * بينشئ نسخة SQL + بيحفظها في uploads/backups/ + بيحاول رفعها على Cloudinary
 */
error_reporting(E_ALL & ~E_NOTICE & ~E_WARNING);
ini_set('display_errors', '0');
ini_set('max_execution_time', 300); // 5 دقايق

define('CRON_MODE', true);

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/includes/functions.php';

$log = function($msg) {
    echo date('Y-m-d H:i:s') . " — " . $msg . "\n";
};

$log("Starting backup...");

try {
    $tables = array();
    $stmt = db()->query("SHOW TABLES");
    while ($row = $stmt->fetch(PDO::FETCH_NUM)) {
        $tables[] = $row[0];
    }
    $log("Found " . count($tables) . " tables");

    $sql = "-- Cron Backup: " . date('Y-m-d H:i:s') . "\n";
    $sql .= "-- Database: " . DB_NAME . "\n";
    $sql .= "-- Version: " . APP_VERSION . "\n\n";
    $sql .= "SET FOREIGN_KEY_CHECKS=0;\nSET SQL_MODE=\"\";\nSET NAMES utf8mb4;\n\n";

    foreach ($tables as $table) {
        $sql .= "\n-- Table: $table\n";
        $sql .= "DROP TABLE IF EXISTS `$table`;\n";

        $createStmt = db()->query("SHOW CREATE TABLE `$table`");
        $createRow = $createStmt->fetch(PDO::FETCH_NUM);
        $sql .= $createRow[1] . ";\n\n";

        $rowsStmt = db()->query("SELECT * FROM `$table`");
        $rows = $rowsStmt->fetchAll(PDO::FETCH_ASSOC);
        if (count($rows) > 0) {
            $sql .= "INSERT INTO `$table` VALUES";
            $values = array();
            foreach ($rows as $row) {
                $vals = array();
                foreach ($row as $val) {
                    if (is_null($val)) $vals[] = 'NULL';
                    else $vals[] = "'" . addslashes($val) . "'";
                }
                $values[] = "(" . implode(',', $vals) . ")";
            }
            $chunks = array_chunk($values, 500);
            foreach ($chunks as $chunk) {
                $sql .= "\n" . implode(",\n", $chunk) . ";";
            }
            $sql .= "\n\n";
        }
    }
    $sql .= "SET FOREIGN_KEY_CHECKS=1;\n";

    $filename = 'backup_' . DB_NAME . '_' . date('Y-m-d_His') . '.sql';
    $backupDir = __DIR__ . '/uploads/backups/';
    if (!is_dir($backupDir)) @mkdir($backupDir, 0755, true);

    $filepath = $backupDir . $filename;
    file_put_contents($filepath, $sql);
    $fileSize = filesize($filepath);
    $log("Backup created: $filename (" . number_format($fileSize / 1024, 1) . " KB)");

    // حذف النسخ الأقدم من 30 يوم
    $deleted = 0;
    $files = glob($backupDir . 'backup_*.sql');
    foreach ($files as $oldFile) {
        if (filemtime($oldFile) < time() - 30 * 86400) {
            @unlink($oldFile);
            $deleted++;
        }
    }
    if ($deleted > 0) $log("Deleted $deleted old backups (>30 days)");

    $log("Backup completed successfully!");
    exit(0);
} catch (Throwable $e) {
    $log("ERROR: " . $e->getMessage());
    exit(1);
}
