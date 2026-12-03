<?php

namespace App\Features\Customers\Application\UseCases;

use App\Features\Customers\Domain\Enums\ShipmentStatus;
use App\Features\Customers\Infrastructure\Persistence\Models\Shipment;
use App\Features\Employees\Domain\Repositories\EmployeeRepositoryInterface;
use App\Features\Users\Infrastructure\Persistence\Models\User;
use Illuminate\Validation\ValidationException;

/**
 * Warehouse transfer: an employee of the branch currently holding a
 * shipment (status at_branch) moves it into the branch warehouse
 * (status in_warehouse), from where it can be assigned to a trip.
 *
 * The holding branch follows the same convention as the custody
 * handovers: sender_branch_id, falling back to receiver_branch_id for
 * shipments that only carry one side. An employee of any other branch
 * gets a 403; a shipment in any other state gets a 422.
 */
class TransferShipmentToWarehouseUseCase
{
    public function __construct(
        private readonly EmployeeRepositoryInterface $employees,
    ) {}

    public function execute(User $actor, Shipment $shipment): Shipment
    {
        $employee = $this->employees->findByUserId($actor->id);

        if ($employee === null) {
            abort(403, 'This action is unauthorized.');
        }

        $holdingBranchId = $shipment->sender_branch_id ?? $shipment->receiver_branch_id;

        if ($holdingBranchId !== null && $employee->branchId !== $holdingBranchId) {
            abort(403, 'This action is unauthorized.');
        }

        if ($shipment->status !== ShipmentStatus::AtBranch) {
            throw ValidationException::withMessages([
                'shipment' => ['Only a shipment held at the branch can be transferred to the warehouse.'],
            ]);
        }

        $shipment->update(['status' => ShipmentStatus::InWarehouse]);

        $shipment->trackingEvents()->create([
            'status' => ShipmentStatus::InWarehouse->value,
            'title' => 'تم تحويل الشحنة إلى المخزن',
            'description' => 'تم تحويل الشحنة إلى مخزن الفرع بانتظار إسنادها إلى رحلة.',
            'occurred_at' => now(),
        ]);

        return $shipment->fresh(['parcels', 'schedule', 'trackingEvents', 'senderBranch', 'receiverBranch']);
    }
}
