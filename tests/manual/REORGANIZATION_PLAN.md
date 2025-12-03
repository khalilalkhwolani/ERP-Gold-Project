# خطة إعادة تنظيم ملفات المشروع

## ✅ التحديثات المكتملة:
1. ✅ إضافة شريط الإجراءات لصفحة سند الصرف (مدمج داخل النموذج)
2. ✅ إضافة شريط الإجراءات لصفحة سند القبض (مدمج داخل النموذج)
3. ✅ إصلاح صفحة ميزان المراجعة (دمج الإجراءات في الفلاتر)
4. ✅ حذف الأزرار المكررة من جميع الصفحات
5. ✅ إضافة تحديد الصفوف في الجداول مع CSS

## 1. إعادة تنظيم Controllers

### الهيكل الحالي:
```
app/Http/Controllers/
├── Api/
├── Reports/
├── Settings/
└── [ملفات متناثرة]
```

### الهيكل المقترح:
```
app/Http/Controllers/
├── Api/
│   ├── Auth/
│   │   ├── AuthController.php
│   │   └── PersonalAccessTokenController.php
│   ├── Finance/
│   │   ├── PaymentsController.php
│   │   ├── CustomersController.php
│   │   └── ReportController.php
│   ├── Inventory/
│   │   ├── InventoryController.php
│   │   ├── InventoryItemsController.php
│   │   └── InventoryItemSearchController.php
│   ├── Lookups/
│   │   ├── ListCashAccountsController.php
│   │   ├── ListCurrenciesController.php
│   │   ├── ListWarehousesController.php
│   │   └── LookupController.php
│   └── System/
│       ├── CacheApiController.php
│       └── DeveloperApiController.php
├── Web/
│   ├── Auth/
│   │   ├── AuthController.php
│   │   └── SessionController.php
│   ├── Finance/
│   │   ├── AccountController.php
│   │   ├── ChartAccountController.php
│   │   ├── CoaController.php
│   │   ├── CurrencyController.php
│   │   ├── CustomersController.php
│   │   ├── JournalEntryController.php
│   │   ├── PaymentController.php
│   │   ├── PaymentsController.php
│   │   └── TransactionController.php
│   ├── Inventory/
│   │   ├── InventoryController.php
│   │   ├── InventoryItemController.php
│   │   ├── InventoryListController.php
│   │   └── PricingController.php
│   ├── Sales/
│   │   ├── SalesController.php
│   │   └── PurchasesController.php
│   ├── Reports/
│   │   ├── ReportController.php
│   │   ├── ReportsController.php
│   │   └── FinancialReportController.php (من Reports/)
│   ├── Settings/
│   │   ├── ExchangeRateController.php
│   │   ├── GoldPriceController.php
│   │   ├── ProductTemplateController.php
│   │   └── ProductTypeController.php
│   └── System/
│       ├── CacheController.php
│       ├── CategoryController.php
│       ├── RoleController.php
│       └── UserManagementController.php
└── Controller.php (Base)
```

## 2. إعادة تنظيم Models

### الهيكل الحالي:
```
app/Models/
└── [جميع الملفات في مجلد واحد]
```

### الهيكل المقترح:
```
app/Models/
├── Finance/
│   ├── Account.php
│   ├── AccountBalance.php
│   ├── Currency.php
│   ├── ExchangeRate.php
│   ├── GlEntry.php
│   ├── GlEntryLine.php
│   ├── Payment.php
│   ├── Transaction.php
│   ├── TransactionDetail.php
│   └── TransactionItem.php
├── Inventory/
│   ├── InventoryItem.php
│   ├── Product.php
│   └── Warehouse.php
├── Settings/
│   ├── Category.php
│   ├── GoldPrice.php
│   └── ExchangeRate.php (إذا كان مختلف عن Finance)
├── Auth/
│   ├── User.php
│   ├── UserGroup.php
│   ├── Permission.php
│   └── PersonalAccessToken.php
└── System/
    └── AuditLog.php
```

## 3. خطوات التطبيق

### المرحلة الأولى: إنشاء المجلدات
```bash
mkdir -p app/Http/Controllers/Web/{Auth,Finance,Inventory,Sales,Reports,Settings,System}
mkdir -p app/Http/Controllers/Api/{Auth,Finance,Inventory,Lookups,System}
mkdir -p app/Models/{Finance,Inventory,Settings,Auth,System}
```

### المرحلة الثانية: نقل الملفات
- نقل كل ملف إلى مجلده المناسب
- تحديث namespace في كل ملف
- تحديث use statements

### المرحلة الثالثة: تحديث المراجع
- تحديث routes/web.php
- تحديث routes/api.php
- تحديث أي مراجع أخرى في الكود

## 4. فوائد إعادة التنظيم

1. **وضوح الهيكل**: كل قسم في مجلده المناسب
2. **سهولة الصيانة**: العثور على الملفات بسرعة
3. **قابلية التوسع**: إضافة ميزات جديدة بسهولة
4. **فصل الاهتمامات**: Web Controllers منفصلة عن API Controllers
5. **تنظيم أفضل للفريق**: كل مطور يعرف مكان كل شيء

## 5. ملاحظات مهمة

- يجب تحديث composer.json إذا لزم الأمر
- اختبار جميع الروابط بعد النقل
- إنشاء backup قبل البدء
- تطبيق التغييرات تدريجياً لتجنب الأخطاء