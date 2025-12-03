<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Services\Accounting\GLValidationService;
use App\Services\Accounting\AccountBalanceService;
use Illuminate\Support\Facades\DB;

class FixAccountingSystem extends Command
{
    /**
     * اسم الأمر
     */
    protected $signature = 'accounting:fix {--validate-only : فقط التحقق من المشاكل دون إصلاح}';

    /**
     * وصف الأمر
     */
    protected $description = 'إصلاح مشاكل النظام المحاسبي وإعادة حساب الأرصدة';

    /**
     * تنفيذ الأمر
     */
    public function handle()
    {
        $this->info('🔍 بدء فحص النظام المحاسبي...');
        
        $validationService = new GLValidationService();
        $balanceService = new AccountBalanceService();
        
        // 1. تقرير حالة النظام
        $this->info('📊 إنشاء تقرير حالة النظام...');
        $healthReport = $validationService->generateSystemHealthReport();
        
        $this->displayHealthReport($healthReport);
        
        // إذا كان الأمر للفحص فقط، توقف هنا
        if ($this->option('validate-only')) {
            return;
        }
        
        // 2. إصلاح القيود غير المتوازنة
        if (!$healthReport['overall_health']['entries_balanced']) {
            $this->info('🔧 إصلاح القيود غير المتوازنة...');
            $fixedEntries = $validationService->fixUnbalancedEntries();
            $this->info("تم إصلاح " . count($fixedEntries) . " قيد محاسبي");
        }
        
        // 3. إضافة الأرصدة المفقودة
        if (!$healthReport['overall_health']['balances_complete']) {
            $this->info('📝 إضافة الأرصدة المفقودة...');
            $this->addMissingBalances($healthReport['missing_balances']['accounts']);
        }
        
        // 4. إعادة حساب جميع الأرصدة
        $this->info('🔄 إعادة حساب جميع الأرصدة...');
        $this->recalculateAllBalances();
        
        // 5. تقرير نهائي
        $this->info('✅ تم الانتهاء من الإصلاحات');
        $finalReport = $validationService->generateSystemHealthReport();
        $this->displayHealthReport($finalReport, 'التقرير النهائي');
    }

    /**
     * عرض تقرير حالة النظام
     */
    private function displayHealthReport(array $report, string $title = 'تقرير حالة النظام')
    {
        $this->info("\n📋 {$title}:");
        $this->line("━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━");
        
        // القيود غير المتوازنة
        $unbalancedCount = $report['unbalanced_entries']['count'];
        if ($unbalancedCount > 0) {
            $this->error("❌ قيود غير متوازنة: {$unbalancedCount}");
            foreach ($report['unbalanced_entries']['entries'] as $entry) {
                $this->line("   - قيد رقم {$entry['entry_no']}: فرق " . number_format($entry['difference'], 2));
            }
        } else {
            $this->info("✅ جميع القيود متوازنة");
        }
        
        // ميزان المراجعة
        $trialBalance = $report['trial_balance'];
        $totalDebit = number_format($trialBalance['total_debit'], 2);
        $totalCredit = number_format($trialBalance['total_credit'], 2);
        $difference = number_format($trialBalance['difference'], 2);
        
        $this->line("\n📊 ميزان المراجعة:");
        $this->line("   إجمالي المدين: {$totalDebit}");
        $this->line("   إجمالي الدائن: {$totalCredit}");
        
        if ($trialBalance['is_balanced']) {
            $this->info("   ✅ ميزان المراجعة متوازن");
        } else {
            $this->error("   ❌ ميزان المراجعة غير متوازن - الفرق: {$difference}");
        }
        
        // الأرصدة المفقودة
        $missingCount = $report['missing_balances']['count'];
        if ($missingCount > 0) {
            $this->error("❌ أرصدة مفقودة: {$missingCount}");
        } else {
            $this->info("✅ جميع الأرصدة موجودة");
        }
        
        // الحالة العامة
        $overall = $report['overall_health'];
        if ($overall['entries_balanced'] && $overall['trial_balanced'] && $overall['balances_complete']) {
            $this->info("\n🎉 النظام المحاسبي سليم!");
        } else {
            $this->error("\n⚠️  النظام المحاسبي يحتاج إصلاح");
        }
        
        $this->line("━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━\n");
    }

    /**
     * إضافة الأرصدة المفقودة
     */
    private function addMissingBalances(array $missingBalances)
    {
        foreach ($missingBalances as $balance) {
            DB::table('account_balances')->insert([
                'AccountID' => $balance['account_id'],
                'CurrencyID' => $balance['currency_id'],
                'CurrentBalance' => 0
            ]);
            
            $this->line("   ✓ تم إضافة رصيد للحساب: {$balance['account_name']}");
        }
    }

    /**
     * إعادة حساب جميع الأرصدة من القيود المحاسبية
     */
    private function recalculateAllBalances()
    {
        // مسح الأرصدة الحالية
        DB::table('account_balances')->update(['CurrentBalance' => 0]);
        
        // إعادة حساب من القيود المحاسبية
        $balances = DB::table('gl_entry_lines as gel')
            ->join('gl_entries as ge', 'gel.entry_id', '=', 'ge.id')
            ->where('ge.status', 'posted')
            ->select(
                'gel.account_id',
                'ge.currency_id',
                DB::raw('SUM(gel.debit - gel.credit) as net_balance')
            )
            ->groupBy('gel.account_id', 'ge.currency_id')
            ->get();

        $updatedCount = 0;
        foreach ($balances as $balance) {
            $updated = DB::table('account_balances')
                ->where('AccountID', $balance->account_id)
                ->where('CurrencyID', $balance->currency_id)
                ->update(['CurrentBalance' => $balance->net_balance]);
                
            if ($updated) {
                $updatedCount++;
            }
        }
        
        $this->info("   ✓ تم تحديث {$updatedCount} رصيد حساب");
    }
}