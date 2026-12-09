<?php

namespace App\Features\Trips\Application\UseCases;

use App\Features\Trips\Domain\Entities\TripEntity;
use App\Features\Trips\Domain\Repositories\TripRepositoryInterface;

class GetTripUseCase
{
    public function __construct(
        private readonly TripRepositoryInterface $trips,
    ) {}

    public function execute(int $id): ?TripEntity
    {
        return $this->trips->findById($id);
    }

    public function forDriver(int $id, int $driverUserId): ?TripEntity
    {
        return $this->trips->findByIdForDriver($id, $driverUserId);
    }

    public function forBranch(int $id, int $branchId): ?TripEntity
    {
        return $this->trips->findByIdForBranch($id, $branchId);
    }
}
