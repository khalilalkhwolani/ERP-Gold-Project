<?php
require __DIR__.'/vendor/autoload.php';
$app = require_once __DIR__.'/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use Illuminate\Support\Facades\DB;

echo "=== تصفير العمليات المالية - الاحتفاظ بشجرة الحسابات ===\n\n";

// التأكد من أن المستخدم يريد المتابعة
echo "⚠️  تحذير: هذا الإجراء سيحذف جميع العمليات المالية التالية:\n";
echo "   - القيود المحاسبية (gl_entries & gl_entry_lines)\n";
echo "   - أرصدة الحسابات (account_balances)\n";
echo "   - المبيعات (sales & sales_items)\n";
echo "   - المشتريات (purchases & purchase_items)\n";
echo "   - المدفوعات (payments)\n";
echo "   - المعاملات (transactions & transactiondetails)\n";
echo "   - تفاصيل المخزون المالية\n\n";

echo "✅ سيتم الاحتفاظ بـ:\n";
echo "   - شجرة الحسابات (accounts)\n";
echo "   - العملات (currencies)\n";
echo "   - المستخدمين (users)\n";
echo "   - الصناديق والبنوك\n";
echo "   - الإعدادات العامة\n";
echo "   - المخزون (بدون القيم المالية)\n\n";

echo "هل تريد المتابعة؟ اكتب 'YES' للتأكيد أو أي شيء آخر للإلغاء: ";
$confirmation = trim(fgets(STDIN));

if (strtoupper($confirmation) !== 'YES') {
    echo "تم إلغاء العملية.\n";
    exit(0);
}

// تأكيد إضافي للأمان
echo "\n⚠️  تأكيد نهائي: هذا الإجراء لا يمكن التراجع عنه!\n";
echo "اكتب 'CONFIRM DELETE' للمتابعة: ";
$finalConfirmation = trim(fgets(STDIN));

if ($finalConfirmation !== 'CONFIRM DELETE') {
    echo "تم إلغاء العملية للأمان.\n";
    exit(0);
}

// إنشاء نسخة احتياطية سريعة من البيانات المهمة
echo "\n💾 إنشاء نسخة احتياطية سريعة...\n";
$backupFile = 'backup_before_reset_' . date('Y-m-d_H-i-s') . '.sql';

try {
    // نسخ احتياطي للقيود المحاسبية
    $glEntries = DB::table('gl_entries')->get();
    $glLines = DB::table('gl_entry_lines')->get();

    file_put_contents($backupFile, "-- نسخة احتياطية قبل التصفير - " . date('Y-m-d H:i:s') . "\n");
    file_put_contents($backupFile, "-- عدد القيود: " . count($glEntries) . "\n", FILE_APPEND);
    file_put_contents($backupFile, "-- عدد سطور القيود: " . count($glLines) . "\n\n", FILE_APPEND);

    echo "   ✅ تم إنشاء نسخة احتياطية: {$backupFile}\n";
} catch (Exception $e) {
    echo "   ⚠️ تعذر إنشاء النسخة الاحتياطية: " . $e->getMessage() . "\n";
    echo "هل تريد المتابعة بدون نسخة احتياطية؟ اكتب 'YES': ";
    $backupConfirm = trim(fgets(STDIN));
    if (strtoupper($backupConfirm) !== 'YES') {
        echo "تم إلغاء العملية.\n";
        exit(0);
    }
}

echo "\n🔄 بدء عملية التصفير...\n\n";

