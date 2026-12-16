<?php

namespace App\Features\Permissions\Application\Services;

use App\Features\Permissions\Domain\PermissionCatalog;
use App\Features\Permissions\Infrastructure\Persistence\Models\UserPermission;
use App\Features\Users\Infrastructure\Persistence\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Effective permission = per-user override ?? role default.
 * Admins bypass everything (all permissions effective).
 */
class PermissionService
{
    public function has(?User $user, string $code): bool
    {
        if ($user === null) {
            return false;
        }

        if ($user->role?->value === 'admin') {
            return true;
        }

        $override = UserPermission::query()
            ->where('user_id', $user->id)
            ->where('permission_code', $code)
            ->value('granted');

        if ($override !== null) {
            return (bool) $override;
        }

        return DB::table('role_permissions')
            ->where('role', $user->role?->value)
            ->where('permission_code', $code)
            ->exists();
    }

    /**
     * @return array<string, bool> every catalog code => effective grant
     */
    public function effectiveFor(User $user): array
    {
        $codes = array_keys(PermissionCatalog::all());

        if ($user->role?->value === 'admin') {
            return array_fill_keys($codes, true);
        }

        $roleGrants = DB::table('role_permissions')
            ->where('role', $user->role?->value)
            ->pluck('permission_code')
            ->all();
        $overrides = UserPermission::query()
            ->where('user_id', $user->id)
            ->pluck('granted', 'permission_code');

        $effective = [];
        foreach ($codes as $code) {
            $effective[$code] = $overrides->has($code)
                ? (bool) $overrides[$code]
                : in_array($code, $roleGrants, true);
        }

        return $effective;
    }

    /**
     * @return array<string, bool> only the explicit overrides
     */
    public function overridesFor(User $user): array
    {
        return UserPermission::query()
            ->where('user_id', $user->id)
            ->pluck('granted', 'permission_code')
            ->map(fn ($granted) => (bool) $granted)
            ->all();
    }

    /**
     * @param  array<string, bool|null>  $overrides  null removes the override
     */
    public function setOverrides(User $user, array $overrides): void
    {
        foreach ($overrides as $code => $granted) {
            if (! PermissionCatalog::exists($code)) {
                continue;
            }

            if ($granted === null) {
                UserPermission::query()
                    ->where('user_id', $user->id)
                    ->where('permission_code', $code)
                    ->delete();
            } else {
                UserPermission::query()->updateOrCreate(
                    ['user_id' => $user->id, 'permission_code' => $code],
                    ['granted' => $granted],
                );
            }
        }
    }
}
