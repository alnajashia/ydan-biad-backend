<?php

namespace App\Features\Employees\Application\UseCases;

use App\Features\Employees\Domain\Repositories\EmployeeRepositoryInterface;

class DeleteEmployeeUseCase
{
    public function __construct(
        private readonly EmployeeRepositoryInterface $employees,
    ) {}

    public function execute(int $employeeId): bool
    {
        return $this->employees->delete($employeeId);
    }
}
