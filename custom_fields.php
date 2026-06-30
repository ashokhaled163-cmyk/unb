<?php
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/includes/functions.php';
require_login();
require_role([ROLE_SUPER_ADMIN, ROLE_UNIVERSITY_ADMIN]);
$user = current_user();

// v2.2: إدارة الحقول المخصصة - يمكن للمدير إضافة/تعديل/حذف/إعادة تسمية الحقول

$entities = [
    'subscriber' => t('custom_fields.entity_subscriber'),
    'driver'     => t('custom_fields.entity_driver'),
    'bus'        => t('custom_fields.entity_bus'),
    'route'      => t('custom_fields.entity_route'),
    'trip'       => t('custom_fields.entity_trip'),
    'user'       => t('custom_fields.entity_user'),
];

$fieldTypes = [
    'text' => t('custom_fields.type_text'), 'number' => t('custom_fields.type_number'), 'date' => t('custom_fields.type_date'), 'datetime' => t('custom_fields.type_datetime'),
    'select' => t('custom_fields.type_select'), 'multiselect' => t('custom_fields.type_multiselect'), 'checkbox' => t('custom_fields.type_checkbox'),
    'radio' => t('custom_fields.type_radio'), 'textarea' => t('custom_fields.type_textarea'), 'file' => t('custom_fields.type_file'),
    'email' => t('custom_fields.type_email'), 'phone' => t('custom_fields.type_phone'), 'url' => t('custom_fields.type_url')
];

/* ============================================================
 * حفظ / تعديل / حذف
 * ============================================================ */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $do = $_POST['do'] ?? '';
    try {
        if ($do === 'save') {
            $id = (int)($_POST['id'] ?? 0);
            $entity = $_POST['entity'] ?? '';
            $key = trim($_POST['field_key'] ?? '');
            $label = trim($_POST['field_label'] ?? '');
            $labelEn = trim($_POST['field_label_en'] ?? '');
            $type = $_POST['field_type'] ?? 'text';
            $options = trim($_POST['field_options'] ?? '');
            $required = isset($_POST['is_required']) ? 1 : 0;
            $searchable = isset($_POST['is_searchable']) ? 1 : 0;
            $active = isset($_POST['is_active']) ? 1 : 0;
            $order = (int)($_POST['order_num'] ?? 0);

            if (!isset($entities[$entity])) throw new Exception(t('custom_fields.err_invalid_entity'));
            if ($key === '' || $label === '') throw new Exception(t('custom_fields.err_key_label_required'));
            if (!preg_match('/^[a-z_][a-z0-9_]*$/i', $key)) throw new Exception(t('custom_fields.err_key_pattern'));

            if ($id) {
                db()->prepare("UPDATE custom_fields
                                SET entity=?, field_key=?, field_label=?, field_label_en=?, field_type=?,
                                    field_options=?, is_required=?, is_searchable=?, is_active=?, order_num=?
                                WHERE id=?")
                    ->execute([$entity, $key, $label, $labelEn, $type, $options, $required, $searchable, $active, $order, $id]);
                $msg = t('custom_fields.flash_updated');
            } else {
                db()->prepare("INSERT INTO custom_fields
                    (university_id, entity, field_key, field_label, field_label_en, field_type, field_options,
                     is_required, is_searchable, is_active, order_num, created_by)
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)")
                    ->execute([$user['university_id'], $entity, $key, $label, $labelEn, $type, $options,
                               $required, $searchable, $active, $order, $user['id']]);
                $msg = t('custom_fields.flash_added');
            }
            log_activity('custom_field_save', 'custom_fields', $msg . ": $label");
            flash('success', $msg);
        }
        elseif ($do === 'delete') {
            $id = (int)$_POST['id'];
            db()->prepare("DELETE FROM custom_field_values WHERE custom_field_id = ?")->execute([$id]);
            db()->prepare("DELETE FROM custom_fields WHERE id = ?")->execute([$id]);
            log_activity('custom_field_delete', 'custom_fields', "حذف الحقل #$id");
            flash('success', t('custom_fields.flash_deleted'));
        }
        elseif ($do === 'rename') {
            // v2.2 feature: تغيير اسم حقل فقط (label) بدون تغيير الـ key
            $id = (int)$_POST['id'];
            $label = trim($_POST['field_label'] ?? '');
            $labelEn = trim($_POST['field_label_en'] ?? '');
            if ($label === '') throw new Exception(t('custom_fields.err_label_required'));
            db()->prepare("UPDATE custom_fields SET field_label=?, field_label_en=? WHERE id=?")
                ->execute([$label, $labelEn, $id]);
            flash('success', t('custom_fields.flash_renamed'));
        }
        header('Location: custom_fields.php');
        exit;
    } catch (Throwable $e) {
        flash('danger', $e->getMessage());
        header('Location: custom_fields.php');
        exit;
    }
}