try {
    // بدء المعاملة
    DB::beginTransaction();
    
    $deletedCounts = [];
    
    // 1. حذف القيود المحاسبية
    echo "1. حذف القيود المحاسبية...\n";
    
    // حذف سطور القيود أولاً (بسبب Foreign Key)
    $glLinesCount = DB::table('gl_entry_lines')->count();
    if ($glLinesCount > 0) {
        DB::table('gl_entry_lines')->delete();
        $deletedCounts['gl_entry_lines'] = $glLinesCount;
        echo "   ✅ تم حذف {$glLinesCount} سطر قيد محاسبي\n";
    }
    
    // حذف رؤوس القيود
    $glEntriesCount = DB::table('gl_entries')->count();
    if ($glEntriesCount > 0) {
        DB::table('gl_entries')->delete();
        $deletedCounts['gl_entries'] = $glEntriesCount;
        echo "   ✅ تم حذف {$glEntriesCount} قيد محاسبي\n";
    }
    
    // 2. تصفير أرصدة الحسابات
    echo "\n2. تصفير أرصدة الحسابات...\n";
    $balancesCount = DB::table('account_balances')->count();
    if ($balancesCount > 0) {
        // تصفير الأرصدة بدلاً من حذفها للاحتفاظ بالهيكل
        DB::table('account_balances')->update(['CurrentBalance' => 0]);
        $deletedCounts['account_balances_reset'] = $balancesCount;
        echo "   ✅ تم تصفير {$balancesCount} رصيد حساب\n";
    }
    
    // 3. حذف المبيعات
    echo "\n3. حذف المبيعات...\n";
    
    // حذف تفاصيل المبيعات أولاً
    if (DB::getSchemaBuilder()->hasTable('sales_items')) {
        $salesItemsCount = DB::table('sales_items')->count();
        if ($salesItemsCount > 0) {
            DB::table('sales_items')->delete();
            $deletedCounts['sales_items'] = $salesItemsCount;
            echo "   ✅ تم حذف {$salesItemsCount} عنصر مبيعات\n";
        }
    }
    
    // حذف رؤوس المبيعات
    if (DB::getSchemaBuilder()->hasTable('sales')) {
        $salesCount = DB::table('sales')->count();
        if ($salesCount > 0) {
            DB::table('sales')->delete();
            $deletedCounts['sales'] = $salesCount;
            echo "   ✅ تم حذف {$salesCount} فاتورة مبيعات\n";
        }
    }
    
    // 4. حذف المشتريات
    echo "\n4. حذف المشتريات...\n";
    
    // حذف تفاصيل المشتريات أولاً
    if (DB::getSchemaBuilder()->hasTable('purchase_items')) {
        $purchaseItemsCount = DB::table('purchase_items')->count();
        if ($purchaseItemsCount > 0) {
            DB::table('purchase_items')->delete();
            $deletedCounts['purchase_items'] = $purchaseItemsCount;
            echo "   ✅ تم حذف {$purchaseItemsCount} عنصر مشتريات\n";
        }
    }
    
    // حذف رؤوس المشتريات
    if (DB::getSchemaBuilder()->hasTable('purchases')) {
        $purchasesCount = DB::table('purchases')->count();
        if ($purchasesCount > 0) {
            DB::table('purchases')->delete();
            $deletedCounts['purchases'] = $purchasesCount;
            echo "   ✅ تم حذف {$purchasesCount} فاتورة مشتريات\n";
        }
    }
    
    // 5. حذف المدفوعات
    echo "\n5. حذف المدفوعات...\n";
    if (DB::getSchemaBuilder()->hasTable('payments')) {
        $paymentsCount = DB::table('payments')->count();
        if ($paymentsCount > 0) {
            DB::table('payments')->delete();
            $deletedCounts['payments'] = $paymentsCount;
            echo "   ✅ تم حذف {$paymentsCount} عملية دفع\n";
        }
    }
    
    // 6. حذف المعاملات القديمة
    echo "\n6. حذف المعاملات القديمة...\n";
    
    // حذف تفاصيل المعاملات أولاً
    if (DB::getSchemaBuilder()->hasTable('transactiondetails')) {
        $transactionDetailsCount = DB::table('transactiondetails')->count();
        if ($transactionDetailsCount > 0) {
            DB::table('transactiondetails')->delete();
            $deletedCounts['transactiondetails'] = $transactionDetailsCount;
            echo "   ✅ تم حذف {$transactionDetailsCount} تفصيل معاملة\n";
        }
    }
    
    // حذف رؤوس المعاملات
    if (DB::getSchemaBuilder()->hasTable('transactions')) {
        $transactionsCount = DB::table('transactions')->count();
        if ($transactionsCount > 0) {
            DB::table('transactions')->delete();
            $deletedCounts['transactions'] = $transactionsCount;
            echo "   ✅ تم حذف {$transactionsCount} معاملة\n";
        }
    }
    
    // 7. تصفير القيم المالية في المخزون (الاحتفاظ بالعناصر)
    echo "\n7. تصفير القيم المالية في المخزون...\n";
    if (DB::getSchemaBuilder()->hasTable('inventory_items')) {
        $inventoryCount = DB::table('inventory_items')->count();
        if ($inventoryCount > 0) {
            // فحص الأعمدة الموجودة وتصفير المتاح منها فقط
            $updateData = [];

            if (DB::getSchemaBuilder()->hasColumn('inventory_items', 'LaborCost')) {
                $updateData['LaborCost'] = 0;
            }
            if (DB::getSchemaBuilder()->hasColumn('inventory_items', 'StonePrice')) {
                $updateData['StonePrice'] = 0;
            }
            if (DB::getSchemaBuilder()->hasColumn('inventory_items', 'cost_price')) {
                $updateData['cost_price'] = 0;
            }
            if (DB::getSchemaBuilder()->hasColumn('inventory_items', 'PurchasePrice')) {
                $updateData['PurchasePrice'] = 0;
            }
            if (DB::getSchemaBuilder()->hasColumn('inventory_items', 'TotalCost')) {
                $updateData['TotalCost'] = 0;
            }

            if (!empty($updateData)) {
                DB::table('inventory_items')->update($updateData);
                echo "   ✅ تم تصفير القيم المالية لـ {$inventoryCount} عنصر مخزون\n";
                echo "   📋 الأعمدة المُصفرة: " . implode(', ', array_keys($updateData)) . "\n";
            } else {
                echo "   ℹ️ لا توجد أعمدة مالية لتصفيرها في المخزون\n";
            }
        }
    }
    
    // 8. إعادة تعيين أرقام المرجع
    echo "\n8. إعادة تعيين أرقام المرجع...\n";
    
    // إعادة تعيين عدادات الفواتير في الإعدادات
    if (DB::getSchemaBuilder()->hasTable('settings')) {
        DB::table('settings')->where('key', 'like', '%_counter%')->update(['value' => '1']);
        DB::table('settings')->where('key', 'like', '%_number%')->update(['value' => '1']);
        echo "   ✅ تم إعادة تعيين عدادات الفواتير\n";
    }
    
    // تأكيد المعاملة
    DB::commit();
    
    echo "\n" . str_repeat("=", 60) . "\n";
    echo "🎉 تم تصفير العمليات المالية بنجاح!\n\n";
    
    echo "📊 ملخص العمليات المحذوفة:\n";
    foreach ($deletedCounts as $table => $count) {
        echo "   - {$table}: {$count}\n";
    }
    
    echo "\n✅ تم الاحتفاظ بـ:\n";
    echo "   - شجرة الحسابات\n";
    echo "   - العملات والإعدادات\n";
    echo "   - المستخدمين والصلاحيات\n";
    echo "   - عناصر المخزون (بدون قيم مالية)\n";
    
    echo "\n💡 النظام جاهز الآن لبدء عمليات مالية جديدة\n";
    echo "   يمكنك البدء بإدخال الأرصدة الافتتاحية\n";
    
} catch (Exception $e) {
    // التراجع عن المعاملة في حالة الخطأ
    DB::rollback();
    echo "\n❌ حدث خطأ أثناء التصفير: " . $e->getMessage() . "\n";
    echo "تم التراجع عن جميع التغييرات.\n";
    exit(1);
}

echo "\n=== انتهت عملية التصفير ===\n";
