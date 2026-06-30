<?php
/**
 * generate_icons.php - v9.13
 * يولّد أيقونات PNG بأحجام مختلفة للـ PWA
 * شغّله مرة واحدة: https://yoursite.com/generate_icons.php
 * ثم احذفه
 */
require_once __DIR__ . '/config.php';

// التحقق من وجود مكتبة GD
if (!extension_loaded('gd')) {
    die('<div dir="rtl" style="font-family:Tahoma;padding:30px;text-align:center">GD library not available</div>');
}

$sizes = [72, 96, 128, 144, 152, 192, 384, 512];
$dir = __DIR__ . '/assets';
if (!is_dir($dir)) @mkdir($dir, 0755, true);

echo '<div dir="rtl" style="font-family:Tahoma;padding:20px;max-width:600px;margin:50px auto">';
echo '<h2>توليد أيقونات PWA</h2>';

foreach ($sizes as $size) {
    $img = imagecreatetruecolor($size, $size);
    
    // خلفية زرقاء
    $bg = imagecolorallocate($img, 0x18, 0x77, 0xf2);
    imagefill($img, 0, 0, $bg);
    
    // أبيض
    $white = imagecolorallocate($img, 0xff, 0xff, 0xff);
    $dark = imagecolorallocate($img, 0x33, 0x33, 0x33);
    $gray = imagecolorallocate($img, 0x99, 0x99, 0x99);
    $yellow = imagecolorallocate($img, 0xff, 0xd7, 0x00);
    
    // جسم الباص (مستطيل بأطراف دائرية)
    $busX1 = (int)($size * 0.19);
    $busY1 = (int)($size * 0.35);
    $busX2 = (int)($size * 0.81);
    $busY2 = (int)($size * 0.70);
    imagefilledrectangle($img, $busX1, $busY1, $busX2, $busY2, $white);
    
    // النوافذ (3 نوافذ)
    $winW = (int)($size * 0.14);
    $winH = (int)($size * 0.09);
    $winY = $busY1 + (int)($size * 0.04);
    $winStartX = $busX1 + (int)($size * 0.05);
    $winGap = (int)($size * 0.04);
    for ($i = 0; $i < 3; $i++) {
        $wx = $winStartX + ($i * ($winW + $winGap));
        imagefilledrectangle($img, $wx, $winY, $wx + $winW, $winY + $winH, $bg);
    }
    
    // العجلات
    $wheelR = (int)($size * 0.07);
    $wheelY = $busY2 + (int)($size * 0.04);
    imagefilledellipse($img, (int)($size * 0.31), $wheelY, $wheelR * 2, $wheelR * 2, $dark);
    imagefilledellipse($img, (int)($size * 0.31), $wheelY, $wheelR, $wheelR, $gray);
    imagefilledellipse($img, (int)($size * 0.69), $wheelY, $wheelR * 2, $wheelR * 2, $dark);
    imagefilledellipse($img, (int)($size * 0.69), $wheelY, $wheelR, $wheelR, $gray);
    
    // المصباح
    $lightR = (int)($size * 0.02);
    imagefilledellipse($img, (int)($size * 0.78), (int)($size * 0.47), $lightR * 2, $lightR * 2, $yellow);
    
    // النص "BUS" 
    if ($size >= 128) {
        $textColor = $white;
        $fontSize = (int)($size * 0.09);
        $fontPath = ''; // استخدام الخط الافتراضي
        $text = 'BUS';
        $textX = (int)($size * 0.5) - (int)(strlen($text) * $fontSize * 0.3);
        $textY = (int)($size * 0.92);
        imagestring($img, 5, $textX, $textY - $fontSize, $text, $textColor);
    }
    
    $filename = $dir . '/icon-' . $size . '.png';
    if (imagepng($img, $filename)) {
        echo '<p style="color:green">✅ تم إنشاء icon-' . $size . '.png</p>';
    } else {
        echo '<p style="color:red">❌ فشل إنشاء icon-' . $size . '.png</p>';
    }
    imagedestroy($img);
}

// نسخة favicon.ico (16x16)
$img16 = imagecreatetruecolor(16, 16);
$bg16 = imagecolorallocate($img16, 0x18, 0x77, 0xf2);
imagefill($img16, 0, 0, $bg16);
$white16 = imagecolorallocate($img16, 0xff, 0xff, 0xff);
imagefilledrectangle($img16, 3, 5, 13, 11, $white16);
imagepng($img16, $dir . '/favicon.png');
imagedestroy($img16);
echo '<p style="color:green">✅ تم إنشاء favicon.png</p>';

echo '<hr><p><strong>تم!</strong> احذف هذا الملف الآن للأمان.</p>';
echo '<p><a href="index.php" style="background:#1877f2;color:#fff;padding:10px 20px;text-decoration:none;border-radius:8px">العودة للرئيسية</a></p>';
echo '</div>';
