<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\GoldPrice;
use Carbon\Carbon;

class ImportHistoricalGoldPrices extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'gold:import-historical {--limit=100 : Number of records to import} {--force : Force import even if data exists}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Import historical gold prices from CSV dataset';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $csvPath = base_path('../xau-v1/AI_Models/Datasets/XAU_1d_data.csv');
        
        if (!file_exists($csvPath)) {
            $this->error("CSV file not found at: {$csvPath}");
            return 1;
        }

        $limit = (int) $this->option('limit');
        $force = $this->option('force');

        // التحقق من وجود بيانات
        if (!$force && GoldPrice::count() > 0) {
            if (!$this->confirm('Gold prices already exist. Continue importing?')) {
                $this->info('Import cancelled.');
                return 0;
            }
        }

        $this->info("Importing historical gold prices from: {$csvPath}");
        $this->info("Limit: {$limit} records");

        $handle = fopen($csvPath, 'r');
        if (!$handle) {
            $this->error('Could not open CSV file');
            return 1;
        }

        // قراءة الهيدر
        $header = fgetcsv($handle, 1000, ';');
        $this->info('CSV Headers: ' . implode(', ', $header));

        $imported = 0;
        $skipped = 0;
        $errors = 0;

        $progressBar = $this->output->createProgressBar($limit);
        $progressBar->start();

        while (($data = fgetcsv($handle, 1000, ';')) !== FALSE && $imported < $limit) {
            try {
                // تحليل البيانات
                $dateStr = $data[0]; // Date
                $open = floatval($data[1]); // Open
                $high = floatval($data[2]); // High
                $low = floatval($data[3]); // Low
                $close = floatval($data[4]); // Close
                $volume = intval($data[5]); // Volume

                // تحويل التاريخ
                $date = Carbon::createFromFormat('Y.m.d H:i', $dateStr);
                
                // التحقق من صحة البيانات
                if (!$date || $close <= 0) {
                    $this->warn("Invalid data for date: {$dateStr}");
                    $errors++;
                    continue;
                }

                // التحقق من وجود السجل
                $existing = GoldPrice::whereDate('price_date', $date->format('Y-m-d'))->first();
                
                if ($existing && !$force) {
                    $skipped++;
                    continue;
                }

                // حساب أسعار الجرام
                $gramPriceUsd = $close / 31.1035; // تحويل من أونصة إلى جرام
                $gramPriceSar = $gramPriceUsd * 3.75; // تحويل للريال السعودي

                // إنشاء أو تحديث السجل
                GoldPrice::updateOrCreate(
                    ['price_date' => $date->format('Y-m-d')],
                    [
                        'category_id' => 1, // افتراضي - ذهب عيار 24
                        'buy_price_per_gram' => $gramPriceSar * 0.98, // سعر الشراء أقل بـ 2%
                        'sell_price_per_gram' => $gramPriceSar,
                        'ounce_price_usd' => $close,
                        'high_price' => $high / 31.1035 * 3.75,
                        'low_price' => $low / 31.1035 * 3.75,
                        'volume' => $volume,
                        'source' => 'historical_import',
                        'created_at' => now(),
                        'updated_at' => now()
                    ]
                );

                $imported++;
                $progressBar->advance();

            } catch (\Exception $e) {
                $this->error("Error processing row: " . $e->getMessage());
                $errors++;
            }
        }

        $progressBar->finish();
        fclose($handle);

        $this->newLine(2);
        $this->info("Import completed!");
        $this->table(
            ['Metric', 'Count'],
            [
                ['Imported', $imported],
                ['Skipped', $skipped],
                ['Errors', $errors],
                ['Total Processed', $imported + $skipped + $errors]
            ]
        );

        // إحصائيات إضافية
        $totalRecords = GoldPrice::count();
        $dateRange = GoldPrice::selectRaw('MIN(price_date) as min_date, MAX(price_date) as max_date')->first();
        
        $this->info("Database now contains {$totalRecords} gold price records");
        if ($dateRange) {
            $this->info("Date range: {$dateRange->min_date} to {$dateRange->max_date}");
        }

        return 0;
    }
}
