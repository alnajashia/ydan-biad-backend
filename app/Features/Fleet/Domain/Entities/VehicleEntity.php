<?php

namespace App\Features\Fleet\Domain\Entities;

use App\Features\Fleet\Domain\Enums\VehicleStatus;
use App\Features\Fleet\Domain\Enums\VehicleType;
use DateTimeImmutable;

final readonly class VehicleEntity
{
    public function __construct(
        public ?int $id,
        public int $userId,
        public VehicleType $type,
        public string $model,
        public string $plateNumber,
        public VehicleStatus $status,
        public float $maxLoadKg,
        public ?DateTimeImmutable $createdAt = null,
        public ?DateTimeImmutable $updatedAt = null,
    ) {}
}
