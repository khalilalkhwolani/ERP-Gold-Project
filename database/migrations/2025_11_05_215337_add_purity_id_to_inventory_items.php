<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('inventory_items', function (Blueprint $table) {
            // إضافة عمود العيار (PurityID) - يشير إلى CategoryID في جدول categories
            $table->integer('PurityID')->nullable()->after('ProductID');
            
            // إضافة الربط الخارجي
            $table->foreign('PurityID')
                ->references('CategoryID')
                ->on('categories')
                ->nullOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('inventory_items', function (Blueprint $table) {
            $table->dropForeign(['PurityID']);
            $table->dropColumn('PurityID');
        });
    }
};
