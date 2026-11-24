# 📘 دليل التركيب عند الزبون

دليل خطوة بخطوة لتركيب منظومة تأجير السيارات على كمبيوتر مكتب تأجير (Windows).
⏱️ الوقت المتوقع: **45–60 دقيقة**.

---

## 🔴 القواعد الذهبية (احفظها قبل أي شيء)

1. **لا تشغّل أبدًا** عند الزبون: `migrate:fresh` أو `migrate:refresh` أو `db:wipe` أو `db:seed` (تمسح أو تخلط البيانات).
2. **خذ نسخة احتياطية قبل أي تحديث:** `php artisan backup:run`
3. **`APP_DEBUG=false`** دائمًا عند الزبون، وكلمات مرور قوية لكل الحسابات.
4. لا تنسخ ملف `.env` من جهازك. كل زبون له `.env` و `APP_KEY` خاص به.

---

## 🧰 ما تحتاجه معك

| الشيء | ملاحظة |
|---|---|
| فلاشة فيها: XAMPP (PHP 8.3+) + **حزمة التركيب** | الحزمة تطلعها من جهازك بـ `make-release.bat v1.0.0` (شوف تحت) |
| بيانات الشركة | الاسم، الهاتف، العنوان، الشعار (PNG)، بنود العقد |
| أسماء وإيميلات الموظفين | لإنشاء حساباتهم |

### 📦 تجهيز حزمة التركيب (على جهازك، الليلة اللي قبل)
```bat
cd C:\projects\car-rental
git status
git tag v1.0.0
make-release.bat v1.0.0
```
يطلع `C:\projects\releases\car-rental-v1.0.0.zip`: نسخة نظيفة **من غير بياناتك ولا `.env` ولا الصور**، وفيها `vendor` و `public/build` جاهزين (ما تحتاجش Composer ولا Node عند الزبون).
السكربت يرفض لو فيه تعديلات مش محفوظة أو تيستات فاشلة. عند الزبون: فك الضغط في `C:\car-rental` وكمّل من الخطوة 2.

### 📋 نصائح للزبون (يشتريها هو)
- **UPS** (بطارية احتياطية): ضروري جدًا بسبب انقطاع الكهرباء.
- **فلاشة أو هارد خارجي** للنسخة الاحتياطية الثانية (أو مجلد Google Drive).
- **طابعة** للعقود.

---

## 1️⃣ تركيب XAMPP وتشغيل MySQL كخدمة

1. ثبّت XAMPP في `C:\xampp`.
2. افتح **XAMPP Control Panel كمسؤول** (كليك يمين ← Run as administrator).
3. علّم مربع **Svc** جنب **MySQL** و **Apache** ← يصيروا **خدمات** تشتغل مع Windows تلقائيًا.
4. اضغط **Start** للاثنين.

> بدون الخطوة 3، المنظومة والنسخ الاحتياطي ما يخدموش إلا لما حد يفتح XAMPP.

## 2️⃣ نسخ المشروع

فك ضغط **حزمة التركيب** (`car-rental-v1.0.0.zip`) في: `C:\car-rental`

ثم في CMD:

```bat
cd C:\car-rental
copy .env.example .env
php artisan key:generate
```

> الحزمة فيها `vendor` و `public/build` جاهزين، فما تحتاجش `composer install` ولا `npm` عند الزبون.
> لو نسخت المشروع يدويًا بدل الحزمة: شغّل `composer install --no-dev --optimize-autoloader` قبلهم.

## 3️⃣ إعداد ملف `.env`

افتح `C:\car-rental\.env` وعدّل:

```dotenv
APP_NAME="منظومة تأجير السيارات"
APP_ENV=production
APP_DEBUG=false
APP_URL=http://localhost
LOG_LEVEL=warning

SESSION_ENCRYPT=true
SESSION_LIFETIME=120

APP_LOCALE=ar
APP_FALLBACK_LOCALE=en
APP_FAKER_LOCALE=ar_SA

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=car_rental
DB_USERNAME=root
DB_PASSWORD=

# مكان النسخة الثانية (فلاشة أو Google Drive). اتركه فارغًا إن لم يوجد
BACKUP_COPY_PATH="E:\CarRentalBackups"
```