// جلب الحقول حسب الكيان المختار
$currentEntity = $_GET['entity'] ?? 'subscriber';
if (!isset($entities[$currentEntity])) $currentEntity = 'subscriber';

$fields = db()->prepare("SELECT * FROM custom_fields WHERE entity = ? ORDER BY order_num, id");
$fields->execute([$currentEntity]);
$fields = $fields->fetchAll();

$page_title = t('custom_fields.title');
$activePage = 'custom_fields';
include __DIR__ . '/includes/header.php';
?>
<div class="container-fluid py-4">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h3 class="mb-0"><i class="bi bi-input-cursor-text"></i> <?= t('custom_fields.title') ?></h3>
        <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#fieldModal" onclick="resetForm()">
            <i class="bi bi-plus-circle"></i> <?= t('custom_fields.add_new_btn') ?>
        </button>
    </div>

    <div class="alert alert-info">
        <i class="bi bi-info-circle"></i>
        <?= t('custom_fields.intro') ?>
    </div>

    <!-- تبويب الكيانات -->
    <ul class="nav nav-tabs mb-3">
        <?php foreach ($entities as $k => $v): ?>
            <li class="nav-item">
                <a class="nav-link <?= $currentEntity === $k ? 'active' : '' ?>" href="?entity=<?= $k ?>">
                    <i class="bi bi-<?= ['subscriber'=>'people','driver'=>'person-badge','bus'=>'truck','route'=>'signpost-split','trip'=>'calendar-week','user'=>'person-fill'][$k] ?>"></i>
                    <?= $v ?>
                </a>
            </li>
        <?php endforeach; ?>
    </ul>

    <div class="card">
        <div class="card-body">
            <?php if (!$fields): ?>
                <div class="text-center py-4 text-muted">
                    <i class="bi bi-inbox" style="font-size:50px"></i>
                    <h5 class="mt-2"><?= t('custom_fields.empty') ?></h5>
                    <p><?= t('custom_fields.empty_hint') ?></p>
                </div>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table table-hover">
                        <thead class="table-light">
                            <tr>
                                <th><?= t('custom_fields.col_key') ?></th>
                                <th><?= t('custom_fields.col_label_ar') ?></th>
                                <th><?= t('custom_fields.col_type') ?></th>
                                <th><?= t('custom_fields.col_required') ?></th>
                                <th><?= t('custom_fields.col_searchable') ?></th>
                                <th><?= t('custom_fields.col_order') ?></th>
                                <th><?= t('common.status_label') ?></th>
                                <th class="text-center"><?= t('common.actions_label') ?></th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($fields as $f): ?>
                                <tr>
                                    <td><code><?= sanitize($f['field_key']) ?></code></td>
                                    <td><?= sanitize($f['field_label']) ?> <?= $f['field_label_en'] ? '<small class="text-muted">(' . sanitize($f['field_label_en']) . ')</small>' : '' ?></td>
                                    <td><span class="badge bg-secondary"><?= $fieldTypes[$f['field_type']] ?? $f['field_type'] ?></span></td>
                                    <td><?= $f['is_required'] ? '<i class="bi bi-check-circle text-success"></i>' : '<i class="bi bi-x text-muted"></i>' ?></td>
                                    <td><?= $f['is_searchable'] ? '<i class="bi bi-check-circle text-success"></i>' : '<i class="bi bi-x text-muted"></i>' ?></td>
                                    <td><?= $f['order_num'] ?></td>
                                    <td><?= $f['is_active'] ? '<span class="badge bg-success">'.t('custom_fields.badge_enabled').'</span>' : '<span class="badge bg-secondary">'.t('common.status_disabled_badge').'</span>' ?></td>
                                    <td class="text-center">
                                        <button class="btn btn-sm btn-outline-primary" data-bs-toggle="modal" data-bs-target="#fieldModal"
                                                onclick='editField(<?= json_encode($f, JSON_UNESCAPED_UNICODE) ?>)'>
                                            <i class="bi bi-pencil"></i>
                                        </button>
                                        <form method="POST" class="d-inline" onsubmit="return confirm('<?= t('msg.confirm_delete_short') ?>')">
                                            <input type="hidden" name="do" value="delete">
                                            <input type="hidden" name="id" value="<?= $f['id'] ?>">
                                            <button class="btn btn-sm btn-outline-danger"><i class="bi bi-trash"></i></button>
                                        </form>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- مودال الإضافة/التعديل -->
