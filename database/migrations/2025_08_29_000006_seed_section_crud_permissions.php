<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        if (!Schema::hasTable('permissions')) return;
        $perms = [
            ['PermissionName' => 'Inventory_Create',    'Description' => 'Create products in inventory'],
            ['PermissionName' => 'Inventory_Edit',      'Description' => 'Edit products in inventory'],
            ['PermissionName' => 'Inventory_Delete',    'Description' => 'Delete products in inventory'],
            ['PermissionName' => 'Transactions_Create', 'Description' => 'Create sales/purchase transactions'],
            ['PermissionName' => 'Transactions_Delete', 'Description' => 'Delete transactions'],
            ['PermissionName' => 'Payments_Delete',     'Description' => 'Delete payments entries'],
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
            'Inventory_Create','Inventory_Edit','Inventory_Delete',
            'Transactions_Create','Transactions_Delete',
            'Payments_Delete',
        ])->delete();
    }
};