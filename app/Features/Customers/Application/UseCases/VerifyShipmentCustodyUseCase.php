<?php

namespace App\Features\Customers\Application\UseCases;

use App\Features\Customers\Domain\Enums\ShipmentStatus;
use App\Features\Customers\Domain\Enums\VerificationType;
use App\Features\Customers\Infrastructure\Persistence\Models\Shipment;
use App\Features\Customers\Infrastructure\Persistence\Models\ShipmentVerification;
use App\Features\Employees\Domain\Repositories\EmployeeRepositoryInterface;
use App\Features\Users\Domain\Enums\UserRole;
use App\Features\Users\Infrastructure\Persistence\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Generic custody-code verification for the handovers the customer-facing
 * VerifyShipmentReceiptUseCase does not cover:
 *
 *  - branch_handover: a branch employee of the receiving branch confirms the
 *    courier handed the shipment over; generates the delivery_to_recipient code.
 *  - delivery_to_recipient: the assigned courier, or an employee of the
 *    destination branch, confirms final delivery to the recipient.
 *
 * Authorization is role + assignment based (never customer ownership).
 */
class VerifyShipmentCustodyUseCase
{
    public function __construct(
        private readonly EmployeeRepositoryInterface $employees,
    ) {}

    /**
     * @return array{shipment: Shipment, delivery_confirmation_code: string|null}
     */
    public function execute(User $actor, Shipment $shipment, VerificationType $type, string $code): array
    {
        $this->authorize($actor, $shipment, $type);

        /** @var ShipmentVerification|null $verification */
        $verification = $shipment->verifications()
            ->where('verification_type', $type)
            ->where('code', $code)
            ->whereNull('verified_at')
            ->first();

        if ($verification === null || $verification->expires_at->isPast()) {
            throw ValidationException::withMessages([
                'code' => ['Verification code is invalid or expired.'],
            ]);
        }

        return DB::transaction(function () use ($shipment, $verification, $type): array {
            $verification->update(['verified_at' => now()]);

            $deliveryCode = null;

            if ($type === VerificationType::BranchHandover) {
                $shipment->update(['status' => ShipmentStatus::AtBranch]);

                $shipment->trackingEvents()->create([
                    'status' => ShipmentStatus::AtBranch->value,
                    'title' => 'تم استلام الشحنة في الفرع',
                    'description' => 'تم التحقق من رمز التسليم واستلام الشحنة من المندوب في الفرع.',
                    'occurred_at' => now(),
                ]);

                $deliveryCode = str_pad((string) random_int(100000, 999999), 6, '0', STR_PAD_LEFT);
                $shipment->verifications()->create([
                    'verification_type' => VerificationType::DeliveryToRecipient,
                    'code' => $deliveryCode,
                    'recipient_phone' => $shipment->recipient_phone,
                    'expires_at' => now()->addDays(7),
                ]);
            }

            if ($type === VerificationType::DeliveryToRecipient) {
                $shipment->update(['status' => ShipmentStatus::Delivered]);

                $shipment->trackingEvents()->create([
                    'status' => ShipmentStatus::Delivered->value,
                    'title' => 'تم تسليم الشحنة للمستلم',
                    'description' => 'تم التحقق من رمز التسليم وتسليم الشحنة للمستلم بنجاح.',
                    'occurred_at' => now(),
                ]);
            }

            return [
                'shipment' => $shipment->fresh(['parcels', 'schedule', 'trackingEvents']),
                'delivery_confirmation_code' => $deliveryCode,
            ];
        });
    }

    private function authorize(User $actor, Shipment $shipment, VerificationType $type): void
    {
        $authorized = match ($type) {
            VerificationType::BranchHandover => $this->isEmployeeOfBranch(
                $actor,
                $shipment->sender_branch_id ?? $shipment->receiver_branch_id,
            ),
            VerificationType::DeliveryToRecipient => $this->isAssignedDeliveryCourier($actor, $shipment)
                || $this->isEmployeeOfBranch(
                    $actor,
                    $shipment->receiver_branch_id ?? $shipment->sender_branch_id,
                ),
            default => false,
        };

        if (! $authorized) {
            abort(403, 'This action is unauthorized.');
        }
    }

    /**
     * Courier authorization for final delivery. While a shipment has no
     * assigned delivery courier (the pre-Phase-5 flow) any courier may
     * confirm the delivery; once a delivery courier is assigned, only
     * that courier can.
     */
    private function isAssignedDeliveryCourier(User $actor, Shipment $shipment): bool
    {
        if ($actor->role !== UserRole::Courier) {
            return false;
        }

        return $shipment->delivery_courier_id === null
            || $shipment->delivery_courier_id === $actor->id;
    }

    private function isEmployeeOfBranch(User $actor, ?int $branchId): bool
    {
        if ($actor->role !== UserRole::Employee) {
            return false;
        }

        $employee = $this->employees->findByUserId($actor->id);

        if ($employee === null) {
            return false;
        }

        return $branchId === null || $employee->branchId === $branchId;
    }
}
