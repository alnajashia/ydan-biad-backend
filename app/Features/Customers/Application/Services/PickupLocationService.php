<?php

namespace App\Features\Customers\Application\Services;

use App\Features\Customers\Application\DTOs\CreateShipmentDTO;
use App\Features\Customers\Domain\Enums\PickupMethod;
use App\Features\Customers\Infrastructure\Persistence\Models\City;
use App\Features\Customers\Infrastructure\Persistence\Models\Customer;
use App\Features\Customers\Infrastructure\Persistence\Models\District;

/**
 * Resolves where a shipment is picked up from (pickup-assignment
 * redesign 2026-12-16). The sender branch is unknown at creation, so
 * pricing and queue visibility key off the pickup city/district:
 *
 *  - another_address: the city/district the sender picked;
 *  - current_address: the sender's registered city/district (profile,
 *    else the default saved address), unless explicitly sent;
 *  - branch_dropoff: no pickup location — the transport source city
 *    is the sender's registered city, and no pickup fee applies.
 *
 * The intra-city pickup fee is the district's delivery_price, falling
 * back to the city's, then zero.
 */
class PickupLocationService
{
    /**
     * @return array{pickup_city_id: ?int, pickup_district_id: ?int, source_city_id: ?int, pickup_fee: float}
     */
    public function resolve(CreateShipmentDTO $dto, ?Customer $customer): array
    {
        $registeredCityId = $customer?->city_id !== null ? (int) $customer->city_id : null;
        $registeredDistrictId = $customer?->district_id !== null ? (int) $customer->district_id : null;

        if ($customer !== null && ($registeredCityId === null || $registeredDistrictId === null)) {
            $defaultAddress = $customer->addresses()
                ->orderByDesc('is_default')
                ->orderBy('id')
                ->first();
            $registeredCityId ??= $defaultAddress?->city_id !== null ? (int) $defaultAddress->city_id : null;
            $registeredDistrictId ??= $defaultAddress?->district_id !== null ? (int) $defaultAddress->district_id : null;
        }

        if ($dto->pickupMethod === PickupMethod::BranchDropoff) {
            return [
                'pickup_city_id' => null,
                'pickup_district_id' => null,
                'source_city_id' => $registeredCityId ?? $dto->pickupCityId,
                'pickup_fee' => 0.0,
            ];
        }

        $pickupCityId = $dto->pickupCityId ?? $registeredCityId;
        $pickupDistrictId = $dto->pickupDistrictId ?? $registeredDistrictId;

        // A district from a different city than the pickup city would
        // misroute the queue; drop it rather than guess.
        if ($pickupDistrictId !== null && $pickupCityId !== null) {
            $districtCityId = District::query()->whereKey($pickupDistrictId)->value('city_id');
            if ($districtCityId !== null && (int) $districtCityId !== $pickupCityId) {
                $pickupDistrictId = null;
            }
        }

        return [
            'pickup_city_id' => $pickupCityId,
            'pickup_district_id' => $pickupDistrictId,
            'source_city_id' => $pickupCityId,
            'pickup_fee' => $this->feeFor($pickupCityId, $pickupDistrictId),
        ];
    }

    /**
     * Intra-city fee for a city/district: district price, else city
     * price, else zero. Also used for recipient home delivery.
     */
    public function feeFor(?int $cityId, ?int $districtId): float
    {
        if ($districtId !== null) {
            $districtPrice = District::query()->whereKey($districtId)->value('delivery_price');
            if ($districtPrice !== null) {
                return (float) $districtPrice;
            }
        }

        if ($cityId !== null) {
            $cityPrice = City::query()->whereKey($cityId)->value('delivery_price');
            if ($cityPrice !== null) {
                return (float) $cityPrice;
            }
        }

        return 0.0;
    }
}
