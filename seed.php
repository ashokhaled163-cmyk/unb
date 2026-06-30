<?php
/**
 * ============================================================
 * seed.php - v3.3
 * أداة إضافة بيانات تجريبية بكميات كبيرة
 * + أداة حذف جماعي وإفراغ المنصة
 * للمدير العام فقط
 * ============================================================
 */
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/includes/functions.php';
require_login();
require_role([ROLE_SUPER_ADMIN]);
$user = current_user();
$page_title = t('seed.title');
$activePage = 'data_management';

$message = '';
$messageType = '';

/* ============================================================
 * معالجة العمليات
 * ============================================================ */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    try {
        $pdo = db();
        $pdo->beginTransaction();

        /* ===== 1. إضافة جامعات تجريبية ===== */
        if ($action === 'seed_universities') {
            $count = min(20, max(1, (int)$_POST['count']));
            $samples = [
                ['جامعة القاهرة', '01'],
                ['جامعة الإسكندرية', '02'],
                ['جامعة عين شمس', '03'],
                ['جامعة المنصورة', '04'],
                ['جامعة أسيوط', '05'],
                ['جامعة طنطا', '06'],
                ['جامعة الزقازيق', '07'],
                ['جامعة حلوان', '08'],
                ['جامعة المنيا', '09'],
                ['جامعة بنها', '10'],
                ['جامعة بورسعيد', '11'],
                ['جامعة كفر الشيخ', '12'],
                ['جامعة سوهاج', '13'],
                ['جامعة الفيوم', '14'],
                ['جامعة أسوان', '15'],
            ];
            $added = 0;
            foreach (array_slice($samples, 0, $count) as $s) {
                try {
                    $pdo->prepare("INSERT IGNORE INTO universities (name, code, phone, email, address, active) VALUES (?, ?, ?, ?, ?, 1)")
                        ->execute([$s[0], $s[1], '0' . rand(2, 9) . rand(10000000, 99999999), strtolower(str_replace([' ', 'ة'], ['_', 'ه'], $s[0])) . '@uni.edu.eg', 'مصر - ' . $s[0]]);
                    if ($pdo->lastInsertId()) $added++;
                } catch (Throwable $e) {}
            }
            $pdo->commit();
            $message = t('seed.flash_universities_added') . " $added " . t('seed.flash_universities_unit');
            $messageType = 'success';
        }

        /* ===== 2. إضافة شركات تجريبية ===== */
        elseif ($action === 'seed_companies') {
            $count = min(20, max(1, (int)$_POST['count']));
            $samples = [
                ['شركة النقل الجامعي الأولى', '01'],
                ['شركة الباصات المتحدة', '02'],
                ['شركة المسافر الذهبي', '03'],
                ['شركة الطريق الآمن', '04'],
                ['شركة النيل للنقل', '05'],
                ['شركة الأهرام للباصات', '06'],
                ['شركة دلتا للنقل', '07'],
                ['شركة الصحراء للنقل', '08'],
                ['شركة المستقبل للباصات', '09'],
                ['شركة الإسكندرية للنقل', '10'],
            ];
            $added = 0;
            foreach (array_slice($samples, 0, $count) as $s) {
                try {
                    $pdo->prepare("INSERT IGNORE INTO companies (name, code, contact_person, phone, email, address, active) VALUES (?, ?, ?, ?, ?, ?, 1)")
                        ->execute([$s[0], $s[1], 'مدير ' . $s[0], '0' . rand(10, 12) . rand(10000000, 99999999), 'info@' . strtolower(str_replace([' ', 'ة'], ['_', 'ه'], $s[0])) . '.com', 'مصر - القاهرة']);
                    if ($pdo->lastInsertId()) $added++;
                } catch (Throwable $e) {}
            }
            $pdo->commit();
            $message = t('seed.flash_universities_added') . " $added " . t('seed.flash_companies_unit');
            $messageType = 'success';
        }

        /* ===== 3. ربط جامعات بشركات عشوائياً ===== */
        elseif ($action === 'link_random') {
            $unis = $pdo->query("SELECT id FROM universities WHERE active = 1")->fetchAll();
            $comps = $pdo->query("SELECT id FROM companies WHERE active = 1")->fetchAll();
            $linked = 0;
            foreach ($unis as $u) {
                // كل جامعة تُربط بـ 1-3 شركات عشوائياً
                $numLinks = min(count($comps), rand(1, 3));
                shuffle($comps);
                foreach (array_slice($comps, 0, $numLinks) as $c) {
                    try {
                        $pdo->prepare("INSERT IGNORE INTO university_company_links (university_id, company_id) VALUES (?, ?)")
                            ->execute([$u['id'], $c['id']]);
                        $linked++;
                    } catch (Throwable $e) {}
                }
            }
            $pdo->commit();
            $message = "تم إنشاء $linked ربط بين الجامعات والشركات";
            $messageType = 'success';
        }

        /* ===== 4. إضافة سائقين تجريبيين ===== */
        elseif ($action === 'seed_drivers') {
            $count = min(100, max(1, (int)$_POST['count']));
            $companyId = (int)($_POST['company_id'] ?? 0);
            if (!$companyId) throw new Exception('اختر الشركة');

            $firstNames = ['محمد', 'أحمد', 'محمود', 'علي', 'حسن', 'إبراهيم', 'خالد', 'عمر', 'يوسف', 'كريم', 'طارق', 'وليد', 'سعيد', 'رامي', 'عماد', 'هاني', 'أيمن', 'فادي', 'مصطفى', 'إسلام'];
            $lastNames = ['عبدالله', 'محمد', 'أحمد', 'علي', 'حسن', 'سيد', 'إبراهيم', 'رمضان', 'فتحي', 'سمير', 'عبدالرحمن', 'كمال', 'زكي', 'فؤاد', 'سلامة', 'عطية', 'دياب', 'متولي', 'السيد', 'الشناوي'];

            $added = 0;
            for ($i = 0; $i < $count; $i++) {
                $name = $firstNames[array_rand($firstNames)] . ' ' . $lastNames[array_rand($lastNames)] . ' ' . $lastNames[array_rand($lastNames)];
                $phone = '01' . ['0', '1', '2', '5'][array_rand(['0', '1', '2', '5'])] . rand(10000000, 99999999);
                try {
                    $pdo->prepare("INSERT INTO drivers (company_id, name, phone, license_number, license_expiry, active) VALUES (?, ?, ?, ?, ?, 1)")
                        ->execute([$companyId, $name, $phone, 'رخصة-' . rand(100000, 999999), date('Y-m-d', strtotime('+' . rand(1, 5) . ' years'))]);
                    $added++;
                } catch (Throwable $e) {}
            }
            $pdo->commit();
            $message = "تم إضافة $added سائق بنجاح للشركة المختارة";
            $messageType = 'success';
        }

        /* ===== 5. إضافة باصات تجريبية ===== */
        elseif ($action === 'seed_buses') {
            $count = min(100, max(1, (int)$_POST['count']));
            $companyId = (int)($_POST['company_id'] ?? 0);
            if (!$companyId) throw new Exception('اختر الشركة');

            // جلب سائقي الشركة
            $stmt = $pdo->prepare("SELECT id FROM drivers WHERE company_id = ? AND active = 1");
            $stmt->execute([$companyId]);
            $drivers = $stmt->fetchAll();

            $added = 0;
            for ($i = 0; $i < $count; $i++) {
                $plate = 'أ ب ج ' . rand(1000, 9999);
                $busNumber = 'BUS-' . str_pad($companyId, 2, '0', STR_PAD_LEFT) . '-' . str_pad($i + 1, 3, '0', STR_PAD_LEFT);
                $capacity = [30, 45, 50, 60][array_rand([30, 45, 50, 60])];
                $driverId = $drivers ? $drivers[array_rand($drivers)]['id'] : null;
                try {
                    $pdo->prepare("INSERT INTO buses (company_id, plate_number, bus_number, model, capacity, driver_id, status, active) VALUES (?, ?, ?, ?, ?, ?, 'active', 1)")
                        ->execute([$companyId, $plate, $busNumber, 'Mercedes ' . rand(2018, 2024), $capacity, $driverId]);
                    $added++;
                } catch (Throwable $e) {}
            }
            $pdo->commit();
            $message = "تم إضافة $added باص بنجاح للشركة المختارة";
            $messageType = 'success';
        }

        /* ===== 6. إضافة مشتركين تجريبيين ===== */
        elseif ($action === 'seed_subscribers') {
            $count = min(500, max(1, (int)$_POST['count']));
            $uniId = (int)($_POST['university_id'] ?? 0);
            $compId = (int)($_POST['company_id'] ?? 0);
            if (!$uniId || !$compId) throw new Exception('اختر الجامعة والشركة');

            // جلب أنواع الاشتراك
            $subTypes = $pdo->query("SELECT id, name, display_name, duration_months, price FROM subscription_types WHERE active = 1")->fetchAll();
            if (!$subTypes) {
                // إنشاء أنواع افتراضية لو مش موجودة
                $pdo->exec("INSERT IGNORE INTO subscription_types (name, display_name, duration_months, price, active) VALUES ('monthly', 'شهري', 1, 300, 1), ('half_year', 'نصف سنوي', 6, 1500, 1), ('yearly', 'سنوي', 12, 2700, 1)");
                $subTypes = $pdo->query("SELECT id, name, display_name, duration_months, price FROM subscription_types WHERE active = 1")->fetchAll();
            }

            $firstNamesM = ['محمد', 'أحمد', 'محمود', 'علي', 'حسن', 'إبراهيم', 'خالد', 'عمر', 'يوسف', 'كريم', 'مصطفى', 'إسلام', 'عبدالله', 'زياد', 'آدم', 'لؤي', 'عمر', 'مازن', 'باسم', 'رامي'];
            $firstNamesF = ['سارة', 'فاطمة', 'مريم', 'آلاء', 'نور', 'هدى', 'رنا', 'دينا', 'مريم', 'إيمان', 'هبة', 'منى', 'ريم', 'ياسمين', 'ندى', 'أسماء', 'دعاء', 'شيماء', 'أمل', 'سهام'];
            $lastNames = ['محمد', 'أحمد', 'علي', 'حسن', 'إبراهيم', 'عبدالرحمن', 'سيد', 'مصطفى', 'خالد', 'عمر', 'يوسف', 'كمال', 'زكي', 'سمير', 'فتحي', 'رمضان', 'دياب', 'متولي', 'السيد', 'الشناوي'];
            $faculties = ['هندسة', 'طب', 'صيدلة', 'حاسبات', 'تجارة', 'حقوق', 'آداب', 'علوم', 'تربية', 'زراعة', 'بيطري', 'أسنان'];
            $levels = ['الأولى', 'الثانية', 'الثالثة', 'الرابعة', 'الخامسة'];
            $routes = ['المنصورة', 'دمياط', 'القاهرة', 'طنطا', 'الإسكندرية', 'الزقازيق', 'بنها', 'كفر الشيخ'];
            $pickupPoints = ['المشاية', 'الاستاد', 'الجامعة', 'محطة السكة', 'الكوبري', 'السوق', 'الميدان', 'المحطة'];

            $added = 0;
            $batchSize = 25;
            for ($i = 0; $i < $count; $i++) {
                // Commit كل batch
                if ($i > 0 && $i % $batchSize === 0) {
                    $pdo->commit();
                    $pdo->beginTransaction();
                }
                try {
                    $gender = (rand(0, 1) === 0) ? 'male' : 'female';
                    $firstName = ($gender === 'male') ? $firstNamesM[array_rand($firstNamesM)] : $firstNamesF[array_rand($firstNamesF)];
                    $name = $firstName . ' ' . $lastNames[array_rand($lastNames)] . ' ' . $lastNames[array_rand($lastNames)];
                    $phone = '01' . ['0', '1', '2', '5'][array_rand(['0', '1', '2', '5'])] . rand(10000000, 99999999);
                    $subType = $subTypes[array_rand($subTypes)];
                    $startDate = date('Y-m-d', strtotime('-' . rand(0, 200) . ' days'));
                    $endDate = date('Y-m-d', strtotime('+' . ($subType['duration_months'] * 30 - rand(0, 200)) . ' days'));
                    $subNumber = generateSubscriberNumber($uniId, $compId, $gender, rand(1, 12));
                    $hash = password_hash('123456', PASSWORD_BCRYPT);
                    $nationalId = '3' . rand(0, 9) . rand(10, 99) . rand(1, 12) . rand(1, 31) . rand(10000, 99999) . rand(0, 9);

                    $pdo->prepare("INSERT INTO subscribers
                        (subscriber_number, full_name, national_id, phone, username, password_hash, university_id, company_id, faculty, level, gender, birth_month, subscriber_type, route_name, pickup_point, subscription_type_name, subscription_amount, subscription_start, subscription_end, subscription_status, force_password_change, active, activated_at)
                        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 1, 1, NOW())")
                        ->execute([
                            $subNumber, $name, $nationalId, $phone, $phone, $hash,
                            $uniId, $compId,
                            $faculties[array_rand($faculties)],
                            $levels[array_rand($levels)],
                            $gender, rand(1, 12),
                            'طالب',
                            $routes[array_rand($routes)],
                            $pickupPoints[array_rand($pickupPoints)],
                            $subType['display_name'],
                            $subType['price'],
                            $startDate, $endDate,
                            'نشط'
                        ]);
                    $added++;
                } catch (Throwable $e) {}
            }
            $pdo->commit();
            $message = "تم إضافة $added مشترك بنجاح. كلمة المرور الافتراضية لكل المشتركين: <code>123456</code>";
            $messageType = 'success';
        }

        /* ===== 7. حذف جماعي ===== */
        elseif ($action === 'bulk_delete') {
            $target = $_POST['target'] ?? '';
            $confirmText = trim($_POST['confirm_text'] ?? '');
            if ($confirmText !== 'حذف') throw new Exception('اكتب "حذف" في حقل التأكيد');

            $deleted = 0;
            switch ($target) {
                case 'subscribers':
                    $deleted = (int)$pdo->query("SELECT COUNT(*) FROM subscribers")->fetchColumn();
                    $pdo->exec("DELETE FROM subscribers");
                    $pdo->exec("DELETE FROM custom_field_values WHERE entity = 'subscriber'");
                    $pdo->exec("DELETE FROM trip_logs");
                    $pdo->exec("DELETE FROM subscriptions");
                    $message = "تم حذف $deleted مشترك وجميع سجلاتهم";
                    break;
                case 'drivers':
                    $deleted = (int)$pdo->query("SELECT COUNT(*) FROM drivers")->fetchColumn();
                    $pdo->exec("DELETE FROM drivers");
                    $message = "تم حذف $deleted سائق";
                    break;
                case 'buses':
                    $deleted = (int)$pdo->query("SELECT COUNT(*) FROM buses")->fetchColumn();
                    $pdo->exec("DELETE FROM buses");
                    $message = "تم حذف $deleted باص";
                    break;
                case 'supervisors':
                    $deleted = (int)$pdo->query("SELECT COUNT(*) FROM supervisors")->fetchColumn();
                    $pdo->exec("DELETE FROM supervisors");
                    $message = "تم حذف $deleted مشرف";
                    break;
                case 'trips':
                    $deleted = (int)$pdo->query("SELECT COUNT(*) FROM trips")->fetchColumn();
                    $pdo->exec("DELETE FROM trips");
                    $pdo->exec("DELETE FROM trip_logs");
                    $message = "تم حذف $deleted رحلة وجميع سجلات الركوب";
                    break;
                case 'requests':
                    $deleted = (int)$pdo->query("SELECT COUNT(*) FROM subscription_requests")->fetchColumn();
                    $pdo->exec("DELETE FROM subscription_requests");
                    $message = "تم حذف $deleted طلب اشتراك";
                    break;
                case 'visitors':
                    $deleted = (int)$pdo->query("SELECT COUNT(*) FROM visitor_requests")->fetchColumn();
                    $pdo->exec("DELETE FROM visitor_requests");
                    $message = "تم حذف $deleted زائر";
                    break;
                case 'logs':
                    $pdo->exec("DELETE FROM trip_logs");
                    $pdo->exec("DELETE FROM activity_logs");
                    $pdo->exec("DELETE FROM login_logs");
                    $pdo->exec("DELETE FROM audit_logs WHERE created_at < DATE_SUB(NOW(), INTERVAL 1 DAY)");
                    $message = "تم حذف جميع السجلات (تم الاحتفاظ بسجلات اليوم)";
                    break;
                case 'all_data':
                    // حذف كل البيانات مع الاحتفاظ بالمستخدمين والإعدادات
                    $pdo->exec("DELETE FROM trip_logs");
                    $pdo->exec("DELETE FROM trips");
                    $pdo->exec("DELETE FROM subscribers");
                    $pdo->exec("DELETE FROM custom_field_values WHERE entity = 'subscriber'");
                    $pdo->exec("DELETE FROM subscriptions");
                    $pdo->exec("DELETE FROM subscription_requests");
                    $pdo->exec("DELETE FROM drivers");
                    $pdo->exec("DELETE FROM supervisors");
                    $pdo->exec("DELETE FROM buses");
                    $pdo->exec("DELETE FROM routes");
                    $pdo->exec("DELETE FROM stations");
                    $pdo->exec("DELETE FROM visitor_requests");
                    $pdo->exec("DELETE FROM extra_trip_requests");
                    $pdo->exec("DELETE FROM attendance_logs");
                    $pdo->exec("DELETE FROM payments");
                    $pdo->exec("DELETE FROM fines");
                    $pdo->exec("DELETE FROM complaints");
                    $pdo->exec("DELETE FROM notifications");
                    $pdo->exec("DELETE FROM announcements");
                    $pdo->exec("DELETE FROM activity_logs");
                    $pdo->exec("DELETE FROM login_logs");
                    $pdo->exec("DELETE FROM audit_logs WHERE created_at < NOW()");
                    $pdo->exec("DELETE FROM sync_queue");
                    $pdo->exec("DELETE FROM backup_logs");
                    $pdo->exec("DELETE FROM university_company_links");
                    $pdo->exec("DELETE FROM universities");
                    $pdo->exec("DELETE FROM companies");
                    $message = "تم إفراغ المنصة بالكامل (تم الاحتفاظ بحساب المدير والإعدادات فقط)";
                    break;
                default:
                    throw new Exception('اختر نوع البيانات للحذف');
            }
            $pdo->commit();
            $messageType = 'success';
            audit_log('bulk_delete', 'data', $message);
        }

        /* ===== 8. حذف مشتركين منتهيين ===== */
        elseif ($action === 'delete_expired') {
            $deleted = (int)$pdo->exec("DELETE FROM subscribers WHERE subscription_end < CURDATE() - INTERVAL 90 DAY AND active = 0");
            $pdo->commit();
            $message = "تم حذف $deleted مشترك منتهي (أكثر من 90 يوم من انتهاء الاشتراك ومعطّل)";
            $messageType = 'success';
        }

        /* ===== 9. إعادة تعيين كلمات المرور ===== */
        elseif ($action === 'reset_passwords') {
            $target = $_POST['target'] ?? 'subscribers';
            $newPass = $_POST['new_password'] ?? '123456';
            if (strlen($newPass) < 4) throw new Exception('كلمة المرور قصيرة جداً');
            $hash = password_hash($newPass, PASSWORD_BCRYPT);
            if ($target === 'subscribers') {
                $count = (int)$pdo->exec("UPDATE subscribers SET password_hash = " . $pdo->quote($hash) . ", force_password_change = 1");
            } elseif ($target === 'drivers') {
                // السائقين في جدول users (لو موجودين)
                $count = (int)$pdo->exec("UPDATE users SET password_hash = " . $pdo->quote($hash) . ", force_password_change = 1 WHERE role_id = 8");
            } else {
                $count = (int)$pdo->exec("UPDATE users SET password_hash = " . $pdo->quote($hash) . ", force_password_change = 1");
            }
            $pdo->commit();
            $message = "تم إعادة تعيين كلمات المرور لـ $count مستخدم. كلمة المرور الجديدة: <code>$newPass</code>";
            $messageType = 'success';
        }

    } catch (Throwable $e) {
        try { $pdo->rollBack(); } catch (Throwable $e2) {}
        $message = 'خطأ: ' . $e->getMessage();
        $messageType = 'danger';
    }
}

