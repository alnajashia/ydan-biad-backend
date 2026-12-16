<?php

namespace App\Features\Customers\Infrastructure\Persistence\Models;

use App\Features\Audit\Infrastructure\Support\HasAuditColumns;
use App\Features\Customers\Domain\Enums\PickupMethod;
use App\Features\Customers\Domain\Enums\ShipmentStatus;
use App\Features\Customers\Domain\Enums\WarehouseState;
use App\Features\Employees\Infrastructure\Persistence\Models\Employee;
use App\Features\Users\Infrastructure\Persistence\Models\User;
use Illuminate\Database\Eloquent\Attributes\Fillable;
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
