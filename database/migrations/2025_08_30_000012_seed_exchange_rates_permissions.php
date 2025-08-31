<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        if (!Schema::hasTable('permissions')) return;
        $perms = [
            ['PermissionName' => 'ExchangeRates_Create', 'Description' => 'Create exchange rates'],
            ['PermissionName' => 'ExchangeRates_Edit',   'Description' => 'Edit exchange rates'],
            ['PermissionName' => 'ExchangeRates_Delete', 'Description' => 'Delete exchange rates'],
        ];
        foreach ($perms as $p) {
            $exists = DB::table('permissions')->where('PermissionName', $p['PermissionName'])->exists();
            if (!$exists) {
                DB::table('permissions')->insert($p);
            }
        }
    }

    public function down(): void
    {
        if (!Schema::hasTable('permissions')) return;
        DB::table('permissions')->whereIn('PermissionName', [
            'ExchangeRates_Create','ExchangeRates_Edit','ExchangeRates_Delete'
        ])->delete();
    }
};