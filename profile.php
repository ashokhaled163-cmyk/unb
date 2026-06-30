<?php
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/includes/functions.php';
require_login();
$u = current_user();
$s = current_subscriber();
$tab = $_GET['tab'] ?? 'profile';
$force = isset($_GET['force']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $do = $_POST['do'] ?? '';

    if ($do === 'change_password') {
        $old = $_POST['old_pass'] ?? '';
        $new = $_POST['new_pass'] ?? '';
        $confirm = $_POST['confirm_pass'] ?? '';

        if (!$s && !$u) { flash('danger', t('msg.error_occurred')); header('Location: profile.php'); exit; }

        $hash = $s ? $s['password_hash'] : $u['password_hash'];
        if (!password_verify($old, $hash)) {
            flash('danger', t('profile.err_invalid_current'));
            header('Location: profile.php?tab=password' . ($force ? '&force=1' : ''));
            exit;
        }
        if (strlen($new) < 6) { flash('danger', t('profile.err_password_short')); header('Location: profile.php?tab=password' . ($force ? '&force=1' : '')); exit; }
        if ($new !== $confirm) { flash('danger', t('profile.err_password_mismatch')); header('Location: profile.php?tab=password' . ($force ? '&force=1' : '')); exit; }

        $newHash = password_hash($new, PASSWORD_BCRYPT);
        if ($s) {
            safe_execute("UPDATE subscribers SET password_hash=?, force_password_change=0 WHERE id=?", array($newHash, $s['id']));
            // تحديث cache
            $_SESSION['_sub_cache']['password_hash'] = $newHash;
            $_SESSION['_sub_cache']['force_password_change'] = 0;
        } else {
            safe_execute("UPDATE users SET password_hash=?, force_password_change=0 WHERE id=?", array($newHash, $u['id']));
            $_SESSION['_user_cache']['password_hash'] = $newHash;
            $_SESSION['_user_cache']['force_password_change'] = 0;
        }
        audit_log('password_change', 'auth', t('profile.change_password'));
        flash('success', t('profile.password_changed_success'));
        header('Location: profile.php');
        exit;
    }
    elseif ($do === 'toggle_2fa') {
        if ($s) { flash('warning', t('profile.2fa_users_only')); header('Location: profile.php?tab=2fa'); exit; }
        $enabled = (int)$u['twofa_enabled'];
        if (!$enabled) {
            $secret = generate_2fa_secret();
            safe_execute("UPDATE users SET twofa_secret=?, twofa_enabled=1 WHERE id=?", array($secret, $u['id']));
            flash('success', t('profile.2fa_activated_msg'));
        } else {
            safe_execute("UPDATE users SET twofa_enabled=0, twofa_secret=NULL WHERE id=?", array($u['id']));
            flash('success', t('profile.2fa_disabled_msg'));
        }
        header('Location: profile.php?tab=2fa');
        exit;
    }
    elseif ($do === 'update_profile') {
        $name = trim($_POST['name'] ?? '');
        $email = trim($_POST['email'] ?? '');
        if ($s) {
            safe_execute("UPDATE subscribers SET full_name=?, email=? WHERE id=?", array($name, $email, $s['id']));
        } else {
            safe_execute("UPDATE users SET name=?, email=? WHERE id=?", array($name, $email, $u['id']));
        }
        flash('success', t('profile.profile_updated'));
        header('Location: profile.php');
        exit;
    }
}

// إعادة قراءة المستخدم بعد التحديث - آمن
if (!$s && $u) {
    $newU = safe_fetch("SELECT * FROM users WHERE id = ?", array($u['id']));
    if ($newU) {
        $u = $newU;
        // تحديث cache
        $_SESSION['_user_cache'] = $u;
        $_SESSION['_user_cache_time'] = time();
    }
}

