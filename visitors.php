<?php
/**
 * visitors.php - v10.06
 * صفحة إدارة الزوار — بحث ذكي → اختيار أو إضافة → جدول الموافقة
 * - صفحة خفيفة (LIMIT 30، joins بسيطة)
 * - فورم بحث ذكي: لو موجود يختار، لو مش موجود يضغط + ويكتب
 * - بعد الإضافة/Moافقة: تحديث تلقائي للجدول بدون reload
 */
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/includes/functions.php';
require_login();
require_role([ROLE_SUPER_ADMIN, ROLE_PLATFORM_EMPLOYEE, ROLE_UNIVERSITY_MANAGER, ROLE_UNIVERSITY_EMPLOYEE, ROLE_COMPANY_MANAGER, ROLE_COMPANY_EMPLOYEE]);
$activePage = 'visitors';
$page_title = 'إدارة الزوار';
$user = current_user();
$roleId = (int)$user['role_id'];

// ========== AJAX: smart search ==========
if (($_GET['action'] ?? '') === 'search') {
    header('Content-Type: application/json; charset=utf-8');
    $q = trim($_GET['q'] ?? '');
    if (mb_strlen($q) < 2) { echo json_encode(['results' => []]); exit; }
    $results = array();
    // من visitor_requests
    try {
        $r1 = safe_fetch_all("SELECT name, national_id, phone, university_id FROM visitor_requests WHERE name LIKE ? OR national_id LIKE ? OR phone LIKE ? GROUP BY national_id, phone LIMIT 5", array("%$q%","%$q%","%$q%")) ?: array();
        foreach ($r1 as $r) $results[] = $r;
    } catch (Throwable $e) {}
    // من subscribers
    try {
        $r2 = safe_fetch_all("SELECT full_name AS name, national_id, phone, university_id FROM subscribers WHERE (full_name LIKE ? OR national_id LIKE ? OR phone LIKE ?) AND active=1 LIMIT 5", array("%$q%","%$q%","%$q%")) ?: array();
        foreach ($r2 as $r) {
            $dup = false;
            foreach ($results as $ex) { if (($ex['national_id']??'') === ($r['national_id']??'') && $ex['national_id']) { $dup = true; break; } }
            if (!$dup) $results[] = $r;
        }
    } catch (Throwable $e) {}
    echo json_encode(['results' => $results], JSON_UNESCAPED_UNICODE);
    exit;
}

