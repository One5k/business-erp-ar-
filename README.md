# نظام تخطيط موارد المؤسسات (ERP)

[![License](https://img.shields.io/badge/license-MIT-blue.svg)](LICENSE.md)
[![PHP](https://img.shields.io/badge/php-%5E8.0-blueviolet)](https://www.php.net/)
[![Laravel](https://img.shields.io/badge/laravel-%5E9.0-red)](https://laravel.com/)
[![Inertia](https://img.shields.io/badge/inertia-v1.0-blue)](https://inertiajs.com/)

## ملخص

نظام ERP متكامل مبني على Laravel مع واجهة أمامية تعتمد Inertia.js و Vue.js. يهدف النظام إلى توحيد وإدارة العمليات التجارية اليومية: العملاء، المنتجات والمخزون، المبيعات (فواتير، عروض أسعار، POS)، المشتريات والموردين، المصروفات، والمدفوعات، مع لوحة تحكم وتقارير مالية وقابلية إدارة صلاحيات المستخدمين وتسجيل النشاط (audit).

## النطاق والأهداف

-   توفير نظام واحد لإدارة عمليات الشركات الصغيرة والمتوسطة.
-   تقديم واجهة إدارة سهلة وسريعة (SPA عبر Inertia + Vue).
-   دعم تقارير تحليلية ورسوم بيانية لتسهيل اتخاذ القرارات.
-   توفير نظام صلاحيات مرن وآمن لإدارة الوصول.
-   قابلية التوسع لإضافة وحدات مستقبلية (CRM، مشاريع، موارد بشرية).

## الميزات الرئيسية

-   إدارة العملاء (إنشاء، تعديل، سجل تعاملات، أرصدة).
-   إدارة المنتجات والمخزون (أصناف، تسعير، وحدات، تحذير نفاد).
-   الفواتير وعروض الأسعار (تحويل عروض إلى فواتير، حالة الفاتورة).
-   نقاط بيع POS مع إمكانية طباعة إيصالات.
-   إدارة الموردين وطلبات الشراء واستلام المخزون.
-   تسجيل المدفوعات وربطها بالفواتير والمشتريات.
-   تتبع المصروفات وفئات المصروفات.
-   تقارير متعددة: مبيعات، إيرادات، نفقات، أرباح/خسائر، حركة نقدية.
-   رسوم بيانية تفاعلية باستخدام Chart.js.
-   نظام أدوار وصلاحيات باستخدام Spatie Permission.
-   تسجيل الأنشطة والتدقيق باستخدام Spatie Activitylog.
-   إعدادات نظام قابلة للحفظ عبر laravel-settings.
-   دعم تعدد الفروع والعملات (قابل للتفعيل حسب التخصيص).

## المكونات التقنية

-   Backend: Laravel (Eloquent ORM, Migrations, Queues, Events).
-   Frontend: Inertia.js + Vue 3 (مكونات صفحات، routing عبر الخادم).
-   CSS: Tailwind CSS.
-   رسومات و Charts: Chart.js.
-   مسارات JS: Ziggy.
-   مصادقة/أمان: Laravel Sanctum أو Auth القياسي.
-   Build tools: Vite أو Webpack (حسب إعداد المشروع).
-   قواعد بيانات مدعومة: MySQL, PostgreSQL, SQLite (قابل للتخصيص).
-   بيئة التشغيل: PHP 8.0+، Node.js 16+، Composer.

## هيكل المشروع (مهم)

-   app/ — منطق التطبيق و Models و Controllers
-   database/migrations — ترحيلات قاعدة البيانات
-   database/seeders — بيانات تجريبية وأدوار مبدئية
-   resources/js/ — مصادر الواجهة (Pages, Components)
-   resources/views/ — إن وجدت صفحات Blade
-   routes/web.php — تعريف المسارات
-   config/ — إعدادات النظام
-   storage/ — ملفات مرفقات وملفات المستخدمين

## المتطلبات قبل التشغيل

-   PHP 8.0 أو أعلى
-   Composer
-   Node.js + npm
-   خادم قاعدة بيانات (MySQL/Postgres/SQLite)
-   Git

## التثبيت والتشغيل محلياً (خطوات مفصّلة)

1. استنساخ المستودع:

    - git clone <repository-url>
    - cd e:\wpgeeks\htdocs\erp-system

2. تثبيت تبعيات PHP:

    - composer install

3. إعداد ملف البيئة:

    - على Windows CMD:
        - copy .env.example .env
    - على PowerShell / Git Bash:
        - cp .env.example .env
    - ثم افتح `.env` واضبط إعدادات قاعدة البيانات و mail و storage و APP_URL.

4. توليد مفتاح التطبيق:

    - php artisan key:generate

5. إنشاء قاعدة البيانات وتشغيل الترحيلات:

    - php artisan migrate
    - إن أردت بيانات تجريبية: php artisan db:seed

6. تثبيت تبعيات الواجهة وتجميعها:

    - npm install
    - للتطوير: npm run dev
    - للإنتاج: npm run build

7. تشغيل الخادم المحلي:
    - php artisan serve
    - الوصول: http://127.0.0.1:8000

## ملاحظات خاصة بالويندوز

-   استخدم PowerShell أو Git Bash لتشغيل أوامر npm و unix-style.
-   أمر نسخ .env في CMD: copy .env.example .env
-   تأكد من إعداد أذونات مجلد storage و bootstrap/cache:
    -   On Windows: قد تحتاج لتعديل صلاحيات عبر خصائص المجلد.
    -   php artisan storage:link لإنشاء الرابط الرمزي (قد تتطلب حقوق إدارية).

## قاعدة البيانات والهجرات

-   ترحيلات Laravel موجودة داخل database/migrations.
-   لتراجع الترحيلات: php artisan migrate:rollback
-   استخدام soft deletes: مثال ملف الهجرة المفتوح حالياً يضيف عمود deleted_at إلى invoices:
    -   database/migrations/2025_08_31_163448_add_deleted_at_to_invoices_table.php
-   تأكد من عمل seeders للأدوار والمستخدم الإداري الافتراضي.

## التكوين (Environment)

-   إعدادات مهمة في `.env`:
    -   APP_NAME, APP_ENV, APP_DEBUG, APP_URL
    -   DB_CONNECTION, DB_HOST, DB_PORT, DB_DATABASE, DB_USERNAME, DB_PASSWORD
    -   MAIL\_\* إذا أردت إرسال فواتير/إشعارات
    -   CACHE_DRIVER, QUEUE_CONNECTION, SESSION_DRIVER
    -   إعدادات S3 أو ملفات التخزين إن وُجدت

## الأمان وصلاحيات الوصول

-   استخدم Spatie Permission لإدارة الأدوار والأذونات (تحديد من يمكنه CRUD على الموارد).
-   تفعيل Policies و Gate لحماية الموارد على مستوى الـ Models.
-   إيقاف APP_DEBUG في بيئة الإنتاج.
-   استخدام HTTPS، إعداد rate limiting، وتهيئة CORS و CSP حسب الحاجة.

## الاختبارات وجودة الكود

-   تشغيل الاختبارات: php artisan test أو ./vendor/bin/phpunit
-   يفضل تفعيل أدوات تحليل ثابت مثل PHPStan/Psalm و ESLint/Vue Linter لموحدة الواجهة.
-   إضافة اختبارات وحدات وتكاملية للـ Controllers و Models و Policies.

## النسخ الاحتياطي والصيانة

-   مجدولة نسخ احتياطية للقاعدة (mysqldump أو حلول خارجية).
-   حفظ الملفات المرفقة إلى S3 أو تخزين خارجي.
-   مراقبة الأداء: تسجيل استهلاك CPU/Memory و مراقبة بطء الاستعلامات.

## النشر للإنتاج (نقاط أساسية)

-   تجميع أصول الإنتاج: npm run build
-   أوامر الكاش والتهيئة:
    -   php artisan config:cache
    -   php artisan route:cache
    -   php artisan view:cache
-   تنفيذ الترحيلات بعناية: php artisan migrate --force
-   إعداد process manager (مثل Supervisor) للـ queues و Laravel Horizon إن وُجد.
-   استخدام HTTPS و CDN و إعداد نسخ احتياطية دورية.

## النسخ الاحتياطية واسترجاع البيانات

-   جداول حرجة: invoices, payments, products, customers, purchases.
-   سياسات احتفاظ لملفات السجلات وملفات التخزين.
-   خطوات الاستعادة: استعادة dump DB → تشغيل migrations إذا لزم → مزامنة ملفات storage.

## قابلية التوسع والتكامل

-   واجهة API قابلة للإضافة إن أردت تطبيق موبايل أو تكامل مع نظام خارجي.
-   إمكانية إضافة وحدات: محاسبة متقدمة، إدارة موارد بشرية، إدارة مشاريع.
-   دعم تعدد الفروع والعملة واللغات (i18n) قابلة للتفعيل.

## التقارير والتصدير

-   تصدير CSV/PDF/Excel للتقارير (يمكن استخدام maatwebsite/excel و barryvdh/laravel-dompdf).
-   جدولة تقارير يومية أو أسبوعية عبر Laravel Scheduler.

## سجل النشاط (Audit)

-   باستخدام Spatie Activitylog: تسجيل إنشاء/تعديل/حذف للسجلات الحساسة.
-   مفيد للمراجعة والتدقيق ولتتبع الأخطاء.

## مشاكل شائعة وحلول سريعة

-   مشكلة صلاحيات storage: شغل php artisan storage:link وراجع أذونات المجلد.
-   أخطاء الترحيل: تأكد من إعدادات DB في .env وتوافق نسخ MySQL/Postgres.
-   أخطاء بناء الموارد: حذف node_modules وإعادة npm install يمكن أن يحل مشكلات الإعتمادية.

## المساهمة (Contributing)

-   افتح Issue قبل تنفيذ تغييرات كبيرة.
-   اعمل فرع feature/اسم*الميزة أو fix/وصف*المشكلة.
-   ارفع Pull Request مع وصف للتغييرات وخطوات الاختبار.
-   أضف اختبارات حيثما أمكن، والتزم بـ code style للمشروع.

## ملف الترخيص

-   حلّ المشروع مرخّص تحت MIT افتراضيًا (راجع LICENSE.md). غيّره حسب سياسات المشروع.

## قائمة تحقق قبل رفع المستودع إلى GitHub

-   إضافة README.md (هذا الملف).
-   تضمين LICENSE.md.
-   ضبط .gitignore (ex: /vendor, /node_modules, .env).
-   إعداد CONTRIBUTING.md و CODE_OF_CONDUCT.md إن أمكن.
-   إضافة ملف ISSUE_TEMPLATE و PULL_REQUEST_TEMPLATE لتحسين التعاون.

## معلومات التواصل

-   المطوّر : <م.انس طه العامري>
-   مستودع GitHub: <https://github.com/One5k/business-erp-ar-.git>
-   للمشاكل والدعم: افتح Issue على مستودع GitHub أو تواصل عبر البريد: <aannaass2076@gmail.com>

## ختام

هذا الملف يقدم دليلًا متكاملًا ومهنيًا لفهم وتثبيت وتشغيل وتطوير نظام ERP المبني بهذا المشروع. عدِّل الحقول ذات القوسين <> لتخصيصه حسب بياناتك الحقيقية
