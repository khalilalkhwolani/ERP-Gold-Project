<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;

return new class extends Migration {
    public function up(): void
    {
        if (!Schema::hasTable('permissions')) return;

        // 1) Deduplicate by PermissionName: keep lowest PermissionID
        $dupes = DB::table('permissions')
            ->select('PermissionName', DB::raw('COUNT(*) as c'))
            ->groupBy('PermissionName')
            ->having('c', '>', 1)
            ->pluck('PermissionName')
            ->all();

        foreach ($dupes as $name) {
            $ids = DB::table('permissions')
                ->where('PermissionName', $name)
                ->orderBy('PermissionID')
                ->pluck('PermissionID')
                ->all();
            if (count($ids) > 1) {
                $keep = array_shift($ids); // keep first (lowest)
                if (!empty($ids)) {
                    DB::table('grouppermissions')->whereIn('PermissionID', $ids)->update(['PermissionID' => $keep]);
                    DB::table('permissions')->whereIn('PermissionID', $ids)->delete();
                }
            }
        }

        // 2) Add unique index on PermissionName to prevent future duplicates
        // Use try/catch to be safe across drivers
        try {
            Schema::table('permissions', function (Blueprint $table) {
                $table->unique('PermissionName', 'uniq_permissions_name');
            });
        } catch (Throwable $e) {
            // ignore if already exists or driver doesn't support in this context
        }
    }

    public function down(): void
    {
        if (!Schema::hasTable('permissions')) return;
        // Drop unique index if exists (best-effort)
        try {
            Schema::table('permissions', function (Blueprint $table) {
                $table->dropUnique('uniq_permissions_name');
            });
        } catch (Throwable $e) {
            // ignore
        }
    }
};