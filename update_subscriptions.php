<?php
/**
 * update_subscriptions.php - v10.08
 * أداة تحديث تواريخ الاشتراك بالجملة
 * - تحديث كل المشتركين (سنوي/تيرم/مخصص)
 * - تحديث بحسب نوع الاشتراك
 * - تحديث مخصص (تاريخ من/إلى)
 */
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/includes/functions.php';
require_login();
require_role([ROLE_SUPER_ADMIN, ROLE_PLATFORM_EMPLOYEE, ROLE_UNIVERSITY_MANAGER, ROLE_COMPANY_MANAGER]);
$page_title = 'تحديث تواريخ الاشتراك بالجملة';
$user = current_user();

// POST: تنفيذ التحديث
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['do'] ?? '') === 'update') {
    $scope = $_POST['scope'] ?? 'all'; // all / type
    $filterType = trim($_POST['filter_type'] ?? ''); // شهري/نصف سنوي/سنوي
    $newStart = $_POST['new_start'] ?? '';
    $newEnd = $_POST['new_end'] ?? '';
    $updateStatus = trim($_POST['update_status'] ?? '');
    
    if (!$newStart || !$newEnd) {
        flash('danger', 'تواريخ البداية والنهاية مطلوبة');
        header('Location: update_subscriptions.php');
        exit;
    }
    
    // بناء الشرط
    $where = '1=1';
    $params = array();
    if ($scope === 'type' && $filterType) {
        // نبحث في notes JSON عن subscription_type_name
        $where .= " AND (notes LIKE ? OR subscription_type_name = ?)";
        $params[] = '%"' . $filterType . '"%';
        $params[] = $filterType;
    }
    
    // tenant filter
    $roleId = (int)$user['role_id'];
    if (in_array($roleId, [ROLE_UNIVERSITY_MANAGER, ROLE_UNIVERSITY_EMPLOYEE])) {
        $where .= " AND university_id = ?";
        $params[] = (int)($user['university_id'] ?? 0);
    } elseif (in_array($roleId, [ROLE_COMPANY_MANAGER, ROLE_COMPANY_EMPLOYEE])) {
        $where .= " AND company_id = ?";
        $params[] = (int)($user['company_id'] ?? 0);
    }
    
    try {
        // تحديث جدول subscribers (المفعلين)
        $sqlSub = "UPDATE subscribers SET subscription_start = ?, subscription_end = ?";
        if ($updateStatus) {
            $sqlSub .= ", subscription_status = ?";
            $paramsSub = array_merge([$newStart, $newEnd, $updateStatus], $params);
        } else {
            $paramsSub = array_merge([$newStart, $newEnd], $params);
        }
        // إضافة شرط WHERE
        $whereSub = '1=1';
        $paramsSubFinal = array_merge([$newStart, $newEnd], []);
        if ($updateStatus) { $paramsSubFinal[] = $updateStatus; }
        if ($scope === 'type' && $filterType) {
            $whereSub .= " AND (subscription_type_name = ? OR notes LIKE ?)";
            $paramsSubFinal[] = $filterType;
            $paramsSubFinal[] = '%"' . $filterType . '"%';
        }
        if (in_array($roleId, [ROLE_UNIVERSITY_MANAGER, ROLE_UNIVERSITY_EMPLOYEE])) {
            $whereSub .= " AND university_id = ?";
            $paramsSubFinal[] = (int)($user['university_id'] ?? 0);
        }
        
        $stmt = db()->prepare("UPDATE subscribers SET subscription_start = ?, subscription_end = ?" . 
            ($updateStatus ? ", subscription_status = ?" : "") . 
            " WHERE " . $whereSub);
        $stmt->execute($paramsSubFinal);
        $affectedSub = $stmt->rowCount();
        
        // تحديث جدول subscription_requests (المنتظرين)
        $whereReq = '1=1';
        $paramsReq = array_merge([$newStart, $newEnd], []);
        if ($updateStatus) {} // لا نحدث status في الطلبات
        if ($scope === 'type' && $filterType) {
            $whereReq .= " AND (notes LIKE ?)";
            $paramsReq[] = '%"' . $filterType . '"%';
        }
        if (in_array($roleId, [ROLE_UNIVERSITY_MANAGER, ROLE_UNIVERSITY_EMPLOYEE])) {
            $whereReq .= " AND university_id = ?";
            $paramsReq[] = (int)($user['university_id'] ?? 0);
        }
        
        $stmtReq = db()->prepare("UPDATE subscription_requests SET notes = JSON_SET(notes, '$.subscription_start', ?, '$.subscription_end', ?) WHERE " . $whereReq);
        $stmtReq->execute($paramsReq);
        $affectedReq = $stmtReq->rowCount();
        
        audit_log('bulk_update_subscriptions', 'subscribers', "تحديث بالجملة: start=$newStart, end=$newEnd, scope=$scope, type=$filterType, subs=$affectedSub, reqs=$affectedReq", 'subscriber', 0);
        flash('success', "تم تحديث $affectedSub مشترك مفعّل + $affectedReq طلب منتظر");
    } catch (Throwable $e) {
        flash('danger', 'خطأ: ' . $e->getMessage());
    }
    header('Location: update_subscriptions.php');
    exit;
}

