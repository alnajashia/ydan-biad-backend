<?php

namespace App\Features\Locations\Infrastructure\Persistence\Mappers;

use App\Features\Customers\Infrastructure\Persistence\Models\Branch;
use App\Features\Locations\Domain\Entities\BranchEntity;
use App\Features\Locations\Infrastructure\Persistence\Support\BranchManagerSynchronizer;

final class BranchMapper
{
    public static function toEntity(Branch $branch): BranchEntity
    {
        return new BranchEntity(
            id: $branch->id,
            name: $branch->name,
            status: $branch->status,
            addressDetails: $branch->address_details,
            latitude: $branch->latitude !== null ? (float) $branch->latitude : null,
            longitude: $branch->longitude !== null ? (float) $branch->longitude : null,
            cityId: $branch->city_id,
            districtId: $branch->district_id,
            // Employee record is the source of truth; the column is its
            // synced cache. Fall back to the records for legacy rows
            // assigned before the sync existed.
            managerEmployeeId: $branch->manager_employee_id
                ?? BranchManagerSynchronizer::managerEmployeeIdForBranch($branch->id),
            shipmentPermissions: $branch->normalizedShipmentPermissions(),
            createdAt: $branch->created_at?->toDateTimeImmutable(),
            updatedAt: $branch->updated_at?->toDateTimeImmutable(),
        );
    }
}
