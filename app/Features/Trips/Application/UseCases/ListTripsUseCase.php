<?php

namespace App\Features\Trips\Application\UseCases;

use App\Features\Trips\Domain\Entities\TripEntity;
use App\Features\Trips\Domain\Enums\TripStatus;
use App\Features\Trips\Domain\Repositories\TripRepositoryInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class ListTripsUseCase
{
    public function __construct(
        private readonly TripRepositoryInterface $trips,
    ) {}

    /**
     * @param  array{status?: TripStatus|null, source_branch_id?: int|null, destination_branch_id?: int|null, driver_user_id?: int|null}  $filters
     * @return LengthAwarePaginator<int, TripEntity>
     */
    public function execute(int $perPage = 15, array $filters = []): LengthAwarePaginator
    {
        return $this->trips->paginate($perPage, $filters);
    }

    /**
     * @return LengthAwarePaginator<int, TripEntity>
     */
    public function forDriver(int $driverUserId, int $perPage = 15, ?TripStatus $status = null): LengthAwarePaginator
    {
        return $this->trips->paginateForDriver($driverUserId, $perPage, $status);
    }

    /**
     * Trips touching a branch (as source or destination) — what branch
     * managers, branch employees and warehouse keepers are allowed to see.
     *
     * @return LengthAwarePaginator<int, TripEntity>
     */
    public function forBranch(int $branchId, int $perPage = 15, ?TripStatus $status = null): LengthAwarePaginator
    {
        return $this->trips->paginateForBranch($branchId, $perPage, $status);
    }
}
