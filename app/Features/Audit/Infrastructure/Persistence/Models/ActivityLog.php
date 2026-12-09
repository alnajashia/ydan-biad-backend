<?php

namespace App\Features\Audit\Infrastructure\Persistence\Models;

use App\Features\Users\Infrastructure\Persistence\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * One row per operation in the system — logins, status changes, trip
 * lifecycle, warehouse transfers, admin CRUD, authorization denials.
 *
 * Immutable by design: the table carries created_at only (no updated_at)
 * and no code path ever updates a row. Passwords, OTP codes and tokens
 * are never stored here — ActivityLogger redacts them before insert.
 */
class ActivityLog extends Model
{
    /**
     * Only created_at is managed — logs are never updated.
     */
    public const UPDATED_AT = null;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'user_id',
        'actor_role',
        'action',
        'auditable_type',
        'auditable_id',
        'table_name',
        'old_values',
        'new_values',
        'ip_address',
        'user_agent',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'old_values' => 'array',
            'new_values' => 'array',
            'created_at' => 'datetime',
        ];
    }
}
