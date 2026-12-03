<?php

namespace App\Features\Trips\Application\Support;

use App\Features\Employees\Domain\Repositories\EmployeeRepositoryInterface;
use App\Features\Trips\Infrastructure\Persistence\Models\Trip;
use App\Features\Users\Domain\Enums\UserRole;
use App\Features\Users\Infrastructure\Persistence\Models\User;

/**
 * Role + branch authorization for trip operations, mirroring the custody
 * verification pattern: admins act anywhere, branch employees act only on
 * trips touching their own branch, drivers act only on their own trips.
 */
class TripAuthorizer
{
    public function __construct(
        private readonly EmployeeRepositoryInterface $employees,
    ) {}

    public function authorizeAdminOrBranchEmployee(User $actor, int $branchId): void
    {
        if ($actor->role === UserRole::Admin) {
            return;
        }

        if (! $this->isEmployeeOfBranch($actor, $branchId)) {
            abort(403, 'This action is unauthorized.');
        }
    }

    public function authorizeDriverOrBranchEmployee(User $actor, Trip $trip, int $branchId): void
    {
        if ($actor->role === UserRole::Driver && $trip->driver_user_id === $actor->id) {
            return;
        }

        if (! $this->isEmployeeOfBranch($actor, $branchId)) {
            abort(403, 'This action is unauthorized.');
        }
    }

    public function isEmployeeOfBranch(User $actor, int $branchId): bool
    {
        if ($actor->role !== UserRole::Employee) {
            return false;
        }

        $employee = $this->employees->findByUserId($actor->id);

        return $employee !== null && $employee->branchId === $branchId;
    }
}
