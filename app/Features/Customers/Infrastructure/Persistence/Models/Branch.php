<?php

namespace App\Features\Customers\Infrastructure\Persistence\Models;

use App\Features\Audit\Infrastructure\Support\HasAuditColumns;
use App\Features\Customers\Domain\BranchShipmentPermissions;
use App\Features\Customers\Domain\Enums\BranchStatus;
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
    'shipment_permissions',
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
        'shipment_permissions' => '{"view":["branch"],"create":["branch"],"edit":["branch"],"delete":["branch"]}',
    ];

    /**
     * Internal staff-visibility setting: exposed through the admin
     * BranchResource only, never in public branch payloads.
     *
     * @var list<string>
     */
    protected $hidden = ['shipment_permissions'];

    /**
     * Scopes granted to this branch's staff for one shipment action
     * (view|create|edit|delete), normalized: 'all' exclusive, empty
     * list = the action is denied.
     *
     * @return list<string>
     */
    public function shipmentScopesFor(string $action): array
    {
        return BranchShipmentPermissions::scopesFor($this->shipment_permissions, $action);
    }

    /**
     * The full normalized permission matrix.
     *
     * @return array<string, list<string>>
     */
    public function normalizedShipmentPermissions(): array
    {
        return BranchShipmentPermissions::normalize($this->shipment_permissions);
    }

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
            'shipment_permissions' => 'array',
            'latitude' => 'float',
            'longitude' => 'float',
        ];
    }
}
