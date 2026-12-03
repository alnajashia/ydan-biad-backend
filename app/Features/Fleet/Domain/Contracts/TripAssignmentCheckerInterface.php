<?php

namespace App\Features\Fleet\Domain\Contracts;

/**
 * Phase-4 hook: once the Trips feature exists, its binding will answer
 * whether a vehicle is assigned to a trip that is still in progress, so
 * fleet management can refuse deleting a vehicle mid-operation.
 *
 * Until then the container binds a no-op implementation that always
 * returns false (no trips can exist yet, so nothing is ever blocked).
 */
interface TripAssignmentCheckerInterface
{
    public function vehicleHasActiveTrip(int $vehicleId): bool;
}
