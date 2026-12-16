<?php

namespace App\Features\Customers\Application\UseCases;

use App\Features\Customers\Infrastructure\Persistence\Models\Shipment;
use App\Features\Employees\Domain\Repositories\EmployeeRepositoryInterface;
use App\Features\Users\Domain\Enums\UserRole;
use App\Features\Users\Infrastructure\Persistence\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

/**
 * Branch-manager pickup tracking: shipments this branch's couriers are
 * collecting (claimed via pickup_assigned_branch_id) plus shipments
 * already received at this branch (sender_branch_id), so the manager
 * follows their status and details through pickup and delivery.
 * Optional ?status= filter.
 */
class ListBranchPickupTrackingUseCase
{
    public function __construct(
        private readonly EmployeeRepositoryInterface $employees,
    ) {}

    /**
     * @return Collection<int, Shipment>
     */
    public function execute(User $actor, ?string $status = null): Collection
    {
        $query = Shipment::query()
            ->with(['parcels', 'schedule', 'customer.user', 'pickupCourier', 'pickupCity', 'pickupDistrict', 'senderBranch', 'receiverBranch'])
            ->when($status !== null && $status !== '', fn (Builder $q) => $q->where('status', $status))
            ->orderByDesc('pickup_assigned_at')
            ->orderByDesc('created_at');

        if ($actor->role === UserRole::Admin) {
            return $query
                ->where(fn (Builder $q) => $q
                    ->whereNotNull('pickup_assigned_branch_id')
                    ->orWhereNotNull('sender_branch_id'))
                ->get();
        }

        $employee = $this->employees->findByUserId($actor->id);

        if ($employee === null) {
            abort(403, 'This action is unauthorized.');
        }

        return $query
            ->where(fn (Builder $q) => $q
                ->where('pickup_assigned_branch_id', $employee->branchId)
                ->orWhere('sender_branch_id', $employee->branchId))
            ->get();
    }
}
