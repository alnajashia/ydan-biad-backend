<?php

namespace App\Features\Fleet\Infrastructure\Persistence\Mappers;

use App\Features\Fleet\Domain\Entities\VehicleEntity;
use App\Features\Fleet\Infrastructure\Persistence\Models\Vehicle;

final class VehicleMapper
{
    public static function toEntity(Vehicle $vehicle): VehicleEntity
    {
        return new VehicleEntity(
            id: $vehicle->id,
            userId: $vehicle->user_id,
            type: $vehicle->type,
            typeLabel: $vehicle->vehicleType?->name_ar,
            model: $vehicle->model,
            plateNumber: $vehicle->plate_number,
            status: $vehicle->status,
            maxLoadKg: $vehicle->max_load_kg,
            createdAt: $vehicle->created_at?->toDateTimeImmutable(),
            updatedAt: $vehicle->updated_at?->toDateTimeImmutable(),
        );
    }
}
