<?php
/**
 * passenger_screen.php - v9.61
 * شاشة الركاب — صفحة عامة بدون تسجيل دخول
 * خلفية سوداء + جرس صوتي + تكست تو سبيتش (يقرأ رقم الكرسي + اسمين)
 *
 * الاستخدام: passenger_screen.php?trip_id=123
 */
error_reporting(E_ALL & ~E_NOTICE & ~E_WARNING);
ini_set('display_errors', '0');

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/includes/functions.php';

$tripId = (int)($_GET['trip_id'] ?? 0);

if (!$tripId) {
    die('<div style="text-align:center;padding:50px;font-family:Tahoma;background:#0d1117;color:#fff;height:100vh;display:flex;align-items:center;justify-content:center;flex-direction:column"><h2>لم يتم تحديد رحلة</h2><p>استخدم passenger_screen.php?trip_id=123</p></div>');
}

$trip = safe_fetch(
    "SELECT t.*, r.name AS route_name, r.direction AS route_direction,
            b.bus_number, b.plate_number, b.capacity,
            d.name AS driver_name
     FROM trips t
     LEFT JOIN routes r ON r.id = t.route_id
     LEFT JOIN buses b ON b.id = t.bus_id
     LEFT JOIN users d ON d.id = t.driver_id
     WHERE t.id = ? LIMIT 1",
    array($tripId)
);

