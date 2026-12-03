<?php

namespace App\Features\Employees\Domain\Entities;

use App\Features\Employees\Domain\Enums\EmployeeJobTitle;
use DateTimeImmutable;

final readonly class EmployeeEntity
{
    public function __construct(
        public ?int $id,
        public int $userId,
        public int $branchId,
        public EmployeeJobTitle $jobTitle,
        public ?string $employeeNumber = null,
        public ?DateTimeImmutable $createdAt = null,
        public ?DateTimeImmutable $updatedAt = null,
    ) {}
}
