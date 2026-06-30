<?php
/**
 * ============================================================
 * activate.php - v9.16 (admin activation page)
 *
 * Rebuilt flow:
 *  - On page load, fetch all pending `subscription_requests`
 *    (created by subscribers when they submit their activation
 *    form in subscriber/activate.php).
 *  - For each request, search the `subscribers` table by
 *    national_id / phone / full_name to detect old vs new
 *    subscribers and pre-fill the form with their previous
 *    subscription data.
 *  - Admin types the REQUIRED `payment_ref` (الرقم المرجعي),
 *    selects a company, and Approves/Rejects.
 *  - Approve → UPDATE (old) or INSERT (new) into `subscribers`,
 *    set `subscriber_users.status = 'approved'` (NOT linked yet,
 *    they must upload 3 photos first), insert into
 *    `subscription_history`, redirect back here.
 *  - Reject  → set `subscription_requests.status = 'rejected'`
 *    with reason, also set `subscriber_users.status='rejected'`
 *    so the login page shows "برجاء التواصل مع الجامعة".
 *
 * Subscription types (only these 4):
 *   daily (يومي), monthly (شهري), half_year (نصف سنوي),
 *   yearly (سنوي)
 * ============================================================
 */
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/includes/functions.php';
require_login();
require_role([ROLE_SUPER_ADMIN, ROLE_PLATFORM_EMPLOYEE, ROLE_COMPANY_MANAGER, ROLE_COMPANY_EMPLOYEE]);

$user       = current_user();
$activePage = 'activate';
$page_title = t('activate.admin_title');

