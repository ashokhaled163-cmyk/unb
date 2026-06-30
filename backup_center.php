<?php
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/includes/functions.php';
require_login();
require_role([ROLE_SUPER_ADMIN, ROLE_UNIVERSITY_ADMIN, ROLE_COMPANY_ADMIN]);
$user = current_user();

/* ============================================================
 * Backup & Restore Center - v2.2
 * تنسيقات: SQL, CSV, JSON
 * نسخ انتقائي حسب الجداول
 * نسخة طارئة (Emergency) بضغطة زر
 * سجل كامل في backup_logs
 * ============================================================ */

$tables = [
    'universities' => t('backup.table_universities'), 'companies' => t('backup.table_companies'), 'university_companies' => t('backup.table_university_companies'),
    'users' => t('backup.table_users'), 'roles' => t('backup.table_roles'), 'subscription_requests' => t('backup.table_subscription_requests'),
    'subscribers' => t('backup.table_subscribers'), 'buses' => t('backup.table_buses'), 'drivers' => t('backup.table_drivers'),
    'routes' => t('backup.table_routes'), 'route_stops' => t('backup.table_route_stops'), 'stops' => t('backup.table_stops'),
    'trips' => t('backup.table_trips'), 'trip_logs' => t('backup.table_trip_logs'), 'trip_logs_archive' => t('backup.table_trip_logs_archive'),
    'sessions' => t('backup.table_sessions'), 'settings' => t('backup.table_settings'), 'cloudinary_settings' => t('backup.table_cloudinary_settings'),
    'notifications' => t('backup.table_notifications'), 'activity_logs' => t('backup.table_activity_logs'), 'announcements' => t('backup.table_announcements'),
    'payments' => t('backup.table_payments'), 'fines' => t('backup.table_fines'), 'complaints' => t('backup.table_complaints'),
    'attendance' => t('backup.table_attendance'), 'reports' => t('backup.table_reports'), 'custom_fields' => t('backup.table_custom_fields'),
    'custom_field_values' => t('backup.table_custom_field_values'), 'sync_queue' => t('backup.table_sync_queue'), 'backup_logs' => t('backup.table_backup_logs'),
    'import_mappings' => t('backup.table_import_mappings'),
];

if (!is_dir(BACKUP_PATH)) @mkdir(BACKUP_PATH, 0755, true);

