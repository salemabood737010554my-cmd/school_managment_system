# دليل التثبيت والإعداد
## Installation and Setup Guide

---

## المتطلبات الأساسية

قبل البدء، تأكد من توفر المتطلبات التالية:

1. **XAMPP** (أو أي بيئة تطوير PHP محلية)
   - PHP 7.4 أو أحدث
   - MySQL/MariaDB 5.7 أو أحدث
   - Apache مع mod_rewrite مفعل

2. **متصفح ويب حديث**
   - Chrome, Firefox, Safari, أو Edge

3. **محرر نصوص** (اختياري)
   - VS Code, Sublime Text, أو أي محرر آخر

---

## خطوات التثبيت

### الخطوة 1: تحضير البيئة

#### على Windows:
```bash
# 1. حمل وثبت XAMPP من: https://www.apachefriends.org/
# 2. ابدأ تشغيل XAMPP Control Panel
# 3. شغل Apache و MySQL
```

#### على Linux/Mac:
```bash
# تثبيت XAMPP
sudo apt-get install xampp  # على Linux

# أو استخدم Homebrew على Mac
brew install xampp
```

### الخطوة 2: نسخ ملفات النظام

```bash
# انسخ مجلد school_management_system إلى htdocs
# على Windows: C:\xampp\htdocs\
# على Linux/Mac: /opt/lampp/htdocs/ أو /Applications/XAMPP/htdocs/

cp -r school_management_system /path/to/xampp/htdocs/
```

### الخطوة 3: إنشاء قاعدة البيانات

#### الطريقة 1: استخدام phpMyAdmin

1. افتح المتصفح وادخل: `http://localhost/phpmyadmin`
2. انقر على "قواعد البيانات" (Databases)
3. أدخل اسم قاعدة البيانات: `school_management_db`
4. اختر "utf8mb4_unicode_ci" كـ Collation
5. انقر "إنشاء" (Create)
6. اختر قاعدة البيانات الجديدة
7. انقر على تبويب "استيراد" (Import)
8. اختر ملف `db/schema.sql` من مجلد النظام
9. انقر "تنفيذ" (Execute)

#### الطريقة 2: استخدام سطر الأوامر

```bash
# افتح Command Prompt أو Terminal
# انتقل إلى مجلد XAMPP
cd C:\xampp  # على Windows
# أو
cd /opt/lampp  # على Linux

# استخدم MySQL لإنشاء قاعدة البيانات
mysql -u root -p < /path/to/school_management_system/db/schema.sql

# إذا لم تكن هناك كلمة مرور، اترك -p فارغة
mysql -u root < /path/to/school_management_system/db/schema.sql
```

### الخطوة 4: التحقق من إعدادات الاتصال

تأكد من أن ملف `config/database.php` يحتوي على الإعدادات الصحيحة:

```php
define(DB_HOST, localhost);
define(DB_USER, root);
define(DB_PASS, );  // كلمة المرور الافتراضية فارغة
define(DB_NAME, school_management_db);
```

إذا كانت لديك كلمة مرور لـ MySQL، عدّل السطر:
```php
define(DB_PASS, your_password);
```

### الخطوة 5: إعادة تشغيل الخدمات

```bash
# على Windows: استخدم XAMPP Control Panel
# على Linux/Mac:
sudo /opt/lampp/lampp restart
```

### الخطوة 6: الوصول إلى النظام

افتح المتصفح وادخل أحد الروابط التالية:

```
http://localhost/school_management_system/
http://127.0.0.1/school_management_system/
```

---

## تسجيل الدخول

استخدم بيانات الدخول الافتراضية:

### حساب المدير (Administrator)
- **اسم المستخدم**: admin
- **كلمة المرور**: admin123

### حساب المعلم (Teacher)
- **اسم المستخدم**: teacher1
- **كلمة المرور**: teacher123

### حساب الطالب (Student)
- **اسم المستخدم**: student1
- **كلمة المرور**: student123

---

## خطوات الأمان الموصى بها

### 1. تغيير كلمات المرور الافتراضية

بعد تسجيل الدخول الأول:
1. انقر على "الملف الشخصي" (Profile)
2. اختر "تغيير كلمة المرور" (Change Password)
3. أدخل كلمة مرور قوية جديدة

### 2. تأمين قاعدة البيانات

```bash
# قم بتعيين كلمة مرور لحساب root في MySQL
mysql -u root
ALTER USER root@localhost IDENTIFIED BY strong_password;
FLUSH PRIVILEGES;
EXIT;
```

### 3. تعطيل phpMyAdmin (اختياري)

```bash
# أعد تسمية مجلد phpmyadmin
mv /path/to/xampp/htdocs/phpmyadmin /path/to/xampp/htdocs/phpmyadmin_backup
```

### 4. تفعيل HTTPS

استخدم شهادة SSL/TLS للاتصالات الآمنة (موصى به للإنتاج)

---

## استكشاف الأخطاء

### المشكلة: "قاعدة البيانات غير موجودة"

**الحل**:
1. تأكد من تشغيل MySQL
2. تحقق من أن قاعدة البيانات `school_management_db` موجودة
3. تحقق من إعدادات `config/database.php`

```bash
# تحقق من قواعد البيانات الموجودة
mysql -u root -e "SHOW DATABASES;"
```

### المشكلة: "خطأ في الاتصال بقاعدة البيانات"

**الحل**:
1. تأكد من تشغيل خادم MySQL
2. تحقق من اسم المستخدم وكلمة المرور
3. تحقق من أن MySQL يستمع على localhost:3306

```bash
# أعد تشغيل MySQL
# على Windows: استخدم XAMPP Control Panel
# على Linux:
sudo service mysql restart
```

### المشكلة: "صفحة غير موجودة (404)"

**الحل**:
1. تأكد من نسخ المجلد بالكامل إلى htdocs
2. تحقق من أن اسم المجلد صحيح: `school_management_system`
3. تأكد من تشغيل Apache

### المشكلة: "خطأ في الأذونات (Permission Denied)"

**الحل**:
```bash
# على Linux/Mac:
sudo chmod -R 755 /path/to/school_management_system
sudo chown -R www-data:www-data /path/to/school_management_system
```

### المشكلة: "الملفات المرفوعة لا تعمل"

**الحل**:
1. تأكد من وجود مجلد `uploads/`
2. تحقق من أذونات المجلد:
```bash
sudo chmod -R 777 /path/to/school_management_system/uploads
```

---

## الخطوات التالية

بعد التثبيت الناجح:

1. **استكشف النظام**: تصفح جميع الميزات والقوائم
2. **أضف بيانات**: أضف الفصول والمعلمين والطلاب
3. **اختبر الوظائف**: اختبر جميع العمليات الأساسية
4. **قم بالنسخ الاحتياطي**: احفظ نسخة من قاعدة البيانات بانتظام

---

## الدعم والمساعدة

إذا واجهت مشاكل:

1. تحقق من ملفات السجل في مجلد `logs/`
2. اطلع على ملف `README.md` للمزيد من المعلومات
3. تأكد من توافق إصدار PHP و MySQL

---

**آخر تحديث**: نوفمبر 2025
