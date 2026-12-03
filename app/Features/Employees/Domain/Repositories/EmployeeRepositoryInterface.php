<?php

namespace App\Features\Employees\Domain\Repositories;

use App\Features\Employees\Domain\Entities\EmployeeEntity;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

interface EmployeeRepositoryInterface
{
    /**
     * @param  array<string, mixed>  $data
     */
    public function create(array $data): EmployeeEntity;

    /**
     * @param  array<string, mixed>  $data
     */
    public function update(int $employeeId, array $data): EmployeeEntity;

    public function delete(int $employeeId): bool;

    public function findById(int $id): ?EmployeeEntity;

    public function findByUserId(int $userId): ?EmployeeEntity;

    /**
     * @return LengthAwarePaginator<int, EmployeeEntity>
     */
    public function paginate(int $perPage = 15, ?int $branchId = null): LengthAwarePaginator;

    /**
     * @return list<EmployeeEntity>
     */
    public function listByBranch(int $branchId): array;
}
