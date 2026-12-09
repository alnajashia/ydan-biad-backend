<?php

namespace App\Features\Fleet\Infrastructure\Persistence\Mappers;

use App\Features\Fleet\Domain\Entities\DriverSummaryEntity;
use App\Features\Fleet\Domain\Entities\VehicleEntity;
use App\Features\Fleet\Infrastructure\Persistence\Models\Vehicle;
use App\Features\Users\Infrastructure\Persistence\Models\User;
use Illuminate\Support\Collection;

final class DriverSummaryMapper
{
    /**
     * @param  Collection<int, Vehicle>  $vehicles
     */
    public static function toEntity(User $user, Collection $vehicles): DriverSummaryEntity
    {
        return new DriverSummaryEntity(
            userId: $user->id,
            fullName: $user->full_name,
            phone: $user->phone,
            status: $user->status,
            vehicles: $vehicles
                ->map(fn (Vehicle $vehicle): VehicleEntity => VehicleMapper::toEntity($vehicle))
                ->all(),
        );
    }
}
