<?php

namespace App\Features\Trips\Application\DTOs;

final readonly class UpdateTripDTO
{
    public function __construct(
        public ?int $sourceBranchId = null,
        public ?int $destinationBranchId = null,
        public ?int $driverUserId = null,
        public ?int $vehicleId = null,
        public ?string $notes = null,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public static function toDto(array $data): self
    {
        return new self(
            sourceBranchId: isset($data['source_branch_id']) ? (int) $data['source_branch_id'] : null,
            destinationBranchId: isset($data['destination_branch_id']) ? (int) $data['destination_branch_id'] : null,
            driverUserId: isset($data['driver_user_id']) ? (int) $data['driver_user_id'] : null,
            vehicleId: isset($data['vehicle_id']) ? (int) $data['vehicle_id'] : null,
            notes: $data['notes'] ?? null,
        );
    }

    /**
     * @return array<string, mixed>
     */
    public function toPersistenceArray(): array
    {
        return array_filter([
            'source_branch_id' => $this->sourceBranchId,
            'destination_branch_id' => $this->destinationBranchId,
            'driver_user_id' => $this->driverUserId,
            'vehicle_id' => $this->vehicleId,
            'notes' => $this->notes,
        ], static fn (mixed $v): bool => $v !== null);
    }
}
