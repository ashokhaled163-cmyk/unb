<?php
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/includes/functions.php';
require_login();
require_role([ROLE_SUPER_ADMIN, ROLE_UNIVERSITY_ADMIN]);
$user = current_user();

/* ============================================================
 * طابور المزامنة (Sync Queue) - v2.2
 * عرض جميع مهام الاستيراد/التصدير/النسخ مع شريط التقدم
 * ============================================================ */

// إلغاء مهمة
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['do'] ?? '') === 'cancel') {
    $id = (int)$_POST['id'];
    db()->prepare("UPDATE sync_queue SET status='cancelled', completed_at=NOW() WHERE id=? AND status IN ('queued','processing')")
        ->execute([$id]);
    flash('success', t('sync_queue.flash_cancelled'));
    header('Location: sync_queue.php');
    exit;
}

// حذف مهمة
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['do'] ?? '') === 'delete') {
    $id = (int)$_POST['id'];
    db()->prepare("DELETE FROM sync_queue WHERE id=? AND status IN ('completed','failed','cancelled')")
        ->execute([$id]);
    flash('success', t('sync_queue.flash_deleted'));
    header('Location: sync_queue.php');
    exit;
}

// إعادة محاولة مهمة فاشلة
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['do'] ?? '') === 'retry') {
    $id = (int)$_POST['id'];
    db()->prepare("UPDATE sync_queue SET status='queued', started_at=NULL, completed_at=NULL, error_log=NULL, progress=0, processed_records=0, failed_records=0 WHERE id=? AND status='failed'")
        ->execute([$id]);
    flash('success', t('sync_queue.flash_rescheduled'));
    header('Location: sync_queue.php');
    exit;
}

$statusFilter = $_GET['status'] ?? 'all';
$validStatus = ['all','queued','processing','completed','failed','cancelled'];
if (!in_array($statusFilter, $validStatus)) $statusFilter = 'all';

if ($statusFilter === 'all') {
    $jobs = db()->query("SELECT * FROM sync_queue ORDER BY id DESC LIMIT 100")->fetchAll();
} else {
    $stmt = db()->prepare("SELECT * FROM sync_queue WHERE status = ? ORDER BY id DESC LIMIT 100");
    $stmt->execute([$statusFilter]);
    $jobs = $stmt->fetchAll();
}

