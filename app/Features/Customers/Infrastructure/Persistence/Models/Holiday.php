<?php

namespace App\Features\Customers\Infrastructure\Persistence\Models;

use App\Features\Audit\Infrastructure\Support\HasAuditColumns;
use Database\Factories\HolidayFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'branch_id',
    'date',
    'name',
    'created_by',
    'updated_by',
])]
class Holiday extends Model
{
    /** @use HasFactory<HolidayFactory> */
    use HasAuditColumns, HasFactory;

    protected static function newFactory(): HolidayFactory
    {
        return HolidayFactory::new();
    }

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    /**
     * The date is stored as a plain Y-m-d date (not a datetime), so
     * exact-date lookups and the (branch_id, date) unique key match.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'date' => 'date:Y-m-d',
        ];
    }
}
