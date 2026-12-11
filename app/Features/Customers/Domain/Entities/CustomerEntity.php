<?php

namespace App\Features\Customers\Domain\Entities;

use DateTimeImmutable;

final readonly class CustomerEntity
{
    public function __construct(
        public ?int $id,
        public int $userId,
        public ?string $phoneVerificationCode = null,
        public ?DateTimeImmutable $phoneVerifiedAt = null,
        public ?DateTimeImmutable $verificationCodeSentAt = null,
        public ?DateTimeImmutable $verificationCodeExpiresAt = null,
        public ?string $city = null,
        public ?string $district = null,
        public ?int $cityId = null,
        public ?int $districtId = null,
        public ?string $cityCode = null,
        public ?string $districtCode = null,
        public ?string $currentAddress = null,
        public ?float $latitude = null,
        public ?float $longitude = null,
        public ?DateTimeImmutable $createdAt = null,
        public ?DateTimeImmutable $updatedAt = null,
    ) {}

    public function isPhoneVerified(): bool
    {
        return $this->phoneVerifiedAt !== null;
    }

    public function hasActiveOtp(): bool
    {
        return $this->phoneVerificationCode !== null
            && $this->verificationCodeExpiresAt !== null
            && $this->verificationCodeExpiresAt > new DateTimeImmutable;
    }
}
