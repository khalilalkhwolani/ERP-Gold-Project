<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Carbon;

class ExchangeRatesSeeder extends Seeder
{
    public function run(): void
    {
        // يفترض وجود عملات في جدول currencies، عدّل IDs حسب بيئتك
        $today = date('Y-m-d');

        $rows = [
            // مثال: SAR=1, USD=2
            ['base_currency_id' => 1, 'quote_currency_id' => 2, 'rate' => 0.26670000, 'rate_date' => $today, 'source' => 'seed', 'is_manual' => 1],
            ['base_currency_id' => 2, 'quote_currency_id' => 1, 'rate' => 3.75000000, 'rate_date' => $today, 'source' => 'seed', 'is_manual' => 1],
        ];

        foreach ($rows as $r) {
            DB::table('exchange_rates')->updateOrInsert(
                [
                    'base_currency_id'  => $r['base_currency_id'],
                    'quote_currency_id' => $r['quote_currency_id'],
                    'rate_date'         => $r['rate_date'],
                ],
                [
                    'rate'      => $r['rate'],
                    'source'    => $r['source'],
                    'is_manual' => $r['is_manual'],
                    'created_at'=> now(),
                    'updated_at'=> now(),
                ]
            );
        }
    }
}