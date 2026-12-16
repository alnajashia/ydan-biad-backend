<?php

namespace App\Features\Customers\Application\UseCases;

use App\Features\Customers\Application\DTOs\CreateShipmentDTO;
use App\Features\Customers\Application\Services\PickupLocationService;
use App\Features\Customers\Application\Services\ShipmentPricingService;
use App\Features\Customers\Domain\Enums\PickupMethod;
use App\Features\Customers\Domain\Enums\ShipmentStatus;
use App\Features\Customers\Domain\Enums\VerificationType;
use App\Features\Customers\Domain\Repositories\CustomerRepositoryInterface;
use App\Features\Customers\Infrastructure\Persistence\Models\Branch;
use App\Features\Customers\Infrastructure\Persistence\Models\Customer;
use App\Features\Customers\Infrastructure\Persistence\Models\CustomerNotification;
use App\Features\Customers\Infrastructure\Persistence\Models\ParcelTypeModel;
use App\Features\Customers\Infrastructure\Persistence\Models\Shipment;
use App\Features\Customers\Infrastructure\Persistence\Models\ShippingPrice;
use App\Features\Customers\Infrastructure\Persistence\Models\SmsMessage;
use App\Features\Users\Infrastructure\Persistence\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class CreateCustomerShipmentUseCase
{
    public function __construct(
        private readonly CustomerRepositoryInterface $customers,
        private readonly ShipmentPricingService $pricing,
        private readonly PickupLocationService $pickupLocation,
    ) {}

    public function execute(User $user, CreateShipmentDTO $dto): Shipment
    {
        $customer = $this->customers->findOrCreateForUser($user->id);

        return $this->executeForCustomer($user, $customer->id, $dto, null);
    }

    /**
     * Create a shipment for an explicit customer record. This is the single
     * creation path for the whole system: the customer app flow above and
     * the branch-employee flow (a walk-in customer served at the counter)
     * both end up here, so pricing, the pickup verification code and the
     * customer notification can never drift apart. The sender user is the
     * customer's own account — its phone receives the pickup code and its
     * id receives the notification — while $createdByEmployeeId records
     * the employee who served the customer, when any.
     */
    public function executeForCustomer(User $senderUser, int $customerId, CreateShipmentDTO $dto, ?int $createdByEmployeeId): Shipment
    {
        $user = $senderUser;

        return DB::transaction(function () use ($user, $customerId, $dto, $createdByEmployeeId): Shipment {
            // The sender branch is NOT assigned at creation: any branch
            // in the pickup district may serve the pickup, and
            // sender_branch_id is set only when a branch employee
            // confirms physical receipt (2026-12-16 redesign). A
            // sender_branch_id sent by older clients is ignored.
            $receiverBranch = $dto->receiverBranchId !== null
                ? Branch::query()->find($dto->receiverBranchId)
                : ($dto->pickupBranchName !== null
                    ? Branch::query()->where('name', $dto->pickupBranchName)->first()
                    : null);

            $customer = Customer::query()->find($customerId);
            $pickup = $this->pickupLocation->resolve($dto, $customer);

            $shippingPrice = ($pickup['source_city_id'] !== null && $receiverBranch)
                ? ShippingPrice::query()
                    ->where('source_city_id', $pickup['source_city_id'])
                    ->where('destination_city_id', $receiverBranch->city_id)
                    ->first()
                : null;

            $totalWeight = 0.0;
            foreach ($dto->parcels as $parcelDto) {
                $totalWeight += $parcelDto->weight * $parcelDto->itemCount;
            }

            // Home pickup (registered or another address) adds the
            // intra-city pickup fee from the pickup district/city;
            // branch dropoff charges transport only.
            $homePickup = $dto->pickupMethod !== PickupMethod::BranchDropoff;

            $totalPrice = $this->pricing->calculate($shippingPrice, $pickup['pickup_fee'], $totalWeight, $homePickup)->total;

            $shipment = Shipment::create([
                'tracking_number' => $this->generateTrackingNumber(),
                'customer_id' => $customerId,
                'created_by_employee_id' => $createdByEmployeeId,
                'status' => ShipmentStatus::AwaitingPickup,
                'recipient_name' => $dto->recipientName,
                'recipient_phone' => $dto->recipientPhone,
                'recipient_alt_phone' => $dto->recipientAltPhone,
                'sender_branch_id' => null,
                'pickup_city_id' => $pickup['pickup_city_id'],
                'pickup_district_id' => $pickup['pickup_district_id'],
                'receiver_branch_id' => $receiverBranch?->id,
                'pickup_branch_name' => $dto->pickupBranchName ?? $receiverBranch?->name,
                'pickup_method' => $dto->pickupMethod,
                'pickup_person' => $dto->pickupPerson,
                'pickup_address' => $dto->pickupAddress,
                'pickup_area_name' => $dto->pickupAreaName,
                'pickup_latitude' => $dto->pickupLatitude,
                'pickup_longitude' => $dto->pickupLongitude,
                'notes' => $dto->notes,
                'price_id' => $shippingPrice?->id,
                'total_weight' => round($totalWeight, 2),
                'total_price' => round($totalPrice, 2),
                'expected_delivery_at' => now()->addDays(2),
            ]);

            $typeMap = ParcelTypeModel::query()->pluck('id', 'code');

            foreach ($dto->parcels as $parcelDto) {
                $sensitivity = ($parcelDto->isFragile ? 1 : 0) + ($parcelDto->hasChemicals ? 2 : 0);
                $shipment->parcels()->create([
                    'parcel_type_id' => $typeMap[$parcelDto->typeCode] ?? null,
                    'type_code' => $parcelDto->typeCode,
                    'description' => $parcelDto->description,
                    'item_count' => $parcelDto->itemCount,
                    'weight' => $parcelDto->weight,
                    'is_fragile' => $parcelDto->isFragile,
                    'has_chemicals' => $parcelDto->hasChemicals,
                    'sensitivity_level' => $sensitivity,
                ]);
            }

            if ($dto->pickupDate !== null) {
                $shipment->schedule()->create([
                    'schedule_type' => 'pickup',
                    'scheduled_date' => $dto->pickupDate,
                    'time_slot' => $dto->pickupSlot?->value ?? 'afternoon',
                    'notes' => $dto->notes,
                ]);
            }

            $shipment->trackingEvents()->create([
                'status' => ShipmentStatus::AwaitingPickup->value,
                'title' => 'تم إنشاء الطلب',
                'description' => 'تم تسجيل طلب الشحنة بنجاح وبانتظار استلام المندوب.',
                'occurred_at' => now(),
            ]);

            $pickupCode = str_pad((string) random_int(100000, 999999), 6, '0', STR_PAD_LEFT);
            $shipment->verifications()->create([
                'verification_type' => VerificationType::PickupFromCustomer,
                'code' => $pickupCode,
                'recipient_phone' => $user->phone,
                'expires_at' => now()->addDays(3),
            ]);

            $body = "تم استلام طلب الشحنة للمستلم {$shipment->recipient_name}. رمز التحقق عند الاستلام: {$pickupCode}";

            CustomerNotification::create([
                'user_id' => $user->id,
                'shipment_id' => $shipment->id,
                'title' => "تم إنشاء الشحنة #{$shipment->tracking_number}",
                'body' => $body,
                'recipient_phone' => $user->phone,
            ]);

            if ($user->phone !== null && $user->phone !== '') {
                SmsMessage::create([
                    'recipient_phone' => $user->phone,
                    'body' => $body,
                    'purpose' => 'shipment_pickup_otp',
                    'shipment_id' => $shipment->id,
                    'user_id' => $user->id,
                    'status' => 'queued',
                ]);
            }

            return $shipment->load(['parcels', 'schedule', 'trackingEvents', 'senderBranch', 'receiverBranch', 'pickupCity', 'pickupDistrict']);
        });
    }

    private function generateTrackingNumber(): string
    {
        do {
            $number = 'YB-'.strtoupper(Str::random(6));
        } while (Shipment::query()->where('tracking_number', $number)->exists());

        return $number;
    }
}
