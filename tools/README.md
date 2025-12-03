# 🛠️ مجلد الأدوات والاختبارات

هذا المجلد يحتوي على جميع الأدوات المساعدة والاختبارات المنظمة للنظام.

## 📂 هيكل المجلدات المنظم:

```
tools/
├── 📁 sessions/          # أدوات إدارة الجلسات
├── 📁 jwt/              # أدوات اختبار JWT  
├── 📁 system/           # أدوات مراقبة النظام
├── 📁 reports/          # التقارير والتحليلات
├── 🌐 index.html        # واجهة الأدوات
├── 🚀 run_all_checks.php # تشغيل جميع الفحوصات
├── 🧹 cleanup_old_files.php # تنظيف الملفات القديمة
└── 📋 README.md         # هذا الملف
```

---

## 👥 أدوات الجلسات (sessions/)

### `monitor_sessions.php`
- **الوظيفة:** مراقبة الجلسات النشطة والمنتهية في الوقت الفعلي
- **المعلومات:** عدد الجلسات، الوقت المتبقي، IP، User Agent
- **الاستخدام:** `php tools/sessions/monitor_sessions.php`

### `cleanup_sessions.php`  
- **الوظيفة:** تنظيف الجلسات المنتهية وملفاتها
- **المميزات:** حذف من قاعدة البيانات + ملفات النظام + JWT blacklist
- **الاستخدام:** `php tools/sessions/cleanup_sessions.php`

---

## 🔐 أدوات JWT (jwt/)

### `jwt_test.php`
- **الوظيفة:** اختبار شامل لجميع وظائف JWT داخلياً
- **الاختبارات:** إنشاء، فك تشفير، تجديد، إلغاء، انتهاء صلاحية
- **الاستخدام:** `php tools/jwt/jwt_test.php`

### `jwt_api_test.php`
- **الوظيفة:** اختبار JWT عبر مسارات API الفعلية
- **المسارات:** /api/login, /api/me, /api/refresh, /api/logout
- **الاستخدام:** `php tools/jwt/jwt_api_test.php`

---

## ⚙️ أدوات النظام (system/)

### `health_check.php`
- **الوظيفة:** فحص سريع لصحة النظام
- **الفحوصات:** قاعدة البيانات، الجلسات، JWT، السجلات، المساحة
- **الاستخدام:** `php tools/system/health_check.php`

### `system_status.php`
- **الوظيفة:** تقرير مفصل عن حالة جميع مكونات النظام
- **التفاصيل:** إحصائيات شاملة، توصيات، تحليل الأخطاء
- **الاستخدام:** `php tools/system/system_status.php`

---

## 📊 التقارير (reports/)

### `session_analysis.md`
- تحليل مشاكل الجلسات والحلول المطبقة
- تاريخ المشاكل والإصلاحات
- توصيات للمستقبل

### `jwt_status.md`  
- تقرير شامل عن حالة JWT
- نتائج الاختبارات
- إعدادات الأمان

---

## 🚀 الأدوات الرئيسية

### `index.html`
- **واجهة ويب** لجميع الأدوات
- **الوصول:** https://xau.test/tools/
- تصميم جميل ومنظم

### `run_all_checks.php`
- **تشغيل جميع الفحوصات** في مرة واحدة
- ملخص شامل للنتائج
- **الاستخدام:** `php tools/run_all_checks.php`

### `cleanup_old_files.php`
- تنظيف الملفات المؤقتة والقديمة
- تنظيف السجلات الكبيرة
- **الاستخدام:** `php tools/cleanup_old_files.php`

---

## 📋 كيفية الاستخدام

### الطريقة السريعة:
```bash
# فحص شامل للنظام
php tools/run_all_checks.php

# فحص سريع
php tools/system/health_check.php
```

### الطريقة التفصيلية:
```bash
# مراقبة الجلسات
php tools/sessions/monitor_sessions.php

# اختبار JWT
php tools/jwt/jwt_test.php

# تقرير مفصل للنظام  
php tools/system/system_status.php

# تنظيف الجلسات
php tools/sessions/cleanup_sessions.php
```

### Web Interface:
- Open: `https://xau.test/tools/`
- Choose the required tool
- Browse reports

---

## 🔧 الصيانة الدورية

### يومياً:
```bash
php tools/system/health_check.php
```

### أسبوعياً:
```bash
php tools/sessions/cleanup_sessions.php
php tools/cleanup_old_files.php
```

### شهرياً:
```bash
php tools/system/system_status.php
php tools/run_all_checks.php
```

---

## 💡 نصائح

1. **المراقبة المستمرة:** استخدم `health_check.php` للفحص اليومي
2. **التنظيف الدوري:** شغل `cleanup_sessions.php` أسبوعياً  
3. **اختبار JWT:** تأكد من عمل JWT بـ `jwt_test.php`
4. **الواجهة الويب:** استخدم `index.html` للوصول السهل
5. **الفحص الشامل:** `run_all_checks.php` للتقييم الكامل

---

## ✅ الخلاصة

تم تنظيم جميع الأدوات في مجلدات منطقية:
- **الجلسات** → `sessions/`
- **JWT** → `jwt/`  
- **النظام** → `system/`
- **التقارير** → `reports/`

النظام الآن منظم ومرتب وسهل الاستخدام! 🎉