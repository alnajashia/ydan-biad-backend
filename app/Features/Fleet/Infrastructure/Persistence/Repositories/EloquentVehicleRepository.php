<?php

namespace App\Features\Fleet\Infrastructure\Persistence\Repositories;

use App\Features\Fleet\Domain\Entities\VehicleEntity;
use App\Features\Fleet\Domain\Enums\VehicleStatus;
use App\Features\Fleet\Domain\Repositories\VehicleRepositoryInterface;
use App\Features\Fleet\Infrastructure\Persistence\Mappers\VehicleMapper;
use App\Features\Fleet\Infrastructure\Persistence\Models\Vehicle;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class EloquentVehicleRepository implements VehicleRepositoryInterface
{
    /**
     * @param  array<string, mixed>  $data
     */
    public function create(array $data): VehicleEntity
    {
        $model = Vehicle::create($data);

        return VehicleMapper::toEntity($model);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function update(int $vehicleId, array $data): VehicleEntity
    {
        $model = Vehicle::query()->findOrFail($vehicleId);
        $model->update($data);
        $model->refresh();

        return VehicleMapper::toEntity($model);
    }

    public function delete(int $vehicleId): bool
    {
        $model = Vehicle::query()->find($vehicleId);

        if ($model === null) {
            return false;
        }

        return (bool) $model->delete();
    }

    public function findById(int $id): ?VehicleEntity
    {
        $model = Vehicle::query()->find($id);

        return $model !== null ? VehicleMapper::toEntity($model) : null;
    }

    /**
     * @return LengthAwarePaginator<int, VehicleEntity>
     */
    public function paginate(int $perPage = 15, ?int $userId = null, ?VehicleStatus $status = null): LengthAwarePaginator
    {
        $query = Vehicle::query()->latest();

        if ($userId !== null) {
            $query->where('user_id', $userId);
        }

        if ($status !== null) {
            $query->where('status', $status->value);
        }

        $paginator = $query->paginate($perPage);

        $paginator->setCollection(
            $paginator->getCollection()->map(
                fn (Vehicle $model): VehicleEntity => VehicleMapper::toEntity($model),
            ),
        );

        return $paginator;
    }

    /**
     * @return list<VehicleEntity>
     */
    public function listByUserId(int $userId): array
    {
        return Vehicle::query()
            ->where('user_id', $userId)
            ->latest()
            ->get()
            ->map(fn (Vehicle $model): VehicleEntity => VehicleMapper::toEntity($model))
            ->all();
    }
}
