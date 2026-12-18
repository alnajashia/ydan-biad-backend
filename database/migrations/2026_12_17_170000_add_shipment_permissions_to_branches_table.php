<?php

use App\Features\Customers\Domain\BranchShipmentPermissions;
use App\Features\Permissions\Domain\PermissionCatalog;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Per-branch shipment permission matrix (Ahmed, 2026-12-17):
 * branches.shipment_permissions JSON
 * {"view":[scopes],"create":[scopes],"edit":[scopes],"delete":[scopes]}
 * replaces the single shipment_visibility value, which only governed
 * viewing. Backfill: the old visibility becomes the view scope
 * (own→branch, warehouse→warehouse, district→district, all→all) and
 * create/edit/delete default to [branch], preserving the abilities
 * branch staff had. The old column is dropped after the backfill.
 *
 * Staff edit/delete shipment endpoints ship with this change, so the
 * shipments.edit / shipments.delete permission codes are granted to
 * the branch_manager and employee roles here (fresh installs get them
 * from PermissionCatalog::roleDefaults()).
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('branches', 'shipment_permissions')) {
            Schema::table('branches', function (Blueprint $table): void {
                $table->json('shipment_permissions')->nullable();
            });
        }

        $hasVisibility = Schema::hasColumn('branches', 'shipment_visibility');

        DB::table('branches')->orderBy('id')->chunkById(200, function ($branches) use ($hasVisibility): void {
            foreach ($branches as $branch) {
                if ($branch->shipment_permissions !== null) {
                    continue;
                }

                $permissions = BranchShipmentPermissions::fromVisibility(
                    $hasVisibility ? $branch->shipment_visibility : null,
                );

                DB::table('branches')->where('id', $branch->id)->update([
                    'shipment_permissions' => json_encode($permissions),
                ]);
            }
        });

        if ($hasVisibility) {
            Schema::table('branches', function (Blueprint $table): void {
                $table->dropColumn('shipment_visibility');
            });
        }

        $this->grantStaffShipmentEditDelete();
    }

    public function down(): void
    {
        if (! Schema::hasColumn('branches', 'shipment_visibility')) {
            Schema::table('branches', function (Blueprint $table): void {
                $table->string('shipment_visibility')->default('own');
            });
        }

        if (Schema::hasColumn('branches', 'shipment_permissions')) {
            DB::table('branches')->orderBy('id')->chunkById(200, function ($branches): void {
                foreach ($branches as $branch) {
                    $permissions = json_decode((string) $branch->shipment_permissions, true);
                    $view = BranchShipmentPermissions::scopesFor($permissions, 'view');
                    $visibility = match ($view) {
                        ['all'] => 'all',
                        ['warehouse'] => 'warehouse',
                        ['district'] => 'district',
                        default => 'own',
                    };

                    DB::table('branches')->where('id', $branch->id)->update([
                        'shipment_visibility' => $visibility,
                    ]);
                }
            });

            Schema::table('branches', function (Blueprint $table): void {
                $table->dropColumn('shipment_permissions');
            });
        }

        if (Schema::hasTable('role_permissions')) {
            DB::table('role_permissions')
                ->whereIn('role', ['branch_manager', 'employee'])
                ->whereIn('permission_code', ['shipments.edit', 'shipments.delete'])
                ->delete();
        }
    }

    private function grantStaffShipmentEditDelete(): void
    {
        if (! Schema::hasTable('role_permissions') || ! Schema::hasTable('permissions')) {
            return;
        }

        $now = now();
        foreach (['shipments.edit', 'shipments.delete'] as $code) {
            $meta = PermissionCatalog::all()[$code];
            DB::table('permissions')->insertOrIgnore([
                'code' => $code,
                'label_ar' => $meta['label'],
                'group_name' => $meta['group'],
                'created_at' => $now,
                'updated_at' => $now,
            ]);

            foreach (['branch_manager', 'employee'] as $role) {
                DB::table('role_permissions')->insertOrIgnore([
                    'role' => $role,
                    'permission_code' => $code,
                ]);
            }
        }
    }
};
