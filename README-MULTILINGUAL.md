# نظام التعدد اللغوي (Multilingual) — v9.00

تم إضافة دعم كامل لـ 3 لغات للواجهة: **العربية (ar)** + **English (en)** + **Русский (ru)**.

## المبدأ
- **نصوص الواجهة فقط** تترجم عبر دالة `t('key')`.
- **بيانات المستخدم** (الاسم، الرقم، الهاتف، العنوان) تبقى كما أدخلها المستخدم — حتى لو كانت الواجهة بلغة أخرى.
- مثال: موظف مصري أدخل اسمه بالعربية، يظهر بالعربية حتى لو الواجهة إنجليزية.

## كيف يعمل
1. **كشف اللغة** (بالأولوية):
   - `?lang=xx` في URL
   - `$_SESSION['lang']`
   - Cookie `app_lang`
   - تفضيل المستخدم في `users.lang` أو `subscriber_users.lang`
   - HTTP header `Accept-Language`
   - الافتراضي: `ar`

2. **زر اللغة** في الهيدر (أيقونة + كود اللغة):
   - عند الضغط تظهر قائمة بكل اللغات (مع علم كل لغة)
   - اختيار اللغة يحفظها في: session + cookie + قاعدة البيانات (لو مسجل دخول)

3. **اتجاه الصفحة (dir)**:
   - العربية: `rtl` + Bootstrap RTL
   - الإنجليزية / الروسية: `ltr` + Bootstrap LTR

## ملفات النظام
- `includes/lang.php` — قاموس الترجمة (1700+ مفتاح بـ 3 لغات) + الدوال المساعدة
- `ajax/set_lang.php` — endpoint لتبديل اللغة (AJAX أو redirect)
- `includes/header.php` — زر اللغة + Bootstrap RTL/LTR ديناميكي + `dir`/`lang` ديناميكي
- `includes/footer.php` — كائن `I18N` للجافاسكريبت
- `config.php` — تحميل `lang.php` بعد بدء الجلسة

## الترقية من v8.44
1. ارفع كل الملفات الجديدة (استبدل الملفات القديمة)
2. شغّل `migrate.php` مرة واحدة لإضافة عمود `lang` لـ `users` و `subscriber_users`
3. المنصة جاهزة — اللغة الافتراضية هي العربية

## إضافة لغة جديدة
1. أضف اللغة في `$GLOBALS['APP_LANGS']` في `includes/lang.php`:
   ```php
   'fr' => array('name' => 'Français', 'english' => 'French', 'flag' => '🇫🇷', 'dir' => 'ltr', 'short' => 'FR'),
   ```
2. أضف ترجماتها لكل مفتاح في قاموس `_load_translations()` (يمكن تركها فارغة، ست fall back للعربية).

## التحقق
- كل صفحة تحتوي `<html lang="<?= htmlspecialchars(current_lang()) ?>" dir="<?= is_rtl() ? 'rtl' : 'ltr' ?>">`
- كل نص ثابت يظهر عبر `<?= t('key') ?>`
- كل نص JS يظهر عبر `I18N.key` (مُعرّف في `includes/footer.php`)