/* ============================================================
 * POST: Approve
 * ============================================================ */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['do'] ?? '') === 'approve') {
    $reqId      = (int)$_POST['request_id'];
    $companyId  = (int)$_POST['company_id'];
    $paymentRef = trim($_POST['payment_ref'] ?? '');

    try {
        if ($paymentRef === '') {
            throw new Exception(t('activate.payment_ref_required'));
        }
        if ($companyId <= 0) {
            throw new Exception(t('common.choose'));
        }

        // 1) جلب الطلب
        $sr = safe_fetch(
            "SELECT sr.*, u.name AS university_name
             FROM subscription_requests sr
             LEFT JOIN universities u ON u.id = sr.university_id
             WHERE sr.id = ? LIMIT 1",
            array($reqId)
        );
        if (!$sr) {
            throw new Exception(t('activate.err_request_not_found'));
        }
        if ($sr['status'] !== 'pending') {
            throw new Exception(t('activate.err_request_not_found'));
        }

        // 2) decode notes JSON (subscriber form metadata)
        $meta = $sr['notes'] ? json_decode($sr['notes'], true) : array();
        if (!is_array($meta)) $meta = array();

        $amount           = (float)($meta['amount_paid'] ?? 0);
        $bookingType      = $meta['booking_type'] ?? 'monthly';
        $paymentDate      = $meta['payment_date'] ?? date('Y-m-d');
        $profession       = $meta['profession'] ?? '';
        $faculty          = $sr['faculty'] ?? ($meta['faculty'] ?? '');
        $subscriberUserId = (int)($meta['subscriber_user_id'] ?? 0);

        // 3) حساب تواريخ الاشتراك بناءً على booking_type
        $start = date('Y-m-d');
        switch ($bookingType) {
            case 'daily':     $end = date('Y-m-d', strtotime('+1 day'));    break;
            case 'monthly':   $end = date('Y-m-d', strtotime('+1 month')); break;
            case 'half_year': $end = date('Y-m-d', strtotime('+6 months'));break;
            case 'yearly':
            default:          $end = date('Y-m-d', strtotime('+1 year'));  break;
        }

        // 4) البحث عن مشترك قديم (national_id / phone / full_name)
        $sub = null;
        if (!empty($sr['national_id'])) {
            $sub = safe_fetch(
                "SELECT s.*, c.name AS company_name FROM subscribers s LEFT JOIN companies c ON c.id = s.company_id WHERE s.national_id = ? ORDER BY s.id DESC LIMIT 1",
                array($sr['national_id'])
            );
        }
        if (!$sub && !empty($sr['phone'])) {
            $sub = safe_fetch(
                "SELECT s.*, c.name AS company_name FROM subscribers s LEFT JOIN companies c ON c.id = s.company_id WHERE s.phone = ? ORDER BY s.id DESC LIMIT 1",
                array($sr['phone'])
            );
        }
        if (!$sub && !empty($sr['full_name'])) {
            $sub = safe_fetch(
                "SELECT s.*, c.name AS company_name FROM subscribers s LEFT JOIN companies c ON c.id = s.company_id WHERE s.full_name = ? ORDER BY s.id DESC LIMIT 1",
                array($sr['full_name'])
            );
        }

        $gender     = $sr['gender'] ?? 'male';
        $birthMonth = (int)($sr['birth_month'] ?? 1);
        if ($birthMonth < 1 || $birthMonth > 12) $birthMonth = 1;

        if ($sub) {
            // ===== مشترك قديم: UPDATE =====
            $subId     = (int)$sub['id'];
            $subNumber = $sub['subscriber_number'];

            // تجديد الرقم لو مش موجود
            if (empty($subNumber)) {
                $subNumber = generateSubscriberNumber((int)$sr['university_id'], $companyId, $gender, $birthMonth);
            }

            $ok = safe_execute(
                "UPDATE subscribers
                 SET full_name = ?, national_id = ?, phone = ?, university_id = ?, company_id = ?,
                     faculty = ?, gender = ?, birth_month = ?,
                     subscription_type_name = ?, subscription_amount = ?,
                     subscription_start = ?, subscription_end = ?,
                     subscription_status = ?,
                     active = 1, is_activated = 0, activated_by = ?, activated_at = NOW(),
                     updated_at = NOW(), subscriber_number = ?
                 WHERE id = ?",
                array(
                    $sr['full_name'],
                    $sr['national_id'] ?: null,
                    $sr['phone'],
                    (int)$sr['university_id'],
                    $companyId,
                    $faculty,
                    $gender,
                    $birthMonth,
                    $bookingType,
                    $amount > 0 ? $amount : null,
                    $start,
                    $end,
                    'نشط',
                    (int)$user['id'],
                    $subNumber,
                    $subId
                )
            );
            if (!$ok) throw new Exception(t('activate.err_create_subscriber_failed'));
        } else {
            // ===== مشترك جديد: INSERT =====
            $subNumber = generateSubscriberNumber((int)$sr['university_id'], $companyId, $gender, $birthMonth);
            $ok = safe_execute(
                "INSERT INTO subscribers
                 (subscriber_number, full_name, national_id, phone, username, password_hash,
                  university_id, company_id, faculty, gender, birth_month,
                  subscription_type_name, subscription_amount, subscription_start, subscription_end,
                  subscription_status, active, is_activated, activated_by, activated_at, created_at, updated_at)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 1, 0, ?, NOW(), NOW(), NOW())",
                array(
                    $subNumber,
                    $sr['full_name'],
                    $sr['national_id'] ?: null,
                    $sr['phone'],
                    $sr['phone'],
                    password_hash('123456', PASSWORD_BCRYPT),
                    (int)$sr['university_id'],
                    $companyId,
                    $faculty,
                    $gender,
                    $birthMonth,
                    $bookingType,
                    $amount > 0 ? $amount : null,
                    $start,
                    $end,
                    'نشط',
                    (int)$user['id']
                )
            );
            if (!$ok) throw new Exception(t('activate.err_create_subscriber_failed'));
            $subId = (int)db()->lastInsertId();
        }

        // 5) ربط subscriber_users بالـ subscriber + الحالة = approved (في انتظار الصور)
        // v9.18: fallback - لو subscriber_user_id = 0، ابحث بالهاتف
        if ($subscriberUserId <= 0 && !empty($sr['phone'])) {
            $suRow = safe_fetch("SELECT id FROM subscriber_users WHERE phone = ? ORDER BY id DESC LIMIT 1", array($sr['phone']));
            if ($suRow) $subscriberUserId = (int)$suRow['id'];
        }
        if ($subscriberUserId > 0) {
            // v9.22: subscriber_users ما فيهوش عمود subscriber_number — نشيله من الـ UPDATE
            safe_execute(
                "UPDATE subscriber_users
                 SET subscriber_id = ?, company_id = ?, status = 'approved',
                     full_name = ?, national_id = ?, university_id = ?,
                     reviewed_by = ?, reviewed_at = NOW(), updated_at = NOW()
                 WHERE id = ?",
                array($subId, $companyId, $sr['full_name'], $sr['national_id'] ?: null, (int)$sr['university_id'], (int)$user['id'], $subscriberUserId)
            );
            // حفظ subscriber_number في notes (لأن الجدول ما عليهوش عمود خاص)
            $suNotes = safe_fetch("SELECT notes FROM subscriber_users WHERE id = ? LIMIT 1", array($subscriberUserId));
            $notesData = $suNotes && $suNotes['notes'] ? json_decode($suNotes['notes'], true) : array();
            if (!is_array($notesData)) $notesData = array();
            $notesData['subscriber_number'] = $subNumber;
            safe_execute("UPDATE subscriber_users SET notes = ? WHERE id = ?", array(json_encode($notesData), $subscriberUserId));
        }

        // 6) تحديث حالة subscription_requests
        safe_execute(
            "UPDATE subscription_requests SET status = 'activated', reviewed_by = ?, reviewed_at = NOW(), updated_at = NOW() WHERE id = ?",
            array((int)$user['id'], $reqId)
        );

        // 7) إدراج في subscription_history (سجل الاشتراك السنوي)
        $year = (int)date('Y');
        safe_execute(
            "INSERT INTO subscription_history
             (subscriber_id, year, amount, payment_status, payment_ref, payment_date, company_id, notes, created_at)
             VALUES (?, ?, ?, 'paid', ?, ?, ?, ?, NOW())",
            array(
                $subId,
                $year,
                $amount > 0 ? $amount : null,
                $paymentRef,
                $paymentDate ?: null,
                $companyId,
                json_encode(array(
                    'booking_type'  => $bookingType,
                    'profession'    => $profession,
                    'request_id'    => $reqId,
                    'activated_by'  => (int)$user['id'],
                ))
            )
        );

        audit_log('activate_subscription', 'subscription_requests', "تفعيل طلب: {$sr['full_name']} - رقم: $subNumber", 'subscriber', $subId);
        flash('success', t('activate.flash_approved'));
    } catch (Throwable $e) {
        flash('danger', $e->getMessage());
    }
    header('Location: activate.php');
    exit;
}

