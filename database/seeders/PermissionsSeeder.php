<?php

namespace Database\Seeders;

use App\Features\Permissions\Domain\PermissionCatalog;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Idempotent catalog + role-default sync (the migration seeds the same
 * data; this keeps fresh installs and catalog additions in step).
 */
class PermissionsSeeder extends Seeder
{
    public function run(): void
    {
        foreach (PermissionCatalog::all() as $code => $meta) {
            DB::table('permissions')->updateOrInsert(
                ['code' => $code],
                ['label_ar' => $meta['label'], 'group_name' => $meta['group'], 'updated_at' => now()],
            );
        }

        foreach (PermissionCatalog::roleDefaults() as $role => $codes) {
            foreach ($codes as $code) {
                DB::table('role_permissions')->insertOrIgnore([
                    'role' => $role,
                    'permission_code' => $code,
                ]);
            }
        }
    }
}
