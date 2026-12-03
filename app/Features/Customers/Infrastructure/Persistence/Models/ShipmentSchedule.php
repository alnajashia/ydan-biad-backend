<?php

namespace App\Features\Customers\Infrastructure\Persistence\Models;

use App\Features\Customers\Domain\Enums\PickupTimeSlot;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'shipment_id',
    'schedule_type',
    'scheduled_date',
    'time_slot',
    'notes',
])]
class ShipmentSchedule extends Model
{
    public function shipment(): BelongsTo
    {
        return $this->belongsTo(Shipment::class);
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'scheduled_date' => 'date',
            'time_slot' => PickupTimeSlot::class,
        ];
    }
}
