<?php

namespace App\Features\Locations\Infrastructure\Persistence\Mappers;

use App\Features\Customers\Infrastructure\Persistence\Models\District;
use App\Features\Locations\Domain\Entities\DistrictEntity;

final class DistrictMapper
{
    public static function toEntity(District $district): DistrictEntity
    {
        return new DistrictEntity(
            id: $district->id,
            cityId: $district->city_id,
            nameAr: $district->name_ar,
            nameEn: $district->name_en,
            code: $district->code,
            deliveryPrice: $district->delivery_price !== null ? (float) $district->delivery_price : null,
            createdAt: $district->created_at?->toDateTimeImmutable(),
            updatedAt: $district->updated_at?->toDateTimeImmutable(),
        );
    }
}