$page_title = t('page.profile');
include __DIR__ . '/includes/header.php';
?>
<div class="container-fluid py-4">
    <?php if ($force): ?>
        <div class="alert alert-warning"><i class="bi bi-exclamation-triangle"></i> <strong><?= t('stat.alert_label') ?></strong> <?= t('profile.must_change_default_continue') ?></div>
    <?php endif; ?>

    <div class="row">
        <div class="col-md-3">
            <div class="card text-center p-4">
                <img src="<?= sanitize(($s ? $s['photo_url'] : $u['photo_url']) ?: 'https://ui-avatars.com/api/?name=' . urlencode($s ? $s['full_name'] : $u['name']) . '&background=1877f2&color=fff&size=120') ?>" alt="profile" class="rounded-circle mx-auto mb-3" style="width:100px;height:100px;object-fit:cover">
                <h5 class="mb-0"><?= sanitize($s ? $s['full_name'] : $u['name']) ?></h5>
                <p class="text-muted small"><?= sanitize($s ? t('display.subscriber') : ($u['role_display'] ?? '')) ?></p>
                <p class="small mb-0"><i class="bi bi-phone"></i> <?= sanitize($s ? $s['phone'] : $u['phone']) ?></p>
                <?php if (!$s && $u['twofa_enabled']): ?>
                    <span class="badge bg-success mt-2"><i class="bi bi-shield-check"></i> <?= t('profile.2fa_enabled_badge') ?></span>
                <?php endif; ?>
            </div>
        </div>

        <div class="col-md-9">
            <ul class="nav nav-tabs mb-3">
                <li class="nav-item"><a class="nav-link <?= $tab==='profile'?'active':'' ?>" href="?tab=profile"><i class="bi bi-person"></i> <?= t('profile.title') ?></a></li>
                <li class="nav-item"><a class="nav-link <?= $tab==='password'?'active':'' ?>" href="?tab=password<?= $force?'&force=1':'' ?>"><i class="bi bi-key"></i> <?= t('profile.password_tab') ?></a></li>
                <?php if (!$s): ?>
                <li class="nav-item"><a class="nav-link <?= $tab==='2fa'?'active':'' ?>" href="?tab=2fa"><i class="bi bi-shield-lock"></i> <?= t('nav.security_2fa') ?></a></li>
                <?php endif; ?>
            </ul>

            <?php if ($tab === 'profile'): ?>
                <div class="card"><div class="card-body">
                    <form method="POST" action="">
                        <input type="hidden" name="do" value="update_profile">
                        <div class="mb-3"><label class="form-label"><?= t('col.name') ?></label><input type="text" name="name" class="form-control" value="<?= sanitize($s ? $s['full_name'] : $u['name']) ?>" required></div>
                        <div class="mb-3"><label class="form-label"><?= t('profile.email_label') ?></label><input type="email" name="email" class="form-control" value="<?= sanitize($s ? ($s['email'] ?? '') : ($u['email'] ?? '')) ?>"></div>
                        <div class="mb-3"><label class="form-label"><?= t('profile.phone_username_label') ?></label><input type="tel" class="form-control" value="<?= sanitize($s ? $s['phone'] : $u['phone']) ?>" disabled></div>
                        <button class="btn btn-primary"><i class="bi bi-save"></i> <?= t('btn.save') ?></button>
                    </form>
                </div></div>
            <?php elseif ($tab === 'password'): ?>
                <div class="card"><div class="card-body">
                    <form method="POST" action="">
                        <input type="hidden" name="do" value="change_password">
                        <?php if ($force): ?><input type="hidden" name="force" value="1"><?php endif; ?>
                        <div class="mb-3"><label class="form-label"><?= t('profile.current_password') ?></label><input type="password" name="old_pass" class="form-control" required></div>
                        <div class="mb-3"><label class="form-label"><?= t('profile.new_password') ?></label><input type="password" name="new_pass" class="form-control" required minlength="6"></div>
                        <div class="mb-3"><label class="form-label"><?= t('profile.confirm_password') ?></label><input type="password" name="confirm_pass" class="form-control" required minlength="6"></div>
                        <button class="btn btn-primary"><i class="bi bi-key"></i> <?= t('profile.change_btn') ?></button>
                    </form>
                </div></div>
            <?php elseif ($tab === '2fa' && !$s): ?>
                <div class="card"><div class="card-body">
                    <h5><i class="bi bi-shield-lock"></i> <?= t('profile.2fa_title') ?></h5>
                    <p><?= t('profile.2fa_intro') ?></p>

                    <?php if ($u['twofa_enabled'] && $u['twofa_secret']): ?>
                        <div class="alert alert-success"><i class="bi bi-check-circle"></i> <?= t('profile.2fa_enabled_on_account') ?></div>
                        <h6><?= t('profile.2fa_scan_qr') ?></h6>
                        <img src="<?= generate_qr_url('otpauth://totp/' . urlencode(app_name() . ':' . $u['username']) . '?secret=' . $u['twofa_secret'] . '&issuer=' . urlencode(app_name()), 200) ?>" alt="QR" class="img-fluid" style="width:200px;border:1px solid #ddd;border-radius:8px;padding:5px;background:#fff">
                        <p class="mt-2"><strong>Secret:</strong> <code><?= sanitize($u['twofa_secret']) ?></code> <button class="btn btn-sm btn-link" onclick="copyToClipboard('<?= sanitize($u['twofa_secret']) ?>')"><i class="bi bi-clipboard"></i></button></p>
                        <form method="POST" action=""><input type="hidden" name="do" value="toggle_2fa"><button class="btn btn-danger"><i class="bi bi-x-circle"></i> <?= t('profile.2fa_disable_btn') ?></button></form>
                    <?php else: ?>
                        <div class="alert alert-warning"><i class="bi bi-exclamation-triangle"></i> <?= t('profile.2fa_not_enabled') ?></div>
                        <form method="POST" action=""><input type="hidden" name="do" value="toggle_2fa"><button class="btn btn-success"><i class="bi bi-shield-check"></i> <?= t('profile.2fa_enable_btn') ?></button></form>
                    <?php endif; ?>

                    <hr>
                    <h6><?= t('profile.device_info') ?></h6>
                    <ul class="small">
                        <li><?= t('profile.browser_label') ?> <strong><?= browser_info() ?></strong></li>
                        <li><?= t('profile.device_label') ?> <strong><?= device_info() ?></strong></li>
                        <li>IP: <strong><?= $_SERVER['REMOTE_ADDR'] ?? '—' ?></strong></li>
                        <li><?= t('profile.device_fingerprint_label') ?> <code><?= substr(device_fingerprint(), 0, 16) ?>...</code></li>
                    </ul>
                </div></div>
            <?php endif; ?>
        </div>
    </div>
</div>
<?php include __DIR__ . '/includes/footer.php'; ?>