if (!$trip) {
    die('<div style="text-align:center;padding:50px;font-family:Tahoma;background:#0d1117;color:#fff;height:100vh;display:flex;align-items:center;justify-content:center"><h2>الرحلة غير موجودة</h2></div>');
}
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>شاشة الركاب - <?= htmlspecialchars($trip['route_name'] ?? '', ENT_QUOTES, 'UTF-8') ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@400;600;700;800;900&display=swap" rel="stylesheet">
    <style>
        *{margin:0;padding:0;box-sizing:border-box;font-family:'Cairo',Tahoma,sans-serif}
        body{background:#000;color:#fff;overflow:hidden;height:100vh}

        /* Header */
        .hdr{background:linear-gradient(135deg,#0d5fb8,#1877f2);padding:14px 24px;display:flex;justify-content:space-between;align-items:center;box-shadow:0 4px 20px rgba(0,0,0,.5)}
        .hdr h1{font-size:26px;font-weight:900}
        .hdr .info{font-size:15px;opacity:.9;margin-top:2px}
        .hdr .cnt{background:#fff;color:#1877f2;padding:8px 20px;border-radius:24px;font-weight:900;font-size:22px}

        /* Grid */
        .grid{padding:20px;display:grid;grid-template-columns:repeat(auto-fill,minmax(220px,1fr));gap:14px;max-height:calc(100vh - 80px);overflow-y:auto}

        /* Card */
        .card{background:#111827;border-radius:16px;padding:14px;display:flex;align-items:center;gap:14px;transition:all .3s;border:2px solid transparent}
        .card.new{animation:newCard 1.5s ease-out;border-color:#198754}
        @keyframes newCard{0%{transform:scale(.7);opacity:0;box-shadow:0 0 40px rgba(25,135,84,.9)}50%{transform:scale(1.08)}100%{transform:scale(1);opacity:1;box-shadow:0 0 15px rgba(25,135,84,.3)}}
        .card .photo{width:64px;height:64px;border-radius:50%;overflow:hidden;border:3px solid #1877f2;flex-shrink:0;background:#1f2937}
        .card .photo img{width:100%;height:100%;object-fit:cover}
        .card .photo .ph{width:100%;height:100%;display:flex;align-items:center;justify-content:center;color:#374151;font-size:26px}
        .card .det{flex:1;min-width:0}
        .card .nm{font-size:16px;font-weight:800;color:#fff;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
        .card .st{font-size:14px;color:#60a5fa;font-weight:700}
        .card .tp{font-size:12px;color:#9ca3af}
        .card.visitor{border-color:#198754}
        .card.visitor .photo{border-color:#198754}

        /* Empty */
        .empty{text-align:center;padding:80px 20px;color:#374151}
        .empty i{font-size:70px}
        .empty h3{margin:15px 0 5px;font-weight:700}

        /* Bell overlay */
        .bell{position:fixed;inset:0;background:rgba(0,0,0,.92);z-index:9999;display:none;align-items:center;justify-content:center;flex-direction:column}
        .bell.show{display:flex;animation:fi .3s}
        @keyframes fi{from{opacity:0}to{opacity:1}}
        .bell .icon{font-size:90px;color:#ffc107;animation:ring .4s ease-in-out 4}
        @keyframes ring{0%,100%{transform:rotate(0)}25%{transform:rotate(-18deg)}75%{transform:rotate(18deg)}}
        .bell .photo{width:130px;height:130px;border-radius:50%;overflow:hidden;border:5px solid #198754;margin:20px auto}
        .bell .photo img{width:100%;height:100%;object-fit:cover}
        .bell .photo .ph{width:100%;height:100%;display:flex;align-items:center;justify-content:center;color:#374151;font-size:50px}
        .bell .seat{font-size:42px;font-weight:900;color:#60a5fa}
        .bell .nm{font-size:32px;font-weight:800;color:#fff;margin-top:5px}

        /* Scrollbar */
        ::-webkit-scrollbar{width:6px}
        ::-webkit-scrollbar-track{background:#000}
        ::-webkit-scrollbar-thumb{background:#1f2937;border-radius:3px}
    </style>
</head>
<body>

<div class="hdr">
    <div>
        <h1><i class="bi bi-bus-front-fill"></i> <?= htmlspecialchars($trip['route_name'] ?? 'رحلة', ENT_QUOTES, 'UTF-8') ?></h1>
        <div class="info">
            <i class="bi bi-bus-front"></i> <?= htmlspecialchars($trip['bus_number'] ?? '—') ?>
            · <i class="bi bi-clock"></i> <?= htmlspecialchars($trip['departure_time'] ?? '—') ?>
            · <i class="bi bi-arrow-left-right"></i> <?= ($trip['route_direction'] ?? 'go') === 'go' ? 'ذهاب' : 'عودة' ?>
            · <i class="bi bi-person-badge"></i> <?= htmlspecialchars($trip['driver_name'] ?? '—', ENT_QUOTES, 'UTF-8') ?>
        </div>
    </div>
    <div class="cnt" id="cnt">0 / <?= (int)($trip['capacity'] ?? 0) ?></div>
</div>

<div class="grid" id="grid">
    <div class="empty" id="empty">
        <i class="bi bi-people"></i>
        <h3>في انتظار الركاب...</h3>
        <p>ستظهر أسماء الركاب فور تسجيلهم</p>
    </div>
</div>

<div class="bell" id="bell">
    <div class="icon"><i class="bi bi-bell-fill"></i></div>
    <div class="photo" id="bellPhoto"><div class="ph"><i class="bi bi-person-fill"></i></div></div>
    <div class="seat" id="bellSeat"></div>
    <div class="nm" id="bellName"></div>
</div>

<script>
var tripId = <?= $tripId ?>;
var known = new Set();
var actx = null;
var currentLang = '<?= function_exists('current_lang') ? current_lang() : 'ar' ?>';
// v9.62: خريطة اللغات للـ speech synthesis
var langMap = {
    'ar': 'ar-SA',
    'en': 'en-US',
    'ru': 'ru-RU'
};
var langLabels = {
    'ar': { seat: 'مقعد رقم', visitor: 'زائر', subscriber: 'مشترك', error: 'فشل في تسجيل الركوب', success: 'تم تسجيل الركوب' },
    'en': { seat: 'Seat number', visitor: 'Visitor', subscriber: 'Subscriber', error: 'Failed to register ride', success: 'Ride registered' },
    'ru': { seat: 'Место номер', visitor: 'Посетитель', subscriber: 'Подписчик', error: 'Ошибка регистрации', success: 'Посадка зарегистрирована' }
};

// جرس صوتي للنجاح (3 نغمات تصاعدية)
function playBell() {
    try {
        if (!actx) actx = new (window.AudioContext || window.webkitAudioContext)();
        [880, 1100, 1320].forEach(function(freq, i) {
            var o = actx.createOscillator();
            var g = actx.createGain();
            o.connect(g); g.connect(actx.destination);
            var t = actx.currentTime + i * 0.3;
            o.frequency.setValueAtTime(freq, t);
            g.gain.setValueAtTime(0.35, t);
            g.gain.exponentialRampToValueAtTime(0.01, t + 0.3);
            o.start(t); o.stop(t + 0.3);
        });
    } catch(e) {}
}

// v9.62: صوت خطأ (نغمتين منخفضتين)
function playError() {
    try {
        if (!actx) actx = new (window.AudioContext || window.webkitAudioContext)();
        [200, 150].forEach(function(freq, i) {
            var o = actx.createOscillator();
            var g = actx.createGain();
            o.connect(g); g.connect(actx.destination);
            o.type = 'sawtooth';
            var t = actx.currentTime + i * 0.15;
            o.frequency.setValueAtTime(freq, t);
            g.gain.setValueAtTime(0.3, t);
            g.gain.exponentialRampToValueAtTime(0.01, t + 0.4);
            o.start(t); o.stop(t + 0.4);
        });
    } catch(e) {}
}

// v9.62: تكست تو سبيتش — يقرأ باللغة الحالية
function speakText(seat, name) {
    try {
        if ('speechSynthesis' in window) {
            window.speechSynthesis.cancel();
            var parts = name.split(' ');
            var shortName = parts.slice(0, 2).join(' ');
            var lbl = langLabels[currentLang] || langLabels['ar'];
            var text = lbl.seat + ' ' + seat + ' ' + shortName;
            var u = new SpeechSynthesisUtterance(text);
            u.lang = langMap[currentLang] || 'ar-SA';
            u.rate = 0.9;
            u.pitch = 1.0;
            u.volume = 1.0;
            window.speechSynthesis.speak(u);
        }
    } catch(e) {}
}

// v9.62: قراءة رسالة خطأ
function speakError(msg) {
    try {
        if ('speechSynthesis' in window) {
            window.speechSynthesis.cancel();
            var lbl = langLabels[currentLang] || langLabels['ar'];
            var text = lbl.error + ' ' + (msg || '');
            var u = new SpeechSynthesisUtterance(text);
            u.lang = langMap[currentLang] || 'ar-SA';
            u.rate = 0.9;
            u.volume = 1.0;
            window.speechSynthesis.speak(u);
        }
    } catch(e) {}
}

function showBell(p) {
    var seat = p.seat_number || '—';
    var name = p.full_name || '—';
    var parts = name.split(' ');
    var shortName = parts.slice(0, 2).join(' ');
    var lbl = langLabels[currentLang] || langLabels['ar'];

    document.getElementById('bellSeat').textContent = lbl.seat + ' ' + seat;
    document.getElementById('bellName').textContent = shortName;

    var photoDiv = document.getElementById('bellPhoto');
    if (p.photo_url) {
        photoDiv.innerHTML = '<img src="' + p.photo_url + '" onerror="this.parentElement.innerHTML=\'<div class=\\\'ph\\\'><i class=\\\'bi bi-person-fill\\\'></i></div>\'">';
    } else {
        photoDiv.innerHTML = '<div class="ph"><i class="bi bi-person-fill"></i></div>';
    }

    var bell = document.getElementById('bell');
    bell.classList.add('show');

    // صوت الجرس
    playBell();

    // تكست تو سبيتش بعد 1 ثانية من الجرس
    setTimeout(function() {
        speakText(seat, name);
    }, 1000);

    // إخفاء بعد 4 ثواني
    setTimeout(function() {
        bell.classList.remove('show');
    }, 4000);
}

// v9.62: عرض خطأ على الشاشة السوداء
function showError(msg) {
    playError();
    speakError(msg);

    var bell = document.getElementById('bell');
    var icon = bell.querySelector('.icon');
    var photo = document.getElementById('bellPhoto');
    var seat = document.getElementById('bellSeat');
    var name = document.getElementById('bellName');

    // تغيير للأحمر
    icon.innerHTML = '<i class="bi bi-x-circle-fill" style="color:#dc3545"></i>';
    icon.style.animation = 'none';
    photo.innerHTML = '<div class="ph"><i class="bi bi-exclamation-triangle" style="color:#dc3545;font-size:50px"></i></div>';
    photo.style.borderColor = '#dc3545';
    seat.textContent = '';
    seat.style.color = '#dc3545';
    name.textContent = msg || 'Error';
    name.style.color = '#dc3545';

    bell.classList.add('show');
    setTimeout(function() {
        bell.classList.remove('show');
        // إرجاع للطبيعي
        icon.innerHTML = '<i class="bi bi-bell-fill"></i>';
        icon.style.animation = 'ring .4s ease-in-out 4';
        photo.style.borderColor = '#198754';
        seat.style.color = '#60a5fa';
        name.style.color = '#fff';
    }, 4000);
}

// v9.62: مراقبة أخطاء تسجيل الركاب
var lastErrorTime = 0;
async function checkErrors() {
    // نقرأ من URL parameter لو فيه error message
    var urlParams = new URLSearchParams(window.location.search);
    var errMsg = urlParams.get('error');
    if (errMsg && Date.now() - lastErrorTime > 5000) {
        lastErrorTime = Date.now();
        showError(errMsg);
    }
}

async function load() {
    try {
        var res = await fetch('<?= BASE_URL ?>ajax/live_view.php?trip_id=' + tripId + '&ts=' + Date.now());
        var data = await res.json();
        if (data.error) return;

        var ps = data.passengers || [];
        var grid = document.getElementById('grid');
        var empty = document.getElementById('empty');
        document.getElementById('cnt').textContent = ps.length + ' / ' + (data.trip.capacity || 0);

        if (ps.length === 0) {
            if (empty) empty.style.display = '';
            return;
        }
        if (empty) empty.style.display = 'none';

        // بحث عن ركاب جدد
        var newPs = [];
        ps.forEach(function(p) {
            var key = p.full_name + '|' + p.seat_number + '|' + (p.log_time || '');
            if (!known.has(key)) {
                known.add(key);
                newPs.push(p);
            }
        });

        // لو فيه ركاب جدد (مش أول تحميل) → جرس + سبيتش
        if (newPs.length > 0 && known.size > newPs.length) {
            showBell(newPs[0]);
        }

        // بناء الـ grid
        var html = '';
        ps.forEach(function(p) {
            var isNew = newPs.some(function(np) { return np.full_name === p.full_name && np.seat_number === p.seat_number; });
            var isVis = p.is_visitor || (p.notes && p.notes.indexOf('زائر') >= 0);
            var parts = (p.full_name || '').split(' ');
            var shortName = parts.slice(0, 2).join(' ');

            var photoHtml = p.photo_url
                ? '<img src="' + p.photo_url + '" onerror="this.style.display=\'none\';this.nextElementSibling.style.display=\'flex\'"><div class="ph" style="display:none"><i class="bi bi-person-fill"></i></div>'
                : '<div class="ph"><i class="bi bi-person-fill"></i></div>';
            var tpLabel = isVis ? '<span style="color:#198754">زائر</span>' : (p.subscriber_type || 'مشترك');

            html += '<div class="card' + (isVis ? ' visitor' : '') + (isNew ? ' new' : '') + '">'
                + '<div class="photo">' + photoHtml + '</div>'
                + '<div class="det">'
                + '<div class="nm">' + shortName + '</div>'
                + '<div class="st">كرسي ' + (p.seat_number || '—') + '</div>'
                + '<div class="tp">' + tpLabel + '</div>'
                + '</div></div>';
        });
        grid.innerHTML = html;
    } catch(e) {}
}

load();
setInterval(load, 5000);
</script>
</body>
</html>
