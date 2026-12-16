<?php

namespace App\Features\Customers\Infrastructure\Persistence\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['city_id', 'name_ar', 'name_en', 'code', 'delivery_price'])]
class District extends Model
{
    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['delivery_price' => 'float'];
    }

    public function city(): BelongsTo
    {
        return $this->belongsTo(City::class);
    }
}
