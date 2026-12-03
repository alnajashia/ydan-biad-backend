<?php

namespace App\Features\Customers\Infrastructure\Persistence\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['source_city_id', 'destination_city_id', 'price', 'price_per_kg'])]
class ShippingPrice extends Model
{
    public function sourceCity(): BelongsTo
    {
        return $this->belongsTo(City::class, 'source_city_id');
    }

    public function destinationCity(): BelongsTo
    {
        return $this->belongsTo(City::class, 'destination_city_id');
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'price' => 'float',
            'price_per_kg' => 'float',
        ];
    }
}
