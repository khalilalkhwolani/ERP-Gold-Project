# نظام التخزين المؤقت (Cache System)

## نظرة عامة

تم تطبيق نظام تخزين مؤقت شامل لتحسين أداء النظام وتقليل الحمل على قاعدة البيانات. يقوم النظام بتخزين البيانات المتكررة الاستخدام في الكاش ويبطلها تلقائياً عند حدوث تغييرات.

## البيانات المخزنة مؤقتاً

### الحسابات
- `accounts_tree` - شجرة الحسابات الكاملة
- `accounts_suppliers` - قائمة الموردين
- `accounts_customers` - قائمة العملاء  
- `accounts_cashbanks` - الصناديق والبنوك
- `accounts_all_active` - جميع الحسابات النشطة

### البيانات الأخرى
- `products_active` - المنتجات النشطة
- `currencies_all` - جميع العملات
- `warehouses_all` - جميع المخازن
- `categories_all` - جميع الفئات

## الملفات المطبقة

✅ **الخدمات (Services)**
- `app/Services/CacheService.php` - الخدمة الرئيسية لإدارة الكاش

✅ **الكنترولرز (Controllers)**
- `app/Http/Controllers/CacheController.php` - كنترولر إدارة الكاش
- تم تحديث `PurchasesController` لاستخدام الكاش

✅ **المراقبون (Observers)**
- `app/Observers/AccountObserver.php` - مراقب الحسابات
- `app/Observers/ProductObserver.php` - مراقب المنتجات
- `app/Observers/CurrencyObserver.php` - مراقب العملات
- `app/Observers/WarehouseObserver.php` - مراقب المخازن
- `app/Observers/CategoryObserver.php` - مراقب الفئات

✅ **الأوامر (Commands)**
- `app/Console/Commands/CacheWarmUp.php` - تسخين الكاش يدوياً
- `app/Console/Commands/CacheClear.php` - مسح الكاش
- `app/Console/Commands/WarmUpCache.php` - تسخين الكاش المجدول

✅ **العروض (Views)**
- `resources/views/admin/cache/dashboard.blade.php` - لوحة تحكم الكاش
- تم إضافة رابط في `resources/views/settings/index.blade.php`

✅ **التكوين (Configuration)**
- `config/app_cache.php` - إعدادات نظام الكاش
- تم تحديث `.env.example` بالمتغيرات المطلوبة

## الأوامر المتاحة

```bash
# تسخين الكاش يدوياً
php artisan cache:warm-up

# تسخين الكاشات الحرجة فقط
php artisan cache:warm-up --critical

# إجبار تحديث الكاش الموجود
php artisan cache:warm-up --force

# مسح جميع الكاشات
php artisan cache:clear-app

# مسح كاشات محددة
php artisan cache:clear-app accounts
php artisan cache:clear-app products
php artisan cache:clear-app currencies
```

## لوحة تحكم الكاش

يمكن الوصول إلى لوحة تحكم الكاش من خلال:
- الرابط: `/admin/cache`
- من صفحة الإعدادات: "إدارة الكاش"

## آلية إبطال الكاش التلقائي

✅ **تم تطبيق إبطال تلقائي عند:**
- إنشاء/تعديل/حذف الحسابات
- إنشاء/تعديل/حذف المنتجات
- إنشاء/تعديل/حذف العملات
- إنشاء/تعديل/حذف المخازن
- إنشاء/تعديل/حذف الفئات

## الحالة الحالية

✅ **مكتمل:**
- خدمة الكاش الأساسية
- المراقبون لإبطال الكاش
- أوامر إدارة الكاش
- لوحة تحكم الكاش
- تكوين النظام

🔄 **قيد التطبيق:**
- اختبار النظام
- تحديث باقي الكنترولرز