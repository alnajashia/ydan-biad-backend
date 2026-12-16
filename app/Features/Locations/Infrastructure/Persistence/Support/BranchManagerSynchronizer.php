<?php

namespace App\Features\Locations\Infrastructure\Persistence\Support;

use App\Features\Customers\Infrastructure\Persistence\Models\Branch;
use App\Features\Employees\Infrastructure\Persistence\Models\Employee;
use App\Features\Employees\Infrastructure\Persistence\Models\Job;

/**
 * One source of truth for a branch's manager: the employee record
 * (job «مدير فرع» + branch_id). branches.manager_employee_id is a
 * synced cache of that record, kept in step from BOTH write paths:
 *
 * - Employee created/updated/deleted: if he holds the manager job
 *   for a branch, that branch's manager becomes him (latest
 *   assignment wins — a branch has exactly one manager); if he
 *   stops being that branch's manager, the branch promotes another
 *   «مدير فرع» employee of the branch if one exists, else none.
 * - Branch created/updated with manager_employee_id: the employee
 *   is moved to that branch and given the manager job; his previous
 *   branch (if he managed another) promotes a successor or none.
 *   Clearing the manager from the branch form only clears the
 *   branch's manager; the employee keeps his job and branch.
 */
final class BranchManagerSynchronizer
{
    public const MANAGER_JOB_NAME = 'مدير فرع';

    public static function managerJobId(): ?int
    {
        $id = Job::query()->where('name', self::MANAGER_JOB_NAME)->value('id');

        return $id !== null ? (int) $id : null;
    }

    /**
     * The employee who manages a branch per the employee records:
     * earliest «مدير فرع» employee of the branch (deterministic when
     * several hold the job; the synced cache names the latest
     * assignee and wins on read).
     */
    public static function managerEmployeeIdForBranch(int $branchId): ?int
    {
        $jobId = self::managerJobId();

        if ($jobId === null) {
            return null;
        }

        $id = Employee::query()
            ->where('branch_id', $branchId)
            ->where('job_id', $jobId)
            ->orderBy('id')
            ->value('id');

        return $id !== null ? (int) $id : null;
    }

    /**
     * After an employee write: make every branch's cached manager
     * agree with the employee records.
     */
    public static function syncFromEmployee(Employee $employee): void
    {
        $jobId = self::managerJobId();
        $isManager = $jobId !== null
            && (int) $employee->job_id === $jobId
            && $employee->branch_id !== null;

        // Branches he used to manage but no longer does.
        Branch::query()
            ->where('manager_employee_id', $employee->id)
            ->when($isManager, fn ($q) => $q->where('id', '!=', $employee->branch_id))
            ->get()
            ->each(fn (Branch $branch) => self::promoteSuccessor($branch, $employee->id));

        if ($isManager) {
            Branch::query()
                ->where('id', $employee->branch_id)
                ->update(['manager_employee_id' => $employee->id]);
        }
    }

    /**
     * After an employee delete: branches he managed promote a
     * successor or clear.
     */
    public static function syncFromEmployeeDeleted(int $employeeId): void
    {
        Branch::query()
            ->where('manager_employee_id', $employeeId)
            ->get()
            ->each(fn (Branch $branch) => self::promoteSuccessor($branch, $employeeId));
    }

    /**
     * After a branch write that named a manager: move the employee
     * to this branch with the manager job, and settle the branch he
     * managed before.
     */
    public static function syncFromBranch(Branch $branch): void
    {
        if ($branch->manager_employee_id === null) {
            return;
        }

        $employee = Employee::query()->find($branch->manager_employee_id);

        if ($employee === null) {
            return;
        }

        $job = Job::query()->firstOrCreate(['name' => self::MANAGER_JOB_NAME]);

        $employee->forceFill([
            'branch_id' => $branch->id,
            'job_id' => $job->id,
        ])->saveQuietly();

        Branch::query()
            ->where('manager_employee_id', $employee->id)
            ->where('id', '!=', $branch->id)
            ->get()
            ->each(fn (Branch $other) => self::promoteSuccessor($other, $employee->id));
    }

    private static function promoteSuccessor(Branch $branch, int $exceptEmployeeId): void
    {
        $jobId = self::managerJobId();
        $successorId = null;

        if ($jobId !== null) {
            $successorId = Employee::query()
                ->where('branch_id', $branch->id)
                ->where('job_id', $jobId)
                ->where('id', '!=', $exceptEmployeeId)
                ->orderBy('id')
                ->value('id');
        }

        $branch->forceFill([
            'manager_employee_id' => $successorId !== null ? (int) $successorId : null,
        ])->saveQuietly();
    }
}
