<?php

namespace App\Features\Employees\Application\DTOs;

use App\Features\Employees\Domain\Enums\EmployeeJobTitle;

final readonly class UpdateEmployeeDTO
{
    public function __construct(
        public ?int $branchId = null,
        public ?EmployeeJobTitle $jobTitle = null,
        public ?string $employeeNumber = null,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public static function toDto(array $data): self
    {
        return new self(
            branchId: isset($data['branch_id']) ? (int) $data['branch_id'] : null,
            jobTitle: isset($data['job_title']) ? EmployeeJobTitle::from($data['job_title']) : null,
            employeeNumber: $data['employee_number'] ?? null,
        );
    }

    /**
     * @return array<string, mixed>
     */
    public function toPersistenceArray(): array
    {
        return array_filter([
            'branch_id' => $this->branchId,
            'job_title' => $this->jobTitle?->value,
            'employee_number' => $this->employeeNumber,
        ], static fn (mixed $v): bool => $v !== null);
    }
}
