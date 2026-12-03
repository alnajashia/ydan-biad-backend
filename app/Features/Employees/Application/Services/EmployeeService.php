<?php

namespace App\Features\Employees\Application\Services;

use App\Features\Employees\Application\DTOs\CreateEmployeeDTO;
use App\Features\Employees\Application\DTOs\UpdateEmployeeDTO;
use App\Features\Employees\Application\UseCases\CreateEmployeeUseCase;
use App\Features\Employees\Application\UseCases\DeleteEmployeeUseCase;
use App\Features\Employees\Application\UseCases\GetEmployeeUseCase;
use App\Features\Employees\Application\UseCases\ListEmployeesUseCase;
use App\Features\Employees\Application\UseCases\UpdateEmployeeUseCase;
use App\Features\Employees\Domain\Entities\EmployeeEntity;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class EmployeeService
{
    public function __construct(
        private readonly ListEmployeesUseCase $listEmployees,
        private readonly GetEmployeeUseCase $getEmployee,
        private readonly CreateEmployeeUseCase $createEmployee,
        private readonly UpdateEmployeeUseCase $updateEmployee,
        private readonly DeleteEmployeeUseCase $deleteEmployee,
    ) {}

    /**
     * @return LengthAwarePaginator<int, EmployeeEntity>
     */
    public function paginate(int $perPage = 15, ?int $branchId = null): LengthAwarePaginator
    {
        return $this->listEmployees->execute($perPage, $branchId);
    }

    /**
     * @return list<EmployeeEntity>
     */
    public function listByBranch(int $branchId): array
    {
        return $this->listEmployees->byBranch($branchId);
    }

    public function find(int $id): ?EmployeeEntity
    {
        return $this->getEmployee->execute($id);
    }

    public function findByUserId(int $userId): ?EmployeeEntity
    {
        return $this->getEmployee->byUserId($userId);
    }

    public function create(CreateEmployeeDTO $dto): EmployeeEntity
    {
        return $this->createEmployee->execute($dto);
    }

    public function update(int $employeeId, UpdateEmployeeDTO $dto): EmployeeEntity
    {
        return $this->updateEmployee->execute($employeeId, $dto);
    }

    public function delete(int $employeeId): bool
    {
        return $this->deleteEmployee->execute($employeeId);
    }
}
