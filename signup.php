<?php
/**
 * signup.php - v9.14
 * تسجيل بسيط: رقم هاتف + كلمة مرور فقط
 * بعد التسجيل: ينشئ subscriber_users بـ status='pending'
 * المستخدم يدخل ويتم تحويله لصفحة طلب التفعيل
 */
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/includes/functions.php';

// لو مسجل دخول بالفعل
if (!empty($_SESSION['user_id']) || !empty($_SESSION['subscriber_id']) || !empty($_SESSION['subscriber_user_id'])) {
    // v9.49: لو زائر → لوحة الزائر
    if (!empty($_SESSION['subscriber_user_id']) && ($_SESSION['_user_type'] ?? '') === 'visitor') {
        header('Location: visitor/dashboard.php');
        exit;
    }
    header('Location: dashboard.php');
    exit;
}

$errors = array();
$phone = '';
$success = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $phone = trim($_POST['phone'] ?? '');
    $password = $_POST['password'] ?? '';
    $password2 = $_POST['password2'] ?? '';
    $userType = $_POST['user_type'] ?? 'subscriber'; // v9.45: subscriber or visitor

    if (!valid_phone($phone)) {
        $errors[] = t('login.errors.invalid_phone');
    }
    if (strlen($password) < 6) {
        $errors[] = t('signup.err_password_6');
    }
    if ($password !== $password2) {
        $errors[] = t('signup.err_passwords_mismatch');
    }

    // التحقق من عدم تكرار الهاتف
    if (valid_phone($phone)) {
        $existing = safe_fetch("SELECT 1 FROM subscriber_users WHERE phone = ? LIMIT 1", array($phone));
        if ($existing) $errors[] = t('signup.err_phone_exists');
    }

    if (!$errors) {
        try {
            $hash = password_hash($password, PASSWORD_BCRYPT);
            $tempNatId = $phone;
            $existingNat = safe_fetch("SELECT 1 FROM subscriber_users WHERE national_id = ? LIMIT 1", array($tempNatId));
            if ($existingNat) {
                $tempNatId = 'TMP' . time() . rand(100, 999);
            }

            // v9.45: نحدد user_type (subscriber or visitor)
            $userType = in_array($userType, ['subscriber', 'visitor'], true) ? $userType : 'subscriber';

            $ok = safe_execute(
                "INSERT INTO subscriber_users (national_id, full_name, phone, username, password_hash, status, user_type, created_at)
                 VALUES (?, ?, ?, ?, ?, 'pending', ?, NOW())",
                array($tempNatId, $phone, $phone, $phone, $hash, $userType)
            );
            // fallback لو user_type column مش موجود
            if (!$ok) {
                $ok = safe_execute(
                    "INSERT INTO subscriber_users (national_id, full_name, phone, username, password_hash, status, created_at)
                     VALUES (?, ?, ?, ?, ?, 'pending', NOW())",
                    array($tempNatId, $phone, $phone, $phone, $hash)
                );
            }
            if (!$ok) {
                $dbErr = get_last_sql_error();
                throw new Exception(t('signup.err_save_failed') . ($dbErr ? ': ' . $dbErr : ''));
            }

            $suId = (int)db()->lastInsertId();
            audit_log('signup_new', 'subscribers', "تسجيل جديد ($userType): $phone (ID: $suId)", 'subscriber_user', $suId);

            // v9.45: لو زائر → نوجهه لصفحة تفعيل الزائر
            // نسجل activity للزائر
            if ($userType === 'visitor') {
                try {
                    safe_execute(
                        "INSERT INTO visitor_activities (visitor_user_id, activity_type, description) VALUES (?, 'signup', 'تسجيل زائر جديد')",
                        array($suId)
                    );
                } catch (Throwable $e) {}
            }

            session_regenerate_id(true);
            $_SESSION['subscriber_user_id'] = $suId;
            $_SESSION['_pending_activation'] = true;
            $_SESSION['_user_type'] = $userType;

            // v9.45: توجيه حسب النوع
            if ($userType === 'visitor') {
                header('Location: visitor/activate.php');
            } else {
                header('Location: subscriber/activate.php');
            }
            exit;
        } catch (Throwable $e) {
            $errors[] = $e->getMessage();
        }
    }
}

$langCode = current_lang();
$isRtl = is_rtl();
$bootstrapCss = $isRtl
    ? 'https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.rtl.min.css'
    : 'https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css';
