<?php

namespace App\Features\Customers\Infrastructure\Persistence\Models;

use App\Features\Audit\Infrastructure\Support\HasAuditColumns;
use Database\Factories\WorkingDayFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'branch_id',
    'weekday',
    'is_open',
    'open_time',
    'close_time',
    'created_by',
    'updated_by',
])]
class WorkingDay extends Model
{
    /** @use HasFactory<WorkingDayFactory> */
    use HasAuditColumns, HasFactory;

    protected static function newFactory(): WorkingDayFactory
    {
        return WorkingDayFactory::new();
    }

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    /**
     * The default week: Saturday–Thursday open 08:00–16:00, Friday closed.
     * Used wherever a branch has no explicit row for a weekday (seeder,
     * schedule listing, available-dates fallback).
     *
     * @return array{is_open: bool, open_time: string|null, close_time: string|null}
     */
    public static function defaultFor(int $weekday): array
    {
        if ($weekday === 5) {
            return ['is_open' => false, 'open_time' => null, 'close_time' => null];
        }

        return ['is_open' => true, 'open_time' => '08:00', 'close_time' => '16:00'];
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'is_open' => 'boolean',
        ];
    }
}
