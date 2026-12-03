<?php

namespace App\Features\Employees\Application\UseCases;

use App\Features\Employees\Application\DTOs\CreateEmployeeDTO;
use App\Features\Employees\Domain\Entities\EmployeeEntity;
use App\Features\Employees\Domain\Repositories\EmployeeRepositoryInterface;

class CreateEmployeeUseCase
{
    public function __construct(
        private readonly EmployeeRepositoryInterface $employees,
    ) {}

    public function execute(CreateEmployeeDTO $dto): EmployeeEntity
    {
        return $this->employees->create($dto->toPersistenceArray());
    }
}