$page_title = t('sync_queue.title');
$activePage = 'sync_queue';
include __DIR__ . '/includes/header.php';
?>
<div class="container-fluid py-4">
    <h3 class="mb-4"><i class="bi bi-arrow-left-right"></i> <?= t('sync_queue.title') ?></h3>

    <div class="row g-3 mb-3">
        <div class="col-md-3">
            <div class="stat-card">
                <div class="label"><?= t('sync_queue.stat_queued') ?></div>
                <div class="value"><?php
                    echo db()->query("SELECT COUNT(*) FROM sync_queue WHERE status='queued'")->fetchColumn();
                ?></div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="stat-card orange">
                <div class="label"><?= t('sync_queue.stat_processing') ?></div>
                <div class="value"><?php
                    echo db()->query("SELECT COUNT(*) FROM sync_queue WHERE status='processing'")->fetchColumn();
                ?></div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="stat-card green">
                <div class="label"><?= t('sync_queue.stat_completed') ?></div>
                <div class="value"><?php
                    echo db()->query("SELECT COUNT(*) FROM sync_queue WHERE status='completed'")->fetchColumn();
                ?></div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="stat-card dark">
                <div class="label"><?= t('sync_queue.stat_failed') ?></div>
                <div class="value"><?php
                    echo db()->query("SELECT COUNT(*) FROM sync_queue WHERE status='failed'")->fetchColumn();
                ?></div>
            </div>
        </div>
    </div>

    <div class="mb-3">
        <div class="btn-group">
            <a href="?status=all" class="btn btn-<?= $statusFilter==='all'?'primary':'outline-secondary' ?>"><?= t('sync_queue.filter_all') ?></a>
            <a href="?status=queued" class="btn btn-<?= $statusFilter==='queued'?'primary':'outline-secondary' ?>"><?= t('sync_queue.filter_queued') ?></a>
            <a href="?status=processing" class="btn btn-<?= $statusFilter==='processing'?'primary':'outline-secondary' ?>"><?= t('sync_queue.filter_processing') ?></a>
            <a href="?status=completed" class="btn btn-<?= $statusFilter==='completed'?'success':'outline-secondary' ?>"><?= t('sync_queue.filter_completed') ?></a>
            <a href="?status=failed" class="btn btn-<?= $statusFilter==='failed'?'danger':'outline-secondary' ?>"><?= t('sync_queue.filter_failed') ?></a>
        </div>
    </div>

    <div class="card">
        <div class="card-body">
            <?php if (!$jobs): ?>
                <div class="text-center py-5 text-muted">
                    <i class="bi bi-inbox" style="font-size:60px"></i>
                    <h5 class="mt-2"><?= t('sync_queue.empty') ?></h5>
                </div>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table table-hover">
                        <thead class="table-light">
                            <tr>
                                <th>#</th>
                                <th><?= t('sync_queue.col_type') ?></th>
                                <th><?= t('sync_queue.col_module') ?></th>
                                <th><?= t('sync_queue.col_progress') ?></th>
                                <th><?= t('sync_queue.col_records') ?></th>
                                <th><?= t('sync_queue.col_status') ?></th>
                                <th><?= t('sync_queue.col_started') ?></th>
                                <th><?= t('sync_queue.col_finished') ?></th>
                                <th class="text-center"><?= t('common.actions_label') ?></th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($jobs as $j): ?>
                                <tr>
                                    <td><?= $j['id'] ?></td>
                                    <td>
                                        <?php
                                        $typeLabels = ['import'=>t('sync_queue.type_import'),'export'=>t('sync_queue.type_export'),'backup'=>t('sync_queue.type_backup'),'restore'=>t('sync_queue.type_restore'),'google_sheets'=>t('sync_queue.type_google_sheets'),'sync'=>t('sync_queue.type_sync'),'cleanup'=>t('sync_queue.type_cleanup')];
                                        ?>
                                        <span class="badge bg-info"><?= $typeLabels[$j['job_type']] ?? $j['job_type'] ?></span>
                                    </td>
                                    <td><?= sanitize($j['job_module']) ?></td>
                                    <td style="min-width:180px">
                                        <div class="progress" style="height:18px">
                                            <div class="progress-bar bg-<?= $j['status']==='failed'?'danger':($j['status']==='completed'?'success':'primary') ?>"
                                                 style="width: <?= $j['progress'] ?>%"><?= $j['progress'] ?>%</div>
                                        </div>
                                    </td>
                                    <td>
                                        <small>
                                            <?= t('sync_queue.processed_label') ?> <?= $j['processed_records'] ?> / <?= $j['total_records'] ?>
                                            <?php if ($j['failed_records']): ?>
                                                <span class="text-danger">(<?= t('sync_queue.failed_label') ?> <?= $j['failed_records'] ?>)</span>
                                            <?php endif; ?>
                                        </small>
                                    </td>
                                    <td>
                                        <?php
                                        $stLbl = ['queued'=>t('sync_queue.status_queued'),'processing'=>t('sync_queue.status_processing'),'paused'=>t('sync_queue.status_paused'),'completed'=>t('sync_queue.status_completed'),'failed'=>t('sync_queue.status_failed'),'cancelled'=>t('sync_queue.status_cancelled')];
                                        $stClr = ['queued'=>'secondary','processing'=>'primary','paused'=>'warning','completed'=>'success','failed'=>'danger','cancelled'=>'dark'];
                                        ?>
                                        <span class="badge bg-<?= $stClr[$j['status']] ?? 'secondary' ?>"><?= $stLbl[$j['status']] ?? $j['status'] ?></span>
                                    </td>
                                    <td><?= $j['started_at'] ? ar_datetime($j['started_at']) : '—' ?></td>
                                    <td><?= $j['completed_at'] ? ar_datetime($j['completed_at']) : '—' ?></td>
                                    <td class="text-center">
                                        <?php if (in_array($j['status'], ['queued','processing'])): ?>
                                            <form method="POST" class="d-inline" onsubmit="return confirm('<?= t('sync_queue.cancel_confirm') ?>')">
                                                <input type="hidden" name="do" value="cancel">
                                                <input type="hidden" name="id" value="<?= $j['id'] ?>">
                                                <button class="btn btn-sm btn-outline-warning"><i class="bi bi-x-circle"></i></button>
                                            </form>
                                        <?php elseif ($j['status'] === 'failed'): ?>
                                            <form method="POST" class="d-inline">
                                                <input type="hidden" name="do" value="retry">
                                                <input type="hidden" name="id" value="<?= $j['id'] ?>">
                                                <button class="btn btn-sm btn-outline-success" title="<?= t('sync_queue.retry_title') ?>"><i class="bi bi-arrow-clockwise"></i></button>
                                            </form>
                                        <?php elseif (in_array($j['status'], ['completed','failed','cancelled'])): ?>
                                            <form method="POST" class="d-inline" onsubmit="return confirm('<?= t('sync_queue.delete_confirm') ?>')">
                                                <input type="hidden" name="do" value="delete">
                                                <input type="hidden" name="id" value="<?= $j['id'] ?>">
                                                <button class="btn btn-sm btn-outline-danger"><i class="bi bi-trash"></i></button>
                                            </form>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                                <?php if ($j['error_log']): ?>
                                    <tr class="table-light">
                                        <td colspan="9"><small class="text-danger"><strong><?= t('sync_queue.error_prefix') ?></strong> <?= sanitize($j['error_log']) ?></small></td>
                                    </tr>
                                <?php endif; ?>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>
<?php include __DIR__ . '/includes/footer.php'; ?>
