<?php

namespace App\Services\Reports;

use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

/**
 * خدمة تقرير قائمة الدخل (الأرباح والخسائر)
 * 
 * تقوم هذه الخدمة بحساب صافي الربح أو الخسارة للشركة خلال فترة زمنية محددة
 * عن طريق تجميع كل الإيرادات وطرح كل المصروفات منها.
 * 
 * يعتمد التقرير على البيانات المسجلة في:
 * - جدول gl_entries (القيود المحاسبية الرئيسية)
 * - جدول gl_entry_lines (تفاصيل القيود المحاسبية)
 * - جدول accounts (شجرة الحسابات)
 * 
 * @package App\Services\Reports
 * @author Gold Trading System
 * @version 1.0
 */
class IncomeStatementService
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
     * إنشاء تقرير قائمة الدخل
     * 
     * @param string $startDate تاريخ البداية (YYYY-MM-DD)
     * @param string $endDate تاريخ النهاية (YYYY-MM-DD)
     * @param int|null $currencyId معرف العملة (اختياري)
     * @return array تقرير قائمة الدخل الكامل
     */
    public function generateIncomeStatement(string $startDate, string $endDate, ?int $currencyId = null): array
    {
        // التحقق من صحة التواريخ
        $this->validateDateRange($startDate, $endDate);
        
        // الخطوة 1: تحديد الحسابات الرئيسية
        $rootAccounts = $this->getRootAccounts();
        
        // الخطوة 2: جلب شجرة الحسابات الفرعية
        $revenueAccounts = $this->getChildAccounts(self::REVENUE_ROOT_ACCOUNT_ID);
        $expenseAccounts = $this->getChildAccounts(self::EXPENSE_ROOT_ACCOUNT_ID);
        
        // الخطوة 3: حساب الإيرادات
        $revenueData = $this->calculateRevenueBalances($revenueAccounts, $startDate, $endDate, $currencyId);
        
        // الخطوة 4: حساب المصروفات
        $expenseData = $this->calculateExpenseBalances($expenseAccounts, $startDate, $endDate, $currencyId);
        
        // الخطوة 5: حساب صافي الربح/الخسارة
        $netProfit = $revenueData['total'] - $expenseData['total'];
        
        // الخطوة 6: بناء التقرير التفصيلي
        $detailedReport = $this->buildDetailedReport($revenueData, $expenseData, $netProfit);
        
        return [
            'period' => [
                'start_date' => $startDate,
                'end_date' => $endDate,
                'currency_id' => $currencyId
            ],
            'summary' => [
                'total_revenue' => $revenueData['total'],
                'total_expense' => $expenseData['total'],
                'net_profit' => $netProfit,
                'is_profit' => $netProfit >= 0
            ],
            'revenue_details' => $revenueData['details'],
            'expense_details' => $expenseData['details'],
            'detailed_report' => $detailedReport,
            'generated_at' => now()->toDateTimeString()
        ];
    }
    
    /**
     * التحقق من صحة نطاق التواريخ
     * 
     * @param string $startDate
     * @param string $endDate
     * @throws \InvalidArgumentException
     */
    private function validateDateRange(string $startDate, string $endDate): void
    {
        try {
            $start = Carbon::parse($startDate);
            $end = Carbon::parse($endDate);
            
            if ($start->gt($end)) {
                throw new \InvalidArgumentException('تاريخ البداية يجب أن يكون قبل تاريخ النهاية');
            }
            
            if ($start->diffInDays($end) > 365) {
                throw new \InvalidArgumentException('لا يمكن أن تتجاوز الفترة سنة واحدة');
            }
            
        } catch (\Exception $e) {
            throw new \InvalidArgumentException('تنسيق التاريخ غير صحيح: ' . $e->getMessage());
        }
    }
    
    /**
     * جلب الحسابات الجذرية (الإيرادات والمصروفات)
     * 
     * @return array
     */
    private function getRootAccounts(): array
    {
        return DB::table('accounts')
            ->whereIn('AccountID', [self::REVENUE_ROOT_ACCOUNT_ID, self::EXPENSE_ROOT_ACCOUNT_ID])
            ->get()
            ->keyBy('AccountID')
            ->toArray();
    }
    
    /**
     * جلب جميع الحسابات الفرعية لحساب معين (Recursive)
     * 
     * @param int $parentAccountId معرف الحساب الأب
     * @return array قائمة معرفات الحسابات الفرعية
     */
    private function getChildAccounts(int $parentAccountId): array
    {
        $childAccounts = [];
        
        // استخدام CTE (Common Table Expression) للاستعلام المتكرر
        $query = "
            WITH RECURSIVE account_tree AS (
                -- Base case: الحساب الأب
                SELECT AccountID, AccountName, ParentAccountID, AccountType, 0 as level
                FROM accounts 
                WHERE AccountID = ?
                
                UNION ALL
                
                -- Recursive case: الحسابات الفرعية
                SELECT a.AccountID, a.AccountName, a.ParentAccountID, a.AccountType, at.level + 1
                FROM accounts a
                INNER JOIN account_tree at ON a.ParentAccountID = at.AccountID
                WHERE a.IsActive = 1
            )
            SELECT AccountID, AccountName, AccountType, level
            FROM account_tree 
            WHERE level > 0
            ORDER BY level, AccountID
        ";
        
        $results = DB::select($query, [$parentAccountId]);
        
        foreach ($results as $account) {
            $childAccounts[] = [
                'AccountID' => $account->AccountID,
                'AccountName' => $account->AccountName,
                'AccountType' => $account->AccountType,
                'level' => $account->level
            ];
        }
        
        return $childAccounts;
    }
    
    /**
     * حساب أرصدة الإيرادات
     * 
     * المنطق المحاسبي: رصيد حسابات الإيرادات بطبيعته دائن
     * لذلك يتم حساب الرصيد كـ (مجموع الدائن - مجموع المدين)
     * 
     * @param array $revenueAccounts قائمة حسابات الإيرادات
     * @param string $startDate تاريخ البداية
     * @param string $endDate تاريخ النهاية
     * @param int|null $currencyId معرف العملة
     * @return array
     */
    private function calculateRevenueBalances(array $revenueAccounts, string $startDate, string $endDate, ?int $currencyId = null): array
    {
        if (empty($revenueAccounts)) {
            return ['total' => 0, 'details' => []];
        }
        
        $accountIds = array_column($revenueAccounts, 'AccountID');
        
        // حساب الرصيد لكل حساب على حدة
        $query = DB::table('gl_entry_lines as lines')
            ->join('gl_entries as entries', 'lines.entry_id', '=', 'entries.id')
            ->join('accounts as acc', 'lines.account_id', '=', 'acc.AccountID')
            ->select([
                'lines.account_id',
                'acc.AccountName',
                'acc.AccountType',
                DB::raw('SUM(lines.credit) as total_credit'),
                DB::raw('SUM(lines.debit) as total_debit'),
                DB::raw('SUM(lines.credit) - SUM(lines.debit) as balance')
            ])
            ->whereIn('lines.account_id', $accountIds)
            ->whereBetween('entries.entry_date', [$startDate, $endDate])
            ->where('entries.status', 'posted');
        
        if ($currencyId) {
            $query->where('entries.currency_id', $currencyId);
        }
        
        $results = $query->groupBy(['lines.account_id', 'acc.AccountName', 'acc.AccountType'])
            ->orderBy('lines.account_id')
            ->get();
        
        $total = 0;
        $details = [];
        
        foreach ($results as $result) {
            $balance = (float) $result->balance;
            $total += $balance;
            
            $details[] = [
                'account_id' => $result->account_id,
                'account_name' => $result->AccountName,
                'account_type' => $result->AccountType,
                'total_credit' => (float) $result->total_credit,
                'total_debit' => (float) $result->total_debit,
                'balance' => $balance
            ];
        }
        
        return [
            'total' => $total,
            'details' => $details
        ];
    }
    
    /**
     * حساب أرصدة المصروفات
     * 
     * المنطق المحاسبي: رصيد حسابات المصروفات بطبيعته مدين
     * لذلك يتم حساب الرصيد كـ (مجموع المدين - مجموع الدائن)
     * 
     * @param array $expenseAccounts قائمة حسابات المصروفات
     * @param string $startDate تاريخ البداية
     * @param string $endDate تاريخ النهاية
     * @param int|null $currencyId معرف العملة
     * @return array
     */
    private function calculateExpenseBalances(array $expenseAccounts, string $startDate, string $endDate, ?int $currencyId = null): array
    {
        if (empty($expenseAccounts)) {
            return ['total' => 0, 'details' => []];
        }
        
        $accountIds = array_column($expenseAccounts, 'AccountID');
        
        // حساب الرصيد لكل حساب على حدة
        $query = DB::table('gl_entry_lines as lines')
            ->join('gl_entries as entries', 'lines.entry_id', '=', 'entries.id')
            ->join('accounts as acc', 'lines.account_id', '=', 'acc.AccountID')
            ->select([
                'lines.account_id',
                'acc.AccountName',
                'acc.AccountType',
                DB::raw('SUM(lines.credit) as total_credit'),
                DB::raw('SUM(lines.debit) as total_debit'),
                DB::raw('SUM(lines.debit) - SUM(lines.credit) as balance')
            ])
            ->whereIn('lines.account_id', $accountIds)
            ->whereBetween('entries.entry_date', [$startDate, $endDate])
            ->where('entries.status', 'posted');
        
        if ($currencyId) {
            $query->where('entries.currency_id', $currencyId);
        }
        
        $results = $query->groupBy(['lines.account_id', 'acc.AccountName', 'acc.AccountType'])
            ->orderBy('lines.account_id')
            ->get();
        
        $total = 0;
        $details = [];
        
        foreach ($results as $result) {
            $balance = (float) $result->balance;
            $total += $balance;
            
            $details[] = [
                'account_id' => $result->account_id,
                'account_name' => $result->AccountName,
                'account_type' => $result->AccountType,
                'total_credit' => (float) $result->total_credit,
                'total_debit' => (float) $result->total_debit,
                'balance' => $balance
            ];
        }

        return [
            'total' => $total,
            'details' => $details
        ];
    }

    /**
     * بناء التقرير التفصيلي مع الحسابات المجمعة
     *
     * @param array $revenueData بيانات الإيرادات
     * @param array $expenseData بيانات المصروفات
     * @param float $netProfit صافي الربح/الخسارة
     * @return array
     */
    private function buildDetailedReport(array $revenueData, array $expenseData, float $netProfit): array
    {
        // تجميع الإيرادات حسب الفئات
        $revenueCategories = $this->groupAccountsByCategory($revenueData['details']);

        // تجميع المصروفات حسب الفئات
        $expenseCategories = $this->groupAccountsByCategory($expenseData['details']);

        // حساب المؤشرات المالية الرئيسية
        $grossProfit = $this->calculateGrossProfit($revenueCategories, $expenseCategories);
        $operatingProfit = $this->calculateOperatingProfit($grossProfit, $expenseCategories);

        return [
            'revenue_categories' => $revenueCategories,
            'expense_categories' => $expenseCategories,
            'financial_metrics' => [
                'gross_profit' => $grossProfit,
                'operating_profit' => $operatingProfit,
                'net_profit_before_tax' => $netProfit,
                'profit_margin' => $revenueData['total'] > 0 ? ($netProfit / $revenueData['total']) * 100 : 0
            ]
        ];
    }

    /**
     * تجميع الحسابات حسب الفئات
     *
     * @param array $accounts قائمة الحسابات
     * @return array
     */
    private function groupAccountsByCategory(array $accounts): array
    {
        $categories = [];

        foreach ($accounts as $account) {
            $categoryName = $this->getCategoryName($account['account_id']);

            if (!isset($categories[$categoryName])) {
                $categories[$categoryName] = [
                    'name' => $categoryName,
                    'total' => 0,
                    'accounts' => []
                ];
            }

            $categories[$categoryName]['total'] += $account['balance'];
            $categories[$categoryName]['accounts'][] = $account;
        }

        return array_values($categories);
    }

    /**
     * تحديد اسم الفئة للحساب
     *
     * @param int $accountId معرف الحساب
     * @return string
     */
    private function getCategoryName(int $accountId): string
    {
        // تحديد الفئة بناءً على معرف الحساب
        if ($accountId >= 400 && $accountId < 410) {
            return 'إيرادات المبيعات';
        } elseif ($accountId >= 410 && $accountId < 500) {
            return 'إيرادات أخرى';
        } elseif ($accountId >= 500 && $accountId < 510) {
            return 'تكلفة المبيعات';
        } elseif ($accountId >= 510 && $accountId < 520) {
            return 'مصروفات إدارية وعمومية';
        } elseif ($accountId >= 520 && $accountId < 530) {
            return 'مصاريف حكومية';
        } elseif ($accountId >= 530 && $accountId < 540) {
            return 'مصروفات الإهلاك';
        } elseif ($accountId >= 540) {
            return 'مصروفات أخرى';
        }

        return 'غير مصنف';
    }

    /**
     * حساب مجمل الربح
     *
     * مجمل الربح = إيرادات المبيعات - تكلفة المبيعات
     *
     * @param array $revenueCategories فئات الإيرادات
     * @param array $expenseCategories فئات المصروفات
     * @return float
     */
    private function calculateGrossProfit(array $revenueCategories, array $expenseCategories): float
    {
        $salesRevenue = 0;
        $costOfSales = 0;

        // جلب إيرادات المبيعات
        foreach ($revenueCategories as $category) {
            if ($category['name'] === 'إيرادات المبيعات') {
                $salesRevenue = $category['total'];
                break;
            }
        }

        // جلب تكلفة المبيعات
        foreach ($expenseCategories as $category) {
            if ($category['name'] === 'تكلفة المبيعات') {
                $costOfSales = $category['total'];
                break;
            }
        }

        return $salesRevenue - $costOfSales;
    }

    /**
     * حساب الربح التشغيلي
     *
     * الربح التشغيلي = مجمل الربح - المصروفات الإدارية والعمومية
     *
     * @param float $grossProfit مجمل الربح
     * @param array $expenseCategories فئات المصروفات
     * @return float
     */
    private function calculateOperatingProfit(float $grossProfit, array $expenseCategories): float
    {
        $operatingExpenses = 0;

        // جلب المصروفات الإدارية والعمومية
        foreach ($expenseCategories as $category) {
            if ($category['name'] === 'مصروفات إدارية وعمومية') {
                $operatingExpenses = $category['total'];
                break;
            }
        }

        return $grossProfit - $operatingExpenses;
    }
}
