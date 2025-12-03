<?php

namespace App\Services\Reports;

use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

/**
 * خدمة الإقفال السنوي (Year-End Closing)
 * 
 * تقوم هذه الخدمة بحساب الأرصدة النهائية لجميع الحسابات في نهاية السنة المالية
 * وتحديث جدول account_balances بهذه الأرصدة الافتتاحية للسنة القادمة
 */
class YearEndClosingService
{
    /**
     * معرف حساب الإيرادات الرئيسي
     */
    const REVENUE_ROOT_ACCOUNT_ID = 5;

    /**
     * معرف حساب المصروفات الرئيسي
     */
    const EXPENSE_ROOT_ACCOUNT_ID = 4;

    /**
     * معرف حساب أرباح وخسائر مرحلة (Retained Earnings)
     */
    const RETAINED_EARNINGS_ACCOUNT_ID = 302;

    /**
     * تنفيذ الإقفال السنوي
     * 
     * @param string $yearEndDate تاريخ نهاية السنة المالية (YYYY-MM-DD)
     * @return array نتائج الإقفال
     */
    public function closeYear(string $yearEndDate): array
    {
        $this->validateYearEndDate($yearEndDate);

        $startOfYear = date('Y-01-01', strtotime($yearEndDate));
        $results = [
            'year_end_date' => $yearEndDate,
            'accounts_processed' => 0,
            'revenue_total' => 0,
            'expense_total' => 0,
            'net_income' => 0,
            'success' => false,
        ];

        try {
            DB::beginTransaction();

            $allAccounts = $this->getAllAccounts();

            foreach ($allAccounts as $account) {
                $netBalance = $this->calculateAccountBalance(
                    $account->AccountID,
                    $startOfYear,
                    $yearEndDate
                );

                $isRevenueOrExpense = $this->isRevenueOrExpenseAccount($account->AccountType);

                if ($isRevenueOrExpense) {
                    if ($account->AccountType === 'Revenue') {
                        $results['revenue_total'] += $netBalance;
                    } else {
                        $results['expense_total'] += $netBalance;
                    }

                    $this->zeroOutAccount($account->AccountID);
                } else {
                    $this->updateOpeningBalance($account->AccountID, $netBalance);
                }

                $results['accounts_processed']++;
            }

            $results['net_income'] = $results['revenue_total'] - $results['expense_total'];

            if ($results['net_income'] != 0) {
                $this->recordRetainedEarningsEntry($results['net_income']);
            }

            DB::commit();
            $results['success'] = true;

        } catch (\Exception $e) {
            DB::rollBack();
            $results['error'] = $e->getMessage();
        }

        return $results;
    }

    /**
     * حساب رصيد الحساب للفترة
     */
    private function calculateAccountBalance(int $accountId, string $startDate, string $endDate): float
    {
        $balance = DB::table('gl_entry_lines as gel')
            ->join('gl_entries as ge', 'gel.entry_id', '=', 'ge.id')
            ->where('gel.account_id', $accountId)
            ->where('ge.entry_date', '>=', $startDate)
            ->where('ge.entry_date', '<=', $endDate)
            ->where('ge.status', 'posted')
            ->selectRaw('COALESCE(SUM(gel.debit - gel.credit), 0) as net_balance')
            ->value('net_balance');

        return (float) $balance;
    }

    /**
     * التحقق من أن الحساب من نوع إيراد أو مصروف
     */
    private function isRevenueOrExpenseAccount(string $accountType): bool
    {
        return in_array($accountType, ['Revenue', 'Expense']);
    }

    /**
     * تصفير حساب الإيراد أو المصروف
     */
    private function zeroOutAccount(int $accountId): void
    {
        DB::table('account_balances')
            ->where('AccountID', $accountId)
            ->update(['CurrentBalance' => 0]);
    }

    /**
     * تحديث الرصيد الافتتاحي للحساب
     */
    private function updateOpeningBalance(int $accountId, float $balance): void
    {
        DB::table('account_balances')
            ->updateOrInsert(
                ['AccountID' => $accountId],
                ['CurrentBalance' => $balance, 'updated_at' => now()]
            );
    }

    /**
     * تسجيل قيد الأرباح المرحلة
     */
    private function recordRetainedEarningsEntry(float $netIncome): void
    {
        $entryId = DB::table('gl_entries')->insertGetId([
            'entry_date' => now()->toDateString(),
            'reference' => 'CLOSING-' . now()->format('YmdHis'),
            'description' => 'قيد الإقفال السنوي - ترحيل الأرباح والخسائر',
            'status' => 'posted',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        if ($netIncome > 0) {
            DB::table('gl_entry_lines')->insert([
                'entry_id' => $entryId,
                'account_id' => self::REVENUE_ROOT_ACCOUNT_ID,
                'debit' => $netIncome,
                'credit' => 0,
                'description' => 'تصفية الإيرادات',
            ]);

            DB::table('gl_entry_lines')->insert([
                'entry_id' => $entryId,
                'account_id' => self::RETAINED_EARNINGS_ACCOUNT_ID,
                'debit' => 0,
                'credit' => $netIncome,
                'description' => 'ترحيل الربح',
            ]);
        } else {
            DB::table('gl_entry_lines')->insert([
                'entry_id' => $entryId,
                'account_id' => self::EXPENSE_ROOT_ACCOUNT_ID,
                'debit' => 0,
                'credit' => abs($netIncome),
                'description' => 'تصفية المصروفات',
            ]);

            DB::table('gl_entry_lines')->insert([
                'entry_id' => $entryId,
                'account_id' => self::RETAINED_EARNINGS_ACCOUNT_ID,
                'debit' => abs($netIncome),
                'credit' => 0,
                'description' => 'ترحيل الخسارة',
            ]);
        }
    }

    /**
     * جلب جميع الحسابات المفعلة
     */
    private function getAllAccounts()
    {
        return DB::table('accounts')
            ->where(function($q) {
                $q->where('is_group', 0)->orWhereNull('is_group');
            })
            ->when(\Schema::hasColumn('accounts', 'IsActive'), function($q) {
                $q->where('IsActive', 1);
            })
            ->get();
    }

    /**
     * التحقق من صحة تاريخ نهاية السنة
     */
    private function validateYearEndDate(string $yearEndDate): void
    {
        try {
            Carbon::createFromFormat('Y-m-d', $yearEndDate);
        } catch (\Exception $e) {
            throw new \InvalidArgumentException("تاريخ غير صحيح: {$yearEndDate}");
        }
    }
}