// إحصائيات سريعة
$totalSubs = safe_count("SELECT COUNT(*) FROM subscribers WHERE active = 1");
$totalPending = safe_count("SELECT COUNT(*) FROM subscription_requests WHERE status = 'pending'");
$yearlyCount = safe_count("SELECT COUNT(*) FROM subscribers WHERE subscription_type_name = 'سنوي' OR notes LIKE '%"سنوي"%'");
$halfYearCount = safe_count("SELECT COUNT(*) FROM subscribers WHERE subscription_type_name = 'نصف سنوي' OR notes LIKE '%"نصف سنوي"%'");
$monthlyCount = safe_count("SELECT COUNT(*) FROM subscribers WHERE subscription_type_name = 'شهري' OR notes LIKE '%"شهري"%'");

include __DIR__ . '/includes/header.php';
?>
<div class="container-fluid py-4">
    <h3><i class="bi bi-calendar-range-fill"></i> <?= $page_title ?></h3>
    
    <div class="alert alert-warning">
        <i class="bi bi-exclamation-triangle"></i>
        <strong>تحذير:</strong> هذه الأداة تعدّل تواريخ الاشتراك لعدد كبير من المشتركين دفعة واحدة.
        تأكد من التواريخ قبل التنفيذ.
    </div>
    
    <div class="row mb-3">
        <div class="col-md-3"><div class="card text-center"><div class="card-body"><h5><?= $totalSubs ?></h5><small class="text-muted">مشترك مفعّل</small></div></div></div>
        <div class="col-md-3"><div class="card text-center"><div class="card-body"><h5 class="text-warning"><?= $totalPending ?></h5><small class="text-muted">طلب منتظر</small></div></div></div>
        <div class="col-md-2"><div class="card text-center"><div class="card-body"><h6>سنوي: <?= $yearlyCount ?></h6></div></div></div>
        <div class="col-md-2"><div class="card text-center"><div class="card-body"><h6>نصف سنوي: <?= $halfYearCount ?></h6></div></div></div>
        <div class="col-md-2"><div class="card text-center"><div class="card-body"><h6>شهري: <?= $monthlyCount ?></h6></div></div></div>
    </div>
    
    <div class="card">
        <div class="card-header bg-primary text-white"><i class="bi bi-pencil-square"></i> تحديث التواريخ</div>
        <div class="card-body">
            <form method="POST" action="" onsubmit="return confirm('تأكيد: سيتم تحديث التواريخ لكل المشتركين المطابقين. متأكد؟')">
                <input type="hidden" name="do" value="update">
                
                <div class="mb-3">
                    <label class="form-label fw-bold">النطاق</label>
                    <div class="form-check">
                        <input type="radio" name="scope" id="scope_all" value="all" class="form-check-input" checked onchange="toggleScope()">
                        <label class="form-check-label" for="scope_all">كل المشتركين</label>
                    </div>
                    <div class="form-check">
                        <input type="radio" name="scope" id="scope_type" value="type" class="form-check-input" onchange="toggleScope()">
                        <label class="form-check-label" for="scope_type">بحسب نوع الاشتراك</label>
                    </div>
                </div>
                
                <div class="mb-3" id="typeFilter" style="display:none">
                    <label class="form-label fw-bold">نوع الاشتراك</label>
                    <select name="filter_type" class="form-select">
                        <option value="سنوي">سنوي</option>
                        <option value="نصف سنوي">نصف سنوي</option>
                        <option value="شهري">شهري</option>
                    </select>
                </div>
                
                <div class="row g-3">
                    <div class="col-md-4">
                        <label class="form-label fw-bold">تاريخ بداية جديد *</label>
                        <input type="date" name="new_start" class="form-control" required value="<?= date('Y-m-d') ?>">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label fw-bold">تاريخ نهاية جديد *</label>
                        <input type="date" name="new_end" class="form-control" required>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label fw-bold">تحديث الحالة (اختياري)</label>
                        <select name="update_status" class="form-select">
                            <option value="">— لا تغير —</option>
                            <option value="نشط">نشط</option>
                            <option value="موقوف">موقوف</option>
                            <option value="منتهي">منتهي</option>
                        </select>
                    </div>
                </div>
                
                <!-- اختصارات سريعة -->
                <div class="mt-3">
                    <label class="form-label small fw-bold">اختصارات سريعة:</label>
                    <div class="d-flex gap-2 flex-wrap">
                        <button type="button" class="btn btn-outline-info btn-sm" onclick="setDates('<?= date('Y-m-d') ?>', '<?= date('Y-m-d', strtotime('+1 year')) ?>')">سنة كاملة (من اليوم)</button>
                        <button type="button" class="btn btn-outline-info btn-sm" onclick="setDates('<?= date('Y-m-d') ?>', '<?= date('Y-m-d', strtotime('+6 months')) ?>')">نصف سنوي (من اليوم)</button>
                        <button type="button" class="btn btn-outline-info btn-sm" onclick="setDates('<?= date('Y-m-d') ?>', '<?= date('Y-m-d', strtotime('+1 month')) ?>')">شهري (من اليوم)</button>
                        <button type="button" class="btn btn-outline-info btn-sm" onclick="setDates('<?= date('Y-09-01') ?>', '<?= date('Y-08-31', strtotime('+1 year')) ?>')">سنة دراسية (سبتمبر → أغسطس)</button>
                        <button type="button" class="btn btn-outline-info btn-sm" onclick="setDates('<?= date('Y-02-01') ?>', '<?= date('Y-06-30') ?>')">تيرم ربيعي (فبراير → يونيو)</button>
                        <button type="button" class="btn btn-outline-info btn-sm" onclick="setDates('<?= date('Y-09-01') ?>', '<?= date('Y-01-31', strtotime('+1 year')) ?>')">تيرم خريفي (سبتمبر → يناير)</button>
                    </div>
                </div>
                
                <div class="mt-3">
                    <button type="submit" class="btn btn-primary btn-lg"><i class="bi bi-check-circle-fill"></i> تنفيذ التحديث</button>
                </div>
            </form>
        </div>
    </div>
</div>
<script>
function toggleScope() {
    var isType = document.getElementById('scope_type').checked;
    document.getElementById('typeFilter').style.display = isType ? 'block' : 'none';
}
function setDates(start, end) {
    document.querySelector('input[name="new_start"]').value = start;
    document.querySelector('input[name="new_end"]').value = end;
}
</script>
<?php include __DIR__ . '/includes/footer.php'; ?>
