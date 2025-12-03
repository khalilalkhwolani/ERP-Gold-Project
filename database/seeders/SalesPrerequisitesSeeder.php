<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class SalesPrerequisitesSeeder extends Seeder
{
    public function run(): void
    {
        // Ensure essential chart accounts exist by code and grab their IDs
        $getIdByCode = function(string $code, string $name, string $root, ?string $nature, bool $isGroup, int $position, ?int $parentId = null) {
            $row = DB::table('chart_accounts')->where('code', $code)->first();
            if ($row) return (int) $row->id;
            DB::table('chart_accounts')->insert([
                'parent_id' => $parentId,
                'code'      => $code,
                'name'      => $name,
                'root'      => $root,
                'nature'    => $nature,
                'is_group'  => $isGroup,
                'position'  => $position,
                'created_at'=> now(),
                'updated_at'=> now(),
            ]);
            return (int) DB::getPdo()->lastInsertId();
        };

        // Roots (idempotent)
        $assetsId   = $getIdByCode('1',   'الأصول', 'assets', 'debit',  true, 1, null);
        $liabId     = $getIdByCode('2',   'الخصوم', 'liabilities', 'credit', true, 2, null);
        $incomeId   = $getIdByCode('4',   'الإيرادات', 'income', 'credit', true, 4, null);
        $expenseId  = $getIdByCode('5',   'المصروفات', 'expenses', 'debit', true, 5, null);

        // Subtrees
        $assetsCurrentId = $getIdByCode('1.2', 'الأصول المتداولة', 'assets', 'debit', true, 10, $assetsId);
        $cashGroupId     = $getIdByCode('1.2.1', 'النقد وما في حكمه', 'assets', 'debit', true, 15, $assetsCurrentId);
        $cashYERId       = $getIdByCode('1.2.1.1', 'صندوق ريال يمني', 'assets', 'debit', false, 16, $cashGroupId);
        $cashCardId      = $getIdByCode('1.2.1.2', 'حساب البطاقة', 'assets', 'debit', false, 17, $cashGroupId);
        $cashBankId      = $getIdByCode('1.2.1.3', 'حساب البنك', 'assets', 'debit', false, 18, $cashGroupId);

        $inventoryGroup  = $getIdByCode('1.2.3', 'المخزون', 'assets', 'debit', true, 20, $assetsCurrentId);
        $invNewId        = $getIdByCode('1.2.3.1', 'مخزون ذهب جديد', 'assets', 'debit', false, 21, $inventoryGroup);
        $invScrapId      = $getIdByCode('1.2.3.2', 'مخزون ذهب كسر', 'assets', 'debit', false, 22, $inventoryGroup);

        $incomeSalesId   = $getIdByCode('4.1',   'إيرادات المبيعات', 'income', 'credit', true, 10, $incomeId);
        $incomeGoldId    = $getIdByCode('4.1.1.1', 'إيرادات مبيعات الذهب', 'income', 'credit', false, 11, $incomeSalesId);
        $incomeMakingId  = $getIdByCode('4.1.1.2', 'إيرادات المصنعية والأجور', 'income', 'credit', false, 12, $incomeSalesId);

        $cogsGroupId     = $getIdByCode('5.1',   'تكلفة المبيعات', 'expenses', 'debit', true, 10, $expenseId);
        $cogsGoldId      = $getIdByCode('5.1.1.1', 'تكلفة الذهب المباع', 'expenses', 'debit', false, 11, $cogsGroupId);

        // Ensure customers group exists in accounts tree
        // accounts table (legacy): need a group "العملاء (1.2.4.1)"
        $customersGroup = DB::table('accounts')->where('AccountName', 'العملاء')->first();
        if (!$customersGroup) {
            // Ensure parent nodes
            $currentAssets = DB::table('accounts')->where('AccountName', 'الأصول المتداولة')->first();
            if (!$currentAssets) {
                $assets = DB::table('accounts')->where('AccountName', 'الأصول')->first();
                $assetsAccId = $assets ? (int)$assets->AccountID : (int) DB::table('accounts')->insertGetId([
                    'ParentAccountID' => null,
                    'is_group'   => 1,
                    'AccountName'=> 'الأصول',
                    'ParentAccountID' => null,
                    'AccountType' => 'Asset',
                    'IsActive' => 1,
                ]);
                $currentAssetsId = (int) DB::table('accounts')->insertGetId([
                    'ParentAccountID' => $assetsAccId,
                    'is_group'   => 1,
                    'AccountName'=> 'الأصول المتداولة',
                    'ParentAccountID' => $assetsAccId,
                    'AccountType' => 'Asset',
                    'IsActive' => 1,
                ]);
            } else {
                $currentAssetsId = (int) $currentAssets->AccountID;
            }

            $debtors = DB::table('accounts')->where('Identifier', '1.2.4')->first();
            $debtorsId = $debtors ? (int)$debtors->AccountID : (int) DB::table('accounts')->insertGetId([
                
                'is_group'   => 1,
                'AccountName'=> 'المدينون',
                'ParentAccountID' => $currentAssetsId,
                'AccountType' => 'Asset',
                'IsActive' => 1,
            ]);

            DB::table('accounts')->insert([
                'Identifier' => '1.2.4.1',
                'is_group'   => 1,
                'AccountName'=> 'العملاء',
                'ParentAccountID' => $debtorsId,
                'AccountType' => 'Customer',
                'IsActive' => 1,
            ]);
        }

        // Ensure default cash customer exists under 1.2.4.1
        $customersGroup = DB::table('accounts')->where('Identifier', '1.2.4.1')->first();
        $cashCustomer = DB::table('accounts')->where('Identifier', '1.2.4.1.0')->first();
        if (!$cashCustomer && $customersGroup) {
            DB::table('accounts')->insert([
                'Identifier' => '1.2.4.1.0',
                'is_group'   => 0,
                'AccountName'=> 'عميل نقدي',
                'ParentAccountID' => (int)$customersGroup->AccountID,
                'AccountType' => 'Customer',
                'IsActive' => 1,
            ]);
        }

        // Hint: mapping IDs are now ensured in chart_accounts via codes you provided.
    }
}