# 🆘 استكشاف الأخطاء وإصلاحها

## ❌ المشاكل المحتملة والحلول

### المشكلة 1: لا يظهر عدد القطع المتاحة

**الأعراض:**
- في قائمة الاقتراحات، لا ترى "القطع المتاحة: XX"

**الأسباب المحتملة:**

#### 1.1 API لا ترجع piecesCount
```bash
# تحقق من استجابة API:
curl "http://localhost/api/inventory-items/search?q=خاتم&warehouse_id=1"

# يجب أن ترى في النتيجة:
{
  "piecesCount": 50,
  ...
}
```

**الحل:**
```
1. تأكد من تحديث InventoryItemSearchController.php
2. تأكد من وجود PiecesCount في جدول inventory_items
3. عد تحميل الصفحة (Clear Cache إذا لزم)
```

#### 1.2 JavaScript لا يقرأ piecesCount
```javascript
// افتح DevTools > Console
// اكتب:
fetch('/api/inventory-items/search?q=خاتم&warehouse_id=1')
  .then(r => r.json())
  .then(d => console.log(d[0]))
  
// تحقق من الكائن الأول - يجب أن يحتوي على piecesCount
```

**الحل:**
```
1. تأكد من تحديث create.blade.php (السطر 840)
2. تحقق من أسماء الحقول الآتية من API
3. جرّب مسح الكاش: php artisan cache:clear
```

---

### المشكلة 2: الأوزان لا تتغير عند تغيير عدد القطع

**الأعراض:**
- تغير عدد القطع لكن الوزن يبقى نفسه

**السبب المحتمل:**
- معالج change/input لا يعمل بشكل صحيح

**الحل:**

```javascript
// افتح DevTools > Console
// اكتب:
$('#itemsTable').find('input.pieces').trigger('input')

// إذا عمل، ف معالج الأحداث يحتاج إلى فحص
// إذا لم يعمل، ف يوجد مشكلة في JavaScript
```

```php
// تأكد من وجود معالج في create.blade.php (السطور 918-943)
// يجب أن يحسب:
// 1. pieces الجديد
// 2. weightPerPiece
// 3. totalWeightToSell
// 4. وتحديث line-total
```

---

### المشكلة 3: عدد القطع المسموح أكثر من المتاح

**الأعراض:**
- يمكن إدخال 100 قطعة حتى لو كان المتاح 50

**السبب:**
- الحد الأقصى (max) في input قد لا يعمل في كل المتصفحات

**الحل:**

```javascript
// تحقق من أن الحقل فيه max:
// <input ... max="${it.totalPieces}" ...>

// أضف تحقق من JavaScript أيضاً:
if (it.pieces > maxPieces) {
    it.pieces = maxPieces;
    toast('تحذير...', 'warning');
}
```

---

### المشكلة 4: الفاتورة تحفظ لكن المخزون لا ينخفض

**الأعراض:**
- الفاتورة محفوظة بنجاح
- لكن عند فتح المخزون، القطع لا تزال بنفس الرقم

**التشخيص:**

```bash
# افتح Logs
tail -f storage/logs/laravel.log

# ابحث عن:
"تم بيع الصنف"

# يجب أن ترى:
{
  "item_id": 123,
  "pieces_sold": 5,
  "remaining_pieces": 45
}
```

**الأسباب المحتملة:**

#### 4.1 البيانات المرسلة لا تحتوي على pieces
```php
// في SalesService.php السطر 281
$piecesToSell = (int) ($itemData['pieces'] ?? 1);
// إذا كان دائماً 1، فالمشكلة في إرسال البيانات
```

**الحل:**
```bash
# افتح DevTools > Network
# ابحث عن POST /sales
# في Request Payload، تحقق من:
items[0][pieces]: 5
items[0][item_id]: 123
...
```

#### 4.2 الفاتورة ترسل لكن البيانات تصل بشكل خاطئ
```php
// أضف هذا في SalesService.php للتصحيح:
Log::info('الفاتورة الواردة', ['data' => $data]);

// تحقق من Storage/logs/laravel.log
```

---

### المشكلة 5: خطأ "عدد القطع المتاحة أقل من المطلوب"

**الأعراض:**
```
Exception: عدد القطع المتاحة (50) أقل من المطلوب (60)
```

**السبب:**
- المستخدم حاول بيع أكثر من المتاح

**الحل الموصى به:**
```
✓ هذا صحيح وآمن!
  يعني: الحد الأقصى للتحقق يعمل
  
- تأكد من أن المستخدم يرى التحذير قبل الحفظ
- الفاتورة لا تحفظ ← هذا صحيح
- المخزون لا يتغير ← هذا صحيح
```

---

### المشكلة 6: قيم الحسابات غير صحيحة

**الأعراض:**
- الإجمالي = 1000 لكن يجب أن يكون 500
- المصنعية = 1000 لكن يجب أن تكون 100

