<?php

namespace App\Features\Customers\Infrastructure\Persistence\Models;

use App\Features\Audit\Infrastructure\Support\HasAuditColumns;
use App\Features\Customers\Domain\Enums\BranchStatus;
use App\Features\Customers\Domain\Enums\ShipmentVisibility;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'name',
    'status',
    'address_details',
    'latitude',
    'longitude',
    'city_id',
    'district_id',
    'manager_employee_id',
    'shipment_visibility',
    'created_by',
    'updated_by',
])]
class Branch extends Model
{
    use HasAuditColumns;

    /**
     * @var array<string, string>
     */
    protected $attributes = [
        'shipment_visibility' => 'own',
    ];

    /**
     * Internal staff-visibility setting: exposed through the admin
     * BranchResource only, never in public branch payloads.
     *
     * @var list<string>
     */
    protected $hidden = ['shipment_visibility'];

    public function city(): BelongsTo
    {
        return $this->belongsTo(City::class);
    }

    public function district(): BelongsTo
    {
        return $this->belongsTo(District::class);
    }

    /**
     * @return HasMany<Holiday>
     */
    public function holidays(): HasMany
    {
        return $this->hasMany(Holiday::class);
    }

    /**
     * @return HasMany<WorkingDay>
     */
    public function workingDays(): HasMany
    {
        return $this->hasMany(WorkingDay::class);
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => BranchStatus::class,
            'shipment_visibility' => ShipmentVisibility::class,
            'latitude' => 'float',
            'longitude' => 'float',
        ];
    }
}
