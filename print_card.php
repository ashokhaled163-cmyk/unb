<?php
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/includes/functions.php';
require_login();

$id = (int)($_GET['id'] ?? 0);
$stmt = db()->prepare("SELECT s.*, u.name AS university_name, c.name AS company_name, c.code AS company_code,
                          u.code AS university_code, st.display_name AS sub_type
                        FROM subscribers s
                        LEFT JOIN universities u ON u.id = s.university_id
                        LEFT JOIN companies c ON c.id = s.company_id
                        LEFT JOIN subscription_types st ON st.id = s.subscription_type_id
                        WHERE s.id = ?");
$stmt->execute([$id]);
$s = $stmt->fetch();
if (!$s) die(t('printcard.err_not_found'));

// اللون الأمني اليومي + كود التحقق
$securityColor = daily_security_color($s['subscriber_number']);
$verificationCode = daily_verification_code($s['subscriber_number']);
$badgeToken = badge_animation_token($s['subscriber_number']);

// QR ديناميكي (يتغير يومياً)
$qrPayload = json_encode([
    'sn' => $s['subscriber_number'],
    'd' => date('Y-m-d'),
    'v' => $verificationCode,
    't' => $badgeToken
]);
$qrUrl = generate_qr_url($qrPayload, 200);
$barcodeUrl = generate_barcode_url($s['subscriber_number']);
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <title><?= t('printcard.page_title') ?> <?= sanitize($s['subscriber_number']) ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.rtl.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@400;700;800&display=swap" rel="stylesheet">
    <style>
        * { font-family: 'Cairo', Tahoma; }
        body { background: #f0f2f5; padding: 30px; }
        .sub-card { width: 360px; margin: 0 auto; background: #fff; border-radius: 18px; overflow: hidden; box-shadow: 0 20px 50px rgba(0,0,0,.18); border: 1px solid #e0e0e0; }
        .card-header-print { background: linear-gradient(135deg, <?= $securityColor ?>, <?= $securityColor ?>cc); color: #fff; padding: 18px; text-align: center; position: relative; overflow: hidden; }
        .card-header-print::before { content: ''; position: absolute; inset: 0; background: linear-gradient(45deg, rgba(255,255,255,.2), transparent); animation: shimmer 3s infinite; }
        @keyframes shimmer { 0% { transform: translateX(-100%); } 100% { transform: translateX(100%); } }
        .card-header-print h5 { margin: 0; font-weight: 800; position: relative; z-index: 1; }
        .card-header-print small { position: relative; z-index: 1; }
        .card-body-print { padding: 20px; }
        .sub-number { font-size: 22px; font-weight: 800; letter-spacing: 2px; text-align: center; padding: 12px; background: #f0f6ff; border-radius: 8px; margin: 10px 0; color: <?= $securityColor ?>; font-family: 'Courier New', monospace; }
        .info-row { display: flex; justify-content: space-between; padding: 6px 0; border-bottom: 1px dashed #eee; font-size: 13px; }
        .info-row strong { color: #333; }
        .qr-area { text-align: center; margin: 10px 0; }
        .qr-area img { width: 130px; height: 130px; border-radius: 8px; border: 2px solid <?= $securityColor ?>22; padding: 5px; background: #fff; }
        .barcode-area { text-align: center; }
        .barcode-area img { width: 280px; height: 50px; }
        .security-section { background: <?= $securityColor ?>11; border: 2px solid <?= $securityColor ?>33; border-radius: 10px; padding: 10px; margin: 10px 0; text-align: center; }
        .security-section .label { font-size: 11px; color: <?= $securityColor ?>; font-weight: 700; }
        .security-section .code { font-size: 22px; font-weight: 800; color: <?= $securityColor ?>; letter-spacing: 3px; font-family: 'Courier New', monospace; }
        .security-badge { display: inline-block; padding: 5px 15px; border-radius: 20px; font-size: 11px; font-weight: 700; color: #fff; background: <?= $securityColor ?>; animation: badgeFloat 2s ease-in-out infinite; }
        @keyframes badgeFloat { 0%,100% { transform: translateY(0) rotate(0); } 50% { transform: translateY(-3px) rotate(2deg); } }
        .actions { text-align: center; margin-top: 20px; }
        @media print { .actions { display: none; } body { padding: 0; background: #fff; } }
        .today-indicator { font-size: 11px; color: #888; text-align: center; margin-top: 8px; }
    </style>
</head>
<body>
<div class="sub-card">
    <div class="card-header-print">
        <h5><i class="bi bi-bus-front-fill"></i> <?= t('printcard.title') ?></h5>
        <small><?= sanitize($s['university_name'] ?? '') ?></small>
        <div class="mt-1"><span class="security-badge"><i class="bi bi-shield-check"></i> <?= t('printcard.verified_badge') ?> · <?= $badgeToken ?></span></div>
    </div>
    <div class="card-body-print">
        <div class="sub-number"><?= sanitize($s['subscriber_number']) ?></div>

        <div class="info-row"><strong><?= t('printcard.label_name') ?></strong> <span><?= sanitize($s['full_name']) ?></span></div>
        <div class="info-row"><strong><?= t('printcard.label_phone') ?></strong> <span><?= sanitize($s['phone']) ?></span></div>
        <div class="info-row"><strong><?= t('printcard.label_faculty') ?></strong> <span><?= sanitize($s['faculty']) ?></span></div>
        <div class="info-row"><strong><?= t('printcard.label_level') ?></strong> <span><?= sanitize($s['level']) ?></span></div>
        <div class="info-row"><strong><?= t('printcard.label_company') ?></strong> <span><?= sanitize($s['company_name'] ?? '') ?></span></div>
        <div class="info-row"><strong><?= t('printcard.label_sub_type') ?></strong> <span><?= sanitize($s['sub_type'] ?? '—') ?></span></div>
        <div class="info-row"><strong><?= t('printcard.label_validity') ?></strong> <span><?= ar_date($s['subscription_start']) ?> — <?= ar_date($s['subscription_end']) ?></span></div>

        <div class="security-section">
            <div class="label"><i class="bi bi-lock-fill"></i> <?= t('printcard.daily_code_label') ?></div>
            <div class="code"><?= $verificationCode ?></div>
            <div class="today-indicator"><?= t('printcard.daily_code_hint') ?> <?= date('Y-m-d') ?></div>
        </div>

        <div class="qr-area">
            <img src="<?= sanitize($qrUrl) ?>" alt="QR">
            <div class="today-indicator"><i class="bi bi-shield-lock"></i> <?= t('printcard.qr_dynamic') ?></div>
        </div>
        <div class="barcode-area">
            <img src="<?= sanitize($barcodeUrl) ?>" alt="Barcode">
        </div>
    </div>
</div>
<div class="actions">
    <button onclick="window.print()" class="btn btn-primary"><i class="bi bi-printer"></i> <?= t('printcard.print_btn') ?></button>
    <a href="dashboard.php" class="btn btn-secondary"><i class="bi bi-arrow-right"></i> <?= t('printcard.back_btn') ?></a>
</div>
</body>
</html>
