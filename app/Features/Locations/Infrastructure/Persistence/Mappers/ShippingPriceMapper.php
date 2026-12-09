<?php

namespace App\Features\Locations\Infrastructure\Persistence\Mappers;

use App\Features\Customers\Infrastructure\Persistence\Models\ShippingPrice;
use App\Features\Locations\Domain\Entities\ShippingPriceEntity;

final class ShippingPriceMapper
{
    public static function toEntity(ShippingPrice $shippingPrice): ShippingPriceEntity
    {
        return new ShippingPriceEntity(
            id: $shippingPrice->id,
            sourceCityId: $shippingPrice->source_city_id,
            destinationCityId: $shippingPrice->destination_city_id,
            price: (float) $shippingPrice->price,
            pricePerKg: $shippingPrice->price_per_kg !== null ? (float) $shippingPrice->price_per_kg : null,
            createdAt: $shippingPrice->created_at?->toDateTimeImmutable(),
            updatedAt: $shippingPrice->updated_at?->toDateTimeImmutable(),
        );
    }
}
