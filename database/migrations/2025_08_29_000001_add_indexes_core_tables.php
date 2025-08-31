<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        // Helper: create index if not exists (MySQL-safe)
        $createIfMissing = function (string $table, string $index, string $definition) {
            $exists = DB::table('information_schema.STATISTICS')
                ->where('TABLE_SCHEMA', DB::raw('DATABASE()'))
                ->where('TABLE_NAME', $table)
                ->where('INDEX_NAME', $index)
                ->exists();
            if (!$exists) {
                DB::statement("CREATE INDEX $index ON $table ($definition)");
            }
        };

        // accounts: فهرس لنوع الحساب + التفعيل
        $createIfMissing('accounts', 'idx_accounts_type_active', 'AccountType, IsActive');

        // payments: فهارس للتاريخ، من/إلى، العملة
        $createIfMissing('payments', 'idx_payments_date', 'PaymentDate');
        $createIfMissing('payments', 'idx_payments_from', 'FromAccountID');
        $createIfMissing('payments', 'idx_payments_to', 'ToAccountID');
        $createIfMissing('payments', 'idx_payments_currency', 'CurrencyID');

        // transactions: التاريخ، الحساب، النوع
        $createIfMissing('transactions', 'idx_transactions_date', 'TransactionDate');
        $createIfMissing('transactions', 'idx_transactions_account', 'AccountID');
        $createIfMissing('transactions', 'idx_transactions_account_type', 'AccountID, TransactionType');

        // products: الصنف
        if (Schema::hasTable('products') && Schema::hasColumn('products','CategoryID')) {
            $createIfMissing('products', 'idx_products_category', 'CategoryID');
        }

        // account_balances: فهرس إضافي على التاريخ للتقارير إن لزم
        if (Schema::hasTable('account_balances') && Schema::hasColumn('account_balances','updated_at')) {
            $createIfMissing('account_balances', 'idx_acc_bal_updated', 'updated_at');
        }
    }

    public function down(): void
    {
        // إسقاط الفهارس (تجاهل الخطأ إن لم توجد)
        foreach ([
            'idx_accounts_type_active',
            'idx_payments_date','idx_payments_from','idx_payments_to','idx_payments_currency',
            'idx_transactions_date','idx_transactions_account','idx_transactions_account_type',
            'idx_products_category','idx_acc_bal_updated',
        ] as $idx) {
            try { DB::statement("DROP INDEX $idx ON accounts"); } catch (Throwable $e) {}
            try { DB::statement("DROP INDEX $idx ON payments"); } catch (Throwable $e) {}
            try { DB::statement("DROP INDEX $idx ON transactions"); } catch (Throwable $e) {}
            try { DB::statement("DROP INDEX $idx ON products"); } catch (Throwable $e) {}
            try { DB::statement("DROP INDEX $idx ON account_balances"); } catch (Throwable $e) {}
        }
    }
};