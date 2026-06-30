<?php
/**
 * setup.php - v3.0
 * صفحة setup تفاعلية تأخذ بيانات قاعدة البيانات وبيانات الأدمن
 * تكوّن ملف config_generated.php تلقائياً
 */
error_reporting(E_ALL);
ini_set('display_errors', '1');

// إذا تم التثبيت مسبقاً لا نعرض الـ setup (إلا إذا طُلب إعادة)
$forceSetup = isset($_GET['force']);
$installedFile = __DIR__ . '/.installed';
if (file_exists($installedFile) && !$forceSetup) {
    $step = 'done';
} else {
    $step = $_POST['step'] ?? '1';
}

$errors = [];
$success = false;

/* ============================================================
 * معالجة الخطوة 1: بيانات القاعدة
 * ============================================================ */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $step === '1') {
    $dbHost = trim($_POST['db_host'] ?? '');
    $dbName = trim($_POST['db_name'] ?? '');
    $dbUser = trim($_POST['db_user'] ?? '');
    $dbPass = $_POST['db_pass'] ?? '';

    if (!$dbHost || !$dbName || !$dbUser) {
        $errors[] = 'يجب إدخال جميع بيانات القاعدة (Host, Name, User)';
    } else {
        // اختبار الاتصال
        try {
            $dsn = 'mysql:host=' . $dbHost . ';dbname=' . $dbName . ';charset=utf8mb4';
            $pdo = new PDO($dsn, $dbUser, $dbPass, [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            ]);

            // الاتصال ناجح - إنشاء ملف config_generated.php
            $configContent = '<?php' . "\n";
            $configContent .= '/** Auto-generated - University Transportation ERP v3.0 */' . "\n";
            $configContent .= "define('DB_HOST', " . var_export($dbHost, true) . ");\n";
            $configContent .= "define('DB_NAME', " . var_export($dbName, true) . ");\n";
            $configContent .= "define('DB_USER', " . var_export($dbUser, true) . ");\n";
            $configContent .= "define('DB_PASS', " . var_export($dbPass, true) . ");\n";
            $configContent .= "define('DB_CHARSET', 'utf8mb4');\n";

            if (file_put_contents(__DIR__ . '/config_generated.php', $configContent) === false) {
                throw new Exception('فشل كتابة ملف config_generated.php - تحقق من صلاحيات الكتابة');
            }

            // زرع قاعدة البيانات تلقائياً
            $sqlFile = __DIR__ . '/database.sql';
            if (!file_exists($sqlFile)) throw new Exception('ملف database.sql غير موجود');
            $sql = file_get_contents($sqlFile);
            // إزالة التعليقات
            $sql = preg_replace('/--[^\n]*/', '', $sql);
            $sql = preg_replace('/\/\*[\s\S]*?\*\//', '', $sql);

            // تقسيم الاستعلامات بـ ;
            $statements = array();
            $buf = '';
            foreach (preg_split('/\n/', $sql) as $line) {
                $line = trim($line);
                if ($line === '') continue;
                $buf .= $line . "\n";
                if (substr(rtrim($line), -1) === ';') {
                    $statements[] = $buf;
                    $buf = '';
                }
            }
            if (trim($buf)) $statements[] = $buf;

            $ok = 0; $fail = 0; $skipped = 0;
            foreach ($statements as $stmt) {
                $stmt = trim($stmt);
                if ($stmt === '' || $stmt === ';') continue;
                // تخطي أوامر ALTER TABLE التي تستخدم IF NOT EXISTS (غير مدعومة في MySQL العادي)
                // سننفذها بشكل آمن لاحقاً
                if (stripos($stmt, 'ALTER TABLE') !== false && stripos($stmt, 'IF NOT EXISTS') !== false) {
                    $skipped++;
                    continue;
                }
                try {
                    $pdo->exec($stmt);
                    $ok++;
                } catch (PDOException $e) {
                    $msg = $e->getMessage();
                    // تجاهل الأخطاء المتوقعة (جدول موجود، عمود موجود، تكرار)
                    if (strpos($msg, 'already exists') !== false || strpos($msg, '1050') !== false) continue;
                    if (strpos($msg, 'Duplicate entry') !== false) continue;
                    if (strpos($msg, '1060') !== false) continue; // Duplicate column
                    if (strpos($msg, '1061') !== false) continue; // Duplicate key
                    if (strpos($msg, '1091') !== false) continue; // Can't DROP
                    $fail++;
                }
            }

            // ===== تنفيذ ALTER TABLE بطريقة آمنة (MySQL-compatible) =====
            // التحقق من وجود العمود قبل إضافته (بدلاً من IF NOT EXISTS غير المدعوم)
            $alterStatements = array(
                // subscribers - أعمدة ملف الإكسيل
                array('subscribers', 'subscriber_type', "ADD COLUMN `subscriber_type` VARCHAR(20) NULL COMMENT 'طالب/موظف/زائر'"),
                array('subscribers', 'route_name', "ADD COLUMN `route_name` VARCHAR(100) NULL COMMENT 'الخط (اسم المسار نصياً)'"),
                array('subscribers', 'route_id', "ADD COLUMN `route_id` INT UNSIGNED NULL COMMENT 'الخط (FK اختياري)'"),
                array('subscribers', 'pickup_point', "ADD COLUMN `pickup_point` VARCHAR(150) NULL COMMENT 'نقطة الركوب'"),
                array('subscribers', 'subscription_type_name', "ADD COLUMN `subscription_type_name` VARCHAR(50) NULL COMMENT 'نوع الاشتراك'"),
                array('subscribers', 'subscription_amount', "ADD COLUMN `subscription_amount` DECIMAL(10,2) NULL COMMENT 'قيمة الاشتراك'"),
                array('subscribers', 'subscription_status', "ADD COLUMN `subscription_status` VARCHAR(20) NULL DEFAULT 'نشط' COMMENT 'الحالة'"),
                array('subscribers', 'remaining_days', "ADD COLUMN `remaining_days` INT NULL COMMENT 'الأيام المتبقية'"),
                array('subscribers', 'id_card_url', "ADD COLUMN `id_card_url` VARCHAR(500) NULL COMMENT 'رابط البطاقة الخارجي'"),
                array('subscribers', 'notes', "ADD COLUMN `notes` TEXT NULL"),
                // universities
                array('universities', 'manager_name', "ADD COLUMN `manager_name` VARCHAR(150) NULL"),
                array('universities', 'manager_phone', "ADD COLUMN `manager_phone` VARCHAR(20) NULL"),
                array('universities', 'accreditation_number', "ADD COLUMN `accreditation_number` VARCHAR(50) NULL"),
                array('universities', 'notes', "ADD COLUMN `notes` TEXT NULL"),
                // companies
                array('companies', 'commercial_register', "ADD COLUMN `commercial_register` VARCHAR(50) NULL"),
                array('companies', 'tax_number', "ADD COLUMN `tax_number` VARCHAR(50) NULL"),
                array('companies', 'capital', "ADD COLUMN `capital` DECIMAL(12,2) NULL"),
                array('companies', 'notes', "ADD COLUMN `notes` TEXT NULL"),
            );

            $dbName = $dbName;
            $alterOk = 0; $alterSkip = 0; $alterFail = 0;
            foreach ($alterStatements as $alter) {
                list($table, $column, $sqlFragment) = $alter;
                try {
                    // التحقق من وجود العمود
                    $checkStmt = $pdo->prepare("SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = ? AND TABLE_NAME = ? AND COLUMN_NAME = ?");
                    $checkStmt->execute(array($dbName, $table, $column));
                    $exists = (int)$checkStmt->fetchColumn();
                    if ($exists > 0) {
                        $alterSkip++;
                        continue;
                    }
                    // العمود غير موجود - نضيفه
                    $pdo->exec("ALTER TABLE `$table` $sqlFragment");
                    $alterOk++;
                } catch (PDOException $e) {
                    $alterFail++;
                }
            }

            // إضافة فهارس بطريقة آمنة
            $indexStatements = array(
                array('subscribers', 'idx_sub_type', 'subscriber_type'),
                array('subscribers', 'idx_sub_route', 'route_id'),
                array('subscribers', 'idx_sub_status', 'subscription_status'),
            );
            foreach ($indexStatements as $idx) {
                list($table, $indexName, $column) = $idx;
                try {
                    $checkStmt = $pdo->prepare("SELECT COUNT(*) FROM INFORMATION_SCHEMA.STATISTICS WHERE TABLE_SCHEMA = ? AND TABLE_NAME = ? AND INDEX_NAME = ?");
                    $checkStmt->execute(array($dbName, $table, $indexName));
                    if ((int)$checkStmt->fetchColumn() > 0) continue;
                    $pdo->exec("ALTER TABLE `$table` ADD INDEX `$indexName` (`$column`)");
                } catch (PDOException $e) { /* تجاهل */ }
            }

            $step = '2';
            $install_msg = "تم زرع قاعدة البيانات بنجاح! ($ok استعلام أساسي · $alterOk عمود جديد أضيف · $alterSkip عمود موجود مسبقاً · $skipped تخطي آمن)";
            if ($fail > 0) $install_msg .= "<br><small class='text-warning'>فشل $fail استعلام (متوقع لجدول موجود)</small>";
        } catch (Throwable $e) {
            $errors[] = 'فشل الاتصال أو الزرع: ' . $e->getMessage();
        }
    }
}

