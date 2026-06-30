<?php
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/SimpleXLSX.php';
require_login();
require_role([ROLE_SUPER_ADMIN, ROLE_PLATFORM_EMPLOYEE, ROLE_UNIVERSITY_MANAGER, ROLE_UNIVERSITY_EMPLOYEE, ROLE_COMPANY_MANAGER, ROLE_COMPANY_EMPLOYEE]);
$user = current_user();

/* ============================================================
 * Smart Import System - v3.0
 * - دعم XLSX بدون مكتبة خارجية (ZipArchive + SimpleXML)
 * - دعم CSV بترميزات مختلفة
 * - مطابقة بالأسماء (عربي + إنجليزي)
 * - دعم أعمدة ملف الإكسيل المصري:
 *   كود الاشتراك، الاسم، النوع، الجنس، الجهة، الهاتف، الخط،
 *   نقطة الركوب، نوع الاشتراك، قيمة الاشتراك، تاريخ البداية،
 *   تاريخ النهاية، الأيام المتبقية، الحالة، الرقم القومي
 * - دعم الحقول المخصصة (Custom Fields)
 * ============================================================ */

$modules = [
    'subscribers' => ['label' => t('excel.table_subscribers'),     'table' => 'subscribers'],
    'drivers'     => ['label' => t('excel.table_drivers'),       'table' => 'drivers'],
    'buses'       => ['label' => t('excel.table_buses'),        'table' => 'buses'],
    'routes'      => ['label' => t('excel.table_routes'),       'table' => 'routes'],
];

$module = $_GET['module'] ?? 'subscribers';
if (!isset($modules[$module])) $module = 'subscribers';

$step = $_GET['step'] ?? '1';

/* ============================================================
 * خريطة الأعمدة الافتراضية (عربي + إنجليزي) - مطابقة لملف الإكسيل المصري
 * ============================================================ */
$columnMaps = [
    'subscribers' => [
        'subscriber_number'    => ['كود الاشتراك','الرقم','رقم الاشتراك','subscriber_number','code','sub_code'],
        'full_name'            => ['الاسم','اسم الطالب','اسم المشترك','الاسم الكامل','اسم','name','full_name','student_name','الطالب'],
        'subscriber_type'      => ['النوع','نوع المشترك','الصفة','subscriber_type','type'],
        'gender'               => ['الجنس','النوع(جنس)','gender','sex'],
        'university_id'        => ['الجهة','الجامعة','university','university_id','جامعة','الكيان'],
        'national_id'          => ['الرقم القومي','البطاقة','national_id','id_number','national','رقم البطاقة','الرقم_القومي'],
        'phone'                => ['الهاتف','التليفون','الموبايل','phone','mobile','cell','tel','whatsapp'],
        'route_name'           => ['الخط','الخط (المسار)','route','route_name','المسار'],
        'pickup_point'         => ['نقطة الركوب','محطة الصعود','pickup','pickup_point','station'],
        'subscription_type_name'=> ['نوع الاشتراك','subscription_type','نوع_الاشتراك'],
        'subscription_amount'  => ['قيمة الاشتراك','القيمة','المبلغ','amount','price','subscription_amount'],
        'subscription_start'   => ['تاريخ البداية','بداية الاشتراك','start_date','from','subscription_start'],
        'subscription_end'     => ['تاريخ النهاية','نهاية الاشتراك','end_date','to','subscription_end'],
        'subscription_status'  => ['الحالة','status','state','subscription_status'],
        'id_card_url'          => ['رابط البطاقة','صورة البطاقة','id_card','id_card_url','card_link'],
        'email'                => ['البريد','الإيميل','email','e-mail'],
        'faculty'              => ['الكلية','faculty','college'],
        'level'                => ['الفرقة','المستوى','level','year','السنة'],
        'address'              => ['العنوان','address','العنوان بالتفصيل'],
    ],
    'drivers' => [
        'name'           => ['الاسم','name','driver_name','اسم السائق'],
        'phone'          => ['التليفون','phone','mobile','الهاتف'],
        'license_number' => ['الرخصة','license','license_number','رقم الرخصة'],
        'license_expiry' => ['تاريخ الرخصة','license_expiry','expiry'],
    ],
    'buses' => [
        'plate_number' => ['اللوحة','رقم اللوحة','plate','plate_number','لوحة'],
        'model'        => ['الموديل','model','الموديل'],
        'capacity'     => ['السعة','capacity','عدد الركاب'],
    ],
    'routes' => [
        'name'    => ['الاسم','اسم المسار','route_name','name','الخط'],
        'direction' => ['الاتجاه','direction','type'],
        'distance_km' => ['المسافة','distance','km'],
    ],
];

