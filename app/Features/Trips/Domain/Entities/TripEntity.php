<?php

namespace App\Features\Trips\Domain\Entities;

use App\Features\Trips\Domain\Enums\TripStatus;
use DateTimeImmutable;

final readonly class TripEntity
{
    /**
     * @param  list<array{id: int, tracking_number: string, status: string, total_weight: float}>|null  $shipments
     *                                                                                                              Assigned-shipment summaries when the detail relation was loaded; null when not loaded.
     */
    public function __construct(
        public ?int $id,
        public string $tripNumber,
        public int $sourceBranchId,
        public int $destinationBranchId,
        public int $driverUserId,
        public TripStatus $status,
        public ?int $createdByEmployeeId = null,
        public ?int $vehicleId = null,
        public ?DateTimeImmutable $departedAt = null,
        public ?DateTimeImmutable $arrivedAt = null,
        public ?DateTimeImmutable $otpHandedOverAt = null,
        public ?DateTimeImmutable $otpReceivedAt = null,
        public ?string $notes = null,
        public int $shipmentsCount = 0,
        public float $totalWeight = 0.0,
        public ?array $shipments = null,
        public ?DateTimeImmutable $createdAt = null,
        public ?DateTimeImmutable $updatedAt = null,
        // Human-readable driver identity from the linked user, so
        // staff UIs never have to show a raw driver_user_id.
        public ?string $driverName = null,
        public ?string $driverPhone = null,
        // Human-readable route/vehicle display fields (null when the
        // relation was not loaded), same no-raw-ids purpose as above.
        public ?string $sourceBranchName = null,
        public ?string $destinationBranchName = null,
        public ?string $vehiclePlate = null,
        public ?string $vehicleModel = null,
        public ?string $vehicleType = null,
        public ?string $vehicleTypeName = null,
    ) {}
}
