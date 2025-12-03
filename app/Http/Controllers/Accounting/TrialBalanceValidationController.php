<?php

namespace App\Http\Controllers\Accounting;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class TrialBalanceValidationController extends Controller
{
    /**
     * صفحة التحقق من صحة ميزان المراجعة
     */
    public function index()
    {
        $validationResults = $this->runValidationChecks();
        return view('admin.trial_balance_validation', compact('validationResults'));
    }

    /**
     * تشغيل جميع فحوصات التحقق
     */
    public function runValidationChecks()
    {
        $checks = [];

        // 1) توازن الميزان
        $checks['balance_check'] = $this->checkTrialBalanceBalance();
        // 2) الأرصدة الافتتاحية
        $checks['opening_balances'] = $this->checkOpeningBalances();
        // 3) القيود المعلقة
        $checks['pending_entries'] = $this->checkPendingEntries();
        // 4) الحسابات بدون نوع
        $checks['accounts_without_type'] = $this->checkAccountsWithoutType();
        // 5) القيود غير المتوازنة
        $checks['unbalanced_entries'] = $this->checkUnbalancedEntries();
        // 6) الحسابات المكررة
        $checks['duplicate_accounts'] = $this->checkDuplicateAccounts();

        return $checks;
    }

    /**
     * فحص توازن ميزان المراجعة
     */
    private function checkTrialBalanceBalance()
    {
        $hasLines   = Schema::hasTable('gl_entry_lines');
        $hasEntries = Schema::hasTable('gl_entries');

        if ($hasLines && $hasEntries) {
            $statusCol = Schema::hasColumn('gl_entries','status') ? 'status' : (Schema::hasColumn('gl_entries','Status') ? 'Status' : null);

            $q = DB::table('gl_entry_lines as gel')
                ->join('gl_entries as ge', 'ge.id', '=', 'gel.entry_id')
                ->selectRaw('SUM(gel.debit) as total_debit, SUM(gel.credit) as total_credit');

            if ($statusCol) {
                $q->whereRaw("LOWER(ge.$statusCol) = 'posted'");
            }

            $totals = $q->first();
        } else {
            // Fallback: من account_balances
            $balCol = Schema::hasColumn('account_balances','current_balance') ? 'current_balance' : (Schema::hasColumn('account_balances','CurrentBalance') ? 'CurrentBalance' : null);
            if (!$balCol) {
                return [
                    'status' => 'info',
                    'message' => 'لا توجد جداول GL ولا عمود رصيد في account_balances',
                    'total_debit' => 0,
                    'total_credit' => 0,
                    'difference' => 0,
                ];
            }

            $totals = DB::table('account_balances')
                ->selectRaw("SUM(CASE WHEN $balCol > 0 THEN $balCol ELSE 0 END) as total_debit,
                              SUM(CASE WHEN $balCol < 0 THEN ABS($balCol) ELSE 0 END) as total_credit")
                ->first();
        }

        $totalDebit  = (float) ($totals->total_debit ?? 0);
        $totalCredit = (float) ($totals->total_credit ?? 0);
        $difference  = abs($totalDebit - $totalCredit);
        $isBalanced  = $difference < 0.01;

        return [
            'status' => $isBalanced ? 'success' : 'error',
            'message' => $isBalanced ? 'الميزان متوازن' : 'الميزان غير متوازن',
            'total_debit' => $totalDebit,
            'total_credit' => $totalCredit,
            'difference' => $difference,
        ];
    }

    /**
     * فحص الأرصدة الافتتاحية
     */
    private function checkOpeningBalances()
    {
        $issues = [];

        // كشف الحسابات النهائية (غير مجموعات) التي لا تملك أي رصيد
        $acctBalAcctCol = Schema::hasColumn('account_balances','account_id') ? 'account_id' : (Schema::hasColumn('account_balances','AccountID') ? 'AccountID' : null);
        $isGroupExists  = Schema::hasColumn('accounts','is_group');

        $q = DB::table('accounts as a')
            ->leftJoin('account_balances as b', $acctBalAcctCol ? ("b.$acctBalAcctCol") : 'b.AccountID', '=', 'a.AccountID');

        if ($isGroupExists) {
            $q->where(function($qq){
                $qq->where('a.is_group', 0)->orWhereNull('a.is_group');
            });
        }

        if (Schema::hasColumn('accounts','IsActive')) {
            $q->where('a.IsActive', 1);
        }

        if ($acctBalAcctCol) {
            $q->whereNull("b.$acctBalAcctCol");
        } else {
            $q->whereNull('b.AccountID');
        }

        $accountsWithoutBalance = (int) $q->count();

        if ($accountsWithoutBalance > 0) {
            $issues[] = [
                'type' => 'warning',
                'message' => "يوجد {$accountsWithoutBalance} حساب بدون رصيد افتتاحي",
                'count' => $accountsWithoutBalance,
            ];
        }

        // فحص الأرصدة الصفرية
        $balCol = Schema::hasColumn('account_balances','current_balance') ? 'current_balance' : (Schema::hasColumn('account_balances','CurrentBalance') ? 'CurrentBalance' : null);
        if ($balCol) {
            $zeroBalances = (int) DB::table('account_balances')->where($balCol, 0)->count();
            if ($zeroBalances > 0) {
                $issues[] = [
                    'type' => 'info',
                    'message' => "يوجد {$zeroBalances} حساب برصيد صفري",
                    'count' => $zeroBalances,
                ];
            }
        }

        return [
            'status' => empty($issues) ? 'success' : 'warning',
            'issues' => $issues,
        ];
    }

    /**
     * فحص القيود المعلقة
     */
    private function checkPendingEntries()
    {
        if (!Schema::hasTable('gl_entries')) {
            return [
                'status' => 'info',
                'message' => 'جدول القيود غير متوفر',
            ];
        }

        $statusCol = Schema::hasColumn('gl_entries','status') ? 'status' : (Schema::hasColumn('gl_entries','Status') ? 'Status' : null);

        if (!$statusCol) {
            // لا يوجد عمود حالة؛ نفترض عدم وجود قيود معلقة
            return [
                'status' => 'success',
                'message' => 'لا يوجد عمود حالة للقيود، نعتبر لا توجد قيود معلقة',
                'count' => 0,
            ];
        }

        $pendingCount = DB::table('gl_entries as ge')
            ->where(function($q) use ($statusCol) {
                $q->whereNull("ge.$statusCol")
                  ->orWhereRaw("LOWER(ge.$statusCol) <> 'posted'");
            })
            ->count();

        return [
            'status' => $pendingCount > 0 ? 'warning' : 'success',
            'message' => $pendingCount > 0 ? "يوجد {$pendingCount} قيد معلق" : 'جميع القيود مرحلة',
            'count' => $pendingCount,
        ];
    }

    /**
     * فحص الحسابات بدون نوع
     */
    private function checkAccountsWithoutType()
    {
        $isGroupExists = Schema::hasColumn('accounts','is_group');

        $q = DB::table('accounts as a');
        if ($isGroupExists) {
            $q->where(function($qq){
                $qq->where('a.is_group', 0)->orWhereNull('a.is_group');
            });
        }

        $q->where(function($qq){
            // NULL فعليًا أو نصيًا أو نص فارغ
            $qq->whereNull('a.AccountType')
               ->orWhereRaw("TRIM(COALESCE(a.AccountType,'')) = ''")
               ->orWhere('a.AccountType', 'NULL');
        });

        $accountsWithoutType = (int) $q->count();

        return [
            'status' => $accountsWithoutType > 0 ? 'error' : 'success',
            'message' => $accountsWithoutType > 0 ? "يوجد {$accountsWithoutType} حساب بدون نوع محدد" : 'جميع الحسابات لها أنواع محددة',
            'count' => $accountsWithoutType,
        ];
    }

    /**
     * فحص القيود غير المتوازنة
     */
    private function checkUnbalancedEntries()
    {
        $hasLines   = Schema::hasTable('gl_entry_lines');
        $hasEntries = Schema::hasTable('gl_entries');

        if (!($hasLines && $hasEntries)) {
            return [
                'status' => 'info',
                'message' => 'جداول GL غير متوفرة',
            ];
        }

        $statusCol = Schema::hasColumn('gl_entries','status') ? 'status' : (Schema::hasColumn('gl_entries','Status') ? 'Status' : null);

        $q = DB::table('gl_entry_lines as gel')
            ->join('gl_entries as ge', 'ge.id', '=', 'gel.entry_id')
            ->select('gel.entry_id')
            ->selectRaw('SUM(gel.debit) as d, SUM(gel.credit) as c')
            ->groupBy('gel.entry_id')
            ->havingRaw('ABS(SUM(gel.debit) - SUM(gel.credit)) > 0.01');

        if ($statusCol) {
            $q->whereRaw("LOWER(ge.$statusCol) = 'posted'");
        }

        $unbalancedEntries = (int) $q->count();

        return [
            'status' => $unbalancedEntries > 0 ? 'error' : 'success',
            'message' => $unbalancedEntries > 0 ? "يوجد {$unbalancedEntries} قيد غير متوازن" : 'جميع القيود متوازنة',
            'count' => $unbalancedEntries,
        ];
    }

    /**
     * فحص الحسابات المكررة
     */
    private function checkDuplicateAccounts()
    {
        $duplicates = (int) DB::table('accounts')
            ->select('AccountName')
            ->groupBy('AccountName')
            ->havingRaw('COUNT(*) > 1')
            ->count();

        return [
            'status' => $duplicates > 0 ? 'warning' : 'success',
            'message' => $duplicates > 0 ? "يوجد {$duplicates} اسم حساب مكرر" : 'لا توجد أسماء حسابات مكررة',
            'count' => $duplicates,
        ];
    }

    /**
     * إصلاح الأرصدة الافتتاحية
     */
    public function fixOpeningBalances(Request $request)
    {
        try {
            DB::beginTransaction();

            $acctBalAcctCol = Schema::hasColumn('account_balances','account_id') ? 'account_id' : (Schema::hasColumn('account_balances','AccountID') ? 'AccountID' : null);
            $isGroupExists  = Schema::hasColumn('accounts','is_group');

            $q = DB::table('accounts as a')
                ->leftJoin('account_balances as b', $acctBalAcctCol ? ("b.$acctBalAcctCol") : 'b.AccountID', '=', 'a.AccountID');

            if ($isGroupExists) {
                $q->where(function($qq){
                    $qq->where('a.is_group', 0)->orWhereNull('a.is_group');
                });
            }

            if (Schema::hasColumn('accounts','IsActive')) {
                $q->where('a.IsActive', 1);
            }

            if ($acctBalAcctCol) {
                $q->whereNull("b.$acctBalAcctCol");
            } else {
                $q->whereNull('b.AccountID');
            }

            $missing = $q->select('a.AccountID')->get();

            $curCol   = Schema::hasColumn('account_balances','current_balance') ? 'current_balance' : 'CurrentBalance';
            $currCol  = Schema::hasColumn('account_balances','currency_id') ? 'currency_id' : 'CurrencyID';
            $acctCol  = $acctBalAcctCol ?: 'AccountID';

            foreach ($missing as $row) {
                DB::table('account_balances')->insert([
                    $acctCol => $row->AccountID,
                    $currCol => 1, // العملة الافتراضية
                    $curCol  => 0,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => 'تم إصلاح الأرصدة الافتتاحية بنجاح',
                'fixed_count' => $missing->count(),
            ]);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'success' => false,
                'message' => 'حدث خطأ أثناء الإصلاح: ' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * إعادة حساب الأرصدة من القيود (مع بُعد العملة)
     */
    public function recalculateBalances(Request $request)
    {
        $hasLines   = Schema::hasTable('gl_entry_lines');
        $hasEntries = Schema::hasTable('gl_entries');

        if (!($hasLines && $hasEntries)) {
            return response()->json([
                'success' => false,
                'message' => 'جداول GL غير متوفرة',
            ], 400);
        }

        try {
            DB::beginTransaction();

            $statusCol = Schema::hasColumn('gl_entries','status') ? 'status' : (Schema::hasColumn('gl_entries','Status') ? 'Status' : null);

            $balancesQ = DB::table('gl_entry_lines as gel')
                ->join('gl_entries as ge', 'ge.id', '=', 'gel.entry_id')
                ->select('gel.account_id', 'ge.currency_id')
                ->selectRaw('SUM(gel.debit - gel.credit) as net_balance')
                ->groupBy('gel.account_id', 'ge.currency_id');

            if ($statusCol) {
                $balancesQ->whereRaw("LOWER(ge.$statusCol) = 'posted'");
            }

            $balances = $balancesQ->get();

            // إعداد أعمدة account_balances حسب المخطط
            $acctCol  = Schema::hasColumn('account_balances','account_id') ? 'account_id' : 'AccountID';
            $currCol  = Schema::hasColumn('account_balances','currency_id') ? 'currency_id' : 'CurrencyID';
            $balCol   = Schema::hasColumn('account_balances','current_balance') ? 'current_balance' : 'CurrentBalance';

            foreach ($balances as $b) {
                DB::table('account_balances')->updateOrInsert(
                    [ $acctCol => $b->account_id, $currCol => $b->currency_id ],
                    [ $balCol => $b->net_balance, 'updated_at' => now() ]
                );
            }

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => 'تم إعادة حساب الأرصدة بنجاح',
                'updated_count' => $balances->count(),
            ]);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'success' => false,
                'message' => 'حدث خطأ أثناء إعادة الحساب: ' . $e->getMessage(),
            ], 500);
        }
    }
}