/* ============================================================
 * POST: Reject
 * ============================================================ */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['do'] ?? '') === 'reject') {
    $reqId  = (int)$_POST['request_id'];
    $reason = trim($_POST['rejection_reason'] ?? '');
    try {
        $sr = safe_fetch("SELECT * FROM subscription_requests WHERE id = ? LIMIT 1", array($reqId));
        if (!$sr) throw new Exception(t('activate.err_request_not_found'));

        $meta = $sr['notes'] ? json_decode($sr['notes'], true) : array();
        if (!is_array($meta)) $meta = array();
        $subscriberUserId = (int)($meta['subscriber_user_id'] ?? 0);

        // رفض الطلب في subscription_requests
        safe_execute(
            "UPDATE subscription_requests SET status = 'rejected', rejection_reason = ?, reviewed_by = ?, reviewed_at = NOW(), updated_at = NOW() WHERE id = ?",
            array($reason, (int)$user['id'], $reqId)
        );

        // تحديث حالة subscriber_users = rejected (بدون rejection_reason لأن العمود غير موجود في الجدول)
        if ($subscriberUserId > 0) {
            safe_execute(
                "UPDATE subscriber_users SET status = 'rejected', reviewed_by = ?, reviewed_at = NOW(), updated_at = NOW() WHERE id = ?",
                array((int)$user['id'], $subscriberUserId)
            );
        }

        audit_log('reject_subscription', 'subscription_requests', "رفض طلب: {$sr['full_name']} - السبب: $reason", 'subscription_request', $reqId);
        flash('success', t('activate.flash_rejected'));
    } catch (Throwable $e) {
        flash('danger', $e->getMessage());
    }
    header('Location: activate.php');
    exit;
}

