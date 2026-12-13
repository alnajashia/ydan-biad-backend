<?php

namespace App\Features\Fleet\Infrastructure\Persistence\Models;

use App\Features\Audit\Infrastructure\Support\HasAuditColumns;
use App\Features\Fleet\Domain\Enums\VehicleStatus;
use App\Features\Users\Infrastructure\Persistence\Models\User;
use Database\Factories\VehicleFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'user_id',
    'type',
    'model',
    'plate_number',
    'status',
    'max_load_kg',
    'created_by',
    'updated_by',
])]
class Vehicle extends Model
{
    /** @use HasFactory<VehicleFactory> */
    use HasAuditColumns, HasFactory;

    protected static function newFactory(): VehicleFactory
    {
        return VehicleFactory::new();
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * The catalog row for this vehicle's type code.
     */
    public function vehicleType(): BelongsTo
    {
        return $this->belongsTo(VehicleType::class, 'type', 'code');
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => VehicleStatus::class,
            'max_load_kg' => 'float',
        ];
    }
}
