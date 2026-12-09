<?php

namespace App\Features\Trips\Application\UseCases;

use App\Features\Customers\Domain\Enums\ShipmentStatus;
use App\Features\Customers\Infrastructure\Persistence\Models\Shipment;
use App\Features\Trips\Application\Support\TripAuthorizer;
use App\Features\Trips\Domain\Entities\TripEntity;
use App\Features\Trips\Domain\Enums\TripStatus;
use App\Features\Trips\Domain\Repositories\TripRepositoryInterface;
use App\Features\Trips\Infrastructure\Persistence\Models\Trip;
use App\Features\Users\Infrastructure\Persistence\Models\User;
use Illuminate\Validation\ValidationException;

/**
 * Assigns a shipment to a scheduled trip. The shipment must physically sit
 * at the trip's source branch (its sender branch) in a shippable status
 * (at_branch / in_warehouse — the states a shipment reaches after the branch
 * handover), and must not already belong to any trip. Assignment does not
 * change the shipment status; departure does.
 */
class AssignShipmentUseCase
{
    public function __construct(
        private readonly TripRepositoryInterface $trips,
        private readonly TripAuthorizer $authorizer,
    ) {}

    public function execute(User $actor, int $tripId, int $shipmentId): TripEntity
    {
        $trip = Trip::query()->find($tripId);

        if ($trip === null) {
            abort(404);
        }

        $this->authorizer->authorizeAdminOrBranchEmployee($actor, $trip->source_branch_id);

        if ($trip->status !== TripStatus::Scheduled) {
            throw ValidationException::withMessages([
                'trip' => ['Shipments can only be assigned to a scheduled trip.'],
            ]);
        }

        $shipment = Shipment::query()->find($shipmentId);

        if ($shipment === null) {
            abort(404);
        }

        if ($shipment->trip_id !== null) {
            throw ValidationException::withMessages([
                'shipment_id' => ['The shipment is already assigned to a trip.'],
            ]);
        }

        if ($shipment->sender_branch_id !== $trip->source_branch_id) {
            throw ValidationException::withMessages([
                'shipment_id' => ['The shipment is not at the trip source branch.'],
            ]);
        }

        if (! in_array($shipment->status, [ShipmentStatus::AtBranch, ShipmentStatus::InWarehouse], true)) {
            throw ValidationException::withMessages([
                'shipment_id' => ['The shipment is not in a shippable status for trip assignment.'],
            ]);
        }

        $shipment->update(['trip_id' => $trip->id]);

        return $this->trips->findById($trip->id) ?? abort(404);
    }
}
