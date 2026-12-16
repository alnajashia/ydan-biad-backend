<?php

use App\Features\Permissions\Domain\PermissionCatalog;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Branch managers need their own branch's shipment lists (branch
 * shipments page, courier assignment, trip shipment assignment), but
 * shipments.view was only in the employee role defaults, so
 * GET /employee/shipments/search 403'd for them. The catalog now
 * carries the grant for fresh installs; this inserts the
 * role_permissions row on databases seeded before that. Visibility
 * stays scoped to the manager's own branch in the handlers.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('role_permissions') || ! Schema::hasTable('permissions')) {
            return;
        }

        $meta = PermissionCatalog::all()['shipments.view'];
        $now = now();

        DB::table('permissions')->insertOrIgnore([
            'code' => 'shipments.view',
            'label_ar' => $meta['label'],
            'group_name' => $meta['group'],
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        DB::table('role_permissions')->insertOrIgnore([
            'role' => 'branch_manager',
            'permission_code' => 'shipments.view',
        ]);
    }

    public function down(): void
    {
        if (! Schema::hasTable('role_permissions')) {
            return;
        }

        DB::table('role_permissions')
            ->where('role', 'branch_manager')
            ->where('permission_code', 'shipments.view')
            ->delete();
    }
};
