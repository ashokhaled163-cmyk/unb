<?php
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/includes/functions.php';
require_login();
$activePage = 'reports';
$page_title = t('page.reports');

$reportType = $_GET['type'] ?? 'overview';

$stats = [
    'universities' => (int)db()->query("SELECT COUNT(*) FROM universities")->fetchColumn(),
    'companies'    => (int)db()->query("SELECT COUNT(*) FROM companies")->fetchColumn(),
    'subscribers'  => (int)db()->query("SELECT COUNT(*) FROM subscribers")->fetchColumn(),
    'active_subs'  => (int)db()->query("SELECT COUNT(*) FROM subscribers WHERE active = 1")->fetchColumn(),
    'drivers'      => (int)db()->query("SELECT COUNT(*) FROM drivers")->fetchColumn(),
    'buses'        => (int)db()->query("SELECT COUNT(*) FROM buses")->fetchColumn(),
    'trips_today'  => (int)db()->query("SELECT COUNT(*) FROM trips WHERE trip_date = CURDATE()")->fetchColumn(),
    'rides_today'  => (int)db()->query("SELECT COUNT(*) FROM trip_logs WHERE log_date = CURDATE()")->fetchColumn(),
    'revenue'      => (float)db()->query("SELECT COALESCE(SUM(amount),0) FROM payments")->fetchColumn(),
    'pending_reqs' => (int)db()->query("SELECT COUNT(*) FROM subscription_requests WHERE status='pending'")->fetchColumn(),
];

// تقرير الجامعات
$uniReport = db()->query("SELECT u.name, u.code,
                            (SELECT COUNT(*) FROM subscribers s WHERE s.university_id = u.id) AS subs_count,
                            (SELECT COUNT(*) FROM university_company_links ul WHERE ul.university_id = u.id) AS companies_count
                          FROM universities u ORDER BY subs_count DESC")->fetchAll();

// تقرير الشركات
$compReport = db()->query("SELECT c.name, c.code,
                            (SELECT COUNT(*) FROM subscribers s WHERE s.company_id = c.id) AS subs_count,
                            (SELECT COUNT(*) FROM buses b WHERE b.company_id = c.id) AS buses_count,
                            (SELECT COUNT(*) FROM drivers d WHERE d.company_id = c.id) AS drivers_count
                           FROM companies c ORDER BY subs_count DESC")->fetchAll();

// تقرير الرحلات اليوم (آخر 7 أيام)
$tripsReport = db()->query("SELECT log_date, COUNT(*) AS rides_count,
                              SUM(CASE WHEN direction='go' THEN 1 ELSE 0 END) AS go_count,
                              SUM(CASE WHEN direction='return' THEN 1 ELSE 0 END) AS return_count
                              FROM trip_logs
                              WHERE log_date >= DATE_SUB(CURDATE(), INTERVAL 7 DAY)
                              GROUP BY log_date ORDER BY log_date DESC")->fetchAll();

include __DIR__ . '/includes/header.php';
?>
<div class="container-fluid py-4">
    <h3 class="mb-4"><i class="bi bi-graph-up"></i> <?= t('page.reports') ?></h3>

    <div class="row g-3 mb-4">
        <div class="col-md-3"><div class="stat-card"><div class="label"><?= t('reports.stat_universities') ?></div><div class="value"><?= $stats['universities'] ?></div></div></div>
        <div class="col-md-3"><div class="stat-card green"><div class="label"><?= t('reports.stat_companies') ?></div><div class="value"><?= $stats['companies'] ?></div></div></div>
        <div class="col-md-3"><div class="stat-card orange"><div class="label"><?= t('reports.stat_subscribers') ?></div><div class="value"><?= $stats['subscribers'] ?></div></div></div>
        <div class="col-md-3"><div class="stat-card dark"><div class="label"><?= t('reports.stat_active') ?></div><div class="value"><?= $stats['active_subs'] ?></div></div></div>
        <div class="col-md-3"><div class="stat-card green"><div class="label"><?= t('reports.stat_drivers') ?></div><div class="value"><?= $stats['drivers'] ?></div></div></div>
        <div class="col-md-3"><div class="stat-card orange"><div class="label"><?= t('reports.stat_buses') ?></div><div class="value"><?= $stats['buses'] ?></div></div></div>
        <div class="col-md-3"><div class="stat-card"><div class="label"><?= t('reports.stat_today_trips') ?></div><div class="value"><?= $stats['trips_today'] ?></div></div></div>
        <div class="col-md-3"><div class="stat-card red"><div class="label"><?= t('reports.stat_revenue') ?></div><div class="value"><?= number_format($stats['revenue'], 0) ?></div></div></div>
    </div>

    <ul class="nav nav-tabs mb-3">
        <li class="nav-item"><a class="nav-link active" data-bs-toggle="tab" href="#universities"><?= t('reports.tab_universities') ?></a></li>
        <li class="nav-item"><a class="nav-link" data-bs-toggle="tab" href="#companies"><?= t('reports.tab_companies') ?></a></li>
        <li class="nav-item"><a class="nav-link" data-bs-toggle="tab" href="#trips"><?= t('reports.tab_trips') ?></a></li>
    </ul>

    <div class="tab-content">
        <div class="tab-pane fade show active" id="universities">
            <div class="card"><div class="card-body">
                <table class="table table-hover">
                    <thead class="table-light"><tr><th><?= t('col.university') ?></th><th><?= t('col.code') ?></th><th><?= t('reports.col_subs_count') ?></th><th><?= t('reports.col_companies_count') ?></th></tr></thead>
                    <tbody>
                        <?php foreach ($uniReport as $r): ?>
                            <tr><td><?= sanitize($r['name']) ?></td><td><code><?= sanitize($r['code']) ?></code></td><td><?= $r['subs_count'] ?></td><td><?= $r['companies_count'] ?></td></tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div></div>
        </div>

        <div class="tab-pane fade" id="companies">
            <div class="card"><div class="card-body">
                <table class="table table-hover">
                    <thead class="table-light"><tr><th><?= t('col.company') ?></th><th><?= t('col.code') ?></th><th><?= t('reports.stat_subscribers') ?></th><th><?= t('reports.stat_buses') ?></th><th><?= t('reports.stat_drivers') ?></th></tr></thead>
                    <tbody>
                        <?php foreach ($compReport as $r): ?>
                            <tr><td><?= sanitize($r['name']) ?></td><td><code><?= sanitize($r['code']) ?></code></td><td><?= $r['subs_count'] ?></td><td><?= $r['buses_count'] ?></td><td><?= $r['drivers_count'] ?></td></tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div></div>
        </div>

        <div class="tab-pane fade" id="trips">
            <div class="card"><div class="card-body">
                <table class="table table-hover">
                    <thead class="table-light"><tr><th><?= t('col.date') ?></th><th><?= t('reports.col_rides_count') ?></th><th><?= t('reports.col_go_count') ?></th><th><?= t('reports.col_return_count') ?></th></tr></thead>
                    <tbody>
                        <?php foreach ($tripsReport as $r): ?>
                            <tr><td><?= ar_date($r['log_date']) ?></td><td><?= $r['rides_count'] ?></td><td><span class="badge bg-primary"><?= $r['go_count'] ?></span></td><td><span class="badge bg-info"><?= $r['return_count'] ?></span></td></tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div></div>
        </div>
    </div>
</div>
<?php include __DIR__ . '/includes/footer.php'; ?>
