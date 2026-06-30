<?php
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/includes/functions.php';

// إذا كان مسجل دخول يحوله للوحة التحكم
if (!empty($_SESSION['user_id']) || !empty($_SESSION['subscriber_id']) || !empty($_SESSION['subscriber_user_id'])) {
    // v9.49: لو زائر → لوحة الزائر
    if (!empty($_SESSION['subscriber_user_id']) && ($_SESSION['_user_type'] ?? '') === 'visitor') {
        header('Location: visitor/dashboard.php');
        exit;
    }
    header('Location: dashboard.php');
    exit;
}

// إعدادات النظام
$appName = app_name();
$logo = app_logo();
$phone = sys_setting('phone');
$whatsapp = sys_setting('whatsapp');
$email = sys_setting('email');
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
    <title><?= sanitize($appName) ?> v<?= APP_VERSION ?></title>
    <meta name="theme-color" content="#1877f2">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="default">
    <meta name="apple-mobile-web-app-title" content="<?= sanitize($appName) ?>">
    <meta name="mobile-web-app-capable" content="yes">
    <link rel="manifest" href="<?= BASE_URL ?>manifest.json">
    <link rel="apple-touch-icon" href="<?= BASE_URL ?>assets/icon-192.png">
    <link rel="icon" type="image/png" href="<?= BASE_URL ?>assets/icon-192.png">
    <?php $favicon = sys_setting('favicon_url'); if ($favicon): ?>
    <link rel="icon" href="<?= sanitize($favicon) ?>">
    <?php endif; ?>
    <link href="<?= $bootstrapCss ?>" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@400;600;700;800&family=Inter:wght@400;600;700;800&display=swap" rel="stylesheet">
    <style>
        :root { --primary: <?= app_primary_color() ?>; --secondary: <?= app_secondary_color() ?>; }
        * { font-family: <?= $fontFamily ?>; }
        html, body { height: 100%; margin: 0; padding: 0; }
        body {
            background-image: url('https://images.unsplash.com/photo-1570125909232-eb263c188f7e?w=1600&q=80');
            background-size: cover;
            background-position: center;
            background-attachment: fixed;
            position: relative;
            min-height: 100vh;
        }
        .overlay {
            position: fixed; inset: 0;
            background: linear-gradient(135deg, <?= app_primary_color() ?>cc 0%, <?= app_secondary_color() ?>aa 100%);
            backdrop-filter: blur(3px);
        }
        .wrapper { position: relative; z-index: 2; min-height: 100vh; display: flex; flex-direction: column; }
        .top-bar {
            padding: 18px 25px;
            background: rgba(255, 255, 255, 0.15);
            backdrop-filter: blur(10px);
            border-bottom: 1px solid rgba(255, 255, 255, 0.2);
            display: flex; align-items: center; justify-content: space-between;
        }
        .brand-logo { display: flex; align-items: center; gap: 12px; color: #fff; }
        .brand-logo img { max-height: 50px; border-radius: 8px; }
        .brand-logo .fallback-icon { font-size: 36px; }
        .brand-logo h1 { font-size: 22px; margin: 0; font-weight: 800; }
        .brand-logo small { font-size: 11px; opacity: .85; }

        /* Language switcher (matches dashboard) */
        .lang-switcher { position: relative; display: inline-flex; align-items: center; }
        .lang-switcher .lang-btn {
            background: rgba(255,255,255,.2); border: 2px solid rgba(255,255,255,.4); color: #fff;
            border-radius: 10px; padding: 6px 12px; font-weight: 800; font-size: 13px; cursor: pointer;
            display: flex; align-items: center; gap: 6px; min-width: 60px; justify-content: center;
        }
        .lang-switcher .lang-btn:hover { background: rgba(255,255,255,.35); }
        .lang-switcher .lang-dropdown {
            position: absolute; top: calc(100% + 6px); <?= $isRtl ? 'left' : 'right' ?>: 0;
            background: #fff; border-radius: 10px; box-shadow: 0 10px 30px rgba(0,0,0,.18);
            min-width: 160px; z-index: 1100; overflow: hidden; display: none;
        }
        .lang-switcher:hover .lang-dropdown { display: block; }
        .lang-switcher .lang-dropdown a {
            display: flex; align-items: center; gap: 10px; padding: 11px 14px;
            text-decoration: none; color: #333; font-weight: 600; font-size: 14px;
            border-bottom: 1px solid #f0f2f5;
        }
        .lang-switcher .lang-dropdown a:last-child { border-bottom: none; }
        .lang-switcher .lang-dropdown a:hover { background: #e7f3ff; color: var(--primary); }
        .lang-switcher .lang-dropdown a.active { background: linear-gradient(90deg, var(--primary), var(--secondary)); color: #fff; }

        .main-area { flex: 1; display: flex; align-items: center; justify-content: center; padding: 40px 20px; }
        .hero-card {
            background: rgba(255, 255, 255, 0.97);
            border-radius: 18px;
            padding: 40px 35px;
            max-width: 520px; width: 100%;
            box-shadow: 0 25px 70px rgba(0,0,0,.35);
            text-align: center;
            animation: slideUp .6s ease-out;
        }
        @keyframes slideUp { from { transform: translateY(40px); opacity: 0; } to { transform: translateY(0); opacity: 1; } }
        .hero-card .logo-area {
            width: 140px; height: 140px;
            margin: 0 auto 18px;
            display: flex; align-items: center; justify-content: center;
            animation: slideDown .8s ease-out;
        }
        .hero-card .logo-area img {
            width: 100%; height: 100%;
            object-fit: contain;
            border-radius: 50%;
            box-shadow: 0 10px 30px rgba(0,0,0,.18);
        }
        .hero-card .logo-area .fallback {
            font-size: 80px;
            color: var(--primary);
        }
        @keyframes slideDown { from { transform: translateY(-30px); opacity: 0; } to { transform: translateY(0); opacity: 1; } }
        .hero-card h2 { color: var(--primary); font-size: 24px; margin-bottom: 6px; font-weight: 800; }
        .hero-card .platform-name { color: #6c757d; font-size: 13px; margin-bottom: 25px; }

        .hero-btns { display: flex; flex-direction: column; gap: 12px; }
        .btn-primary-erp {
            background: var(--primary); color: #fff; border: none;
            padding: 13px 20px; border-radius: 10px; font-weight: 700; font-size: 15px;
            transition: all .2s;
            display: flex; align-items: center; justify-content: center; gap: 10px;
            text-decoration: none;
        }
        .btn-primary-erp:hover { background: var(--secondary); color: #fff; transform: translateY(-2px); box-shadow: 0 8px 20px rgba(0,0,0,.2); }
        .btn-outline-erp {
            background: transparent; color: var(--primary); border: 2px solid var(--primary);
            padding: 11px 20px; border-radius: 10px; font-weight: 700; font-size: 15px;
            transition: all .2s; text-decoration: none;
            display: flex; align-items: center; justify-content: center; gap: 10px;
        }
        .btn-outline-erp:hover { background: var(--primary); color: #fff; }

        footer { background: rgba(0, 0, 0, 0.5); color: #fff; text-align: center; padding: 18px 20px; font-size: 13px; }
        footer a { color: #b3d1ff; text-decoration: none; }
        footer a:hover { color: #fff; }
    </style>
</head>
<body>
<div class="overlay"></div>

<div class="wrapper">
    <!-- ====== الهيدر العلوي: اللوجو + اسم المنصة + زر اللغة ====== -->
    <div class="top-bar">
        <div class="brand-logo">
            <?php if ($logo): ?>
                <img src="<?= sanitize($logo) ?>" alt="logo">
            <?php else: ?>
                <i class="bi bi-bus-front-fill fallback-icon"></i>
            <?php endif; ?>
            <div>
                <h1><?= sanitize($appName) ?></h1>
                <small><?= t('app.tagline') ?> - <?= t('app.version_label') ?> <?= APP_VERSION ?></small>
            </div>
        </div>

        <!-- ====== زر تبديل اللغة ====== -->
        <div class="lang-switcher" id="langSwitcher">
            <button class="lang-btn" type="button" aria-label="<?= t('nav.language') ?>" title="<?= t('nav.language') ?>">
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
    </div>

    <div class="main-area">
        <div class="hero-card">
            <!-- ====== اللوجو المرفوع (لو موجود) أو لوجو White Cloud ====== -->
            <div class="logo-area">
                <?php if ($logo): ?>
                    <img src="<?= sanitize($logo) ?>" alt="<?= sanitize($appName) ?>" onerror="this.style.display='none';this.parentElement.innerHTML='<i class=\"bi bi-bus-front-fill fallback\"></i>'">
                <?php else: ?>
                    <i class="bi bi-bus-front-fill fallback"></i>
                <?php endif; ?>
            </div>
            <h2><?= t('home.welcome') ?> <?= sanitize($appName) ?></h2>
            <div class="platform-name"><?= t('app.tagline') ?></div>
            <div class="hero-btns">
                <a href="signup.php" class="btn-primary-erp"><i class="bi bi-person-plus"></i> <?= t('home.request_join') ?></a>
                <a href="login.php" class="btn-outline-erp"><i class="bi bi-box-arrow-in-right"></i> <?= t('home.login') ?></a>
            </div>
            <?php if ($phone || $whatsapp || $email): ?>
            <div class="mt-4 pt-3 border-top small text-muted">
                <?php if ($phone): ?><span class="me-3"><i class="bi bi-telephone"></i> <?= sanitize($phone) ?></span><?php endif; ?>
                <?php if ($whatsapp): ?><a href="https://wa.me/<?= preg_replace('/\D/','',$whatsapp) ?>" class="text-success me-3" target="_blank"><i class="bi bi-whatsapp"></i> <?= t('home.whatsapp') ?></a><?php endif; ?>
                <?php if ($email): ?><a href="mailto:<?= sanitize($email) ?>" class="text-decoration-none"><i class="bi bi-envelope"></i> <?= sanitize($email) ?></a><?php endif; ?>
            </div>
            <?php endif; ?>
        </div>
    </div>

    <footer>
        <div><?= t('app.powered_by') ?> <strong>White Cloud</strong></div>
    </footer>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<script>
// PWA Service Worker
if ('serviceWorker' in navigator) {
    window.addEventListener('load', function() {
        navigator.serviceWorker.register('<?= BASE_URL ?>sw.js').catch(function(err) {
            console.log('SW registration failed:', err);
        });
    });
}
</script>
</body>
</html>
