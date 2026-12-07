# نارسس هب (Narcissus Hub) — المرحلة الأولى

نظام وسيط لفندق نارسس: حجز من الموقع لكل المرافق، وحجز مؤقت يمنع البيع المزدوج، ودفع عبر المحافظ اليمنية برقم العملية مع مراجعة المحاسب، ورسائل SMS للزائر، ولوحة إدارة بالأدوار، وربط نصف آلي مع eZee FrontDesk.

المخطط الكامل: https://claude.ai/artifact/HtVWy6gRxLvstELEKYR2RV

## الموقع + الحجز في مشروع واحد

موقع الفندق narcissussanaa.net (صفحات HTML ثابتة) صار داخل `public/`، ونظام الحجز والدفع والرسائل يعمل معه في نفس المشروع:

| الرابط | ما هو |
| --- | --- |
| `/` و`/rooms/` و`/chalets/` ... | صفحات الموقع كما هي (يخدمها Apache/LiteSpeed مباشرة بدون PHP) |
| `/booking` | صفحة الحجز الجديدة بتصميم الموقع: سعر وتوفر فوري، حجز مؤقت، دفع بالمحفظة برقم العملية |
| `/admin` | لوحة الإدارة |

- كل أزرار «احجز الآن» في الموقع وشريط الحجز السريع في الرئيسية تفتح `/booking` وتملأ النوع والتواريخ تلقائياً.
- الرابط القديم `/booking/` يُحوَّل إلى `/booking`، وروابط ووردبريس القديمة محفوظة في `public/.htaccess`.
- لتعديل نص في الموقع: عدّل ملف `public/<الصفحة>/index.html`. رأس وتذييل صفحة الحجز في `resources/views/site/`.


| الجزء | المسار |
| --- | --- |
| صفحة الحجز للزائر | `/booking` |
| واجهة API للموقع | `GET /api/facilities` · `GET /api/quote` · `POST /api/bookings` · `GET /api/bookings/{code}` · `POST /api/bookings/{code}/payments` |
| لوحة الإدارة | `/admin` (الحجوزات، مراجعة الدفع، المرافق والأسعار، المحافظ، المستخدمون، سجل الرسائل) |
| المهام المجدولة | إلغاء الحجوزات غير المدفوعة بعد المهلة (كل دقيقة) · تذكير الوصول والخروج (كل 15 دقيقة) |

### مسار الحجز
1. الزائر يختار المرفق والتاريخ فيرى السعر والتوفر.
2. يُحجز المكان مؤقتاً (`BOOKING_HOLD_MINUTES`، افتراضياً 30 دقيقة) وتصله SMS بأرقام التاجر.
3. يحوّل ويُدخل رقم العملية. رقم العملية لا يُقبل مرتين لنفس المحفظة.
4. المحاسب يطابق العملية مع كشف المحفظة ويؤكد أو يرفض من `/admin/payments`.
5. عند اكتمال المبلغ المطلوب يُؤكَّد الحجز وتصل الزائرَ رسالة ترحيب.
6. الاستقبال يُدخل الحجز في eZee ويكتب رقم eZee في صفحة الحجز (فلتر "بانتظار الإدخال").

### الأدوار
| الدور | الصلاحيات |
| --- | --- |
| المدير العام `admin` | كل شيء |
| المحاسب `accountant` | مراجعة الدفع + عرض الحجوزات |
| الاستقبال `reception` | عرض الحجوزات، ربط رقم eZee، الإلغاء |
| مدير مرفق `manager` | عرض الحجوزات، ربط رقم eZee، الإلغاء |

مدير ← مشرف ← عامل وتطبيق الطاقم في المرحلة الثانية.

## التجربة المجانية قبل النشر (GitHub Codespaces)

1. من صفحة المستودع: زر **Code** ← تبويب **Codespaces** ← **Create codespace on main**.
2. انتظر حتى ينتهي الإعداد (بضع دقائق أول مرة): يثبّت المكتبات وينشئ قاعدة بيانات تجريبية بأسعار ومحافظ وهمية.
3. يفتح الموقع تلقائياً على المنفذ 8000 (أو من تبويب **Ports**).
   - الموقع: `/` · صفحة الحجز: `/booking`
   - اللوحة: `/admin` · المدير `admin@narcissussanaa.net` · المحاسب `accountant@demo.test` · الاستقبال `reception@demo.test` · كلمة المرور لكلها `demo12345`
