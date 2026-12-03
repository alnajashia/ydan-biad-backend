<?php

namespace App\Features\Employees\Application\UseCases;

use App\Features\Employees\Application\DTOs\UpdateEmployeeDTO;
use App\Features\Employees\Domain\Entities\EmployeeEntity;
use App\Features\Employees\Domain\Repositories\EmployeeRepositoryInterface;

class UpdateEmployeeUseCase
{
    public function __construct(
        private readonly EmployeeRepositoryInterface $employees,
    ) {}

    public function execute(int $employeeId, UpdateEmployeeDTO $dto): EmployeeEntity
    {
        return $this->employees->update($employeeId, $dto->toPersistenceArray());
    }
}
