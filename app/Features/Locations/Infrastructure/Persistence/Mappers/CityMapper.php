<?php

namespace App\Features\Locations\Infrastructure\Persistence\Mappers;

use App\Features\Customers\Infrastructure\Persistence\Models\City;
use App\Features\Locations\Domain\Entities\CityEntity;

final class CityMapper
{
    public static function toEntity(City $city): CityEntity
    {
        return new CityEntity(
            id: $city->id,
            nameAr: $city->name_ar,
            nameEn: $city->name_en,
            code: $city->code,
            deliveryPrice: $city->delivery_price !== null ? (float) $city->delivery_price : null,
            createdAt: $city->created_at?->toDateTimeImmutable(),
            updatedAt: $city->updated_at?->toDateTimeImmutable(),
        );
    }
}