/* ============================================================
 * إنشاء نسخة احتياطية
 * ============================================================ */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['do'] ?? '') === 'backup') {
    $format = $_POST['format'] ?? 'sql';
    $selected = $_POST['tables'] ?? array_keys($tables);
    $isEmergency = !empty($_POST['emergency']);

    if (!$selected) {
        flash('danger', t('backup.flash_select_table'));
        header('Location: backup_center.php');
        exit;
    }

    $backupType = $isEmergency ? 'emergency' : 'manual';
    $fileName = 'backup_' . $backupType . '_' . date('Y-m-d_His') . '.' . $format;
    $filePath = BACKUP_PATH . '/' . $fileName;
    $recordsCount = 0;
    $tableList = json_encode($selected, JSON_UNESCAPED_UNICODE);

    // تسجيل بدء النسخ
    db()->prepare("INSERT INTO backup_logs (backup_type, format, university_id, tables_included, file_path, status, created_by)
                    VALUES (?, ?, NULL, ?, ?, 'started', ?)")
        ->execute([$backupType, $format, $tableList, $filePath, $user['id']]);
    $logId = db()->lastInsertId();

    try {
        $pdo = db();
        $out = '';

        if ($format === 'sql') {
            $out .= "-- Smart Backup v2.2\n-- Date: " . date('Y-m-d H:i:s') . "\n-- Tables: " . implode(', ', $selected) . "\n\n";
            $out .= "SET SQL_MODE='NO_AUTO_VALUE_ON_ZERO';\nSET foreign_key_checks=0;\n\n";
            foreach ($selected as $table) {
                $out .= "\n-- Table: $table\n";
                $out .= "DROP TABLE IF EXISTS `$table`;\n";
                // CREATE TABLE
                $r = $pdo->query("SHOW CREATE TABLE `$table`")->fetch();
                $out .= $r['Create Table'] . ";\n\n";

                // DATA (batch to avoid memory limit)
                $stmt = $pdo->query("SELECT * FROM `$table`");
                $stmt->setFetchMode(PDO::FETCH_ASSOC);
                $cols = null;
                $rowCount = 0;
                foreach ($stmt as $row) {
                    if ($cols === null) $cols = array_keys($row);
                    $vals = array_map(function($v) use ($pdo) {
                        return $v === null ? 'NULL' : $pdo->quote($v);
                    }, array_values($row));
                    $out .= "INSERT INTO `$table` (`" . implode('`,`', $cols) . "`) VALUES (" . implode(',', $vals) . ");\n";
                    $rowCount++;
                    $recordsCount++;
                    if ($rowCount % 100 === 0) $out .= "\n";
                }
                $out .= "\n";
            }
            $out .= "SET foreign_key_checks=1;\n";
        }
        elseif ($format === 'csv') {
            // ملف CSV متعدد (ZIP-like بفاصل)
            foreach ($selected as $table) {
                $out .= "===== TABLE: $table =====\n";
                $stmt = $pdo->query("SELECT * FROM `$table`");
                $first = true;
                foreach ($stmt as $row) {
                    if ($first) {
                        $out .= implode(',', array_keys($row)) . "\n";
                        $first = false;
                    }
                    $out .= implode(',', array_map(function($v) {
                        $v = str_replace(['"',"\n","\r"], ['""',' ',' '], $v ?? '');
                        return '"' . $v . '"';
                    }, array_values($row))) . "\n";
                    $recordsCount++;
                }
                $out .= "\n";
            }
        }
        elseif ($format === 'json') {
            $data = ['meta' => ['date' => date('Y-m-d H:i:s'), 'tables' => $selected]];
            foreach ($selected as $table) {
                $data['tables'][$table] = $pdo->query("SELECT * FROM `$table`")->fetchAll();
                $recordsCount += count($data['tables'][$table]);
            }
            $out = json_encode($data, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
        }

        file_put_contents($filePath, $out);
        $fileSize = filesize($filePath);

        // تحديث السجل
        db()->prepare("UPDATE backup_logs SET status='completed', file_size_bytes=?, records_count=?, completed_at=NOW() WHERE id=?")
            ->execute([$fileSize, $recordsCount, $logId]);

        log_activity('backup_create', 'backup', "نسخة احتياطية $backupType ($format) - $recordsCount سجل");
        flash('success', t('backup.flash_created') . ' ' . number_format($fileSize / 1024, 1) . ' KB - ' . t('backup.flash_records') . ' ' . $recordsCount);
        header('Location: backup_center.php');
        exit;
    } catch (Throwable $e) {
        db()->prepare("UPDATE backup_logs SET status='failed', notes=?, completed_at=NOW() WHERE id=?")
            ->execute([$e->getMessage(), $logId]);
        flash('danger', t('msg.error_prefix') . $e->getMessage());
        header('Location: backup_center.php');
        exit;
    }
}

/* ============================================================
 * استعادة من نسخة SQL
 * ============================================================ */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['do'] ?? '') === 'restore') {
    $logId = (int)$_POST['log_id'];
    $bl = db()->prepare("SELECT * FROM backup_logs WHERE id = ? AND status = 'completed'");
    $bl->execute([$logId]);
    $backup = $bl->fetch();
    if (!$backup || !file_exists($backup['file_path'])) {
        flash('danger', t('backup.flash_not_found'));
        header('Location: backup_center.php');
        exit;
    }

    try {
        $sql = file_get_contents($backup['file_path']);
        // تقسيم الاستعلامات
        $sql = preg_replace('/--[^\n]*/', '', $sql);
        $statements = array_filter(array_map('trim', explode(";\n", $sql)));
        $ok = 0; $fail = 0;
        db()->exec("SET foreign_key_checks=0");
        foreach ($statements as $stmt) {
            $stmt = trim($stmt);
            if ($stmt === '' || $stmt === ';') continue;
            try {
                db()->exec($stmt);
                $ok++;
            } catch (Throwable $e) {
                $fail++;
            }
        }
        db()->exec("SET foreign_key_checks=1");
        log_activity('backup_restore', 'backup', "استعادة من نسخة #$logId - نجاح $ok فشل $fail");
        flash('success', t('backup.flash_restored') . ' ' . $ok . ' ' . t('backup.flash_queries') . ' ' . $fail . ' ' . t('backup.flash_restore_may_exist'));
    } catch (Throwable $e) {
        flash('danger', t('backup.flash_restore_error') . ' ' . $e->getMessage());
    }
    header('Location: backup_center.php');
    exit;
}

