# منصة النقل الجامعي - University Transportation ERP

## الإصدار: v3.0 (النسخة الكاملة - يونيو 2026)

### نظرة عامة
منصة Multi-Tenant كاملة لإدارة النقل الجامعي - تعمل على InfinityFree بـ PHP Native + MySQL + Bootstrap 5 RTL.

### الجديد في v3.0
- **قراءة ملفات Excel (.xlsx) بدون مكتبة خارجية** عبر `includes/SimpleXLSX.php` (ZipArchive + SimpleXML)
- **مطابقة أعمدة ملف الإكسيل المصري بالكامل**: كود الاشتراك، الاسم، النوع، الجنس، الجهة، الهاتف، الخط، نقطة الركوب، نوع الاشتراك، قيمة الاشتراك، تاريخ البداية، تاريخ النهاية، الأيام المتبقية، الحالة، الرقم القومي
- **ربط الأعمدة غير المعروفة بالحقول المخصصة** تلقائياً
- **تحديث تلقائي للمشتركين الموجودين** (upsert) بالاعتماد على الرقم القومي أو الهاتف
- **إدارة جامعات احترافية**: بحث + Pagination + إدارة موظفين + ربط شركات + بيانات المدير والاعتماد
- **إدارة شركات احترافية**: بحث + Pagination + تبويبات للسائقين/الباصات/المشرفين/الموظفين + سجل تجاري + رأس مال
- **قائمة مشتركين محسّنة**: عرض كل أعمدة ملف الإكسيل + فلاتر متعددة + تصدير CSV + صفحة تفاصيل
- **دخول محسّن**: البحث برقم الهاتف في username AND phone + إصلاح الأخطاء
- **Sidebar كامل**: الجامعات والشركات مرئية لكل المستخدمين المخولين
- **تحسينات UI**: animations بسيطة (fadeIn, slideIn, hover effects) بدون تغيير التصميم
- **ALTER TABLE آمن**: ترقية قاعدة البيانات من v2.2 بدون فقدان البيانات

---

## 🚀 خطوات التثبيت (3 دقائق)

1. **ارفع كل الملفات** إلى مجلد `htdocs` في InfinityFree عبر FTP أو File Manager
2. افتح المتصفح: `https://yoursite.infinityfreeapp.com/setup.php`
3. اتبع 2 خطوات فقط:
   - **الخطوة 1:** بيانات قاعدة البيانات (موجودة مسبقاً: `sql103.infinityfree.com` / `if0_42191904_bus` / `if0_42191904` / `LdpnZo3RFV`)
   - **الخطوة 2:** بيانات المدير العام (اسم + تليفون + كلمة مرور)
4. سيقوم الـ setup تلقائياً بـ:
   - إنشاء `config_generated.php`
   - زرع 41 جدول في القاعدة
   - إنشاء حساب المدير
5. **احذف `setup.php`** بعد التثبيت (للأمان)

---

## 🎯 الميزات الكاملة

### 1. نظام المشتركين الذكي
- **اسم المستخدم = رقم التليفون** في كل النظام
- **الساين أب:** اختيار الجامعة فقط (الشركة تُختار أثناء التفعيل)
- **التفعيل:** الموظف يراجع الطلب ويختار الشركة من dropdown
- **رقم مشترك 14 رقم** بالصيغة: `AA BB G MM XXXXXXX`
  - AA = كود الجامعة (2)
  - BB = كود الشركة (2)
  - G = الجنس (1) ذكر=1, أنثى=2
  - MM = شهر الميلاد (2)
  - XXXXXXX = تسلسلي (7)
- **بطاقة مشترك احترافية:** صورة + QR ديناميكي + Barcode + لون أمني يومي + كود تحقق متغير + Badge متحرك

### 2. تسجيل الدخول بـ 4 تبويبات (employee/subscriber/admin/driver)
- **Single Active Session** - جلسة واحدة نشطة
- **Device Fingerprint** - بصمة الجهاز
- **تسجيل IP + المتصفح + الجهاز**
- **2FA اختياري** (TOTP - متوافق مع Google Authenticator)
- **إجبار تغيير كلمة المرور** بعد التفعيل

### 3. 9 أدوار مستخدمين (مع عزل بيانات Multi-Tenant)
1. Super Admin
2. Platform Employee
3. University Manager
4. University Employee
5. Transport Company Manager
6. Company Employee
7. Bus Supervisor
8. Driver
9. Subscriber

