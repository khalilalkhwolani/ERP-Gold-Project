<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class CleanExpiredSessions extends Command
{
    protected $signature = 'sessions:clean {--hours=2 : Hours after which sessions are considered expired}';
    protected $description = 'Clean expired sessions from database and file system';

    public function handle()
    {
        $hours = $this->option('hours');
        $expiredTime = time() - ($hours * 60 * 60);
        
        $this->info("تنظيف الجلسات المنتهية الصلاحية (أكثر من $hours ساعة)...");
        
        // حذف من قاعدة البيانات
        $deletedFromDb = DB::table('sessions')
            ->where('last_activity', '<', $expiredTime)
            ->delete();
        
        $this->info("تم حذف $deletedFromDb جلسة من قاعدة البيانات");
        
        // حذف ملفات الجلسة
        $sessionPath = storage_path('framework/sessions');
        $deletedFiles = 0;
        
        if (is_dir($sessionPath)) {
            $files = glob($sessionPath . '/*');
            
            foreach ($files as $file) {
                if (is_file($file) && basename($file) !== '.gitignore') {
                    if (filemtime($file) < $expiredTime) {
                        unlink($file);
                        $deletedFiles++;
                    }
                }
            }
        }
        
        $this->info("تم حذف $deletedFiles ملف جلسة من النظام");
        
        // إحصائيات الجلسات المتبقية
        $remainingSessions = DB::table('sessions')->count();
        $activeSessions = DB::table('sessions')
            ->where('last_activity', '>', $expiredTime)
            ->count();
        
        $this->info("الجلسات المتبقية: $remainingSessions (النشطة: $activeSessions)");
        
        return 0;
    }
}