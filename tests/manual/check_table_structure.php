<?php
require __DIR__.'/vendor/autoload.php';
$app = require_once __DIR__.'/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use Illuminate\Support\Facades\DB;

echo "=== فحص هيكل الجداول المالية ===\n\n";

$financialTables = [
    'gl_entries' => 'القيود المحاسبية',
    'gl_entry_lines' => 'سطور القيود المحاسبية',
    'account_balances' => 'أرصدة الحسابات',
    'inventory_items' => 'عناصر المخزون',
    'transactions' => 'المعاملات',
    'transactiondetails' => 'تفاصيل المعاملات',
    'sales' => 'المبيعات',
    'purchases' => 'المشتريات',
    'payments' => 'المدفوعات'
];

foreach ($financialTables as $table => $description) {
    echo "🔍 فحص جدول: {$description} ({$table})\n";
    
    if (!DB::getSchemaBuilder()->hasTable($table)) {
        echo "   ❌ الجدول غير موجود\n\n";
        continue;
    }
    
    try {
        // عدد السجلات
        $count = DB::table($table)->count();
        echo "   📊 عدد السجلات: {$count}\n";
        
        // هيكل الجدول
        $columns = DB::select("SHOW COLUMNS FROM `{$table}`");
        echo "   📋 الأعمدة:\n";
        
        foreach ($columns as $column) {
            $nullable = $column->Null === 'YES' ? 'NULL' : 'NOT NULL';
            $default = $column->Default !== null ? "DEFAULT '{$column->Default}'" : '';
            $key = $column->Key ? "({$column->Key})" : '';
            
            echo sprintf("      %-20s %-15s %-10s %-15s %s\n", 
                $column->Field, 
                $column->Type, 
                $nullable, 
                $default,
                $key
            );
        }
        
        // فحص المفاتيح الخارجية
        $foreignKeys = DB::select("
            SELECT 
                COLUMN_NAME,
                REFERENCED_TABLE_NAME,
                REFERENCED_COLUMN_NAME
            FROM information_schema.KEY_COLUMN_USAGE 
            WHERE TABLE_SCHEMA = DATABASE() 
            AND TABLE_NAME = '{$table}' 
            AND REFERENCED_TABLE_NAME IS NOT NULL
        ");
        
        if (!empty($foreignKeys)) {
            echo "   🔗 المفاتيح الخارجية:\n";
            foreach ($foreignKeys as $fk) {
                echo "      {$fk->COLUMN_NAME} -> {$fk->REFERENCED_TABLE_NAME}.{$fk->REFERENCED_COLUMN_NAME}\n";
            }
        }
        
        // عرض عينة من البيانات إذا كان الجدول يحتوي على سجلات
        if ($count > 0 && $count <= 5) {
            echo "   📄 عينة من البيانات:\n";
            $sample = DB::table($table)->limit(3)->get();
            foreach ($sample as $row) {
                $data = (array) $row;
                $preview = [];
                $i = 0;
                foreach ($data as $key => $value) {
                    if ($i >= 3) break; // عرض أول 3 أعمدة فقط
                    $preview[] = "{$key}: " . (strlen($value) > 20 ? substr($value, 0, 20) . '...' : $value);
                    $i++;
                }
                echo "      " . implode(' | ', $preview) . "\n";
            }
        }
        
    } catch (Exception $e) {
        echo "   ❌ خطأ في فحص الجدول: " . $e->getMessage() . "\n";
    }
    
    echo "\n" . str_repeat("-", 80) . "\n\n";
}

// فحص خاص للجداول المهمة
echo "🎯 فحص خاص للأعمدة المالية في المخزون:\n\n";

if (DB::getSchemaBuilder()->hasTable('inventory_items')) {
    $financialColumns = [
        'LaborCost' => 'تكلفة المصنعية',
        'StonePrice' => 'سعر الأحجار',
        'cost_price' => 'تكلفة الشراء',
        'PurchasePrice' => 'سعر الشراء',
        'TotalCost' => 'التكلفة الإجمالية',
        'SellPrice' => 'سعر البيع'
    ];
    
    foreach ($financialColumns as $column => $description) {
        if (DB::getSchemaBuilder()->hasColumn('inventory_items', $column)) {
            // حساب إجمالي القيم في هذا العمود
            $total = DB::table('inventory_items')->sum($column);
            echo "   ✅ {$description} ({$column}): إجمالي = " . number_format($total, 2) . "\n";
        } else {
            echo "   ❌ {$description} ({$column}): غير موجود\n";
        }
    }
}

echo "\n" . str_repeat("=", 80) . "\n";
echo "🏁 انتهى فحص هيكل الجداول\n";
echo "💡 استخدم هذه المعلومات لتخصيص ملف التصفير حسب هيكل قاعدة البيانات\n";
