<?php

namespace App\Features\Locations\Domain\Entities;

use DateTimeImmutable;

final readonly class ShippingPriceEntity
{
    public function __construct(
        public ?int $id,
        public int $sourceCityId,
        public int $destinationCityId,
        public float $price,
        public ?float $pricePerKg,
        public ?DateTimeImmutable $createdAt = null,
        public ?DateTimeImmutable $updatedAt = null,
    ) {}
}