/* ============================================================
 * قاموس تحويل القيم النصية إلى قيم قاعدة البيانات
 * ============================================================ */
$valueTransforms = [
    'gender' => function($v) {
        $v = mb_strtolower(trim((string)$v));
        if (in_array($v, ['ذكر','male','m','ولد','شاب'])) return 'male';
        if (in_array($v, ['أنثى','انثى','female','f','بنت','فتاة'])) return 'female';
        return 'male';
    },
    'subscriber_type' => function($v) {
        $v = trim((string)$v);
        if (!$v) return null;
        return $v; // نخليها نصية حرة
    },
    'subscription_status' => function($v) {
        $v = trim((string)$v);
        if (!$v) return 'نشط';
        return $v;
    },
    'university_id' => function($v) {
        $v = trim((string)$v);
        if (!$v) return null;
        // البحث بالاسم
        $stmt = db()->prepare("SELECT id FROM universities WHERE name LIKE ? OR name = ? LIMIT 1");
        $stmt->execute(["%$v%", $v]);
        $r = $stmt->fetch();
        return $r ? (int)$r['id'] : null;
    },
    'subscription_start' => function($v) {
        if (!$v) return null;
        $ts = is_numeric($v) ? ($v > 25569 ? ($v - 25569) * 86400 : strtotime($v)) : strtotime($v);
        return $ts ? date('Y-m-d', $ts) : null;
    },
    'subscription_end' => function($v) {
        if (!$v) return null;
        $ts = is_numeric($v) ? ($v > 25569 ? ($v - 25569) * 86400 : strtotime($v)) : strtotime($v);
        return $ts ? date('Y-m-d', $ts) : null;
    },
    'subscription_amount' => function($v) {
        $v = preg_replace('/[^0-9.]/', '', (string)$v);
        return $v !== '' ? (float)$v : null;
    },
];

$page_title = t('import.heading');
$activePage = 'smart_import';

