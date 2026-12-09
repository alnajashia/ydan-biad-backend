<?php

namespace App\Features\Audit\Infrastructure\Observers;

use App\Features\Audit\Application\Services\ActivityLogger;
use App\Features\Customers\Infrastructure\Persistence\Models\Shipment;
use App\Features\Customers\Infrastructure\Persistence\Models\WarehouseTransfer;
use App\Features\Trips\Infrastructure\Persistence\Models\Trip;
use App\Features\Users\Infrastructure\Persistence\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

/**
 * Safety net for the audit log: every create / update / delete of an
 * audited model writes a generic log row, so no change slips through
 * unrecorded even if its use case forgets an explicit log call.
 *
 * Explicit semantic logs in the use cases take precedence — the observer
 * skips the events they already cover, so a status change is logged
 * once as `shipment.status_changed` / `trip.departed` / … and never
 * again as a generic `{table}.updated`:
 *
 *  - created: skipped for Trip and WarehouseTransfer (explicit
 *    `trip.created` / `warehouse.transfer_initiated`).
 *  - updated: skipped for Shipment / Trip when the status changed
 *    (explicit status logs), for WarehouseTransfer always (explicit
 *    `warehouse.transfer_confirmed`), and for User when ONLY the
 *    status changed (explicit `admin.user_activated` / `suspended`).
 *  - deleted: always logged — deletes are the highest-value audit rows.
 */
class AuditedModelObserver
{
    public function __construct(
        private readonly ActivityLogger $activity,
    ) {}

    public function created(Model $model): void
    {
        if ($model instanceof Trip || $model instanceof WarehouseTransfer) {
            return;
        }

        $this->activity->log(
            null,
            $this->action($model, 'created'),
            $model,
            [],
            $this->attributes($model),
        );
    }

    public function updated(Model $model): void
    {
        if ($this->isCoveredByExplicitLog($model)) {
            return;
        }

        $changes = $model->getChanges();
        unset($changes['updated_at'], $changes['updated_by'], $changes['created_by']);

        if ($changes === []) {
            return;
        }

        $old = [];

        foreach ($changes as $key => $value) {
            $old[$key] = $model->getOriginal($key);
        }

        $this->activity->log(
            null,
            $this->action($model, 'updated'),
            $model,
            $old,
            $changes,
        );
    }

    public function deleted(Model $model): void
    {
        $this->activity->log(
            null,
            $this->action($model, 'deleted'),
            $model,
            $this->attributes($model),
            [],
        );
    }

    /**
     * Whether the change is already covered by an explicit semantic log
     * in the responsible use case.
     */
    private function isCoveredByExplicitLog(Model $model): bool
    {
        $changes = $model->getChanges();

        if ($model instanceof WarehouseTransfer) {
            return true;
        }

        if ($model instanceof Shipment && array_key_exists('status', $changes)) {
            return true;
        }

        if ($model instanceof Trip
            && (array_key_exists('status', $changes) || array_key_exists('otp_handed_over_at', $changes))) {
            return true;
        }

        if ($model instanceof User) {
            $meaningful = array_diff(
                array_keys($changes),
                ['status', 'updated_at', 'updated_by'],
            );

            return $meaningful === [];
        }

        return false;
    }

    private function action(Model $model, string $verb): string
    {
        return Str::singular($model->getTable()).'.'.$verb;
    }

    /**
     * @return array<string, mixed>
     */
    private function attributes(Model $model): array
    {
        $attributes = $model->getAttributes();

        unset($attributes['updated_at'], $attributes['updated_by'], $attributes['created_by']);

        return $attributes;
    }
}
