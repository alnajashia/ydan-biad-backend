<?php

namespace App\Features\Customers\Application\UseCases;

use App\Features\Audit\Application\Services\ActivityLogger;
use App\Features\Customers\Domain\Enums\ShipmentStatus;
use App\Features\Customers\Domain\Enums\WarehouseTransferStatus;
use App\Features\Customers\Infrastructure\Persistence\Models\Shipment;
use App\Features\Customers\Infrastructure\Persistence\Models\WarehouseTransfer;
use App\Features\Employees\Domain\Repositories\EmployeeRepositoryInterface;
use App\Features\Users\Infrastructure\Persistence\Models\User;
use Illuminate\Validation\ValidationException;

/**
 * Warehouse transfer, step 1 of 2: an employee of the branch currently
 * holding a shipment (status at_branch) initiates the transfer to the
 * branch warehouse. The shipment STAYS at_branch and its warehouse_state
 * stays not_transferred until the warehouse keeper confirms (step 2).
 *
 * The holding branch follows the same convention as the custody
 * handovers: sender_branch_id, falling back to receiver_branch_id for
 * shipments that only carry one side. An employee of any other branch
 * gets a 403; a shipment in any other state gets a 422; a shipment with
 * an already-pending transfer gets a 422.
 */
class TransferShipmentToWarehouseUseCase
{
    public function __construct(
        private readonly EmployeeRepositoryInterface $employees,
        private readonly ActivityLogger $activity,
    ) {}

    public function execute(User $actor, Shipment $shipment): WarehouseTransfer
    {
        $employee = $this->employees->findByUserId($actor->id);

        if ($employee === null) {
            abort(403, 'This action is unauthorized.');
        }

        $holdingBranchId = $shipment->sender_branch_id ?? $shipment->receiver_branch_id;

        if ($holdingBranchId !== null && $employee->branchId !== $holdingBranchId) {
            abort(403, 'This action is unauthorized.');
        }

        if ($shipment->status !== ShipmentStatus::AtSourceBranch) {
            throw ValidationException::withMessages([
                'shipment' => ['Only a shipment held at the branch can be transferred to the warehouse.'],
            ]);
        }

        $pendingExists = WarehouseTransfer::query()
            ->where('shipment_id', $shipment->id)
            ->where('status', WarehouseTransferStatus::Pending)
            ->exists();

        if ($pendingExists) {
            throw ValidationException::withMessages([
                'shipment' => ['This shipment already has a pending warehouse transfer.'],
            ]);
        }

        $transfer = WarehouseTransfer::query()->create([
            'shipment_id' => $shipment->id,
            'initiated_by_employee_id' => $employee->id,
            'status' => WarehouseTransferStatus::Pending,
        ]);

        $this->activity->log($actor, 'warehouse.transfer_initiated', $transfer, [], [
            'shipment_id' => $shipment->id,
            'status' => WarehouseTransferStatus::Pending->value,
        ]);

        return $transfer;
    }
}
