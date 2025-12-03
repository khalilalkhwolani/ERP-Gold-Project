<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class ChartAccountsSeeder extends Seeder
{
    public function run(): void
    {
        $now = now();

        // Ensure roots exist
        $roots = DB::table('chart_accounts')->pluck('id','code');
        $ensure = function(string $code, string $name, string $root, ?string $nature, bool $isGroup, int $position, ?int $parentId = null) use ($now, &$roots) {
            $exists = DB::table('chart_accounts')->where('code',$code)->first();
            if ($exists) return (int)$exists->id;
            DB::table('chart_accounts')->insert([
                'parent_id' => $parentId,
                'code'      => $code,
                'name'      => $name,
                'root'      => $root,
                'nature'    => $nature,
                'is_group'  => $isGroup,
                'position'  => $position,
                'created_at'=> $now,
                'updated_at'=> $now,
            ]);
            $id = (int) DB::getPdo()->lastInsertId();
            $roots[$code] = $id;
            return $id;
        };

        // Root groups
        $assetsId     = $ensure('1', 'الأصول', 'assets', 'debit', true, 1, null);
        $liabId       = $ensure('2', 'الخصوم', 'liabilities', 'credit', true, 2, null);
        $equityId     = $ensure('3', 'رأس المال وحقوق الملكية', 'equity', 'credit', true, 3, null);
        $incomeId     = $ensure('4', 'الإيرادات', 'income', 'credit', true, 4, null);
        $expensesId   = $ensure('5', 'المصروفات', 'expenses', 'debit', true, 5, null);

        // Inventory new gold and scrap under assets (1.2.3.1 / 1.2.3.2)
        $assetsCurrentId = $ensure('1.2', 'الأصول المتداولة', 'assets', 'debit', true, 10, $assetsId);
        $inventoryGroup  = $ensure('1.2.3', 'المخزون', 'assets', 'debit', true, 20, $assetsCurrentId);
        $invNew          = $ensure('1.2.3.1', 'مخزون ذهب جديد', 'assets', 'debit', false, 21, $inventoryGroup);
        $invScrap        = $ensure('1.2.3.2', 'مخزون ذهب كسر', 'assets', 'debit', false, 22, $inventoryGroup);

        // Cashbox under assets (1.2.1.1)
        $cashGroup       = $ensure('1.2.1', 'النقد وما في حكمه', 'assets', 'debit', true, 15, $assetsCurrentId);
        $cashMain        = $ensure('1.2.1.1', 'صندوق رئيسي', 'assets', 'debit', false, 16, $cashGroup);

        // Suppliers under liabilities (2.1.1.1)
        $liabCurrentId   = $ensure('2.1', 'الخصوم المتداولة', 'liabilities', 'credit', true, 10, $liabId);
        $apGroup         = $ensure('2.1.1', 'ذمم موردين', 'liabilities', 'credit', true, 20, $liabCurrentId);
        $apMain          = $ensure('2.1.1.1', 'ذمم موردين رئيسية', 'liabilities', 'credit', false, 21, $apGroup);
    }
}