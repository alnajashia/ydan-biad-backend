<?php

namespace App\Features\Employees\Application\UseCases;

use App\Features\Employees\Domain\Entities\EmployeeEntity;
use App\Features\Employees\Domain\Repositories\EmployeeRepositoryInterface;

class GetEmployeeUseCase
{
    public function __construct(
        private readonly EmployeeRepositoryInterface $employees,
    ) {}

    public function execute(int $id): ?EmployeeEntity
    {
        return $this->employees->findById($id);
    }

    public function byUserId(int $userId): ?EmployeeEntity
    {
        return $this->employees->findByUserId($userId);
    }
}
