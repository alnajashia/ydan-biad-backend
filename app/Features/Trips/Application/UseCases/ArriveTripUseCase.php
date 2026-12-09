<?php

namespace App\Features\Trips\Application\UseCases;

use App\Features\Audit\Application\Services\ActivityLogger;
use App\Features\Customers\Domain\Enums\ShipmentStatus;
use App\Features\Customers\Domain\Enums\VerificationType;
use App\Features\Customers\Infrastructure\Persistence\Models\CustomerNotification;
use App\Features\Customers\Infrastructure\Persistence\Models\Shipment;
use App\Features\Customers\Infrastructure\Persistence\Models\SmsMessage;
use App\Features\Trips\Application\Support\TripAuthorizer;
use App\Features\Trips\Domain\Entities\TripEntity;
use App\Features\Trips\Domain\Enums\TripStatus;
use App\Features\Trips\Domain\Repositories\TripRepositoryInterface;
use App\Features\Trips\Infrastructure\Persistence\Models\Trip;
use App\Features\Users\Infrastructure\Persistence\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Arrival: the assigned driver, an employee / branch manager of the
 * destination branch, or the warehouse keeper of the destination branch
 * completes the trip. Every assigned shipment moves
 * to arrived_at_destination_branch, and is guaranteed to hold an active
 * delivery_to_recipient code so the final courier delivery can always be
 * confirmed (shipments that reached the branch through a courier handover
 * already carry one; trip arrivals may not).
 *
 * DESTINATION RECEIPT: arrival IS the destination-branch receipt — the
 * caller must present the trip OTP (the same code the driver showed at
 * the source handover). No separate receipt endpoint exists.
 *
 * On arrival every shipment's customer is notified (notification + an
 * sms_messages row — stored only, never sent) that the shipment reached
 * the destination branch, with the delivery OTP the recipient uses.
 */
class ArriveTripUseCase
{
    public function __construct(
        private readonly TripRepositoryInterface $trips,
        private readonly TripAuthorizer $authorizer,
        private readonly ActivityLogger $activity,
    ) {}

    public function execute(User $actor, int $tripId, string $code): TripEntity
    {
        $trip = Trip::query()->find($tripId);

        if ($trip === null) {
            abort(404);
        }

        $this->authorizer->authorizeArrive($actor, $trip, $trip->destination_branch_id);

        if ($trip->status !== TripStatus::InProgress) {
            throw ValidationException::withMessages([
                'status' => ['Only an in-progress trip can arrive.'],
            ]);
        }

        if ($trip->otp_code === null || ! hash_equals($trip->otp_code, $code)) {
            throw ValidationException::withMessages([
                'code' => ['Verification code is invalid or expired.'],
            ]);
        }

        DB::transaction(function () use ($trip, $actor): void {
            $trip->update([
                'status' => TripStatus::Completed,
                'otp_received_at' => now(),
                'arrived_at' => now(),
            ]);

            $this->activity->log($actor, 'trip.arrived', $trip, [
                'status' => TripStatus::InProgress->value,
            ], [
                'status' => TripStatus::Completed->value,
            ]);

            $destinationName = $trip->destinationBranch?->name ?? '';

            foreach ($trip->shipments()->with('customer.user')->get() as $shipment) {
                $oldStatus = $shipment->status;

                $shipment->update(['status' => ShipmentStatus::ArrivedAtDestinationBranch]);

                $shipment->trackingEvents()->create([
                    'status' => ShipmentStatus::ArrivedAtDestinationBranch->value,
                    'title' => 'وصلت الشحنة إلى فرع الوجهة',
                    'description' => 'وصلت الشحنة إلى فرع الوجهة وبانتظار التسليم للمستلم.',
                    'occurred_at' => now(),
                ]);

                $this->activity->log($actor, 'shipment.status_changed', $shipment, [
                    'status' => $oldStatus->value,
                ], [
                    'status' => ShipmentStatus::ArrivedAtDestinationBranch->value,
                ]);

                $deliveryCode = $this->ensureDeliveryCodeExists($shipment);
                $this->notifyCustomerOfArrival($shipment, $destinationName, $deliveryCode);
            }
        });

        return $this->trips->findById($trip->id) ?? abort(404);
    }

    /**
     * Returns the shipment's active delivery code, creating one when the
     * shipment has none (e.g. it arrived at the source branch by trip
     * rather than by courier handover).
     */
    private function ensureDeliveryCodeExists(Shipment $shipment): string
    {
        $existing = $shipment->verifications()
            ->where('verification_type', VerificationType::DeliveryToRecipient)
            ->whereNull('verified_at')
            ->where('expires_at', '>', now())
            ->first();

        if ($existing !== null) {
            return $existing->code;
        }

        $code = str_pad((string) random_int(100000, 999999), 6, '0', STR_PAD_LEFT);

        $shipment->verifications()->create([
            'verification_type' => VerificationType::DeliveryToRecipient,
            'code' => $code,
            'recipient_phone' => $shipment->recipient_phone,
            'expires_at' => now()->addDays(7),
        ]);

        return $code;
    }

    private function notifyCustomerOfArrival(Shipment $shipment, string $destinationName, string $deliveryCode): void
    {
        $customerUser = $shipment->customer?->user;

        if ($customerUser === null) {
            return;
        }

        $body = "وصلت الشحنة #{$shipment->tracking_number} إلى {$destinationName}. رمز التسليم للمستلم: {$deliveryCode}";

        CustomerNotification::create([
            'user_id' => $customerUser->id,
            'shipment_id' => $shipment->id,
            'title' => "وصلت الشحنة #{$shipment->tracking_number}",
            'body' => $body,
            'recipient_phone' => $customerUser->phone,
        ]);

        SmsMessage::create([
            'recipient_phone' => $customerUser->phone,
            'body' => $body,
            'purpose' => 'arrival',
            'shipment_id' => $shipment->id,
            'user_id' => $customerUser->id,
            'status' => 'queued',
        ]);
    }
}