> بيانات الشركة (الاسم، الشعار...) **لا تُكتب هنا**، تُضبط من صفحة **الإعدادات** داخل المنظومة.

## 4️⃣ قاعدة البيانات

```bat
C:\xampp\mysql\bin\mysql -u root -e "CREATE DATABASE car_rental CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci"
php artisan migrate --force
php artisan storage:link
php artisan app:create-admin
```

الأمر الأخير يسألك عن **اسم المدير وإيميله وكلمة المرور**. استعمل كلمة مرور قوية وسلّمها لصاحب الشركة.

## 5️⃣ ربط Apache بالمنظومة

افتح `C:\xampp\apache\conf\extra\httpd-vhosts.conf` وأضف في آخره:

```apache
<VirtualHost *:80>
    DocumentRoot "C:/car-rental/public"
    <Directory "C:/car-rental/public">
        Options -Indexes
        AllowOverride All
        Require all granted
    </Directory>
</VirtualHost>
```

**تقوية Apache:** في `C:\xampp\apache\conf\httpd.conf` تأكد من السطرين (أضفهم لو مش موجودين):

```apache
ServerTokens Prod
ServerSignature Off
```

وفي `C:\xampp\php\php.ini` غيّر `expose_php = On` إلى `expose_php = Off`.

> 🔒 **phpMyAdmin:** امنعه من أجهزة الشبكة. في `C:\xampp\apache\conf\extra\httpd-xampp.conf` داخل قسم `phpmyadmin` خلّي `Require local`.
> وحط كلمة سر لمستخدم MySQL `root` (وعدّل `DB_PASSWORD` في `.env` بنفسها).

أعد تشغيل Apache من XAMPP (Stop ثم Start)، وافتح المتصفح على: **http://localhost** ✅

> لو أجهزة أخرى في المكتب تستعمل المنظومة: افتحها من **http://عنوان-IP-الجهاز** (مثلًا `http://192.168.1.10`).

## 6️⃣ تسريع المنظومة

```bat
php artisan optimize
```

> ⚠️ بعد أي تعديل في `.env` لاحقًا، أعد تشغيل هذا الأمر.

## 7️⃣ النسخ الاحتياطي التلقائي

1. لو المشروع ليس في `C:\car-rental`، تأكد أن مسار PHP في `backup.bat` صحيح (`C:\xampp\php\php.exe`).
2. **دبل كليك** على `install-backup.bat` ← يظهر: `OK: Daily backup task created (14:00).`
3. جرّب فورًا:

```bat
php artisan backup:run
```

يجب أن يظهر سطر أخضر، وملف جديد في `storage\app\backups`.

> 📷 **صور فحص السيارات** محفوظة في `storage\app\private\inspections` (مش في قاعدة البيانات).
> لو `BACKUP_COPY_PATH` مضبوط، النسخ اليومي ينسخ الصور الجديدة تلقائيًا إلى `BACKUP_COPY_PATH\files`.
> عند نقل المنظومة لجهاز جديد: انسخ مجلد `storage\app` كامل مع قاعدة البيانات.

## 8️⃣ الإعداد داخل المنظومة (مع صاحب الشركة)

1. سجّل الدخول بحساب المدير.
2. **الإعدادات:** اسم الشركة، الهاتف، العنوان، العملة، **الشعار**، وبنود العقد ← حفظ.
3. **المستخدمون:** أنشئ حسابًا لكل موظف (دور: موظف).
4. **السيارات:** أدخل سيارات الشركة.
5. اطبع **عقدًا تجريبيًا** وتأكد من شكله.

---

## 🔒 فحص الأمان (إلزامي قبل التسليم)

