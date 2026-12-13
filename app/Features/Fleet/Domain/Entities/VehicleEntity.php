<?php

namespace App\Features\Fleet\Domain\Entities;

use App\Features\Fleet\Domain\Enums\VehicleStatus;
use DateTimeImmutable;

final readonly class VehicleEntity
{
    public function __construct(
        public ?int $id,
        public int $userId,
        public string $type,
        public string $model,
        public string $plateNumber,
        public VehicleStatus $status,
        public float $maxLoadKg,
        public ?string $typeLabel = null,
        public ?DateTimeImmutable $createdAt = null,
        public ?DateTimeImmutable $updatedAt = null,
    ) {}
}