/* ============================================================
 * معالجة الرفع (Step 1 → 2)
 * ============================================================ */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['file'])) {
    $file = $_FILES['file'];
    if ($file['error'] !== UPLOAD_ERR_OK) {
        flash('danger', t('import.flash_upload_failed'));
        header('Location: smart_import.php?module=' . $module);
        exit;
    }

    $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    $rows = array();

    try {
        if ($ext === 'csv') {
            $content = file_get_contents($file['tmp_name']);
            if ($content === false || trim($content) === '') {
                throw new Exception(t('import.flash_empty_unreadable'));
            }
            // اكتشاف الترميز
            $detected = mb_detect_encoding($content, array('UTF-8', 'UTF-16', 'windows-1256', 'ISO-8859-6', 'ASCII'), true);
            if ($detected && $detected !== 'UTF-8') {
                $converted = @mb_convert_encoding($content, 'UTF-8', $detected);
                if ($converted !== false) $content = $converted;
            }
            // إزالة BOM
            $content = preg_replace('/^\xEF\xBB\xBF/', '', $content);
            $content = preg_replace('/^\xFF\xFE/', '', $content);
            $content = preg_replace('/^\xFE\xFF/', '', $content);

            $tmpFile = tempnam(sys_get_temp_dir(), 'csv_');
            file_put_contents($tmpFile, $content);
            $fh = fopen($tmpFile, 'r');
            if (!$fh) throw new Exception(t('import.flash_csv_open_failed'));
            $firstLine = fgets($fh);
            rewind($fh);
            // اكتشاف الفاصل (, أو ; أو \t أو |)
            $counts = array(
                ',' => substr_count($firstLine, ','),
                ';' => substr_count($firstLine, ';'),
                "\t" => substr_count($firstLine, "\t"),
                '|' => substr_count($firstLine, '|'),
            );
            arsort($counts);
            $delim = array_keys($counts)[0];
            while (($row = fgetcsv($fh, 5000, $delim)) !== false) {
                // تخطي الصفوف الفارغة
                if (count($row) > 1 || !empty(trim(implode('', $row)))) {
                    $rows[] = $row;
                }
            }
            fclose($fh);
            @unlink($tmpFile);
            if (empty($rows)) throw new Exception(t('import.flash_csv_no_rows'));
        }
        elseif (in_array($ext, array('xlsx', 'xls'))) {
            // استخدام SimpleXLSX
            $xlsx = SimpleXLSX::parseFile($file['tmp_name']);
            $allRows = $xlsx->getRows(null, 5000);
            $xlsx->close();
            // تنظيف الصفوف الفارغة
            foreach ($allRows as $row) {
                $hasData = false;
                foreach ($row as $cell) {
                    if ($cell !== null && trim((string)$cell) !== '') { $hasData = true; break; }
                }
                if ($hasData) $rows[] = $row;
            }
            if (empty($rows)) throw new Exception(t('import.flash_xlsx_no_rows'));
        }
        else {
            throw new Exception(t('import.flash_unsupported_format') . ' ' . $ext);
        }
    } catch (Throwable $e) {
        flash('danger', t('import.flash_read_error') . ' ' . $e->getMessage());
        header('Location: smart_import.php?module=' . $module);
        exit;
    }

    if (!empty($rows)) {
        $headers = array_shift($rows);
        // تنظيف أسماء الأعمدة
        $headers = array_map(function($h) { return trim((string)$h); }, $headers);

        // مطابقة تلقائية بالأسماء
        $autoMap = [];
        foreach ($columnMaps[$module] as $field => $aliases) {
            foreach ($headers as $i => $h) {
                $hClean = trim(mb_strtolower($h));
                foreach ($aliases as $alias) {
                    $aliasClean = trim(mb_strtolower($alias));
                    if ($hClean === $aliasClean ||
                        ($hClean && strpos($hClean, $aliasClean) !== false) ||
                        ($aliasClean && strpos($aliasClean, $hClean) !== false)) {
                        $autoMap[$field] = $i;
                        break 2;
                    }
                }
            }
        }

        // اكتشاف الأعمدة غير المعروفة - واقتراح كحقول مخصصة
        $unknownColumns = [];
        foreach ($headers as $i => $h) {
            if ($h === '' || $h === null) continue;
            $matched = false;
            foreach ($autoMap as $fieldIdx) {
                if ($fieldIdx === $i) { $matched = true; break; }
            }
            if (!$matched) $unknownColumns[$i] = $h;
        }

        $_SESSION['import_data'] = [
            'module'         => $module,
            'headers'        => $headers,
            'rows'           => array_slice($rows, 0, 100),
            'total_rows'     => count($rows),
            'auto_map'       => $autoMap,
            'raw_rows'       => $rows,
            'unknown_columns'=> $unknownColumns,
        ];
        header('Location: smart_import.php?module=' . $module . '&step=2');
        exit;
    } else {
        flash('warning', t('import.flash_empty_no_data'));
        header('Location: smart_import.php?module=' . $module);
        exit;
    }
}

