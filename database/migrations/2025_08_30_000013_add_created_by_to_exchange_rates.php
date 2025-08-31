<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('exchange_rates', function (Blueprint $table) {
            if (!Schema::hasColumn('exchange_rates','created_by')) {
                $table->unsignedBigInteger('created_by')->nullable()->after('notes');
                $table->index('created_by', 'idx_exrates_created_by');
            }
        });
        // Try to add FK if users table exists
        // Try to add FK if users table exists and has id column
        if (Schema::hasTable('users') && Schema::hasColumn('users','id')) {
            Schema::table('exchange_rates', function (Blueprint $table) {
                try {
                    $table->foreign('created_by', 'fk_exrates_created_by')->references('id')->on('users')->nullOnDelete();
                } catch (\Throwable $e) {
                    // ignore if FK fails
                }
            });
        }
    }

    public function down(): void
    {
        Schema::table('exchange_rates', function (Blueprint $table) {
            try { $table->dropForeign('fk_exrates_created_by'); } catch (\Throwable $e) {}
            $table->dropIndex('idx_exrates_created_by');
            $table->dropColumn('created_by');
        });
    }
};