/* ============================================================
 * إحصائيات سريعة للعرض
 * ============================================================ */
$counts = array(
    'universities' => safe_count("SELECT COUNT(*) FROM universities"),
    'companies' => safe_count("SELECT COUNT(*) FROM companies"),
    'subscribers' => safe_count("SELECT COUNT(*) FROM subscribers"),
    'drivers' => safe_count("SELECT COUNT(*) FROM drivers"),
    'supervisors' => safe_count("SELECT COUNT(*) FROM supervisors"),
    'buses' => safe_count("SELECT COUNT(*) FROM buses"),
    'trips' => safe_count("SELECT COUNT(*) FROM trips"),
    'requests' => safe_count("SELECT COUNT(*) FROM subscription_requests"),
    'visitors' => safe_count("SELECT COUNT(*) FROM visitor_requests"),
    'trip_logs' => safe_count("SELECT COUNT(*) FROM trip_logs"),
    'users' => safe_count("SELECT COUNT(*) FROM users"),
    'notifications' => safe_count("SELECT COUNT(*) FROM notifications"),
);

$universities = safe_fetch_all("SELECT id, name, code FROM universities WHERE active = 1 ORDER BY name");
$companies = safe_fetch_all("SELECT id, name, code FROM companies WHERE active = 1 ORDER BY name");