**السبب:**
- الحسابات في JavaScript أو PHP غير صحيحة

**التحقق:**

```javascript
// مثال: 50 قطعة، كل قطعة 100 جرام
const weightPerPiece = 5000 / 50; // = 100
const totalWeightToSell = 100 * 5; // = 500 ✓

// مثال: مصنعية 500 على 50 قطعة
const laborToSell = (500 / 50) * 5; // = 50 ✓
```

**الحل:**
```php
// في SalesService.php تحقق من:
$weightPerPiece = $inventoryItem->PiecesCount > 0 ? 
    $netWeight / $inventoryItem->PiecesCount : $netWeight;

$totalWeightToSell = $weightPerPiece * $piecesToSell;
$laborCostToSell = ($laborCost / max($inventoryItem->PiecesCount, 1)) * $piecesToSell;
```

---

### المشكلة 7: الحالة لم تتغير إلى "Sold"

**الأعراض:**
- بعت 50 من 50 قطعة
- الحالة بقيت "Available"

**السبب:**
- شرط التحقق من الحالة قد لا يعمل

**الحل:**

```php
// في SalesService.php السطر 324
if ($inventoryItem->PiecesCount <= 0) {
    $inventoryItem->Status = 'Sold';
}
```

**تحقق:**
```sql
-- في قاعدة البيانات
SELECT ItemID, PiecesCount, Status FROM inventory_items 
WHERE ItemCode = 'CODE-001';

-- إذا: PiecesCount = 0 و Status = Available
-- إذن الشرط لا يعمل
```

---

## 🔧 أدوات التصحيح

### 1. تفعيل السجلات المفصلة
```php
// في config/logging.php أو .env
LOG_LEVEL=debug

// في SalesService.php، أضف:
Log::debug('inventory_before', [
    'pieces' => $inventoryItem->PiecesCount,
    'weight' => $inventoryItem->TotalWeight
]);

// بعد التحديث:
Log::debug('inventory_after', [
    'pieces' => $inventoryItem->PiecesCount,
    'weight' => $inventoryItem->TotalWeight
]);
```

### 2. فحص قاعدة البيانات
```sql
-- تحقق من الحقول
DESCRIBE inventory_items;

-- تحقق من العينة
SELECT * FROM inventory_items LIMIT 1;

-- تحقق من آخر تحديث
SELECT ItemID, PiecesCount, TotalWeight, Status, DateAdded 
FROM inventory_items 
ORDER BY DateAdded DESC LIMIT 5;
```

### 3. اختبار API
```bash
# اختبر البحث
curl "http://localhost/api/inventory-items/search?q=&warehouse_id=1"

# اختبر الاستجابة
# يجب أن ترى: piecesCount في كل عنصر
```

### 4. فحص JavaScript
```javascript
// في DevTools Console
// تحقق من أن الكائنات تحتوي على الحقول الصحيحة
console.log(items[0]);
// يجب أن تجد:
// {
//   id: 123,
//   pieces: 5,
//   totalPieces: 50,
//   netWeight: 500,
//   ...
// }
```

---

## ✅ قائمة تفقد المشاكل الشائعة

- [ ] API ترجع piecesCount
- [ ] Frontend يعرض القطع المتاحة
- [ ] Input يقبل تغيير عدد القطع
- [ ] الأوزان تتغير عند التغيير
- [ ] البيانات ترسل مع pieces
- [ ] SalesService يستقبل pieces
- [ ] المخزون ينخفض بنفس العدد
- [ ] الحالة تتغير إلى "Sold" عند الحاجة

---

## 📞 إذا استمرت المشكلة

1. **تحقق من Logs:**
   ```bash
   tail -n 100 storage/logs/laravel.log
   ```

2. **تحقق من Network Tab:**
   - افتح DevTools
   - اذهب للـ Network tab
   - احفظ الفاتورة
   - انقر على الطلب `POST /sales`
   - تحقق من Request و Response

3. **أعد تشغيل:**
   ```bash
   php artisan cache:clear
   php artisan view:clear
   ```

4. **شغل التصحيح:**
   ```bash
   php artisan tinker
   # جرّب الفاتورة مباشرة في tinker
   ```

---

## 📝 نموذج رسالة الخطأ المفيدة

إذا أردت المساعدة، أرسل:

```
❌ المشكلة: [وصف واضح]

📝 الخطوات:
1. فتحت الصفحة
2. عملت X
3. رأيت الخطأ

🔍 الخطأ الفعلي:
[رسالة الخطأ من console أو logs]

📊 الكود:
[Screenshot من DevTools أو الأكواد ذات الصلة]

✅ ما جربته:
1. ...
2. ...
```

---

💡 **تذكر:** معظم المشاكل ناتجة عن:
- Cache قديم (استخدم `php artisan cache:clear`)
- JavaScript لم ينحمّل (استخدم F5 أو Ctrl+Shift+R)
- API لا ترجع البيانات الصحيحة (افحص Network tab)