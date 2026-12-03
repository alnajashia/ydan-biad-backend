<?php

namespace App\Features\Fleet\Domain\Entities;

use App\Features\Users\Domain\Enums\UserStatus;

final readonly class DriverSummaryEntity
{
    /**
     * @param  list<VehicleEntity>  $vehicles
     */
    public function __construct(
        public int $userId,
        public string $fullName,
        public string $phone,
        public UserStatus $status,
        public array $vehicles = [],
    ) {}
}
