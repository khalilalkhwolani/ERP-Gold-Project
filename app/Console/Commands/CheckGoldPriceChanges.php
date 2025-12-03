<?php

namespace App\Console\Commands;

use App\Services\GoldPriceNotificationService;
use App\Services\GoldPredictionService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;

class CheckGoldPriceChanges extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'gold:check-price-changes
                            {--currency=YER : العملة المراد فحصها}
                            {--send-report : إرسال التقرير اليومي}
                            {--update-predictions : تحديث التوقعات قبل الفحص}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'فحص تغييرات أسعار الذهب وإرسال الإشعارات';

    private GoldPriceNotificationService $notificationService;
    private GoldPredictionService $predictionService;

    public function __construct(
        GoldPriceNotificationService $notificationService,
        GoldPredictionService $predictionService
    ) {
        parent::__construct();
        $this->notificationService = $notificationService;
        $this->predictionService = $predictionService;
    }

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $currency = $this->option('currency');
        $sendReport = $this->option('send-report');
        $updatePredictions = $this->option('update-predictions');

        $this->info("بدء فحص تغييرات أسعار الذهب للعملة: {$currency}");

        try {
            // تحديث التوقعات إذا طُلب ذلك
            if ($updatePredictions) {
                $this->info('تحديث التوقعات من API...');
                $updateResult = $this->predictionService->updatePredictions();

                if ($updateResult['success']) {
                    $this->info("تم تحديث {$updateResult['saved_count']} توقع بنجاح");
                } else {
                    $this->warn('فشل في تحديث التوقعات: ' . $updateResult['message']);
                }
            }

            // فحص التغييرات
            $this->info('فحص التغييرات الكبيرة في الأسعار...');
            $result = $this->notificationService->checkAndNotifyPriceChanges($currency);

            if ($result['success']) {
                if ($result['changes_count'] > 0) {
                    $this->info("تم رصد {$result['changes_count']} تغيير كبير في الأسعار");
                    $this->info("تم إرسال {$result['notifications_sent']} إشعار");

                    // عرض التفاصيل
                    if (isset($result['changes'])) {
                        $this->table(
                            ['العيار', 'السعر السابق', 'السعر الحالي', 'التغيير %', 'الأهمية'],
                            collect($result['changes'])->map(function ($change) {
                                return [
                                    $change['karat'],
                                    number_format($change['yesterday_price'], 2),
                                    number_format($change['today_price'], 2),
                                    ($change['percentage_change'] > 0 ? '+' : '') . $change['percentage_change'] . '%',
                                    $change['urgency']
                                ];
                            })->toArray()
                        );
                    }
                } else {
                    $this->info('لا توجد تغييرات كبيرة في الأسعار');
                }
            } else {
                $this->error('فشل في فحص التغييرات: ' . $result['message']);
                return 1;
            }

            // إرسال التقرير اليومي إذا طُلب ذلك
            if ($sendReport) {
                $this->info('إرسال التقرير اليومي...');
                $reportResult = $this->notificationService->sendDailyPredictionReport($currency);

                if ($reportResult['success']) {
                    $this->info("تم إرسال {$reportResult['reports_sent']} تقرير يومي");
                } else {
                    $this->warn('فشل في إرسال التقرير اليومي: ' . $reportResult['message']);
                }
            }

            $this->info('تم إكمال فحص تغييرات الأسعار بنجاح');
            return 0;

        } catch (\Exception $e) {
            $this->error('حدث خطأ أثناء فحص تغييرات الأسعار: ' . $e->getMessage());
            Log::error('Gold price changes check failed', [
                'currency' => $currency,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);
            return 1;
        }
    }
}
