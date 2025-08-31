<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        // في حال كان الجدول قد أُنشئ جزئياً قبل فشل إضافة القيود
        if (Schema::hasTable('exchange_rates')) {
            Schema::drop('exchange_rates');
        }

        Schema::create('exchange_rates', function (Blueprint $table) {
            $table->id();
            // نستخدم integer مطابق لـ currencies.CurrencyID (غالباً INT signed)
            $table->integer('base_currency_id');
            $table->integer('quote_currency_id');
            $table->decimal('rate', 20, 8);
            $table->date('rate_date');
            $table->string('source', 100)->nullable();
            $table->boolean('is_manual')->default(true);
            $table->timestamps();

            // قيود وفهارس
            $table->unique(['base_currency_id', 'quote_currency_id', 'rate_date'], 'uq_exrates_pair_date');
            $table->index(['rate_date'], 'idx_exrates_date');
            $table->index(['base_currency_id', 'quote_currency_id'], 'idx_exrates_pair');

            $table->foreign('base_currency_id', 'fk_exrates_base')
                ->references('CurrencyID')->on('currencies')->onDelete('cascade');
            $table->foreign('quote_currency_id', 'fk_exrates_quote')
                ->references('CurrencyID')->on('currencies')->onDelete('cascade');
        });

        // ضمان أن rate > 0 (MySQL 8 يدعم CHECK)
        try {
            DB::statement('ALTER TABLE `exchange_rates` ADD CONSTRAINT `chk_exrates_rate_positive` CHECK (`rate` > 0)');
        } catch (\Throwable $e) {
            // تجاهل في حال عدم دعم CHECK
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('exchange_rates');
    }
};