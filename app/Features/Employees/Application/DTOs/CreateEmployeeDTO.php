<?php

namespace App\Features\Employees\Application\DTOs;

use App\Features\Employees\Domain\Enums\EmployeeJobTitle;

final readonly class CreateEmployeeDTO
{
    public function __construct(
        public int $userId,
        public int $branchId,
        public EmployeeJobTitle $jobTitle,
        public ?string $employeeNumber = null,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public static function toDto(array $data): self
    {
        return new self(
            userId: (int) $data['user_id'],
            branchId: (int) $data['branch_id'],
            jobTitle: EmployeeJobTitle::from($data['job_title']),
            employeeNumber: $data['employee_number'] ?? null,
        );
    }

    /**
     * @return array<string, mixed>
     */
    public function toPersistenceArray(): array
    {
        return array_filter([
            'user_id' => $this->userId,
            'branch_id' => $this->branchId,
            'job_title' => $this->jobTitle->value,
            'employee_number' => $this->employeeNumber,
        ], static fn (mixed $v): bool => $v !== null);
    }
}
