<?php

namespace App\Features\Trips\Application\UseCases;

use App\Features\Customers\Domain\Enums\ShipmentStatus;
use App\Features\Customers\Domain\Enums\VerificationType;
use App\Features\Customers\Infrastructure\Persistence\Models\Shipment;
use App\Features\Trips\Application\Support\TripAuthorizer;
use App\Features\Trips\Domain\Entities\TripEntity;
use App\Features\Trips\Domain\Enums\TripStatus;
use App\Features\Trips\Domain\Repositories\TripRepositoryInterface;
use App\Features\Trips\Infrastructure\Persistence\Models\Trip;
use App\Features\Users\Infrastructure\Persistence\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Arrival: the assigned driver, or an employee of the destination branch,
 * completes the trip. Every assigned shipment moves to
 * arrived_at_destination_branch, and is guaranteed to hold an active
 * delivery_to_recipient code so the final courier delivery can always be
 * confirmed (shipments that reached the branch through a courier handover
 * already carry one; trip arrivals may not).
 */
class ArriveTripUseCase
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

        $this->authorizer->authorizeDriverOrBranchEmployee($actor, $trip, $trip->destination_branch_id);

        if ($trip->status !== TripStatus::InProgress) {
            throw ValidationException::withMessages([
                'status' => ['Only an in-progress trip can arrive.'],
            ]);
        }

        DB::transaction(function () use ($trip): void {
            $trip->update([
                'status' => TripStatus::Completed,
                'arrived_at' => now(),
            ]);

            foreach ($trip->shipments()->get() as $shipment) {
                $shipment->update(['status' => ShipmentStatus::ArrivedAtDestinationBranch]);

                $shipment->trackingEvents()->create([
                    'status' => ShipmentStatus::ArrivedAtDestinationBranch->value,
                    'title' => 'وصلت الشحنة إلى فرع الوجهة',
                    'description' => 'وصلت الشحنة إلى فرع الوجهة وبانتظار التسليم للمستلم.',
                    'occurred_at' => now(),
                ]);

                $this->ensureDeliveryCodeExists($shipment);
            }
        });

        return $this->trips->findById($trip->id) ?? abort(404);
    }

    private function ensureDeliveryCodeExists(Shipment $shipment): void
    {
        $hasActiveCode = $shipment->verifications()
            ->where('verification_type', VerificationType::DeliveryToRecipient)
            ->whereNull('verified_at')
            ->where('expires_at', '>', now())
            ->exists();

        if ($hasActiveCode) {
            return;
        }

        $shipment->verifications()->create([
            'verification_type' => VerificationType::DeliveryToRecipient,
            'code' => str_pad((string) random_int(100000, 999999), 6, '0', STR_PAD_LEFT),
            'recipient_phone' => $shipment->recipient_phone,
            'expires_at' => now()->addDays(7),
        ]);
    }
}
