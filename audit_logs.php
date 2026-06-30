<?php
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/includes/functions.php';
require_login();
require_role([ROLE_SUPER_ADMIN, ROLE_PLATFORM_EMPLOYEE, ROLE_UNIVERSITY_MANAGER, ROLE_COMPANY_MANAGER]);
$activePage = 'audit_logs';
$page_title = t('audit_logs.title');

$search = trim($_GET['search'] ?? '');
$action = $_GET['action'] ?? '';
$page = max(1, (int)($_GET['page'] ?? 1));
$perPage = 25;

$sql = "SELECT * FROM audit_logs";
$where = array(); $params = array();
if ($search) { $where[] = "(username LIKE ? OR description LIKE ? OR action LIKE ?)"; $params = array("%$search%","%$search%","%$search%"); }
if ($action) { $where[] = "action = ?"; $params[] = $action; }
if ($where) $sql .= " WHERE " . implode(' AND ', $where);

$countSql = "SELECT COUNT(*) FROM audit_logs" . ($where ? " WHERE " . implode(' AND ', $where) : '');
$total = safe_count($countSql, $params);
$pages = max(1, (int)ceil($total / $perPage));
$offset = ($page - 1) * $perPage;
$sql .= " ORDER BY id DESC LIMIT $perPage OFFSET $offset";
$logs = safe_fetch_all($sql, $params);

$actions = safe_fetch_all("SELECT DISTINCT action FROM audit_logs ORDER BY action");

include __DIR__ . '/includes/header.php';
?>
<div class="container-fluid py-4">
    <h3 class="mb-3"><i class="bi bi-shield-check"></i> <?= t('audit_logs.title') ?></h3>
    <p class="text-muted"><?= t('audit_logs.intro') ?></p>

    <form class="row g-2 mb-3">
        <div class="col-md-5"><input type="text" name="search" class="form-control" placeholder="<?= t('audit_logs.search_ph') ?>" value="<?= sanitize($search) ?>"></div>
        <div class="col-md-3"><select name="action" class="form-select">
            <option value=""><?= t('audit_logs.all_actions') ?></option>
            <?php foreach ($actions as $a): ?><option value="<?= $a['action'] ?>" <?= $action === $a['action'] ? 'selected' : '' ?>><?= sanitize($a['action']) ?></option><?php endforeach; ?>
        </select></div>
        <div class="col-md-2"><button class="btn btn-primary w-100"><i class="bi bi-search"></i></button></div>
        <div class="col-md-2"><a href="audit_logs.php" class="btn btn-secondary w-100"><?= t('btn.cancel') ?></a></div>
    </form>

    <div class="card"><div class="card-body">
        <table class="table table-sm table-hover">
            <thead class="table-light"><tr><th>#</th><th><?= t('col.user') ?></th><th><?= t('col.action_col') ?></th><th><?= t('col.module') ?></th><th><?= t('col.description') ?></th><th><?= t('col.ip') ?></th><th><?= t('col.browser') ?></th><th><?= t('col.device') ?></th><th><?= t('col.date') ?></th></tr></thead>
            <tbody>
                <?php foreach ($logs as $l): ?>
                    <tr><td><?= $l['id'] ?></td><td><?= sanitize($l['username'] ?? '—') ?></td><td><span class="badge bg-primary"><?= sanitize($l['action']) ?></span></td><td><?= sanitize($l['module'] ?? '') ?></td><td><small><?= sanitize(t_data($l['description'] ?? '')) ?></small></td><td><small><?= sanitize($l['ip_address']) ?></small></td><td><small><?= sanitize($l['browser']) ?></small></td><td><small><?= sanitize($l['device_fingerprint'] ? substr($l['device_fingerprint'], 0, 12) : '—') ?></small></td><td><small><?= ar_datetime($l['created_at']) ?></small></td></tr>
                <?php endforeach; ?>
            </tbody>
        </table>
        <?php if ($pages > 1): ?>
        <nav><ul class="pagination justify-content-center">
            <?php for ($i = 1; $i <= $pages; $i++): ?>
                <li class="page-item <?= $i === $page ? 'active' : '' ?>"><a class="page-link" href="?page=<?= $i ?>&search=<?= urlencode($search) ?>&action=<?= urlencode($action) ?>"><?= $i ?></a></li>
            <?php endfor; ?>
        </ul></nav>
        <?php endif; ?>
    </div></div>
</div>
<?php include __DIR__ . '/includes/footer.php'; ?>
