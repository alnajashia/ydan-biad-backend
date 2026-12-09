<?php

namespace App\Features\Locations\Application\UseCases;

use App\Features\Customers\Infrastructure\Persistence\Models\Holiday;
use App\Features\Locations\Application\Support\BranchScheduleAuthorizer;
use App\Features\Users\Domain\Enums\UserRole;
use App\Features\Users\Infrastructure\Persistence\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class ListHolidaysUseCase
{
    public function __construct(
        private readonly BranchScheduleAuthorizer $authorizer,
    ) {}

    /**
     * @return LengthAwarePaginator<int, Holiday>
     */
    public function execute(User $actor, ?int $branchId, int $perPage = 15): LengthAwarePaginator
    {
        $resolvedBranchId = $this->authorizer->resolveBranchId($actor, $branchId);

        $query = Holiday::query()->orderBy('date');

        if ($actor->role === UserRole::BranchManager) {
            $query->where('branch_id', $resolvedBranchId);
        } elseif ($resolvedBranchId !== null) {
            $query->where('branch_id', $resolvedBranchId);
        }

        return $query->paginate($perPage);
    }
}
