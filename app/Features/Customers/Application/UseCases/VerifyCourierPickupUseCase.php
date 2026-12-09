<?php

namespace App\Features\Customers\Application\UseCases;

use App\Features\Customers\Domain\Enums\ShipmentStatus;
use App\Features\Customers\Domain\Enums\VerificationType;
use App\Features\Customers\Infrastructure\Persistence\Models\Shipment;
use App\Features\Customers\Infrastructure\Persistence\Models\ShipmentVerification;
use App\Features\Users\Infrastructure\Persistence\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * The assigned pickup courier collects the shipment from the sender and
 * confirms the hand-over with the sender's pickup_from_customer code (the
 * code the sender received when the shipment was created).
 *
 * Mirrors VerifyShipmentReceiptUseCase (the customer-owned variant): the
 * code is marked verified, the shipment moves to in_transit towards the
 * branch, and the branch_handover code the branch employee will check is
 * generated and returned.
 *
 * Shipments not assigned to the acting courier are invisible (404), the
 * same scoping the courier task endpoints use.
 *
 * @return array{shipment: Shipment, branch_confirmation_code: string}
 */
class VerifyCourierPickupUseCase
{
    public function execute(User $courier, Shipment $shipment, string $code): array
    {
        if ($shipment->pickup_courier_id !== $courier->id) {
            abort(404);
        }

        if ($shipment->status !== ShipmentStatus::Pending) {
            throw ValidationException::withMessages([
                'status' => ['This shipment is not awaiting pickup.'],
            ]);
        }

        /** @var ShipmentVerification|null $verification */
        $verification = $shipment->verifications()
            ->where('verification_type', VerificationType::PickupFromCustomer)
            ->where('code', $code)
            ->whereNull('verified_at')
            ->first();

        if ($verification === null || $verification->expires_at->isPast()) {
            throw ValidationException::withMessages([
                'code' => ['Verification code is invalid or expired.'],
            ]);
        }

        return DB::transaction(function () use ($shipment, $verification): array {
            $verification->update(['verified_at' => now()]);

            $shipment->update(['status' => ShipmentStatus::InTransit]);

            $shipment->trackingEvents()->create([
                'status' => ShipmentStatus::InTransit->value,
                'title' => 'تم استلام الشحنة من المرسل',
                'description' => 'استلم الموصّل الشحنة من المرسل بعد التحقق من الرمز، وهي في الطريق إلى الفرع.',
                'occurred_at' => now(),
            ]);

            $branchCode = 'BR-'.str_pad((string) random_int(100000, 999999), 6, '0', STR_PAD_LEFT);
            $shipment->verifications()->create([
                'verification_type' => VerificationType::BranchHandover,
                'code' => $branchCode,
                'recipient_phone' => $shipment->recipient_phone,
                'expires_at' => now()->addDays(7),
            ]);

            return [
                'shipment' => $shipment->fresh(['parcels', 'schedule', 'trackingEvents']),
                'branch_confirmation_code' => $branchCode,
            ];
        });
    }
}
