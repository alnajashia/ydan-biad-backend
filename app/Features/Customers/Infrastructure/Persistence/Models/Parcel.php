<?php

namespace App\Features\Customers\Infrastructure\Persistence\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'shipment_id',
    'parcel_type_id',
    'type_code',
    'description',
    'item_count',
    'weight',
    'is_fragile',
    'has_chemicals',
    'sensitivity_level',
    'verified_at',
])]
class Parcel extends Model
{
    public function shipment(): BelongsTo
    {
        return $this->belongsTo(Shipment::class);
    }

    public function parcelType(): BelongsTo
    {
        return $this->belongsTo(ParcelTypeModel::class, 'parcel_type_id');
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'item_count' => 'integer',
            'weight' => 'float',
            'is_fragile' => 'boolean',
            'has_chemicals' => 'boolean',
            'sensitivity_level' => 'integer',
            'verified_at' => 'datetime',
        ];
    }
}
