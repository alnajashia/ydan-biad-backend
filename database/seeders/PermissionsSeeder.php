<?php

namespace Database\Seeders;

use App\Features\Permissions\Domain\PermissionCatalog;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Idempotent catalog + role-default sync using bulk queries.
 */
class PermissionsSeeder extends Seeder
{
    public function run(): void
    {
        $now = now();
        $permissionRows = [];

        foreach (PermissionCatalog::all() as $code => $meta) {
            $permissionRows[] = [
                'code' => $code,
                'label_ar' => $meta['label'],
                'group_name' => $meta['group'],
                'created_at' => $now,
                'updated_at' => $now,
            ];
        }

        if ($permissionRows !== []) {
            DB::table('permissions')->upsert($permissionRows, ['code'], ['label_ar', 'group_name', 'updated_at']);
        }

        $roleRows = [];
        foreach (PermissionCatalog::roleDefaults() as $role => $codes) {
            foreach ($codes as $code) {
                $roleRows[] = [
                    'role' => $role,
                    'permission_code' => $code,
                ];
            }
        }

        if ($roleRows !== []) {
            DB::table('role_permissions')->insertOrIgnore($roleRows);
        }
    }
}
