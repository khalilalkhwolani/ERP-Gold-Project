<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\GoldPrice;
use App\Models\Category;
use Carbon\Carbon;

class TestGoldPricesSeeder extends Seeder
{
    /**
     * إضافة أسعار ذهب تجريبية للاختبار
     */
    public function run()
    {
        // جلب فئات العيارات
        $categories = Category::where('CategoryType', 'Purity')->get();
        
        if ($categories->isEmpty()) {
            $this->command->error('لا توجد فئات عيارات في النظام');
            return;
        }

        $today = Carbon::today()->toDateString();
        
        // أسعار تجريبية للعيارات المختلفة (بالريال اليمني)
        $testPrices = [
            '24' => ['buy' => 15000, 'sell' => 15500], // عيار 24
            '22' => ['buy' => 13800, 'sell' => 14300], // عيار 22  
            '21' => ['buy' => 13100, 'sell' => 13600], // عيار 21
            '18' => ['buy' => 11200, 'sell' => 11700], // عيار 18
        ];

        foreach ($categories as $category) {
            $categoryName = strtolower($category->CategoryName);
            
            // تحديد العيار من اسم الفئة
            $karat = null;
            if (strpos($categoryName, '24') !== false) {
                $karat = '24';
            } elseif (strpos($categoryName, '22') !== false) {
                $karat = '22';
            } elseif (strpos($categoryName, '21') !== false) {
                $karat = '21';
            } elseif (strpos($categoryName, '18') !== false) {
                $karat = '18';
            }

            if ($karat && isset($testPrices[$karat])) {
                GoldPrice::updateOrCreate(
                    [
                        'category_id' => $category->CategoryID,
                        'price_date' => $today
                    ],
                    [
                        'buy_price_per_gram' => $testPrices[$karat]['buy'],
                        'sell_price_per_gram' => $testPrices[$karat]['sell'],
                        'user_id' => 1, // افتراض وجود مستخدم بـ ID = 1
                        'created_at' => now()
                    ]
                );

                $this->command->info("تم إضافة سعر للفئة: {$category->CategoryName} (عيار {$karat})");
            }
        }

        $this->command->info('تم إضافة الأسعار التجريبية بنجاح');
    }
}
