<?php
require __DIR__.'/vendor/autoload.php';
$app = require_once __DIR__.'/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use Illuminate\Support\Facades\DB;

echo "=== فحص هيكل جداول GL ===\n\n";

// فحص هيكل جدول gl_entries
echo "1. هيكل جدول gl_entries:\n";
$glEntriesColumns = DB::select('DESCRIBE gl_entries');
foreach ($glEntriesColumns as $column) {
    echo "   - {$column->Field} ({$column->Type})\n";
}

echo "\n2. هيكل جدول gl_entry_lines:\n";
$glLinesColumns = DB::select('DESCRIBE gl_entry_lines');
foreach ($glLinesColumns as $column) {
    echo "   - {$column->Field} ({$column->Type})\n";
}

echo "\n3. عينة من البيانات الموجودة:\n";
$sampleEntry = DB::table('gl_entries')->first();
if ($sampleEntry) {
    echo "   عينة من gl_entries:\n";
    foreach ($sampleEntry as $key => $value) {
        echo "   - $key: $value\n";
    }
}

echo "\n=== انتهى الفحص ===\n";
