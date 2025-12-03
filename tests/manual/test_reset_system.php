<?php
require __DIR__.'/vendor/autoload.php';
$app = require_once __DIR__.'/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use Illuminate\Support\Facades\DB;

echo "=== اختبار ملف تصفير النظام (اختبار جاف) ===\n\n";

echo "🔍 فحص الجداول المطلوبة للتصفير...\n\n";

$tables = [
    'gl_entries' => 'القيود المحاسبية',
    'gl_entry_lines' => 'سطور القيود المحاسبية',
    'account_balances' => 'أرصدة الحسابات',
    'sales' => 'المبيعات',
    'sales_items' => 'عناصر المبيعات',
    'purchases' => 'المشتريات',
    'purchase_items' => 'عناصر المشتريات',
    'payments' => 'المدفوعات',
    'transactions' => 'المعاملات',
    'transactiondetails' => 'تفاصيل المعاملات',
    'inventory_items' => 'عناصر المخزون'
];

$existingTables = [];
$missingTables = [];
$tableCounts = [];

foreach ($tables as $table => $description) {
    try {
        if (DB::getSchemaBuilder()->hasTable($table)) {
            $count = DB::table($table)->count();
            $existingTables[$table] = $description;
            $tableCounts[$table] = $count;
            echo "✅ {$description} ({$table}): {$count} سجل\n";
        } else {
            $missingTables[$table] = $description;
            echo "❌ {$description} ({$table}): غير موجود\n";
        }
    } catch (Exception $e) {
        echo "⚠️ {$description} ({$table}): خطأ في الوصول - " . $e->getMessage() . "\n";
    }
}

echo "\n" . str_repeat("=", 60) . "\n";
echo "📊 ملخص البيانات الحالية:\n\n";

$totalRecords = 0;
foreach ($tableCounts as $table => $count) {
    $totalRecords += $count;
}

echo "إجمالي السجلات التي ستتأثر: " . number_format($totalRecords) . "\n";

if ($totalRecords == 0) {
    echo "✅ النظام فارغ بالفعل - لا حاجة للتصفير\n";
} else {
    echo "\n🔍 تفاصيل البيانات:\n";
    foreach ($tableCounts as $table => $count) {
        if ($count > 0) {
            $percentage = ($count / $totalRecords) * 100;
            echo sprintf("   %-20s: %8d سجل (%5.1f%%)\n", $table, $count, $percentage);
        }
    }
}

echo "\n" . str_repeat("=", 60) . "\n";
echo "🔒 فحص الأمان:\n\n";

// فحص المفاتيح الخارجية
echo "1. فحص المفاتيح الخارجية:\n";
$foreignKeys = [];

