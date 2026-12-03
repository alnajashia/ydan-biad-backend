<?php

namespace App\Features\Fleet\Infrastructure\Services;

use App\Features\Fleet\Domain\Contracts\TripAssignmentCheckerInterface;

/**
 * Default TripAssignmentCheckerInterface binding until the phase-4 Trips
 * feature lands. Trips do not exist yet, so no vehicle can be assigned to
 * an active trip and deletion is never blocked by this check.
 */
class NullTripAssignmentChecker implements TripAssignmentCheckerInterface
{
    public function vehicleHasActiveTrip(int $vehicleId): bool
    {
        return false;
    }
}
