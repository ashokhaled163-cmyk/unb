<?php
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/includes/functions.php';
require_login();
require_role([ROLE_SUPER_ADMIN, ROLE_PLATFORM_EMPLOYEE]);
$activePage = 'login_logs';
$page_title = t('login_logs.title');

$status = $_GET['status'] ?? 'all';
$page = max(1, (int)($_GET['page'] ?? 1));
$perPage = 25;

$params = array();
$sql = "SELECT * FROM login_logs";
if ($status !== 'all') { $sql .= " WHERE status = ?"; $params[] = $status; }
$total = safe_count("SELECT COUNT(*) FROM login_logs" . ($status !== 'all' ? " WHERE status = ?" : ""), $params);
$pages = max(1, (int)ceil($total / $perPage));
$offset = ($page - 1) * $perPage;
$sql .= " ORDER BY id DESC LIMIT $perPage OFFSET $offset";
$logs = safe_fetch_all($sql, $params);

include __DIR__ . '/includes/header.php';
?>
<div class="container-fluid py-4">
    <h3 class="mb-3"><i class="bi bi-list-check"></i> <?= t('login_logs.title') ?> (<?= $total ?>)</h3>

    <div class="mb-3">
        <div class="btn-group">
            <a href="?status=all" class="btn btn-<?= $status==='all'?'primary':'outline-secondary' ?>"><?= t('login_logs.all') ?></a>
            <a href="?status=success" class="btn btn-<?= $status==='success'?'success':'outline-secondary' ?>"><?= t('login_logs.success') ?></a>
            <a href="?status=failed" class="btn btn-<?= $status==='failed'?'danger':'outline-secondary' ?>"><?= t('login_logs.failed') ?></a>
            <a href="?status=locked" class="btn btn-<?= $status==='locked'?'warning':'outline-secondary' ?>"><?= t('login_logs.locked') ?></a>
            <a href="?status=expired" class="btn btn-<?= $status==='expired'?'info':'outline-secondary' ?>"><?= t('login_logs.expired') ?></a>
        </div>
    </div>

    <div class="card"><div class="card-body">
        <table class="table table-sm table-hover">
            <thead class="table-light"><tr><th>#</th><th><?= t('col.user') ?></th><th><?= t('col.ip') ?></th><th><?= t('col.browser') ?></th><th><?= t('col.device') ?></th><th><?= t('common.status_label') ?></th><th><?= t('col.reason') ?></th><th><?= t('col.date') ?></th></tr></thead>
            <tbody>
                <?php foreach ($logs as $l): ?>
                    <tr>
                        <td><?= $l['id'] ?></td>
                        <td><?= sanitize($l['username'] ?? '—') ?></td>
                        <td><small><?= sanitize($l['ip_address']) ?></small></td>
                        <td><small><?= sanitize($l['browser']) ?></small></td>
                        <td><small><?= sanitize($l['device_info']) ?> <?= sanitize($l['device_fingerprint'] ? substr($l['device_fingerprint'], 0, 8) : '') ?></small></td>
                        <td>
                            <?php
                            $c = ['success'=>'success','failed'=>'danger','locked'=>'warning','expired'=>'info'];
                            $l2 = ['success'=>t('login_logs.success'),'failed'=>t('login_logs.failed'),'locked'=>t('login_logs.locked'),'expired'=>t('login_logs.expired')];
                            ?>
                            <span class="badge bg-<?= $c[$l['status']] ?? 'secondary' ?>"><?= $l2[$l['status']] ?? $l['status'] ?></span>
                        </td>
                        <td><small class="text-muted"><?= sanitize($l['failure_reason'] ?? '') ?></small></td>
                        <td><small><?= ar_datetime($l['created_at']) ?></small></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
        <?php if ($pages > 1): ?>
        <nav><ul class="pagination justify-content-center">
            <?php for ($i = 1; $i <= $pages; $i++): ?>
                <li class="page-item <?= $i === $page ? 'active' : '' ?>"><a class="page-link" href="?page=<?= $i ?>&status=<?= $status ?>"><?= $i ?></a></li>
            <?php endfor; ?>
        </ul></nav>
        <?php endif; ?>
    </div></div>
</div>
<?php include __DIR__ . '/includes/footer.php'; ?>
