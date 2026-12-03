<?php

namespace App\Features\Employees\Application\UseCases;

use App\Features\Employees\Domain\Entities\EmployeeEntity;
use App\Features\Employees\Domain\Repositories\EmployeeRepositoryInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class ListEmployeesUseCase
{
    public function __construct(
        private readonly EmployeeRepositoryInterface $employees,
    ) {}

    /**
     * @return LengthAwarePaginator<int, EmployeeEntity>
     */
    public function execute(int $perPage = 15, ?int $branchId = null): LengthAwarePaginator
    {
        return $this->employees->paginate($perPage, $branchId);
    }

    /**
     * @return list<EmployeeEntity>
     */
    public function byBranch(int $branchId): array
    {
        return $this->employees->listByBranch($branchId);
    }
}
