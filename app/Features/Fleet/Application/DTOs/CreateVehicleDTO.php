<?php

namespace App\Features\Fleet\Application\DTOs;

use App\Features\Fleet\Domain\Enums\VehicleStatus;
use App\Features\Fleet\Domain\Enums\VehicleType;

final readonly class CreateVehicleDTO
{
    public function __construct(
        public int $userId,
        public VehicleType $type,
        public string $model,
        public string $plateNumber,
        public VehicleStatus $status,
        public float $maxLoadKg,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public static function toDto(array $data): self
    {
        return new self(
            userId: (int) $data['user_id'],
            type: VehicleType::from($data['type']),
            model: (string) $data['model'],
            plateNumber: (string) $data['plate_number'],
            status: isset($data['status']) ? VehicleStatus::from($data['status']) : VehicleStatus::Active,
            maxLoadKg: (float) $data['max_load_kg'],
        );
    }

    /**
     * @return array<string, mixed>
     */
    public function toPersistenceArray(): array
    {
        return [
            'user_id' => $this->userId,
            'type' => $this->type->value,
            'model' => $this->model,
            'plate_number' => $this->plateNumber,
            'status' => $this->status->value,
            'max_load_kg' => $this->maxLoadKg,
        ];
    }
}