/* ============================================================
 * v9.58: POST: Approve Visitor (تفعيل انضمام زائر للمنصة)
 * v9.58: ننشئ سجل في subscribers (زي المشترك بالظبط) + subscriber_type='زائر'
 *        بكده الزائر يقدر يسجل ركوب زي المشترك بدون مشاكل UNIQUE KEY
 * ============================================================ */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['do'] ?? '') === 'approve_visitor') {
    $reqId = (int)($_POST['request_id'] ?? 0);
    $suId = (int)($_POST['subscriber_user_id'] ?? 0);
    if ($reqId) {
        try {
            // جلب بيانات الطلب
            $sr = safe_fetch("SELECT * FROM subscription_requests WHERE id = ? LIMIT 1", array($reqId));
            if (!$sr) throw new Exception('الطلب غير موجود');

            $meta = $sr['notes'] ? json_decode($sr['notes'], true) : array();
            if (!is_array($meta)) $meta = array();

            // لو suId فاضي، نلاقيه بالـ phone
            if ($suId <= 0 && !empty($sr['phone'])) {
                $suRow = safe_fetch("SELECT id FROM subscriber_users WHERE phone = ? ORDER BY id DESC LIMIT 1", array($sr['phone']));
                if ($suRow) $suId = (int)$suRow['id'];
            }

            // جنس الزائر
            $gender = $sr['gender'] ?? ($meta['gender'] ?? 'male');
            $birthMonth = (int)($sr['birth_month'] ?? 1);
            if ($birthMonth < 1 || $birthMonth > 12) $birthMonth = 1;

            // v9.58: إنشاء سجل في subscribers (زي المشترك)
            // بس subscriber_type = 'زائر' + subscription_end = NULL (لا نهائي)
            $subNumber = generateSubscriberNumber((int)$sr['university_id'], 0, $gender, $birthMonth);
            $subOk = safe_execute(
                "INSERT INTO subscribers
                 (subscriber_number, full_name, national_id, phone, username, password_hash,
                  university_id, company_id, faculty, gender, birth_month,
                  subscriber_type, subscription_type_name, subscription_amount,
                  subscription_start, subscription_end,
                  subscription_status, active, is_activated, activated_by, activated_at, created_at, updated_at)
                 VALUES (?, ?, ?, ?, ?, ?, ?, NULL, ?, ?, ?, 'زائر', 'visitor', NULL, CURDATE(), NULL, 'نشط', 1, 1, ?, NOW(), NOW(), NOW())",
                array(
                    $subNumber,
                    $sr['full_name'],
                    $sr['national_id'] ?: null,
                    $sr['phone'],
                    $sr['phone'],
                    password_hash('123456', PASSWORD_BCRYPT),
                    (int)$sr['university_id'],
                    $sr['faculty'] ?? ($meta['profession'] ?? ''),
                    $gender,
                    $birthMonth,
                    (int)$user['id']
                )
            );

            $subId = 0;
            if ($subOk) {
                $subId = (int)db()->lastInsertId();
            }

            // fallback: لو INSERT فشل (مثلاً عمود ناقص) نحاول أبسط
            if (!$subOk || $subId <= 0) {
                $subOk = safe_execute(
                    "INSERT INTO subscribers (subscriber_number, full_name, national_id, phone, university_id, subscriber_type, active, is_activated, created_at)
                     VALUES (?, ?, ?, ?, ?, 'زائر', 1, 1, NOW())",
                    array($subNumber, $sr['full_name'], $sr['national_id'] ?: null, $sr['phone'], (int)$sr['university_id'])
                );
                if ($subOk) $subId = (int)db()->lastInsertId();
            }

            // تحديث subscription_requests → activated
            safe_execute(
                "UPDATE subscription_requests SET status = 'activated', reviewed_by = ?, reviewed_at = NOW(), updated_at = NOW() WHERE id = ?",
                array((int)$user['id'], $reqId)
            );

            // تحديث subscriber_users → approved + ربط بـ subscriber_id
            if ($suId > 0) {
                if ($subId > 0) {
                    safe_execute(
                        "UPDATE subscriber_users SET status = 'approved', subscriber_id = ?, reviewed_by = ?, reviewed_at = NOW(), updated_at = NOW() WHERE id = ?",
                        array($subId, (int)$user['id'], $suId)
                    );
                } else {
                    safe_execute(
                        "UPDATE subscriber_users SET status = 'approved', reviewed_by = ?, reviewed_at = NOW(), updated_at = NOW() WHERE id = ?",
                        array((int)$user['id'], $suId)
                    );
                }
            }

            // حفظ subscriber_number في notes
            if ($suId > 0 && $subId > 0) {
                $suNotes = safe_fetch("SELECT notes FROM subscriber_users WHERE id = ? LIMIT 1", array($suId));
                $notesData = $suNotes && $suNotes['notes'] ? json_decode($suNotes['notes'], true) : array();
                if (!is_array($notesData)) $notesData = array();
                $notesData['subscriber_number'] = $subNumber;
                $notesData['subscriber_id'] = $subId;
                safe_execute("UPDATE subscriber_users SET notes = ? WHERE id = ?", array(json_encode($notesData), $suId));
            }

            audit_log('visitor_activate', 'subscription_requests', "تفعيل زائر: {$sr['full_name']} - رقم: $subNumber (subscribers #$subId)", 'subscriber', $subId);
            flash('success', 'تم تفعيل الزائر — رقم: ' . $subNumber . ' — سيظهر له زر "تقديم على زيارة" عند تسجيل الدخول');
        } catch (Throwable $e) { flash('danger', $e->getMessage()); }
    }
    header('Location: activate.php');
    exit;
}

/* ============================================================
 * GET: عرض الطلبات pending (مشتركين + زوار) مع البحث التلقائي عن مشتركين قدامى
 * ============================================================ */

// v9.50: كل الطلبات من subscription_requests (مشتركين + زوار)
// الزائر بيخزن user_type='visitor' في notes
$pendingRequests = safe_fetch_all(
    "SELECT sr.*, u.name AS university_name
     FROM subscription_requests sr
     LEFT JOIN universities u ON u.id = sr.university_id
     WHERE sr.status = 'pending'
     ORDER BY sr.created_at DESC
     LIMIT 200"
);

// لكل طلب، ابحث عن مشترك قديم + حدد نوع الطلب (subscriber/visitor)
$allRequests = array();
foreach ($pendingRequests as $r) {
    $r['_meta'] = $r['notes'] ? json_decode($r['notes'], true) : array();
    if (!is_array($r['_meta'])) $r['_meta'] = array();
    // v9.50: نوع الطلب من notes
    $r['req_type'] = $r['_meta']['user_type'] ?? 'subscriber';
    $r['_old_sub'] = null;
    $allRequests[] = $r;
}
// ترتيب حسب التاريخ
usort($allRequests, function($a, $b) {
    return strcmp($b['created_at'] ?? '', $a['created_at'] ?? '');
});

$companies = safe_fetch_all("SELECT id, name, code FROM companies WHERE active = 1 ORDER BY name");

// خريطة أنواع الاشتراك
$bookingLabels = array(
    'daily'     => t('booking.type_daily'),
    'monthly'   => t('subscribers_add.sub_type_monthly'),
    'half_year' => t('subscribers_add.sub_type_half_year'),
    'yearly'    => t('subscribers_add.sub_type_yearly'),
);

