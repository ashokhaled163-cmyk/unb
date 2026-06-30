<?php
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/includes/functions.php';
require_login();
require_role([ROLE_SUPER_ADMIN, ROLE_PLATFORM_EMPLOYEE, ROLE_UNIVERSITY_MANAGER, ROLE_UNIVERSITY_EMPLOYEE, ROLE_COMPANY_MANAGER, ROLE_COMPANY_EMPLOYEE]);
$activePage = 'excel_to_sql';
$page_title = t('excel.convert_heading');

$result = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && !empty($_FILES['csv_file']['name'])) {
    $tableName = trim($_POST['table_name'] ?? 'subscribers');
    $mode = $_POST['mode'] ?? 'sql';
    $hasHeader = isset($_POST['has_header']);

    if ($_FILES['csv_file']['error'] !== UPLOAD_ERR_OK) {
        $error = t('excel.flash_upload_failed') . ' ' . $_FILES['csv_file']['error'];
    } else {
        $filePath = $_FILES['csv_file']['tmp_name'];
        $fh = @fopen($filePath, 'r');
        if (!$fh) {
            $error = t('excel.flash_open_failed');
        } else {
            $rows = [];
            while (($row = fgetcsv($fh, 0, ',', '"')) !== false) {
                $rows[] = $row;
            }
            fclose($fh);

            if (count($rows) < 2) {
                $error = t('excel.flash_empty');
            } else {
                $headers = $rows[0];
                $dataRows = array_slice($rows, 1);
                $output = [];

                if ($mode === 'sql') {
                    foreach ($dataRows as $row) {
                        $values = [];
                        foreach ($row as $idx => $val) {
                            $val = trim($val);
                            if ($val === '' || $val === null) {
                                $values[] = 'NULL';
                            } elseif (is_numeric($val)) {
                                $values[] = $val;
                            } else {
                                $values[] = "'" . str_replace("'", "''", $val) . "'";
                            }
                        }
                        $colList = '`' . implode('`,`', array_map('trim', $headers)) . '`';
                        $valList = implode(',', $values);
                        $output[] = "INSERT INTO `$tableName` ($colList) VALUES ($valList);";
                    }
                    $result = implode("\n", $output);
                } else {
                    $output[] = implode(',', array_map(function($h) { return '"' . str_replace('"', '""', trim($h)) . '"'; }, $headers));
                    foreach ($dataRows as $row) {
                        $values = [];
                        foreach ($row as $val) {
                            $values[] = '"' . str_replace('"', '""', trim($val)) . '"';
                        }
                        $output[] = implode(',', $values);
                    }
                    $result = implode("\n", $output);
                }
            }
        }
    }
}

include __DIR__ . '/includes/header.php';
?>
<div class="container-fluid py-4">
    <h3 class="mb-4"><i class="bi bi-file-earmark-spreadsheet"></i> <?= t('excel.convert_heading') ?></h3>

    <div class="card mb-3">
        <div class="card-header bg-primary text-white"><i class="bi bi-info-circle"></i> <?= t('excel.instructions_title') ?></div>
        <div class="card-body">
            <ol class="mb-0">
                <li><?= t('excel.step1') ?></li>
                <li><?= t('excel.step2') ?></li>
                <li><?= t('excel.step3') ?></li>
                <li><?= t('excel.step4') ?></li>
            </ol>
        </div>
    </div>

    <?php if ($error): ?>
    <div class="alert alert-danger"><i class="bi bi-exclamation-triangle"></i> <?= sanitize($error) ?></div>
    <?php endif; ?>

    <div class="card">
        <div class="card-header bg-primary text-white"><i class="bi bi-upload"></i> <?= t('excel.upload_title') ?></div>
        <div class="card-body">
            <form method="POST" action="" enctype="multipart/form-data">
                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label fw-bold"><?= t('excel.csv_label') ?></label>
                        <input type="file" name="csv_file" class="form-control" accept=".csv" required>
                        <small class="text-muted"><?= t('excel.csv_hint') ?></small>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label fw-bold"><?= t('excel.table_label') ?></label>
                        <select name="table_name" class="form-select">
                            <option value="subscribers">subscribers (<?= t('excel.table_subscribers') ?>)</option>
                            <option value="buses">buses (<?= t('excel.table_buses') ?>)</option>
                            <option value="drivers">drivers (<?= t('excel.table_drivers') ?>)</option>
                            <option value="routes">routes (<?= t('excel.table_routes') ?>)</option>
                            <option value="stations">stations (<?= t('excel.table_stations') ?>)</option>
                            <option value="trips">trips (<?= t('excel.table_trips') ?>)</option>
                        </select>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label fw-bold"><?= t('excel.output_label') ?></label>
                        <select name="mode" class="form-select">
                            <option value="sql">SQL (INSERT)</option>
                            <option value="csv">CSV</option>
                        </select>
                    </div>
                    <div class="col-12">
                        <div class="form-check">
                            <input type="checkbox" name="has_header" class="form-check-input" checked>
                            <label class="form-check-label"><?= t('excel.has_header_label') ?></label>
                        </div>
                    </div>
                </div>
                <button type="submit" class="btn btn-primary btn-lg mt-3"><i class="bi bi-arrow-repeat"></i> <?= t('excel.convert_btn') ?></button>
            </form>
        </div>
    </div>

    <?php if ($result): ?>
    <div class="card mt-3">
        <div class="card-header bg-success text-white d-flex justify-content-between">
            <span><i class="bi bi-check-circle"></i> <?= t('excel.result_title') ?> (<?= substr_count($result, "\n") + 1 ?> <?= t('excel.result_lines') ?>)</span>
            <button class="btn btn-sm btn-light" onclick="copyResult()"><i class="bi bi-clipboard"></i> <?= t('excel.copy_btn') ?></button>
        </div>
        <div class="card-body">
            <textarea id="resultText" class="form-control" rows="20" style="font-family:monospace;font-size:12px" readonly><?= htmlspecialchars($result) ?></textarea>
        </div>
    </div>
    <script>
    function copyResult() {
        var t = document.getElementById('resultText');
        t.select();
        document.execCommand('copy');
        alert(I18N.excel_copied);
    }
    </script>
    <?php endif; ?>
</div>
<?php include __DIR__ . '/includes/footer.php'; ?>
