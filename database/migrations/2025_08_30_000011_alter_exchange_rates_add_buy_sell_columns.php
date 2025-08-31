<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
    public function up(): void
    {
        Schema::table('exchange_rates', function (Blueprint $table) {
            // أسعار البيع
            $table->decimal('sell_price', 20, 8)->nullable()->after('rate');
            $table->decimal('sell_min', 20, 8)->nullable()->after('sell_price');
            $table->decimal('sell_max', 20, 8)->nullable()->after('sell_min');
            // أسعار الشراء
            $table->decimal('buy_price', 20, 8)->nullable()->after('sell_max');
            $table->decimal('buy_min', 20, 8)->nullable()->after('buy_price');
            $table->decimal('buy_max', 20, 8)->nullable()->after('buy_min');
            // ملاحظات
            $table->string('notes', 500)->nullable()->after('is_manual');
        });
    }

    public function down(): void
    {
        Schema::table('exchange_rates', function (Blueprint $table) {
            $table->dropColumn(['sell_price','sell_min','sell_max','buy_price','buy_min','buy_max','notes']);
        });
    }
};