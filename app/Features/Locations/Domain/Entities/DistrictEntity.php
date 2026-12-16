<?php

namespace App\Features\Locations\Domain\Entities;

use DateTimeImmutable;

final readonly class DistrictEntity
{
    public function __construct(
        public ?int $id,
        public int $cityId,
        public string $nameAr,
        public ?string $nameEn,
        public ?string $code = null,
        public ?float $deliveryPrice = null,
        public ?DateTimeImmutable $createdAt = null,
        public ?DateTimeImmutable $updatedAt = null,
    ) {}
}
