<?php

namespace App\Features\Customers\Infrastructure\Persistence\Models;

use App\Features\Audit\Infrastructure\Support\HasAuditColumns;
use App\Features\Customers\Domain\Enums\PickupMethod;
use App\Features\Customers\Domain\Enums\ShipmentStatus;
use App\Features\Customers\Domain\Enums\ShipmentVisibility;
use App\Features\Customers\Domain\Enums\WarehouseState;
use App\Features\Employees\Infrastructure\Persistence\Models\Employee;
use App\Features\Users\Infrastructure\Persistence\Models\User;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

#[Fillable([
    'tracking_number',
    'customer_id',
    'status',
    'previous_status',
    'warehouse_state',
    'recipient_name',
    'recipient_phone',
    'recipient_alt_phone',
    'sender_branch_id',
    'receiver_branch_id',
    'pickup_branch_name',
    'pickup_city_id',
    'pickup_district_id',
    'pickup_assigned_branch_id',
    'pickup_method',
    'pickup_person',
    'pickup_address',
    'pickup_area_name',
    'pickup_latitude',
    'pickup_longitude',
    'notes',
    'price_id',
    'trip_id',
    'pickup_courier_id',
    'delivery_courier_id',
    'pickup_assigned_at',
    'delivery_assigned_at',
    'created_by_employee_id',
    'delivery_address',
    'delivery_fee',
    'home_delivery_requested_at',
    'total_weight',
    'total_price',
    'is_favorite',
    'expected_delivery_at',
    'created_by',
    'updated_by',
])]
class Shipment extends Model
{
    use HasAuditColumns;

    /**
     * Branch-staff visibility (branches.shipment_visibility, Ahmed
     * 2026-12-17): which shipments a branch's manager / employees /
     * keeper may see in the branch-scoped list, search and detail.
     * Operational surfaces (pickup queue, courier/driver tasks,
     * warehouse transfers, trips, custody) do NOT use this scope —
     * they keep their own assignment-based authorization.
     *
     * @param  Builder<Shipment>  $query
     * @return Builder<Shipment>
     */
    public function scopeVisibleToBranch(Builder $query, Branch $branch): Builder
    {
        return match ($branch->shipment_visibility) {
            ShipmentVisibility::All => $query,
            ShipmentVisibility::Own => $query->where(function (Builder $q) use ($branch): void {
                $q->where('sender_branch_id', $branch->id)
                    ->orWhere('receiver_branch_id', $branch->id);
            }),
            ShipmentVisibility::Warehouse => $query->where(function (Builder $q) use ($branch): void {
                $q->where(function (Builder $held) use ($branch): void {
                    $held->where('status', ShipmentStatus::AtSourceBranch->value)
                        ->where('sender_branch_id', $branch->id);
                })->orWhere(function (Builder $held) use ($branch): void {
                    $held->where('status', ShipmentStatus::AtDestinationBranch->value)
                        ->where('receiver_branch_id', $branch->id);
                });
            }),
            ShipmentVisibility::District => $branch->district_id === null
                // A branch with no district matches no district.
                ? $query->whereRaw('1 = 0')
                : $query->where(function (Builder $q) use ($branch): void {
                    $q->where('pickup_district_id', $branch->district_id)
                        // Receiver side: the district of the branch that
                        // serves the receiver, or the home-delivery
                        // district once one is recorded.
                        ->orWhereHas('receiverBranch', function (Builder $receiver) use ($branch): void {
                            $receiver->where('district_id', $branch->district_id);
                        })
                        ->orWhere('delivery_address->district_id', $branch->district_id);
                }),
        };
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function senderBranch(): BelongsTo
    {
        return $this->belongsTo(Branch::class, 'sender_branch_id');
    }

    public function receiverBranch(): BelongsTo
    {
        return $this->belongsTo(Branch::class, 'receiver_branch_id');
    }

    public function pickupCity(): BelongsTo
    {
        return $this->belongsTo(City::class, 'pickup_city_id');
    }

    public function pickupDistrict(): BelongsTo
    {
        return $this->belongsTo(District::class, 'pickup_district_id');
    }

    public function pickupAssignedBranch(): BelongsTo
    {
        return $this->belongsTo(Branch::class, 'pickup_assigned_branch_id');
    }

    public function shippingPrice(): BelongsTo
    {
        return $this->belongsTo(ShippingPrice::class, 'price_id');
    }

    public function pickupCourier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'pickup_courier_id');
    }

    public function deliveryCourier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'delivery_courier_id');
    }

    public function createdByEmployee(): BelongsTo
    {
        return $this->belongsTo(Employee::class, 'created_by_employee_id');
    }

    public function parcels(): HasMany
    {
        return $this->hasMany(Parcel::class);
    }

    public function schedule(): HasOne
    {
        return $this->hasOne(ShipmentSchedule::class)->latestOfMany();
    }

    public function trackingEvents(): HasMany
    {
        return $this->hasMany(ShipmentTrackingEvent::class)->orderBy('occurred_at');
    }

    public function verifications(): HasMany
    {
        return $this->hasMany(ShipmentVerification::class);
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => ShipmentStatus::class,
            'previous_status' => ShipmentStatus::class,
            'warehouse_state' => WarehouseState::class,
            'pickup_method' => PickupMethod::class,
            'pickup_latitude' => 'float',
            'pickup_longitude' => 'float',
            'total_weight' => 'float',
            'total_price' => 'float',
            'is_favorite' => 'boolean',
            'pickup_assigned_at' => 'datetime',
            'delivery_assigned_at' => 'datetime',
            'delivery_address' => 'array',
            'delivery_fee' => 'float',
            'home_delivery_requested_at' => 'datetime',
            'expected_delivery_at' => 'datetime',
        ];
    }
}
