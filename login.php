<?php
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/includes/functions.php';

if (!empty($_SESSION['user_id']) || !empty($_SESSION['subscriber_id']) || !empty($_SESSION['subscriber_user_id'])) {
    // v9.49: لو مشترك مقفول على رحلة → التذكرة
    if (!empty($_SESSION['subscriber_id'])) {
        $lock = get_subscriber_active_lock((int)$_SESSION['subscriber_id']);
        if ($lock) {
            $_SESSION['_trip_locked'] = true;
            header('Location: subscriber/dashboard.php?locked=1');
            exit;
        }
    }
    // v9.49: لو زائر → لوحة الزائر
    if (!empty($_SESSION['subscriber_user_id']) && ($_SESSION['_user_type'] ?? '') === 'visitor') {
        header('Location: visitor/dashboard.php');
        exit;
    }
    header('Location: dashboard.php');
    exit;
}

$type    = $_GET['type'] ?? 'employee';
$phone   = trim($_POST['phone'] ?? '');
$pass    = $_POST['password'] ?? '';
$errors  = array();

$titles = array(
    'employee'   => array(t('login.employee_title'), 'bi-person-badge', '#1877f2'),
    'subscriber' => array(t('login.subscriber_title'), 'bi-qr-code-scan', '#198754'),
);
$title = $titles[$type] ?? $titles['employee'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $type = $_POST['type'] ?? 'employee';
    $title = $titles[$type] ?? $titles['employee'];

    if ($phone === '' || $pass === '') {
        $errors[] = t('login.errors.empty');
    } elseif (!valid_phone($phone)) {
        $errors[] = t('login.errors.invalid_phone');
    } else {
        try {
            // الدخول كمستخدم (موظف/مدير/سائق/مشرف)
            if ($type !== 'subscriber') {
                $user = safe_fetch("SELECT u.*, r.name AS role_name, r.display_name AS role_display
                    FROM users u JOIN roles r ON r.id = u.role_id
                    WHERE (u.username = ? OR u.phone = ?) AND u.active = 1 LIMIT 1", array($phone, $phone));

                if ($user && password_verify($pass, $user['password_hash'])) {
                    $roleAllowed = true; $roleId = (int)$user['role_id'];
                    if ($roleId === ROLE_SUBSCRIBER) $roleAllowed = false;

                    if ($roleAllowed) {
                        // v9.34: التحقق من قيد الجهاز الواحد
                        $deviceCheck = check_device_login_restriction('users', $user);
                        if (!$deviceCheck['allowed']) {
                            $errors[] = $deviceCheck['reason'];
                            if (!empty($deviceCheck['last_device'])) {
                                $errors[] = 'الجهاز السابق: ' . $deviceCheck['last_device'];
                            }
                            login_log($user['username'], 'failed', 'device_restricted', $user['id'], null);
                        } else {
                            session_regenerate_id(true);
                            $_SESSION['user_id'] = $user['id'];
                            $_SESSION['role_id'] = $user['role_id'];
                            $_SESSION['name'] = $user['name'];
                            create_session($user['id'], null);
                            safe_execute("UPDATE users SET last_login = NOW() WHERE id = ?", array($user['id']));
                            // v9.34: تحديث بصمة الجهاز
                            update_device_login_info('users', $user['id']);
                            audit_log('login', 'auth', "Login: {$user['name']}", 'user', $user['id']);
                            login_log($user['username'], 'success', null, $user['id'], null);
                            header('Location: dashboard.php');
                            exit;
                        }
                    }
                }
            }

            // الدخول كمشترك - من subscriber_users
            // v9.16: نسمح بكل الحالات ونتحقق في PHP (pending/approved/rejected/linked)
            if ($type === 'subscriber' || (empty($errors) && $type === 'employee')) {
                $subUser = safe_fetch("SELECT su.*, s.full_name AS sub_name, s.id AS subscriber_id
                    FROM subscriber_users su LEFT JOIN subscribers s ON s.id = su.subscriber_id
                    WHERE (su.username = ? OR su.phone = ?) LIMIT 1", array($phone, $phone));

                if ($subUser && password_verify($pass, $subUser['password_hash'])) {
                    session_regenerate_id(true);
                    $_SESSION['subscriber_user_id'] = $subUser['id'];

                    // v9.45: تحديد user_type (subscriber or visitor)
                    $userType = $subUser['user_type'] ?? 'subscriber';
                    $_SESSION['_user_type'] = $userType;

                    // التحقق من الحالة في PHP (4 حالات)
                    if ($subUser['status'] === 'pending') {
                        // سجل للتو ولم يكمل نموذج التفعيل
                        $_SESSION['_pending_activation'] = true;
                        // v9.45: توجيه الزائر لصفحة تفعيل الزائر
                        if ($userType === 'visitor') {
                            header('Location: visitor/activate.php');
                        } else {
                            header('Location: subscriber/activate.php');
                        }
                        exit;
                    }
                    if ($subUser['status'] === 'approved') {
                        // v9.51: لو زائر → لوحة الزائر (فيها زر تقديم على زيارة)
                        if ($userType === 'visitor') {
                            update_device_login_info('subscriber_users', $subUser['id']);
                            audit_log('visitor_login', 'auth', "Login: " . ($subUser['full_name'] ?? ''), 'subscriber_user', $subUser['id']);
                            login_log($subUser['username'], 'success', null, null, null);
                            header('Location: visitor/dashboard.php');
                            exit;
                        }
                        // الأدمن وافق، لكن لم يرفع 3 صور بعد
                        $_SESSION['_needs_photos'] = true;
                        header('Location: subscriber/photos.php');
                        exit;
                    }
                    if ($subUser['status'] === 'rejected') {
                        // v9.45: لو زائر → صفحة تفعيل الزائر (بتعرض رسالة الرفض)
                        if ($userType === 'visitor') {
                            header('Location: visitor/activate.php');
                            exit;
                        }
                        // الأدمن رفض الطلب — عرض رسالة وعدم تسجيل الدخول
                        $errors[] = t('login.errors.rejected_contact_uni');
                    }
                    if ($subUser['status'] === 'linked') {
                        // v9.51: لو زائر → لوحة الزائر (نفس approved)
                        if ($userType === 'visitor') {
                            update_device_login_info('subscriber_users', $subUser['id']);
                            audit_log('visitor_login', 'auth', "Login: " . ($subUser['full_name'] ?? ''), 'subscriber_user', $subUser['id']);
                            login_log($subUser['username'], 'success', null, null, null);
                            header('Location: visitor/dashboard.php');
                            exit;
                        }
                        // v9.34: التحقق من قيد الجهاز الواحد
                        $deviceCheck = check_device_login_restriction('subscriber_users', $subUser);
                        if (!$deviceCheck['allowed']) {
                            $errors[] = $deviceCheck['reason'];
                            if (!empty($deviceCheck['last_device'])) {
                                $errors[] = 'الجهاز السابق: ' . $deviceCheck['last_device'];
                            }
                            login_log($subUser['username'], 'failed', 'device_restricted', null, $subUser['subscriber_id'] ?? null);
                        } else {
                            // مفعّل بالكامل — للوحة التحكم
                            $subId = $subUser['subscriber_id'] ?: $subUser['id'];
                            $_SESSION['subscriber_id'] = $subId;
                            create_session(null, $subId);
                            update_device_login_info('subscriber_users', $subUser['id']);
                            audit_log('subscriber_login', 'auth', "Login: " . ($subUser['sub_name'] ?? $subUser['full_name']), 'subscriber', $subId);
                            login_log($subUser['username'], 'success', null, null, $subId);

                            // v9.32: لو المشترك مقفول على رحلة نشطة، نوجهه للتذكرة
                            $lock = get_subscriber_active_lock($subId);
                            if ($lock) {
                                $_SESSION['_trip_locked'] = true;
                                $_SESSION['_trip_locked_log_id'] = (int)$lock['log_id'];
                                $_SESSION['_trip_locked_trip_id'] = (int)$lock['trip_id'];
                                header('Location: subscriber/dashboard.php?locked=1');
                            } else {
                                header('Location: subscriber/dashboard.php');
                            }
                            exit;
                        }
                    }
                }
            }

            if (!$errors) {
                $errors[] = t('login.errors.invalid');
                login_log($phone, 'failed', t('login.errors.failed'), null, null);
            }
        } catch (Throwable $e) {
            $errors[] = t('msg.error_occurred') . ': ' . $e->getMessage();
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
    <title><?= $title[0] ?> - <?= APP_NAME ?></title>
    <meta name="theme-color" content="#1877f2">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="default">
    <meta name="mobile-web-app-capable" content="yes">
    <link rel="manifest" href="<?= BASE_URL ?>manifest.json">
    <link rel="apple-touch-icon" href="<?= BASE_URL ?>assets/icon-192.png">
    <link rel="icon" type="image/png" href="<?= BASE_URL ?>assets/icon-192.png">
    <link href="<?= $bootstrapCss ?>" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@400;600;700&family=Inter:wght@400;600;700&display=swap" rel="stylesheet">
    <style>
        * { font-family: <?= $fontFamily ?>; }
        body { background: linear-gradient(135deg, <?= $title[2] ?> 0%, <?= $title[2] ?>cc 100%); min-height: 100vh; padding: 30px 15px; display: flex; align-items: center; justify-content: center; }
        .login-card { background: #fff; border-radius: 14px; max-width: 420px; width: 100%; box-shadow: 0 20px 60px rgba(0,0,0,.3); overflow: hidden; position: relative; }
        .lang-switcher { position: absolute; top: 14px; <?= $isRtl ? 'left' : 'right' ?>: 14px; z-index: 5; }
        .lang-switcher .lang-btn {
            background: rgba(255,255,255,.25); border: 2px solid rgba(255,255,255,.6); color: #fff;
            border-radius: 8px; padding: 4px 10px; font-weight: 700; font-size: 12px; cursor: pointer;
            display: flex; align-items: center; gap: 4px;
        }
        .lang-switcher .lang-btn:hover { background: rgba(255,255,255,.45); }
        .lang-switcher .lang-dropdown {
            position: absolute; top: calc(100% + 4px); <?= $isRtl ? 'left' : 'right' ?>: 0;
            background: #fff; border-radius: 8px; box-shadow: 0 6px 20px rgba(0,0,0,.2);
            min-width: 130px; overflow: hidden; display: none;
        }
        .lang-switcher:hover .lang-dropdown { display: block; }
        .lang-switcher .lang-dropdown a {
            display: flex; align-items: center; gap: 8px; padding: 8px 12px;
            text-decoration: none; color: #333; font-size: 13px; font-weight: 600;
            border-bottom: 1px solid #f0f2f5;
        }
        .lang-switcher .lang-dropdown a:last-child { border-bottom: none; }
        .lang-switcher .lang-dropdown a:hover { background: #e7f3ff; color: var(--primary); }
        .lang-switcher .lang-dropdown a.active { background: <?= $title[2] ?>; color: #fff; }
        .login-header { background: <?= $title[2] ?>; color: #fff; padding: 30px 20px; text-align: center; }
        .login-header i { font-size: 48px; }
        .login-header h3 { margin: 12px 0 0; font-weight: 700; }
        .login-body { padding: 30px; }
        .form-label { font-weight: 600; color: #333; }
        .form-control { border-radius: 8px; padding: 12px; }
        .form-control:focus { border-color: <?= $title[2] ?>; box-shadow: 0 0 0 .2rem <?= $title[2] ?>33; }
        .btn-login { background: <?= $title[2] ?>; color: #fff; padding: 13px; border: none; border-radius: 10px; font-weight: 700; font-size: 16px; width: 100%; }
        .btn-login:hover { filter: brightness(.9); color: #fff; }
        .role-tabs { display: flex; gap: 5px; margin-bottom: 20px; flex-wrap: wrap; }
        .role-tab { flex: 1; min-width: 70px; padding: 8px; text-align: center; border-radius: 8px; font-size: 12px; font-weight: 600; text-decoration: none; background: #f0f2f5; color: #555; transition: all .2s; }
        .role-tab.active { background: <?= $title[2] ?>; color: #fff; }
    </style>
</head>
<body>
<div class="login-card">
    <!-- Language switcher -->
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
    <div class="login-header"><i class="bi <?= $title[1] ?>"></i><h3><?= $title[0] ?></h3></div>
    <div class="login-body">
        <?php if (isset($_GET['expired'])): ?><div class="alert alert-warning py-2"><i class="bi bi-clock-history"></i> <?= t('login.session_expired') ?></div><?php endif; ?>
        <?php if ($errors): ?><div class="alert alert-danger py-2"><ul class="mb-0"><?php foreach ($errors as $e): ?><li><?= sanitize($e) ?></li><?php endforeach; ?></ul></div><?php endif; ?>
        <div class="role-tabs">
            <a href="?type=employee" class="role-tab <?= $type === 'employee' ? 'active' : '' ?>"><?= t('login.employee_tab') ?></a>
            <a href="?type=subscriber" class="role-tab <?= $type === 'subscriber' ? 'active' : '' ?>"><?= t('login.subscriber_tab') ?></a>
        </div>
        <form method="POST" action="">
            <input type="hidden" name="type" value="<?= sanitize($type) ?>">
            <div class="mb-3"><label class="form-label"><?= t('login.phone') ?></label>
                <div class="input-group"><span class="input-group-text"><i class="bi bi-phone"></i></span>
                <input type="tel" name="phone" class="form-control" required pattern="01[0125][0-9]{8}" placeholder="<?= t('login.placeholder.phone') ?>" value="<?= sanitize($phone) ?>"></div></div>
            <div class="mb-3"><label class="form-label"><?= t('login.password') ?></label>
                <div class="input-group"><span class="input-group-text"><i class="bi bi-lock"></i></span>
                <input type="password" name="password" class="form-control" required>
                <button class="btn btn-outline-secondary" type="button" id="togglePass"><i class="bi bi-eye"></i></button></div></div>
            <button type="submit" class="btn-login"><i class="bi bi-box-arrow-in-right"></i> <?= t('login.btn_login') ?></button>
        </form>
        <hr>
        <div class="text-center">
            <a href="signup.php" class="text-decoration-none small"><i class="bi bi-pencil-square"></i> <?= t('login.request_subscription') ?></a>
            <span class="mx-2 text-muted">·</span>
            <a href="index.php" class="text-decoration-none small"><i class="bi bi-home"></i> <?= t('login.home') ?></a>
        </div>
    </div>
</div>
<script>
document.getElementById('togglePass').addEventListener('click', function() {
    var inp = document.querySelector('input[name=password]');
    inp.type = inp.type === 'password' ? 'text' : 'password';
    this.querySelector('i').classList.toggle('bi-eye');
    this.querySelector('i').classList.toggle('bi-eye-slash');
});
</script>
</body>
</html>
