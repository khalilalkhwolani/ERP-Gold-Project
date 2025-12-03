<?php

namespace App\Services;

use App\Models\GoldPricePrediction;
use App\Models\User;
use App\Models\GoldPrice;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;
use Carbon\Carbon;

/**
 * خدمة إشعارات تغيير أسعار الذهب
 */
class GoldPriceNotificationService
{
    /**
     * فحص التغييرات الكبيرة في الأسعار وإرسال إشعارات
     */
    public function checkAndNotifyPriceChanges(string $currency = 'YER'): array
    {
        try {
            $today = Carbon::today()->toDateString();
            $yesterday = Carbon::yesterday()->toDateString();

            // جلب توقعات اليوم والأمس
            $todayPredictions = GoldPricePrediction::getByDate($today, $currency);
            $yesterdayPredictions = GoldPricePrediction::getByDate($yesterday, $currency);

            if ($todayPredictions->isEmpty() || $yesterdayPredictions->isEmpty()) {
                return [
                    'success' => false,
                    'message' => 'لا توجد بيانات كافية للمقارنة'
                ];
            }

            $significantChanges = [];

            // مقارنة الأسعار
            foreach ($todayPredictions as $todayPrediction) {
                $yesterdayPrediction = $yesterdayPredictions->firstWhere('karat', $todayPrediction->karat);
                
                if (!$yesterdayPrediction) {
                    continue;
                }

                $priceChange = $todayPrediction->price_per_gram - $yesterdayPrediction->price_per_gram;
                $percentageChange = ($priceChange / $yesterdayPrediction->price_per_gram) * 100;

                // إذا كان التغيير أكبر من 2%
                if (abs($percentageChange) >= 2) {
                    $significantChanges[] = [
                        'karat' => $todayPrediction->karat,
                        'yesterday_price' => $yesterdayPrediction->price_per_gram,
                        'today_price' => $todayPrediction->price_per_gram,
                        'price_change' => $priceChange,
                        'percentage_change' => round($percentageChange, 2),
                        'direction' => $priceChange > 0 ? 'increase' : 'decrease',
                        'urgency' => $this->getUrgencyLevel(abs($percentageChange))
                    ];
                }
            }

            if (empty($significantChanges)) {
                return [
                    'success' => true,
                    'message' => 'لا توجد تغييرات كبيرة في الأسعار',
                    'changes_count' => 0
                ];
            }

            // إرسال الإشعارات
            $notificationsSent = $this->sendPriceChangeNotifications($significantChanges, $currency);

            return [
                'success' => true,
                'message' => "تم إرسال {$notificationsSent} إشعار للتغييرات الكبيرة",
                'changes_count' => count($significantChanges),
                'notifications_sent' => $notificationsSent,
                'changes' => $significantChanges
            ];

        } catch (\Exception $e) {
            Log::error('Failed to check price changes', [
                'currency' => $currency,
                'error' => $e->getMessage()
            ]);

            return [
                'success' => false,
                'message' => 'حدث خطأ في فحص تغييرات الأسعار'
            ];
        }
    }

    /**
     * إرسال إشعارات تغيير الأسعار
     */
    private function sendPriceChangeNotifications(array $changes, string $currency): int
    {
        $notificationsSent = 0;

        // جلب المستخدمين المهتمين بإشعارات الأسعار
        $users = User::where('is_active', true)
            ->whereHas('roles', function ($query) {
                $query->whereIn('name', ['admin', 'manager', 'pricing_manager']);
            })
            ->get();

        foreach ($users as $user) {
            try {
                // إنشاء محتوى الإشعار
                $notificationData = [
                    'title' => 'تغييرات مهمة في أسعار الذهب',
                    'message' => $this->generateNotificationMessage($changes, $currency),
                    'changes' => $changes,
                    'currency' => $currency,
                    'timestamp' => now()->toISOString()
                ];

                // إرسال إشعار داخل التطبيق
                $this->sendInAppNotification($user, $notificationData);

                // إرسال إيميل إذا كان هناك تغييرات عاجلة
                $urgentChanges = array_filter($changes, fn($change) => $change['urgency'] === 'عاجل');
                if (!empty($urgentChanges)) {
                    $this->sendEmailNotification($user, $notificationData);
                }

                $notificationsSent++;

            } catch (\Exception $e) {
                Log::error('Failed to send notification to user', [
                    'user_id' => $user->id,
                    'error' => $e->getMessage()
                ]);
            }
        }

        return $notificationsSent;
    }

    /**
     * إرسال إشعار داخل التطبيق
     */
    private function sendInAppNotification(User $user, array $data): void
    {
        // يمكن استخدام Laravel Notifications أو حفظ في قاعدة البيانات
        // هنا سنحفظ في جدول notifications
        
        $user->notifications()->create([
            'type' => 'gold_price_change',
            'data' => json_encode($data),
            'read_at' => null,
            'created_at' => now()
        ]);
    }

