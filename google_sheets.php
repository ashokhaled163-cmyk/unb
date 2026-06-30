<?php
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/includes/functions.php';
require_login();
require_role([ROLE_SUPER_ADMIN, ROLE_UNIVERSITY_ADMIN]);
$user = current_user();

/* ============================================================
 * تكامل Google Sheets - v2.2
 * تكامل بسيط يستخدم CSV export + import لمحاكاة التكامل
 * للتكامل الكامل يتطلب Google API credentials
 * ============================================================ */

$page_title = t('gsheets.title');
$activePage = 'backup';
include __DIR__ . '/includes/header.php';
?>
<div class="container-fluid py-4">
    <h3 class="mb-4"><i class="bi bi-google"></i> <?= t('gsheets.title') ?></h3>

    <div class="alert alert-info">
        <i class="bi bi-info-circle"></i>
        <?= t('gsheets.intro') ?>
    </div>

    <div class="row g-3">
        <div class="col-md-6">
            <div class="card">
                <div class="card-header bg-success text-white"><i class="bi bi-upload"></i> <?= t('gsheets.export_title') ?></div>
                <div class="card-body">
                    <p><?= t('gsheets.export_choose') ?></p>
                    <form method="POST" action="ajax/gsheets_export.php">
                        <select name="table" class="form-select mb-2">
                            <option value="subscribers"><?= t('excel.table_subscribers') ?></option>
                            <option value="drivers"><?= t('excel.table_drivers') ?></option>
                            <option value="buses"><?= t('excel.table_buses') ?></option>
                            <option value="trips"><?= t('excel.table_trips') ?></option>
                            <option value="trip_logs"><?= t('gsheets.trip_logs_label') ?></option>
                            <option value="payments"><?= t('gsheets.payments_label') ?></option>
                        </select>
                        <button class="btn btn-success w-100"><i class="bi bi-file-earmark-spreadsheet"></i> <?= t('gsheets.export_btn') ?></button>
                    </form>
                </div>
            </div>
        </div>

        <div class="col-md-6">
            <div class="card">
                <div class="card-header bg-primary text-white"><i class="bi bi-download"></i> <?= t('gsheets.import_title') ?></div>
                <div class="card-body">
                    <p><?= t('gsheets.import_p') ?></p>
                    <ol class="small">
                        <li><?= t('gsheets.import_step1') ?></li>
                        <li><?= t('gsheets.import_step2') ?></li>
                        <li><?= t('gsheets.import_step3') ?></li>
                    </ol>
                    <a href="smart_import.php" class="btn btn-primary w-100"><i class="bi bi-file-earmark-arrow-up"></i> <?= t('gsheets.go_import_btn') ?></a>
                </div>
            </div>
        </div>
    </div>

    <div class="card mt-3">
        <div class="card-header"><i class="bi bi-gear"></i> <?= t('gsheets.advanced_title') ?></div>
        <div class="card-body">
            <form method="POST" action="ajax/save_settings.php">
                <input type="hidden" name="section" value="google_sheets">
                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label"><?= t('gsheets.service_account_email') ?></label>
                        <input type="email" name="gsheet_email" class="form-control" placeholder="xxx@project.iam.gserviceaccount.com">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label"><?= t('gsheets.private_key') ?></label>
                        <textarea name="gsheet_key" class="form-control" rows="2" placeholder="-----BEGIN PRIVATE KEY-----"></textarea>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label"><?= t('gsheets.sheet_id') ?></label>
                        <input type="text" name="gsheet_id" class="form-control" placeholder="1ABC...XYZ">
                    </div>
                    <div class="col-md-6 d-flex align-items-end">
                        <button class="btn btn-primary w-100"><i class="bi bi-save"></i> <?= t('gsheets.save_settings_btn') ?></button>
                    </div>
                </div>
            </form>
        </div>
    </div>
</div>
<?php include __DIR__ . '/includes/footer.php'; ?>