4. رسائل SMS لا تُرسل فعلياً في التجربة: تظهر في `/admin/sms`.
5. أوقف الـ Codespace بعد التجربة حتى لا يستهلك ساعاتك المجانية.

لإعادة البيانات التجريبية من الصفر: `bash scripts/demo-setup.sh`

## التشغيل محلياً

```bash
composer install
cp .env.example .env
php artisan key:generate
touch database/database.sqlite
# ضع ADMIN_PASSWORD في .env
php artisan migrate --seed
php artisan serve
php artisan test
```

## النشر على Hostinger (الاستضافة المشتركة تكفي للمرحلة الأولى)

1. أنشئ قاعدة بيانات MySQL من hPanel، وخذ نسخة احتياطية من `public_html` الحالي.
2. ارفع المشروع خارج `public_html`، واجعل جذر النطاق يشير إلى مجلد `public` (أو اربط `public_html` بـ `public`). للتجربة أولاً يمكن استخدام نطاق فرعي مثل `test.narcissussanaa.net`.
3. عبر SSH: `composer install --no-dev --optimize-autoloader`، ثم انسخ `.env.example` إلى `.env` واضبط:
   `APP_ENV=production`، `APP_DEBUG=false`، `APP_URL`، `DB_CONNECTION=mysql` وبيانات القاعدة، `ADMIN_PASSWORD`.
4. `php artisan key:generate && php artisan migrate --force --seed && php artisan config:cache && php artisan route:cache && php artisan view:cache`
5. من hPanel > Cron Jobs أضف (كل دقيقة):
   `cd /home/USER/narcissus-hub && php artisan schedule:run >> /dev/null 2>&1`
6. ادخل `/admin`، وضع الأسعار الحقيقية وأرقام التاجر لكل محفظة، ثم فعّل المرافق والمحافظ.

## ربط مزوّد SMS

### المزوّد المربوط الآن: SMS.to
1. أنشئ حساباً في https://sms.to (يعطي رصيداً تجريبياً مجانياً) وانسخ مفتاح API من لوحته.
2. في `.env`: `SMS_DRIVER=smsto` و`SMSTO_API_KEY=<المفتاح>` و`SMS_SENDER=NARCISS` (11 حرفاً لاتينياً كحد أقصى، ويحتاج موافقة المزوّد لليمن).
3. `php artisan config:clear`، ثم من `/admin/sms` أرسل رسالة تجريبية لجوالك.

في Codespaces: من إعدادات حسابك في GitHub ← Codespaces ← Secrets أضف `SMS_DRIVER` بقيمة `smsto` و`SMSTO_API_KEY`، واسمح بهما لهذا المستودع، ثم أعد تشغيل الـ Codespace. لا تكتب المفتاح في أي ملف يُرفع إلى GitHub.

### مزوّد يمني محلي لاحقاً (بدون تعديل كود)
عند اختيار المزوّد، ضع في `.env`:
`SMS_DRIVER=http`، و`SMS_URL`، وبيانات الدخول، وأسماء الحقول كما في وثائق المزوّد (`SMS_FIELD_*`)، و`SMS_SUCCESS_CONTAINS` إن كان المزوّد يرجع نصاً عند النجاح.
كل رسالة تُسجَّل في `/admin/sms` مع رد المزوّد.

## إضافة التحقق الآلي لمحفظة

1. أنشئ `app/Services/Wallets/JaibAdapter.php` يطبّق `WalletAdapter::checkTransaction()` حسب وثائق التاجر من المحفظة، ويُرجع `VerificationResult::verified($amount)` أو `rejected($reason)`.
2. أضفه في `WalletRegistry::ADAPTERS` باسم `jaib`.
3. من `/admin/wallets` غيّر طريقة التحقق للمحفظة إلى `jaib`.
لن تحتاج أي تعديل آخر؛ إن لم تجد الواجهة العملية تبقى المراجعة اليدوية.