include __DIR__ . '/includes/header.php';
?>
<div class="container-fluid py-4">
    <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
        <h3 class="mb-0"><i class="bi bi-person-check-fill"></i> <?= t('activate.admin_title') ?></h3>
        <a href="activate.php" class="btn btn-outline-secondary btn-sm"><i class="bi bi-arrow-clockwise"></i> <?= t('btn.update') ?></a>
    </div>

    <?php if (empty($allRequests)): ?>
        <div class="card"><div class="card-body text-center py-5 text-muted">
            <i class="bi bi-inbox" style="font-size:60px"></i>
            <h5 class="mt-3"><?= t('activate.no_requests') ?></h5>
        </div></div>
    <?php else: ?>
        <?php foreach ($allRequests as $sr):
            $meta        = $sr['_meta'] ?? array();
            $oldSub      = $sr['_old_sub'] ?? null;
            $isOld       = !empty($oldSub);
            $isVisitor   = ($sr['req_type'] ?? '') === 'visitor';
            $bookingType = $meta['booking_type'] ?? 'monthly';
            $bookingLbl  = $bookingLabels[$bookingType] ?? $bookingType;
        ?>
        <div class="card mb-3" id="req-<?= (int)$sr['id'] ?>" style="<?= $isVisitor ? 'border-left:4px solid #198754' : '' ?>">
            <div class="card-header d-flex justify-content-between align-items-center flex-wrap gap-2"
                 style="background:<?= $isVisitor ? '#f0fff4' : ($isOld ? '#fff8e1' : '#e7f3ff') ?>;border-<?= is_rtl() ? 'right' : 'left' ?>:4px solid <?= $isVisitor ? '#198754' : ($isOld ? '#ff9800' : '#1877f2') ?>">
                <div>
                    <strong class="fs-5"><?= sanitize($sr['full_name']) ?></strong>
                    <?php if ($isVisitor): ?>
                        <span class="badge bg-success ms-2"><i class="bi bi-person-plus"></i> زائر</span>
                    <?php else: ?>
                        <span class="badge bg-<?= $isOld ? 'warning text-dark' : 'info' ?> ms-2">
                            <i class="bi bi-<?= $isOld ? 'person-fill-gear' : 'person-plus' ?>"></i>
                            <?= $isOld ? t('activate.old_subscriber') : t('activate.new_subscriber') ?>
                        </span>
                    <?php endif; ?>
                </div>
                <small class="text-muted">
                    <i class="bi bi-clock"></i> <?= sanitize($sr['created_at']) ?>
                    <?php if (!empty($sr['university_name'])): ?> · <i class="bi bi-building"></i> <?= sanitize($sr['university_name']) ?><?php endif; ?>
                </small>
            </div>
            <div class="card-body">
                <div class="row g-3">
                    <div class="col-md-4"><small class="text-muted d-block"><?= t('activate.phone_label') ?></small><code><?= sanitize($sr['phone'] ?? '—') ?></code></div>
                    <div class="col-md-4"><small class="text-muted d-block"><?= t('activate.national_label') ?></small><code><?= sanitize($sr['national_id'] ?: '—') ?></code></div>
                    <div class="col-md-4"><small class="text-muted d-block"><?= t('activate_req.profession') ?></small><span><?= sanitize($meta['profession'] ?? '—') ?></span></div>

                    <?php if ($isVisitor): ?>
                        <!-- طلب زائر: عرض بطاقة + selfie -->
                        <div class="col-12 mt-2">
                            <small class="text-muted d-block mb-1">صور الزائر — اضغط على الصورة لتكبيرها</small>
                            <div class="d-flex align-items-start gap-2 flex-wrap">
                                <?php $idCardUrl = $sr['photo_url'] ?? ($meta['id_card_url'] ?? ''); ?>
                                <?php if (!empty($idCardUrl)): ?>
                                <div style="position:relative;cursor:pointer" onclick="enlargeImage('<?= sanitize($idCardUrl) ?>')">
                                    <img src="<?= sanitize($idCardUrl) ?>" alt="id_card" style="width:120px;height:120px;object-fit:cover;border:3px solid #198754;border-radius:8px" onerror="this.style.display='none';this.nextElementSibling.style.display='flex'">
                                    <div style="display:none;width:120px;height:120px;align-items:center;justify-content:center;background:#f0f0f0;border:3px solid #198754;border-radius:8px;color:#999"><i class="bi bi-image" style="font-size:30px"></i></div>
                                    <div style="position:absolute;top:2px;left:2px;background:rgba(0,0,0,.6);color:#fff;border-radius:4px;padding:1px 5px;font-size:9px;cursor:pointer"><i class="bi bi-zoom-in"></i> بطاقة</div>
                                </div>
                                <?php endif; ?>
                                <?php $selfieUrl = $meta['selfie_url'] ?? ''; ?>
                                <?php if (!empty($selfieUrl)): ?>
                                <div style="position:relative;cursor:pointer" onclick="enlargeImage('<?= sanitize($selfieUrl) ?>')">
                                    <img src="<?= sanitize($selfieUrl) ?>" alt="selfie" style="width:120px;height:120px;object-fit:cover;border:3px solid #1877f2;border-radius:8px" onerror="this.style.display='none';this.nextElementSibling.style.display='flex'">
                                    <div style="display:none;width:120px;height:120px;align-items:center;justify-content:center;background:#f0f0f0;border:3px solid #1877f2;border-radius:8px;color:#999"><i class="bi bi-image" style="font-size:30px"></i></div>
                                    <div style="position:absolute;top:2px;left:2px;background:rgba(0,0,0,.6);color:#fff;border-radius:4px;padding:1px 5px;font-size:9px;cursor:pointer"><i class="bi bi-zoom-in"></i> شخصية</div>
                                </div>
                                <?php endif; ?>
                                <?php if (!empty($idCardUrl)): ?>
                                <button type="button" class="btn btn-sm btn-outline-info py-1" onclick="openAdminOcrDialog('<?= sanitize($idCardUrl) ?>')">
                                    <i class="bi bi-cpu"></i> OCR للبطاقة
                                </button>
                                <?php endif; ?>
                            </div>
                        </div>
                    <?php else: ?>
                        <!-- طلب مشترك: عرض الإيصال -->
                        <div class="col-md-4"><small class="text-muted d-block"><?= t('activate_req.faculty') ?></small><span><?= sanitize($sr['faculty'] ?? '—') ?></span></div>
                        <div class="col-md-4"><small class="text-muted d-block"><?= t('activate_req.amount_paid') ?></small><strong><?= sanitize($meta['amount_paid'] ?? '0') ?> <?= t('common.egp_currency') ?></strong></div>
                        <div class="col-md-4"><small class="text-muted d-block"><?= t('activate_req.booking_type') ?></small><span class="badge bg-secondary"><?= sanitize($bookingLbl) ?></span></div>
                        <div class="col-md-4"><small class="text-muted d-block"><?= t('activate_req.payment_date') ?></small><span><?= sanitize($meta['payment_date'] ?? '—') ?></span></div>
                        <?php
                        $receiptUrl = $meta['attachment_url'] ?? '';
                        if (empty($receiptUrl) && !empty($sr['photo_url'])) {
                            $receiptUrl = $sr['photo_url'];
                        }
                        ?>
                        <?php if (!empty($receiptUrl)): ?>
                        <div class="col-12 mt-2">
                            <small class="text-muted d-block mb-1"><?= t('activate_req.section_attachments') ?> — اضغط على الصورة لتكبيرها</small>
                            <div class="d-flex align-items-start gap-2 flex-wrap">
                                <div style="position:relative;cursor:pointer" onclick="enlargeImage('<?= sanitize($receiptUrl) ?>')">
                                    <img src="<?= sanitize($receiptUrl) ?>" alt="receipt" style="width:150px;height:150px;object-fit:cover;border:3px solid #1877f2;border-radius:8px" onerror="this.style.display='none';this.nextElementSibling.style.display='flex'">
                                    <div style="display:none;width:150px;height:150px;align-items:center;justify-content:center;background:#f0f0f0;border:3px solid #1877f2;border-radius:8px;color:#999"><i class="bi bi-image" style="font-size:40px"></i></div>
                                    <div style="position:absolute;top:2px;left:2px;background:rgba(0,0,0,.6);color:#fff;border-radius:4px;padding:1px 5px;font-size:9px;cursor:pointer"><i class="bi bi-zoom-in"></i> تكبير</div>
                                </div>
                                <div class="d-flex flex-column gap-1">
                                    <a href="<?= sanitize($receiptUrl) ?>" target="_blank" class="btn btn-sm btn-outline-primary py-1"><i class="bi bi-box-arrow-up-right"></i> فتح</a>
                                    <button type="button" class="btn btn-sm btn-outline-info py-1" onclick="openAdminOcrDialog('<?= sanitize($receiptUrl) ?>')">
                                        <i class="bi bi-cpu"></i> OCR استخراج النص
                                    </button>
                                </div>
                            </div>
                        </div>
                        <?php else: ?>
                        <div class="col-12 mt-2">
                            <div class="alert alert-warning py-2 small">
                                <i class="bi bi-exclamation-triangle"></i>
                                لم يتم رفع صورة للإيصال مع هذا الطلب.
                            </div>
                        </div>
                        <?php endif; ?>
                    <?php endif; ?>
                </div>

                <?php if ($isOld && !$isVisitor): ?>
                    <div class="alert alert-warning mt-3 mb-0 py-2">
                        <i class="bi bi-info-circle"></i>
                        <strong><?= t('activate.previous_subscription') ?>:</strong>
                        <?php if (!empty($oldSub['subscriber_number'])): ?> <code><?= sanitize($oldSub['subscriber_number']) ?></code> ·<?php endif; ?>
                        <?= sanitize($oldSub['company_name'] ?? '—') ?>
                        <?php if (!empty($oldSub['subscription_start'])): ?> · <?= sanitize($oldSub['subscription_start']) ?> → <?= sanitize($oldSub['subscription_end'] ?? '—') ?><?php endif; ?>
                    </div>
                <?php endif; ?>

                <hr class="my-3">
                <?php if ($isVisitor): ?>
                    <!-- v9.51: تفعيل زائر = زر موافقة (نفس زر المشترك بس بـ approve_visitor) -->
                    <form method="POST" action="">
                        <input type="hidden" name="do" value="approve_visitor">
                        <input type="hidden" name="request_id" value="<?= (int)$sr['id'] ?>">
                        <input type="hidden" name="subscriber_user_id" value="<?= (int)($meta['subscriber_user_id'] ?? 0) ?>">
                        <div class="row g-2 align-items-end">
                            <div class="col-md-8">
                                <label class="form-label small fw-bold">الجامعة المقصودة بالزيارة</label>
                                <input type="text" class="form-control form-control-sm" value="<?= sanitize($sr['university_name'] ?? '—') ?>" readonly>
                            </div>
                            <div class="col-md-4 d-flex gap-2">
                                <button type="submit" class="btn btn-success btn-sm flex-fill"><i class="bi bi-check-circle"></i> تفعيل الزائر</button>
                                <button type="button" class="btn btn-outline-danger btn-sm" data-bs-toggle="modal" data-bs-target="#rejectModal" data-id="<?= (int)$sr['id'] ?>" data-name="<?= sanitize($sr['full_name']) ?>"><i class="bi bi-x-circle"></i></button>
                            </div>
                        </div>
                    </form>
                <?php else: ?>
                    <!-- أزرار موافقة/رفض المشترك -->
                    <form method="POST" action="">
                        <input type="hidden" name="do" value="approve">
                        <input type="hidden" name="request_id" value="<?= (int)$sr['id'] ?>">
                        <div class="row g-2 align-items-end">
                            <div class="col-md-4">
                                <label class="form-label small fw-bold"><?= t('col.company') ?> <span class="text-danger">*</span></label>
                                <select name="company_id" class="form-select form-select-sm" required>
                                    <option value=""><?= t('common.choose') ?></option>
                                    <?php foreach ($companies as $c): ?>
                                        <option value="<?= (int)$c['id'] ?>" <?= ($isOld && (int)$oldSub['company_id'] === (int)$c['id']) ? 'selected' : '' ?>><?= sanitize($c['name']) ?> (<?= sanitize($c['code']) ?>)</option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label small fw-bold"><?= t('activate_req.payment_ref') ?> <span class="text-danger">*</span></label>
                                <input type="text" name="payment_ref" class="form-control form-control-sm" required placeholder="<?= t('activate_req.payment_ref_ph') ?>" value="<?= sanitize($meta['payment_ref'] ?? '') ?>">
                            </div>
                            <div class="col-md-4 d-flex gap-2">
                                <button type="submit" class="btn btn-success btn-sm flex-fill"><i class="bi bi-check-circle"></i> <?= t('activate.btn_activate') ?></button>
                                <button type="button" class="btn btn-outline-danger btn-sm" data-bs-toggle="modal" data-bs-target="#rejectModal" data-id="<?= (int)$sr['id'] ?>" data-name="<?= sanitize($sr['full_name']) ?>"><i class="bi bi-x-circle"></i></button>
                            </div>
                        </div>
                    </form>
                <?php endif; ?>
            </div>
        </div>
        <?php endforeach; ?>
    <?php endif; ?>
