<?php

namespace App\Features\Audit\Infrastructure\Support;

use App\Features\Users\Infrastructure\Persistence\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Stamps created_by / updated_by from the authenticated user on every
 * create and update. Rows created by the system (seeders, console,
 * public registration before any login) keep null — the columns are
 * nullable by design.
 *
 * Explicitly set values are never overwritten, so a use case that knows
 * its actor better (e.g. an employee profile id) can stamp first.
 */
trait HasAuditColumns
{
    public static function bootHasAuditColumns(): void
    {
        static::creating(function (Model $model): void {
            $userId = auth()->id();

            if ($userId === null) {
                return;
            }

            if (empty($model->getAttribute('created_by'))) {
                $model->forceFill(['created_by' => $userId]);
            }

            if (empty($model->getAttribute('updated_by'))) {
                $model->forceFill(['updated_by' => $userId]);
            }
        });

        static::updating(function (Model $model): void {
            $userId = auth()->id();

            if ($userId !== null) {
                $model->forceFill(['updated_by' => $userId]);
            }
        });
    }

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function updatedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }
}
