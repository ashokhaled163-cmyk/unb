<?php
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/includes/functions.php';
require_login();
require_role([ROLE_SUPER_ADMIN, ROLE_PLATFORM_EMPLOYEE]);
$activePage = 'subscription_types';
$page_title = t('sub_types.title');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $do = $_POST['do'] ?? '';
    $name = trim($_POST['name'] ?? '');
    $display = trim($_POST['display_name'] ?? '');
    $months = (int)($_POST['duration_months'] ?? 0);
    $price = (float)($_POST['price'] ?? 0);
    $desc = trim($_POST['description'] ?? '');

    try {
        if ($do === 'save' && $name && $months > 0) {
            $id = (int)($_POST['id'] ?? 0);
            if ($id) {
                safe_execute("UPDATE subscription_types SET name=?, display_name=?, duration_months=?, price=?, description=? WHERE id=?", array($name, $display ?: $name, $months, $price, $desc, $id));
            } else {
                safe_execute("INSERT INTO subscription_types (name, display_name, duration_months, price, description) VALUES (?, ?, ?, ?, ?)", array($name, $display ?: $name, $months, $price, $desc));
            }
            flash('success', t('msg.saved'));
        } elseif ($do === 'delete') {
            safe_execute("DELETE FROM subscription_types WHERE id = ?", array((int)$_POST['id']));
            flash('success', t('msg.deleted'));
        } elseif ($do === 'toggle') {
            safe_execute("UPDATE subscription_types SET active = 1 - active WHERE id = ?", array((int)$_POST['id']));
        }
    } catch (Throwable $e) {
        flash('danger', t('msg.error_prefix') . $e->getMessage());
    }
    header('Location: subscription_types.php');
    exit;
}

$types = safe_fetch_all("SELECT * FROM subscription_types ORDER BY duration_months");

include __DIR__ . '/includes/header.php';
?>
<div class="container-fluid py-4">
    <div class="d-flex justify-content-between mb-3">
        <h3><i class="bi bi-tag"></i> <?= t('sub_types.title') ?></h3>
        <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#typeModal" onclick="resetForm()"><i class="bi bi-plus-circle"></i> <?= t('sub_types.add_new_btn') ?></button>
    </div>
    <div class="card"><div class="card-body">
        <table class="table table-hover">
            <thead class="table-light"><tr><th>#</th><th><?= t('custom_fields.col_key') ?></th><th><?= t('sub_types.col_display') ?></th><th><?= t('sub_types.col_duration_months') ?></th><th><?= t('sub_types.col_price') ?></th><th><?= t('common.status_label') ?></th><th class="text-center"><?= t('common.actions_label') ?></th></tr></thead>
            <tbody>
                <?php foreach ($types as $t): ?>
                    <tr><td><?= $t['id'] ?></td><td><code><?= sanitize($t['name']) ?></code></td><td><?= sanitize($t['display_name']) ?></td><td><?= $t['duration_months'] ?></td><td><?= number_format($t['price'], 2) ?> <?= t('common.egp_currency') ?></td><td><?= $t['active'] ? '<span class="badge bg-success">'.t('common.status_active_badge').'</span>' : '<span class="badge bg-secondary">'.t('common.status_disabled_badge').'</span>' ?></td>
                        <td class="text-center">
                            <button class="btn btn-sm btn-outline-primary" data-bs-toggle="modal" data-bs-target="#typeModal" onclick='editT(<?= json_encode($t, JSON_UNESCAPED_UNICODE) ?>)'><i class="bi bi-pencil"></i></button>
                            <form method="POST" class="d-inline"><input type="hidden" name="do" value="toggle"><input type="hidden" name="id" value="<?= $t['id'] ?>"><button class="btn btn-sm btn-outline-warning"><i class="bi bi-power"></i></button></form>
                            <form method="POST" class="d-inline" onsubmit="return confirm('<?= t('sub_types.delete_confirm') ?>')"><input type="hidden" name="do" value="delete"><input type="hidden" name="id" value="<?= $t['id'] ?>"><button class="btn btn-sm btn-outline-danger"><i class="bi bi-trash"></i></button></form>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div></div>
</div>

<div class="modal fade" id="typeModal" tabindex="-1"><div class="modal-dialog"><div class="modal-content"><form method="POST" action="">
    <input type="hidden" name="do" value="save"><input type="hidden" name="id" id="t_id">
    <div class="modal-header bg-primary text-white"><h5 class="modal-title"><?= t('sub_types.modal_title') ?></h5><button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button></div>
    <div class="modal-body">
        <div class="mb-2"><label class="form-label"><?= t('sub_types.name_label') ?></label><input type="text" name="name" id="t_name" class="form-control" required placeholder="<?= t('sub_types.name_ph') ?>"></div>
        <div class="mb-2"><label class="form-label"><?= t('sub_types.display_name_label') ?></label><input type="text" name="display_name" id="t_disp" class="form-control" placeholder="<?= t('sub_types.display_name_ph') ?>"></div>
        <div class="row">
            <div class="col-md-6 mb-2"><label class="form-label"><?= t('sub_types.duration_label') ?></label><input type="number" name="duration_months" id="t_months" class="form-control" required min="1"></div>
            <div class="col-md-6 mb-2"><label class="form-label"><?= t('sub_types.price_label') ?></label><input type="number" step="0.01" name="price" id="t_price" class="form-control" required></div>
        </div>
        <div class="mb-2"><label class="form-label"><?= t('sub_types.description_label') ?></label><textarea name="description" id="t_desc" class="form-control"></textarea></div>
    </div>
    <div class="modal-footer"><button type="button" class="btn btn-secondary" data-bs-dismiss="modal"><?= t('btn.cancel') ?></button><button class="btn btn-primary"><?= t('btn.save') ?></button></div>
</form></div></div></div>
<script>
function resetForm(){document.querySelector('#typeModal form').reset();document.getElementById('t_id').value='';}
function editT(d){document.getElementById('t_id').value=d.id;document.getElementById('t_name').value=d.name;document.getElementById('t_disp').value=d.display_name;document.getElementById('t_months').value=d.duration_months;document.getElementById('t_price').value=d.price;document.getElementById('t_desc').value=d.description||'';}
</script>
<?php include __DIR__ . '/includes/footer.php'; ?>