</div>

<div class="modal fade" id="rejectModal" tabindex="-1"><div class="modal-dialog"><div class="modal-content"><form method="POST" action="">
    <input type="hidden" name="do" value="reject"><input type="hidden" name="request_id" id="rm_id">
    <div class="modal-header bg-danger text-white"><h5 class="modal-title"><i class="bi bi-x-circle"></i> <?= t('activate.reject_modal_title') ?></h5><button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button></div>
    <div class="modal-body"><p><?= t('activate.reject_subject') ?> <strong id="rm_name"></strong></p><label class="form-label"><?= t('activate.reject_label') ?></label><textarea name="rejection_reason" class="form-control" rows="3" required></textarea></div>
    <div class="modal-footer"><button type="button" class="btn btn-secondary" data-bs-dismiss="modal"><?= t('btn.cancel') ?></button><button class="btn btn-danger"><?= t('common.confirm_btn') ?></button></div>
</form></div></div></div>

<script>
document.getElementById('rejectModal').addEventListener('show.bs.modal', function(e) {
    var b = e.relatedTarget;
    document.getElementById('rm_id').value = b.dataset.id;
    document.getElementById('rm_name').textContent = b.dataset.name;
});

// v9.39: تكبير الصورة (overlay بملء الشاشة)
function enlargeImage(url) {
    if (!url) return;
    var old = document.getElementById('_adminImageOverlay');
    if (old) old.remove();
    var modal = document.createElement('div');
    modal.id = '_adminImageOverlay';
    modal.style.cssText = 'position:fixed;inset:0;background:rgba(0,0,0,0.95);z-index:99999;display:flex;align-items:center;justify-content:center;flex-direction:column;padding:20px';
    modal.innerHTML = '<button onclick="document.getElementById(\'_adminImageOverlay\').remove()" style="position:absolute;top:15px;left:15px;background:#fff;color:#000;border:none;padding:10px 16px;border-radius:8px;cursor:pointer;font-size:14px;font-weight:700"><i class="bi bi-x-lg"></i></button><img src="' + url + '" alt="" style="max-width:95%;max-height:85vh;border-radius:8px;object-fit:contain">';
    modal.addEventListener('click', function(e) { if (e.target === modal) modal.remove(); });
    document.body.appendChild(modal);
}

