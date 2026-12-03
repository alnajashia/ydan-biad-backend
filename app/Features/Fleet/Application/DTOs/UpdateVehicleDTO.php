<?php

namespace App\Features\Fleet\Application\DTOs;

use App\Features\Fleet\Domain\Enums\VehicleStatus;
use App\Features\Fleet\Domain\Enums\VehicleType;

final readonly class UpdateVehicleDTO
{
    public function __construct(
        public ?int $userId = null,
        public ?VehicleType $type = null,
        public ?string $model = null,
        public ?string $plateNumber = null,
        public ?VehicleStatus $status = null,
        public ?float $maxLoadKg = null,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public static function toDto(array $data): self
    {
        return new self(
            userId: isset($data['user_id']) ? (int) $data['user_id'] : null,
            type: isset($data['type']) ? VehicleType::from($data['type']) : null,
            model: isset($data['model']) ? (string) $data['model'] : null,
            plateNumber: isset($data['plate_number']) ? (string) $data['plate_number'] : null,
            status: isset($data['status']) ? VehicleStatus::from($data['status']) : null,
            maxLoadKg: isset($data['max_load_kg']) ? (float) $data['max_load_kg'] : null,
        );
    }

    /**
     * @return array<string, mixed>
     */
    public function toPersistenceArray(): array
    {
        return array_filter([
            'user_id' => $this->userId,
            'type' => $this->type?->value,
            'model' => $this->model,
            'plate_number' => $this->plateNumber,
            'status' => $this->status?->value,
            'max_load_kg' => $this->maxLoadKg,
        ], static fn (mixed $v): bool => $v !== null);
    }
}