### 4. الإدارة الكاملة
- **الجامعات** (إضافة/تعديل/حذف + كود رقمين + ربط بالشركات)
- **الشركات** (إضافة/تعديل/حذف + كود رقمين + ربط بالجامعات)
- **المستخدمين** (كل الأدوار + صلاحيات)
- **المحطات** (محطات الصعود)
- **المسارات** (ذهاب/عودة + محطات مرتبة)
- **الباصات** (لوحة + سعة + سائق + مشرف)
- **السائقين** + **المشرفين**
- **الرحلات** (مجدولة/جارية/مكتملة/ملغاة)
- **سجلات الركوب** (1 ذهاب + 1 عودة يومياً - مُطبق بقيد فريد)
- **الاشتراكات** (شهري/نصف سنوي/سنوي + تجديد/تجميد/إلغاء)
- **أنواع الاشتراك** (قابلة للتعديل)
- **الزوار** (مع OCR بيانات + موافقات)
- **الرحلات الإضافية** (طلب → موافقة شركة + موافقة جامعة)
- **الحضور** (تسجيل دخول/خروج)

### 5. تطبيقات السائق والمشرف
- **driver/scanner.php** - مسح QR / بحث مشترك / تسجيل ركوب
- **supervisor/scanner.php** - نفس الصلاحيات + تأكيد العمليات

### 6. السجلات والمراجعة
- **audit_logs** - تسجيل كل العمليات (من/ماذا/متى/IP/جهاز)
- **login_logs** - سجلات الدخول (نجاح/فشل/قفل/انتهاء)
- **activity_logs** - النشاط العام

### 7. الأرشفة التلقائية
- **trip_logs_archive** - أرشيف سجلات الرحلات
- **visitor_logs_archive** - أرشيف سجلات الزوار
- **attendance_archive** - أرشيف الحضور
- نقل السجلات القديمة (>90 يوم) بضغطة زر

### 8. الحقول المخصصة (Custom Fields)
- إضافة حقول لأي كيان (مشترك، سائق، باص، ...)
- **تعديل أسماء الحقول** من لوحة التحكم
- أنواع متعددة (text/number/date/select/checkbox/file/...)

### 9. الاستيراد الذكي (Smart Import)
- **مطابقة بالأسماء** وليس بالترتيب
- **دعم عربي وإنجليزي** تلقائياً
- Mapping UI كامل + معاينة
- 3 أوضاع: insert / update / upsert
- Batch processing + Progress

### 10. مركز النسخ الاحتياطي (Backup Center)
- تنسيقات: **SQL / CSV / JSON**
- نسخ انتقائي للجداول
- **Emergency Backup** بضغطة زر
- استعادة كاملة من SQL
- سجل كامل في `backup_logs`

### 11. تكامل Google Sheets
- تصدير جداول كـ CSV
- استيراد عبر Smart Import
- إعدادات OAuth للتكامل المتقدم

### 12. طابور المزامنة (Sync Queue)
- عرض كل مهام الاستيراد/التصدير/النسخ
- شريط تقدم لكل مهمة
- إلغاء / إعادة محاولة / حذف

### 13. الإعدادات الكاملة
- اسم المنصة + شعار + Favicon + ألوان (ديناميكي من قاعدة البيانات)
- أرقام تواصل + واتساب + إيميل + سوشيال
- سياسة الخصوصية + شروط الاستخدام
- إعدادات الأمان (Single Session, Max Attempts, Lockout)
- إعدادات Cloudinary لكل جامعة

### 14. التقارير
- تقارير الجامعات
- تقارير الشركات
- تقارير الرحلات (7 أيام)
- إحصائيات مباشرة (Dashboard خفيف وسريع)

---

## 📁 بنية الملفات

