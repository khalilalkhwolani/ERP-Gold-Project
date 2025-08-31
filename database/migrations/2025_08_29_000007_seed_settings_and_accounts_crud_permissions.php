<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        if (!Schema::hasTable('permissions')) return;
        $perms = [
            // Payments
            ['PermissionName' => 'Payments_Create',     'Description' => 'Create payments entries'],
            ['PermissionName' => 'Payments_Delete',     'Description' => 'Delete payments entries'],
            // Settings - Users/Roles
            ['PermissionName' => 'Users_Create',        'Description' => 'Create users'],
            ['PermissionName' => 'Users_Edit',          'Description' => 'Edit users'],
            ['PermissionName' => 'Users_Delete',        'Description' => 'Delete users'],
            ['PermissionName' => 'Roles_Create',        'Description' => 'Create roles/groups'],
            ['PermissionName' => 'Roles_Edit',          'Description' => 'Edit roles/groups'],
            ['PermissionName' => 'Roles_Delete',        'Description' => 'Delete roles/groups'],
            // Settings - Currencies/Categories
            ['PermissionName' => 'Currencies_Create',   'Description' => 'Create currencies'],
            ['PermissionName' => 'Currencies_Edit',     'Description' => 'Edit currencies'],
            ['PermissionName' => 'Currencies_Delete',   'Description' => 'Delete currencies'],
            ['PermissionName' => 'Categories_Create',   'Description' => 'Create categories'],
            ['PermissionName' => 'Categories_Edit',     'Description' => 'Edit categories'],
            ['PermissionName' => 'Categories_Delete',   'Description' => 'Delete categories'],
            // Accounts
            ['PermissionName' => 'Accounts_Create',     'Description' => 'Create accounts'],
            ['PermissionName' => 'Accounts_Edit',       'Description' => 'Edit accounts'],
            ['PermissionName' => 'Accounts_Delete',     'Description' => 'Delete accounts'],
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
            'Payments_Create','Payments_Delete',
            'Users_Create','Users_Edit','Users_Delete',
            'Roles_Create','Roles_Edit','Roles_Delete',
            'Currencies_Create','Currencies_Edit','Currencies_Delete',
            'Categories_Create','Categories_Edit','Categories_Delete',
            'Accounts_Create','Accounts_Edit','Accounts_Delete',
        ])->delete();
    }
};