$fontFamily = $isRtl ? "'Cairo', Tahoma, sans-serif" : "'Inter', Tahoma, sans-serif";
?>
<!DOCTYPE html>
<html lang="<?= htmlspecialchars($langCode) ?>" dir="<?= $isRtl ? 'rtl' : 'ltr' ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= t('signup.title') ?> - <?= APP_NAME ?></title>
    <meta name="theme-color" content="#1877f2">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="mobile-web-app-capable" content="yes">
    <link rel="manifest" href="<?= BASE_URL ?>manifest.json">
    <link rel="apple-touch-icon" href="<?= BASE_URL ?>assets/icon-192.png">
    <link rel="icon" type="image/png" href="<?= BASE_URL ?>assets/icon-192.png">
    <link href="<?= $bootstrapCss ?>" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@400;600;700&family=Inter:wght@400;600;700&display=swap" rel="stylesheet">
    <style>
        * { font-family: <?= $fontFamily ?>; }
        body { background: linear-gradient(135deg, #1877f2 0%, #0d5fb8 100%); min-height: 100vh; padding: 20px; display:flex; align-items:center; justify-content:center; }
        .signup-card { max-width: 420px; margin: 0 auto; background: #fff; border-radius: 14px; box-shadow: 0 20px 60px rgba(0,0,0,.3); overflow: hidden; position: relative; }
        .lang-switcher { position: absolute; top: 14px; <?= $isRtl ? 'left' : 'right' ?>: 14px; z-index: 5; }
        .lang-switcher .lang-btn { background: rgba(255,255,255,.25); border: 2px solid rgba(255,255,255,.6); color: #fff; border-radius: 8px; padding: 4px 10px; font-weight: 700; font-size: 12px; cursor: pointer; display: flex; align-items: center; gap: 4px; }
        .lang-switcher .lang-btn:hover { background: rgba(255,255,255,.45); }
        .lang-switcher .lang-dropdown { position: absolute; top: calc(100% + 4px); <?= $isRtl ? 'left' : 'right' ?>: 0; background: #fff; border-radius: 8px; box-shadow: 0 6px 20px rgba(0,0,0,.2); min-width: 130px; overflow: hidden; display: none; }
        .lang-switcher:hover .lang-dropdown { display: block; }
        .lang-switcher .lang-dropdown a { display: flex; align-items: center; gap: 8px; padding: 8px 12px; text-decoration: none; color: #333; font-size: 13px; font-weight: 600; border-bottom: 1px solid #f0f2f5; }
        .lang-switcher .lang-dropdown a:last-child { border-bottom: none; }
        .lang-switcher .lang-dropdown a:hover { background: #e7f3ff; color: var(--primary); }
        .lang-switcher .lang-dropdown a.active { background: #1877f2; color: #fff; }
        .signup-header { background: linear-gradient(135deg, #1877f2, #0d5fb8); color: #fff; padding: 30px 20px; text-align: center; }
        .signup-header i { font-size: 38px; }
        .signup-header h3 { margin: 10px 0 5px; font-weight: 700; }
        .signup-header small { opacity: .9; }
        .signup-body { padding: 30px; }
        .form-label { font-weight: 600; color: #333; }
        .form-control { border-radius: 8px; padding: 12px; border: 2px solid #e0e0e0; transition: border-color .2s; }
        .form-control:focus { border-color: #1877f2; box-shadow: 0 0 0 .2rem rgba(24,119,242,.15); }
        .btn-submit { background: #1877f2; color: #fff; padding: 13px; border: none; border-radius: 10px; font-weight: 700; font-size: 16px; width: 100%; transition: background .2s; }
        .btn-submit:hover { background: #0d5fb8; color: #fff; }
        .required { color: #dc3545; }
    </style>
</head>
<body>
<div class="signup-card">
    <div class="lang-switcher">
        <button class="lang-btn" type="button" aria-label="<?= t('nav.language') ?>">
            <span><?= app_languages()[$langCode]['flag'] ?></span>
            <span><?= app_languages()[$langCode]['short'] ?></span>
        </button>
        <div class="lang-dropdown">
            <?php foreach (app_languages() as $code => $info): ?>
                <a href="<?= 'ajax/set_lang.php?lang=' . $code . '&redirect=' . urlencode($_SERVER['REQUEST_URI'] ?? '') ?>" class="<?= $code === $langCode ? 'active' : '' ?>">
                    <span><?= $info['flag'] ?></span>
                    <span><?= htmlspecialchars($info['name']) ?></span>
                </a>
            <?php endforeach; ?>
        </div>
    </div>
    <div class="signup-header">
        <i class="bi bi-person-plus-fill"></i>
        <h3><?= t('signup.title') ?></h3>
        <small><?= t('signup.simple_subtitle') ?></small>
    </div>
    <div class="signup-body">
        <?php if ($errors): ?>
            <div class="alert alert-danger">
                <ul class="mb-0"><?php foreach ($errors as $e): ?><li><?= sanitize($e) ?></li><?php endforeach; ?></ul>
            </div>
        <?php endif; ?>

        <form method="POST" action="">
            <!-- v9.45: اختيار نوع المستخدم -->
            <div class="mb-3">
                <label class="form-label fw-bold">نوع التسجيل</label>
                <div class="d-flex gap-2">
                    <div class="form-check flex-fill">
                        <input class="form-check-input" type="radio" name="user_type" id="ut_subscriber" value="subscriber" checked onchange="toggleUserType()">
                        <label class="form-check-label" for="ut_subscriber">
                            <i class="bi bi-person-badge"></i> مشترك (طالب/موظف)
                        </label>
                    </div>
                    <div class="form-check flex-fill">
                        <input class="form-check-input" type="radio" name="user_type" id="ut_visitor" value="visitor" onchange="toggleUserType()">
                        <label class="form-check-label" for="ut_visitor">
                            <i class="bi bi-person-plus"></i> زائر
                        </label>
                    </div>
                </div>
                <div id="visitorNote" class="alert alert-info mt-2 small" style="display:none">
                    <i class="bi bi-info-circle"></i> الزائر يسجل بنفسه → يصور بطاقته → يكتب بياناته → بعد الموافقة يختار موعد الزيارة
                </div>
            </div>

            <div class="mb-3">
                <label class="form-label"><?= t('login.phone') ?> <span class="required">*</span></label>
                <div class="input-group">
                    <span class="input-group-text"><i class="bi bi-phone"></i></span>
                    <input type="tel" name="phone" class="form-control" required pattern="01[0125][0-9]{8}" placeholder="01012345678" value="<?= sanitize($phone) ?>">
                </div>
                <small class="text-muted"><?= t('signup.simple_phone_note') ?></small>
            </div>
            <div class="mb-3">
                <label class="form-label"><?= t('signup.password') ?> <span class="required">*</span></label>
                <div class="input-group">
                    <span class="input-group-text"><i class="bi bi-lock"></i></span>
                    <input type="password" name="password" class="form-control" required minlength="6" id="pw1">
                    <button class="btn btn-outline-secondary" type="button" id="togglePw1"><i class="bi bi-eye"></i></button>
                </div>
            </div>
            <div class="mb-3">
                <label class="form-label"><?= t('signup.password2') ?> <span class="required">*</span></label>
                <div class="input-group">
                    <span class="input-group-text"><i class="bi bi-lock-fill"></i></span>
                    <input type="password" name="password2" class="form-control" required minlength="6" id="pw2">
                    <button class="btn btn-outline-secondary" type="button" id="togglePw2"><i class="bi bi-eye"></i></button>
                </div>
            </div>
            <button type="submit" class="btn-submit"><i class="bi bi-box-arrow-in-right"></i> <?= t('signup.simple_btn') ?></button>
        </form>
        <hr>
        <div class="text-center">
            <a href="login.php" class="text-decoration-none small"><i class="bi bi-box-arrow-in-right"></i> <?= t('login.btn_login') ?></a>
            <span class="mx-2 text-muted">·</span>
            <a href="index.php" class="text-decoration-none small"><i class="bi bi-home"></i> <?= t('login.home') ?></a>
        </div>
    </div>
</div>
<script>
function togglePw(id) {
    var inp = document.getElementById(id);
    inp.type = inp.type === 'password' ? 'text' : 'password';
}
document.getElementById('togglePw1').addEventListener('click', function() {
    togglePw('pw1');
    this.querySelector('i').classList.toggle('bi-eye');
    this.querySelector('i').classList.toggle('bi-eye-slash');
});
document.getElementById('togglePw2').addEventListener('click', function() {
    togglePw('pw2');
    this.querySelector('i').classList.toggle('bi-eye');
    this.querySelector('i').classList.toggle('bi-eye-slash');
});

// v9.45: تبديل نوع المستخدم
function toggleUserType() {
    var isVisitor = document.getElementById('ut_visitor').checked;
    document.getElementById('visitorNote').style.display = isVisitor ? 'block' : 'none';
}
</script>
</body>
</html>
