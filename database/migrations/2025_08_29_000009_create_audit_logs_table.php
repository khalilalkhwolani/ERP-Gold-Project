<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('audit_logs', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->string('action', 32);             // created | deleted
            $table->string('model', 64);              // transaction | payment
            $table->unsignedBigInteger('model_id');   // TransactionID | PaymentID
            $table->unsignedBigInteger('user_id')->nullable(); // users.UserID
            $table->json('meta')->nullable();         // optional context
            $table->timestamp('created_at')->useCurrent();

            $table->index(['model', 'model_id']);
            $table->index(['action']);
            $table->index(['user_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('audit_logs');
    }
};