<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        if (!Schema::hasTable('permissions')) return;
        // Ensure base permissions exist
        $perms = [
            ['PermissionName' => 'admin.all', 'Description' => 'Full access to all features'],
            ['PermissionName' => 'settings.access', 'Description' => 'Access to settings pages'],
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
        DB::table('permissions')->whereIn('PermissionName', ['admin.all','settings.access'])->delete();
    }
};