<?php

namespace App\Features\Customers\Infrastructure\Persistence\Mappers;

use App\Features\Customers\Domain\Entities\CustomerAddressEntity;
use App\Features\Customers\Infrastructure\Persistence\Models\CustomerAddress;

final class CustomerAddressMapper
{
    public static function toEntity(CustomerAddress $address): CustomerAddressEntity
    {
        return new CustomerAddressEntity(
            id: $address->id,
            customerId: $address->customer_id,
            label: $address->label,
            cityId: $address->city_id,
            districtId: $address->district_id,
            cityCode: $address->city?->code,
            districtCode: $address->district?->code,
            addressLine: $address->address_line,
            latitude: $address->latitude !== null ? (float) $address->latitude : null,
            longitude: $address->longitude !== null ? (float) $address->longitude : null,
            isDefault: (bool) $address->is_default,
            createdAt: $address->created_at?->toDateTimeImmutable(),
            updatedAt: $address->updated_at?->toDateTimeImmutable(),
        );
    }
}
