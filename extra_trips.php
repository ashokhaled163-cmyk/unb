<?php
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/includes/functions.php';
require_login();
require_role([ROLE_SUPER_ADMIN, ROLE_PLATFORM_EMPLOYEE, ROLE_UNIVERSITY_MANAGER, ROLE_UNIVERSITY_EMPLOYEE, ROLE_COMPANY_MANAGER, ROLE_COMPANY_EMPLOYEE, ROLE_SUBSCRIBER]);
$activePage = 'extra_trips';
$page_title = t('extra_trips.title');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $do = $_POST['do'] ?? '';

    if ($do === 'request') {
        // المشترك يطلب رحلة إضافية
        $s = current_subscriber();
        if (!$s) { flash('danger', t('extra_trips.flash_subscribers_only')); header('Location: extra_trips.php'); exit; }
        $direction = $_POST['direction'] ?? 'go';
        $requestDate = $_POST['request_date'] ?? date('Y-m-d');
        $reason = trim($_POST['reason'] ?? '');
        if (!$reason) { flash('danger', t('extra_trips.flash_reason_required')); header('Location: extra_trips.php'); exit; }

        db()->prepare("INSERT INTO extra_trip_requests (subscriber_id, direction, request_date, reason, status)
                        VALUES (?, ?, ?, ?, 'pending')")
            ->execute([$s['id'], $direction, $requestDate, $reason]);
        flash('success', t('extra_trips.flash_sent'));
    }
    elseif ($do === 'company_approve') {
        $id = (int)$_POST['id'];
        db()->prepare("UPDATE extra_trip_requests SET company_approved=1, company_approved_by=?, company_approved_at=NOW(),
                        status=CASE WHEN university_approved=1 THEN 'approved' ELSE 'company_approved' END WHERE id=?")
            ->execute([current_user()['id'], $id]);
        flash('success', t('extra_trips.flash_company_approved'));
    }
    elseif ($do === 'university_approve') {
        $id = (int)$_POST['id'];
        db()->prepare("UPDATE extra_trip_requests SET university_approved=1, university_approved_by=?, university_approved_at=NOW(),
                        status=CASE WHEN company_approved=1 THEN 'approved' ELSE 'company_approved' END WHERE id=?")
            ->execute([current_user()['id'], $id]);
        flash('success', t('extra_trips.flash_university_approved'));
    }
    elseif ($do === 'reject') {
        $id = (int)$_POST['id'];
        db()->prepare("UPDATE extra_trip_requests SET status='rejected', rejection_reason=? WHERE id=?")
            ->execute([trim($_POST['rejection_reason']), $id]);
        flash('success', t('extra_trips.flash_rejected'));
    }
    header('Location: extra_trips.php');
    exit;
}

$status = $_GET['status'] ?? 'all';
$sql = "SELECT et.*, s.full_name, s.subscriber_number, u.name AS uni_name, c.name AS comp_name
        FROM extra_trip_requests et
        JOIN subscribers s ON s.id = et.subscriber_id
        LEFT JOIN universities u ON u.id = s.university_id
        LEFT JOIN companies c ON c.id = s.company_id";
if ($status !== 'all') $sql .= " WHERE et.status = " . db()->quote($status);
$sql .= " ORDER BY et.id DESC LIMIT 100";
$extras = db()->query($sql)->fetchAll();

include __DIR__ . '/includes/header.php';
?>
<div class="container-fluid py-4">
    <div class="d-flex justify-content-between mb-3">
        <h3><i class="bi bi-plus-circle"></i> <?= t('extra_trips.title') ?> (<?= count($extras) ?>)</h3>
        <?php if (current_subscriber()): ?>
        <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#reqModal"><i class="bi bi-plus-circle"></i> <?= t('extra_trips.request_btn') ?></button>
        <?php endif; ?>
    </div>

    <div class="mb-3">
        <div class="btn-group">
            <a href="?status=all" class="btn btn-<?= $status==='all'?'primary':'outline-secondary' ?>"><?= t('common.all') ?></a>
            <a href="?status=pending" class="btn btn-<?= $status==='pending'?'warning':'outline-secondary' ?>"><?= t('extra_trips.status_pending') ?></a>
            <a href="?status=approved" class="btn btn-<?= $status==='approved'?'success':'outline-secondary' ?>"><?= t('extra_trips.status_approved') ?></a>
            <a href="?status=rejected" class="btn btn-<?= $status==='rejected'?'danger':'outline-secondary' ?>"><?= t('extra_trips.status_rejected') ?></a>
        </div>
    </div>

    <div class="card"><div class="card-body">
        <table class="table table-hover">
            <thead class="table-light"><tr><th>#</th><th><?= t('col.name') ?></th><th><?= t('col.direction') ?></th><th><?= t('col.date') ?></th><th><?= t('col.reason') ?></th><th><?= t('extra_trips.col_company_approve') ?></th><th><?= t('extra_trips.col_university_approve') ?></th><th><?= t('common.status_label') ?></th><th class="text-center"><?= t('common.actions_label') ?></th></tr></thead>
            <tbody>
                <?php foreach ($extras as $e): ?>
                    <tr>
                        <td><?= $e['id'] ?></td>
                        <td><?= sanitize($e['full_name']) ?><br><small class="text-muted"><code><?= sanitize($e['subscriber_number']) ?></code></small></td>
                        <td><span class="badge bg-<?= $e['direction']==='go'?'primary':'info' ?>"><?= $e['direction']==='go'?t('direction.go'):t('direction.return') ?></span></td>
                        <td><?= ar_date($e['request_date']) ?></td>
                        <td><small><?= sanitize($e['reason']) ?></small></td>
                        <td><?= $e['company_approved'] ? '<i class="bi bi-check-circle text-success"></i>' : '<i class="bi bi-x-circle text-muted"></i>' ?></td>
                        <td><?= $e['university_approved'] ? '<i class="bi bi-check-circle text-success"></i>' : '<i class="bi bi-x-circle text-muted"></i>' ?></td>
                        <td>
                            <?php
                            $c = ['pending'=>'warning','company_approved'=>'info','approved'=>'success','rejected'=>'danger','completed'=>'secondary'];
                            $l = ['pending'=>t('extra_trips.status_pending'),'company_approved'=>t('extra_trips.status_company_approved'),'approved'=>t('extra_trips.status_approved'),'rejected'=>t('extra_trips.status_rejected'),'completed'=>t('extra_trips.status_completed')];
                            ?>
                            <span class="badge bg-<?= $c[$e['status']] ?? 'secondary' ?>"><?= $l[$e['status']] ?? $e['status'] ?></span>
                        </td>
                        <td class="text-center">
                            <?php if ($e['status'] === 'pending' || $e['status'] === 'company_approved'): ?>
                                <?php if (!$e['company_approved']): ?>
                                <form method="POST" class="d-inline"><input type="hidden" name="do" value="company_approve"><input type="hidden" name="id" value="<?= $e['id'] ?>"><button class="btn btn-sm btn-outline-success" title="<?= t('extra_trips.col_company_approve') ?>"><i class="bi bi-building"></i></button></form>
                                <?php endif; ?>
                                <?php if (!$e['university_approved']): ?>
                                <form method="POST" class="d-inline"><input type="hidden" name="do" value="university_approve"><input type="hidden" name="id" value="<?= $e['id'] ?>"><button class="btn btn-sm btn-outline-primary" title="<?= t('extra_trips.col_university_approve') ?>"><i class="bi bi bi-mortarboard"></i></button></form>
                                <?php endif; ?>
                                <form method="POST" class="d-inline" onsubmit="return confirm('<?= t('extra_trips.reject_confirm') ?>')"><input type="hidden" name="do" value="reject"><input type="hidden" name="id" value="<?= $e['id'] ?>"><input type="hidden" name="rejection_reason" value="مرفوض"><button class="btn btn-sm btn-outline-danger"><i class="bi bi-x"></i></button></form>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div></div>
</div>

<?php if (current_subscriber()): ?>
<div class="modal fade" id="reqModal" tabindex="-1"><div class="modal-dialog"><div class="modal-content"><form method="POST" action="">
    <div class="modal-header bg-primary text-white"><h5 class="modal-title"><?= t('extra_trips.modal_title') ?></h5><button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button></div>
    <div class="modal-body">
        <div class="mb-2"><label class="form-label"><?= t('col.direction') ?></label>
            <select name="direction" class="form-select"><option value="go"><?= t('direction.go') ?></option><option value="return"><?= t('direction.return') ?></option></select>
        </div>
        <div class="mb-2"><label class="form-label"><?= t('extra_trips.date_label') ?></label><input type="date" name="request_date" class="form-control" value="<?= date('Y-m-d') ?>" required></div>
        <div class="mb-2"><label class="form-label"><?= t('extra_trips.reason_label') ?> *</label><textarea name="reason" class="form-control" rows="3" required></textarea></div>
    </div>
    <div class="modal-footer"><button type="button" class="btn btn-secondary" data-bs-dismiss="modal"><?= t('btn.cancel') ?></button><button class="btn btn-primary"><?= t('extra_trips.send_btn') ?></button></div>
</form></div></div></div>
<?php endif; ?>
<?php include __DIR__ . '/includes/footer.php'; ?>