/* ============================================================
 * تنفيذ الاستيراد (Step 2 → Execute)
 * ============================================================ */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['do'] ?? '') === 'execute') {
    $data = $_SESSION['import_data'] ?? null;
    if (!$data) {
        flash('danger', t('import.session_expired_retry'));
        header('Location: smart_import.php?module=' . $module);
        exit;
    }

    $mapping       = $_POST['mapping'] ?? [];
    $customMapping = $_POST['custom_mapping'] ?? []; // [column_index => custom_field_id]
    $mode          = $_POST['mode'] ?? 'upsert';
    $defaultUniId  = (int)($_POST['default_university_id'] ?? 0) ?: null;
    $defaultCompId = (int)($_POST['default_company_id'] ?? 0) ?: null;

    // تنظيف المابينج
    $cleanMap = [];
    foreach ($mapping as $field => $idx) {
        if ($idx !== '' && $idx !== null) $cleanMap[$field] = (int)$idx;
    }

    $pdo = db();
    $table = $modules[$module]['table'];
    $inserted = 0; $updated = 0; $failed = 0; $errors = [];
    $rows = $data['raw_rows'];
    $total = count($rows);

    $batchSize = 25; // أصغر لتجنب timeout على InfinityFree
    $pdo->beginTransaction();
    try {
        foreach ($rows as $i => $row) {
            if ($i % $batchSize === 0 && $i > 0) {
                $pdo->commit();
                $pdo->beginTransaction();
            }
            try {
                $record = [];
                foreach ($cleanMap as $field => $idx) {
                    $val = $row[$idx] ?? null;
                    // تحويل القيمة إن كان هناك transformer
                    if (isset($valueTransforms[$field]) && is_callable($valueTransforms[$field])) {
                        $val = $valueTransforms[$field]($val);
                    }
                    $record[$field] = $val;
                }
                if (empty($record)) { $failed++; continue; }

                // تطبيق القيم الافتراضية للحقول المطلوبة
                if ($module === 'subscribers') {
                    if (empty($record['university_id'])) $record['university_id'] = $defaultUniId;
                    if (empty($record['company_id'])) $record['company_id'] = $defaultCompId;

                    // إذا كان لدينا رقم قومي أو هاتف، نتأكد من عدم التكرار
                    $existing = null;
                    if (!empty($record['national_id'])) {
                        $stmt = $pdo->prepare("SELECT id FROM subscribers WHERE national_id = ? LIMIT 1");
                        $stmt->execute([$record['national_id']]);
                        $existing = $stmt->fetch();
                    }
                    if (!$existing && !empty($record['phone'])) {
                        $stmt = $pdo->prepare("SELECT id FROM subscribers WHERE phone = ? LIMIT 1");
                        $stmt->execute([$record['phone']]);
                        $existing = $stmt->fetch();
                    }
                    if (!$existing && !empty($record['subscriber_number'])) {
                        $stmt = $pdo->prepare("SELECT id FROM subscribers WHERE subscriber_number = ? LIMIT 1");
                        $stmt->execute([$record['subscriber_number']]);
                        $existing = $stmt->fetch();
                    }

                    // التحقق من الحقول المطلوبة
                    if (empty($record['full_name'])) { $failed++; continue; }
                    if (empty($record['university_id']) || empty($record['company_id'])) {
                        $errors[] = t('import.row_n') . " " . ($i + 2) . ": " . t('import.row_missing_uni_comp');
                        $failed++; continue;
                    }

                    // توليد رقم مشترك إذا لم يكن موجوداً
                    if (empty($record['subscriber_number'])) {
                        $gender = $record['gender'] ?? 'male';
                        $record['subscriber_number'] = generateSubscriberNumber(
                            $record['university_id'],
                            $record['company_id'],
                            $gender,
                            1
                        );
                    }

                    // تعيين username و password_hash افتراضيين للمشتركين الجدد
                    if (!$existing) {
                        if (empty($record['username']) && !empty($record['phone'])) {
                            $record['username'] = $record['phone'];
                        }
                        if (empty($record['password_hash'])) {
                            $record['password_hash'] = password_hash('123456', PASSWORD_BCRYPT);
                        }
                        $record['force_password_change'] = 1;
                        $record['active'] = 1;
                        $record['activated_at'] = date('Y-m-d H:i:s');
                    }

                    if ($existing && in_array($mode, ['update','upsert'])) {
                        // تحديث - تجنب تحديث الحقول الفريدة إذا تسببت في تضارب
                        unset($record['username'], $record['password_hash'], $record['force_password_change']);
                        $sets = array();
                        $vals = array();
                        foreach ($record as $k => $v) {
                            if ($v === null) continue;
                            $sets[] = "`$k` = ?";
                            $vals[] = $v;
                        }
                        if ($sets) {
                            $vals[] = $existing['id'];
                            $pdo->prepare("UPDATE $table SET " . implode(', ', $sets) . " WHERE id = ?")->execute($vals);
                        }
                        $subId = $existing['id'];
                        $updated++;
                    } elseif (!$existing && in_array($mode, ['insert','upsert'])) {
                        // إدراج - v8.26: try/catch لكل صف على حدة
                        try {
                            $cols = array_keys($record);
                            $placeholders = array_fill(0, count($cols), '?');
                            $colList = '`' . implode('`,`', $cols) . '`';
                            $pdo->prepare("INSERT INTO $table ($colList) VALUES (" . implode(',', $placeholders) . ")")
                                ->execute(array_values($record));
                            $subId = (int)$pdo->lastInsertId();
                            $inserted++;
                        } catch (Throwable $e) {
                            // fallback: INSERT بالأعمدة الأساسية فقط
                            try {
                                $basicRecord = [
                                    'full_name' => $record['full_name'] ?? '',
                                    'phone' => $record['phone'] ?? null,
                                    'national_id' => $record['national_id'] ?? null,
                                    'university_id' => $record['university_id'] ?? 0,
                                    'company_id' => $record['company_id'] ?? 0,
                                    'gender' => $record['gender'] ?? 'male',
                                    'active' => 1,
                                ];
                                if (!empty($record['subscriber_number'])) $basicRecord['subscriber_number'] = $record['subscriber_number'];
                                $cols = array_keys($basicRecord);
                                $placeholders = array_fill(0, count($cols), '?');
                                $colList = '`' . implode('`,`', $cols) . '`';
                                $pdo->prepare("INSERT INTO $table ($colList) VALUES (" . implode(',', $placeholders) . ")")
                                    ->execute(array_values($basicRecord));
                                $subId = (int)$pdo->lastInsertId();
                                $inserted++;
                            } catch (Throwable $e2) {
                                $failed++;
                                if (count($errors) < 20) $errors[] = t('import.row_n') . " " . ($i + 2) . ": " . $e2->getMessage();
                            }
                        }
                    } else {
                        $failed++; continue;
                    }

                    // حفظ الحقول المخصصة (Custom Fields)
                    if ($module === 'subscribers' && !empty($customMapping)) {
                        foreach ($customMapping as $colIdx => $cfId) {
                            $cfId = (int)$cfId;
                            if (!$cfId) continue;
                            $val = $row[$colIdx] ?? null;
                            if ($val === null || $val === '') continue;
                            $pdo->prepare("INSERT INTO custom_field_values (custom_field_id, entity, entity_id, field_value)
                                            VALUES (?, 'subscriber', ?, ?)
                                            ON DUPLICATE KEY UPDATE field_value = VALUES(field_value)")
                                ->execute([$cfId, $subId, (string)$val]);
                        }
                    }
                }
                else {
                    // للوحدات الأخرى (drivers/buses/routes) - استيراد مباشر
                    if (empty($record['name']) && empty($record['plate_number'])) { $failed++; continue; }

                    $existing = null;
                    if (!empty($record['phone']) && in_array($module, ['drivers'])) {
                        $stmt = $pdo->prepare("SELECT id FROM $table WHERE phone = ? LIMIT 1");
                        $stmt->execute([$record['phone']]);
                        $existing = $stmt->fetch();
                    }
                    if (!empty($record['plate_number']) && $module === 'buses') {
                        $stmt = $pdo->prepare("SELECT id FROM $table WHERE plate_number = ? LIMIT 1");
                        $stmt->execute([$record['plate_number']]);
                        $existing = $stmt->fetch();
                    }

                    if ($existing && in_array($mode, ['update','upsert'])) {
                        $sets = [];
                        $vals = [];
                        foreach ($record as $k => $v) {
                            $sets[] = "`$k` = ?";
                            $vals[] = $v;
                        }
                        $vals[] = $existing['id'];
                        $pdo->prepare("UPDATE $table SET " . implode(', ', $sets) . " WHERE id = ?")->execute($vals);
                        $updated++;
                    } elseif (!$existing && in_array($mode, ['insert','upsert'])) {
                        $cols = array_keys($record);
                        $placeholders = array_fill(0, count($cols), '?');
                        $colList = '`' . implode('`,`', $cols) . '`';
                        $pdo->prepare("INSERT INTO $table ($colList) VALUES (" . implode(',', $placeholders) . ")")
                            ->execute(array_values($record));
                        $inserted++;
                    } else {
                        $failed++;
                    }
                }
            } catch (Throwable $e) {
                $failed++;
                if (count($errors) < 20) $errors[] = "سطر " . ($i + 2) . ": " . $e->getMessage();
            }
        }
        $pdo->commit();

        // تسجيل في طابور المزامنة (try/catch - لا يفشل الاستيراد لو الجدول مش موجود)
        try {
            $pdo->prepare("INSERT INTO sync_queue (job_type, job_module, total_records, processed_records, failed_records, progress, status, started_at, completed_at, created_by)
                            VALUES ('import', ?, ?, ?, ?, 100.00, 'completed', NOW(), NOW(), ?)")
                ->execute([$module, $total, $inserted + $updated, $failed, $user['id']]);
        } catch (Throwable $e) {}

        log_activity('smart_import', 'import', "استيراد $module: إدراج $inserted / تحديث $updated / فشل $failed من $total");

        unset($_SESSION['import_data']);
        $success_summary = t('import.flash_success_prefix') . " $inserted | " . t('import.flash_updated') . " $updated | " . t('import.flash_failed') . " $failed | " . t('import.flash_total') . " $total";
        if ($errors) $success_summary .= "<br><small class='text-danger'>" . t('import.flash_errors') . " " . implode(' | ', array_slice($errors, 0, 5)) . "</small>";
        flash('success', $success_summary);
        header('Location: smart_import.php?module=' . $module);
        exit;
    } catch (Throwable $e) {
        $pdo->rollBack();
        flash('danger', t('import.flash_import_error') . ' ' . $e->getMessage());
        header('Location: smart_import.php?module=' . $module);
        exit;
    }
}

/* ============================================================
 * جلب البيانات المساعدة للعرض
 * ============================================================ */
$universities = db()->query("SELECT id, name, code FROM universities WHERE active = 1 ORDER BY name")->fetchAll();
$companies = db()->query("SELECT id, name, code FROM companies WHERE active = 1 ORDER BY name")->fetchAll();
$customFields = db()->prepare("SELECT id, field_label, field_key FROM custom_fields WHERE entity = 'subscriber' AND is_active = 1 ORDER BY field_label");
$customFields->execute();
$customFields = $customFields->fetchAll();

include __DIR__ . '/includes/header.php';
?>
<div class="container-fluid py-4">
    <h3 class="mb-4"><i class="bi bi-file-earmark-arrow-up"></i> <?= t('import.heading') ?> <small class="text-muted">v3.0</small></h3>

    <div class="alert alert-info">
        <i class="bi bi-lightbulb"></i>
        <strong><?= t('import.features_title') ?></strong>
        <ul class="mb-0 mt-2">
            <li><?= t('import.feature1') ?></li>
            <li><?= t('import.feature2') ?></li>
            <li><?= t('import.feature3') ?></li>
            <li><?= t('import.feature4') ?></li>
            <li><?= t('import.feature5') ?></li>
        </ul>
    </div>

    <!-- اختيار الوحدة -->
    <ul class="nav nav-tabs mb-3">
        <?php foreach ($modules as $k => $m): ?>
            <li class="nav-item">
                <a class="nav-link <?= $module === $k ? 'active' : '' ?>" href="?module=<?= $k ?>"><i class="bi bi-<?= ['subscribers'=>'people','drivers'=>'person-badge','buses'=>'truck','routes'=>'signpost-split'][$k] ?>"></i> <?= $m['label'] ?></a>
            </li>
        <?php endforeach; ?>
    </ul>

    <?php if ($step === '1'): ?>
        <!-- رفع الملف -->
        <div class="card">
            <div class="card-header"><i class="bi bi-cloud-upload"></i> <?= t('import.upload_title') ?></div>
            <div class="card-body">
                <form method="POST" enctype="multipart/form-data" action="smart_import.php?module=<?= $module ?>">
                    <div class="mb-3">
                        <label class="form-label fw-bold"><?= t('import.choose_file') ?></label>
                        <input type="file" name="file" class="form-control" accept=".csv,.xlsx" required>
                        <small class="text-muted">
                            <i class="bi bi-info-circle"></i>
                            <?= t('import.upload_hint') ?>
                        </small>
                    </div>

                    <?php if ($module === 'subscribers'): ?>
                    <div class="row g-3 mb-3">
                        <div class="col-md-6">
                            <label class="form-label fw-bold"><?= t('import.default_univ') ?> <small class="text-muted"><?= t('import.default_univ_hint') ?></small></label>
                            <select name="default_university_id" class="form-select">
                                <option value=""><?= t('import.use_from_file') ?></option>
                                <?php foreach ($universities as $u): ?>
                                    <option value="<?= $u['id'] ?>"><?= sanitize($u['name']) ?> (<?= sanitize($u['code']) ?>)</option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-bold"><?= t('import.default_comp') ?> <small class="text-muted"><?= t('import.default_comp_hint') ?></small></label>
                            <select name="default_company_id" class="form-select">
                                <option value=""><?= t('common.choose') ?></option>
                                <?php foreach ($companies as $c): ?>
                                    <option value="<?= $c['id'] ?>"><?= sanitize($c['name']) ?> (<?= sanitize($c['code']) ?>)</option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>
                    <?php endif; ?>

                    <button type="submit" class="btn btn-primary"><i class="bi bi-upload"></i> <?= t('import.upload_preview_btn') ?></button>
                    <a href="assets/templates/<?= $module ?>_template.csv" class="btn btn-outline-secondary"><i class="bi bi-download"></i> <?= t('import.download_template') ?></a>
                </form>

                <hr>
                <h6><?= t('import.known_columns') ?></h6>
                <div class="row">
                    <?php foreach ($columnMaps[$module] as $field => $aliases): ?>
                        <div class="col-md-6 mb-2">
                            <code><?= $field ?></code>:
                            <small class="text-muted"><?= implode('، ', array_slice($aliases, 0, 5)) ?></small>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
    <?php elseif ($step === '2'):
        $data = $_SESSION['import_data'] ?? null;
        if (!$data):
            flash('warning', t('import.session_expired'));
            header('Location: smart_import.php?module=' . $module);
            exit;
        endif;
    ?>
        <!-- تعيين الأعمدة -->
        <div class="card mb-3">
            <div class="card-header bg-primary text-white"><i class="bi bi-arrow-left-right"></i> <?= t('import.mapping_title') ?></div>
            <div class="card-body">
                <p><?= t('import.mapping_summary') ?> <strong><?= $data['total_rows'] ?></strong>. <?= t('import.mapping_summary2') ?> <strong><?= count($data['auto_map']) ?></strong> <?= count($columnMaps[$module]) ?>.</p>

                <form method="POST" action="smart_import.php?module=<?= $module ?>&step=2">
                    <input type="hidden" name="do" value="execute">
                    <input type="hidden" name="default_university_id" value="<?= htmlspecialchars($_POST['default_university_id'] ?? '') ?>">
                    <input type="hidden" name="default_company_id" value="<?= htmlspecialchars($_POST['default_company_id'] ?? '') ?>">

                    <div class="table-responsive">
                        <table class="table table-bordered table-sm">
                            <thead class="table-light">
                                <tr>
                                    <th width="30%"><?= t('import.col_system_field') ?></th>
                                    <th width="35%"><?= t('import.col_file_column') ?></th>
                                    <th width="35%"><?= t('import.col_value_preview') ?></th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($columnMaps[$module] as $field => $aliases): ?>
                                    <tr>
                                        <td><code><?= $field ?></code><br><small class="text-muted"><?= implode(' / ', array_slice($aliases, 0, 4)) ?></small></td>
                                        <td>
                                            <select name="mapping[<?= $field ?>]" class="form-select form-select-sm">
                                                <option value=""><?= t('import.ignore') ?></option>
                                                <?php foreach ($data['headers'] as $i => $h): ?>
                                                    <option value="<?= $i ?>" <?= ($data['auto_map'][$field] ?? null) === $i ? 'selected' : '' ?>>
                                                        <?= sanitize($h ?? t('import.column_n') . " " . ($i+1)) ?>
                                                    </option>
                                                <?php endforeach; ?>
                                            </select>
                                        </td>
                                        <td><code class="small"><?= sanitize($data['rows'][0][$data['auto_map'][$field] ?? -1] ?? '—') ?></code></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>

                    <?php if (!empty($data['unknown_columns']) && $module === 'subscribers' && $customFields): ?>
                    <hr>
                    <h6><i class="bi bi-input-cursor-text"></i> <?= t('import.custom_mapping_title') ?></h6>
                    <p class="text-muted small"><?= t('import.custom_mapping_hint') ?></p>
                    <table class="table table-sm table-bordered">
                        <thead class="table-light"><tr><th><?= t('import.col_file_column') ?></th><th><?= t('import.col_custom_field') ?></th><th><?= t('import.col_value_preview') ?></th></tr></thead>
                        <tbody>
                            <?php foreach ($data['unknown_columns'] as $i => $h): ?>
                            <tr>
                                <td><code><?= sanitize($h) ?></code></td>
                                <td>
                                    <select name="custom_mapping[<?= $i ?>]" class="form-select form-select-sm">
                                        <option value=""><?= t('import.ignore') ?></option>
                                        <?php foreach ($customFields as $cf): ?>
                                            <option value="<?= $cf['id'] ?>"><?= sanitize($cf['field_label']) ?> (<?= sanitize($cf['field_key']) ?>)</option>
                                        <?php endforeach; ?>
                                    </select>
                                </td>
                                <td><code class="small"><?= sanitize($data['rows'][0][$i] ?? '—') ?></code></td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                    <?php elseif (!empty($data['unknown_columns'])): ?>
                    <div class="alert alert-warning small">
                        <i class="bi bi-exclamation-triangle"></i>
                        <?= t('import.unknown_warn') ?> <strong><?= count($data['unknown_columns']) ?></strong> <?= implode('، ', array_map('sanitize', $data['unknown_columns'])) ?>
                        <?php if ($module === 'subscribers'): ?>
                            <br><?= t('import.add_custom_fields_note') ?> <a href="custom_fields.php?entity=subscriber"><?= t('import.custom_fields_page') ?></a> <?= t('import.then_reimport') ?>
                        <?php endif; ?>
                    </div>
                    <?php endif; ?>

                    <div class="mb-3 mt-3">
                        <label class="form-label fw-bold"><?= t('import.mode_label') ?></label>
                        <select name="mode" class="form-select">
                            <option value="insert"><?= t('import.mode_insert') ?></option>
                            <option value="update"><?= t('import.mode_update') ?></option>
                            <option value="upsert" selected><?= t('import.mode_upsert') ?></option>
                        </select>
                    </div>

                    <button type="submit" class="btn btn-success btn-lg"><i class="bi bi-play-circle"></i> <?= t('import.start_btn') ?> (<?= $data['total_rows'] ?> <?= t('import.records_unit') ?>)</button>
                    <a href="smart_import.php?module=<?= $module ?>" class="btn btn-secondary"><?= t('btn.cancel') ?></a>
                </form>
            </div>
        </div>

        <!-- معاينة البيانات -->
        <div class="card">
            <div class="card-header"><i class="bi bi-eye"></i> <?= t('import.preview_title') ?></div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-sm table-bordered">
                        <thead class="table-light">
                            <tr>
                                <th>#</th>
                                <?php foreach ($data['headers'] as $h): ?>
                                    <th><?= sanitize($h ?? '') ?></th>
                                <?php endforeach; ?>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach (array_slice($data['rows'], 0, 10) as $i => $row): ?>
                                <tr>
                                    <td><?= $i + 1 ?></td>
                                    <?php foreach ($data['headers'] as $j => $h): ?>
                                        <td><?= sanitize($row[$j] ?? '') ?></td>
                                    <?php endforeach; ?>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    <?php endif; ?>
</div>
<?php include __DIR__ . '/includes/footer.php'; ?>
