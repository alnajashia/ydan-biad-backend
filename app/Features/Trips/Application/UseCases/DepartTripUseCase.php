<?php

namespace App\Features\Trips\Application\UseCases;

use App\Features\Customers\Domain\Enums\ShipmentStatus;
use App\Features\Trips\Application\Support\TripAuthorizer;
use App\Features\Trips\Domain\Entities\TripEntity;
use App\Features\Trips\Domain\Enums\TripStatus;
use App\Features\Trips\Domain\Repositories\TripRepositoryInterface;
use App\Features\Trips\Infrastructure\Persistence\Models\Trip;
use App\Features\Users\Infrastructure\Persistence\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Departure: the assigned driver, or an employee of the source branch,
 * starts the trip. Every assigned shipment moves to in_transit.
 */
class DepartTripUseCase
{
    public function __construct(
        private readonly TripRepositoryInterface $trips,
        private readonly TripAuthorizer $authorizer,
    ) {}

    public function execute(User $actor, int $tripId): TripEntity
    {
        $trip = Trip::query()->find($tripId);

        if ($trip === null) {
            abort(404);
        }

        $this->authorizer->authorizeDriverOrBranchEmployee($actor, $trip, $trip->source_branch_id);

        if ($trip->status !== TripStatus::Scheduled) {
            throw ValidationException::withMessages([
                'status' => ['Only a scheduled trip can depart.'],
            ]);
        }

        DB::transaction(function () use ($trip): void {
            $trip->update([
                'status' => TripStatus::InProgress,
                'departed_at' => now(),
            ]);

            foreach ($trip->shipments()->get() as $shipment) {
                $shipment->update(['status' => ShipmentStatus::InTransit]);

                $shipment->trackingEvents()->create([
                    'status' => ShipmentStatus::InTransit->value,
                    'title' => 'الشحنة في الطريق',
                    'description' => 'غادرت الشحنة الفرع وهي في الطريق إلى فرع الوجهة.',
                    'occurred_at' => now(),
                ]);
            }
        });

        return $this->trips->findById($trip->id) ?? abort(404);
    }
}