/* ============================================================
 * حذف نسخة
 * ============================================================ */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['do'] ?? '') === 'delete_backup') {
    $logId = (int)$_POST['log_id'];
    $bl = db()->prepare("SELECT * FROM backup_logs WHERE id = ?");
    $bl->execute([$logId]);
    $backup = $bl->fetch();
    if ($backup && file_exists($backup['file_path'])) @unlink($backup['file_path']);
    db()->prepare("DELETE FROM backup_logs WHERE id = ?")->execute([$logId]);
    flash('success', t('backup.flash_deleted'));
    header('Location: backup_center.php');
    exit;
}

// جلب سجل النسخ
$backups = db()->query("SELECT * FROM backup_logs ORDER BY id DESC LIMIT 50")->fetchAll();

$page_title = t('backup.title');
$activePage = 'backup';
include __DIR__ . '/includes/header.php';
?>
<div class="container-fluid py-4">
    <h3 class="mb-4"><i class="bi bi-cloud-arrow-down"></i> <?= t('backup.title') ?></h3>

    <div class="row g-3">
        <!-- إنشاء نسخة جديدة -->
        <div class="col-lg-7">
            <div class="card">
                <div class="card-header bg-primary text-white"><i class="bi bi-plus-circle"></i> <?= t('backup.create_new') ?></div>
                <div class="card-body">
                    <form method="POST" action="">
                        <input type="hidden" name="do" value="backup">

                        <div class="mb-3">
                            <label class="form-label fw-bold"><?= t('backup.format_label') ?></label>
                            <div class="btn-group w-100" role="group">
                                <input type="radio" name="format" id="fmt_sql" value="sql" class="btn-check" checked>
                                <label class="btn btn-outline-primary" for="fmt_sql"><?= t('backup.fmt_sql') ?></label>
                                <input type="radio" name="format" id="fmt_csv" value="csv" class="btn-check">
                                <label class="btn btn-outline-primary" for="fmt_csv"><?= t('backup.fmt_csv') ?></label>
                                <input type="radio" name="format" id="fmt_json" value="json" class="btn-check">
                                <label class="btn btn-outline-primary" for="fmt_json"><?= t('backup.fmt_json') ?></label>
                            </div>
                        </div>

                        <div class="mb-3">
                            <div class="d-flex justify-content-between">
                                <label class="form-label fw-bold"><?= t('backup.tables_label') ?></label>
                                <div>
                                    <button type="button" class="btn btn-sm btn-link" onclick="document.querySelectorAll('input[type=checkbox]').forEach(c=>c.checked=true)"><?= t('backup.select_all') ?></button>
                                    <button type="button" class="btn btn-sm btn-link" onclick="document.querySelectorAll('input[type=checkbox]').forEach(c=>c.checked=false)"><?= t('backup.clear_all') ?></button>
                                </div>
                            </div>
                            <div class="row" style="max-height:300px;overflow-y:auto;border:1px solid #dee2e6;border-radius:6px;padding:10px">
                                <?php foreach ($tables as $t => $lbl): ?>
                                    <div class="col-md-6">
                                        <div class="form-check">
                                            <input type="checkbox" name="tables[]" value="<?= $t ?>" class="form-check-input" id="t_<?= $t ?>" checked>
                                            <label class="form-check-label" for="t_<?= $t ?>"><?= sanitize($lbl) ?> <code class="small">(<?= $t ?>)</code></label>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        </div>

                        <button type="submit" class="btn btn-primary btn-lg"><i class="bi bi-cloud-arrow-up"></i> <?= t('backup.create_btn') ?></button>

                        <hr>
                        <button type="submit" name="emergency" value="1"
                                class="btn btn-danger btn-lg w-100"
                                onclick="return confirm('<?= t('backup.emergency_confirm') ?>')">
                            <i class="bi bi-exclamation-triangle"></i> <?= t('backup.emergency_btn') ?>
                        </button>
                    </form>
                </div>
            </div>
        </div>

        <!-- تعليمات -->
        <div class="col-lg-5">
            <div class="card mb-3">
                <div class="card-header"><i class="bi bi-info-circle"></i> <?= t('backup.info_title') ?></div>
                <div class="card-body small">
                    <ul class="mb-0">
                        <li><strong>SQL:</strong> <?= t('backup.info_sql') ?></li>
                        <li><strong>CSV:</strong> <?= t('backup.info_csv') ?></li>
                        <li><strong>JSON:</strong> <?= t('backup.info_json') ?></li>
                        <li><strong><?= t('backup.emergency_btn') ?>:</strong> <?= t('backup.info_emergency') ?></li>
                        <li><?= t('backup.info_storage') ?> <code>backup/</code> <?= t('backup.info_storage2') ?> <code>backup_logs</code></li>
                    </ul>
                </div>
            </div>

            <div class="card">
                <div class="card-header"><i class="bi bi-google"></i> <?= t('backup.gsheets_integration') ?></div>
                <div class="card-body">
                    <p class="small"><?= t('backup.gsheets_note') ?></p>
                    <a href="google_sheets.php" class="btn btn-success btn-sm w-100"><i class="bi bi-google"></i> <?= t('backup.gsheets_setup_btn') ?></a>
                </div>
            </div>
        </div>
    </div>

    <!-- سجل النسخ -->
    <div class="card mt-4">
        <div class="card-header"><i class="bi bi-clock-history"></i> <?= t('backup.history_title') ?></div>
        <div class="card-body">
            <?php if (!$backups): ?>
                <div class="text-center py-4 text-muted">
                    <i class="bi bi-inbox" style="font-size:50px"></i>
                    <h5><?= t('backup.empty') ?></h5>
                </div>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table table-hover">
                        <thead class="table-light">
                            <tr>
                                <th>#</th>
                                <th><?= t('backup.col_type') ?></th>
                                <th><?= t('backup.col_format') ?></th>
                                <th><?= t('backup.col_size') ?></th>
                                <th><?= t('backup.col_records') ?></th>
                                <th><?= t('col.date') ?></th>
                                <th><?= t('backup.col_status') ?></th>
                                <th class="text-center"><?= t('common.actions_label') ?></th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($backups as $b): ?>
                                <tr>
                                    <td><?= $b['id'] ?></td>
                                    <td>
                                        <?php
                                        $tLabels = ['manual'=>t('backup.type_manual'),'auto'=>t('backup.type_auto'),'emergency'=>t('backup.type_emergency'),'scheduled'=>t('backup.type_scheduled')];
                                        $tColors = ['manual'=>'primary','auto'=>'info','emergency'=>'danger','scheduled'=>'secondary'];
                                        ?>
                                        <span class="badge bg-<?= $tColors[$b['backup_type']] ?? 'secondary' ?>"><?= $tLabels[$b['backup_type']] ?? $b['backup_type'] ?></span>
                                    </td>
                                    <td><span class="badge bg-dark"><?= strtoupper($b['format']) ?></span></td>
                                    <td><?= $b['file_size_bytes'] ? number_format($b['file_size_bytes'] / 1024, 1) . ' KB' : '—' ?></td>
                                    <td><?= $b['records_count'] ?? 0 ?></td>
                                    <td><?= ar_datetime($b['created_at']) ?></td>
                                    <td>
                                        <?php
                                        $stLabels = ['started'=>t('backup.status_started'),'completed'=>t('backup.status_completed'),'failed'=>t('backup.status_failed'),'partial'=>t('backup.status_partial')];
                                        $stColors = ['started'=>'warning','completed'=>'success','failed'=>'danger','partial'=>'warning'];
                                        ?>
                                        <span class="badge bg-<?= $stColors[$b['status']] ?? 'secondary' ?>"><?= $stLabels[$b['status']] ?? $b['status'] ?></span>
                                    </td>
                                    <td class="text-center">
                                        <?php if ($b['status'] === 'completed' && file_exists($b['file_path'])): ?>
                                            <a href="download_backup.php?id=<?= $b['id'] ?>" class="btn btn-sm btn-outline-primary" title="<?= t('backup.action_download_title') ?>">
                                                <i class="bi bi-download"></i>
                                            </a>
                                            <?php if ($b['format'] === 'sql'): ?>
                                                <form method="POST" class="d-inline" onsubmit="return confirm('<?= t('backup.restore_confirm') ?>')">
                                                    <input type="hidden" name="do" value="restore">
                                                    <input type="hidden" name="log_id" value="<?= $b['id'] ?>">
                                                    <button class="btn btn-sm btn-outline-success" title="<?= t('backup.action_restore_title') ?>"><i class="bi bi-arrow-clockwise"></i></button>
                                                </form>
                                            <?php endif; ?>
                                            <form method="POST" class="d-inline" onsubmit="return confirm('<?= t('backup.delete_confirm') ?>')">
                                                <input type="hidden" name="do" value="delete_backup">
                                                <input type="hidden" name="log_id" value="<?= $b['id'] ?>">
                                                <button class="btn btn-sm btn-outline-danger" title="<?= t('common.delete_title') ?>"><i class="bi bi-trash"></i></button>
                                            </form>
                                        <?php else: ?>
                                            <span class="text-muted small"><?= sanitize($b['notes'] ?? '') ?></span>
                                        <?php endif; ?>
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
<?php include __DIR__ . '/includes/footer.php'; ?>