    /**
     * إرسال إشعار بالإيميل
     */
    private function sendEmailNotification(User $user, array $data): void
    {
        try {
            // يمكن إنشاء Mailable class منفصل
            Mail::send('emails.gold-price-alert', $data, function ($message) use ($user, $data) {
                $message->to($user->email)
                    ->subject($data['title']);
            });
        } catch (\Exception $e) {
            Log::error('Failed to send email notification', [
                'user_id' => $user->id,
                'error' => $e->getMessage()
            ]);
        }
    }

    /**
     * إنشاء رسالة الإشعار
     */
    private function generateNotificationMessage(array $changes, string $currency): string
    {
        $message = "تم رصد تغييرات مهمة في أسعار الذهب ({$currency}):\n\n";

        foreach ($changes as $change) {
            $direction = $change['direction'] === 'increase' ? 'ارتفع' : 'انخفض';
            $message .= "• عيار {$change['karat']}: {$direction} بنسبة {$change['percentage_change']}%\n";
            $message .= "  من {$change['yesterday_price']} إلى {$change['today_price']}\n\n";
        }

        $message .= "يُنصح بمراجعة أسعار البيع والشراء وفقاً لهذه التغييرات.";

        return $message;
    }

    /**
     * تحديد مستوى الأهمية
     */
    private function getUrgencyLevel(float $absPercentageChange): string
    {
        if ($absPercentageChange >= 5) {
            return 'عاجل';
        } elseif ($absPercentageChange >= 3) {
            return 'مهم';
        } else {
            return 'عادي';
        }
    }

    /**
     * إرسال تقرير يومي بالتوقعات
     */
    public function sendDailyPredictionReport(string $currency = 'YER'): array
    {
        try {
            $today = Carbon::today()->toDateString();
            $tomorrow = Carbon::tomorrow()->toDateString();

            // جلب توقعات اليوم والغد
            $todayPredictions = GoldPricePrediction::getByDate($today, $currency);
            $tomorrowPredictions = GoldPricePrediction::getByDate($tomorrow, $currency);

            if ($todayPredictions->isEmpty() && $tomorrowPredictions->isEmpty()) {
                return [
                    'success' => false,
                    'message' => 'لا توجد توقعات متاحة للتقرير'
                ];
            }

            // إنشاء التقرير
            $reportData = [
                'title' => 'التقرير اليومي لتوقعات أسعار الذهب',
                'date' => $today,
                'currency' => $currency,
                'today_predictions' => $todayPredictions->toArray(),
                'tomorrow_predictions' => $tomorrowPredictions->toArray(),
                'summary' => $this->generateReportSummary($todayPredictions, $tomorrowPredictions)
            ];

            // إرسال التقرير للمدراء
            $managers = User::where('is_active', true)
                ->whereHas('roles', function ($query) {
                    $query->whereIn('name', ['admin', 'manager']);
                })
                ->get();

            $reportsSent = 0;
            foreach ($managers as $manager) {
                try {
                    $this->sendDailyReportEmail($manager, $reportData);
                    $reportsSent++;
                } catch (\Exception $e) {
                    Log::error('Failed to send daily report', [
                        'user_id' => $manager->id,
                        'error' => $e->getMessage()
                    ]);
                }
            }

            return [
                'success' => true,
                'message' => "تم إرسال {$reportsSent} تقرير يومي",
                'reports_sent' => $reportsSent
            ];

        } catch (\Exception $e) {
            Log::error('Failed to send daily prediction report', [
                'currency' => $currency,
                'error' => $e->getMessage()
            ]);

            return [
                'success' => false,
                'message' => 'حدث خطأ في إرسال التقرير اليومي'
            ];
        }
    }

    /**
     * إرسال التقرير اليومي بالإيميل
     */
    private function sendDailyReportEmail(User $user, array $reportData): void
    {
        Mail::send('emails.daily-gold-report', $reportData, function ($message) use ($user, $reportData) {
            $message->to($user->email)
                ->subject($reportData['title'] . ' - ' . $reportData['date']);
        });
    }

    /**
     * إنشاء ملخص التقرير
     */
    private function generateReportSummary(
        \Illuminate\Database\Eloquent\Collection $todayPredictions,
        \Illuminate\Database\Eloquent\Collection $tomorrowPredictions
    ): array {
        $summary = [
            'today_count' => $todayPredictions->count(),
            'tomorrow_count' => $tomorrowPredictions->count(),
            'avg_today_price' => $todayPredictions->avg('price_per_gram'),
            'avg_tomorrow_price' => $tomorrowPredictions->avg('price_per_gram'),
            'trend' => 'stable'
        ];

        if ($summary['avg_today_price'] && $summary['avg_tomorrow_price']) {
            $change = $summary['avg_tomorrow_price'] - $summary['avg_today_price'];
            $percentageChange = ($change / $summary['avg_today_price']) * 100;

            if ($percentageChange > 1) {
                $summary['trend'] = 'increasing';
            } elseif ($percentageChange < -1) {
                $summary['trend'] = 'decreasing';
            }

            $summary['percentage_change'] = round($percentageChange, 2);
        }

        return $summary;
    }
}
