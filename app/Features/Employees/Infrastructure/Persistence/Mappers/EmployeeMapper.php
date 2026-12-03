<?php

namespace App\Features\Employees\Infrastructure\Persistence\Mappers;

use App\Features\Employees\Domain\Entities\EmployeeEntity;
use App\Features\Employees\Infrastructure\Persistence\Models\Employee;

final class EmployeeMapper
{
    public static function toEntity(Employee $employee): EmployeeEntity
    {
        return new EmployeeEntity(
            id: $employee->id,
            userId: $employee->user_id,
            branchId: $employee->branch_id,
            jobTitle: $employee->job_title,
            employeeNumber: $employee->employee_number,
            createdAt: $employee->created_at?->toDateTimeImmutable(),
            updatedAt: $employee->updated_at?->toDateTimeImmutable(),
        );
    }
}