// v9.39: OCR modal للأدمن — يستخرج النص من صورة الإيصال
let _adminOcrImage = null;

function openAdminOcrDialog(imageUrl) {
    _adminOcrImage = imageUrl;
    document.getElementById('adminOcrPreview').src = imageUrl;
    document.getElementById('adminOcrPreviewWrap').style.display = '';
    document.getElementById('adminOcrText').value = '';
    new bootstrap.Modal(document.getElementById('adminOcrModal')).show();
}

async function runAdminOcr() {
    if (!_adminOcrImage) return;
    const btn = document.getElementById('adminOcrRunBtn');
    const loading = document.getElementById('adminOcrLoading');
    const textarea = document.getElementById('adminOcrText');
    btn.disabled = true;
    loading.style.display = '';
    textarea.value = 'جاري استخراج النص...';
    try {
        if (typeof Tesseract === 'undefined') {
            await new Promise((resolve, reject) => {
                const s = document.createElement('script');
                s.src = 'https://cdn.jsdelivr.net/npm/tesseract.js@5/dist/tesseract.min.js';
                s.onload = resolve;
                s.onerror = reject;
                document.head.appendChild(s);
            });
        }
        const { data } = await Tesseract.recognize(_adminOcrImage, 'eng+ara', {
            logger: m => {
                if (m.status === 'recognizing text') {
                    textarea.value = 'جاري القراءة: ' + Math.round(m.progress * 100) + '%';
                }
            }
        });
        textarea.value = data.text || 'لم يتم العثور على نص';
    } catch(e) {
        textarea.value = 'خطأ في الاستخراج: ' + e.message;
    } finally {
        btn.disabled = false;
        loading.style.display = 'none';
    }
}

