<?php

namespace App\Features\Locations\Infrastructure\Persistence\Repositories;

use App\Features\Customers\Domain\Enums\BranchStatus;
use App\Features\Customers\Infrastructure\Persistence\Models\Branch;
use App\Features\Customers\Infrastructure\Persistence\Models\Shipment;
use App\Features\Employees\Infrastructure\Persistence\Models\Employee;
use App\Features\Locations\Domain\Entities\BranchEntity;
use App\Features\Locations\Domain\Repositories\BranchRepositoryInterface;
use App\Features\Locations\Infrastructure\Persistence\Mappers\BranchMapper;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class EloquentBranchRepository implements BranchRepositoryInterface
{
    /**
     * @param  array<string, mixed>  $data
     */
    public function create(array $data): BranchEntity
    {
        $model = Branch::create($data);
        $this->syncManagerBranch($model, null);

        return BranchMapper::toEntity($model);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function update(int $branchId, array $data): BranchEntity
    {
        $model = Branch::query()->findOrFail($branchId);
        $previousManagerId = $model->manager_employee_id;
        $model->update($data);
        $model->refresh();
        $this->syncManagerBranch($model, $previousManagerId);

        return BranchMapper::toEntity($model);
    }

    /**
     * The branch form is where a branch manager gets his branch:
     * assigning him here fills employees.branch_id (his profile is
     * created without one), and replacing/removing him clears it
     * when it still points at this branch.
     */
    private function syncManagerBranch(Branch $branch, ?int $previousManagerId): void
    {
        if ($previousManagerId !== null && $previousManagerId !== $branch->manager_employee_id) {
            Employee::query()
                ->where('id', $previousManagerId)
                ->where('branch_id', $branch->id)
                ->update(['branch_id' => null]);
        }

        if ($branch->manager_employee_id !== null) {
            Employee::query()
                ->where('id', $branch->manager_employee_id)
                ->update(['branch_id' => $branch->id]);
        }
    }

    public function delete(int $branchId): bool
    {
        $model = Branch::query()->find($branchId);

        if ($model === null) {
            return false;
        }

        return (bool) $model->delete();
    }

    public function findById(int $id): ?BranchEntity
    {
        $model = Branch::query()->find($id);

        return $model !== null ? BranchMapper::toEntity($model) : null;
    }

    /**
     * @return LengthAwarePaginator<int, BranchEntity>
     */
    public function paginate(int $perPage = 15, ?int $cityId = null, ?BranchStatus $status = null): LengthAwarePaginator
    {
        $query = Branch::query()->latest();

        if ($cityId !== null) {
            $query->where('city_id', $cityId);
        }

        if ($status !== null) {
            $query->where('status', $status->value);
        }

        $paginator = $query->paginate($perPage);

        $paginator->setCollection(
            $paginator->getCollection()->map(
                fn (Branch $model): BranchEntity => BranchMapper::toEntity($model),
            ),
        );

        return $paginator;
    }

    public function countEmployees(int $branchId): int
    {
        return Employee::query()->where('branch_id', $branchId)->count();
    }

    public function countShipments(int $branchId): int
    {
        return Shipment::query()
            ->where('sender_branch_id', $branchId)
            ->orWhere('receiver_branch_id', $branchId)
            ->count();
    }
}
