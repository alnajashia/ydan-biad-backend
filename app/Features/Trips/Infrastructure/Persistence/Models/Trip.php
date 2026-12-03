<?php

namespace App\Features\Trips\Infrastructure\Persistence\Models;

use App\Features\Customers\Infrastructure\Persistence\Models\Branch;
use App\Features\Customers\Infrastructure\Persistence\Models\Shipment;
use App\Features\Employees\Infrastructure\Persistence\Models\Employee;
use App\Features\Fleet\Infrastructure\Persistence\Models\Vehicle;
use App\Features\Trips\Domain\Enums\TripStatus;
use App\Features\Users\Infrastructure\Persistence\Models\User;
use Database\Factories\TripFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'trip_number',
    'source_branch_id',
    'destination_branch_id',
    'driver_user_id',
    'created_by_employee_id',
    'vehicle_id',
    'status',
    'departed_at',
    'arrived_at',
    'notes',
])]
class Trip extends Model
{
    /** @use HasFactory<TripFactory> */
    use HasFactory;

    protected static function newFactory(): TripFactory
    {
        return TripFactory::new();
    }

    public function sourceBranch(): BelongsTo
    {
        return $this->belongsTo(Branch::class, 'source_branch_id');
    }

    public function destinationBranch(): BelongsTo
    {
        return $this->belongsTo(Branch::class, 'destination_branch_id');
    }

    public function driver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'driver_user_id');
    }

    public function creatorEmployee(): BelongsTo
    {
        return $this->belongsTo(Employee::class, 'created_by_employee_id');
    }

    public function vehicle(): BelongsTo
    {
        return $this->belongsTo(Vehicle::class);
    }

    public function shipments(): HasMany
    {
        return $this->hasMany(Shipment::class, 'trip_id');
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => TripStatus::class,
            'departed_at' => 'datetime',
            'arrived_at' => 'datetime',
        ];
    }
}
