<?php

namespace App\Features\Customers\Infrastructure\Persistence\Mappers;

use App\Features\Customers\Domain\Entities\CustomerEntity;
use App\Features\Customers\Infrastructure\Persistence\Models\Customer;

final class CustomerMapper
{
    public static function toEntity(Customer $customer): CustomerEntity
    {
        return new CustomerEntity(
            id: $customer->id,
            userId: $customer->user_id,
            phoneVerificationCode: $customer->phone_verification_code,
            phoneVerifiedAt: $customer->phone_verified_at?->toDateTimeImmutable(),
            verificationCodeSentAt: $customer->verification_code_sent_at?->toDateTimeImmutable(),
            verificationCodeExpiresAt: $customer->verification_code_expires_at?->toDateTimeImmutable(),
            city: $customer->city,
            district: $customer->district,
            cityId: $customer->city_id,
            districtId: $customer->district_id,
            cityCode: $customer->cityRef?->code,
            districtCode: $customer->districtRef?->code,
            currentAddress: $customer->current_address,
            latitude: $customer->latitude !== null ? (float) $customer->latitude : null,
            longitude: $customer->longitude !== null ? (float) $customer->longitude : null,
            createdAt: $customer->created_at?->toDateTimeImmutable(),
            updatedAt: $customer->updated_at?->toDateTimeImmutable(),
        );
    }
}
