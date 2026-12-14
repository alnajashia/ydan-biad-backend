<?php

namespace App\Features\Employees\Domain\Entities;

use DateTimeImmutable;

final readonly class EmployeeEntity
{
    public function __construct(
        public ?int $id,
        public int $userId,
        public ?int $branchId,
        public int $jobId,
        public ?string $employeeNumber = null,
        public ?DateTimeImmutable $createdAt = null,
        public ?DateTimeImmutable $updatedAt = null,
        public ?JobEntity $job = null,
    ) {}
}