function copyAdminOcrText() {
    const textarea = document.getElementById('adminOcrText');
    textarea.select();
    document.execCommand('copy');
    const btn = event.target.closest('button');
    const orig = btn.innerHTML;
    btn.innerHTML = '<i class="bi bi-check-circle"></i> تم النسخ';
    setTimeout(() => { btn.innerHTML = orig; }, 1500);
}

// v9.39: نسخ نص OCR تلقائياً لحقل الرقم المرجعي في نفس الطلب
function applyOcrToRef(btn) {
    const text = document.getElementById('adminOcrText').value;
    if (!text) return;
    // نبحث عن الـ form اللي فيه الزر
    const form = btn.closest('form');
    if (!form) return;
    const refInput = form.querySelector('input[name="payment_ref"]');
    if (!refInput) {
        alert('حقل الرقم المرجعي غير موجود في هذا النموذج');
        return;
    }
    // نستخرج أرقام متتالية (6+ digits) من النص
    const refMatch = text.match(/\b\d{6,}\b/);
    if (refMatch) {
        refInput.value = refMatch[0];
        refInput.style.background = '#d4edda';
        setTimeout(() => { refInput.style.background = ''; }, 2000);
        alert('تم نسخ الرقم المرجعي: ' + refMatch[0]);
    } else {
        alert('لم يتم العثور على رقم مرجعي في النص. انسخ النص يدوياً من الصندوق أعلاه.');
    }
}
</script>

<!-- v9.39: Modal لـ OCR الإيصال -->
<div class="modal fade" id="adminOcrModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header bg-info text-white">
                <h5 class="modal-title"><i class="bi bi-cpu"></i> استخراج بيانات الإيصال (OCR)</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div id="adminOcrPreviewWrap" class="mb-3 text-center">
                    <img id="adminOcrPreview" style="max-width:100%;max-height:300px;border-radius:8px;border:2px solid #0dcaf0" alt="preview">
                </div>
                <div class="mb-3 text-center">
                    <button type="button" class="btn btn-info" onclick="runAdminOcr()" id="adminOcrRunBtn">
                        <i class="bi bi-cpu"></i> استخراج النص
                    </button>
                    <span id="adminOcrLoading" style="display:none;margin-right:8px">
                        <span class="spinner-border spinner-border-sm text-info"></span>
                        <small class="text-muted">جاري المعالجة...</small>
                    </span>
                </div>
                <div class="mb-3">
                    <label class="form-label fw-bold"><i class="bi bi-file-text"></i> النص المستخرج (يمكنك نسخه)</label>
                    <textarea id="adminOcrText" class="form-control" rows="6" placeholder="سيظهر النص المستخرج هنا..." onclick="this.select()"></textarea>
                    <div class="mt-2 d-flex gap-2 flex-wrap">
                        <button type="button" class="btn btn-sm btn-outline-primary" onclick="copyAdminOcrText()"><i class="bi bi-clipboard"></i> نسخ النص</button>
                        <button type="button" class="btn btn-sm btn-success" onclick="applyOcrToRef(this)"><i class="bi bi-arrow-return-left"></i> نسخ الرقم المرجعي للحقل</button>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">إغلاق</button>
            </div>
        </div>
    </div>
</div>
<?php include __DIR__ . '/includes/footer.php'; ?>
