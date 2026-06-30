<?php
/**
 * migrate_v10.00.php — تنظيف سجلات trip_logs القديمة للزوار السريعين
 *
 * المشكلة في v9.67 و v9.69: كل الزوار السريعين كانوا بيتسجلوا بنفس subscriber_id
 *   (بسبب arithmetic overflow في (int)($digits . $visitorId))
 *   فالنظام كان بيشوفهم "زائر واحد" → "الزائر مسجل بالفعل في كرسي رقم 6"
 *
 * الحل في v10.00: useSubId = 50000000 + visitor_id (فريد لكل زائر)
 *
 * هذا الملف:
 *   1) يحذف سجلات trip_logs القديمة الخاطئة للزوار
 *   2) يعيد تعيين status الزوار السريعين من 'completed' لـ 'approved'
 *      عشان السائق يقدر يسجلهم من تاني بالـ ID الجديد الصحيح
 *
 * طريقة الاستخدام:
 *   1) ارفع الملف على الاستضافة
 *   2) افتحه في المتصفح: https://your-site.com/migrate_v10.00.php
 *   3) احذف الملف بعد الانتهاء
 */
error_reporting(E_ALL & ~E_NOTICE & ~E_WARNING);
ini_set('display_errors', '1');

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/includes/functions.php';

header('Content-Type: text/html; charset=utf-8');

echo '<!DOCTYPE html><html lang="ar" dir="rtl"><head><meta charset="UTF-8"><title>Migration v10.00</title>';
echo '<style>body{font-family:Cairo,Tahoma,sans-serif;background:#f0f2f5;padding:30px}.card{max-width:800px;margin:0 auto;background:#fff;border-radius:12px;padding:25px;box-shadow:0 4px 20px rgba(0,0,0,.1)}.ok{color:#198754;font-weight:bold}.err{color:#dc3545;font-weight:bold}.info{color:#1877f2}h2{color:#1877f2;border-bottom:2px solid #1877f2;padding-bottom:8px}li{margin:6px 0}pre{background:#f8f9fa;padding:10px;border-radius:6px;overflow:auto}</style>';
echo '</head><body><div class="card">';

echo '<h2><i class="bi bi-arrow-repeat"></i> Migration v10.00 — تنظيف سجلات الزوار</h2>';

try {
    $pdo = db();

    // 1) نحسب عدد السجلات الخاطئة
    echo '<h3>1) فحص السجلات الخاطئة...</h3>';
    echo '<ul>';

    // السجلات الخاطئة = كل trip_logs للزوار (verification_method LIKE 'visitor%')
    // اللي ليها subscriber_id > 90000000 (دي الأرقام الكبيرة اللي كانت بتنتهي من الـ arithmetic الخاطئ)
    $stmt = $pdo->query("SELECT COUNT(*) AS cnt FROM trip_logs WHERE verification_method LIKE 'visitor%' AND subscriber_id >= 100000000");
    $badCount = (int)$stmt->fetchColumn();
    echo "<li>عدد سجلات trip_logs الخاطئة (subscriber_id &gt;= 100M, visitor): <strong>$badCount</strong></li>";

    $stmt = $pdo->query("SELECT COUNT(*) AS cnt FROM trip_logs WHERE verification_method LIKE 'visitor%'");
    $totalVisitorLogs = (int)$stmt->fetchColumn();
    echo "<li>إجمالي سجلات trip_logs للزوار: <strong>$totalVisitorLogs</strong></li>";

    // 2) نعرض عينة من السجلات الخاطئة
    if ($badCount > 0) {
        echo '<li>عينة من السجلات الخاطئة:</li>';
        echo '<pre>';
        $sample = $pdo->query("SELECT id, subscriber_id, trip_id, log_date, verification_method, notes FROM trip_logs WHERE verification_method LIKE 'visitor%' AND subscriber_id >= 100000000 LIMIT 10")->fetchAll(PDO::FETCH_ASSOC);
        foreach ($sample as $row) {
            echo "  ID: {$row['id']} | subscriber_id: {$row['subscriber_id']} | trip_id: {$row['trip_id']} | date: {$row['log_date']} | method: {$row['verification_method']} | notes: {$row['notes']}\n";
        }
        echo '</pre>';
    }

    echo '</ul>';

    // 3) نحذف السجلات الخاطئة
    if ($badCount > 0) {
        echo '<h3>2) حذف السجلات الخاطئة...</h3>';
        $del = $pdo->exec("DELETE FROM trip_logs WHERE verification_method LIKE 'visitor%' AND subscriber_id >= 100000000");
        echo "<li class='ok'>تم حذف <strong>$del</strong> سجل خاطئ من trip_logs ✓</li>";
    } else {
        echo '<li class="ok">مفيش سجلات خاطئة — كله تمام ✓</li>';
    }

    // 4) نعيد تعيين status الزوار السريعين من "completed" لـ "approved"
    echo '<h3>3) إعادة تعيين حالة الزوار السريعين...</h3>';
    $updated = 0;
    try {
        $updated = (int)$pdo->exec("UPDATE visitor_requests SET status='approved' WHERE status='completed' AND visitor_type='quick'");
        echo "<li class='ok'>تم إعادة تعيين <strong>$updated</strong> زائر سريع من 'completed' لـ 'approved' ✓</li>";
    } catch (Throwable $e) {
        echo "<li class='info'>عمود visitor_type مش موجود — نتخطى الخطوة دي</li>";
    }

    // 5) نتأكد إن الأعمدة الجديدة موجودة
    echo '<h3>4) التأكد من الأعمدة الجديدة...</h3>';
    $columns_to_check = array(
        array('visitor_requests', 'visitor_type'),
        array('visitor_requests', 'temp_visitor_id'),
        array('visitor_requests', 'reviewed_by'),
        array('visitor_requests', 'reviewed_at'),
        array('subscriber_users', 'user_type'),
        array('subscriber_users', 'selfie_url'),
        array('subscriber_users', 'target_university_id'),
        array('subscriber_users', 'subscriber_id'),
    );

    foreach ($columns_to_check as $col) {
        list($table, $column) = $col;
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = ? AND TABLE_NAME = ? AND COLUMN_NAME = ?");
        $stmt->execute(array(DB_NAME, $table, $column));
        $exists = (int)$stmt->fetchColumn() > 0;
        if ($exists) {
            echo "<li class='ok'>✓ $table.$column موجود</li>";
        } else {
            echo "<li class='err'>✗ $table.$column غير موجود — auto_migrate هيضيفه</li>";
        }
    }

    echo '<h3 class="ok">✓ تم الانتهاء بنجاح!</h3>';
    echo '<div class="info"><strong>الخطوة الأخيرة:</strong> احذف هذا الملف (migrate_v10.00.php) من الاستضافة الآن.</div>';

} catch (Throwable $e) {
    echo '<div class="err"><strong>خطأ:</strong> ' . htmlspecialchars($e->getMessage()) . '</div>';
}

echo '</div></body></html>';
