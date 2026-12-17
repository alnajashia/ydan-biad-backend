<?php

namespace App\Features\Locations\Domain\Entities;

use App\Features\Customers\Domain\Enums\BranchStatus;
use App\Features\Customers\Domain\Enums\ShipmentVisibility;
use DateTimeImmutable;

final readonly class BranchEntity
{
    public function __construct(
        public ?int $id,
        public string $name,
        public BranchStatus $status,
        public ?string $addressDetails,
        public ?float $latitude,
        public ?float $longitude,
        public int $cityId,
        public ?int $districtId,
        public ?int $managerEmployeeId,
        public ShipmentVisibility $shipmentVisibility = ShipmentVisibility::Own,
        public ?DateTimeImmutable $createdAt = null,
        public ?DateTimeImmutable $updatedAt = null,
    ) {}
}
