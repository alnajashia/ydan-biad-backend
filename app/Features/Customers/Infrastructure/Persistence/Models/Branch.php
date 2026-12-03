<?php

namespace App\Features\Customers\Infrastructure\Persistence\Models;

use App\Features\Customers\Domain\Enums\BranchStatus;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'name',
    'status',
    'delivery_price',
    'address_details',
    'latitude',
    'longitude',
    'city_id',
    'district_id',
    'manager_employee_id',
])]
class Branch extends Model
{
    public function city(): BelongsTo
    {
        return $this->belongsTo(City::class);
    }

    public function district(): BelongsTo
    {
        return $this->belongsTo(District::class);
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => BranchStatus::class,
            'delivery_price' => 'float',
            'latitude' => 'float',
            'longitude' => 'float',
        ];
    }
}
