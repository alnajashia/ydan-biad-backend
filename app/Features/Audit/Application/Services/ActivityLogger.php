<?php

namespace App\Features\Audit\Application\Services;

use App\Features\Audit\Infrastructure\Persistence\Models\ActivityLog;
use App\Features\Users\Infrastructure\Persistence\Models\User;
use Illuminate\Database\Eloquent\Model;

/**
 * The single entry point for writing system activity logs.
 *
 * Every log row records WHO (user + role), WHAT (action), WHICH record
 * (morph subject + table name), the BEFORE/AFTER values, and WHERE FROM
 * (IP + user agent). Sensitive values are redacted before insert —
 * a log must never leak a password, OTP code or token.
 *
 * Logging must never break the request it audits: any failure to write
 * (e.g. a database without the table yet) is swallowed and returns null.
 */
class ActivityLogger
{
    /**
     * Keys whose values are replaced with "[redacted]" (case-insensitive,
     * applied recursively to nested arrays).
     *
     * @var list<string>
     */
    public const REDACTED_KEYS = [
        'password',
        'password_confirmation',
        'current_password',
        'new_password',
        'code',
        'otp_code',
        'token',
        'verification_code',
        'verification_token',
        'phone_verification_token',
        'code_hash',
        'verification_token_hash',
        'refresh_token',
        'access_token',
        'remember_token',
    ];

    /**
     * @param  array<string, mixed>  $oldValues
     * @param  array<string, mixed>  $newValues
     */
    public function log(
        ?User $actor,
        string $action,
        ?Model $subject = null,
        array $oldValues = [],
        array $newValues = [],
        ?string $tableName = null,
    ): ?ActivityLog {
        try {
            $actor ??= auth()->user();

            $request = request();

            return ActivityLog::query()->create([
                'user_id' => $actor?->id,
                'actor_role' => $actor?->role?->value,
                'action' => $action,
                'auditable_type' => $subject?->getMorphClass(),
                'auditable_id' => $subject?->getKey(),
                'table_name' => $tableName ?? $subject?->getTable(),
                'old_values' => $oldValues === [] ? null : $this->sanitize($oldValues),
                'new_values' => $newValues === [] ? null : $this->sanitize($newValues),
                'ip_address' => $request?->ip(),
                'user_agent' => $request?->userAgent(),
            ]);
        } catch (\Throwable) {
            return null;
        }
    }

    /**
     * Replace every sensitive value with "[redacted]", recursively.
     *
     * @param  array<string, mixed>  $values
     * @return array<string, mixed>
     */
    public function sanitize(array $values): array
    {
        foreach ($values as $key => $value) {
            if (is_string($key) && in_array(strtolower($key), self::REDACTED_KEYS, true)) {
                $values[$key] = '[redacted]';

                continue;
            }

            if (is_array($value)) {
                $values[$key] = $this->sanitize($value);
            }
        }

        return $values;
    }
}