```
├── config.php                # الإعدادات + ثوابت + اتصال PDO
├── config_generated.php      # مُنشأ بواسطة setup.php (بيانات القاعدة)
├── database.sql              # مخطط كامل (41 جدول)
├── setup.php                 # معالج التثبيت التفاعلي
├── install.php               # يعيد لـ setup.php
├── index.php                 # الصفحة الرئيسية (تصميم احترافي + أنيميشن)
├── login.php                 # تسجيل دخول بـ 4 تبويبات
├── signup.php                # طلب اشتراك (الجامعة فقط)
├── activate.php              # تفعيل المشتركين
├── dashboard.php             # لوحة التحكم
├── print_card.php            # كارت المشترك (لون أمني + QR ديناميكي)
├── profile.php               # الملف الشخصي + 2FA + تغيير كلمة المرور
├── logout.php
├── visitors.php              # الزوار
├── extra_trips.php           # الرحلات الإضافية
├── reports.php               # التقارير
├── audit_logs.php            # سجلات المراجعة
├── login_logs.php            # سجلات الدخول
├── custom_fields.php         # الحقول المخصصة
├── smart_import.php          # الاستيراد الذكي
├── backup_center.php         # مركز النسخ الاحتياطي
├── sync_queue.php            # طابور المزامنة
├── google_sheets.php         # تكامل Google Sheets
├── subscription_types.php    # أنواع الاشتراك
├── download_backup.php       # تحميل النسخ
├── .htaccess                 # حماية الملفات
│
├── includes/
│   ├── functions.php         # دوال (توليد رقم 14، 2FA، device fingerprint، daily code، QR، جلسات، صلاحيات)
│   ├── header.php            # هيدر + سايدبار كامل
│   └── footer.php            # تذييل + Toast notifications
│
├── ajax/                     # AJAX handlers
│   ├── get_companies.php
│   ├── gsheets_export.php
│   ├── save_settings.php
│   ├── crud_driver.php
│   └── crud_bus.php
│
├── admin/                    # صفحات المدير
│   ├── universities.php      # الجامعات
│   ├── companies.php         # الشركات + ربط بالجامعات
│   ├── users.php             # المستخدمين
│   ├── cloudinary.php        # إعدادات Cloudinary
│   ├── system_settings.php   # إعدادات النظام
│   ├── permissions.php       # إدارة الصلاحيات
│   ├── announcements.php     # الإعلانات
│   └── archive.php           # الأرشفة
│
├── subscribers/list.php      # قائمة المشتركين
├── drivers/list.php          # قائمة السائقين
├── supervisors/list.php      # قائمة المشرفين
├── buses/list.php            # قائمة الباصات
├── routes/list.php           # قائمة المسارات
├── stations/list.php         # قائمة المحطات
├── trips/list.php            # قائمة الرحلات
├── trip_logs/list.php        # سجلات الركوب
├── attendance/list.php       # الحضور
├── subscriptions/list.php    # الاشتراكات
│
├── subscriber/dashboard.php  # لوحة المشترك
├── driver/scanner.php        # مسح السائق
├── supervisor/scanner.php    # مسح المشرف
│
├── backup/                   # النسخ الاحتياطية (محمي)
├── uploads/                  # الرفع (محمي - لا تنفيذ PHP)
└── assets/
    ├── css/style.css         # ستايل كامل + أنيميشن
    ├── js/main.js            # Toast + AJAX + Live Search + Animations
    └── templates/            # قوالب CSV للاستيراد
```

---

## 🗄️ قاعدة البيانات (41 جدول)

settings, system_settings, roles, permissions, role_permissions, universities, companies, university_company_links, cloudinary_accounts, users, subscription_requests, subscribers, subscriber_profiles, subscription_types, subscriptions, drivers, supervisors, buses, routes, stations, route_stations, trips, trip_logs, trip_logs_archive, attendance_logs, attendance_archive, active_sessions, sessions (توافق), login_logs, audit_logs, activity_logs, visitor_requests, visitor_logs_archive, extra_trip_requests, notifications, announcements, payments, fines, complaints, reports, custom_fields, custom_field_values, sync_queue, backup_logs, import_mappings

كل الجداول بها:
- ✅ Indexes على حقول البحث
- ✅ Foreign Keys
- ✅ Unique Keys
- ✅ Composite Indexes للجداول الكبيرة

---

## 🔒 الأمان

- ✅ Single Active Session (قابل للتعطيل من الإعدادات)
- ✅ Device Fingerprint
- ✅ تسجيل IP + المتصفح + الجهاز
- ✅ 2FA (TOTP - متوافق Google Authenticator)
- ✅ CSRF tokens
- ✅ PDO Prepared Statements (منع SQL injection)
- ✅ htmlspecialchars (منع XSS)
- ✅ كلمات مرور بـ bcrypt
- ✅ إجبار تغيير كلمة المرور
- ✅ مجلدات محمية بـ .htaccess
- ✅ Audit Logs شاملة

---

## ⚡ تحسينات InfinityFree

- ✅ Pagination (25 سجل/صفحة)
- ✅ Batch Processing للاستيراد/التصدير
- ✅ Progress Bar لكل العمليات الطويلة
- ✅ AJAX للبحث والفلترة بدون reload
- ✅ استعلامات محسّنة بـ Indexes
- ✅ لا Laravel / لا Composer / لا SSH
- ✅ لا Redis / لا Memcached / لا WebSocket

---

## 📞 الدعم
- راجع `php_error.log` للأخطاء
- استخدم `setup.php?force=1` لإعادة التثبيت
