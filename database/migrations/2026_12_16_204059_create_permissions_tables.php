<?php

use App\Features\Permissions\Domain\PermissionCatalog;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('permissions', function (Blueprint $table) {
            $table->string('code')->primary();
            $table->string('label_ar');
            $table->string('group_name');
            $table->timestamps();
        });

        Schema::create('role_permissions', function (Blueprint $table) {
            $table->string('role');
            $table->string('permission_code');
            $table->primary(['role', 'permission_code']);
            $table->foreign('permission_code')->references('code')->on('permissions')->cascadeOnDelete();
        });

        Schema::create('user_permissions', function (Blueprint $table) {
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('permission_code');
            $table->boolean('granted');
            $table->timestamps();
            $table->primary(['user_id', 'permission_code']);
            $table->foreign('permission_code')->references('code')->on('permissions')->cascadeOnDelete();
        });

        // Seed catalog + role defaults here so a plain `migrate` on an
        // existing database enables permissions with no behavior change.
        $now = now();
        foreach (PermissionCatalog::all() as $code => $meta) {
            DB::table('permissions')->insert([
                'code' => $code,
                'label_ar' => $meta['label'],
                'group_name' => $meta['group'],
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }

        foreach (PermissionCatalog::roleDefaults() as $role => $codes) {
            foreach ($codes as $code) {
                DB::table('role_permissions')->insert([
                    'role' => $role,
                    'permission_code' => $code,
                ]);
            }
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('user_permissions');
        Schema::dropIfExists('role_permissions');
        Schema::dropIfExists('permissions');
    }
};
