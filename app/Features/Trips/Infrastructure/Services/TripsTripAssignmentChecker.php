<?php

namespace App\Features\Trips\Infrastructure\Services;

use App\Features\Fleet\Domain\Contracts\TripAssignmentCheckerInterface;
use App\Features\Trips\Domain\Repositories\TripRepositoryInterface;

/**
 * Real TripAssignmentCheckerInterface implementation backed by the trips
 * table. The Trips provider rebinds the Fleet contract to this checker
 * (replacing the phase-3 NullTripAssignmentChecker), so a vehicle assigned
 * to a scheduled or in-progress trip can no longer be deleted.
 */
class TripsTripAssignmentChecker implements TripAssignmentCheckerInterface
{
    public function __construct(
        private readonly TripRepositoryInterface $trips,
    ) {}

    public function vehicleHasActiveTrip(int $vehicleId): bool
    {
        return $this->trips->vehicleHasActiveTrip($vehicleId);
    }
}
