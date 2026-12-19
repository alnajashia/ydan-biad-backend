<?php

namespace App\Features\Permissions\Application\Services;

use App\Features\Employees\Infrastructure\Persistence\Models\Job;
use App\Features\Permissions\Domain\PermissionCatalog;
use App\Features\Permissions\Infrastructure\Persistence\Models\JobPermission;
use App\Features\Permissions\Infrastructure\Persistence\Models\UserPermission;
use App\Features\Users\Infrastructure\Persistence\Models\User;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/**
 * Effective permission = per-user override ?? job grant/deny (via the
 * employee's job title) ?? role default.
 * Admins bypass everything (all permissions effective).
 *
 * Results are cached per-request in memory and in Laravel's Cache store
 * (5 minutes, version-keyed) so protected routes don't hit the database
 * up to 4 times on every API call.
 */
class PermissionService
{
    private const CACHE_TTL_SECONDS = 300;

    private const VERSION_KEY = 'permissions:cache_version';

    /** @var array<int, array<string, bool>> */
    private array $requestEffectiveCache = [];

    public function has(?User $user, string $code): bool
    {
        if ($user === null) {
            return false;
        }

        if ($user->role?->value === 'admin') {
            return true;
        }

        $effective = $this->effectiveFor($user);

        return (bool) ($effective[$code] ?? false);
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

        if (isset($this->requestEffectiveCache[$user->id])) {
            return $this->requestEffectiveCache[$user->id];
        }

        $version = (int) Cache::get(self::VERSION_KEY, 1);
        $cacheKey = "permissions:v{$version}:user:{$user->id}:role:".($user->role?->value ?? 'none');

        $resolve = function () use ($user, $codes): array {
            $roleGrants = array_flip(
                DB::table('role_permissions')
                    ->where('role', $user->role?->value)
                    ->pluck('permission_code')
                    ->all()
            );

            $overrides = UserPermission::query()
                ->where('user_id', $user->id)
                ->pluck('granted', 'permission_code');

            $jobOverrides = $this->jobOverridesFor($user);

            $resolved = [];
            foreach ($codes as $code) {
                if ($overrides->has($code)) {
                    $resolved[$code] = (bool) $overrides[$code];
                } elseif (array_key_exists($code, $jobOverrides)) {
                    $resolved[$code] = (bool) $jobOverrides[$code];
                } else {
                    $resolved[$code] = isset($roleGrants[$code]);
                }
            }

            return $resolved;
        };

        $effective = app()->environment('testing')
            ? $resolve()
            : Cache::remember($cacheKey, self::CACHE_TTL_SECONDS, $resolve);

        return $this->requestEffectiveCache[$user->id] = $effective;
    }

    /**
     * The job title held by the user's employee profile, if any.
     */
    public function jobIdFor(User $user): ?int
    {
        if ($user->relationLoaded('employee')) {
            return $user->employee?->job_id !== null ? (int) $user->employee->job_id : null;
        }

        $jobId = $user->employee()->value('job_id');

        return $jobId === null ? null : (int) $jobId;
    }

    /**
     * @return array<string, bool> the explicit overrides of the user's job
     */
    public function jobOverridesFor(User $user): array
    {
        $jobId = $this->jobIdFor($user);

        if ($jobId === null) {
            return [];
        }

        return JobPermission::query()
            ->where('job_id', $jobId)
            ->pluck('granted', 'permission_code')
            ->map(fn ($granted) => (bool) $granted)
            ->all();
    }

    /**
     * @return array<string, bool> only the explicit overrides of a job
     */
    public function overridesForJob(Job $job): array
    {
        return JobPermission::query()
            ->where('job_id', $job->id)
            ->pluck('granted', 'permission_code')
            ->map(fn ($granted) => (bool) $granted)
            ->all();
    }

    /**
     * @param  array<string, bool|null>  $overrides  null removes the override
     */
    public function setJobOverrides(Job $job, array $overrides): void
    {
        foreach ($overrides as $code => $granted) {
            if (! PermissionCatalog::exists($code)) {
                continue;
            }

            if ($granted === null) {
                JobPermission::query()
                    ->where('job_id', $job->id)
                    ->where('permission_code', $code)
                    ->delete();
            } else {
                JobPermission::query()->updateOrCreate(
                    ['job_id' => $job->id, 'permission_code' => $code],
                    ['granted' => $granted],
                );
            }
        }

        $this->bumpCacheVersion();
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

        $this->bumpCacheVersion();
    }

    private function bumpCacheVersion(): void
    {
        $this->requestEffectiveCache = [];
        $current = (int) Cache::get(self::VERSION_KEY, 1);
        Cache::forever(self::VERSION_KEY, $current + 1);
    }
}
