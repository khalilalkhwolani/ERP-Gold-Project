# Gold and jewelry ERP for Laravel

An Arabic-language inventory and accounting system for jewelry shops. It tracks stock by gold purity and connects purchases, sales and account balances. To see the screens before setting up PHP, open the [screenshot gallery](GALLERY.md).

## Explore the application

| Task | Where to start |
| --- | --- |
| Follow a request from the browser | [Web routes](routes/web.php) and [controllers](app/Http/Controllers) |
| Check how the shop records inventory and transactions | [Models](app/Models) and [database migrations](database/migrations) |
| Find the Arabic interface | [Blade views](resources/views) and [translations](lang) |

## Local setup

Use PHP 8.2 or later, Composer, Node.js and npm. From a fresh checkout, run the following commands.

```sh
composer install
cp .env.example .env
php artisan key:generate
npm install
npm run build
```

Set the database connection in `.env` to a new, empty local database. Use the migrations to create the schema. You can skip the SQL exports when exploring the project.

```sh
php artisan migrate
php artisan serve
```

Open the address printed by Artisan. For more details, see the [quick start](docs/quick-start.md) and the Arabic guide below.

## 💎 نظام إدارة المجوهرات والذهب المتطور


<div align="center">

![Laravel](https://img.shields.io/badge/Laravel-11.x-FF2D20?style=for-the-badge&logo=laravel&logoColor=white)
![PHP](https://img.shields.io/badge/PHP-8.2+-777BB4?style=for-the-badge&logo=php&logoColor=white)
![TailwindCSS](https://img.shields.io/badge/Tailwind_CSS-4.0-38B2AC?style=for-the-badge&logo=tailwind-css&logoColor=white)
![JWT](https://img.shields.io/badge/JWT-Auth-000000?style=for-the-badge&logo=JSON%20web%20tokens&logoColor=white)
![Screenshots](https://img.shields.io/badge/Screenshots-5-brightgreen?style=for-the-badge&logo=image&logoColor=white)

**نظام شامل ومتطور لإدارة تجارة الذهب والمجوهرات مع ميزات احترافية متقدمة**

[🚀 التثبيت](#-التثبيت) • [✨ الميزات](#-الميزات-الرئيسية) • [📱 لقطات الشاشة](#-لقطات-الشاشة) • [📚 التوثيق](#-التوثيق)

</div>

---

## 🌟 نظرة عامة

نظام إدارة المجوهرات والذهب هو حل متكامل وحديث مصمم خصيصاً لتجار الذهب والمجوهرات. يوفر النظام إدارة شاملة للمخزون، المبيعات، المشتريات، والحسابات المالية مع دعم كامل للعيارات المختلفة وأسعار الذهب المتغيرة.

### 🎯 لماذا هذا النظام؟

- **🔥 تقنيات حديثة**: مبني على Laravel 11 و PHP 8.2+ مع TailwindCSS 4.0
- **💎 متخصص**: مصمم خصيصاً لتجارة الذهب والمجوهرات
- **📊 ذكي**: نظام حسابات متطور يتعامل مع تقلبات أسعار الذهب
- **🔒 آمن**: نظام مصادقة JWT مع صلاحيات متقدمة
- **📱 متجاوب**: واجهة حديثة تعمل على جميع الأجهزة
- **🌍 متعدد اللغات**: دعم كامل للعربية والإنجليزية

---

## ✨ الميزات الرئيسية

### 💰 إدارة المبيعات المتطورة
- **فواتير ذكية** مع حساب تلقائي للأوزان والعيارات
- **بيع متعدد القطع** من نفس الصنف بحسابات دقيقة
- **تتبع فوري للمخزون** مع خصم تلقائي عند البيع
- **حسابات متقدمة** للمصنعية والأحجار الكريمة
- **طباعة فواتير احترافية** مع تفاصيل كاملة

### 📦 نظام مخزون ذكي
- **تتبع دقيق** للقطع والأوزان والعيارات
- **إدارة متقدمة** للمنتجات مع كودة تلقائية
- **تصنيف شامل** حسب النوع والعيار والمخزن
- **تقارير مفصلة** عن حالة المخزون
- **تنبيهات ذكية** عند انخفاض المخزون

### 💎 إدارة العيارات والأسعار
- **أسعار ديناميكية** للذهب حسب العيار
- **تحديث تلقائي** لأسعار الذهب العالمية
- **حسابات دقيقة** للوزن الصافي والإجمالي
- **دعم جميع العيارات** (24، 22، 21، 18، إلخ)
- **تنبؤات ذكية** لأسعار الذهب

### 🏪 إدارة المخازن
- **مخازن متعددة** مع تتبع منفصل
- **نقل بين المخازن** مع سجل كامل
- **تقارير مخزنية** مفصلة لكل مخزن
- **صلاحيات متدرجة** للوصول للمخازن

### 📊 النظام المحاسبي
- **دفتر أستاذ عام** متكامل
- **حسابات تلقائية** للأرباح والخسائر
- **تقارير مالية** شاملة ومفصلة
- **إدارة العملات** المتعددة
- **تتبع المدفوعات** والذمم

### 🔐 الأمان والصلاحيات
- **مصادقة JWT** آمنة ومتطورة
- **نظام صلاحيات** متدرج ومرن
- **سجل تدقيق** شامل لجميع العمليات
- **حماية متقدمة** ضد الثغرات الأمنية

---

## 🛠️ التقنيات المستخدمة

### Backend
- **Laravel 11.x** - إطار العمل الرئيسي
- **PHP 8.2+** - لغة البرمجة
- **JWT Authentication** - نظام المصادقة
- **Maatwebsite Excel** - تصدير واستيراد البيانات
- **SQLite/MySQL** - قاعدة البيانات

### Frontend
- **TailwindCSS 4.0** - تصميم الواجهات
- **Vite** - أداة البناء السريعة
- **JavaScript ES6+** - البرمجة التفاعلية
- **Axios** - التواصل مع API

### DevOps & Tools
- **Laravel Pint** - تنسيق الكود
- **PHPUnit** - الاختبارات
- **Laravel Sail** - بيئة التطوير
- **Concurrently** - تشغيل متوازي للخدمات

---

## 🚀 التثبيت

### المتطلبات الأساسية
- PHP 8.2 أو أحدث
- Composer
- Node.js & NPM
- قاعدة بيانات (MySQL/SQLite)

### خطوات التثبيت

```bash
# 1. استنساخ المشروع
git clone https://github.com/your-username/gold-jewelry-system.git
cd gold-jewelry-system

# 2. تثبيت التبعيات
composer install
npm install

# 3. إعداد البيئة
cp .env.example .env
php artisan key:generate

# 4. إعداد قاعدة البيانات
php artisan migrate --seed

# 5. بناء الأصول
npm run build

# 6. تشغيل الخادم
php artisan serve
```

### 🔧 التكوين المتقدم

```bash
# تكوين JWT
php artisan jwt:secret

# تحسين الأداء
php artisan config:cache
php artisan route:cache
php artisan view:cache

# تشغيل بيئة التطوير الكاملة
composer run dev
```

---

## 📱 لقطات الشاشة

### 🏠 لوحة التحكم الرئيسية
![لوحة التحكم الرئيسية](screenshots/dashboard-main.png)
*لوحة تحكم شاملة مع إحصائيات فورية ومؤشرات الأداء الرئيسية*

### 💰 نظام المبيعات المتطور
![نظام المبيعات](screenshots/sales-create.png)
*واجهة إنشاء فاتورة بيع مع حسابات تلقائية للأوزان والعيارات*

### 📦 إدارة المخزون الذكية
![إدارة المخزون](screenshots/inventory-list.png)
*نظام مخزون متطور مع تتبع دقيق للقطع والأوزان والعيارات*

### 📊 تقارير وإحصائيات متقدمة
![التقارير والإحصائيات](screenshots/reports-dashboard.png)
*تقارير شاملة ومفصلة مع رسوم بيانية تفاعلية*

### ⚙️ إعدادات النظام
![إعدادات النظام](screenshots/settings-general.png)
*لوحة إعدادات شاملة لتخصيص النظام حسب احتياجاتك*

---

## 🎨 الميزات البصرية

<div align="center">

### 🌟 تصميم عصري ومتجاوب
النظام مصمم بواجهة حديثة وأنيقة تعمل بسلاسة على جميع الأجهزة

### 🎯 تجربة مستخدم متميزة
واجهات سهلة الاستخدام مع تركيز على الوضوح والكفاءة

### 📊 مؤشرات بصرية ذكية
رسوم بيانية وإحصائيات تفاعلية لفهم أفضل لأداء العمل

### 🔍 بحث متقدم وسريع
نظام بحث ذكي مع اقتراحات فورية وفلترة متقدمة

</div>

---

## 🔧 الاستخدام

### إنشاء فاتورة بيع جديدة

```php
// مثال على إنشاء فاتورة بيع
$sale = new Sale([
    'customer_name' => 'أحمد محمد',
    'total_amount' => 2500.00,
    'gold_price' => 50.00,
    'items' => [
        [
            'product_id' => 1,
            'pieces' => 2,
            'weight' => 10.5,
            'purity' => 21,
            'labor_cost' => 100.00
        ]
    ]
]);
```

### البحث في المخزون

```javascript
// البحث الذكي في المخزون
const searchInventory = async (query) => {
    const response = await axios.get(`/api/inventory/search?q=${query}`);
    return response.data.items;
};
```

---

## 📚 التوثيق

- [دليل البدء السريع](docs/quick-start.md)
- [معرض صور النظام](GALLERY.md)
- [سجل التغييرات](CHANGELOG.md)
- [دليل المساهمة](CONTRIBUTING.md)

## 🤝 المساهمة

نرحب بمساهماتكم! يرجى قراءة [دليل المساهمة](CONTRIBUTING.md) قبل البدء.

### خطوات المساهمة

1. **Fork** المشروع
2. إنشاء فرع للميزة الجديدة (`git checkout -b feature/amazing-feature`)
3. تنفيذ التغييرات مع الاختبارات
4. **Commit** التغييرات (`git commit -m 'Add amazing feature'`)
5. **Push** للفرع (`git push origin feature/amazing-feature`)
6. فتح **Pull Request**

---

## 📄 الترخيص

هذا المشروع مرخص تحت رخصة MIT - راجع ملف [LICENSE](LICENSE) للتفاصيل.

---

## 👥 الفريق

<div align="center">

**تم تطويره بـ ❤️ من قبل فريق متخصص في أنظمة إدارة المجوهرات**

</div>

### 🏆 المطورون الرئيسيون
- **[khalil]** - المطور الرئيسي
- **[بليغ تاج الدين]** - مطور Backend
- **[اامير المهاب]** - مطور Frontend

---

## 📞 الدعم والتواصل

### 🆘 الحصول على المساعدة
- 📧 **البريد الإلكتروني**: support@gold-system.com
- 💬 **Discord**: [رابط الخادم](https://discord.gg/your-server)
- 📱 **WhatsApp**: +966-XXX-XXXX
- 🐛 **تقرير خطأ**: [GitHub Issues](https://github.com/your-username/gold-jewelry-system/issues)

### 🌐 الروابط المهمة
- 📖 **التوثيق الكامل**: [docs.gold-system.com](https://docs.gold-system.com)
- 🎥 **فيديوهات تعليمية**: [YouTube Channel](https://youtube.com/your-channel)
- 📱 **التطبيق المحمول**: قريباً...

---

## 🎉 شكر خاص

شكر خاص لجميع المساهمين والمختبرين الذين ساعدوا في تطوير هذا النظام:

- **Laravel Community** - للإطار الرائع
- **TailwindCSS Team** - للتصميم الجميل
- **جميع المختبرين** - للملاحظات القيمة
- **تجار الذهب** - للمتطلبات الواقعية

---

<div align="center">

### ⭐ إذا أعجبك المشروع، لا تنس إعطاؤه نجمة!

**[⬆ العودة للأعلى](#-نظام-إدارة-المجوهرات-والذهب-المتطور)**

---

**صنع بـ 💎 لصناعة المجوهرات والذهب**

</div>