```bat
php artisan app:security-check
```

يفحص: وضع التشغيل، التصحيح، كلمات السر التجريبية، الحسابات التجريبية، النسخ الاحتياطي، HTTPS، والملفات.
**لازم ما يطلعش ولا ✘ أحمر.** الـ ⚠ الصفراء ملاحظات (مثلًا HTTPS مش ضروري لو المنظومة على شبكة المكتب بس).

### 🌐 لو المنظومة حتنفتح من برا المكتب (إنترنت)
HTTPS **إلزامي**: استعمل استضافة فيها شهادة SSL مجانية (Let's Encrypt)، وفي `.env`:

```dotenv
APP_URL=https://اسم-الموقع
SESSION_SECURE_COOKIE=true
```

### 🛡️ الحماية الموجودة في المنظومة (للشرح للزبون)
- قفل الحساب 5 دقايق بعد 5 محاولات دخول غلط، وكل محاولة تتسجّل.
- كلمات السر: 10 أحرف (كبير، صغير، رقم، رمز)، والمشهورة ممنوعة.
- كلمة مرور الموظف الجديد مؤقتة ويغيّرها بنفسه أول دخول.
- إيقاف موظف أو تغيير كلمة سره يطلعه فورًا من كل الأجهزة.
- الخروج التلقائي بعد ساعتين بدون استعمال.
- صور الفحص في مجلد خاص ما ينفتحش إلا بتسجيل دخول.
- التصدير للمدير بس، وكل عملية تتسجّل في سجل العمليات.
- رؤوس أمان (CSP، منع فتح المنظومة داخل موقع ثاني، ...).

---

## ✅ قائمة الفحص قبل المغادرة

- [ ] المنظومة تفتح من `http://localhost` بعد **إعادة تشغيل الجهاز** (MySQL و Apache كخدمات).
- [ ] `php artisan app:security-check` ما فيه ولا ✘.
- [ ] `APP_DEBUG=false` في `.env`.
- [ ] كلمة سر لـ MySQL root، و phpMyAdmin محلي بس.
- [ ] الشعار واسم الشركة ظاهرين في الشريط العلوي والعقد.
- [ ] نسخة احتياطية تجريبية نجحت، ومهمة النسخ اليومي موجودة.
- [ ] حساب لكل موظف، وصاحب الشركة يعرف كلمة مرور المدير.
- [ ] الطابعة تطبع العقد في صفحة A4 واحدة.
- [ ] الـ UPS موصول.

---

## ♻️ استرجاع نسخة احتياطية (عند الكوارث)

> ⚠️ هذا يستبدل كل البيانات الحالية بالنسخة. تأكد من اختيار الملف الصحيح.

```bat
cd C:\car-rental
php artisan backup:run
C:\xampp\mysql\bin\mysql -u root car_rental < storage\app\backups\backup-YYYY-MM-DD_HHMMSS.sql
php artisan cache:clear
```

(الأمر الأول يأخذ نسخة من الوضع الحالي قبل الاسترجاع، احتياطًا.)

## 🔄 تحديث المنظومة لنسخة جديدة

```bat
cd C:\car-rental
php artisan backup:run
php artisan down
:: انسخ ملفات النسخة الجديدة فوق القديمة (ما عدا .env و storage)
composer install --no-dev --optimize-autoloader
php artisan migrate --force
php artisan optimize
php artisan up
```

## 🆘 مشاكل شائعة

| المشكلة | الحل |
|---|---|
| صفحة بيضاء أو خطأ 500 | راجع `storage\logs\laravel.log` |
| الشعار لا يظهر | `php artisan storage:link` |
| التعديلات في `.env` لا تظهر | `php artisan optimize` |
| MySQL لا يشتغل بعد انقطاع الكهرباء | لا تحذف شيئًا! خذ نسخة من مجلد `C:\xampp\mysql\data` أولًا، ثم اطلب الدعم |
