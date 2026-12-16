<?php

namespace App\Features\Customers\Application\UseCases;

use App\Features\Customers\Domain\Enums\PickupMethod;
use App\Features\Customers\Domain\Enums\ShipmentStatus;
use App\Features\Customers\Infrastructure\Persistence\Models\Branch;
use App\Features\Customers\Infrastructure\Persistence\Models\Shipment;
use App\Features\Employees\Domain\Repositories\EmployeeRepositoryInterface;
use App\Features\Users\Domain\Enums\UserRole;
use App\Features\Users\Infrastructure\Persistence\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

/**
 * The branch pickup queue («شحنات تحتاج توصيل»): shipments awaiting a
 * pickup courier that the actor's branch may claim — status
 * awaiting_pickup, pickup method current/another address (never
 * branch dropoff), not yet assigned, and visible to the branch:
 * branches in the pickup district see it, or branches in the pickup
 * city when that district has no branch. Once a branch claims one it
 * leaves every other branch's queue.
 */
class ListPickupQueueUseCase
{
    public function __construct(
        private readonly EmployeeRepositoryInterface $employees,
    ) {}

    /**
     * @return Collection<int, Shipment>
     */
    public function execute(User $actor): Collection
    {
        $query = Shipment::query()
            ->with(['parcels', 'schedule', 'customer.user', 'pickupCity', 'pickupDistrict', 'receiverBranch'])
            ->where('status', ShipmentStatus::AwaitingPickup)
            ->whereIn('pickup_method', [PickupMethod::CurrentAddress, PickupMethod::AnotherAddress])
            ->whereNull('pickup_courier_id')
            ->orderBy('created_at');

        if ($actor->role === UserRole::Admin) {
            return $query->get();
        }

        $employee = $this->employees->findByUserId($actor->id);
        $branch = $employee !== null ? Branch::query()->find($employee->branchId) : null;

        if ($branch === null) {
            abort(403, 'This action is unauthorized.');
        }

        return $query
            ->where(function (Builder $visible) use ($branch): void {
                // District has branches: only its branches see it.
                $visible->where(function (Builder $district) use ($branch): void {
                    $district->whereNotNull('pickup_district_id')
                        ->where('pickup_district_id', $branch->district_id)
                        ->whereExists(fn ($sub) => $sub->selectRaw('1')
                            ->from('branches')
                            ->whereColumn('branches.district_id', 'shipments.pickup_district_id'));
                })
                    // District has no branch: the city's branches see it.
                    ->orWhere(function (Builder $city) use ($branch): void {
                        $city->whereNotNull('pickup_city_id')
                            ->where('pickup_city_id', $branch->city_id)
                            ->where(function (Builder $noDistrictBranch): void {
                                $noDistrictBranch->whereNull('pickup_district_id')
                                    ->orWhereNotExists(fn ($sub) => $sub->selectRaw('1')
                                        ->from('branches')
                                        ->whereColumn('branches.district_id', 'shipments.pickup_district_id'));
                            });
                    })
                    // Legacy shipments without a pickup location.
                    ->orWhere(function (Builder $legacy) use ($branch): void {
                        $legacy->whereNull('pickup_city_id')
                            ->whereNull('pickup_district_id')
                            ->where(fn (Builder $own) => $own
                                ->where('sender_branch_id', $branch->id)
                                ->orWhere('receiver_branch_id', $branch->id));
                    });
            })
            ->get();
    }
}
