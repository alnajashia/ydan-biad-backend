<?php

namespace App\Features\Customers\Domain\Entities;

use DateTimeImmutable;

final readonly class CustomerAddressEntity
{
    public function __construct(
        public ?int $id,
        public int $customerId,
        public string $label,
        public ?int $cityId,
        public ?int $districtId,
        public ?string $cityCode,
        public ?string $districtCode,
        public string $addressLine,
        public ?float $latitude = null,
        public ?float $longitude = null,
        public bool $isDefault = false,
        public ?DateTimeImmutable $createdAt = null,
        public ?DateTimeImmutable $updatedAt = null,
    ) {}
}