<div class="modal fade" id="fieldModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <form method="POST" action="">
                <input type="hidden" name="do" value="save">
                <input type="hidden" name="id" id="f_id">
                <div class="modal-header bg-primary text-white">
                    <h5 class="modal-title"><i class="bi bi-input-cursor-text"></i> <span id="f_modal_title"><?= t('custom_fields.add_modal_title') ?></span></h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label fw-bold"><?= t('custom_fields.entity_label') ?></label>
                            <select name="entity" id="f_entity" class="form-select" required>
                                <?php foreach ($entities as $k => $v): ?>
                                    <option value="<?= $k ?>" <?= $k === $currentEntity ? 'selected' : '' ?>><?= $v ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-bold"><?= t('custom_fields.field_key_label') ?></label>
                            <input type="text" name="field_key" id="f_key" class="form-control" required pattern="[a-zA-Z_][a-zA-Z0-9_]*" placeholder="<?= t('custom_fields.field_key_ph') ?>">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-bold"><?= t('custom_fields.field_label_ar_label') ?></label>
                            <input type="text" name="field_label" id="f_label" class="form-control" required placeholder="<?= t('custom_fields.field_label_ar_ph') ?>">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-bold"><?= t('custom_fields.field_label_en_label') ?></label>
                            <input type="text" name="field_label_en" id="f_label_en" class="form-control" placeholder="Blood Type">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-bold"><?= t('custom_fields.field_type_label') ?></label>
                            <select name="field_type" id="f_type" class="form-select" onchange="toggleOptions()">
                                <?php foreach ($fieldTypes as $k => $v): ?>
                                    <option value="<?= $k ?>"><?= $v ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-bold"><?= t('custom_fields.order_label') ?></label>
                            <input type="number" name="order_num" id="f_order" class="form-control" value="0">
                        </div>
                        <div class="col-12" id="f_options_box" style="display:none">
                            <label class="form-label fw-bold"><?= t('custom_fields.options_label') ?></label>
                            <textarea name="field_options" id="f_options" class="form-control" rows="3" placeholder="A+&#10;A-&#10;B+&#10;B-"></textarea>
                        </div>
                        <div class="col-12">
                            <div class="form-check">
                                <input type="checkbox" name="is_required" id="f_req" class="form-check-input" value="1">
                                <label class="form-check-label" for="f_req"><?= t('custom_fields.required_label') ?></label>
                            </div>
                            <div class="form-check">
                                <input type="checkbox" name="is_searchable" id="f_search" class="form-check-input" value="1">
                                <label class="form-check-label" for="f_search"><?= t('custom_fields.searchable_label') ?></label>
                            </div>
                            <div class="form-check">
                                <input type="checkbox" name="is_active" id="f_active" class="form-check-input" value="1" checked>
                                <label class="form-check-label" for="f_active"><?= t('custom_fields.active_label') ?></label>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal"><?= t('btn.cancel') ?></button>
                    <button type="submit" class="btn btn-primary"><i class="bi bi-save"></i> <?= t('btn.save') ?></button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
function resetForm() {
    document.getElementById('f_id').value = '';
    document.getElementById('f_modal_title').textContent = '<?= json_encode(t('custom_fields.add_modal_title')) ?>'.replace(/^"|"$/g, '');
    document.querySelector('#fieldModal form').reset();
    document.getElementById('f_active').checked = true;
    toggleOptions();
}

function editField(data) {
    document.getElementById('f_modal_title').textContent = '<?= json_encode(t('custom_fields.edit_modal_title')) ?>'.replace(/^"|"$/g, '');
    document.getElementById('f_id').value = data.id;
    document.getElementById('f_entity').value = data.entity;
    document.getElementById('f_key').value = data.field_key;
    document.getElementById('f_label').value = data.field_label;
    document.getElementById('f_label_en').value = data.field_label_en || '';
    document.getElementById('f_type').value = data.field_type;
    document.getElementById('f_order').value = data.order_num;
    document.getElementById('f_options').value = data.field_options || '';
    document.getElementById('f_req').checked = data.is_required == 1;
    document.getElementById('f_search').checked = data.is_searchable == 1;
    document.getElementById('f_active').checked = data.is_active == 1;
    toggleOptions();
}

function toggleOptions() {
    const t = document.getElementById('f_type').value;
    const box = document.getElementById('f_options_box');
    box.style.display = ['select','multiselect','radio'].includes(t) ? 'block' : 'none';
}
</script>
<?php include __DIR__ . '/includes/footer.php'; ?>
