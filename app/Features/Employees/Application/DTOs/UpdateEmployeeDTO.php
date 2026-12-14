<?php

namespace App\Features\Employees\Application\DTOs;

final readonly class UpdateEmployeeDTO
{
    public function __construct(
        public ?int $branchId = null,
        public ?int $jobId = null,
        public ?string $employeeNumber = null,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public static function toDto(array $data): self
    {
        return new self(
            branchId: array_key_exists('branch_id', $data) && $data['branch_id'] !== null ? (int) $data['branch_id'] : null,
            jobId: isset($data['job_id']) ? (int) $data['job_id'] : null,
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
            'job_id' => $this->jobId,
            'employee_number' => $this->employeeNumber,
        ], static fn (mixed $v): bool => $v !== null);
    }
}
