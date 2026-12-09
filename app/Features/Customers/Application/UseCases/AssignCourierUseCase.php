<?php

namespace App\Features\Customers\Application\UseCases;

use App\Features\Customers\Domain\Enums\CourierTaskKind;
use App\Features\Customers\Domain\Enums\ShipmentStatus;
use App\Features\Customers\Infrastructure\Persistence\Models\Shipment;
use App\Features\Employees\Domain\Repositories\EmployeeRepositoryInterface;
use App\Features\Users\Domain\Enums\UserRole;
use App\Features\Users\Infrastructure\Persistence\Models\User;
use Illuminate\Validation\ValidationException;

/**
 * Assign a courier to a shipment for one leg of its journey:
 *
 *  - pickup: while the shipment is still pending (awaiting collection from
 *    the sender), organized by the sender branch.
 *  - delivery: once the shipment has reached the destination branch and is
 *    awaiting its final delivery, organized by the receiver branch.
 *
 * Admins assign anywhere; branch employees and branch managers only for
 * shipments touching their own branch. The assignee must hold the courier
 * role. Reassignment is allowed while the shipment is still in the
 * eligible state.
 */
class AssignCourierUseCase
{
    public function __construct(
        private readonly EmployeeRepositoryInterface $employees,
    ) {}

    public function execute(User $actor, Shipment $shipment, CourierTaskKind $kind, int $courierUserId): Shipment
    {
        $this->authorize($actor, $shipment, $kind);

        $courier = User::query()->find($courierUserId);

        if ($courier === null || $courier->role !== UserRole::Courier) {
            throw ValidationException::withMessages([
                'user_id' => ['The assigned user must be a courier.'],
            ]);
        }

        $eligibleStatuses = match ($kind) {
            CourierTaskKind::Pickup => [ShipmentStatus::Pending],
            CourierTaskKind::Delivery => [
                ShipmentStatus::ArrivedAtDestinationBranch,
                ShipmentStatus::AwaitingDelivery,
            ],
        };

        if (! in_array($shipment->status, $eligibleStatuses, true)) {
            throw ValidationException::withMessages([
                'shipment' => ["This shipment is not awaiting a {$kind->value} courier assignment."],
            ]);
        }

        $shipment->update(match ($kind) {
            CourierTaskKind::Pickup => [
                'pickup_courier_id' => $courier->id,
                'pickup_assigned_at' => now(),
            ],
            CourierTaskKind::Delivery => [
                'delivery_courier_id' => $courier->id,
                'delivery_assigned_at' => now(),
            ],
        });

        return $shipment->fresh(['parcels', 'schedule', 'senderBranch', 'receiverBranch']);
    }

    private function authorize(User $actor, Shipment $shipment, CourierTaskKind $kind): void
    {
        if ($actor->role === UserRole::Admin) {
            return;
        }

        $branchId = match ($kind) {
            CourierTaskKind::Pickup => $shipment->sender_branch_id ?? $shipment->receiver_branch_id,
            CourierTaskKind::Delivery => $shipment->receiver_branch_id ?? $shipment->sender_branch_id,
        };

        if (! $this->isEmployeeOfBranch($actor, $branchId)) {
            abort(403, 'This action is unauthorized.');
        }
    }

    private function isEmployeeOfBranch(User $actor, ?int $branchId): bool
    {
        if (! in_array($actor->role, [UserRole::Employee, UserRole::BranchManager], true)) {
            return false;
        }

        $employee = $this->employees->findByUserId($actor->id);

        if ($employee === null) {
            return false;
        }

        return $branchId === null || $employee->branchId === $branchId;
    }
}
