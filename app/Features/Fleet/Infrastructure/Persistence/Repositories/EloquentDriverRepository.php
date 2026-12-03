<?php

namespace App\Features\Fleet\Infrastructure\Persistence\Repositories;

use App\Features\Fleet\Domain\Entities\DriverSummaryEntity;
use App\Features\Fleet\Domain\Repositories\DriverRepositoryInterface;
use App\Features\Fleet\Infrastructure\Persistence\Mappers\DriverSummaryMapper;
use App\Features\Fleet\Infrastructure\Persistence\Models\Vehicle;
use App\Features\Users\Domain\Enums\UserRole;
use App\Features\Users\Infrastructure\Persistence\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class EloquentDriverRepository implements DriverRepositoryInterface
{
    /**
     * @return LengthAwarePaginator<int, DriverSummaryEntity>
     */
    public function paginateDrivers(int $perPage = 15): LengthAwarePaginator
    {
        $paginator = User::query()
            ->where('role', UserRole::Driver->value)
            ->latest()
            ->paginate($perPage);

        $vehiclesByUser = Vehicle::query()
            ->whereIn('user_id', $paginator->getCollection()->pluck('id'))
            ->latest()
            ->get()
            ->groupBy('user_id');

        $paginator->setCollection(
            $paginator->getCollection()->map(
                fn (User $user): DriverSummaryEntity => DriverSummaryMapper::toEntity(
                    $user,
                    $vehiclesByUser->get($user->id, collect()),
                ),
            ),
        );

        return $paginator;
    }
}
