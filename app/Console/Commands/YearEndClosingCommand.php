<?php

namespace App\Console\Commands;

use App\Services\Reports\YearEndClosingService;
use Illuminate\Console\Command;

class YearEndClosingCommand extends Command
{
    /**
     * اسم الأمر واصفه
     *
     * @var string
     */
    protected $signature = 'accounting:year-end-close {date? : تاريخ نهاية السنة (YYYY-MM-DD)}';

    /**
     * وصف الأمر
     *
     * @var string
     */
    protected $description = 'تنفيذ الإقفال السنوي وتحديث الأرصدة الافتتاحية للسنة القادمة';

    /**
     * خدمة الإقفال السنوي
     */
    private YearEndClosingService $closingService;

    /**
     * إنشاء مثيل جديد من الأمر
     */
    public function __construct(YearEndClosingService $closingService)
    {
        parent::__construct();
        $this->closingService = $closingService;
    }

    /**
     * تنفيذ الأمر
     */
    public function handle()
    {
        $date = $this->argument('date') ?? now()->endOfYear()->toDateString();

        $this->line('');
        $this->info('🔄 بدء الإقفال السنوي...');
        $this->info("التاريخ: {$date}");
        $this->line('');

        if (!$this->confirm('هل أنت متأكد من رغبتك في المتابعة؟')) {
            $this->line('تم الإلغاء');
            return 1;
        }

        try {
            $results = $this->closingService->closeYear($date);

            if ($results['success']) {
                $this->newLine();
                $this->info('✅ تم الإقفال السنوي بنجاح');
                $this->line('');
                $this->table(
                    ['البيان', 'القيمة'],
                    [
                        ['تاريخ الإقفال', $results['year_end_date']],
                        ['عدد الحسابات المعالجة', $results['accounts_processed']],
                        ['إجمالي الإيرادات', number_format($results['revenue_total'], 2)],
                        ['إجمالي المصروفات', number_format($results['expense_total'], 2)],
                        ['صافي الدخل', number_format($results['net_income'], 2)],
                    ]
                );
                $this->newLine();
                return 0;
            } else {
                $this->error('❌ فشل الإقفال السنوي');
                if (isset($results['error'])) {
                    $this->error('الخطأ: ' . $results['error']);
                }
                return 1;
            }

        } catch (\Exception $e) {
            $this->error('❌ حدث خطأ أثناء الإقفال السنوي');
            $this->error('الخطأ: ' . $e->getMessage());
            return 1;
        }
    }
}