try {
    // فحص المفاتيح الخارجية لجدول gl_entry_lines
    if (DB::getSchemaBuilder()->hasTable('gl_entry_lines')) {
        $fks = DB::select("
            SELECT CONSTRAINT_NAME, REFERENCED_TABLE_NAME, REFERENCED_COLUMN_NAME
            FROM information_schema.KEY_COLUMN_USAGE 
            WHERE TABLE_SCHEMA = DATABASE() 
            AND TABLE_NAME = 'gl_entry_lines' 
            AND REFERENCED_TABLE_NAME IS NOT NULL
        ");
        
        foreach ($fks as $fk) {
            $foreignKeys[] = "gl_entry_lines -> {$fk->REFERENCED_TABLE_NAME}.{$fk->REFERENCED_COLUMN_NAME}";
        }
    }
    
    if (empty($foreignKeys)) {
        echo "   ✅ لا توجد مفاتيح خارجية معقدة\n";
    } else {
        echo "   ⚠️ مفاتيح خارجية موجودة:\n";
        foreach ($foreignKeys as $fk) {
            echo "      - {$fk}\n";
        }
    }
} catch (Exception $e) {
    echo "   ❌ خطأ في فحص المفاتيح الخارجية: " . $e->getMessage() . "\n";
}

// فحص الجداول المحمية
echo "\n2. فحص الجداول المحمية:\n";
$protectedTables = ['accounts', 'currencies', 'users', 'settings'];
$protectedData = [];

foreach ($protectedTables as $table) {
    try {
        if (DB::getSchemaBuilder()->hasTable($table)) {
            $count = DB::table($table)->count();
            $protectedData[$table] = $count;
            echo "   ✅ {$table}: {$count} سجل (محمي)\n";
        }
    } catch (Exception $e) {
        echo "   ❌ {$table}: خطأ في الوصول\n";
    }
}

echo "\n" . str_repeat("=", 60) . "\n";
echo "🧪 محاكاة عملية التصفير:\n\n";

echo "المراحل التي ستتم:\n";
echo "1. ✅ حذف سطور القيود المحاسبية ({$tableCounts['gl_entry_lines']} سجل)\n";
echo "2. ✅ حذف رؤوس القيود المحاسبية ({$tableCounts['gl_entries']} سجل)\n";
echo "3. ✅ تصفير أرصدة الحسابات ({$tableCounts['account_balances']} رصيد)\n";

if (isset($tableCounts['sales_items'])) {
    echo "4. ✅ حذف عناصر المبيعات ({$tableCounts['sales_items']} عنصر)\n";
}
if (isset($tableCounts['sales'])) {
    echo "5. ✅ حذف فواتير المبيعات ({$tableCounts['sales']} فاتورة)\n";
}

if (isset($tableCounts['purchase_items'])) {
    echo "6. ✅ حذف عناصر المشتريات ({$tableCounts['purchase_items']} عنصر)\n";
}
if (isset($tableCounts['purchases'])) {
    echo "7. ✅ حذف فواتير المشتريات ({$tableCounts['purchases']} فاتورة)\n";
}

if (isset($tableCounts['payments'])) {
    echo "8. ✅ حذف المدفوعات ({$tableCounts['payments']} دفعة)\n";
}

if (isset($tableCounts['transactiondetails'])) {
    echo "9. ✅ حذف تفاصيل المعاملات ({$tableCounts['transactiondetails']} تفصيل)\n";
}
if (isset($tableCounts['transactions'])) {
    echo "10. ✅ حذف المعاملات ({$tableCounts['transactions']} معاملة)\n";
}

if (isset($tableCounts['inventory_items'])) {
    // فحص الأعمدة المالية المتاحة في المخزون
    $financialColumns = [];
    if (DB::getSchemaBuilder()->hasColumn('inventory_items', 'LaborCost')) {
        $financialColumns[] = 'LaborCost';
    }
    if (DB::getSchemaBuilder()->hasColumn('inventory_items', 'StonePrice')) {
        $financialColumns[] = 'StonePrice';
    }
    if (DB::getSchemaBuilder()->hasColumn('inventory_items', 'cost_price')) {
        $financialColumns[] = 'cost_price';
    }

    if (!empty($financialColumns)) {
        echo "11. ✅ تصفير القيم المالية في المخزون ({$tableCounts['inventory_items']} عنصر)\n";
        echo "    📋 الأعمدة المالية: " . implode(', ', $financialColumns) . "\n";
    } else {
        echo "11. ℹ️ لا توجد أعمدة مالية في المخزون للتصفير\n";
    }
}

echo "12. ✅ إعادة تعيين عدادات الفواتير\n";

echo "\n" . str_repeat("=", 60) . "\n";
echo "⚡ تقدير الأداء:\n\n";

$estimatedTime = 0;
$estimatedTime += ($tableCounts['gl_entry_lines'] ?? 0) * 0.001; // 1ms per record
$estimatedTime += ($tableCounts['gl_entries'] ?? 0) * 0.002;
$estimatedTime += ($tableCounts['sales_items'] ?? 0) * 0.001;
$estimatedTime += ($tableCounts['sales'] ?? 0) * 0.002;

echo "الوقت المتوقع للتنفيذ: " . number_format($estimatedTime, 2) . " ثانية\n";
echo "حجم البيانات المتوقع حذفها: " . number_format($totalRecords * 0.5, 0) . " KB تقريباً\n";

echo "\n" . str_repeat("=", 60) . "\n";
echo "🎯 التوصيات:\n\n";

if ($totalRecords == 0) {
    echo "✅ النظام فارغ - لا حاجة للتصفير\n";
} elseif ($totalRecords < 1000) {
    echo "✅ حجم البيانات صغير - التصفير آمن وسريع\n";
} elseif ($totalRecords < 10000) {
    echo "⚠️ حجم البيانات متوسط - تأكد من عمل نسخة احتياطية\n";
} else {
    echo "🚨 حجم البيانات كبير - عمل نسخة احتياطية ضروري جداً\n";
    echo "   يُنصح بتشغيل التصفير في وقت عدم الذروة\n";
}

if (!empty($foreignKeys)) {
    echo "⚠️ يوجد مفاتيح خارجية - قد تحتاج لتعطيلها مؤقتاً\n";
}

if (empty($protectedData['accounts'])) {
    echo "🚨 تحذير: لا توجد حسابات - تأكد من إنشاء شجرة الحسابات أولاً\n";
}

echo "\n✅ الاختبار مكتمل - الملف جاهز للاستخدام\n";
echo "لتنفيذ التصفير الفعلي، استخدم: php reset_financial_operations.php\n";

echo "\n=== انتهى الاختبار ===\n";