include __DIR__ . '/includes/header.php';
?>
<div class="container-fluid py-4">
    <h3 class="mb-4"><i class="bi bi-database-gear"></i> <?= t('seed.title') ?></h3>

    <?php if ($message): ?>
    <div class="alert alert-<?= $messageType ?> alert-dismissible fade show">
        <i class="bi bi-<?= $messageType === 'success' ? 'check-circle' : 'exclamation-triangle' ?>"></i>
        <?= $message ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
    <?php endif; ?>

    <!-- إحصائيات سريعة -->
    <div class="card mb-4">
        <div class="card-header"><i class="bi bi-bar-chart"></i> <?= t('seed.stats_title') ?></div>
        <div class="card-body">
            <div class="row g-2">
                <?php
                $cards = [
                    ['universities', t('backup.table_universities'), 'building', '#1877f2'],
                    ['companies', t('backup.table_companies'), 'building-fill', '#0d5fb8'],
                    ['subscribers', t('backup.table_subscribers'), 'people', '#198754'],
                    ['drivers', t('backup.table_drivers'), 'person-badge', '#fd7e14'],
                    ['supervisors', t('backup.table_supervisors'), 'clipboard-check', '#6f42c1'],
                    ['buses', t('backup.table_buses'), 'truck', '#dc3545'],
                    ['trips', t('backup.table_trips'), 'calendar-week', '#20c997'],
                    ['requests', t('backup.table_subscription_requests'), 'inbox', '#ffc107'],
                    ['visitors', t('backup.table_visitors') ?? t('visitors.page_count_label'), 'person-plus', '#17a2b8'],
                    ['trip_logs', t('backup.table_trip_logs'), 'list-check', '#6610f2'],
                    ['users', t('backup.table_users'), 'people-fill', '#495057'],
                    ['notifications', t('backup.table_notifications'), 'bell', '#0dcaf0'],
                ];
                foreach ($cards as $c):
                ?>
                <div class="col-md-2 col-6">
                    <div class="border rounded p-2 text-center h-100">
                        <i class="bi bi-<?= $c[2] ?>" style="color:<?= $c[3] ?>;font-size:24px"></i>
                        <h5 class="mb-0 mt-1"><?= $counts[$c[0]] ?></h5>
                        <small class="text-muted"><?= $c[1] ?></small>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>

    <div class="row g-3">
        <!-- ===== إضافة بيانات تجريبية ===== -->
        <div class="col-lg-6">
            <div class="card border-success">
                <div class="card-header bg-success text-white"><i class="bi bi-plus-circle"></i> <?= t('seed.add_section_title') ?></div>
                <div class="card-body">

                    <!-- جامعات -->
                    <form method="POST" class="mb-3 border-bottom pb-3">
                        <input type="hidden" name="action" value="seed_universities">
                        <h6><i class="bi bi-building"></i> <?= t('seed.add_universities_h') ?></h6>
                        <p class="text-muted small"><?= t('seed.add_universities_p') ?></p>
                        <div class="input-group">
                            <span class="input-group-text"><?= t('seed.count_label') ?></span>
                            <input type="number" name="count" class="form-control" value="5" min="1" max="15">
                            <button class="btn btn-success" type="submit"><i class="bi bi-plus"></i> <?= t('seed.add_btn') ?></button>
                        </div>
                    </form>

                    <!-- شركات -->
                    <form method="POST" class="mb-3 border-bottom pb-3">
                        <input type="hidden" name="action" value="seed_companies">
                        <h6><i class="bi bi-building-fill"></i> <?= t('seed.add_companies_h') ?></h6>
                        <p class="text-muted small"><?= t('seed.add_companies_p') ?></p>
                        <div class="input-group">
                            <span class="input-group-text"><?= t('seed.count_label') ?></span>
                            <input type="number" name="count" class="form-control" value="3" min="1" max="10">
                            <button class="btn btn-success" type="submit"><i class="bi bi-plus"></i> <?= t('seed.add_btn') ?></button>
                        </div>
                    </form>

                    <!-- ربط عشوائي -->
                    <form method="POST" class="mb-3 border-bottom pb-3">
                        <input type="hidden" name="action" value="link_random">
                        <h6><i class="bi bi-diagram-3"></i> <?= t('seed.link_random_h') ?></h6>
                        <p class="text-muted small"><?= t('seed.link_random_p') ?></p>
                        <button class="btn btn-success w-100" type="submit"><i class="bi bi-link-45deg"></i> <?= t('seed.link_btn') ?></button>
                    </form>

                    <!-- سائقين -->
                    <form method="POST" class="mb-3 border-bottom pb-3">
                        <input type="hidden" name="action" value="seed_drivers">
                        <h6><i class="bi bi-person-badge"></i> <?= t('seed.add_drivers_h') ?></h6>
                        <div class="row g-2">
                            <div class="col-5">
                                <select name="company_id" class="form-select form-select-sm" required>
                                    <option value=""><?= t('seed.choose_company') ?></option>
                                    <?php foreach ($companies as $c): ?>
                                    <option value="<?= $c['id'] ?>"><?= sanitize($c['name']) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-4">
                                <input type="number" name="count" class="form-control form-control-sm" value="10" min="1" max="100" placeholder="<?= t('seed.count_label') ?>">
                            </div>
                            <div class="col-3">
                                <button class="btn btn-success btn-sm w-100" type="submit"><i class="bi bi-plus"></i> <?= t('seed.add_btn') ?></button>
                            </div>
                        </div>
                    </form>

                    <!-- باصات -->
                    <form method="POST" class="mb-3 border-bottom pb-3">
                        <input type="hidden" name="action" value="seed_buses">
                        <h6><i class="bi bi-truck"></i> <?= t('seed.add_buses_h') ?></h6>
                        <div class="row g-2">
                            <div class="col-5">
                                <select name="company_id" class="form-select form-select-sm" required>
                                    <option value=""><?= t('seed.choose_company') ?></option>
                                    <?php foreach ($companies as $c): ?>
                                    <option value="<?= $c['id'] ?>"><?= sanitize($c['name']) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-4">
                                <input type="number" name="count" class="form-control form-control-sm" value="5" min="1" max="100" placeholder="<?= t('seed.count_label') ?>">
                            </div>
                            <div class="col-3">
                                <button class="btn btn-success btn-sm w-100" type="submit"><i class="bi bi-plus"></i> <?= t('seed.add_btn') ?></button>
                            </div>
                        </div>
                    </form>

                    <!-- مشتركين -->
                    <form method="POST">
                        <input type="hidden" name="action" value="seed_subscribers">
                        <h6><i class="bi bi-people"></i> <?= t('seed.add_subscribers_h') ?></h6>
                        <p class="text-muted small"><?= t('seed.add_subscribers_p') ?> <code>123456</code></p>
                        <div class="row g-2 mb-2">
                            <div class="col-6">
                                <select name="university_id" class="form-select form-select-sm" required>
                                    <option value=""><?= t('seed.choose_university') ?></option>
                                    <?php foreach ($universities as $u): ?>
                                    <option value="<?= $u['id'] ?>"><?= sanitize($u['name']) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-6">
                                <select name="company_id" class="form-select form-select-sm" required>
                                    <option value=""><?= t('seed.choose_company') ?></option>
                                    <?php foreach ($companies as $c): ?>
                                    <option value="<?= $c['id'] ?>"><?= sanitize($c['name']) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>
                        <div class="input-group">
                            <span class="input-group-text"><?= t('seed.count_label') ?></span>
                            <input type="number" name="count" class="form-control" value="50" min="1" max="500">
                            <button class="btn btn-success" type="submit"><i class="bi bi-plus"></i> <?= t('seed.add_btn') ?></button>
                        </div>
                        <small class="text-muted"><?= t('seed.add_subscribers_hint') ?></small>
                    </form>
                </div>
            </div>
        </div>

        <!-- ===== حذف جماعي ===== -->
        <div class="col-lg-6">
            <div class="card border-danger">
                <div class="card-header bg-danger text-white"><i class="bi bi-trash"></i> <?= t('seed.delete_section_title') ?></div>
                <div class="card-body">
                    <div class="alert alert-warning">
                        <i class="bi bi-exclamation-triangle"></i>
                        <strong><?= t('seed.delete_warning') ?></strong> <?= t('seed.delete_warning_body') ?>
                    </div>

                    <form method="POST" class="mb-3" onsubmit="return confirmDelete(this)">
                        <input type="hidden" name="action" value="bulk_delete">
                        <h6><i class="bi bi-trash"></i> <?= t('seed.delete_target_h') ?></h6>
                        <div class="mb-2">
                            <select name="target" class="form-select form-select-sm" required>
                                <option value=""><?= t('seed.choose_target') ?></option>
                                <option value="subscribers"><?= t('seed.target_subscribers') ?> (<?= $counts['subscribers'] ?>)</option>
                                <option value="drivers"><?= t('seed.target_drivers') ?> (<?= $counts['drivers'] ?>)</option>
                                <option value="buses"><?= t('seed.target_buses') ?> (<?= $counts['buses'] ?>)</option>
                                <option value="supervisors"><?= t('seed.target_supervisors') ?> (<?= $counts['supervisors'] ?>)</option>
                                <option value="trips"><?= t('seed.target_trips') ?> (<?= $counts['trips'] ?>)</option>
                                <option value="requests"><?= t('seed.target_requests') ?> (<?= $counts['requests'] ?>)</option>
                                <option value="visitors"><?= t('seed.target_visitors') ?> (<?= $counts['visitors'] ?>)</option>
                                <option value="logs"><?= t('seed.target_logs') ?></option>
                                <option value="all_data"><?= t('seed.target_all_data') ?></option>
                            </select>
                        </div>
                        <div class="mb-2">
                            <label class="form-label small fw-bold"><?= t('seed.confirm_text_label') ?></label>
                            <input type="text" name="confirm_text" class="form-control form-control-sm" placeholder="<?= t('seed.confirm_text_ph') ?>" required pattern="حذف">
                        </div>
                        <button class="btn btn-danger w-100" type="submit"><i class="bi bi-trash"></i> <?= t('seed.delete_btn') ?></button>
                    </form>

                    <hr>

                    <form method="POST" class="mb-3" onsubmit="return confirm('<?= t('seed.delete_expired_confirm') ?>')">
                        <input type="hidden" name="action" value="delete_expired">
                        <h6><i class="bi bi-calendar-x"></i> <?= t('seed.delete_expired_h') ?></h6>
                        <p class="text-muted small"><?= t('seed.delete_expired_p') ?></p>
                        <button class="btn btn-warning w-100" type="submit"><i class="bi bi-trash"></i> <?= t('seed.delete_expired_btn') ?></button>
                    </form>

                    <hr>

                    <form method="POST" onsubmit="return confirm('<?= t('seed.reset_passwords_confirm') ?>')">
                        <input type="hidden" name="action" value="reset_passwords">
                        <h6><i class="bi bi-key"></i> <?= t('seed.reset_passwords_h') ?></h6>
                        <div class="row g-2 mb-2">
                            <div class="col-6">
                                <select name="target" class="form-select form-select-sm">
                                    <option value="subscribers"><?= t('seed.reset_passwords_target_subscribers') ?></option>
                                    <option value="drivers"><?= t('seed.reset_passwords_target_drivers') ?></option>
                                    <option value="all"><?= t('seed.reset_passwords_target_all') ?></option>
                                </select>
                            </div>
                            <div class="col-6">
                                <input type="text" name="new_password" class="form-control form-control-sm" value="123456" required minlength="4">
                            </div>
                        </div>
                        <button class="btn btn-info w-100" type="submit"><i class="bi bi-arrow-repeat"></i> <?= t('seed.reset_btn') ?></button>
                        <small class="text-muted"><?= t('seed.reset_hint') ?></small>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <!-- ===== دليل الاستخدام ===== -->
    <div class="card mt-4">
        <div class="card-header"><i class="bi bi-info-circle"></i> <?= t('seed.guide_title') ?></div>
        <div class="card-body">
            <h6><?= t('seed.guide_start_from_scratch') ?></h6>
            <ol>
                <li><?= t('seed.guide_step1') ?></li>
                <li><?= t('seed.guide_step2') ?></li>
                <li><?= t('seed.guide_step3') ?></li>
                <li><?= t('seed.guide_step4') ?></li>
                <li><?= t('seed.guide_step5') ?></li>
                <li><?= t('seed.guide_step6') ?> <code>123456</code></li>
            </ol>
            <h6 class="mt-3"><?= t('seed.guide_empty_h') ?></h6>
            <ol>
                <li><?= t('seed.guide_empty_step1') ?></li>
                <li><?= t('seed.guide_empty_step2') ?></li>
                <li><?= t('seed.guide_empty_step3') ?></li>
            </ol>
            <h6 class="mt-3"><?= t('seed.guide_excel_h') ?></h6>
            <p><?= t('seed.guide_excel_p') ?></p>
        </div>
    </div>
