# 🤝 دليل المساهمة
## Contributing Guide

نرحب بمساهماتكم في تطوير نظام إدارة المجوهرات والذهب! هذا الدليل سيساعدكم على البدء.

---

## 📋 جدول المحتويات

- [قواعد السلوك](#-قواعد-السلوك)
- [كيفية المساهمة](#-كيفية-المساهمة)
- [الإبلاغ عن الأخطاء](#-الإبلاغ-عن-الأخطاء)
- [اقتراح ميزات جديدة](#-اقتراح-ميزات-جديدة)
- [إرشادات التطوير](#-إرشادات-التطوير)
- [معايير الكود](#-معايير-الكود)
- [عملية المراجعة](#-عملية-المراجعة)

---

## 📜 قواعد السلوك

### التزامنا
نحن ملتزمون بتوفير بيئة ترحيبية ومتنوعة وخالية من التحرش للجميع.

### معاييرنا
**السلوك المقبول:**
- ✅ استخدام لغة ترحيبية ومتضمنة
- ✅ احترام وجهات النظر والتجارب المختلفة
- ✅ قبول النقد البناء بأدب
- ✅ التركيز على ما هو أفضل للمجتمع
- ✅ إظهار التعاطف مع أعضاء المجتمع الآخرين

**السلوك غير المقبول:**
- ❌ استخدام لغة أو صور جنسية
- ❌ التحرش أو التعليقات المهينة
- ❌ الهجمات الشخصية أو السياسية
- ❌ التحرش العام أو الخاص
- ❌ نشر معلومات خاصة للآخرين دون إذن

---

## 🚀 كيفية المساهمة

### 1. إعداد البيئة المحلية

```bash
# استنساخ المشروع
git clone https://github.com/your-username/gold-jewelry-system.git
cd gold-jewelry-system

# إعداد البيئة
cp .env.example .env
composer install
npm install

# إعداد قاعدة البيانات
php artisan migrate --seed
php artisan key:generate
php artisan jwt:secret

# تشغيل الاختبارات للتأكد من سلامة الإعداد
php artisan test
```

### 2. إنشاء فرع جديد

```bash
# إنشاء فرع للميزة الجديدة
git checkout -b feature/amazing-feature

# أو لإصلاح خطأ
git checkout -b fix/bug-description

# أو لتحسين الأداء
git checkout -b improvement/performance-boost
```

### 3. تنفيذ التغييرات

- اكتب كود نظيف ومفهوم
- أضف اختبارات للميزات الجديدة
- تأكد من اجتياز جميع الاختبارات
- اتبع معايير الكود المحددة

### 4. إرسال Pull Request

```bash
# إضافة التغييرات
git add .
git commit -m "feat: add amazing feature"

# رفع الفرع
git push origin feature/amazing-feature
```

ثم افتح Pull Request على GitHub مع:
- وصف واضح للتغييرات
- لقطات شاشة إذا كانت التغييرات مرئية
- ربط بـ Issue إذا كان موجوداً

---

## 🐛 الإبلاغ عن الأخطاء

### قبل الإبلاغ
- ✅ تأكد من أن الخطأ لم يتم الإبلاغ عنه مسبقاً
- ✅ تحقق من أنك تستخدم أحدث إصدار
- ✅ جرب إعادة إنتاج الخطأ

### معلومات مطلوبة
عند الإبلاغ عن خطأ، يرجى تضمين:

```markdown
**وصف الخطأ**
وصف واضح ومختصر للخطأ.

**خطوات إعادة الإنتاج**
1. اذهب إلى '...'
2. اضغط على '...'
3. انتقل إلى '...'
4. شاهد الخطأ

**السلوك المتوقع**
وصف واضح لما كنت تتوقع حدوثه.

**لقطات الشاشة**
إذا كان ذلك مناسباً، أضف لقطات شاشة لتوضيح المشكلة.

**معلومات البيئة:**
- نظام التشغيل: [مثل iOS, Windows, Linux]
- المتصفح: [مثل Chrome, Safari]
- إصدار PHP: [مثل 8.2]
- إصدار Laravel: [مثل 11.0]

**معلومات إضافية**
أي معلومات أخرى حول المشكلة.
```

---

## ✨ اقتراح ميزات جديدة

### قبل الاقتراح
- ✅ تأكد من أن الميزة لم يتم اقتراحها مسبقاً
- ✅ فكر في كيفية استفادة المستخدمين من هذه الميزة
- ✅ تأكد من أن الميزة تتماشى مع أهداف المشروع

### قالب اقتراح الميزة

```markdown
**هل اقتراحك مرتبط بمشكلة؟**
وصف واضح ومختصر للمشكلة. مثال: أشعر بالإحباط عندما [...]

**وصف الحل المقترح**
وصف واضح ومختصر لما تريد حدوثه.

**وصف البدائل المدروسة**
وصف واضح ومختصر لأي حلول أو ميزات بديلة فكرت فيها.

**معلومات إضافية**
أضف أي معلومات أخرى أو لقطات شاشة حول طلب الميزة هنا.
```

---

## 🛠️ إرشادات التطوير

### هيكل المشروع

```
gold-jewelry-system/
├── app/
│   ├── Http/Controllers/     # المتحكمات
│   ├── Models/              # النماذج
│   ├── Services/            # الخدمات
│   └── ...
├── resources/
│   ├── views/               # القوالب
│   ├── js/                  # JavaScript
│   └── css/                 # الأنماط
├── tests/                   # الاختبارات
└── docs/                    # التوثيق
```

### أنواع المساهمات

#### 🐛 إصلاح الأخطاء
- ابدأ اسم الفرع بـ `fix/`
- اكتب اختبار يثبت وجود الخطأ
- أصلح الخطأ
- تأكد من اجتياز الاختبار

#### ✨ ميزات جديدة
- ابدأ اسم الفرع بـ `feature/`
- ناقش الميزة في Issue أولاً
- اكتب اختبارات شاملة
- حدث التوثيق

#### 🔧 تحسينات
- ابدأ اسم الفرع بـ `improvement/`
- قس الأداء قبل وبعد التحسين
- وثق التحسينات المحققة

#### 📚 توثيق
- ابدأ اسم الفرع بـ `docs/`
- استخدم لغة واضحة ومفهومة
- أضف أمثلة عملية

---

## 📏 معايير الكود

### PHP (Laravel)

```php
<?php

namespace App\Services;

use App\Models\InventoryItem;
use Illuminate\Support\Facades\DB;

/**
 * خدمة إدارة المخزون
 */
class InventoryService
{
    /**
     * البحث في عناصر المخزون
     *
     * @param string $query
     * @return \Illuminate\Database\Eloquent\Collection
     */
    public function search(string $query): Collection
    {
        return InventoryItem::where('ProductName', 'like', "%{$query}%")
            ->where('Status', 'Available')
            ->with(['product', 'warehouse'])
            ->get();
    }
}
```

**قواعد PHP:**
- استخدم PSR-12 لتنسيق الكود
- اكتب تعليقات باللغة العربية للوضوح
- استخدم Type Hints دائماً
- اتبع مبادئ SOLID

### JavaScript

```javascript
/**
 * البحث في المنتجات
 * @param {string} query - نص البحث
 * @returns {Promise<Array>} - قائمة المنتجات
 */
async function searchProducts(query) {
    try {
        const response = await axios.get(`/api/products/search`, {
            params: { q: query }
        });
        return response.data.products;
    } catch (error) {
        console.error('خطأ في البحث:', error);
        throw error;
    }
}
```

**قواعد JavaScript:**
- استخدم ES6+ features
- اكتب تعليقات واضحة
- استخدم async/await بدلاً من Promises
- تعامل مع الأخطاء بشكل صحيح

### CSS/TailwindCSS

```css
/* استخدم فئات Tailwind المفيدة */
.btn-primary {
    @apply bg-blue-600 hover:bg-blue-700 text-white font-medium py-2 px-4 rounded-lg transition-colors duration-200;
}

/* للأنماط المخصصة */
.gold-gradient {
    background: linear-gradient(135deg, #ffd700 0%, #ffed4e 100%);
}
```

### قاعدة البيانات

```php
// Migration example
Schema::create('inventory_items', function (Blueprint $table) {
    $table->id('ItemID');
    $table->string('ItemCode')->unique();
    $table->foreignId('ProductID')->constrained('products', 'ProductID');
    $table->decimal('TotalWeight', 8, 3);
    $table->integer('PiecesCount');
    $table->enum('Status', ['Available', 'Sold', 'Reserved']);
    $table->timestamps();
    
    $table->index(['ProductID', 'Status']);
});
```

---

## 🧪 الاختبارات

### اختبارات الوحدة

```php
<?php

namespace Tests\Unit;

use Tests\TestCase;
use App\Services\SalesService;
use App\Models\InventoryItem;

class SalesServiceTest extends TestCase
{
    /** @test */
    public function it_can_calculate_sale_total_correctly()
    {
        // Arrange
        $item = InventoryItem::factory()->create([
            'TotalWeight' => 10.0,
            'PiecesCount' => 5,
            'LaborCost' => 100.0
        ]);
        
        // Act
        $total = app(SalesService::class)->calculateTotal($item, 2);
        
        // Assert
        $this->assertEquals(expected_value, $total);
    }
}
```

### اختبارات التكامل

```php
<?php

namespace Tests\Feature;

use Tests\TestCase;
use App\Models\User;

class SalesControllerTest extends TestCase
{
    /** @test */
    public function authenticated_user_can_create_sale()
    {
        // Arrange
        $user = User::factory()->create();
        $this->actingAs($user);
        
        // Act
        $response = $this->post('/api/sales', [
            'customer_name' => 'أحمد محمد',
            'items' => [/* ... */]
        ]);
        
        // Assert
        $response->assertStatus(201);
        $this->assertDatabaseHas('sales', [
            'customer_name' => 'أحمد محمد'
        ]);
    }
}
```

### تشغيل الاختبارات

```bash
# جميع الاختبارات
php artisan test

# اختبارات محددة
php artisan test --filter SalesServiceTest

# مع تقرير التغطية
php artisan test --coverage
```

---

## 🔍 عملية المراجعة

### معايير القبول
- ✅ جميع الاختبارات تمر بنجاح
- ✅ الكود يتبع معايير المشروع
- ✅ التوثيق محدث
- ✅ لا توجد تعارضات في Git
- ✅ الميزة تعمل كما هو متوقع

### عملية المراجعة
1. **المراجعة التلقائية**: GitHub Actions تشغل الاختبارات
2. **مراجعة الكود**: مراجع يفحص الكود
3. **اختبار يدوي**: اختبار الميزة في بيئة التطوير
4. **الموافقة**: موافقة المراجع على الدمج
5. **الدمج**: دمج التغييرات في الفرع الرئيسي

### نصائح للمراجعة
- اكتب وصف واضح للـ Pull Request
- أضف لقطات شاشة للتغييرات المرئية
- رد على تعليقات المراجعين بسرعة
- كن مستعداً لإجراء تعديلات

---

## 📝 قوالب Commit Messages

نستخدم [Conventional Commits](https://www.conventionalcommits.org/):

```bash
# ميزة جديدة
git commit -m "feat: add inventory search functionality"

# إصلاح خطأ
git commit -m "fix: resolve calculation error in sales total"

# تحسين
git commit -m "perf: optimize database queries for inventory"

# توثيق
git commit -m "docs: update API documentation"

# أنماط
git commit -m "style: format code according to PSR-12"

# إعادة هيكلة
git commit -m "refactor: simplify sales service logic"

# اختبارات
git commit -m "test: add unit tests for inventory service"
```

### أنواع Commits
- `feat`: ميزة جديدة
- `fix`: إصلاح خطأ
- `docs`: تحديث التوثيق
- `style`: تغييرات التنسيق
- `refactor`: إعادة هيكلة الكود
- `perf`: تحسين الأداء
- `test`: إضافة اختبارات
- `chore`: مهام صيانة

---

## 🏷️ إصدار النسخ

نتبع [Semantic Versioning](https://semver.org/):

- **MAJOR** (X.0.0): تغييرات غير متوافقة
- **MINOR** (0.X.0): ميزات جديدة متوافقة
- **PATCH** (0.0.X): إصلاحات متوافقة

---

## 🎉 الاعتراف بالمساهمين

جميع المساهمين سيتم إضافتهم إلى:
- ملف [CONTRIBUTORS.md](CONTRIBUTORS.md)
- قسم الشكر في README
- صفحة المساهمين على الموقع

---

## 📞 الحصول على المساعدة

إذا كنت بحاجة لمساعدة:

- 💬 **Discord**: [رابط الخادم](https://discord.gg/your-server)
- 📧 **البريد الإلكتروني**: dev@gold-system.com
- 🐛 **GitHub Issues**: للأسئلة التقنية
- 📚 **التوثيق**: [docs.gold-system.com](https://docs.gold-system.com)

---

## 🙏 شكراً لك!

شكراً لاهتمامك بالمساهمة في نظام إدارة المجوهرات والذهب. مساهماتك تساعد في جعل النظام أفضل للجميع!

---

**آخر تحديث**: 27 يناير 2025