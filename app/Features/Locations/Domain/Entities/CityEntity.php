<?php

namespace App\Features\Locations\Domain\Entities;

use DateTimeImmutable;

final readonly class CityEntity
{
    public function __construct(
        public ?int $id,
        public string $nameAr,
        public string $nameEn,
        public ?string $code = null,
        public ?float $deliveryPrice = null,
        public ?DateTimeImmutable $createdAt = null,
        public ?DateTimeImmutable $updatedAt = null,
    ) {}
}
