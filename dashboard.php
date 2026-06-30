<?php
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/includes/functions.php';
require_login();

if (!empty($_SESSION['subscriber_id'])) {
    header('Location: subscriber/dashboard.php');
    exit;
}

$user = current_user();
$roleId = (int)$user['role_id'];

// ===== v8.06: السائق والمشرف - الصفحة الرئيسية هي صفحة السكان (scanner) =====
if ($roleId === ROLE_DRIVER) {
    header('Location: driver/scanner.php');
    exit;
}
if ($roleId === ROLE_BUS_SUPERVISOR) {
    header('Location: supervisor/scanner.php');
    exit;
}

$page_title = t('page.dashboard');
$activePage = 'dashboard';

// ===== لوحة تحكم مخصصة للسائق =====
if ($roleId === ROLE_DRIVER) {
    // جلب بيانات السائق
    $driver = safe_fetch("SELECT d.*, c.name AS comp_name, c.phone AS comp_phone, c.id AS company_id
                          FROM drivers d
                          LEFT JOIN companies c ON c.id = d.company_id
                          WHERE d.phone = ? LIMIT 1", array($user['phone']));

    // الباص المربوط بالسائق
    $bus = null;
    if ($driver) {
        $bus = safe_fetch("SELECT b.*, r.name AS route_name
                           FROM buses b
                           LEFT JOIN routes r ON r.id = b.route_id
                           WHERE b.driver_id = ? LIMIT 1", array($driver['id']));
    }

    // إحصائيات السائق
    $today = date('Y-m-d');
    $thisMonth = date('Y-m');
    $myTodayGo = safe_count("SELECT COUNT(*) FROM trip_logs WHERE driver_id = ? AND log_date = ? AND direction = 'go'", array($driver['id'] ?? 0, $today));
    $myTodayReturn = safe_count("SELECT COUNT(*) FROM trip_logs WHERE driver_id = ? AND log_date = ? AND direction = 'return'", array($driver['id'] ?? 0, $today));
    $myMonthRides = safe_count("SELECT COUNT(*) FROM trip_logs WHERE driver_id = ? AND DATE_FORMAT(log_date, '%Y-%m') = ?", array($driver['id'] ?? 0, $thisMonth));

    // المخالفات
    $violations = 0;
    try {
        $violations = (int)db()->query("SELECT COUNT(*) FROM audit_logs WHERE action = 'violation_report' AND username = " . db()->quote($user['name']))->fetchColumn();
    } catch (Throwable $e) {}

    // التقييمات
    $avgRating = 0;
    $ratingCount = 0;
    try {
        $stmt = db()->prepare("SELECT AVG(rating) AS avg, COUNT(*) AS cnt FROM driver_ratings WHERE driver_id = ?");
        $stmt->execute(array($driver['id'] ?? 0));
        $r = $stmt->fetch();
        if ($r) { $avgRating = round((float)$r['avg'], 1); $ratingCount = (int)$r['cnt']; }
    } catch (Throwable $e) {}

    // رحلات اليوم المسجلة
    $todayRides = safe_fetch_all("SELECT tl.*, s.full_name, s.subscriber_number, s.pickup_point
                                   FROM trip_logs tl
                                   LEFT JOIN subscribers s ON s.id = tl.subscriber_id
                                   WHERE tl.driver_id = ? AND tl.log_date = ?
                                   ORDER BY tl.log_time DESC LIMIT 20", array($driver['id'] ?? 0, $today));

    include __DIR__ . '/includes/header.php';
    ?>
    <div class="container-fluid py-4">
        <h2 class="mb-4"><i class="bi bi-truck"></i> <?= t('stat.welcome') ?> <?= sanitize(t_data($user['name'])) ?></h2>

        <!-- بطاقة الباص والرحلة -->
        <?php if ($bus): ?>
        <div class="card mb-4 border-primary">
            <div class="card-header bg-primary text-white"><i class="bi bi-bus-front-fill"></i> <?= t('driver.bus_and_trip') ?></div>
            <div class="card-body">
                <div class="row g-3">
                    <div class="col-md-3">
                        <small class="text-muted"><?= t('driver.bus_number') ?></small>
                        <div><strong><code style="font-size:18px"><?= sanitize($bus['bus_number']) ?></code></strong></div>
                    </div>
                    <div class="col-md-3">
                        <small class="text-muted"><?= t('driver.plate_number') ?></small>
                        <div><strong><?= sanitize($bus['plate_number']) ?></strong></div>
                    </div>
                    <div class="col-md-3">
                        <small class="text-muted"><?= t('driver.capacity') ?></small>
                        <div><strong><?= (int)$bus['capacity'] ?> <?= t('driver.passenger_count') ?></strong></div>
                    </div>
                    <div class="col-md-3">
                        <small class="text-muted"><?= t('driver.route') ?></small>
                        <div><strong><?= sanitize(t_data($bus['route_name']) ?? '—') ?></strong></div>
                    </div>
                </div>
            </div>
        </div>
        <?php else: ?>
        <div class="alert alert-warning">
            <i class="bi bi-exclamation-triangle"></i> <?= t('driver.no_bus_warning') ?>
        </div>
        <?php endif; ?>

        <!-- إحصائيات اليوم -->
        <h5 class="mb-3"><i class="bi bi-calendar-day"></i> <?= t('stat.today_stats') ?> (<?= ar_date($today) ?>)</h5>
        <div class="row g-3 mb-4">
            <div class="col-md-3 col-6">
                <div class="stat-card">
                    <div class="label"><?= t('stat.today_go') ?></div>
                    <div class="value"><?= $myTodayGo ?></div>
                </div>
            </div>
            <div class="col-md-3 col-6">
                <div class="stat-card green">
                    <div class="label"><?= t('stat.today_return') ?></div>
                    <div class="value"><?= $myTodayReturn ?></div>
                </div>
            </div>
            <div class="col-md-3 col-6">
                <div class="stat-card orange">
                    <div class="label"><?= t('stat.month_rides') ?></div>
                    <div class="value"><?= $myMonthRides ?></div>
                </div>
            </div>
            <div class="col-md-3 col-6">
                <div class="stat-card red">
                    <div class="label"><?= t('stat.violations') ?></div>
                    <div class="value"><?= $violations ?></div>
                </div>
            </div>
        </div>

        <!-- التقييمات + روابط سريعة -->
        <div class="row g-3 mb-4">
            <div class="col-md-6">
                <div class="card">
                    <div class="card-header"><i class="bi bi-star-fill"></i> <?= t('stat.my_rating') ?></div>
                    <div class="card-body text-center py-4">
                        <div style="font-size:50px;color:#ffc107;font-weight:800"><?= $avgRating > 0 ? $avgRating : '—' ?></div>
                        <div class="text-muted"><?= $ratingCount ?> <?= t('stat.ratings_count') ?></div>
                    </div>
                </div>
            </div>
            <div class="col-md-6">
                <div class="card">
                    <div class="card-header"><i class="bi bi-lightning"></i> <?= t('stat.quick_actions') ?></div>
                    <div class="card-body">
                        <a href="<?= u('driver/scanner.php') ?>" class="btn btn-primary w-100 mb-2"><i class="bi bi-search"></i> <?= t('driver.smart_search_ride') ?></a>
                        <a href="<?= u('driver/scanner.php?mode=qr') ?>" class="btn btn-success w-100 mb-2"><i class="bi bi-qr-code"></i> <?= t('driver.qr_scanner') ?></a>
                        <a href="<?= u('driver/scanner.php?mode=emergency') ?>" class="btn btn-warning w-100 mb-2"><i class="bi bi-exclamation-triangle"></i> <?= t('driver.emergency') ?></a>
                        <?php if (!empty($driver['comp_phone'])): ?>
                        <a href="https://wa.me/<?= preg_replace('/\D/', '', $driver['comp_phone']) ?>" target="_blank" class="btn btn-info w-100"><i class="bi bi-whatsapp"></i> <?= t('driver.contact_company') ?></a>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>

        <!-- رحلات اليوم -->
        <div class="card">
            <div class="card-header"><i class="bi bi-clipboard-check"></i> <?= t('driver.today_registered_rides') ?> (<?= count($todayRides) ?>)</div>
            <div class="card-body">
                <?php if (!$todayRides): ?>
                    <p class="text-muted text-center py-3"><?= t('driver.no_rides_today') ?></p>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-sm table-hover">
                            <thead class="table-light">
                                <tr><th><?= t('col.time') ?></th><th><?= t('col.name') ?></th><th><?= t('col.subscriber_number') ?></th><th><?= t('col.direction') ?></th><th><?= t('col.pickup_point') ?></th><th><?= t('col.method') ?></th></tr>
                            </thead>
                            <tbody>
                                <?php foreach ($todayRides as $r): ?>
                                <tr>
                                    <td><small><?= $r['log_time'] ? date('g:i A', strtotime($r['log_time'])) : '—' ?></small></td>
                                    <td><?= sanitize(t_data($r['full_name']) ?? '—') ?></td>
                                    <td><code class="small"><?= sanitize($r['subscriber_number'] ?? '') ?></code></td>
                                    <td><span class="badge bg-<?= $r['direction']==='go'?'success':'warning' ?>"><?= $r['direction']==='go'?t('direction.go'):t('direction.return') ?></span></td>
                                    <td><small><?= sanitize(t_data($r['pickup_point']) ?? '—') ?></small></td>
                                    <td><small><?= sanitize($r['verification_method']) ?></small></td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
    <?php
    include __DIR__ . '/includes/footer.php';
    return;
}

// ===== لوحة تحكم مخصصة للمشرف =====
if ($roleId === ROLE_BUS_SUPERVISOR) {
    // جلب بيانات المشرف
    $supervisor = safe_fetch("SELECT sv.*, c.name AS comp_name, c.phone AS comp_phone
                              FROM supervisors sv
                              LEFT JOIN companies c ON c.id = sv.company_id
                              WHERE sv.phone = ? LIMIT 1", array($user['phone']));

    $today = date('Y-m-d');
    $todayCount = safe_count("SELECT COUNT(*) FROM trip_logs WHERE log_date = ? AND supervisor_id IS NOT NULL", array($today));
    $myVerified = safe_count("SELECT COUNT(*) FROM trip_logs WHERE log_date = ? AND supervisor_id = ?", array($today, $supervisor['id'] ?? 0));

    // المخالفات
    $violations = 0;
    try {
        $violations = (int)db()->query("SELECT COUNT(*) FROM audit_logs WHERE action = 'violation_report' AND username = " . db()->quote($user['name']))->fetchColumn();
    } catch (Throwable $e) {}

    include __DIR__ . '/includes/header.php';
    ?>
    <div class="container-fluid py-4">
        <h2 class="mb-4"><i class="bi bi-clipboard-check"></i> <?= t('stat.welcome') ?> <?= sanitize(t_data($user['name'])) ?></h2>

        <div class="row g-3 mb-4">
            <div class="col-md-4 col-6">
                <div class="stat-card">
                    <div class="label"><?= t('stat.today_passengers_confirmed') ?></div>
                    <div class="value"><?= $todayCount ?></div>
                </div>
            </div>
            <div class="col-md-4 col-6">
                <div class="stat-card green">
                    <div class="label"><?= t('stat.my_verifications_today') ?></div>
                    <div class="value"><?= $myVerified ?></div>
                </div>
            </div>
            <div class="col-md-4 col-6">
                <div class="stat-card red">
                    <div class="label"><?= t('stat.violations') ?></div>
                    <div class="value"><?= $violations ?></div>
                </div>
            </div>
        </div>

        <div class="row g-3">
            <div class="col-md-6">
                <div class="card">
                    <div class="card-header"><i class="bi bi-lightning"></i> <?= t('stat.quick_actions') ?></div>
                    <div class="card-body">
                        <a href="<?= u('supervisor/scanner.php') ?>" class="btn btn-primary w-100 mb-2"><i class="bi bi-search"></i> <?= t('supervisor.smart_search_ride') ?></a>
                        <a href="<?= u('supervisor/scanner.php?mode=supervision') ?>" class="btn btn-success w-100 mb-2"><i class="bi bi-shield-check"></i> <?= t('supervisor.supervision') ?></a>
                        <a href="<?= u('supervisor/scanner.php?mode=violation') ?>" class="btn btn-danger w-100"><i class="bi bi-exclamation-octagon"></i> <?= t('supervisor.violation') ?></a>
                    </div>
                </div>
            </div>
            <div class="col-md-6">
                <div class="card">
                    <div class="card-header"><i class="bi bi-people"></i> <?= t('supervisor.company_info') ?></div>
                    <div class="card-body">
                        <p><strong><?= t('supervisor.company') ?></strong> <?= sanitize(t_data($supervisor['comp_name']) ?? '—') ?></p>
                        <?php if (!empty($supervisor['comp_phone'])): ?>
                        <a href="https://wa.me/<?= preg_replace('/\D/', '', $supervisor['comp_phone']) ?>" target="_blank" class="btn btn-info w-100"><i class="bi bi-whatsapp"></i> <?= t('driver.contact_company') ?></a>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <?php
    include __DIR__ . '/includes/footer.php';
    return;
}

// ===== لوحة تحكم المدير العام / الموظفين (الأصلية) =====
// إحصائيات سريعة - باستخدام safe_count لمنع 500 errors
$stats = array();
$stats['pending_requests'] = safe_count("SELECT COUNT(*) FROM subscription_requests WHERE status = 'pending'");
$stats['active_subscribers'] = safe_count("SELECT COUNT(*) FROM subscribers WHERE active = 1");
$stats['today_trips'] = safe_count("SELECT COUNT(*) FROM trips WHERE trip_date = CURDATE()");
$stats['today_logs'] = safe_count("SELECT COUNT(*) FROM trip_logs WHERE log_date = CURDATE()");
$stats['total_buses'] = safe_count("SELECT COUNT(*) FROM buses WHERE active = 1");
$stats['total_drivers'] = safe_count("SELECT COUNT(*) FROM drivers WHERE active = 1");
$stats['active_jobs'] = safe_count("SELECT COUNT(*) FROM sync_queue WHERE status IN ('queued','processing')");
$stats['backups_count'] = safe_count("SELECT COUNT(*) FROM backup_logs WHERE status = 'completed'");
$stats['total_universities'] = safe_count("SELECT COUNT(*) FROM universities WHERE active = 1");
$stats['total_companies'] = safe_count("SELECT COUNT(*) FROM companies WHERE active = 1");

// جلب الجامعات والشركات (للروابط المباشرة)
$universities = safe_fetch_all("SELECT id, name, code FROM universities WHERE active = 1 ORDER BY name LIMIT 20");
$companies = safe_fetch_all("SELECT id, name, code FROM companies WHERE active = 1 ORDER BY name LIMIT 20");

include __DIR__ . '/includes/header.php';
?>
<div class="container-fluid py-4">
    <h2 class="mb-4"><i class="bi bi-speedometer2"></i> <?= t('stat.welcome') ?> <?= sanitize(t_data($user['name'])) ?></h2>

    <div class="row g-3 mb-4">
        <div class="col-md-3">
            <div class="stat-card">
                <div class="label"><?= t('stat.pending_requests') ?></div>
                <div class="value"><?= $stats['pending_requests'] ?></div>
                <a href="<?= u('activate.php') ?>" class="text-white small"><?= t('stat.view_details_arrow') ?></a>
            </div>
        </div>
        <div class="col-md-3">
            <div class="stat-card green">
                <div class="label"><?= t('stat.active_subscribers') ?></div>
                <div class="value"><?= $stats['active_subscribers'] ?></div>
                <a href="<?= u('subscribers/list.php') ?>" class="text-white small"><?= t('stat.view_list_arrow') ?></a>
            </div>
        </div>
        <div class="col-md-3">
            <div class="stat-card orange">
                <div class="label"><?= t('stat.today_trips') ?></div>
                <div class="value"><?= $stats['today_trips'] ?></div>
                <a href="<?= u('trips/list.php') ?>" class="text-white small"><?= t('stat.view_trips_arrow') ?></a>
            </div>
        </div>
        <div class="col-md-3">
            <div class="stat-card dark">
                <div class="label"><?= t('stat.today_logs') ?></div>
                <div class="value"><?= $stats['today_logs'] ?></div>
                <a href="<?= u('trip_logs/list.php') ?>" class="text-white small"><?= t('stat.view_logs_arrow') ?></a>
            </div>
        </div>
    </div>

    <div class="row g-3 mb-4">
        <div class="col-md-3 col-6">
            <div class="card text-center p-3">
                <a href="<?= u('admin/universities.php') ?>" class="text-decoration-none text-reset">
                    <i class="bi bi-building" style="font-size:30px;color:#1877f2"></i>
                    <h4 class="mt-2 mb-0"><?= $stats['total_universities'] ?></h4>
                    <small class="text-muted"><?= t('stat.total_universities') ?></small>
                </a>
            </div>
        </div>
        <div class="col-md-3 col-6">
            <div class="card text-center p-3">
                <a href="<?= u('admin/companies.php') ?>" class="text-decoration-none text-reset">
                    <i class="bi bi-building-fill" style="font-size:30px;color:#0d5fb8"></i>
                    <h4 class="mt-2 mb-0"><?= $stats['total_companies'] ?></h4>
                    <small class="text-muted"><?= t('stat.total_companies') ?></small>
                </a>
            </div>
        </div>
        <div class="col-md-3 col-6">
            <div class="card text-center p-3">
                <i class="bi bi-truck" style="font-size:30px;color:#fd7e14"></i>
                <h4 class="mt-2 mb-0"><?= $stats['total_buses'] ?></h4>
                <small class="text-muted"><?= t('stat.total_buses') ?></small>
            </div>
        </div>
        <div class="col-md-3 col-6">
            <div class="card text-center p-3">
                <i class="bi bi-person-badge" style="font-size:30px;color:#198754"></i>
                <h4 class="mt-2 mb-0"><?= $stats['total_drivers'] ?></h4>
                <small class="text-muted"><?= t('stat.total_drivers') ?></small>
            </div>
        </div>
    </div>

    <div class="row g-3">
        <div class="col-md-6">
            <div class="card">
                <div class="card-header"><i class="bi bi-lightning"></i> <?= t('stat.quick_actions') ?></div>
                <div class="card-body">
                    <?php if (in_array((int)$user['role_id'], array(ROLE_SUPER_ADMIN, ROLE_PLATFORM_EMPLOYEE, ROLE_UNIVERSITY_MANAGER, ROLE_UNIVERSITY_EMPLOYEE, ROLE_COMPANY_MANAGER, ROLE_COMPANY_EMPLOYEE))): ?>
                    <div class="row g-2 mb-3">
                        <div class="col-6"><a href="<?= u('admin/universities.php') ?>" class="btn btn-primary w-100"><i class="bi bi-building"></i> <?= t('admin.quick_add_university') ?></a></div>
                        <div class="col-6"><a href="<?= u('admin/companies.php') ?>" class="btn btn-primary w-100"><i class="bi bi-building-fill"></i> <?= t('admin.quick_add_company') ?></a></div>
                    </div>
                    <?php endif; ?>
                    <a href="<?= u('activate.php') ?>" class="btn btn-success w-100 mb-2"><i class="bi bi-person-check"></i> <?= t('admin.quick_activate_subscriber') ?></a>
                    <a href="<?= u('admin/subscribers_import_export.php') ?>" class="btn btn-primary w-100 mb-2"><i class="bi bi-cloud-upload"></i> <?= t('admin.quick_upload_excel') ?></a>
                    <a href="<?= u('subscribers/list.php') ?>" class="btn btn-info w-100 mb-2"><i class="bi bi-people"></i> <?= t('admin.quick_subscribers_list') ?></a>
                    <a href="<?= u('backup_center.php') ?>" class="btn btn-warning w-100 mb-2"><i class="bi bi-cloud-arrow-down"></i> <?= t('admin.quick_backup') ?></a>
                </div>
            </div>
        </div>
        <div class="col-md-6">
            <div class="card">
                <div class="card-header"><i class="bi bi-clock-history"></i> <?= t('stat.recent_activity') ?></div>
                <div class="card-body" style="max-height:280px;overflow-y:auto">
                    <?php
                    $logs = safe_fetch_all("SELECT * FROM activity_logs ORDER BY id DESC LIMIT 15");
                    if (!$logs): ?>
                        <p class="text-muted text-center"><?= t('stat.no_activity') ?></p>
                    <?php else: foreach ($logs as $l): ?>
                        <div class="d-flex justify-content-between border-bottom py-2 small">
                            <span><i class="bi bi-activity text-primary"></i> <?= sanitize($l['action']) ?> — <?= sanitize(t_data($l['description']) ?? '') ?></span>
                            <small class="text-muted"><?= ar_datetime($l['created_at']) ?></small>
                        </div>
                    <?php endforeach; endif; ?>
                </div>
            </div>
        </div>
    </div>

    <!-- روابط مباشرة لكل جامعة وشركة -->
    <div class="row g-3 mt-2">
        <div class="col-md-6">
            <div class="card">
                <div class="card-header"><i class="bi bi-building"></i> <?= t('stat.universities_quick') ?></div>
                <div class="card-body" style="max-height:200px;overflow-y:auto">
                    <?php if (!$universities): ?>
                        <p class="text-muted text-center"><?= t('stat.no_universities') ?></p>
                    <?php else: ?>
                        <div class="d-flex flex-wrap gap-1">
                            <?php foreach ($universities as $u): ?>
                            <a href="<?= u('admin/universities.php?view=' . $u['id']) ?>" class="badge bg-primary text-decoration-none p-2">
                                <?= sanitize(t_data($u['name'])) ?>
                            </a>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
        <div class="col-md-6">
            <div class="card">
                <div class="card-header"><i class="bi bi-building-fill"></i> <?= t('stat.companies_quick') ?></div>
                <div class="card-body" style="max-height:200px;overflow-y:auto">
                    <?php if (!$companies): ?>
                        <p class="text-muted text-center"><?= t('stat.no_companies') ?></p>
                    <?php else: ?>
                        <div class="d-flex flex-wrap gap-1">
                            <?php foreach ($companies as $c): ?>
                            <a href="<?= u('admin/companies.php?view=' . $c['id']) ?>" class="badge bg-info text-decoration-none p-2">
                                <?= sanitize(t_data($c['name'])) ?>
                            </a>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <!-- تنبيه للمدير العام: إذا لم توجد جامعات أو شركات -->
    <?php if (in_array((int)$user['role_id'], array(ROLE_SUPER_ADMIN, ROLE_PLATFORM_EMPLOYEE))):
        $uniCount = $stats['total_universities'];
        $compCount = $stats['total_companies'];
        if ($uniCount === 0 || $compCount === 0): ?>
        <div class="alert alert-warning mt-3">
            <i class="bi bi-exclamation-triangle"></i>
            <strong><?= t('stat.alert_label') ?></strong> <?= t('stat.alert_no_uni_comp') ?>
            <?php if ($uniCount === 0): ?> <a href="<?= u('admin/universities.php') ?>" class="alert-link"><strong><?= t('stat.total_universities') ?></strong></a> <?php endif; ?>
            <?php if ($uniCount === 0 && $compCount === 0): ?> <?= t('stat.alert_or') ?> <?php endif; ?>
            <?php if ($compCount === 0): ?> <a href="<?= u('admin/companies.php') ?>" class="alert-link"><strong><?= t('stat.total_companies') ?></strong></a> <?php endif; ?>
            <?= t('stat.alert_after_yet') ?>
        </div>
        <?php endif; ?>
    <?php endif; ?>
</div>
<?php include __DIR__ . '/includes/footer.php'; ?>