</div>

<script>
function confirmDelete(form) {
    var target = form.querySelector('select[name=target]').value;
    var confirmText = form.querySelector('input[name=confirm_text]').value;
    if (!target) { alert('<?= json_encode(t('seed.alert_choose_target')) ?>'.replace(/^"|"$/g, '')); return false; }
    if (confirmText !== 'حذف') { alert('<?= json_encode(t('seed.alert_type_delete')) ?>'.replace(/^"|"$/g, '')); return false; }
    var msg = '<?= json_encode(t('seed.alert_confirm_msg')) ?>'.replace(/^"|"$/g, '') + '\n\n';
    if (target === 'all_data') {
        msg += '<?= json_encode(t('seed.alert_all_data_warn')) ?>'.replace(/^"|"$/g, '') + '\n';
        msg += '<?= json_encode(t('seed.alert_keep_admin')) ?>'.replace(/^"|"$/g, '') + '\n\n';
    } else {
        msg += '<?= json_encode(t('seed.alert_will_delete')) ?>'.replace(/^"|"$/g, '') + ' ' + form.querySelector('select[name=target] option:checked').text + '\n\n';
    }
    msg += '<?= json_encode(t('seed.alert_irreversible')) ?>'.replace(/^"|"$/g, '');
    return confirm(msg);
}
</script>
<?php include __DIR__ . '/includes/footer.php'; ?>
