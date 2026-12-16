<?php

namespace App\Features\Customers\Domain\Entities;

use DateTimeImmutable;

final readonly class CustomerEntity
{
    public function __construct(
        public ?int $id,
        public int $userId,
        public ?DateTimeImmutable $phoneVerifiedAt = null,
        public ?int $cityId = null,
        public ?int $districtId = null,
        public ?string $cityCode = null,
        public ?string $districtCode = null,
        public ?string $currentAddress = null,
        public ?float $latitude = null,
        public ?float $longitude = null,
        public ?DateTimeImmutable $createdAt = null,
        public ?DateTimeImmutable $updatedAt = null,
        // Human-readable identity from the linked user, so staff UIs
        // never have to show a raw user_id. Null when not loaded.
        public ?string $fullName = null,
        public ?string $phone = null,
    ) {}

    public function isPhoneVerified(): bool
    {
        return $this->phoneVerifiedAt !== null;
    }
}
