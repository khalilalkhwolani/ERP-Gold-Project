# تحديثات النظام المحاسبي - سندات القبض والصرف

## التاريخ
تم آخر تحديث اليوم

## الملخص
تم تحديث نظام سندات القبض والصرف لضمان:
1. ✅ تحديد الصندوق الرئيسي (الأول) كقيمة افتراضية في كلا النموذجين
2. ✅ التحقق من صحة المنطق المحاسبي لجميع العمليات

---

## 1. تحديد الصندوق الافتراضي

### نموذج سند القبض (Receipt Vouchers)
**الملف:** `resources/views/receipt-vouchers/index.blade.php` (السطر 930-938)
```blade
<select class="form-control" name="cashbox_account_id" id="cashbox_account_id" required>
    <option value="">-- اختر صندوق --</option>
    @foreach($cashAccounts as $account)
        <option value="{{ $account['AccountID'] }}" @if($loop->first) selected @endif>
            {{ $account['AccountName'] }} ({{ $account['AccountType'] }})
        </option>
    @endforeach
</select>
```
✅ الصندوق الأول مختار تلقائياً
✅ يمكن للمستخدم تغييره لأي حساب آخر

### نموذج سند الصرف (Payment Vouchers)
**الملف:** `resources/views/payment-vouchers/index.blade.php` (السطر 1004-1012)
```blade
<select class="form-control" name="cashbox_account_id" id="cashbox_account_id" required>
    <option value="">اختر الصندوق/البنك</option>
    @foreach($cashAccounts ?? [] as $account)
        <option value="{{ $account['AccountID'] }}" @if($loop->first) selected @endif>
            {{ $account['AccountName'] }} ({{ $account['AccountType'] }})
        </option>
    @endforeach
</select>
```
✅ الصندوق الأول مختار تلقائياً
✅ يمكن للمستخدم تغييره لأي حساب آخر

---

## 2. المنطق المحاسبي الصحيح

### 2.1 سند القبض (عند استلام أموال)
**المنطق:** صندوق يزيد رصيده ← مدين | حساب العميل ينقص رصيده ← دائن

**الملف:** `app/Services/ReceiptVoucherService.php`

#### الإنشاء (Create)
```php
// السطر 66-80: إضافة سطر مدين (الصندوق/البنك)
$entry->addLine(
    accountId: $data['cashbox_account_id'],
    debit: $data['amount'],    // ✅ مدين - الرصيد يزيد
    credit: 0,
    memo: 'مدين - ' . ($data['received_from'] ?? 'غير محدد')
);

// إضافة سطر دائن (الحساب المستلم منه)
$entry->addLine(
    accountId: $data['from_account_id'],
    debit: 0,
    credit: $data['amount'],   // ✅ دائن - الرصيد ينقص
    memo: 'دائن - ' . ($data['received_from'] ?? 'غير محدد')
);
```

#### التحديث (Update)
```php
// السطر 142-156: نفس المنطق عند التحديث
// سطر مدين (الصندوق/البنك)
$entry->addLine(
    accountId: $data['cashbox_account_id'],
    debit: $data['amount'],    // ✅ مدين
    credit: 0,
);

// سطر دائن (الحساب المستلم منه)
$entry->addLine(
    accountId: $data['from_account_id'],
    debit: 0,
    credit: $data['amount'],   // ✅ دائن
);
```

#### عرض القائمة
```php
// السطر 451-452: تحديد الحسابات بشكل صحيح
$debitLine = $entry->lines->where('debit', '>', 0)->first();      // الصندوق
$creditLine = $entry->lines->where('credit', '>', 0)->first();    // من الحساب

// السطر 464-465: عرض البيانات
'cashbox_account' => $debitLine?->account->AccountName ?? 'غير محدد',
'from_account' => $creditLine?->account->AccountName ?? 'غير محدد',
```

---

### 2.2 سند الصرف (عند دفع أموال)
**المنطق:** صندوق ينقص رصيده ← دائن | حساب المستفيد يزيد رصيده ← مدين

**الملف:** `app/Services/PaymentVoucherService.php`

#### الإنشاء (Create)
```php
// السطر 74-88: إضافة سطر دائن (الصندوق الرئيسي)
$entry->addLine(
    accountId: $cashboxAccountId,
    debit: 0,
    credit: $amount,           // ✅ دائن - الرصيد ينقص
    memo: 'دائن - صرف من ' . $this->getAccountName($cashboxAccountId)
);

// إضافة سطر مدين (الحساب المصروف منه)
$entry->addLine(
    accountId: $toAccountId,
    debit: $amount,            // ✅ مدين - الرصيد يزيد
    credit: 0,
    memo: 'مدين - ' . ($data['paid_to'] ?? 'غير محدد')
);
```

#### التحديث (Update)
```php
// السطر 166-178: نفس المنطق عند التحديث
$entry->addLine(
    accountId: $data['cashbox_account_id'],
    debit: 0,
    credit: $data['amount'],   // ✅ دائن
    memo: 'دائن - صرف من ' . $this->getAccountName($data['cashbox_account_id'])
);

$entry->addLine(
    accountId: $data['to_account_id'],
    debit: $data['amount'],    // ✅ مدين
    credit: 0,
    memo: 'مدين - ' . ($data['paid_to'] ?? 'غير محدد')
);
```

#### عرض القائمة
```php
// السطر 225-227: تحديد الحسابات بشكل صحيح
$cashboxLine = $entry->lines->where('credit', '>', 0)->first();   // الصندوق (دائن)
$fromAccountLine = $entry->lines->where('debit', '>', 0)->first();// إلى الحساب (مدين)
```

---

## 3. ملفات التحديث

### الملفات المعدلة:
1. ✅ `resources/views/receipt-vouchers/index.blade.php`
   - إضافة `@if($loop->first) selected @endif` للصندوق الأول
   - إزالة fixed cashbox (كما طلبت)

2. ✅ `resources/views/payment-vouchers/index.blade.php`
   - إضافة `@if($loop->first) selected @endif` للصندوق الأول

3. ✅ `app/Services/ReceiptVoucherService.php`
   - المنطق صحيح ولم يحتج تعديل

4. ✅ `app/Services/PaymentVoucherService.php`
   - المنطق صحيح ولم يحتج تعديل

---

## 4. اختبار التطبيق

تأكد من اختبار:
- [ ] إنشاء سند قبض - الصندوق الأول مختار تلقائياً
- [ ] تغيير الصندوق إلى حساب آخر في سند القبض
- [ ] إنشاء سند صرف - الصندوق الأول مختار تلقائياً
- [ ] تغيير الصندوق إلى حساب آخر في سند الصرف
- [ ] التحقق من الأرصدة بعد ترحيل سند القبض
- [ ] التحقق من الأرصدة بعد ترحيل سند الصرف

---

## 5. ملخص المنطق المحاسبي

| العملية | الصندوق | الحساب الآخر |
|--------|---------|----------|
| **سند القبض** | مدين (↑) | دائن (↓) |
| **سند الصرف** | دائن (↓) | مدين (↑) |

- **مدين (Debit)** = الرصيد يزيد ⬆️
- **دائن (Credit)** = الرصيد ينقص ⬇️