// ========== AJAX: add visitor (returns JSON) ==========
if (($_GET['action'] ?? '') === 'add' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    header('Content-Type: application/json; charset=utf-8');
    $name = trim($_POST['name'] ?? '');
    $national = trim($_POST['national_id'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $reason = trim($_POST['reason'] ?? '');
    $visitDate = $_POST['visit_date'] ?? date('Y-m-d');
    $tripId = (int)($_POST['trip_id'] ?? 0) ?: null;
    $uniId = (int)($_POST['university_id'] ?? 0);
    $autoApprove = !empty($_POST['auto_approve']);
    if (!$name || !$uniId) { echo json_encode(['error' => 'الاسم والجامعة مطلوبان']); exit; }
    $visitTime = date('H:i');
    if ($tripId) {
        try { $t = safe_fetch("SELECT departure_time, trip_date FROM trips WHERE id=? LIMIT 1", array($tripId));
              if ($t) { $visitTime = $t['departure_time'] ?: $visitTime; if ($t['trip_date']) $visitDate = $t['trip_date']; }
        } catch (Throwable $e) {}
    }
    $status = $autoApprove ? 'approved' : 'pending';
    try {
        $stmt = db()->prepare("INSERT INTO visitor_requests (name, national_id, phone, visit_date, visit_time, trip_id, reason, university_id, status, created_by) VALUES (?,?,?,?,?,?,?,?,?,?)");
        $stmt->execute([$name, $national, $phone, $visitDate, $visitTime, $tripId, $reason, $uniId, $status, $user['id']]);
        $newId = db()->lastInsertId();
        echo json_encode(['success' => true, 'id' => $newId, 'status' => $status]);
    } catch (Throwable $e) {
        echo json_encode(['error' => $e->getMessage()]);
    }
    exit;
}

// ========== AJAX: approve/reject/complete (returns JSON) ==========
if (($_GET['action'] ?? '') === 'act' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    header('Content-Type: application/json; charset=utf-8');
    $do = $_POST['do'] ?? '';
    $id = (int)($_POST['id'] ?? 0);
    if (!$id) { echo json_encode(['error' => 'معرف مفقود']); exit; }
    try {
        if ($do === 'approve') db()->prepare("UPDATE visitor_requests SET status='approved', reviewed_by=?, reviewed_at=NOW() WHERE id=?")->execute([$user['id'], $id]);
        elseif ($do === 'reject') db()->prepare("UPDATE visitor_requests SET status='rejected', reviewed_by=?, reviewed_at=NOW() WHERE id=?")->execute([$user['id'], $id]);
        elseif ($do === 'complete') db()->prepare("UPDATE visitor_requests SET status='completed' WHERE id=?")->execute([$id]);
        else { echo json_encode(['error' => 'إجراء غير معروف']); exit; }
        echo json_encode(['success' => true]);
    } catch (Throwable $e) { echo json_encode(['error' => $e->getMessage()]); }
    exit;
}

// ========== AJAX: get table rows (for refresh after add/approve) ==========
if (($_GET['action'] ?? '') === 'table') {
    header('Content-Type: application/json; charset=utf-8');
    $status = $_GET['status'] ?? 'all';
    $searchName = trim($_GET['search_name'] ?? '');
    $searchNational = trim($_GET['search_national'] ?? '');
    $dateFrom = trim($_GET['date_from'] ?? '');
    $dateTo = trim($_GET['date_to'] ?? '');
    $where = array('1=1'); $params = array();
    if ($status !== 'all') { $where[] = "v.status = ?"; $params[] = $status; }
    if ($searchName) { $where[] = "v.name LIKE ?"; $params[] = "%$searchName%"; }
    if ($searchNational) { $where[] = "v.national_id LIKE ?"; $params[] = "%$searchNational%"; }
    if ($dateFrom) { $where[] = "v.visit_date >= ?"; $params[] = $dateFrom; }
    if ($dateTo) { $where[] = "v.visit_date <= ?"; $params[] = $dateTo; }
    if (in_array($roleId, [ROLE_UNIVERSITY_MANAGER, ROLE_UNIVERSITY_EMPLOYEE])) { $where[] = "v.university_id = ?"; $params[] = (int)($user['university_id'] ?? 0); }
    $ws = implode(' AND ', $where);
    $rows = safe_fetch_all("SELECT v.id, v.name, v.national_id, v.phone, v.visit_date, v.visit_time, v.status, u.name AS uni_name, b.bus_number FROM visitor_requests v LEFT JOIN universities u ON u.id=v.university_id LEFT JOIN trips t ON t.id=v.trip_id LEFT JOIN buses b ON b.id=t.bus_id WHERE $ws ORDER BY v.id DESC LIMIT 30", $params) ?: array();
    echo json_encode(['rows' => $rows, 'count' => count($rows)], JSON_UNESCAPED_UNICODE);
    exit;
}

// ========== Print page ==========
if (($_GET['action'] ?? '') === 'print') {
    $where = array('1=1'); $params = array();
    $status = $_GET['status'] ?? 'all';
    $searchName = trim($_GET['search_name'] ?? '');
    $searchNational = trim($_GET['search_national'] ?? '');
    $dateFrom = trim($_GET['date_from'] ?? '');
    $dateTo = trim($_GET['date_to'] ?? '');
    if ($status !== 'all') { $where[] = "v.status = ?"; $params[] = $status; }
    if ($searchName) { $where[] = "v.name LIKE ?"; $params[] = "%$searchName%"; }
    if ($searchNational) { $where[] = "v.national_id LIKE ?"; $params[] = "%$searchNational%"; }
    if ($dateFrom) { $where[] = "v.visit_date >= ?"; $params[] = $dateFrom; }
    if ($dateTo) { $where[] = "v.visit_date <= ?"; $params[] = $dateTo; }
    if (in_array($roleId, [ROLE_UNIVERSITY_MANAGER, ROLE_UNIVERSITY_EMPLOYEE])) { $where[] = "v.university_id = ?"; $params[] = (int)($user['university_id'] ?? 0); }
    $ws = implode(' AND ', $where);
    $pdfVisitors = safe_fetch_all("SELECT v.*, u.name AS uni_name, t.departure_time, r.name AS route_name, b.bus_number, comp.name AS company_name FROM visitor_requests v LEFT JOIN universities u ON u.id=v.university_id LEFT JOIN trips t ON t.id=v.trip_id LEFT JOIN routes r ON r.id=t.route_id LEFT JOIN buses b ON b.id=t.bus_id LEFT JOIN companies comp ON comp.id=b.company_id WHERE $ws ORDER BY v.visit_date DESC", $params) ?: array();
    $totalDays = 0;
    if ($dateFrom && $dateTo) { $diff = strtotime($dateTo) - strtotime($dateFrom); $totalDays = max(1, (int)($diff / 86400) + 1); }
    $uniName = $pdfVisitors[0]['uni_name'] ?? '';
    $compName = $pdfVisitors[0]['company_name'] ?? '';
    $approved = count(array_filter($pdfVisitors, fn($v) => $v['status'] === 'approved'));
    $completed = count(array_filter($pdfVisitors, fn($v) => $v['status'] === 'completed'));
    $pending = count(array_filter($pdfVisitors, fn($v) => $v['status'] === 'pending'));
    header('Content-Type: text/html; charset=utf-8');
    echo '<!DOCTYPE html><html lang="ar" dir="rtl"><head><meta charset="UTF-8"><title>كشف الزوار</title><link href="https://fonts.googleapis.com/css2?family=Cairo:wght@400;600;700;800&display=swap" rel="stylesheet"><style>';
    echo '@media print{@page{size:A4;margin:15mm}}*{font-family:"Cairo",Tahoma,sans-serif;box-sizing:border-box}body{font-size:12px;color:#1a1a1a;margin:20px}.header{text-align:center;border-bottom:3px solid #0B1F3A;padding-bottom:10px;margin-bottom:15px}.header h1{font-size:24px;color:#0B1F3A;margin:0}.header h2{font-size:16px;color:#C9A86A;margin:5px 0}.header .meta{font-size:11px;color:#666;margin-top:5px}.summary{background:#f8fafc;border:1px solid #e0e0e0;border-radius:8px;padding:10px;margin:10px 0;display:flex;justify-content:space-around}.summary div{text-align:center}.summary .label{font-size:10px;color:#888}.summary .value{font-size:20px;font-weight:800;color:#0B1F3A}table{width:100%;border-collapse:collapse;margin-top:10px}th{background:#0B1F3A;color:#fff;padding:8px 6px;font-size:11px;text-align:right}td{padding:5px 6px;border:1px solid #ddd;font-size:10px}tr:nth-child(even) td{background:#f8fafc}.badge{padding:2px 6px;border-radius:4px;font-size:9px;font-weight:700}.b-approved{background:#d4edda;color:#155724}.b-pending{background:#fff3cd;color:#856404}.b-completed{background:#d1ecf1;color:#0c5460}.b-rejected{background:#f8d7da;color:#721c24}.footer{text-align:center;margin-top:15px;font-size:9px;color:#999;border-top:1px solid #eee;padding-top:8px}.no-print{margin-bottom:15px;text-align:center}.no-print button{padding:10px 30px;font-size:16px;background:#0B1F3A;color:#fff;border:none;border-radius:8px;cursor:pointer;font-family:Cairo;font-weight:700}@media print{.no-print{display:none}}';
    echo '</style></head><body>';
    echo '<div class="no-print"><button onclick="window.print()">اطبع / احفظ PDF</button></div>';
    echo '<div class="header"><h1>كشف الزوار</h1><h2>' . htmlspecialchars($uniName ?: '—') . '</h2><div class="meta">';
    if ($compName) echo 'شركة النقل: ' . htmlspecialchars($compName) . ' | ';
    echo 'المدة: ' . htmlspecialchars($dateFrom ?: '—') . ' ← ' . htmlspecialchars($dateTo ?: '—');
    if ($totalDays > 0) echo ' (' . $totalDays . ' يوم)';
    echo '</div></div>';
    echo '<div class="summary"><div><div class="label">إجمالي</div><div class="value">' . count($pdfVisitors) . '</div></div><div><div class="label">معتمد</div><div class="value" style="color:#198754">' . $approved . '</div></div><div><div class="label">مكتمل</div><div class="value" style="color:#0dcaf0">' . $completed . '</div></div><div><div class="label">بانتظار</div><div class="value" style="color:#fd7e14">' . $pending . '</div></div></div>';
    echo '<table><thead><tr><th>#</th><th>الاسم</th><th>الرقم القومي</th><th>الهاتف</th><th>التاريخ</th><th>الموعد</th><th>الرحلة</th><th>الباص</th><th>الحالة</th></tr></thead><tbody>';
    $i = 1;
    foreach ($pdfVisitors as $v) {
        $bc = 'b-' . $v['status']; $st = ['pending'=>'بانتظار','approved'=>'معتمد','completed'=>'مكتمل','rejected'=>'مرفوض'][$v['status']] ?? $v['status'];
        echo '<tr><td>' . $i++ . '</td><td>' . htmlspecialchars($v['name'] ?? '—') . '</td><td>' . htmlspecialchars($v['national_id'] ?? '—') . '</td><td>' . htmlspecialchars($v['phone'] ?? '—') . '</td><td>' . htmlspecialchars($v['visit_date'] ?? '—') . '</td><td>' . htmlspecialchars($v['visit_time'] ?? '—') . '</td><td>' . htmlspecialchars($v['route_name'] ?? '—') . '</td><td>' . htmlspecialchars($v['bus_number'] ?? '—') . '</td><td><span class="badge ' . $bc . '">' . $st . '</span></td></tr>';
    }
    echo '</tbody></table><div class="footer">UniBus v10.06 | ' . date('Y-m-d H:i:s') . '<br>Powered by White Cloud Support</div>';
    echo '<script>window.onload=function(){setTimeout(function(){window.print()},500)}</script></body></html>';
    exit;
}

// ========== Initial data (lightweight) ==========
$status = $_GET['status'] ?? 'all';
$searchName = trim($_GET['search_name'] ?? '');
$searchNational = trim($_GET['search_national'] ?? '');
$dateFrom = trim($_GET['date_from'] ?? '');
$dateTo = trim($_GET['date_to'] ?? '');

$unis = db()->query("SELECT id, name FROM universities WHERE active = 1 ORDER BY name")->fetchAll();
$trips = db()->query("SELECT t.id, t.trip_date, t.departure_time, r.name AS route_name, b.bus_number FROM trips t LEFT JOIN routes r ON r.id=t.route_id LEFT JOIN buses b ON b.id=t.bus_id WHERE t.trip_date >= CURDATE() ORDER BY t.trip_date DESC LIMIT 20")->fetchAll();

$where = array('1=1'); $params = array();
if ($status !== 'all') { $where[] = "v.status = ?"; $params[] = $status; }
if ($searchName) { $where[] = "v.name LIKE ?"; $params[] = "%$searchName%"; }
if ($searchNational) { $where[] = "v.national_id LIKE ?"; $params[] = "%$searchNational%"; }
if ($dateFrom) { $where[] = "v.visit_date >= ?"; $params[] = $dateFrom; }
if ($dateTo) { $where[] = "v.visit_date <= ?"; $params[] = $dateTo; }
if (in_array($roleId, [ROLE_UNIVERSITY_MANAGER, ROLE_UNIVERSITY_EMPLOYEE])) { $where[] = "v.university_id = ?"; $params[] = (int)($user['university_id'] ?? 0); }
$ws = implode(' AND ', $where);

// استعلام خفيف — joins بسيطة فقط
$visitors = safe_fetch_all("SELECT v.id, v.name, v.national_id, v.phone, v.visit_date, v.visit_time, v.status, u.name AS uni_name, b.bus_number FROM visitor_requests v LEFT JOIN universities u ON u.id=v.university_id LEFT JOIN trips t ON t.id=v.trip_id LEFT JOIN buses b ON b.id=t.bus_id WHERE $ws ORDER BY v.id DESC LIMIT 30", $params) ?: array();

$printUrl = '?action=print&status=' . urlencode($status) . '&search_name=' . urlencode($searchName) . '&search_national=' . urlencode($searchNational) . '&date_from=' . urlencode($dateFrom) . '&date_to=' . urlencode($dateTo);

include __DIR__ . '/includes/header.php';
?>
<div class="container-fluid py-3">
    <div class="d-flex justify-content-between mb-2 flex-wrap gap-2">
        <h4 class="mb-0"><i class="bi bi-person-plus"></i> إدارة الزوار (<span id="visitorCount"><?= count($visitors) ?></span>)</h4>
        <div class="d-flex gap-2">
            <a href="visitors.php<?= $printUrl ?>" class="btn btn-danger btn-sm" target="_blank"><i class="bi bi-file-pdf-fill"></i> PDF</a>
            <button class="btn btn-primary btn-sm" onclick="openAddPanel()"><i class="bi bi-plus-circle"></i> إضافة زائر</button>
        </div>
    </div>

    <!-- فلتر سريع + بحث + تصفية تاريخ -->
    <div class="card mb-2"><div class="card-body py-2">
        <form method="GET" action="" class="row g-2 align-items-end" id="filterForm">
            <div class="col-md-2">
                <label class="form-label small fw-bold">الاسم</label>
                <input type="text" name="search_name" class="form-control form-control-sm" value="<?= htmlspecialchars($searchName) ?>" placeholder="اسم الزائر">
            </div>
            <div class="col-md-2">
                <label class="form-label small fw-bold">الرقم القومي</label>
                <input type="text" name="search_national" class="form-control form-control-sm" value="<?= htmlspecialchars($searchNational) ?>" placeholder="14 رقم">
            </div>
            <div class="col-md-2">
                <label class="form-label small fw-bold">من تاريخ</label>
                <input type="date" name="date_from" class="form-control form-control-sm" value="<?= htmlspecialchars($dateFrom) ?>">
            </div>
            <div class="col-md-2">
                <label class="form-label small fw-bold">إلى تاريخ</label>
                <input type="date" name="date_to" class="form-control form-control-sm" value="<?= htmlspecialchars($dateTo) ?>">
            </div>
            <div class="col-md-2">
                <label class="form-label small fw-bold">الحالة</label>
                <select name="status" class="form-select form-select-sm">
                    <option value="all" <?= $status==='all'?'selected':'' ?>>الكل</option>
                    <option value="pending" <?= $status==='pending'?'selected':'' ?>>بانتظار</option>
                    <option value="approved" <?= $status==='approved'?'selected':'' ?>>معتمد</option>
                    <option value="completed" <?= $status==='completed'?'selected':'' ?>>مكتمل</option>
                    <option value="rejected" <?= $status==='rejected'?'selected':'' ?>>مرفوض</option>
                </select>
            </div>
            <div class="col-md-2 d-flex gap-1">
                <button type="submit" class="btn btn-primary btn-sm"><i class="bi bi-search"></i></button>
                <a href="visitors.php" class="btn btn-outline-secondary btn-sm"><i class="bi bi-x-lg"></i></a>
            </div>
        </form>
    </div></div>

    <!-- لوحة الإضافة (بحث ذكي + فورم) — مخفية افتراضياً -->
    <div id="addPanel" class="card mb-3" style="display:none;border:2px solid #1877f2">
        <div class="card-header bg-primary text-white py-2">
            <div class="d-flex justify-content-between align-items-center">
                <span><i class="bi bi-search"></i> ابحث عن الزائر أو أضف جديد</span>
                <button type="button" class="btn-close btn-close-white" onclick="closeAddPanel()"></button>
            </div>
        </div>
        <div class="card-body py-3">
            <!-- بحث ذكي -->
            <div class="input-group input-group-sm mb-3">
                <input type="text" id="searchInput" class="form-control" placeholder="اكتب الاسم أو الرقم القومي أو الهاتف..." oninput="doSearch()">
                <button class="btn btn-outline-primary" type="button" onclick="doSearch()"><i class="bi bi-search"></i></button>
            </div>
            <div id="searchResults" style="max-height:200px;overflow-y:auto"></div>

            <!-- فورم الإضافة (يظهر بعد البحث أو بالضغط على +) -->
            <div id="addForm" style="display:none">
                <hr>
                <h6 class="fw-bold text-primary mb-2"><i class="bi bi-person-plus"></i> بيانات الزائر</h6>
                <div class="row g-2">
                    <div class="col-md-4"><label class="form-label small">الاسم *</label><input type="text" id="fName" class="form-control form-control-sm" required></div>
                    <div class="col-md-4"><label class="form-label small">الرقم القومي</label><input type="text" id="fNational" class="form-control form-control-sm" maxlength="14"></div>
                    <div class="col-md-4"><label class="form-label small">الهاتف</label><input type="text" id="fPhone" class="form-control form-control-sm"></div>
                    <div class="col-md-4">
                        <label class="form-label small">الجامعة *</label>
                        <select id="fUniversity" class="form-select form-select-sm" required>
                            <option value="">اختر</option>
                            <?php foreach ($unis as $u): ?><option value="<?= $u['id'] ?>"><?= sanitize(t_data($u['name'])) ?></option><?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small">الرحلة</label>
                        <select id="fTrip" class="form-select form-select-sm">
                            <option value="">—</option>
                            <?php foreach ($trips as $t): ?>
                                <option value="<?= $t['id'] ?>" data-date="<?= htmlspecialchars($t['trip_date']) ?>" data-bus="<?= htmlspecialchars($t['bus_number'] ?? '') ?>" data-time="<?= htmlspecialchars($t['departure_time'] ?? '') ?>">
                                    <?= ar_date($t['trip_date']) ?> — <?= sanitize(t_data($t['route_name'] ?? '—')) ?> <?php if ($t['bus_number']): ?>[<?= sanitize($t['bus_number']) ?>]<?php endif; ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-2"><label class="form-label small">تاريخ الزيارة</label><input type="date" id="fDate" class="form-control form-control-sm" value="<?= date('Y-m-d') ?>"></div>
                    <div class="col-md-2"><label class="form-label small">السبب</label><input type="text" id="fReason" class="form-control form-control-sm"></div>
                    <div class="col-12">
                        <div class="form-check">
                            <input type="checkbox" id="fAutoApprove" class="form-check-input" checked>
                            <label class="form-check-label small" for="fAutoApprove"><strong>موافقة مباشرة</strong> — يظهر للسائق فوراً</label>
                        </div>
                    </div>
                    <div class="col-12">
                        <button type="button" class="btn btn-success btn-sm" onclick="submitAdd()"><i class="bi bi-check-circle"></i> حفظ الزائر</button>
                        <span id="addStatus"></span>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- الجدول -->
    <div class="card"><div class="card-body p-0">
        <table class="table table-sm table-hover mb-0" style="font-size:13px">
            <thead class="table-light"><tr>
                <th>#</th><th>الاسم</th><th>الرقم القومي</th><th>الهاتف</th><th>الجامعة</th><th>التاريخ</th><th>الباص</th><th>الحالة</th><th class="text-center">إجراءات</th>
            </tr></thead>
            <tbody id="visitorTableBody">
                <?php foreach ($visitors as $i => $v): ?>
                    <tr>
                        <td><?= $i+1 ?></td>
                        <td><strong><?= sanitize(t_data($v['name'])) ?></strong></td>
                        <td><code><?= sanitize($v['national_id']) ?></code></td>
                        <td><?= sanitize($v['phone']) ?></td>
                        <td><small><?= sanitize(t_data($v['uni_name'])) ?></small></td>
                        <td><small><?= ar_date($v['visit_date']) ?> <?= $v['visit_time'] ?></small></td>
                        <td><small><?= sanitize($v['bus_number'] ?? '—') ?></small></td>
                        <td><?php $c=['pending'=>'warning','approved'=>'success','rejected'=>'danger','completed'=>'info']; $l=['pending'=>'بانتظار','approved'=>'معتمد','rejected'=>'مرفوض','completed'=>'مكتمل']; ?><span class="badge bg-<?= $c[$v['status']] ?? 'secondary' ?>"><?= $l[$v['status']] ?? $v['status'] ?></span></td>
                        <td class="text-center">
                            <?php if ($v['status'] === 'pending'): ?>
                                <button class="btn btn-sm btn-outline-success py-0 px-2" onclick="actVisitor(<?= $v['id'] ?>,'approve')"><i class="bi bi-check"></i></button>
                                <button class="btn btn-sm btn-outline-danger py-0 px-2" onclick="actVisitor(<?= $v['id'] ?>,'reject')"><i class="bi bi-x"></i></button>
                            <?php elseif ($v['status'] === 'approved'): ?>
                                <button class="btn btn-sm btn-outline-info py-0 px-2" onclick="actVisitor(<?= $v['id'] ?>,'complete')"><i class="bi bi-flag-fill"></i></button>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div></div>
</div>

<script>
function openAddPanel() {
    document.getElementById('addPanel').style.display = 'block';
    document.getElementById('searchInput').focus();
    document.getElementById('addForm').style.display = 'block';
}
function closeAddPanel() {
    document.getElementById('addPanel').style.display = 'none';
    document.getElementById('searchInput').value = '';
    document.getElementById('searchResults').innerHTML = '';
    document.getElementById('addForm').style.display = 'none';
}

let _timer = null;
function doSearch() {
    clearTimeout(_timer);
    var q = document.getElementById('searchInput').value.trim();
    var div = document.getElementById('searchResults');
    var form = document.getElementById('addForm');
    if (q.length < 2) { div.innerHTML = ''; form.style.display = 'block'; return; }
    form.style.display = 'none';
    _timer = setTimeout(async function() {
        div.innerHTML = '<small class="text-muted">جاري البحث...</small>';
        try {
            var res = await fetch('visitors.php?action=search&q=' + encodeURIComponent(q));
            var data = await res.json();
            if (!data.results || data.results.length === 0) {
                // مش موجود → اعرض زر + لإنشاء جديد بالكلمة دي
                div.innerHTML = '<div class="alert alert-info py-2 small mb-0"><i class="bi bi-info-circle"></i> لا يوجد زائر بهذه البيانات.<br><button type="button" class="btn btn-primary btn-sm mt-1" onclick="createNew(\'' + q.replace(/'/g, "\\'") + '\')"><i class="bi bi-plus-circle"></i> إضافة "' + q + '" كزائر جديد</button></div>';
                return;
            }
            var html = '';
            data.results.forEach(function(r) {
                html += '<div style="background:#fff;border:1px solid #1877f2;border-radius:6px;padding:8px;margin-bottom:4px;cursor:pointer" onclick=\'fillForm(' + JSON.stringify(r) + ')\'>';
                html += '<strong>' + (r.name || '—') + '</strong>';
                if (r.national_id) html += ' <code>' + r.national_id + '</code>';
                if (r.phone) html += ' <small class="text-muted">' + r.phone + '</small>';
                html += '<br><small class="text-success"><i class="bi bi-check-circle"></i> اضغط لاختياره</small></div>';
            });
            html += '<div style="margin-top:6px"><button type="button" class="btn btn-outline-primary btn-sm" onclick="createNew(\'' + q.replace(/'/g, "\\'") + '\')"><i class="bi bi-plus-circle"></i> إضافة جديد</button></div>';
            div.innerHTML = html;
        } catch(e) { div.innerHTML = '<div class="alert alert-danger small">' + e.message + '</div>'; }
    }, 300);
}

function fillForm(data) {
    document.getElementById('fName').value = data.name || '';
    document.getElementById('fNational').value = data.national_id || '';
    document.getElementById('fPhone').value = data.phone || '';
    if (data.university_id) {
        var sel = document.getElementById('fUniversity');
        for (var i = 0; i < sel.options.length; i++) { if (sel.options[i].value == data.university_id) { sel.selectedIndex = i; break; } }
    }
    document.getElementById('searchResults').innerHTML = '<div class="alert alert-success py-1 small mb-0"><i class="bi bi-check-circle-fill"></i> تم اختيار الزائر — راجع البيانات واضغط حفظ</div>';
    document.getElementById('addForm').style.display = 'block';
    document.getElementById('fName').focus();
}

function createNew(q) {
    document.getElementById('fName').value = q || '';
    document.getElementById('fNational').value = '';
    document.getElementById('fPhone').value = '';
    document.getElementById('searchResults').innerHTML = '';
    document.getElementById('addForm').style.display = 'block';
    document.getElementById('fName').focus();
}

// عند اختيار رحلة، حدّث التاريخ
document.getElementById('fTrip').addEventListener('change', function() {
    var opt = this.options[this.selectedIndex];
    if (opt.value && opt.dataset.date) document.getElementById('fDate').value = opt.dataset.date;
});

async function submitAdd() {
    var name = document.getElementById('fName').value.trim();
    var uniId = document.getElementById('fUniversity').value;
    if (!name || !uniId) { alert('الاسم والجامعة مطلوبان'); return; }
    var status = document.getElementById('addStatus');
    status.innerHTML = ' <small class="text-muted">جاري الحفظ...</small>';
    var fd = new FormData();
    fd.append('name', name);
    fd.append('national_id', document.getElementById('fNational').value);
    fd.append('phone', document.getElementById('fPhone').value);
    fd.append('university_id', uniId);
    fd.append('trip_id', document.getElementById('fTrip').value);
    fd.append('visit_date', document.getElementById('fDate').value);
    fd.append('reason', document.getElementById('fReason').value);
    fd.append('auto_approve', document.getElementById('fAutoApprove').checked ? '1' : '');
    try {
        var res = await fetch('visitors.php?action=add', { method: 'POST', body: fd });
        var data = await res.json();
        if (data.error) { status.innerHTML = ' <small class="text-danger">' + data.error + '</small>'; return; }
        status.innerHTML = ' <small class="text-success"><i class="bi bi-check-circle-fill"></i> تم الحفظ!</small>';
        closeAddPanel();
        refreshTable();
    } catch(e) { status.innerHTML = ' <small class="text-danger">' + e.message + '</small>'; }
}

async function actVisitor(id, action) {
    if (!confirm(action === 'approve' ? 'موافقة على الزائر؟' : action === 'reject' ? 'رفض الزائر؟' : 'إنهاء الزيارة؟')) return;
    var fd = new FormData();
    fd.append('do', action);
    fd.append('id', id);
    try {
        var res = await fetch('visitors.php?action=act', { method: 'POST', body: fd });
        var data = await res.json();
        if (data.error) { alert(data.error); return; }
        refreshTable();
    } catch(e) { alert(e.message); }
}

async function refreshTable() {
    try {
        var params = new URLSearchParams({
            action: 'table',
            status: '<?= urlencode($status) ?>',
            search_name: '<?= urlencode($searchName) ?>',
            search_national: '<?= urlencode($searchNational) ?>',
            date_from: '<?= urlencode($dateFrom) ?>',
            date_to: '<?= urlencode($dateTo) ?>'
        });
        var res = await fetch('visitors.php?' + params.toString());
        var data = await res.json();
        var tbody = document.getElementById('visitorTableBody');
        document.getElementById('visitorCount').textContent = data.count;
        if (!data.rows || data.rows.length === 0) {
            tbody.innerHTML = '<tr><td colspan="9" class="text-center text-muted py-3">لا يوجد زوار</td></tr>';
            return;
        }
        var c = {pending:'warning', approved:'success', rejected:'danger', completed:'info'};
        var l = {pending:'بانتظار', approved:'معتمد', rejected:'مرفوض', completed:'مكتمل'};
        var html = '';
        data.rows.forEach(function(v, i) {
            html += '<tr><td>' + (i+1) + '</td>';
            html += '<td><strong>' + (v.name || '—') + '</strong></td>';
            html += '<td><code>' + (v.national_id || '—') + '</code></td>';
            html += '<td>' + (v.phone || '—') + '</td>';
            html += '<td><small>' + (v.uni_name || '—') + '</small></td>';
            html += '<td><small>' + (v.visit_date || '—') + ' ' + (v.visit_time || '') + '</small></td>';
            html += '<td><small>' + (v.bus_number || '—') + '</small></td>';
            html += '<td><span class="badge bg-' + (c[v.status]||'secondary') + '">' + (l[v.status]||v.status) + '</span></td>';
            html += '<td class="text-center">';
            if (v.status === 'pending') {
                html += '<button class="btn btn-sm btn-outline-success py-0 px-2" onclick="actVisitor(' + v.id + ',\'approve\')"><i class="bi bi-check"></i></button> ';
                html += '<button class="btn btn-sm btn-outline-danger py-0 px-2" onclick="actVisitor(' + v.id + ',\'reject\')"><i class="bi bi-x"></i></button>';
            } else if (v.status === 'approved') {
                html += '<button class="btn btn-sm btn-outline-info py-0 px-2" onclick="actVisitor(' + v.id + ',\'complete\')"><i class="bi bi-flag-fill"></i></button>';
            }
            html += '</td></tr>';
        });
        tbody.innerHTML = html;
    } catch(e) { console.error(e); }
}
</script>
<?php include __DIR__ . '/includes/footer.php'; ?>