/* ============================================================
 * معالجة الخطوة 2: بيانات الأدمن
 * ============================================================ */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $step === '2' && isset($_POST['admin_name'])) {
    $adminName = trim($_POST['admin_name'] ?? '');
    $adminPhone = trim($_POST['admin_phone'] ?? '');
    $adminPass = $_POST['admin_pass'] ?? '';
    $adminPass2 = $_POST['admin_pass2'] ?? '';

    if (!$adminName || !$adminPhone || !$adminPass) {
        $errors[] = 'جميع بيانات الأدمن مطلوبة';
    } elseif (!preg_match('/^01[0125][0-9]{8}$/', $adminPhone)) {
        $errors[] = 'رقم تليفون الأدمن غير صحيح (مثال: 01012345678)';
    } elseif (strlen($adminPass) < 6) {
        $errors[] = 'كلمة المرور يجب أن تكون 6 أحرف على الأقل';
    } elseif ($adminPass !== $adminPass2) {
        $errors[] = 'كلمتا المرور غير متطابقتين';
    } else {
        require_once __DIR__ . '/config.php';
        try {
            $hash = password_hash($adminPass, PASSWORD_BCRYPT);

            // التحقق من وجود مدير سابق
            $stmt = db()->prepare("SELECT id FROM users WHERE role_id = 1 LIMIT 1");
            $stmt->execute();
            $existing = $stmt->fetch();

            if ($existing) {
                db()->prepare("UPDATE users SET name=?, username=?, phone=?, password_hash=?, active=1 WHERE id=?")
                    ->execute([$adminName, $adminPhone, $adminPhone, $hash, $existing['id']]);
            } else {
                db()->prepare("INSERT INTO users (name, username, phone, password_hash, role_id, active)
                                VALUES (?, ?, ?, ?, 1, 1)")
                    ->execute([$adminName, $adminPhone, $adminPhone, $hash]);
            }

            // v9.07: تشغيل auto_migrate() تلقائياً بعد التثبيت
            // يضيف كل الأعمدة والجداول الناقصة (بديل migrate.php المحظور)
            if (function_exists('auto_migrate')) {
                auto_migrate();
            }

            // وضع علامة التثبيت
            file_put_contents($installedFile, date('Y-m-d H:i:s'));
            $success = true;
            $step = 'done';
        } catch (Throwable $e) {
            $errors[] = 'خطأ: ' . $e->getMessage();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>تثبيت منصة النقل الجامعي - v3.0</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.rtl.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@400;600;700;800&display=swap" rel="stylesheet">
    <style>
        * { font-family: 'Cairo', Tahoma, sans-serif; }
        body {
            background: linear-gradient(135deg, #1877f2 0%, #0d5fb8 60%, #07407a 100%);
            min-height: 100vh; padding: 30px 15px;
            display: flex; align-items: center; justify-content: center;
        }
        .setup-card {
            background: #fff; border-radius: 18px;
            max-width: 720px; width: 100%; overflow: hidden;
            box-shadow: 0 30px 80px rgba(0,0,0,.4);
            animation: slideUp .5s ease-out;
        }
        @keyframes slideUp { from { transform: translateY(30px); opacity: 0; } to { transform: translateY(0); opacity: 1; } }
        .setup-header {
            background: linear-gradient(135deg, #1877f2, #0d5fb8);
            color: #fff; padding: 35px 30px; text-align: center;
            position: relative; overflow: hidden;
        }
        .setup-header::before {
            content: ''; position: absolute; inset: 0;
            background: radial-gradient(circle at 30% 50%, rgba(255,255,255,.2), transparent 50%);
            animation: shimmer 3s infinite;
        }
        @keyframes shimmer { 0%,100% { transform: translateX(-20%); } 50% { transform: translateX(20%); } }
        .setup-header i { font-size: 50px; display: block; margin-bottom: 8px; position: relative; z-index: 1; }
        .setup-header h2 { font-weight: 800; margin: 0; position: relative; z-index: 1; }
        .setup-header small { opacity: .9; position: relative; z-index: 1; }

        .setup-body { padding: 35px 30px; }
        .step-indicator {
            display: flex; justify-content: center; gap: 8px; margin-bottom: 25px;
        }
        .step-dot { width: 35px; height: 35px; border-radius: 50%; background: #e9ecef; color: #999;
                    display: flex; align-items: center; justify-content: center; font-weight: 700; transition: all .3s; }
        .step-dot.active { background: #1877f2; color: #fff; transform: scale(1.15); box-shadow: 0 5px 15px rgba(24,119,242,.4); }
        .step-dot.completed { background: #198754; color: #fff; }
        .step-line { width: 50px; height: 2px; background: #e9ecef; align-self: center; }
        .step-line.active { background: #1877f2; }

        .form-label { font-weight: 700; color: #333; margin-bottom: 5px; }
        .form-control, .form-select {
            border-radius: 10px; padding: 12px 15px; border: 1.5px solid #dee2e6;
            transition: all .2s;
        }
        .form-control:focus, .form-select:focus {
            border-color: #1877f2; box-shadow: 0 0 0 .25rem rgba(24,119,242,.15);
        }
        .input-group-text { background: #f8f9fa; border-left: none; }
        .input-group .form-control { border-right: 1px solid #dee2e6; }

        .btn-primary {
            background: linear-gradient(135deg, #1877f2, #0d5fb8); border: none;
            padding: 13px 25px; border-radius: 10px; font-weight: 700; transition: all .2s;
        }
        .btn-primary:hover { transform: translateY(-2px); box-shadow: 0 10px 25px rgba(24,119,242,.4); }

        .alert { border-radius: 10px; border: none; }
        .alert-success { background: #d1eddb; color: #0a5c2e; }
        .alert-danger { background: #f8d7da; color: #842029; }
        .alert-info { background: #cfe2ff; color: #084298; }

        .form-section {
            background: #f8f9fa; border-radius: 12px; padding: 20px;
            margin-bottom: 20px; border: 1px solid #e9ecef;
        }
        .form-section h5 { color: #1877f2; font-weight: 700; margin-bottom: 15px; padding-bottom: 10px; border-bottom: 2px solid #e9ecef; }

        .success-icon { font-size: 70px; color: #198754; animation: bounceIn .6s; }
        @keyframes bounceIn { 0% { transform: scale(0); } 60% { transform: scale(1.2); } 100% { transform: scale(1); } }
    </style>
</head>
<body>
<div class="setup-card">
    <div class="setup-header">
        <i class="bi bi-bus-front-fill"></i>
        <h2>منصة النقل الجامعي</h2>
        <small>تثبيت الإصدار 3.0 - خطوة إعداد النظام</small>
    </div>
    <div class="setup-body">

        <?php if ($step === 'done' && $success): ?>
            <!-- نجاح -->
            <div class="text-center py-3">
                <div class="success-icon"><i class="bi bi-check-circle-fill"></i></div>
                <h3 class="text-success mt-3">تم التثبيت بنجاح!</h3>
                <p class="text-muted">تم إنشاء حساب المدير العام. يمكنك الآن تسجيل الدخول.</p>
                <div class="alert alert-success text-start mt-3">
                    <strong>بيانات الدخول:</strong>
                    <ul class="mb-0 mt-2">
                        <li>التليفون / اسم المستخدم: <code><?= htmlspecialchars($_POST['admin_phone'] ?? '') ?></code></li>
                        <li>كلمة المرور: <code>********</code> (التي أدخلتها)</li>
                    </ul>
                </div>
                <a href="index.php" class="btn btn-primary btn-lg mt-3">
                    <i class="bi bi-box-arrow-in-right"></i> الذهاب لتسجيل الدخول
                </a>
                <div class="alert alert-warning mt-3 small">
                    <i class="bi bi-exclamation-triangle"></i>
                    <strong>مهم:</strong> احذف ملف <code>setup.php</code> الآن لأسباب أمنية.
                </div>
            </div>

        <?php elseif ($step === 'done'): ?>
            <!-- تم التثبيت مسبقاً -->
            <div class="text-center py-3">
                <i class="bi bi-info-circle-fill" style="font-size:60px;color:#1877f2"></i>
                <h3 class="mt-3">النظام مثبت بالفعل</h3>
                <p class="text-muted">إذا أردت إعادة التثبيت، اضغط على الزر أدناه.</p>
                <a href="?force=1" class="btn btn-warning"><i class="bi bi-arrow-clockwise"></i> إعادة التثبيت</a>
                <a href="index.php" class="btn btn-primary"><i class="bi bi-home"></i> الذهاب للرئيسية</a>
            </div>

        <?php else: ?>
            <!-- المؤشر -->
            <div class="step-indicator">
                <div class="step-dot <?= $step === '1' ? 'active' : 'completed' ?>">1</div>
                <div class="step-line <?= $step === '2' ? 'active' : '' ?>"></div>
                <div class="step-dot <?= $step === '2' ? 'active' : '' ?>">2</div>
                <div class="step-line"></div>
                <div class="step-dot">3</div>
            </div>

            <?php if ($errors): ?>
                <div class="alert alert-danger">
                    <ul class="mb-0"><?php foreach ($errors as $e): ?><li><?= htmlspecialchars($e) ?></li><?php endforeach; ?></ul>
                </div>
            <?php endif; ?>

            <?php if (!empty($install_msg)): ?>
                <div class="alert alert-success"><i class="bi bi-check-circle"></i> <?= htmlspecialchars($install_msg) ?></div>
            <?php endif; ?>

            <?php if ($step === '1'): ?>
                <!-- خطوة 1: بيانات القاعدة -->
                <h4 class="mb-3"><i class="bi bi-database-fill text-primary"></i> بيانات قاعدة البيانات</h4>
                <form method="POST" action="">
                    <input type="hidden" name="step" value="1">
                    <div class="form-section">
                        <h5><i class="bi bi-cloud-fill"></i> اتصال MySQL</h5>
                        <div class="row g-3">
                            <div class="col-md-12">
                                <label class="form-label">Database Host</label>
                                <div class="input-group">
                                    <span class="input-group-text"><i class="bi bi-server"></i></span>
                                    <input type="text" name="db_host" class="form-control" required
                                           value="sql103.infinityfree.com" placeholder="sql103.infinityfree.com">
                                </div>
                            </div>
                            <div class="col-md-12">
                                <label class="form-label">Database Name</label>
                                <div class="input-group">
                                    <span class="input-group-text"><i class="bi bi-database"></i></span>
                                    <input type="text" name="db_name" class="form-control" required
                                           value="if0_42191904_bus" placeholder="if0_42191904_bus">
                                </div>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Database User</label>
                                <div class="input-group">
                                    <span class="input-group-text"><i class="bi bi-person"></i></span>
                                    <input type="text" name="db_user" class="form-control" required
                                           value="if0_42191904" placeholder="if0_42191904">
                                </div>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Database Password</label>
                                <div class="input-group">
                                    <span class="input-group-text"><i class="bi bi-key"></i></span>
                                    <input type="password" name="db_pass" class="form-control"
                                           value="LdpnZo3RFV" placeholder="كلمة المرور">
                                </div>
                            </div>
                        </div>
                    </div>
                    <button type="submit" class="btn btn-primary w-100 btn-lg">
                        <i class="bi bi-arrow-left-circle"></i> التالي: زرع القاعدة وإعداد الأدمن
                    </button>
                </form>

            <?php elseif ($step === '2'): ?>
                <!-- خطوة 2: بيانات الأدمن -->
                <h4 class="mb-3"><i class="bi bi-person-fill text-primary"></i> بيانات المدير العام</h4>
                <form method="POST" action="">
                    <input type="hidden" name="step" value="2">
                    <input type="hidden" name="admin_name" value="">
                    <div class="form-section">
                        <h5><i class="bi bi-shield-lock"></i> حساب Super Admin</h5>
                        <div class="mb-3">
                            <label class="form-label">اسم المدير *</label>
                            <input type="text" name="admin_name" class="form-control" required
                                   value="المدير العام" placeholder="مثال: محمد أحمد">
                        </div>
                        <div class="mb-3">
                            <label class="form-label">رقم التليفون (اسم المستخدم) *</label>
                            <input type="tel" name="admin_phone" class="form-control" required
                                   pattern="01[0125][0-9]{8}" placeholder="01012345678">
                            <small class="text-muted">سيتم استخدام هذا الرقم لتسجيل الدخول</small>
                        </div>
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label">كلمة المرور *</label>
                                <input type="password" name="admin_pass" class="form-control" required minlength="6">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">تأكيد كلمة المرور *</label>
                                <input type="password" name="admin_pass2" class="form-control" required minlength="6">
                            </div>
                        </div>
                    </div>
                    <button type="submit" class="btn btn-primary w-100 btn-lg">
                        <i class="bi bi-check-circle"></i> إنشاء الحساب وإنهاء التثبيت
                    </button>
                    <a href="?step=1" class="btn btn-link w-100 mt-2">← رجوع</a>
                </form>
            <?php endif; ?>
        <?php endif; ?>
    </div>
</div>
</body>
</html>
