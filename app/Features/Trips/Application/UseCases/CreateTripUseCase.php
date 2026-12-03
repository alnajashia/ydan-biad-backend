<?php

namespace App\Features\Trips\Application\UseCases;

use App\Features\Employees\Domain\Repositories\EmployeeRepositoryInterface;
use App\Features\Trips\Application\DTOs\CreateTripDTO;
use App\Features\Trips\Application\Support\TripAssignmentValidator;
use App\Features\Trips\Domain\Entities\TripEntity;
use App\Features\Trips\Domain\Enums\TripStatus;
use App\Features\Trips\Domain\Repositories\TripRepositoryInterface;
use App\Features\Users\Domain\Enums\UserRole;
use App\Features\Users\Infrastructure\Persistence\Models\User;

class CreateTripUseCase
{
    public function __construct(
        private readonly TripRepositoryInterface $trips,
        private readonly EmployeeRepositoryInterface $employees,
        private readonly TripAssignmentValidator $assignmentValidator,
    ) {}

    public function execute(User $actor, CreateTripDTO $dto): TripEntity
    {
        $creatorEmployeeId = $this->authorizeCreator($actor, $dto->sourceBranchId);
        $this->assignmentValidator->validateDriverAndVehicle($dto->driverUserId, $dto->vehicleId);

        $data = $dto->toPersistenceArray();
        $data['trip_number'] = $this->generateTripNumber();
        $data['status'] = TripStatus::Scheduled->value;
        $data['created_by_employee_id'] = $creatorEmployeeId;

        return $this->trips->create($data);
    }

    /**
     * Admins create trips for any branch (no employee profile recorded);
     * employees create trips only out of their own branch, and the trip is
     * stamped with their employee profile as creator.
     */
    private function authorizeCreator(User $actor, int $sourceBranchId): ?int
    {
        if ($actor->role === UserRole::Admin) {
            return null;
        }

        $employee = $actor->role === UserRole::Employee
            ? $this->employees->findByUserId($actor->id)
            : null;

        if ($employee === null || $employee->branchId !== $sourceBranchId) {
            abort(403, 'This action is unauthorized.');
        }

        return $employee->id;
    }

    private function generateTripNumber(): string
    {
        do {
            $number = 'TRP-'.str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
        } while ($this->trips->tripNumberExists($number));

        return $number;
    }
}
