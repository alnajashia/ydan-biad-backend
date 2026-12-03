<?php

namespace App\Features\Customers\Application\UseCases;

use App\Features\Customers\Domain\Enums\ShipmentStatus;
use App\Features\Customers\Domain\Enums\VerificationType;
use App\Features\Customers\Infrastructure\Persistence\Models\Shipment;
use App\Features\Customers\Infrastructure\Persistence\Models\ShipmentVerification;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class VerifyShipmentReceiptUseCase
{
    /**
     * Verify a customer's receipt code and generate the branch handover code
     * (matching the VerifyReceiptScreen -> ShipmentReceivedScreen flow).
     *
     * @return array{shipment: Shipment, branch_confirmation_code: string}
     */
    public function execute(Shipment $shipment, string $code): array
    {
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
                'description' => 'تم التحقق من الرمز واستلام الطرود بنجاح.',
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
