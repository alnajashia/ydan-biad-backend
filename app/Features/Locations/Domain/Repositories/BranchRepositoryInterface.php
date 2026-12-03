<?php

namespace App\Features\Locations\Domain\Repositories;

use App\Features\Customers\Domain\Enums\BranchStatus;
use App\Features\Locations\Domain\Entities\BranchEntity;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

interface BranchRepositoryInterface
{
    /**
     * @param  array<string, mixed>  $data
     */
    public function create(array $data): BranchEntity;

    /**
     * @param  array<string, mixed>  $data
     */
    public function update(int $branchId, array $data): BranchEntity;

    public function delete(int $branchId): bool;

    public function findById(int $id): ?BranchEntity;

    /**
     * @return LengthAwarePaginator<int, BranchEntity>
     */
    public function paginate(int $perPage = 15, ?int $cityId = null, ?BranchStatus $status = null): LengthAwarePaginator;

    public function countEmployees(int $branchId): int;

    public function countShipments(int $branchId): int;
}
