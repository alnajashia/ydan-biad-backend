<?php

namespace App\Features\Locations\Infrastructure\Persistence\Mappers;

use App\Features\Customers\Infrastructure\Persistence\Models\Branch;
use App\Features\Locations\Domain\Entities\BranchEntity;

final class BranchMapper
{
    public static function toEntity(Branch $branch): BranchEntity
    {
        return new BranchEntity(
            id: $branch->id,
            name: $branch->name,
            status: $branch->status,
            deliveryPrice: (float) $branch->delivery_price,
            addressDetails: $branch->address_details,
            latitude: $branch->latitude !== null ? (float) $branch->latitude : null,
            longitude: $branch->longitude !== null ? (float) $branch->longitude : null,
            cityId: $branch->city_id,
            districtId: $branch->district_id,
            managerEmployeeId: $branch->manager_employee_id,
            createdAt: $branch->created_at?->toDateTimeImmutable(),
            updatedAt: $branch->updated_at?->toDateTimeImmutable(),
        );
    }
}
