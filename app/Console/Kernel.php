<?php

namespace App\Console;

use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Console\Kernel as ConsoleKernel;

class Kernel extends ConsoleKernel
{
    /**
     * Define the application's command schedule.
     */
    protected function schedule(Schedule $schedule): void
    {
        // تنظيف الجلسات المنتهية الصلاحية كل ساعة
        $schedule->command('sessions:clean')->hourly();
        
        // تسخين الكاش كل 30 دقيقة
        $schedule->command('cache:warm-up-scheduled')
            ->everyThirtyMinutes()
            ->withoutOverlapping()
            ->runInBackground();
            
        // تنظيف الكاش المنتهي الصلاحية يومياً في الساعة 2 صباحاً
        $schedule->command('cache:clear')
            ->dailyAt('02:00')
            ->runInBackground();

        // فحص تغييرات أسعار الذهب كل ساعة
        $schedule->command('gold:check-price-changes --currency=YER')
            ->hourly()
            ->withoutOverlapping()
            ->runInBackground();

        // إرسال التقرير اليومي في الساعة 8 صباحاً
        $schedule->command('gold:check-price-changes --currency=YER --send-report --update-predictions')
            ->dailyAt('08:00')
            ->withoutOverlapping()
            ->runInBackground();

    }

    /**
     * Register the commands for the application.
     */
    protected function commands(): void
    {
        $this->load(__DIR__.'/Commands');

        require base_path('routes/console.php');
    }
}