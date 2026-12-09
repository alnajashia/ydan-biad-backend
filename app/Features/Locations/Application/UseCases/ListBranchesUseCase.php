<?php

namespace App\Features\Locations\Application\UseCases;

use App\Features\Customers\Domain\Enums\BranchStatus;
use App\Features\Locations\Domain\Entities\BranchEntity;
use App\Features\Locations\Domain\Repositories\BranchRepositoryInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class ListBranchesUseCase
{
    public function __construct(
        private readonly BranchRepositoryInterface $branches,
    ) {}

    /**
     * @return LengthAwarePaginator<int, BranchEntity>
     */
    public function execute(int $perPage = 15, ?int $cityId = null, ?BranchStatus $status = null): LengthAwarePaginator
    {
        return $this->branches->paginate($perPage, $cityId, $status);
    }
}
