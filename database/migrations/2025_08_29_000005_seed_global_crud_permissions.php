<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        if (!Schema::hasTable('permissions')) return;
        $perms = [
            ['PermissionName' => 'Create_Any', 'Description' => 'Global create permission across modules'],
            ['PermissionName' => 'Edit_Any',   'Description' => 'Global edit permission across modules'],
            ['PermissionName' => 'Delete_Any', 'Description' => 'Global delete permission across modules'],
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
        DB::table('permissions')->whereIn('PermissionName', ['Create_Any','Edit_Any','Delete_Any'])->delete();
    }
};